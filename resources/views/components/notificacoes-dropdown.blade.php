@php
    $usuario = auth()->user();
    $naoLidas = $usuario ? $usuario->unreadNotifications()->latest()->limit(15)->get() : collect();
    $totalNaoLidas = $usuario ? $usuario->unreadNotifications()->count() : 0;
@endphp

@if($usuario)
<div
    x-data="{
        aberta: false,
        total: {{ $totalNaoLidas }},
        async marcarTodas() {
            const resp = await fetch('{{ route('notificacoes.lerTodas') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
            });
            if (resp.ok) {
                this.total = 0;
                window.location.reload();
            }
        }
    }"
    @keydown.escape.window="aberta = false"
    class="relative"
>
    <!-- Botão do Sino -->
    <button
        type="button"
        @click="aberta = !aberta"
        aria-label="Notificações"
        data-audio-desc="Abrir notificações."
        class="relative w-10 h-10 inline-flex items-center justify-center rounded-lg text-white hover:bg-[#236350] dark:hover:bg-emerald-600 transition-colors focus:outline-none cursor-pointer shrink-0"
    >
        <span class="material-symbols-outlined text-2xl leading-none">notifications</span>

        <span
            x-show="total > 0"
            x-cloak
            @if($totalNaoLidas === 0) style="display: none;" @endif
            x-text="total > 99 ? '99+' : total"
            class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-400 text-[#1B4D3E] dark:bg-emerald-300 dark:text-emerald-950 text-[10px] font-extrabold leading-none flex items-center justify-center shadow-sm ring-2 ring-[#1B4D3E] dark:ring-emerald-700"
        >{{ $totalNaoLidas > 99 ? '99+' : $totalNaoLidas }}</span>
    </button>

    <!-- Painel / Dropdown -->
    <div
        x-show="aberta"
        x-cloak
        @click.outside="aberta = false"
        x-transition.opacity.duration.150ms
        class="fixed sm:absolute left-3 right-3 sm:left-auto sm:right-0 mt-2 w-auto sm:w-96 max-h-[75vh] flex flex-col rounded-2xl bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] shadow-xl z-50 overflow-hidden"
    >
        <!-- Cabeçalho -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-[#273449]">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-sm text-gray-900 dark:text-gray-100">Notificações</span>
                <span
                    x-show="total > 0"
                    x-text="total"
                    class="px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"
                ></span>
            </div>

            <button
                type="button"
                x-show="total > 0"
                @click="marcarTodas()"
                class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:underline"
            >
                Marcar todas como lidas
            </button>
        </div>

        <!-- Lista -->
        <div class="overflow-y-auto divide-y divide-gray-100 dark:divide-[#1f2937]">
            @forelse($naoLidas as $notif)
                @php
                    $dados = $notif->data ?? [];
                    $titulo = $dados['titulo'] ?? 'Notificação';
                    $mensagem = $dados['mensagem'] ?? '';
                    $url = $dados['url'] ?? route('home');
                    $icone = $dados['icone'] ?? 'notifications';
                @endphp

                <form method="POST" action="{{ route('notificacoes.ler', $notif->id) }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left px-4 py-3 flex items-start gap-3 hover:bg-gray-50 dark:hover:bg-gray-800/70 transition"
                    >
                        <span class="material-symbols-outlined text-[20px] mt-0.5 text-emerald-600 dark:text-emerald-400 shrink-0">
                            {{ $icone }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                {{ $titulo }}
                            </p>
                            @if($mensagem !== '')
                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 line-clamp-2">
                                    {{ $mensagem }}
                                </p>
                            @endif
                            <p class="text-[11px] text-gray-400 mt-1">
                                {{ $notif->created_at?->diffForHumans() }}
                            </p>
                        </div>
                    </button>
                </form>
            @empty
                <div class="px-4 py-8 text-center">
                    <span class="material-symbols-outlined text-3xl text-gray-400 block mb-1">notifications_off</span>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Nenhuma notificação não lida.</p>
                </div>
            @endforelse
        </div>
        <div class="px-4 py-2.5 bg-gray-50 dark:bg-[#0f172a] border-t border-gray-100 dark:border-[#273449] text-center">
            <a
                href="{{ route('notificacoes.index') }}"
                class="text-xs font-semibold text-[#236350] dark:text-emerald-400 hover:underline"
            >
                Ver histórico completo
            </a>
        </div>
    </div>
</div>
@endif