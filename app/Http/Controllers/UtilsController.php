<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UtilsController extends Controller
{

    function __construct()
    {

    }

    /**
     * Busca el nombre dado en el Core y trae los datos que existan en el Ebanking
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchNamesEbanking(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }

            if (is_numeric($request->text) == true) {
                $usersCoreBancario = Persona::where('cpersona', $request->text)
                    ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->limit(499)
                    ->get();
            } else {
                $usersCoreBancario = Persona::where('nombrelegal', 'like', '%' . strtoupper($request->text) . '%')
                    ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->limit(499)
                    ->get();
            }

            $usersEbanking = [];
            foreach($usersCoreBancario as $ucb){
                $ebankingCheck = Clientesacceso::
                    whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                    ->where('acceso_cod_cli', $ucb->cpersona)
                    ->select(DB::raw('*'))->first();

                $cuentaCorePermitida = Cuentas::where('CPERSONA_CLIENTE', $ucb->cpersona)
                    ->whereIn('CESTATUSCUENTA', ['002', '005'])
                    ->where('CCUENTA', 'like', '4%')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->exists();

                if(!is_null($ebankingCheck) && $cuentaCorePermitida){
                    $ucb->acceso_login = $ebankingCheck->acceso_login;
                    $usersEbanking[] = $ucb;
                }
            }

            Utils::MakeLog('TarjetaPrepagada', 'searchNamesEbanking', 'El usuario busco un nombre en el ebanking ', null);
            return response()->json(["ok" => true, 'users' => $usersEbanking]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Busca el nombre dado en el Core y trae los datos así no existan en el Ebanking
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchNamesCore(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }

            if (is_numeric($request->text) == true) {
                $usersCoreBancario = Persona::where('cpersona', $request->text)
                    ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->limit(499)
                    ->get();
            } else {
                $usersCoreBancario = Persona::where('nombrelegal', 'like', '%' . strtoupper($request->text) . '%')
                    ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->limit(499)
                    ->get();
            }

            foreach($usersCoreBancario as $ucb){
                $ebankingCheck = Clientesacceso::
                    whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                    ->where('acceso_cod_cli', $ucb->cpersona)
                    ->select(DB::raw('*'))->first();

                if(!is_null($ebankingCheck)){
                    $ucb->acceso_login = $ebankingCheck->acceso_login;
                }
            }

            Utils::MakeLog('TarjetaPrepagada', 'searchNamesCore', 'El usuario busco un nombre en el Core Bancario ', null);
            return response()->json(["ok" => true, 'users' => $usersCoreBancario]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function searchCodCliEbanking(Request $request)
    {
        try {
            if (!isset($request->codCli)) {
                throw new \Exception('No se proporciono codCli para la busqueda');
            }

            $usersEbanking = Persona::where('cpersona', $request->codCli)
                ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->limit(499)
                ->get();
            Utils::MakeLog('TarjetaPrepagada', 'searchNamesEbanking', 'El usuario busco un nombre en el ebanking ', null);
            return response()->json(["ok" => true, 'users' => $usersEbanking]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function searchInfoEbanking($codId)
    {
        try {
            $u = Persona::where('CPERSONA', $codId)
                ->whereIn('CTIPOPERSONA', ['NAT','JUR'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();
            if (!isset($u)) {
                throw new \Exception('No está permitida la solicitud de tarjetas para usuarios jurídicos.');
            }

            $cuentas1 = Cuentas::where('CPERSONA_CLIENTE', $codId)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereNotIn('cproducto', ['121', '122', '123', '124', '401', '400'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $info = [
                'persona' => $u,
                'cuentas1' => $cuentas1,
                'codigo' => $codId
            ];
            Utils::MakeLog('TarjetaPrepagada', 'searchInfoEbanking', 'El Usuario busco en el ebanking', null);
            return response()->json(["ok" => true, 'information' => $info]);

        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Busca con el nombre dado las cuentas de cliente en el Core y trae los datos
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchNameCuentaCore(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }

            $searchValue = $request->text;

            $searchMoneda = (isset($request->moneda) && $request->moneda != null) ? " AND CU.CMONEDA = '{$request->moneda}' " : '';

            $sqlLikeText = 'AND (LOWER(PER.CPERSONA) LIKE LOWER( ? ) OR LOWER(PER.NOMBRELEGAL) LIKE LOWER( ? ) OR LOWER(PER.IDENTIFICACION) LIKE LOWER( ? ))';
            $bindings = ["%{$searchValue}%", "%{$searchValue}%", "%{$searchValue}%"];
                
            $clientes = DB::connection("oracle")->select('
                    SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion,
                        CU.CCUENTA as ccuenta, CU.NOMBRECUENTA as nombrecuenta, CU.CMONEDA as cmoneda, CU.CSUBSISTEMA as csubsistema, 
                        CU.CGRUPOPRODUCTO as cgrupoproducto, CU.CPRODUCTO as cproducto, CU.CMONEDA as cmoneda
                    FROM TPERSONA PER
                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                    WHERE CU.CSUBSISTEMA = \'04\'
                        AND CU.CGRUPOPRODUCTO IN (\'01\', \'02\', \'03\', \'04\')
                        AND CU.CESTATUSCUENTA = \'002\'
                        AND PER.FHASTA = FNCFHASTA()
                        '.$sqlLikeText.'
                        '.$searchMoneda.'
                ', $bindings);

            Utils::MakeLog('UtilsBusquedaCore', 'searchNameCuentaCore', 'El usuario buscó clientes sus cuentas en el Core Bancario ', null);
            return response()->json(["ok" => true, 'clientes' => $clientes]);
        } catch (\Exception $e) {
            Utils::MakeLog('UtilsBusquedaCore', 'searchNameCuentaCore', 'Error al buscar clientes y cuentas en core bancario error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Obtener el listado de conceptos para transacciones internas
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConceptosTransaccionesInternasCore(Request $request)
    {
        try {

            $conceptos = DB::connection("oracle")->select('
                SELECT 
                    trd.csubsistema as csubsistema, 
                    trd.ctransaccion as ctransaccion, 
                    tc.cconcepto as cconcepto, 
                    trd.categoria as categoria, 
                    tc.descripcion AS descripcion_concepto 
                FROM 
                    ttransaccionrubrosdefinicion trd 
                INNER JOIN 
                    tconceptos tc ON trd.cconcepto = tc.cconcepto 
                WHERE 
                    trd.csubsistema = \'04\' 
                    AND trd.ctransaccion = \'6041\' 
                    AND trd.categoria = \'DEPVEF\' 
                    AND tc.FHASTA = FNCFHASTA()
            ');

            Utils::MakeLog('UtilsBusquedaCore', 'getConceptosTransaccionesInternas', 'El usuario buscó listado de conceptos en el Core Bancario ', null);
            return response()->json(["ok" => true, 'conceptos' => $conceptos]);
        } catch (\Exception $e) {
            Utils::MakeLog('UtilsBusquedaCore', 'getConceptosTransaccionesInternas', 'Error al buscar listado de conceptos en el Core Bancario. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Obtener el listado de conceptos para transacciones externas
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConceptosTransaccionesExternasCore(Request $request)
    {
        try {

            $conceptos = DB::connection("oracle")->select('
                SELECT 
                    trd.csubsistema as csubsistema, 
                    trd.ctransaccion as ctransaccion, 
                    trd.cconcepto as cconcepto, 
                    trd.categoria as categoria, 
                    tc.descripcion AS descripcion_concepto 
                FROM 
                    ttransaccionrubrosdefinicion trd 
                INNER JOIN 
                    tconceptos tc ON trd.cconcepto = tc.cconcepto 
                WHERE 
                    trd.csubsistema = \'04\'  
                    AND trd.ctransaccion = \'6100\' 
                    AND trd.categoria = \'DEPVEF\'
                    AND tc.FHASTA = FNCFHASTA()
            ');

            Utils::MakeLog('UtilsBusquedaCore', 'getConceptosTransaccionesInternas', 'El usuario buscó listado de conceptos en el Core Bancario ', null);
            return response()->json(["ok" => true, 'conceptos' => $conceptos]);
        } catch (\Exception $e) {
            Utils::MakeLog('UtilsBusquedaCore', 'getConceptosTransaccionesInternas', 'Error al buscar listado de conceptos en el Core Bancario. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Obtener el listado de conceptos para transacciones externas
     * @param Request $request
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCuentasNostroCore(Request $request)
    {
        try {
            $searchMoneda = (isset($request->moneda) && $request->moneda != null) ? " AND TC.cmoneda = '{$request->moneda}' " : '';
            $cuentasNostro = DB::connection("oracle")->select('
                SELECT 
                    TC.ccuenta as ccuenta, 
                    TC.nombrecuenta as nombrecuenta, 
                    TC.cmoneda as cmoneda, 
                    TC.csubsistema as csubsistema, 
                    TC.cgrupoproducto as cgrupoproducto, 
                    TC.cproducto as cproducto 
                FROM 
                    TCUENTA TC 
                WHERE 
                    csubsistema = \'04\' 
                    AND cgrupoproducto = \'90\' 
                    AND cestatuscuenta = \'002\' 
                    '.$searchMoneda.'
            ');
            Utils::MakeLog('UtilsBusquedaCore', 'getCuentasNostroCore', 'El usuario buscó listado de cuentas nostro en el Core Bancario ', null);
            return response()->json(["ok" => true, 'cuentasNostro' => $cuentasNostro]);
        } catch (\Exception $e) {
            Utils::MakeLog('UtilsBusquedaCore', 'getCuentasNostroCore', 'Error al buscar listado de cuentas nostro en el Core Bancario. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function getMonedasCore(Request $request)
    {
        try {
            $monedas = DB::connection("oracle")->select('
                SELECT 
                    TM.cmoneda,
                    TM.descripcion
                FROM 
                    TMONEDAS TM 
                WHERE 
                    FHASTA = FNCFHASTA()
            ');
            Utils::MakeLog('UtilsBusquedaCore', 'getMonedasCore', 'El usuario buscó listado de monedas en el Core Bancario ', null);
            return response()->json(["ok" => true, 'monedas' => $monedas]);
        } catch (\Exception $e) {
            Utils::MakeLog('UtilsBusquedaCore', 'getMonedasCore', 'Error al buscar listado de monedas en el Core Bancario. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

}
