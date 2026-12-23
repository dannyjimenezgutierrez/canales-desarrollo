<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class pm_audit extends Model
{
    use SoftDeletes;
    protected $table = 'pm_audit';

    protected $connection = 'Quadrahosting_sqlserver';
}
