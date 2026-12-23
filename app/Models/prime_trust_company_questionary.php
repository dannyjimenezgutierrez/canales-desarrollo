<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_company_questionary extends Model
{
    protected $table = 'prime_trust_company_questionary';

    protected $fillable = [
        'id_contact',
        'purpose',
        'association',
        'source',
        'account_use',
        'expected_assets',
        'volume',
        'incoming_transactions',
        'outgoing_transactions',
        'pattern',
        'ambit'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
