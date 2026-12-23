<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_crypto_assets extends Model
{
    protected $table = 'prime_trust_crypto_assets';

    protected $fillable = [
        'asset_id',
        'name',
        'asset_type'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
