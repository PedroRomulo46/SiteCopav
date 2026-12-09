<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Demanda;
use App\Models\OfertaDireta;
use App\Notifications\AlertaSistemaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfertaDiretaController extends Controller
{
    public function index()
    {
        $usuario = auth()->user();

        if ($usuario?->isAdmin()) {
            $ofertasDiretas = OfertaDireta::with([
                'demanda.cliente',
                'demanda.categoria',
                'fornecedor',
            ])->latest()->get();
        } elseif ($usuario?->isFornecedor() && $usuario->fornecedor) {
            $ofertasDiretas = OfertaDireta::with([
                'demanda.cliente',
                'demanda.categoria',
                'fornecedor',
            ])
                ->where('fornecedor_id', $usuario->fornecedor->id)
                ->latest()
                ->get();
        } else {
            // Cliente vê ofertas diretas enviadas nas próprias demandas
            $ofertasDiretas = OfertaDireta::with([
                'demanda.cliente',
                'demanda.categoria',
                'fornecedor',
            ])
                ->whereHas('demanda', function ($query) use ($usuario) {
                    $query->where('cliente_id', $usuario->id)
                        ->orWhere('user_id', $usuario->id);
                })
                ->latest()
                ->get();
        }

        return view('ofertas_diretas.index', compact('ofertasDiretas'));
    }

    public function create()
    {
        $usuario = auth()->user();
        $fornecedor = $usuario?->fornecedor;

        if (! $fornecedor) {
            return redirect()
                ->route('fornecedores.create')
                ->with(
                    'sucesso',
                    'Você precisa cadastrar um fornecedor antes de enviar ofertas.'
                );
        }

        if ($fornecedor->status !== 'ativo') {
            return redirect()
                ->route('fornecedores.show', $fornecedor)
                ->with(
                    'sucesso',
                    'Seu fornecedor ainda não está ativo.'
                );
        }

        $demandas = Demanda::where('status', 'aberta')
            ->with(['cliente', 'categoria'])
            ->get();

        return view('ofertas_diretas.create', compact('demandas'));
    }

    public function store(Request $request)
    {
        $usuario = $request->user();
        $fornecedor = $usuario?->fornecedor;

        if (! $usuario?->isFornecedor() || ! $fornecedor || $fornecedor->status !== 'ativo') {
            abort(403);
        }

        $dados = $request->validate([
            'demanda_id' => 'required|exists:demandas,id',
            'quantidade' => 'required|numeric|min:0.01',
            'valor'      => 'required|numeric|min:0',
            'observacao' => 'nullable|string',
        ]);

        $demanda = Demanda::where('id', $dados['demanda_id'])
            ->where('status', 'aberta')
            ->first();

        if (! $demanda) {
            abort(403);
        }

        $dados['fornecedor_id'] = $fornecedor->id;
        $dados['status'] = 'pendente';

        $ofertaDireta = OfertaDireta::create($dados);

        $demanda->loadMissing('cliente');
        $destinatarioDemanda = $demanda->cliente?->usuario
            ?? $demanda->cliente
            ?? $demanda->usuario
            ?? null;

        if ($destinatarioDemanda && method_exists($destinatarioDemanda, 'notify') && (int) $destinatarioDemanda->id !== (int) $usuario->id) {
            $destinatarioDemanda->notify(new AlertaSistemaNotification(
                titulo: 'Nova oferta na demanda',
                mensagem: ($fornecedor->nome ?? 'Um fornecedor') . ' enviou uma oferta para "' . ($demanda->nome_produto ?? 'Demanda #' . $demanda->id) . '".',
                url: route('demandas.show', $demanda),
                icone: 'local_shipping',
                tipo: 'proposta'
            ));
        }

        return redirect()
            ->route('demandas.show', $demanda)
            ->with('sucesso', 'Oferta enviada com sucesso!');
    }

    public function show(OfertaDireta $ofertaDireta)
    {
        $ofertaDireta->load([
            'demanda.cliente',
            'demanda.categoria',
            'fornecedor',
        ]);

        return view('ofertas_diretas.show', compact('ofertaDireta'));
    }

    public function edit(OfertaDireta $ofertaDireta)
    {
        $usuario = auth()->user();
        $fornecedor = $usuario?->fornecedor;
        $isAdmin = $usuario?->isAdmin() ?? false;

        $donoDaOferta = $fornecedor && (int) $ofertaDireta->fornecedor_id === (int) $fornecedor->id;

        if (! $isAdmin && ! $donoDaOferta) {
            abort(403);
        }

        $demandas = Demanda::where('status', 'aberta')
            ->with(['cliente', 'categoria'])
            ->get();

        return view('ofertas_diretas.edit', compact('ofertaDireta', 'demandas'));
    }

    public function update(Request $request, OfertaDireta $ofertaDireta)
    {
        $usuario = $request->user();
        $fornecedor = $usuario?->fornecedor;
        $isAdmin = $usuario?->isAdmin() ?? false;

        $ofertaDireta->loadMissing('demanda.cliente', 'fornecedor.usuario');
        $demandaAtual = $ofertaDireta->demanda;

        $donoDaOferta = $fornecedor && (int) $ofertaDireta->fornecedor_id === (int) $fornecedor->id;
        $donoDaDemanda = $usuario && $demandaAtual && (
            (int) $usuario->id === (int) ($demandaAtual->cliente_id ?? 0)
            || (int) $usuario->id === (int) ($demandaAtual->user_id ?? 0)
            || ($demandaAtual->cliente && (int) ($demandaAtual->cliente->user_id ?? 0) === (int) $usuario->id)
            || ($usuario->cliente && (int) $usuario->cliente->id === (int) ($demandaAtual->cliente_id ?? 0))
        );

        if (! $isAdmin && ! $donoDaOferta && ! $donoDaDemanda) {
            abort(403);
        }

        // Fluxo exclusivo de aceitar/recusar quando quem chama é o dono da demanda (e não o dono da oferta)
        if (! $donoDaOferta && ($donoDaDemanda || $isAdmin)) {
            $dadosStatus = $request->validate([
                'status' => 'required|in:pendente,aceita,recusada',
            ]);

            $statusAnterior = strtolower((string) $ofertaDireta->status);
            $novoStatus = strtolower((string) $dadosStatus['status']);

            $ofertaDireta->update([
                'status' => $novoStatus,
            ]);

            $chat = null;
            $assunto = null;

            if ($demandaAtual && $novoStatus === 'aceita' && $statusAnterior !== 'aceita') {
                [$chat, $assunto] = DB::transaction(function () use ($demandaAtual, $ofertaDireta) {
                    $chat = Chat::firstOrCreate([
                        'cliente_id'    => $demandaAtual->cliente_id,
                        'fornecedor_id' => $ofertaDireta->fornecedor_id,
                    ]);

                    $tituloAssunto = 'Demanda #' . $demandaAtual->id . ' - ' . ($demandaAtual->nome_produto ?? 'Produto');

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

                $usuarioFornecedor = $ofertaDireta->fornecedor?->usuario;
                if ($usuarioFornecedor && (int) $usuarioFornecedor->id !== (int) $usuario->id) {
                    $usuarioFornecedor->notify(new AlertaSistemaNotification(
                        titulo: 'Oferta direta aceita',
                        mensagem: 'Sua oferta para a demanda #' . $demandaAtual->id . ' foi aceita. O chat está disponível.',
                        url: route('chat.show', [
                            'chat' => $chat->id,
                            'assunto_chat_id' => $assunto->id,
                            'mostrar_conversa' => 1,
                        ]),
                        icone: 'chat',
                        tipo: 'chat'
                    ));
                }
            } elseif ($demandaAtual && $novoStatus === 'recusada' && $statusAnterior !== 'recusada') {
                $usuarioFornecedor = $ofertaDireta->fornecedor?->usuario;
                if ($usuarioFornecedor && (int) $usuarioFornecedor->id !== (int) $usuario->id) {
                    $usuarioFornecedor->notify(new AlertaSistemaNotification(
                        titulo: 'Oferta direta recusada',
                        mensagem: 'Sua oferta para a demanda #' . $demandaAtual->id . ' foi recusada.',
                        url: route('demandas.show', $demandaAtual),
                        icone: 'cancel',
                        tipo: 'proposta'
                    ));
                }
            }

            $mensagem = match ($novoStatus) {
                'aceita' => 'Oferta aceita e chat liberado!',
                'recusada' => 'Oferta recusada.',
                default => 'Status da oferta atualizado.',
            };

            if ($request->expectsJson()) {
                return response()->json(['sucesso' => true, 'mensagem' => $mensagem]);
            }

            if ($novoStatus === 'aceita' && $chat && $assunto) {
                return redirect()->route('chat.show', [
                    'chat' => $chat->id,
                    'assunto_chat_id' => $assunto->id,
                    'mostrar_conversa' => 1,
                ])->with('sucesso', $mensagem);
            }

            if ($demandaAtual) {
                return redirect()
                    ->route('demandas.show', $demandaAtual)
                    ->with('sucesso', $mensagem);
            }

            return redirect()
                ->route('ofertas-diretas.index')
                ->with('sucesso', $mensagem);
        }

        // Fluxo do dono da oferta (ou admin): editar os dados da oferta direta
        $dados = $request->validate([
            'demanda_id' => 'sometimes|required|exists:demandas,id',
            'quantidade' => 'sometimes|required|numeric|min:0.01',
            'valor'      => 'sometimes|required|numeric|min:0',
            'observacao' => 'nullable|string',
            'status'     => 'sometimes|in:pendente,aceita,recusada',
        ]);

        $ofertaDireta->update($dados);

        if ($request->expectsJson()) {
            return response()->json(['sucesso' => true]);
        }

        return redirect()
            ->back()
            ->with('sucesso', 'Oferta atualizada com sucesso!');
    }

    public function destroy(OfertaDireta $ofertaDireta)
    {
        $usuario = auth()->user();
        $fornecedor = $usuario?->fornecedor;
        $isAdmin = $usuario?->isAdmin() ?? false;

        $donoDaOferta = $fornecedor && (int) $ofertaDireta->fornecedor_id === (int) $fornecedor->id;

        if (! $isAdmin && ! $donoDaOferta) {
            abort(403);
        }

        $ofertaDireta->delete();

        return redirect()
            ->route('ofertas-diretas.index')
            ->with('sucesso', 'Oferta excluída com sucesso!');
    }
}