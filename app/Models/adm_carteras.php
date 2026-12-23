<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class adm_carteras
 *
 * car_fapertura     datetime,
 * car_stp_cartera   varchar(4) not null,
 * car_icliente      int        not null,
 * car_sdiv_base     varchar(3) not null,
 * car_igerente      int        not null,
 * car_snum_contrato varchar(10),
 * car_dmargen_per   float,
 * car_ctp_especial  char(1),
 * car_cvalores_rv   char(1),
 * car_cfinanzas     char(1),
 * car_cdivisas      char(1),
 * car_cvalores_rf   char(1),
 * car_ccosto_rv     char(1),
 * car_ccosto_rf     char(1),
 * car_ccosto_div    char(1),
 * car_cestado       char(1),
 * car_dvalor_neto   decimal(18, 2),
 * car_dmargen_act   float,
 * car_fcalculo      datetime,
 * car_ifirmas_a     int,
 * car_ifirmas_b     int,
 * car_snotas        varchar(255),
 * car_scontable     varchar(6),
 * car_smodelo       varchar(6),
 * car_comad_ind     char(1),
 * car_ibloqueador   int,
 * car_fbloqueo      datetime,
 * car_scausa_bloq   varchar(6),
 * car_cb_cliente    nvarchar(50),
 * car_cb_cuenta     nvarchar(50)
 *
 * @package App\Models
 */
class adm_carteras extends Model
{
    use SoftDeletes;

    protected $table = "adm_carteras";

    protected $primaryKey = "car_inumero";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = [
        'car_fapertura',
        'car_stp_cartera',
        'car_icliente',
        'car_sdiv_base',
        'car_igerente',
        'car_snum_contrato',
        'car_dmargen_per',
        'car_ctp_especial',
        'car_cvalores_rv',
        'car_cfinanzas',
        'car_cdivisas',
        'car_cvalores_rf',
        'car_ccosto_rv',
        'car_ccosto_rf',
        'car_ccosto_div',
        'car_cestado',
        'car_dvalor_neto',
        'car_dmargen_act',
        'car_fcalculo',
        'car_ifirmas_a',
        'car_ifirmas_b',
        'car_snotas',
        'car_scontable',
        'car_smodelo',
        'car_comad_ind',
        'car_ibloqueador',
        'car_fbloqueo',
        'car_scausa_bloq',
        'car_cb_cliente',
        'car_cb_cuenta'
    ];

    public function cliente()
    {
        return $this->belongsTo('\App\Models\tbl_itt_personas', "car_icliente", "per_icodigo");
    }


}
