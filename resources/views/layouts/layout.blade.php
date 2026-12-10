<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Meu Marketplace')</title>

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block" rel="stylesheet">

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1B4D3E">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Site Copav">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    <script>
        (function () {
            const escuro = localStorage.getItem('tema_escuro') === '1';
            const html = document.documentElement;
            if (escuro) {
                html.classList.add('tema-escuro');
                html.setAttribute('data-theme', 'dark');
            } else {
                html.classList.remove('tema-escuro');
                html.setAttribute('data-theme', 'light');
            }
        })();
    </script>
</head>

<body class="min-h-screen flex flex-col font-sans transition-colors duration-200
    @if(View::hasSection('chat_layout')) h-screen overflow-hidden @endif">

    @php
        $usuarioLayout = auth()->user();
        $isAdminLayout = auth()->check() && $usuarioLayout->isAdmin();
        $isFornecedorLayout = auth()->check() && $usuarioLayout->isFornecedor();
        $solicitacaoFornecedorPendenteLayout = auth()->check() && $usuarioLayout->temSolicitacaoFornecedorPendente();
        $podeGerenciarDemandasLayout = auth()->check() && $usuarioLayout->podeGerenciarDemandas();
    @endphp

@unless(View::hasSection('chat_layout'))

    {{-- Cabeçalho --}}
    <header
        x-data="{
            menuMobileAberto: false,
            usuarioMenuAberto: false,
            categoriasMenuAberto: false,
            buscaMobileAberta: @js(filled(request('q', '')))
        }"
        class="bg-[#1B4D3E] dark:bg-emerald-700 text-white shadow-md w-full transition-colors duration-200"
    >
      <div class="w-full px-4 sm:px-6 lg:px-10 py-3 flex flex-col gap-3">

        {{-- LINHA SUPERIOR --}}
        <div class="flex items-center justify-between gap-2 md:gap-6 w-full">

          {{-- Logo --}}
          <a href="{{ route('home') }}" class="text-xl md:text-2xl font-bold tracking-wide shrink-0 whitespace-nowrap hover:opacity-90 transition-opacity">
            Site Copav
          </a>

          {{-- Busca Desktop Inteligente --}}
          <div
              x-data="{
                  termo: @js(request('q', '')),
                  resultados: [],
                  aberto: false,
                  carregando: false,
                  pesquisaId: 0,
                  async pesquisar() {
                    const pesquisaAtual = ++this.pesquisaId;
                    const termoPesquisado = this.termo.trim();

                    if (termoPesquisado.length < 2) {
                        this.resultados = [];
                        this.aberto = false;
                        this.carregando = false;
                        return;
                    }

                    this.carregando = true;
                    this.aberto = true;

                    try {
                        const res = await fetch(
                            `{{ route('buscar.sugestoes') }}?q=${encodeURIComponent(termoPesquisado)}`,
                            {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            }
                        );

                        if (!res.ok) {
                            throw new Error('Não foi possível realizar a pesquisa.');
                        }

                        const dados = await res.json();

                        if (pesquisaAtual !== this.pesquisaId) return;

                        this.resultados = Array.isArray(dados) ? dados : [];

                    } catch (erro) {
                        if (pesquisaAtual !== this.pesquisaId) return;

                        console.error('Erro na pesquisa:', erro);
                        this.resultados = [];

                    } finally {
                        if (pesquisaAtual === this.pesquisaId) {
                            this.carregando = false;
                        }
                    }
                }
              }"
              @click.outside="aberto = false"
              @keydown.escape.window="aberto = false"
              class="hidden sm:flex flex-1 max-w-2xl relative items-center"
          >
                <form action="{{ route('buscar') }}" method="GET" class="w-full relative flex items-center">
                    <input
                        type="text"
                        name="q"
                        x-model="termo"
                        @input.debounce.300ms="pesquisar()"
                        @focus="if (resultados.length > 0) aberto = true"
                        autocomplete="off"
                        placeholder="Buscar lotes, produtos ou compradores..."
                        class="input w-full bg-white text-gray-800 placeholder-gray-400 pl-4 pr-10 py-2 rounded-md focus:outline-none shadow-sm text-sm"
                    >
                    <button type="submit" class="absolute right-3 text-gray-500 hover:text-gray-700 flex items-center cursor-pointer">
                        <span class="material-symbols-outlined text-xl" x-show="!carregando">search</span>
                        <span class="material-symbols-outlined text-xl animate-spin text-[#236350]" x-show="carregando" x-cloak>progress_activity</span>
                    </button>
                </form>

                {{-- Dropdown Flutuante de Resultados (Desktop) --}}
                <div
                    x-show="aberto"
                    x-cloak
                    x-transition.opacity.duration.150ms
                    class="dropdown-busca-sugestoes absolute left-0 right-0 top-full mt-2 bg-white dark:bg-[#111827] text-gray-800 dark:text-gray-100 rounded-xl shadow-2xl border border-gray-200 dark:border-[#273449] overflow-hidden z-50"
                >
                    <template x-if="resultados.length > 0">
                        <div class="divide-y divide-gray-100 dark:divide-[#273449] max-h-80 overflow-y-auto">
                            <template x-for="item in resultados" :key="item.id">
                                <a :href="item.url" class="flex items-center gap-3 p-3 hover:bg-emerald-50/70 dark:hover:bg-[#1c273b] transition-colors">
                                    <img :src="item.imagem" :alt="item.nome" class="w-12 h-12 rounded-lg object-cover bg-gray-100 dark:bg-slate-800 shrink-0 border border-gray-200 dark:border-[#273449]">
                                    <div class="flex-1 min-w-0 text-left">
                                        <p class="text-sm font-bold text-gray-900 dark:text-gray-100 truncate" x-text="item.nome"></p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">Fornecedor: <span class="text-gray-700 dark:text-gray-300" x-text="item.fornecedor"></span></p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-sm font-extrabold text-[#236350] dark:text-emerald-400 block" x-text="'R$ ' + item.valor"></span>
                                        <span class="text-[11px] text-gray-400 dark:text-gray-500" x-text="'/ ' + item.unidade"></span>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </template>

                    <template x-if="!carregando && resultados.length === 0 && termo.trim().length >= 2">
                        <div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">
                            Nenhum lote encontrado para "<span class="font-semibold text-gray-700 dark:text-gray-200" x-text="termo"></span>".
                        </div>
                    </template>

                    <template x-if="resultados.length > 0">
                        <a :href="`{{ route('buscar') }}?q=${encodeURIComponent(termo)}`" class="block bg-gray-50 dark:bg-[#161f30] hover:bg-gray-100 dark:hover:bg-[#1c273b] text-center py-2.5 text-xs font-bold text-[#236350] dark:text-emerald-400 border-t border-gray-200 dark:border-[#273449] transition-colors">
                            Ver todos os resultados para "<span x-text="termo"></span>"
                        </a>
                    </template>
                </div>
          </div>

          {{-- Lupa Mobile (expansiva) + Sino + Menu Hambúrguer --}}
          <div class="flex items-center justify-end gap-1 lg:hidden shrink-0">
              <button
                  type="button"
                  @click="buscaMobileAberta = !buscaMobileAberta; if (buscaMobileAberta) $nextTick(() => $refs.inputBuscaMobile?.focus())"
                  :aria-expanded="buscaMobileAberta"
                  aria-label="Abrir ou fechar barra de pesquisa"
                  data-audio-desc="Abre ou fecha a barra de pesquisa."
                  class="sm:hidden w-10 h-10 inline-flex items-center justify-center text-white hover:bg-[#236350] dark:hover:bg-emerald-600 rounded-lg transition-colors focus:outline-none cursor-pointer shrink-0"
              >
                  <span class="material-symbols-outlined text-2xl leading-none" x-text="buscaMobileAberta ? 'search_off' : 'search'">search</span>
              </button>

              @auth
                  <x-notificacoes-dropdown />
              @endauth

              <button
                  type="button"
                  @click="menuMobileAberto = !menuMobileAberto"
                  :aria-expanded="menuMobileAberto"
                  data-audio-menu="true"
                  data-audio-desc="Abre o menu de navegação."
                  class="w-10 h-10 inline-flex items-center justify-center text-white hover:bg-[#236350] dark:hover:bg-emerald-600 rounded-lg transition-colors focus:outline-none cursor-pointer shrink-0"
              >
                  <span class="material-symbols-outlined text-2xl leading-none" x-text="menuMobileAberto ? 'close' : 'menu'">menu</span>
              </button>
          </div>
        </div>

        {{-- Busca Mobile Expansiva (abaixo da linha superior) --}}
        <div
            x-show="buscaMobileAberta"
            x-cloak
            x-transition
            x-data="{
                termo: @js(request('q', '')),
                resultados: [],
                aberto: false,
                carregando: false,
                pesquisaId: 0,
                async pesquisar() {
                    const pesquisaAtual = ++this.pesquisaId;
                    const termoPesquisado = this.termo.trim();

                    if (termoPesquisado.length < 2) {
                        this.resultados = [];
                        this.aberto = false;
                        this.carregando = false;
                        return;
                    }

                    this.carregando = true;
                    this.aberto = true;

                    try {
                        const res = await fetch(
                            `{{ route('buscar.sugestoes') }}?q=${encodeURIComponent(termoPesquisado)}`,
                            {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            }
                        );

                        if (!res.ok) {
                            throw new Error('Não foi possível realizar a pesquisa.');
                        }

                        const dados = await res.json();

                        if (pesquisaAtual !== this.pesquisaId) return;

                        this.resultados = Array.isArray(dados) ? dados : [];

                    } catch (erro) {
                        if (pesquisaAtual !== this.pesquisaId) return;

                        console.error('Erro na pesquisa:', erro);
                        this.resultados = [];

                    } finally {
                        if (pesquisaAtual === this.pesquisaId) {
                            this.carregando = false;
                        }
                    }
                }
            }"
            @click.outside="aberto = false; if (!termo.trim()) buscaMobileAberta = false"
            @keydown.escape.window="aberto = false; if (!termo.trim()) buscaMobileAberta = false"
            class="sm:hidden w-full relative"
        >
            <form action="{{ route('buscar') }}" method="GET" class="w-full relative flex items-center">
                <input
                    type="text"
                    name="q"
                    x-model="termo"
                    @input.debounce.300ms="pesquisar()"
                    @focus="if (resultados.length > 0) aberto = true"
                    autocomplete="off"
                    placeholder="Buscar lotes, produtos ou compradores..."
                    class="input w-full bg-white text-gray-800 placeholder-gray-400 pl-4 pr-10 py-2 rounded-md focus:outline-none shadow-sm text-sm"
                >
                <button type="submit" class="absolute right-3 text-gray-500 hover:text-gray-700 flex items-center cursor-pointer">
                    <span class="material-symbols-outlined text-xl" x-show="!carregando">search</span>
                    <span class="material-symbols-outlined text-xl animate-spin text-[#236350]" x-show="carregando" x-cloak>progress_activity</span>
                </button>
            </form>

            {{-- Dropdown Flutuante de Resultados (Desktop) --}}
            <div
                x-show="aberto"
                x-cloak
                x-transition.opacity.duration.150ms
                class="dropdown-busca-sugestoes absolute left-0 right-0 top-full mt-2 bg-white dark:bg-[#111827] text-gray-800 dark:text-gray-100 rounded-xl shadow-2xl border border-gray-200 dark:border-[#273449] overflow-hidden z-50"
            >
                <template x-if="resultados.length > 0">
                    <div class="divide-y divide-gray-100 dark:divide-[#273449] max-h-80 overflow-y-auto">
                        <template x-for="item in resultados" :key="item.id">
                            <a :href="item.url" class="flex items-center gap-3 p-3 hover:bg-emerald-50/70 dark:hover:bg-[#1c273b] transition-colors">
                                <img :src="item.imagem" :alt="item.nome" class="w-12 h-12 rounded-lg object-cover bg-gray-100 dark:bg-slate-800 shrink-0 border border-gray-200 dark:border-[#273449]">
                                <div class="flex-1 min-w-0 text-left">
                                    <p class="text-sm font-bold text-gray-900 dark:text-gray-100 truncate" x-text="item.nome"></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">Fornecedor: <span class="text-gray-700 dark:text-gray-300" x-text="item.fornecedor"></span></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-sm font-extrabold text-[#236350] dark:text-emerald-400 block" x-text="'R$ ' + item.valor"></span>
                                    <span class="text-[11px] text-gray-400 dark:text-gray-500" x-text="'/ ' + item.unidade"></span>
                                </div>
                            </a>
                        </template>
                    </div>
                </template>

                <template x-if="!carregando && resultados.length === 0 && termo.trim().length >= 2">
                    <div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">
                        Nenhum lote encontrado para "<span class="font-semibold text-gray-700 dark:text-gray-200" x-text="termo"></span>".
                    </div>
                </template>

                <template x-if="resultados.length > 0">
                    <a :href="`{{ route('buscar') }}?q=${encodeURIComponent(termo)}`" class="block bg-gray-50 dark:bg-[#161f30] hover:bg-gray-100 dark:hover:bg-[#1c273b] text-center py-2.5 text-xs font-bold text-[#236350] dark:text-emerald-400 border-t border-gray-200 dark:border-[#273449] transition-colors">
                        Ver todos os resultados para "<span x-text="termo"></span>"
                    </a>
                </template>
            </div>
        </div>

        {{-- LINHA INFERIOR (DESKTOP) --}}
        <div class="menu-desktop items-center justify-between text-sm border-t border-[#236350] dark:border-emerald-600 pt-2.5 text-gray-100 w-full">

          {{-- Links de Navegação Principal --}}
          <nav class="flex items-center gap-6 font-medium">
            <a href="{{ route('home') }}" data-audio-desc="Voltar para a tela inicial." class="nav-link transition-colors">Início</a>

            @auth
              @if($isFornecedorLayout || $isAdminLayout)
                <a href="{{ route('ofertas.index') }}"
                data-audio-desc="Visualize as suas ofertas à venda."
                class="nav-link transition-colors">Ofertas</a>
              @endif

              @if($podeGerenciarDemandasLayout)
                <a href="{{ route('demandas.index') }}"
                data-audio-desc="Acesse o menu de demandas."
                class="nav-link transition-colors">Demandas</a>
              @endif
            @endauth

            <a href="{{ route('categorias.index') }}"
            data-audio-desc="Acesse as categorias do site."
            class="nav-link transition-colors">Categorias</a>
          </nav>

          {{-- Ações do Usuário / Autenticação --}}
          <div class="flex items-center gap-6">
            @auth
              <a href="{{ route('negociacoes.compras') }}"
                data-audio-desc="Acesse as suas compras realizadas."
                class="flex items-center gap-1.5 nav-link transition-colors">
                  <span class="material-symbols-outlined text-lg">shopping_bag</span>
                  <span>Minhas compras</span>
              </a>

                @if($isFornecedorLayout || $isAdminLayout)
                    <a href="{{ route('negociacoes.vendas') }}"
                         data-audio-desc="Acesse as suas vendas."
                        class="flex items-center gap-1.5 nav-link transition-colors">
                        <span class="material-symbols-outlined text-lg">storefront</span>
                        <span>Minhas Vendas</span>
                    </a>
                @endif

                @if($isFornecedorLayout && $usuarioLayout->fornecedor)
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}"
                    class="flex items-center gap-1.5 nav-link transition-colors"
                    data-audio-desc="Edite suas informações como um fornecedor.">
                    <span class="material-symbols-outlined text-lg">patient_list</span>
                    <span>Menu Fornecedor</span>
                    </a>
                @elseif($solicitacaoFornecedorPendenteLayout && $usuarioLayout->fornecedor)
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}"
                    class="flex items-center gap-1.5 nav-link transition-colors text-amber-200"
                    data-audio-desc="Sua solicitação para virar fornecedor está em análise.">
                    <span class="material-symbols-outlined text-lg">hourglass_top</span>
                    <span>Solicitação Pendente</span>
                    </a>
                @else
                    <a href="{{ route('fornecedores.create') }}"
                    class="flex items-center gap-1.5 nav-link transition-colors"
                    data-audio-desc="Preencha o formulário para virar um fornecedor.">
                    <span class="material-symbols-outlined text-lg">patient_list</span>
                    <span>Virar Fornecedor</span>
                    </a>
                @endif
              
                @if($isAdminLayout)
                    <a href="{{ route('admin.dashboard') }}"
                    class="flex items-center gap-1.5 nav-link transition-colors"
                    data-audio-desc="Menu de administrador.">
                        <span class="material-symbols-outlined text-lg">dashboard</span>
                        <span>Admin</span>
                    </a>
                @endif
                
                <x-notificacoes-dropdown />

                {{-- Menu do Usuário Logado --}}
                <div
                    class="relative"
                    @click.outside="usuarioMenuAberto = false"
                    @keydown.escape.window="usuarioMenuAberto = false"
                >
                    <button
                        type="button"
                        @click="usuarioMenuAberto = !usuarioMenuAberto"
                        :aria-expanded="usuarioMenuAberto"
                        aria-haspopup="menu"
                        data-audio-menu="true"
                        data-audio-desc="Abrir menu de usuário com opções de perfil e configurações."
                        class="flex items-center gap-2 cursor-pointer nav-link transition-colors focus:outline-none"
                    >
                        <div class="w-7 h-7 rounded-full overflow-hidden bg-white text-gray-700 flex items-center justify-center shrink-0">
                            @if($usuarioLayout->imagem)
                                <img
                                    src="{{ Storage::url($usuarioLayout->imagem) }}"
                                    alt="Perfil"
                                    class="w-full h-full object-cover"
                                >
                            @else
                                <span class="material-symbols-outlined text-xl">
                                    account_circle
                                </span>
                            @endif
                        </div>

                        <span class="font-semibold max-w-[120px] truncate">
                            {{ $usuarioLayout->nome ?? $usuarioLayout->name }}
                        </span>

                        <span
                            class="material-symbols-outlined text-base transition-transform duration-200"
                            :class="usuarioMenuAberto ? 'rotate-180' : ''"
                        >
                            expand_more
                        </span>
                    </button>

                    <div
                        x-show="usuarioMenuAberto"
                        x-cloak
                        x-transition.origin.top.right
                        class="absolute right-0 top-full mt-2 w-48 bg-white text-gray-800 rounded-xl shadow-xl border border-gray-200 p-2 z-[100]"
                    >
                        <a
                            href="{{ route('profile.show') }}"
                            data-audio-desc="Acesse seu perfil."
                            class="flex items-center gap-2 w-full px-3 py-2 rounded-md text-gray-700 hover:bg-gray-100 hover:text-[#1B4D3E] transition-colors duration-150"
                        >
                            <span class="material-symbols-outlined text-lg">person</span>
                            <span>Meu Perfil</span>
                        </a>

                        <div class="border-t border-gray-100 my-1"></div>

                        <a
                            href="{{ route('profile.edit') }}"
                            data-audio-desc="Acesse suas configurações gerais."
                            class="flex items-center gap-2 w-full px-3 py-2 rounded-md text-gray-700 hover:bg-gray-100 hover:text-[#1B4D3E] transition-colors duration-150"
                        >
                            <span class="material-symbols-outlined text-lg">settings</span>
                            <span>Configurações</span>
                        </a>

                        <div class="border-t border-gray-100 my-1"></div>

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <button
                                type="submit"
                                data-audio-desc="Sair da sua conta."
                                class="flex items-center gap-2 w-full px-3 py-2 rounded-md text-left text-red-600 hover:bg-red-50 hover:text-red-700 transition-colors duration-150 cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-lg">logout</span>
                                <span>Sair</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endauth

            @guest
                <div class="flex items-center gap-3">
                    <a href="{{ route('register') }}" class="nav-link transition-colors" data-audio-desc="Crie uma conta.">Crie a sua conta</a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('login') }}" class="nav-link transition-colors font-semibold" data-audio-desc="Entrar em uma conta existente.">Entre</a>
                </div>
                @endguest
          </div>

        </div>

        {{-- Menu Desplegável Mobile --}}
        <div x-show="menuMobileAberto" x-cloak x-transition class="lg:hidden flex flex-col gap-3 border-t border-[#236350] pt-3 text-sm">
          <nav class="flex flex-col gap-1 font-medium">
            <a href="{{ route('home') }}" data-audio-desc="Voltar para a tela inicial." class="hover:bg-[#236350] p-2 rounded-md">Início</a>

            @auth
              @if($isFornecedorLayout || $isAdminLayout)
                <a href="{{ route('ofertas.index') }}"
                data-audio-desc="Acesse as suas ofertas à venda."
                class="hover:bg-[#236350] p-2 rounded-md">Ofertas</a>
              @endif

              @if($podeGerenciarDemandasLayout)
                <a href="{{ route('demandas.index') }}"
                data-audio-desc="Acesse o painel de demandas."
                class="hover:bg-[#236350] p-2 rounded-md">Demandas</a>
              @endif
            @endauth

            <a href="{{ route('categorias.index') }}"
            data-audio-desc="Visualize as categorias do site."
            class="hover:bg-[#236350] p-2 rounded-md">Categorias</a>
          </nav>

          <div class="border-t border-[#236350] pt-2 flex flex-col gap-1">
            @auth
              <a href="{{ route('negociacoes.compras') }}"
                data-audio-desc="Acesse suas compras realizadas."
                class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                  <span class="material-symbols-outlined text-lg">shopping_bag</span>
                  <span>Minhas Compras</span>
              </a>

                @if($isFornecedorLayout || $isAdminLayout)
                    <a href="{{ route('negociacoes.vendas') }}"
                        data-audio-desc="Acesse suas vendas."
                        class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                        <span class="material-symbols-outlined text-lg">storefront</span>
                        <span>Minhas Vendas</span>
                    </a>
                @endif

                @if($isFornecedorLayout && $usuarioLayout->fornecedor)
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md"
                        data-audio-desc="Edite suas informações como um fornecedor.">
                        <span class="material-symbols-outlined text-lg">patient_list</span>
                        <span>Menu Fornecedor</span>
                    </a>
                @elseif($solicitacaoFornecedorPendenteLayout && $usuarioLayout->fornecedor)
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md text-amber-200"
                        data-audio-desc="Sua solicitação para virar fornecedor está em análise.">
                        <span class="material-symbols-outlined text-lg">hourglass_top</span>
                        <span>Solicitação Pendente</span>
                    </a>
                @else
                    <a href="{{ route('fornecedores.create') }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md"
                        data-audio-desc="Preencha o formulário para virar um fornecedor.">
                        <span class="material-symbols-outlined text-lg">patient_list</span>
                        <span>Virar Fornecedor</span>
                    </a>
                @endif
                
                @if($isAdminLayout)
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md"
                        data-audio-desc="Menu de administrador.">
                        <span class="material-symbols-outlined text-lg">dashboard</span>
                        <span>Menu Admin</span>
                    </a>
                @endif

              <a href="{{ route('profile.show') }}"
                data-audio-desc="Acesse seu perfil."
                class="flex w-full items-center gap-2 p-2 rounded-md text-white hover:bg-[#236350] transition-colors duration-200">
                  <span class="material-symbols-outlined text-lg">person</span>
                  <span>Perfil</span>
              </a>

              <a href="{{ route('profile.edit') }}"
                data-audio-desc="Acesse as configurações gerais do site."
                class="flex w-full items-center gap-2 p-2 rounded-md text-white hover:bg-[#236350] transition-colors duration-200">
                  <span class="material-symbols-outlined text-lg">settings</span>
                  <span>Configurações</span>
              </a>

              <form method="POST" action="{{ route('logout') }}" class="w-full">
                  @csrf
                  <button type="submit"
                    data-audio-desc="Sair da sua conta." 
                    class="flex w-full items-center gap-2 p-2 rounded-md text-left text-white hover:bg-[#236350] transition-colors duration-200">
                      <span class="material-symbols-outlined text-lg">logout</span>
                      <span>Sair</span>
                  </button>
              </form>
            @endauth

            @guest
            <div class="flex flex-col gap-1">
                <a href="{{ route('login') }}" data-audio-desc="Entrar em uma conta existente." class="hover:bg-[#236350] p-2 rounded-md font-semibold">
                Entre
                </a>
                <a href="{{ route('register') }}" data-audio-desc="Crie uma conta." class="hover:bg-[#236350] p-2 rounded-md">
                Crie a sua conta
                </a>
            </div>
            @endguest
          </div>
        </div>

      </div>
    </header>
@endunless

<!-- Conteúdo Principal -->
<main class="flex-1 min-h-0 w-full
    @if(View::hasSection('chat_layout'))
        overflow-hidden p-0
    @else
        px-4 sm:px-6 lg:px-10 pt-6 pb-24 md:pb-6
    @endif">
        @yield('conteudo')
</main>

    @include('partials.acessibilidade-audio')

    @unless(View::hasSection('chat_layout'))
        @auth
            @include('partials.chat-flutuante')
        @endauth

        @include('partials.rodape-mobile')
    @endunless

    @stack('scripts')

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch((err) => {
                    console.warn('Falha ao registrar Service Worker:', err);
                });
            });
        }
    </script>
  </body>
</html>