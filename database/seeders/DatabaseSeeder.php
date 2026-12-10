<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Fornecedor;
use App\Models\Oferta;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $senhaPadrao = Hash::make('12345678');

        // Cria ou atualiza o Usuário Admin
        $admin = User::firstOrNew([
            'email' => 'admin@teste.com',
        ]);

        $admin->forceFill([
            'nome'              => 'Administrador',
            'password'          => $admin->exists && $admin->password ? $admin->password : $senhaPadrao,
            'user_type'         => 'admin',
            'is_admin'          => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        // Cria o Usuário e o Fornecedor com nome "Empresa"
        $usuarioEmpresa = User::firstOrNew([
            'email' => 'empresa@teste.com',
        ]);

        $usuarioEmpresa->forceFill([
            'nome'              => 'Empresa',
            'password'          => $usuarioEmpresa->exists && $usuarioEmpresa->password ? $usuarioEmpresa->password : $senhaPadrao,
            'user_type'         => 'fornecedor',
            'is_admin'          => false,
            'email_verified_at' => $usuarioEmpresa->email_verified_at ?? now(),
        ])->save();

        $fornecedorEmpresa = Fornecedor::updateOrCreate(
            ['documento' => '12.345.678/0001-90'],
            [
                'nome'     => 'Empresa',
                'user_id'  => $usuarioEmpresa->id,
                'status'   => 'ativo',
                'telefone' => '(88) 99999-9999',
                'endereco' => 'Zona Rural, S/N',
                'cidade'   => 'Icapuí',
                'estado'   => 'CE',
            ]
        );

        // Cria um cliente comum
        $usuarioCliente = User::firstOrNew([
            'email' => 'cliente@teste.com',
        ]);

        $usuarioCliente->forceFill([
            'nome'              => 'Cliente Comum',
            'password'          => $usuarioCliente->exists && $usuarioCliente->password ? $usuarioCliente->password : $senhaPadrao,
            'user_type'         => 'cliente',
            'is_admin'          => false,
            'email_verified_at' => $usuarioCliente->email_verified_at ?? now(),
        ])->save();

        if (class_exists(Cliente::class) && Schema::hasTable('clientes')) {
            $clienteAttributes = ['nome' => 'Cliente Comum'];

            if (Schema::hasColumn('clientes', 'user_id')) {
                $clienteAttributes['user_id'] = $usuarioCliente->id;
            }
            if (Schema::hasColumn('clientes', 'email')) {
                $clienteAttributes['email'] = $usuarioCliente->email;
            }
            if (Schema::hasColumn('clientes', 'status')) {
                $clienteAttributes['status'] = 'ativo';
            }

            $lookupCliente = Schema::hasColumn('clientes', 'user_id')
                ? ['user_id' => $usuarioCliente->id]
                : (Schema::hasColumn('clientes', 'email')
                    ? ['email' => $usuarioCliente->email]
                    : ['nome' => 'Cliente Comum']);

            Cliente::updateOrCreate($lookupCliente, $clienteAttributes);
        }

        // Cria Categorias
        $catGraos      = Categoria::firstOrCreate(['nome' => 'Grãos e Cereais']);
        $catFrutas     = Categoria::firstOrCreate(['nome' => 'Frutas e Hortaliças']);
        $catAdubos     = Categoria::firstOrCreate(['nome' => 'Adubos e Substratos']);
        $catMaquinario = Categoria::firstOrCreate(['nome' => 'Maquinários']);

        // Cria Produtos vinculados ao fornecedor "Empresa"
        $p1 = Produto::firstOrCreate(
            ['nome' => 'Milho Verde', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Milho de alta qualidade para consumo e ração.',
                'unidade'      => 'Saca',
                'categoria_id' => $catGraos->id,
                'imagem'       => 'assets/milho.png',
            ]
        );

        $p2 = Produto::firstOrCreate(
            ['nome' => 'Café Arábica', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Café especial ensacado e pronto para transporte.',
                'unidade'      => 'Saca',
                'categoria_id' => $catGraos->id,
                'imagem'       => 'assets/cafe.png',
            ]
        );

        $p3 = Produto::firstOrCreate(
            ['nome' => 'Maçãs Verdes', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Maçãs suculentas da fazenda.',
                'unidade'      => 'Saca',
                'categoria_id' => $catFrutas->id,
                'imagem'       => 'assets/maca.png',
            ]
        );

        $p4 = Produto::firstOrCreate(
            ['nome' => 'Nutriente de solo', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Nutriente especializado para produção de folhas e floração.',
                'unidade'      => 'Saca',
                'categoria_id' => $catAdubos->id,
                'imagem'       => 'assets/nutriente.png',
            ]
        );

        $p5 = Produto::firstOrCreate(
            ['nome' => 'Trator John Deere Séries 3036EN', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Trator compacto destinado a cultura de café, horticultura e fruticultura (3 cilindros, 1.6 Diesel).',
                'unidade'      => 'Unidade',
                'categoria_id' => $catMaquinario->id,
                'imagem'       => 'assets/trator.jpg',
            ]
        );

        $p6 = Produto::firstOrCreate(
            ['nome' => 'Tomates Frescos', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Tomates recém colhidos, muito frescos.',
                'unidade'      => 'Kg',
                'categoria_id' => $catFrutas->id,
                'imagem'       => 'assets/tomate.png',
            ]
        );

        $p7 = Produto::firstOrCreate(
            ['nome' => 'Feijões da Fazenda Belém', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Feijões bonitos e plantados na lendária fazenda belém.',
                'unidade'      => 'Saca',
                'categoria_id' => $catGraos->id,
                'imagem'       => 'assets/feijao.png',
            ]
        );

        $p8 = Produto::firstOrCreate(
            ['nome' => 'Drone Agrícola', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Drone especializado para pulverização.',
                'unidade'      => 'Unidade',
                'categoria_id' => $catMaquinario->id,
                'imagem'       => 'assets/drone.png',
            ]
        );

        $p9 = Produto::firstOrCreate(
            ['nome' => 'Arroz Branco Selecionado', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Grãos selecionados com ótima padronização para venda no atacado.',
                'unidade'      => 'Saca',
                'categoria_id' => $catGraos->id,
                'imagem'       => 'assets/arroz.jpg',
            ]
        );

        $p10 = Produto::firstOrCreate(
            ['nome' => 'Bananas Prata', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Bananas maduras no ponto ideal para comércio e distribuição.',
                'unidade'      => 'Kg',
                'categoria_id' => $catFrutas->id,
                'imagem'       => 'assets/banana.jpg',
            ]
        );

        $p11 = Produto::firstOrCreate(
            ['nome' => 'Substrato Orgânico Premium', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Mistura leve e rica em matéria orgânica para mudas e sementeiras.',
                'unidade'      => 'Kg',
                'categoria_id' => $catAdubos->id,
                'imagem'       => 'assets/substrato.png',
            ]
        );

        $p12 = Produto::firstOrCreate(
            ['nome' => 'Bicos de Pulverização Agrícola', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Peças de reposição para barras de pulverização de alta precisão.',
                'unidade'      => 'Peça',
                'categoria_id' => $catMaquinario->id,
                'imagem'       => 'assets/bicos.png',
            ]
        );

        $p13 = Produto::firstOrCreate(
            ['nome' => 'Conjunto de Ferramentas de Campo', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Kit completo para manutenção rápida no campo e revisão de implementos.',
                'unidade'      => 'Conjunto',
                'categoria_id' => $catMaquinario->id,
                'imagem'       => 'assets/ferramentas.jpg',
            ]
        );

        $p14 = Produto::firstOrCreate(
            ['nome' => 'Soja em Grãos', 'fornecedor_id' => $fornecedorEmpresa->id],
            [
                'descricao'    => 'Soja seca e limpa, pronta para armazenagem ou esmagamento.',
                'unidade'      => 'Saca',
                'categoria_id' => $catGraos->id,
                'imagem'       => 'assets/soja.jpg',
            ]
        );

        // Cria/atualiza Ofertas alinhadas às unidades do formulário (kg, saca, unidade, peca, conjunto)
        $ofertas = [
            ['produto' => $p1,  'quantidade' => 100, 'valor' => 85.50,     'unidade' => 'saca',     'dias' => 15],
            ['produto' => $p2,  'quantidade' => 50,  'valor' => 199.99,    'unidade' => 'saca',     'dias' => 30],
            ['produto' => $p3,  'quantidade' => 50,  'valor' => 45.70,     'unidade' => 'saca',     'dias' => 30],
            ['produto' => $p4,  'quantidade' => 50,  'valor' => 60.00,     'unidade' => 'saca',     'dias' => 30],
            ['produto' => $p5,  'quantidade' => 1,   'valor' => 145000.00, 'unidade' => 'unidade',  'dias' => 30],
            ['produto' => $p6,  'quantidade' => 50,  'valor' => 800.00,    'unidade' => 'kg',       'dias' => 30],
            ['produto' => $p7,  'quantidade' => 120, 'valor' => 620.00,    'unidade' => 'saca',     'dias' => 30],
            ['produto' => $p8,  'quantidade' => 1,   'valor' => 120000.00, 'unidade' => 'unidade',  'dias' => 30],
            ['produto' => $p9,  'quantidade' => 80,  'valor' => 112.00,    'unidade' => 'saca',     'dias' => 20],
            ['produto' => $p10, 'quantidade' => 250, 'valor' => 480.00,    'unidade' => 'kg',       'dias' => 10],
            ['produto' => $p11, 'quantidade' => 150, 'valor' => 340.00,    'unidade' => 'kg',       'dias' => 25],
            ['produto' => $p12, 'quantidade' => 40,  'valor' => 38.90,     'unidade' => 'peca',     'dias' => 45],
            ['produto' => $p13, 'quantidade' => 6,   'valor' => 690.00,    'unidade' => 'conjunto', 'dias' => 40],
            ['produto' => $p14, 'quantidade' => 200, 'valor' => 138.00,    'unidade' => 'saca',     'dias' => 20],
        ];

        $temUserIdEmOfertas = Schema::hasTable('ofertas') && Schema::hasColumn('ofertas', 'user_id');

        foreach ($ofertas as $item) {
            $dadosOferta = [
                'quantidade'    => $item['quantidade'],
                'valor'         => $item['valor'],
                'unidade'       => $item['unidade'],
                'data_validade' => now()->addDays($item['dias']),
            ];

            if ($temUserIdEmOfertas) {
                $dadosOferta['user_id'] = $usuarioEmpresa->id;
            }

            Oferta::updateOrCreate(
                [
                    'produto_id'    => $item['produto']->id,
                    'fornecedor_id' => $fornecedorEmpresa->id,
                    'status'        => 'publicada',
                ],
                $dadosOferta
            );
        }
    }
}