<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class buzon_audit extends Model
{

    use SoftDeletes;

    protected $table = "buzon_audit";

    protected $connection = "Quadrahosting_sqlserver";
}
