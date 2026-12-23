<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupApp extends Model
{
    protected $table = "groups_apps";
    protected $fillable = ['group_id', 'app_id'];
}
