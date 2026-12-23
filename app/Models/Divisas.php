<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Divisas extends Model
{
    protected $table = "div_divisas";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'div_scodigo', 'div_snombre', 'div_idecprecio', 'div_ideccantidad', 'div_saux_cont', 'div_spais_fer', 'div_ctrl_cambio', 'div_mostrar', 'div_snombre_ing'
    ];

    protected $primaryKey = 'div_scodigo';
    public $incrementing = false;
    protected $connection = "Quadrahosting_sqlserver";
}
