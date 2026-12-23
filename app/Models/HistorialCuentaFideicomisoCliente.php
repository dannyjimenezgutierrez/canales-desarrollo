<?php 

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HistorialCuentaFideicomisoCliente extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'historial_cuenta_fideicomiso_cliente';

    protected $fillable = [
        'cuenta_fideicomiso_cliente_id', 'monto', 'fecha_asignacion', 'detalles', 'user_id_assignacion'
    ];

    public $timestamps = true;

    public function cuentaFideicomisoCliente(){
        return $this->belongsTo(CuentaFideicomisoCliente::class, 'cuenta_fideicomiso_cliente_id', 'id');
    }

}