<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CodigoCanal
 *
 * Codigos de los canales de transferencia asociados a la persona juridica de bancos
 *
 * CPERSONA
 * CCANALTRANSFERENCIA
 * CODIGOBANCO
 * FHASTA
 * FDESDE
 * OBSERVACIONES
 * VERSIONCONTROL
 *
 * @package App\Models
 */
class CodigoCanal extends Model
{
    protected $table = "TJURIDICOCANALESTRANSFERENCIA";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';

}
