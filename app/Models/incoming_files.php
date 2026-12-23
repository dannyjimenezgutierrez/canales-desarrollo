<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class incoming_files extends Model
{

    use SoftDeletes;
    protected $table = 'incoming_files';
    protected $fillable = ['user', 'transactionId', 'file', 'description', 'message', 'file_size', 'file_type', 'user_id', 'user_name', 'path'];
    protected $connection = 'Quadrahosting_sqlserver';
}
