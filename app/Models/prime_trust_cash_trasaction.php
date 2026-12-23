<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_cash_trasaction extends Model
{
    protected $table = 'prime_trust_cash_trasaction';

    protected $fillable = [
        'trx_number',
        'trx_type',
        'trx_id',
        'trx_contact',
        'trx_amount',
        'trx_account_number',
        'trx_receptor_contact_id',
        'trx_currency',
        'trx_status',
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contacto(){
        return $this->hasOne('App\Models\prime_trust_contacts','contact_id','trx_contact');
    }
    public function contacto2(){
        return $this->hasOne('App\Models\prime_trust_contacts','contact_id','trx_receptor_contact_id');
    }
}
