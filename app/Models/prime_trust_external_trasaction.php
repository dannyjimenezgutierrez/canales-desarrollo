<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_external_trasaction extends Model
{
    protected $table = 'prime_trust_external_trasaction';

    protected $fillable = [
        'funds_tranfer_id',
        'contact_id',
        'bank_account_name',
        'bank_account_number ',
        'routing_number',
        'type',
        'disbursements_id',
        'amount',
        'currency',
        'reference',
        'status',
        'funds_tranfer_outgoing_id',
        'authorization_id'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
