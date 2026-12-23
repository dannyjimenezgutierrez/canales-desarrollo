<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use stdClass;

class HistorialAlertaCumplimientoMontoMaximo extends Model
{
    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'historial_alerta_cumplimiento_monto_maximo';

    protected $fillable = [
        'alerta_cumplimiento_monto_maximo_id', 'user_id', 'operacion', 'data', 
        'detalles', 'created_at', 'updated_at'
    ];

    public $timestamps = true;

    public function alertaCumplimiento(){
        return $this->belongsTo(ParametroTransaccional::class, 'alerta_cumplimiento_monto_maximo_id', 'id');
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
            'I' => 'Creación de alerta',
            'N' => 'Envío de notificación',
            'U' => 'Actualización de datos'
        ];
        return $labels[$this->operacion] ?? $this->operacion;
    }
    /**
     * Accesor para created_dmy_hia
     */
    public function getCreatedDmyHiaAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y h:i a') : null;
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
                    case 'parametro_transaccional_id':
                    case 'tipo_cliente_label':
                    case 'tipo_transaccion_label':
                    case 'monto_maximo':
                    case 'moneda':
                    case 'comentarios':
                    case 'notificada':
                        if(is_array($value)){
                            $value = json_encode($value);
                        }
                        $row->$key = $value;
                        break;
                    case 'tipo_alerta_cumplimiento_id':
                        $tipoAlerta = TipoAlertaCumplimiento::find($value);
                        $row->tipo_alerta_cumplimiento = $tipoAlerta ? $tipoAlerta->nombre : $value;
                        break;
                    case 'estatus_alerta_cumplimiento_id':
                        $estatusAlerta = EstatusAlertaCumplimiento::find($value);
                        $row->estatus_alerta_cumplimiento = $estatusAlerta ? $estatusAlerta->nombre : $value;
                        break;
                    case 'acceso_cod_cli':
                        $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $value)->first();
                        if($clienteAcceso){
                            $persona = TPersona::where('cpersona', $clienteAcceso->cod_cli)->first();
                            $row->cliente = $persona ? $persona->nombre_completo : $value;
                        }else{
                            $row->cliente = $value;
                        }
                        break;
                    case 'transacciones':
                        if(is_array($value)){
                            $transacciones = [];
                            foreach($value as $transacciones){
                                $subRow = new stdClass();
                                foreach($transacciones as $subKey => $subValue){
                                    if($subKey == 'tabla_referencial_nombre'){
                                        $subRow->tabla_referencial_nombre = $subValue;
                                    }
                                    if($subKey == 'tabla_referencial_id'){
                                        $subRow->tabla_referencial_id = $subValue;
                                    }    
                                }
                                $transacciones[] = $subRow;
                            }
                            $row->$key = $transacciones;
                        }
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
