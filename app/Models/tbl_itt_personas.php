<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_itt_personas
 *
 * per_icodigo     int identity
 * constraint PK_per_personas
 * primary key,
 * per_spais       varchar(4)   not null,
 * per_sid_pais    varchar(20),
 * per_sncorto     varchar(100) not null,
 * per_ctipo       char(1)      not null,
 * per_iresp_relac int,
 * per_iapoderado  int,
 * per_stelefono   varchar(20),
 * per_snotas      varchar(255),
 * per_sid_otro    varchar(20),
 * per_icreador    int,
 * per_fcreacion   datetime,
 * per_especial    nvarchar(1)
 * @package App\Models
 */
class tbl_itt_personas extends Model
{
    protected $table = "per_personas";
    protected $primaryKey = "per_icodigo";
    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = ['per_spais', 'per_sid_pais', 'per_icodigo', 'per_ctipo', 'per_iresp_relac', 'per_iapoderado', 'per_stelefono', 'per_snotas', 'per_sid_otro', 'per_icreador', 'per_fcreacion', 'per_especial', 'per_nombre_ba', 'per_apellido_ba', 'per_tipo_per_ba', 'per_emailofic_ba', 'per_nacionalidad_ba', 'per_correo_ba', 'per_direccion_ba', 'per_accionistas_ba'];

}
