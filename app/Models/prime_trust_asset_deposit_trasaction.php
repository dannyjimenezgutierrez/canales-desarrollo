<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_asset_deposit_trasaction extends Model
{
    protected $table = 'prime_trust_asset_deposit_trasaction';

    protected $fillable = [
        'asset_transfers',
        'tranfer_method_id',
        'contact_id',
        'account_id',
        'amount ',
        'status',
        'pagado'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
