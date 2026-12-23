<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParametroTransaccional extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'parametro_transaccional';

    protected $fillable = [
        'tipo_cliente', 'tipo_transaccion', 'monto_maximo', 'moneda', 'created_by', 'updated_by'
    ];

    public $timestamps = true;

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    protected $appends = ['tipo_cliente_label', 'tipo_transaccion_label'];
    
    /**
     * Accesor para tipo_cliente_label
     */
    public function getTipoClienteLabelAttribute()
    {
        $labels = [
            'N' => 'Natural',
            'J' => 'Jurídico',
        ];
        return $labels[$this->tipo_cliente] ?? $this->tipo_cliente;
    }

    /**
     * Accesor para tipo_transaccion_label
     */
    public function getTipoTransaccionLabelAttribute()
    {
        $labels = [
            'O' => 'Outgoing',
            'I' => 'Incoming',
        ];
        return $labels[$this->tipo_transaccion] ?? $this->tipo_transaccion;
    }
}
