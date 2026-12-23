<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class users_transfers_status extends Model
{
    protected $table = 'users_transfers_status';
    protected $fillable = ['user_id', 'status', 'activo'];
}
