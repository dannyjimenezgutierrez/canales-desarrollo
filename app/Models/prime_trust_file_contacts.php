<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_file_contacts extends Model
{
    protected $table = 'prime_trust_file_contacts';

    protected $fillable = [
        'contact_id',
        'file_name',
        'file_route',
        'file_id',
        'file_type',
        'backside'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    public function contact(){
        return $this->belongsTo('App\Models\prime_trust_contacts', 'contact_id', 'id');
    }
}
