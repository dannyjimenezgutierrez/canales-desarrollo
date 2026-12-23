<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class aud_logs extends Model
{
    use SoftDeletes;

    protected $table = 'aud_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'description',
        'remote_ip',
        'local_ip',
    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
