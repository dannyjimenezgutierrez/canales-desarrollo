<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class aud_transf extends Model
{
    protected $table = "aud_transf";

    protected $fillable = [
        'user_id',
        'transferencia_id',
        'user_name',
        'estatus',
        'action',
        'description',
        'tran_obs_internas',
        'remote_ip',
        'local_ip',
        'aud_transf',
];

    protected $connection = 'Quadrahosting_sqlserver';
}
