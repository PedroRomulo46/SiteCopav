@extends('layouts.layout')

@section('title', 'Cadastrar nova oferta')

@section('conteudo')

<style>
    html.tema-escuro input:-webkit-autofill,
    html.tema-escuro input:-webkit-autofill:hover,
    html.tema-escuro input:-webkit-autofill:focus,
    html[data-theme="dark"] input:-webkit-autofill,
    html[data-theme="dark"] input:-webkit-autofill:hover,
    html[data-theme="dark"] input:-webkit-autofill:focus {
        -webkit-text-fill-color: #f3f4f6;
        -webkit-box-shadow: 0 0 0px 1000px #161f30 inset;
        transition: background-color 5000s ease-in-out 0s;
    }
</style>

{{-- Breadcrumbs com setas garantidas via ícone --}}
<nav class="flex items-center text-sm mb-6 text-gray-600 dark:text-gray-400" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-2">

        {{-- Item 1: Início --}}
        <li class="inline-flex items-center">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors"
            >
                Início
            </a>
        </li>

        {{-- Item 2: Página Atual --}}
        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <span class="font-semibold text-gray-800 dark:text-gray-100 leading-none">
                @yield('title')
            </span>
        </li>
    </ol>
</nav>

<div class="max-w-4xl mx-auto my-6 p-6 bg-white dark:bg-[#111827] rounded-xl shadow-md border border-gray-200 dark:border-[#273449] text-left">
    <h1 class="text-2xl font-bold mb-6 text-gray-800 dark:text-gray-100">
        Cadastrar Nova Oferta
    </h1>

    {{-- Bloco para exibição de erros de validação --}}
    @if ($errors->any())
        <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/50 border-l-4 border-red-500 dark:border-red-400 text-red-700 dark:text-red-300 rounded-r-md">
            <p class="font-bold">
                Atenção! Corrija os erros abaixo:
            </p>

            <ul class="mt-2 list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $unidadesOpcoes = [
            'kg' => 'Kg',
            'saca' => 'Saca',
            'unidade' => 'Unidade',
            'peca' => 'Peça',
            'conjunto' => 'Conjunto',
        ];
        $unidadeAntiga = strtolower((string) old('unidade', ''));
    @endphp

    <form action="{{ route('ofertas.store') }}" method="POST" class="space-y-4">
        @csrf

        {{-- Campos principais --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- Produto --}}
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Produto:
                </label>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div
                        x-data="{ aberto: false }"
                        @click.outside="aberto = false"
                        class="relative flex-1 min-w-0"
                    >
                        <button
                            type="button"
                            @click="aberto = !aberto"
                            class="flex items-center justify-between w-full h-12 px-3.5
                                bg-white dark:bg-[#161f30] border {{ $errors->has('produto_id') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} rounded-lg
                                shadow-sm text-sm text-gray-700 dark:text-gray-200
                                hover:border-gray-400 dark:hover:border-slate-600
                                cursor-pointer transition-colors"
                        >
                            <span id="produtoSelecionado" class="truncate text-left">
                                {{ old('produto_id') ? ($produtos->firstWhere('id', old('produto_id'))->nome ?? 'Selecione o produto') : 'Selecione o produto' }}
                            </span>

                            <span class="material-symbols-outlined text-gray-500 dark:text-gray-400 leading-none shrink-0 ml-2">
                                expand_more
                            </span>
                        </button>

                        <ul
                            x-show="aberto"
                            x-cloak
                            class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 rounded-lg
                                z-50 w-full p-1.5 shadow-xl
                                border border-gray-200 dark:border-[#273449] max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-800"
                        >
                            @foreach($produtos as $produto)
                                <li>
                                    <button
                                        type="button"
                                        data-produto-id="{{ $produto->id }}"
                                        data-produto-nome="{{ $produto->nome }}"
                                        @click="selecionarProdutoAlpine($el); aberto = false"
                                        class="w-full text-left px-3 py-2.5 text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50 rounded-md transition-colors cursor-pointer"
                                    >
                                        {{ $produto->nome }} - {{ $produto->categoria->nome ?? 'Sem Categoria' }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>

                        <input type="hidden" name="produto_id" id="produto_id" value="{{ old('produto_id') }}" required>
                    </div>

                    {{-- Criar novo produto --}}
                    <a
                        href="{{ route('produtos.create') }}"
                        class="inline-flex items-center justify-center gap-1.5 h-12 px-4 rounded-lg text-amber-800 dark:text-amber-300 bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 hover:bg-amber-100/70 dark:hover:bg-amber-950/50 transition-colors font-semibold text-sm whitespace-nowrap shrink-0"
                    >
                        <span class="material-symbols-outlined text-lg leading-none">
                            add_circle
                        </span>
                        <span>Novo produto</span>
                    </a>
                </div>
            </div>

            {{-- Quantidade --}}
            <div>
                <label for="quantidade" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Quantidade:
                </label>

                <input
                    type="number"
                    name="quantidade"
                    id="quantidade"
                    step="1"
                    min="0"
                    value="{{ old('quantidade') }}"
                    required
                    class="w-full h-12 px-3.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border {{ $errors->has('quantidade') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
            </div>

            {{-- Valor --}}
            <div>
                <label for="valor" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Valor por quantidade (R$):
                </label>

                <input
                    type="number"
                    name="valor"
                    id="valor"
                    step="0.01"
                    min="0"
                    value="{{ old('valor') }}"
                    required
                    class="w-full h-12 px-3.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border {{ $errors->has('valor') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
            </div>

            {{-- Unidade --}}
            <div
                x-data="{ aberto: false }"
                @click.outside="aberto = false"
                class="relative"
            >
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Unidade:
                </label>

                <button
                    type="button"
                    @click="aberto = !aberto"
                    class="flex items-center justify-between w-full h-12 px-3.5
                        bg-white dark:bg-[#161f30] border {{ $errors->has('unidade') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} rounded-lg
                        shadow-sm text-sm text-gray-700 dark:text-gray-200
                        hover:border-gray-400 dark:hover:border-slate-600
                        cursor-pointer transition-colors"
                >
                    <span id="unidadeSelecionada">
                        {{ $unidadesOpcoes[$unidadeAntiga] ?? ($unidadeAntiga !== '' ? ucfirst($unidadeAntiga) : 'Selecione a unidade') }}
                    </span>

                    <span class="material-symbols-outlined text-gray-500 dark:text-gray-400 leading-none shrink-0 ml-2">
                        expand_more
                    </span>
                </button>

                <ul
                    x-show="aberto"
                    x-cloak
                    class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 rounded-lg
                        z-50 w-full p-1.5 shadow-xl border border-gray-200 dark:border-[#273449] max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-800"
                >
                    @foreach($unidadesOpcoes as $valorUnidade => $rotuloUnidade)
                        <li>
                            <button
                                type="button"
                                @click="selecionarUnidadeAlpine('{{ $valorUnidade }}', '{{ $rotuloUnidade }}'); aberto = false"
                                class="w-full text-left px-3 py-2.5 text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50 rounded-md transition-colors cursor-pointer"
                            >
                                {{ $rotuloUnidade }}
                            </button>
                        </li>
                    @endforeach
                </ul>

                <input type="hidden" name="unidade" id="unidade" value="{{ old('unidade') }}" required>
            </div>

            {{-- Valor total --}}
            <div>
                <label for="valor_total" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Valor total (R$):
                </label>

                <input
                    type="text"
                    id="valor_total"
                    readonly
                    value="R$ 0,00"
                    class="w-full h-12 px-3.5 bg-gray-50 dark:bg-[#161f30]/70 border border-gray-300 dark:border-[#273449] rounded-lg shadow-sm text-sm text-gray-700 dark:text-gray-200 font-semibold cursor-not-allowed">
            </div>

            {{-- Data de início --}}
            <div>
                <label for="data_inicio" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Data de início:
                </label>

                <input
                    type="date"
                    name="data_inicio"
                    id="data_inicio"
                    value="{{ old('data_inicio', now()->format('Y-m-d')) }}"
                    min="{{ now()->format('Y-m-d') }}"
                    class="w-full h-12 px-3.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 dark:scheme:dark dark:[&::-webkit-calendar-picker-indicator]:invert border {{ $errors->has('data_inicio') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
            </div>

            {{-- Localização --}}
            <div>
                <label for="localizacao" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Localização:
                </label>

                <input
                    type="text"
                    name="localizacao"
                    id="localizacao"
                    autocomplete="off"
                    value="{{ old('localizacao') }}"
                    placeholder="Ex: Icapuí - CE"
                    class="w-full h-12 px-3.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('localizacao') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
            </div>

            {{-- Data de término --}}
            <div>
                <label for="data_validade" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Data de término:
                </label>

                <input
                    type="date"
                    name="data_validade"
                    id="data_validade"
                    value="{{ old('data_validade') }}"
                    min="{{ old('data_inicio', now()->format('Y-m-d')) }}"
                    class="w-full h-12 px-3.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 dark:scheme:dark dark:[&::-webkit-calendar-picker-indicator]:invert border {{ $errors->has('data_validade') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400">
            </div>

            {{-- Status --}}
            <div
                x-data="{ aberto: false }"
                @click.outside="aberto = false"
                class="relative"
            >
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Status:
                </label>

                <button
                    type="button"
                    @click="aberto = !aberto"
                    class="flex items-center justify-between w-full h-12 px-3.5
                        bg-white dark:bg-[#161f30] border {{ $errors->has('status') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} rounded-lg
                        shadow-sm text-sm text-gray-700 dark:text-gray-200
                        hover:border-gray-400 dark:hover:border-slate-600
                        cursor-pointer transition-colors"
                >
                    <span id="statusSelecionado">
                        {{ old('status') === 'rascunho' ? 'Rascunho' : 'Publicada' }}
                    </span>

                    <span class="material-symbols-outlined text-gray-500 dark:text-gray-400 leading-none shrink-0 ml-2">
                        expand_more
                    </span>
                </button>

                <ul
                    x-show="aberto"
                    x-cloak
                    class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 rounded-lg
                        z-50 w-full p-1.5 shadow-xl border border-gray-200 dark:border-[#273449] divide-y divide-gray-100 dark:divide-slate-800"
                >
                    <li>
                        <button
                            type="button"
                            @click="selecionarStatusAlpine('rascunho', 'Rascunho'); aberto = false"
                            class="w-full text-left px-3 py-2.5 text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50 rounded-md transition-colors cursor-pointer"
                        >
                            Rascunho
                        </button>
                    </li>

                    <li>
                        <button
                            type="button"
                            @click="selecionarStatusAlpine('publicada', 'Publicada'); aberto = false"
                            class="w-full text-left px-3 py-2.5 text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50 rounded-md transition-colors cursor-pointer"
                        >
                            Publicada
                        </button>
                    </li>
                </ul>

                <input
                    type="hidden"
                    name="status"
                    id="status"
                    value="{{ old('status', 'publicada') }}"
                    required>
            </div>
        </div>

        {{-- Botões --}}
        <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-200 dark:border-[#273449] w-full">

            <a
                href="{{ route('ofertas.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white text-sm font-medium transition-colors"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="btn-copav inline-flex items-center justify-center px-5 py-2.5 text-white rounded-lg text-sm font-semibold shadow-md transition-all cursor-pointer border-0 hover:opacity-95"
            >
                <span>Cadastrar oferta</span>
            </button>

        </div>
    </form>
</div>

<script>
    const status = document.getElementById('status');
    const dataInicio = document.getElementById('data_inicio');
    const dataValidade = document.getElementById('data_validade');
    const quantidadeInput = document.getElementById('quantidade');
    const valorUnitarioInput = document.getElementById('valor');
    const valorTotalInput = document.getElementById('valor_total');

    const hoje = "{{ now()->format('Y-m-d') }}";

    function atualizarDataInicio() {
        if (status.value === 'publicada') {
            dataInicio.value = hoje;
            dataInicio.min = hoje;
            dataValidade.min = hoje;
        }
    }

    function atualizarValorTotal() {
        const qtd = parseFloat(quantidadeInput.value) || 0;
        const unit = parseFloat(valorUnitarioInput.value) || 0;
        const total = qtd * unit;

        valorTotalInput.value = total.toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });
    }

    quantidadeInput.addEventListener('input', atualizarValorTotal);
    valorUnitarioInput.addEventListener('input', atualizarValorTotal);

    atualizarValorTotal();

    function selecionarProdutoAlpine(element) {
        const id = element.dataset.produtoId || '';
        const nome = element.dataset.produtoNome || 'Selecione o produto';

        document.getElementById('produto_id').value = id;
        document.getElementById('produtoSelecionado').textContent = nome;
    }

    function selecionarUnidadeAlpine(valor, nome) {
        document.getElementById('unidade').value = valor;
        document.getElementById('unidadeSelecionada').textContent = nome;
    }

    function selecionarStatusAlpine(valor, nome) {
        document.getElementById('status').value = valor;
        document.getElementById('statusSelecionado').textContent = nome;

        atualizarDataInicio();
    }

    dataInicio.addEventListener('change', function () {
        dataValidade.min = dataInicio.value;

        if (
            dataValidade.value &&
            dataValidade.value < dataInicio.value
        ) {
            dataValidade.value = '';
        }
    });

    atualizarDataInicio();
</script>

@endsection