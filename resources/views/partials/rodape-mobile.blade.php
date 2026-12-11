@php
    $usuarioLogado = auth()->user();
    $ehFornecedor = (bool) ($isFornecedorLayout ?? $isFornecedor ?? false);
    $ehAdmin = (bool) ($isAdminLayout ?? $isAdmin ?? false);
    $podeGerir = auth()->check() && ($ehFornecedor || $ehAdmin);
    $fornecedorUsuario = $usuarioLogado?->fornecedor;
    $rotaPerfilComercial = (\Illuminate\Support\Facades\Route::has('fornecedores.show') && $fornecedorUsuario)
        ? route('fornecedores.show', $fornecedorUsuario)
        : (\Illuminate\Support\Facades\Route::has('fornecedores.create') ? route('fornecedores.create') : '#');

    $itemAtivo = 'font-bold text-[#236350] dark:text-emerald-400 tema-escuro:text-emerald-400';
    $itemInativo = 'font-medium text-gray-500 dark:text-slate-400 tema-escuro:text-slate-400 hover:text-[#236350] dark:hover:text-emerald-300';
    $classeBaseLink = 'relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-xs transition-colors';

    $segundoItem = auth()->check()
        ? ($podeGerir
            ? ['rota' => 'ofertas.index', 'padrao' => 'ofertas.*', 'icone' => 'inventory_2', 'rotulo' => 'Ofertas']
            : ['rota' => 'categorias.index', 'padrao' => 'categorias.*', 'icone' => 'category', 'rotulo' => 'Categorias'])
        : ['rota' => 'categorias.index', 'padrao' => 'categorias.*', 'icone' => 'category', 'rotulo' => 'Categorias'];

    $terceiroItem = auth()->check()
        ? ['rota' => 'chat', 'padrao' => 'chat*', 'icone' => 'chat', 'rotulo' => 'Chat', 'badge' => 'badge-chat-rodape']
        : ['rota' => 'buscar', 'padrao' => 'buscar', 'icone' => 'search', 'rotulo' => 'Explorar'];

    $quintoItem = auth()->check()
        ? ['rota' => 'profile.show', 'padrao' => 'profile.*', 'icone' => 'person', 'rotulo' => 'Perfil']
        : ['rota' => 'register', 'padrao' => 'register', 'icone' => 'person_add', 'rotulo' => 'Conta'];

    $negociacoesAtivo = request()->routeIs('negociacoes.*') || request()->routeIs('vendas.*') || request()->routeIs('compras.*');
    $perfilOuFornecedorAtivo = request()->routeIs('profile.*') || request()->routeIs('fornecedores.*');
@endphp

<nav
    x-data="{ menuAberto: null }"
    @keydown.escape.window="menuAberto = null"
    @click.outside="menuAberto = null"
    aria-label="Navegação rápida mobile"
    class="rodape-safe-area fixed inset-x-0 bottom-0 z-40 border-t-2 border-[#236350] bg-white/95 px-1.5 pt-1 backdrop-blur-md transition-colors dark:border-emerald-600 dark:bg-slate-900/95 tema-escuro:border-emerald-600 tema-escuro:bg-slate-900/95 md:hidden"
>
    @auth
        {{-- Menu suspenso de Compras e Vendas (apenas quem pode gerir) --}}
        @if($podeGerir)
            <div
                x-show="menuAberto === 'pedidos'"
                x-transition.opacity.duration.150ms
                data-audio-ignore="true"
                class="absolute bottom-full right-16 mb-2.5 w-52 overflow-hidden rounded-2xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-800 tema-escuro:border-slate-700 tema-escuro:bg-slate-800"
                style="display: none;"
            >
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('negociacoes.compras') ? route('negociacoes.compras') : '#' }}"
                    @click="menuAberto = null"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-emerald-50 hover:text-[#236350] dark:text-slate-200 dark:hover:bg-slate-700/80 dark:hover:text-emerald-400"
                >
                    <span class="material-symbols-outlined text-lg text-[#236350] dark:text-emerald-400" aria-hidden="true">shopping_bag</span>
                    <span>Minhas Compras</span>
                </a>

                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('negociacoes.vendas') ? route('negociacoes.vendas') : ( \Illuminate\Support\Facades\Route::has('ofertas.index') ? route('ofertas.index') : '#' ) }}"
                    @click="menuAberto = null"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-emerald-50 hover:text-[#236350] dark:text-slate-200 dark:hover:bg-slate-700/80 dark:hover:text-emerald-400"
                >
                    <span class="material-symbols-outlined text-lg text-[#236350] dark:text-emerald-400" aria-hidden="true">point_of_sale</span>
                    <span>Minhas Vendas</span>
                </a>
            </div>

            {{-- Menu suspenso de Perfil e Perfil Comercial (apenas quem pode gerir) --}}
            <div
                x-show="menuAberto === 'perfil'"
                x-transition.opacity.duration.150ms
                data-audio-ignore="true"
                class="absolute bottom-full right-2 mb-2.5 w-52 overflow-hidden rounded-2xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-800 tema-escuro:border-slate-700 tema-escuro:bg-slate-800"
                style="display: none;"
            >
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('profile.show') ? route('profile.show') : '#' }}"
                    @click="menuAberto = null"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-emerald-50 hover:text-[#236350] dark:text-slate-200 dark:hover:bg-slate-700/80 dark:hover:text-emerald-400"
                >
                    <span class="material-symbols-outlined text-lg text-[#236350] dark:text-emerald-400" aria-hidden="true">person</span>
                    <span>Perfil</span>
                </a>

                <a
                    href="{{ $rotaPerfilComercial }}"
                    @click="menuAberto = null"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-emerald-50 hover:text-[#236350] dark:text-slate-200 dark:hover:bg-slate-700/80 dark:hover:text-emerald-400"
                >
                    <span class="material-symbols-outlined text-lg text-[#236350] dark:text-emerald-400" aria-hidden="true">store</span>
                    <span>Perfil Comercial</span>
                </a>
            </div>
        @endif
    @endauth

    <div class="grid grid-cols-5 items-center text-center">
        {{-- 1. Início --}}
        @php $ativoInicio = request()->routeIs('home'); @endphp
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/') }}"
            @if($ativoInicio) aria-current="page" @endif
            class="{{ $classeBaseLink }} {{ $ativoInicio ? $itemAtivo : $itemInativo }}"
        >
            <span class="material-symbols-outlined text-xl" aria-hidden="true">storefront</span>
            <span>Início</span>
        </a>

        {{-- 2. Ofertas / Categorias --}}
        @php $ativoSegundo = request()->routeIs($segundoItem['padrao']); @endphp
        <a
            href="{{ \Illuminate\Support\Facades\Route::has($segundoItem['rota']) ? route($segundoItem['rota']) : '#' }}"
            @if($ativoSegundo) aria-current="page" @endif
            class="{{ $classeBaseLink }} {{ $ativoSegundo ? $itemAtivo : $itemInativo }}"
        >
            <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $segundoItem['icone'] }}</span>
            <span>{{ $segundoItem['rotulo'] }}</span>
        </a>

        {{-- 3. Chat / Explorar --}}
        @php $ativoTerceiro = request()->routeIs($terceiroItem['padrao']); @endphp
        <a
            href="{{ \Illuminate\Support\Facades\Route::has($terceiroItem['rota']) ? route($terceiroItem['rota']) : '#' }}"
            @if($ativoTerceiro) aria-current="page" @endif
            class="{{ $classeBaseLink }} {{ $ativoTerceiro ? $itemAtivo : $itemInativo }}"
        >
            <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $terceiroItem['icone'] }}</span>
            <span>{{ $terceiroItem['rotulo'] }}</span>

            @if(!empty($terceiroItem['badge']))
                <span
                    id="{{ $terceiroItem['badge'] }}"
                    class="hidden absolute top-1 right-3 h-4 min-w-4 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300 tema-escuro:border-emerald-700/60 tema-escuro:bg-emerald-950 tema-escuro:text-emerald-300"
                ></span>
            @endif
        </a>

        {{-- 4. Pedidos (seletor só para quem pode gerir; cliente vai direto para compras) --}}
        @auth
            @if($podeGerir)
                <button
                    type="button"
                    @click="menuAberto = menuAberto === 'pedidos' ? null : 'pedidos'"
                    :aria-expanded="menuAberto === 'pedidos'"
                    aria-label="Abrir menu de compras e vendas"
                    data-audio-desc="Abre o menu de compras e vendas."
                    class="{{ $classeBaseLink }} {{ $negociacoesAtivo ? $itemAtivo : $itemInativo }} cursor-pointer"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">receipt_long</span>
                    <span>Pedidos</span>
                </button>
            @else
                @php $ativoPedidosDireto = request()->routeIs('negociacoes.compras') || $negociacoesAtivo; @endphp
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('negociacoes.compras') ? route('negociacoes.compras') : '#' }}"
                    @if($ativoPedidosDireto) aria-current="page" @endif
                    class="{{ $classeBaseLink }} {{ $ativoPedidosDireto ? $itemAtivo : $itemInativo }}"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">receipt_long</span>
                    <span>Pedidos</span>
                </a>
            @endif
        @else
            <a
                href="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#' }}"
                class="{{ $classeBaseLink }} {{ request()->routeIs('login') ? $itemAtivo : $itemInativo }}"
            >
                <span class="material-symbols-outlined text-xl" aria-hidden="true">login</span>
                <span>Entrar</span>
            </a>
        @endauth

        {{-- 5. Perfil / Perfil Comercial (seletor só para quem pode gerir; cliente vai direto para perfil) --}}
        @auth
            @if($podeGerir)
                <button
                    type="button"
                    @click="menuAberto = menuAberto === 'perfil' ? null : 'perfil'"
                    :aria-expanded="menuAberto === 'perfil'"
                    aria-label="Abrir menu de perfil e perfil comercial"
                    data-audio-desc="Abre o menu de perfil e perfil comercial."
                    class="{{ $classeBaseLink }} {{ $perfilOuFornecedorAtivo ? $itemAtivo : $itemInativo }} cursor-pointer"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $quintoItem['icone'] }}</span>
                    <span>{{ $quintoItem['rotulo'] }}</span>
                </button>
            @else
                @php $ativoQuinto = request()->routeIs($quintoItem['padrao']); @endphp
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has($quintoItem['rota']) ? route($quintoItem['rota']) : '#' }}"
                    @if($ativoQuinto) aria-current="page" @endif
                    class="{{ $classeBaseLink }} {{ $ativoQuinto ? $itemAtivo : $itemInativo }}"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $quintoItem['icone'] }}</span>
                    <span>{{ $quintoItem['rotulo'] }}</span>
                </a>
            @endif
        @else
            <a
                href="{{ \Illuminate\Support\Facades\Route::has($quintoItem['rota']) ? route($quintoItem['rota']) : '#' }}"
                class="{{ $classeBaseLink }} {{ request()->routeIs($quintoItem['padrao']) ? $itemAtivo : $itemInativo }}"
            >
                <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $quintoItem['icone'] }}</span>
                <span>{{ $quintoItem['rotulo'] }}</span>
            </a>
        @endauth
    </div>
</nav>