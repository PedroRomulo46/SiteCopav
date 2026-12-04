@extends('layouts.layout')
@section('title', 'Nova Proposta')

@section('conteudo')

@php
    $oferta = $negociacao?->oferta;
    $produto = $oferta?->produto;
    $fornecedor = $oferta?->fornecedor;
    $unidadeOferta = $oferta?->unidade ?? 'unidade';
    $quantidadeDisponivel = max(0, (float) ($oferta?->quantidade ?? 0));
    $valorAtualOferta = (float) ($oferta?->valor ?? 0);
    $stepQuantidade = strtolower((string) $unidadeOferta) === 'saca' ? '1' : '0.01';
    $minQuantidade = strtolower((string) $unidadeOferta) === 'saca' ? '1' : '0.01';
    $semEstoque = $quantidadeDisponivel <= 0;
@endphp

{{-- Breadcrumbs --}}
<nav class="flex items-center text-sm mb-6 text-gray-600 dark:text-gray-400" aria-label="Breadcrumb">
    <ol class="inline-flex flex-wrap items-center gap-2">

        {{-- Item 1: Início --}}
        <li class="inline-flex items-center">
            <a href="{{ route('home') }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#236350] dark:hover:text-emerald-400 transition-colors"
            data-audio-desc="Voltar para o início.">
                Início
            </a>
        </li>

        {{-- Item 2: Nome do Produto / Oferta --}}
        @if($oferta && $produto)
            <li class="inline-flex items-center gap-2">
                <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
                <a href="{{ route('ofertas.show', $oferta) }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#236350] dark:hover:text-emerald-400 transition-colors"
                data-audio-desc="Visualizar a oferta.">
                    {{ $produto->nome ?? 'Oferta' }}
                </a>
            </li>
        @endif

        {{-- Item 3: Painel de Negociação --}}
        <li class="inline-flex items-center gap-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <a href="{{ route('negociacoes.show', $negociacao) }}" class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-[#236350] dark:hover:text-emerald-400 transition-colors"
            data-audio-desc="Voltar para o painel de negociação.">
                Painel de Negociação
            </a>
        </li>

        {{-- Item 4: Página Atual --}}
        <li class="inline-flex items-center gap-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <span class="font-semibold text-gray-800 dark:text-gray-100 leading-none">
                Nova proposta
            </span>
        </li>

    </ol>
</nav>

<div class="max-w-4xl mx-auto my-6 p-6 bg-white dark:bg-[#111827] rounded-xl shadow-md border border-gray-200 dark:border-[#273449] text-left">
    <h1 class="text-2xl font-bold mb-6 text-gray-800 dark:text-gray-100">
        Nova Proposta
    </h1>

    {{-- Resumo da Oferta Atual --}}
    <div class="bg-gray-50 dark:bg-[#161f30] border border-gray-200 dark:border-[#273449] rounded-lg p-4 mb-6">
        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item em Negociação</span>
        <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 mb-3 mt-0.5">
            {{ $produto?->nome ?? 'Produto não informado' }}
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
            <div>
                <span class="text-gray-500 dark:text-gray-400 block">Fornecedor:</span>
                <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $fornecedor?->nome ?? 'Fornecedor não informado' }}</span>
            </div>

            <div>
                <span class="text-gray-500 dark:text-gray-400 block">Valor atual da oferta:</span>
                <span class="font-semibold text-gray-800 dark:text-gray-100">
                    R$ {{ number_format($valorAtualOferta, 2, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-gray-500 dark:text-gray-400 block">Quantidade disponível:</span>
                <span class="font-semibold text-gray-800 dark:text-gray-100">
                    @if(strtolower((string) $unidadeOferta) === 'saca')
                        {{ number_format($quantidadeDisponivel, 0, ',', '.') }}
                    @else
                        {{ fmod($quantidadeDisponivel, 1) == 0 ? number_format($quantidadeDisponivel, 0, ',', '.') : number_format($quantidadeDisponivel, 2, ',', '.') }}
                    @endif
                    {{ $unidadeOferta }}
                </span>
            </div>
        </div>
    </div>

    @if($semEstoque)
        <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/40 border-l-4 border-amber-500 text-amber-800 dark:text-amber-200 rounded-r-md text-sm">
            Esta oferta não possui quantidade disponível no momento para novas propostas.
        </div>
    @endif

    {{-- Exibição de Erros de Validação --}}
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

    {{-- Formulário de Proposta --}}
    <form action="{{ route('propostas.store') }}" method="POST" class="space-y-4">
        @csrf

        <input
            type="hidden"
            name="negociacao_id"
            value="{{ $negociacao?->id }}">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Valor da Proposta --}}
            <div>
                <label for="valor_proposta" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Valor da proposta (R$):
                </label>
                <input
                    type="number"
                    name="valor"
                    id="valor_proposta"
                    step="0.01"
                    min="0"
                    value="{{ old('valor', $valorAtualOferta > 0 ? number_format($valorAtualOferta, 2, '.', '') : '') }}"
                    required
                    @disabled($semEstoque)
                    placeholder="0,00"
                    class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('valor') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400 disabled:opacity-60 disabled:cursor-not-allowed">
            </div>

            {{-- Quantidade --}}
            <div>
                <label for="quantidade_proposta" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                    Quantidade (em {{ $unidadeOferta }}):
                </label>
                <input
                    type="number"
                    name="quantidade"
                    id="quantidade_proposta"
                    step="{{ $stepQuantidade }}"
                    min="{{ $minQuantidade }}"
                    @if(! $semEstoque) max="{{ $quantidadeDisponivel }}" @endif
                    value="{{ old('quantidade') }}"
                    required
                    @disabled($semEstoque)
                    placeholder="Informe a quantidade (máx. {{ $quantidadeDisponivel }})"
                    class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('quantidade') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400 disabled:opacity-60 disabled:cursor-not-allowed">
            </div>
        </div>

        {{-- Valor a Pagar --}}
        <div>
            <label for="valor_a_pagar" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                Valor a pagar (R$):
            </label>
            <input
                type="text"
                id="valor_a_pagar"
                readonly
                value="R$ 0,00"
                class="w-full p-3 bg-gray-50 dark:bg-[#161f30]/70 border border-gray-300 dark:border-[#273449] rounded-lg shadow-sm text-sm text-gray-700 dark:text-gray-200 font-semibold cursor-not-allowed">
        </div>

        {{-- Observação --}}
        <div>
            <label for="observacao_proposta" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">
                Observação:
            </label>
            <textarea
                name="observacao"
                id="observacao_proposta"
                rows="3"
                @disabled($semEstoque)
                placeholder="Adicione observações ou detalhes adicionais à sua proposta..."
                class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border {{ $errors->has('observacao') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-[#273449]' }} shadow-sm outline-none transition focus:ring-2 focus:ring-[#236350] focus:border-[#236350] dark:focus:border-emerald-400 disabled:opacity-60 disabled:cursor-not-allowed"
            >{{ old('observacao') }}</textarea>
        </div>

        {{-- Botões de Ação --}}
        <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-200 dark:border-[#273449]">
            <a
                href="{{ route('negociacoes.show', $negociacao) }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white text-sm font-medium transition-colors">
                Cancelar
            </a>

            <button
                type="submit"
                @disabled($semEstoque)
                class="btn-copav inline-flex items-center justify-center text-white px-5 py-2.5 rounded-lg transition-opacity hover:opacity-95 font-medium text-sm shadow-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <span>Enviar proposta</span>
            </button>
        </div>
    </form>
</div>

<script>
    const inputValorProposta = document.getElementById('valor_proposta');
    const inputQuantidadeProposta = document.getElementById('quantidade_proposta');
    const inputValorAPagar = document.getElementById('valor_a_pagar');

    function atualizarValorAPagar() {
        const valor = parseFloat(inputValorProposta?.value) || 0;
        const quantidade = parseFloat(inputQuantidadeProposta?.value) || 0;
        const total = valor * quantidade;

        if (inputValorAPagar) {
            inputValorAPagar.value = total.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
        }
    }

    inputValorProposta?.addEventListener('input', atualizarValorAPagar);
    inputQuantidadeProposta?.addEventListener('input', atualizarValorAPagar);

    atualizarValorAPagar();
</script>

@endsection