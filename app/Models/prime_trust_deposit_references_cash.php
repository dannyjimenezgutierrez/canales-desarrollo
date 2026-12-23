<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_deposit_references_cash extends Model
{
    protected $table = 'prime_trust_deposit_references_cash';

    protected $fillable = [
        'contact_id ',
        'account_id',
        'reference',
        'reference_id'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contact(){
        return $this->belongsTo('App\Models\prime_trust_contacts','contact_id','contact_id');
    }

}
