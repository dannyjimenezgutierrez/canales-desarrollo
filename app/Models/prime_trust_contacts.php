<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class prime_trust_contacts extends Model
{
    use SoftDeletes;

    protected $table = 'prime_trust_contacts';

    protected $fillable = [
        'name',
        'alias',
        'account_id',
        'account_number',
        'contact_id',
        'contact_type',
        'email',
        'date_birth',
        'tax_number',
        'tax_country',
        'region_formation',
        'sex',
        'phone_number',
        'country_phone_number',
        'sms_phone_number',
        'address_street_1',
        'address_street_2',
        'address_postal_code',
        'address_city',
        'address_region',
        'address_country',
        'status',
        'document_id_1',
        'document_id_2',
        'subContact',
        'label'
    ];


    protected $dates = ['date_birth'];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
