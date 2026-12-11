@php
    $usuario = auth()->user();
    $naoLidas = $usuario ? $usuario->unreadNotifications()->latest()->limit(15)->get() : collect();
    $totalNaoLidas = $usuario ? $usuario->unreadNotifications()->count() : 0;
@endphp

@if($usuario)
<div
    x-data="notificacoesSino({
        totalInicial: {{ $totalNaoLidas }},
        itensIniciais: @js($naoLidas->map(function ($n) {
            $d = $n->data ?? [];
            return [
                'id' => $n->id,
                'titulo' => $d['titulo'] ?? 'Notificação',
                'mensagem' => $d['mensagem'] ?? '',
                'url' => $d['url'] ?? route('home'),
                'icone' => $d['icone'] ?? 'notifications',
                'tempo' => $n->created_at?->diffForHumans() ?? 'Agora',
                'lerUrl' => route('notificacoes.ler', $n->id),
            ];
        })->values()),
        userId: {{ (int) $usuario->id }},
        homeUrl: '{{ route('home') }}',
        lerBaseUrl: '{{ url('/notificacoes') }}',
        resumoUrl: '{{ route('notificacoes.resumo') }}',
        lerTodasUrl: '{{ route('notificacoes.lerTodas') }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    @notificacao-sincronizada.window="total = $event.detail.total; itens = $event.detail.itens;"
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
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-gray-100 dark:border-[#273449]">
            <div class="flex items-center gap-2 shrink-0">
                <span class="font-semibold text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">Notificações</span>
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
                class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:underline whitespace-nowrap shrink-0 cursor-pointer"
            >
                Marcar todas como lidas
            </button>
        </div>

        <!-- Lista -->
        <div class="overflow-y-auto divide-y divide-gray-100 dark:divide-[#1f2937]">
            <template x-for="item in itens" :key="item.id">
                <form method="POST" :action="item.lerUrl || '{{ route('notificacoes.index') }}'">
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left px-4 py-3 flex items-start gap-3 hover:bg-gray-50 dark:hover:bg-gray-800/70 transition cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[20px] mt-0.5 text-emerald-600 dark:text-emerald-400 shrink-0" x-text="item.icone"></span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate" x-text="item.titulo"></p>
                            <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 line-clamp-2" x-show="item.mensagem" x-text="item.mensagem"></p>
                            <p class="text-[11px] text-gray-400 mt-1" x-text="item.tempo"></p>
                        </div>
                    </button>
                </form>
            </template>

            <div x-show="itens.length === 0" class="px-4 py-8 text-center">
                <span class="material-symbols-outlined text-3xl text-gray-400 block mb-1">notifications_off</span>
                <p class="text-sm text-gray-500 dark:text-gray-400">Nenhuma notificação não lida.</p>
            </div>
        </div>

        <div class="px-4 py-2.5 bg-gray-50 dark:bg-[#0f172a] border-t border-gray-100 dark:border-[#273449] text-center">
            <a
                href="{{ route('notificacoes.index') }}"
                class="text-xs font-semibold text-[#236350] dark:text-emerald-400 hover:underline whitespace-nowrap"
            >
                Ver histórico completo
            </a>
        </div>
    </div>
</div>
@endif
<script>
function registrarNotificacoesSino() {
    if (!window.Alpine || window.__notificacoesSinoRegistrado) return;
    window.__notificacoesSinoRegistrado = true;

    window.Alpine.data('notificacoesSino', (config) => ({
        aberta: false,
        total: config.totalInicial,
        itens: config.itensIniciais,
        _echoLigado: false,
        _pollingTimer: null,
        init() {
            const ligarEcho = () => {
                if (this._echoLigado || !window.Echo || !config.userId) return false;
                this._echoLigado = true;

                window.Echo.private(`App.Models.User.${config.userId}`)
                    .notification((payload) => {
                        this.total = (this.total || 0) + 1;
                        this.itens.unshift({
                            id: payload.id ?? Date.now(),
                            titulo: payload.titulo ?? 'Notificação',
                            mensagem: payload.mensagem ?? '',
                            url: payload.url ?? config.homeUrl,
                            icone: payload.icone ?? 'notifications',
                            tempo: 'Agora',
                            lerUrl: payload.id ? `${config.lerBaseUrl}/${payload.id}/ler` : null,
                        });
                        if (this.itens.length > 15) this.itens.pop();
                        window.dispatchEvent(new CustomEvent('notificacao-sincronizada', {
                            detail: { total: this.total, itens: this.itens }
                        }));
                        window.dispatchEvent(new CustomEvent('notificacao-recebida', { detail: payload }));
                    });

                return true;
            };

            if (!ligarEcho()) {
                let tentativas = 0;
                const esperaEcho = setInterval(() => {
                    tentativas++;
                    if (ligarEcho() || tentativas >= 20) clearInterval(esperaEcho);
                }, 250);
            }

            if (!window.__notifPollingAtivo) {
                window.__notifPollingAtivo = true;
                this._pollingTimer = setInterval(async () => {
                    if (document.hidden) return;
                    try {
                        const res = await fetch(config.resumoUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const houveNova = (data.total ?? 0) > (this.total ?? 0);

                        this.total = data.total ?? 0;
                        this.itens = Array.isArray(data.itens) ? data.itens : [];

                        window.dispatchEvent(new CustomEvent('notificacao-sincronizada', {
                            detail: { total: this.total, itens: this.itens }
                        }));

                        if (houveNova) {
                            window.dispatchEvent(new CustomEvent('notificacao-recebida'));
                        }
                    } catch (_) {}
                }, 12000);
            }
        },
        async marcarTodas() {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || config.csrfToken;
            const resp = await fetch(config.lerTodasUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
            });
            if (resp.ok) {
                this.total = 0;
                this.itens = [];
                window.dispatchEvent(new CustomEvent('notificacao-sincronizada', {
                    detail: { total: 0, itens: [] }
                }));
                window.location.reload();
            }
        },
    }));
}

document.addEventListener('alpine:init', registrarNotificacoesSino);
document.addEventListener('DOMContentLoaded', registrarNotificacoesSino);
registrarNotificacoesSino();
</script>