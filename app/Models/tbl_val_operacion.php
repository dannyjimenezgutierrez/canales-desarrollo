<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_val_operacion
 *
 * VecValOper(0) = "val_operacion"
 * VecValOper(1) = "opv_inumop"
 * VecValOper(2) = "opv_svalor"
 * VecValOper(3) = "opv_stp_tran"
 * VecValOper(4) = "opv_sestado"
 * VecValOper(5) = "opv_foperacion"
 * VecValOper(6) = "opv_fvalor"
 * VecValOper(7) = "opv_imercado"
 * VecValOper(8) = "opv_icorr_compra"
 * VecValOper(9) = "opv_icorr_venta"
 * VecValOper(10)= "opv_id_evento"
 * VecValOper(11)= "opv_inumop_originador"
 * VecValOper(12)= "opv_imov_tes"
 * VecValOper(13)= "opv_freg_emisor"
 * VecValOper(14)= "opv_ireg_emisor"
 * VecValOper(15)= "opv_fliq"
 * VecValOper(16)= "opv_monto_mercado"
 * VecValOper(17)= "opv_cvcartera"
 * VecValOper(18)= "opv_cccartera"
 * VecValOper(19)= "opv_icomprador"
 * VecValOper(20)= "opv_ivendedor"
 * VecValOper(21)= "opv_dcantidad"
 * VecValOper(22)= "opv_dprecio"
 * VecValOper(23)= "opv_mint_vencidos"
 * VecValOper(24)= "opv_mbruto"
 * VecValOper(25)= "opv_dmonto1"
 * VecValOper(26)= "opv_dmonto2"
 * VecValOper(27)= "opv_dmonto3"
 * VecValOper(28)= "opv_dmonto4"
 * VecValOper(29)= "opv_dmonto5"
 * VecValOper(30)= "opv_fecha1"
 * VecValOper(31)= "opv_fecha2"
 * VecValOper(32)= "opv_fecha3"
 * VecValOper(33)= "opv_fecha4"
 * VecValOper(34)= "opv_fecha5"
 * VecValOper(35)= "opv_iasiento"
 * VecValOper(36)= "opv_icust_compra"
 * VecValOper(37)= "opv_icust_venta"
 * VecValOper(38)= "opv_svalatr"
 * VecValOper(39)= "opv_snumopm"
 * VecValOper(40)= "opv_ctp_gen"
 * VecValOper(41)= "opv_dmonto6"
 * VecValOper(42)= "opv_suid"
 *
 * @package App\Models
 */
class tbl_val_operacion extends Model
{
    protected $table = "val_operacion";
    protected $primaryKey = "opv_inumop";
    protected $fillable = [
        'opv_svalor',
        'opv_stp_tran',
        'opv_sestado',
        'opv_foperacion',
        'opv_fvalor',
        'opv_imercado',
        'opv_icorr_compra',
        'opv_icorr_venta',
        'opv_id_evento',
        'opv_inumop_originador',
        'opv_imov_tes',
        'opv_freg_emisor',
        'opv_ireg_emisor',
        'opv_fliq',
        'opv_monto_mercado',
        'opv_cvcartera',
        'opv_cccartera',
        'opv_icomprador',
        'opv_ivendedor',
        'opv_dcantidad',
        'opv_dprecio',
        'opv_mint_vencidos',
        'opv_mbruto',
        'opv_dmonto1',
        'opv_dmonto2',
        'opv_dmonto3',
        'opv_dmonto4',
        'opv_dmonto5',
        'opv_fecha1',
        'opv_fecha2',
        'opv_fecha3',
        'opv_fecha4',
        'opv_fecha5',
        'opv_iasiento',
        'opv_icust_compra',
        'opv_icust_venta',
        'opv_svalatr',
        'opv_snumopm',
        'opv_ctp_gen',
        'opv_dmonto6',
        'opv_suid',
    ];
    protected $connection = 'Quadrahosting_sqlserver';

    public function titulo()
    {
        return $this->belongsTo('App\Models\tbl_val_valores', 'opv_svalor', 'val_scodigo');
    }

    public function transacciones()
    {
        return $this->hasMany('App\Models\tbl_val_transaccion', 'trv_inumopv', 'opv_inumop');
    }

    public function comprador()
    {
        return $this->belongsTo('\App\Models\adm_carteras', "opv_icomprador", "car_inumero");
    }

    public function vendedor()
    {
        return $this->belongsTo('\App\Models\adm_carteras', "opv_ivendedor", "car_inumero");
    }

    public function custodio_compra()
    {
        return $this->belongsTo('\App\Models\tbl_cus_cuentas', "opv_icust_compra", "cus_icuenta");
    }

    public function custodio_venta()
    {
        return $this->belongsTo('\App\Models\tbl_cus_cuentas', "opv_icust_venta", "cus_icuenta");
    }

}
