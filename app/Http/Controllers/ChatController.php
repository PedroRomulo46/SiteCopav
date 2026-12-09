<?php

namespace App\Http\Controllers;

use App\Events\MensagemEnviada;
use App\Events\MensagensGeraisAtualizadas;
use App\Models\AssuntoChat;
use App\Models\Chat;
use App\Models\Mensagem;
use App\Models\Negociacao;
use App\Models\Proposta;
use App\Models\Demanda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Notifications\AlertaSistemaNotification;

class ChatController extends Controller
{
    /**
     * Verifica se o usuário participa da conversa.
     */
    private function verificarParticipante(Chat $chat, $usuario): bool
    {
        if ($usuario->user_type === 'admin') {
            return true;
        }

        if ((int) $chat->cliente_id === (int) $usuario->id) {
            return true;
        }

        return $usuario->fornecedor
            && (int) $chat->fornecedor_id === (int) $usuario->fornecedor->id;
    }

    /**
     * Lista as propostas aceitas vinculadas às negociações do chat.
     */
    public function propostasAceitas(Request $request, Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->verificarParticipante($chat, $usuario), 403);

        $dados = $request->validate([
            'assunto_chat_id' => ['nullable', 'integer'],
        ]);

        $assuntoId = isset($dados['assunto_chat_id']) ? (int) $dados['assunto_chat_id'] : null;

        $chat->load([
            'assuntos.negociacoes.oferta.produto',
            'assuntos.negociacoes.propostas' => fn ($q) => $q->where('status', 'aceita'),
        ]);

        $assuntoAtual = $assuntoId
            ? $chat->assuntos->firstWhere('id', $assuntoId)
            : null;

        $negociacoesAssuntoAtual = $assuntoAtual
            ? $assuntoAtual->negociacoes->pluck('id')->map(fn ($id) => (int) $id)
            : collect();

        $propostas = $chat->assuntos
            ->flatMap(function ($assunto) use ($assuntoId, $negociacoesAssuntoAtual) {
                return $assunto->negociacoes->flatMap(function ($negociacao) use ($assunto, $assuntoId, $negociacoesAssuntoAtual) {
                    $produtoNome = $negociacao->oferta?->produto?->nome ?? 'Proposta';
                    $unidade = $negociacao->oferta?->unidade ?? '';
                    $doAssuntoAtual = ($assuntoId && (int) $assunto->id === $assuntoId)
                        || $negociacoesAssuntoAtual->contains((int) $negociacao->id);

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

        return response()->json([
            'propostas' => $propostas,
        ]);
    }

    /**
     * Identifica se o usuário é o cliente da conversa.
     */
    private function ehCliente(Chat $chat, $usuario): bool
    {
        return (int) $chat->cliente_id === (int) $usuario->id;
    }

    /**
     * Verifica se o usuário é um dos participantes reais do chat.
     * Administradores podem consultar o chat, mas não solicitar
     * nem aprovar a liberação de mensagens gerais.
     */
    private function ehParticipanteReal(Chat $chat, $usuario): bool
    {
        if ((int) $chat->cliente_id === (int) $usuario->id) {
            return true;
        }

        return $usuario->fornecedor
            && (int) $chat->fornecedor_id === (int) $usuario->fornecedor->id;
    }

    /**
     * Solicita a liberação das mensagens gerais.
     */
    public function solicitarMensagensGerais(Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->ehParticipanteReal($chat, $usuario), 403);

        $resultado = DB::transaction(function () use ($chat, $usuario) {
            $chat = Chat::whereKey($chat->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (($chat->mensagens_gerais_status ?? 'inativo') !== 'inativo') {
                return false;
            }

            $chat->update([
                'mensagens_gerais_status' => 'solicitado',
                'mensagens_gerais_solicitado_por' => $usuario->id,
                'mensagens_gerais_solicitada_em' => now(),
                'mensagens_gerais_aprovado_por' => null,
                'mensagens_gerais_ativada_em' => null,
            ]);

            return true;
        });

        if (!$resultado) {
            return response()->json([
                'success' => false,
                'message' => 'Já existe uma solicitação ou o chat geral já está liberado.',
                'status' => $chat->fresh()->mensagens_gerais_status,
            ], 409);
        }

        $chatAtualizado = $chat->fresh();

        broadcast(
            new MensagensGeraisAtualizadas($chatAtualizado)
        )->toOthers();

        $chatAtualizado->loadMissing(['cliente', 'fornecedor.usuario']);

        $destinatario = $this->ehCliente($chatAtualizado, $usuario)
            ? $chatAtualizado->fornecedor?->usuario
            : $chatAtualizado->cliente;

        if ($destinatario && (int) $destinatario->id !== (int) $usuario->id) {
            $destinatario->notify(new AlertaSistemaNotification(
                titulo: 'Solicitação de chat geral',
                mensagem: ($usuario->nome ?? 'Um participante') . ' solicitou a liberação das mensagens gerais.',
                url: route('chat.show', $chatAtualizado->id),
                icone: 'chat',
                tipo: 'chat'
            ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Solicitação enviada. Aguardando aprovação do outro participante.',
            'status' => 'solicitado',
            'solicitado_por' => $usuario->id,
        ]);
    }

    /**
     * Aprova a solicitação de liberação das mensagens gerais.
     */
    public function aprovarMensagensGerais(Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->ehParticipanteReal($chat, $usuario), 403);

        $resultado = DB::transaction(function () use ($chat, $usuario) {
            $chat = Chat::whereKey($chat->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($chat->mensagens_gerais_status !== 'solicitado') {
                return false;
            }

            // Quem solicitou não pode aprovar a própria solicitação.
            if ((int) $chat->mensagens_gerais_solicitado_por === (int) $usuario->id) {
                abort(403, 'Você não pode aprovar sua própria solicitação.');
            }

            $chat->update([
                'mensagens_gerais_status' => 'ativo',
                'mensagens_gerais_aprovado_por' => $usuario->id,
                'mensagens_gerais_ativada_em' => now(),
            ]);

            return true;
        });

        if (!$resultado) {
            return response()->json([
                'success' => false,
                'message' => 'Não existe uma solicitação pendente para aprovar.',
                'status' => $chat->fresh()->mensagens_gerais_status,
            ], 409);
        }

        $chatAtualizado = $chat->fresh();

        broadcast(
            new MensagensGeraisAtualizadas($chatAtualizado)
        )->toOthers();

        $solicitante = \App\Models\User::find($chatAtualizado->mensagens_gerais_solicitado_por);

        if ($solicitante && (int) $solicitante->id !== (int) $usuario->id) {
            $solicitante->notify(new AlertaSistemaNotification(
                titulo: 'Chat geral liberado',
                mensagem: ($usuario->nome ?? 'O participante') . ' aprovou o acesso às mensagens gerais.',
                url: route('chat.show', $chatAtualizado->id),
                icone: 'mark_chat_read',
                tipo: 'chat'
            ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat geral liberado com sucesso.',
            'status' => 'ativo',
            'aprovado_por' => $usuario->id,
        ]);
    }

    /**
     * Página principal do chat.
     */
    public function index()
    {
        $usuario = auth()->user();

        $query = Chat::query()
            ->with([
                'cliente',
                'fornecedor.usuario',
                'assuntos.negociacoes.oferta.produto',
                'mensagens' => function ($query) {
                    $query->latest()->limit(1);
                },
            ]);

        if ($usuario->user_type !== 'admin') {
            $query->where(function ($q) use ($usuario) {
                $q->where('cliente_id', $usuario->id);

                if ($usuario->fornecedor) {
                    $q->orWhere('fornecedor_id', $usuario->fornecedor->id);
                }
            });
        }

        $chats = $query
            ->orderByDesc('ultima_mensagem_em')
            ->get();

        return view('chat.index', compact('chats'));
    }

    private function formatarIsoUtc($valor): ?string
    {
        if (empty($valor)) {
            return null;
        }

        if ($valor instanceof \DateTimeInterface) {
            return \Illuminate\Support\Carbon::instance($valor)->utc()->toISOString();
        }

        return \Illuminate\Support\Carbon::parse($valor)->utc()->toISOString();
    }

    /**
     * Lista as conversas e seus contadores de mensagens não lidas.
     * Mantém os contadores separados entre mensagens gerais e assuntos.
     */
    public function conversas()
    {
        $usuario = auth()->user();

        $query = Chat::with([
            'cliente',
            'fornecedor.usuario',
            'mensagens' => fn ($q) => $q->latest()->limit(1),
            'assuntos.negociacoes.oferta.produto',
        ]);

        if ($usuario->user_type !== 'admin') {
            $query->where(function ($q) use ($usuario) {
                $q->where('cliente_id', $usuario->id);

                if ($usuario->fornecedor) {
                    $q->orWhere('fornecedor_id', $usuario->fornecedor->id);
                }
            });
        }

        $chats = $query
            ->orderByDesc('ultima_mensagem_em')
            ->get();

        $conversas = $chats->map(function ($chat) use ($usuario) {

            $ehCliente = $this->ehCliente($chat, $usuario);
            $ehReal = $this->ehParticipanteReal($chat, $usuario);

            $participante = $ehCliente
                ? (
                    $chat->fornecedor?->usuario?->nome
                    ?? $chat->fornecedor?->nome
                )
                : $chat->cliente?->nome;

            $fotoBruta = $ehCliente
              ? (
                  $chat->fornecedor?->usuario?->foto
                  ?? $chat->fornecedor?->usuario?->avatar
                  ?? $chat->fornecedor?->foto
                  ?? null
              )
              : (
                  $chat->cliente?->foto
                  ?? $chat->cliente?->avatar
                  ?? null
              );

            $fotoLimpa = trim((string) $fotoBruta);
            $caminhoRelativo = ltrim($fotoLimpa, '/');

            if ($fotoLimpa === '') {
                $participanteFoto = null;
            } elseif (str_starts_with($fotoLimpa, ['http://', 'https://'])) {
                $participanteFoto = $fotoLimpa;
            } elseif (str_starts_with($caminhoRelativo, 'assets/')) {
                $participanteFoto = asset($caminhoRelativo);
            } elseif (str_starts_with($caminhoRelativo, 'storage/')) {
                $participanteFoto = asset($caminhoRelativo);
            } else {
                $participanteFoto = asset('storage/' . $caminhoRelativo);
            }

            $campoLeitura = $ehCliente
                ? 'cliente_ultima_leitura_id'
                : 'fornecedor_ultima_leitura_id';

            /*
             * MENSAGENS GERAIS
             */
            $statusMensagensGerais = $chat->mensagens_gerais_status ?? 'inativo';

            $mensagensGeraisAtivas = $statusMensagensGerais === 'ativo';

            $consultaGerais = $chat->mensagens()
                ->whereNull('assunto_chat_id')
                ->where('usuario_id', '!=', $usuario->id);

            $ultimaLeituraGeral = $chat->$campoLeitura;

            if ($ultimaLeituraGeral !== null) {
                $consultaGerais->where('id', '>', $ultimaLeituraGeral);
            }

            // Enquanto não houver aprovação, as mensagens gerais
            // não aparecem nos contadores nem no histórico.
            $naoLidasGerais = ($mensagensGeraisAtivas && $ehReal)
                ? (clone $consultaGerais)->count()
                : 0;

            $ultimaMensagemGeral = $mensagensGeraisAtivas
                ? $chat->mensagens()
                    ->whereNull('assunto_chat_id')
                    ->latest('id')
                    ->first()
                : null;

            $souSolicitanteMensagensGerais =
                (int) $chat->mensagens_gerais_solicitado_por === (int) $usuario->id;

            $podeAprovarMensagensGerais =
                $statusMensagensGerais === 'solicitado'
                && !$souSolicitanteMensagensGerais
                && $this->ehParticipanteReal($chat, $usuario);

            /*
             * ASSUNTOS
             */
            $assuntos = $chat->assuntos->map(function ($assunto) use (
                $chat,
                $usuario,
                $campoLeitura,
                $ehReal,
            ) {

                $consulta = Mensagem::where('chat_id', $chat->id)
                    ->where('assunto_chat_id', $assunto->id)
                    ->where('usuario_id', '!=', $usuario->id);

                $ultimaLeitura = $assunto->$campoLeitura;

                if ($ultimaLeitura !== null) {
                    $consulta->where('id', '>', $ultimaLeitura);
                }

                $naoLidas = $ehReal ? (clone $consulta)->count() : 0;

                $ultimaMensagem = $chat->mensagens()
                    ->where('assunto_chat_id', $assunto->id)
                    ->latest('id')
                    ->first();

                /*
                 * Produtos associados ao assunto.
                 * Um mesmo produto aparece apenas uma vez.
                 */
                $produtos = $assunto->negociacoes
                    ->map(function ($negociacao) {
                        $produto = $negociacao->oferta?->produto;

                        if (!$produto) {
                            return null;
                        }

                        return [
                            'id' => $produto->id,
                            'nome' => $produto->nome,
                            'imagem' => $produto->imagem
                                ? (
                                    str_starts_with($produto->imagem, 'assets/')
                                        ? asset($produto->imagem)
                                        : Storage::url($produto->imagem)
                                )
                                : null,
                        ];
                    })
                    ->filter()
                    ->unique('id')
                    ->values();

                return [
                    'id' => $assunto->id,
                    'titulo' => $assunto->titulo,

                    'mensagens_nao_lidas' => $naoLidas,

                    'ultima_mensagem' => $ultimaMensagem?->conteudo
                        ?? ($ultimaMensagem?->imagem ? 'Foto enviada' : 'Nenhuma mensagem ainda'),

                    'ultima_mensagem_usuario' => $ultimaMensagem?->usuario_id,

                    'ultima_mensagem_data' => $this->formatarIsoUtc($ultimaMensagem?->created_at),
                        
                    'negociacoes' => $assunto->negociacoes->pluck('id'),

                    'produtos' => $produtos,

                    'links_negociacoes' => $assunto->negociacoes
                        ->map(function ($negociacao) {
                            $produto = $negociacao->oferta?->produto;

                            return [
                                'id' => $negociacao->id,
                                'titulo' => 'Negociação #' . $negociacao->id,
                                'produto' => $produto?->nome ?? 'Negociação',
                                'url' => route('negociacoes.show', $negociacao),
                            ];
                        })
                        ->values(),
                ];
            })->values();

            /*
             * TOTAL DE NÃO LIDAS:
             * mensagens gerais + mensagens de todos os assuntos.
             */
            $naoLidasAssuntos = $assuntos->sum('mensagens_nao_lidas');

            $totalNaoLidas = $naoLidasGerais + $naoLidasAssuntos;

            /*
             * ÚLTIMA MENSAGEM VISÍVEL NA LISTA DE CONVERSAS
             * Enquanto o chat geral não estiver ativo, mensagens gerais
             * não podem aparecer nem mesmo na prévia da conversa.
             */
            $ultimaMensagemQuery = $chat->mensagens();

            if (!$mensagensGeraisAtivas) {
                $ultimaMensagemQuery->whereNotNull('assunto_chat_id');
            }

            $ultimaMensagem = $ultimaMensagemQuery
                ->latest('id')
                ->first();

            return [
                'chat_id' => $chat->id,

                'participante' => $participante ?? 'Participante',

                'participante_foto' => $participanteFoto,

                'mensagens_gerais' => [
                    'assunto_chat_id' => null,

                    'status' => $statusMensagensGerais,

                    'solicitado_por' => $chat->mensagens_gerais_solicitado_por,

                    'sou_solicitante' => $souSolicitanteMensagensGerais,

                    'pode_aprovar' => $podeAprovarMensagensGerais,

                    'solicitada_em' => $this->formatarIsoUtc($chat->mensagens_gerais_solicitada_em),

                    'ativada_em' => $this->formatarIsoUtc($chat->mensagens_gerais_ativada_em),

                    'mensagens_nao_lidas' => $naoLidasGerais,

                    'ultima_mensagem' => $ultimaMensagemGeral?->conteudo
                        ?? ($ultimaMensagemGeral?->imagem ? 'Foto enviada' : 'Nenhuma mensagem ainda'),

                    'ultima_mensagem_usuario' => $ultimaMensagemGeral?->usuario_id,

                    'ultima_mensagem_data' => $this->formatarIsoUtc($ultimaMensagemGeral?->created_at),

                    'participante_online_em' => $this->formatarIsoUtc(
                        $ehCliente
                            ? ($chat->fornecedor?->usuario?->last_seen_at ?? null)
                            : ($chat->cliente?->last_seen_at ?? null)
                    ),
                ],

                'ultima_mensagem' => $ultimaMensagem?->conteudo
                    ?? ($ultimaMensagem?->imagem ? 'Foto enviada' : 'Nenhuma mensagem ainda'),

                'ultima_mensagem_usuario' => $ultimaMensagem?->usuario_id,

                'ultima_mensagem_data' => $this->formatarIsoUtc($ultimaMensagem?->created_at),

                'ultima_mensagem_assunto_chat_id' => $ultimaMensagem?->assunto_chat_id,

                'mensagens_gerais_nao_lidas' => $naoLidasGerais,

                'mensagens_nao_lidas' => $totalNaoLidas,

                'assuntos' => $assuntos,

                'url' => route('chat.show', $chat->id),
            ];
        });

        return response()->json($conversas);
    }

    public function registrarPresenca(Request $request)
    {
        $usuario = $request->user();

        if ($usuario && \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_seen_at')) {
            $usuario->forceFill(['last_seen_at' => now()])->save();
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Lista os assuntos de uma conversa.
     */
    public function assuntos(Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->verificarParticipante($chat, $usuario), 403);

        $chat->load('assuntos.negociacoes');

        return response()->json(
            $chat->assuntos->map(fn ($assunto) => [
                'id' => $assunto->id,
                'titulo' => $assunto->titulo,
                'negociacoes' => $assunto->negociacoes->pluck('id'),
            ])
        );
    }

    /**
     * Abre uma conversa.
     */
    public function show(Request $request, Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->verificarParticipante($chat, $usuario), 403);

        $chat->load([
            'cliente',
            'fornecedor.usuario',
            'assuntos.negociacoes.oferta.produto',
            'assuntos.negociacoes.propostas' => fn ($q) => $q->where('status', 'aceita'),
        ]);

        $assuntos = $chat->assuntos;

        $propostaParaMencionar = null;
        if ($request->filled('mencionar_proposta')) {
            $mencionarId = (int) $request->query('mencionar_proposta');
            $negociacaoIdsDoChat = $assuntos->flatMap->negociacoes->pluck('id');

            $proposta = Proposta::with('negociacao.oferta.produto')
                ->whereKey($mencionarId)
                ->whereIn('negociacao_id', $negociacaoIdsDoChat)
                ->where('status', 'aceita')
                ->first();

            if ($proposta) {
                $propostaParaMencionar = [
                    'id' => $proposta->id,
                    'negociacao_id' => $proposta->negociacao_id,
                    'assunto_chat_id' => $assuntos->first(
                        fn ($a) => $a->negociacoes->contains('id', $proposta->negociacao_id)
                    )?->id,
                    'valor' => (float) $proposta->valor,
                    'quantidade' => (float) $proposta->quantidade,
                    'unidade' => $proposta->negociacao?->oferta?->unidade ?? '',
                    'produto' => $proposta->negociacao?->oferta?->produto?->nome ?? 'Proposta',
                    'status' => $proposta->status,
                ];
            }
        }

        return view('chat.show', compact('chat', 'assuntos', 'propostaParaMencionar'));
    }

    private function campoLeitura(Chat $chat, $usuario): string
    {
        return $this->ehCliente($chat, $usuario)
            ? 'cliente_ultima_leitura_id'
            : 'fornecedor_ultima_leitura_id';
    }

    /**
     * Avança o ponteiro de leitura de um contexto (geral ou assunto).
     * - Nunca recua o ponteiro (requisições paralelas são seguras).
     * - Só avança até $ateId, que é o que o usuário realmente viu.
     * - Administradores apenas consultam: não alteram leitura.
     */
    private function marcarComoLida(
        Chat $chat,
        $usuario,
        ?int $assuntoId = null,
        ?int $ateId = null
    ): void {
        if (!$this->ehParticipanteReal($chat, $usuario)) {
            return;
        }

        $consulta = Mensagem::where('chat_id', $chat->id);

        if ($assuntoId !== null) {
            $consulta->where('assunto_chat_id', $assuntoId);
        } else {
            $consulta->whereNull('assunto_chat_id');
        }

        if ($ateId !== null) {
            $consulta->where('id', '<=', $ateId);
        }

        $novoId = $consulta->max('id');

        if (!$novoId) {
            return;
        }

        $campo = $this->campoLeitura($chat, $usuario);

        $alvo = $assuntoId !== null
            ? AssuntoChat::where('chat_id', $chat->id)->where('id', $assuntoId)
            : Chat::where('id', $chat->id);

        $alvo->where(function ($q) use ($campo, $novoId) {
            $q->whereNull($campo)->orWhere($campo, '<', $novoId);
        })->update([$campo => $novoId]);
    }

    /**
     * Marca como lido um contexto até o maior ID que o usuário viu.
     */
    public function marcarLidas(Request $request, Chat $chat)
    {
        $usuario = $request->user();

        abort_unless($this->verificarParticipante($chat, $usuario), 403);

        $dados = $request->validate([
            'assunto_chat_id' => ['nullable', 'integer'],
            'ate_id' => ['required', 'integer', 'min:1'],
        ]);

        $assuntoId = $dados['assunto_chat_id'] ?? null;

        if ($assuntoId !== null) {
            $chat->assuntos()->findOrFail($assuntoId);
        } elseif (($chat->mensagens_gerais_status ?? 'inativo') !== 'ativo') {
            return response()->json(['success' => true]);
        }

        $this->marcarComoLida($chat, $usuario, $assuntoId, (int) $dados['ate_id']);

        return response()->json(['success' => true]);
    }

    /**
     * Busca as mensagens de uma conversa ou assunto.
     */
    public function mensagens(Request $request, Chat $chat)
    {
        $usuario = auth()->user();

        abort_unless($this->verificarParticipante($chat, $usuario), 403);

        $dados = $request->validate([
            'assunto_chat_id' => ['nullable', 'integer'],
        ]);

        $assuntoId = $dados['assunto_chat_id'] ?? null;

        $assunto = null;

        if ($assuntoId !== null) {
            $assunto = $chat->assuntos()->findOrFail($assuntoId);
        }

        /*
         * Mensagens gerais só podem ser acessadas depois da aprovação.
         * Os assuntos das negociações continuam independentes.
         */
        if (
            $assuntoId === null
            && ($chat->mensagens_gerais_status ?? 'inativo') !== 'ativo'
        ) {
            $status = $chat->mensagens_gerais_status ?? 'inativo';

            return response()->json([
                'chat_id' => $chat->id,
                'assunto_chat_id' => null,
                'status' => $status,
                'solicitado_por' => $chat->mensagens_gerais_solicitado_por,
                'sou_solicitante' =>
                    (int) $chat->mensagens_gerais_solicitado_por === (int) $usuario->id,
                'pode_aprovar' =>
                    $status === 'solicitado'
                    && (int) $chat->mensagens_gerais_solicitado_por !== (int) $usuario->id
                    && $this->ehParticipanteReal($chat, $usuario),
                'mensagens_nao_lidas' => 0,
                'primeira_mensagem_nao_lida_id' => null,
                'mensagens' => [],
            ]);
        }

        $ehParticipanteReal = $this->ehParticipanteReal($chat, $usuario);
        $campoLeitura = $this->campoLeitura($chat, $usuario);

        $ultimaLeitura = $assunto
            ? $assunto->$campoLeitura
            : $chat->$campoLeitura;

        $mensagensNaoLidas = 0;
        $primeiraMensagemNaoLidaId = null;

        // Administrador só consulta: sem contador e sem divisor.
        if ($ehParticipanteReal) {
            $consultaNaoLidas = $chat->mensagens()
                ->where('usuario_id', '!=', $usuario->id);

            if ($assuntoId !== null) {
                $consultaNaoLidas->where('assunto_chat_id', $assuntoId);
            } else {
                $consultaNaoLidas->whereNull('assunto_chat_id');
            }

            if ($ultimaLeitura !== null) {
                $consultaNaoLidas->where('id', '>', $ultimaLeitura);
            }

            $mensagensNaoLidas = (clone $consultaNaoLidas)->count();

            $primeiraMensagemNaoLidaId = $mensagensNaoLidas > 0
                ? (clone $consultaNaoLidas)->orderBy('id')->value('id')
                : null;
        }

        // Garante que a primeira não lida esteja na janela devolvida.
        $limite = min(200, max(50, $mensagensNaoLidas + 10));

        $query = $chat->mensagens()->with(['usuario:id,nome', 'proposta.negociacao.oferta.produto']);

        if ($assuntoId !== null) {
            $query->where('assunto_chat_id', $assuntoId);
        } else {
            $query->whereNull('assunto_chat_id');
        }

        $historico = $query
            ->latest('id')
            ->limit($limite)
            ->get()
            ->reverse()
            ->values();

        // Marca como lido somente o que está sendo devolvido.
        $this->marcarComoLida(
            $chat,
            $usuario,
            $assuntoId,
            $historico->last()?->id
        );

        return response()->json([
            'chat_id' => $chat->id,
            'assunto_chat_id' => $assuntoId,
            'mensagens_nao_lidas' => $mensagensNaoLidas,
            'primeira_mensagem_nao_lida_id' => $primeiraMensagemNaoLidaId,
            'mensagens' => $historico->map(fn ($mensagem) => [
                'id' => $mensagem->id,
                'chat_id' => $mensagem->chat_id,
                'assunto_chat_id' => $mensagem->assunto_chat_id,
                'proposta_id' => $mensagem->proposta_id,
                'proposta' => $mensagem->proposta ? [
                    'id' => $mensagem->proposta->id,
                    'negociacao_id' => $mensagem->proposta->negociacao_id,
                    'valor' => (float) $mensagem->proposta->valor,
                    'quantidade' => (float) $mensagem->proposta->quantidade,
                    'unidade' => $mensagem->proposta->negociacao?->oferta?->unidade ?? '',
                    'produto' => $mensagem->proposta->negociacao?->oferta?->produto?->nome ?? 'Proposta',
                    'status' => $mensagem->proposta->status,
                ] : null,
                'usuario_id' => $mensagem->usuario_id,
                'nome' => $mensagem->usuario->nome ?? 'Participante',
                'conteudo' => $mensagem->conteudo,
                'imagem_url' => $mensagem->imagem
                    ? asset('storage/' . ltrim($mensagem->imagem, '/'))
                    : null,
                'created_at' => $this->formatarIsoUtc($mensagem->created_at)
            ])->values(),
        ]);
    }

    /**
     * Envia uma mensagem geral ou vinculada a um assunto.
     */
    public function store(Request $request, Chat $chat)
    {
        $usuario = $request->user();

        abort_unless($this->ehParticipanteReal($chat, $usuario), 403);

        $dados = $request->validate([
            'conteudo' => ['nullable', 'string', 'max:5000'],
            'imagem' => ['nullable', 'image', 'max:5120'],
            'assunto_chat_id' => ['nullable', 'integer'],
            'proposta_id' => ['nullable', 'integer', 'exists:propostas,id'],
        ]);

        $conteudoLimpo = trim((string) ($dados['conteudo'] ?? ''));

        if ($conteudoLimpo === '' && !$request->hasFile('imagem')) {
            return response()->json([
                'success' => false,
                'message' => 'Digite uma mensagem ou selecione uma foto.',
            ], 422);
        }

        $assuntoId = $dados['assunto_chat_id'] ?? null;

        if ($assuntoId !== null) {
            $chat->assuntos()->findOrFail($assuntoId);
        }

        // Bloqueia mensagens gerais enquanto não houver aprovação.
        if ($assuntoId === null) {
            abort_unless(
                $chat->mensagens_gerais_status === 'ativo',
                403,
                'As mensagens gerais ainda não foram liberadas.'
            );
        }

        $propostaId = $dados['proposta_id'] ?? null;
        $proposta = null;

        if ($propostaId !== null) {
            $proposta = Proposta::with('negociacao.oferta.fornecedor')
                ->find($propostaId);

            if (! $proposta || $proposta->status !== 'aceita') {
                return response()->json([
                    'success' => false,
                    'message' => 'Apenas propostas aceitas podem ser mencionadas.',
                ], 422);
            }

            $negociacaoProposta = $proposta->negociacao;

            if (! $negociacaoProposta || ! $negociacaoProposta->oferta) {
                return response()->json([
                    'success' => false,
                    'message' => 'Proposta inválida para esta conversa.',
                ], 422);
            }

            $pertenceAoChat = (int) $negociacaoProposta->cliente_id === (int) $chat->cliente_id
                && (int) $negociacaoProposta->oferta->fornecedor_id === (int) $chat->fornecedor_id;

            $ehMesmoUsuario = (int) $negociacaoProposta->cliente_id === (int) $usuario->id
                || ($usuario->fornecedor && (int) $negociacaoProposta->oferta->fornecedor_id === (int) $usuario->fornecedor->id);

            if (! $pertenceAoChat || ! $ehMesmoUsuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Você só pode mencionar propostas aceitas das suas negociações nesta conversa.',
                ], 403);
            }
        }

        $caminhoImagem = $request->hasFile('imagem')
            ? $request->file('imagem')->store('chat/mensagens', 'public')
            : null;

        logger()->info('DEBUG CHAT IMAGEM', [
            'hasFile' => $request->hasFile('imagem'),
            'file_valid' => $request->file('imagem')?->isValid(),
            'file_error' => $request->file('imagem')?->getErrorMessage(),
            'caminhoImagem' => $caminhoImagem,
        ]);

        $mensagem = DB::transaction(function () use (
            $chat,
            $usuario,
            $conteudoLimpo,
            $caminhoImagem,
            $assuntoId,
            $proposta
        ) {
            $mensagem = Mensagem::create([
                'chat_id' => $chat->id,
                'assunto_chat_id' => $assuntoId,
                'proposta_id' => $proposta?->id,
                'usuario_id' => $usuario->id,
                'conteudo' => $conteudoLimpo !== '' ? $conteudoLimpo : '',
                'imagem' => $caminhoImagem,
            ]);

            $chat->update([
                'ultima_mensagem_em' => $mensagem->created_at,
            ]);

            return $mensagem;
        });

        if ($usuario && \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_seen_at')) {
            $usuario->forceFill(['last_seen_at' => now()])->save();
        }

        $mensagem->load('usuario', 'proposta.negociacao.oferta.produto');

        broadcast(new MensagemEnviada($mensagem))->toOthers();

        $propostaFormatada = $mensagem->proposta ? [
            'id' => $mensagem->proposta->id,
            'negociacao_id' => $mensagem->proposta->negociacao_id,
            'valor' => (float) $mensagem->proposta->valor,
            'quantidade' => (float) $mensagem->proposta->quantidade,
            'unidade' => $mensagem->proposta->negociacao?->oferta?->unidade ?? '',
            'produto' => $mensagem->proposta->negociacao?->oferta?->produto?->nome ?? 'Proposta',
            'status' => $mensagem->proposta->status,
        ] : null;

        return response()->json([
            'success' => true,
            'mensagem' => [
                'id' => $mensagem->id,
                'chat_id' => $mensagem->chat_id,
                'assunto_chat_id' => $mensagem->assunto_chat_id,
                'proposta_id' => $mensagem->proposta_id,
                'proposta' => $propostaFormatada,
                'usuario_id' => $mensagem->usuario_id,
                'nome' => $usuario->nome,
                'conteudo' => $mensagem->conteudo,
                'imagem_url' => $mensagem->imagem
                    ? asset('storage/' . ltrim($mensagem->imagem, '/'))
                    : null,
                'created_at' => $mensagem->created_at->utc()->toISOString(),
            ],
        ], 201);
    }

   public function criarChatNegociacao(Negociacao $negociacao)
    {
        $usuario = auth()->user();
        $negociacao->loadMissing('oferta.produto');

        $oferta = $negociacao->oferta;
        abort_unless($oferta, 404);

        $ehCliente = (int) $negociacao->cliente_id === (int) $usuario->id;
        $ehFornecedor = $usuario->fornecedor
            && (int) $oferta->fornecedor_id === (int) $usuario->fornecedor->id;

        abort_unless($ehCliente || $ehFornecedor, 403);

        [$chat, $assunto] = DB::transaction(function () use ($negociacao, $oferta) {
            $chat = Chat::firstOrCreate([
                'cliente_id' => $negociacao->cliente_id,
                'fornecedor_id' => $oferta->fornecedor_id,
            ]);

            $assunto = $chat->assuntos()
                ->whereHas('negociacoes', function ($query) use ($negociacao) {
                    $query->where('negociacoes.id', $negociacao->id);
                })
                ->first();

            if (!$assunto) {
                $assunto = $chat->assuntos()->create([
                    'titulo' => 'Negociação #' . $negociacao->id,
                ]);
            }

            $assunto->negociacoes()->syncWithoutDetaching([$negociacao->id]);

            return [$chat, $assunto];
        });

        return redirect()->route('chat.show', [
            'chat' => $chat->id,
            'assunto_chat_id' => $assunto->id,
            'mostrar_conversa' => 1,
        ]);
    }

    public function criarChatOfertaDireta(OfertaDireta $ofertaDireta)
    {
        $usuario = auth()->user();
        $ofertaDireta->loadMissing(['demanda', 'fornecedor.usuario']);

        $demanda = $ofertaDireta->demanda;
        abort_unless($demanda, 404);

        $statusOferta = strtolower((string) ($ofertaDireta->status ?? ''));
        if (! in_array($statusOferta, ['aceita', 'aprovada'], true)) {
            return redirect()
                ->route('demandas.show', $demanda)
                ->with('erro', 'O chat só pode ser iniciado após a oferta ser aceita.');
        }

        $ehDonoDemanda = (int) $demanda->cliente_id === (int) $usuario->id
            || ($usuario->cliente && (int) $usuario->cliente->id === (int) $demanda->cliente_id);

        $ehFornecedor = $usuario->fornecedor
            && (int) $ofertaDireta->fornecedor_id === (int) $usuario->fornecedor->id;

        abort_unless($ehDonoDemanda || $ehFornecedor || $usuario->isAdmin(), 403);

        $assuntoCriado = false;

        [$chat, $assunto] = DB::transaction(function () use ($demanda, $ofertaDireta, &$assuntoCriado) {
            $chat = Chat::firstOrCreate([
                'cliente_id'    => $demanda->cliente_id,
                'fornecedor_id' => $ofertaDireta->fornecedor_id,
            ]);

            $tituloAssunto = 'Demanda #' . $demanda->id . ' - ' . ($demanda->nome_produto ?? 'Produto');

            $assunto = $chat->assuntos()
                ->where('titulo', $tituloAssunto)
                ->first();

            if (! $assunto) {
                $assunto = $chat->assuntos()->create([
                    'titulo' => $tituloAssunto,
                ]);
                $assuntoCriado = true;
            }

            return [$chat, $assunto];
        });

        if ($assuntoCriado) {
            $chat->loadMissing(['cliente', 'fornecedor.usuario']);
            $destinatario = $ehDonoDemanda ? $chat->fornecedor?->usuario : $chat->cliente;

            if ($destinatario && (int) $destinatario->id !== (int) $usuario->id) {
                $destinatario->notify(new AlertaSistemaNotification(
                    titulo: 'Chat iniciado para demanda',
                    mensagem: ($usuario->nome ?? 'Um participante') . ' abriu uma conversa sobre a demanda #' . $demanda->id . '.',
                    url: route('chat.show', [
                        'chat' => $chat->id,
                        'assunto_chat_id' => $assunto->id,
                        'mostrar_conversa' => 1,
                    ]),
                    icone: 'chat',
                    tipo: 'chat'
                ));
            }
        }

        return redirect()->route('chat.show', [
            'chat' => $chat->id,
            'assunto_chat_id' => $assunto->id,
            'mostrar_conversa' => 1,
        ]);
    }

    /**
     * Abre ou cria uma conversa a partir de uma negociação aceita.
     * Mantém um ponto de entrada para negociações antigas e novas.
     */
    public function abrirNegociacao(Request $request, Negociacao $negociacao)
    {
        $usuario = auth()->user();

        $negociacao->load('oferta.fornecedor');

        $ehCliente = (int) $negociacao->cliente_id === (int) $usuario->id;

        $ehFornecedor = $usuario->fornecedor
            && (int) $negociacao->oferta->fornecedor_id
                === (int) $usuario->fornecedor->id;

        abort_unless($ehCliente || $ehFornecedor, 403);

        $temPropostaAceita = $negociacao->propostas()
            ->where('status', 'aceita')
            ->exists();

        if (!$temPropostaAceita) {
            return redirect()
                ->route('negociacoes.show', $negociacao)
                ->with('error', 'O chat será liberado quando uma proposta for aceita.');
        }

        $chat = Chat::firstOrCreate([
            'cliente_id' => $negociacao->cliente_id,
            'fornecedor_id' => $negociacao->oferta->fornecedor_id,
        ]);

        $assunto = $chat->assuntos()
            ->whereHas('negociacoes', function ($query) use ($negociacao) {
                $query->where('negociacoes.id', $negociacao->id);
            })
            ->first();

        if (!$assunto) {
            $assunto = $chat->assuntos()->create([
                'titulo' => 'Negociação #' . $negociacao->id,
            ]);

            $assunto->negociacoes()->attach($negociacao->id);
        }

        if ($request->filled('mencionar_proposta')) {
            return redirect()->route('chat.show', [
                'chat' => $chat->id,
                'assunto_chat_id' => $assunto->id,
                'mencionar_proposta' => (int) $request->query('mencionar_proposta'),
            ]);
        }

        return redirect()->route('chat.show', $chat)
            ->with('assunto_chat_id', $assunto->id);
    }

    public function abrirDemanda(Request $request, Demanda $demanda, ?int $fornecedorId = null)
    {
        $usuario = $request->user();

        // Se quem clicou é fornecedor, usa o fornecedor dele; senão, exige o ID do fornecedor alvo
        $fornecedorAlvoId = $usuario->fornecedor?->id ?? $fornecedorId;

        abort_unless($fornecedorAlvoId, 422, 'Fornecedor não informado para iniciar o chat.');

        $ehDonoDemanda = (int) $demanda->cliente_id === (int) $usuario->id;
        $ehFornecedor = $usuario->fornecedor && (int) $usuario->fornecedor->id === (int) $fornecedorAlvoId;

        abort_unless($ehDonoDemanda || $ehFornecedor, 403);

        $chatCriado = false;

        [$chat, $assunto] = DB::transaction(function () use ($demanda, $fornecedorAlvoId, &$chatCriado) {
            $chat = Chat::firstOrCreate([
                'cliente_id' => $demanda->cliente_id,
                'fornecedor_id' => $fornecedorAlvoId,
            ]);

            if ($chat->wasRecentlyCreated) {
                $chatCriado = true;
            }

            $tituloAssunto = 'Demanda #' . $demanda->id . ' - ' . $demanda->nome_produto;

            $assunto = $chat->assuntos()
                ->where('titulo', $tituloAssunto)
                ->first();

            if (! $assunto) {
                $assunto = $chat->assuntos()->create([
                    'titulo' => $tituloAssunto,
                ]);
            }

            return [$chat, $assunto];
        });

        if ($chatCriado) {
            $chat->loadMissing(['cliente', 'fornecedor.usuario']);
            $destinatario = $ehDonoDemanda ? $chat->fornecedor?->usuario : $chat->cliente;

            if ($destinatario && (int) $destinatario->id !== (int) $usuario->id) {
                $destinatario->notify(new \App\Notifications\AlertaSistemaNotification(
                    titulo: 'Nova conversa sobre demanda',
                    mensagem: ($usuario->nome ?? 'Um participante') . ' abriu um chat sobre a demanda #' . $demanda->id . '.',
                    url: route('chat.show', [
                        'chat' => $chat->id,
                        'assunto_chat_id' => $assunto->id,
                        'mostrar_conversa' => 1,
                    ]),
                    icone: 'chat',
                    tipo: 'chat'
                ));
            }
        }

        return redirect()->route('chat.show', [
            'chat' => $chat->id,
            'assunto_chat_id' => $assunto->id,
            'mostrar_conversa' => 1,
        ]);
    }

    public function presenca()
    {
        $usuario = auth()->user();

        if ($usuario) {
            $agora = now();
            $usuario->forceFill([
                'last_seen_at' => $agora,
            ])->save();

            return response()->json([
                'ok' => true,
                'last_seen_at' => $agora->toIso8601String(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'last_seen_at' => null,
        ]);
    }
}