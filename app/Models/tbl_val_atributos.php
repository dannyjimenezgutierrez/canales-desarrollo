<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_val_atributos
 *
 *
 * Vec_ValAtrib(0) = "val_atributos"
 * Vec_ValAtrib(1) = "clv_svalor"
 * Vec_ValAtrib(2) = "clv_satributo"
 * Vec_ValAtrib(3) = "clv_sval_atrib"
 * Vec_ValAtrib(4) = "clv_scalif"
 *
 * @package App\Models
 */
class tbl_val_atributos extends Model
{
    protected $table = "val_atributos";
    protected $fillable = [
        'clv_svalor',
        'clv_satributo',
        'clv_sval_atrib',
        'clv_scalif',
    ];
    protected $connection = 'Quadrahosting_sqlserver';

    public function cla_atributo()
    {
        return $this->belongsTo('App\Models\cla_atributo', 'clv_satributo', 'cat_scodigo');
    }

    public function cla_valor()
    {
        return $this->belongsTo('App\Models\cla_valor', 'clv_sval_atrib', 'cav_scodigo');
    }

}
