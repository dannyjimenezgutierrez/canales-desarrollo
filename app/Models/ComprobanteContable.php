<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobanteContable extends Model
{
    const STATUS_ENTERED = 'ingresado';
    const STATUS_AUTHORIZED = 'autorizado';
    const STATUS_DENIED = 'negado';

    protected $table = 'comprobantes_contables';

    protected $fillable = [
        'numero_core',
        'fecha_contable',
        'concepto',
        'estatus',
        'user_id_carga',
        'user_nombre_carga',
        'user_id_autoriza',
        'user_nombre_autoriza',
        'autorizado_at',
        'mensaje_core',
        'ajustes_json',
    ];

    protected $casts = [
        'fecha_contable' => 'date',
        'autorizado_at' => 'datetime',
    ];

    public function lineas()
    {
        return $this->hasMany(
            ComprobanteContableLinea::class,
            'comprobante_contable_id'
        )->orderBy('orden');
    }

    public function fechaTexto()
    {
        $raw = $this->attributes['fecha_contable'] ?? null;
        if ($raw instanceof \DateTimeInterface) {
            $raw = $raw->format('Y-m-d');
        }

        $fecha = substr(trim((string) $raw), 0, 10);
        if (strlen($fecha) < 10) {
            return $fecha;
        }

        return substr($fecha, 8, 2)
            . '/' . substr($fecha, 5, 2)
            . '/' . substr($fecha, 0, 4);
    }

    public function fechaIso()
    {
        $raw = $this->attributes['fecha_contable'] ?? null;
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        return substr(trim((string) $raw), 0, 10);
    }
}
