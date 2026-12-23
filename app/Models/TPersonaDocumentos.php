<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


/**
 * Class TPersonaDocumentos
 * @package App\Models
 *
 * cciudad: null
 * cimagen: null
 * comentarios: null
 * cpais: null
 * cpersona: "4866183"
 * cpersona_notaria: null
 * cprovincia: null
 * ctipodocumentopersona: "4"
 * ctipopersona: "JUR"
 * cusuario_entrega: null
 * cusuario_ingreso: "AOLLARVES"
 * cusuario_modificacion: "AOLLARVES"
 * fcaducidad: null
 * fdesde: "2020-10-02 12:11:45"
 * femision: null
 * fentrega: "2020-10-01 00:00:00"
 * fhasta: "2999-12-31 00:00:00"
 * fingreso: "2020-10-02 00:00:00"
 * finscripcion: null
 * fmodificacion: "2020-10-02 00:00:00"
 * notaria: null
 * numeroasiento: null
 * numerodireccion: null
 * numerodocumento: "8 TOMO 138A"
 * numeroficha: null
 * numerohoja: null
 * numeroregistro: null
 * numerotomo: null
 * scomentario: null
 * sdocumentopersona: "1"
 * versioncontrol: "0"
 *
 */
class TPersonaDocumentos extends Model
{
    protected $table = "TPERSONADOCUMENTOS";

    public function persona()
    {
        return $this->belongsTo('\App\Models\TPersona', 'cpersona', 'cpersona');
    }

    public function imagen()
    {
        return $this->belongsTo('\App\Models\Imagenes', 'cimagen', 'cimagen');
    }

    protected $dates = ['fhasta', 'hdesde'];

    protected $connection = 'oracle';
}
