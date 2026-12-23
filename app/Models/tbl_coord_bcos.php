<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_coord_bcos
 *
 *
 * coord_cod           int not null,
 * coord_reg_user      int not null,
 * coord_reg_fch       smalldatetime,
 * coord_moneda        nvarchar(3),
 * coord_benef_nomb    nvarchar(100),
 * coord_benef_dir     nvarchar(500),
 * coord_benef_zipcode nvarchar(20),
 * coord_benef_ciudad  nvarchar(50),
 * coord_benef_pais    nvarchar(50),
 * coord_benef_ref     nvarchar(500),
 * coord_benef_cuenta  nvarchar(50),
 * coord_benef_iban    nvarchar(50),
 * coord_benef_aba     nvarchar(50),
 * coord_benef_swift   nvarchar(50),
 * coord_bco1_nomb     nvarchar(100),
 * coord_bco1_dir      nvarchar(500),
 * coord_bco1_zipcode  nvarchar(20),
 * coord_bco1_ciudad   nvarchar(50),
 * coord_bco1_pais     nvarchar(50),
 * coord_bco1_iban     nvarchar(50),
 * coord_bco1_aba      nvarchar(50),
 * coord_bco1_swift    nvarchar(50),
 * coord_bco2_nomb     nvarchar(100),
 * coord_bco2_dir      nvarchar(500),
 * coord_bco2_zipcode  nvarchar(20),
 * coord_bco2_ciudad   nvarchar(50),
 * coord_bco2_pais     nvarchar(50),
 * coord_bco2_aba      nvarchar(50),
 * coord_bco2_swift    nvarchar(50),
 * coord_status        nvarchar(1),
 * coord_bco2_cuenta   nvarchar(50)
 *
 * @package App\Models
 */
class tbl_coord_bcos extends Model
{
    protected $table = "cmu_coord_bcos";

    protected $primaryKey = 'coord_cod';

    public $timestamps = false;

    protected $fillable = [
        'coord_cod',
        'coord_reg_user',
        'coord_reg_fch',
        'coord_moneda',
        'coord_benef_nomb',
        'coord_benef_dir',
        'coord_benef_zipcode',
        'coord_benef_ciudad',
        'coord_benef_pais',
        'coord_benef_ref',
        'coord_benef_cuenta',
        'coord_benef_iban',
        'coord_benef_aba',
        'coord_benef_swift',
        'coord_bco1_nomb',
        'coord_bco1_dir',
        'coord_bco1_zipcode',
        'coord_bco1_ciudad',
        'coord_bco1_pais',
        'coord_bco1_iban',
        'coord_bco1_aba',
        'coord_bco1_swift',
        'coord_bco2_nomb',
        'coord_bco2_dir',
        'coord_bco2_zipcode',
        'coord_bco2_ciudad',
        'coord_bco2_pais',
        'coord_bco2_aba',
        'coord_bco2_swift',
        'coord_status',
        'coord_bco2_cuenta',
        'coord_bco1_cuenta',
        'cmu_coord_jurisdictions'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

}
