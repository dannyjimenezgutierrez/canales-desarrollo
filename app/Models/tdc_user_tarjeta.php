<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class tdc_user_tarjeta extends Model
{
    use SoftDeletes;
    protected $table = 'tdc_user_tarjeta';
    protected $connection = 'Quadrahosting_sqlserver';

}
