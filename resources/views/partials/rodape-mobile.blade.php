@php
    $itemAtivo = 'font-bold text-[#236350] dark:text-emerald-400 tema-escuro:text-emerald-400';
    $itemInativo = 'font-medium text-gray-500 dark:text-slate-400 tema-escuro:text-slate-400 hover:text-[#236350] dark:hover:text-emerald-300';
    $classeBaseLink = 'relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-xs transition-colors';

    $segundoItem = auth()->check()
        ? (($isFornecedorLayout || $isAdminLayout)
            ? ['rota' => 'ofertas.index', 'padrao' => 'ofertas.*', 'icone' => 'inventory_2', 'rotulo' => 'Ofertas']
            : ['rota' => 'negociacoes.compras', 'padrao' => 'negociacoes.*', 'icone' => 'shopping_bag', 'rotulo' => 'Compras'])
        : ['rota' => 'categorias.index', 'padrao' => 'categorias.*', 'icone' => 'category', 'rotulo' => 'Categorias'];

    $terceiroItem = auth()->check()
        ? ['rota' => 'chat', 'padrao' => 'chat*', 'icone' => 'chat', 'rotulo' => 'Chat', 'badge' => 'badge-chat-rodape']
        : ['rota' => 'buscar', 'padrao' => 'buscar', 'icone' => 'search', 'rotulo' => 'Explorar'];

    $quartoItem = auth()->check()
        ? ['rota' => 'profile.show', 'padrao' => 'profile.*', 'icone' => 'person', 'rotulo' => 'Perfil']
        : ['rota' => 'register', 'padrao' => 'register', 'icone' => 'person_add', 'rotulo' => 'Conta'];

    $itensRodape = [
        ['rota' => 'home', 'padrao' => 'home', 'icone' => 'storefront', 'rotulo' => 'Início'],
        $segundoItem,
        $terceiroItem,
        $quartoItem,
    ];
@endphp

<nav
    aria-label="Navegação rápida mobile"
    class="rodape-safe-area fixed inset-x-0 bottom-0 z-40 border-t-2 border-[#236350] bg-white/95 px-2 pt-1 backdrop-blur-md transition-colors dark:border-emerald-600 dark:bg-slate-900/95 tema-escuro:border-emerald-600 tema-escuro:bg-slate-900/95 md:hidden"
>
    <div class="grid grid-cols-4 items-center text-center">
        @foreach($itensRodape as $item)
            @php $ativo = request()->routeIs($item['padrao']); @endphp

            <a
                href="{{ route($item['rota']) }}"
                @if($ativo) aria-current="page" @endif
                class="{{ $classeBaseLink }} {{ $ativo ? $itemAtivo : $itemInativo }}"
            >
                <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ $item['icone'] }}</span>
                <span>{{ $item['rotulo'] }}</span>

                @if(!empty($item['badge']))
                    <span
                        id="{{ $item['badge'] }}"
                        class="hidden absolute top-1 right-4 h-4 min-w-4 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300 tema-escuro:border-emerald-700/60 tema-escuro:bg-emerald-950 tema-escuro:text-emerald-300"
                    ></span>
                @endif
            </a>
        @endforeach
    </div>
</nav>