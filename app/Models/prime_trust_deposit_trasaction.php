<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_deposit_trasaction extends Model
{
    protected $table = 'prime_trust_deposit_trasaction';

    protected $fillable = [
        'contact_id',
        'account_id',
        'funds_tranfer_id',
        'reference',
        'status',
        'type',
        'amount',
        'currency',
        'comision'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contacto(){
        return $this->hasOne('App\Models\prime_trust_contacts','contact_id','contact_id');
    }
}
