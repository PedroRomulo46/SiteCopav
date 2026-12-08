<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Demanda;
use App\Models\Fornecedor;
use App\Models\Negociacao;
use App\Models\Oferta;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Acesso restrito ao administrador.');

        // Totais gerais exibidos nos cards do painel
        $totalUsuarios = User::count();
        $totalFornecedores = Fornecedor::where('status', 'ativo')->count();
        $totalSolicitacoesPendentes = Fornecedor::where('status', 'pendente')->count();
        $totalOfertas = Oferta::count();
        $totalDemandas = Demanda::count();
        $totalNegociacoes = Negociacao::count();

        // Métricas e listas estratégicas para o painel da Cooperativa
        $totalDemandasAbertas = Demanda::where('status', 'aberta')->count();
        $totalNegociacoesEmAndamento = Negociacao::where('status', 'em_negociacao')->count();

        $demandasRecentes = Demanda::with(['cliente', 'categoria'])->latest()->take(5)->get();
        $ultimasOfertasFornecedores = Oferta::with(['produto', 'fornecedor'])->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalUsuarios',
            'totalFornecedores',
            'totalSolicitacoesPendentes',
            'totalOfertas',
            'totalDemandas',
            'totalNegociacoes',
            'totalDemandasAbertas',
            'totalNegociacoesEmAndamento',
            'demandasRecentes',
            'ultimasOfertasFornecedores'
        ));
    }
}