<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_trn_tipos_transac
 *
 * VecTTR(0) = "trn_tipos_transac"
 * VecTTR(1) = "ttr_scodigo"
 * VecTTR(2) = "ttr_sdivisa"
 * VecTTR(3) = "ttr_stp_valor"
 * VecTTR(4) = "ttr_sdescripcion"
 * VecTTR(5) = "ttr_cgrupogen"
 * VecTTR(6) = "ttr_ctipogen"
 * VecTTR(7) = "ttr_cmanual"
 * VecTTR(8) = "ttr_sxl_libro"
 * VecTTR(9) = "ttr_sxl_macro_delete"
 * VecTTR(10)= "ttr_sxl_macro_change"
 * VecTTR(11)= "ttr_sxl_macro_new"
 * VecTTR(12)= "ttr_sxl_hoja_sql"
 * VecTTR(13)= "ttr_cferiados"
 * VecTTR(14)= "ttr_sdiv_liq"
 * VecTTR(15)= "ttr_scampo_tasa"
 *
 * @package App\Models
 */
class tbl_trn_tipos_transac extends Model
{
    protected $table = "trn_tipos_transac";

    protected $fillable = ['ttr_scodigo', 'ttr_sdivisa', 'ttr_stp_valor', 'ttr_sdescripcion', 'ttr_cgrupogen', 'ttr_ctipogen', 'ttr_cmanual', 'ttr_sxl_libro', 'ttr_sxl_macro_delete', 'ttr_sxl_macro_change', 'ttr_sxl_macro_new', 'ttr_sxl_hoja_sql', 'ttr_cferiados', 'ttr_sdiv_liq', 'ttr_scampo_tasa'];

    protected $connection = 'Quadrahosting_sqlserver';

}
