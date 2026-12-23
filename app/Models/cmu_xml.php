<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class cmu_xml extends Model
{
    protected $table = "cmu_xml";

    protected $primaryKey = "xml_cod";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = [
        'xml_cod',
        'xml_lista_cod',
        'xml_uid',
        'xml_nombres',
        'xml_apellidos',
        'xml_tipo_pers',
        'xml_pais',
        'xml_alias',
        'xml_fch_reg'
    ];

    public $timestamps = false;

}
