<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use stdClass;

class HistorialParametroTransaccional extends Model
{
    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'historial_parametro_transaccional';

    protected $fillable = [
        'parametro_transaccional_id', 'user_id', 'operacion', 'data', 'detalles', 'created_at', 'updated_at'
    ];

    public $timestamps = true;

    public function parametroTransaccional(){
        return $this->belongsTo(ParametroTransaccional::class, 'parametro_transaccional_id', 'id');
    }

    protected $casts = [
        'data' => 'json',
    ];

    protected $appends = ['operacion_label', 'created_dmy_hia', 'data_resumen'];

    /**
     * Accesor para operacion_label
     */
    public function getOperacionLabelAttribute()
    {
        $labels = [
            'I' => 'Creación',
            'U' => 'Actualización',
            'D' => 'Eliminación',
        ];
        return $labels[$this->operacion] ?? $this->operacion;
    }

    /**
     * Accesor para created_dmy_hia
     */
    public function getCreatedDmyHiaAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y H:i a') : null;
    }

    /**
     * Accesor para data_resumen
     */
    public function getDataResumenAttribute()
    {
        $dataConverted = json_decode($this->data, true);

        if(json_last_error() === JSON_ERROR_NONE && is_array($dataConverted)){
            $row = new stdClass();
            foreach($dataConverted as $key => $value){
                switch($key){
                    case 'tipo_cliente_label':
                    case 'tipo_transaccion_label':
                    case 'monto_maximo':
                    case 'moneda':
                        if(is_array($value)){
                            $value = json_encode($value);
                        }
                        $row->$key = $value;
                        break;
                    default:
                        break;
                }
            }
            return $row;
        }else{
            return null;
        }  
    }

}
