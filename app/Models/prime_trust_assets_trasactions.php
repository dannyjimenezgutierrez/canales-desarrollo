<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class prime_trust_assets_trasactions extends Model
{
    use SoftDeletes;

    protected $table = 'prime_trust_assets_trasactions';

    protected $fillable = [
        'trx_quotes_type',
        'trx_quotes_id',
        'trx_quotes_contact',
        'trx_quotes_amount',
        'trx_quotes_w_a',
        'trx_quotes_asset_type',
        'trx_quotes_status'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contacto(){
        return $this->belongsTo('App\Models\prime_trust_contacts','trx_quotes_contact','contact_id');
    }

    public function trades(){
        return $this->belongsTo('App\Models\prime_trust_trade_trasaction','trx_quotes_id','id');
    }
}
