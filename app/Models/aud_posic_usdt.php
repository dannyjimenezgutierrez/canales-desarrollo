<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class aud_posic_usdt extends Model
{
    protected $table = "aud_posic_usdt";

    protected $fillable = [
        'user_id',
        'user_nombre',
        'accion',
        'user_email',
        'id_posic',

    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
