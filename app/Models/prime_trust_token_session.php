<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_token_session extends Model
{
    protected $table = 'prime_trust_token_session';

    protected $fillable = [
        'token'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
