<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Tciudades
 *
 *   CIDIOMA        VARCHAR2(3)  not null
 * constraint FKIDICIU
 * references TIDIOMASID,
 * CPAIS          VARCHAR2(3)  not null,
 * CPROVINCIA     VARCHAR2(3)  not null,
 * CCIUDAD        VARCHAR2(6)  not null,
 * FHASTA         TIMESTAMP(6) not null,
 * FDESDE         TIMESTAMP(6) not null,
 * NOMBRE         VARCHAR2(30) not null,
 * SIGLAS         VARCHAR2(3),
 * VERSIONCONTROL NUMBER(22) default 0,
 * CODIGOTELEFONO VARCHAR2(3),
 *
 * @package App\Models
 */
class Tciudades extends Model
{
    protected $table = "TCIUDADES";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
