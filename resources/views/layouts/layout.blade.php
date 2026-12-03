<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>@yield('title', 'Meu Marketplace')</title>

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block" rel="stylesheet">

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
        $isFornecedorLayout = auth()->check() && ($usuarioLayout->isFornecedor() || $usuarioLayout->fornecedor !== null);
        $podeGerenciarDemandasLayout = auth()->check() && $usuarioLayout->podeGerenciarDemandas();
    @endphp

@unless(View::hasSection('chat_layout'))
    {{-- Cabeçalho --}}
    <header
        x-data="{
            menuMobileAberto: false,
            usuarioMenuAberto: false,
            categoriasMenuAberto: false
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

          {{-- Busca Desktop Inteligente (Live Search) --}}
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

                        // Ignora respostas de pesquisas anteriores.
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

              {{-- Dropdown Flutuante de Resultados --}}
              <div
                  x-show="aberto"
                  x-cloak
                  x-transition.opacity.duration.150ms
                  class="absolute left-0 right-0 top-full mt-2 bg-white text-gray-800 rounded-xl shadow-2xl border border-gray-200 overflow-hidden z-50"
              >
                  <template x-if="resultados.length > 0">
                      <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                          <template x-for="item in resultados" :key="item.id">
                              <a :href="item.url" class="flex items-center gap-3 p-3 hover:bg-emerald-50/70 transition-colors">
                                  <img :src="item.imagem" :alt="item.nome" class="w-12 h-12 rounded-lg object-cover bg-gray-100 shrink-0 border border-gray-200">
                                  <div class="flex-1 min-w-0 text-left">
                                      <p class="text-sm font-bold text-gray-900 truncate" x-text="item.nome"></p>
                                      <p class="text-xs text-gray-500 truncate">Fornecedor: <span x-text="item.fornecedor"></span></p>
                                  </div>
                                  <div class="text-right shrink-0">
                                      <span class="text-sm font-extrabold text-[#236350] block" x-text="'R$ ' + item.valor"></span>
                                      <span class="text-[11px] text-gray-400" x-text="'/ ' + item.unidade"></span>
                                  </div>
                              </a>
                          </template>
                      </div>
                  </template>

                  <template x-if="!carregando && resultados.length === 0 && termo.trim().length >= 2">
                      <div class="p-4 text-center text-sm text-gray-500">
                          Nenhum lote encontrado para "<span class="font-semibold text-gray-700" x-text="termo"></span>".
                      </div>
                  </template>

                  <template x-if="resultados.length > 0">
                      <a :href="`{{ route('buscar') }}?q=${encodeURIComponent(termo)}`" class="block bg-gray-50 hover:bg-gray-100 text-center py-2.5 text-xs font-bold text-[#236350] border-t border-gray-200 transition-colors">
                          Ver todos os resultados para "<span x-text="termo"></span>"
                      </a>
                  </template>
              </div>
          </div>

          {{-- Botão Menu Hambúrguer --}}
          <button @click="menuMobileAberto = !menuMobileAberto" class="lg:hidden p-2 text-white hover:bg-[#236350] rounded-lg transition-colors focus:outline-none">
            <span class="material-symbols-outlined text-2xl" x-text="menuMobileAberto ? 'close' : 'menu'">menu</span>
          </button>
        </div>

        {{-- Busca Mobile Inteligente (Live Search) --}}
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

                        // Ignora respostas de pesquisas anteriores.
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
            class="sm:hidden w-full relative mt-1"
        >
            <form action="{{ route('buscar') }}" method="GET" class="w-full relative flex items-center">
                <input
                    type="text"
                    name="q"
                    x-model="termo"
                    @input.debounce.300ms="pesquisar()"
                    @focus="if (resultados.length > 0) aberto = true"
                    autocomplete="off"
                    placeholder="Buscar no marketplace..."
                    class="input w-full bg-white text-gray-800 placeholder-gray-400 pl-3 pr-9 py-2 rounded-md text-sm focus:outline-none shadow-sm"
                >
                <button type="submit" class="absolute right-2.5 text-gray-500 flex items-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg" x-show="!carregando">search</span>
                    <span class="material-symbols-outlined text-lg animate-spin text-[#236350]" x-show="carregando" x-cloak>progress_activity</span>
                </button>
            </form>

            <div
                x-show="aberto"
                x-cloak
                x-transition.opacity.duration.150ms
                class="absolute left-0 right-0 top-full mt-1.5 bg-white text-gray-800 rounded-xl shadow-2xl border border-gray-200 overflow-hidden z-50"
            >
                <template x-if="resultados.length > 0">
                    <div class="divide-y divide-gray-100 max-h-[60vh] overflow-y-auto overscroll-contain">
                        <template x-for="item in resultados" :key="item.id">
                            <a :href="item.url" class="flex items-center gap-2.5 p-2.5 active:bg-emerald-50 transition-colors">
                                <img :src="item.imagem" :alt="item.nome" class="w-10 h-10 rounded-lg object-cover bg-gray-100 shrink-0 border border-gray-200">
                                <div class="flex-1 min-w-0 text-left">
                                    <p class="text-xs font-bold text-gray-900 truncate" x-text="item.nome"></p>
                                    <p class="text-[11px] text-gray-500 truncate">Forn.: <span x-text="item.fornecedor"></span></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-xs font-extrabold text-[#236350] block" x-text="'R$ ' + item.valor"></span>
                                    <span class="text-[10px] text-gray-400" x-text="'/ ' + item.unidade"></span>
                                </div>
                            </a>
                        </template>
                    </div>
                </template>

                <template x-if="!carregando && resultados.length === 0 && termo.trim().length >= 2">
                    <div class="p-3.5 text-center text-xs text-gray-500">
                        Nenhum lote encontrado para "<span class="font-semibold text-gray-700" x-text="termo"></span>".
                    </div>
                </template>

                <template x-if="resultados.length > 0">
                    <a :href="`{{ route('buscar') }}?q=${encodeURIComponent(termo)}`" class="block bg-gray-50 active:bg-gray-100 text-center py-2.5 text-xs font-bold text-[#236350] border-t border-gray-200 transition-colors">
                        Ver todos os resultados (<span x-text="resultados.length"></span>)
                    </a>
                </template>
            </div>
        </div>

        {{-- LINHA INFERIOR (DESKTOP) --}}
        <div class="menu-desktop items-center justify-between text-sm border-t border-[#236350] dark:border-emerald-600 pt-2.5 text-gray-100 w-full">

          {{-- Links de Navegação Principal --}}
          <nav class="flex items-center gap-6 font-medium">
            <a href="{{ route('home') }}" class="nav-link transition-colors">Início</a>

            @auth
              @if($isFornecedorLayout || $isAdminLayout)
                <a href="{{ route('ofertas.index') }}" class="nav-link transition-colors">Ofertas</a>
              @endif

              @if($podeGerenciarDemandasLayout)
                <a href="{{ route('demandas.index') }}" class="nav-link transition-colors">Demandas</a>
              @endif
            @endauth

            <a href="{{ route('categorias.index') }}" class="nav-link transition-colors">Categorias</a>
          </nav>

          {{-- Ações do Usuário / Autenticação --}}
          <div class="flex items-center gap-6">
            @auth
              <a href="{{ route('negociacoes.compras') }}"
                class="flex items-center gap-1.5 nav-link transition-colors">
                  <span class="material-symbols-outlined text-lg">shopping_bag</span>
                  <span>Minhas compras</span>
              </a>

                @if($isFornecedorLayout || $isAdminLayout)
                    <a href="{{ route('negociacoes.vendas') }}"
                        class="flex items-center gap-1.5 nav-link transition-colors">
                        <span class="material-symbols-outlined text-lg">storefront</span>
                        <span>Minhas Vendas</span>
                    </a>
                @endif

                @if(! $isFornecedorLayout)
                    <a href="{{ route('fornecedores.create') }}" class="flex items-center gap-1.5 nav-link transition-colors">
                    <span class="material-symbols-outlined text-lg">patient_list</span>
                    <span>Virar Fornecedor</span>
                    </a>
                @else
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}" class="flex items-center gap-1.5 nav-link transition-colors">
                    <span class="material-symbols-outlined text-lg">patient_list</span>
                    <span>Menu Fornecedor</span>
                    </a>
                @endif
              
                @if($isAdminLayout)
                  <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-1.5 nav-link transition-colors">
                    <span class="material-symbols-outlined text-lg">dashboard</span>
                    <span>Admin</span>
                  </a>
                @endif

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

                      <span class="font-semibold max-w-120px truncate">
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
                      class="absolute right-0 top-full mt-2 w-48 bg-white text-gray-800 rounded-xl shadow-xl border border-gray-200 p-2 z-100"
                  >
                      <a
                          href="{{ route('profile.show') }}"
                          class="flex items-center gap-2 w-full px-3 py-2 rounded-md text-gray-700 hover:bg-gray-100 hover:text-[#1B4D3E] transition-colors duration-150"
                      >
                          <span class="material-symbols-outlined text-lg">person</span>
                          <span>Meu Perfil</span>
                      </a>

                      <div class="border-t border-gray-100 my-1"></div>

                      <a
                          href="{{ route('profile.edit') }}"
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
                <a href="{{ route('register') }}" class="nav-link transition-colors">Crie a sua conta</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('login') }}" class="nav-link transition-colors font-semibold">Entre</a>
              </div>
            @endguest
          </div>

        </div>

        {{-- Menu Desplegável Mobile --}}
        <div x-show="menuMobileAberto" x-cloak x-transition class="lg:hidden flex flex-col gap-3 border-t border-[#236350] pt-3 text-sm">
          <nav class="flex flex-col gap-1 font-medium">
            <a href="{{ route('home') }}" class="hover:bg-[#236350] p-2 rounded-md">Início</a>

            @auth
              @if($isFornecedorLayout || $isAdminLayout)
                <a href="{{ route('ofertas.index') }}" class="hover:bg-[#236350] p-2 rounded-md">Ofertas</a>
              @endif

              @if($podeGerenciarDemandasLayout)
                <a href="{{ route('demandas.index') }}" class="hover:bg-[#236350] p-2 rounded-md">Demandas</a>
              @endif
            @endauth

            <a href="{{ route('categorias.index') }}" class="hover:bg-[#236350] p-2 rounded-md">Categorias</a>
          </nav>

          <div class="border-t border-[#236350] pt-2 flex flex-col gap-1">
            @auth
              <a href="{{ route('negociacoes.compras') }}"
                class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                  <span class="material-symbols-outlined text-lg">shopping_bag</span>
                  <span>Minhas Compras</span>
              </a>

                @if($isFornecedorLayout || $isAdminLayout)
                    <a href="{{ route('negociacoes.vendas') }}"
                        class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                        <span class="material-symbols-outlined text-lg">storefront</span>
                        <span>Minhas Vendas</span>
                    </a>
                @endif

                @if(! $isFornecedorLayout)
                    <a href="{{ route('fornecedores.create') }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                        <span class="material-symbols-outlined text-lg">patient_list</span>
                        <span>Virar Fornecedor</span>
                    </a>
                @else
                    <a href="{{ route('fornecedores.show', $usuarioLayout->fornecedor) }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                        <span class="material-symbols-outlined text-lg">patient_list</span>
                        <span>Menu Fornecedor</span>
                    </a>
                @endif
                
                @if($isAdminLayout)
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 p-2 hover:bg-[#236350] rounded-md">
                        <span class="material-symbols-outlined text-lg">dashboard</span>
                        <span>Menu Admin</span>
                    </a>
                @endif

              <a href="{{ route('profile.show') }}"
                class="flex w-full items-center gap-2 p-2 rounded-md text-white hover:bg-[#236350] transition-colors duration-200">
                  <span class="material-symbols-outlined text-lg">person</span>
                  <span>Perfil</span>
              </a>

              <a href="{{ route('profile.edit') }}"
                class="flex w-full items-center gap-2 p-2 rounded-md text-white hover:bg-[#236350] transition-colors duration-200">
                  <span class="material-symbols-outlined text-lg">settings</span>
                  <span>Configurações</span>
              </a>

              <form method="POST" action="{{ route('logout') }}" class="w-full">
                  @csrf
                  <button type="submit"
                          class="flex w-full items-center gap-2 p-2 rounded-md text-left text-white hover:bg-[#236350] transition-colors duration-200">
                      <span class="material-symbols-outlined text-lg">logout</span>
                      <span>Sair</span>
                  </button>
              </form>
            @endauth

            @guest
              <div class="flex flex-col gap-2 p-2">
                <a href="{{ route('login') }}" class="btn bg-[#236350] hover:bg-[#123228] text-white btn-sm border-none w-full">Entre</a>
                <a href="{{ route('register') }}" class="btn bg-[#236350] hover:bg-[#123228] text-white btn-sm border-none w-full">Crie a sua conta</a>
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
        px-4 sm:px-6 lg:px-10 py-6
    @endif">
        @yield('conteudo')
    </main>

        {{-- Chat flutuante global do COPAV --}}
    @unless(View::hasSection('chat_layout'))
    @auth
      <script>
      window.chatFlutuante = function () {
          return {
              chatAberto: false,
              participanteOnline: false,
              timerPresenca: null,
              conversas: [],
              carregando: false,
              conversasCarregadas: false,
              erro: '',
              conversaSelecionada: null,
              assuntoSelecionadoId: null,
              cardNegociacaoAberto: false,
              mensagens: [],
              marcadorNovasMensagens: { primeiraId: null, quantidade: 0 },
              carregandoMensagens: false,
              erroMensagens: '',
              mensagemNova: '',
              enviandoMensagem: false,
              usuarioId: {{ (int) auth()->id() }},
              csrfToken: @json(csrf_token()),
              urlConversas: @json(route('chat.conversas')),
              totalNaoLidas: 0,
              chatIdAtivo: null,
              canaisInscritos: [],
              chaveEstadoChat: 'sitecopav_chat_estado_{{ auth()->id() }}',
              requisicaoMensagens: 0,
              eventosPendentes: [],
              timerPressaoLonga: null,
              pressionouLongo: false,
              urlChatIndex: '/chat',

              salvarEstadoChat() {
                  sessionStorage.setItem(this.chaveEstadoChat, JSON.stringify({
                      chatId: this.chatIdAtivo,
                      assuntoId: this.assuntoSelecionadoId,
                      chatAberto: this.chatAberto
                  }));
              },

              chaveDaMensagem(mensagem) {
                  return mensagem.assunto_chat_id
                      ? `${mensagem.chat_id}:${mensagem.assunto_chat_id}`
                      : `${mensagem.chat_id}:geral`;
              },

              chaveAtual() {
                  if (this.chatIdAtivo === null) return null;

                  return this.assuntoSelecionadoId === null
                      ? `${this.chatIdAtivo}:geral`
                      : `${this.chatIdAtivo}:${this.assuntoSelecionadoId}`;
              },

              abrirChat() {
                  this.chatAberto = !this.chatAberto;
                  this.salvarEstadoChat();

                  if (!this.chatAberto) return;

                  if (!this.conversasCarregadas) {
                      this.carregarConversas();
                      return;
                  }

                  // Reabriu com uma conversa selecionada: recarrega para trazer
                  // o que chegou enquanto a janela estava fechada.
                  if (this.conversaSelecionada) {
                      this.abrirConversa(this.conversaSelecionada, this.assuntoSelecionadoId);
                  }
              },

              async carregarConversas() {
                  if (this.carregando) return;

                  this.carregando = true;
                  this.erro = '';

                  try {
                      const resposta = await fetch(this.urlConversas, {
                          headers: {
                              'Accept': 'application/json',
                              'X-Requested-With': 'XMLHttpRequest'
                          }
                      });

                      if (!resposta.ok) {
                          throw new Error('Não foi possível carregar as conversas.');
                      }

                      this.conversas = await resposta.json();
                      this.conversas.forEach(conversa => {
                          this.inscreverCanalGlobal(conversa.chat_id);
                      });

                      this.atualizarTotalNaoLidas();
                      this.conversasCarregadas = true;

                  } catch (erro) {
                      this.erro = erro.message;
                  } finally {
                      this.carregando = false;
                  }
              },

              async inicializarChat() {
                  await this.carregarConversas();

                  this.iniciarMonitoramentoPresenca();

                  const estadoSalvo = sessionStorage.getItem(this.chaveEstadoChat);

                  if (!estadoSalvo) return;

                  try {
                      const estado = JSON.parse(estadoSalvo);

                      this.chatAberto = false;

                      // Janela fechada: não restaura o histórico, para não marcar
                      // como lidas mensagens que o usuário não viu.
                      if (!this.chatAberto) {
                          this.conversaSelecionada = null;
                          this.chatIdAtivo = null;
                          this.assuntoSelecionadoId = null;
                          this.mensagens = [];
                          return;
                      }

                      if (estado.chatId === null || estado.chatId === undefined) {
                          return;
                      }

                      const conversa = this.conversas.find(
                          item => Number(item.chat_id) === Number(estado.chatId)
                      );

                      if (!conversa) {
                          sessionStorage.removeItem(this.chaveEstadoChat);
                          return;
                      }

                      const assuntoExiste = estado.assuntoId === null ||
                          conversa.assuntos?.some(
                              item => Number(item.id) === Number(estado.assuntoId)
                          );

                      if (!assuntoExiste) {
                          sessionStorage.removeItem(this.chaveEstadoChat);
                          return;
                      }

                      await this.abrirConversa(conversa, estado.assuntoId);

                  } catch (erro) {
                      console.error('Erro ao restaurar o chat:', erro);
                      sessionStorage.removeItem(this.chaveEstadoChat);
                  }
              },

              atualizarTotalNaoLidas() {
                  this.totalNaoLidas = this.conversas.reduce((total, conversa) => {
                      const naoLidasGerais = Number(
                          conversa.mensagens_gerais?.mensagens_nao_lidas || 0
                      );

                      const naoLidasAssuntos = (conversa.assuntos || []).reduce(
                          (subtotal, assunto) =>
                              subtotal + Number(assunto.mensagens_nao_lidas || 0),
                          0
                      );

                      return total + naoLidasGerais + naoLidasAssuntos;
                  }, 0);
              },

              inscreverCanalGlobal(chatId) {
                  if (!window.Echo || !chatId) return;

                  chatId = Number(chatId);

                  if (this.canaisInscritos.includes(chatId)) return;

                  this.canaisInscritos.push(chatId);

                  window.Echo.private(`chat.${chatId}`)
                      .listen('.mensagem.enviada', mensagem => {
                          this.receberMensagem(mensagem);
                      })
                      .listen('.mensagens.gerais.atualizadas', evento => {
                          const conversa = this.conversas.find(
                              item => Number(item.chat_id) === Number(evento.chat_id)
                          );

                          if (!conversa) return;

                          conversa.mensagens_gerais_status = evento.status;

                          if (conversa.mensagens_gerais) {
                              conversa.mensagens_gerais.status = evento.status;
                          }

                          conversa.mensagens_gerais_solicitado_por = evento.solicitado_por;
                          conversa.mensagens_gerais_solicitada_em = evento.solicitada_em;
                          conversa.mensagens_gerais_aprovado_por = evento.aprovado_por;
                          conversa.mensagens_gerais_ativada_em = evento.ativada_em;

                          if (
                              evento.status !== 'ativo' &&
                              Number(this.chatIdAtivo) === Number(evento.chat_id) &&
                              this.assuntoSelecionadoId === null
                          ) {
                              this.conversaSelecionada = null;
                              this.chatIdAtivo = null;
                              this.assuntoSelecionadoId = null;
                              this.mensagens = [];
                              this.mensagemNova = '';
                              this.salvarEstadoChat();
                          }

                          this.atualizarTotalNaoLidas();
                      });
              },

              // Eventos de contextos que não estão mais abertos viram contador.
              redistribuirPendentes(manterChave = null) {
                  const restantes = [];

                  this.eventosPendentes.forEach(mensagem => {
                      if (manterChave && this.chaveDaMensagem(mensagem) === manterChave) {
                          restantes.push(mensagem);
                          return;
                      }

                      if (Number(mensagem.usuario_id) === Number(this.usuarioId)) return;

                      const conversa = this.conversas.find(
                          item => Number(item.chat_id) === Number(mensagem.chat_id)
                      );

                      const contexto = mensagem.assunto_chat_id
                          ? conversa?.assuntos?.find(
                              item => Number(item.id) === Number(mensagem.assunto_chat_id)
                          )
                          : conversa?.mensagens_gerais;

                      if (contexto) {
                          contexto.mensagens_nao_lidas =
                              Number(contexto.mensagens_nao_lidas || 0) + 1;
                      }
                  });

                  this.eventosPendentes = restantes;
              },

              // Junta ao histórico o que chegou ao vivo durante o carregamento.
              mesclarPendentes() {
                  const chave = this.chaveAtual();
                  let mesclou = 0;

                  this.eventosPendentes.forEach(mensagem => {
                      if (this.chaveDaMensagem(mensagem) !== chave) return;

                      if (this.mensagens.some(
                          item => Number(item.id) === Number(mensagem.id)
                      )) return;

                      this.mensagens.push(mensagem);
                      mesclou++;

                      if (
                          this.marcadorNovasMensagens.primeiraId !== null &&
                          Number(mensagem.usuario_id) !== Number(this.usuarioId)
                      ) {
                          this.marcadorNovasMensagens.quantidade++;
                      }
                  });

                  this.eventosPendentes = [];

                  if (mesclou > 0) {
                      this.mensagens.sort((a, b) => Number(a.id) - Number(b.id));
                  }

                  return mesclou;
              },

              receberMensagem(mensagem) {
                  const conversa = this.conversas.find(
                      item => Number(item.chat_id) === Number(mensagem.chat_id)
                  );

                  if (!conversa) return;

                  const assuntoId = mensagem.assunto_chat_id
                      ? Number(mensagem.assunto_chat_id)
                      : null;

                  const contexto = assuntoId === null
                      ? conversa.mensagens_gerais
                      : conversa.assuntos?.find(item => Number(item.id) === assuntoId);

                  if (!contexto) return;

                  const textoExibicao = (mensagem.conteudo || '').trim()
                    || (mensagem.imagem_url ? 'Foto enviada' : (mensagem.proposta ? 'Proposta mencionada' : ''));

                contexto.ultima_mensagem = textoExibicao;
                contexto.ultima_mensagem_usuario = mensagem.usuario_id;
                contexto.ultima_mensagem_data = mensagem.created_at;

                conversa.ultima_mensagem = textoExibicao;
                conversa.ultima_mensagem_usuario = mensagem.usuario_id;
                conversa.ultima_mensagem_data = mensagem.created_at;
                conversa.ultima_mensagem_assunto_chat_id = assuntoId;

                if (Number(mensagem.usuario_id) !== Number(this.usuarioId)) {
                      conversa.participante_online_em = mensagem.created_at || new Date().toISOString();

                      if (
                          this.conversaSelecionada &&
                          Number(this.conversaSelecionada.chat_id) === Number(conversa.chat_id)
                      ) {
                          this.conversaSelecionada.participante_online_em = conversa.participante_online_em;
                          this.atualizarStatusOnline();
                      }
                  }

                  // Mensagens próprias não geram notificações.
                  if (Number(mensagem.usuario_id) === Number(this.usuarioId)) {
                      return;
                  }

                  const mesmoContexto =
                      this.chatAberto &&
                      this.chaveAtual() === this.chaveDaMensagem(mensagem);

                  if (mesmoContexto) {
                      // O histórico ainda está carregando: guarda para mesclar depois.
                      if (this.carregandoMensagens) {
                          this.eventosPendentes.push(mensagem);
                          return;
                      }

                      if (this.mensagens.some(
                          item => Number(item.id) === Number(mensagem.id)
                      )) {
                          return;
                      }

                      const estavaPertoDoFinal = this.estaPertoDoFinal();

                      if (this.marcadorNovasMensagens.primeiraId !== null) {
                          this.marcadorNovasMensagens.quantidade++;
                      }

                      this.adicionarMensagem(mensagem);

                      if (estavaPertoDoFinal) {
                          this.$nextTick(() => this.rolarHistorico(true));
                      }

                      // A mensagem foi exibida: avisa o servidor.
                      this.marcarContextoAtualComoLido();

                  } else {
                      contexto.mensagens_nao_lidas =
                          Number(contexto.mensagens_nao_lidas || 0) + 1;
                  }

                  this.atualizarTotalNaoLidas();
              },

              async abrirConversa(conversa, assuntoId = null) {
                  const statusGeral =
                      conversa.mensagens_gerais_status ||
                      conversa.mensagens_gerais?.status ||
                      'inativo';

                  if (assuntoId === null && statusGeral !== 'ativo') {
                      this.conversaSelecionada = null;
                      this.chatIdAtivo = null;
                      this.assuntoSelecionadoId = null;
                      this.mensagens = [];
                      this.salvarEstadoChat();
                      return;
                  }

                  const numeroRequisicao = ++this.requisicaoMensagens;

                  this.conversaSelecionada = conversa;
                  this.assuntoSelecionadoId =
                      assuntoId === null ? null : Number(assuntoId);

                  this.cardNegociacaoAberto = false;
                  this.mensagens = [];
                  this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };
                  this.erroMensagens = '';
                  this.carregandoMensagens = true;
                  this.chatIdAtivo = Number(conversa.chat_id);
                  this.redistribuirPendentes(this.chaveAtual());
                  this.salvarEstadoChat();

                  const lista = this.$refs.listaMensagens;

                  if (lista) {
                      lista.style.visibility = 'hidden';
                      lista.scrollTop = 0;
                  }

                  try {
                      const url = new URL(
                          `/chat/${conversa.chat_id}/mensagens`,
                          window.location.origin
                      );

                      if (this.assuntoSelecionadoId !== null) {
                          url.searchParams.set('assunto_chat_id', this.assuntoSelecionadoId);
                      }

                      const resposta = await fetch(url, {
                          headers: {
                              'Accept': 'application/json',
                              'X-Requested-With': 'XMLHttpRequest'
                          }
                      });

                      const dados = await resposta.json();

                      // Outra conversa foi aberta enquanto esta carregava.
                      if (numeroRequisicao !== this.requisicaoMensagens) return;

                      if (!resposta.ok) {
                          throw new Error(
                              dados.message || 'Não foi possível carregar as mensagens.'
                          );
                      }

                      this.inscreverCanalGlobal(dados.chat_id);
                      this.mensagens = dados.mensagens || [];

                      this.marcadorNovasMensagens = {
                          primeiraId: dados.primeira_mensagem_nao_lida_id
                              ? Number(dados.primeira_mensagem_nao_lida_id)
                              : null,
                          quantidade: Number(dados.mensagens_nao_lidas || 0)
                      };

                      const mesclou = this.mesclarPendentes();

                      // Zera somente o contador do contexto aberto.
                      if (this.assuntoSelecionadoId === null) {
                          if (conversa.mensagens_gerais) {
                              conversa.mensagens_gerais.mensagens_nao_lidas = 0;
                          }
                      } else {
                          const assunto = conversa.assuntos?.find(
                              item => Number(item.id) === this.assuntoSelecionadoId
                          );

                          if (assunto) {
                              assunto.mensagens_nao_lidas = 0;
                          }
                      }

                      this.atualizarTotalNaoLidas();
                      this.$nextTick(() => this.rolarHistorico(true));

                      if (mesclou > 0) {
                          this.marcarContextoAtualComoLido();
                      }

                  } catch (erro) {
                      if (numeroRequisicao !== this.requisicaoMensagens) return;

                      console.error('Erro ao carregar mensagens:', erro);
                      this.erroMensagens = erro.message;
                  } finally {
                      if (numeroRequisicao === this.requisicaoMensagens) {
                          this.carregandoMensagens = false;
                      }
                  }

                  this.atualizarStatusOnline()

              },

              adicionarMensagem(mensagem) {
                  if (this.mensagens.some(
                      item => Number(item.id) === Number(mensagem.id)
                  )) {
                      return;
                  }

                  this.mensagens.push(mensagem);

                  const conversa = this.conversas.find(
                      item => Number(item.chat_id) === Number(mensagem.chat_id)
                  );

                  if (!conversa) return;

                  const assuntoId = mensagem.assunto_chat_id
                      ? Number(mensagem.assunto_chat_id)
                      : null;

                  const contexto = assuntoId === null
                      ? conversa.mensagens_gerais
                      : conversa.assuntos?.find(item => Number(item.id) === assuntoId);

                  const textoExibicao = (mensagem.conteudo || '').trim()
                    || (mensagem.imagem_url ? 'Foto enviada' : (mensagem.proposta ? 'Proposta mencionada' : ''));

                if (contexto) {
                    contexto.ultima_mensagem = textoExibicao;
                    contexto.ultima_mensagem_usuario = mensagem.usuario_id;
                    contexto.ultima_mensagem_data = mensagem.created_at;
                }

                conversa.ultima_mensagem = textoExibicao;
                conversa.ultima_mensagem_usuario = mensagem.usuario_id;
                conversa.ultima_mensagem_data = mensagem.created_at;
                conversa.ultima_mensagem_assunto_chat_id = assuntoId;
              },

              async enviarMensagem() {
                  const conteudo = this.mensagemNova.trim();

                  if (
                      !conteudo ||
                      !this.conversaSelecionada ||
                      this.enviandoMensagem
                  ) {
                      return;
                  }

                  this.enviandoMensagem = true;
                  this.erroMensagens = '';

                  try {
                      const resposta = await fetch(
                          `/chat/${this.conversaSelecionada.chat_id}/mensagens`,
                          {
                              method: 'POST',
                              headers: {
                                  'Content-Type': 'application/json',
                                  'Accept': 'application/json',
                                  'X-CSRF-TOKEN': this.csrfToken,
                                  'X-Requested-With': 'XMLHttpRequest'
                              },
                              body: JSON.stringify({
                                  conteudo: conteudo,
                                  assunto_chat_id: this.assuntoSelecionadoId
                              })
                          }
                      );

                      const dados = await resposta.json();

                      if (!resposta.ok) {
                          throw new Error(
                              dados.message || 'Não foi possível enviar a mensagem.'
                          );
                      }

                      this.adicionarMensagem(dados.mensagem);

                      const agoraIso = new Date().toISOString();
                      if (this.conversaSelecionada) {
                          this.conversaSelecionada.ultima_mensagem_data = agoraIso;
                      }
                      this.atualizarStatusOnline();

                      // O usuário respondeu: remove o divisor.
                      this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };

                      if (this.assuntoSelecionadoId === null) {
                          if (this.conversaSelecionada.mensagens_gerais) {
                              this.conversaSelecionada.mensagens_gerais.mensagens_nao_lidas = 0;
                          }
                      } else {
                          const assunto = this.conversaSelecionada.assuntos?.find(
                              item => Number(item.id) === Number(this.assuntoSelecionadoId)
                          );

                          if (assunto) {
                              assunto.mensagens_nao_lidas = 0;
                          }
                      }

                      this.atualizarTotalNaoLidas();
                      this.mensagemNova = '';

                      // Ao responder, tudo o que está na tela foi visto.
                      this.marcarContextoAtualComoLido();

                      this.$nextTick(() => this.rolarHistorico(true));

                  } catch (erro) {
                      console.error('Erro ao enviar mensagem:', erro);
                      this.erroMensagens = erro.message;
                  } finally {
                      this.enviandoMensagem = false;
                  }
              },

              // Avisa o servidor do maior ID que o usuário está vendo.
              async marcarContextoAtualComoLido() {
                  if (!this.conversaSelecionada || this.mensagens.length === 0) return;

                  const chatId = this.conversaSelecionada.chat_id;
                  const assuntoId = this.assuntoSelecionadoId;
                  const ateId = Math.max(...this.mensagens.map(item => Number(item.id)));

                  try {
                      const resposta = await fetch(`/chat/${chatId}/lidas`, {
                          method: 'POST',
                          // Garante que o aviso chegue mesmo se a página for trocada.
                          keepalive: true,
                          headers: {
                              'Content-Type': 'application/json',
                              'Accept': 'application/json',
                              'X-CSRF-TOKEN': this.csrfToken,
                              'X-Requested-With': 'XMLHttpRequest'
                          },
                          body: JSON.stringify({ ate_id: ateId, assunto_chat_id: assuntoId })
                      });

                      if (!resposta.ok) {
                          throw new Error('Não foi possível atualizar a leitura.');
                      }
                  } catch (erro) {
                      console.error('Erro ao marcar mensagens como lidas:', erro);
                  }
              },

              async voltarConversas() {
                  await this.marcarContextoAtualComoLido();

                  this.requisicaoMensagens++;
                  this.carregandoMensagens = false;
                  this.redistribuirPendentes();

                  this.conversaSelecionada = null;
                  this.chatIdAtivo = null;
                  this.assuntoSelecionadoId = null;
                  this.mensagens = [];
                  this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };
                  this.erroMensagens = '';
                  this.cardNegociacaoAberto = false;

                  this.atualizarTotalNaoLidas();
                  this.salvarEstadoChat();
              },

              estaPertoDoFinal() {
                  const lista = this.$refs.listaMensagens;

                  if (!lista) return true;

                  const distancia =
                      lista.scrollHeight - lista.scrollTop - lista.clientHeight;

                  return distancia <= 120;
              },

              rolarHistorico(forcar = false) {
                  const lista = this.$refs.listaMensagens;

                  if (!lista) return;

                  if (forcar) {
                      lista.scrollTop = lista.scrollHeight;
                  }

                  lista.style.visibility = 'visible';
              },

              textoPrevia(contexto) {
                  if (!contexto) return 'Nenhuma mensagem ainda';

                  const mensagem = contexto.ultima_mensagem || 'Nenhuma mensagem ainda';

                  return Number(contexto.ultima_mensagem_usuario) === Number(this.usuarioId)
                      ? `Você: ${mensagem}`
                      : mensagem;
              },

              formatarHoraLista(data) {
                  if (!data) return '';

                  const dataMensagem = new Date(data);

                  if (isNaN(dataMensagem.getTime())) return '';

                  const agora = new Date();

                  if (dataMensagem.toDateString() === agora.toDateString()) {
                      return dataMensagem.toLocaleTimeString('pt-BR', {
                          hour: '2-digit',
                          minute: '2-digit'
                      });
                  }

                  const ontem = new Date();
                  ontem.setDate(ontem.getDate() - 1);

                  if (dataMensagem.toDateString() === ontem.toDateString()) {
                      return 'Ontem';
                  }

                  return dataMensagem.toLocaleDateString('pt-BR', {
                      day: '2-digit',
                      month: '2-digit'
                  });
              },

              itensCaixaEntrada() {
                  const itens = [];

                  this.conversas.forEach(conversa => {
                      const geral = conversa.mensagens_gerais || {};

                      const statusGeral =
                          conversa.mensagens_gerais_status || geral.status || 'inativo';

                      if (statusGeral === 'ativo') {
                          itens.push({
                              chave: `${conversa.chat_id}-geral`,
                              conversa: conversa,
                              assuntoId: null,
                              participante: conversa.participante,
                              titulo: 'Mensagens gerais',
                              imagem: null,
                              contexto: geral,
                              data: geral.ultima_mensagem_data,
                              naoLidas: Number(geral.mensagens_nao_lidas || 0),
                          });
                      }

                      (conversa.assuntos || []).forEach(assunto => {
                          itens.push({
                              chave: `${conversa.chat_id}-assunto-${assunto.id}`,
                              conversa: conversa,
                              assuntoId: Number(assunto.id),
                              participante: conversa.participante,
                              titulo: assunto.produtos?.[0]?.nome || assunto.titulo,
                              imagem: assunto.produtos?.[0]?.imagem || null,
                              contexto: assunto,
                              data: assunto.ultima_mensagem_data,
                              naoLidas: Number(assunto.mensagens_nao_lidas || 0),
                          });
                      });
                  });

                  return itens.sort((a, b) => {
                      const dataA = a.data ? new Date(a.data).getTime() : 0;
                      const dataB = b.data ? new Date(b.data).getTime() : 0;

                      return dataB - dataA;
                  });
              },

              formatarDataHora(data) {
                  if (!data) return '';

                  const dataMensagem = new Date(data);

                  if (isNaN(dataMensagem.getTime())) return '';

                  return dataMensagem.toLocaleString('pt-BR', {
                      day: '2-digit',
                      month: '2-digit',
                      year: 'numeric',
                      hour: '2-digit',
                      minute: '2-digit',
                      hour12: false
                  }).replace(',', ' às');
              },

              atualizarStatusOnline() {
                  if (!this.conversaSelecionada) {
                      this.participanteOnline = false;
                      return;
                  }

                  const timestamp = this.conversaSelecionada.participante_online_em
                      || this.conversaSelecionada.ultima_mensagem_data;

                  if (!timestamp) {
                      this.participanteOnline = false;
                      return;
                  }

                  const diffMs = Date.now() - new Date(timestamp).getTime();
                  // Tolerância de 60s (1 min) para ficar mais reativo
                  this.participanteOnline = !isNaN(diffMs) && diffMs >= 0 && diffMs <= 60000;
              },

              async enviarPingPresenca() {
                  try {
                      await fetch('/chat/presenca', {
                          method: 'POST',
                          keepalive: true,
                          headers: {
                              'Accept': 'application/json',
                              'X-CSRF-TOKEN': this.csrfToken,
                              'X-Requested-With': 'XMLHttpRequest'
                          }
                      });
                  } catch (e) {
                      // ignora falha de rede momentânea
                  }
              },

              iniciarMonitoramentoPresenca() {
                  this.enviarPingPresenca();
                  this.atualizarStatusOnline();
                  clearInterval(this.timerPresenca);

                  this.timerPresenca = setInterval(async () => {
                      await this.enviarPingPresenca();

                      if (!this.carregando && !this.carregandoMensagens) {
                          try {
                              const resp = await fetch(this.urlConversas, {
                                  headers: {
                                      'Accept': 'application/json',
                                      'X-Requested-With': 'XMLHttpRequest'
                                  }
                              });

                              if (resp.ok) {
                                  const listaAtualizada = await resp.json();
                                  this.conversas = listaAtualizada;
                                  this.atualizarTotalNaoLidas();

                                  if (this.conversaSelecionada) {
                                      const atual = listaAtualizada.find(
                                          c => Number(c.chat_id) === Number(this.conversaSelecionada.chat_id)
                                      );

                                      if (atual) {
                                          this.conversaSelecionada.participante_online_em = atual.participante_online_em;
                                          this.conversaSelecionada.participante_foto = atual.participante_foto;
                                          this.conversaSelecionada.participante = atual.participante;
                                          this.conversaSelecionada.mensagens_gerais_status = atual.mensagens_gerais_status;
                                      }
                                  }
                              }
                          } catch (e) {}
                      }

                      this.atualizarStatusOnline();
                  }, 10000);
              },

              iniciarPressaoBotaoChat() {
                  this.pressionouLongo = false;
                  clearTimeout(this.timerPressaoLonga);

                  this.timerPressaoLonga = setTimeout(() => {
                      this.pressionouLongo = true;
                      window.location.assign(this.urlChatIndex);
                  }, 500);
              },

              cancelarPressaoBotaoChat() {
                  clearTimeout(this.timerPressaoLonga);
                  this.timerPressaoLonga = null;
              },

              aoClicarBotaoChat() {
                  if (this.pressionouLongo) {
                      this.pressionouLongo = false;
                      return;
                  }
                  this.abrirChat();
              },

              urlAbrirNoChat(mensagem) {
                const params = new URLSearchParams();
                params.set('chat_id', mensagem.chat_id);

                if (mensagem.assunto_chat_id !== null && mensagem.assunto_chat_id !== undefined) {
                    params.set('assunto_chat_id', mensagem.assunto_chat_id);
                }

                return `/chat?${params.toString()}`;
            },

            urlPropostaNaNegociacao(mensagem) {
                const proposta = mensagem?.proposta;
                if (!proposta || !proposta.negociacao_id) return '#';

                return `/negociacoes/${proposta.negociacao_id}?destaque_proposta=${proposta.id}#proposta-${proposta.id}`;
            }
          };
      };
      </script>

      <div
        id="copav-chat-global"
        class="fixed bottom-5 right-5 z-[100]"
        x-data="chatFlutuante()"
        x-init="inicializarChat()"
        x-cloak
    >
        <!-- Botão flutuante -->
        <button
            type="button"
            data-chat-toggle
            @pointerdown="iniciarPressaoBotaoChat()"
            @pointerup="cancelarPressaoBotaoChat()"
            @pointerleave="cancelarPressaoBotaoChat()"
            @pointercancel="cancelarPressaoBotaoChat()"
            @click="aoClicarBotaoChat()"
            class="relative flex h-14 w-14 items-center justify-center rounded-full bg-[#236350] text-white shadow-lg transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
            title="Clique para abrir · Segure para ir ao chat completo"
        >
            <span class="material-symbols-outlined text-3xl">chat</span>

            <span
                id="copav-chat-contador"
                x-show="totalNaoLidas > 0"
                x-text="totalNaoLidas > 99 ? '99+' : totalNaoLidas"
                x-cloak
                class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200"
            ></span>
        </button>

        <!-- Janela do chat -->
        <section
            x-show="chatAberto"
            x-transition
            @click.outside="
                if (!$event.target.closest('[data-chat-toggle]')) {
                    chatAberto = false;
                    salvarEstadoChat();
                }
            "
            class="absolute bottom-16 right-0 flex h-[min(560px,75vh)] w-[min(370px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            style="display: none;"
        >
            <!-- Cabeçalho -->
            <div class="flex min-h-[68px] items-center justify-between bg-[#1B4D3E] px-4 py-3 text-white dark:bg-slate-950 dark:border-b dark:border-slate-800">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <button
                        x-show="conversaSelecionada"
                        @click="voltarConversas()"
                        type="button"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-0 bg-transparent p-0 text-white transition-colors hover:bg-white/10"
                        aria-label="Voltar às conversas"
                    >
                        <span class="material-symbols-outlined text-[23px] leading-none">
                            arrow_back
                        </span>
                    </button>

                    <!-- Avatar com indicador de presença -->
                    <div class="relative flex h-10 w-10 shrink-0 items-center justify-center">
                        <template x-if="conversaSelecionada && conversaSelecionada.participante_foto">
                            <img
                                :src="conversaSelecionada.participante_foto"
                                :alt="conversaSelecionada.participante || 'Participante'"
                                class="h-10 w-10 rounded-full border border-white/20 object-cover"
                                @@error="$event.target.remove()"
                            >
                        </template>

                        <div
                            x-show="!conversaSelecionada || !conversaSelecionada.participante_foto"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 font-semibold text-white"
                        >
                            <span
                                x-show="!conversaSelecionada"
                                class="material-symbols-outlined text-[23px] leading-none"
                            >
                                forum
                            </span>
                            <span
                                x-show="conversaSelecionada"
                                x-cloak
                                class="text-sm uppercase"
                                x-text="(conversaSelecionada?.participante || '?').trim().charAt(0)"
                            ></span>
                        </div>

                        <span
                            x-show="conversaSelecionada"
                            x-cloak
                            :title="participanteOnline ? 'Online' : 'Offline'"
                            class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-[#236350] transition-colors dark:border-slate-950"
                            :class="participanteOnline ? 'bg-emerald-400' : 'bg-gray-300/80 dark:bg-slate-600'"
                        ></span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3
                            class="truncate font-semibold"
                            x-text="conversaSelecionada ? conversaSelecionada.participante : 'Mensagens'"
                        ></h3>

                        <p
                            class="truncate text-xs text-white/70 dark:text-slate-400"
                            x-text="conversaSelecionada ? (participanteOnline ? 'Online' : 'Conversa') : 'Suas conversas'"
                        ></p>
                    </div>
                </div>

                <!-- Ações do cabeçalho -->
                <div class="ml-3 flex shrink-0 items-center gap-1">
                    <a
                        :href="conversaSelecionada
                            ? `/chat?chat_id=${conversaSelecionada.chat_id}${
                                assuntoSelecionadoId !== null
                                    ? `&assunto_chat_id=${assuntoSelecionadoId}`
                                    : ''
                            }`
                            : '{{ route('chat') }}'"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
                        title="Abrir no chat completo"
                        aria-label="Abrir no chat completo"
                    >
                        <span class="material-symbols-outlined text-[22px] leading-none">
                            open_in_new
                        </span>
                    </a>
                </div>
            </div>

            <!-- Acesso às negociações do assunto -->
            <div
                x-show="
                    conversaSelecionada &&
                    assuntoSelecionadoId !== null &&
                    (
                        conversaSelecionada?.assuntos?.find(
                            item => Number(item.id) === Number(assuntoSelecionadoId)
                        )?.links_negociacoes || []
                    ).length > 0
                "
                x-cloak
                class="shrink-0 border-b border-gray-200 bg-white px-4 py-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <button
                    type="button"
                    @click="cardNegociacaoAberto = !cardNegociacaoAberto"
                    class="flex w-full items-center justify-between rounded-lg px-2 py-2 text-sm font-medium text-[#236350] transition hover:bg-[#E5EFEA]/60 dark:text-emerald-400 dark:hover:bg-slate-800"
                >
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[19px]">
                            handshake
                        </span>
                        Negociações vinculadas
                    </span>

                    <span
                        class="material-symbols-outlined text-[20px] transition-transform"
                        :class="cardNegociacaoAberto ? 'rotate-180' : ''"
                    >
                        expand_more
                    </span>
                </button>

                <div
                    x-show="cardNegociacaoAberto"
                    x-transition
                    x-cloak
                    class="mt-1 space-y-2 pb-2"
                >
                    <template
                        x-for="negociacao in (
                            conversaSelecionada?.assuntos?.find(
                                item => Number(item.id) === Number(assuntoSelecionadoId)
                            )?.links_negociacoes || []
                        )"
                        :key="negociacao.id"
                    >
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined mt-0.5 text-[20px] text-[#236350] dark:text-emerald-400">
                                    handshake
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p
                                        class="text-sm font-semibold text-gray-800 dark:text-slate-100"
                                        x-text="negociacao.titulo"
                                    ></p>

                                    <p
                                        class="mt-1 truncate text-xs text-gray-500 dark:text-slate-400"
                                        x-text="negociacao.produto"
                                    ></p>
                                </div>
                            </div>

                            <a
                                :href="negociacao.url"
                                class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-[#236350] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                            >
                                <span class="material-symbols-outlined text-[17px]">
                                    open_in_new
                                </span>
                                Acessar negociação
                            </a>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Lista de conversas -->
            <div
                x-show="!conversaSelecionada"
                class="min-h-0 flex-1 overflow-y-auto bg-white dark:bg-slate-900"
            >
                <div
                    x-show="carregando"
                    class="p-6 text-center text-sm text-gray-500 dark:text-slate-400"
                >
                    Carregando conversas...
                </div>

                <div
                    x-show="erro"
                    class="p-5 text-center text-sm text-red-600 dark:text-red-400"
                    x-text="erro"
                ></div>

                <template
                    x-for="item in itensCaixaEntrada()"
                    :key="item.chave"
                >
                    <button
                        type="button"
                        @click="abrirConversa(item.conversa, item.assuntoId)"
                        class="flex w-full items-center gap-3 border-b border-gray-100 px-4 py-3 text-left transition hover:bg-gray-50 dark:border-slate-800 dark:hover:bg-slate-800/70"
                    >
                        <template x-if="item.imagem">
                            <img
                                :src="item.imagem"
                                :alt="item.titulo"
                                class="h-10 w-10 shrink-0 rounded-full object-cover dark:border dark:border-slate-700"
                            >
                        </template>

                        <template x-if="!item.imagem">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/70 dark:text-emerald-300">
                                <span
                                    class="material-symbols-outlined text-[21px]"
                                    x-text="item.assuntoId === null ? 'forum' : 'inventory_2'"
                                ></span>
                            </div>
                        </template>

                        <div class="min-w-0 flex-1">
                            <div class="flex min-w-0 items-center justify-between gap-2">
                                <p
                                    class="truncate text-sm font-semibold text-gray-800 dark:text-slate-100"
                                    x-text="item.participante"
                                ></p>

                                <span
                                    class="shrink-0 text-[10px] text-gray-400 dark:text-slate-500"
                                    x-text="formatarHoraLista(item.data)"
                                ></span>
                            </div>

                            <p
                                class="mt-0.5 truncate text-xs font-medium text-[#236350] dark:text-emerald-400"
                                x-text="item.titulo"
                            ></p>

                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p
                                    class="truncate text-xs text-gray-500 dark:text-slate-400"
                                    x-text="textoPrevia(item.contexto)"
                                ></p>

                                <span
                                    x-show="item.naoLidas > 0"
                                    class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200"
                                    x-text="item.naoLidas > 99 ? '99+' : item.naoLidas"
                                ></span>
                            </div>
                        </div>
                    </button>
                </template>

                <div
                    x-show="!carregando && conversas.length === 0 && !erro"
                    class="px-5 py-12 text-center"
                >
                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-slate-600">
                        forum
                    </span>

                    <p class="mt-2 text-sm text-gray-500 dark:text-slate-400">
                        Você ainda não possui conversas.
                    </p>
                </div>
            </div>

            <!-- Conversa selecionada -->
            <div
                x-show="conversaSelecionada"
                class="flex min-h-0 flex-1 flex-col bg-[#f5f5f0] dark:bg-slate-950/70"
                style="display: none;"
            >
                <div
                    x-ref="listaMensagens"
                    class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-5 sm:px-6"
                    style="visibility: hidden;"
                >
                    <div
                        x-show="carregandoMensagens"
                        class="py-8 text-center text-sm text-gray-500 dark:text-slate-400"
                    >
                        Carregando mensagens...
                    </div>

                    <div
                        x-show="erroMensagens"
                        class="rounded-lg bg-red-50 p-3 text-center text-sm text-red-600 dark:bg-red-950/60 dark:text-red-300"
                        x-text="erroMensagens"
                    ></div>

                    <template x-for="mensagem in mensagens" :key="mensagem.id">
                        <div class="w-full">
                            <!-- Divisor de novas mensagens -->
                            <div
                                x-show="
                                    marcadorNovasMensagens.primeiraId !== null &&
                                    Number(mensagem.id) === marcadorNovasMensagens.primeiraId
                                "
                                class="flex items-center gap-3 py-3"
                            >
                                <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-600"></div>

                                <span class="flex h-5 min-w-5 shrink-0 items-center justify-center gap-1 rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-2 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200">
                                    Novas mensagens:
                                    <span x-text="marcadorNovasMensagens.quantidade"></span>
                                </span>

                                <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-600"></div>
                            </div>

                            <!-- Mensagem -->
                            <div
                                class="flex"
                                :class="Number(mensagem.usuario_id) === usuarioId
                                    ? 'justify-end'
                                    : 'justify-start'"
                            >
                                <div
                                    class="max-w-[85%] rounded-2xl px-3 py-2 shadow-sm"
                                    :class="Number(mensagem.usuario_id) === usuarioId
                                        ? 'rounded-br-sm bg-[#d9f2df] text-gray-800 dark:bg-emerald-900/75 dark:text-emerald-50'
                                        : 'rounded-bl-sm bg-white text-gray-800 dark:bg-slate-800 dark:text-slate-100'"
                                >
                                    <template x-if="mensagem.proposta">
                                        <a
                                            :href="mensagem.proposta.negociacao_id
                                                ? `/negociacoes/${encodeURIComponent(mensagem.proposta.negociacao_id)}?destaque_proposta=${encodeURIComponent(mensagem.proposta.id)}#card-proposta-${encodeURIComponent(mensagem.proposta.id)}`
                                                : '#'"
                                            class="mb-1.5 block rounded-lg border-l-4 border-[#236350] bg-black/5 px-2.5 py-1.5 text-[11px] transition hover:bg-black/10 dark:border-emerald-400 dark:bg-white/5 dark:hover:bg-white/10"
                                            title="Ver proposta na negociação"
                                        >
                                            <p
                                                class="font-bold text-[#1B4D3E] dark:text-emerald-300"
                                                x-text="`Proposta aceita #${mensagem.proposta.id} · ${mensagem.proposta.produto || 'Proposta'}`"
                                            ></p>
                                            <p
                                                class="mt-0.5 text-gray-600 dark:text-slate-300"
                                                x-text="`Qtd: ${mensagem.proposta.quantidade} ${mensagem.proposta.unidade || ''} · R$ ${Number(mensagem.proposta.valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"
                                            ></p>
                                        </a>
                                    </template>

                                    <template x-if="mensagem.imagem_url || mensagem.imagem">
                                        <img
                                            :src="mensagem.imagem_url || (String(mensagem.imagem).startsWith('http') ? mensagem.imagem : `/storage/${String(mensagem.imagem).replace(/^\/?(storage\/)?/, '')}`)"
                                            alt="Foto enviada"
                                            class="mb-1.5 max-h-48 max-w-full rounded-xl object-cover"
                                            loading="lazy"
                                            @@error="$event.target.remove()"
                                        >
                                    </template>

                                    <p
                                        class="whitespace-pre-wrap wrap-break-words text-sm"
                                        x-text="mensagem.conteudo"
                                    ></p>

                                    <p
                                        class="mt-1 text-right text-[10px] font-medium text-gray-500 dark:text-slate-400"
                                        x-text="formatarDataHora(mensagem.created_at)"
                                    ></p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="!carregandoMensagens && mensagens.length === 0 && !erroMensagens"
                        class="py-8 text-center text-sm text-gray-400 dark:text-slate-500"
                    >
                        Nenhuma mensagem ainda. Inicie a conversa!
                    </div>
                </div>

                <form
                    @submit.prevent="enviarMensagem()"
                    class="flex shrink-0 items-end gap-2 border-t border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900"
                >
                    <textarea
                        x-model="mensagemNova"
                        @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); enviarMensagem(); }"
                        rows="1"
                        maxlength="5000"
                        placeholder="Digite sua mensagem..."
                        class="h-11 min-h-11 flex-1 resize-none rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 caret-[#236350] outline-none transition focus:border-[#236350] focus:ring-1 focus:ring-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:caret-emerald-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                    ></textarea>

                    <button
                        type="submit"
                        :disabled="!mensagemNova.trim() || enviandoMensagem"
                        class="flex h-11 w-11 shrink-0 items-center justify-center self-end rounded-xl bg-[#236350] text-white transition hover:bg-[#1B4D3E] disabled:cursor-not-allowed disabled:opacity-40 dark:bg-emerald-700 dark:hover:bg-emerald-600"
                        aria-label="Enviar mensagem"
                    >
                        <span
                            x-show="!enviandoMensagem"
                            class="material-symbols-outlined"
                        >send</span>

                        <span
                            x-show="enviandoMensagem"
                            class="material-symbols-outlined animate-spin"
                        >progress_activity</span>
                    </button>
                </form>
            </div>
        </section>
    </div>

    @endauth
    @endunless

    {{-- Botão Flutuante de Acessibilidade (Explicação por Áudio) --}}
    <div class="fixed bottom-5 left-5 z-50">
        <button
            type="button"
            id="btn-acessibilidade-audio"
            aria-pressed="false"
            aria-label="Ativar modo de áudio explicativo dos botões"
            title="Ativar ou desativar explicação por áudio ao clicar nos botões"
            data-audio-ignore="true"
            class="group flex items-center gap-2.5 px-4 py-3 rounded-full shadow-lg border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] text-gray-800 dark:text-gray-100 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-200 cursor-pointer"
        >
            <span
                id="icone-acessibilidade-audio"
                class="material-symbols-outlined text-xl text-[#236350] dark:text-emerald-400 leading-none"
            >
                hearing
            </span>
            <span
                id="texto-acessibilidade-audio"
                class="text-xs sm:text-sm font-semibold whitespace-nowrap"
            >
                Áudio de ajuda
            </span>
        </button>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnToggle = document.getElementById('btn-acessibilidade-audio');
        const textoToggle = document.getElementById('texto-acessibilidade-audio');
        const iconeToggle = document.getElementById('icone-acessibilidade-audio');

        if (!btnToggle) return;

        const suportaVoz = 'speechSynthesis' in window && typeof SpeechSynthesisUtterance !== 'undefined';
        let modoAudioAtivo = false;
        let ultimoElementoDestacado = null;

        // Pré-carrega as vozes no navegador (Chrome/Edge carregam de forma assíncrona)
        if (suportaVoz) {
            window.speechSynthesis.getVoices();
            window.speechSynthesis.onvoiceschanged = function () {
                window.speechSynthesis.getVoices();
            };
        }

        function falar(mensagem) {
            if (!mensagem) return;

            if (!suportaVoz) {
                alert(mensagem);
                return;
            }

            window.speechSynthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(mensagem);
            utterance.lang = 'pt-BR';
            utterance.rate = 1.02;
            utterance.pitch = 1;

            const vozes = window.speechSynthesis.getVoices();
            const vozPt = vozes.find(v => v.lang && v.lang.toLowerCase().startsWith('pt-br'))
                || vozes.find(v => v.lang && v.lang.toLowerCase().startsWith('pt'));

            if (vozPt) {
                utterance.voice = vozPt;
            }

            window.speechSynthesis.speak(utterance);
        }

        function destacarElemento(elemento) {
            if (ultimoElementoDestacado) {
                ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
            }
            elemento.classList.add('ring-2', 'ring-amber-400', 'ring-offset-2');
            ultimoElementoDestacado = elemento;
        }

        function atualizarEstadoBotao() {
            btnToggle.setAttribute('aria-pressed', modoAudioAtivo ? 'true' : 'false');

            if (textoToggle) {
                textoToggle.textContent = modoAudioAtivo
                    ? 'Áudio ativo (clique para sair)'
                    : 'Áudio de ajuda';
            }

            if (iconeToggle) {
                iconeToggle.textContent = modoAudioAtivo ? 'volume_up' : 'hearing';
                iconeToggle.classList.toggle('text-white', modoAudioAtivo);
                iconeToggle.classList.toggle('text-[#236350]', !modoAudioAtivo);
                iconeToggle.classList.toggle('dark:text-emerald-400', !modoAudioAtivo);
            }

            if (modoAudioAtivo) {
                btnToggle.classList.remove('bg-white', 'dark:bg-[#111827]', 'text-gray-800', 'dark:text-gray-100');
                btnToggle.classList.add('bg-[#236350]', 'text-white', 'ring-4', 'ring-emerald-500/30');
            } else {
                btnToggle.classList.add('bg-white', 'dark:bg-[#111827]', 'text-gray-800', 'dark:text-gray-100');
                btnToggle.classList.remove('bg-[#236350]', 'text-white', 'ring-4', 'ring-emerald-500/30');

                if (ultimoElementoDestacado) {
                    ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
                    ultimoElementoDestacado = null;
                }
            }
        }

        btnToggle.addEventListener('click', function () {
            modoAudioAtivo = !modoAudioAtivo;
            atualizarEstadoBotao();

            if (modoAudioAtivo) {
                falar('Modo de áudio ativado. Clique em qualquer botão ou link da página para ouvir o que ele faz.');
            } else if (suportaVoz) {
                window.speechSynthesis.cancel();
            }
        });

        // Intercepta qualquer clique na página antes da ação padrão (fase de captura = true)
        document.addEventListener('click', function (event) {
            if (!modoAudioAtivo) return;

            if (event.target.closest('#btn-acessibilidade-audio, [data-audio-ignore="true"]')) {
                return;
            }

            const alvo = event.target.closest('button, a[href], [role="button"], [data-audio-desc]');
            if (!alvo) return;

            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();

            destacarElemento(alvo);

            const textoBotao = alvo.innerText ? alvo.innerText.replace(/\s+/g, ' ').trim() : '';
            const descricao =
                alvo.getAttribute('data-audio-desc') ||
                alvo.getAttribute('aria-label') ||
                alvo.getAttribute('title') ||
                (textoBotao ? `Botão ${textoBotao}.` : 'Botão de ação.');

            falar(descricao);
        }, true);
    });
    </script>

    @stack('scripts')
  </body>
</html>