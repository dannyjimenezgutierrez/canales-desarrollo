<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prime_trust_audit extends Model
{
    protected $table = "prime_trust_audit";

    protected $primaryKey = "id";

    protected $fillable = [
        'user_id',
        'accion',
        'ip',
        'id_tranfer',
        'user_nombre',
        'user_email',
        'estatus',
        'tipo_tranfer',
        'tipo_transac',
    ];


    protected $connection = 'Quadrahosting_sqlserver';

}
