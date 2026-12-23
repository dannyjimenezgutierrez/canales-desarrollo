<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class tbl_val_transaccion
 *
 * trv_inumero          int identity
 * constraint PK_val_transaccion
 * primary key,
 * trv_inumopv          int,
 * trv_svalor           varchar(10),
 * trv_icustodio        int,
 * trv_fcie_val         datetime,
 * trv_imov_tes         int,
 * trv_iorden           int,
 * trv_ideudor          int            not null,
 * trv_iacreedor        int            not null,
 * trv_sdivisa          varchar(3)     not null,
 * trv_monto_neto       decimal(18, 2) not null,
 * trv_icuenta          int,
 * trv_icartera         int,
 * trv_stipogen         varchar(3),
 * trv_foperacion       datetime,
 * trv_fvalor           datetime,
 * trv_femisor          datetime,
 * trv_dcantidad        float          not null,
 * trv_dprecio          float,
 * trv_monto_bruto      decimal(18, 2),
 * trv_mint_vencido     decimal(18, 2),
 * trv_dmonto1          float,
 * trv_dmonto2          float,
 * trv_dmonto3          float,
 * trv_dmonto4          float,
 * trv_dmonto5          float,
 * trv_cestado          char(1),
 * trv_iconfirmacion    int,
 * trv_mcosto_adicional decimal(18, 2)
 *
 * @package App\Models
 */
class tbl_val_transaccion extends Model
{
    use SoftDeletes;

    protected $table = "val_transaccion";

    protected $primaryKey = 'trv_inumero';

    protected $fillable = [
        'trv_inumopv',
        'trv_svalor',
        'trv_icustodio',
        'trv_fcie_val',
        'trv_imov_tes',
        'trv_iorden',
        'trv_ideudor',
        'trv_iacreedor',
        'trv_sdivisa',
        'trv_monto_neto',
        'trv_icuenta',
        'trv_icartera',
        'trv_stipogen',
        'trv_foperacion',
        'trv_fvalor',
        'trv_femisor',
        'trv_dcantidad',
        'trv_dprecio',
        'trv_monto_bruto',
        'trv_mint_vencido',
        'trv_dmonto1',
        'trv_dmonto2',
        'trv_dmonto3',
        'trv_dmonto4',
        'trv_dmonto5',
        'trv_cestado',
        'trv_iconfirmacion',
        'trv_mcosto_adicional'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    public function custodio()
    {
        return $this->belongsTo('\App\Models\tbl_itt_personas', "trv_icustodio", "per_icodigo");
    }

}
