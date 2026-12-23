<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_precios_titulos
 *
 * prec_cod      bigint identity
 * constraint PK_cmu_precios_titulos
 * primary key,
 * prec_isin     nvarchar(50),
 * prec_precio   money,
 * prec_fecha    datetime,
 * prec_tipo     nvarchar(2),
 * prec_emp      nvarchar(1),
 * prec_cod_ejec int,
 * prec_chg_pct  money,
 * prec_codigo   nvarchar(20)
 *
 * @package App\Models
 */
class tbl_precios_titulos extends Model
{
    protected $table = "cmu_precios_titulos";

    protected $primaryKey = "prec_cod";

    public $timestamps = false;

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = [
        'prec_cod',
        'prec_isin',
        'prec_precio',
        'prec_fecha',
        'prec_tipo',
        'prec_emp',
        'prec_cod_ejec',
        'prec_chg_pct',
        'prec_codigo'
    ];


}
