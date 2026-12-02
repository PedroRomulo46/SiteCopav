<?php

namespace App\Http\Controllers;

use App\Models\Negociacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompraController extends Controller
{
    public function encomenda(Negociacao $negociacao)
    {
        $usuario = auth()->user();

        $negociacao->loadMissing(['oferta.produto', 'oferta.fornecedor', 'cliente']);

        $isAdmin = $usuario?->isAdmin() ?? false;
        $isClienteDaNegociacao = (int) $negociacao->cliente_id === (int) $usuario?->id;
        $isFornecedorDaOferta = $usuario?->isFornecedor()
            && $usuario->fornecedor
            && $negociacao->oferta?->fornecedor
            && (int) $negociacao->oferta->fornecedor->id === (int) $usuario->fornecedor->id;

        if (! $isAdmin && ! $isClienteDaNegociacao && ! $isFornecedorDaOferta) {
            abort(403, 'Você não tem permissão para acessar esta encomenda.');
        }

        $oferta = $negociacao->oferta;
        $produto = optional($oferta)->produto;

        return view('compras.encomenda', compact('negociacao', 'oferta', 'produto'));
    }

    public function atualizarStatusEntrega(Request $request, Negociacao $negociacao)
    {
        $usuario = $request->user();

        $negociacao->loadMissing(['oferta.fornecedor']);

        $isAdmin = $usuario?->isAdmin() ?? false;
        $isFornecedorDaOferta = $usuario?->isFornecedor()
            && $usuario->fornecedor
            && $negociacao->oferta?->fornecedor
            && (int) $negociacao->oferta->fornecedor->id === (int) $usuario->fornecedor->id;

        if (! $isAdmin && ! $isFornecedorDaOferta) {
            abort(403, 'Apenas o fornecedor responsável ou administrador pode atualizar o status da entrega.');
        }

        $dados = $request->validate([
            'status_entrega' => [
                'required',
                'string',
                Rule::in(['pagamento_aprovado', 'em_separacao', 'saiu_para_entrega', 'entregue']),
            ],
        ]);

        $negociacao->status_entrega = $dados['status_entrega'];
        $negociacao->save();

        return response()->json([
            'message' => 'Status da entrega atualizado com sucesso.',
            'status_entrega' => $negociacao->status_entrega,
        ]);
    }
}