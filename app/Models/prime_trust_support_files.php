<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_support_files extends Model
{
    protected $table = 'prime_trust_support_files';
    protected $fillable = ['transactionId', 'file', 'description', 'message'];


    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
