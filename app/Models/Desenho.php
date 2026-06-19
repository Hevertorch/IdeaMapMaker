<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Desenho extends Model
{
   protected $fillable = [
        'cor',
        'points',
    ];

    protected $casts = [
        'points' => 'array',
    ];
}
