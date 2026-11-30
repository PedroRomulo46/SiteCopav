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
        $fornecedores = Fornecedor::all();

        return view('fornecedores.index', compact('fornecedores'));
    }

    public function create()
    {
        $user = auth()->user();

        if ($user->fornecedor) {
            return redirect()
                ->route('fornecedores.show', $user->fornecedor)
                ->with('sucesso', 'Você já possui um cadastro de fornecedor.');
        }

        return view('fornecedores.create');
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->fornecedor) {
            return redirect()
                ->route('fornecedores.show', $user->fornecedor)
                ->with('sucesso', 'Você já possui um cadastro de fornecedor.');
        }

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'documento' => ['required', 'string', 'max:255', 'unique:fornecedores,documento'],
            'telefone' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'endereco' => ['required', 'string', 'max:255'],
            'cidade' => ['required', 'string', 'max:255'],
            'estado' => ['required', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $dados['user_id'] = $user->id;
        $dados['status'] = 'ativo';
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

        $fornecedor = Fornecedor::create($dados);

        if (! $user->isAdmin()) {
            $user->forceFill(['user_type' => 'fornecedor'])->save();
        }

        $user->unsetRelation('fornecedor');
        auth()->setUser($user->fresh());

        return redirect()
            ->route('fornecedores.show', $fornecedor)
            ->with('sucesso', 'Fornecedor cadastrado com sucesso! Agora você pode gerenciar seu perfil e ofertas.');
    }

    public function show(Fornecedor $fornecedor)
    {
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
        if (
            auth()->id() !== $fornecedor->user_id &&
            ! auth()->user()?->isAdmin()
        ) {
            abort(403);
        }

        $fornecedor->delete();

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