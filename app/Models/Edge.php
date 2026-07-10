<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Edge extends Model
{
    

protected $fillable = [
'source_id', 
'source_port', 
'target_id', 
'target_port',
'quadro_id',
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
