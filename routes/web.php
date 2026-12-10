<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\OfertaController;
use App\Http\Controllers\NegociacaoController;
use App\Http\Controllers\PropostaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DemandaController;
use App\Http\Controllers\OfertaDiretaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\BuscaController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ComentarioController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\FornecedorMapaController;
use App\Http\Controllers\Admin\AdminGestaoController;
use App\Http\Controllers\NotificacaoController;

// =========================================================================
// ROTAS PÚBLICAS (Visitantes e Autenticados)
// =========================================================================
Route::get('/', [HomeController::class, 'index'])->name('home');

// Ofertas públicas (index e show; create/store/edit/update/destroy protegidos abaixo)
Route::get('/ofertas', [OfertaController::class, 'index'])->name('ofertas.index');

// Categorias públicas (index e show apenas para ID numérico)
Route::resource('categorias', CategoriaController::class)
    ->only(['index', 'show'])
    ->where(['categoria' => '[0-9]+']);

// Pesquisa
Route::get('/buscar', [BuscaController::class, 'index'])->name('buscar');
Route::get('/buscar/sugestoes', [BuscaController::class, 'sugestoes'])->name('buscar.sugestoes');

// Webhook do Stripe (Público)
Route::post('/webhook/stripe', [WebhookController::class, 'stripe']);

// =========================================================================
// ROTAS AUTENTICADAS (Todos os papéis logados: Cliente, Fornecedor, Admin)
// =========================================================================
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', function () {
        return redirect()->route('home');
    })->middleware('verified')->name('dashboard');

    // Cards dinâmicos (usados via fetch/Echo)
    Route::get('/ofertas/{oferta}/card', [OfertaController::class, 'card'])->name('ofertas.card');
    Route::get('/propostas/{proposta}/card', [PropostaController::class, 'card'])->name('propostas.card');

    // Visualização de Demandas (qualquer usuário logado pode consultar)
    Route::get('/demandas', [DemandaController::class, 'index'])->name('demandas.index');

    // Sugestão de categoria (qualquer usuário autenticado pode sugerir)
    Route::get('/categorias/sugerir', [CategoriaController::class, 'sugerir'])->name('categorias.sugerir');
    Route::post('/categorias/sugerir', [CategoriaController::class, 'armazenarSugestao'])->name('categorias.sugerir.store');

    // Cadastro / gestão do perfil de Fornecedor do usuário logado
    Route::resource('fornecedores', FornecedorController::class)->parameters(['fornecedores' => 'fornecedor']);

    // Ofertas diretas (listagem, visualização, edição e resposta/aceite pelo dono da demanda)
    Route::resource('ofertas-diretas', OfertaDiretaController::class)
        ->except(['create', 'store'])
        ->parameters(['ofertas-diretas' => 'ofertaDireta']);

    // Chat
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::get('/chat/conversas', [ChatController::class, 'conversas'])
        ->name('chat.conversas');
    Route::post('/chat/presenca', [ChatController::class, 'registrarPresenca'])
        ->name('chat.presenca');
    Route::post('/chat/{chat}/mensagens-gerais/solicitar', [ChatController::class, 'solicitarMensagensGerais'])
        ->whereNumber('chat')
        ->name('chat.mensagens-gerais.solicitar');
    Route::post('/chat/{chat}/lidas', [ChatController::class, 'marcarLidas'])
        ->name('chat.lidas');
    Route::post('/chat/{chat}/mensagens-gerais/aprovar', [ChatController::class, 'aprovarMensagensGerais'])
        ->whereNumber('chat')
        ->name('chat.mensagens-gerais.aprovar');
    Route::get('/chat/{chat}', [ChatController::class, 'show'])
        ->whereNumber('chat')
        ->name('chat.show');
    Route::get('/chat/{chat}/assuntos', [ChatController::class, 'assuntos'])
        ->whereNumber('chat')
        ->name('chat.assuntos');
    Route::get('/chat/{chat}/mensagens', [ChatController::class, 'mensagens'])
        ->whereNumber('chat')
        ->name('chat.mensagens');
    Route::post('/chat/{chat}/mensagens', [ChatController::class, 'store'])
        ->whereNumber('chat')
        ->name('chat.mensagens.store');
    Route::get('/negociacoes/{negociacao}/chat', [ChatController::class, 'abrirNegociacao'])
        ->name('negociacoes.chat');
    Route::get('/chat/{chat}/propostas-aceitas', [ChatController::class, 'propostasAceitas'])
        ->whereNumber('chat')
        ->name('chat.propostas-aceitas');

    // Negociações, Compras, Vendas e Propostas
    // Declarar rotas estáticas (/compras e /vendas) ANTES do resource de negociacoes
    Route::get('/negociacoes/compras', [NegociacaoController::class, 'compras'])->name('negociacoes.compras');
    Route::get('/negociacoes/vendas', [NegociacaoController::class, 'vendas'])->name('negociacoes.vendas');

    Route::resource('negociacoes', NegociacaoController::class)
        ->parameters(['negociacoes' => 'negociacao']);

    Route::post('/negociacoes/{negociacao}/chat', [ChatController::class, 'criarChatNegociacao'])->name('negociacoes.chat.criar');
    Route::post('/ofertas-diretas/{ofertaDireta}/chat', [ChatController::class, 'criarChatOfertaDireta'])
    ->name('ofertas-diretas.chat.criar');

    Route::post('/negociacoes/{negociacao}/visualizada', [NegociacaoController::class, 'marcarComoVisualizada'])
        ->name('negociacoes.visualizada');

    Route::get('/negociacoes/{negociacao}/propostas/create', [PropostaController::class, 'create'])->name('propostas.create');
    Route::post('/propostas', [PropostaController::class, 'store'])->name('propostas.store');
    Route::patch('/propostas/{proposta}/aceitar', [PropostaController::class, 'aceitar'])->name('propostas.aceitar');
    Route::patch('/propostas/{proposta}/recusar', [PropostaController::class, 'recusar'])->name('propostas.recusar');
    Route::patch('/propostas/{proposta}/cancelar', [PropostaController::class, 'cancelar'])->name('propostas.cancelar');
    Route::get('/ofertas/{oferta}/propostas', [NegociacaoController::class, 'propostasOferta'])->name('negociacoes.propostas');
    Route::get('/propostas/{proposta}/visualizar', [PropostaController::class, 'visualizar'])->name('propostas.visualizar');

    // Perfil do usuário
    Route::get('/perfil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Comentários
    Route::post('/ofertas/{oferta}/comentarios', [ComentarioController::class, 'store'])
        ->name('ofertas.comentarios.store');

    // Logística e Pagamentos
    Route::get('/compras/{negociacao}/encomenda', [CompraController::class, 'encomenda'])->name('compras.encomenda');
    Route::patch('/compras/{negociacao}/encomenda/status', [CompraController::class, 'atualizarStatusEntrega'])
        ->name('compras.encomenda.status');
    Route::get('/negociacoes/{negociacao}/pagamento', [PagamentoController::class, 'show'])->name('pagamentos.show');
    Route::post('/negociacoes/{negociacao}/pagamento/aprovar', [PagamentoController::class, 'confirmar'])->name('pagamentos.confirmar');
    Route::get('/negociacoes/{negociacao}/pagamento/sucesso', [PagamentoController::class, 'sucesso'])->name('pagamentos.sucesso');

    // Notificações
    Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes.index');
    Route::post('/notificacoes/{id}/ler', [NotificacaoController::class, 'marcarComoLida'])->name('notificacoes.ler');
    Route::post('/notificacoes/ler-todas', [NotificacaoController::class, 'marcarTodasComoLidas'])->name('notificacoes.lerTodas');
    Route::post('/notificacoes/preferencias', [NotificacaoController::class, 'atualizarPreferencia'])
        ->name('notificacoes.preferencias');
    Route::get('/notificacoes/resumo', [NotificacaoController::class, 'resumo'])->name('notificacoes.resumo');

    // =====================================================================
    // ROTAS DE FORNECEDOR (Criar/Cadastrar Produtos, Ofertas e Ofertas Diretas)
    // =====================================================================
    Route::middleware('role:fornecedor')->group(function () {
        Route::get('/meus-produtos', [ProdutoController::class, 'meusProdutos'])->name('produtos.meus');
        Route::resource('produtos', ProdutoController::class)->parameters(['produtos' => 'produto']);

        Route::get('/ofertas/create', [OfertaController::class, 'create'])->name('ofertas.create');
        Route::post('/ofertas', [OfertaController::class, 'store'])->name('ofertas.store');

        Route::get('/ofertas-diretas/create', [OfertaDiretaController::class, 'create'])->name('ofertas-diretas.create');
        Route::post('/ofertas-diretas', [OfertaDiretaController::class, 'store'])->name('ofertas-diretas.store');
    });

    // =====================================================================
    // ROTAS DE FORNECEDOR E ADMIN (Editar/Excluir Ofertas e Demandas)
    // =====================================================================
    Route::middleware('role:fornecedor,admin')->group(function () {
        Route::get('/ofertas/{oferta}/edit', [OfertaController::class, 'edit'])->name('ofertas.edit');
        Route::match(['put', 'patch'], '/ofertas/{oferta}', [OfertaController::class, 'update'])->name('ofertas.update');
        Route::delete('/ofertas/{oferta}', [OfertaController::class, 'destroy'])->name('ofertas.destroy');

        Route::resource('demandas', DemandaController::class)->except(['index']);
    });

    // =====================================================================
    // ROTAS EXCLUSIVAS DO ADMINISTRADOR
    // =====================================================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/mapa-fornecedores', [FornecedorMapaController::class, 'index'])->name('fornecedores.mapa');

        // Solicitações para virar fornecedor
        Route::get('/fornecedores/solicitacoes', [AdminGestaoController::class, 'solicitacoesFornecedor'])
            ->name('fornecedores.solicitacoes');
        Route::post('/fornecedores/{fornecedor}/aprovar', [AdminGestaoController::class, 'aprovarFornecedor'])
            ->name('fornecedores.aprovar');
        Route::post('/fornecedores/{fornecedor}/rejeitar', [AdminGestaoController::class, 'rejeitarFornecedor'])
            ->name('fornecedores.rejeitar');

        // Gerenciamento de administradores
        Route::get('/administradores', [AdminGestaoController::class, 'admins'])
            ->name('admins.index');
        Route::post('/administradores/promover', [AdminGestaoController::class, 'promoverAdmin'])
            ->name('admins.promover');
        Route::post('/administradores/criar', [AdminGestaoController::class, 'criarAdmin'])
            ->name('admins.criar');
        Route::delete('/administradores/{user}', [AdminGestaoController::class, 'removerAdmin'])
            ->name('admins.remover');
    });
});

// Rota pública show de ofertas declarada após /ofertas/create para não conflitar com 'create'
Route::get('/ofertas/{oferta}', [OfertaController::class, 'show'])->name('ofertas.show');

// Rota show de demandas após /demandas/create para não conflitar com 'create'
Route::middleware('auth')->get('/demandas/{demanda}', [DemandaController::class, 'show'])->name('demandas.show');

require __DIR__.'/auth.php';