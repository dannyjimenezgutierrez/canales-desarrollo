<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class incoming_aud extends Model
{
    use SoftDeletes;
    protected $table = "incoming_aud";

    protected $fillable = [
        'user_id',
        'transferencia_id',
        'user_name',
        'estatus',
        'action',
        'description',
        'ic_obs_internas',
        'remote_ip',
        'local_ip',
];

    protected $connection = 'Quadrahosting_sqlserver';
}
