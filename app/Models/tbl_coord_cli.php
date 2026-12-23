<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_coord_cli
 *
 * coord2_cod       int identity
 * constraint PK_cmu_coord_cli
 * primary key,
 * coord2_cod_cli   int,
 * coord2_cod_coord int
 *
 * @package App\Models
 */
class tbl_coord_cli extends Model
{
    protected $table = "cmu_coord_cli";

    protected $primaryKey = "coord2_cod";

    protected $fillable = ['coord2_cod_cli','coord2_cod_coord'];

    public $timestamps = false;

    protected $connection = 'Quadrahosting_sqlserver';

}
