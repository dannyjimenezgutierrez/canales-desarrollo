<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class {{class}} extends Model
{
    protected $table = "{{table}}";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        {{fields}}
    ];

}
