<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Fornecedor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminGestaoController extends Controller
{
    private function garantirAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);
    }

    public function solicitacoesFornecedor()
    {
        $this->garantirAdmin();

        $pendentes = Fornecedor::with('usuario')
            ->where('status', 'pendente')
            ->latest()
            ->get();

        $historico = Fornecedor::with('usuario')
            ->whereIn('status', ['ativo', 'rejeitado'])
            ->latest('updated_at')
            ->take(20)
            ->get();

        return view('admin.fornecedores.solicitacoes', compact('pendentes', 'historico'));
    }

    public function aprovarFornecedor(Fornecedor $fornecedor)
    {
        $this->garantirAdmin();

        DB::transaction(function () use ($fornecedor) {
            $fornecedor->update([
                'status' => 'ativo',
                'motivo_rejeicao' => null,
            ]);

            if ($fornecedor->usuario && ! $fornecedor->usuario->isAdmin()) {
                $fornecedor->usuario->update([
                    'user_type' => 'fornecedor',
                ]);
            }
        });

        return back()->with('sucesso', "Fornecedor \"{$fornecedor->nome}\" aprovado com sucesso!");
    }

    public function rejeitarFornecedor(Request $request, Fornecedor $fornecedor)
    {
        $this->garantirAdmin();

        $request->validate([
            'motivo_rejeicao' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $fornecedor) {
            $fornecedor->update([
                'status' => 'rejeitado',
                'motivo_rejeicao' => $request->input('motivo_rejeicao'),
            ]);

            if ($fornecedor->usuario && $fornecedor->usuario->user_type === 'fornecedor') {
                $fornecedor->usuario->update([
                    'user_type' => 'cliente',
                ]);
            }
        });

        return back()->with('sucesso', "Solicitação de \"{$fornecedor->nome}\" recusada.");
    }

    public function admins()
    {
        $this->garantirAdmin();

        $admins = User::where('is_admin', true)
            ->orWhere('user_type', 'admin')
            ->orderBy('nome')
            ->get();

        return view('admin.admins.index', compact('admins'));
    }

    public function promoverAdmin(Request $request)
    {
        $this->garantirAdmin();

        $dados = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.exists' => 'Nenhum usuário encontrado com este e-mail.',
        ]);

        $usuario = User::where('email', $dados['email'])->firstOrFail();

        if ($usuario->isAdmin()) {
            return back()->withErrors(['email' => 'Este usuário já é administrador.']);
        }

        $usuario->update([
            'is_admin' => true,
            'user_type' => 'admin',
        ]);

        return back()->with('sucesso', "{$usuario->nome} agora é administrador.");
    }

    public function criarAdmin(Request $request)
    {
        $this->garantirAdmin();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create([
            'nome' => $dados['nome'],
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']),
            'user_type' => 'admin',
            'is_admin' => true,
        ]);

        return back()->with('sucesso', "Novo administrador \"{$dados['nome']}\" criado com sucesso!");
    }

    public function removerAdmin(User $user)
    {
        $this->garantirAdmin();

        if ((int) $user->id === (int) auth()->id()) {
            return back()->withErrors(['admin' => 'Você não pode remover seu próprio acesso de administrador.']);
        }

        $totalAdmins = User::where('is_admin', true)
            ->orWhere('user_type', 'admin')
            ->count();

        if ($totalAdmins <= 1) {
            return back()->withErrors(['admin' => 'O sistema precisa ter pelo menos um administrador ativo.']);
        }

        $novoTipo = $user->fornecedor()->where('status', 'ativo')->exists()
            ? 'fornecedor'
            : 'cliente';

        $user->update([
            'is_admin' => false,
            'user_type' => $novoTipo,
        ]);

        return back()->with('sucesso', "Acesso administrativo de \"{$user->nome}\" removido.");
    }
}