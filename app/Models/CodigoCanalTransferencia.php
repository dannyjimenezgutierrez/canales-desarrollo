<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CodigoCanalTransferencia
 *
 * Descripcion por idioma de los canales de transferencia
 *
 * CIDIOMA
 * CCANALTRANSFERENCIA
 * FHASTA
 * FDESDE
 * DESCRIPCION
 * SIGLAS
 * VERSIONCONTROL
 *
 * @package App\Models
 */
class CodigoCanalTransferencia extends Model
{
    protected $table = "TCANALESTRANSFERENCIA";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';

}
