<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsersGroup extends Model
{
    protected $table = "users_groups";

    protected $fillable = ['group_id', 'user_id'];
}
