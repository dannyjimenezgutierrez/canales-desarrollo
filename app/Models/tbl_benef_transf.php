<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_benef_transf
 *
 * Vec_Benef(0) = "cmu_benef_transf"
 * Vec_Benef(1) = "benef_cod"
 * Vec_Benef(2) = "benef_cod_cli"
 * Vec_Benef(3) = "benef_fch_reg"
 * Vec_Benef(4) = "benef_benef_nomb"
 * Vec_Benef(5) = "benef_benef_dir"
 * Vec_Benef(6) = "benef_benef_cta"
 * Vec_Benef(7) = "benef_bco1_nomb"
 * Vec_Benef(8) = "benef_bco1_dir"
 * Vec_Benef(9) = "benef_bco1_pais"
 * Vec_Benef(10)= "benef_bco1_ciudad"
 * Vec_Benef(11)= "benef_bco1_zipcode"
 * Vec_Benef(12)= "benef_bco1_cta"
 * Vec_Benef(13)= "benef_bco1_iban"
 * Vec_Benef(14)= "benef_bco1_aba"
 * Vec_Benef(15)= "benef_bco1_swift"
 * Vec_Benef(16)= "benef_bco2_nomb"
 * Vec_Benef(17)= "benef_bco2_dir"
 * Vec_Benef(18)= "benef_bco2_pais"
 * Vec_Benef(19)= "benef_bco2_ciudad"
 * Vec_Benef(20)= "benef_bco2_zipcode"
 * Vec_Benef(21)= "benef_bco2_aba"
 * Vec_Benef(22)= "benef_bco2_swift"
 * Vec_Benef(23)= "benef_benef_mail"
 * Vec_Benef(24)= "benef_benef_rif"
 *
 * @package App\Models\
 */
class tbl_benef_transf extends Model
{

    protected $table = "cmu_benef_transf";

    protected $primaryKey = "benef_cod";

    public $incrementing = true;

    public $timestamps = false;

    protected $connection = 'Quadrahosting_sqlserver';


    public function getBenefBenefNombAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBenefDirAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBenefCtaAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1NombAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1DirAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1PaisAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1CiudadAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1ZipcodeAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1CtaAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1IbanAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1AbaAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco1SwiftAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2NombAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2DirAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2PaisAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2CiudadAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2ZipcodeAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2AbaAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBco2SwiftAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBenefMailAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getBenefBenefRifAttribute($value)
    {
        return utf8_encode($value);
    }





    public function setBenefBenefNombAttribute($value)
    {
        $this->attributes['benef_benef_nomb'] =  utf8_decode($value);
    }

    public function setBenefBenefDirAttribute($value)
    {
        $this->attributes['benef_benef_dir'] =  utf8_decode($value);;
    }

    public function setBenefBenefCtaAttribute($value)
    {
        $this->attributes['benef_benef_cta'] =  utf8_decode($value);;
    }

    public function setBenefBco1NombAttribute($value)
    {
        $this->attributes['benef_bco1_nomb'] =  utf8_decode($value);;
    }

    public function setBenefBco1DirAttribute($value)
    {
        $this->attributes['benef_bco1_dir'] =  utf8_decode($value);;
    }

    public function setBenefBco1PaisAttribute($value)
    {
        $this->attributes['benef_bco1_pais'] =  utf8_decode($value);;
    }

    public function setBenefBco1CiudadAttribute($value)
    {
        $this->attributes['benef_bco1_ciudad'] =  utf8_decode($value);;
    }

    public function setBenefBco1ZipcodeAttribute($value)
    {
        $this->attributes['benef_bco1_zipcode'] =  utf8_decode($value);;
    }

    public function setBenefBco1CtaAttribute($value)
    {
        $this->attributes['benef_bco1_cta'] =  utf8_decode($value);;
    }

    public function setBenefBco1IbanAttribute($value)
    {
        $this->attributes['benef_bco1_iban'] =  utf8_decode($value);;
    }

    public function setBenefBco1AbaAttribute($value)
    {
        $this->attributes['benef_bco1_aba'] =  utf8_decode($value);;
    }

    public function setBenefBco1SwiftAttribute($value)
    {
        $this->attributes['benef_bco1_swift'] =  utf8_decode($value);;
    }

    public function setBenefBco2NombAttribute($value)
    {
        $this->attributes['benef_bco2_nomb'] =  utf8_decode($value);;
    }

    public function setBenefBco2DirAttribute($value)
    {
        $this->attributes['benef_bco2_dir'] =  utf8_decode($value);;
    }

    public function setBenefBco2PaisAttribute($value)
    {
        $this->attributes['benef_bco2_pais'] =  utf8_decode($value);;
    }

    public function setBenefBco2CiudadAttribute($value)
    {
        $this->attributes['benef_bco2_ciudad'] =  utf8_decode($value);;
    }

    public function setBenefBco2ZipcodeAttribute($value)
    {
        $this->attributes['benef_bco2_zipcode'] =  utf8_decode($value);;
    }

    public function setBenefBco2AbaAttribute($value)
    {
        $this->attributes['benef_bco2_aba'] =  utf8_decode($value);;
    }

    public function setBenefBco2SwiftAttribute($value)
    {
        $this->attributes['benef_bco2_swift'] =  utf8_decode($value);;
    }

    public function setBenefBenefMailAttribute($value)
    {
        $this->attributes['benef_benef_mail'] =  utf8_decode($value);;
    }

    public function setBenefBenefRifAttribute($value)
    {
        $this->attributes['benef_benef_rif'] =  utf8_decode($value);;
    }


}
