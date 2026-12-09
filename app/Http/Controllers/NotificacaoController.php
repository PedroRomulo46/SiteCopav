<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificacaoController extends Controller
{
    public function marcarComoLida(Request $request, string $id)
    {
        $notificacao = $request->user()->notifications()->findOrFail($id);
        $notificacao->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect($notificacao->data['url'] ?? route('home'));
    }

    public function marcarTodasComoLidas(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function index(Request $request)
    {
        $usuario = $request->user();
        $tipoFiltro = $request->query('tipo', 'todas');

        $query = $usuario->notifications()->latest();

        if (in_array($tipoFiltro, ['proposta', 'pagamento', 'chat', 'geral'], true)) {
            $query->where('data->tipo', $tipoFiltro);
        } else {
            $tipoFiltro = 'todas';
        }

        $notificacoes = $query->paginate(20)->withQueryString();

        return view('notificacoes.index', compact('notificacoes', 'tipoFiltro'));
    }
}