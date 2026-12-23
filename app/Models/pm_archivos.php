<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class pm_archivos extends Model
{
    use SoftDeletes;
    protected $table = 'pm_archivos';

    protected $connection = 'Quadrahosting_sqlserver';
}
