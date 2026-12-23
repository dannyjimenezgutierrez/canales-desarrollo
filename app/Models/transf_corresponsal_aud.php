<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class transf_corresponsal_aud extends Model
{
    use SoftDeletes;
    protected $table = "transf_corresponsal_aud";

    protected $fillable = [
        'user_id',
        'transferencia_id',
        'user_name',
        'estatus',
        'action',
        'description',
        'remote_ip',
        'local_ip',
];

    protected $connection = 'Quadrahosting_sqlserver';
}
