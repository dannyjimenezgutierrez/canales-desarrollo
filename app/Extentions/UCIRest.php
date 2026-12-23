<?php

namespace App\Extentions;

use App\Models\TCuenta;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use mysql_xdevapi\Exception;
use SoapClient;
use test\Mockery\Fixtures\MethodWithNullableReturnType;
use test\Mockery\ReturnTypeObjectTypeHint;
use App\Models\tbl_sol_transf;
use App\Models\incoming;
use App\Models\tbl_cus_cuentas;
use App\Models\incoming_aud;
use App\Models\exception_logs;
use App\Extentions\Utils;
use App\Models\transf_corresponsal;
use App\Models\transf_corresponsal_aud;

class UCIRest
{



    public static function validateInternalTransfer($codigo)
    {

        $respuesta = [];
        $respuesta['ok'] = false;
        try {

            $data = DB::connection('oracle')->table('TGIROSTRANSFERENCIASAUTORIZADO')
                ->select(DB::raw('*'))
                ->where("NUMEROMENSAJE", $codigo)
                ->where(DB::raw("FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            if(isset($data)){
                if($data->sgirotransferenciaautorizado){
                    $user =  DB::connection('oracle')->table('TMOVIMIENTOS')
                        ->select(DB::raw('CUSUARIO'))
                        ->where("NUMERODOCUMENTO", $data->sgirotransferenciaautorizado)
                        ->first();
                }
                $respuesta['ok'] = true;
                $respuesta['data'] = $data;
                $respuesta['autorizador'] = $user;
            }else{
                throw new \Exception('No se encontro el codigo: '.$codigo);
            }

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }

        return $respuesta;

    }

    public static function makeInternalTransfer($cuenta_origen, $cuenta_destino, $monto, $descripcion)
    {

        $respuesta = [];

        $respuesta['ok'] = false;

        try {
            $cuentaOrigenInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta_origen)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();
            $cuentaDestinoInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta_destino)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();


            $template = UCIRest::getTemplate("046132");
            $nombreOrigen = str_ireplace('&',  '',$cuentaOrigenInfo->nombrelegal);
            $nombreDestino = str_ireplace('&',  '',$cuentaDestinoInfo->nombrelegal);
            $descripcion = str_ireplace('&',  '',$descripcion);
            $subsistema = "04";
            $transaccion = "6132";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template = str_ireplace("{{documento_origen}}", $cuentaOrigenInfo->identificacion, $template);
            $template = str_ireplace("{{nombre_origen}}", $nombreOrigen, $template);
            $template = str_ireplace("{{cuenta_origen}}", $cuentaOrigenInfo->ccuenta, $template);
            $template = str_ireplace("{{moneda_origen}}", $cuentaOrigenInfo->cmoneda, $template);
            $template = str_ireplace("{{documento_destino}}", $cuentaDestinoInfo->identificacion, $template);
            $template = str_ireplace("{{nombre_destino}}", $nombreDestino, $template);
            $template = str_ireplace("{{cuenta_destino}}", $cuentaDestinoInfo->ccuenta, $template);
            $template = str_ireplace("{{monto}}", $monto, $template);
            $template = str_ireplace("{{usuario}}", $user, $template);
            $template = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template);
            $template = str_ireplace("{{coficina}}", $cuentaOrigenInfo->coficina, $template);
            $template = str_ireplace("{{rubro}}", $rubro, $template);
            $template = str_ireplace("{{descripcion}}", $descripcion, $template);
            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);
            $res = UCIRest::Curl($template);

            if($res['error'] ){
                $respuesta['ok'] = false;
                $respuesta['mensaje']=$res['error'];

            }else{

                $template2 = UCIRest::getTemplate("autorize");
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';
                $codigo = $res[0]->DET->TBL->REG->CAM[18]->VAL;
                $transaccion = "6042";

                $template2 = str_ireplace("{{documento_origen}}", $cuentaOrigenInfo->identificacion, $template2);
                $template2 = str_ireplace("{{nombre_origen}}", $nombreOrigen, $template2);
                $template2 = str_ireplace("{{cuenta_origen}}", $cuentaOrigenInfo->ccuenta, $template2);
                $template2 = str_ireplace("{{moneda_origen}}", $cuentaOrigenInfo->cmoneda, $template2);
                $template2 = str_ireplace("{{documento_destino}}", $cuentaDestinoInfo->identificacion, $template2);
                $template2 = str_ireplace("{{nombre_destino}}", $nombreDestino, $template2);
                $template2 = str_ireplace("{{cuenta_destino}}", $cuentaDestinoInfo->ccuenta, $template2);
                $template2 = str_ireplace("{{monto}}", $monto, $template2);
                $template2 = str_ireplace("{{usuario}}", $user, $template2);
                $template2 = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template2);
                $template2 = str_ireplace("{{coficina}}", $cuentaOrigenInfo->coficina, $template2);
                $template2 = str_ireplace("{{rubro}}", $rubro, $template2);
                $template2 = str_ireplace("{{descripcion}}", $descripcion, $template2);
                $template2 = str_ireplace("{{user}}", $user, $template2);
                $template2 = str_ireplace("{{terminal}}", $terminal, $template2);
                $template2 = str_ireplace("{{tipo}}", $tipo, $template2);
                $template2 = str_ireplace("{{subsistema}}", $subsistema, $template2);
                $template2 = str_ireplace("{{transaccion}}", $transaccion, $template2);
                $template2 = str_ireplace("{{codigo}}", $codigo, $template2);

                $res2 = UCIRest::Curl($template2);

                if($res['error'] ){
                    $respuesta['ok'] = false;
                    $respuesta['mensaje2']=$res2['error'];
                }else{
                    $respuesta['ok'] = true;
                    if($res2['ok'] == false){
                        $respuesta['ok'] = false;
                        $respuesta['mensaje2'] = $res2['error'];
                    }else{
                        $respuesta['mensaje2'] = (string)$res2->GRS->MSGU ?? 'ERROR';
                    }
                }
            }
        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }

        return $respuesta;

    }

    public static function makeRequestInternal($cuenta_origen, $cuenta_destino, $monto, $descripcion){
        $respuesta = [];

        $respuesta['ok'] = false;

        try {
            $cuentaOrigenInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta_origen)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();
            $cuentaDestinoInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta_destino)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            $template = UCIRest::getTemplate("046132");
            $nombreOrigen = str_ireplace('&',  '',$cuentaOrigenInfo->nombrelegal);
            $nombreDestino = str_ireplace('&',  '',$cuentaDestinoInfo->nombrelegal);
            $descripcion = str_ireplace('&',  '',$descripcion);
            $subsistema = "04";
            $transaccion = "6132";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template = str_ireplace("{{documento_origen}}", $cuentaOrigenInfo->identificacion, $template);
            $template = str_ireplace("{{nombre_origen}}", $nombreOrigen, $template);
            $template = str_ireplace("{{cuenta_origen}}", $cuentaOrigenInfo->ccuenta, $template);
            $template = str_ireplace("{{moneda_origen}}", $cuentaOrigenInfo->cmoneda, $template);
            $template = str_ireplace("{{documento_destino}}", $cuentaDestinoInfo->identificacion, $template);
            $template = str_ireplace("{{nombre_destino}}", $nombreDestino, $template);
            $template = str_ireplace("{{cuenta_destino}}", $cuentaDestinoInfo->ccuenta, $template);
            $template = str_ireplace("{{monto}}", $monto, $template);
            $template = str_ireplace("{{usuario}}", $user, $template);
            $template = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template);
            $template = str_ireplace("{{coficina}}", $cuentaOrigenInfo->coficina, $template);
            $template = str_ireplace("{{rubro}}", $rubro, $template);
            $template = str_ireplace("{{descripcion}}", $descripcion, $template);
            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);
            $res = UCIRest::Curl($template);

            if($res['error'] ){
                $respuesta['ok'] = false;
                $respuesta['mensaje']=$res['error'];

            }else{
                $respuesta['ok'] = true;
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';
            }

        }catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }

        return $respuesta;
    }


    /**
     * Se crea la transaccion de incoming
     * 04-4003
     *
     */
    public static function incoming($id){
        try {
            $incoming= incoming::find($id);

            $nombre= str_ireplace('&',  '',$incoming->ic_ordenante);

            $cuentaOrigenInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $incoming->ic_cuenta_cli)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();


            $cuentaBanco =DB::connection('oracle')->table('TCUENTA CU')
                ->where(DB::raw("CU.CCUENTA"), $incoming->ic_bco_benef_id)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            if($cuentaBanco == null)
                return response()->json(['ok' => false, 'message' => 'El banco custodio no existe en el core bancario.']);

            if($cuentaBanco->cmoneda != $incoming->ic_moneda)
                return response()->json(['ok' => false, 'message' => 'La moneda de la transaccion no coincide con El banco seleccionado.']);

            $template = UCIRest::getTemplate("incoming");
            $subsistema = "04";
            $transaccion = "2075";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template = str_ireplace("{{cuenta}}", $incoming->ic_cuenta_cli, $template);
            $template = str_ireplace("{{moneda}}", $incoming->ic_moneda, $template);
            $template = str_ireplace("{{codigo_cliente}}", $incoming->ic_cod_cli, $template);
            $template = str_ireplace("{{monto}}", $incoming->ic_monto, $template);
            $template = str_ireplace("{{nombre_ordenante}}", $nombre, $template);
            $template = str_ireplace("{{banco_origen}}", $incoming->ic_bco_origen, $template);
            $template = str_ireplace("{{codigo_cuenta}}", $incoming->ic_bco_benef_id, $template);
            $template = str_ireplace("{{descripcion}}", $incoming->ic_concepto, $template);
            $template = str_ireplace("{{usuario}}", $user, $template);
            $template = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template);
            $template = str_ireplace("{{coficina}}", $cuentaOrigenInfo->coficina, $template);
            $template = str_ireplace("{{rubro}}", $rubro, $template);
            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);

            $res = UCIRest::Curl($template);
            if(isset($res['error'])){
                return response()->json(['ok' => false, 'message' => $res['error']]);
            }else{
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';

                if($respuesta['codigo'] != 'ERROR'){

                    $incoming->ic_core = 1;
                    $incoming->ic_status = 6;
                    $incoming->ic_core_codigo = $respuesta['codigo'];
                    $incoming->save();

                    try {
                        $user = Auth::user();
                        $aud = new incoming_aud();
                        $aud->user_id = $user->id;
                        $aud->transferencia_id = $incoming->id;
                        $aud->user_name =  $user->nombre.' '.$user->apellido;
                        $aud->estatus = $incoming->ic_status;
                        $aud->action = 'Ejecucion';
                        $aud->description = 'Se mando la transaccion al core';
                        $aud->save();
                    }catch (\Exception $e){ }
                    return response()->json(['ok' => true, 'codigo'=>$respuesta['codigo'], 'mensaje'=>$respuesta['mensaje'] ]);
                }
            }
        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }

    }

    /**
     * Se crea la transaccion de autorizacion incoming
     * 04-2085
     *
     */
    public static function autorizar_incoming($id){
        try {
            $incoming= incoming::find($id);

            $nombre= str_ireplace('&',  '',$incoming->ic_ordenante);

            $cuentaBanco =DB::connection('oracle')->table('TCUENTA CU')
                ->where(DB::raw("CU.CCUENTA"), $incoming->ic_bco_benef_id)
                //->where(DB::raw("CU.CMONEDA"), $incoming->ic_moneda)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            if($cuentaBanco == null){
                $msg = 'El banco custodio no existe en el core bancario.';
                Utils::MakeLog(
                    "Incoming", 'Fallo solicitud de envío de incoming a Core Bancario',
                    "Ejecutando el incoming ID:{$id}. retornó: {$msg}",
                    Auth::user()->id
                );
                return ['ok' => false, 'message' => $msg];
            }
            
            if($cuentaBanco->cmoneda != $incoming->ic_moneda){
                $msg = 'La moneda de la transaccion no coincide con El banco seleccionado.';
                Utils::MakeLog(
                    "Incoming", 'Fallo solicitud de envío de incoming a Core Bancario',
                    "Ejecutando el incoming ID:{$id}. retornó: {$msg}",
                    Auth::user()->id
                );
                return ['ok' => false, 'message' => $msg];
            }
                
            // OPERACIÓN DE SOLICITUD

            $template_2075 = UCIRest::getTemplate("incoming");
            $subsistema = "04";
            $transaccion = "2075";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template_2075 = str_ireplace("{{cuenta}}", $incoming->ic_cuenta_cli, $template_2075);
            $template_2075 = str_ireplace("{{moneda}}", $incoming->ic_moneda, $template_2075);
            $template_2075 = str_ireplace("{{codigo_cliente}}", $incoming->ic_cod_cli, $template_2075);
            $template_2075 = str_ireplace("{{monto}}", $incoming->ic_monto, $template_2075);
            $template_2075 = str_ireplace("{{nombre_ordenante}}", $nombre, $template_2075);
            $template_2075 = str_ireplace("{{banco_origen}}", $incoming->ic_bco_origen, $template_2075);
            $template_2075 = str_ireplace("{{codigo_cuenta}}", $incoming->ic_bco_benef_id, $template_2075);
            $template_2075 = str_ireplace("{{descripcion}}", $incoming->ic_concepto, $template_2075);
            $template_2075 = str_ireplace("{{usuario}}", $user, $template_2075);
            $template_2075 = str_ireplace("{{rubro}}", $rubro, $template_2075);
            $template_2075 = str_ireplace("{{user}}", $user, $template_2075);
            $template_2075 = str_ireplace("{{terminal}}", $terminal, $template_2075);
            $template_2075 = str_ireplace("{{tipo}}", $tipo, $template_2075);
            $template_2075 = str_ireplace("{{subsistema}}", $subsistema, $template_2075);
            $template_2075 = str_ireplace("{{transaccion}}", $transaccion, $template_2075);

            $res_2075 = UCIRest::Curl($template_2075);

            if(isset($res_2075['error'])){
                $msg = $res_2075['error'];
                Utils::MakeLog(
                    "Incoming", 'Fallo solicitud de envío de incoming a Core Bancario',
                    "Ejecutando el incoming ID:{$id}. retornó: {$msg}",
                    Auth::user()->id
                );
                return ['ok' => false, 'message' => $msg];
            }else{
                $respuesta_2075['codigo'] = (string)$res_2075[0]->GRQ->MSG ?? 'ERROR';
                $respuesta_2075['mensaje'] = (string)$res_2075[0]->GRS->MSGU ?? 'ERROR';
                if($respuesta_2075['codigo'] != 'ERROR'){
                    $incoming->ic_core = 1;
                    $incoming->ic_status = Constants::ESTATUS_INCOMING_ENVIADO_AL_CORE;
                    $incoming->ic_core_codigo = $respuesta_2075['codigo'];
                    $incoming->save();
                    try {
                        $userLogged = Auth::user();
                        $aud = new incoming_aud();
                        $aud->user_id = $userLogged->id;
                        $aud->transferencia_id = $incoming->id;
                        $aud->user_name =  $userLogged->nombre.' '.$userLogged->apellido;
                        $aud->estatus = $incoming->ic_status;
                        $aud->action = 'Ejecucion';
                        $aud->description = 'Se mando la transaccion solicitud de incoming al core';
                        $aud->save();
                    }catch (\Exception $e){
                        $userLogged = Auth::user();
                        $logs = new exception_logs();
                        $logs->user_id = $userLogged->id;
                        $logs->user_name = $userLogged->nombre . ' ' . $userLogged->apellido;
                        $logs->mensaje = $e->getMessage();
                        $logs->linea = $e->getLine();
                        $logs->archivo = $e->getFile();
                        $logs->save();
                    }
                }

                // OPERACIÓN DE AUTORIZACIÓN

                $template_2085 = UCIRest::getTemplate("autorize_incoming");
                
                $codigo = $res_2075[0]->DET->TBL->REG->CAM[0]->VAL;
                $transaccion = "2085";
                
                $template_2085 = str_ireplace("{{codigo}}", $codigo, $template_2085);
                $template_2085 = str_ireplace("{{cuenta}}", $incoming->ic_cuenta_cli, $template_2085);
                $template_2085 = str_ireplace("{{moneda}}", $incoming->ic_moneda, $template_2085);
                $template_2085 = str_ireplace("{{codigo_cliente}}", $incoming->ic_cod_cli, $template_2085);
                $template_2085 = str_ireplace("{{monto}}", $incoming->ic_monto, $template_2085);
                $template_2085 = str_ireplace("{{nombre_ordenante}}", $nombre, $template_2085);
                $template_2085 = str_ireplace("{{banco_origen}}", $incoming->ic_bco_origen, $template_2085);
                $template_2085 = str_ireplace("{{codigo_cuenta}}", $incoming->ic_bco_benef_id, $template_2085);
                $template_2085 = str_ireplace("{{descripcion}}", $incoming->ic_concepto, $template_2085);
                $template_2085 = str_ireplace("{{usuario}}", $user, $template_2085);
                $template_2085 = str_ireplace("{{rubro}}", $rubro, $template_2085);
                $template_2085 = str_ireplace("{{user}}", $user, $template_2085);
                $template_2085 = str_ireplace("{{terminal}}", $terminal, $template_2085);
                $template_2085 = str_ireplace("{{tipo}}", $tipo, $template_2085);
                $template_2085 = str_ireplace("{{subsistema}}", $subsistema, $template_2085);
                $template_2085 = str_ireplace("{{transaccion}}", $transaccion, $template_2085);
                $template_2085 = str_ireplace("{{ordenante}}", $incoming->ic_ordenante, $template_2085);

                $res_2085 = UCIRest::Curl($template_2085);

                if(isset($res_2085['error'])){
                    $msg = $res_2085['error'];
                    Utils::MakeLog(
                        "Incoming", 'Fallo autorización de envío de incoming a Core Bancario',
                        "Ejecutando el incoming ID:{$id}. retornó: {$msg}",
                        Auth::user()->id
                    );
                    return ['ok' => false, 'message' => $msg];
                }else{
                    $respuesta_2085['codigo'] = (string)$res_2085[0]->GRQ->MSG ?? 'ERROR';
                    $respuesta_2085['mensaje'] = (string)$res_2085[0]->GRS->MSGU ?? 'ERROR';
                    if($respuesta_2085['codigo'] != 'ERROR'){
                        $incoming->ic_core = 1;
                        $incoming->ic_status = Constants::ESTATUS_INCOMING_EJECUTADO;
                        $incoming->ic_core_codigo = $respuesta_2085['codigo'];
                        $incoming->ic_core_refer = $codigo;
                        $incoming->save();
                        try {
                            $userLogged = Auth::user();
                            $aud = new incoming_aud();
                            $aud->user_id = $userLogged->id;
                            $aud->transferencia_id = $incoming->id;
                            $aud->user_name =  $userLogged->nombre.' '.$userLogged->apellido;
                            $aud->estatus = $incoming->ic_status;
                            $aud->action = 'Ejecucion';
                            $aud->description = 'Se mando la transaccion autorización incoming al core';
                            $aud->save();
                        }catch (\Exception $e){
                            $userLogged = Auth::user();
                            $logs = new exception_logs();
                            $logs->user_id = $userLogged->id;
                            $logs->user_name = $userLogged->nombre . ' ' . $userLogged->apellido;
                            $logs->mensaje = $e->getMessage();
                            $logs->linea = $e->getLine();
                            $logs->archivo = $e->getFile();
                            $logs->save();
                        }
                        $msg = $respuesta_2085['mensaje'];
                        Utils::MakeLog(
                            "Incoming", 'Exito autorización de envío de incoming a Core Bancario',
                            "Ejecutando el incoming ID:{$id}. retornó: {$msg}",
                            Auth::user()->id
                        );
                        return ['ok' => true, 'codigo'=>$respuesta_2085['codigo'], 'message'=> $msg];
                    }
                }
            }

        }catch (\Exception $e) {
            $userLogged = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $userLogged->id;
            $logs->user_name = $userLogged->nombre . ' ' . $userLogged->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return ['ok' => false, 'message'=>$e->getMessage() ];
        }

    }


    /**
     * Se crea la transaccion de Nota de Debito
     * 04-4003
     *
     */
    public static function nota_debito($cuenta, $descripcion, $monto, $concepto, $dconcepto, $codrubro){
        try {

            $cuentaOrigenInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            $nombreOrigen = str_ireplace('&',  '',$cuentaOrigenInfo->nombrelegal);
            $descripcion = str_ireplace('&',  '',$descripcion);
            $template = UCIRest::getTemplate("nota_debito");
            $subsistema = "04";
            $transaccion = "6039";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template = str_ireplace("{{documento}}", $cuentaOrigenInfo->identificacion, $template);
            $template = str_ireplace("{{cpersona}}", $cuentaOrigenInfo->cpersona_cliente, $template);
            $template = str_ireplace("{{nombre}}", $nombreOrigen, $template);
            $template = str_ireplace("{{cuenta}}", $cuentaOrigenInfo->ccuenta, $template);
            $template = str_ireplace("{{old_cuenta}}", $cuentaOrigenInfo->ccuenta, $template);
            $template = str_ireplace("{{moneda}}", $cuentaOrigenInfo->cmoneda, $template);
            $template = str_ireplace("{{old_moneda}}", $cuentaOrigenInfo->cmoneda, $template);
            $template = str_ireplace("{{monto}}", $monto, $template);
            $template = str_ireplace("{{usuario}}", $user, $template);
            $template = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template);
            $template = str_ireplace("{{coficina}}", $cuentaOrigenInfo->coficina, $template);
            $template = str_ireplace("{{rubro}}", $rubro, $template);
            $template = str_ireplace("{{descripcion}}", $descripcion, $template);
            $template = str_ireplace("{{concepto}}", $concepto, $template);
            $template = str_ireplace("{{dconcepto}}", $dconcepto, $template);
            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);
            $template = str_ireplace("{{codrubro}}", $codrubro, $template);

            $res = UCIRest::Curl($template);

            if(isset($res['error'])){
                return response()->json(['ok' => false, 'message' => $res['error']]);
            }else{

                $respuesta['ok'] = true;
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['numero_mensaje'] = UCIRest::getResponseCamValue($res, 'NUMEROMENSAJE') ?? $respuesta['codigo'];
                $respuesta['fecha_real'] = UCIRest::getResponseCamValue($res, 'FREAL') ?? Carbon::now()->format('Y-m-d H:i:s.u');
                $respuesta['fecha_contable'] = UCIRest::getResponseCamValue($res, 'FCONTABLE') ?? Carbon::now()->format('Y-m-d 00:00:00.000');
                $respuesta['moneda'] = $cuentaOrigenInfo->cmoneda;
                $respuesta['transaccion'] = $transaccion;
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';
                return response()->json(['ok' => true, 'data' => $respuesta]);
            }


        }catch (\Exception $e) {
            $logs = new exception_logs();
            $logs->user_id = '1';
            $logs->user_name = 'Nota_debito';
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
            return($respuesta);

        }

    }



    /**
     * Se crea la transaccion de Nota de Credito
     * 04-4003
     *
     */
    public static function nota_credito($cuenta, $descripcion, $monto, $concepto, $dconcepto, $codrubro){
        try {

            $cuentaOrigenInfo = DB::connection('oracle')->table('TCUENTA CU')
                ->select(DB::raw('CU.CCUENTA, PER.NOMBRELEGAL, CU.CMONEDA, PER.IDENTIFICACION, CU.CSUCURSAL, CU.COFICINA, CU.CPERSONA_CLIENTE'))
                ->join('TPERSONA PER', function ($join) {
                    $join->on("PER.CPERSONA", DB::raw('CU.CPERSONA_CLIENTE'));
                    $join->on("PER.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->where(DB::raw("CU.CCUENTA"), $cuenta)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            $nombreOrigen = str_ireplace('&',  '',$cuentaOrigenInfo->nombrelegal);
            $descripcion = str_ireplace('&',  '',$descripcion);
            $template = UCIRest::getTemplate("nota_credito");
            $subsistema = "04";
            $transaccion = "6041";
            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "MAN";
            $rubro = "8";
            $template = str_ireplace("{{documento}}", $cuentaOrigenInfo->identificacion, $template);
            $template = str_ireplace("{{cpersona}}", $cuentaOrigenInfo->cpersona_cliente, $template);
            $template = str_ireplace("{{nombre}}", $nombreOrigen, $template);
            $template = str_ireplace("{{cuenta}}", $cuentaOrigenInfo->ccuenta, $template);
            $template = str_ireplace("{{moneda}}", $cuentaOrigenInfo->cmoneda, $template);
            $template = str_ireplace("{{monto}}", $monto, $template);
            $template = str_ireplace("{{usuario}}", $user, $template);
            $template = str_ireplace("{{csucursal}}", $cuentaOrigenInfo->csucursal, $template);
            $template = str_ireplace("{{descripcion}}", $descripcion, $template);
            $template = str_ireplace("{{concepto}}", $concepto, $template);
            $template = str_ireplace("{{dconcepto}}", $dconcepto, $template);
            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);
            $template = str_ireplace("{{codrubro}}", $codrubro, $template);

            $res = UCIRest::Curl($template);

            if(isset($res['error'])){
                return response()->json(['ok' => false, 'message' => $res['error']]);
            }else{

                $respuesta['ok'] = true;
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['numero_mensaje'] = UCIRest::getResponseCamValue($res, 'NUMEROMENSAJE') ?? $respuesta['codigo'];
                $respuesta['fecha_real'] = UCIRest::getResponseCamValue($res, 'FREAL') ?? Carbon::now()->format('Y-m-d H:i:s.u');
                $respuesta['fecha_contable'] = UCIRest::getResponseCamValue($res, 'FCONTABLE') ?? Carbon::now()->format('Y-m-d 00:00:00.000');
                $respuesta['moneda'] = $cuentaOrigenInfo->cmoneda;
                $respuesta['transaccion'] = $transaccion;
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';
                return response()->json(['ok' => true, 'data' => $respuesta]);
            }


        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = '1';
            $logs->user_name = 'Nota_credito';
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
            return($respuesta);

        }

    }




    /**
     * Se ejecuta en el core la transaccion
     * 04-4003
     *
     * @param $cuenta
     * @param $cpersona
     * @return bool|string
     */
    public static function getBalance($cuenta, $cpersona)
    {
        $respuesta = [];

        try {
            $subsistema = "04";
            $transaccion = "4003";

            $template = UCIRest::getTemplate("saldo_mini");

            $user = config('uci.user');
            $terminal = config('uci.terminal');
            $tipo = "CON";

            if (env('APP_ENV') == 'production') {
//            $user = "CANTRANSF";
//            $terminal = "CANTRANSF";
//            $tipo = "CON";
            }

            $template = str_ireplace("{{cuenta}}", $cuenta, $template);
            $template = str_ireplace("{{cpersona}}", $cpersona, $template);

            $template = str_ireplace("{{user}}", $user, $template);
            $template = str_ireplace("{{terminal}}", $terminal, $template);
            $template = str_ireplace("{{tipo}}", $tipo, $template);
            $template = str_ireplace("{{subsistema}}", $subsistema, $template);
            $template = str_ireplace("{{transaccion}}", $transaccion, $template);
            $res = UCIRest::Curl($template);
            if(!isset($res->DET->TBL[1]->REG->CAM[0]->VAL)){
                throw new \Exception('ha ocurrido un error: ' .$res );
            }

            $res=json_decode($res->DET->TBL[1]->REG->CAM[0]->VAL , true);
            $respuesta['ok'] = true;
            $respuesta['saldo'] = $res;

            return $respuesta ;

        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
            return($respuesta);

        }

    }

    public static function enviarConsultaCore(
        $templateName,
        $tipo,
        $subsistema,
        $transaccion,
        array $replacements,
        $usuarioMensaje = null
    ) {
        $template = UCIRest::getTemplate($templateName);
        $template = str_ireplace('{{user}}', config('uci.user'), $template);
        $template = str_ireplace(
            '{{terminal}}',
            config('uci.terminal'),
            $template
        );
        $template = str_ireplace('{{tipo}}', $tipo, $template);
        $template = str_ireplace('{{subsistema}}', $subsistema, $template);
        $template = str_ireplace('{{transaccion}}', $transaccion, $template);
        $template = str_ireplace(array_keys($replacements), array_values($replacements), $template);
        if (trim((string) $usuarioMensaje) !== '') {
            $template = self::asignarUsuarioMensaje($template, $usuarioMensaje);
        }
        $template = preg_replace('/<MSG><\/MSG>/', '<MSG>' . uniqid('', true) . '</MSG>', $template);
        $fcn = $replacements['{{fcn}}'] ?? Carbon::now()->format('Y-m-d');
        $template = preg_replace(
            '/<FCN><\/FCN>/',
            '<FCN>' . $fcn . '</FCN>',
            $template
        );
        $tpp = $replacements['{{tpp}}'] ?? 'Join';
        $template = str_ireplace(
            '<TPP>Join</TPP>',
            '<TPP>' . $tpp . '</TPP>',
            $template
        );

        $response = UCIRest::Curl($template);

        if (is_array($response) && isset($response['ok']) && $response['ok'] === false) {
            return [
                'ok' => false,
                'message' => $response['error'] ?? 'Error en consulta al core',
            ];
        }

        return [
            'ok' => true,
            'data' => $response,
        ];
    }

    private static function asignarUsuarioMensaje($template, $usuario)
    {
        $seguro = htmlspecialchars(
            trim((string) $usuario),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );

        return preg_replace_callback(
            '/<USR>.*?<\/USR>/',
            function () use ($seguro) {
                return '<USR>' . $seguro . '</USR>';
            },
            $template,
            1
        );
    }

    public static function solicitudReversoTransaccion($numeroMensaje, $cuenta, $monto, $moneda, $fechaReal = null, $fechaContable = null, $usuario = null, $transaccionOriginal = '6041')
    {
        $usuario = $usuario ?? config('uci.user');
        $template = UCIRest::getTemplate('solicitud_reverso_transaccion');
        $fechaReal = $fechaReal ?? Carbon::now()->format('Y-m-d H:i:s.u');
        $fechaContable = $fechaContable ?? Carbon::now()->format('Y-m-d 00:00:00.000');
        $fechaContable = preg_replace('/\.0$/', '.000', $fechaContable);

        $replaces = [
            '{{user}}' => $usuario,
            '{{terminal}}' => config('uci.terminal'),
            '{{tipo}}' => 'MAN',
            '{{subsistema}}' => '03',
            '{{transaccion}}' => '6031',
            '{{numero_mensaje}}' => $numeroMensaje,
            '{{cuenta}}' => $cuenta,
            '{{monto}}' => $monto,
            '{{moneda}}' => $moneda,
            '{{fecha_real}}' => $fechaReal,
            '{{fecha_contable}}' => $fechaContable,
            '{{fecha_contable_val}}' => str_replace('.000', '.0', $fechaContable),
            '{{usuario_reverso}}' => $usuario,
            '{{transaccion_original}}' => $transaccionOriginal,
        ];

        return UCIRest::Curl(str_ireplace(array_keys($replaces), array_values($replaces), $template));
    }

    public static function autorizarReversoTransaccion($numeroMensaje, $cuenta, $monto, $moneda, $fechaReal = null, $fechaContable = null, $usuario = null, $transaccionOriginal = '6041')
    {
        $usuario = $usuario ?? config('uci.user');
        $template = UCIRest::getTemplate('autorizar_reverso_transaccion');
        $fechaReal = $fechaReal ?? Carbon::now()->format('Y-m-d H:i:s.u');
        $fechaContable = $fechaContable ?? Carbon::now()->format('Y-m-d 00:00:00.000');
        $fechaContable = preg_replace('/\.0$/', '.000', $fechaContable);

        $replaces = [
            '{{user}}' => $usuario,
            '{{terminal}}' => config('uci.terminal'),
            '{{tipo}}' => 'MAN',
            '{{subsistema}}' => '03',
            '{{transaccion}}' => '6032',
            '{{numero_mensaje}}' => $numeroMensaje,
            '{{cuenta}}' => $cuenta,
            '{{monto}}' => $monto,
            '{{moneda}}' => $moneda,
            '{{fecha_real}}' => $fechaReal,
            '{{fecha_contable}}' => $fechaContable,
            '{{fecha_contable_val}}' => str_replace('.000', '.0', $fechaContable),
            '{{usuario_reverso}}' => $usuario,
            '{{transaccion_original}}' => $transaccionOriginal,
        ];

        return UCIRest::Curl(str_ireplace(array_keys($replaces), array_values($replaces), $template));
    }

    private static function getResponseCamValue($response, $name)
    {
        if (!isset($response->DET->TBL)) {
            return null;
        }

        foreach ($response->DET->TBL as $table) {
            foreach ($table->REG as $register) {
                foreach ($register->CAM as $field) {
                    if ((string)$field['name'] === $name && isset($field->VAL)) {
                        return (string)$field->VAL;
                    }
                }
            }
        }

        return null;
    }

    private static function applyUciIdentity($template)
    {
        $user = htmlspecialchars(
            (string) config('uci.user'),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $persona = htmlspecialchars(
            (string) config('uci.persona'),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $clientName = htmlspecialchars(
            trim((string) config('uci.client_name')),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $profiles = htmlspecialchars(
            (string) config('uci.profiles'),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $terminal = htmlspecialchars(
            (string) config('uci.terminal'),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );

        return str_ireplace(
            [
                '{{uci_user}}',
                '{{uci_persona}}',
                '{{uci_client_name}}',
                '{{uci_profiles}}',
                '{{user}}',
                '{{terminal}}',
            ],
            [$user, $persona, $clientName, $profiles, $user, $terminal],
            $template
        );
    }

    public static function Curl($datos)
    {
        try {
            $datos = self::applyUciIdentity($datos);
            $uciUser = config('uci.user');
            $data = DB::connection('oracle')->table('TUSUARIOS')
                ->select(DB::raw('*'))
                ->where("CUSUARIO", $uciUser)
                ->where(DB::raw("FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))
                ->first();

            if ($data && $data->cestatususuario !== 'ACT') {
                DB::connection('oracle')->update(
                    "UPDATE FITCOMPASS.TUSUARIOS t"
                    . " SET t.CESTATUSUSUARIO = 'ACT'"
                    . " WHERE t.CUSUARIO = '" . $uciUser . "'"
                    . " AND t.FHASTA = FNCFHASTA()"
                );
            }

            $url = env('URL_API_CORE').'/UCIWS/services/UCIWSBean';
            $curl = curl_init();
            $rawText = '<Envelope xmlns="http://schemas.xmlsoap.org/soap/envelope/"><Body><processXML xmlns="http://ws.uci.fitbank.com"><pParam><![CDATA[' . $datos . ']]></pParam></processXML></Body></Envelope>';

            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                // CURLOPT_TIMEOUT => 0,
                
                // Tiempo máximo en segundos para intentar ESTABLECER la conexión inicial
                CURLOPT_CONNECTTIMEOUT => 10,
                // Tiempo máximo en segundos para TODA la operación (conexión + recibir la respuesta)
                CURLOPT_TIMEOUT => 30,

                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $rawText,
                CURLOPT_HTTPHEADER => array(
                    'SOAPAction:  ""',
                    'Content-Type: application/xml'
                ),
            ));
            // echo "CURL TO SEND: <pre>".print_r($curl, true)."</pre>";
            $response = curl_exec($curl);

            curl_close($curl);
            $response = stripslashes($response);
            $response = str_replace("\n", "", $response);
            $response = str_replace("\t", "", $response);
            $data = htmlspecialchars_decode($response);
            if (strpos($data, '<FITBANK>') === false) {
                $data = htmlspecialchars_decode($data);
            }
            preg_match('/<FITBANK>(.*?)<\/FITBANK>/', $data, $coincidencias);
            $data = str_replace("<*>", "", $coincidencias[1]);

            if(str_ireplace("init","init/", $data) !== false){
                $data = str_ireplace("init","init/", $data);
            }
            $txt = "<FITBANK>$data</FITBANK>";
            $erroresPrevios = libxml_use_internal_errors(true);
            $res = simplexml_load_string($txt);
            libxml_clear_errors();
            libxml_use_internal_errors($erroresPrevios);

            if ($res === false) {
                throw new \Exception('El core devolvió una respuesta que no se pudo leer');
            }

            $attributes = $res->GRS->attributes();
            $responseCode = '';
            if ($attributes !== null && isset($attributes['cod'])) {
                $responseCode = (string) $attributes['cod'];
            }
            if ($responseCode !== '0') {
                $mensaje = trim((string) $res->GRS->MSGU);
                if ($mensaje === '') {
                    $mensaje = 'El core rechazó la operación y no devolvió un mensaje';
                }
                throw new \Exception($mensaje);
            }
        } catch (\Exception $e) {
            $res = [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
        return $res;
    }


    private static function getTemplate(string $type)
    {
        $template = "";

        switch ($type) {
            case "saldo":

                $body = '
        <TBL alias="tcuenta1002" blq="0" mpg="0" name="TCUENTA" npg="1" nrg="1" ract="0">
            <CRI alias="tcuenta1002" cond="LIKE" name="CCUENTA" val="{{cuenta}}"/>
            <REG numero="0">
                <CAM alias="TMONEDAS" name="CMONEDA" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tcuenta1002" desde="CMONEDA" hacia="CMONEDA" val=""/>
                </CAM>
                <CAM alias="tcuenta1002" name="CCUENTA" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tcuentaspersona1" blq="0" mpg="0" name="TCUENTASPERSONA" npg="1" nrg="1" ract="0">
            <JOIN alias="tpersona1002" name="TPERSONA" type="LEFT_OUTER_JOIN">
                <DEP aliasDesde="tcuentaspersona1" desde="CPERSONA" hacia="CPERSONA" val=""/>
            </JOIN>
            <JOIN alias="tnatinfoadicional1" name="TNATURALINFORMACIONADICIONAL" type="LEFT_OUTER_JOIN">
                <DEP aliasDesde="tpersona1002" desde="CPERSONA" hacia="CPERSONA" val=""/>
            </JOIN>
            <JOIN alias="timagenes0" name="TIMAGENES" type="LEFT_OUTER_JOIN">
                <DEP aliasDesde="tnatinfoadicional1" desde="CIMAGEN_FOTO" hacia="CIMAGEN" val=""/>
            </JOIN>
            <CRI alias="tpersona1002" cond="LIKE" name="CPERSONA" val="{{cpersona}}"/>
            <CRI alias="tcuentaspersona1" cond="=" name="CCUENTA" val="{{cuenta}}"/>
            <CRI alias="tnatinfoadicional1" cond="LIKE" name="CPERSONA"/>
            <CRI alias="tpersona1002" cond="=" name="CPERSONA"/>
            <CRI alias="timagenes0" cond="LIKE" name="CIMAGEN"/>
            <REG numero="0">
                <CAM alias="tpersona1002" name="IDENTIFICACION" pk="0"/>
                <CAM alias="timagenes0" name="IMAGEN" pk="0"/>
                <CAM alias="tpersona1002" name="NOMBRELEGAL" pk="0"/>
                <CAM alias="TCUENTA" name="NOMBRECUENTA" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tcuentaspersona1" desde="CCUENTA" hacia="CCUENTA" val=""/>
                </CAM>
                <CAM alias="tpersona1002" name="CPERSONA" pk="0"/>
                <CAM alias="tcuentaspersona1" name="CCUENTA" pk="0"/>
                <CAM alias="tnatinfoadicional1" name="CPERSONA" pk="0"/>
                <CAM alias="timagenes0" name="CIMAGEN" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tCuenta" blq="0" mpg="0" name="TCUENTA" npg="1" nrg="1" ract="0">
            <CRI alias="tCuenta" cond="=" name="CCUENTA" val="{{cuenta}}"/>
            <REG numero="0">
                <CAM alias="tCuenta" name="CGRUPOPRODUCTO" pk="0"/>
                <CAM alias="TGRUPOSPRODUCTO" name="DESCRIPCION" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CSUBSISTEMA" hacia="CSUBSISTEMA" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CGRUPOPRODUCTO" hacia="CGRUPOPRODUCTO" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="CSUCURSAL" pk="0"/>
                <CAM alias="TSUCURSALES" name="NOMBRE" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CSUCURSAL_APERTURA" hacia="CSUCURSAL" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="CPRODUCTO" pk="0"/>
                <CAM alias="TPRODUCTO" name="DESCRIPCION" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CSUBSISTEMA" hacia="CSUBSISTEMA" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CGRUPOPRODUCTO" hacia="CGRUPOPRODUCTO" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CPRODUCTO" hacia="CPRODUCTO" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="COFICINA" pk="0"/>
                <CAM alias="TOFICINAS" name="NOMBRE" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="COFICINA_APERTURA" hacia="COFICINA" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="CESTATUSCUENTA" pk="0"/>
                <CAM alias="TESTATUSCUENTA" name="DESCRIPCION" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CSUBSISTEMA" hacia="CSUBSISTEMA" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CESTATUSCUENTA" hacia="CESTATUSCUENTA" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="CUSUARIO_OFICIALCUENTA" pk="0"/>
                <CAM alias="VOFICIALESCUENTA" name="NOMBRELEGAL" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CUSUARIO_OFICIALCUENTA" hacia="CUSUARIO" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CSUBSISTEMA" hacia="CSUBSISTEMA" val=""/>
                    <DEP aliasDesde="tCuenta" desde="CTIPOBANCA" hacia="CTIPOBANCA" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="CCONDICIONOPERATIVA" pk="0"/>
                <CAM alias="TCONDICIONESOPERATIVAS" name="DESCRIPCION" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tCuenta" desde="CCONDICIONOPERATIVA" hacia="CCONDICIONOPERATIVA" val=""/>
                </CAM>
                <CAM alias="tCuenta" name="FAPERTURA" pk="0"/>
                <CAM alias="tCuenta" name="CCUENTA" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tcuenta1" blq="0" mpg="0" name="TCUENTA" npg="1" nrg="1" ract="0">
            <JOIN alias="tpcv0" name="TPRODUCTOCAPTACIONESVISTA" type="LEFT_OUTER_JOIN">
                <DEP aliasDesde="tcuenta1" desde="CSUBSISTEMA" hacia="CSUBSISTEMA" val=""/>
                <DEP aliasDesde="tcuenta1" desde="CGRUPOPRODUCTO" hacia="CGRUPOPRODUCTO" val=""/>
                <DEP aliasDesde="tcuenta1" desde="CPRODUCTO" hacia="CPRODUCTO" val=""/>
            </JOIN>
            <CRI alias="tcuenta1" cond="LIKE" name="CCUENTA" val="{{cuenta}}"/>
            <CRI alias="tpcv0" cond="LIKE" name="CSUBSISTEMA"/>
            <CRI alias="tpcv0" cond="LIKE" name="CGRUPOPRODUCTO"/>
            <CRI alias="tpcv0" cond="LIKE" name="CPRODUCTO"/>
            <REG numero="0">
                <CAM alias="tpcv0" name="SOBREGIROCONTRATADO" pk="0"/>
                <CAM alias="tpcv0" name="SOBREGIROOCASIONAL" pk="0"/>
                <CAM alias="tpcv0" name="SOBRECHEQUES" pk="0"/>
                <CAM alias="tpcv0" name="CHEQUES" pk="0"/>
                <CAM alias="TCUENTALIBRETAS" name="SALDOLIBRETA" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tcuenta1" desde="CCUENTA" hacia="CCUENTA" val=""/>
                </CAM>
                <CAM alias="tpcv0" name="LIBRETA" pk="0"/>
                <CAM alias="tcuenta1" name="CCUENTA" pk="0"/>
                <CAM alias="tpcv0" name="CSUBSISTEMA" pk="0"/>
                <CAM alias="tpcv0" name="CGRUPOPRODUCTO" pk="0"/>
                <CAM alias="tpcv0" name="CPRODUCTO" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="E-SALDOS" blq="0" mpg="0" name="SALDOS" npg="1" nrg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="E-SALDOS" name="SCONTABLE" pk="0"/>
                <CAM alias="E-SALDOS" name="PACTUAL" pk="0"/>
                <CAM alias="E-SALDOS" name="SRETENCIONES" pk="0"/>
                <CAM alias="E-SALDOS" name="SBLOQUEADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SPIGNORADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SDISPONIBLE" pk="0"/>
                <CAM alias="E-SALDOS" name="CTASCOBRAR" pk="0"/>
                <CAM alias="E-SALDOS" name="SEFECTIVO" pk="0"/>
                <CAM alias="E-SALDOS" name="SRETENCIONJUDICIAL" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTORCONTRATADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SCONTRATADO" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTOROCASIONAL" pk="0"/>
                <CAM alias="E-SALDOS" name="SOCASIONAL" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTORCHEQUES" pk="0"/>
                <CAM alias="E-SALDOS" name="SCHEQUES" pk="0"/>
                <CAM alias="E-SALDOS" name="SINDIRECTO" pk="0"/>
                <CAM alias="E-SALDOS" name="PROTESTOS" pk="0"/>
                <CAM alias="E-SALDOS" name="REVOCADOS" pk="0"/>
                <CAM alias="E-SALDOS" name="DEVUELTOS" pk="0"/>
                <CAM alias="E-SALDOS" name="SDEUDOR" pk="0"/>
                <CAM alias="E-SALDOS" name="DEPDEVUELTOS" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="PROMEDIOS" blq="0" mpg="0" name="PROMEDIOS" npg="1" nrg="1" ract="0" readonly="true">
            <CRI alias="PROMEDIOS" cond="=" name="TIPOPROMEDIO" val="3"/>
            <CRI alias="PROMEDIOS" cond="=" name="CCUENTA" val="{{cuenta}}"/>
            <REG numero="0">
                <CAM alias="PROMEDIOS" name="PMENSUAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="PTRIMESTRAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="PSEMESTRAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="TIPOPROMEDIO" pk="0"/>
                <CAM alias="PROMEDIOS" name="CCUENTA" pk="0"/>
            </REG>
        </TBL>
                ';
                break;
            case "saldo_mini":

                $body = '
        <TBL alias="tcuenta1002" blq="0" mpg="0" name="TCUENTA" npg="1" nrg="1" ract="0">
            <CRI alias="tcuenta1002" cond="LIKE" name="CCUENTA" val="{{cuenta}}"/>
            <REG numero="0">
                <CAM alias="TMONEDAS" name="CMONEDA" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tcuenta1002" desde="CMONEDA" hacia="CMONEDA" val=""/>
                </CAM>
                <CAM alias="tcuenta1002" name="CCUENTA" pk="0"/>
            </REG>
        </TBL>

        <TBL alias="E-SALDOS" blq="0" mpg="0" name="SALDOS" npg="1" nrg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="E-SALDOS" name="SCONTABLE" pk="0"/>
                <CAM alias="E-SALDOS" name="PACTUAL" pk="0"/>
                <CAM alias="E-SALDOS" name="SRETENCIONES" pk="0"/>
                <CAM alias="E-SALDOS" name="SBLOQUEADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SPIGNORADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SDISPONIBLE" pk="0"/>
                <CAM alias="E-SALDOS" name="CTASCOBRAR" pk="0"/>
                <CAM alias="E-SALDOS" name="SEFECTIVO" pk="0"/>
                <CAM alias="E-SALDOS" name="SRETENCIONJUDICIAL" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTORCONTRATADO" pk="0"/>
                <CAM alias="E-SALDOS" name="SCONTRATADO" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTOROCASIONAL" pk="0"/>
                <CAM alias="E-SALDOS" name="SOCASIONAL" pk="0"/>
                <CAM alias="E-SALDOS" name="AUTORCHEQUES" pk="0"/>
                <CAM alias="E-SALDOS" name="SCHEQUES" pk="0"/>
                <CAM alias="E-SALDOS" name="SINDIRECTO" pk="0"/>
                <CAM alias="E-SALDOS" name="PROTESTOS" pk="0"/>
                <CAM alias="E-SALDOS" name="REVOCADOS" pk="0"/>
                <CAM alias="E-SALDOS" name="DEVUELTOS" pk="0"/>
                <CAM alias="E-SALDOS" name="SDEUDOR" pk="0"/>
                <CAM alias="E-SALDOS" name="DEPDEVUELTOS" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="PROMEDIOS" blq="0" mpg="0" name="PROMEDIOS" npg="1" nrg="1" ract="0" readonly="true">
            <CRI alias="PROMEDIOS" cond="=" name="TIPOPROMEDIO" val="3"/>
            <CRI alias="PROMEDIOS" cond="=" name="CCUENTA" val="{{cuenta}}"/>
            <REG numero="0">
                <CAM alias="PROMEDIOS" name="PMENSUAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="PTRIMESTRAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="PSEMESTRAL" pk="0"/>
                <CAM alias="PROMEDIOS" name="TIPOPROMEDIO" pk="0"/>
                <CAM alias="PROMEDIOS" name="CCUENTA" pk="0"/>
            </REG>
        </TBL>
                ';
                break;
            case "046132":

                $body = '
<TBL alias="giros" blq="0" mpg="0" name="TGIROSTRANSFERENCIASAUTORIZADO" npg="1" ract="0">
<REG numero="0">
<CAM alias="giros" name="IDENTIFICACIONORDENANTE" pk="0">
<VAL>{{documento_origen}}</VAL>
</CAM>
<CAM alias="giros" name="IDENTIFICACIONBENEFICIARIO" pk="0">
<VAL>{{documento_destino}}</VAL>
</CAM>
<CAM alias="giros" name="NOMBREORDENANTE" pk="0">
<VAL>{{nombre_origen}}</VAL>
</CAM>
<CAM alias="giros" name="NOMBREBENEFICIARIO" pk="0">
<VAL>{{nombre_destino}}</VAL>
</CAM>
<CAM alias="giros" name="CCUENTA_DEBITO" pk="0">
<VAL>{{cuenta_origen}}</VAL>
</CAM>
<CAM alias="giros" name="CCUENTA_CREDITO" pk="0">
<VAL>{{cuenta_destino}}</VAL>
</CAM>
<CAM alias="giros" name="CMONEDA" pk="0">
<VAL>{{moneda_origen}}</VAL>
</CAM>
<CAM alias="giros" name="MONTO" pk="0">
<VAL>{{monto}}</VAL>
</CAM>
<CAM alias="giros" name="DETALLE" pk="0">
<VAL>{{descripcion}}</VAL>
</CAM>
<CAM alias="giros" name="ESTATUSGIROTRANSFERENCIA" pk="0">
<VAL>SOL</VAL>
</CAM>
<CAM alias="giros" name="CSUBSISTEMA" pk="0">
<VAL>04</VAL>
</CAM>
<CAM alias="giros" name="CTRANSACCION" pk="0">
<VAL>6042</VAL>
</CAM>
<CAM alias="giros" name="VERSIONTRANSACCION" pk="0">
<VAL>01</VAL>
</CAM>
<CAM alias="giros" name="CUSUARIO" pk="0">
<VAL>{{usuario}}</VAL>
</CAM>
<CAM alias="giros" name="RUBRO" pk="0">
<VAL>{{rubro}}</VAL>
</CAM>
<CAM alias="giros" name="COFICINA" pk="0">
<VAL>{{coficina}}</VAL>
</CAM>
<CAM alias="giros" name="CSUCURSAL" pk="0">
<VAL>{{csucursal}}</VAL>
</CAM>
<CAM alias="giros" name="TIPOTRANSFERENCIA" pk="0"/>
</REG>
</TBL>
<CTL>
<CAM name="f1identificacion" pk="0">
<VAL>{{documento_destino}}</VAL>
</CAM>
<CAM name="f1nombrecliente" pk="0">
<VAL>{{documento_destino}}</VAL>
</CAM>
<CAM name="f1numerocuenta" pk="0">
<VAL>{{cuenta_destino}}</VAL>
</CAM>
<CAM name="f1valor" pk="0"/>
<CAM name="f1observaciones" pk="0">
<VAL>{{descripcion}}</VAL>
</CAM>
<CAM name="f1_comision2" pk="0"/>
<CAM name="_REAL_CHANNEL" pk="0">
<VAL>W3</VAL>
</CAM>
<CAM alias="" name="_DATE_TIME" pk="0">
<VAL>2999-12-31 00:00:00.0</VAL>
</CAM>
<CAM alias="" name="FIT_PROFILES" pk="0">
<VAL>{{uci_profiles}}</VAL>
</CAM>
<CAM alias="" name="CUSUARIOREAL" pk="0"/>
<CAM alias="" name="USR" pk="0">
<VAL>{{uci_user}}</VAL>
</CAM>
<CAM alias="" name="DIASVIGENCIA" pk="0">
<VAL>960</VAL>
</CAM>
<CAM alias="" name="CPERSONA_USUARIO" pk="0">
<VAL>{{uci_persona}}</VAL>
</CAM>
<CAM alias="" name="_ClientName" pk="0">
<VAL>{{uci_client_name}}</VAL>
</CAM>
<CAM alias="" name="_AUTOLOTE" pk="0"/>
<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
<VAL>0</VAL>
</CAM>
<CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
<CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
<CAM alias="" name="__BPM_CALL_" pk="0"/>
</CTL>
                ';
                break;
            case 'autorize':
                $body = '
            <TBL alias="giros" blq="0" mpg="0" name="TGIROSTRANSFERENCIASAUTORIZADO" npg="1" nrg="1" ract="0">
            <CRI alias="giros" cond="LIKE" name="SGIROTRANSFERENCIAAUTORIZADO" val="{{codigo}}"/>
            <CRI alias="giros" cond="LIKE" name="SGIROTRANSFERENCIAAUTORIZADO" ord="1" tipo="ORDER"/>
            <CRI alias="giros" cond="LIKE" name="CTRANSACCION" val=""/>
            <REG numero="0">
                <CAM alias="giros" name="IDENTIFICACIONORDENANTE" pk="0">
                    <VAL>{{documento_origen}}</VAL>
                    <OLDVAL>{{documento_origen}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="NOMBREORDENANTE" pk="0">
                    <VAL>{{nombre_origen}}</VAL>
                    <OLDVAL>{{nombre_origen}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="CCUENTA_DEBITO" pk="0">
                    <VAL>{{cuenta_origen}}</VAL>
                    <OLDVAL>{{cuenta_origen}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="IDENTIFICACIONBENEFICIARIO" pk="0">
                    <VAL>{{documento_destino}}</VAL>
                    <OLDVAL>{{documento_destino}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="NOMBREBENEFICIARIO" pk="0">
                    <VAL>{{nombre_destino}}</VAL>
                    <OLDVAL>{{nombre_destino}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="CCUENTA_CREDITO" pk="0">
                    <VAL>{{cuenta_destino}}</VAL>
                    <OLDVAL>{{cuenta_destino}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="CMONEDA" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                    <OLDVAL>{{moneda_origen}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="MONTO" pk="0">
                    <VAL>{{monto}}</VAL>
                    <OLDVAL>{{monto}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="DETALLE" pk="0">
                    <VAL>{{descripcion}}</VAL>
                    <OLDVAL>{{descripcion}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="RUBRO" pk="0">
                    <VAL>{{rubro}}</VAL>
                    <OLDVAL>{{rubro}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="ESTATUSGIROTRANSFERENCIA" pk="0">
                    <VAL>AUT</VAL>
                    <OLDVAL>SOL</OLDVAL>
                </CAM>
                <CAM alias="giros" name="SGIROTRANSFERENCIAAUTORIZADO" pk="1">
                    <VAL>{{codigo}}</VAL>
                    <OLDVAL>{{codigo}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="CTRANSACCION" pk="0">
                    <VAL>{{transaccion}}</VAL>
                    <OLDVAL>{{transaccion}}</OLDVAL>
                </CAM>
                <CAM alias="giros" name="VERSIONCONTROL" pk="0">
                    <VAL>0</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
            </REG>
        </TBL>

             <TBL alias="FINANCIERO" blq="0" financial="true" mpg="0" name="FINANCIERO" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>1</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
            <REG numero="1">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta_destino}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
            <REG numero="2">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>7</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta_destino}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>0.00</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
        </TBL>
            <CTL>
<CAM name="f1identificacion" pk="0">
    <VAL>{{documento_destino}}</VAL>
</CAM>
<CAM name="f1nombrecliente" pk="0">
    <VAL>{{documento_destino}}</VAL>
</CAM>
<CAM name="f1numerocuenta" pk="0">
    <VAL>{{cuenta_destino}}</VAL>
</CAM>
<CAM name="f1valor" pk="0"/>
<CAM name="f1observaciones" pk="0">
    <VAL>{{descripcion}}</VAL>
</CAM>
<CAM name="DOCUMENTO" pk="0">
<VAL>{{codigo}}</VAL>
</CAM>
<CAM name="DESCRIPCION" pk="0">
    <VAL>{{descripcion}}</VAL>
</CAM>
<CAM name="f1_comision2" pk="0"/>
<CAM name="_REAL_CHANNEL" pk="0">
    <VAL>W3</VAL>
</CAM>
<CAM alias="" name="_DATE_TIME" pk="0">
    <VAL>2999-12-31 00:00:00.0</VAL>
</CAM>
<CAM alias="" name="FIT_PROFILES" pk="0">
    <VAL>{{uci_profiles}}</VAL>
</CAM>
<CAM alias="" name="CUSUARIOREAL" pk="0"/>
<CAM alias="" name="USR" pk="0">
    <VAL>{{uci_user}}</VAL>
</CAM>
<CAM alias="" name="DIASVIGENCIA" pk="0">
    <VAL>960</VAL>
</CAM>
<CAM alias="" name="CPERSONA_USUARIO" pk="0">
    <VAL>{{uci_persona}}</VAL>
</CAM>
<CAM alias="" name="_ClientName" pk="0">
    <VAL>{{uci_client_name}}</VAL>
</CAM>
<CAM alias="" name="_AUTOLOTE" pk="0"/>
<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
    <VAL>0</VAL>
</CAM>
<CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
<CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
<CAM alias="" name="__BPM_CALL_" pk="0"/>
</CTL>
                ';
                break;
            case 'incoming':
                $body='
        <TBL alias="tgirostransaut" blq="0" mpg="0" name="TGIROSTRANSFERENCIASAUTORIZADO" npg="1" ract="0">
            <REG numero="0">
                <CAM alias="tgirostransaut" name="SGIROTRANSFERENCIAAUTORIZADO" pk="0"/>
                <CAM alias="tgirostransaut" name="ESTATUSGIROTRANSFERENCIA" pk="0">
                    <VAL>SOL</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CCUENTA_CREDITO" pk="0">
                    <VAL>{{cuenta}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CMONEDA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CPERSONA_ORDENANTE" pk="0">
                    <VAL>{{codigo_cliente}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CCUENTA_DEBITO" pk="0">
                    <VAL>{{codigo_cuenta}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="MONTO" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="NOMBREORDENANTE" pk="0">
                    <VAL>{{nombre_ordenante}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="DIRECCION" pk="0">
                    <VAL>{{banco_origen}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="DETALLE" pk="0">
                    <VAL>{{descripcion}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CSUBSISTEMA" pk="0">
                    <VAL>04</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CTRANSACCION" pk="0">
                    <VAL>{{transaccion}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="VERSIONTRANSACCION" pk="0">
                    <VAL>01</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="COFICINA" pk="0">
                    <VAL>1</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CSUCURSAL" pk="0">
                    <VAL>1000</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CPERSONA_COMPANIADEBITO" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="CPERSONA_COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="FHASTA" pk="0"/>
                <CAM alias="tgirostransaut" name="CUSUARIO" pk="0">
                    <VAL>{{usuario}}</VAL>
                </CAM>
                <CAM alias="tgirostransaut" name="TIPOTRANSFERENCIA" pk="0">
                    <VAL>EXTR</VAL>
                </CAM>
            </REG>
        </TBL>
        <TBL alias="EXCHANGE" blq="0" mpg="0" name="EXCHANGE" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="EXCHANGE" name="COTIZACIONCOMPRA" pk="0">
                    <VAL>1.000000</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="COTIZACIONVENTA" pk="0">
                    <VAL>1.000000</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="VALORMONEDACUENTA" pk="0">
                    <VAL>30.00</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="FORMAPAGO" pk="0"/>
                <CAM alias="EXCHANGE" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="EXCHANGE" name="DESCODCONTABLE" pk="0"/>
                <CAM alias="EXCHANGE" name="CUENTAMOVIMIENTO" pk="0">
                    <VAL>{{cuenta}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="CUENTAORIGEN" pk="0">
                    <VAL>{{cuenta}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="VALORMOVIMIENTO" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="MONEDAMOVIMIENTO" pk="0"/>
                <CAM alias="EXCHANGE" name="COMPANIAMOVIMIENTO" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="MONEDAORIGEN" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="VALORORIGEN" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="VALORDESTINO" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="TIPODECAMBIO" pk="0">
                    <VAL>L</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="ORIGENDESTINO" pk="0">
                    <VAL>O</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="MONEDA" pk="0"/>
                <CAM alias="EXCHANGE" name="CUENTADESTINO" pk="0">
                    <VAL>{{codigo_cuenta}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="MONEDADESTINO" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="PROCESAFINANCIERO" pk="0">
                    <VAL>O</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="SUBSISTEMATRANSACCION" pk="0">
                    <VAL>04</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="TRANSACCION" pk="0">
                    <VAL>{{transaccion}}</VAL>
                </CAM>
                <CAM alias="EXCHANGE" name="VERSION" pk="0">
                    <VAL>01</VAL>
                </CAM>
            </REG>
        </TBL>
          <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="NUEVONUMERO" pk="0"/>
        </CTL>
                ';
                break;
            case 'autorize_incoming':
                $body='
        <TBL alias="tgirostransferencias1" blq="0" mpg="0" name="TGIROSTRANSFERENCIASAUTORIZADO" npg="1" nrg="1" ract="0">
			<CRI alias="tgirostransferencias1" cond="=" name="SGIROTRANSFERENCIAAUTORIZADO" val="{{codigo}}"/>
			<CRI alias="tgirostransferencias1" cond="LIKE" name="SGIROTRANSFERENCIAAUTORIZADO" ord="1" tipo="ORDER"/>
			<REG numero="0">
				<CAM alias="tgirostransferencias1" name="ESTATUSGIROTRANSFERENCIA" pk="0">
					<VAL>AUT</VAL>
					<OLDVAL>SOL</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CCUENTA_CREDITO" pk="0">
					<VAL>{{cuenta}}</VAL>
					<OLDVAL>{{cuenta}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CMONEDA" pk="0">
					<VAL>{{moneda}}</VAL>
					<OLDVAL>{{moneda}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CPERSONA_ORDENANTE" pk="0">
					<VAL>{{codigo_cliente}}</VAL>
					<OLDVAL>{{codigo_cliente}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CCUENTA_DEBITO" pk="0">
					<VAL>{{codigo_cuenta}}</VAL>
					<OLDVAL>{{codigo_cuenta}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="MONTO" pk="0">
					<VAL>{{monto}}</VAL>
					<OLDVAL>{{monto}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CSUBSISTEMA" pk="0">
					<VAL>04</VAL>
					<OLDVAL>04</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CTRANSACCION" pk="0">
					<VAL>2085</VAL>
					<OLDVAL>2075</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="VERSIONTRANSACCION" pk="0">
					<VAL>01</VAL>
					<OLDVAL>01</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="COFICINA" pk="0">
					<VAL>1</VAL>
					<OLDVAL>1</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CSUCURSAL" pk="0">
					<VAL>1000</VAL>
					<OLDVAL>1000</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CPERSONA_COMPANIADEBITO" pk="0">
					<VAL>2</VAL>
					<OLDVAL>2</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CPERSONA_COMPANIA" pk="0">
					<VAL>2</VAL>
					<OLDVAL>2</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="FHASTA" pk="1">
					<VAL>2999-12-31 00:00:00.0</VAL>
					<OLDVAL>2999-12-31 00:00:00.0</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="CUSUARIO" pk="0">
					<VAL>{{usuario}}</VAL>
					<OLDVAL>{{usuario}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="TIPOTRANSFERENCIA" pk="0">
					<VAL>EXTR</VAL>
					<OLDVAL>EXTR</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="NOMBREORDENANTE" pk="0">
					<VAL>{{ordenante}}</VAL>
					<OLDVAL>{{ordenante}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="DIRECCION" pk="0">
					<VAL>{{banco_origen}}</VAL>
					<OLDVAL>{{banco_origen}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="DETALLE" pk="0"/>
				<CAM alias="tgirostransferencias1" name="SGIROTRANSFERENCIAAUTORIZADO" pk="1">
					<VAL>{{codigo}}</VAL>
					<OLDVAL>{{codigo}}</OLDVAL>
				</CAM>
				<CAM alias="tgirostransferencias1" name="VERSIONCONTROL" pk="0">
					<VAL>0</VAL>
					<OLDVAL>0</OLDVAL>
				</CAM>
			</REG>
		</TBL>
		<TBL alias="FINANCIERO" blq="0" financial="true" mpg="0" name="FINANCIERO" npg="1" ract="0" readonly="true">
			<REG numero="0">
				<CAM alias="FINANCIERO" name="CODIGO" pk="0">
					<VAL>1</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CUENTA" pk="0">
					<VAL>{{cuenta}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="COMPANIA" pk="0">
					<VAL>2</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
					<VAL>0</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
					<VAL>{{moneda}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
				<CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
				<CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
				<CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
					<VAL>{{moneda}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="VALOR" pk="0">
					<VAL>{{monto}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
				<CAM alias="FINANCIERO" name="DESCRIPCION" pk="0">
					<VAL>{{descripcion}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
			</REG>
			<REG numero="1">
				<CAM alias="FINANCIERO" name="CODIGO" pk="0">
					<VAL>2</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CUENTA" pk="0">
					<VAL>{{codigo_cuenta}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="COMPANIA" pk="0">
					<VAL>2</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
					<VAL>0</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
					<VAL>{{moneda}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
				<CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
				<CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
				<CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
					<VAL>{{moneda}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="VALOR" pk="0">
					<VAL>{{monto}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
				<CAM alias="FINANCIERO" name="DESCRIPCION" pk="0">
					<VAL>{{descripcion}}</VAL>
				</CAM>
				<CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
			</REG>
		</TBL>
		<CTL>
			<CAM name="_JOIN_QUIRK_" pk="0">
				<VAL>true</VAL>
			</CAM>
			<CAM name="TYPE" pk="0">
				<VAL>PDF</VAL>
			</CAM>
			<CAM name="NAME" pk="0">
				<VAL>CERTIFICADO_INNFA</VAL>
			</CAM>
			<CAM name="FINANCIERO" pk="0">
				<VAL>true</VAL>
			</CAM>
			<CAM name="FECHAVALOR" pk="0"/>
			<CAM name="MODO" pk="0">
				<VAL>N</VAL>
			</CAM>
			<CAM name="DOCUMENTO" pk="0">
				<VAL>{{codigo}}</VAL>
			</CAM>
			<CAM name="DOCUMENTOFINAL" pk="0"/>
			<CAM name="CODIGOPERSONA" pk="0"/>
			<CAM name="TIPOPERSONA" pk="0"/>
			<CAM name="TIPOIDENTIFICACION" pk="0"/>
			<CAM name="BENEFICIARIO" pk="0"/>
			<CAM name="CODIGODEPOSITO" pk="0"/>
			<CAM name="CONCEPTO" pk="0"/>
			<CAM name="NUEVASUCURSAL" pk="0"/>
			<CAM name="NUEVAOFICINA" pk="0"/>
			<CAM name="DESCRIPCION" pk="0">
				<VAL>{{descripcion}}</VAL>
			</CAM>
			<CAM name="MOTIVOCHEQUE" pk="0"/>
			<CAM name="NUEVOGRUPOPRODUCTO" pk="0"/>
			<CAM name="CCOMPANIA" pk="0"/>
			<CAM name="_REAL_CHANNEL" pk="0">
				<VAL>W3</VAL>
			</CAM>
			<CAM alias="" name="_DATE_TIME" pk="0">
				<VAL>2999-12-31 00:00:00.0</VAL>
			</CAM>
			<CAM alias="" name="FIT_PROFILES" pk="0">
				<VAL>{{uci_profiles}}</VAL>
			</CAM>
			<CAM alias="" name="CUSUARIOREAL" pk="0"/>
			<CAM alias="" name="USR" pk="0">
				<VAL>{{uci_user}}</VAL>
			</CAM>
			<CAM alias="" name="DIASVIGENCIA" pk="0">
				<VAL>960</VAL>
			</CAM>
			<CAM alias="" name="CPERSONA_USUARIO" pk="0">
				<VAL>{{uci_persona}}</VAL>
			</CAM>
			<CAM alias="" name="_ClientName" pk="0">
				<VAL>{{uci_client_name}}</VAL>
			</CAM>
			<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
				<VAL>0</VAL>
			</CAM>
			<CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
			<CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
			<CAM alias="" name="_BPM_CALL" pk="0"/>
		</CTL>
';
                break;
            
            case 'solicitud_reverso_transaccion':
                $body='
        <TBL alias="tucit0" blq="1" distinct="true" mpg="0" name="TUCITRANSACCIONESDIA" npg="1" nrg="10" ract="0">
            <CRI alias="tucit0" cond="=" name="CUSUARIO" val="{{usuario_reverso}}"/>
            <CRI alias="tucit0" cond="=" name="FCONTABLE" val="{{fecha_contable}}"/>
            <CRI alias="tucit0" cond="NOT IN (\'1\')" name="REVERSADA_DESTINO" val="0"/>
            <CRI alias="tucit0" cond="NOT IN (\'1\')" name="REVERSADA_COPIA" val="0"/>
            <CRI alias="tucit0" cond="NOT IN (\'1\')" name="AUTORIZAREVERSO" val="0"/>
            <CRI alias="tucit0" cond="LIKE" name="FREAL" ord="-1" tipo="ORDER"/>
            <CRI alias="tucit0" cond="LIKE" name="CSUBSISTEMA" val=""/>
            <CRI alias="tucit0" cond="LIKE" name="CTRANSACCION" val=""/>
            <CRI alias="tucit0" cond="LIKE" name="CCUENTA" val=""/>
            <CRI alias="tucit0" cond="LIKE" name="VALOR" val=""/>
            <REG numero="0">
                <CAM alias="tucit0" name="NUMEROMENSAJE" pk="0">
                    <VAL>{{numero_mensaje}}</VAL>
                    <OLDVAL>{{numero_mensaje}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CSUBSISTEMA" pk="0">
                    <VAL>04</VAL>
                    <OLDVAL>04</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CTRANSACCION" pk="0">
                    <VAL>{{transaccion_original}}</VAL>
                    <OLDVAL>{{transaccion_original}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CCUENTA" pk="0">
                    <VAL>{{cuenta}}</VAL>
                    <OLDVAL>{{cuenta}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="NUMERODOCUMENTO" pk="0"/>
                <CAM alias="tucit0" name="FREAL" pk="0">
                    <VAL>{{fecha_real}}</VAL>
                    <OLDVAL>{{fecha_real}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                    <OLDVAL>{{monto}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CMONEDA" pk="0">
                    <VAL>{{moneda}}</VAL>
                    <OLDVAL>{{moneda}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="DETALLEREVERSO" pk="0"/>
                <CAM alias="tucit0" name="AUTORIZAREVERSO" pk="0">
                    <VAL>1</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="REVERSO" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="tucit0" name="CUSUARIO" pk="0">
                    <VAL>{{usuario_reverso}}</VAL>
                    <OLDVAL>{{usuario_reverso}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="FCONTABLE" pk="0">
                    <VAL>{{fecha_contable_val}}</VAL>
                    <OLDVAL>{{fecha_contable_val}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="REVERSADA_DESTINO" pk="0">
                    <VAL>0</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="REVERSADA_COPIA" pk="0">
                    <VAL>0</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
            </REG>
        </TBL>
        <CTL>
            <CAM name="MENSAJE_RVS" pk="0">
                <VAL>{{numero_mensaje}}</VAL>
            </CAM>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{usuario_reverso}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0"/>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{usuario_reverso}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
                break;

            case 'autorizar_reverso_transaccion':
                $body='
        <TBL alias="tucit0" blq="1" distinct="true" mpg="0" name="TUCITRANSACCIONESDIA" npg="1" nrg="10" ract="0">
            <CRI alias="tucit0" cond="=" name="CUSUARIO" val="{{usuario_reverso}}"/>
            <CRI alias="tucit0" cond="=" name="FCONTABLE" val="{{fecha_contable}}"/>
            <CRI alias="tucit0" cond="NOT IN (\'1\')" name="REVERSADA_DESTINO" val=""/>
            <CRI alias="tucit0" cond="NOT IN (\'1\')" name="REVERSADA_COPIA" val=""/>
            <CRI alias="tucit0" cond="IN (\'1\')" name="AUTORIZAREVERSO" val=""/>
            <CRI alias="tucit0" cond="=" name="REVERSO" tipo="JOIN" val="0"/>
            <CRI alias="tucit0" cond="LIKE" name="CSUBSISTEMA" val=""/>
            <CRI alias="tucit0" cond="LIKE" name="CTRANSACCION" val=""/>
            <CRI alias="tucit0" cond="LIKE" name="CCUENTA" val=""/>
            <REG numero="0">
                <CAM alias="tucit0" name="NUMEROMENSAJE" pk="0">
                    <VAL>{{numero_mensaje}}</VAL>
                    <OLDVAL>{{numero_mensaje}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CSUBSISTEMA" pk="0">
                    <VAL>04</VAL>
                    <OLDVAL>04</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CTRANSACCION" pk="0">
                    <VAL>{{transaccion_original}}</VAL>
                    <OLDVAL>{{transaccion_original}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="VERSIONTRANSACCION" pk="0">
                    <VAL>01</VAL>
                    <OLDVAL>01</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CCUENTA" pk="0">
                    <VAL>{{cuenta}}</VAL>
                    <OLDVAL>{{cuenta}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="NUMERODOCUMENTO" pk="0"/>
                <CAM alias="tucit0" name="FREAL" pk="0">
                    <VAL>{{fecha_real}}</VAL>
                    <OLDVAL>{{fecha_real}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                    <OLDVAL>{{monto}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CMONEDA" pk="0">
                    <VAL>{{moneda}}</VAL>
                    <OLDVAL>{{moneda}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="DETALLEREVERSO" pk="0"/>
                <CAM alias="tucit0" name="REVERSO" pk="0">
                    <VAL>1</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="CUSUARIO" pk="0">
                    <VAL>{{usuario_reverso}}</VAL>
                    <OLDVAL>{{usuario_reverso}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="FCONTABLE" pk="0">
                    <VAL>{{fecha_contable_val}}</VAL>
                    <OLDVAL>{{fecha_contable_val}}</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="REVERSADA_DESTINO" pk="0">
                    <VAL>0</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="REVERSADA_COPIA" pk="0">
                    <VAL>0</VAL>
                    <OLDVAL>0</OLDVAL>
                </CAM>
                <CAM alias="tucit0" name="AUTORIZAREVERSO" pk="0">
                    <VAL>1</VAL>
                    <OLDVAL>1</OLDVAL>
                </CAM>
            </REG>
        </TBL>
        <TBL alias="vcajatransaccionesdia1" blq="1" distinct="true" mpg="0" name="VCAJATRANSACCIONESDIA" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="vcajatransaccionesdia1" name="REVERSO" pk="0">
                    <VAL>1</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="CSUBSISTEMA_TRANSACCION" pk="0">
                    <VAL>04</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="CTRANSACCION" pk="0">
                    <VAL>{{transaccion_original}}</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="VERSIONTRANSACCION" pk="0">
                    <VAL>01</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="CSUBSISTEMA_ORIGEN" pk="0">
                    <VAL>04</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="CTRANSACCION_ORIGEN" pk="0">
                    <VAL>{{transaccion_original}}</VAL>
                </CAM>
                <CAM alias="vcajatransaccionesdia1" name="VERSIONTRANSACCION_ORIGEN" pk="0">
                    <VAL>01</VAL>
                </CAM>
            </REG>
        </TBL>
        <CTL>
            <CAM name="MENSAJE_RVS" pk="0">
                <VAL>{{numero_mensaje}}</VAL>
            </CAM>
            <CAM name="CCUENTA" pk="0">
                <VAL>{{cuenta}}</VAL>
            </CAM>
            <CAM name="CCOMPANIA" pk="0">
                <VAL>2</VAL>
            </CAM>
            <CAM name="FREAL" pk="0">
                <VAL>{{fecha_real}}</VAL>
            </CAM>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{usuario_reverso}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0"/>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{usuario_reverso}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
                break;

            case 'nota_debito':
                $body='
        <TBL alias="FINANCIERO" blq="0" financial="true" mpg="0" name="FINANCIERO" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>{{codrubro}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0">
                    <VAL>{{concepto}}</VAL>
                </CAM>
            </REG>
        </TBL>
       <CTL>
<CAM name="CCONCEPTO" pk="0">
    <VAL>{{concepto}}</VAL>
</CAM>
<CAM name="DCONCEPTO" pk="0">
    <VAL>{{dconcepto}}</VAL>
</CAM>
<CAM name="OBSERVACIONES" pk="0">
    <VAL>{{descripcion}}</VAL>
</CAM>
<CAM name="VALOR" pk="0">
    <VAL>{{monto}}</VAL>
</CAM>
<CAM name="FINANCIERO" pk="0">
    <VAL>true</VAL>
</CAM>
<CAM name="MODO" pk="0">
    <VAL>N</VAL>
</CAM>
<CAM name="DOCUMENTO" pk="0">
    <VAL>0</VAL>
</CAM>
<CAM name="BENEFICIARIO" pk="0">
    <VAL>{{nombre}}</VAL>
</CAM>
<CAM name="DESCRIPCION" pk="0">
    <VAL>{{descripcion}}</VAL>
</CAM>
<CAM name="IDENTIFICACION" pk="0">
    <VAL>{{documento}}</VAL>
</CAM>
<CAM name="CPERSONA" pk="0">
    <VAL>{{cpersona}}</VAL>
</CAM>
<CAM name="_REAL_CHANNEL" pk="0">
    <VAL>W3</VAL>
</CAM>
<CAM alias="" name="_DATE_TIME" pk="0">
    <VAL>2999-12-31 00:00:00.0</VAL>
</CAM>
<CAM alias="" name="FIT_PROFILES" pk="0">
    <VAL>{{uci_profiles}}</VAL>
</CAM>
<CAM alias="" name="USR" pk="0">
    <VAL>{{uci_user}}</VAL>
</CAM>
<CAM alias="" name="DIASVIGENCIA" pk="0">
    <VAL>960</VAL>
</CAM>
<CAM alias="" name="CPERSONA_USUARIO" pk="0">
    <VAL>{{uci_persona}}</VAL>
</CAM>
<CAM alias="" name="_ClientName" pk="0">
    <VAL>{{uci_client_name}}</VAL>
</CAM>
<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
    <VAL>0</VAL>
</CAM>
</CTL>
 ';
                break;
            case 'nota_credito':
                $body='
                <TBL alias="FINANCIERO" blq="0" financial="true" mpg="0" name="FINANCIERO" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>{{codrubro}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0">
                    <VAL>{{concepto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
        </TBL>
        <CTL>
            <CAM name="CCONCEPTO" pk="0">
                <VAL>{{concepto}}</VAL>
            </CAM>
            <CAM name="DCONCEPTO" pk="0">
                <VAL>{{dconcepto}}</VAL>
            </CAM>
            <CAM name="F1OBSERVACION" pk="0">
                <VAL>{{descripcion}}</VAL>
            </CAM>
            <CAM name="F1VALOR" pk="0">
                <VAL>{{monto}}</VAL>
            </CAM>
            <CAM name="FINANCIERO" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="FECHAVALOR" pk="0"/>
            <CAM name="MODO" pk="0">
                <VAL>N</VAL>
            </CAM>
            <CAM name="DOCUMENTO" pk="0"/>
            <CAM name="DOCUMENTOFINAL" pk="0"/>
            <CAM name="CODIGOPERSONA" pk="0"/>
            <CAM name="TIPOPERSONA" pk="0"/>
            <CAM name="TIPOIDENTIFICACION" pk="0"/>
            <CAM name="BENEFICIARIO" pk="0"/>
            <CAM name="CODIGODEPOSITO" pk="0"/>
            <CAM name="CONCEPTO" pk="0"/>
            <CAM name="NUEVASUCURSAL" pk="0"/>
            <CAM name="NUEVAOFICINA" pk="0"/>
            <CAM name="DESCRIPCION" pk="0">
                <VAL>{{descripcion}}</VAL>
            </CAM>
            <CAM name="MOTIVOCHEQUE" pk="0"/>
            <CAM name="NUEVOGRUPOPRODUCTO" pk="0"/>
            <CAM name="IDENTIFICACION" pk="0"/>
            <CAM name="CPERSONA" pk="0"/>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>
                ';
                break;
            case 'trsfcrpsl':
                $body='
           <TBL alias="FINANCIERO" blq="0" financial="true" mpg="0" name="FINANCIERO" npg="1" ract="0" readonly="true">
            <REG numero="0">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>1</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta_origen}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
            <REG numero="1">
                <CAM alias="FINANCIERO" name="CODIGO" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CUENTA" pk="0">
                    <VAL>{{cuenta_destino}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="COMPANIA" pk="0">
                    <VAL>2</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="SUBCUENTA" pk="0">
                    <VAL>0</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="MONEDACUENTA" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="FINANCIERO" name="SUCURALDESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="OFICINADESTINO" pk="0"/>
                <CAM alias="FINANCIERO" name="MONEDAORIGINAL" pk="0">
                    <VAL>{{moneda}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="VALOR" pk="0">
                    <VAL>{{monto}}</VAL>
                </CAM>
                <CAM alias="FINANCIERO" name="CONCEPTO" pk="0"/>
                <CAM alias="FINANCIERO" name="DESCRIPCION" pk="0"/>
                <CAM alias="FINANCIERO" name="FECHAVENCIMIENTO" pk="0"/>
            </REG>
        </TBL>
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="CUENTANOSTRO" pk="0">
                <VAL>{{cuenta_destino}}</VAL>
            </CAM>
            <CAM name="VALOR" pk="0">
                <VAL>{{monto}}</VAL>
            </CAM>
            <CAM name="OBSERVACION" pk="0">
                <VAL>TRANSF</VAL>
            </CAM>
            <CAM name="RUBRO" pk="0"/>
            <CAM name="FECHACONTABLE" pk="0">
                <VAL>{{fecha}}</VAL>
            </CAM>
            <CAM name="FINANCIERO" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="FECHAVALOR" pk="0"/>
            <CAM name="MODO" pk="0">
                <VAL>N</VAL>
            </CAM>
            <CAM name="DOCUMENTO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM name="DOCUMENTOFINAL" pk="0"/>
            <CAM name="CODIGOPERSONA" pk="0"/>
            <CAM name="TIPOPERSONA" pk="0"/>
            <CAM name="TIPOIDENTIFICACION" pk="0"/>
            <CAM name="BENEFICIARIO" pk="0"/>
            <CAM name="IDENTIFICACION" pk="0"/>
            <CAM name="CODIGODEPOSITO" pk="0"/>
            <CAM name="CONCEPTO" pk="0"/>
            <CAM name="NUEVASUCURSAL" pk="0"/>
            <CAM name="NUEVAOFICINA" pk="0"/>
            <CAM name="DESCRIPCION" pk="0">
                <VAL>TRANSF CORRESPONSALES</VAL>
            </CAM>
            <CAM name="MOTIVOCHEQUE" pk="0"/>
            <CAM name="NUEVOGRUPOPRODUCTO" pk="0"/>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
                break;
            case 'consulta_codigo_contable':

                $body = '
        <TBL alias="tcd0" blq="0" mpg="0" name="TCATEGORIASDETALLE" npg="1" nrg="10" ract="0">
            <JOIN alias="tc0" name="TCATEGORIAS" type="LEFT_OUTER_JOIN">
                <DEP aliasDesde="tcd0" desde="CGRUPOBALANCE" hacia="CGRUPOBALANCE" val=""/>
                <DEP aliasDesde="tcd0" desde="CATEGORIA" hacia="CATEGORIA" val=""/>
            </JOIN>
            <CRI alias="tcd0" cond="=" name="CODIGOCONTABLE" val="{{codigo_contable}}"/>
            <CRI alias="tc0" cond="LIKE" name="DESCRIPCION" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="CGRUPOBALANCE" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="CATEGORIA" val=""/>
            <CRI alias="tc0" cond="LIKE" name="CGRUPOBALANCE"/>
            <CRI alias="tc0" cond="LIKE" name="CATEGORIA"/>
            <REG numero="0">
                <CAM alias="tcd0" name="CATEGORIA" pk="0"/>
                <CAM alias="tc0" name="DESCRIPCION" pk="0"/>
                <CAM alias="tcd0" name="CGRUPOBALANCE" pk="0"/>
                <CAM alias="tcd0" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="tcd0" name="CTIPOCATEGORIA" pk="0"/>
                <CAM alias="tcd0" name="CESTRUCTURACUENTA" pk="0"/>
                <CAM alias="tcd0" name="CSUBSISTEMA_CUENTAAUTOMATICA" pk="0"/>
                <CAM alias="tcd0" name="CESTATUSCUENTA_AUTOMATICA" pk="0"/>
                <CAM alias="tcd0" name="COMANDO_CUENTAAUTOMATICA" pk="0"/>
                <CAM alias="tcd0" name="PROVISIONA" pk="0"/>
                <CAM alias="tcd0" name="ACTUALIZASALDOENLINEA" pk="0"/>
                <CAM alias="tcd0" name="ACTUALIZASALDOFECHAVALOR" pk="0"/>
                <CAM alias="tcd0" name="PRINCIPAL" pk="0"/>
                <CAM alias="tcd0" name="EFECTIVO" pk="0"/>
                <CAM alias="tcd0" name="USACACHE" pk="0"/>
                <CAM alias="tcd0" name="PERMITESALDONEGATIVO" pk="0"/>
                <CAM alias="tcd0" name="SUBCUENTAGENERAL" pk="0"/>
                <CAM alias="tcd0" name="REGISTRAENSALDOS" pk="0"/>
                <CAM alias="tcd0" name="NOCIERREEJERCICIO" pk="0"/>
                <CAM alias="tcd0" name="NUMERODECIMALES" pk="0"/>
                <CAM alias="tcd0" name="DISMINUYESALDO" pk="0"/>
                <CAM alias="tc0" name="CGRUPOBALANCE" pk="0"/>
                <CAM alias="tc0" name="CATEGORIA" pk="0"/>
            </REG>
        </TBL>
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="A" pk="0"/>
        </CTL>';
                break;
            case 'consulta_detalle_categoria_0307':

                $body = '
        <TBL alias="tcatde" blq="0" mpg="0" name="TCATEGORIASDETALLE" npg="1" nrg="15" ract="0">
            <CRI alias="tcatde" cond="=" name="CATEGORIA" val="{{categoria}}"/>
            <CRI alias="tcatde" cond="=" name="CGRUPOBALANCE" val="{{grupo_balance}}"/>
            <CRI alias="tcatde" cond="=" name="CTIPOCATEGORIA" val=""/>
            <CRI alias="tcatde" cond="=" name="CTIPOSALDOCATEGORIA" val=""/>
            <CRI alias="tcatde" cond="=" name="CODIGOCONTABLE" val="{{codigo_contable}}"/>
            <CRI alias="tcatde" cond="=" name="CAGRUPACIONCONTABLE_AUTOMATICA" val=""/>
            <CRI alias="tcatde" cond="=" name="CSUBSISTEMA_CUENTAAUTOMATICA" val=""/>
            <CRI alias="tcatde" cond="=" name="CESTATUSCUENTA_AUTOMATICA" val=""/>
            <REG numero="0">
                <CAM alias="tcatde" name="CATEGORIA" pk="0"/>
                <CAM alias="tcatde" name="CGRUPOBALANCE" pk="0"/>
                <CAM alias="tcatde" name="CTIPOCATEGORIA" pk="0"/>
                <CAM alias="tcatde" name="CTIPOSALDOCATEGORIA" pk="0"/>
                <CAM alias="tcatde" name="CODIGOCONTABLE" pk="0"/>
                <CAM alias="tcatde" name="CESTRUCTURACUENTA" pk="0"/>
                <CAM alias="tcatde" name="CAGRUPACIONCONTABLE_AUTOMATICA" pk="0"/>
                <CAM alias="tcatde" name="CSUBSISTEMA_CUENTAAUTOMATICA" pk="0"/>
                <CAM alias="tcatde" name="CESTATUSCUENTA_AUTOMATICA" pk="0"/>
                <CAM alias="tcatde" name="ACTUALIZASALDOENLINEA" pk="0"/>
                <CAM alias="tcatde" name="PROVISIONA" pk="0"/>
                <CAM alias="tcatde" name="PRINCIPAL" pk="0"/>
                <CAM alias="tcatde" name="EFECTIVO" pk="0"/>
                <CAM alias="tcatde" name="PERMITESALDONEGATIVO" pk="0"/>
                <CAM alias="tcatde" name="REGISTRAENSALDOS" pk="0"/>
                <CAM alias="tcatde" name="DISMINUYESALDO" pk="0"/>
            </REG>
        </TBL>';
                break;
            case 'cierre_diario_ejecutar':
                $body = '
        {{tablas_det}}
        <CTL>
            {{join_quirk}}
            {{estado_cam}}
            <CAM name="SUBSISTEMA" pk="0"/>
            <CAM name="CADENA" pk="0">
                <VAL>{{cadena}}</VAL>
            </CAM>
            <CAM name="FECHA" pk="0">
                <VAL>{{fecha}}</VAL>
            </CAM>
            {{nocambia_cam}}
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
                break;
            case 'cierre_diario_fecha':
                $body = '
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="RANDOM" pk="0">
                <VAL>{{random}}</VAL>
            </CAM>
            <CAM name="FECHA" pk="0">
                <VAL>{{fecha_corta}}</VAL>
            </CAM>
        </CTL>';
                break;
            case 'cierre_diario_fecha_consulta':
                $body = '
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="RANDOM" pk="0">
                <VAL>{{random}}</VAL>
            </CAM>
            <CAM name="FECHA" pk="0">{{fecha_cam}}</CAM>
        </CTL>';
                break;
            case 'cierre_diario_estado':
                $body = '
        <TBL alias="tconsultareporteparametros1" blq="0" mpg="0" name="TCONSULTAREPORTEPARAMETROS" npg="1" nrg="1" ract="0">
            <REG numero="0">
                <CAM alias="tconsultareporteparametros1" name="PARAMETRO1" pk="0"/>
                <CAM alias="tconsultareporteparametros1" name="PARAMETRO2" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tprocesosbatch1" blq="0" mpg="0" name="TPROCESOSBATCH" npg="1" nrg="5" ract="0">
            <CRI alias="tprocesosbatch1" cond="LIKE" name="CSUBSISTEMA_TRANSACCION" val="{{filtro_subsistema}}"/>
            <CRI alias="tprocesosbatch1" cond="LIKE" name="CTRANSACCION" val="{{filtro_transaccion}}"/>
            <CRI alias="tprocesosbatch1" cond="LIKE" name="VERSIONTRANSACCION" val="{{filtro_version}}"/>
            <CRI alias="tprocesosbatch1" cond="LIKE" name="SPROCESO" ord="1" tipo="ORDER"/>
            <REG numero="0">
                <CAM alias="tprocesosbatch1" name="CSUBSISTEMA" pk="0"/>
                <CAM alias="tprocesosbatch1" name="SPROCESO" pk="0"/>
                <CAM alias="tprocesosbatch1" name="COMANDO" pk="0"/>
                <CAM alias="TCOMANDOS" name="DESCRIPCION" pk="0" tipo="INNER_SELECT">
                    <DEP aliasDesde="tprocesosbatch1" desde="COMANDO" hacia="COMANDO" val=""/>
                </CAM>
                <CAM alias="tprocesosbatch1" name="HABILITADO" pk="0"/>
                <CAM alias="tprocesosbatch1" name="CSUBSISTEMA_TRANSACCION" pk="0"/>
                <CAM alias="tprocesosbatch1" name="CTRANSACCION" pk="0"/>
                <CAM alias="tprocesosbatch1" name="VERSIONTRANSACCION" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tlogprocesobatch1" blq="0" mpg="0" name="TLOGPROCESOBATCH" npg="1" nrg="20" ract="0">
            <CRI alias="tlogprocesobatch1" cond="=" name="FCONTABLE" val="{{fecha}}"/>
            <CRI alias="tlogprocesobatch1" cond="LIKE" name="CSUBSISTEMA_TRANSACCION" val="{{filtro_subsistema}}"/>
            <CRI alias="tlogprocesobatch1" cond="LIKE" name="CTRANSACCION" val="{{filtro_transaccion}}"/>
            <CRI alias="tlogprocesobatch1" cond="LIKE" name="VERSIONTRANSACCION" val="{{filtro_version}}"/>
            <REG numero="0">
                <CAM alias="tlogprocesobatch1" name="CSUBSISTEMA" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="FREALINICIOPROCESO" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CUENTASAPROCESAR" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CUENTASPROCESADAS" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="FREALFINALIZAPROCESO" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CUENTASPROCESADASCORRECTAMENTE" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CUENTASPROCESADASCONERROR" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="LOGERROR" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="FCONTABLE" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CSUBSISTEMA_TRANSACCION" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="CTRANSACCION" pk="0"/>
                <CAM alias="tlogprocesobatch1" name="VERSIONTRANSACCION" pk="0"/>
            </REG>
        </TBL>
        <TBL alias="tcontrolprocesobatch1" blq="0" mpg="0" name="TCONTROLPROCESOBATCH" npg="1" nrg="1" ract="0">
            <CRI alias="tcontrolprocesobatch1" cond="=" name="FCONTABLE" val="{{fecha}}"/>
            <CRI alias="tcontrolprocesobatch1" cond="LIKE" name="CSUBSISTEMA" val="{{filtro_subsistema}}"/>
            <CRI alias="tcontrolprocesobatch1" cond="LIKE" name="CTRANSACCION" val="{{filtro_transaccion}}"/>
            <CRI alias="tcontrolprocesobatch1" cond="LIKE" name="VERSIONTRANSACCION" val="{{filtro_version}}"/>
            <REG numero="0">
                <CAM alias="tcontrolprocesobatch1" name="FREALINICIOPROCESO" pk="0"/>
                <CAM alias="tcontrolprocesobatch1" name="FREALFINALIZAPROCESO" pk="0"/>
                <CAM alias="tcontrolprocesobatch1" name="FCONTABLE" pk="0"/>
                <CAM alias="tcontrolprocesobatch1" name="CSUBSISTEMA" pk="0"/>
                <CAM alias="tcontrolprocesobatch1" name="CTRANSACCION" pk="0"/>
                <CAM alias="tcontrolprocesobatch1" name="VERSIONTRANSACCION" pk="0"/>
            </REG>
        </TBL>
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="ESTADO" pk="0"/>
            <CAM name="SUBSISTEMA" pk="0"/>
            <CAM name="CADENA" pk="0">
                <VAL>{{cadena}}</VAL>
            </CAM>
            <CAM name="FECHA" pk="0">
                <VAL>{{fecha}}</VAL>
            </CAM>
            <CAM name="NOCAMBIA" pk="0"/>
        </CTL>';
                break;
            case 'cierre_diario_errores':
                $body = '
        <TBL alias="tcuentafechacontable1" blq="0" mpg="0" name="TCUENTAFECHACONTABLE" npg="1" nrg="100" ract="0">
            <CRI alias="tcuentafechacontable1" cond="LIKE" name="CCUENTA" val=""/>
            <CRI alias="tcuentafechacontable1" cond="=" name="FULTIMOCIERRE" val="{{fecha}}"/>
            <CRI alias="tcuentafechacontable1" cond="NOT IN (\'0\')" name="CRESULTADO" val=""/>
            <CRI alias="tcuentafechacontable1" cond="LIKE" name="CSUBSISTEMA_TRANSACCION" val="{{filtro_subsistema_transaccion}}"/>
            <CRI alias="tcuentafechacontable1" cond="LIKE" name="CTRANSACCION" val="{{filtro_transaccion}}"/>
            <CRI alias="tcuentafechacontable1" cond="LIKE" name="VERSIONTRANSACCION" val="{{filtro_version}}"/>
            <CRI alias="tcuentafechacontable1" cond="LIKE" name="CSUBSISTEMA" val="{{filtro_subsistema_cuenta}}"/>
            <REG numero="0">
                <CAM alias="tcuentafechacontable1" name="CCUENTA" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="CRESULTADO" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="TEXTOERROR" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="CCODIGOPROCESAR" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="FULTIMOCIERRE" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="CSUBSISTEMA_TRANSACCION" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="CTRANSACCION" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="VERSIONTRANSACCION" pk="0"/>
                <CAM alias="tcuentafechacontable1" name="CSUBSISTEMA" pk="0"/>
            </REG>
        </TBL>
        <CTL>
            <CAM name="CADENA" pk="0">
                <VAL>{{cadena}}</VAL>
            </CAM>
        </CTL>';
                break;
            case 'habilitar_multimoneda_0307':
            case 'habilitar_saldo_negativo_0307':
            case 'mantener_categoria_contable_3001':
            case 'tarifar_cuenta_0087':
            case 'caducar_tarifario_cuenta_0087':
            case 'cambio_tasa_1012':
            case 'consulta_fecha_124055':
            case 'apertura_cierre_123055':
            case 'ingreso_comprobante_123023':
            case 'autorizacion_comprobante_123025':

                $body = '{{det_body}}';
                break;
        }

        $template = '<FITBANK>
    <GRQ>
        <USR>{{user}}</USR>
        <IDM>ES</IDM>
        <TER>{{terminal}}</TER>
        <SID>CB3AFEDDA9D7BC841239455B4408D9EA</SID>
        <ROL>17</ROL>
        <NVS>10</NVS>
        <IPA>172.16.130.117</IPA>
        <TIP>{{tipo}}</TIP>
        <SUB>{{subsistema}}</SUB>
        <TRN>{{transaccion}}</TRN>
        <VER>01</VER>
        <ARE>CON</ARE>
        <TPP>Join</TPP>
        <CIO>2</CIO>
        <SUC>1000</SUC>
        <OFC>1</OFC>
        <MSG></MSG>
        <REV>0</REV>
        <CAN>PC</CAN>
        <FCN></FCN>
    </GRQ>
    <DET>
        ' . $body . '
    </DET>
    <GRS cod="0">
        <MSGU></MSGU>
        <MSGP></MSGP>
    </GRS>
</FITBANK>
';


        return $template;
    }

    public static function transfCorresponsales($id){
        try {
            $incoming= transf_corresponsal::find($id);

            $cuentaBanco =DB::connection('oracle')->table('TCUENTA CU')
                ->where(DB::raw("CU.CCUENTA"), $incoming->transfc_cuenta_bco_benef)
                ->where(DB::raw("CU.FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();

            if($cuentaBanco == null)
                return response()->json(['ok' => false, 'message' => 'El banco custodio no existe en el core bancario.']);

            if($cuentaBanco->cmoneda != $incoming->transfc_moneda)
                return response()->json(['ok' => false, 'message' => 'La moneda de la transaccion no coincide con El banco seleccionado.']);

            $template = UCIRest::getTemplate("trsfcrpsl");

            /** Modificado así intencionalmente, ya que por algún motivo, se está ejecutando, en el Core Bancario, 
             * estos datos de origen y destino invertidos. Se deja la nota por acá estimando que se haga un ajuste
             * al template, y así, estas variables vuelvan a su semántico significado */
            // $template = str_ireplace("{{cuenta_origen}}", $incoming->transfc_cuenta_bco_origen, $template);
            $template = str_ireplace("{{cuenta_destino}}", $incoming->transfc_cuenta_bco_origen, $template);
            // $template = str_ireplace("{{cuenta_destino}}", $incoming->transfc_cuenta_bco_benef, $template);
            $template = str_ireplace("{{cuenta_origen}}", $incoming->transfc_cuenta_bco_benef, $template);
            
            $template = str_ireplace("{{moneda}}", $incoming->transfc_moneda, $template);
            $template = str_ireplace("{{monto}}", $incoming->transfc_monto, $template);
            $template = str_ireplace("{{fecha}}", Carbon::now()->format('Y-m-d 00:00:00.000'), $template);
            $template = str_ireplace("{{user}}", config('uci.user'), $template);
            $template = str_ireplace(
                "{{terminal}}",
                config('uci.terminal'),
                $template
            );
            $template = str_ireplace("{{tipo}}", 'MAN', $template);
            $template = str_ireplace("{{subsistema}}", '04', $template);
            $template = str_ireplace("{{transaccion}}", '6102', $template);

            $res = UCIRest::Curl($template);

            if(isset($res['error'])){
                return response()->json(['ok' => false, 'message' => $res['error']]);
            }else{
                $respuesta['codigo'] = (string)$res[0]->GRQ->MSG ?? 'ERROR';
                $respuesta['mensaje'] = (string)$res[0]->GRS->MSGU ?? 'ERROR';

                if($respuesta['codigo'] != 'ERROR'){

                    $incoming->transfc_core = 1;
                    $incoming->transfc_status = 4;
                    $incoming->transfc_core_codigo = $respuesta['codigo'];
                    $incoming->save();

                    try {
                        $user = Auth::user();
                        $aud = new transf_corresponsal_aud();
                        $aud->user_id = $user->id;
                        $aud->transferencia_id = $incoming->id;
                        $aud->user_name =  $user->nombre.' '.$user->apellido;
                        $aud->estatus = $incoming->transfc_status;
                        $aud->action = 'Ejecucion';
                        $aud->description = 'Se mando la transaccion al core';
                        $aud->save();
                    }catch (\Exception $e){
                    }

                    return response()->json(['ok' => true, 'codigo'=>$respuesta['codigo'], 'mensaje'=>$respuesta['mensaje'] ]);

                }


            }



        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }

    }


}
