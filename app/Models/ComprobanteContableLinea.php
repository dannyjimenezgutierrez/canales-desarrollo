<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobanteContableLinea extends Model
{
    protected $table = 'comprobante_contable_lineas';

    protected $fillable = [
        'comprobante_contable_id',
        'orden',
        'codigo_contable',
        'cuenta',
        'debito',
        'credito',
        'cotizacion',
        'descripcion',
    ];

    public function comprobante()
    {
        return $this->belongsTo(
            ComprobanteContable::class,
            'comprobante_contable_id'
        );
    }
}
