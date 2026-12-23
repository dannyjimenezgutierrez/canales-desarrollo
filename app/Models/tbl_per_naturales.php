<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_per_naturales
 *
 *
 * Vec_PNat(0) = "per_naturales"
 * Vec_PNat(1) = "per_icodigo"
 * Vec_PNat(2) = "pna_snombre"
 * Vec_PNat(3) = "pna_sapellidos"
 * Vec_PNat(4) = "pna_cecivil"
 * Vec_PNat(5) = "pna_csexo"
 * Vec_PNat(6) = "pna_fnacimiento"
 * Vec_PNat(7) = "pna_fvenc_id"
 * Vec_PNat(8) = "pna_slogin"
 * Vec_PNat(9) = "pna_spwd"
 * Vec_PNat(10)= "pna_semail"
 * Vec_PNat(11)= "pna_scelular"
 * Vec_PNat(12)= "pna_stitulo"
 *
 * @package App\Models
 */
class tbl_per_naturales extends Model
{
    protected $table = "per_naturales";

    protected $connection = 'Quadrahosting_sqlserver';

}
