<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class prime_trust_trade_trasaction extends Model
{

    use SoftDeletes;

    protected $table = 'prime_trust_trade_trasaction';

    protected $fillable = [
        'quote_id',
        'amount',
        'amount_usd',
        'status',
        'settled_at',
        'rejected_at',
        'contact_id',
        'fee_amount',
        'execute_at',
        'quote_execute_id',
        'transaction_type',
        'type',
        'trade_id',
        'acreditado'
    ];



    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contacto(){
        return $this->belongsTo('App\Models\prime_trust_contacts','contact_id','id');
    }

    public function general(){
        return $this->hasOne('App\Models\prime_trust_assets_trasactions','id','trx_quotes_id');
    }
}
