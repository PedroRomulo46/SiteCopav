@extends('layouts.layout')

@section('title', 'Solicitações de Fornecedor')

@section('conteudo')

<nav class="flex items-center text-sm mb-6 text-gray-600 dark:text-gray-400" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-2">
        <li class="inline-flex items-center">
            <a href="{{ route('home') }}" class="hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">Início</a>
        </li>
        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">Painel Administrativo</a>
        </li>
        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <span class="font-semibold text-gray-800 dark:text-gray-100 leading-none">@yield('title')</span>
        </li>
    </ol>
</nav>

<div class="w-full max-w-7xl mx-auto space-y-6 text-left">

    @if(session('sucesso'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/50 border-l-4 border-emerald-600 dark:border-emerald-400 text-emerald-800 dark:text-emerald-200 rounded-r-md flex items-center justify-between shadow-sm">
            <span>{{ session('sucesso') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-sm font-bold cursor-pointer">✕</button>
        </div>
    @endif

    <div class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Solicitações para Virar Fornecedor</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Analise os dados enviados pelos clientes e aprove ou recuse o acesso como fornecedor.
        </p>
    </div>

    {{-- Lista de Pendentes --}}
    <section class="space-y-4">
        <h2 class="text-lg font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2">
            <span>Pendentes de aprovação</span>
            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                {{ $pendentes->count() }}
            </span>
        </h2>

        @forelse($pendentes as $item)
            <div class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-[#273449]">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $item->nome }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Solicitado por: <strong class="text-gray-700 dark:text-gray-200">{{ $item->usuario->nome ?? 'Usuário' }}</strong>
                            ({{ $item->usuario->email ?? 'Sem e-mail' }}) • {{ $item->created_at?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800 w-fit">
                        Pendente
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm text-gray-700 dark:text-gray-300">
                    <p><strong class="text-gray-900 dark:text-gray-100">CPF/CNPJ:</strong> {{ $item->documento }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-100">Telefone:</strong> {{ $item->telefone }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-100">Cidade/UF:</strong> {{ $item->cidade }}/{{ $item->estado }}</p>
                    <p class="sm:col-span-2 lg:col-span-3"><strong class="text-gray-900 dark:text-gray-100">Endereço:</strong> {{ $item->endereco }}</p>
                    @if($item->descricao)
                        <p class="sm:col-span-2 lg:col-span-3"><strong class="text-gray-900 dark:text-gray-100">Descrição:</strong> {{ $item->descricao }}</p>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-[#273449]">
                    <form action="{{ route('admin.fornecedores.rejeitar', $item) }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        @csrf
                        <input
                            type="text"
                            name="motivo_rejeicao"
                            placeholder="Motivo da recusa (opcional)"
                            class="px-3 py-2 rounded-lg text-xs bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none"
                        >
                        <button
                            type="submit"
                            onclick="return confirm('Deseja recusar esta solicitação?');"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer"
                        >
                            Recusar
                        </button>
                    </form>

                    <form action="{{ route('admin.fornecedores.aprovar', $item) }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="btn-copav px-4 py-2 rounded-lg text-xs font-semibold text-white shadow-sm cursor-pointer"
                        >
                            Aprovar e tornar fornecedor
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-[#111827] p-8 rounded-2xl border border-dashed border-gray-300 dark:border-[#273449] text-center text-sm text-gray-500 dark:text-gray-400">
                Nenhuma solicitação pendente no momento.
            </div>
        @endforelse
    </section>

    {{-- Histórico recente --}}
    @if($historico->isNotEmpty())
        <section class="space-y-3 pt-4">
            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Analisadas recentemente</h2>
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-gray-200 dark:border-[#273449] divide-y divide-gray-100 dark:divide-[#273449]">
                @foreach($historico as $item)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                        <div>
                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ $item->nome }}</span>
                            <span class="text-gray-500 dark:text-gray-400">({{ $item->usuario->email ?? '' }})</span>
                            @if($item->motivo_rejeicao)
                                <p class="text-xs text-red-600 dark:text-red-400 mt-0.5">Motivo: {{ $item->motivo_rejeicao }}</p>
                            @endif
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold w-fit {{ $item->status === 'ativo' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' }}">
                            {{ $item->status === 'ativo' ? 'Aprovado' : 'Recusado' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection