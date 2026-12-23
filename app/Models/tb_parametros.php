<?php

namespace App\Models;

use App\DTOs\ParametrosGastosAdministrativoData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class tb_parametros extends Model
{
    use SoftDeletes;

    protected $table = 'tb_parametros';

     /**
     * Accesor: Se ejecuta automáticamente al acceder a $modelo->valor
     * Convierte el JSON de la BD a tu clase ParametrosGastosAdministrativoData.
     * * @param  string|null  $value
     * @return ParametrosGastosAdministrativoData
     */
    public function getValorAttribute($value)
    {
        // CONDICIÓN: Si el código NO es el específico, se devuelve el valor original (string o null)
        if (($this->attributes['codigo'] ?? null) !== 'trxmanual.gastosadministrativos.cliente') {
            return $value;
        }

        // Si el valor es nulo en la BD, se devuvelve una estructura vacía
        if (is_null($value)) {
            return new ParametrosGastosAdministrativoData([]);
        }

        $decoded = json_decode($value, true);

        // Retorna la instancia de la clase DTO
        return new ParametrosGastosAdministrativoData(is_array($decoded) ? $decoded : []);
    }

    /**
     * Mutador: Se ejecuta automáticamente al asignar $modelo->valor = ...
     * Convierte tu clase ParametrosGastosAdministrativoData a JSON string para guardar en la BD.
     * * @param  mixed  $value
     * @return void
     */
    public function setValorAttribute($value)
    {
        // CONDICIÓN: Si el código NO es el específico, se guarda el valor tal cual
        // Nota: Al crear registros nuevos, hay que asegurarse de setear 'codigo' antes que 'valor'
        if (($this->attributes['codigo'] ?? null) !== 'trxmanual.gastosadministrativos.cliente') {
            $this->attributes['valor'] = $value;
            return;
        }
        
        // Si intentan guardar null, guardamos null en la BD
        if (is_null($value)) {
            $this->attributes['valor'] = null;
            return;
        }

        // Si se pasa la instancia de la clase, se convierte a array
        // Si se pasa un array directo, se usa tal cual
        $data = $value instanceof ParametrosGastosAdministrativoData ? $value->toArray() : $value;

        // Serialización a JSON asegurando que las tildes/ñ se guarden bien
        $this->attributes['valor'] = json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
