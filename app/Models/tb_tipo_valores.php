<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_cb_acceso
 * @package App\Models\
 */
class tb_tipo_valores extends Model
{
    protected $table = "tb_tipo_valores";

    protected $fillable = ['codigo', 'descripcion'];

    protected $connection = 'Quadrahosting_sqlserver';

    public function valores()
    {
        return $this->hasMany('App\Models\Valtiposvalor', 'tva_ctipo', 'codigo');
    }

}
