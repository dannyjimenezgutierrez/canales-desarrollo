<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlertaCumplimientoMontoMaximo extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'alerta_cumplimiento_monto_maximo';

    protected $fillable = [
        'created_at', 'updated_at', 'updated_by', 'acceso_cod_cli', 'nombre_cliente', 
        'tipo_alerta_cumplimiento_id', 'estatus_alerta_cumplimiento_id', 
        'parametro_transaccional_id', 'tipo_cliente', 'tipo_transaccion', 'moneda', 
        'monto_maximo', 'fecha_transaccion', 'monto_transaccion', 'cuenta_bancaria', 
        'comentarios', 'notificada'
    ];
    public $timestamps = true;
    protected $casts = [
        'fecha_transaccion' => 'datetime:d/m/Y h:i a',
        'monto' => 'decimal:2',
    ];
    protected $appends = ['tipo_cliente_label', 'tipo_transaccion_label', 'fecha_transaccion_formatted'];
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
    /**
     * Accesor para fecha_transaccion_formatted
     */
    public function getFechaTransaccionFormattedAttribute(){
        return Carbon::parse($this->attributes['fecha_transaccion'])->format('d/m/Y H:i a');
    }

    public function tipoAlerta(){
        return $this->belongsTo(TipoAlertaCumplimiento::class, 'tipo_alerta_cumplimiento_id', 'id');
    }
    public function estatusAlerta(){
        return $this->belongsTo(EstatusAlertaCumplimiento::class, 'estatus_alerta_cumplimiento_id', 'id');
    }
    public function clienteAcceso()
    {
        return $this->belongsTo(Clientesacceso::class, 'acceso_cod_cli', 'acceso_cod_cli');
    }
    public function parametroTransaccional(){
        return $this->belongsTo(ParametroTransaccional::class, 'parametro_transaccional_id', 'id');
    }
}
