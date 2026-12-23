<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_crypto_tranfer_method extends Model
{
    protected $table = 'prime_trust_crypto_tranfer_method';

    protected $fillable = [
        'label',
        'tranfer_method_id',
        'contact_id',
        'account_id',
        'asset_transfer_type',
        'asset_id',
        'wallet_address',
        'transfer_direction'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contact(){
        return $this->belongsTo('App\Models\prime_trust_contacts','contact_id','contact_id');
    }
}
