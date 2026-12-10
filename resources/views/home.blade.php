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