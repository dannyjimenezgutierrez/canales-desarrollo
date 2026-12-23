<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_cash_internal_trasaction extends Model
{
    protected $table = 'prime_trust_cash_internal_trasaction';

    protected $fillable = [
        'cash_tranfer_id',
        'from_account_id',
        'to_account_id',
        'status ',
        'amount',
        'currency'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
