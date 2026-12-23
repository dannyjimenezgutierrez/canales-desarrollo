<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


/**
 * Class Tpaises
 *
 *   CIDIOMA            VARCHAR2(3)  not null
 * CPAIS              VARCHAR2(3)  not null
 * FHASTA             TIMESTAMP(6) not null,
 * FDESDE             TIMESTAMP(6) not null,
 * DESCRIPCION        VARCHAR2(30) not null,
 * NACIONALIDAD       VARCHAR2(30),
 * SIGLAS             VARCHAR2(5),
 * CODIGOAREA         NUMBER(4),
 * SIGLASNACIONALIDAD VARCHAR2(5),
 * VERSIONCONTROL     NUMBER(22) default 0,
 *
 *
 * @package App\Models
 */
class Tpaises extends Model
{
    protected $table = "TPAISES";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
