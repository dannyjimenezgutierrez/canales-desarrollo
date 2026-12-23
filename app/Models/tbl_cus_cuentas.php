<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 *
 * cus_icuenta    int           not null,
 * cus_stp_cuenta varchar(6)    not null,
 * cus_snumero    varchar(15)   not null,
 * cus_icustodio  int           not null,
 * cus_icta_banco int           not null,
 * cus_ititular   int           not null,
 * cus_fapertura  smalldatetime not null,
 * cus_cestado    char(1)       not null
 *
 * @package App\Models\
 */
class tbl_cus_cuentas extends Model
{
    protected $table = "cus_cuentas";

    protected $primaryKey = 'cus_icuenta';

    public $incrementing = false;

    protected $fillable = [
        'cus_icuenta',
        'cus_stp_cuenta',
        'cus_snumero',
        'cus_icustodio',
        'cus_icta_banco',
        'cus_ititular',
        'cus_fapertura',
        'cus_cestado',
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    public function cliente()
    {
        return $this->belongsTo('\App\Models\tbl_itt_personas', "cus_icustodio", "per_icodigo");
    }

}
