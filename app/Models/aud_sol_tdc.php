<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class aud_sol_tdc extends Model
{
    protected $table = "aud_sol_tdc";

    protected $fillable = [
        'user_id',
        'user_name',
        'description',
        'status',
        'num_tdc',
        'description',
        'name_cli',
        'sol_id',
        'cod_cb'
    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
