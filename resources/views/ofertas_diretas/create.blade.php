@extends('layouts.layout')

@section('title', 'Fazer Oferta Direta')

@section('conteudo')

@php
    $demandaIdInicial = old('demanda_id') ?? request('demanda_id') ?? request('demanda');
    $demandaSelecionada = $demandaIdInicial
        ? $demandas->firstWhere('id', (int) $demandaIdInicial)
        : null;

    $veioDeDetalheDemanda = $demandaSelecionada !== null
        || str_contains((string) url()->previous(), '/demandas/');

    $nomeEmpresaSelecionada = $demandaSelecionada?->cliente->nome
        ?? $demandaSelecionada?->cliente->name
        ?? 'empresa';
@endphp

{{-- Breadcrumbs com setas garantidas via ícone --}}
<nav class="flex items-center text-sm mb-6 text-gray-600 dark:text-gray-400" aria-label="Breadcrumb">
    <ol class="inline-flex flex-wrap items-center gap-y-1 space-x-2">
        <li class="inline-flex items-center">
            <a href="{{ route('home') }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">
                Início
            </a>
        </li>

        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <a href="{{ route('demandas.index') }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">
                Demandas
            </a>
        </li>

        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <a href="{{ route('demandas.show', $demandaSelecionada) }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">
                Detalhes da Demanda
            </a>
        </li>


        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <span class="font-semibold text-gray-800 dark:text-gray-100 leading-none">
                @yield('title')
            </span>
        </li>
    </ol>
</nav>

<div class="max-w-4xl mx-auto px-4 py-6 text-left">

    {{-- Card --}}
    <div class="bg-white dark:bg-[#111827] rounded-xl shadow-md border border-gray-200 dark:border-[#273449] overflow-hidden">

        {{-- Cabeçalho --}}
        <div class="p-6 border-b border-gray-100 dark:border-[#273449]">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-emerald-50 dark:bg-emerald-950/60 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[#236350] dark:text-emerald-400 leading-none">
                        local_offer
                    </span>
                </div>

                <div>
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                        Fazer Oferta Direta
                    </h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Selecione uma demanda e informe sua oferta.
                    </p>
                </div>
            </div>
        </div>

        {{-- Erros --}}
        @if ($errors->any())
            <div class="mx-6 mt-6 p-4 bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/60 rounded-lg text-red-700 dark:text-red-300">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined leading-none">
                        error
                    </span>
                    <p class="font-bold">
                        Atenção! Corrija os erros abaixo:
                    </p>
                </div>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Formulário --}}
        <form action="{{ route('ofertas-diretas.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            {{-- Demanda --}}
            <div id="containerDropdownDemanda" class="relative w-full">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Demanda:
                </label>

                <button
                    type="button"
                    id="btnDropdownDemanda"
                    aria-expanded="false"
                    onclick="alternarDropdownDemanda(event)"
                    class="flex items-center justify-between w-full p-3
                           bg-white dark:bg-[#161f30] border {{ $errors->has('demanda_id') ? 'border-red-500 dark:border-red-400' : 'border-gray-200 dark:border-[#273449]' }} rounded-lg
                           shadow-sm text-gray-700 dark:text-gray-200
                           hover:border-gray-300 dark:hover:border-slate-600
                           cursor-pointer transition-colors">
                    <span id="demandaSelecionada" class="truncate {{ $demandaSelecionada ? 'text-gray-800 dark:text-gray-100 font-medium' : 'text-gray-400 dark:text-gray-500' }}">
                        {{ $demandaSelecionada?->nome_produto ?? 'Selecione uma demanda' }}
                    </span>
                    <span id="iconeDropdownDemanda" class="material-symbols-outlined text-gray-500 dark:text-gray-400 leading-none shrink-0 transition-transform duration-150">
                        expand_more
                    </span>
                </button>

                <ul
                    id="listaDropdownDemanda"
                    class="hidden absolute left-0 right-0 bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 rounded-lg
                           z-50 w-full p-2 shadow-xl mt-1
                           border border-gray-100 dark:border-[#273449] max-h-64 overflow-y-auto">

                    @forelse($demandas as $demanda)
                        @php
                            $nomeEmpresa = $demanda->cliente->nome
                                ?? $demanda->cliente->name
                                ?? 'Empresa não informada';
                        @endphp
                        <li>
                            <a
                                href="#"
                                data-demanda-id="{{ $demanda->id }}"
                                data-demanda-nome="{{ $demanda->nome_produto }}"
                                data-demanda-empresa="{{ $nomeEmpresa }}"
                                data-demanda-quantidade="{{ $demanda->quantidade }}"
                                data-demanda-unidade="{{ $demanda->unidade ?? '' }}"
                                onclick="selecionarDemanda(event, this)"
                                class="flex flex-col text-left px-3 py-2 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 rounded-md transition-colors">
                                <span class="font-medium text-gray-800 dark:text-gray-100">
                                    {{ $demanda->nome_produto }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $nomeEmpresa }}
                                    ·
                                    {{ $demanda->quantidade }}
                                    {{ $demanda->unidade ?? '' }}
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
                            Nenhuma demanda disponível no momento.
                        </li>
                    @endforelse
                </ul>

                <input
                    type="hidden"
                    name="demanda_id"
                    id="demanda_id"
                    value="{{ $demandaSelecionada?->id ?? old('demanda_id') }}"
                    required>
            </div>

            {{-- Informações da demanda selecionada --}}
            <div
                id="infoDemanda"
                class="{{ $demandaSelecionada ? '' : 'hidden' }}
                       p-4 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-100 dark:border-emerald-800/60 rounded-lg">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-[#236350] dark:text-emerald-400 leading-none shrink-0 mt-0.5">
                        info
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                            Demanda selecionada
                        </p>
                        <p id="detalhesDemanda" class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                            @if($demandaSelecionada)
                                {{ $demandaSelecionada->quantidade }}
                                {{ $demandaSelecionada->unidade ?? '' }}
                                solicitados por
                                {{ $nomeEmpresaSelecionada }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Quantidade e valor --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                {{-- Quantidade --}}
                <div>
                    <label for="quantidade" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                        Quantidade que consegue fornecer:
                    </label>
                    <div class="relative">
                        <input
                            type="number"
                            name="quantidade"
                            id="quantidade"
                            step="0.01"
                            min="0"
                            value="{{ old('quantidade') }}"
                            required
                            placeholder="Ex: 100"
                            class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('quantidade') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }}
                                   shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
                    </div>
                </div>

                {{-- Valor --}}
                <div>
                    <label for="valor" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                        Valor da oferta (R$):
                    </label>
                    <div class="relative">
                        <input
                            type="number"
                            name="valor"
                            id="valor"
                            step="0.01"
                            min="0"
                            value="{{ old('valor') }}"
                            placeholder="0,00"
                            required
                            class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('valor') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }}
                                   shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
                    </div>
                </div>
            </div>

            {{-- Observação --}}
            <div>
                <label for="observacao" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Observação:
                </label>
                <textarea
                    name="observacao"
                    id="observacao"
                    rows="4"
                    placeholder="Informe detalhes sobre sua oferta..."
                    class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('observacao') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }}
                           shadow-sm resize-none outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">{{ old('observacao') }}</textarea>
            </div>

            {{-- Botões --}}
            <div class="flex items-center justify-between pt-5 border-t border-gray-200 dark:border-[#273449]">
                <a
                    href="{{ $demandaSelecionada ? route('demandas.show', $demandaSelecionada) : route('demandas.index') }}"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white text-sm font-medium transition-colors">
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5
                           btn-copav text-white rounded-lg text-sm font-semibold
                           shadow-md transition-all hover:opacity-95 cursor-pointer">
                    <span class="material-symbols-outlined text-lg leading-none">
                        send
                    </span>
                    <span>Enviar oferta</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function fecharDropdownDemanda() {
        const lista = document.getElementById('listaDropdownDemanda');
        const botao = document.getElementById('btnDropdownDemanda');
        const icone = document.getElementById('iconeDropdownDemanda');

        if (lista) lista.classList.add('hidden');
        if (botao) botao.setAttribute('aria-expanded', 'false');
        if (icone) icone.classList.remove('rotate-180');
    }

    function alternarDropdownDemanda(event) {
        event.preventDefault();
        event.stopPropagation();

        const lista = document.getElementById('listaDropdownDemanda');
        const botao = document.getElementById('btnDropdownDemanda');
        const icone = document.getElementById('iconeDropdownDemanda');

        if (!lista) return;

        const estaFechado = lista.classList.contains('hidden');
        if (estaFechado) {
            lista.classList.remove('hidden');
            botao?.setAttribute('aria-expanded', 'true');
            icone?.classList.add('rotate-180');
        } else {
            fecharDropdownDemanda();
        }
    }

    function selecionarDemanda(event, element) {
        event.preventDefault();
        event.stopPropagation();

        const id = element.dataset.demandaId || '';
        const nome = element.dataset.demandaNome || 'Selecione uma demanda';
        const empresa = element.dataset.demandaEmpresa || 'empresa';
        const quantidade = element.dataset.demandaQuantidade || '';
        const unidade = element.dataset.demandaUnidade || '';

        document.getElementById('demanda_id').value = id;

        const selecionada = document.getElementById('demandaSelecionada');
        selecionada.textContent = nome;
        selecionada.classList.remove('text-gray-400', 'dark:text-gray-500');
        selecionada.classList.add('text-gray-800', 'dark:text-gray-100', 'font-medium');

        const sufixoUnidade = unidade ? ' ' + unidade : '';
        document.getElementById('detalhesDemanda').textContent =
            quantidade + sufixoUnidade + ' solicitados por ' + empresa;

        document.getElementById('infoDemanda').classList.remove('hidden');

        fecharDropdownDemanda();
    }

    document.addEventListener('click', function (event) {
        const container = document.getElementById('containerDropdownDemanda');
        if (container && !container.contains(event.target)) {
            fecharDropdownDemanda();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            fecharDropdownDemanda();
        }
    });
</script>

@endsection