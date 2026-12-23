<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class transactions_status extends Model
{
    protected $table = 'transactions_status';
    protected $fillable = ['status', 'name'];
}
