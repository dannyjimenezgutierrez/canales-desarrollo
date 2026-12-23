<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Encryption\Encrypter;

class cmu_sol_tdc_recarga extends Model
{
    use SoftDeletes;
    protected $table = "cmu_sol_tdc_recarga";
    protected $connection = 'Quadrahosting_sqlserver';
    
}
