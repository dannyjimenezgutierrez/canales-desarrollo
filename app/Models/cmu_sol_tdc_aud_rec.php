<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Encryption\Encrypter;

class cmu_sol_tdc_aud_rec extends Model
{
    use SoftDeletes;
    protected $table = "cmu_sol_tdc_aud_rec";
    protected $fillable = [
        'user_id',
        'solicitud_id',
        'user_name',
        'canal',
        'action',
        'description',
    ];
    protected $connection = 'Quadrahosting_sqlserver';

}
