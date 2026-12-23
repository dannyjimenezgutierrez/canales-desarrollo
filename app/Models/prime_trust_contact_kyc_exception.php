<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class prime_trust_contact_kyc_exception extends Model
{
    use SoftDeletes;

    protected $table = 'prime_trust_contact_kyc_exception';

    protected $fillable = [
        'exception',
        'description',
        'contact_id'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
