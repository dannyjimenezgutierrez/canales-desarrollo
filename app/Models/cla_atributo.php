<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cla_atributo extends Model
{
    protected $table = 'cla_atributos';

    protected $fillable = [
        'cat_scodigo',
        'cat_sdescripcion',
        'cat_ctipo',
        'cat_cmultival',
        'cat_cobligatorio',
        'cat_svaldef',
        'cat_iorden'
    ];
    protected $connection = 'Quadrahosting_sqlserver';
}
