<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_clientes
 *
 *
 * Vec_Cli(0) = "compass_clientes"
 * Vec_Cli(1) = "cli_cod"
 * Vec_Cli(2) = "cli_rif"
 * Vec_Cli(3) = "cli_razon"
 * Vec_Cli(4) = "cli_cod_user"
 * Vec_Cli(5) = "cli_fch_reg"
 * Vec_Cli(6) = "cli_tratam"
 * Vec_Cli(7) = "cli_tipo_pers"
 * Vec_Cli(8) = "cli_ofic_dir"
 * Vec_Cli(9) = "cli_ofic_tlf1"
 * Vec_Cli(10)= "cli_ofic_tlf2"
 * Vec_Cli(11)= "cli_ofic_fax"
 * Vec_Cli(12)= "cli_ofic_cdad"
 * Vec_Cli(13)= "cli_ofic_edo"
 * Vec_Cli(14)= "cli_ofic_zip"
 * Vec_Cli(15)= "cli_ofic_tax"
 * Vec_Cli(16)= "cli_rep_ced"
 * Vec_Cli(17)= "cli_rep_tratam"
 * Vec_Cli(18)= "cli_rep_nomb"
 * Vec_Cli(19)= "cli_rep_apell"
 * Vec_Cli(20)= "cli_rep_tlf1"
 * Vec_Cli(21)= "cli_rep_tlf2"
 * Vec_Cli(22)= "cli_cel_tlf"
 * Vec_Cli(23)= "cli_rep_dir"
 * Vec_Cli(24)= "cli_rep_email"
 * Vec_Cli(25)= "cli_rep_sexo"
 * Vec_Cli(26)= "cli_rep_fchnac"
 * Vec_Cli(27)= "cli_rep_cdad"
 * Vec_Cli(28)= "cli_rep_edo"
 * Vec_Cli(29)= "cli_rep_zip"
 * Vec_Cli(30)= "cli_rep_pais"
 * Vec_Cli(31)= "cli_reg_type1"
 * Vec_Cli(32)= "cli_reg_type2"
 * Vec_Cli(33)= "cli_div_dist"
 * Vec_Cli(34)= "cli_cta_bco"
 * Vec_Cli(35)= "cli_cta_aba"
 * Vec_Cli(36)= "cli_cta_calle"
 * Vec_Cli(37)= "cli_cta_cdad"
 * Vec_Cli(38)= "cli_cta_edo"
 * Vec_Cli(39)= "cli_cta_zip1"
 * Vec_Cli(40)= "cli_cta_zip2"
 * Vec_Cli(41)= "cli_cta_name"
 * Vec_Cli(42)= "cli_cta_number"
 * Vec_Cli(43)= "cli_status"
 * Vec_Cli(44)= "cli_eliminado"
 * Vec_Cli(45)= "cli_elim_fch"
 * Vec_Cli(46)= "cli_elim_user_cod"
 * Vec_Cli(47)= "cli_elim_motivo"
 *
 * @package App\Models
 */
class tbl_clientes extends Model
{
    protected $table = "compass_clientes";

    protected $connection = 'FMBus_Generico';

}
