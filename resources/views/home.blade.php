@extends('layouts.layout')

@section('title', 'Home')

@section('conteudo')
<style>
    [x-cloak] { display: none !important; }

    .copav-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .copav-scrollbar::-webkit-scrollbar { width: 6px; }

    .copav-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 20px;
    }

    @keyframes copav-pulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(251, 191, 36, .35); }
        50% { box-shadow: 0 0 0 5px rgba(251, 191, 36, 0); }
    }

    .proposta-nova { animation: copav-pulse 1.8s infinite; }
</style>

@php
    $usuarioLogado = auth()->user();

    $ehAdmin = auth()->check() && (bool) ($isAdminLayout ?? $isAdmin ?? $usuarioLogado->isAdmin());
    $ehFornecedor = auth()->check() && (bool) ($isFornecedorLayout ?? $usuarioLogado->isFornecedor());
    $solicitacaoFornecedorPendente = auth()->check() && $usuarioLogado->temSolicitacaoFornecedorPendente();
    $solicitacaoFornecedorRejeitada = auth()->check()
        && ! $ehFornecedor
        && ! $solicitacaoFornecedorPendente
        && $usuarioLogado->fornecedor !== null
        && $usuarioLogado->fornecedor->status === 'rejeitado';
    $ehCliente = auth()->check() && ! $ehFornecedor && ! $ehAdmin && $usuarioLogado->isCliente();

    $listaOfertas = $ofertas ?? collect();
    $listaDemandas = $demandas ?? collect();
    $listaProdutos = $produtos ?? $listaOfertas;
    $totalNovasPropostas = $novasPropostas ?? 0;

    $minhasDemandas = $usuarioLogado
        ? $listaDemandas->filter(function ($demanda) use ($usuarioLogado) {
            $userId = (int) $usuarioLogado->id;
            $fornecedorId = $usuarioLogado->fornecedor?->id ? (int) $usuarioLogado->fornecedor->id : null;
            $clienteId = $usuarioLogado->cliente?->id ? (int) $usuarioLogado->cliente->id : null;

            return (isset($demanda->user_id) && (int) $demanda->user_id === $userId)
                || (isset($demanda->cliente_id) && (int) $demanda->cliente_id === $userId)
                || ($fornecedorId !== null && isset($demanda->fornecedor_id) && (int) $demanda->fornecedor_id === $fornecedorId)
                || ($clienteId !== null && isset($demanda->cliente_id) && (int) $demanda->cliente_id === $clienteId);
        })->values()
        : collect();

    // Se já tiver um helper global, chame direto: formatarQuantidadeComUnidade(...)
    $formatarQtd = $formatarQuantidadeComUnidade ?? function ($quantidade, $unidade) {
        $qtd = (float) ($quantidade ?? 0);
        $qtdTexto = fmod($qtd, 1) == 0 ? number_format($qtd, 0, ',', '.') : number_format($qtd, 2, ',', '.');
        $chave = strtolower(trim((string) $unidade));
        if ($chave === '') return $qtdTexto;

        $singular = abs($qtd - 1.0) < 0.00001;
        $mapa = [
            'kg' => 'Kg',
            'saca' => $singular ? 'Saca' : 'Sacas',
            'sacas' => $singular ? 'Saca' : 'Sacas',
            'unidade' => $singular ? 'Unidade' : 'Unidades',
            'unidades' => $singular ? 'Unidade' : 'Unidades',
            'peca' => $singular ? 'Peça' : 'Peças',
            'peça' => $singular ? 'Peça' : 'Peças',
            'conjunto' => $singular ? 'Conjunto' : 'Conjuntos',
            'conjuntos' => $singular ? 'Conjunto' : 'Conjuntos',
        ];

        return trim("{$qtdTexto} " . ($mapa[$chave] ?? ucfirst((string) $unidade)));
    };
@endphp

<div
    x-data="{ abaAtiva: '{{ $ehFornecedor ? 'lotes' : 'demandas' }}' }"
    class="container-home w-full max-w-7xl mx-auto px-3 sm:px-5 lg:px-6 py-4 space-y-5"
>
    @auth
        @if($solicitacaoFornecedorRejeitada)
            <div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-200 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-red-600 dark:text-red-400 shrink-0 leading-snug">error</span>
                    <div>
                        <p class="font-bold">Sua solicitação para virar fornecedor foi recusada.</p>
                        @if($usuarioLogado->fornecedor?->motivo_rejeicao)
                            <p class="mt-0.5">Motivo: {{ $usuarioLogado->fornecedor->motivo_rejeicao }}</p>
                        @endif
                    </div>
                </div>
                <a href="{{ route('fornecedores.create') }}"
                   class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg text-xs font-bold bg-red-600 hover:bg-red-700 text-white shrink-0 transition-colors">
                    Enviar nova solicitação
                </a>
            </div>
        @elseif($solicitacaoFornecedorPendente)
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-200 text-sm flex items-start gap-2.5 shadow-sm">
                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 shrink-0 leading-snug">hourglass_top</span>
                <div>
                    <p class="font-bold">Solicitação de fornecedor em análise</p>
                    <p class="mt-0.5">Seus dados estão aguardando aprovação de um administrador para liberar a gestão de ofertas e produtos.</p>
                </div>
            </div>
        @endif
    @endauth

    @auth
        @if($ehFornecedor || $ehAdmin)
            <section
                x-data="{
                    compactado: false,
                    init() {
                        try {
                            this.compactado = localStorage.getItem('copav_painel_compactado') === '1';
                        } catch (e) {}
                    },
                    alternarCompactar() {
                        this.compactado = !this.compactado;
                        try {
                            localStorage.setItem('copav_painel_compactado', this.compactado ? '1' : '0');
                        } catch (e) {}
                    }
                }"
                class="hidden md:block bg-[#123228] dark:bg-[#0f172a] border border-transparent dark:border-[#1e293b] text-white p-4 sm:p-6 rounded-2xl shadow-md transition-all duration-200"
            >
                {{-- Cabeçalho do painel --}}
                <div
                    class="flex flex-col md:flex-row md:items-center justify-between gap-4"
                    :class="compactado ? '' : 'mb-4 pb-4 border-b border-emerald-800 dark:border-[#1e293b]'"
                >
                    <div>
                        @if($ehFornecedor)
                            <h1 class="text-lg sm:text-2xl font-bold mt-1">
                                Gestão de Ofertas
                            </h1>

                            <p x-show="!compactado" class="text-sm text-emerald-50 dark:text-slate-300 mt-1">
                                Gerencie suas ofertas, acompanhe propostas e encontre oportunidades.
                            </p>
                        @elseif($ehAdmin)
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-50 dark:text-emerald-300">
                                Painel administrativo
                            </span>

                            <h1 class="text-xl sm:text-2xl font-extrabold mt-1">
                                Gestão do marketplace
                            </h1>

                            <p x-show="!compactado" class="text-xs sm:text-sm text-emerald-50 dark:text-slate-300 mt-1">
                                Acompanhe as demandas e oportunidades do marketplace.
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($ehFornecedor)
                            <template x-if="abaAtiva === 'demandas'">
                                <a
                                    href="{{ route('demandas.create') }}"
                                    class="btn-copav inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white shadow-sm hover:opacity-95 transition-all"
                                >
                                    <span class="material-symbols-outlined text-lg leading-none">add_circle</span>
                                    <span>Criar demanda</span>
                                </a>
                            </template>

                            <template x-if="abaAtiva !== 'demandas'">
                                <a
                                    href="{{ route('ofertas.create') }}"
                                    class="btn-copav inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white shadow-sm hover:opacity-95 transition-all"
                                >
                                    <span class="material-symbols-outlined text-lg leading-none">add_circle</span>
                                    <span>Criar oferta</span>
                                </a>
                            </template>

                            <a href="{{ route('produtos.index') }}"
                            class="btn-copav text-white text-sm px-4 py-2.5 rounded-lg font-bold flex items-center justify-center gap-1.5 transition-colors"
                            data-audio-desc="Mostra seus produtos, necessários para cadastrar uma oferta.">
                                <span class="material-symbols-outlined text-lg">inventory_2</span>
                                Meus Produtos
                            </a>
                        @endif

                        <button
                            type="button"
                            @click="alternarCompactar()"
                            :aria-expanded="!compactado"
                            data-audio-desc="Compacta ou expande o painel de gestão."
                            class="bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm px-3 py-2.5 rounded-lg font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <span class="material-symbols-outlined text-lg" x-text="compactado ? 'expand_more' : 'expand_less'">expand_less</span>
                            <span x-text="compactado ? 'Expandir painel' : 'Compactar'">Compactar</span>

                            @if($totalNovasPropostas > 0)
                                <span x-show="compactado"
                                      x-cloak
                                      class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-500 px-1 text-[10px] font-extrabold text-white">
                                    {{ $totalNovasPropostas }}
                                </span>
                            @endif
                        </button>
                    </div>
                </div>

                {{-- Corpo do painel (abas, ofertas e demandas) --}}
                <div
                    x-show="!compactado"
                    class="bg-white dark:bg-[#111827] border border-transparent dark:border-[#273449] rounded-xl p-3 sm:p-4 text-gray-800 dark:text-gray-100 shadow-inner"
                >
                    {{-- Abas do painel --}}
                    <div role="tablist"
                        aria-label="Painel de gestão"
                        class="flex flex-wrap items-center gap-4 sm:gap-6 border-b border-gray-200 dark:border-[#273449] pb-3 mb-3 text-sm font-bold">

                        <button type="button"
                            data-audio-desc="Clique para ir para a aba que mostra suas ofertas."
                            role="tab"
                            @click="abaAtiva = 'lotes'"
                            :aria-selected="abaAtiva === 'lotes'"
                            :class="abaAtiva === 'lotes' ? 'text-[#236350] dark:text-emerald-400 border-b-2 border-[#236350] dark:border-emerald-400' : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'"
                            class="relative pb-2 transition-colors cursor-pointer">

                            {{ $ehFornecedor ? 'Minhas Ofertas' : 'Lotes da empresa' }}

                            <span id="indicador-novas-propostas"
                                class="ml-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300"
                                style="{{ $totalNovasPropostas > 0 ? 'display: inline-flex;' : 'display: none;' }}"
                                title="{{ $totalNovasPropostas }} {{ $totalNovasPropostas === 1 ? 'nova proposta' : 'novas propostas' }}">

                                <span id="contador-novas-propostas">
                                    {{ $totalNovasPropostas }}
                                </span>
                            </span>
                        </button>

                        <button type="button"
                            data-audio-desc="Clique para ir para a aba que mostra suas demandas."
                            role="tab"
                            @click="abaAtiva = 'demandas'"
                            :aria-selected="abaAtiva === 'demandas'"
                            :class="abaAtiva === 'demandas' ? 'text-[#236350] dark:text-emerald-400 border-b-2 border-[#236350] dark:border-emerald-400' : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'"
                            class="pb-2 transition-colors cursor-pointer">

                            Minhas Demandas

                            @if($minhasDemandas->count() > 0)
                                <span class="ml-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300">
                                    {{ $minhasDemandas->count() }}
                                </span>
                            @endif
                        </button>
                    </div>

                    {{-- Aba de ofertas --}}
                    <div
                        x-data="{
                            paginaOfertas: 1,
                            porPaginaOfertas: 3,
                            totalOfertas: {{ $listaOfertas->count() }},
                            get totalPaginasOfertas() {
                                return Math.max(1, Math.ceil(this.totalOfertas / this.porPaginaOfertas));
                            },
                            visivelNaPagina(indice) {
                                const inicio = (this.paginaOfertas - 1) * this.porPaginaOfertas;
                                const fim = inicio + this.porPaginaOfertas;
                                return indice >= inicio && indice < fim;
                            }
                        }"
                        x-show="abaAtiva === 'lotes'"
                        x-cloak
                        class="space-y-2">

                        @forelse($listaOfertas as $index => $oferta)
                            @php
                                $quantidadeNovas = isset($ofertasComNovasPropostas)
                                    ? (int) $ofertasComNovasPropostas->get($oferta->id, 0)
                                    : 0;

                                $imagemProduto = $oferta->produto->imagem ?? null;
                                $qtdUnidadeOferta = $formatarQuantidadeComUnidade($oferta->quantidade ?? 0, $oferta->unidade ?? '');
                            @endphp

                            <article
                                x-show="visivelNaPagina({{ $index }})"
                                x-cloak
                                class="card-oferta-fornecedor relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-2 sm:p-3 rounded-xl border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#161f30] hover:bg-gray-50 dark:hover:bg-[#1c273b] transition-colors"
                                data-oferta-id="{{ $oferta->id }}"
                                data-novas-propostas="{{ $quantidadeNovas }}">

                                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 sm:mr-auto">
                                    <img
                                        class="w-20 h-20 sm:w-16 sm:h-16 object-cover rounded-lg shrink-0 bg-gray-100 dark:bg-slate-800"
                                        src="{{ $imagemProduto ? (str_contains($imagemProduto, 'assets/') ? asset($imagemProduto) : asset('storage/' . ltrim(str_replace('public/', '', $imagemProduto), '/'))) : asset('assets/milho.png') }}"
                                        alt="{{ $oferta->produto->nome ?? 'Produto' }}"
                                        onerror="this.onerror=null; this.src='{{ asset('assets/milho.png') }}';">

                                    <div class="min-w-0 flex-1">
                                        <h2 class="font-bold text-gray-800 dark:text-gray-100 text-sm sm:text-base truncate">
                                            {{ $oferta->produto->nome ?? 'Produto sem nome' }}
                                        </h2>

                                        <p class="text-xs text-gray-700 dark:text-gray-300 mt-0.5">
                                            Quantidade:
                                            <strong class="text-gray-900 dark:text-white">
                                                {{ $qtdUnidadeOferta }}
                                            </strong>
                                        </p>

                                        <p class="text-[11px] text-gray-700 dark:text-gray-400 mt-0.5">
                                            Validade:
                                            <strong class="text-gray-900 dark:text-gray-200">
                                                {{ $oferta->data_validade ? \Carbon\Carbon::parse($oferta->data_validade)->format('d/m/Y') : 'Sem prazo definido' }}
                                            </strong>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 w-full sm:w-auto sm:shrink-0">
                                    @if($quantidadeNovas > 0)
                                        <span
                                            class="contador-propostas-oferta inline-flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300"
                                            title="{{ $quantidadeNovas }} {{ $quantidadeNovas === 1 ? 'nova proposta' : 'novas propostas' }}">
                                            {{ $quantidadeNovas }}
                                        </span>
                                    @else
                                        <span class="contador-propostas-oferta hidden h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300"></span>
                                    @endif

                                    <a href="{{ route('negociacoes.propostas', ['oferta' => $oferta->id]) }}"
                                        data-audio-desc="Veja negociações desta oferta"
                                        class="bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 font-bold px-3 py-2 rounded-md text-xs transition-colors whitespace-nowrap">
                                        Negociações
                                    </a>

                                    <a href="{{ route('ofertas.show', $oferta->id) }}"
                                        data-audio-desc="Veja os detalhes desta oferta"
                                        class="btn-copav text-white px-3 py-2 rounded-md font-bold text-xs whitespace-nowrap transition-colors">
                                        Detalhes
                                    </a>
                                </div>
                            </article>
                        @empty
                            <div class="text-center py-6 space-y-2">
                                <p class="text-sm text-gray-400 dark:text-gray-500">
                                    {{ $ehFornecedor ? 'Você ainda não possui ofertas cadastradas.' : 'Nenhum lote da empresa foi encontrado.' }}
                                </p>

                                @if($ehFornecedor)
                                    <a href="{{ route('ofertas.create') }}"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#236350] dark:text-emerald-400 hover:underline">
                                        <span class="material-symbols-outlined text-sm leading-none">add</span>
                                        Cadastrar primeira oferta
                                    </a>
                                @endif
                            </div>
                        @endforelse

                        @if($listaOfertas->count() > 3)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2">
                                <div
                                    x-show="totalPaginasOfertas > 1"
                                    x-cloak
                                    class="flex items-center justify-start gap-2 sm:gap-3">

                                    <button
                                        type="button"
                                        @click="if (paginaOfertas > 1) paginaOfertas--"
                                        :disabled="paginaOfertas <= 1"
                                        :class="paginaOfertas <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-300 dark:hover:bg-slate-700 cursor-pointer'"
                                        aria-label="Página anterior"
                                        data-audio-desc="Página anterior das suas ofertas."
                                        class="inline-flex items-center justify-center w-8 h-8 bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-base leading-none">chevron_left</span>
                                    </button>

                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                        Página <strong x-text="paginaOfertas"></strong> de <strong x-text="totalPaginasOfertas"></strong>
                                    </span>

                                    <button
                                        type="button"
                                        @click="if (paginaOfertas < totalPaginasOfertas) paginaOfertas++"
                                        :disabled="paginaOfertas >= totalPaginasOfertas"
                                        :class="paginaOfertas >= totalPaginasOfertas ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-300 dark:hover:bg-slate-700 cursor-pointer'"
                                        aria-label="Próxima página"
                                        data-audio-desc="Próxima página das suas ofertas."
                                        class="inline-flex items-center justify-center w-8 h-8 bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-base leading-none">chevron_right</span>
                                    </button>
                                </div>

                                <div class="flex justify-end sm:ml-auto">
                                    <a href="{{ route('ofertas.index') }}"
                                    class="inline-flex items-center justify-center gap-1 text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 px-4 py-2.5 rounded-lg transition-colors">
                                        Ver todas as ofertas
                                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Aba de demandas --}}
                    <div x-show="abaAtiva === 'demandas'"
                        x-cloak
                        class="space-y-2">

                        @forelse($minhasDemandas->take(3) as $demanda)
                            @php
                                $imagemDemanda = $demanda->imagem ?? null;
                                $qtdUnidadeDemanda = $formatarQuantidadeComUnidade($demanda->quantidade ?? 0, $demanda->unidade ?? '');
                            @endphp

                            <article
                                class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-2 sm:p-3 rounded-xl border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#161f30] hover:bg-gray-50 dark:hover:bg-[#1c273b] transition-colors">

                                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 sm:mr-auto">
                                    <img
                                        class="w-20 h-20 sm:w-16 sm:h-16 object-cover rounded-lg shrink-0 bg-gray-100 dark:bg-slate-800"
                                        src="{{ $imagemDemanda
                                            ? (str_contains($imagemDemanda, 'assets/')
                                                ? asset($imagemDemanda)
                                                : asset('storage/' . ltrim(str_replace('public/', '', $imagemDemanda), '/')))
                                            : asset('assets/milho.png') }}"
                                        alt="{{ $demanda->nome_produto ?? 'Demanda' }}"
                                        onerror="this.onerror=null; this.src='{{ asset('assets/milho.png') }}';">

                                    <div class="min-w-0 flex-1">
                                        <h2 class="font-extrabold text-gray-800 dark:text-gray-100 text-sm sm:text-base truncate">
                                            {{ $demanda->nome_produto ?? 'Produto solicitado' }}
                                        </h2>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1 mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            <p>
                                                Quantidade:
                                                <strong class="text-gray-700 dark:text-gray-200">
                                                    {{ $qtdUnidadeDemanda }}
                                                </strong>
                                            </p>

                                            @if($demanda->valor_maximo !== null)
                                                <p>
                                                    Valor máximo:
                                                    <strong class="text-gray-700 dark:text-gray-200">
                                                        R$ {{ number_format($demanda->valor_maximo, 2, ',', '.') }}
                                                    </strong>
                                                </p>
                                            @endif

                                            @if($demanda->localizacao)
                                                <p>
                                                    Local:
                                                    <strong class="text-gray-700 dark:text-gray-200">
                                                        {{ $demanda->localizacao }}
                                                    </strong>
                                                </p>
                                            @endif

                                            @if($demanda->data_limite)
                                                <p>
                                                    Prazo:
                                                    <strong class="text-gray-700 dark:text-gray-200">
                                                        {{ \Carbon\Carbon::parse($demanda->data_limite)->format('d/m/Y') }}
                                                    </strong>
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 w-full sm:w-auto sm:shrink-0">
                                    <span class="inline-flex items-center justify-center min-w-fit px-2 h-6 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-transparent dark:border-emerald-800/50 text-[10px] font-extrabold uppercase">
                                        {{ ucfirst($demanda->status ?? 'aberta') }}
                                    </span>

                                    <a href="{{ route('demandas.show', $demanda->id) }}"
                                    class="btn-copav text-white px-3 py-2 rounded-md font-bold text-xs whitespace-nowrap transition-colors">
                                        Ver demanda
                                    </a>
                                </div>
                            </article>
                        @empty
                            <div class="text-center py-6 space-y-2">
                                <p class="text-sm text-gray-400 dark:text-gray-500">
                                    Você ainda não cadastrou nenhuma demanda.
                                </p>

                                @if(auth()->user()?->podeGerenciarDemandas())
                                    <a href="{{ route('demandas.create') }}"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#236350] dark:text-emerald-400 hover:underline">
                                        <span class="material-symbols-outlined text-sm leading-none">add</span>
                                        Criar demanda
                                    </a>
                                @endif
                            </div>
                        @endforelse

                        @if($minhasDemandas->count() > 3)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2">
                                <div
                                    x-show="totalPaginasDemandas > 1"
                                    x-cloak
                                    class="flex items-center justify-start gap-2 sm:gap-3">

                                    <button
                                        type="button"
                                        @click="if (paginaDemandas > 1) paginaDemandas--"
                                        :disabled="paginaDemandas <= 1"
                                        :class="paginaDemandas <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-300 dark:hover:bg-slate-700 cursor-pointer'"
                                        aria-label="Página anterior"
                                        data-audio-desc="Página anterior das suas demandas."
                                        class="inline-flex items-center justify-center w-8 h-8 bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-base leading-none">chevron_left</span>
                                    </button>

                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                        Página <strong x-text="paginaDemandas"></strong> de <strong x-text="totalPaginasDemandas"></strong>
                                    </span>

                                    <button
                                        type="button"
                                        @click="if (paginaDemandas < totalPaginasDemandas) paginaDemandas++"
                                        :disabled="paginaDemandas >= totalPaginasDemandas"
                                        :class="paginaDemandas >= totalPaginasDemandas ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-300 dark:hover:bg-slate-700 cursor-pointer'"
                                        aria-label="Próxima página"
                                        data-audio-desc="Próxima página das suas demandas."
                                        class="inline-flex items-center justify-center w-8 h-8 bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-base leading-none">chevron_right</span>
                                    </button>
                                </div>

                                <div class="flex justify-end sm:ml-auto">
                                    <a href="{{ route('demandas.index') }}"
                                    class="inline-flex items-center justify-center gap-1 text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 px-4 py-2.5 text-[#236350] dark:text-emerald-400 rounded-lg transition-colors">
                                        Ver todas as minhas demandas
                                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            @include('partials.home.painel-gestao')
        @elseif($ehCliente)
            <section class="bg-[#123228] dark:bg-[#0f172a] border border-transparent dark:border-[#1e293b] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-base">Quer vender no marketplace?</h2>
                    <p class="hidden sm:block text-sm text-emerald-50 dark:text-slate-300 mt-1">
                        Torne-se um fornecedor para cadastrar lotes e gerenciar seus produtos.
                    </p>
                </div>
                <a href="{{ route('fornecedores.create') }}"
                   class="btn-copav text-white text-sm px-4 py-2.5 rounded-lg font-bold shrink-0 text-center">
                    Virar fornecedor
                </a>
            </section>
        @endif
    @endauth

    @guest
        <section class="bg-[#123228] dark:bg-[#0f172a] border border-transparent dark:border-[#1e293b] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-base">Quer comprar ou vender produtos agrícolas?</h2>
                <p class="text-sm text-emerald-50 dark:text-slate-300 mt-1">
                    Entre na sua conta ou cadastre-se para negociar no marketplace.
                </p>
            </div>
            <div class="flex gap-2 shrink-0">
                <a href="{{ route('login') }}" class="btn-copav text-white text-sm px-4 py-2 rounded-lg font-bold">Entrar</a>
                <a href="{{ route('register') }}" class="bg-white/10 hover:bg-white/20 text-white text-sm px-4 py-2 rounded-lg font-bold transition-colors">Cadastrar</a>
            </div>
        </section>
    @endguest

    @include('partials.home.vitrine')
</div>

@push('scripts')
    @include('partials.home.scripts')
@endpush
@endsection