<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class pm_transferencias extends Model
{
    use SoftDeletes;
    protected $table = 'pm_transferencias';

    protected $connection = 'Quadrahosting_sqlserver';
}
