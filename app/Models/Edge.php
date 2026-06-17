<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Edge extends Model
{
    

protected $fillable = [
        'node_origem_id',
        'node_destino_id',
    ];

    public function nodeOrigem()
    {
        return $this->belongsTo(Node::class, 'node_origem_id');
    }

    public function nodeDestino()
    {
        return $this->belongsTo(Node::class, 'node_destino_id');
    }
    
}
