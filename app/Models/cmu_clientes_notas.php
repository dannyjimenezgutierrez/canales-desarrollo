<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cmu_clientes_notas extends Model
{
    protected $table = "cmu_clientes_notas";

    protected $fillable = ['cliente_id', 'titulo', 'texto'];

    protected $connection = 'Quadrahosting_sqlserver';

    public function cliente()
    {
        return $this->belongsTo('App\Models\TPersona', 'cliente_id', 'CPERSONA');
    }
}
