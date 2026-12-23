<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class tdc_solicitud extends Model
{
    use SoftDeletes;
    protected $table = 'tdc_solicitud';
    protected $connection = 'Quadrahosting_sqlserver';

}
