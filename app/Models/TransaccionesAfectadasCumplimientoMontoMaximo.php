<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransaccionesAfectadasCumplimientoMontoMaximo extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'transacciones_afectadas_cumplimiento_montos_maximos';

    protected $appends = ['created_at_formatted']; 

    protected $fillable = [
        'created_at', 'updated_at', 'alerta_cumplimiento_monto_maximo_id',  
        'tabla_referencial_nombre', 'tabla_referencial_id'
    ];
    public $timestamps = true;

    public function alertaCumplimiento(){
        return $this->belongsTo(AlertaCumplimientoMontoMaximo::class, 'alerta_cumplimiento_monto_maximo_id', 'id');
    }

    /**
     * Accesor para created_at_formatted
     */
    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y h:i a') : null;
    }
    
}
