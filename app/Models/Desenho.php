<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Desenho extends Model
{
   protected $fillable = [
        'quadro_id',
        'cor',
        'points',
    ];

    //rotected $casts = [
      //  'points' => 'array',
    //];
}
