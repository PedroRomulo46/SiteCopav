<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fornecedor extends Model
{
    protected $table = 'fornecedores';

    protected $fillable = [
        'user_id',
        'nome',
        'documento',
        'telefone',
        'descricao',
        'endereco',
        'cidade',
        'estado',
        'status',
        'motivo_rejeicao',
        'latitude',
        'longitude',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function produtos()
    {
        return $this->hasMany(Produto::class);
    }

    public function ofertas()
    {
        return $this->hasMany(Oferta::class);
    }

    public function ofertasDiretas()
    {
        return $this->hasMany(OfertaDireta::class);
    }

    public function categorias()
    {
        return $this->belongsToMany(Categoria::class, 'categoria_fornecedor')
            ->withTimestamps();
    }

    public function isPendente(): bool
    {
        return $this->status === 'pendente';
    }

    public function isAtivo(): bool
    {
        return $this->status === 'ativo';
    }

    public function isRejeitado(): bool
    {
        return $this->status === 'rejeitado';
    }
}