<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserLog extends Model
{
    use SoftDeletes;
    protected $table = 'users_logs';
    protected $fillable = [
        'user_id',
        'descripcion',
        'modulo',
        'ip',
        'REMOTE_ADDR',
        'REMOTE_PORT',
        'browser_agent',
        'accion',
        'usuario_afectado'
    ];
}
