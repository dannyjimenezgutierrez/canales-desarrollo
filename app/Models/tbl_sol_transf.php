<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_sol_transf
 *
 * tran_cod              int       not null
 * constraint PK_cmu_sol_transf
 * primary key,
 * tran_cod_cli          int       not null,
 * tran_monto            money     not null,
 * tran_fch_reg          smalldatetime,
 * tran_fch_sol          smalldatetime,
 * tran_benef_nomb       nvarchar(100),
 * tran_benef_cta        nvarchar(50),
 * tran_benef_dir        nvarchar(500),
 * tran_benef_dpago      nvarchar(500),
 * tran_bco1_nomb        nvarchar(100),
 * tran_bco1_dir         nvarchar(500),
 * tran_bco1_aba         nvarchar(50),
 * tran_bco1_cta         nvarchar(50),
 * tran_bco2_nomb        nvarchar(100),
 * tran_bco2_dir         nvarchar(500),
 * tran_bco2_aba         nvarchar(50),
 * tran_elim_sta         nvarchar(1),
 * tran_elim_fch         smalldatetime,
 * tran_elim_user        int,
 * tran_elim_mot         nvarchar(500),
 * tran_status           nvarchar(1),
 * tran_benef_rep        nvarchar(100),
 * tran_benef_rif        nvarchar(50),
 * tran_benef_id         int,
 * tran_bco1_swift       nvarchar(50),
 * tran_bco1_ciudad      nvarchar(50),
 * tran_bco1_pais        nvarchar(50),
 * tran_bco2_swift       nvarchar(50),
 * tran_bco2_ciudad      nvarchar(50),
 * tran_bco2_pais        nvarchar(50),
 * tran_obs              nvarchar(2000),
 * tran_swift            nvarchar(4000),
 * tran_bco1_iban        nvarchar(50),
 * tran_cod_user         nvarchar(50),
 * tran_cli_portaf       int,
 * tran_proposito        nvarchar(1),
 * tran_prop_otros       nvarchar(500),
 * tran_prop_wire        nvarchar(500),
 * tran_benef_relacion   nvarchar(1),
 * tran_benef_otros      nvarchar(500),
 * tran_benef_accionista nvarchar(500),
 * tran_fch_valor        smalldatetime,
 * tran_remitente        nvarchar(1),
 * tran_benef_diff       nvarchar(1),
 * tran_tipo_transf      nvarchar(1),
 * tran_benef_ffurther   nvarchar(50),
 * tran_autorizada       nvarchar(1),
 * tran_anulada_motivo   nvarchar(4000),
 * tran_moneda           nvarchar(3),
 * tran_reg_quien        nvarchar(1),
 * tran_codigo2          timestamp null,
 * tran_tipo_pago        nvarchar(1),
 * tran_hora_sol         nvarchar(20),
 * tran_bco1_zipcode     nvarchar(20),
 * tran_bco2_zipcode     nvarchar(20),
 * tran_ccuenta          nvarchar(20),
 * tran_benef_mail       nvarchar(100)
 *
 * @package App\Models
 */
class tbl_sol_transf extends Model
{
    protected $table = "cmu_sol_transf";

    protected $primaryKey = "tran_cod";

    public $timestamps = false;

    public $incrementing = false;

    protected $connection = 'Quadrahosting_sqlserver';

    protected $appends = ['created_at_formatted']; 

    public function cartera()
    {
        return $this->belongsTo('App\Models\adm_carteras', 'tran_cli_portaf', 'car_inumero');
    }

    public function aud_T()
    {
        return $this->hasOne('App\Models\aud_transf', 'transferencia_id', 'tran_cod')->where('estatus','=','T')->latest();
    }
    public function cliente()
    {
        return $this->belongsTo('App\Models\tbl_itt_personas', 'tran_cod_cli', 'per_icodigo');
    }

    /**
     * Accesor para created_at_formatted
     */
    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y h:i a') : null;
    }
}
