<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class cmu_listas extends Model
{
    protected $table = "cmu_listas";

    protected $primaryKey = "lista_cod";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = [
        'lista_cod',
        'lista_nombre',
        'lista_des',
        'lista_xml',
        'lista_stat',
        'lista_pagina',
        'lista_fch_ult'
    ];

    public $timestamps = false;


}
