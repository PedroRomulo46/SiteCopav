@extends('layouts.layout')

@section('title', 'Histórico de Notificações')

@section('conteudo')
<div class="max-w-4xl mx-auto">
    {{-- Cabeçalho da página --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">
                Notificações
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                Histórico completo de alertas de propostas, pagamentos e conversas.
            </p>
        </div>

        @if(auth()->user()->unreadNotifications()->count() > 0)
            <form method="POST" action="{{ route('notificacoes.lerTodas') }}">
                @csrf
                <button
                    type="submit"
                    class="btn btn-sm bg-[#236350] hover:bg-[#1B4D3E] text-white border-none"
                >
                    <span class="material-symbols-outlined text-base">done_all</span>
                    <span>Marcar todas como lidas</span>
                </button>
            </form>
        @endif
    </div>

    @php
        $abasTipo = [
            'todas'     => ['label' => 'Todas', 'icone' => 'notifications'],
            'proposta'  => ['label' => 'Propostas / Ofertas', 'icone' => 'handshake'],
            'pagamento' => ['label' => 'Pagamentos', 'icone' => 'payments'],
            'chat'      => ['label' => 'Chats', 'icone' => 'chat'],
            'geral'     => ['label' => 'Geral', 'icone' => 'info'],
        ];
    @endphp

    <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4">
        @foreach($abasTipo as $chave => $aba)
            @php $ativa = ($tipoFiltro ?? 'todas') === $chave; @endphp
            <a
                href="{{ route('notificacoes.index', $chave === 'todas' ? [] : ['tipo' => $chave]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap border transition-colors {{ $ativa ? 'bg-[#236350] text-white border-[#236350]' : 'bg-white dark:bg-[#111827] text-gray-700 dark:text-gray-200 border-gray-200 dark:border-[#273449] hover:bg-gray-50 dark:hover:bg-gray-800' }}"
            >
                <span class="material-symbols-outlined text-sm leading-none">{{ $aba['icone'] }}</span>
                <span>{{ $aba['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Lista do histórico --}}
    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm overflow-hidden divide-y divide-gray-100 dark:divide-[#1f2937]">
        @forelse($notificacoes as $notif)
            @php
                $dados = $notif->data ?? [];
                $titulo = $dados['titulo'] ?? 'Notificação';
                $mensagem = $dados['mensagem'] ?? '';
                $url = $dados['url'] ?? route('home');
                $icone = $dados['icone'] ?? 'notifications';
                $tipo = $dados['tipo'] ?? 'geral';
                $naoLida = is_null($notif->read_at);
            @endphp

            <div class="flex items-start justify-between gap-3 p-4 transition-colors {{ $naoLida ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50' }}">
                <form method="POST" action="{{ route('notificacoes.ler', $notif->id) }}" class="flex-1 min-w-0">
                    @csrf
                    <button type="submit" class="w-full text-left flex items-start gap-3 cursor-pointer">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $naoLida ? 'bg-emerald-100 text-[#1B4D3E] dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }}">
                            <span class="material-symbols-outlined text-xl">{{ $icone }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                    {{ $titulo }}
                                </span>

                                <span class="badge badge-xs uppercase tracking-wide {{ $naoLida ? 'bg-[#236350] text-white border-none' : 'badge-ghost text-gray-500' }}">
                                    {{ $tipo }}
                                </span>

                                @if($naoLida)
                                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500" title="Não lida"></span>
                                @endif
                            </div>

                            @if($mensagem !== '')
                                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1">
                                    {{ $mensagem }}
                                </p>
                            @endif

                            <div class="flex items-center gap-3 mt-1.5 text-[11px] text-gray-400">
                                <span>{{ $notif->created_at?->diffForHumans() }}</span>
                                <span>•</span>
                                <span>{{ $naoLida ? 'Não lida' : 'Lida ' . $notif->read_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </button>
                </form>
            </div>
        @empty
            <div class="p-10 text-center">
                <span class="material-symbols-outlined text-4xl text-gray-400 block mb-2">notifications_off</span>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-300">
                    Você ainda não tem notificações no histórico.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Paginação --}}
    @if($notificacoes->hasPages())
        <div class="mt-4">
            {{ $notificacoes->links() }}
        </div>
    @endif
</div>
@endsection