<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fornecedor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FornecedorMapaController extends Controller
{
    public function index()
    {
        $usuario = auth()->user();

        abort_unless($usuario && $usuario->isAdmin(), 403, 'Acesso restrito a administradores.');

        $fornecedores = Fornecedor::query()
            ->orderBy('nome')
            ->get();

        $marcadores = $fornecedores->map(function ($fornecedor) {
            $coords = $this->resolverCoordenadas($fornecedor);

            return [
                'id' => $fornecedor->id,
                'nome' => $fornecedor->nome ?? 'Fornecedor',
                'status' => $fornecedor->status ?? 'indefinido',
                'cidade' => $fornecedor->cidade,
                'estado' => $fornecedor->estado,
                'endereco' => $fornecedor->endereco,
                'telefone' => $fornecedor->telefone,
                'lat' => $coords['lat'] ?? null,
                'lng' => $coords['lng'] ?? null,
                'url' => route('fornecedores.show', $fornecedor),
            ];
        })->values();

        return view('admin.fornecedores.mapa', [
            'marcadores' => $marcadores,
        ]);
    }

    private function resolverCoordenadas(Fornecedor $fornecedor): ?array
    {
        if (!is_null($fornecedor->latitude) && !is_null($fornecedor->longitude)) {
            return [
                'lat' => (float) $fornecedor->latitude,
                'lng' => (float) $fornecedor->longitude,
            ];
        }

        $partes = array_filter([
            $fornecedor->endereco,
            $fornecedor->cidade,
            $fornecedor->estado,
            'Brasil',
        ]);

        if (count($partes) <= 1) {
            return null;
        }

        $enderecoTexto = implode(', ', $partes);
        $cacheKey = 'osm_geocode_v2_' . md5(mb_strtolower(trim($enderecoTexto)));

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($enderecoTexto) {
            try {
                $resposta = Http::withHeaders([
                    'User-Agent' => 'SiteCopavMarketplace/1.0 (admin@sitecopav.com)',
                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                ])->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $enderecoTexto,
                    'format' => 'json',
                    'limit' => 1,
                    'countrycodes' => 'br',
                ]);

                if ($resposta->successful()) {
                    $dados = $resposta->json();
                    if (!empty($dados[0]['lat']) && !empty($dados[0]['lon'])) {
                        return [
                            'lat' => (float) $dados[0]['lat'],
                            'lng' => (float) $dados[0]['lon'],
                        ];
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return null;
        });
    }
}