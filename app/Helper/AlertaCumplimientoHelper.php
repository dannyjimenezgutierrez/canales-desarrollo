<?php

namespace App\Helper;

use App\Extentions\Constants;
use App\Extentions\Utils;
use App\Mail\AlertaCumplimiento;
use App\Models\AlertaCumplimientoMontoMaximo;
use App\Models\HistorialAlertaCumplimientoMontoMaximo;
use App\Models\incoming;
use App\Models\ParametroTransaccional;
use App\Models\tb_parametros;
use App\Models\tbl_sol_transf;
use App\Models\TransaccionesAfectadasCumplimientoMontoMaximo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AlertaCumplimientoHelper
{

    public static $modulo = "AlertasMontosMaximos";
    public static $enablePrintDebug = false;

    /**
     * Esta función deberá ejecutar la tarea de ejecutar las alertas de Parámetros de Cumplimiento
     * Individuales
     */
    public static function verifyMontosMaximosIndividuales($startRange, $endRange, $userId = null){
        try{

            // Consulta de parámetros activos.
            $currentsParametros = ParametroTransaccional::get();

            $matrizDeAlertas = [];
            $i = 0;

            foreach($currentsParametros as $cp){
                switch($cp->tipo_transaccion){
                    case Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING:

                        $outgoingFound = tbl_sol_transf::select(DB::raw('
                                cmu_sol_transf.tran_cod,
                                cmu_sol_transf.created_at,
                                cmu_sol_transf.tran_cod,
                                cmu_sol_transf.tran_ccuenta,
                                cmu_sol_transf.tran_benef_cta,
                                cmu_sol_transf.tran_tipo_transf,
                                cmu_sol_transf.tran_prop_otros,
                                cmu_sol_transf.tran_benef_nomb,
                                cmu_sol_transf.tran_fch_valor,
                                cmu_sol_transf.tran_monto,
                                cmu_sol_transf.tran_moneda,
                                cmu_sol_transf.tran_bco1_nomb,
                                cmu_sol_transf.tran_bco2_nomb,
                                cmu_sol_transf.tran_status,
                                cmu_sol_transf.tran_refer,
                                cmu_sol_transf.tran_cod_cli,
                                cmu_sol_transf.tran_anulada_motivo,
                                cmu_sol_transf.tran_bco1_iban,
                                cmu_sol_transf.tran_bco1_aba,
                                cmu_sol_transf.tran_bco1_swift,
                                cmu_sol_transf.tran_bco2_aba,
                                cmu_sol_transf.tran_bco2_swift,
                                cmu_sol_transf.tran_bco1_pais,
                                cmu_sol_transf.tran_benef_dpago,
                                cmu_sol_transf.tran_icustodio,
                                cmu_sol_transf.cli_bncmiga_id,
                                cmu_sol_transf.cli_bncmiga_name,
                                cmu_sol_transf.tran_refer_core,
                                cmu_sol_transf.tran_benef_dir,
                                cmu_sol_transf.tran_bco1_dir,
                                cmu_sol_transf.tran_bco1_country,
                                cmu_sol_transf.tran_benef_country,
                                cust.per_sncorto as corresponsal,
                                per_personas.per_sncorto,
                                per_personas.per_ctipo
                                '
                            ))
                            ->with('aud_T')
                            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                            ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                            ->whereBetween('cmu_sol_transf.created_at', [$startRange, $endRange])
                            ->where('cmu_sol_transf.tran_monto', '>=', $cp->monto_maximo)
                            ->where('cmu_sol_transf.tran_moneda', $cp->moneda)
                            ->where('per_personas.per_ctipo', $cp->tipo_cliente)
                            // ->where('cmu_sol_transf.tran_status', '!=', '9')
                            ->get();

                        $outgoingFoundNonDuplicated = [];
                        foreach($outgoingFound as $of){

                            // prevenir duplicado.
                            $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $of->tran_cod)
                                ->exists();

                            if(!$checkTransaccionesGuardadas){
                                    $clienteSql = "
                                    SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                    FROM TPERSONA PER
                                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                        AND CU.FHASTA = FNCFHASTA()
                                        AND CU.CCUENTA LIKE '4%'
                                        AND CU.CESTATUSCUENTA = '002'
                                    WHERE PER.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA = '{$of->tran_ccuenta}'
                                ";
                                $cliente = DB::connection("oracle")->select($clienteSql);
                                if(count($cliente) > 0){
                                    $of->core_acceso_cod_cli = $cliente[0]->core_acceso_cod_cli;
                                    $of->core_acceso_nombres = $cliente[0]->core_acceso_nombres;
                                    $of->core_tipo_persona = $cliente[0]->tipo_persona;
                                }else{
                                    $of->core_acceso_cod_cli = null;
                                    $of->acceso_nombres = null;
                                    $of->core_tipo_persona = null;
                                }
                                $outgoingFoundNonDuplicated[] = $of;
                            }

                            
                        }

                        $matrizDeAlertas[$i++] = [
                            'parametroTransaccional' => $cp,
                            'outgoingFound' => $outgoingFoundNonDuplicated,
                            'foundAlert' => count($outgoingFound) > 0 ? true :  false,
                            'type' => Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL
                        ];

                        break;
                    case Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING:

                        # SQL Emunación
                        // SELECT * FROM ebanking_new.incoming WHERE created_at BETWEEN '2025-07-29 00:00:00' and NOW() AND ic_monto >= 10.00 AND ic_moneda = 'USD' ORDER BY created_at DESC;


                        $incomingsFoundPrefilted = incoming::whereBetween('created_at', [$startRange, $endRange])
                            ->where('ic_monto', '>=', $cp->monto_maximo)
                            ->where('ic_moneda', $cp->moneda)
                            ->get();

                        $incomingsFound = [];
                        foreach($incomingsFoundPrefilted as $ifp){

                            // prevenir duplicado.
                            $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $ifp->id)
                                ->exists();

                            if(!$checkTransaccionesGuardadas){

                                $cliente = DB::connection("oracle")->select("
                                    SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                    FROM TPERSONA PER
                                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                        AND CU.FHASTA = FNCFHASTA()
                                        AND CU.CCUENTA LIKE '4%'
                                        AND CU.CESTATUSCUENTA = '002'
                                    WHERE PER.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA = '{$ifp->ic_cuenta_cli}'
                                ");
                                if(count($cliente) > 0 ){
                                    if($cliente[0]->tipo_persona == 'JUR'){
                                        $ifp->core_tipo_persona = 'J';
                                    }else{
                                        $ifp->core_tipo_persona = 'N';
                                    }
                                }
                                if($cp->tipo_cliente == $ifp->core_tipo_persona){
                                    $incomingsFound[] = $ifp;
                                }
                            }
                            
                        }

                        $matrizDeAlertas[$i++] = [
                            'parametroTransaccional' => $cp,
                            'incomingsFound' => $incomingsFound,
                            'foundAlert' => count($incomingsFound) > 0 ? true :  false,
                            'type' => Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL
                        ];

                        break;
                    default:
                        break;
                }
            }

            return $matrizDeAlertas;
        } catch (\Exception $e){
            Utils::MakeLog(
                self::$modulo, 'Error en la busqueda de alertas según parámetros transaccionales',
                "Error en la busqueda de alertas según parámetros transaccionales: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $userId
            );
        }
    }

    /**
     * Esta función deberá ejecutar la tarea de ejecutar las alertas de Parámetros de Cumplimiento
     * de acumulado por rango de tiempo (para el acumulado diario)
     */
    public static function verifyMontosMaximosAcumulado($startRange, $endRange, $userId = null)
    {
        try{

            // Consulta de parámetros activos.
            $currentsParametros = ParametroTransaccional::get();

            $matrizDeAlertas = [];
            $i = 0;

            foreach($currentsParametros as $cp){

                switch($cp->tipo_transaccion){
                    case Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING:

                        $accumulateSql = "";

                        // AGRUPAR LOS CLIENTES
                        $clientesAcumuladosFoundsPrefilteredSql = "
                            SELECT
                                T.tran_ccuenta,
                                SUM(T.tran_monto) AS tran_monto,
                                T.tran_moneda,
                                T.tran_cod_cli,
                                P.per_sncorto,
                                P.per_ctipo
                            FROM ebanking_new.cmu_sol_transf T
                            INNER JOIN ebanking_new.per_personas P ON P.per_icodigo = T.tran_cod_cli
                            WHERE
                                T.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                                AND T.tran_moneda = '{$cp->moneda}'
                                AND P.per_ctipo = '{$cp->tipo_cliente}'
                                AND T.tran_monto < {$cp->monto_maximo}
                            GROUP BY
                                T.tran_ccuenta,
                                T.tran_moneda,
                                T.tran_cod_cli,
                                P.per_sncorto,
                                P.per_ctipo
                            HAVING
                                SUM(T.tran_monto) >= {$cp->monto_maximo}
                        ";
                        $clientesAcumuladosFoundsPrefiltered = DB::select($clientesAcumuladosFoundsPrefilteredSql);

                        $accumulateSql .= "clientesAcumuladosFoundsPrefilteredSql:<pre>{$clientesAcumuladosFoundsPrefilteredSql}</pre>";

                        // LISTAR TODAS LAS TRANSACCIONES
                        $outgoingsFoundSql = "
                            SELECT
                                T.tran_cod,
                                T.created_at,
                                T.tran_ccuenta,
                                T.tran_benef_cta,
                                T.tran_monto AS tran_monto,
                                SUM(T.tran_monto) OVER (PARTITION BY T.tran_ccuenta) AS tran_monto_acumulado, -- Monto total de la cuenta
                                T.tran_moneda,
                                T.tran_status,
                                T.tran_cod_cli,
                                T.tran_icustodio,
                                P.per_sncorto,
                                P.per_ctipo
                            FROM
                                ebanking_new.cmu_sol_transf T
                            INNER JOIN ebanking_new.per_personas P ON P.per_icodigo = T.tran_cod_cli
                            WHERE 1
                            AND T.tran_ccuenta IN (
                                    SELECT
                                        IT.tran_ccuenta
                                    FROM ebanking_new.cmu_sol_transf IT
                                    INNER JOIN ebanking_new.per_personas IP ON IP.per_icodigo = IT.tran_cod_cli
                                    WHERE
                                        IT.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                                        AND IT.tran_moneda = '{$cp->moneda}'
                                        AND IP.per_ctipo = '{$cp->tipo_cliente}'
                                        AND IT.tran_monto < {$cp->monto_maximo}
                                    GROUP BY
                                        IT.tran_ccuenta,
                                        IT.tran_moneda,
                                        IP.per_ctipo
                                    HAVING
                                        SUM(IT.tran_monto)  >= {$cp->monto_maximo}
                                )
                            AND T.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                            AND T.tran_moneda = '{$cp->moneda}'
                            AND P.per_ctipo = '{$cp->tipo_cliente}'
                            AND T.tran_monto < {$cp->monto_maximo}
                            GROUP BY
                                T.tran_cod,
                                T.created_at,
                                T.tran_ccuenta,
                                T.tran_benef_cta,
                                T.tran_moneda,
                                T.tran_status,
                                T.tran_cod_cli,
                                T.tran_icustodio,
                                P.per_sncorto,
                                P.per_ctipo
                            ORDER BY T.tran_ccuenta ASC, T.created_at ASC
                        ";
                        $outgoingsFound = DB::select($outgoingsFoundSql);

                        $accumulateSql .= "outgoingsFoundSql:<pre>{$outgoingsFoundSql}</pre>";

                        $outgoingsFoundNonDuplicated = [];

                        foreach($outgoingsFound as $of){

                            // prevenir duplicado.
                            $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $of->tran_cod)
                                ->exists();

                            if(!$checkTransaccionesGuardadas){
                                
                                $clienteSql = "
                                    SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                    FROM TPERSONA PER
                                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                        AND CU.FHASTA = FNCFHASTA()
                                        AND CU.CCUENTA LIKE '4%'
                                        AND CU.CESTATUSCUENTA = '002'
                                    WHERE PER.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA = '{$of->tran_ccuenta}'
                                ";
                                $cliente = DB::connection("oracle")->select($clienteSql);

                                $accumulateSql .= "clienteSql:<pre>{$clienteSql}</pre>";

                                if(count($cliente) > 0){
                                    $of->core_acceso_cod_cli = $cliente[0]->core_acceso_cod_cli;
                                    $of->core_acceso_nombres = $cliente[0]->core_acceso_nombres;
                                    $of->core_tipo_persona = $cliente[0]->tipo_persona;
                                }else{
                                    $of->core_acceso_cod_cli = null;
                                    $of->acceso_nombres = null;
                                    $of->core_tipo_persona = null;
                                }
                                $outgoingsFoundNonDuplicated[] = $of;
                            }
                        }
                        $clientesAcumuladosFounds = [];
                        foreach($clientesAcumuladosFoundsPrefiltered as $cafp){
                            $clienteSql = "
                                SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                FROM TPERSONA PER
                                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                    AND CU.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA LIKE '4%'
                                    AND CU.CESTATUSCUENTA = '002'
                                WHERE PER.FHASTA = FNCFHASTA()
                                AND CU.CCUENTA = '{$cafp->tran_ccuenta}'
                            ";
                            $cliente = DB::connection("oracle")->select($clienteSql);

                            $accumulateSql .= "clienteSql:<pre>{$clienteSql}</pre>";

                            if(count($cliente) > 0){
                                $cafp->core_acceso_cod_cli = $cliente[0]->core_acceso_cod_cli;
                                $cafp->core_acceso_nombres = $cliente[0]->core_acceso_nombres;
                                $cafp->core_tipo_persona = $cliente[0]->tipo_persona;
                            }else{
                                $cafp->core_acceso_cod_cli = null;
                                $cafp->acceso_nombres = null;
                                $cafp->core_tipo_persona = null;
                            }
                            $clientesAcumuladosFounds[] = $cafp;
                        }

                        $matrizDeAlertas[$i++] = [
                            'parametroTransaccional' => $cp,
                            'outgoingFound' => $outgoingsFoundNonDuplicated,
                            'foundAlert' => count($outgoingsFound) > 0 ? true :  false,
                            'clientesAcumuladosFounds' => $clientesAcumuladosFounds,
                            'type' => Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA
                        ];

                        // onlineDebug
                        if(self::$enablePrintDebug == true && count($outgoingsFound) > 0){
                            echo "outgoingsFound: <pre>".print_r($outgoingsFound, true)."</pre>";
                            echo "parametroTransaccional:<pre>".print_r($cp, true)."</pre>";
                            echo "\$SQLs:{$accumulateSql}";
                        }

                        break;
                    case Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING:

                        $accumulateSql = "";

                        // AGRUPAR LOS CLIENTES
                        $clientesAcumuladosFoundsPrefilteredSql = "
                            SELECT
                                I.ic_cod_cli,
                                I.ic_cuenta_cli,
                                I.ic_nombre_cli,
                                SUM(I.ic_monto) as sum_ic_monto,
                                I.ic_moneda
                            FROM ebanking_new.incoming I
                            WHERE
                                I.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                                AND I.ic_moneda = '{$cp->moneda}'
                                AND I.ic_monto < {$cp->monto_maximo}
                            GROUP BY
                                I.ic_cod_cli,
                                I.ic_moneda,
                                I.ic_cuenta_cli,
                                I.ic_nombre_cli
                            HAVING
                                SUM(I.ic_monto) >= {$cp->monto_maximo}
                            ORDER BY I.ic_cod_cli DESC;
                        ";
                        $clientesAcumuladosFoundsPrefiltered = DB::select($clientesAcumuladosFoundsPrefilteredSql);

                        $accumulateSql .= "clientesAcumuladosFoundsPrefilteredSql:<pre>{$clientesAcumuladosFoundsPrefilteredSql}</pre>";

                        // LISTAR TODAS LAS TRANSACCIONES
                        $incomingsFoundPrefiltedSql = "
                            SELECT
                                I.*
                            FROM
                                ebanking_new.incoming I
                            WHERE
                                I.ic_cod_cli IN (
                                    SELECT
                                        T.ic_cod_cli
                                    FROM
                                        ebanking_new.incoming T
                                    WHERE
                                        T.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                                        AND T.ic_moneda = '{$cp->moneda}'
                                        AND T.ic_monto < {$cp->monto_maximo}
                                    GROUP BY
                                        T.ic_cod_cli,
                                        T.ic_moneda
                                    HAVING
                                        SUM(T.ic_monto) >= {$cp->monto_maximo}
                                )
                            AND I.created_at BETWEEN '{$startRange}' AND '{$endRange}'
                            AND I.ic_moneda = '{$cp->moneda}'
                            AND I.ic_monto < {$cp->monto_maximo}
                            ORDER BY ic_cod_cli ASC, I.created_at ASC
                        ";
                        $incomingsFoundPrefilted = DB::select($incomingsFoundPrefiltedSql);

                        $accumulateSql .= "incomingsFoundPrefiltedSql:<pre>{$incomingsFoundPrefiltedSql}</pre>";

                        $incomingsFound = [];
                        foreach($incomingsFoundPrefilted as $ifp){

                            // prevenir duplicado.
                            $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $ifp->id)
                                ->exists();

                            if(!$checkTransaccionesGuardadas){
                                $clienteSql = "
                                    SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                    FROM TPERSONA PER
                                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                        AND CU.FHASTA = FNCFHASTA()
                                        AND CU.CCUENTA LIKE '4%'
                                        AND CU.CESTATUSCUENTA = '002'
                                    WHERE PER.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA = '{$ifp->ic_cuenta_cli}'
                                ";
                                $cliente = DB::connection("oracle")->select($clienteSql);

                                $accumulateSql .= "clienteSql:<pre>{$clienteSql}</pre>";

                                if(count($cliente) > 0 ){
                                    if($cliente[0]->tipo_persona == 'JUR'){
                                        $ifp->core_tipo_persona = 'J';
                                    }else{
                                        $ifp->core_tipo_persona = 'N';
                                    }
                                }
                                if($cp->tipo_cliente == $ifp->core_tipo_persona){
                                    $incomingsFound[] = $ifp;
                                }
                            }                 
                        }

                        $clientesAcumuladosFounds = [];
                        foreach($clientesAcumuladosFoundsPrefiltered as $cafp){
                            $clienteSql = "
                                SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                                FROM TPERSONA PER
                                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                    AND CU.FHASTA = FNCFHASTA()
                                    AND CU.CCUENTA LIKE '4%'
                                    AND CU.CESTATUSCUENTA = '002'
                                WHERE PER.FHASTA = FNCFHASTA()
                                AND CU.CCUENTA = '{$cafp->ic_cuenta_cli}'
                            ";
                            $cliente = DB::connection("oracle")->select($clienteSql);

                            $accumulateSql .= "clienteSql:<pre>{$clienteSql}</pre>";

                            if(count($cliente) > 0 ){
                                if($cliente[0]->tipo_persona == 'JUR'){
                                    $ifp->core_tipo_persona = 'J';
                                }else{
                                    $ifp->core_tipo_persona = 'N';
                                }
                            }
                            $clientesAcumuladosFounds[] = $cafp;
                        }

                        $matrizDeAlertas[$i++] = [
                            'parametroTransaccional' => $cp,
                            'incomingsFound' => $incomingsFound,
                            'foundAlert' => count($incomingsFound) > 0 ? true :  false,
                            'clientesAcumuladosFounds' => $clientesAcumuladosFounds,
                            'type' => Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA
                        ];

                        // onlineDebug
                        if(self::$enablePrintDebug == true && count($incomingsFound) > 0){
                            echo "incomingsFound: <pre>".print_r($incomingsFound, true)."</pre>";
                            echo "parametroTransaccional:<pre>".print_r($cp, true)."</pre>";
                            echo "\$SQLs:{$accumulateSql}";
                        }

                        break;
                    default:
                        break;
                }
            }

            return $matrizDeAlertas;
        } catch (\Exception $e){
            Utils::MakeLog(
                self::$modulo, 'Error en la busqueda de alertas según parámetros transaccionales',
                "Error en la busqueda de alertas según parámetros transaccionales: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $userId
            );
        }
    }

    /**
     * Almacenado de alertas en la base de datos
     * @param mixed $startRange
     * @param mixed $endRange
     */
    public static function executeAlertasCumplimiento($startRange, $endRange, $userId = null) {

        try{

            // Procesamiento de las transacciones tipo individuales
            $matrizDeAlertasIndividuales = AlertaCumplimientoHelper::verifyMontosMaximosIndividuales($startRange, $endRange);

            // Recorrer los resultados
            foreach($matrizDeAlertasIndividuales as $ma){

                if(isset($ma['outgoingFound'])){
                    // Recorrer los outgoings/transferencias halladas
                    foreach($ma['outgoingFound'] as $outgoing){

                        // prevenir duplicado.
                        $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                            where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                            ->where('tabla_referencial_id', $outgoing->tran_cod)
                            ->exists();

                        if(!$checkTransaccionesGuardadas){

                            $alertaCumplimiento = new AlertaCumplimientoMontoMaximo();
                            $alertaCumplimiento->fecha_transaccion = $outgoing->created_at;
                            $alertaCumplimiento->acceso_cod_cli = $outgoing->core_acceso_cod_cli;
                            $alertaCumplimiento->nombre_cliente = $outgoing->core_acceso_nombres;
                            $alertaCumplimiento->tipo_alerta_cumplimiento_id = Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL;
                            $alertaCumplimiento->estatus_alerta_cumplimiento_id = Constants::ESTATUS_ALERTA_CUMPLIMIENTO_NUEVA;
                            $alertaCumplimiento->parametro_transaccional_id = $ma['parametroTransaccional']->id;
                            $alertaCumplimiento->tipo_cliente = $outgoing->per_ctipo;
                            $alertaCumplimiento->tipo_transaccion = Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING;
                            $alertaCumplimiento->moneda = $outgoing->tran_moneda;
                            $alertaCumplimiento->monto_maximo = $ma['parametroTransaccional']->monto_maximo;
                            $alertaCumplimiento->monto_transaccion = $outgoing->tran_monto;
                            $alertaCumplimiento->cuenta_bancaria = $outgoing->tran_ccuenta;
                            $alertaCumplimiento->save();

                            $transaccionAfectada = new TransaccionesAfectadasCumplimientoMontoMaximo();
                            $transaccionAfectada->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                            $transaccionAfectada->tabla_referencial_nombre = Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO;
                            $transaccionAfectada->tabla_referencial_id = $outgoing->tran_cod;
                            $transaccionAfectada->save();

                            $historial = new HistorialAlertaCumplimientoMontoMaximo();
                            $historial->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                            $historial->user_id = $userId;
                            $historial->operacion = Constants::ALERTA_CUMPLIMIENTO_OPERACION_CREACION;
                            $jsonData = json_encode(array_merge($alertaCumplimiento->toArray(), ['transacciones' => [$transaccionAfectada->toArray()]]));
                            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
                            $historial->save();
                        }

                    }
                }

                if(isset($ma['incomingsFound'])){
                    // Recorrer los incomings hallados
                    foreach($ma['incomingsFound'] as $incoming){

                        // prevenir duplicado.
                        $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                            where('tabla_referencial_nombre', Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO)
                            ->where('tabla_referencial_id', $incoming->id)
                            ->exists();

                        if(!$checkTransaccionesGuardadas){

                            $alertaCumplimiento = new AlertaCumplimientoMontoMaximo();
                            $alertaCumplimiento->fecha_transaccion = $incoming->created_at;
                            $alertaCumplimiento->acceso_cod_cli = $incoming->ic_cod_cli;
                            $alertaCumplimiento->nombre_cliente = $incoming->ic_nombre_cli;
                            $alertaCumplimiento->tipo_alerta_cumplimiento_id = Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL;
                            $alertaCumplimiento->estatus_alerta_cumplimiento_id = Constants::ESTATUS_ALERTA_CUMPLIMIENTO_NUEVA;
                            $alertaCumplimiento->parametro_transaccional_id = $ma['parametroTransaccional']->id;
                            $alertaCumplimiento->tipo_cliente = $incoming->core_tipo_persona;
                            $alertaCumplimiento->tipo_transaccion = Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING;
                            $alertaCumplimiento->moneda = $incoming->ic_moneda;
                            $alertaCumplimiento->monto_maximo = $ma['parametroTransaccional']->monto_maximo;
                            $alertaCumplimiento->monto_transaccion = $incoming->ic_monto;
                            $alertaCumplimiento->cuenta_bancaria = $incoming->ic_cuenta_cli;
                            $alertaCumplimiento->save();

                            $transaccionAfectada = new TransaccionesAfectadasCumplimientoMontoMaximo();
                            $transaccionAfectada->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                            $transaccionAfectada->tabla_referencial_nombre = Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO;
                            $transaccionAfectada->tabla_referencial_id = $incoming->id;
                            $transaccionAfectada->save();

                            $historial = new HistorialAlertaCumplimientoMontoMaximo();
                            $historial->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                            $historial->user_id = $userId;
                            $historial->operacion = Constants::ALERTA_CUMPLIMIENTO_OPERACION_CREACION;
                            $jsonData = json_encode(array_merge($alertaCumplimiento->toArray(), ['transacciones' => [$transaccionAfectada->toArray()]]));
                            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
                            $historial->save();
                        }
                    }
                }
            }

            // Procesamiento de las transacciones tipo acumulado (diario o lapso de tiempo)
            $matrizDeAlertasAcumulado = AlertaCumplimientoHelper::verifyMontosMaximosAcumulado($startRange, $endRange);

            // Recorrer los resultados
            foreach($matrizDeAlertasAcumulado as $ma){

                if(isset($ma['outgoingFound'])){

                    $outgoingFoundGroups = [];
                    foreach ($ma['outgoingFound'] as $outgoing) {
                        $cuenta = $outgoing->tran_ccuenta;
                        $currentDate = strtotime($outgoing->created_at); // Convertir la fecha a timestamp para fácil comparación

                        // 1. Comprobar si ya tenemos un registro para esta cuenta en $outgoingFoundGroups
                        if (!isset($outgoingFoundGroups[$cuenta])) {
                            // Si no existe, este es el primer (y, por ahora, el máximo) registro.
                            $outgoingFoundGroups[$cuenta] = $outgoing;
                        } else {
                            // 2. Si ya existe, comparamos su fecha con la fecha del registro actual
                            $existingDate = strtotime($outgoingFoundGroups[$cuenta]->created_at);
                            
                            if ($currentDate > $existingDate) {
                                // Si la fecha del registro actual es MÁS RECIENTE, lo reemplazamos
                                $outgoingFoundGroups[$cuenta] = $outgoing;
                            }
                            // Si la fecha actual es anterior o igual, no hacemos nada.
                        }
                    }

                    // Recorrer los outgoings/transferencias agrupados
                    $i=1;
                    foreach($ma['outgoingFound'] as $outgoing){

                        // prevenir duplicado.
                        $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                            where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                            ->where('tabla_referencial_id', $outgoing->tran_cod)
                            ->exists();

                        if(!$checkTransaccionesGuardadas){

                            foreach($outgoingFoundGroups as $ofg){

                                if($ofg->tran_ccuenta == $outgoing->tran_ccuenta && $ofg->created_at == $outgoing->created_at){

                                    if(count($ma['outgoingFound']) == $i){
                                        $alertaCumplimiento = new AlertaCumplimientoMontoMaximo();
                                        $alertaCumplimiento->fecha_transaccion = $outgoing->created_at;
                                        $alertaCumplimiento->acceso_cod_cli = $outgoing->core_acceso_cod_cli;
                                        $alertaCumplimiento->nombre_cliente = $outgoing->core_acceso_nombres;
                                        $alertaCumplimiento->tipo_alerta_cumplimiento_id = Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA;
                                        $alertaCumplimiento->estatus_alerta_cumplimiento_id = Constants::ESTATUS_ALERTA_CUMPLIMIENTO_NUEVA;
                                        $alertaCumplimiento->parametro_transaccional_id = $ma['parametroTransaccional']->id;
                                        $alertaCumplimiento->tipo_cliente = $outgoing->per_ctipo;
                                        $alertaCumplimiento->tipo_transaccion = Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING;
                                        $alertaCumplimiento->moneda = $outgoing->tran_moneda;
                                        $alertaCumplimiento->monto_maximo = $ma['parametroTransaccional']->monto_maximo;
                                        $alertaCumplimiento->monto_transaccion = $outgoing->tran_monto;
                                        $alertaCumplimiento->cuenta_bancaria = $outgoing->tran_ccuenta;
                                        $alertaCumplimiento->save();
                                        $ofg->alertaCumplimientoId = $alertaCumplimiento->id;

                                        $transaccionAfectada = new TransaccionesAfectadasCumplimientoMontoMaximo();
                                        $transaccionAfectada->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                                        $transaccionAfectada->tabla_referencial_nombre = Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO;
                                        $transaccionAfectada->tabla_referencial_id = $outgoing->tran_cod;
                                        $transaccionAfectada->save();

                                        $historial = new HistorialAlertaCumplimientoMontoMaximo();
                                        $historial->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                                        $historial->user_id = $userId;
                                        $historial->operacion = Constants::ALERTA_CUMPLIMIENTO_OPERACION_CREACION;
                                        $jsonData = json_encode(array_merge($alertaCumplimiento->toArray(), ['transacciones' => [$transaccionAfectada->toArray()]]));
                                        $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
                                        $historial->save();
                                    }
                                }
                            }
                        }

                        $i++;
                    }

                    // Recorrer los outgoings/transferencias asociadas
                    $i=1;
                    foreach($ma['outgoingFound'] as $outgoing){
                        foreach($outgoingFoundGroups as $ofg){

                            // prevenir duplicado.
                            $checkTransaccionesGuardadas = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $outgoing->tran_cod)
                                ->exists();

                            if(!$checkTransaccionesGuardadas && $ofg->tran_ccuenta == $outgoing->tran_ccuenta){
                                $transaccionAfectada = new TransaccionesAfectadasCumplimientoMontoMaximo();
                                $transaccionAfectada->alerta_cumplimiento_monto_maximo_id = $ofg->alertaCumplimientoId;
                                $transaccionAfectada->tabla_referencial_nombre = Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO;
                                $transaccionAfectada->tabla_referencial_id = $outgoing->tran_cod;
                                $transaccionAfectada->save();
                            }
                        }
                        $i++;
                    }
                }

                if(isset($ma['incomingsFound'])){

                    $incomingFoundGroups = [];
                    foreach($ma['incomingsFound'] as $incoming){
                        $cuenta = $incoming->ic_cuenta_cli;
                        $currentDate = strtotime($incoming->created_at); // Convertir la fecha a timestamp para fácil comparación

                        // 1. Comprobar si ya tenemos un registro para esta cuenta en $incomingFoundGroups
                        if (!isset($incomingFoundGroups[$cuenta])) {
                            // Si no existe, este es el primer (y, por ahora, el máximo) registro.
                            $incomingFoundGroups[$cuenta] = $incoming;
                        } else {
                            // 2. Si ya existe, comparamos su fecha con la fecha del registro actual
                            $existingDate = strtotime($incomingFoundGroups[$cuenta]->created_at);

                            if ($currentDate > $existingDate) {
                                // Si la fecha del registro actual es MÁS RECIENTE, lo reemplazamos
                                $incomingFoundGroups[$cuenta] = $incoming;
                            }
                            // Si la fecha actual es anterior o igual, no hacemos nada.
                        }

                    }

                    foreach ($incomingFoundGroups as $cuenta => $grupo) {
                        $pendientes = [];
                        foreach ($ma['incomingsFound'] as $incoming) {
                            if ($incoming->ic_cuenta_cli != $cuenta) {
                                continue;
                            }

                            $yaGuardado = TransaccionesAfectadasCumplimientoMontoMaximo::
                                where('tabla_referencial_nombre', Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO)
                                ->where('tabla_referencial_id', $incoming->id)
                                ->exists();

                            if ($yaGuardado) {
                                continue;
                            }

                            $pendientes[] = $incoming;
                        }

                        $montoAcumulado = 0;
                        foreach ($pendientes as $incoming) {
                            $montoAcumulado += $incoming->ic_monto;
                        }

                        if ($montoAcumulado < $ma['parametroTransaccional']->monto_maximo) {
                            continue;
                        }

                        $alertaCumplimiento = new AlertaCumplimientoMontoMaximo();
                        $alertaCumplimiento->fecha_transaccion = $grupo->created_at;
                        $alertaCumplimiento->acceso_cod_cli = $grupo->ic_cod_cli;
                        $alertaCumplimiento->nombre_cliente = $grupo->ic_nombre_cli;
                        $alertaCumplimiento->tipo_alerta_cumplimiento_id = Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA;
                        $alertaCumplimiento->estatus_alerta_cumplimiento_id = Constants::ESTATUS_ALERTA_CUMPLIMIENTO_NUEVA;
                        $alertaCumplimiento->parametro_transaccional_id = $ma['parametroTransaccional']->id;
                        $alertaCumplimiento->tipo_cliente = $grupo->core_tipo_persona;
                        $alertaCumplimiento->tipo_transaccion = Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING;
                        $alertaCumplimiento->moneda = $grupo->ic_moneda;
                        $alertaCumplimiento->monto_maximo = $ma['parametroTransaccional']->monto_maximo;
                        $alertaCumplimiento->monto_transaccion = $montoAcumulado;
                        $alertaCumplimiento->cuenta_bancaria = $grupo->ic_cuenta_cli;
                        $alertaCumplimiento->save();

                        $transacciones = [];
                        foreach ($pendientes as $incoming) {
                            $transaccionAfectada = new TransaccionesAfectadasCumplimientoMontoMaximo();
                            $transaccionAfectada->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                            $transaccionAfectada->tabla_referencial_nombre = Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO;
                            $transaccionAfectada->tabla_referencial_id = $incoming->id;
                            $transaccionAfectada->save();
                            $transacciones[] = $transaccionAfectada->toArray();
                        }

                        $historial = new HistorialAlertaCumplimientoMontoMaximo();
                        $historial->alerta_cumplimiento_monto_maximo_id = $alertaCumplimiento->id;
                        $historial->user_id = $userId;
                        $historial->operacion = Constants::ALERTA_CUMPLIMIENTO_OPERACION_CREACION;
                        $jsonData = json_encode(array_merge(
                            $alertaCumplimiento->toArray(),
                            ['transacciones' => $transacciones]
                        ));
                        $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
                        $historial->save();
                    }
                }
            }

            try {
                $correo = tb_parametros::where('codigo', 'correo.alertas.cumplimiento')->first()->valor;
                $total = AlertaCumplimientoMontoMaximo::whereBetween('created_at',[Carbon::now()->startOfDay(),Carbon::now()->endOfDay()])->get();
                Mail::to($correo)
//                    ->bcc('soportesclientes@compass-bank.com')
                    ->send(new AlertaCumplimiento(count($total)));

            } catch (\Exception $e){
                Utils::MakeLog(
                    self::$modulo, 'Error en envio de correo de alertas',
                    "'Error en envio de correo de alertas según parámetros transaccionales: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                    $userId
                );
            }


        } catch (\Exception $e){
            Utils::MakeLog(
                self::$modulo, 'Error en la ejecución de escritura de alertas según parámetros transaccionales',
                "Error en ejecución de escritura de alertas según parámetros transaccionales: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $userId
            );
        }

    }

}
