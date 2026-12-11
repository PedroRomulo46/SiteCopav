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

        $rawPrefs = $usuario->preferencias_notificacoes ?? [];
        $prefs = is_string($rawPrefs)
            ? (json_decode($rawPrefs, true) ?: [])
            : (is_array($rawPrefs) ? $rawPrefs : (array) $rawPrefs);

        $agruparPropostas = $request->has('agrupar')
            ? $request->boolean('agrupar')
            : (bool) ($prefs['agrupar_propostas'] ?? false);

        $query = $usuario->notifications()->latest();

        if (in_array($tipoFiltro, ['proposta', 'pagamento', 'chat', 'geral'], true)) {
            $query->where('data->tipo', $tipoFiltro);
        } else {
            $tipoFiltro = 'todas';
        }

        $notificacoes = $query->paginate(20)->withQueryString();

        return view('notificacoes.index', compact('notificacoes', 'tipoFiltro', 'prefs', 'agruparPropostas'));
    }

    public function resumo(Request $request)
    {
        $usuario = $request->user();
        $naoLidas = $usuario->unreadNotifications()->latest()->limit(15)->get();

        return response()->json([
            'total' => $usuario->unreadNotifications()->count(),
            'itens' => $naoLidas->map(function ($n) {
                $d = $n->data ?? [];
                return [
                    'id' => $n->id,
                    'titulo' => $d['titulo'] ?? 'Notificação',
                    'mensagem' => $d['mensagem'] ?? '',
                    'url' => $d['url'] ?? route('home'),
                    'icone' => $d['icone'] ?? 'notifications',
                    'tipo' => $d['tipo'] ?? 'geral',
                    'grupo_chave' => $d['grupo_chave'] ?? null,
                    'tempo' => $n->created_at?->diffForHumans() ?? 'Agora',
                    'lerUrl' => route('notificacoes.ler', $n->id),
                ];
            })->values(),
        ]);
    }

    public function atualizarPreferencia(Request $request)
    {
        $dados = $request->validate([
            'tipo' => 'required|in:proposta,pagamento,chat,geral',
        ]);

        $usuario = $request->user();
        $prefs = $usuario->preferencias_notificacoes ?? [];
        $atual = (bool) ($prefs[$dados['tipo']] ?? true);
        $prefs[$dados['tipo']] = ! $atual;

        $usuario->forceFill([
            'preferencias_notificacoes' => $prefs,
        ])->save();

        return back()->with('sucesso', 'Preferência de notificação atualizada.');
    }
}