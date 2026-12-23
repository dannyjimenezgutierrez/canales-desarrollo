<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_precios_ejec
 *
 * pre1_cod     int not null
 * constraint PK_cmu_precios_ejec
 * primary key,
 * pre1_fecha   datetime,
 * pre1_company nvarchar(1),
 * pre1_fecha2  date
 *
 * @package App\Models
 */
class tbl_precios_ejec extends Model
{
    protected $table = "cmu_precios_ejec";

    protected $fillable = [
        'pre1_cod',
        'pre1_fecha',
        'pre1_company',
        'pre1_fecha2'
    ];

    protected $primaryKey = 'pre1_cod';

    public $timestamps = false;

    protected $connection = 'Quadrahosting_sqlserver';

}
