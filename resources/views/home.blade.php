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
        0%, 100% {
            box-shadow: 0 0 0 0 rgba(251, 191, 36, .35);
        }

        50% {
            box-shadow: 0 0 0 5px rgba(251, 191, 36, 0);
        }
    }

    .proposta-nova {
        animation: copav-pulse 1.8s infinite;
    }
</style>

@php
    $usuarioLogado = auth()->user();

    $ehAdmin = auth()->check() && (bool) ($isAdminLayout ?? $isAdmin ?? $usuarioLogado->isAdmin());
    $jaTemCadastroFornecedor = auth()->check() && (
        (bool) ($isFornecedorLayout ?? $isFornecedor ?? false)
        || $usuarioLogado->isFornecedor()
        || $usuarioLogado->fornecedor !== null
    );
    $ehFornecedor = auth()->check() && $jaTemCadastroFornecedor;
    $ehCliente = auth()->check() && ! $ehFornecedor && ! $ehAdmin && $usuarioLogado->isCliente();

    $temPainelGestao = $ehFornecedor || $ehAdmin;

    $listaOfertas = $ofertas ?? collect();
    $listaDemandas = $demandas ?? collect();
    $minhasDemandas = $usuarioLogado
        ? $listaDemandas->filter(fn ($demanda) => (int) ($demanda->cliente_id ?? 0) === (int) $usuarioLogado->id)->values()
        : collect();
    $listaProdutos = $produtos ?? $listaOfertas;
    $totalNovasPropostas = $novasPropostas ?? 0;
@endphp

<div
    x-data="{
        abaAtiva: 'demandas',
        ordenarPor: 'recentes'
    }"
    class="container-home w-full max-w-7xl mx-auto px-3 sm:px-5 lg:px-6 py-4 space-y-5"
>
    @auth
        {{-- A Gestão de Ofertas fica na aba Ofertas; na Home só aparece o card de virar fornecedor quando for cliente --}}
        @if($ehCliente && !$ehFornecedor && !$ehAdmin)
            <section class="bg-[#123228] dark:bg-[#0f172a] border border-transparent dark:border-[#1e293b] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-row items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-base">
                        Quer vender no marketplace?
                    </h2>

                    <p class="text-sm text-emerald-50 dark:text-slate-300 mt-1">
                        Torne-se um fornecedor para cadastrar lotes e gerenciar seus produtos.
                    </p>
                </div>

                <a href="{{ route('fornecedores.create') }}"
                class="btn-copav text-white text-sm px-4 py-2.5 rounded-lg font-bold shrink-0">
                    Virar fornecedor
                </a>
            </section>
        @endif
    @endauth

    {{-- Vitrine de produtos / lotes logo em seguida, sem espaço vazio --}}

    {{-- Mensagem para visitantes --}}
    @guest
        <section class="bg-[#123228] dark:bg-[#0f172a] border border-transparent dark:border-[#1e293b] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-base">
                    Quer comprar ou vender produtos agrícolas?
                </h2>

                <p class="text-sm text-emerald-50 dark:text-slate-300 mt-1">
                    Entre na sua conta ou cadastre-se para negociar no marketplace.
                </p>
            </div>

            <div class="flex gap-2 shrink-0">
                <a href="{{ route('login') }}"
                data-audio-desc="Botão para entrar se você já tiver uma conta."
                class="btn-copav text-white text-sm px-4 py-2 rounded-lg font-bold">
                    Entrar
                </a>

                <a href="{{ route('register') }}"
                data-audio-desc="Botão para criar conta."
                class="bg-white/10 hover:bg-white/20 text-white text-sm px-4 py-2 rounded-lg font-bold transition-colors">
                    Cadastrar
                </a>
            </div>
        </section>
    @endguest

    {{-- Vitrine de lotes --}}
    <section class="space-y-3">

        <div class="flex flex-col items-start gap-3">
            <div class="w-full text-left">
                <h2 class="text-2xl sm:text-xl font-bold text-gray-800 dark:text-gray-100">
                    Produtos que você pode se interessar...
                </h2>

                <p class="text-md sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Explore os lotes disponíveis no marketplace.
                </p>
            </div>

        <div class="relative flex justify-start shrink-0">
            <label class="sr-only" for="ordenar-vitrine">
                Ordenar lotes
            </label>

            <div class="relative inline-flex items-center">
                <select
                    id="ordenar-vitrine"
                    data-audio-menu="true"
                    data-audio-desc="Abre as opções para ordenar os lotes, mais recentes, menor preço ou maior preço."
                    class="appearance-none bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] rounded-lg pl-4 pr-9 py-2 text-sm font-medium text-gray-700 dark:text-gray-100 shadow-xs cursor-pointer transition focus:outline-none focus:border-[#236350] dark:focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 dark:focus:ring-emerald-900/40"
                >
                    <option value="recentes">Mais recentes</option>
                    <option value="menor-preco">Menor preço</option>
                    <option value="maior-preco">Maior preço</option>
                </select>

                <span class="material-symbols-outlined pointer-events-none absolute right-2.5 text-lg text-gray-500 dark:text-gray-400">
                    keyboard_arrow_down
                </span>
            </div>
        </div>

        <div id="grade-vitrine"
             class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2 sm:gap-4">

            @forelse($listaProdutos as $item)
                @php
                    $produtoVitrine = $item->produto ?? null;
                    $nomeVitrine = $produtoVitrine->nome ?? 'Produto sem nome';
                    $descricaoVitrine = $produtoVitrine->descricao ?? '';
                    $imagemVitrine = $produtoVitrine->imagem ?? null;
                    $valorVitrine = (float) ($item->valor ?? 0);
                    $quantidadeVitrine = (float) ($item->quantidade ?? 0);
                @endphp

                <a
                    href="{{ route('ofertas.show', $item->id) }}"
                    class="card-vitrine group block h-full"
                    data-nome="{{ mb_strtolower($nomeVitrine) }}"
                    data-valor="{{ $valorVitrine }}"
                    data-id="{{ $item->id }}"
                    data-audio-desc="Oferta {{ $nomeVitrine }}, pescrição: {{ $descricaoVitrine }}, quantidade: {{ fmod($quantidadeVitrine, 1) == 0 ? number_format($quantidadeVitrine, 0, ',', '.') : number_format($quantidadeVitrine, 2, ',', '.') }} {{ $item->unidade ?? '' }}, preço: R$ {{ number_format($valorVitrine, 2, ',', '.') }}.">

                    <div class="bg-white dark:bg-[#111827] rounded-xl shadow-sm group-hover:shadow-lg transition-all duration-300 border border-gray-200 dark:border-[#273449] overflow-hidden flex flex-col h-full group-hover:-translate-y-0.5">

                        <div class="w-full aspect-square bg-gray-100 dark:bg-slate-800 overflow-hidden relative">
                            <img
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300 ease-out"
                                src="{{ $imagemVitrine ? (str_contains($imagemVitrine, 'assets/') ? asset($imagemVitrine) : asset('storage/' . ltrim(str_replace('public/', '', $imagemVitrine), '/'))) : asset('assets/milho.png') }}"
                                alt="{{ $nomeVitrine }}"
                                loading="lazy"
                                onerror="this.onerror=null; this.src='{{ asset('assets/milho.png') }}';">
                        </div>

                        <div class="p-2.5 sm:p-3 flex flex-col flex-1 justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-xs sm:text-lg text-gray-800 dark:text-gray-100 line-clamp-2 leading-tight group-hover:text-[#236350] dark:group-hover:text-emerald-400 transition-colors">
                                    {{ $nomeVitrine }}
                                </h3>

                                @if($descricaoVitrine)
                                    <p class="text-[14px] text-gray-400 dark:text-gray-400 line-clamp-2 mt-1">
                                        {{ $descricaoVitrine }}
                                    </p>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-gray-200 dark:border-[#273449]">
                                <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 block font-medium">
                                    {{ fmod($quantidadeVitrine, 1) == 0 ? number_format($quantidadeVitrine, 0, ',', '.') : number_format($quantidadeVitrine, 2, ',', '.') }}
                                    {{ $item->unidade ?? '' }}
                                </span>

                                <span class="text-sm sm:text-base font-extrabold text-[#1B4D3E] dark:text-emerald-400 block mt-0.5">
                                    R$ {{ number_format($valorVitrine, 2, ',', '.') }}
                                </span>
                            </div>

                            <div class="pt-2 border-t border-gray-200 dark:border-[#273449]">
                                <span class="mt-2 block w-full text-center text-[11px] font-bold text-[#236350] dark:text-emerald-400 border border-emerald-700 dark:border-emerald-500/60 group-hover:bg-emerald-700 dark:group-hover:bg-emerald-600 group-hover:text-white rounded-md py-1.5 transition-colors">
                                    Ver detalhes
                                </span>
                            </div>
                        </div>
                    </div>
                </a>

            @empty
                <div class="col-span-full bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] rounded-xl text-center py-10 px-4">
                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">
                        inventory_2
                    </span>

                    <p class="text-gray-600 dark:text-gray-300 font-semibold mt-2">
                        Nenhum lote disponível no mercado.
                    </p>

                    <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">
                        Quando houver ofertas publicadas, elas aparecerão aqui.
                    </p>
                </div>
            @endforelse
        </div>
    </section>
</div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const grade = document.getElementById('grade-vitrine');
        const ordenar = document.getElementById('ordenar-vitrine');

        if (!grade || !ordenar) return;

        const ordenarVitrine = () => {
            const cards = Array.from(
                grade.querySelectorAll('.card-vitrine')
            );

            cards.sort((a, b) => {
                if (ordenar.value === 'menor-preco') {
                    return Number(a.dataset.valor || 0) - Number(b.dataset.valor || 0);
                }

                if (ordenar.value === 'maior-preco') {
                    return Number(b.dataset.valor || 0) - Number(a.dataset.valor || 0);
                }

                if (ordenar.value === 'nome') {
                    return (a.dataset.nome || '').localeCompare(
                        b.dataset.nome || '',
                        'pt-BR'
                    );
                }

                return Number(b.dataset.id || 0) - Number(a.dataset.id || 0);
            });

            cards.forEach(card => grade.appendChild(card));
        };

        ordenar.addEventListener('change', ordenarVitrine);
        ordenarVitrine();
    });

    window.addEventListener('load', function () {
        if (!window.Echo) {
            console.info('Laravel Echo não está disponível nesta página.');
            return;
        }

        @auth
            @if(auth()->user()->isFornecedor() && auth()->user()->fornecedor)
                const fornecedorId = {{ auth()->user()->fornecedor->id }};
                const canal = window.Echo.private(`fornecedor.${fornecedorId}`);

                canal.listen('.proposta.criada', (event) => {
                    const proposta = event.proposta;

                    if (!proposta || !proposta.oferta_id) return;

                    const ofertaId = Number(proposta.oferta_id);
                    const card = document.querySelector(
                        `.card-oferta-fornecedor[data-oferta-id="${ofertaId}"]`
                    );

                    if (card) {
                        const contador = card.querySelector('.contador-propostas-oferta');
                        const atual = Number(card.dataset.novasPropostas || 0);
                        const novoTotal = atual + 1;

                        card.dataset.novasPropostas = novoTotal;

                        if (contador) {
                            contador.textContent = novoTotal;
                            contador.classList.remove('hidden');
                            contador.classList.add('inline-flex', 'proposta-nova');
                            contador.style.display = 'inline-flex';
                        }

                        const lista = card.parentElement;
                        if (lista) {
                            lista.prepend(card);
                        }
                    }

                    const contadorGeral = document.getElementById('contador-novas-propostas');
                    const indicadorGeral = document.getElementById('indicador-novas-propostas');

                    if (contadorGeral && indicadorGeral) {
                        const novoTotal = Number(contadorGeral.textContent.trim() || 0) + 1;
                        contadorGeral.textContent = novoTotal;
                        indicadorGeral.style.display = 'inline-flex';
                        indicadorGeral.title = `${novoTotal} ${novoTotal === 1 ? 'nova proposta' : 'novas propostas'}`;
                    }
                });
            @endif
        @endauth
    });
</script>
@endpush
@endsection