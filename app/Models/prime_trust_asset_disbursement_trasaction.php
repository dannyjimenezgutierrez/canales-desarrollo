<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_asset_disbursement_trasaction extends Model
{
    protected $table = 'prime_trust_asset_disbursement_trasaction';

    protected $fillable = [
        'disbursement_id',
        'tranfer_method_id',
        'amount',
        'contact_id ',
        'account_id',
        'asset_transfer_type',
        'asset_id',
        'asset_transfer_id',
        'status',
        'pagado'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
