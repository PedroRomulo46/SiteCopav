<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Fornecedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FornecedorController extends Controller
{
    public function index()
    {
        $fornecedores = Fornecedor::where('status', 'ativo')->get();

        return view('fornecedores.index', compact('fornecedores'));
    }

    public function create()
    {
        $user = auth()->user();

        if ($user->isFornecedor() && $user->fornecedor) {
            return redirect()
                ->route('fornecedores.show', $user->fornecedor)
                ->with('sucesso', 'Você já possui um cadastro de fornecedor ativo.');
        }

        if ($user->fornecedor && $user->fornecedor->status === 'pendente') {
            return redirect()
                ->route('home')
                ->with('sucesso', 'Sua solicitação para virar fornecedor já está em análise.');
        }

        return view('fornecedores.create');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $existente = $user->fornecedor;

        if ($user->isFornecedor() && $existente) {
            return redirect()
                ->route('fornecedores.show', $existente)
                ->with('sucesso', 'Você já possui um cadastro de fornecedor ativo.');
        }

        if ($existente && $existente->status === 'pendente') {
            return redirect()
                ->route('home')
                ->with('sucesso', 'Sua solicitação para virar fornecedor já está em análise.');
        }

        $documentoRule = ['required', 'string', 'max:255'];
        if ($existente) {
            $documentoRule[] = 'unique:fornecedores,documento,' . $existente->id;
        } else {
            $documentoRule[] = 'unique:fornecedores,documento';
        }

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'documento' => $documentoRule,
            'telefone' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'endereco' => ['required', 'string', 'max:255'],
            'cidade' => ['required', 'string', 'max:255'],
            'estado' => ['required', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $dados['user_id'] = $user->id;
        $dados['status'] = 'pendente';
        $dados['motivo_rejeicao'] = null;
        $dados['estado'] = strtoupper(trim($dados['estado']));

        if (empty($dados['latitude']) || empty($dados['longitude'])) {
            $coords = $this->geocodificarEndereco(
                $dados['endereco'] ?? null,
                $dados['cidade'] ?? null,
                $dados['estado'] ?? null
            );

            if ($coords) {
                $dados['latitude'] = $coords['lat'];
                $dados['longitude'] = $coords['lng'];
            }
        }

        if ($existente) {
            $existente->update($dados);
            $fornecedor = $existente;
        } else {
            $fornecedor = Fornecedor::create($dados);
        }

        // Mantém o usuário como cliente (se não for admin) até o admin aprovar
        if (! $user->isAdmin() && $user->user_type === 'fornecedor') {
            $user->forceFill(['user_type' => 'cliente'])->save();
        }

        $user->unsetRelation('fornecedor');
        auth()->setUser($user->fresh());

        return redirect()
            ->route('home')
            ->with('sucesso', 'Solicitação enviada com sucesso! Aguarde a aprovação de um administrador.');
    }

    public function show(Fornecedor $fornecedor)
    {
        if (
            $fornecedor->status !== 'ativo' &&
            auth()->id() !== $fornecedor->user_id &&
            ! auth()->user()?->isAdmin()
        ) {
            abort(403, 'Este cadastro de fornecedor ainda não está ativo.');
        }

        $fornecedor->load([
            'categorias',
            'ofertas' => function ($query) {
                $query->where('status', 'publicada')
                    ->with('produto.categoria')
                    ->latest();
            },
        ]);

        $todasCategorias = Categoria::orderBy('nome')->get();

        $categoriasSelecionadasIds = $fornecedor->categorias
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($categoriasSelecionadasIds)) {
            $categoriasSelecionadasIds = $fornecedor->ofertas
                ->pluck('produto.categoria.id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $principaisOfertas = $fornecedor->ofertas->take(6);

        return view('fornecedores.show', compact(
            'fornecedor',
            'todasCategorias',
            'categoriasSelecionadasIds',
            'principaisOfertas'
        ));
    }

    public function edit(Fornecedor $fornecedor)
    {
        if (
            auth()->id() !== $fornecedor->user_id &&
            ! auth()->user()?->isAdmin()
        ) {
            abort(403);
        }

        $fornecedor->load('categorias');
        $categorias = Categoria::orderBy('nome')->get();

        return view('fornecedores.edit', compact('fornecedor', 'categorias'));
    }

    public function update(Request $request, Fornecedor $fornecedor)
    {
        if (
            auth()->id() !== $fornecedor->user_id &&
            ! auth()->user()?->isAdmin()
        ) {
            abort(403);
        }

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'documento' => ['required', 'string', 'max:30'],
            'telefone' => ['required', 'string', 'max:30'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'endereco' => ['required', 'string', 'max:255'],
            'cidade' => ['required', 'string', 'max:120'],
            'estado' => ['required', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'categorias' => ['nullable', 'array'],
            'categorias.*' => ['integer', 'exists:categorias,id'],
        ]);

        $dados['estado'] = strtoupper(trim($dados['estado']));

        if (empty($dados['latitude']) || empty($dados['longitude'])) {
            $coords = $this->geocodificarEndereco(
                $dados['endereco'] ?? null,
                $dados['cidade'] ?? null,
                $dados['estado'] ?? null
            );

            if ($coords) {
                $dados['latitude'] = $coords['lat'];
                $dados['longitude'] = $coords['lng'];
            }
        }

        $fornecedor->update($dados);

        if (method_exists($fornecedor, 'categorias')) {
            $fornecedor->categorias()->sync($dados['categorias'] ?? []);
        }

        return redirect()
            ->route('fornecedores.show', $fornecedor)
            ->with('sucesso', 'Cadastro e localização do fornecedor atualizados com sucesso!');
    }

    public function destroy(Fornecedor $fornecedor)
    {
        $usuarioAtual = auth()->user();

        if (
            $usuarioAtual?->id !== $fornecedor->user_id &&
            ! $usuarioAtual?->isAdmin()
        ) {
            abort(403);
        }

        $foiExclusaoPropria = (int) $usuarioAtual->id === (int) $fornecedor->user_id;
        $usuario = $fornecedor->usuario;

        $fornecedor->delete();

        if ($usuario && ! $usuario->isAdmin() && $usuario->user_type === 'fornecedor') {
            $usuario->forceFill(['user_type' => 'cliente'])->save();
        }

        if ($foiExclusaoPropria) {
            return redirect()
                ->route('home')
                ->with('sucesso', 'Seu cadastro de fornecedor foi excluído. Agora você voltou a operar como cliente.');
        }

        return redirect()
            ->route('fornecedores.index')
            ->with('sucesso', 'Fornecedor excluído com sucesso!');
    }

    private function geocodificarEndereco(?string $endereco, ?string $cidade, ?string $estado): ?array
    {
        $partes = array_filter([$endereco, $cidade, $estado, 'Brasil']);
        if (count($partes) <= 1) {
            return null;
        }

        try {
            $resposta = Http::withHeaders([
                'User-Agent' => 'SiteCopavMarketplace/1.0 (contato@sitecopav.com)',
                'Accept-Language' => 'pt-BR,pt;q=0.9',
            ])->timeout(6)->get('https://nominatim.openstreetmap.org/search', [
                'q' => implode(', ', $partes),
                'format' => 'json',
                'limit' => 1,
                'countrycodes' => 'br',
            ]);

            if ($resposta->successful() && ! empty($resposta->json()[0]['lat']) && ! empty($resposta->json()[0]['lon'])) {
                return [
                    'lat' => (float) $resposta->json()[0]['lat'],
                    'lng' => (float) $resposta->json()[0]['lon'],
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }
}