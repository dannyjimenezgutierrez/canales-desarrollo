<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class users_files extends Model
{
    protected $table = 'users_files';
    protected $fillable = ['user', 'transactionId', 'file', 'description', 'message', 'file_size', 'file_type', 'user_id', 'user_name'];
    protected $connection = 'ebanking';
}
