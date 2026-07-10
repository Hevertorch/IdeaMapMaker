<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Node extends Model
{
    protected $fillable = [
        'titulo',
        'conteudo',
        'x',
        'y',
        'cor',
        'altura',
        'largura',
        'zindex',
        'quadro_id',
    ];

    public function edgesOrigem()
    {
        return $this->hasMany(Edge::class, 'node_origem_id');
    }

    public function edgesDestino()
    {
        return $this->hasMany(Edge::class, 'node_destino_id');
    }
    
}
