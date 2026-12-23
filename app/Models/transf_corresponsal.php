<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class transf_corresponsal extends Model
{
    use SoftDeletes;

    protected $table = "transf_corresponsal";


    protected $connection = 'Quadrahosting_sqlserver';


}
