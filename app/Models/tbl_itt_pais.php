<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_itt_pais
 *
 * VecPais(0) = "zon_paises"
 * VecPais(1) = "zpa_scodigo"
 * VecPais(2) = "zpa_snombre"
 * VecPais(3) = "zpa_sgentilicio"
 * VecPais(4) = "zpa_sinaturales"
 * VecPais(5) = "zpa_sijuridicos"
 * VecPais(6) = "zpa_sddi"
 * VecPais(7) = "zpa_sdivisa"
 * VecPais(8) = "zpa_snombre_ing"
 * VecPais(9) = "zpa_status"
 *
 * @package App\Models
 */
class tbl_itt_pais extends Model
{
    protected $table = "zon_paises";

    protected $primaryKey = "zpa_scodigo";

    protected $valueType = "string";

    protected $connection = 'Quadrahosting_sqlserver';


    public function getZonPaisesAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaScodigoAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSnombreAttribute($value)
    {
        return  ucfirst($value);
    }

    public function getZpaSgentilicioAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSinaturalesAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSijuridicosAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSddiAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSdivisaAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaSnombre_ingAttribute($value)
    {
        return utf8_encode($value);
    }

    public function getZpaStatusAttribute($value)
    {
        return utf8_encode($value);
    }


}
