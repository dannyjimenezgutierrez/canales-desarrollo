<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class tbl_val_valores
 *
 * val_scodigo       varchar(10) not null,
 * val_stipo_val     varchar(10) not null,
 * val_iemisor       int         not null,
 * val_sdiv_emision  varchar(3)  not null,
 * val_ctipo         char(2)     not null,
 * val_sdescripcion  varchar(80) not null,
 * vrf_femision      smalldatetime,
 * vrf_fvencimiento  smalldatetime,
 * vrf_ctpamortizac  char(1),
 * vrf_cinteres      char(1),
 * vrf_cfrecuencia   char(1),
 * vrf_cbasecalculo  char(1),
 * vrf_dtasa         float,
 * vrf_famort1       smalldatetime,
 * vrf_fcupon1       smalldatetime,
 * vrv_dval_nom      float,
 * vrv_scod_valor    varchar(10),
 * vrv_deq_valor     float,
 * vrf_cupon1_fcol   char(1),
 * val_fproc_libro   smalldatetime,
 * val_itomo         int,
 * val_ifolio        int,
 * val_factor        float,
 * val_codigo_edocta nvarchar(10),
 * val_estatus       nvarchar(1),
 * val_default       nvarchar(1),
 * val_security_name varchar(200),
 * val_des_notes     varchar(250),
 * val_isin          varchar(20),
 * val_cusip         varchar(20),
 * val_id_bb         varchar(20)
 *
 * @package App\Models
 */
class tbl_val_valores extends Model
{
    use SoftDeletes;

    protected $table = "val_valores";

    protected $fillable = [
        'val_scodigo', 'val_stipo_val', 'val_iemisor', 'val_sdiv_emision', 'val_ctipo',
        'val_sdescripcion', 'vrf_femision', 'vrf_fvencimiento', 'vrf_ctpamortizac', 'vrf_cinteres',
        'vrf_cfrecuencia', 'vrf_cbasecalculo', 'vrf_dtasa', 'vrf_famort1', 'vrf_fcupon1',
        'vrv_dval_nom', 'vrv_scod_valor', 'vrv_deq_valor', 'vrf_cupon1_fcol', 'val_fproc_libro',
        'val_itomo', 'val_ifolio', 'val_factor', 'val_codigo_edocta', 'val_estatus', 'val_default',
        'val_security_name', 'val_des_notes', 'val_isin', 'val_cusip', 'val_id_bb', 'val_ult_precio', 'val_ult_fecha'
    ];


    protected $dates = ['vrf_famort1', 'vrf_fcupon1', 'vrf_femision', 'vrf_fvencimiento', 'val_ult_fecha'];

    protected $connection = 'Quadrahosting_sqlserver';

    public function tipoGenerico()
    {
        return $this->belongsTo('App\Models\tb_tipo_valores', 'val_ctipo', 'codigo');
    }

    public function tipoValor()
    {
        return $this->belongsTo('App\Models\Valtiposvalor', 'val_stipo_val', 'tva_scodigo');
    }

    public function atributos()
    {
        return $this->hasMany('App\Models\tbl_val_atributos', 'clv_svalor', 'val_scodigo');
    }

    public function eventos()
    {
        return $this->hasMany('App\Models\tbl_val_eventos', 'eve_svalor', 'val_scodigo');
    }


}
