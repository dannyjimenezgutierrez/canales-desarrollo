<?php

namespace App\Http\Controllers;

use App\Models\sys_apps;
use App\Models\SolTdc;
use App\Models\tb_parametros;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Extentions\Utils;
use Yajra\DataTables\DataTables;
use App\Models\Persona;
use App\Models\Cuentas;
use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\cmu_sol_tdc_request;
use App\Models\cmu_sol_tdc_recarga;
use App\Models\cmu_sol_tdc_comisiones;
use App\Models\cmu_sol_tdc_limites;
use App\Models\cmu_sol_tdc_aud;
use App\Models\cmu_sol_tdc_aud_rec;
use App\Models\cmu_sol_tdc_grupo_usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TarjetasPrepagadasController extends Controller
{


    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Gestión de Tarjetas Prepagadas';
        $this->description = 'Modulo de solicitudes de tarjetas prepagadas';
        $this->parametros['TarjetaPrepagada.cuenta'] = tb_parametros::where('codigo', 'tarjetaPrepagada_cuenta_credito')->first()->valor;
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $user = Auth::user();
            $title = $this->title;
            $description = $this->description;
            $privileges = $this->privileges;

            Utils::MakeLog('TarjetaPrepagada', 'ingreso al modulo', 'El ususario ingreso al modulo de TarjetaPrepagada', $user->id);

            return view('mods.tarjetasPrepagadas.index', compact('title', 'description', 'privileges'));

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error ingreso al modulo', 'Error al ingresar al modulo de TarjetaPrepagada: ' . $e->getMessage(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function records(Request $request)
    {
        try {
            $model = SolTdc::select('*');

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('created_at', '>=', $desde->format('Y-m-d'));
            }
            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('created_at', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('created_at', '<=', $hasta->format('Y-m-d'));
                }
            }

            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error records', 'Error en el records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);

        }
    }

    public function crearSolicitud()
    {
        try {
            $titulo = 'Creación de solicitud de tarjetas';
            $user = Auth::user();
            $route = route('tdp.save');

            Utils::MakeLog('TarjetaPrepagada', 'Crear solicitud', 'El ususario ingreso a la vista de creacion de solicitud', $user->id);
            return view('mods.tarjetasPrepagadas.frmCreate', compact('titulo', 'user', 'route'));

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Crear solicitud', 'Error al ingreso a la vista de creacion de solicitud error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function guardarSolicitud(Request $request)
    {
        try {
            $user = Auth::user();
            $u = Persona::where('CPERSONA', $request->ebankUsers)->where('FHASTA', Utils::FNCFHASTA())->first();
            $correo = PersonaDirecciones::where('CPERSONA', $request->ebankUsers)->where('CTIPODIRECCION', 'CE')->where('FHASTA', Utils::FNCFHASTA())->first();

            $tar = new SolTdc();
            $tar->cod_cli = $request->ebankUsers;
            $tar->nombre_usuario = $u->nombrelegal;
            $tar->cuenta_debito = $request->cuentas1;
            $tar->doc_usuario = $request->doc;
            $tar->tipo_doc = $request->tipo_doc;
            $tar->correo = $correo->direccion ??"";
            $tar->estatus = 1;
            $tar->save();

            cmu_sol_tdc_aud::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'solicitud_id' => $tar->id,
                'action' => "Crear",
                'description' => 'El usuario creo una nueva solicitud de tarjetas con id: ' . $tar->id,
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Guardar solicitud', 'El usuario creo una nueva solicitud de tarjetas', $user->id);

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error guardar solicitud', 'Error al guardar una solicitu error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function activar($id)
    {
        $user = Auth::user();
        try {
            $titulo = 'Asignar / Editar Tarjeta Prepagada';
            $item = SolTdc::find($id);
            $tarjeta = null;
            $bin = null;
            if ($item->tdc_num != null) {
                $bin= substr($item->tdc_num, 0, 6);
                $tarjeta = substr($item->tdc_num, -10);
            }

            $cuentas1 = Cuentas::where('CPERSONA_CLIENTE', $item->cod_cli)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereIn('cproducto',['102', '101','103','104', '108', '113', '116', '117', '118', '119', '121', '122', '127', '129', '130', '131', '400', '401', '204', '207', '208', '210'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $route = route('tdp.activar_save');
            Utils::MakeLog('TarjetaPrepagada', 'Activar tarjeta', 'El usuario Ingreso a la vista de activar', $user->id);

            return view('mods.tarjetasPrepagadas.activar', compact('titulo', 'item', 'route', 'tarjeta', 'cuentas1', 'bin'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error activar tarjeta', 'Error al ingresar a la vista de activar tarjeta error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function activar_save(Request $request)
    {
        $user = Auth::user();
        try {

            $ver = SolTdc::find($request->id);

            if (is_null($ver)) {
                throw new \Exception('No se encontro esta tarjeta en base de datos');
            }

            $comi = cmu_sol_tdc_comisiones::where('concepto', '1469')->first();

            //Comision por emision
            if($ver->estatus != 2){
                $response = \App\Extentions\UCIRest::nota_debito($request->cuentas1,$comi->description, $comi->monto, '1469', $comi->description, '387');
                $response = json_encode($response);
                $response = json_decode($response);
                $response = $response->original;
                if ($response->ok== false) {
                    throw new \Exception($response->message);
                }

                $rc = new cmu_sol_tdc_recarga();
                $rc->id_td = $ver->id;
                $rc->monto =  $comi->monto;
                $rc->tipo = 'C';
                $rc->save();
            }

            $td = SolTdc::find($request->id);
            $td->tdc_num = $request->bin . $request->tarjeta;
            $td->cuenta_debito =$request->cuentas1;
            $td->encrypted = 1;
            $td->estatus = 2;
            $td->doc_usuario = $request->doc;
            $td->tipo_doc = $request->tipo_doc;
            $td->auto = $request->auto;

            if($td->fecha_cobro_anual == null){
                $fecha = new Carbon($td->created_at);
                $fecha = $fecha->addYear();
                $fecha = $fecha->format('Y-m-d');
                $td->fecha_cobro_anual = $fecha;
            }

            $td->save();

            cmu_sol_tdc_aud::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'action' => "Activar/Editar",
                'solicitud_id' => $td->id,
                'description' => 'El usuario agrego una nueva tarjeta con numero (ultimos 4): ' .substr($request->tarjeta, -4),
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Activar tarjeta', 'Se activo la tarjeta con id: ' . $td->id, $user->id);
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error activar tarjeta', 'Error en el guardado de activar tarjeta error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function cancelar($id)
    {
        $user = Auth::user();
        try {
            $titulo = 'Cancelar Tarjeta Prepagada';
            $item = SolTdc::find($id);
            $route = route('tdp.activar_save');
            Utils::MakeLog('TarjetaPrepagada', 'cancelar tarjeta', 'El usuario ingreso a la vista de cancelawr tarjeta: ', $user->id);

            return view('mods.tarjetasPrepagadas.cancelar', compact('titulo', 'item', 'route'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error cancelar vista', 'Error al ingresar a la vista de cancelar vista error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function cancelar_save(Request $request)
    {
        $user = Auth::user();
        try {
            $td = SolTdc::find($request->id);
            if ($td->estatu == 3) {
                throw new \Exception('Esta tarjeta ya se encuentra cancelada.');
            }
            $td->estatus = 3;
            $td->save();

            cmu_sol_tdc_aud::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'action' => "Cancelar",
                'solicitud_id' => $td->id,
                'description' => 'El usuario cancelo la tarjeta',
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Cancelar tarjeta', 'Se cancelo la tarjeta con id: ' . $td->id, $user->id);
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error cancelar tarjeta', 'Error en el guardado de cancelar tarjeta error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function ver_saldo($id)
    {
        $user = Auth::user();
        try {
            $titulo = 'Ver saldo';
            $td = SolTdc::find($id);

            $encrypter = new Encrypter(base64_decode(env('TDC_CRYPT_KEY')), 'AES-256-CBC');
            $cuenta = $encrypter->encrypt($td->tdc_num);

            $body = [
                "documento" => $td->doc_usuario,
                "pan" => $cuenta
            ];
            $headers = [
                'Content-Type' => 'application/json',
                'apikey' => env('APIKEY_BRIDGE'),
            ];
            $url = env('URL_BRIDGE') . 'api/compass/saldo';
            $response = Utils::curl2('POST', $url, $body, $headers, null, null);
            if ($response['ok'] == false || !isset($response['data']->data)) {
                throw new \Exception('Error al consumir el servicio de consulta de saldo: ' . json_encode($response));
            }
            $data = $response['data']->data;
            $saldoTdp = $data->saldoCuenta;
            cmu_sol_tdc_aud::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'solicitud_id' => $td->id,
                'description' => 'El usuario Consulto el saldo',
            ]);
            Utils::MakeLog('TarjetaPrepagada', 'Ver saldo', 'El usuario ingreso a la vista de ver saldo', $user->id);

            return view('mods.tarjetasPrepagadas.saldo', compact('titulo', 'td', 'saldoTdp'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error ver saldo', 'Error al ingresar a la vista de ver saldo error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }


    public function solicitudes()
    {
        try {
            $user = Auth::user();
            $title = 'Solicitudes de Recarga';
            $description = '';

            Utils::MakeLog('TarjetaPrepagada', 'ingreso Solicitudes', 'El ususario ingreso al modulo de solicitudes de recarga', $user->id);
            return view('mods.tarjetasPrepagadas.solicitudes', compact('title', 'description'));

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Solicitudes', 'Error al ingresar al modulo de solicitudes de recarga error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function solicitud_records(Request $request)
    {
        try {

            $model = cmu_sol_tdc_request::select('*');
            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('created_at', '>=', $desde->format('Y-m-d'));
            }
            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('created_at', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('created_at', '<=', $hasta->format('Y-m-d'));
                }
            }
            Utils::MakeLog('TarjetaPrepagada', 'solicitud_records', 'El ususario ingreso al modulo de solicitudes de solicitud_records', null);
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Solicitudes records', 'Error al records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function aceptar_solicitud_view($id)
    {
        try {
            $user = Auth::user();
            $titulo = 'Aceptar solicitud de recarga';
            $td = cmu_sol_tdc_request::find($id);
            $route = route('tdp.solicitudes.aceptar_solicitud');

            Utils::MakeLog('TarjetaPrepagada', 'Aceptar solicitud', 'El usuario ingreso al modulo de aceptar solicitud', $user->id);
            return view('mods.tarjetasPrepagadas.aceptar', compact('titulo', 'td', 'route'));

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Solicitudes records', 'Error al records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }

    }

    public function aceptar_solicitud(Request $request)
    {
        try {

            $user = Auth::user();


            $td = cmu_sol_tdc_request::find($request->id);

            if($td->estatus !=1){
                throw new \Exception('Esta recarga ya fue Ejecutada o Rechazada');
            }

            // comision
            $comi = cmu_sol_tdc_comisiones::where('concepto', '1471')->first();
            if($comi->porcentaje != 0){
                $comi = $td->monto * ($comi->porcentaje /100);
            }else{
                $comi = doubleval($comi->monto);
            }


            $tdp=SolTdc::where('id', $td->td_id)->first();

            $response = \App\Extentions\UCIRest::nota_debito($td->cuenta_debito, 'CREDIT CARD RECHARGE BALANCE', $td->monto, '1458', 'Manual Debit Note Credit Card Recharge', '369');
            $response = json_encode($response);
            $response = json_decode($response);
            $response = $response->original;
            if ($response->ok == false) {
                throw new \Exception($response->message);
            }
            $debitoCore = $response->data;

            $tranfer = \App\Extentions\UCIRest::nota_credito( $this->parametros['TarjetaPrepagada.cuenta'], 'CREDIT CARD RECHARGE BALANCE', $td->monto, '1459', 'Manual Credit Note Credit Card Recharge', '228');
            $tranfer = json_encode($tranfer);
            $tranfer = json_decode($tranfer);
            $tranfer = $tranfer->original;
            if ($tranfer->ok== false) {
                $this->reversarTransaccionCore($debitoCore, $td->cuenta_debito, $td->monto);
                throw new \Exception($tranfer->message);
            }
            $creditoCore = $tranfer->data;

            $resComi = \App\Extentions\UCIRest::nota_debito($td->cuenta_debito, 'TDC RECHARGE FEE', $comi, '1471', 'Manual Debit Note Credit Card Recharge fee', '391');
            $resComi = json_encode($resComi);
            $resComi = json_decode($resComi);
            $resComi = $resComi->original;
            if ($resComi->ok == false) {
                $this->reversarTransaccionCore($creditoCore, $this->parametros['TarjetaPrepagada.cuenta'], $td->monto);
                $this->reversarTransaccionCore($debitoCore, $td->cuenta_debito, $td->monto);
                throw new \Exception($resComi->message);
            }
            $comisionCore = $resComi->data;

            $encrypter = new Encrypter(base64_decode(env('TDC_CRYPT_KEY')), 'AES-256-CBC');
            $cuenta = $encrypter->encrypt($td->tdc_num);

            $body = [
                "documento" => $td->doc_usuario,
                "pan" => $cuenta,
                "amount" => $td->monto
            ];
            $headers = [
                'Content-Type' => 'application/json',
                'apikey' => env('APIKEY_BRIDGE'),
            ];
            $url = env('URL_BRIDGE') . 'api/compass/recarga';
            $response = Utils::curl2('POST', $url, $body, $headers, 15, null);

            if($response['ok'] == false || !isset($response['data']->respuesta_ccr)){
                $this->reversarTransaccionCore($comisionCore, $td->cuenta_debito, $comi);
                $this->reversarTransaccionCore($creditoCore, $this->parametros['TarjetaPrepagada.cuenta'], $td->monto);
                $this->reversarTransaccionCore($debitoCore, $td->cuenta_debito, $td->monto);
                throw new \Exception('Error al consumir el servicio de recarga: '.  json_encode($response));
            }

            $data = $response['data']->respuesta_ccr;

            $td->estatus = 2;
            $td->save();

            //Recarga Historico
            $r = new cmu_sol_tdc_recarga();
            $r->id_td = $tdp->id;
            $r->monto =  $td->monto;
            $r->tipo = 'R';
            $r->respuesta_ccr = json_encode($data);
            $r->save();

            //Comision historico
            $rc = new cmu_sol_tdc_recarga();
            $rc->id_td = $tdp->id;
            $rc->monto =  $comi;
            $rc->tipo = 'C';
            $rc->save();

            cmu_sol_tdc_aud_rec::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'solicitud_id' => $td->id,
                'action' => "Aceptar",
                'canal' => 'CANALES',
                'description' => 'El usuario aceptó la solicitud',
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Aceptar solicitud', 'Se aceptó la solucitud con id: ' . $td->id, $user->id);
            return response()->json(['ok' => true]);
        } catch (\Exception $e){
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Aceptar solicitud', 'Error al Aceptar solicitud error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage() ]);
        }
    }

    public function rechazar_solicitud_view($id)
    {
        try {
            $user = Auth::user();

            $titulo = 'Rechazar solicitud de recarga';
            $td = cmu_sol_tdc_request::find($id);
            $route = route('tdp.solicitudes.rechazar_solicitud');

            Utils::MakeLog('TarjetaPrepagada', 'Rechazar solicitud', 'El usuario ingreso al modulo de rechazo de solicitud', $user->id);
            return view('mods.tarjetasPrepagadas.rechazar', compact('titulo', 'td', 'route'));
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Solicitudes records', 'Error al records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function rechazar_solicitud(Request $request)
    {
        try {

            $user = Auth::user();
            $td = cmu_sol_tdc_request::find($request->id);
            if($td->estatus !=1){
                throw new \Exception('Esta recarga ya fue Ejecutada o Rechazada');
            }
            $td->estatus = 3;
            $td->save();

            cmu_sol_tdc_aud_rec::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'solicitud_id' => $td->id,
                'action' => "Rechazar",
                'canal' => 'CANALES',
                'description' => 'El usuario Rechazo la solicitud',
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Rechazar solicitud', 'Se rechazo la solucitud con id: ' . $td->id, $user->id);
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error rechazar Solicitudes', 'Error al rechazar la solicitud error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }


    public function searchNamesEbanking(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }

            if (is_numeric($request->text) == true) {
                $usersEbanking = Persona::where('cpersona', $request->text)->where('CTIPOPERSONA', 'NAT')->where('FHASTA', Utils::FNCFHASTA())->limit(499)->get();
            } else {
                $usersEbanking = Persona::where('nombrelegal', 'like', '%' . strtoupper($request->text) . '%')->where('FHASTA', Utils::FNCFHASTA())->limit(499)->get();
            }
            Utils::MakeLog('TarjetaPrepagada', 'searchNamesEbanking', 'El usuario busco un nombre en el ebanking ', null);
            return response()->json(["ok" => true, 'users' => $usersEbanking]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function comisiones_view()
    {
        try {
            $user = Auth::user();
            $titulo = "Comisiones para clientes regulares";
            Utils::MakeLog('TarjetaPrepagada', 'Comisiones', 'El usuario ingreso al modulo de comisiones:', $user->id);

            return view('mods.tarjetasPrepagadas.comisiones', compact('titulo'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Comisiones', 'Error al Ingresar al modulo de comisiones:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function comisiones(Request $request)
    {
        try {
            $user = Auth::user();
            $comi= cmu_sol_tdc_comisiones::find($request->id);
            if($comi->concepto != '1469'){
                $comi->porcentaje =$request->porce;
            }
            $comi->monto =$request->monto;
            $comi->save();
            Utils::MakeLog('TarjetaPrepagada', 'Comisiones', 'El usuario modifico la comision con concepto'. $comi->concepto, $user->id);

            return response()->json(["ok" => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Comisiones', 'Error al modificar una comision:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "msg" => $e->getMessage()]);
        }
    }

    public function comisiones_records()
    {
        try {
            $model = cmu_sol_tdc_comisiones::all();
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error comisiones records', 'Error comisiones records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }
    public function get_comsion(Request $request)
    {
        try {
            $td = cmu_sol_tdc_comisiones::find($request->id);
            return $td;
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error comisiones records', 'Error get_comsion error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }


    public function limites_view()
    {
        try {
            $user = Auth::user();
            $titulo = "Limite de recarga para clientes regulares";
            Utils::MakeLog('TarjetaPrepagada', 'Limites', 'El usuario ingreso al modulo de Limites:', $user->id);

            return view('mods.tarjetasPrepagadas.limites', compact('titulo' ));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Limites', 'Error al Ingresar al modulo de Limites:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function limites(Request $request)
    {
        try {

            $monto =str_replace(',','',$request->monto);
            $monto =doubleval($monto);

            if($monto <= 0){
                throw new \Exception('El limite no puede ser menor o igual a 0 (cero)');
            }

            $user = Auth::user();
            $lim= cmu_sol_tdc_Limites::find($request->id);
            $lim->monto = $monto;
            $lim->save();
            Utils::MakeLog('TarjetaPrepagada', 'Limites', 'El usuario modifico la Limites con concepto'. $lim->id, $user->id);

            return response()->json(["ok" => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Limites', 'Error al modificar una Limites:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "msg" => $e->getMessage()]);
        }
    }

    public function limites_records()
    {
        try {
            $model = cmu_sol_tdc_Limites::all();
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error Limites records', 'Error Limites records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }
    public function get_limites(Request $request)
    {
        try {
            $td = cmu_sol_tdc_Limites::find($request->id);
            return $td;
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error limite records', 'Error get_limites error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }
    public function recarga_view($id)
    {
        try {
            $user = Auth::user();
            $titulo = "Creación de recarga";
            $userTdp = SolTdc::find($id);
            $route = route('tdp.solicitudes.recarga');
            Utils::MakeLog('TarjetaPrepagada', 'recarga', 'El usuario ingreso al modulo de recargas:', $user->id);

            $cuentas = Cuentas::where('CPERSONA_CLIENTE', $userTdp->cod_cli)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereIn('CPRODUCTO',['102','101', '103','104', '108', '113', '116', '117', '118', '119', '121', '122', '127', '129', '130', '131', '400', '401','204', '207', '208', '210'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $cuentasFormated = [];
            foreach($cuentas as $cta){
                $cuentasFormated[$cta->ccuenta] = $cta->ccuenta;
            }
            Utils::MakeLog('TarjetaPrepagada', 'recarga', 'El Usuario ingreso a la vista de recarga', $user->id);
            return view('mods.tarjetasPrepagadas.recarga', compact('titulo', 'userTdp', 'route', 'cuentasFormated'));
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error recargas', 'Error al ingresar al modulo de recargas:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(["ok" => false, "msg" => $e->getMessage()]);
        }
    }

    public function recarga(Request $request)
    {
        try {

            if(!$request->cuenta || $request->cuenta == null){
                throw new \Exception('Cuenta requerida');
            }
            if(!$request->monto || $request->monto == null){
                throw new \Exception('Monto requerido');
            }

            $user = Auth::user();
            $tdp = SolTdc::find($request->id);

            $monto =str_replace(',','',$request->monto);
            $monto =doubleval($monto);

            // Consulta de saldo con servicio hacia el Oracle
            $balances = \App\Extentions\UCIRest::getBalance($request->cuenta, $tdp->cod_cli);
            if ($balances['ok'] == true) {
                $saldo = $balances['saldo'];
            }
            if ($balances['ok'] == false) {
                throw new \Exception("Error intentando obtener el saldo de la cuenta {$request->cuenta}");
            }

            //Calculo de limite y condicional
            $mes_ini = Carbon::now()->startOfMonth();
            $mes_fin = Carbon::now()->endOfMonth();


            if($tdp->limite_especial != 0){

                $limite=cmu_sol_tdc_grupo_usuario::find($tdp->limite_especial);

                $tarjetas = SolTdc::select('id')->where('limite_especial', $limite->id)->get()->toArray();

                $recargas = DB::connection('Quadrahosting_sqlserver')
                    ->table('cmu_sol_tdc_recarga')
                    ->select(DB::raw('SUM(monto) as monto'))
                    ->whereIn('id_td', $tarjetas)
                    ->where('tipo', 'R')
                    ->whereNull('deleted_at')
                    ->whereBetween('created_at', [$mes_ini, $mes_fin])
                    ->first();
                $recar = doubleval($recargas->monto);

                // comision
                $comi = cmu_sol_tdc_comisiones::where('concepto', '1471')->first();
                if($comi->porcentaje != 0){
                    $comi =$monto * ($comi->porcentaje /100);
                }else{
                    $comi = doubleval($comi->monto);
                }
                //validacion del saldo
                if(($monto+ $comi) > $saldo){
                    throw new \Exception('El monto de recarga sobrepasa el monto disponible en la cuenta: '.$saldo);
                }


                // Validación del límite mínimo
                if($monto < $limite->limite_diario_min){
                    throw new \Exception("El limite minimo por recarga es de {$limite->limite_diario_min} ");
                }

                // Validación del límite máximo
                if($monto > $limite->limite_diario_max){
                    throw new \Exception("El limite maximo por recarga es de {$limite->limite_diario_max} ");
                }


                //validacion Limite mensual
                if($recar != null){
                    if($recar >= $limite->men){
                        throw new \Exception('El usuario ya ha excedido el limite de recargas mensuales');
                    }

                    if($recar + $monto >= $limite->men){
                        throw new \Exception('El monto de la recarga exede el limite de recargas mensuales');
                    }
                }

            }else{

                $recargas = DB::connection('Quadrahosting_sqlserver')
                    ->table('cmu_sol_tdc_recarga')
                    ->select(DB::raw('SUM(monto) as monto'))
                    ->where('id_td', $tdp->id)
                    ->where('tipo', 'R')
                    ->whereNull('deleted_at')
                    ->whereBetween('created_at', [$mes_ini, $mes_fin])
                    ->first();
                $recar = doubleval($recargas->monto);

                $limiteMensual = cmu_sol_tdc_Limites::where('codigo','men')->first();
                $limiteMinimo = cmu_sol_tdc_Limites::where('codigo','min')->first();
                $limitemaximo= cmu_sol_tdc_Limites::where('codigo','max')->first();
                $men = doubleval($limiteMensual->monto);
                $min = doubleval($limiteMinimo->monto);
                $max = doubleval($limitemaximo->monto);

                if($monto > $men){
                    throw new \Exception('El monto límite de recarga mensual es: '. $men);
                }

                // comision
                $comi = cmu_sol_tdc_comisiones::where('concepto', '1471')->first();
                if($comi->porcentaje == 0){
                    $comi = $monto * ($comi->porcentaje /100);
                }else{
                    $comi = doubleval($comi->monto);
                }

                //validacion del saldo
                if(($monto + $comi) > $saldo){
                    throw new \Exception('La cuenta seleccionada no posee fondos suficientes. Saldo actual '.$saldo);
                }

                // Validación del límite mínimo
                if($monto < $min){
                    throw new \Exception("El limite minimo por recarga es de {$min} ");
                }

                // Validación del límite máximo
                if($monto > $max){
                    throw new \Exception("El limite maximo por recarga es de {$max} ");
                }

                if($recar != null){
                    if($recar > $men){
                        throw new \Exception('El usuario ya ha excedido el limite de recargas mensuales');
                    }
                    if(($recar + $monto) > $men){
                        throw new \Exception('El monto de la recarga exede el limite de recargas mensuales');
                    }
                }


            }

            $rec = new cmu_sol_tdc_request();
            $rec->cod_cli = $tdp->cod_cli;
            $rec->nombre_usuario = $tdp->nombre_usuario;
            $rec->doc_usuario = $tdp->doc_usuario;
            $rec->tdc_num = $tdp->tdc_num;
            $rec->td_id = $tdp->id;
            $rec->cuenta_debito = $request->cuenta;
            $rec->monto = $monto;
            $rec->save();

            cmu_sol_tdc_aud_rec::create([
                'user_id' => $user->id,
                'user_name' => $user->nombre,
                'solicitud_id' => $rec->id,
                'canal' => 'CANALES',
                'description' => 'El usuario Creo la solicitud de recarga con id: '. $rec->id .' hacia la cuenta: '.$request->cuenta . ' con monto: '.$monto,
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'recarga', 'El Usuario creo la recarga con id:'. $rec->id, $user->id);

            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error recargas', 'Error al crear una recarga:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(["ok" => false, "msg" => $e->getMessage()]);
        }
    }

    public function searchInfoEbanking($codId)
    {
        try {
            $u = Persona::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No está permitida la solicitud de tarjetas para usuarios jurídicos.');
            }

            $cuentas1 = Cuentas::where('CPERSONA_CLIENTE', $codId)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereIn('cproducto',['101','102', '103','104', '108', '113', '116', '117', '118', '119', '121', '122', '127', '129', '130', '131', '400', '401', '204', '207', '208', '210'])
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


    public function historico_sol($id)
    {
        try {
            $user = Auth::user();

            $hist= cmu_sol_tdc_aud::where('solicitud_id', $id)->get();
            $title = "Historial de Solicitudes de Tarjetas";
            Utils::MakeLog('TarjetaPrepagada', 'Historico de tarjetas', 'El usuario ingreso al modulo de historico de tarjetas', $user->id);

            return view('mods.tarjetasPrepagadas.historicoTarjetas', compact('hist', 'id', 'title'));
        }catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info Historico', 'Error al buscar la informacion del Historico error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }
    public function historico_recarga($id)
    {
        try {
            $user = Auth::user();

            $hist= cmu_sol_tdc_aud_rec::where('solicitud_id', $id)->get();
            $title = "Historial de Solicitudes de Recarga";
            Utils::MakeLog('TarjetaPrepagada', 'Historico de Recarga', 'El usuario ingreso al modulo de historico de Recargas', $user->id);

            return view('mods.tarjetasPrepagadas.historicoRecarga', compact('hist', 'id', 'title'));
        }catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error HistoricoRecarga', 'Error al buscar la informacion del Historico de Recargas error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    private function reversarTransaccionCore($transaccionCore, $cuenta, $monto)
    {
        $numeroMensaje = $transaccionCore->numero_mensaje ?? $transaccionCore->codigo ?? null;

        if ($numeroMensaje == null) {
            throw new \Exception('No se encontro el numero de mensaje para reversar la transaccion en core.');
        }

        $moneda = $transaccionCore->moneda ?? 'USD';
        $fechaReal = $transaccionCore->fecha_real ?? Carbon::now()->format('Y-m-d H:i:s.u');
        $fechaContable = $transaccionCore->fecha_contable ?? Carbon::now()->format('Y-m-d 00:00:00.000');
        $transaccionOriginal = $transaccionCore->transaccion ?? '6041';

        $solicitud = \App\Extentions\UCIRest::solicitudReversoTransaccion(
            $numeroMensaje,
            $cuenta,
            $monto,
            $moneda,
            $fechaReal,
            $fechaContable,
            config('uci.user'),
            $transaccionOriginal
        );

        if (isset($solicitud['error'])) {
            throw new \Exception('Error solicitando reverso en core: ' . $solicitud['error']);
        }

        $autorizacion = \App\Extentions\UCIRest::autorizarReversoTransaccion(
            $numeroMensaje,
            $cuenta,
            $monto,
            $moneda,
            $fechaReal,
            $fechaContable,
            config('uci.user'),
            $transaccionOriginal
        );

        if (isset($autorizacion['error'])) {
            throw new \Exception('Error autorizando reverso en core: ' . $autorizacion['error']);
        }

        return true;
    }


    public function recarga_automatica(Request $request)
    {
        try {

            $tdp = SolTdc::find($request->id);

            $rec = new cmu_sol_tdc_request();
            $rec->cod_cli = $tdp->cod_cli;
            $rec->nombre_usuario = $tdp->nombre_usuario;
            $rec->doc_usuario = $tdp->doc_usuario;
            $rec->tdc_num = $tdp->tdc_num;
            $rec->td_id = $tdp->id;
            $rec->cuenta_debito = $request->cuenta;
            $rec->monto = $request->monto;
            $rec->estatus = 1;
            $rec->save();

            $tdp=SolTdc::where('id', $rec->td_id)->first();


            // comision
            $comi = cmu_sol_tdc_comisiones::where('concepto', '1471')->first();
            if($comi->porcentaje != 0){
                $comi = $rec->monto * ($comi->porcentaje /100);
            }else{
                $comi = doubleval($comi->monto);
            }


            $response = \App\Extentions\UCIRest::nota_debito($rec->cuenta_debito, 'CREDIT CARD RECHARGE BALANCE', $rec->monto, '1458', 'Manual Debit Note Credit Card Recharge', '369');
            $response = json_encode($response);
            $response = json_decode($response);
            $response = $response->original;
            if ($response->ok == false) {
                throw new \Exception($response->message);
            }
            $debitoCore = $response->data;

            $tranfer = \App\Extentions\UCIRest::nota_credito( $this->parametros['TarjetaPrepagada.cuenta'], 'CREDIT CARD RECHARGE BALANCE', $rec->monto, '1459', 'Manual Credit Note Credit Card Recharge', '228');
            $tranfer = json_encode($tranfer);
            $tranfer = json_decode($tranfer);
            $tranfer = $tranfer->original;
            if ($tranfer->ok== false) {
                $this->reversarTransaccionCore($debitoCore, $rec->cuenta_debito, $rec->monto);
                throw new \Exception($tranfer->message);
            }
            $creditoCore = $tranfer->data;

            $resComi = \App\Extentions\UCIRest::nota_debito($rec->cuenta_debito, 'TDC RECHARGE FEE', $comi, '1471', 'Manual Debit Note Credit Card Recharge fee', '391');
            $resComi = json_encode($resComi);
            $resComi = json_decode($resComi);
            $resComi = $resComi->original;
            if ($resComi->ok == false) {
                $this->reversarTransaccionCore($creditoCore, $this->parametros['TarjetaPrepagada.cuenta'], $rec->monto);
                $this->reversarTransaccionCore($debitoCore, $rec->cuenta_debito, $rec->monto);
                throw new \Exception($resComi->message);
            }
            $comisionCore = $resComi->data;

            $encrypter = new Encrypter(base64_decode(env('TDC_CRYPT_KEY')), 'AES-256-CBC');
            $cuenta = $encrypter->encrypt($tdp->tdc_num);

            $body = [
                "documento" => $rec->doc_usuario,
                "pan" => $cuenta,
                "amount" => $rec->monto
            ];
            $headers = [
                'Content-Type' => 'application/json',
                'apikey' => env('APIKEY_BRIDGE'),
            ];
            $url = env('URL_BRIDGE') . 'api/compass/recarga';
            $response = Utils::curl2('POST', $url, $body, $headers, 15, null);

            if($response['ok'] == false || !isset($response['data']->respuesta_ccr)){
                $this->reversarTransaccionCore($comisionCore, $rec->cuenta_debito, $comi);
                $this->reversarTransaccionCore($creditoCore, $this->parametros['TarjetaPrepagada.cuenta'], $rec->monto);
                $this->reversarTransaccionCore($debitoCore, $rec->cuenta_debito, $rec->monto);
                throw new \Exception('Error al consumir el servicio de recarga: '.  json_encode($response));
            }

            $data = $response['data']->respuesta_ccr;
            $rec->estatus = 2;
            $rec->save();

            //Recarga Historico
            $r = new cmu_sol_tdc_recarga();
            $r->id_td = $tdp->id;
            $r->monto =  $rec->monto;
            $r->tipo = 'R';
            $r->respuesta_ccr = json_encode($data);
            $r->save();

            //Comision historico
            $rc = new cmu_sol_tdc_recarga();
            $rc->id_td = $tdp->id;
            $rc->monto =  $comi;
            $rc->tipo = 'C';
            $rc->save();

            cmu_sol_tdc_aud_rec::create([
                'user_id' => $tdp->cod_cli,
                'user_name' => $tdp->nombre_usuario,
                'solicitud_id' => $rec->id,
                'action' => "Recarga Automatica",
                'canal' => 'Ebanking',
                'description' => 'El usuario aceptó la solicitud',
            ]);

            Utils::MakeLog('TarjetaPrepagada', 'Aceptar solicitud', 'Se aceptó la solucitud con id: ' . $rec->id, null);
            return response()->json(['ok' => true,'rec'=>$rec->id]);


        }catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error recarga automatica', 'Error en la recarga automatica: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }

}
