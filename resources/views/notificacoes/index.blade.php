@extends('layouts.layout')

@section('title', 'Histórico de Notificações')

@section('conteudo')
@php
    $usuario = auth()->user();
    $rawPrefs = $prefs ?? ($usuario->preferencias_notificacoes ?? []);
    $prefsArray = is_string($rawPrefs)
        ? (json_decode($rawPrefs, true) ?: [])
        : (is_array($rawPrefs) ? $rawPrefs : (array) $rawPrefs);

    $agruparPropostas = request()->has('agrupar')
        ? request()->boolean('agrupar')
        : (bool) ($prefsArray['agrupar_propostas'] ?? true);

    $tipoAtual = $tipoFiltro ?? 'todas';

    $abasTipo = [
        'todas'     => ['label' => 'Todas', 'icone' => 'notifications'],
        'proposta'  => ['label' => 'Propostas / Ofertas', 'icone' => 'handshake'],
        'pagamento' => ['label' => 'Pagamentos', 'icone' => 'payments'],
        'chat'      => ['label' => 'Chats', 'icone' => 'chat'],
        'geral'     => ['label' => 'Geral', 'icone' => 'info'],
    ];

    // Monta os itens da página atual (agrupando propostas do mesmo produto quando ativo)
    $itensExibicao = collect();
    $indicesPorGrupo = [];

    foreach ($notificacoes as $notif) {
        $dados = $notif->data ?? [];
        $titulo = $dados['titulo'] ?? 'Notificação';
        $mensagem = $dados['mensagem'] ?? '';
        $url = $dados['url'] ?? null;
        $icone = $dados['icone'] ?? 'notifications';
        $tipo = $dados['tipo'] ?? 'geral';
        $grupoChave = $dados['grupo_chave'] ?? null;
        $naoLida = is_null($notif->read_at);
        $criadaEm = $notif->created_at?->diffForHumans() ?? '';
        $dataCompleta = $notif->created_at?->format('d/m/Y H:i') ?? '';
        $statusTexto = $naoLida ? 'Não lida' : 'Lida ' . ($notif->read_at?->diffForHumans() ?? '');

        $entrada = [
            'id' => $notif->id,
            'titulo' => $titulo,
            'mensagem' => $mensagem !== '' ? $mensagem : 'Sem detalhes adicionais para esta notificação.',
            'url' => filled($url) ? $url : null,
            'icone' => $icone,
            'tipo' => $tipo,
            'grupo_chave' => $grupoChave,
            'naoLida' => $naoLida,
            'criadaEm' => $criadaEm,
            'dataCompleta' => $dataCompleta,
            'statusTexto' => $statusTexto,
            'lerUrl' => route('notificacoes.ler', $notif->id),
        ];

        $chaveAgrupamento = ($agruparPropostas && $tipo === 'proposta' && filled($grupoChave))
            ? 'proposta:' . $grupoChave
            : null;

        if ($chaveAgrupamento && array_key_exists($chaveAgrupamento, $indicesPorGrupo)) {
            $idx = $indicesPorGrupo[$chaveAgrupamento];
            $grupoAtual = $itensExibicao->get($idx);
            $grupoAtual['historico'][] = $entrada;
            $grupoAtual['quantidade'] = count($grupoAtual['historico']);
            if ($naoLida) {
                $grupoAtual['naoLida'] = true;
                $grupoAtual['statusTexto'] = 'Contém não lidas';
            }
            $itensExibicao->put($idx, $grupoAtual);
        } else {
            $itemCard = [
                'chave' => $chaveAgrupamento ?? ('single:' . $notif->id),
                'id' => $entrada['id'],
                'titulo' => $entrada['titulo'],
                'mensagem' => $entrada['mensagem'],
                'url' => $entrada['url'],
                'icone' => $entrada['icone'],
                'tipo' => $entrada['tipo'],
                'grupo_chave' => $grupoChave,
                'naoLida' => $entrada['naoLida'],
                'criadaEm' => $entrada['criadaEm'],
                'dataCompleta' => $entrada['dataCompleta'],
                'statusTexto' => $entrada['statusTexto'],
                'lerUrl' => $entrada['lerUrl'],
                'quantidade' => 1,
                'historico' => [$entrada],
            ];

            $itensExibicao->push($itemCard);

            if ($chaveAgrupamento) {
                $indicesPorGrupo[$chaveAgrupamento] = $itensExibicao->count() - 1;
            }
        }
    }
@endphp

<div class="max-w-4xl mx-auto px-4 py-6">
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

        <div
            x-data="{
                menuOpcoesAberto: false,
                agruparLocal: @js((bool) $agruparPropostas),
                tiposPausados: @js(
                    collect(['proposta', 'pagamento', 'chat', 'geral'])
                        ->filter(fn($t) => array_key_exists($t, $prefsArray) && ! (bool) $prefsArray[$t])
                        ->values()
                ),
                csrfToken: '{{ csrf_token() }}',

                async salvarPreferencia(payload) {
                    try {
                        await fetch('{{ route('notificacoes.preferencias') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify(payload),
                        });
                    } catch (_) {}
                },

                alternarAgrupar() {
                    this.agruparLocal = !this.agruparLocal;
                    localStorage.setItem('notif_agrupar_propostas', this.agruparLocal ? '1' : '0');
                    this.salvarPreferencia({ agrupar_propostas: this.agruparLocal });
                    window.dispatchEvent(new CustomEvent('notif-preferencias-alteradas', {
                        detail: { agrupar: this.agruparLocal, tiposPausados: this.tiposPausados }
                    }));
                },

                alternarTipo(tipo) {
                    const vaiAtivar = this.tiposPausados.includes(tipo);
                    if (vaiAtivar) {
                        this.tiposPausados = this.tiposPausados.filter((t) => t !== tipo);
                    } else {
                        this.tiposPausados.push(tipo);
                    }
                    localStorage.setItem('notif_tipos_pausados', JSON.stringify(this.tiposPausados));
                    this.salvarPreferencia({ tipo, habilitado: vaiAtivar });
                    window.dispatchEvent(new CustomEvent('notif-preferencias-alteradas', {
                        detail: { agrupar: this.agruparLocal, tiposPausados: this.tiposPausados }
                    }));
                },

                tipoAtivo(tipo) {
                    return !this.tiposPausados.includes(tipo);
                }
            }"
            @keydown.escape.window="menuOpcoesAberto = false"
            class="flex items-center gap-2 shrink-0"
        >
            {{-- Dropdown de Opções --}}
            <div class="relative inline-block">
                <button
                    type="button"
                    @click="menuOpcoesAberto = !menuOpcoesAberto"
                    :aria-expanded="menuOpcoesAberto"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors cursor-pointer"
                >
                    <span class="material-symbols-outlined text-base leading-none">tune</span>
                    <span>Opções</span>
                    <span class="material-symbols-outlined text-base leading-none">expand_more</span>
                </button>

                <div
                    x-show="menuOpcoesAberto"
                    x-cloak
                    @click.outside="menuOpcoesAberto = false"
                    x-transition.opacity.duration.150ms
                    class="fixed sm:absolute left-3 right-3 sm:left-auto sm:right-0 top-auto sm:top-full mt-2 w-auto sm:w-72 max-h-[70vh] overflow-y-auto rounded-2xl bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] shadow-xl z-40 text-left"
                >
                    <div class="p-2 border-b border-gray-100 dark:border-[#1f2937]">
                        <button
                            type="button"
                            @click="alternarAgrupar()"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800/70 transition-colors cursor-pointer"
                        >
                            <span class="inline-flex items-center gap-2">
                                <span class="material-symbols-outlined text-base leading-none text-[#236350] dark:text-emerald-400">layers</span>
                                <span>Agrupar propostas do produto</span>
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase"
                                :class="agruparLocal ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                                x-text="agruparLocal ? 'Ligado' : 'Desligado'"
                            ></span>
                        </button>
                    </div>

                    <div class="p-3 space-y-1">
                        <p class="px-1 pb-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">
                            Ocultar / exibir tipos na lista
                        </p>

                        @foreach([
                            'proposta'  => 'Propostas / Ofertas',
                            'pagamento' => 'Pagamentos',
                            'chat'      => 'Chats',
                            'geral'     => 'Geral',
                        ] as $tipoKey => $tipoRotulo)
                            <button
                                type="button"
                                @click="alternarTipo('{{ $tipoKey }}')"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer"
                                :class="tipoAtivo('{{ $tipoKey }}') ? 'text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/70' : 'text-gray-400 dark:text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-800/70'"
                            >
                                <span class="inline-flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined text-base leading-none"
                                        :class="tipoAtivo('{{ $tipoKey }}') ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'"
                                        x-text="tipoAtivo('{{ $tipoKey }}') ? 'visibility' : 'visibility_off'"
                                    ></span>
                                    <span>{{ $tipoRotulo }}</span>
                                </span>
                                <span
                                    class="text-[11px] font-bold"
                                    :class="tipoAtivo('{{ $tipoKey }}') ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'"
                                    x-text="tipoAtivo('{{ $tipoKey }}') ? 'Visível' : 'Oculto'"
                                ></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            @if(auth()->user()->unreadNotifications()->count() > 0)
                <form method="POST" action="{{ route('notificacoes.lerTodas') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 bg-[#236350] hover:bg-[#1B4D3E] text-white transition-colors cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-base leading-none">done_all</span>
                        <span>Marcar todas como lidas</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Filtros por tipo --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4">
        @foreach($abasTipo as $chave => $aba)
            @php $ativa = $tipoAtual === $chave; @endphp
            <a
                href="{{ route('notificacoes.index', array_filter(['tipo' => $chave !== 'todas' ? $chave : null, 'agrupar' => $agruparPropostas ? 1 : 0], fn($v) => !is_null($v))) }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 border transition-colors {{ $ativa ? 'bg-[#236350] text-white border-[#236350]' : 'bg-white dark:bg-[#111827] text-gray-700 dark:text-gray-200 border-gray-200 dark:border-[#273449] hover:bg-gray-50 dark:hover:bg-gray-800' }}"
            >
                <span class="material-symbols-outlined text-sm leading-none">{{ $aba['icone'] }}</span>
                <span>{{ $aba['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Lista Reativa + Modal de Detalhes --}}
    <div
        x-data="{
            itensLista: @js($itensExibicao->values()),
            idsConhecidos: @js($notificacoes->pluck('id')->values()),
            tipoAtual: @js($tipoAtual),
            agruparAtivo: @js((bool) $agruparPropostas),
            modalAberto: false,
            notifSelecionada: null,
            csrfToken: '{{ csrf_token() }}',
            lerBaseUrl: '{{ url('/notificacoes') }}',

            get itensVisiveis() {
                return this.itensLista.filter((item) => !this.tiposPausados.includes(item.tipo));
            },

            tiposPausados: @js(
                collect(['proposta', 'pagamento', 'chat', 'geral'])
                    ->filter(fn($t) => array_key_exists($t, $prefsArray) && ! (bool) $prefsArray[$t])
                    ->values()
            ),

            inserirOuAtualizarItem(payload) {
                if (!payload) return;

                const id = payload.id ?? null;
                if (id && this.idsConhecidos.includes(id)) {
                    return;
                }
                if (id) {
                    this.idsConhecidos.push(id);
                }

                const tipoItem = payload.tipo ?? 'geral';
                if (this.tipoAtual !== 'todas' && this.tipoAtual !== tipoItem) {
                    return;
                }

                const grupoChave = payload.grupo_chave ?? null;
                const lerUrl = payload.lerUrl ?? (id ? `${this.lerBaseUrl}/${id}/ler` : null);

                const entrada = {
                    id: id ?? Date.now(),
                    titulo: payload.titulo ?? 'Notificação',
                    mensagem: (payload.mensagem && payload.mensagem !== '')
                        ? payload.mensagem
                        : 'Sem detalhes adicionais para esta notificação.',
                    url: payload.url ?? null,
                    icone: payload.icone ?? 'notifications',
                    tipo: tipoItem,
                    grupo_chave: grupoChave,
                    naoLida: true,
                    criadaEm: payload.tempo ?? 'Agora',
                    dataCompleta: 'Agora',
                    statusTexto: 'Não lida',
                    lerUrl,
                };

                if (this.agruparAtivo && tipoItem === 'proposta' && grupoChave) {
                    const idx = this.itensLista.findIndex(
                        (item) => item.tipo === 'proposta' && item.grupo_chave === grupoChave
                    );
                    if (idx !== -1) {
                        const atual = this.itensLista[idx];
                        const historico = Array.isArray(atual.historico)
                            ? [entrada, ...atual.historico]
                            : [entrada, atual];

                        this.itensLista.splice(idx, 1);
                        this.itensLista.unshift({
                            ...atual,
                            titulo: entrada.titulo,
                            mensagem: entrada.mensagem,
                            criadaEm: entrada.criadaEm,
                            naoLida: true,
                            statusTexto: 'Contém não lidas',
                            quantidade: historico.length,
                            historico,
                        });
                        return;
                    }
                }

                this.itensLista.unshift({
                    chave: (this.agruparAtivo && tipoItem === 'proposta' && grupoChave)
                        ? `proposta:${grupoChave}`
                        : `single:${entrada.id}`,
                    ...entrada,
                    quantidade: 1,
                    historico: [entrada],
                });
            },

            sincronizarDoResumo(itensResumo) {
                if (!Array.isArray(itensResumo) || itensResumo.length === 0) return;
                // Percorre do mais antigo para o mais novo para manter o mais recente no topo
                [...itensResumo].reverse().forEach((item) => this.inserirOuAtualizarItem(item));
            },

            abrirDetalhes(item) {
                this.notifSelecionada = item;
                this.modalAberto = true;

                const pendentes = Array.isArray(item.historico)
                    ? item.historico.filter((h) => h.naoLida && h.lerUrl)
                    : (item.naoLida && item.lerUrl ? [item] : []);

                pendentes.forEach((alvo) => {
                    fetch(alvo.lerUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then((res) => {
                        if (res.ok) {
                            alvo.naoLida = false;
                        }
                    })
                    .catch(() => {});
                });

                if (item.naoLida) {
                    item.naoLida = false;
                    item.statusTexto = 'Lida agora';
                }
            },

            marcarDireto(item) {
                if (item.naoLida && item.lerUrl && navigator.sendBeacon) {
                    navigator.sendBeacon(item.lerUrl, new URLSearchParams({ _token: this.csrfToken }));
                    item.naoLida = false;
                    item.statusTexto = 'Lida agora';
                }
            }
        }"
        @notif-preferencias-alteradas.window="
            tiposPausados = $event.detail?.tiposPausados ?? [];
            if (typeof $event.detail?.agrupar === 'boolean') {
                agruparAtivo = $event.detail.agrupar;
            }
        "
        @notificacao-recebida.window="inserirOuAtualizarItem($event.detail)"
        @notificacao-sincronizada.window="sincronizarDoResumo($event.detail?.itens)"
        @keydown.escape.window="modalAberto = false"
    >
        {{-- Lista do histórico --}}
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm overflow-hidden divide-y divide-gray-100 dark:divide-[#1f2937]">
            <template x-for="item in itensVisiveis" :key="item.chave">
                <div
                    @click="abrirDetalhes(item)"
                    role="button"
                    tabindex="0"
                    @keydown.enter.prevent="abrirDetalhes(item)"
                    :class="item.naoLida ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50'"
                    class="flex items-start justify-between gap-3 p-4 transition-colors cursor-pointer"
                >
                    <div class="w-full text-left flex items-start gap-3">
                        <div
                            :class="item.naoLida ? 'bg-emerald-100 text-[#1B4D3E] dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                        >
                            <span class="material-symbols-outlined text-xl leading-none" x-text="item.icone"></span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-bold text-gray-900 dark:text-gray-100" x-text="item.titulo"></span>

                                <span
                                    :class="item.naoLida ? 'bg-[#236350] text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide whitespace-nowrap"
                                    x-text="item.tipo"
                                ></span>

                                <template x-if="item.quantidade > 1">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300 whitespace-nowrap"
                                        x-text="`${item.quantidade} propostas`"
                                    ></span>
                                </template>

                                <template x-if="item.naoLida">
                                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Não lida"></span>
                                </template>
                            </div>

                            <p
                                x-show="item.mensagem !== ''"
                                x-text="item.mensagem"
                                class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1 line-clamp-2"
                            ></p>

                            <div class="flex items-center gap-3 mt-1.5 text-[11px] text-gray-400">
                                <span x-text="item.criadaEm"></span>
                                <span>•</span>
                                <span x-text="item.statusTexto"></span>
                            </div>
                        </div>

                        <template x-if="item.url">
                            <a
                                :href="item.url"
                                @click.stop="marcarDireto(item)"
                                title="Abrir página diretamente"
                                aria-label="Abrir página diretamente"
                                class="w-9 h-9 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-[#236350] dark:text-gray-400 dark:hover:text-emerald-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors shrink-0 self-center"
                            >
                                <span class="material-symbols-outlined text-lg leading-none">open_in_new</span>
                            </a>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="itensVisiveis.length === 0" class="p-10 text-center">
                <span class="material-symbols-outlined text-4xl text-gray-400 block mb-2">notifications_off</span>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-300">
                    Você ainda não tem notificações no histórico.
                </p>
            </div>
        </div>

        {{-- Pop-up / Modal de Detalhes --}}
        <div
            x-show="modalAberto"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="modalAberto = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="modalAberto"
                x-transition.scale.95.duration.150ms
                class="w-full max-w-lg rounded-2xl bg-white dark:bg-[#111827] border border-gray-200 dark:border-[#273449] shadow-2xl overflow-hidden text-left"
            >
                <template x-if="notifSelecionada">
                    <div>
                        {{-- Cabeçalho do Modal --}}
                        <div class="flex items-start justify-between gap-3 p-5 border-b border-gray-100 dark:border-[#273449]">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-xl bg-emerald-100 text-[#1B4D3E] dark:bg-emerald-900/60 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-2xl leading-none" x-text="notifSelecionada.icone"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-[#236350] text-white whitespace-nowrap"
                                            x-text="notifSelecionada.tipo"
                                        ></span>
                                        <span
                                            class="text-[11px] font-medium text-gray-500 dark:text-gray-400"
                                            x-text="notifSelecionada.statusTexto"
                                        ></span>
                                    </div>
                                    <h3
                                        class="text-base sm:text-lg font-bold text-gray-900 dark:text-gray-100 mt-1"
                                        x-text="notifSelecionada.titulo"
                                    ></h3>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="modalAberto = false"
                                aria-label="Fechar detalhes"
                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer shrink-0"
                            >
                                <span class="material-symbols-outlined text-xl leading-none">close</span>
                            </button>
                        </div>

                        {{-- Corpo do Modal --}}
                        <div class="p-5 space-y-4 max-h-[60vh] overflow-y-auto">
                            <p
                                class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line"
                                x-text="notifSelecionada.mensagem"
                            ></p>

                            <template x-if="notifSelecionada.historico && notifSelecionada.historico.length > 1">
                                <div class="pt-3 border-t border-gray-100 dark:border-[#1f2937] space-y-2">
                                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                                        Outras deste produto (<span x-text="notifSelecionada.historico.length"></span>)
                                    </p>
                                    <div class="divide-y divide-gray-100 dark:divide-[#1f2937] rounded-xl border border-gray-100 dark:border-[#1f2937]">
                                        <template x-for="h in notifSelecionada.historico" :key="h.id">
                                            <div class="p-2.5 text-xs flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-gray-800 dark:text-gray-200" x-text="h.mensagem"></p>
                                                    <p class="text-[11px] text-gray-400 mt-0.5" x-text="h.dataCompleta || h.criadaEm"></p>
                                                </div>
                                                <a
                                                    x-show="h.url"
                                                    :href="h.url"
                                                    class="text-[#236350] dark:text-emerald-400 font-semibold hover:underline whitespace-nowrap shrink-0"
                                                >
                                                    Abrir
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="flex items-center justify-between text-xs text-gray-400 pt-2 border-t border-gray-100 dark:border-[#1f2937]">
                                <span x-text="notifSelecionada.dataCompleta ? 'Recebida em ' + notifSelecionada.dataCompleta : notifSelecionada.criadaEm"></span>
                                <span x-text="notifSelecionada.criadaEm"></span>
                            </div>
                        </div>

                        {{-- Rodapé com Ações --}}
                        <div class="px-5 py-3.5 bg-gray-50 dark:bg-[#161f30] border-t border-gray-100 dark:border-[#273449] flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                @click="modalAberto = false"
                                class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700/60 transition-colors cursor-pointer"
                            >
                                Fechar
                            </button>

                            <template x-if="notifSelecionada.url">
                                <a
                                    :href="notifSelecionada.url"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 bg-[#236350] hover:bg-[#1B4D3E] text-white transition-colors"
                                >
                                    <span>Acessar</span>
                                    <span class="material-symbols-outlined text-base leading-none">arrow_forward</span>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Paginação --}}
    @if($notificacoes->hasPages())
        <div class="mt-4">
            {{ $notificacoes->links() }}
        </div>
    @endif
</div>
@endsection