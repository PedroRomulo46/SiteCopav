<?php

namespace App\Http\Controllers;

use App\Events\OfertaAtualizada;
use App\Events\PropostaAtualizada;
use App\Events\PropostaCriada;
use App\Models\Chat;
use App\Models\Negociacao;
use App\Models\Oferta;
use App\Models\Proposta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Notifications\AlertaSistemaNotification;

class PropostaController extends Controller
{
    public function create(Negociacao $negociacao)
    {
        $negociacao->load([
            'oferta.produto',
            'oferta.fornecedor',
            'cliente',
        ]);

        $usuario = auth()->user();

        // O dono da oferta não pode fazer proposta na própria oferta
        if (
            $negociacao->oferta?->fornecedor &&
            (int) $negociacao->oferta->fornecedor->user_id === (int) $usuario->id
        ) {
            abort(403);
        }

        if (in_array($negociacao->status, ['pago', 'aprovado', 'concluida', 'cancelada'], true)) {
            return redirect()
                ->route('negociacoes.show', $negociacao)
                ->with('erro', 'Esta negociação já foi encerrada e não aceita novas propostas.');
        }

        return view('propostas.create', compact('negociacao'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'negociacao_id' => 'required|exists:negociacoes,id',
            'valor'         => 'required|numeric|min:0',
            'quantidade'    => 'required|numeric|min:0.01',
            'observacao'    => 'nullable|string',
        ]);

        $negociacao = Negociacao::with([
            'oferta.fornecedor',
        ])->findOrFail($dados['negociacao_id']);

        $usuario = $request->user();

        // Dono da oferta não pode fazer proposta
        if (
            $negociacao->oferta?->fornecedor &&
            (int) $negociacao->oferta->fornecedor->user_id === (int) $usuario->id
        ) {
            abort(403);
        }

        // Garante que o usuário realmente participa da negociação
        if ((int) $negociacao->cliente_id !== (int) $usuario->id) {
            abort(403);
        }

        if (in_array($negociacao->status, ['pago', 'aprovado', 'concluida', 'cancelada'], true)) {
            return redirect()
                ->route('negociacoes.show', $negociacao)
                ->with('erro', 'Esta negociação já foi encerrada.');
        }

        $estoqueAtual = (float) ($negociacao->oferta?->quantidade ?? 0);
        if ((float) $dados['quantidade'] > $estoqueAtual) {
            return back()
                ->withInput()
                ->withErrors([
                    'quantidade' => 'A quantidade informada excede o estoque disponível (' . $estoqueAtual . ').',
                ]);
        }

        $dados['usuario_id'] = $usuario->id;
        $dados['status'] = 'pendente';

        $proposta = Proposta::create($dados);

        $proposta->load([
            'negociacao.oferta.produto',
            'negociacao.oferta.fornecedor',
            'usuario',
        ]);

        event(new PropostaCriada($proposta));

        $donoOfertaUsuario = $negociacao->oferta?->fornecedor?->usuario;
            if ($donoOfertaUsuario && (int) $donoOfertaUsuario->id !== (int) $usuario->id) {
                $donoOfertaUsuario->notify(new AlertaSistemaNotification(
                    titulo: 'Nova proposta recebida',
                    mensagem: ($usuario->nome ?? $usuario->name) . ' enviou uma proposta de R$ ' . number_format((float) $proposta->valor, 2, ',', '.') . '.',
                    url: route('negociacoes.show', $negociacao),
                    icone: 'handshake',
                    tipo: 'proposta'
                ));
            }

        return redirect()
            ->route('negociacoes.show', $negociacao)
            ->with('sucesso', 'Proposta enviada com sucesso!');
    }

    public function aceitar(Proposta $proposta)
    {
        $proposta->load('negociacao.oferta.fornecedor');

        $usuario = auth()->user();
        $negociacao = $proposta->negociacao;
        $oferta = $negociacao?->oferta;

        $isAdmin = $usuario?->isAdmin() ?? false;
        $isDonoDaOferta = $oferta?->fornecedor
            && (int) $oferta->fornecedor->user_id === (int) $usuario->id;

        if (! $isAdmin && ! $isDonoDaOferta) {
            abort(403);
        }

        if ($proposta->status !== 'pendente') {
            return back()->with(
                'erro',
                'Esta proposta já foi processada.'
            );
        }

        $resultado = DB::transaction(function () use ($proposta, $negociacao) {
            $ofertaBloqueada = Oferta::whereKey(
                $negociacao->oferta_id
            )->lockForUpdate()->firstOrFail();

            $propostaAtual = Proposta::whereKey($proposta->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($propostaAtual->status !== 'pendente') {
                return [
                    'sucesso'  => false,
                    'mensagem' => 'Esta proposta já foi processada.',
                ];
            }

            $quantidadeProposta = (float) $propostaAtual->quantidade;
            $quantidadeDisponivel = (float) $ofertaBloqueada->quantidade;

            if ($quantidadeProposta <= 0 || $quantidadeProposta > $quantidadeDisponivel) {
                return [
                    'sucesso'  => false,
                    'mensagem' => 'Quantidade insuficiente disponível para aceitar esta proposta.',
                ];
            }

            $novaQuantidade = max(0, $quantidadeDisponivel - $quantidadeProposta);
            $dadosAtualizacaoOferta = ['quantidade' => $novaQuantidade];

            if ($novaQuantidade <= 0) {
                $dadosAtualizacaoOferta['status'] = 'encerrada';
            }

            $ofertaBloqueada->update($dadosAtualizacaoOferta);

            $propostaAtual->update([
                'status' => 'aceita',
            ]);

            $chat = Chat::firstOrCreate([
                'cliente_id'    => $negociacao->cliente_id,
                'fornecedor_id' => $ofertaBloqueada->fornecedor_id,
            ]);

            $assunto = $chat->assuntos()
                ->whereHas('negociacoes', function ($query) use ($negociacao) {
                    $query->where('negociacoes.id', $negociacao->id);
                })
                ->first();

            if (! $assunto) {
                $assunto = $chat->assuntos()->create([
                    'titulo' => 'Negociação #' . $negociacao->id,
                ]);

                $assunto->negociacoes()->attach($negociacao->id);
            }

            return [
                'sucesso'       => true,
                'proposta_id'   => $propostaAtual->id,
                'negociacao_id' => $propostaAtual->negociacao_id,
                'oferta_id'     => $ofertaBloqueada->id,
            ];
        });

        if (! $resultado['sucesso']) {
            return back()->with('erro', $resultado['mensagem']);
        }

        $propostaAtualizada = Proposta::with('negociacao.oferta')->findOrFail(
            $resultado['proposta_id']
        );

        event(new PropostaAtualizada($propostaAtualizada));

        $ofertaAtualizada = Oferta::find($resultado['oferta_id']);
        if ($ofertaAtualizada) {
            event(new OfertaAtualizada($ofertaAtualizada));
        }

        $clienteProposta = $propostaAtualizada->usuario ?? $propostaAtualizada->negociacao?->cliente;
            if ($clienteProposta && (int) $clienteProposta->id !== (int) auth()->id()) {
                $clienteProposta->notify(new AlertaSistemaNotification(
                    titulo: 'Proposta aceita',
                    mensagem: 'Sua proposta na negociação #' . $propostaAtualizada->negociacao_id . ' foi aceita.',
                    url: route('negociacoes.show', $propostaAtualizada->negociacao_id),
                    icone: 'check_circle',
                    tipo: 'proposta'
                ));
            }

        return redirect()
            ->route('negociacoes.show', $resultado['negociacao_id'])
            ->with('sucesso', 'Proposta aceita e estoque atualizado com sucesso!');
    }

    public function recusar(Proposta $proposta)
    {
        $proposta->load([
            'negociacao.oferta.fornecedor',
        ]);

        $usuario = auth()->user();

        $isAdmin = $usuario?->isAdmin() ?? false;
        $isDonoDaOferta = $proposta->negociacao?->oferta?->fornecedor
            && (int) $proposta->negociacao->oferta->fornecedor->user_id === (int) $usuario->id;

        if (! $isAdmin && ! $isDonoDaOferta) {
            abort(403);
        }

        if ($proposta->status !== 'pendente') {
            return back()->with(
                'erro',
                'Esta proposta já foi processada.'
            );
        }

        $proposta->update([
            'status' => 'recusada',
        ]);

        $proposta->refresh();

        event(new PropostaAtualizada($proposta));

        return redirect()
            ->route('negociacoes.show', $proposta->negociacao)
            ->with('sucesso', 'Proposta recusada.');
    }

    public function cancelar(Proposta $proposta)
    {
        $proposta->load('negociacao');

        if ((int) $proposta->usuario_id !== (int) auth()->id()) {
            abort(403);
        }

        if ($proposta->status !== 'pendente') {
            return back()->with(
                'erro',
                'Esta proposta já foi processada e não pode ser cancelada.'
            );
        }

        $proposta->update([
            'status' => 'cancelada',
        ]);

        $proposta->refresh();

        event(new PropostaAtualizada($proposta));

        $proposta->loadMissing('negociacao.oferta.fornecedor.usuario');
            $donoOfertaUsuario = $proposta->negociacao?->oferta?->fornecedor?->usuario;
            if ($donoOfertaUsuario && (int) $donoOfertaUsuario->id !== (int) auth()->id()) {
                $donoOfertaUsuario->notify(new AlertaSistemaNotification(
                    titulo: 'Proposta cancelada',
                    mensagem: 'Uma proposta da negociação #' . $proposta->negociacao_id . ' foi cancelada.',
                    url: route('negociacoes.show', $proposta->negociacao_id),
                    icone: 'block',
                    tipo: 'proposta'
                ));
            }

        return redirect()
            ->route('negociacoes.show', $proposta->negociacao)
            ->with('sucesso', 'Proposta cancelada com sucesso.');
    }

    public function visualizar(Proposta $proposta)
    {
        $proposta->load([
            'negociacao.oferta.fornecedor',
        ]);

        $usuario = auth()->user();

        if (! $usuario?->isAdmin()) {
            if (
                ! $usuario?->isFornecedor() ||
                ! $proposta->negociacao?->oferta?->fornecedor ||
                (int) $proposta->negociacao->oferta->fornecedor->id !== (int) $usuario->fornecedor->id
            ) {
                abort(403);
            }
        }

        if (! $proposta->visualizada_em) {
            $proposta->update([
                'visualizada_em' => now(),
            ]);
        }

        return redirect()->route(
            'negociacoes.show',
            $proposta->negociacao_id
        );
    }

    public function card(Proposta $proposta)
    {
        $proposta->load([
            'usuario',
            'negociacao.cliente',
            'negociacao.oferta',
        ]);

        $oferta = $proposta->negociacao->oferta;

        return view('negociacoes.partials.proposta-card', compact(
            'proposta',
            'oferta'
        ));
    }
}