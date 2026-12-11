@extends('layouts.layout')

@php
    $usuarioAtual = auth()->user();
    $isAdmin = auth()->check() && $usuarioAtual->isAdmin();
    $isFornecedor = auth()->check() && ($usuarioAtual->isFornecedor() || $usuarioAtual->fornecedor !== null);
    $meuFornecedorId = $usuarioAtual?->fornecedor?->id;

    $listaOfertas = $ofertas ?? collect();
    $listaDemandas = $demandas ?? collect();
    $totalNovasPropostas = (int) ($novasPropostas ?? 0);
    $ofertasComNovas = $ofertasComNovasPropostas ?? collect();

    $visaoInicial = request('visao') === 'demandas' ? 'demandas' : 'ofertas';

    $formatarQtdGestao = $formatarQuantidadeComUnidade ?? function ($quantidade, $unidade) {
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

@section('title', 'Gestão Comercial')

@section('conteudo')
<div
    x-data="{
        visao: @js($visaoInicial),
        buscaNome: '',
        ordemOfertas: 'recentes',
        ordemDemandas: 'recentes',
        bateBusca(texto) {
            const termo = (this.buscaNome || '').trim().toLowerCase();
            if (!termo) return true;
            return (texto || '').toLowerCase().includes(termo);
        },
        ordenarContainer(containerId, criterio) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const cards = Array.from(container.querySelectorAll('[data-ordem-item]'));
            cards.sort((a, b) => {
                const idA = Number(a.dataset.id || 0);
                const idB = Number(b.dataset.id || 0);
                const qtdA = Number(a.dataset.quantidade || 0);
                const qtdB = Number(b.dataset.quantidade || 0);
                const prazoA = Number(a.dataset.prazo || 9999999999999);
                const prazoB = Number(b.dataset.prazo || 9999999999999);
                const novasA = Number(a.dataset.novasPropostas || 0);
                const novasB = Number(b.dataset.novasPropostas || 0);

                if (criterio === 'propostas') {
                    if (novasB !== novasA) return novasB - novasA;
                    return idB - idA;
                }
                if (criterio === 'antigas') return idA - idB;
                if (criterio === 'maior_qtd') return qtdB - qtdA;
                if (criterio === 'menor_qtd') return qtdA - qtdB;
                if (criterio === 'prazo') return prazoA - prazoB;

                return idB - idA;
            });

            cards.forEach(card => container.appendChild(card));
        }
    }"
    class="w-full max-w-7xl mx-auto px-2 sm:px-4 space-y-4 sm:space-y-6"
>
    {{-- Cabeçalho --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 sm:pb-4 border-b border-gray-200 dark:border-[#273449]">
        <div class="text-left min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-xl sm:text-3xl font-bold text-gray-800 dark:text-gray-100">
                    Gestão Comercial
                </h1>

                <span
                    id="indicador-novas-propostas"
                    class="{{ $totalNovasPropostas > 0 ? 'inline-flex' : 'hidden' }} h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1.5 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300 shrink-0"
                    title="{{ $totalNovasPropostas }} {{ $totalNovasPropostas === 1 ? 'nova proposta' : 'novas propostas' }}"
                >
                    <span id="contador-novas-propostas">{{ $totalNovasPropostas > 0 ? $totalNovasPropostas : '' }}</span>
                </span>
            </div>

            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">
                Gerencie ofertas, acompanhe propostas e visualize demandas em um único painel.
            </p>
        </div>

        @if($isFornecedor)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <template x-if="visao === 'demandas'">
                    <a
                        href="{{ route('demandas.create') }}"
                        class="btn-copav inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:px-4 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-white transition-colors shadow-sm whitespace-nowrap"
                    >
                        <span class="material-symbols-outlined text-base leading-none">add_circle</span>
                        <span>Criar demanda</span>
                    </a>
                </template>

                <template x-if="visao !== 'demandas'">
                    <a
                        href="{{ route('ofertas.create') }}"
                        class="btn-copav inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:px-4 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-white transition-colors shadow-sm whitespace-nowrap"
                    >
                        <span class="material-symbols-outlined text-base leading-none">add_circle</span>
                        <span>Criar oferta</span>
                    </a>
                </template>

                <a
                    href="{{ route('produtos.index') }}"
                    class="btn-copav inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:px-4 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-white transition-colors whitespace-nowrap"
                >
                    <span class="material-symbols-outlined text-base leading-none">inventory_2</span>
                    <span>Meus Produtos</span>
                </a>
            </div>
        @endif
    </div>

    @if(session('sucesso'))
        <div class="p-3 sm:p-4 bg-green-50 dark:bg-emerald-950/50 border-l-4 border-green-600 dark:border-emerald-400 text-green-700 dark:text-emerald-200 rounded-r-md text-xs sm:text-sm text-left">
            {{ session('sucesso') }}
        </div>
    @endif

    {{-- Abas --}}
    <div class="border-b border-gray-200 dark:border-[#273449]">
        <div role="tablist" aria-label="Abas da Gestão Comercial" class="flex items-center gap-6 text-sm font-bold">
            <button
                type="button"
                role="tab"
                @click="visao = 'ofertas'"
                :aria-selected="visao === 'ofertas'"
                :class="visao === 'ofertas'
                    ? 'text-[#236350] dark:text-emerald-400 border-b-2 border-[#236350] dark:border-emerald-400'
                    : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'"
                class="pb-2.5 transition-colors cursor-pointer whitespace-nowrap"
            >
                Ofertas
            </button>

            @if($isFornecedor || $isAdmin)
                <button
                    type="button"
                    role="tab"
                    @click="visao = 'demandas'"
                    :aria-selected="visao === 'demandas'"
                    :class="visao === 'demandas'
                        ? 'text-[#236350] dark:text-emerald-400 border-b-2 border-[#236350] dark:border-emerald-400'
                        : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'"
                    class="pb-2.5 transition-colors cursor-pointer whitespace-nowrap"
                >
                    Demandas
                    @if($listaDemandas->count() > 0)
                        <span class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300">
                            {{ $listaDemandas->count() }}
                        </span>
                    @endif
                </button>
            @endif
        </div>
    </div>

    {{-- Barra única de busca por nome + ordenação com largura fixa --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="relative flex-1 max-w-md">
            <span class="material-symbols-outlined text-lg text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
            <input
                type="text"
                x-model="buscaNome"
                :placeholder="visao === 'ofertas' ? 'Buscar oferta pelo nome...' : 'Buscar demanda pelo nome...'"
                class="w-full rounded-lg border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] pl-9 pr-8 py-1.5 text-xs sm:text-sm text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none"
            >
            <button
                type="button"
                x-show="buscaNome.length > 0"
                x-cloak
                @click="buscaNome = ''"
                aria-label="Limpar pesquisa"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer"
            >
                <span class="material-symbols-outlined text-base leading-none">close</span>
            </button>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <label for="ordenacao-gestao" class="text-xs font-semibold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                Ordenar por:
            </label>

            <select
                id="ordenacao-gestao"
                x-show="visao === 'ofertas'"
                x-model="ordemOfertas"
                @change="ordenarContainer('lista-ofertas', ordemOfertas)"
                class="w-48 sm:w-52 shrink-0 rounded-lg border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] px-2.5 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-100 focus:outline-none"
            >
                <option value="recentes">Mais recentes</option>
                <option value="antigas">Mais antigas</option>
                <option value="propostas">Mais propostas novas</option>
                <option value="maior_qtd">Maior quantidade</option>
                <option value="menor_qtd">Menor quantidade</option>
            </select>

            <select
                id="ordenacao-gestao-demandas"
                x-show="visao === 'demandas'"
                x-cloak
                x-model="ordemDemandas"
                @change="ordenarContainer('lista-demandas', ordemDemandas)"
                class="w-48 sm:w-52 shrink-0 rounded-lg border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] px-2.5 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-100 focus:outline-none"
            >
                <option value="recentes">Mais recentes</option>
                <option value="antigas">Mais antigas</option>
                <option value="prazo">Prazo mais próximo</option>
                <option value="maior_qtd">Maior quantidade</option>
                <option value="menor_qtd">Menor quantidade</option>
            </select>
        </div>
    </div>

    {{-- SEÇÃO DE OFERTAS --}}
    <section x-show="visao === 'ofertas'" x-cloak>
        <div
            id="lista-ofertas"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4 {{ $listaOfertas->count() ? '' : 'hidden' }}"
        >
            @foreach($listaOfertas as $oferta)
                @php
                    $qtdNovas = (int) $ofertasComNovas->get($oferta->id, 0);
                    $imgProduto = $oferta->produto->imagem ?? null;
                    $qtdFormatada = $formatarQtdGestao($oferta->quantidade ?? 0, $oferta->unidade ?? '');
                    $prazoTimestamp = $oferta->data_validade ? \Carbon\Carbon::parse($oferta->data_validade)->timestamp : 9999999999999;
                @endphp

                <article
                    x-show="bateBusca(@js($oferta->produto->nome ?? ''))"
                    data-ordem-item="1"
                    data-oferta-id="{{ $oferta->id }}"
                    data-id="{{ $oferta->id }}"
                    data-quantidade="{{ (float) ($oferta->quantidade ?? 0) }}"
                    data-prazo="{{ $prazoTimestamp }}"
                    data-novas-propostas="{{ $qtdNovas }}"
                    class="card-oferta-fornecedor rounded-xl border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] p-2.5 sm:p-4 flex flex-col justify-between gap-2.5 shadow-sm transition-colors"
                >
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <img
                            class="w-14 h-14 sm:w-16 sm:h-16 object-cover rounded-lg shrink-0 bg-gray-100 dark:bg-slate-800"
                            src="{{ $imgProduto ? (str_contains($imgProduto, 'assets/') ? asset($imgProduto) : asset('storage/' . ltrim(str_replace('public/', '', $imgProduto), '/'))) : asset('assets/milho.png') }}"
                            alt="{{ $oferta->produto->nome ?? 'Produto' }}"
                            onerror="this.onerror=null; this.src='{{ asset('assets/milho.png') }}';"
                        >

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-bold text-gray-900 dark:text-gray-100 text-sm sm:text-base truncate">
                                    {{ $oferta->produto->nome ?? 'Produto sem nome' }}
                                </h2>

                                <span
                                    class="contador-propostas-oferta {{ $qtdNovas > 0 ? 'inline-flex' : 'hidden' }} h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1.5 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300 shrink-0"
                                >
                                    {{ $qtdNovas > 0 ? $qtdNovas : '' }}
                                </span>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 truncate">
                                Qtd: <strong class="text-gray-900 dark:text-white">{{ $qtdFormatada }}</strong>
                                @if($oferta->data_validade)
                                    • Val: <strong class="text-gray-800 dark:text-gray-200">{{ \Carbon\Carbon::parse($oferta->data_validade)->format('d/m/Y') }}</strong>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-1.5 pt-1 border-t border-gray-100 dark:border-[#1f2937]">
                        <a
                            href="{{ route('negociacoes.propostas', ['oferta' => $oferta->id]) }}"
                            class="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 font-bold px-2.5 py-1.5 rounded-md text-xs transition-colors whitespace-nowrap"
                        >
                            Negociações
                        </a>
                        <a
                            href="{{ route('ofertas.show', $oferta->id) }}"
                            class="btn-copav text-white px-2.5 py-1.5 rounded-md font-bold text-xs whitespace-nowrap transition-colors"
                        >
                            Detalhes
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div
            id="sem-ofertas"
            class="bg-white dark:bg-[#111827] rounded-xl shadow-sm border border-gray-200 dark:border-[#273449] p-6 sm:p-10 text-center {{ $listaOfertas->count() ? 'hidden' : '' }}"
        >
            <span class="material-symbols-outlined text-4xl sm:text-6xl text-gray-300 dark:text-gray-600 leading-none">local_offer</span>
            <h2 class="text-base sm:text-xl font-bold text-gray-700 dark:text-gray-100 mt-3">
                Nenhuma oferta encontrada
            </h2>
        </div>
    </section>

    {{-- SEÇÃO DE DEMANDAS --}}
    <section x-show="visao === 'demandas'" x-cloak>
        @if($listaDemandas->count())
            <div id="lista-demandas" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4">
                @foreach($listaDemandas as $demanda)
                    @php
                        $qtdDemandaFmt = $formatarQtdGestao($demanda->quantidade ?? 0, $demanda->unidade ?? '');
                        $prazoDemandaTs = $demanda->data_limite ? \Carbon\Carbon::parse($demanda->data_limite)->timestamp : 9999999999999;
                    @endphp
                    <article
                        x-show="bateBusca(@js($demanda->nome_produto ?? ''))"
                        data-ordem-item="1"
                        data-id="{{ $demanda->id }}"
                        data-quantidade="{{ (float) ($demanda->quantidade ?? 0) }}"
                        data-prazo="{{ $prazoDemandaTs }}"
                        class="rounded-xl border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] p-2.5 sm:p-4 flex items-center justify-between gap-2.5 shadow-sm"
                    >
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-xs sm:text-base text-gray-900 dark:text-gray-100 truncate">
                                {{ $demanda->nome_produto ?? 'Demanda' }}
                            </h2>
                            <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                Qtd: <strong class="text-gray-700 dark:text-gray-200">{{ $qtdDemandaFmt }}</strong>
                                @if($demanda->data_limite)
                                    • Prazo: {{ \Carbon\Carbon::parse($demanda->data_limite)->format('d/m/Y') }}
                                @endif
                            </p>
                        </div>
                        <a
                            href="{{ route('demandas.show', $demanda->id) }}"
                            class="btn-copav text-white px-2.5 py-1.5 sm:px-3 sm:py-2 rounded-lg text-xs font-bold whitespace-nowrap shrink-0"
                        >
                            Ver
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-[#111827] rounded-xl shadow-sm border border-gray-200 dark:border-[#273449] p-6 sm:p-10 text-center">
                <span class="material-symbols-outlined text-4xl sm:text-6xl text-gray-300 dark:text-gray-600 leading-none">assignment</span>
                <h2 class="text-base sm:text-xl font-bold text-gray-700 dark:text-gray-100 mt-3">
                    Nenhuma demanda disponível no momento
                </h2>
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    window.addEventListener('load', function () {
        const lista = document.getElementById('lista-ofertas');
        const semOfertas = document.getElementById('sem-ofertas');
        const indicadorTotal = document.getElementById('indicador-novas-propostas');
        const contadorTotal = document.getElementById('contador-novas-propostas');

        function sincronizarEstadoVazio() {
            if (!lista || !semOfertas) return;
            const temCards = lista.querySelectorAll('[data-oferta-id]').length > 0;
            lista.classList.toggle('hidden', !temCards);
            semOfertas.classList.toggle('hidden', temCards);
        }

        function atualizarContadorOferta(ofertaId, delta = 1) {
            if (!ofertaId) return;
            const card = lista?.querySelector(`[data-oferta-id="${ofertaId}"]`);
            if (card) {
                const atual = Number(card.getAttribute('data-novas-propostas') || 0) + delta;
                const novoValor = Math.max(0, atual);
                card.setAttribute('data-novas-propostas', String(novoValor));
                card.dataset.novasPropostas = String(novoValor);
                const badge = card.querySelector('.contador-propostas-oferta');
                if (badge) {
                    badge.textContent = novoValor > 0 ? String(novoValor) : '';
                    badge.classList.toggle('hidden', novoValor <= 0);
                    badge.classList.toggle('inline-flex', novoValor > 0);
                }
            }

            if (contadorTotal && indicadorTotal) {
                const totalAtual = Math.max(0, Number(contadorTotal.textContent || 0) + delta);
                contadorTotal.textContent = totalAtual > 0 ? String(totalAtual) : '';
                indicadorTotal.classList.toggle('hidden', totalAtual <= 0);
                indicadorTotal.classList.toggle('inline-flex', totalAtual > 0);
            }
        }

        window.addEventListener('proposta-recebida', function (event) {
            const ofertaId = event?.detail?.oferta_id ?? event?.detail?.ofertaId ?? null;
            atualizarContadorOferta(ofertaId, 1);
        });

        if (!window.Echo) return;

        const isAdmin = @json($isAdmin);
        const meuFornecedorId = @json($meuFornecedorId);
        const rotaCardOfertaTemplate = @json(route('ofertas.card', ['oferta' => '__ID__']));

        window.Echo.channel('ofertas')
            .listen('.oferta.criada', function (event) {
                const ofertaId = event?.oferta?.id;
                const fornecedorIdEvento = event?.oferta?.fornecedor_id ?? null;

                if (!lista || !ofertaId) return;
                if (!isAdmin && meuFornecedorId && fornecedorIdEvento && Number(fornecedorIdEvento) !== Number(meuFornecedorId)) return;
                if (lista.querySelector(`[data-oferta-id="${ofertaId}"]`)) return;

                fetch(rotaCardOfertaTemplate.replace('__ID__', ofertaId))
                    .then(r => r.ok ? r.text() : Promise.reject(new Error('Falha ao carregar oferta')))
                    .then(html => {
                        lista.insertAdjacentHTML('afterbegin', html);
                        sincronizarEstadoVazio();
                    })
                    .catch(err => console.error('Erro ao atualizar ofertas:', err));
            })
            .listen('.oferta.excluida', function (event) {
                if (!lista || !event?.ofertaId) return;
                const card = lista.querySelector(`[data-oferta-id="${event.ofertaId}"]`);
                if (!card) return;
                card.remove();
                sincronizarEstadoVazio();
            })
            .listen('.oferta.atualizada', function (event) {
                const ofertaId = event?.oferta?.id;
                if (!lista || !ofertaId) return;
                const cardAtual = lista.querySelector(`[data-oferta-id="${ofertaId}"]`);
                if (!cardAtual) return;

                fetch(rotaCardOfertaTemplate.replace('__ID__', ofertaId))
                    .then(r => r.ok ? r.text() : Promise.reject(new Error('Falha ao atualizar oferta')))
                    .then(html => {
                        cardAtual.outerHTML = html;
                        sincronizarEstadoVazio();
                    })
                    .catch(err => console.error('Erro ao atualizar card:', err));
            });
    });
</script>
@endpush