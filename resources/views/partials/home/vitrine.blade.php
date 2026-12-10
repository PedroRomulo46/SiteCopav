<section class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div class="w-full text-left">
            <h2 class="text-lg sm:text-2xl font-bold text-gray-800 dark:text-gray-100 leading-snug">
                Produtos que você pode se interessar...
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Explore os lotes disponíveis no marketplace.
            </p>
        </div>

        <div class="relative flex justify-start sm:justify-end shrink-0">
            <label class="sr-only" for="ordenar-vitrine">Ordenar lotes</label>
            <div class="relative inline-flex items-center">
                <select
                    id="ordenar-vitrine"
                    data-audio-menu="true"
                    data-audio-desc="Abre as opções para ordenar os lotes, mais recentes, menor preço ou maior preço."
                    class="appearance-none bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] rounded-lg pl-3.5 pr-9 py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-100 shadow-xs cursor-pointer transition focus:outline-none focus:border-[#236350] dark:focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 dark:focus:ring-emerald-900/40"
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
    </div>

    <div id="grade-vitrine"
         class="w-full grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2.5 sm:gap-4">
        @forelse($listaProdutos as $item)
            @php
                $produtoVitrine = $item->produto ?? null;
                $nomeVitrine = $produtoVitrine->nome ?? 'Produto sem nome';
                $nomeVendedor = $item->fornecedor->nome ?? $produtoVitrine->fornecedor->nome ?? 'Vendedor não informado';
                $imagemVitrine = $produtoVitrine->imagem ?? null;
                $valorVitrine = (float) ($item->valor ?? 0);
                $qtdUnidadeVitrine = $formatarQtd($item->quantidade ?? 0, $item->unidade ?? '');
                $srcImagem = $imagemVitrine
                    ? (str_contains($imagemVitrine, 'assets/') ? asset($imagemVitrine) : asset('storage/' . ltrim(str_replace('public/', '', $imagemVitrine), '/')))
                    : asset('assets/milho.png');
            @endphp

            <a
                href="{{ route('ofertas.show', $item->id) }}"
                class="card-vitrine group block h-full"
                data-nome="{{ mb_strtolower($nomeVitrine) }}"
                data-valor="{{ $valorVitrine }}"
                data-id="{{ $item->id }}"
                data-audio-desc="Oferta {{ $nomeVitrine }}, vendedor {{ $nomeVendedor }}, quantidade {{ $qtdUnidadeVitrine }}, preço R$ {{ number_format($valorVitrine, 2, ',', '.') }}.">

                <div class="bg-white dark:bg-[#111827] rounded-xl shadow-sm group-hover:shadow-lg transition-all duration-300 border border-gray-200 dark:border-[#273449] overflow-hidden flex flex-col h-full group-hover:-translate-y-0.5">
                    <div class="w-full aspect-square bg-gray-100 dark:bg-slate-800 overflow-hidden relative">
                        <img
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300 ease-out"
                            src="{{ $srcImagem }}"
                            alt="{{ $nomeVitrine }}"
                            loading="lazy"
                            onerror="this.onerror=null; this.src='{{ asset('assets/milho.png') }}';">
                    </div>

                    <div class="p-2.5 sm:p-3 flex flex-col flex-1 justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-xs sm:text-base text-gray-800 dark:text-gray-100 line-clamp-2 leading-tight group-hover:text-[#236350] dark:group-hover:text-emerald-400 transition-colors">
                                {{ $nomeVitrine }}
                            </h3>
                            <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                                Vendedor: <strong class="text-gray-700 dark:text-gray-200 font-semibold">{{ $nomeVendedor }}</strong>
                            </p>
                        </div>

                        <div class="space-y-2">
                            <div class="pt-2 border-t border-gray-200 dark:border-[#273449]">
                                <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 block font-medium">
                                    {{ $qtdUnidadeVitrine }}
                                </span>
                                <span class="text-sm sm:text-base font-extrabold text-[#1B4D3E] dark:text-emerald-400 block mt-0.5">
                                    R$ {{ number_format($valorVitrine, 2, ',', '.') }}
                                </span>
                            </div>

                            <span class="block w-full text-center text-[11px] font-bold text-[#236350] dark:text-emerald-400 border border-emerald-700 dark:border-emerald-500/60 group-hover:bg-emerald-700 dark:group-hover:bg-emerald-600 group-hover:text-white rounded-md py-1.5 transition-colors">
                                Ver detalhes
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] rounded-xl text-center py-10 px-4">
                <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">inventory_2</span>
                <p class="text-gray-600 dark:text-gray-300 font-semibold mt-2">Nenhum lote disponível no mercado.</p>
                <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Quando houver ofertas publicadas, elas aparecerão aqui.</p>
            </div>
        @endforelse
    </div>

    <div id="paginacao-vitrine" class="hidden items-center justify-center gap-3 pt-4">
        <button
            type="button"
            id="vitrine-pagina-anterior"
            aria-label="Página anterior da vitrine"
            data-audio-desc="Página anterior de produtos."
            class="inline-flex items-center justify-center w-9 h-9 bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
            <span class="material-symbols-outlined text-lg leading-none">chevron_left</span>
        </button>

        <span id="vitrine-info-pagina" class="text-xs sm:text-sm font-semibold text-gray-600 dark:text-gray-300">
            Página 1 de 1
        </span>

        <button
            type="button"
            id="vitrine-proxima-pagina"
            aria-label="Próxima página da vitrine"
            data-audio-desc="Próxima página de produtos."
            class="inline-flex items-center justify-center w-9 h-9 bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
            <span class="material-symbols-outlined text-lg leading-none">chevron_right</span>
        </button>
    </div>
</section>