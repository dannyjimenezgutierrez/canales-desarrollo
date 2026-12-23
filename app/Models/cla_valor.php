<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cla_valor extends Model
{
    protected $table = 'cla_valores';

    protected $fillable = [
        'cav_satributo',
        'cav_scodigo',
        'cav_sdescripcion',
        'cav_scal1',
        'cav_scal2',
        'cav_scal3'
    ];
    protected $connection = 'Quadrahosting_sqlserver';
}
