@extends('layouts.layout')

@section('chat_layout', true)

@section('conteudo')
<div class="flex h-full min-h-0 w-full flex-col overflow-hidden">
    <div
        x-data="chatIndex()"
        x-init="inicializar()"
        x-effect="
            if (conversaSelecionada) {
                window.dispatchEvent(new CustomEvent('conversa-selecionada', { detail: { aberta: true } }));
            } else {
                window.dispatchEvent(new CustomEvent('conversa-fechada'));
            }
        "
        class="flex min-h-0 flex-1 overflow-hidden rounded-none border-y border-gray-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
        {{-- PAINEL ESQUERDO --}}
        <aside
            class="flex min-h-0 w-full flex-col overflow-hidden border-r border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900 md:w-[340px] md:shrink-0 lg:w-[390px]"
            :class="conversaSelecionada ? 'hidden md:flex' : 'flex'"
        >
            <div class="shrink-0 border-b border-gray-100 px-4 py-4 dark:border-slate-800">
                {{-- TÍTULO, VOLTAR E HOME --}}
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        onclick="voltarParaOrigemChat()"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
                        title="Voltar"
                    >
                        <span class="material-symbols-outlined text-[23px]">arrow_back</span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold text-gray-900 dark:text-slate-100">
                            Suas conversas
                        </h2>

                        <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">
                            {{ $chats->count() }} {{ $chats->count() === 1 ? 'conversa' : 'conversas' }}
                        </p>
                    </div>

                    <a
                        href="{{ route('home') }}"
                        data-sair-chat-suspenso
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
                        title="Voltar para a home"
                    >
                        <span class="material-symbols-outlined text-base leading-none">home</span>
                    </a>
                </div>

                {{-- PESQUISA --}}
                <div class="relative mt-4 w-full">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-gray-400 dark:text-slate-500">
                        search
                    </span>

                    <input
                        type="search"
                        x-model="busca"
                        placeholder="Pesquisar contato, assunto ou produto..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-10 pr-4 text-sm text-gray-700 outline-none transition placeholder:text-gray-400 focus:border-[#236350] focus:bg-white focus:ring-1 focus:ring-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-emerald-500 dark:focus:bg-slate-800 dark:focus:ring-emerald-500"
                    >
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                @if ($chats->isEmpty())
                    <div class="px-6 py-16 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-slate-600">forum</span>

                        <h3 class="mt-3 font-semibold text-gray-800 dark:text-slate-100">
                            Nenhuma conversa por enquanto
                        </h3>

                        <p class="mt-2 text-sm text-gray-500 dark:text-slate-400">
                            Quando uma proposta for aceita, sua conversa ficará disponível aqui.
                        </p>

                        <a
                            href="{{ route('negociacoes.index') }}"
                            class="mt-5 inline-flex rounded-lg bg-[#236350] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                        >
                            Ver negociações
                        </a>
                    </div>
                @else
                    {{-- LISTA: UMA ENTRADA POR CONTATO --}}
                    @forelse ($chats as $chat)
                        @php
                            $ehCliente = (int) $chat->cliente_id === (int) auth()->id();

                            $nomeParticipante = $ehCliente
                                ? (
                                    $chat->fornecedor?->usuario?->nome
                                    ?? $chat->fornecedor?->nome
                                    ?? 'Fornecedor'
                                )
                                : ($chat->cliente?->nome ?? 'Cliente');

                            $inicial = mb_strtoupper(mb_substr($nomeParticipante, 0, 1));
                        @endphp

                        <button
                            type="button"
                            x-show="!busca.trim()"
                            @click="abrirContato({{ $chat->id }})"
                            :class="Number(conversaSelecionada?.chat_id) === {{ $chat->id }}
                                ? 'border-l-4 border-[#236350] bg-[#E5EFEA]/70 dark:border-emerald-400 dark:bg-emerald-950/50'
                                : 'border-l-4 border-transparent hover:bg-gray-50 dark:hover:bg-slate-800/70'"
                            class="flex w-full items-center gap-3 border-b border-gray-100 px-4 py-4 text-left transition dark:border-slate-800"
                        >
                            {{-- AVATAR --}}
                            <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] text-lg font-semibold text-[#1B4D3E] dark:bg-emerald-950/80 dark:text-emerald-300">
                                {{ $inicial }}
                                <span
                                    :title="contatoEstaOnline({{ $chat->id }}) ? 'Online' : 'Offline'"
                                    :class="contatoEstaOnline({{ $chat->id }}) ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-slate-600'"
                                    class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white dark:border-slate-900"
                                ></span>
                            </div>

                            {{-- INFORMAÇÕES DO CONTATO --}}
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="truncate text-sm font-semibold text-gray-900 dark:text-slate-100">
                                        {{ $nomeParticipante }}
                                    </h3>

                                    <span
                                        x-show="conversas.some(item => item.chat_id === {{ $chat->id }} && item.ultima_mensagem_data)"
                                        x-text="formatarHoraLista(
                                            conversas
                                                .filter(item => item.chat_id === {{ $chat->id }})
                                                .sort((a, b) => new Date(b.ultima_mensagem_data || 0) - new Date(a.ultima_mensagem_data || 0))[0]?.ultima_mensagem_data
                                        )"
                                        class="shrink-0 text-[10px] text-gray-400 dark:text-slate-500"
                                    ></span>
                                </div>

                                <p
                                    class="mt-1 truncate text-xs text-gray-500 dark:text-slate-400"
                                    x-text="previsualizacaoContato({{ $chat->id }})"
                                >
                                    Nenhuma mensagem ainda
                                </p>

                                <div class="mt-1 flex items-center justify-between">
                                    <span class="text-[11px] text-gray-400 dark:text-slate-500">
                                        {{ $chat->assuntos->count() }} assuntos vinculados
                                    </span>

                                    <span
                                        x-show="totalNaoLidasContato({{ $chat->id }}) > 0"
                                        x-cloak
                                        x-text="totalNaoLidasContato({{ $chat->id }})"
                                        class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200"
                                    ></span>
                                </div>
                            </div>
                        </button>
                    @empty
                        <div class="px-6 py-16 text-center">
                            <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-slate-600">forum</span>

                            <h3 class="mt-3 font-semibold text-gray-800 dark:text-slate-100">
                                Nenhuma conversa por enquanto
                            </h3>

                            <p class="mt-2 text-sm text-gray-500 dark:text-slate-400">
                                Quando uma proposta for aceita, sua conversa ficará disponível aqui.
                            </p>

                            <a
                                href="{{ route('negociacoes.index') }}"
                                class="mt-5 inline-flex rounded-lg bg-[#236350] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                            >
                                Ver negociações
                            </a>
                        </div>
                    @endforelse

                    {{-- RESULTADOS DA PESQUISA --}}
                    <div
                        x-show="busca.trim().length > 0"
                        x-cloak
                        class="divide-y divide-gray-100 dark:divide-slate-800"
                    >
                        <template x-for="contexto in resultadosBusca()" :key="contexto.contexto_chave">
                            <button
                                type="button"
                                @click="selecionarContexto(contexto.contexto_chave)"
                                class="flex w-full items-center gap-3 px-4 py-4 text-left transition hover:bg-[#E5EFEA]/50 dark:hover:bg-slate-800/70"
                            >
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/80 dark:text-emerald-300">
                                    <span
                                        class="material-symbols-outlined"
                                        x-text="contexto.assunto_chat_id ? 'handshake' : 'chat'"
                                    ></span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p
                                            class="truncate text-sm font-semibold text-gray-900 dark:text-slate-100"
                                            x-text="contexto.participante"
                                        ></p>

                                        <span
                                            x-show="Number(naoLidas[contexto.contexto_chave] || 0) > 0"
                                            class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200"
                                            x-text="naoLidas[contexto.contexto_chave]"
                                        ></span>
                                    </div>

                                    <p
                                        class="mt-0.5 truncate text-xs font-medium text-[#236350] dark:text-emerald-400"
                                        x-text="contexto.titulo"
                                    ></p>

                                    <p
                                        class="mt-1 truncate text-xs text-gray-500 dark:text-slate-400"
                                        x-text="resumoContexto(contexto)"
                                    ></p>
                                </div>

                                <span class="material-symbols-outlined shrink-0 text-gray-400 dark:text-slate-500">
                                    chevron_right
                                </span>
                            </button>
                        </template>

                        <div
                            x-show="resultadosBusca().length === 0"
                            class="px-5 py-10 text-center"
                        >
                            <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-slate-600">search_off</span>
                            <p class="mt-2 text-sm font-medium text-gray-600 dark:text-slate-300">
                                Nenhum resultado encontrado
                            </p>
                            <p class="mt-1 text-xs text-gray-400 dark:text-slate-500">
                                Tente pesquisar pelo nome, assunto ou produto.
                            </p>
                        </div>
                    </div>
                @endif

                {{-- DADOS DOS CONTEXTOS: USADOS PELO JAVASCRIPT --}}
                <div class="hidden" aria-hidden="true">
                    @foreach ($chats as $chat)
                        @php
                            $ehCliente = (int) $chat->cliente_id === (int) auth()->id();

                            $nomeParticipante = $ehCliente
                                ? (
                                    $chat->fornecedor?->usuario?->nome
                                    ?? $chat->fornecedor?->nome
                                    ?? 'Fornecedor'
                                )
                                : ($chat->cliente?->nome ?? 'Cliente');
                        @endphp

                        {{-- MENSAGENS GERAIS --}}
                        <button
                            type="button"
                            data-contexto-chat-id="{{ $chat->id }}"
                            data-assunto-chat-id=""
                            data-contexto-chave="{{ $chat->id }}:geral"
                            data-contexto-titulo="Mensagens gerais"
                            data-participante="{{ $nomeParticipante }}"
                            data-oferta-url=""
                            data-imagem-url=""
                            data-negociacoes="[]"
                        ></button>

                        {{-- ASSUNTOS --}}
                        @foreach ($chat->assuntos as $assunto)
                            @php
                                $primeiraOferta = $assunto->negociacoes
                                    ->map(fn ($negociacao) => $negociacao->oferta)
                                    ->filter()
                                    ->first();

                                $produto = $primeiraOferta?->produto;

                                $imagemProduto = $produto?->imagem
                                    ? asset('storage/' . ltrim($produto->imagem, '/'))
                                    : '';

                                $negociacoesVinculadas = $assunto->negociacoes
                                    ->map(function ($negociacao) {
                                        $produto = $negociacao->oferta?->produto;

                                        return [
                                            'id' => $negociacao->id,
                                            'titulo' => 'Negociação #' . $negociacao->id,
                                            'produto' => $produto?->nome ?? 'Negociação',
                                            'url' => route('negociacoes.show', $negociacao),
                                        ];
                                    })
                                    ->values();
                            @endphp

                            <button
                                type="button"
                                data-contexto-chat-id="{{ $chat->id }}"
                                data-assunto-chat-id="{{ $assunto->id }}"
                                data-contexto-chave="{{ $chat->id }}:{{ $assunto->id }}"
                                data-contexto-titulo="{{ $assunto->titulo }}"
                                data-participante="{{ $nomeParticipante }}"
                                data-oferta-url="{{ $primeiraOferta ? route('ofertas.show', $primeiraOferta) : '' }}"
                                data-imagem-url="{{ $imagemProduto }}"
                                data-negociacoes="{{ $negociacoesVinculadas->toJson() }}"
                            ></button>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </aside>

        {{-- PAINEL DIREITO --}}
        <section
            class="min-h-0 min-w-0 flex-1 flex-col overflow-hidden bg-[#F5F5F0] dark:bg-slate-950/80"
            :class="conversaSelecionada ? 'flex' : 'hidden md:flex'"
        >
            {{-- Estado inicial --}}
            <div
                x-show="!conversaSelecionada"
                class="flex flex-1 flex-col items-center justify-center px-6 text-center"
            >
                <div class="flex h-24 w-24 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/70 dark:text-emerald-300">
                    <span class="material-symbols-outlined text-5xl">forum</span>
                </div>

                <h2 class="mt-5 text-xl font-semibold text-gray-800 dark:text-slate-100">Suas mensagens</h2>

                <p class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500 dark:text-slate-400">
                    Selecione uma conversa ao lado para visualizar as mensagens e continuar sua negociação.
                </p>

                <div class="mt-6 flex items-center gap-2 text-xs text-gray-400 dark:text-slate-500">
                    <span class="material-symbols-outlined text-base">lock</span>
                    Suas conversas são privadas.
                </div>
            </div>

            {{-- Conversa selecionada --}}
            <div
                x-show="conversaSelecionada"
                class="flex min-h-0 flex-1 flex-col"
                style="display: none;"
            >
                <header class="flex min-h-[72px] shrink-0 items-center gap-3 border-b border-gray-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900 sm:px-6">
                    <button
                        type="button"
                        @click="voltarLista(); window.dispatchEvent(new CustomEvent('conversa-fechada'))"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400 md:hidden"
                        title="Voltar às conversas"
                        aria-label="Voltar às conversas"
                    >
                        <span class="material-symbols-outlined">arrow_back</span>
                    </button>

                    <div class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] font-semibold text-[#1B4D3E] dark:bg-emerald-950/80 dark:text-emerald-300">
                        <span x-text="conversaSelecionada?.participante?.charAt(0).toUpperCase() || '?'"></span>
                        <span
                            x-show="conversaSelecionada"
                            :title="participanteEstaOnline(conversaSelecionada) ? 'Online' : 'Offline'"
                            :class="participanteEstaOnline(conversaSelecionada) ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-slate-600'"
                            class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white dark:border-slate-900"
                        ></span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2
                            class="truncate font-semibold text-gray-900 dark:text-slate-100"
                            x-text="conversaSelecionada?.participante"
                        ></h2>

                        <p
                            class="truncate text-sm font-medium text-[#1B4D3E] dark:text-emerald-400"
                            x-text="conversaSelecionada?.titulo"
                        ></p>
                    </div>

                    {{-- A loja acompanha a negociação selecionada --}}
                    <a
                        :href="urlNegociacaoSelecionada()"
                        :target="urlNegociacaoSelecionada() !== '#' ? '_blank' : null"
                        :aria-disabled="urlNegociacaoSelecionada() === '#'"
                        :tabindex="urlNegociacaoSelecionada() !== '#' ? 0 : -1"
                        :class="urlNegociacaoSelecionada() !== '#'
                            ? 'text-gray-600 hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400'
                            : 'pointer-events-none cursor-not-allowed text-gray-300 opacity-50 dark:text-slate-600'"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition"
                        :title="urlNegociacaoSelecionada() !== '#'
                            ? 'Acessar a negociação selecionada'
                            : 'Nenhuma negociação vinculada a esta conversa'"
                        aria-label="Acessar negociação selecionada"
                    >
                        <span class="material-symbols-outlined">storefront</span>
                    </a>

                    <a
                        :href="conversaSelecionada
                            ? '/chat/' + conversaSelecionada.chat_id
                                + (conversaSelecionada.assunto_chat_id
                                    ? '?assunto_chat_id=' + conversaSelecionada.assunto_chat_id
                                    : '')
                            : '#'"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
                        title="Abrir conversa em página completa"
                        aria-label="Abrir conversa em página completa"
                    >
                        <span class="material-symbols-outlined">open_in_new</span>
                    </a>
                </header>

                {{-- CONVERSAS E NEGOCIAÇÕES ENTRE OS PARTICIPANTES --}}
                <div class="shrink-0 border-b border-gray-200 bg-white px-4 py-2 dark:border-slate-800 dark:bg-slate-900 sm:px-6">
                    <button
                        type="button"
                        @click="cardNegociacaoAberto = !cardNegociacaoAberto"
                        class="flex w-full items-center justify-between rounded-lg px-2 py-2 text-sm font-medium text-[#236350] transition hover:bg-[#E5EFEA]/60 dark:text-emerald-400 dark:hover:bg-slate-800"
                    >
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px]">
                                handshake
                            </span>

                            Conversas e negociações

                            <span
                                class="rounded-full bg-[#E5EFEA] px-2 py-0.5 text-[10px] font-semibold text-[#236350] dark:bg-emerald-950 dark:text-emerald-300"
                                x-text="contextosDoChat().length"
                            ></span>
                        </span>

                        <span
                            class="material-symbols-outlined text-[20px] transition-transform"
                            :class="cardNegociacaoAberto ? 'rotate-180' : ''"
                        >
                            expand_more
                        </span>
                    </button>

                    <div
                        x-show="cardNegociacaoAberto"
                        x-transition
                        x-cloak
                        class="mt-1 space-y-2 pb-2"
                    >
                        <template
                            x-for="contexto in contextosDoChat()"
                            :key="contexto.contexto_chave"
                        >
                            <button
                                type="button"
                                @click="selecionarContexto(contexto.contexto_chave)"
                                class="flex w-full items-center gap-3 rounded-xl border px-3 py-3 text-left transition"
                                :class="contextoSelecionado === contexto.contexto_chave
                                    ? 'border-[#236350] bg-[#E5EFEA]/70 dark:border-emerald-500 dark:bg-emerald-950/50'
                                    : 'border-gray-100 bg-white hover:border-gray-300 hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-800/60 dark:hover:border-slate-700 dark:hover:bg-slate-800'"
                            >
                                <div
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                                    :class="contexto.assunto_chat_id
                                        ? 'bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950 dark:text-emerald-300'
                                        : 'bg-gray-100 text-gray-500 dark:bg-slate-700 dark:text-slate-300'"
                                >
                                    <span
                                        class="material-symbols-outlined text-[19px]"
                                        x-text="contexto.assunto_chat_id ? 'handshake' : 'chat'"
                                    ></span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-sm font-semibold text-gray-800 dark:text-slate-100"
                                        x-text="contexto.titulo"
                                    ></p>

                                    <p
                                        class="mt-0.5 truncate text-xs text-gray-500 dark:text-slate-400"
                                        x-text="resumoContexto(contexto)"
                                    ></p>
                                </div>

                                <span
                                    x-show="Number(naoLidas[contexto.contexto_chave] || 0) > 0"
                                    x-cloak
                                    class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200"
                                    x-text="naoLidas[contexto.contexto_chave]"
                                ></span>

                                <span
                                    x-show="contextoSelecionado === contexto.contexto_chave"
                                    class="material-symbols-outlined shrink-0 text-[19px] text-[#236350] dark:text-emerald-400"
                                >
                                    check_circle
                                </span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- LIBERAÇÃO DAS MENSAGENS GERAIS --}}
                <div
                    x-show="mensagensGeraisBloqueadas()"
                    x-cloak
                    class="flex flex-1 flex-col items-center justify-center bg-[#F5F5F0] px-6 py-10 text-center dark:bg-slate-950/80"
                >
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/80 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-3xl">lock</span>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-gray-800 dark:text-slate-100">
                        Conversa geral
                    </h3>

                    <p
                        x-show="conversaSelecionada?.mensagens_gerais_status === 'inativo'"
                        class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500 dark:text-slate-400"
                    >
                        Para trocar mensagens gerais, é necessário solicitar a liberação ao outro participante.
                    </p>

                    <p
                        x-show="conversaSelecionada?.mensagens_gerais_status === 'solicitado'
                            && conversaSelecionada?.mensagens_gerais_sou_solicitante"
                        class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500 dark:text-slate-400"
                    >
                        Sua solicitação foi enviada. Aguarde o outro participante aprovar o acesso às mensagens gerais.
                    </p>

                    <p
                        x-show="conversaSelecionada?.mensagens_gerais_status === 'solicitado'
                            && conversaSelecionada?.mensagens_gerais_pode_aprovar"
                        class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500 dark:text-slate-400"
                    >
                        O outro participante solicitou a liberação das mensagens gerais. Você pode aprovar a solicitação abaixo.
                    </p>

                    <button
                        x-show="conversaSelecionada?.mensagens_gerais_status === 'inativo'"
                        type="button"
                        @click="solicitarMensagensGerais()"
                        class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#236350] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                    >
                        <span class="material-symbols-outlined text-lg">send</span>
                        Solicitar chat geral
                    </button>

                    <button
                        x-show="conversaSelecionada?.mensagens_gerais_status === 'solicitado'
                            && conversaSelecionada?.mensagens_gerais_pode_aprovar"
                        type="button"
                        @click="aprovarMensagensGerais()"
                        class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#236350] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                    >
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                        Aprovar solicitação
                    </button>

                    <p
                        x-show="erroEnvio"
                        x-text="erroEnvio"
                        class="mt-4 text-sm text-red-600 dark:text-red-400"
                    ></p>
                </div>

                {{-- Histórico --}}
                <div
                    x-ref="listaMensagens"
                    x-show="!mensagensGeraisBloqueadas()"
                    class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-5 sm:px-6"
                    style="visibility: hidden;"
                >
                    <div
                        x-show="carregandoMensagens"
                        class="py-8 text-center text-sm text-gray-500 dark:text-slate-400"
                    >
                        Carregando mensagens...
                    </div>

                    <div
                        x-show="erroMensagens"
                        class="mx-auto max-w-md rounded-lg bg-red-50 p-3 text-center text-sm text-red-600 dark:bg-red-950/60 dark:text-red-300"
                        x-text="erroMensagens"
                    ></div>

                    <template x-for="mensagem in mensagens" :key="mensagem.id">
                        <div class="space-y-2">
                            {{-- DIVISÓRIA DE NOVAS MENSAGENS --}}
                            <div
                                x-show="
                                    marcadorNovasMensagens.id !== null &&
                                    Number(mensagem.id) === Number(marcadorNovasMensagens.id)
                                "
                                x-cloak
                                class="flex items-center gap-3 py-3"
                            >
                                <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-600"></div>

                                <span class="flex h-5 min-w-5 shrink-0 items-center justify-center gap-1 rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-2 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-500/30 dark:bg-emerald-950 dark:text-emerald-200">
                                    Novas mensagens:
                                    <span x-text="marcadorNovasMensagens.quantidade"></span>
                                </span>

                                <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-600"></div>
                            </div>

                            {{-- MENSAGEM --}}
                            <div
                                class="flex"
                                :class="Number(mensagem.usuario_id) === usuarioId
                                    ? 'justify-end'
                                    : 'justify-start'"
                            >
                                <div
                                    class="max-w-[88%] rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%]"
                                    :class="Number(mensagem.usuario_id) === usuarioId
                                        ? 'rounded-br-md bg-[#D9F2DF] text-gray-800 dark:bg-emerald-900/75 dark:text-emerald-50'
                                        : 'rounded-bl-sm bg-white text-gray-800 dark:bg-slate-800 dark:text-slate-100'"
                                >
                                    {{-- Proposta citada --}}
                                    <template x-if="mensagem.proposta">
                                        <a
                                            :href="mensagem.proposta.negociacao_id
                                                ? `/negociacoes/${encodeURIComponent(mensagem.proposta.negociacao_id)}?destaque_proposta=${encodeURIComponent(mensagem.proposta.id)}#card-proposta-${encodeURIComponent(mensagem.proposta.id)}`
                                                : '#'"
                                            class="mb-2 block rounded-lg border-l-4 border-[#236350] bg-black/5 px-3 py-2 text-xs transition hover:bg-black/10 dark:border-emerald-400 dark:bg-white/5 dark:hover:bg-white/10"
                                            title="Ver proposta na negociação"
                                        >
                                            <p
                                                class="font-bold text-[#1B4D3E] dark:text-emerald-300"
                                                x-text="`Proposta aceita #${mensagem.proposta.id} · ${mensagem.proposta.produto || 'Proposta'}`"
                                            ></p>
                                            <p
                                                class="mt-0.5 text-gray-600 dark:text-slate-300"
                                                x-text="`Qtd: ${mensagem.proposta.quantidade} ${mensagem.proposta.unidade || ''} · R$ ${Number(mensagem.proposta.valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"
                                            ></p>
                                        </a>
                                    </template>

                                    {{-- Imagem enviada --}}
                                    <template x-if="mensagem.imagem_url || mensagem.imagem">
                                        <button
                                            type="button"
                                            @click.stop="abrirLightboxMensagem(urlImagemMensagem(mensagem))"
                                            class="group relative mb-2 block overflow-hidden rounded-xl focus:outline-none"
                                            title="Clique para ampliar"
                                        >
                                            <img
                                                :src="urlImagemMensagem(mensagem)"
                                                alt="Foto enviada"
                                                class="max-h-64 max-w-full cursor-zoom-in rounded-xl object-cover transition group-hover:brightness-90"
                                                loading="lazy"
                                                @@error="$event.target.closest('button').remove()"
                                            >
                                        </button>
                                    </template>

                                    <p
                                        x-show="(mensagem.conteudo || '').trim().length > 0"
                                        class="whitespace-pre-wrap break-words text-sm leading-relaxed"
                                        x-text="(mensagem.conteudo || '').trim()"
                                    ></p>

                                    <p
                                        class="mt-2 text-right text-[11px]"
                                        :class="Number(mensagem.usuario_id) === usuarioId
                                            ? 'text-gray-500 dark:text-emerald-200/70'
                                            : 'text-gray-400 dark:text-slate-400'"
                                        x-text="formatarDataHora(mensagem.created_at)"
                                    ></p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="!carregandoMensagens && mensagens.length === 0 && !erroMensagens"
                        class="py-12 text-center"
                    >
                        <p class="text-sm text-gray-500 dark:text-slate-400">Nenhuma mensagem ainda.</p>
                        <p class="mt-1 text-xs text-gray-400 dark:text-slate-500">
                            Envie uma mensagem para iniciar a conversa.
                        </p>
                    </div>
                </div>

                {{-- Erro de envio --}}
                <div
                    x-show="erroEnvio"
                    class="border-t border-red-100 bg-red-50 px-4 py-2 text-sm text-red-600 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300"
                    x-text="erroEnvio"
                ></div>

                {{-- Prévia da proposta citada --}}
                <div
                    x-show="propostaCitada"
                    x-cloak
                    class="flex shrink-0 items-center justify-between gap-3 border-t border-[#236350]/20 bg-[#E5EFEA]/60 px-4 py-2 text-xs text-gray-800 dark:border-emerald-800/50 dark:bg-emerald-950/50 dark:text-slate-100"
                >
                    <div class="min-w-0 flex-1 border-l-4 border-[#236350] pl-2.5 dark:border-emerald-400">
                        <p class="font-bold text-[#1B4D3E] dark:text-emerald-300" x-text="propostaCitada ? `Mencionando proposta aceita #${propostaCitada.id} (${propostaCitada.produto})` : ''"></p>
                        <p class="truncate text-gray-600 dark:text-slate-300" x-text="propostaCitada ? `Qtd: ${propostaCitada.quantidade} ${propostaCitada.unidade || ''} · Valor: R$ ${Number(propostaCitada.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : ''"></p>
                    </div>
                    <button
                        type="button"
                        @click="limparCitacao()"
                        aria-label="Cancelar menção de proposta"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-gray-600 transition hover:bg-black/10 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-slate-100"
                    >
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                {{-- Prévia da foto selecionada --}}
                <div
                    x-show="fotoPreviewUrl"
                    x-cloak
                    class="flex shrink-0 items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-4 py-2 text-xs text-gray-800 dark:border-slate-800 dark:bg-slate-800/80 dark:text-slate-100"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img
                            :src="fotoPreviewUrl"
                            alt="Prévia da foto"
                            class="h-11 w-11 shrink-0 rounded-lg border border-gray-200 object-cover dark:border-slate-700"
                        >
                        <span class="truncate font-medium text-gray-700 dark:text-slate-200" x-text="fotoNome"></span>
                    </div>
                    <button
                        type="button"
                        @click="limparFoto()"
                        aria-label="Remover foto selecionada"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-200 hover:text-gray-800 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-100"
                    >
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                {{-- Formulário --}}
                <form
                    x-show="!mensagensGeraisBloqueadas()"
                    @submit.prevent="enviarMensagem()"
                    class="relative flex shrink-0 flex-col border-t border-gray-200 bg-white px-3 py-3 dark:border-slate-800 dark:bg-slate-900 sm:px-5"
                >
                    {{-- MENU DE OPÇÕES (+) --}}
                    <div
                        x-show="menuOpcoesAberto"
                        x-cloak
                        @click.outside="fecharMenuOpcoes()"
                        @keydown.escape.window="fecharMenuOpcoes()"
                        x-transition
                        class="absolute bottom-20 left-3 z-30 w-64 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800 sm:left-5"
                    >
                        <div class="py-1.5">
                            <button
                                type="button"
                                @click="abrirCamera()"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                    <span class="material-symbols-outlined text-lg">photo_camera</span>
                                </span>
                                <span>Tirar foto</span>
                            </button>

                            <button
                                type="button"
                                @click="abrirGaleria()"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                    <span class="material-symbols-outlined text-lg">photo_library</span>
                                </span>
                                <span>Selecionar foto</span>
                            </button>

                            <button
                                type="button"
                                @click="abrirModalPropostas()"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                    <span class="material-symbols-outlined text-lg">format_quote</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-gray-800 dark:text-slate-100">Mencionar proposta aceita</p>
                                    <p class="text-[11px] text-gray-400 dark:text-slate-400">
                                        Selecionar proposta na conversa
                                    </p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <input
                        x-ref="inputCamera"
                        type="file"
                        accept="image/*"
                        capture="environment"
                        class="hidden"
                        @change="selecionarFoto($event.target.files?.[0])"
                    >
                    <input
                        x-ref="inputGaleria"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="selecionarFoto($event.target.files?.[0])"
                    >

                    <div class="flex items-end gap-2 sm:gap-3">
                        <button
                            type="button"
                            @click="alternarMenuOpcoes()"
                            :aria-expanded="menuOpcoesAberto"
                            aria-label="Mais opções"
                            title="Mais opções"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gray-200 bg-gray-50 text-gray-600 transition hover:border-[#236350] hover:bg-[#E5EFEA]/60 hover:text-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:bg-slate-700 dark:hover:text-emerald-300"
                        >
                            <span
                                class="material-symbols-outlined text-xl transition-transform"
                                :class="menuOpcoesAberto ? 'rotate-45' : ''"
                            >add</span>
                        </button>

                        <textarea
                            x-model="mensagemNova"
                            @keydown.enter="if ($event.ctrlKey || $event.metaKey) { $event.preventDefault(); enviarMensagem(); }"
                            rows="1"
                            maxlength="5000"
                            placeholder="Digite sua mensagem..."
                            class="h-11 min-h-11 flex-1 resize-none overflow-hidden rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 caret-[#1B4D3E] outline-none transition focus:border-[#236350] focus:ring-1 focus:ring-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:caret-emerald-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                        ></textarea>

                        <div class="flex shrink-0 flex-col items-center gap-1">
                            <span class="hidden text-[11px] text-gray-400 dark:text-slate-500 sm:block">
                                Ctrl + Enter
                            </span>

                            <button
                                type="submit"
                                :disabled="(!mensagemNova.trim() && !fotoSelecionada && !propostaCitada) || enviandoMensagem"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#236350] text-white transition hover:bg-[#1B4D3E] disabled:cursor-not-allowed disabled:opacity-40 dark:bg-emerald-700 dark:hover:bg-emerald-600"
                                aria-label="Enviar mensagem"
                                :title="enviandoMensagem ? 'Enviando mensagem...' : 'Enviar mensagem'"
                            >
                                <span
                                    x-show="!enviandoMensagem"
                                    class="material-symbols-outlined text-xl"
                                >send</span>

                                <span
                                    x-show="enviandoMensagem"
                                    x-cloak
                                    class="material-symbols-outlined animate-spin text-xl"
                                >progress_activity</span>
                            </button>
                        </div>
                    </div>
                </form>

                {{-- POP-UP DE PROPOSTAS ACEITAS --}}
                <div
                    x-show="modalPropostasAberto"
                    x-cloak
                    @keydown.escape.window="fecharModalPropostas()"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 dark:bg-black/60"
                >
                    <div
                        @click.outside="fecharModalPropostas()"
                        class="flex max-h-[82vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-slate-100">Mencionar proposta aceita</h3>
                                <p
                                    class="text-xs text-gray-500 dark:text-slate-400"
                                    x-text="`Propostas aceitas entre você e ${conversaSelecionada?.participante || 'o participante'}`"
                                ></p>
                            </div>
                            <button
                                type="button"
                                @click="fecharModalPropostas()"
                                aria-label="Fechar"
                                class="flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                            >
                                <span class="material-symbols-outlined text-xl">close</span>
                            </button>
                        </div>

                        {{-- ÁREA DE PESQUISA --}}
                        <div class="border-b border-gray-100 bg-gray-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-gray-400 dark:text-slate-500">
                                    search
                                </span>
                                <input
                                    type="search"
                                    x-model="buscaPropostas"
                                    placeholder="Buscar por produto, proposta ou negociação..."
                                    class="w-full rounded-xl border border-gray-200 bg-white py-2 pl-10 pr-3 text-sm text-gray-800 outline-none focus:border-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-emerald-500"
                                >
                            </div>
                        </div>

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                            <div x-show="carregandoPropostas" class="py-8 text-center text-sm text-gray-500 dark:text-slate-400">
                                Carregando propostas aceitas...
                            </div>

                            <div
                                x-show="erroPropostas && !carregandoPropostas"
                                class="rounded-lg bg-red-50 p-3 text-center text-sm text-red-600 dark:bg-red-950/60 dark:text-red-300"
                                x-text="erroPropostas"
                            ></div>

                            <template x-if="!carregandoPropostas && !erroPropostas">
                                <div class="space-y-4">
                                    <div x-show="propostasDestaque().length > 0" class="space-y-2">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#236350] dark:text-emerald-400">
                                            Deste assunto / oferta
                                        </p>
                                        <div class="space-y-2">
                                            <template x-for="proposta in propostasDestaque()" :key="proposta.id">
                                                <button
                                                    type="button"
                                                    @click="selecionarPropostaCitada(proposta)"
                                                    class="w-full rounded-xl border border-gray-200 bg-white p-3 text-left transition hover:border-[#236350] hover:bg-[#E5EFEA]/40 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-emerald-500 dark:hover:bg-slate-800"
                                                >
                                                    <p class="text-sm font-bold text-[#1B4D3E] dark:text-emerald-300" x-text="`Proposta aceita #${proposta.id} · ${proposta.produto}`"></p>
                                                    <p class="mt-0.5 text-xs text-gray-600 dark:text-slate-300" x-text="`Qtd: ${Number(proposta.quantidade).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${proposta.unidade || ''} · R$ ${Number(proposta.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"></p>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <div x-show="propostasOutras().length > 0" class="space-y-2">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500">
                                            Outras propostas aceitas
                                        </p>
                                        <div class="space-y-2">
                                            <template x-for="proposta in propostasOutras()" :key="proposta.id">
                                                <button
                                                    type="button"
                                                    @click="selecionarPropostaCitada(proposta)"
                                                    class="w-full rounded-xl border border-gray-200 bg-white p-3 text-left transition hover:border-[#236350] hover:bg-[#E5EFEA]/40 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-emerald-500 dark:hover:bg-slate-800"
                                                >
                                                    <p class="text-sm font-bold text-[#1B4D3E] dark:text-emerald-300" x-text="`Proposta aceita #${proposta.id} · ${proposta.produto}`"></p>
                                                    <p class="mt-0.5 text-xs text-gray-600 dark:text-slate-300" x-text="`Qtd: ${Number(proposta.quantidade).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${proposta.unidade || ''} · R$ ${Number(proposta.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"></p>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <div x-show="propostasFiltradas().length === 0" class="py-8 text-center">
                                        <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-slate-600">receipt_long</span>
                                        <p class="mt-2 text-sm font-medium text-gray-600 dark:text-slate-300">Nenhuma proposta aceita encontrada</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Visualizador de imagem (Lightbox) -->
        <div
            x-show="imagemAmpliadaUrl"
            x-transition.opacity
            @click="fecharLightboxMensagem()"
            class="fixed inset-0 z-[9999] flex flex-col justify-between bg-black/90 p-4 backdrop-blur-xs select-none"
            style="display: none;"
        >
            <div
                @click.stop
                class="relative z-10 flex w-full items-center justify-between gap-3 text-white"
            >
                <span
                    class="text-xs font-medium text-white/80"
                    x-text="galeriaLightboxUrls.length > 1 ? `${indiceLightboxAtual + 1} / ${galeriaLightboxUrls.length}` : ''"
                ></span>

                <div class="flex items-center gap-2">
                    <button
                        x-show="escalaLightbox > 1.05"
                        x-cloak
                        type="button"
                        @click="resetarZoomLightbox()"
                        class="h-9 rounded-full bg-white/15 px-3 text-xs font-semibold text-white transition hover:bg-white/25"
                        title="Resetar zoom"
                        x-text="`${Math.round(escalaLightbox * 100)}%`"
                    ></button>

                    <a
                        :href="imagemAmpliadaUrl"
                        target="_blank"
                        rel="noopener"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                        title="Abrir em nova aba"
                    >
                        <span class="material-symbols-outlined text-lg">open_in_new</span>
                    </a>

                    <button
                        type="button"
                        @click="fecharLightboxMensagem()"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                        title="Fechar (Esc)"
                    >
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>
            </div>

            <div
                x-ref="palcoLightboxIndex"
                @click.stop="if ($event.target === $refs.palcoLightboxIndex) fecharLightboxMensagem()"
                @wheel.prevent="aoWheelLightbox($event)"
                @touchstart="aoTouchStartLightbox($event)"
                @touchmove.prevent="aoTouchMoveLightbox($event)"
                @touchend="aoTouchEndLightbox($event)"
                class="relative my-auto flex h-[82vh] w-full items-center justify-center overflow-hidden touch-none"
            >
                <button
                    x-show="galeriaLightboxUrls.length > 1"
                    x-cloak
                    type="button"
                    :disabled="indiceLightboxAtual <= 0"
                    @click.stop="irParaImagemLightbox(-1)"
                    aria-label="Imagem anterior"
                    class="absolute left-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:left-4"
                >
                    <span class="material-symbols-outlined text-2xl">chevron_left</span>
                </button>

                <img
                    x-ref="imgLightboxIndex"
                    :src="imagemAmpliadaUrl"
                    alt="Imagem ampliada"
                    draggable="false"
                    :style="estiloImagemLightbox()"
                    @dblclick.prevent.stop="aoDuploCliqueLightbox($event)"
                    @mousedown.stop="aoMouseDownLightbox($event)"
                    @mousemove.window="aoMouseMoveLightbox($event)"
                    @mouseup.window="aoMouseUpLightbox()"
                    class="max-h-full max-w-full rounded-xl object-contain shadow-2xl will-change-transform"
                    :class="escalaLightbox > 1 ? 'cursor-grab active:cursor-grabbing' : 'cursor-zoom-in'"
                >

                <button
                    x-show="galeriaLightboxUrls.length > 1"
                    x-cloak
                    type="button"
                    :disabled="indiceLightboxAtual >= galeriaLightboxUrls.length - 1"
                    @click.stop="irParaImagemLightbox(1)"
                    aria-label="Próxima imagem"
                    class="absolute right-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:right-4"
                >
                    <span class="material-symbols-outlined text-2xl">chevron_right</span>
                </button>
            </div>

            <p class="text-center text-[11px] text-white/60">
                Scroll ou duplo clique para zoom · Pinça ou toque duplo no celular · Setas para navegar
            </p>
        </div>
    </div>
</div>
<div
    id="lightbox-imagem-chat"
    class="fixed inset-0 z-[9999] hidden flex-col justify-between bg-black/90 p-4 backdrop-blur-xs select-none"
>
    <div class="relative z-10 flex items-center justify-between gap-3 text-white">
        <span id="lightbox-contador" class="text-xs font-medium text-white/80"></span>

        <div class="flex items-center gap-2">
            <button
                id="lightbox-zoom-reset"
                type="button"
                class="hidden h-9 rounded-full bg-white/15 px-3 text-xs font-semibold text-white transition hover:bg-white/25"
                title="Resetar zoom"
            >
                100%
            </button>

            <a
                id="lightbox-abrir-aba"
                href="#"
                target="_blank"
                rel="noopener"
                class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                title="Abrir em nova aba"
            >
                <span class="material-symbols-outlined text-lg">open_in_new</span>
            </a>

            <button
                id="lightbox-fechar"
                type="button"
                class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                title="Fechar (Esc)"
            >
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
    </div>

    <div id="lightbox-palco" class="relative my-auto flex h-[82vh] w-full items-center justify-center overflow-hidden touch-none">
        <button
            id="lightbox-anterior"
            type="button"
            aria-label="Imagem anterior"
            class="absolute left-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:left-4"
        >
            <span class="material-symbols-outlined text-2xl">chevron_left</span>
        </button>

        <img
            id="lightbox-img"
            src=""
            alt="Imagem ampliada"
            draggable="false"
            class="max-h-full max-w-full rounded-xl object-contain shadow-2xl will-change-transform"
        >

        <button
            id="lightbox-proxima"
            type="button"
            aria-label="Próxima imagem"
            class="absolute right-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:right-4"
        >
            <span class="material-symbols-outlined text-2xl">chevron_right</span>
        </button>
    </div>

    <p class="text-center text-[11px] text-white/60">
        Scroll ou duplo clique para zoom · Pinça ou toque duplo no celular · Setas para navegar
    </p>
</div>
@endsection

@push('scripts')
<script>

// Guarda a página de origem ao entrar no índice do chat.
(function () {
    const chave = 'sitecopav_chat_index_origem';
    const origem = document.referrer;

    if (!origem) return;

    try {
        const url = new URL(origem);

        // Só aceita páginas do próprio Site Copav.
        if (url.origin !== window.location.origin) return;

        // Não substitui a origem ao voltar do show para o index.
        if (url.pathname === '/chat' || url.pathname.startsWith('/chat/')) {
            return;
        }

        sessionStorage.setItem(chave, url.href);
    } catch (erro) {
        console.warn('Não foi possível registrar a página de origem.', erro);
    }
})();

// Retorna à página de origem, com fallback para a página inicial.
window.voltarParaOrigemChat = function () {
    const chave = 'sitecopav_chat_index_origem';

    try {
        const origem = sessionStorage.getItem(chave);

        if (origem) {
            const url = new URL(origem);

            if (url.origin === window.location.origin) {
                window.location.assign(url.href);
                return;
            }
        }
    } catch (erro) {
        console.warn('Não foi possível recuperar a página de origem.', erro);
    }

    window.location.assign('/');
};

window.chatIndex = function () {
    return {
        usuarioId: {{ (int) auth()->id() }},
        csrfToken: @json(csrf_token()),

        busca: '',
        conversas: [],
        conversaSelecionada: null,
        assuntoSelecionadoId: '',
        contextoSelecionado: '',
        cardNegociacaoAberto: false,
        negociacaoSelecionadaId: '',
        mensagens: [],
        marcadorNovasMensagens: {
            id: null,
            quantidade: 0
        },
        mensagemNova: '',
        propostaCitada: null,
        fotoSelecionada: null,
        fotoPreviewUrl: '',
        fotoNome: '',
        menuOpcoesAberto: false,
        modalPropostasAberto: false,
        buscaPropostas: '',
        propostasAceitas: [],
        carregandoPropostas: false,
        erroPropostas: '',

        carregandoMensagens: false,
        enviandoMensagem: false,
        erroMensagens: '',
        erroEnvio: '',

        naoLidas: {},
        canaisInscritos: [],
        requisicaoMensagens: 0,
        eventosPendentes: [],
        timerPresenca: null,

        // --- VISUALIZADOR DE IMAGENS (LIGHTBOX + ZOOM) ---
        galeriaLightboxUrls: [],
        indiceLightboxAtual: 0,
        escalaLightbox: 1,
        panXLightbox: 0,
        panYLightbox: 0,
        _pincaDistInicial: 0,
        _pincaEscalaInicial: 1,
        _toqueInicioX: 0,
        _toqueInicioY: 0,
        _toqueUltimoX: 0,
        _toqueUltimoY: 0,
        _ultimoToqueEm: 0,
        _pincaAtiva: false,
        _arrastandoMouseLightbox: false,
        _mouseUltimoX: 0,
        _mouseUltimoY: 0,
        _keydownLightboxHandler: null,

        get imagemAmpliadaUrl() {
            return this.galeriaLightboxUrls[this.indiceLightboxAtual] || null;
        },

        urlImagemMensagem(mensagem) {
            if (!mensagem) return '';
            if (mensagem.imagem_url) return mensagem.imagem_url;
            if (!mensagem.imagem) return '';
            const raw = String(mensagem.imagem);
            return raw.startsWith('http')
                ? raw
                : `/storage/${raw.replace(/^\/?(storage\/)?/, '')}`;
        },

        limitarPanLightbox() {
            const palco = this.$refs.palcoLightboxIndex;
            const img = this.$refs.imgLightboxIndex;
            if (!palco || !img) return;

            const rectPalco = palco.getBoundingClientRect();
            const baseW = img.clientWidth || rectPalco.width;
            const baseH = img.clientHeight || rectPalco.height;

            const maxX = Math.max(0, (baseW * this.escalaLightbox - rectPalco.width) / 2);
            const maxY = Math.max(0, (baseH * this.escalaLightbox - rectPalco.height) / 2);

            this.panXLightbox = Math.min(maxX, Math.max(-maxX, this.panXLightbox));
            this.panYLightbox = Math.min(maxY, Math.max(-maxY, this.panYLightbox));
        },

        estiloImagemLightbox() {
            return `transform: translate3d(${this.panXLightbox}px, ${this.panYLightbox}px, 0) scale(${this.escalaLightbox});`;
        },

        abrirLightboxMensagem(url) {
            if (!url) return;
            const urls = (this.mensagens || [])
                .map(m => this.urlImagemMensagem(m))
                .filter(Boolean);

            this.galeriaLightboxUrls = urls.includes(url) ? urls : [url];
            this.indiceLightboxAtual = Math.max(0, this.galeriaLightboxUrls.indexOf(url));
            this.resetarZoomLightbox();

            if (!this._keydownLightboxHandler) {
                this._keydownLightboxHandler = (e) => {
                    if (!this.imagemAmpliadaUrl) return;
                    if (e.key === 'Escape') this.fecharLightboxMensagem();
                    if (e.key === 'ArrowLeft') this.irParaImagemLightbox(-1);
                    if (e.key === 'ArrowRight') this.irParaImagemLightbox(1);
                };
                window.addEventListener('keydown', this._keydownLightboxHandler);
            }
        },

        fecharLightboxMensagem() {
            this.galeriaLightboxUrls = [];
            this.indiceLightboxAtual = 0;
            this.resetarZoomLightbox();
            this._arrastandoMouseLightbox = false;
            this._pincaAtiva = false;
        },

        irParaImagemLightbox(delta) {
            const prox = this.indiceLightboxAtual + delta;
            if (prox < 0 || prox >= this.galeriaLightboxUrls.length) return;
            this.indiceLightboxAtual = prox;
            this.resetarZoomLightbox();
        },

        resetarZoomLightbox() {
            this.escalaLightbox = 1;
            this.panXLightbox = 0;
            this.panYLightbox = 0;
        },

        aplicarZoomLightbox(novaEscala, clientX = null, clientY = null) {
            const anterior = this.escalaLightbox;
            this.escalaLightbox = Math.min(4, Math.max(1, novaEscala));

            if (this.escalaLightbox === 1) {
                this.panXLightbox = 0;
                this.panYLightbox = 0;
                return;
            }

            const img = this.$refs.imgLightboxIndex;
            if (img && clientX !== null && clientY !== null) {
                const rect = img.getBoundingClientRect();
                const dx = clientX - (rect.left + rect.width / 2);
                const dy = clientY - (rect.top + rect.height / 2);
                const prop = this.escalaLightbox / anterior;
                this.panXLightbox = this.panXLightbox * prop + dx * (1 - prop);
                this.panYLightbox = this.panYLightbox * prop + dy * (1 - prop);
            }

            this.$nextTick(() => this.limitarPanLightbox());
        },

        aoWheelLightbox(e) {
            const fator = e.deltaY < 0 ? 1.2 : 1 / 1.2;
            this.aplicarZoomLightbox(this.escalaLightbox * fator, e.clientX, e.clientY);
        },

        aoDuploCliqueLightbox(e) {
            if (this.escalaLightbox > 1.05) {
                this.resetarZoomLightbox();
            } else {
                this.aplicarZoomLightbox(2.5, e.clientX, e.clientY);
            }
        },

        aoMouseDownLightbox(e) {
            if (e.button !== 0 || this.escalaLightbox <= 1) return;
            this._arrastandoMouseLightbox = true;
            this._mouseUltimoX = e.clientX;
            this._mouseUltimoY = e.clientY;
        },

        aoMouseMoveLightbox(e) {
            if (!this._arrastandoMouseLightbox) return;
            this.panXLightbox += e.clientX - this._mouseUltimoX;
            this.panYLightbox += e.clientY - this._mouseUltimoY;
            this._mouseUltimoX = e.clientX;
            this._mouseUltimoY = e.clientY;
            this.limitarPanLightbox();
        },

        aoMouseUpLightbox() {
            this._arrastandoMouseLightbox = false;
        },

        _distanciaToquesLightbox(t1, t2) {
            return Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);
        },

        aoTouchStartLightbox(e) {
            if (e.touches.length === 2) {
                this._pincaAtiva = true;
                this._pincaDistInicial = this._distanciaToquesLightbox(e.touches[0], e.touches[1]);
                this._pincaEscalaInicial = this.escalaLightbox;
            } else if (e.touches.length === 1) {
                this._pincaAtiva = false;
                const t = e.touches[0];
                this._toqueInicioX = t.clientX;
                this._toqueInicioY = t.clientY;
                this._toqueUltimoX = t.clientX;
                this._toqueUltimoY = t.clientY;

                const agora = Date.now();
                if (agora - this._ultimoToqueEm < 300) {
                    if (this.escalaLightbox > 1.05) {
                        this.resetarZoomLightbox();
                    } else {
                        this.aplicarZoomLightbox(2.5, t.clientX, t.clientY);
                    }
                    this._ultimoToqueEm = 0;
                } else {
                    this._ultimoToqueEm = agora;
                }
            }
        },

        aoTouchMoveLightbox(e) {
            if (!this.imagemAmpliadaUrl) return;

            if (e.touches.length === 2) {
                this._pincaAtiva = true;
                const distAtual = this._distanciaToquesLightbox(e.touches[0], e.touches[1]);
                if (this._pincaDistInicial > 0) {
                    const meioX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                    const meioY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                    this.aplicarZoomLightbox(
                        this._pincaEscalaInicial * (distAtual / this._pincaDistInicial),
                        meioX,
                        meioY
                    );
                }
            } else if (e.touches.length === 1 && !this._pincaAtiva && this.escalaLightbox > 1) {
                const t = e.touches[0];
                this.panXLightbox += t.clientX - this._toqueUltimoX;
                this.panYLightbox += t.clientY - this._toqueUltimoY;
                this._toqueUltimoX = t.clientX;
                this._toqueUltimoY = t.clientY;
                this.limitarPanLightbox();
            }
        },

        aoTouchEndLightbox(e) {
            if (e.touches.length < 2) {
                this._pincaAtiva = false;
            }

            if (e.changedTouches.length === 1 && this.escalaLightbox <= 1 && e.touches.length === 0) {
                const t = e.changedTouches[0];
                const deltaX = t.clientX - this._toqueInicioX;
                const deltaY = t.clientY - this._toqueInicioY;

                if (Math.abs(deltaX) > 60 && Math.abs(deltaX) > Math.abs(deltaY) * 1.3) {
                    if (deltaX < 0) {
                        this.irParaImagemLightbox(1);
                    } else {
                        this.irParaImagemLightbox(-1);
                    }
                }
            }
        },


        async inicializar() {
            this.conversas = Array.from(
                this.$el.querySelectorAll('[data-contexto-chat-id]')
            ).map(botao => {
                const chatId = Number(botao.dataset.contextoChatId);
                const assuntoId = botao.dataset.assuntoChatId || null;

                return {
                    chat_id: chatId,
                    assunto_chat_id: assuntoId ? Number(assuntoId) : null,
                    contexto_chave: botao.dataset.contextoChave,
                    titulo: botao.dataset.contextoTitulo,
                    participante: botao.dataset.participante || 'Participante',
                    oferta_url: botao.dataset.ofertaUrl || '',
                    imagem: botao.dataset.imagemUrl || '',
                    negociacoes: JSON.parse(botao.dataset.negociacoes || '[]'),

                    mensagens_gerais_status: 'inativo',
                    mensagens_gerais_sou_solicitante: false,
                    mensagens_gerais_pode_aprovar: false,

                    ultima_mensagem: 'Nenhuma mensagem ainda',
                    ultima_mensagem_usuario: null,
                    ultima_mensagem_data: null,
                    elemento: botao
                };
            });

            await this.carregarContadores();

            this.iniciarMonitoramentoPresenca();

            const parametros = new URLSearchParams(window.location.search);

            const chatId = parametros.get('chat_id');
            const assuntoId = parametros.get('assunto_chat_id');

            if (!chatId) return;

            const contexto = this.conversas.find(item =>
                item.chat_id === Number(chatId) &&
                item.assunto_chat_id === (assuntoId ? Number(assuntoId) : null)
            );

            if (!contexto) {
                console.warn('Não foi encontrado o contexto solicitado no chat.');
                return;
            }

            await this.abrirConversa(contexto.chat_id, contexto.elemento);
        },

        itensLista() {
            return [...this.conversas].sort((a, b) => {
                const dataA = a.ultima_mensagem_data
                    ? new Date(a.ultima_mensagem_data).getTime()
                    : 0;

                const dataB = b.ultima_mensagem_data
                    ? new Date(b.ultima_mensagem_data).getTime()
                    : 0;

                return dataB - dataA;
            });
        },

        normalizarTexto(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        },

        resultadosBusca() {
            const termo = this.normalizarTexto(this.busca);

            if (!termo) return [];

            return this.conversas
                .map(contexto => {
                    const negociacoes = contexto.negociacoes || [];

                    const termosPesquisa = [
                        contexto.participante,
                        contexto.titulo,
                        this.resumoContexto(contexto),
                        ...negociacoes.map(item => item.titulo),
                        ...negociacoes.map(item => item.produto)
                    ];

                    const corresponde = termosPesquisa.some(texto =>
                        this.normalizarTexto(texto).includes(termo)
                    );

                    return corresponde ? contexto : null;
                })
                .filter(Boolean)
                .sort((a, b) => {
                    const dataA = a.ultima_mensagem_data
                        ? new Date(a.ultima_mensagem_data).getTime()
                        : 0;

                    const dataB = b.ultima_mensagem_data
                        ? new Date(b.ultima_mensagem_data).getTime()
                        : 0;

                    return dataB - dataA;
                });
        },

        contextosDoChat() {
            if (!this.conversaSelecionada) return [];

            return this.conversas
                .filter(
                    item =>
                        Number(item.chat_id) ===
                        Number(this.conversaSelecionada.chat_id)
                )
                .sort((a, b) => {
                    const dataA = a.ultima_mensagem_data
                        ? new Date(a.ultima_mensagem_data).getTime()
                        : 0;

                    const dataB = b.ultima_mensagem_data
                        ? new Date(b.ultima_mensagem_data).getTime()
                        : 0;

                    return dataB - dataA;
                });
        },

        negociacoesDisponiveis() {
            const negociacoes = this.contextosDoChat()
                .filter(contexto => contexto.assunto_chat_id !== null)
                .flatMap(contexto =>
                    (contexto.negociacoes || []).map(negociacao => ({
                        ...negociacao,
                        contexto_chave: contexto.contexto_chave
                    }))
                );

            return negociacoes.filter(
                (item, index, lista) =>
                    lista.findIndex(
                        outra => Number(outra.id) === Number(item.id)
                    ) === index
            );
        },

        resumoContexto(contexto) {
            if (!contexto) return '';

            if (!contexto.assunto_chat_id) {
                return 'Mensagens gerais';
            }

            const produtos = (contexto.negociacoes || [])
                .map(item => item.produto)
                .filter(Boolean);

            if (produtos.length === 0) {
                return 'Conversa de negociação';
            }

            return [...new Set(produtos)].join(', ');
        },

        abrirContato(chatId) {
            const contextoGeral = this.conversas.find(
                item =>
                    Number(item.chat_id) === Number(chatId) &&
                    item.assunto_chat_id === null
            );

            if (!contextoGeral) {
                console.error('Mensagens gerais não encontradas para o contato:', chatId);
                return;
            }

            this.abrirConversa(chatId, contextoGeral.elemento);
        },

        selecionarContexto(chave) {
            const contexto = this.conversas.find(
                item => item.contexto_chave === chave
            );

            if (!contexto) return;

            this.abrirConversa(contexto.chat_id, contexto.elemento);
        },

        async selecionarNegociacao(id) {
            if (!id || !this.conversaSelecionada) return;

            const chatId = this.conversaSelecionada.chat_id;

            const contexto = this.conversas.find(item =>
                Number(item.chat_id) === Number(chatId) &&
                item.assunto_chat_id !== null &&
                (item.negociacoes || []).some(
                    negociacao => String(negociacao.id) === String(id)
                )
            );

            if (!contexto) return;

            await this.abrirConversa(
                contexto.chat_id,
                contexto.elemento
            );

            this.negociacaoSelecionadaId = String(id);
        },

        urlNegociacaoSelecionada() {
            if (!this.conversaSelecionada) return '#';

            const negociacoes = this.conversaSelecionada.negociacoes || [];

            const selecionada = negociacoes.find(
                item => String(item.id) === String(this.negociacaoSelecionadaId)
            );

            return selecionada?.url || '#';
        },

        totalNaoLidasContato(chatId) {
            return this.conversas
                .filter(item => Number(item.chat_id) === Number(chatId))
                .reduce(
                    (total, item) =>
                        total + Number(this.naoLidas[item.contexto_chave] || 0),
                    0
                );
        },

        previsualizacaoContato(chatId) {
            const contextos = this.conversas.filter(
                item => Number(item.chat_id) === Number(chatId)
            );

            if (!contextos.length) return 'Nenhuma mensagem ainda';

            const maisRecente = [...contextos].sort((a, b) => {
                const dataA = a.ultima_mensagem_data
                    ? new Date(a.ultima_mensagem_data).getTime()
                    : 0;

                const dataB = b.ultima_mensagem_data
                    ? new Date(b.ultima_mensagem_data).getTime()
                    : 0;

                return dataB - dataA;
            })[0];

            return `${maisRecente.titulo}: ${this.textoPrevia(maisRecente)}`;
        },

        async carregarContadores() {
            try {
                const resposta = await fetch(@json(route('chat.conversas')), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!resposta.ok) {
                    throw new Error('Não foi possível carregar as conversas.');
                }

                const dados = await resposta.json();

                dados.forEach(item => {
                    const geral = this.conversas.find(
                        contexto =>
                            contexto.chat_id === Number(item.chat_id) &&
                            contexto.assunto_chat_id === null
                    );

                    if (geral && item.mensagens_gerais) {
                        geral.mensagens_gerais_status =
                            item.mensagens_gerais.status || 'inativo';

                        geral.mensagens_gerais_sou_solicitante =
                            Boolean(item.mensagens_gerais.sou_solicitante);

                        geral.mensagens_gerais_pode_aprovar =
                            Boolean(item.mensagens_gerais.pode_aprovar);

                        geral.ultima_mensagem =
                            item.mensagens_gerais.ultima_mensagem;

                        geral.ultima_mensagem_usuario =
                            item.mensagens_gerais.ultima_mensagem_usuario;

                        geral.ultima_mensagem_data =
                            item.mensagens_gerais.ultima_mensagem_data;

                        this.naoLidas[geral.contexto_chave] =
                            Number(item.mensagens_gerais.mensagens_nao_lidas || 0);
                    }

                    (item.assuntos || []).forEach(assunto => {
                        const contexto = this.conversas.find(
                            entrada =>
                                entrada.chat_id === Number(item.chat_id) &&
                                entrada.assunto_chat_id === Number(assunto.id)
                        );

                        if (!contexto) return;

                        contexto.ultima_mensagem = assunto.ultima_mensagem;
                        contexto.ultima_mensagem_usuario =
                            assunto.ultima_mensagem_usuario;
                        contexto.ultima_mensagem_data =
                            assunto.ultima_mensagem_data;

                        this.naoLidas[contexto.contexto_chave] =
                            Number(assunto.mensagens_nao_lidas || 0);
                    });

                    this.conversas
                    .filter(contexto => contexto.chat_id === Number(item.chat_id))
                    .forEach(contexto => {
                        contexto.participante_online_em =
                            item.participante_online_em || item.ultima_mensagem_data || null;
                    });
                });

            } catch (erro) {
                console.error('Erro ao carregar contadores:', erro);
            }

            this.conversas.forEach(contexto => {
                this.inscreverCanal(contexto.chat_id);
            });
        },

        textoPrevia(contexto) {
            if (!contexto) return '';

            const prefixo =
                Number(contexto.ultima_mensagem_usuario) === this.usuarioId
                    ? 'Você: '
                    : '';

            return prefixo + (
                contexto.ultima_mensagem || 'Nenhuma mensagem ainda'
            );
        },

        inscreverCanal(chatId) {
            if (!window.Echo || !chatId) return;

            chatId = Number(chatId);

            if (this.canaisInscritos.includes(chatId)) return;

            this.canaisInscritos.push(chatId);

            window.Echo.private(`chat.${chatId}`)
                .listen('.mensagem.enviada', mensagem => {
                    this.receberMensagem(mensagem);
                })
                .listen('.mensagens.gerais.atualizadas', dados => {
                    this.receberAtualizacaoMensagensGerais(dados);
                });
        },

        chaveDaMensagem(mensagem) {
            return mensagem.assunto_chat_id
                ? `${mensagem.chat_id}:${mensagem.assunto_chat_id}`
                : `${mensagem.chat_id}:geral`;
        },

        estaPertoDoFinal() {
            const lista = this.$refs.listaMensagens;
            if (!lista) return true;
            return lista.scrollHeight - lista.scrollTop - lista.clientHeight <= 120;
        },

        // Eventos de contextos que não estão mais abertos viram contador.
        redistribuirPendentes(manterChave = null) {
            const restantes = [];

            this.eventosPendentes.forEach(mensagem => {
                const chave = this.chaveDaMensagem(mensagem);

                if (manterChave && chave === manterChave) {
                    restantes.push(mensagem);
                    return;
                }

                if (Number(mensagem.usuario_id) !== this.usuarioId) {
                    this.naoLidas[chave] = Number(this.naoLidas[chave] || 0) + 1;
                }
            });

            this.eventosPendentes = restantes;
        },

        // Junta ao histórico o que chegou ao vivo durante o carregamento.
        mesclarPendentes(chave) {
            let mesclou = 0;

            this.eventosPendentes.forEach(mensagem => {
                if (this.chaveDaMensagem(mensagem) !== chave) return;
                if (this.mensagens.some(item => Number(item.id) === Number(mensagem.id))) return;

                this.mensagens.push(mensagem);
                mesclou++;

                if (
                    this.marcadorNovasMensagens.id !== null &&
                    Number(mensagem.usuario_id) !== this.usuarioId
                ) {
                    this.marcadorNovasMensagens.quantidade++;
                }
            });

            this.eventosPendentes = [];

            if (mesclou > 0) {
                this.mensagens.sort((a, b) => Number(a.id) - Number(b.id));
            }

            return mesclou;
        },

        // Avisa o servidor do maior ID que o usuário está vendo.
        async marcarContextoComoLido() {
            if (!this.conversaSelecionada || this.mensagens.length === 0) return;
            if (this.mensagensGeraisBloqueadas()) return;

            const chatId = this.conversaSelecionada.chat_id;
            const assuntoId = this.conversaSelecionada.assunto_chat_id;
            const ateId = Math.max(...this.mensagens.map(item => Number(item.id)));

            try {
                await fetch(`/chat/${chatId}/lidas`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ ate_id: ateId, assunto_chat_id: assuntoId })
                });
            } catch (erro) {
                console.error('Erro ao marcar mensagens como lidas:', erro);
            }
        },

        receberMensagem(mensagem) {
            const chave = this.chaveDaMensagem(mensagem);

            const contexto = this.conversas.find(
                item => item.contexto_chave === chave
            );

            if (!contexto) return;

            contexto.ultima_mensagem = (mensagem.conteudo || '').trim() || (mensagem.imagem_url ? 'Foto enviada' : '');
            contexto.ultima_mensagem_usuario = mensagem.usuario_id;
            contexto.ultima_mensagem_data = mensagem.created_at;

            const propria = Number(mensagem.usuario_id) === this.usuarioId;

            if (!propria) {
                contexto.participante_online_em =
                    mensagem.created_at || new Date().toISOString();
            }

            const contextoAberto = this.contextoSelecionado === chave;

            if (contextoAberto && this.carregandoMensagens) {
                // O histórico ainda está carregando: guarda para mesclar depois.
                this.eventosPendentes.push(mensagem);
                return;
            }

            if (contextoAberto) {
                if (this.mensagens.some(item => Number(item.id) === Number(mensagem.id))) {
                    return;
                }

                const estavaPertoDoFinal = this.estaPertoDoFinal();

                if (!propria && this.marcadorNovasMensagens.id !== null) {
                    this.marcadorNovasMensagens.quantidade++;
                }

                this.adicionarMensagem(mensagem);

                if (estavaPertoDoFinal) {
                    this.$nextTick(() => this.rolarHistorico());
                }

                this.marcarContextoComoLido();
                return;
            }

            if (!propria) {
                this.naoLidas[chave] = Number(this.naoLidas[chave] || 0) + 1;
            }
        },

        mensagensGeraisAtivas() {
            return this.conversaSelecionada?.assunto_chat_id === null
                && this.conversaSelecionada?.mensagens_gerais_status === 'ativo';
        },

        mensagensGeraisBloqueadas() {
            return this.conversaSelecionada?.assunto_chat_id === null
                && this.conversaSelecionada?.mensagens_gerais_status !== 'ativo';
        },

        async solicitarMensagensGerais() {
            if (!this.conversaSelecionada || this.enviandoMensagem) return;

            const chatId = this.conversaSelecionada.chat_id;

            try {
                this.erroEnvio = '';

                const resposta = await fetch(
                    `/chat/${chatId}/mensagens-gerais/solicitar`,
                    {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível solicitar a liberação.'
                    );
                }

                this.conversaSelecionada.mensagens_gerais_status = 'solicitado';
                this.conversaSelecionada.mensagens_gerais_sou_solicitante = true;
                this.conversaSelecionada.mensagens_gerais_pode_aprovar = false;

            } catch (erro) {
                this.erroEnvio = erro.message;
            }
        },

        async receberAtualizacaoMensagensGerais(dados) {
            const contexto = this.conversas.find(item =>
                Number(item.chat_id) === Number(dados.chat_id) &&
                item.assunto_chat_id === null
            );

            if (!contexto) return;

            contexto.mensagens_gerais_status = dados.status || 'inativo';

            contexto.mensagens_gerais_sou_solicitante =
                Number(dados.solicitado_por) === this.usuarioId;

            contexto.mensagens_gerais_pode_aprovar =
                dados.status === 'solicitado' &&
                Number(dados.solicitado_por) !== this.usuarioId;

            if (
                dados.status === 'ativo' &&
                this.contextoSelecionado === contexto.contexto_chave
            ) {
                await this.carregarMensagens();
            }
        },

        async aprovarMensagensGerais() {
            if (!this.conversaSelecionada) return;

            const chatId = this.conversaSelecionada.chat_id;

            try {
                this.erroEnvio = '';

                const resposta = await fetch(
                    `/chat/${chatId}/mensagens-gerais/aprovar`,
                    {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível aprovar a conversa.'
                    );
                }

                this.conversaSelecionada.mensagens_gerais_status = 'ativo';
                this.conversaSelecionada.mensagens_gerais_sou_solicitante = false;
                this.conversaSelecionada.mensagens_gerais_pode_aprovar = false;

                await this.carregarMensagens();

            } catch (erro) {
                this.erroEnvio = erro.message;
            }
        },

        async abrirConversa(chatId, botao) {
            chatId = Number(chatId);

            if (!botao) {
                console.error('Botão do contexto não encontrado:', chatId);
                return;
            }

            const chave = botao.dataset.contextoChave;
            const assuntoId = botao.dataset.assuntoChatId || null;

            const contexto = this.conversas.find(
                item => item.contexto_chave === chave
            );

            if (!contexto) {
                console.error('Contexto não encontrado:', chave);
                return;
            }
            if (this.$refs.listaMensagens) {
                this.$refs.listaMensagens.style.visibility = 'hidden';
            }
            this.conversaSelecionada = contexto;
            this.contextoSelecionado = chave;
            this.assuntoSelecionadoId = assuntoId || '';
            this.negociacaoSelecionadaId =
                contexto.negociacoes?.[0]?.id || '';

            this.mensagens = [];
            this.mensagemNova = '';
            this.erroMensagens = '';
            this.erroEnvio = '';

            this.inscreverCanal(chatId);

            await this.carregarMensagens();
        },

        async carregarMensagens() {
            if (!this.conversaSelecionada) return;

            const numeroRequisicao = ++this.requisicaoMensagens;

            const chatId = this.conversaSelecionada.chat_id;
            const assuntoId = this.assuntoSelecionadoId;
            const chave = this.contextoSelecionado;

            this.carregandoMensagens = true;
            this.erroMensagens = '';
            this.mensagens = [];
            this.redistribuirPendentes(chave);

            try {
                let url = `/chat/${chatId}/mensagens`;

                if (assuntoId) {
                    url += `?assunto_chat_id=${encodeURIComponent(assuntoId)}`;
                }

                const resposta = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível carregar as mensagens.'
                    );
                }

                if (
                    numeroRequisicao === this.requisicaoMensagens &&
                    this.contextoSelecionado === chave
                ) {
                    if (this.conversaSelecionada?.assunto_chat_id === null) {
                        this.conversaSelecionada.mensagens_gerais_status =
                            dados.status || this.conversaSelecionada.mensagens_gerais_status;

                        this.conversaSelecionada.mensagens_gerais_sou_solicitante =
                            Boolean(dados.sou_solicitante);

                        this.conversaSelecionada.mensagens_gerais_pode_aprovar =
                            Boolean(dados.pode_aprovar);
                    }

                    this.mensagens = dados.mensagens || [];

                    this.marcadorNovasMensagens = {
                        id: dados.primeira_mensagem_nao_lida_id || null,
                        quantidade: Number(dados.mensagens_nao_lidas || 0)
                    };

                    const mesclou = this.mesclarPendentes(chave);

                    this.naoLidas[chave] = 0;

                    // Só avisa de novo se algo chegou durante o carregamento.
                    if (mesclou > 0) {
                        this.marcarContextoComoLido();
                    }
                }

            } catch (erro) {
                if (numeroRequisicao === this.requisicaoMensagens) {
                    this.erroMensagens = erro.message;
                }
            } finally {
                if (numeroRequisicao === this.requisicaoMensagens) {
                    this.carregandoMensagens = false;

                    this.$nextTick(() => {
                        this.rolarHistorico(true);
                    });
                }
            }
        },

        adicionarMensagem(mensagem) {
            if (!mensagem || !mensagem.id) return;

            const indiceExistente = this.mensagens.findIndex(
                item => Number(item.id) === Number(mensagem.id)
            );

            if (indiceExistente !== -1) {
                this.mensagens[indiceExistente] = {
                    ...this.mensagens[indiceExistente],
                    ...mensagem,
                    imagem_url: mensagem.imagem_url || this.mensagens[indiceExistente].imagem_url || null,
                    proposta: mensagem.proposta || this.mensagens[indiceExistente].proposta || null
                };
                return;
            }

            this.mensagens.push(mensagem);

            const chave = this.chaveDaMensagem(mensagem);
            const contexto = this.conversas.find(
                item => item.contexto_chave === chave
            );

            if (contexto) {
                contexto.ultima_mensagem = (mensagem.conteudo || '').trim()
                    || (mensagem.imagem_url ? 'Foto enviada' : '');
                contexto.ultima_mensagem_usuario = mensagem.usuario_id;
                contexto.ultima_mensagem_data = mensagem.created_at;
            }
        },

        limparCitacao() {
            this.propostaCitada = null;
        },

        selecionarFoto(arquivo) {
            if (!arquivo) return;
            this.limparFoto();
            this.fotoSelecionada = arquivo;
            this.fotoPreviewUrl = URL.createObjectURL(arquivo);
            this.fotoNome = arquivo.name || 'Foto';
        },

        limparFoto() {
            if (this.fotoPreviewUrl) {
                URL.revokeObjectURL(this.fotoPreviewUrl);
            }
            this.fotoSelecionada = null;
            this.fotoPreviewUrl = '';
            this.fotoNome = '';
            if (this.$refs.inputCamera) this.$refs.inputCamera.value = '';
            if (this.$refs.inputGaleria) this.$refs.inputGaleria.value = '';
        },

        alternarMenuOpcoes() {
            this.menuOpcoesAberto = !this.menuOpcoesAberto;
        },

        fecharMenuOpcoes() {
            this.menuOpcoesAberto = false;
        },

        abrirCamera() {
            this.fecharMenuOpcoes();
            this.$refs.inputCamera?.click();
        },

        abrirGaleria() {
            this.fecharMenuOpcoes();
            this.$refs.inputGaleria?.click();
        },

        abrirModalPropostas() {
            this.fecharMenuOpcoes();
            if (!this.conversaSelecionada) return;
            this.buscaPropostas = '';
            this.erroPropostas = '';
            this.modalPropostasAberto = true;
            this.carregarPropostasAceitas();
        },

        fecharModalPropostas() {
            this.modalPropostasAberto = false;
        },

        async carregarPropostasAceitas() {
            if (!this.conversaSelecionada) return;

            this.carregandoPropostas = true;
            this.erroPropostas = '';
            this.propostasAceitas = [];

            try {
                const chatId = this.conversaSelecionada.chat_id;
                const assuntoId = this.assuntoSelecionadoId || '';
                const url = `/chat/${chatId}/propostas-aceitas`
                    + (assuntoId ? `?assunto_chat_id=${encodeURIComponent(assuntoId)}` : '');

                const resposta = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(dados.message || 'Não foi possível carregar as propostas aceitas.');
                }

                const lista = Array.isArray(dados) ? dados : (dados.propostas || []);
                const negociacoesAssuntoAtual = (this.conversaSelecionada.negociacoes || [])
                    .map(item => Number(item.id));

                this.propostasAceitas = lista.map(p => ({
                    ...p,
                    do_assunto_atual: typeof p.do_assunto_atual === 'boolean'
                        ? p.do_assunto_atual
                        : (
                            (assuntoId && Number(p.assunto_chat_id) === Number(assuntoId)) ||
                            negociacoesAssuntoAtual.includes(Number(p.negociacao_id))
                        )
                }));
            } catch (erro) {
                this.erroPropostas = erro.message;
            } finally {
                this.carregandoPropostas = false;
            }
        },

        propostasFiltradas() {
            const termo = this.normalizarTexto(this.buscaPropostas);
            if (!termo) return this.propostasAceitas;

            return this.propostasAceitas.filter(p => {
                const campos = [
                    `#${p.id}`,
                    p.produto,
                    p.assunto_titulo,
                    p.negociacao_id ? `negociação #${p.negociacao_id}` : ''
                ];
                return campos.some(texto => this.normalizarTexto(texto).includes(termo));
            });
        },

        propostasDestaque() {
            return this.propostasFiltradas().filter(p => Boolean(p.do_assunto_atual));
        },

        propostasOutras() {
            return this.propostasFiltradas().filter(p => !Boolean(p.do_assunto_atual));
        },

        selecionarPropostaCitada(proposta) {
            this.propostaCitada = {
                id: proposta.id,
                produto: proposta.produto,
                quantidade: proposta.quantidade,
                unidade: proposta.unidade || '',
                valor: proposta.valor
            };
            this.fecharModalPropostas();
        },

        async enviarMensagem() {
            const conteudo = this.mensagemNova.trim();

            if (
                (!conteudo && !this.fotoSelecionada) ||
                !this.conversaSelecionada ||
                this.enviandoMensagem
            ) return;

            this.enviandoMensagem = true;
            this.erroEnvio = '';

            try {
                let resposta;

                if (this.fotoSelecionada) {
                    const formData = new FormData();
                    formData.append('conteudo', conteudo);
                    formData.append('imagem', this.fotoSelecionada);

                    if (this.assuntoSelecionadoId) {
                        formData.append('assunto_chat_id', this.assuntoSelecionadoId);
                    }
                    if (this.propostaCitada) {
                        formData.append('proposta_id', this.propostaCitada.id);
                    }

                    resposta = await fetch(
                        `/chat/${this.conversaSelecionada.chat_id}/mensagens`,
                        {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        }
                    );
                } else {
                    resposta = await fetch(
                        `/chat/${this.conversaSelecionada.chat_id}/mensagens`,
                        {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                conteudo,
                                assunto_chat_id: this.assuntoSelecionadoId || null,
                                proposta_id: this.propostaCitada ? this.propostaCitada.id : null
                            })
                        }
                    );
                }

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível enviar a mensagem.'
                    );
                }

                this.adicionarMensagem(dados.mensagem);

                if (this.conversaSelecionada) {
                    this.conversaSelecionada.ultima_mensagem_data =
                        dados.mensagem?.created_at || new Date().toISOString();
                }

                this.mensagemNova = '';
                this.propostaCitada = null;
                this.limparFoto();
                this.menuOpcoesAberto = false;

                this.marcadorNovasMensagens = { id: null, quantidade: 0 };

                this.$nextTick(() => this.rolarHistorico());

            } catch (erro) {
                this.erroEnvio = erro.message;
            } finally {
                this.enviandoMensagem = false;
            }
        },

        voltarLista() {
            this.requisicaoMensagens++;
            this.redistribuirPendentes();

            this.conversaSelecionada = null;
            this.contextoSelecionado = '';
            this.assuntoSelecionadoId = '';
            this.mensagens = [];
            this.mensagemNova = '';
            this.limparFoto();
            this.menuOpcoesAberto = false;
            this.erroMensagens = '';
            this.erroEnvio = '';
            this.carregandoMensagens = false;
        },

        rolarHistorico(revelar = false) {
            const lista = this.$refs.listaMensagens;

            if (!lista) return;

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    lista.scrollTop = lista.scrollHeight;

                    if (revelar) {
                        lista.style.visibility = 'visible';
                    }
                });
            });
        },

        formatarDataHora(data) {
            if (!data) return '';

            const dataMensagem = new Date(data);

            if (isNaN(dataMensagem.getTime())) return '';

            return dataMensagem.toLocaleString('pt-BR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace(',', ' às');
        },

        formatarHoraLista(data) {
            if (!data) return '';

            const dataMensagem = new Date(data);

            if (isNaN(dataMensagem.getTime())) return '';

            return dataMensagem.toLocaleTimeString('pt-BR', {
                hour: '2-digit',
                minute: '2-digit'
            });
        },

        participanteEstaOnline(conversa) {
            const ts = conversa?.participante_online_em || conversa?.ultima_mensagem_data;
            if (!ts) return false;
            const diffMs = Date.now() - new Date(ts).getTime();
            return !Number.isNaN(diffMs) && diffMs >= 0 && diffMs <= 60000;
        },

        contatoEstaOnline(chatId) {
            const conv = this.conversas.find(item => Number(item.chat_id) === Number(chatId));
            return this.participanteEstaOnline(conv);
        },

        async enviarPingPresenca() {
            try {
                await fetch('/chat/presenca', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
            } catch (e) {}
        },

        iniciarMonitoramentoPresenca() {
            clearInterval(this.timerPresenca);
            this.enviarPingPresenca();

            this.timerPresenca = setInterval(async () => {
                await this.enviarPingPresenca();
                await this.carregarContadores();
            }, 15000);
        }
    }
};

window.notificarEstadoConversaMobile = function (aberta) {
    if (aberta) {
        window.dispatchEvent(new CustomEvent('conversa-selecionada', {
            detail: { aberta: true }
        }));
    } else {
        window.dispatchEvent(new CustomEvent('conversa-fechada'));
    }
};
</script>
@endpush