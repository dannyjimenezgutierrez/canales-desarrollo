<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_webhook_logs extends Model
{
    protected $table = 'prime_trust_webhook_logs';

    protected $fillable = [
        'respuesta'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
