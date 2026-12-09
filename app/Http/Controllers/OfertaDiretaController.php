<?php

namespace App\Http\Controllers;

use App\Models\Demanda;
use App\Models\OfertaDireta;
use Illuminate\Http\Request;
use App\Models\AssuntoChat;
use App\Models\Chat;
use App\Notifications\AlertaSistemaNotification;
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
        } elseif ($usuario?->isFornecedor()) {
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

        OfertaDireta::create($dados);

        $ofertaDireta = OfertaDireta::create($dados);

        $demanda->loadMissing('cliente');
        if ($demanda->cliente && (int) $demanda->cliente->id !== (int) $usuario->id) {
            $demanda->cliente->notify(new AlertaSistemaNotification(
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

        $ofertaDireta->loadMissing('demanda');
        $demandaAtual = $ofertaDireta->demanda;

        $donoDaOferta = $fornecedor && (int) $ofertaDireta->fornecedor_id === (int) $fornecedor->id;
        $isDonoDemanda = $demandaAtual && (
            (int) $demandaAtual->cliente_id === (int) $usuario->id
            || (int) ($demandaAtual->user_id ?? 0) === (int) $usuario->id
        );

        if (! $isAdmin && ! $donoDaOferta && ! $isDonoDemanda) {
            abort(403);
        }

        $dados = $request->validate([
            'demanda_id' => 'sometimes|required|exists:demandas,id',
            'quantidade' => 'sometimes|required|numeric|min:0.01',
            'valor'      => 'sometimes|required|numeric|min:0',
            'observacao' => 'nullable|string',
            'status'     => 'required|in:pendente,aceita,recusada',
        ]);

        $demandaId = $dados['demanda_id'] ?? $ofertaDireta->demanda_id;
        $demanda = Demanda::findOrFail($demandaId);

        $statusAnterior = strtolower((string) $ofertaDireta->status);
        $novoStatus = strtolower((string) $dados['status']);

        $ofertaDireta->update($dados);

        $chatCriadoOuAssuntoCriado = false;
        $chat = null;
        $assunto = null;

        if ($novoStatus === 'aceita' && $statusAnterior !== 'aceita') {
            [$chat, $assunto, $chatCriadoOuAssuntoCriado] = DB::transaction(function () use ($demanda, $ofertaDireta) {
                $chat = Chat::firstOrCreate([
                    'cliente_id'    => $demanda->cliente_id,
                    'fornecedor_id' => $ofertaDireta->fornecedor_id,
                ]);

                $tituloAssunto = 'Demanda #' . $demanda->id . ' - ' . ($demanda->nome_produto ?? 'Produto');

                $assunto = $chat->assuntos()
                    ->where('titulo', $tituloAssunto)
                    ->first();

                $criouAssunto = false;
                if (! $assunto) {
                    $assunto = $chat->assuntos()->create([
                        'titulo' => $tituloAssunto,
                    ]);
                    $criouAssunto = true;
                }

                return [$chat, $assunto, $chat->wasRecentlyCreated || $criouAssunto];
            });

            $ofertaDireta->loadMissing('fornecedor.usuario');
            $usuarioFornecedor = $ofertaDireta->fornecedor?->usuario;

            if ($usuarioFornecedor && (int) $usuarioFornecedor->id !== (int) $usuario->id) {
                $usuarioFornecedor->notify(new AlertaSistemaNotification(
                    titulo: 'Oferta direta aceita',
                    mensagem: 'Sua oferta para a demanda #' . $demanda->id . ' foi aceita. O chat está disponível.',
                    url: route('chat.show', [
                        'chat' => $chat->id,
                        'assunto_chat_id' => $assunto->id,
                        'mostrar_conversa' => 1,
                    ]),
                    icone: 'chat',
                    tipo: 'chat'
                ));
            }
        } elseif ($novoStatus === 'recusada' && $statusAnterior !== 'recusada') {
            $ofertaDireta->loadMissing('fornecedor.usuario');
            $usuarioFornecedor = $ofertaDireta->fornecedor?->usuario;

            if ($usuarioFornecedor && (int) $usuarioFornecedor->id !== (int) $usuario->id) {
                $usuarioFornecedor->notify(new AlertaSistemaNotification(
                    titulo: 'Oferta direta recusada',
                    mensagem: 'Sua oferta para a demanda #' . $demanda->id . ' foi recusada.',
                    url: route('demandas.show', $demanda),
                    icone: 'cancel',
                    tipo: 'proposta'
                ));
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['sucesso' => true]);
        }

        if ($novoStatus === 'aceita' && $chat && $assunto) {
            return redirect()->route('chat.show', [
                'chat' => $chat->id,
                'assunto_chat_id' => $assunto->id,
                'mostrar_conversa' => 1,
            ])->with('sucesso', 'Oferta aceita e chat liberado!');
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