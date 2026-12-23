<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Tprovincias
 *   CIDIOMA        VARCHAR2(3)  not null
 * constraint FKIDIPROV
 * references TIDIOMASID,
 * CPAIS          VARCHAR2(3)  not null,
 * CPROVINCIA     VARCHAR2(3)  not null,
 * FHASTA         TIMESTAMP(6) not null,
 * FDESDE         TIMESTAMP(6) not null,
 * NOMBRE         VARCHAR2(30) not null,
 * VERSIONCONTROL NUMBER(22) default 0,
 * CODIGOTELEFONO VARCHAR2(3),
 * constraint IPKPROV
 * primary key (CIDIOMA, CPAIS, CPROVINCIA, FHASTA),
 * constraint FKPROVID
 * foreign key (CPAIS, CPROVINCIA) references TPROVINCIASID
 *
 * @package App\Models
 */
class Tprovincias extends Model
{
    protected $table = "TPROVINCIAS";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
