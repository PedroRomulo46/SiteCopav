@extends('layouts.layout')

@section('chat_layout', true)

@section('conteudo')
@php
    $usuario = auth()->user();

    $participante = (int) $chat->cliente_id === (int) $usuario->id
        ? ($chat->fornecedor?->usuario?->nome ?? $chat->fornecedor?->nome ?? 'Fornecedor')
        : ($chat->cliente?->nome ?? 'Cliente');

    $tipoParticipante = (int) $chat->cliente_id === (int) $usuario->id
        ? 'Fornecedor'
        : 'Cliente';

    $inicialParticipante = mb_strtoupper(
        mb_substr(trim($participante), 0, 1)
    );

    $assuntoSolicitado = request('assunto_chat_id')
        ?? session('assunto_chat_id');

    $mostrarConversaMobile = request()->boolean('mostrar_conversa')
        || request()->filled('mencionar_proposta');

    $assuntoSelecionadoId = $assuntoSolicitado
        && $assuntos->contains('id', (int) $assuntoSolicitado)
            ? (int) $assuntoSolicitado
            : null;

    $mensagensGeraisStatus = $chat->mensagens_gerais_status ?? 'inativo';
    $souSolicitanteMensagensGerais = (int) $chat->mensagens_gerais_solicitado_por === (int) $usuario->id;
    $podeAprovarMensagensGerais = $mensagensGeraisStatus === 'solicitado'
        && !$souSolicitanteMensagensGerais
        && (
            (int) $chat->cliente_id === (int) $usuario->id
            || ($usuario->fornecedor && (int) $chat->fornecedor_id === (int) $usuario->fornecedor->id)
        );
    $mensagensGeraisBloqueadasInicial = !$assuntoSelecionadoId && $mensagensGeraisStatus !== 'ativo';

    $mensagensIniciais = $mensagensGeraisBloqueadasInicial
        ? collect()
        : $chat->mensagens()
            ->with(['usuario', 'proposta.negociacao.oferta.produto'])
            ->when(
                $assuntoSelecionadoId,
                fn ($query) => $query->where('assunto_chat_id', $assuntoSelecionadoId),
                fn ($query) => $query->whereNull('assunto_chat_id')
            )
            ->latest()
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

    $assuntoInicial = $assuntos->firstWhere('id', $assuntoSelecionadoId);

    $produtosIniciais = $assuntoInicial
        ? $assuntoInicial->negociacoes
            ->map(fn ($negociacao) => $negociacao->oferta?->produto)
            ->filter()
            ->unique('id')
            ->values()
        : collect();

    $negociacoesAssuntoAtual = $assuntoInicial
        ? $assuntoInicial->negociacoes->pluck('id')->map(fn ($id) => (int) $id)->values()
        : collect();

    $fornecedorUsuarioId = $usuario->fornecedor?->id;

    $todasPropostasAceitas = $assuntos
        ->flatMap(function ($assunto) use ($negociacoesAssuntoAtual, $usuario, $fornecedorUsuarioId) {
            return $assunto->negociacoes
                ->filter(function ($negociacao) use ($usuario, $fornecedorUsuarioId) {
                    $isCliente = (int) $negociacao->cliente_id === (int) $usuario->id;
                    $isFornecedor = $fornecedorUsuarioId
                        && (int) ($negociacao->oferta?->fornecedor_id ?? 0) === (int) $fornecedorUsuarioId;

                    return $isCliente || $isFornecedor;
                })
                ->flatMap(function ($negociacao) use ($assunto, $negociacoesAssuntoAtual) {
                    $produtoNome = $negociacao->oferta?->produto?->nome ?? 'Proposta';
                    $unidade = $negociacao->oferta?->unidade ?? '';
                    $doAssuntoAtual = $negociacoesAssuntoAtual->contains((int) $negociacao->id);

                    return $negociacao->propostas
                        ->where('status', 'aceita')
                        ->map(fn ($proposta) => [
                            'id' => (int) $proposta->id,
                            'negociacao_id' => (int) $negociacao->id,
                            'assunto_chat_id' => (int) $assunto->id,
                            'assunto_titulo' => $assunto->titulo,
                            'produto' => $produtoNome,
                            'quantidade' => (float) $proposta->quantidade,
                            'unidade' => $unidade,
                            'valor' => (float) $proposta->valor,
                            'status' => $proposta->status,
                            'do_assunto_atual' => $doAssuntoAtual,
                        ]);
                });
        })
        ->unique('id')
        ->values();

    $propostaInicialCitada = null;
    if (request()->filled('mencionar_proposta')) {
        $mencionarId = (int) request()->query('mencionar_proposta');
        $encontrada = $todasPropostasAceitas->firstWhere('id', $mencionarId);
        if ($encontrada) {
            $propostaInicialCitada = $encontrada;
            if (! $assuntoSelecionadoId && ! empty($encontrada['assunto_chat_id'])) {
                $assuntoSelecionadoId = (int) $encontrada['assunto_chat_id'];
                $assuntoInicial = $assuntos->firstWhere('id', $assuntoSelecionadoId);
            }
        }
    }

    $mensagensGeraisStatus = $chat->mensagens_gerais_status ?? 'inativo';
    $souSolicitanteMensagensGerais = (int) $chat->mensagens_gerais_solicitado_por === (int) $usuario->id;
    $podeAprovarMensagensGerais = $mensagensGeraisStatus === 'solicitado'
        && !$souSolicitanteMensagensGerais
        && (
            (int) $chat->cliente_id === (int) $usuario->id
            || ($usuario->fornecedor && (int) $chat->fornecedor_id === (int) $usuario->fornecedor->id)
        );
    $mensagensGeraisBloqueadasInicial = !$assuntoSelecionadoId && $mensagensGeraisStatus !== 'ativo';
@endphp

<div class="flex h-full min-h-0 w-full flex-col overflow-hidden">

    <div class="flex min-h-0 flex-1 overflow-hidden border-y border-gray-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">

        {{-- PAINEL ESQUERDO --}}
        <aside
            id="painel-assuntos"
            class="{{ $mostrarConversaMobile ? 'hidden' : 'flex' }} min-h-0 w-full shrink-0 flex-col overflow-hidden border-r border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900 md:flex md:w-[340px] lg:w-[390px]"
        >
            {{-- CABEÇALHO DA LISTA --}}
            <div class="shrink-0 border-b border-gray-200 bg-white px-4 py-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <a
                        href="{{ route('chat') }}"
                        class="inline-flex items-center gap-2 text-sm text-gray-500 transition hover:text-[#236350] dark:text-slate-400 dark:hover:text-emerald-400"
                    >
                        <span class="material-symbols-outlined text-lg">arrow_back</span>
                        <span>Voltar às conversas</span>
                    </a>

                    <a
                        href="{{ route('home') }}"
                        data-sair-chat-suspenso
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
                        title="Voltar para a home"
                    >
                        <span class="material-symbols-outlined text-base leading-none">home</span>
                    </a>
                </div>

                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] font-semibold text-[#1B4D3E] dark:bg-emerald-950/80 dark:text-emerald-300">
                        {{ $inicialParticipante }}
                    </div>

                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold text-gray-900 dark:text-slate-100">
                            {{ $participante }}
                        </h1>

                        <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">
                            {{ $tipoParticipante }} · Conversa privada
                        </p>
                    </div>
                </div>
            </div>

            {{-- LISTA DE ASSUNTOS --}}
            <div class="min-h-0 flex-1 overflow-y-auto p-3">
                <p class="mb-3 px-2 text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">
                    Histórico
                </p>

                {{-- MENSAGENS GERAIS --}}
                <button
                    type="button"
                    data-selecionar-assunto=""
                    data-titulo="Mensagens gerais"
                    data-produto=""
                    class="item-assunto mb-2 flex w-full items-center gap-3 rounded-xl border p-3 text-left transition
                    {{ !$assuntoSelecionadoId
                        ? 'border-[#236350]/30 bg-[#EAF2ED] dark:border-emerald-600/50 dark:bg-emerald-950/60'
                        : 'border-transparent bg-white hover:border-gray-200 hover:bg-gray-50 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/70' }}"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                        {{ !$assuntoSelecionadoId
                            ? 'bg-[#236350] text-white dark:bg-emerald-700'
                            : 'bg-gray-100 text-gray-500 dark:bg-slate-800 dark:text-slate-400' }}">
                        <span class="material-symbols-outlined text-xl">chat</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-slate-100">
                            Mensagens gerais
                        </p>
                    </div>

                    <span class="material-symbols-outlined text-lg text-gray-400 dark:text-slate-500">
                        chevron_right
                    </span>
                </button>

                {{-- ASSUNTOS DAS NEGOCIAÇÕES --}}
                @forelse ($assuntos as $assunto)
                    @php
                        $selecionado = $assuntoSelecionadoId === (int) $assunto->id;

                        $produtos = $assunto->negociacoes
                            ->map(fn ($negociacao) => $negociacao->oferta?->produto)
                            ->filter()
                            ->unique('id')
                            ->values();

                        $produtoPrincipal = $produtos->first();

                        $rawImagem = trim((string) ($produtoPrincipal?->imagem ?? ''));
                        $caminhoSemBarra = ltrim($rawImagem, '/');

                        if ($rawImagem === '') {
                            $urlImagemProduto = null;
                        } elseif (\Illuminate\Support\Str::startsWith($rawImagem, ['http://', 'https://'])) {
                            $urlImagemProduto = $rawImagem;
                        } elseif (\Illuminate\Support\Str::startsWith($caminhoSemBarra, 'assets/')) {
                            $urlImagemProduto = asset($caminhoSemBarra);
                        } elseif (\Illuminate\Support\Str::startsWith($caminhoSemBarra, 'storage/')) {
                            $urlImagemProduto = asset($caminhoSemBarra);
                        } else {
                            $urlImagemProduto = asset('storage/' . $caminhoSemBarra);
                        }
                    @endphp

                    <button
                        type="button"
                        data-selecionar-assunto="{{ $assunto->id }}"
                        data-titulo="{{ $assunto->titulo }}"
                        data-produto="{{ $produtoPrincipal?->nome ?? '' }}"
                        class="item-assunto mb-2 flex w-full items-center gap-3 rounded-xl border p-3 text-left transition
                        {{ $selecionado
                            ? 'border-[#236350]/30 bg-[#EAF2ED] dark:border-emerald-600/50 dark:bg-emerald-950/60'
                            : 'border-transparent bg-white hover:border-gray-200 hover:bg-gray-50 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/70' }}"
                    >
                        @if ($urlImagemProduto)
                            <img
                                src="{{ $urlImagemProduto }}"
                                alt="{{ $produtoPrincipal->nome }}"
                                class="h-12 w-12 shrink-0 rounded-xl border border-gray-200 bg-white object-cover dark:border-slate-700 dark:bg-slate-800"
                                loading="lazy"
                                onerror="this.remove();"
                            >
                        @else
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-400 dark:bg-slate-800 dark:text-slate-500">
                                <span class="material-symbols-outlined text-2xl">inventory_2</span>
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-800 dark:text-slate-100">
                                {{ $produtoPrincipal?->nome ?? $assunto->titulo }}
                            </p>

                            <p class="mt-1 truncate text-xs text-gray-500 dark:text-slate-400">
                                {{ $assunto->titulo }}
                            </p>

                            <p class="mt-1 text-[11px] font-medium text-[#236350] dark:text-emerald-400">
                                {{ $assunto->negociacoes->count() }}
                                {{ $assunto->negociacoes->count() === 1 ? 'negociação' : 'negociações' }}
                                ·
                                {{ $produtos->count() }}
                                {{ $produtos->count() === 1 ? 'produto' : 'produtos' }}
                            </p>
                        </div>

                        <span class="material-symbols-outlined shrink-0 text-lg text-gray-400 dark:text-slate-500">
                            chevron_right
                        </span>
                    </button>
                @empty
                    <div class="px-4 py-10 text-center">
                        <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-slate-600">
                            forum
                        </span>
                        <p class="mt-2 text-sm text-gray-500 dark:text-slate-400">
                            Nenhum assunto de negociação disponível.
                        </p>
                    </div>
                @endforelse
            </div>
        </aside>

        {{-- PAINEL DIREITO --}}
        <main
            id="painel-conversa"
            class="{{ $mostrarConversaMobile ? 'flex' : 'hidden' }} relative min-h-0 min-w-0 flex-1 flex-col overflow-hidden md:flex"
        >
            {{-- CABEÇALHO DO CHAT --}}
            <header class="flex min-h-[72px] shrink-0 items-center gap-3 border-b border-gray-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900 sm:px-6">
                <button
                    id="voltar-lista-assuntos"
                    type="button"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-[#236350] dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400 md:hidden"
                    title="Voltar"
                    aria-label="Voltar"
                >
                    <span class="material-symbols-outlined text-[23px]">arrow_back</span>
                </button>

                <div class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] font-semibold text-[#1B4D3E] dark:bg-emerald-950/80 dark:text-emerald-300">
                    {{ $inicialParticipante }}
                    <span
                        id="ponto-presenca-chat"
                        title="Offline"
                        class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-gray-300 dark:border-slate-900 dark:bg-slate-600"
                    ></span>
                </div>

                <div class="min-w-0 flex-1">
                    <h2 id="titulo-assunto" class="truncate text-sm font-semibold text-gray-900 dark:text-slate-100">
                        {{ $assuntoInicial?->titulo ?? 'Mensagens gerais' }}
                    </h2>

                    <p id="descricao-assunto" class="mt-0.5 truncate text-xs text-gray-500 dark:text-slate-400">
                        @if ($produtosIniciais->isNotEmpty())
                            {{ $produtosIniciais->first()->nome }} ·
                        @endif
                        Conversa com {{ $participante }}
                    </p>
                </div>
            </header>

            <div
                id="bloqueio-mensagens-gerais"
                class="{{ $mensagensGeraisBloqueadasInicial ? 'flex' : 'hidden' }} min-h-0 flex-1 flex-col items-center justify-center bg-[#F5F5F0] px-6 py-10 text-center dark:bg-slate-950/80"
            >
                <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/80 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-2xl">lock</span>
                    </div>

                    <h3 class="mt-4 text-base font-bold text-gray-900 dark:text-slate-100">
                        Mensagens gerais
                    </h3>

                    <p
                        id="msg-gerais-inativo"
                        style="{{ $mensagensGeraisStatus === 'inativo' ? '' : 'display: none;' }}"
                        class="mt-2 text-sm text-gray-500 dark:text-slate-400"
                    >
                        As mensagens gerais desta conversa precisam ser solicitadas e aprovadas pelo outro participante antes de serem liberadas.
                    </p>

                    <p
                        id="msg-gerais-solicitante"
                        style="{{ ($mensagensGeraisStatus === 'solicitado' && $souSolicitanteMensagensGerais) ? '' : 'display: none;' }}"
                        class="mt-2 text-sm text-amber-700 dark:text-amber-300"
                    >
                        Você já solicitou a liberação das mensagens gerais. Aguarde a aprovação de {{ $participante }}.
                    </p>

                    <p
                        id="msg-gerais-aprovar"
                        style="{{ ($mensagensGeraisStatus === 'solicitado' && $podeAprovarMensagensGerais) ? '' : 'display: none;' }}"
                        class="mt-2 text-sm text-gray-600 dark:text-slate-300"
                    >
                        {{ $participante }} solicitou liberar as mensagens gerais desta conversa.
                    </p>

                    <p id="erro-mensagens-gerais" class="mt-2 text-xs font-medium text-red-600 dark:text-red-400"></p>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                        <button
                            id="btn-solicitar-mensagens-gerais"
                            type="button"
                            style="{{ $mensagensGeraisStatus === 'inativo' ? '' : 'display: none;' }}"
                            class="btn-copav rounded-xl px-4 py-2.5 text-xs font-semibold transition cursor-pointer"
                        >
                            Solicitar chat geral
                        </button>

                        <button
                            id="btn-aprovar-mensagens-gerais"
                            type="button"
                            style="{{ ($mensagensGeraisStatus === 'solicitado' && $podeAprovarMensagensGerais) ? '' : 'display: none;' }}"
                            class="btn-copav rounded-xl px-4 py-2.5 text-xs font-semibold transition cursor-pointer"
                        >
                            Aprovar solicitação
                        </button>
                    </div>
                </div>
            </div>

            {{-- HISTÓRICO DE MENSAGENS --}}
            <div
                id="lista-mensagens"
                data-chat-id="{{ $chat->id }}"
                data-assunto-id="{{ $assuntoSelecionadoId ?? '' }}"
                class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain bg-[#F5F5F0] px-4 py-5 dark:bg-slate-950/80 sm:px-6"
                style="visibility: hidden;"
            >
                @forelse ($mensagensIniciais as $mensagem)
                    @php
                        $minhaMensagem = (int) $mensagem->usuario_id === (int) $usuario->id;
                        $prop = $mensagem->proposta;
                        $prodNome = $prop?->negociacao?->oferta?->produto?->nome ?? 'Proposta';
                        $unidProp = $prop?->negociacao?->oferta?->unidade ?? '';
                    @endphp

                    <div
                        class="flex {{ $minhaMensagem ? 'justify-end' : 'justify-start' }}"
                        data-message-id="{{ $mensagem->id }}"
                    >
                        <div class="max-w-[88%] rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%]
                            {{ $minhaMensagem
                                ? 'rounded-br-md bg-[#D9F2DF] text-gray-800 dark:bg-emerald-900/75 dark:text-emerald-50'
                                : 'rounded-bl-sm bg-white text-gray-800 dark:bg-slate-800 dark:text-slate-100' }}">

                            @if ($prop)
                                @php
                                    $urlNegociacaoDestaque = $prop->negociacao_id
                                        ? route('negociacoes.show', $prop->negociacao_id) . '?destaque_proposta=' . $prop->id . '#card-proposta-' . $prop->id
                                        : '#';
                                @endphp
                                <a
                                    href="{{ $urlNegociacaoDestaque }}"
                                    class="mb-2 block rounded-lg border-l-4 border-[#236350] bg-black/5 px-3 py-2 text-xs transition hover:bg-black/10 dark:border-emerald-400 dark:bg-white/5 dark:hover:bg-white/10"
                                    title="Ver proposta na negociação"
                                >
                                    <p class="font-bold text-[#1B4D3E] dark:text-emerald-300">
                                        Proposta aceita #{{ $prop->id }} · {{ $prodNome }}
                                    </p>
                                    <p class="mt-0.5 text-gray-600 dark:text-slate-300">
                                        Qtd: {{ number_format((float) $prop->quantidade, 2, ',', '.') }} {{ $unidProp }} · R$ {{ number_format((float) $prop->valor, 2, ',', '.') }}
                                    </p>
                                </a>
                            @endif

                            @if ($mensagem->imagem)
                                @php
                                    $imgMsg = ltrim((string) $mensagem->imagem, '/');
                                    if (\Illuminate\Support\Str::startsWith($imgMsg, 'storage/')) {
                                        $imgMsg = \Illuminate\Support\Str::after($imgMsg, 'storage/');
                                    }
                                @endphp
                                <img
                                    src="{{ asset('storage/' . $imgMsg) }}"
                                    alt="Foto enviada"
                                    class="mb-2 max-h-64 max-w-full rounded-xl object-cover"
                                    loading="lazy"
                                    onerror="this.remove();"
                                >
                            @endif

                            @if (filled(trim((string) $mensagem->conteudo)))
                                <p class="whitespace-pre-wrap break-words text-sm leading-relaxed">{{ trim($mensagem->conteudo) }}</p>
                            @endif

                            <p class="mt-2 text-right text-[11px]
                                {{ $minhaMensagem ? 'text-gray-500 dark:text-emerald-200/70' : 'text-gray-400 dark:text-slate-400' }}">
                                {{ $mensagem->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div id="mensagens-vazias" class="flex h-full min-h-[220px] flex-col items-center justify-center text-center">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/80 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-3xl">chat_bubble_outline</span>
                        </div>

                        <h3 class="mt-4 font-semibold text-gray-800 dark:text-slate-100">
                            Nenhuma mensagem por aqui
                        </h3>

                        <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                            Envie uma mensagem para iniciar esta conversa.
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- PRÉVIA DA PROPOSTA CITADA --}}
            <div
                id="previa-proposta-citada"
                class="hidden shrink-0 items-center justify-between gap-3 border-t border-[#236350]/20 bg-[#E5EFEA]/70 px-4 py-2 text-xs text-gray-800 dark:border-emerald-800/50 dark:bg-emerald-950/50 dark:text-slate-100"
            >
                <div class="min-w-0 flex-1 border-l-4 border-[#236350] pl-2.5 dark:border-emerald-400">
                    <p id="previa-proposta-titulo" class="truncate font-bold text-[#1B4D3E] dark:text-emerald-300"></p>
                    <p id="previa-proposta-detalhes" class="truncate text-gray-600 dark:text-slate-300"></p>
                </div>
                <button
                    id="btn-cancelar-citacao"
                    type="button"
                    aria-label="Cancelar menção de proposta"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-gray-600 transition hover:bg-black/10 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-slate-100"
                >
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>

            {{-- PRÉVIA DA FOTO SELECIONADA --}}
            <div
                id="previa-foto-selecionada"
                class="hidden shrink-0 items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-4 py-2 text-xs text-gray-800 dark:border-slate-800 dark:bg-slate-800/80 dark:text-slate-100"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <img id="previa-foto-img" src="" alt="Prévia da foto" class="h-12 w-12 rounded-lg border border-gray-200 object-cover dark:border-slate-700">
                    <span id="previa-foto-nome" class="truncate font-medium text-gray-700 dark:text-slate-200"></span>
                </div>
                <button
                    id="btn-cancelar-foto"
                    type="button"
                    aria-label="Remover foto"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-gray-600 transition hover:bg-black/10 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-slate-100"
                >
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>

            {{-- FORMULÁRIO DE ENVIO --}}
            <form id="form-mensagem"
                class="relative shrink-0 border-t border-gray-200 bg-white px-3 py-3 dark:border-slate-800 dark:bg-slate-900 sm:px-5">

                @csrf

                <input type="file" id="input-foto-camera" accept="image/*" capture="environment" class="hidden">
                <input type="file" id="input-foto-galeria" accept="image/*" class="hidden">

                {{-- MENU DE OPÇÕES (+) --}}
                <div
                    id="menu-opcoes-chat"
                    class="absolute bottom-20 left-3 z-30 hidden w-64 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800 sm:left-5"
                >
                    <div class="py-1.5">
                        <button
                            id="btn-tirar-foto"
                            type="button"
                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-lg">photo_camera</span>
                            </span>
                            <span>Tirar foto</span>
                        </button>

                        <button
                            id="btn-selecionar-foto"
                            type="button"
                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-lg">photo_library</span>
                            </span>
                            <span>Selecionar foto</span>
                        </button>

                        <button
                            id="btn-abrir-modal-propostas"
                            type="button"
                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-700/70"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-lg">format_quote</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-gray-800 dark:text-slate-100">Mencionar proposta aceita</p>
                                <p class="text-[11px] text-gray-400 dark:text-slate-400">
                                    {{ $todasPropostasAceitas->count() }} aceita(s) na conversa
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                <div class="flex items-end gap-2 sm:gap-3">
                    <button
                        id="btn-menu-opcoes"
                        type="button"
                        aria-label="Mais opções"
                        title="Mais opções"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gray-200 bg-gray-50 text-gray-600 transition hover:border-[#236350] hover:bg-[#E5EFEA]/60 hover:text-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:bg-slate-700 dark:hover:text-emerald-300"
                    >
                        <span id="icone-menu-opcoes" class="material-symbols-outlined text-xl transition-transform">add</span>
                    </button>

                    <textarea
                        id="conteudo-mensagem"
                        name="conteudo"
                        rows="1"
                        maxlength="5000"
                        placeholder="Digite sua mensagem..."
                        class="h-11 min-h-11 flex-1 resize-none sem-scrollbar overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 caret-[#1B4D3E] outline-none transition focus:border-[#236350] focus:ring-1 focus:ring-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:caret-emerald-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                    ></textarea>

                    {{-- BOTÃO E ATALHO --}}
                    <div class="flex shrink-0 flex-col items-center gap-1">
                        <span class="hidden text-[11px] text-gray-400 dark:text-slate-500 sm:block">
                            Ctrl + Enter
                        </span>

                        <button
                            type="submit"
                            disabled
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#236350] text-white transition hover:bg-[#1B4D3E] disabled:cursor-not-allowed disabled:opacity-40 dark:bg-emerald-700 dark:hover:bg-emerald-600"
                            aria-label="Enviar mensagem"
                            title="Enviar mensagem"
                        >
                            <span id="icone-enviar" class="material-symbols-outlined text-xl">send</span>
                            <span id="icone-carregando" style="display: none;" class="material-symbols-outlined animate-spin text-xl">progress_activity</span>
                        </button>
                    </div>
                </div>
            </form>

            {{-- POP-UP DE PROPOSTAS ACEITAS --}}
            <div
                id="modal-propostas-aceitas"
                class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4 dark:bg-black/60"
            >
                <div class="flex max-h-[82vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-slate-100">Mencionar proposta aceita</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Propostas aceitas entre você e {{ $participante }}</p>
                        </div>
                        <button
                            id="btn-fechar-modal-propostas"
                            type="button"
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
                                id="busca-propostas-aceitas"
                                type="search"
                                placeholder="Buscar por produto, proposta ou negociação..."
                                class="w-full rounded-xl border border-gray-200 bg-white py-2 pl-10 pr-3 text-sm text-gray-800 outline-none focus:border-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-emerald-500"
                            >
                        </div>
                    </div>

                    <div id="lista-propostas-modal" class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                        <div id="secao-propostas-destaque" class="hidden space-y-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#236350] dark:text-emerald-400">
                                Deste assunto / oferta
                            </p>
                            <div id="container-propostas-destaque" class="space-y-2"></div>
                        </div>

                        <div id="secao-propostas-outras" class="space-y-2">
                            <p id="titulo-secao-outras" class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500">
                                Outras propostas aceitas
                            </p>
                            <div id="container-propostas-outras" class="space-y-2"></div>
                        </div>

                        <div id="estado-vazio-propostas" class="hidden py-8 text-center">
                            <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-slate-600">receipt_long</span>
                            <p class="mt-2 text-sm font-medium text-gray-600 dark:text-slate-300">Nenhuma proposta aceita encontrada</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('form-mensagem');
    const campo = document.getElementById('conteudo-mensagem');
    const lista = document.getElementById('lista-mensagens');

    if (!formulario || !campo || !lista) return;

    const painelAssuntos = document.getElementById('painel-assuntos');
    const painelConversa = document.getElementById('painel-conversa');
    const botaoVoltar = document.getElementById('voltar-lista-assuntos');

    botaoVoltar?.addEventListener('click', () => {
        painelConversa?.classList.add('hidden');
        painelConversa?.classList.remove('flex');

        painelAssuntos?.classList.remove('hidden');
        painelAssuntos?.classList.add('flex');
    });

    document.querySelectorAll('[data-selecionar-assunto]').forEach(item => {
        item.addEventListener('click', () => {
            const assuntoId = item.dataset.selecionarAssunto;
            const url = new URL(window.location.href);

            if (assuntoId) {
                url.searchParams.set('assunto_chat_id', assuntoId);
            } else {
                url.searchParams.delete('assunto_chat_id');
            }

            url.searchParams.set('mostrar_conversa', '1');
            window.location.assign(url.toString());
        });
    });

    const botao = formulario.querySelector('button[type="submit"]');
    const iconeEnviar = document.getElementById('icone-enviar');
    const iconeCarregando = document.getElementById('icone-carregando');

    const previaFoto = document.getElementById('previa-foto-selecionada');
    const previaFotoImg = document.getElementById('previa-foto-img');
    const previaFotoNome = document.getElementById('previa-foto-nome');
    const btnCancelarFoto = document.getElementById('btn-cancelar-foto');

    let fotoSelecionada = null;
    let fotoPreviewUrl = null;
    let propostaCitada = null;

    function atualizarBotaoEnvio() {
        botao.disabled = !campo.value.trim() && !fotoSelecionada && !propostaCitada;
    }

    function alterarEstadoEnvio(enviando) {
        botao.disabled = enviando || (!campo.value.trim() && !fotoSelecionada && !propostaCitada);
        if (iconeEnviar) iconeEnviar.style.display = enviando ? 'none' : '';
        if (iconeCarregando) iconeCarregando.style.display = enviando ? '' : 'none';
    }

    function definirFotoSelecionada(arquivo) {
        if (!arquivo) return;
        if (fotoPreviewUrl) URL.revokeObjectURL(fotoPreviewUrl);

        fotoSelecionada = arquivo;
        fotoPreviewUrl = URL.createObjectURL(arquivo);

        if (previaFotoImg) previaFotoImg.src = fotoPreviewUrl;
        if (previaFotoNome) previaFotoNome.textContent = arquivo.name;
        if (previaFoto) {
            previaFoto.classList.remove('hidden');
            previaFoto.classList.add('flex');
        }
        atualizarBotaoEnvio();
    }

    function limparFotoSelecionada() {
        if (fotoPreviewUrl) {
            URL.revokeObjectURL(fotoPreviewUrl);
            fotoPreviewUrl = null;
        }
        fotoSelecionada = null;
        if (inputCamera) inputCamera.value = '';
        if (inputGaleria) inputGaleria.value = '';
        if (previaFoto) {
            previaFoto.classList.add('hidden');
            previaFoto.classList.remove('flex');
        }
        atualizarBotaoEnvio();
    }

    btnCancelarFoto?.addEventListener('click', limparFotoSelecionada);

    campo.addEventListener('input', atualizarBotaoEnvio);
    atualizarBotaoEnvio();

    const chatId = Number(lista.dataset.chatId);
    const usuarioId = {{ (int) auth()->id() }};
    const urlEnvio = @json(route('chat.mensagens.store', $chat));
    const urlSolicitarGeral = @json(route('chat.mensagens-gerais.solicitar', $chat));
    const urlAprovarGeral = @json(route('chat.mensagens-gerais.aprovar', $chat));
    const token = formulario.querySelector('input[name="_token"]').value;
    let assuntoAtual = lista.dataset.assuntoId || '';

    // --- SOLICITAÇÃO / APROVAÇÃO DE MENSAGENS GERAIS ---
    let mensagensGeraisStatus = @json($mensagensGeraisStatus ?? ($chat->mensagens_gerais_status ?? 'inativo'));
    let mensagensGeraisSouSolicitante = @json($souSolicitanteMensagensGerais ?? ((int) $chat->mensagens_gerais_solicitado_por === (int) auth()->id()));
    let mensagensGeraisPodeAprovar = @json($podeAprovarMensagensGerais ?? false);
    let processandoMensagensGerais = false;

    const bloqueioGerais = document.getElementById('bloqueio-mensagens-gerais');
    const msgGeraisInativo = document.getElementById('msg-gerais-inativo');
    const msgGeraisSolicitante = document.getElementById('msg-gerais-solicitante');
    const msgGeraisAprovar = document.getElementById('msg-gerais-aprovar');
    const btnSolicitarGeral = document.getElementById('btn-solicitar-mensagens-gerais');
    const btnAprovarGeral = document.getElementById('btn-aprovar-mensagens-gerais');
    const erroGeraisEl = document.getElementById('erro-mensagens-gerais');

    function mensagensGeraisBloqueadas() {
        return !assuntoAtual && mensagensGeraisStatus !== 'ativo';
    }

    function setVisivel(el, visivel) {
        if (!el) return;
        el.style.display = visivel ? '' : 'none';
    }

    function renderizarEstadoMensagensGerais() {
        const bloqueado = mensagensGeraisBloqueadas();

        if (bloqueioGerais) {
            bloqueioGerais.style.display = bloqueado ? 'flex' : 'none';
        }

        setVisivel(lista, !bloqueado);
        setVisivel(formulario, !bloqueado);

        setVisivel(msgGeraisInativo, mensagensGeraisStatus === 'inativo');
        setVisivel(msgGeraisSolicitante, mensagensGeraisStatus === 'solicitado' && mensagensGeraisSouSolicitante);
        setVisivel(msgGeraisAprovar, mensagensGeraisStatus === 'solicitado' && mensagensGeraisPodeAprovar);

        setVisivel(btnSolicitarGeral, mensagensGeraisStatus === 'inativo');
        setVisivel(btnAprovarGeral, mensagensGeraisStatus === 'solicitado' && mensagensGeraisPodeAprovar);

        if (btnSolicitarGeral) btnSolicitarGeral.disabled = processandoMensagensGerais;
        if (btnAprovarGeral) btnAprovarGeral.disabled = processandoMensagensGerais;

        if (!bloqueado) {
            rolarParaBaixo(true);
        } else if (lista) {
            lista.style.visibility = 'visible';
        }
    }

    async function recarregarMensagensGeraisLiberadas() {
        if (assuntoAtual || mensagensGeraisStatus !== 'ativo') return;

        try {
            const resp = await fetch(`/chat/${chatId}/mensagens`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!resp.ok) return;
            const dados = await resp.json();
            (dados.mensagens || []).forEach(m => adicionarMensagem(m));
            rolarParaBaixo(true);
        } catch (e) {}
    }

    async function executarAcaoMensagensGerais(url, mensagemPadraoErro) {
        if (processandoMensagensGerais) return;
        processandoMensagensGerais = true;
        if (erroGeraisEl) erroGeraisEl.textContent = '';
        renderizarEstadoMensagensGerais();

        try {
            const resp = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const dados = await resp.json();
            if (!resp.ok || dados.success === false) {
                throw new Error(dados.message || mensagemPadraoErro);
            }

            mensagensGeraisStatus = dados.status || mensagensGeraisStatus;
            mensagensGeraisSouSolicitante = Number(dados.solicitado_por) === usuarioId;
            mensagensGeraisPodeAprovar = mensagensGeraisStatus === 'solicitado' && !mensagensGeraisSouSolicitante;

            renderizarEstadoMensagensGerais();

            if (mensagensGeraisStatus === 'ativo') {
                await recarregarMensagensGeraisLiberadas();
            }
        } catch (erro) {
            if (erroGeraisEl) {
                erroGeraisEl.textContent = erro.message || mensagemPadraoErro;
            }
        } finally {
            processandoMensagensGerais = false;
            renderizarEstadoMensagensGerais();
        }
    }

    btnSolicitarGeral?.addEventListener('click', () => {
        executarAcaoMensagensGerais(
            urlSolicitarGeral,
            'Não foi possível solicitar a liberação das mensagens gerais.'
        );
    });

    btnAprovarGeral?.addEventListener('click', () => {
        executarAcaoMensagensGerais(
            urlAprovarGeral,
            'Não foi possível aprovar a solicitação das mensagens gerais.'
        );
    });

    // --- MENU (+) E FOTOS ---
    const btnMenuOpcoes = document.getElementById('btn-menu-opcoes');
    const iconeMenuOpcoes = document.getElementById('icone-menu-opcoes');
    const menuOpcoes = document.getElementById('menu-opcoes-chat');
    const btnTirarFoto = document.getElementById('btn-tirar-foto');
    const btnSelecionarFoto = document.getElementById('btn-selecionar-foto');
    const inputCamera = document.getElementById('input-foto-camera');
    const inputGaleria = document.getElementById('input-foto-galeria');

    function fecharMenuOpcoes() {
        menuOpcoes?.classList.add('hidden');
        iconeMenuOpcoes?.classList.remove('rotate-45', 'text-[#236350]');
    }

    btnMenuOpcoes?.addEventListener('click', (e) => {
        e.stopPropagation();
        const vaiAbrir = menuOpcoes?.classList.contains('hidden');
        if (vaiAbrir) {
            menuOpcoes?.classList.remove('hidden');
            iconeMenuOpcoes?.classList.add('rotate-45', 'text-[#236350]');
        } else {
            fecharMenuOpcoes();
        }
    });

    document.addEventListener('click', (e) => {
        if (menuOpcoes && !menuOpcoes.contains(e.target) && !btnMenuOpcoes?.contains(e.target)) {
            fecharMenuOpcoes();
        }
    });

    btnTirarFoto?.addEventListener('click', () => {
        fecharMenuOpcoes();
        inputCamera?.click();
    });

    btnSelecionarFoto?.addEventListener('click', () => {
        fecharMenuOpcoes();
        inputGaleria?.click();
    });

    inputCamera?.addEventListener('change', (e) => {
        definirFotoSelecionada(e.target.files?.[0]);
    });

    inputGaleria?.addEventListener('change', (e) => {
        definirFotoSelecionada(e.target.files?.[0]);
    });

    // --- MENÇÃO DE PROPOSTA ACEITA ---
    const propostasAceitas = @json($todasPropostasAceitas);
    const propostaInicial = @json($propostaInicialCitada);

    const previaBox = document.getElementById('previa-proposta-citada');
    const previaTitulo = document.getElementById('previa-proposta-titulo');
    const previaDetalhes = document.getElementById('previa-proposta-detalhes');
    const btnCancelarCitacao = document.getElementById('btn-cancelar-citacao');

    function formatarMoeda(valor) {
        return Number(valor || 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function renderizarPreviaCitacao() {
        if (!propostaCitada) {
            previaBox?.classList.add('hidden');
            previaBox?.classList.remove('flex');
            return;
        }

        if (previaTitulo) {
            previaTitulo.textContent = `Mencionando proposta aceita #${propostaCitada.id} · ${propostaCitada.produto}`;
        }
        if (previaDetalhes) {
            previaDetalhes.textContent = `Qtd: ${propostaCitada.quantidade} ${propostaCitada.unidade || ''} · R$ ${formatarMoeda(propostaCitada.valor)}`;
        }
        previaBox?.classList.remove('hidden');
        previaBox?.classList.add('flex');

        atualizarBotaoEnvio();
    }

    btnCancelarCitacao?.addEventListener('click', () => {
        propostaCitada = null;
        renderizarPreviaCitacao();
    });

    const modalPropostas = document.getElementById('modal-propostas-aceitas');
    const btnAbrirModalPropostas = document.getElementById('btn-abrir-modal-propostas');
    const btnFecharModalPropostas = document.getElementById('btn-fechar-modal-propostas');
    const campoBuscaPropostas = document.getElementById('busca-propostas-aceitas');
    const secaoDestaque = document.getElementById('secao-propostas-destaque');
    const containerDestaque = document.getElementById('container-propostas-destaque');
    const secaoOutras = document.getElementById('secao-propostas-outras');
    const tituloSecaoOutras = document.getElementById('titulo-secao-outras');
    const containerOutras = document.getElementById('container-propostas-outras');
    const estadoVazioPropostas = document.getElementById('estado-vazio-propostas');

    function fecharModalPropostas() {
        modalPropostas?.classList.add('hidden');
        modalPropostas?.classList.remove('flex');
    }

    function selecionarPropostaParaMencionar(proposta) {
        propostaCitada = proposta || null;
        renderizarPreviaCitacao();
        fecharModalPropostas();
        campo.focus();
    }

    if (propostaInicial) {
        selecionarPropostaParaMencionar(propostaInicial);
    }

    function criarBotaoProposta(proposta) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flex w-full items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 text-left transition hover:border-[#236350] hover:bg-[#E5EFEA]/40 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-emerald-500 dark:hover:bg-slate-800';
        btn.innerHTML = `
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-gray-900 dark:text-slate-100">Proposta #${proposta.id} · ${proposta.produto}</p>
                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-slate-400">Negociação #${proposta.negociacao_id} · Qtd: ${proposta.quantidade} ${proposta.unidade || ''}</p>
            </div>
            <div class="shrink-0 text-right">
                <p class="text-sm font-bold text-[#236350] dark:text-emerald-400">R$ ${formatarMoeda(proposta.valor)}</p>
                <span class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">Aceita</span>
            </div>
        `;
        btn.addEventListener('click', () => selecionarPropostaParaMencionar(proposta));
        return btn;
    }

    function renderizarListaModalPropostas() {
        const termo = (campoBuscaPropostas?.value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();

        const filtradas = propostasAceitas.filter(p => {
            if (!termo) return true;
            const alvo = `#${p.id} proposta ${p.id} ${p.produto} negociacao ${p.negociacao_id} ${p.assunto_titulo || ''}`
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase();
            return alvo.includes(termo);
        });

        const destaques = assuntoAtual ? filtradas.filter(p => Boolean(p.do_assunto_atual)) : [];
        const outras = assuntoAtual ? filtradas.filter(p => !p.do_assunto_atual) : filtradas;

        containerDestaque.innerHTML = '';
        containerOutras.innerHTML = '';

        destaques.forEach(p => containerDestaque.appendChild(criarBotaoProposta(p)));
        outras.forEach(p => containerOutras.appendChild(criarBotaoProposta(p)));

        secaoDestaque?.classList.toggle('hidden', destaques.length === 0);
        secaoOutras?.classList.toggle('hidden', outras.length === 0);
        if (tituloSecaoOutras) {
            tituloSecaoOutras.textContent = destaques.length > 0
                ? 'Outras propostas aceitas desta conversa'
                : 'Propostas aceitas desta conversa';
        }
        estadoVazioPropostas?.classList.toggle('hidden', filtradas.length > 0);
    }

    function abrirModalPropostas() {
        fecharMenuOpcoes();
        if (campoBuscaPropostas) campoBuscaPropostas.value = '';
        renderizarListaModalPropostas();
        modalPropostas?.classList.remove('hidden');
        modalPropostas?.classList.add('flex');
        campoBuscaPropostas?.focus();
    }

    btnAbrirModalPropostas?.addEventListener('click', abrirModalPropostas);
    btnFecharModalPropostas?.addEventListener('click', fecharModalPropostas);
    campoBuscaPropostas?.addEventListener('input', renderizarListaModalPropostas);

    // --- MENSAGENS ---
    function rolarParaBaixo(revelar = false) {
        if (!lista || mensagensGeraisBloqueadas()) return;

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                lista.scrollTop = lista.scrollHeight;

                if (revelar) {
                    lista.style.visibility = 'visible';
                }
            });
        });
    }

    function adicionarMensagem(mensagem) {
        if (!mensagem || !mensagem.id) return;
        if (Number(mensagem.chat_id) !== chatId) return;

        const assuntoMensagem = mensagem.assunto_chat_id
            ? String(mensagem.assunto_chat_id)
            : '';

        if (assuntoMensagem !== String(assuntoAtual)) return;
        if (mensagensGeraisBloqueadas()) return;

        const mensagemExistente = lista.querySelector(`[data-message-id="${mensagem.id}"]`);
        if (mensagemExistente) {
            if (mensagem.imagem_url && !mensagemExistente.querySelector('img')) {
                const balaoExistente = mensagemExistente.querySelector('div.rounded-2xl');
                const horarioExistente = balaoExistente?.querySelector('p:last-child');
                if (balaoExistente) {
                    const img = document.createElement('img');
                    img.src = mensagem.imagem_url;
                    img.alt = 'Foto enviada';
                    img.className = 'mb-2 max-h-64 max-w-full rounded-xl object-cover';
                    img.onerror = () => img.remove();
                    if (horarioExistente) {
                        balaoExistente.insertBefore(img, horarioExistente);
                    } else {
                        balaoExistente.appendChild(img);
                    }
                    rolarParaBaixo();
                }
            }
            return;
        }

        document.getElementById('mensagens-vazias')?.remove();

        const minhaMensagem = Number(mensagem.usuario_id) === usuarioId;

        if (!minhaMensagem) {
            participanteOnlineEm = mensagem.created_at || new Date().toISOString();
            atualizarBadgePresenca();
        }

        const linha = document.createElement('div');
        linha.dataset.messageId = mensagem.id;
        linha.className = `flex ${minhaMensagem ? 'justify-end' : 'justify-start'}`;

        const balao = document.createElement('div');
        balao.className = 'max-w-[88%] rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%] ' +
            (minhaMensagem
                ? 'rounded-br-md bg-[#D9F2DF] text-gray-800 dark:bg-emerald-900/75 dark:text-emerald-50'
                : 'rounded-bl-sm bg-white text-gray-800 dark:bg-slate-800 dark:text-slate-100');

        if (mensagem.proposta) {
            const temNegociacao = Boolean(mensagem.proposta.negociacao_id);
            const citacao = document.createElement(temNegociacao ? 'a' : 'div');
            citacao.className = 'mb-2 block rounded-lg border-l-4 border-[#236350] bg-black/5 px-3 py-2 text-xs transition hover:bg-black/10 dark:border-emerald-400 dark:bg-white/5 dark:hover:bg-white/10';

            if (temNegociacao) {
                citacao.href = `/negociacoes/${encodeURIComponent(mensagem.proposta.negociacao_id)}?destaque_proposta=${encodeURIComponent(mensagem.proposta.id)}#card-proposta-${encodeURIComponent(mensagem.proposta.id)}`;
                citacao.title = 'Ver proposta na negociação';
            }

            const citTitulo = document.createElement('p');
            citTitulo.className = 'font-bold text-[#1B4D3E] dark:text-emerald-300';
            citTitulo.textContent = `Proposta aceita #${mensagem.proposta.id} · ${mensagem.proposta.produto || 'Proposta'}`;

            const citInfo = document.createElement('p');
            citInfo.className = 'mt-0.5 text-gray-600 dark:text-slate-300';
            citInfo.textContent = `Qtd: ${mensagem.proposta.quantidade} ${mensagem.proposta.unidade || ''} · R$ ${formatarMoeda(mensagem.proposta.valor)}`;

            citacao.append(citTitulo, citInfo);
            balao.appendChild(citacao);
        }

        if (mensagem.imagem_url) {
            const img = document.createElement('img');
            img.src = mensagem.imagem_url;
            img.alt = 'Foto enviada';
            img.className = 'mb-2 max-h-64 max-w-full rounded-xl object-cover';
            img.onerror = () => img.remove();
            balao.appendChild(img);
        }

        const conteudoLimpo = (mensagem.conteudo || '').trim();
        if (conteudoLimpo) {
            const texto = document.createElement('p');
            texto.className = 'whitespace-pre-wrap break-words text-sm leading-relaxed';
            texto.textContent = conteudoLimpo;
            balao.appendChild(texto);
        }

        const horario = document.createElement('p');
        horario.className = 'mt-2 text-right text-[11px] ' +
            (minhaMensagem
                ? 'text-gray-500 dark:text-emerald-200/70'
                : 'text-gray-400 dark:text-slate-400');

        const data = mensagem.created_at ? new Date(mensagem.created_at) : new Date();
        horario.textContent = Number.isNaN(data.getTime())
            ? mensagem.created_at
            : data.toLocaleString('pt-BR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

        balao.appendChild(horario);
        linha.appendChild(balao);
        lista.appendChild(linha);

        rolarParaBaixo();
    }

    if (window.Echo) {
        window.Echo.private(`chat.${chatId}`)
            .listen('.mensagem.enviada', mensagem => {
                adicionarMensagem(mensagem);
            })
            .listen('.mensagens.gerais.atualizadas', async evento => {
                mensagensGeraisStatus = evento.status || mensagensGeraisStatus;
                mensagensGeraisSouSolicitante = Number(evento.solicitado_por) === usuarioId;
                mensagensGeraisPodeAprovar = mensagensGeraisStatus === 'solicitado' && !mensagensGeraisSouSolicitante;

                renderizarEstadoMensagensGerais();

                if (mensagensGeraisStatus === 'ativo') {
                    await recarregarMensagensGeraisLiberadas();
                }
            });
    }

    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();

        if (mensagensGeraisBloqueadas()) return;

        const conteudo = campo.value.trim();
        if (!conteudo && !fotoSelecionada && !propostaCitada) {
            campo.focus();
            return;
        }

        alterarEstadoEnvio(true);

        try {
            let resposta;

            if (fotoSelecionada) {
                const formData = new FormData();
                formData.append('conteudo', conteudo);
                formData.append('imagem', fotoSelecionada);
                if (assuntoAtual) formData.append('assunto_chat_id', assuntoAtual);
                if (propostaCitada) formData.append('proposta_id', propostaCitada.id);

                resposta = await fetch(urlEnvio, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: formData
                });
            } else {
                resposta = await fetch(urlEnvio, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        conteudo,
                        assunto_chat_id: assuntoAtual || null,
                        proposta_id: propostaCitada ? propostaCitada.id : null
                    })
                });
            }

            const dados = await resposta.json();

            if (!resposta.ok) {
                throw new Error(dados.message || 'Não foi possível enviar a mensagem.');
            }

            adicionarMensagem(dados.mensagem);

            campo.value = '';
            propostaCitada = null;
            renderizarPreviaCitacao();
            limparFotoSelecionada();
            campo.focus();

        } catch (erro) {
            console.error('Erro ao enviar mensagem:', erro);
        } finally {
            alterarEstadoEnvio(false);
            rolarParaBaixo();
        }
    });

    campo.addEventListener('keydown', evento => {
        if (evento.key === 'Enter' && (evento.ctrlKey || evento.metaKey)) {
            evento.preventDefault();
            formulario.requestSubmit();
        }
    });

    const pontoPresenca = document.getElementById('ponto-presenca-chat');
    let participanteOnlineEm = null;

    function atualizarBadgePresenca() {
        if (!pontoPresenca) return;

        const diffMs = participanteOnlineEm
            ? Date.now() - new Date(participanteOnlineEm).getTime()
            : Number.POSITIVE_INFINITY;

        const online = !Number.isNaN(diffMs) && diffMs >= 0 && diffMs <= 60000;

        pontoPresenca.title = online ? 'Online' : 'Offline';
        pontoPresenca.className = online
            ? 'absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-500 dark:border-slate-900'
            : 'absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-gray-300 dark:border-slate-900 dark:bg-slate-600';
    }

    async function sincronizarPresencaShow() {
        try {
            await fetch('/chat/presenca', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const resp = await fetch(@json(route('chat.conversas')), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (resp.ok) {
                const listaConversas = await resp.json();
                const atual = listaConversas.find(c => Number(c.chat_id) === chatId);
                if (atual) {
                    participanteOnlineEm = atual.mensagens_gerais?.participante_online_em
                        || atual.participante_online_em
                        || atual.ultima_mensagem_data
                        || null;
                }
            }
        } catch (e) {}

        atualizarBadgePresenca();
    }

    renderizarEstadoMensagensGerais();
    sincronizarPresencaShow();
    setInterval(sincronizarPresencaShow, 15000);
});
</script>
@endpush