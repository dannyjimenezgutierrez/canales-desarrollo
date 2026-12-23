<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_asset_internal_trasaction extends Model
{
    protected $table = 'prime_trust_asset_internal_trasaction';

    protected $fillable = [
        'internal_asset_id',
        'asset_id',
        'amount',
        'acount_id_emisor',
        'acount_id_receptor',
        'reference',
        'status'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
