<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use App\users_transfers_status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use App\Models\Persona;
use App\Models\Cuentas;
use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\tdc_token_session;
use App\Models\tdc_solicitud;
use App\Models\tdc_log;
use App\Models\tdc_user_tarjeta;
use App\Models\tdc_aud;
use App\Models\tdc_comision;
use App\Models\tdc_paises;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use App\Models\exception_logs;
use App\Models\tdc_user_traspaso;


class SolTdcController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Compass TDC';
        $this->description = '';

        $this->responseKey = env('TDC_KEY');
        $this->responseIv = env('TDC_IV');

        $this->privileges['create'] = true;
        $this->privileges['edit'] = false;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = true;
        $this->privileges['xls'] = true;
        $this->privileges['plastico'] = true;
        $this->privileges['historico'] = true;

    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $title = 'Gestión de tarjetas';
            $description = $this->description;
            $privileges = $this->privileges;
            $user = Auth::user();
            $usersPre = ['darguello@compass-bank.com', 'aollarves@compass-bank.com', 'kcortez@compass-bank.com', 'esechi@compass-bank.com', 'dnarvaez@compass-bank.com', 'jgutierrez@compass-bank.com'];
            $usersSend = ['dnarvaez@compass-bank.com', 'jgutierrez@compass-bank.com'];

            return view('mods.soltdc.index', compact('title', 'description', 'privileges', 'user', 'usersPre', 'usersSend'));
        } catch (\Exception $e) {
            $this->log('Ingreso al Index', 'desc: ' . $e->getMessage());
        }
    }

    public function pre_registro_view()
    {
        try {
            $title = 'Pre-Registro Solicitud de TDC';
            $pais = tdc_paises::all();

            return view('mods.soltdc.preRegistro', compact('title', 'pais'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function pre_registro(Request $request)
    {
        try {
            $verify = tdc_solicitud::where('codigo_compass', $request->cod_compass)->whereNull('deleted_at')->first();
            if ($verify) {
                throw new \Exception("El cliente ya existe");
            }

            $monto = str_replace(',', '', $request->MontoSolicitado);
            $monto = (double)$monto;
            $comision = tdc_comision::where('codigo', '1469')->first();

            if ($comision->select == 1) {
                $descripcion = 'Cobro por emision de tarjeta';
                try {
                    $saldo = \App\Extentions\UCIRest::getBalance($request->cuentas1, $request->cod_compass);
                    if ($saldo['ok'] == true) {
                        if ($saldo['saldo'] < $monto) {
                            throw new \Exception("No tiene fondos en la cuenta para el monto solicitado ");
                        }
                    }
                    if ($saldo['ok'] == false) {
                        throw new \Exception($saldo['error']);
                    }

                    $response = \App\Extentions\UCIRest::nota_debito($request->cuentas1, 'PRE-REGISTRO', $monto, '1458', 'MANUAL DEBIT NOTE CREDIT CARD RECHARGE', '369');
                    if ($response['ok'] == false) {
                        throw new \Exception($response['error']);
                    }
                    $codigo_core = $response['codigo'];

                    $tranfer = \App\Extentions\UCIRest::nota_credito($request->cuentas2, 'PRE-REGISTRO', $monto, '1459', 'MANUAL CREDIT NOTE CREDIT CARD RECHARGE', '228');
                    if ($tranfer['ok'] == false) {
                        throw new \Exception($tranfer['error']);
                    }

                    if ($comision->monto > 0 || $comision->porcentaje != null) {
                        if ($comision->monto != null) {
                            $amount = $comision->monto;
                        } else {
                            $amount = ($monto * $comision->porcentaje) / 100;
                        }
                        $response = \App\Extentions\UCIRest::nota_debito($request->cuentas1, $descripcion, $amount, $comision->codigo, $comision->concepto, $comision->rubro);
                        if ($response['ok'] == false) {
                            throw new \Exception($response['error']);
                        }
                        $codigo_core = $response['codigo'];
                    }


                } catch (\Exception $e) {
                    $this->log('Error al generar el pago de la tarjeta', 'desc: ' . $e->getMessage());
                    return response()->json(['ok' => false, 'message' => $e->getMessage()]);
                }
            }


            $user = new tdc_solicitud();
            $user->tipoIdentificacion = 1;
            $user->noIdentificacion = $request->doc;
            $user->primer_nombre = $request->nombre;
            $user->segundo_nombre = $request->nombre2;
            $user->primer_apellido = $request->apellido;
            $user->segundo_apellido = $request->apellido2;
            $user->ape_casada = "";
            $user->nacionalidad = $request->nacionalidad;
            $user->codigo_cliente = $request->cod_compass;
            $user->nombre_tarjeta = $request->nombre . ' ' . $request->apellido;
            $user->direccion = $request->direccion;
            $user->telefono = $request->tlf;
            $user->celular = $request->tlf;
            $user->correo = $request->email;
            $user->fecha_nacimiento = $request->date_birth;
            $user->sexo = $request->sexo;;
            $user->sucursal = "01";
            $user->promotor = "4000000000";
            $user->lugar_entrega = "01";
            $user->cuenta_banco = "";
            $user->monto_solicitado = $monto;
            $user->tipo_tarjeta = "017";
            $user->ciclo = 1;
            $user->empresa = "Versatec";
            $user->telefono_empresa = "27925841";
            $user->cuenta = "";
            $user->username = $request->username;
            $user->codigo_compass = $request->cod_compass ?? rand(3, 10000);
            $user->codigo_cliente = $request->cod_compass ?? rand(3, 10000);
            $user->save();

            $tarjeta = new tdc_user_tarjeta();
            $tarjeta->nombre_usuario = $request->nombre . ' ' . $request->apellido;
            $tarjeta->cod_compass = $request->cod_compass ?? rand(3, 10000);
            $tarjeta->cod_versatec = $request->cod_compass ?? rand(3, 10000);
            $tarjeta->cuenta_compass_debito = $request->cuentas1;
            $tarjeta->cuenta_compass_credito = $request->cuentas2;
            $tarjeta->username = $request->username;
            $tarjeta->numero_tarjeta = null;
            $tarjeta->limite = $monto;
            $tarjeta->saldo_disponible = $monto;
            $tarjeta->saldo_consumido = 0;
            $tarjeta->saldo_core = $monto;
            $tarjeta->estatus = 0;
            $tarjeta->estatus_tarjeta = '';
            $tarjeta->clave = null;
            $tarjeta->cvv = null;
            $tarjeta->bloqueo_tarjeta = 0;
            $tarjeta->codigo_core = $codigo_core;
            $tarjeta->save();

            try {
                $this->auditoria('Pre registro', 'Se pre registro el usuario ' . $user->PrimerNombre . ' ' . $user->PrimerApellido, $user->cod_compass, $tarjeta->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Pre Registro', 'desc: ' . $e->getMessage());
            }

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Pre Registro', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function enviar_solicitud_view($id)
    {
        try {

            $title = 'Enviar solicitud a Versatec';
            $user = tdc_solicitud::where('codigo_compass', $id)->first();

            return view('mods.soltdc.enviar_solicitud', compact('title', 'user'));

        } catch (\Exception $e) {
            $this->log('Enviar Solicitud view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function enviar_solicitud(Request $request)
    {
        try {

            $token = tdc_token_session::first();
            $user = tdc_user_tarjeta::where('cod_compass', $request->cod_compass)->first();
            $fecha = Carbon::createFromFormat("Y-m-d", $request->date_birth)->format('Ymd');

            $monto = str_replace(',', '', $request->MontoSolicitado);
            $monto = (double)$monto;

            $data = [
                "TipoIdentificacion" => 1,
                "NoIdentificacion" => $request->doc,
                "PrimerNombre" => $request->nombre,
                "SegundoNombre" => $request->nombre2,
                "PrimerApellido" => $request->apellido,
                "SegundoApellido" => $request->apellido2,
                "ApeCasada" => "",
                "Nacionalidad" => $request->nacionalidad,
                "CodigoCliente" => $request->cod_compass,
                "NombreTarjeta" => $request->nombre . ' ' . $request->apellido,
                "Direccion" => $request->direccion,
                "Telefono" => $request->tlf,
                "Celular" => $request->tlf,
                "Correo" => $request->email,
                "FechaNacimiento" => $fecha,
                "Sexo" => $request->sexo,
                "Sucursal" => "01",
                "Promotor" => "4000000000",
                "LugarEntrega" => "01",
                "CuentaBanco" => "",
                "MontoSolicitado" => $monto,
                "TipoTarjeta" => "017",
                "Ciclo" => 1,
                "Empresa" => "Versatec",
                "TelefonoEmpresa" => "27925841",
                "Cuenta" => "",
                "UserName" => $request->username
            ];

            $data = json_encode($data);
            $response = $this->curl('VtcPreRegistroTH', 'POST', $data);

            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }

            $user->estatus = 1;
            $user->save();

            try {
                $this->auditoria('Enviar Solicitud', 'Se Envio el usuario: ' . $user->nombre_usuario, $user->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Enviar Solicitud', 'desc: ' . $e->getMessage());
            }


            return response()->json(['ok' => true, 'message' => $response['InfoTran']['ReturnMessage']]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Enviar Solicitud', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function plastico()
    {
        try {

            $token = tdc_token_session::first();
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => env('TDC_URL') . 'VtcObtenerPlasticosNuevos',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_HTTPHEADER => array(
                    'Content-Length: 0',
                    'Authorization: Bearer ' . $token->token
                ),
            ));

            $response = curl_exec($curl);

            if (curl_error($curl)) {
                throw new \Exception("Error en el curl: " . curl_error($curl));
            }
            curl_close($curl);
            $response = json_decode($response, true);

            foreach ($response['Model'] as $r) {

                $tarjetas = tdc_user_tarjeta::where('cod_versatec', $r['CodigoCliente'])->whereNull('numero_tarjeta')->first();

                if ($tarjetas != null) {

                    $tarjeta = [
                        "tarjeta" => $r['Tarjeta'],
                    ];
                    $tarjeta = json_encode($tarjeta);
                    try {
                        $curl2 = curl_init();
                        curl_setopt_array($curl2, array(
                            CURLOPT_URL => env('TDC_URL') . 'VtcInfoTarjeta',
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_ENCODING => '',
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 30,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => 'POST',
                            CURLOPT_POSTFIELDS => $tarjeta,
                            CURLOPT_HTTPHEADER => array(
                                'Content-Type: application/json',
                                'Authorization: Bearer ' . $token->token
                            ),
                        ));
                        $res = curl_exec($curl2);

                        if (curl_error($curl2)) {
                            throw new \Exception("Error en el curl: " . curl_error($curl2));
                        }
                        curl_close($curl2);
                        $res = json_decode($res, true);

                        $tarjetas->cuenta_decrypt = $res['Model']['Cuenta'];
                        $tarjetas->tarjeta_decrypt = $res['Model']['Tarjeta'];
                        $tarjetas->fecha_vence = $res['Model']['Vencimiento'];

                    } catch (\Exception $e) {
                        $this->log('Api de Info de Tarjetas', 'desc: ' . $e->getMessage());
                    }

                    $tarjetas->numero_tarjeta = $r['Tarjeta'];
                    $tarjetas->cuenta_versatec = $r['Cuenta'];
                    $tarjetas->save();

                    try {
                        $this->auditoria('Solicitud de plastico', 'Se Solicitud de plastico del usuario; ' . $tarjetas->nombre_usuario, $tarjetas->cod_compass, $tarjetas->id, null);
                    } catch (\Exception $e) {
                        $this->log('Auditoria', 'desc: ' . $e->getMessage());
                    }

                }
            }


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Api de solicitud de Plastico y cuenta', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function activar_view()
    {
        try {

            $title = 'Activar Tarjeta de usuario';
            $users = tdc_user_tarjeta::where('activar', 0)->get();
            return view('mods.soltdc.asociar', compact('title', 'users'));
        } catch (\Exception $e) {
            $this->log('Activar tarjeta view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function activar(Request $request)
    {
        try {
            $user = tdc_user_tarjeta::find($request->cliente);
            $data = [
                "Tarjeta" => $user->numero_tarjeta,
                "Cuenta" => $user->cuenta_versatec,
                "Cliente" => $user->cod_versatec,
                "UserName" => $user->username,
            ];
            $data = json_encode($data);

            $response = $this->curl('VtcActivarPlasticoNuevo', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }

            try {
                $this->auditoria('Activar plastico', 'Se Activo el plastico del usuario; ' . $user->nombre_usuario, $user->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Activar plastico', 'desc: ' . $e->getMessage());
            }

            $user->activar = 1;
            $user->estatus = 5;
            $user->save();

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Asociar tarjeta', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function buscarUsuarioTarjeta($id)
    {
        try {

            $data = tdc_user_tarjeta::find($id);
            return response()->json(["ok" => true, 'data' => $data]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Busqueda de usuario tarjeta', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }


    /**
     * Function que Devuelve el historial de modificacion de una solicitud de TDC
     *
     * @return \Illuminate\Http\Response
     */
    public function historico($id)
    {
        $user = Auth::user();
        $item = tdc_aud::Where('sol_id', $id)->get();
        $client = tdc_user_tarjeta::find($id);

        $status = [
            "Solicitada" => "0",
            "En proceso" => "1",
            "Entregada" => "6",
            "Cancelada" => "X"

        ];
        $data = users_transfers_status::where('user_id', $user->id)->where('activo', true)->get();
        $data_status = [];
        foreach ($data as $datum) {
            foreach ($status as $label => $value)
                if ($value == $datum->status)
                    $data_status[$label] = $value;
        }
        $titulo = 'Historial de solicitud de TDC';
        return view('mods.soltdc.listHistorico', compact('titulo', 'item', 'id', 'data_status', 'client'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        try {
            $user = tdc_solicitud::where('codigo_compass', $id)->first();
            $cuentas2 = Cuentas::where('CPERSONA_CLIENTE', $id)
                ->whereIn('cestatuscuenta', ['002'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->whereIn('cproducto', ['401', '400'])
                ->get();
            $title = 'Edicion de usuario';
            $pais = tdc_paises::all();

            return view('mods.soltdc.formEdit', compact('title', 'user', 'pais', 'cuentas2'));

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Editar view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function edit_save(Request $request)
    {
        try {

            $monto = str_replace(',', '', $request->MontoSolicitado);
            $monto = (double)$monto;

            $user = tdc_solicitud::where('codigo_compass', $request->cod_compass)->first();

            $user->tipoIdentificacion = 1;
            $user->noIdentificacion = $request->doc;
            $user->primer_nombre = $request->nombre;
            $user->segundo_nombre = $request->nombre2;
            $user->primer_apellido = $request->apellido;
            $user->segundo_apellido = $request->apellido2;
            $user->ape_casada = "";
            $user->nacionalidad = $request->nacionalidad;
            $user->codigo_cliente = $request->cod_compass;
            $user->nombre_tarjeta = $request->nombre . ' ' . $request->apellido;
            $user->direccion = $request->direccion;
            $user->telefono = $request->tlf;
            $user->celular = $request->tlf;
            $user->correo = $request->email;
            $user->fecha_nacimiento = $request->date_birth;
            $user->sexo = $request->sexo;
            $user->sucursal = "01";
            $user->promotor = "4000000000";
            $user->lugar_entrega = "01";
            $user->cuenta_banco = "";
            $user->tipo_tarjeta = "017";
            $user->ciclo = 1;
            $user->empresa = "Versatec";
            $user->telefono_empresa = "27925841";
            $user->cuenta = "";
            $user->username = $request->username;
            $user->codigo_compass = $request->cod_compass ?? rand(3, 10000);
            $user->codigo_cliente = $request->cod_compass ?? rand(3, 10000);
            $user->save();

            $tarjeta = tdc_user_tarjeta::where('cod_compass', $request->cod_compass)->first();;
            $tarjeta->nombre_usuario = $request->nombre . ' ' . $request->apellido;
            $tarjeta->cod_compass = $request->cod_compass ?? rand(3, 10000);
            $tarjeta->cod_versatec = $request->cod_compass ?? rand(3, 10000);
            $tarjeta->cuenta_compass_credito = $request->cuentas2;
            $tarjeta->username = $request->username;
            $tarjeta->estatus = 0;
            $tarjeta->bloqueo_tarjeta = 0;
            $tarjeta->save();

            try {
                $this->auditoria('Edicion de usuario', 'Se Edito el usuario: ' . $tarjeta->nombre_usuario, $tarjeta->cod_compass, $tarjeta->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Edicion de usuario', 'desc: ' . $e->getMessage());
            }

            return response()->json(['ok' => true]);


        } catch (\Exception $e) {
            $this->log('Update usuario', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    public function eliminar_view($id)
    {
        try {
            $user = tdc_solicitud::where('codigo_compass', $id)->first();
            $title = 'Eliminar Solicitud de TDC';

            return view('mods.soltdc.eliminar', compact('title', 'user'));


        } catch (\Exception $e) {
            $this->log('Eliminar view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function eliminar(Request $request)
    {
        try {

            $user = tdc_solicitud::where('codigo_compass', $request->cod_compass)->first();

            $tarjeta = tdc_user_tarjeta::where('cod_compass', $request->cod_compass)->first();

            try {
                $this->auditoria('Eliminar usuario', 'Se Eliminno el usuario: ' . $tarjeta->nombre_usuario, $tarjeta->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Eliminar usuario', 'desc: ' . $e->getMessage());
            }

            $user->delete();
            $tarjeta->delete();


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Eliminar', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records(Request $request)
    {
        try {

            $model = tdc_user_tarjeta::select('*');
            if ($request->d != null) {
                $desde = \Illuminate\Support\Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('created_at', '>=', $desde->format('Y-m-d'));
            }

            if ($request->h != null) {
                $hasta = \Illuminate\Support\Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('created_at', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('created_at', '<=', $hasta->format('Y-m-d'));
                }
            }
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function cambio_status_view($id)
    {
        try {
            $title = 'Cambiar Estatus de la Solicitud';
            $item = tdc_user_tarjeta::find($id);
            $data_status = [
                'Tarjeta Recibida' => 2,
                'Entregado al cliente' => 7,
                'Pendiente por activación' => 3,
            ];

            return view('mods.soltdc.cambioStatus', compact('title', 'item', 'data_status'));
        } catch (\Exception $e) {

            $this->log('Vista de Cambio de estatus', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function cambio_status(Request $request)
    {
        try {
            $item = tdc_user_tarjeta::find($request->id);
            $item->estatus = $request->estatus;
            $item->estatus_comen = $request->comen;
            $item->save();
            switch ($request->estatus) {
                case 2:
                    $estatus = 'Tarjeta Recibida';
                    break;
                case 7:
                    $estatus = 'Entregado al cliente';

                    break;
                case 3:
                    $estatus = 'Pendiente por activación';
                    break;
            }

            try {
                $this->auditoria('Cambio de estatus', 'Se Cambio al estatus: ' . $estatus, $item->cod_compass, $item->id, $request->comen);
            } catch (\Exception $e) {
                $this->log('Cambio de estatus', 'desc: ' . $e->getMessage());
            }
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            $this->log('Guardado Cambio de estatus', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


    public function estado_cuenta_view()
    {
        try {
            $title = 'Generar Estado de Cuenta';
            $users = tdc_user_tarjeta::where('activar', 1)->get();
            return view('mods.soltdc.estado_cuenta', compact('title', 'users'));
        } catch (\Exception $e) {
            $this->log('Estado de cuenta', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


    public function estado_cuenta(fpdf $fpdf, $fdesde, $cliente)
    {
        try {
            $user = tdc_user_tarjeta::find($cliente);
            $data = [
                "Anyo" => 0,
                "Mes" => 0,
                "Cuenta" => $user->cuenta_versatec ?? "OFREw+OrGpVZ2f9lXPnZ3pfDctt+J+sMWhrXfq51cWs="
            ];

            $data = json_encode($data);
            $response = $this->curl('VtcInfoSdoCta', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }


            $res = $this->curl('VtcObtenerMovimientosCuenta', 'POST', $data);
            $res = json_decode($res, true);
            if (isset($res['InfoTran']['IsError']) && $res['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $res['InfoTran']['ReturnMessage'] . " // Error Log: " . $res['InfoTran']['ErrorLog']);
            }

            $this->pdf->footerText = "";
            $font = 'Arial';
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->AddPage('l', 'letter');


            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->ln();

            $this->pdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->SetFont($font, 'B', 18);
            $this->pdf->Cell(0, 10, utf8_decode("Resumen de Cuenta del Cliente"), 0, 0, "C");
            $this->pdf->Ln(16);


            if (count($res['Model']) == 0) {
                $this->pdf->Cell(0, 10, utf8_decode("No hay Movimientos en este mes"), 0, 0, "C");

            } else {
                $this->pdf->SetTextColor(0, 0, 0);
                $this->pdf->SetFont($font, '', 10);

                $this->pdf->Cell(40, 8, utf8_decode('Nombre del Cliente: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode(strtoupper($user->nombre_usuario)), 0, 0, 'L', 0);
                $this->pdf->Ln();

                $this->pdf->Cell(40, 8, utf8_decode('Limite Credito: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode(number_format($user->limite, 2)), 0, 0, 'L', 0);
                $this->pdf->Ln();

                $this->pdf->Cell(40, 8, utf8_decode('Consumos Mes MNl: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode(strtoupper(number_format($response['Model']['ConsumosMesMN'], 2))), 0, 0, 'L', 0);
                $this->pdf->Ln();

                $this->pdf->Cell(40, 8, utf8_decode('Saldo actual: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode(strtoupper(number_format($response['Model']['DisponibleMN'], 2))), 0, 0, 'L', 0);
                $this->pdf->Ln();

                $this->pdf->Cell(40, 8, utf8_decode('Estado de la cuenta: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode($response['Model']['Estado']), 0, 0, 'L', 0);
                $this->pdf->Ln();

                $this->pdf->Cell(40, 8, utf8_decode('Fecha  de Corte: '), 0, 0, 'L', 0);
                $this->pdf->Cell(0, 8, utf8_decode($response['Model']['FechaCorte']), 0, 0, 'L', 0);

                $this->pdf->Ln();
                $this->pdf->Ln();


                if (count($res['Model']) == 0) {
                    $this->pdf->SetFont($font, 'B', 10);
                    $this->pdf->SetFillColor(8, 54, 103);
                    $this->pdf->Cell(0, 10, utf8_decode("NO POSEE MOVIMIENTOS A LA FECHA"), 0, 0, "C");

                } else {

                    $this->pdf->SetFont($font, 'B', 8);
                    $this->pdf->SetFillColor(8, 54, 103);

                    $this->pdf->SetTextColor(255, 255, 255);

                    $this->pdf->Cell(25, 8, utf8_decode('Fecha.'), 1, 0, 'C', 1);
                    $this->pdf->Cell(35, 8, utf8_decode('Tarjeta'), 1, 0, 'C', 1);
                    $this->pdf->Cell(30, 8, utf8_decode('Cliente'), 1, 0, 'C', 1);
                    $this->pdf->Cell(25, 8, utf8_decode('Monto'), 1, 0, 'C', 1);
                    $this->pdf->Cell(47, 8, utf8_decode('Descripcion'), 1, 0, 'C', 1);
                    $this->pdf->Cell(45, 8, utf8_decode('Concepto'), 1, 0, 'C', 1);
                    $this->pdf->Cell(0, 8, utf8_decode('Tipo de Comercio'), 1, 0, 'C', 1);
                    $this->pdf->Ln();
                    $this->pdf->SetTextColor(0, 0, 0);
                    $this->pdf->SetFont($font, '', 6);

                    $total = 0;

                    foreach ($res['Model'] as $r) {

                        $this->pdf->Cell(25, 8, utf8_decode($r['Fecha_trx']), 1, 0, 'C');
                        $this->pdf->Cell(35, 8, utf8_decode(strtoupper($r['Plastico'])), 1, 0, 'C');
                        $this->pdf->Cell(30, 8, utf8_decode(strtoupper($r['Cliente'])), 1, 0, 'C');
                        if ($r['codtra_Descripcion'] == "CREDITOS                      ") {
                            $this->pdf->Cell(25, 8, '+' . utf8_decode(strtoupper($r['MtoTra'])), 1, 0, 'C');

                        } else {
                            $this->pdf->Cell(25, 8, '-' . utf8_decode(strtoupper($r['MtoTra'])), 1, 0, 'C');
                        }
                        $this->pdf->Cell(47, 8, substr(utf8_decode(strtoupper($r['Descripcion'])), 0, 15) . '..', 1, 0, 'C');
                        $this->pdf->Cell(45, 8, utf8_decode(strtoupper($r['Concepto'])), 1, 0, 'C');
                        $this->pdf->Cell(0, 8, utf8_decode(strtoupper($r['TipoComercio'])), 1, 0, 'C');
                        $this->pdf->Ln();

                        if ($r['codtra_Descripcion'] == "CREDITOS                      ") {
                            $total = $total + doubleval($r['MtoTra']);
                        } else {
                            $total = $total - doubleval($r['MtoTra']);
                        }

                        if ($this->pdf->GetY() >= 180) {
                            $this->pdf->AddPage('l');
                            $this->pdf->SetAutoPageBreak(false);
                            $this->pdf->SetMargins(12, 12);

                            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $this->pdf->setY(30);

                            $this->pdf->ln();

                            $this->pdf->Image(public_path('img/logo-new.png'), 5, 0, 80);
                            $this->pdf->ln();

                        }
                    }
                    $this->pdf->SetTextColor(0, 0, 0);
                    $this->pdf->SetFont($font, 'B', 8);
                    $this->pdf->Cell(25, 8, '', 0, 0, 'C', 0);
                    $this->pdf->Cell(35, 8, '', 0, 0, 'C', 0);
                    $this->pdf->Cell(30, 8, 'Total', 1, 0, 'C', 0);
                    $this->pdf->Cell(25, 8, number_format($total, 2), 1, 0, 'C', 0);
                    $this->pdf->Cell(47, 8, '', 0, 0, 'C', 0);
                    $this->pdf->Cell(45, 8, '', 0, 0, 'C', 0);
                    $this->pdf->Cell(0, 8, '', 0, 0, 'C', 0);
                    $this->pdf->Ln();


                }
            }


            $this->pdf->Output('I', 'Estado_de_Cuenta', true);

        } catch (\Exception $e) {

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Pdf Estado de cuenta', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    public function movimientos_cuenta_view()
    {
        try {
            $title = 'Reporte de Movimientos de Cuenta';
            $users = tdc_user_tarjeta::where('activar', 1)->get();
            return view('mods.soltdc.movimientos_cuenta', compact('title', 'users'));
        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function movimientos_cuenta(fpdf $fpdf, Request $request)
    {
        try {

            $user = tdc_user_tarjeta::find($request->cliente);

            $data = [
                "Anyo" => 0,
                "Mes" => 0,
                "Cuenta" => $user->cuenta_versatec
            ];

            $data = json_encode($data);
            $response = $this->curl('VtcObtenerMovimientosCuenta', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }


            $this->pdf->footerText = "";
            $font = 'Arial';
            $this->pdf->font = $font;
            $this->pdf->SetAutoPageBreak(true);
            $this->pdf->AddPage('l');

            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->ln();

            $this->pdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->SetFont($font, 'B', 18);
            $this->pdf->Cell(0, 10, utf8_decode("Estado de Cuneta del cliente: "), 0, 0, "C");
            $this->pdf->Ln(16);

            if (count($response['Model']) == 0) {
                $this->pdf->Cell(0, 10, utf8_decode("No hay Movimientos en este mes"), 0, 0, "C");

            } else {

                $this->pdf->SetFont($font, 'B', 8);
                $this->pdf->SetFillColor(8, 54, 103);

                $this->pdf->SetTextColor(255, 255, 255);

                $this->pdf->Cell(25, 8, utf8_decode('Fecha.'), 1, 0, 'C', 1);
                $this->pdf->Cell(35, 8, utf8_decode('Tarjeta'), 1, 0, 'C', 1);
                $this->pdf->Cell(30, 8, utf8_decode('Cliente'), 1, 0, 'C', 1);
                $this->pdf->Cell(25, 8, utf8_decode('Monto'), 1, 0, 'C', 1);
                $this->pdf->Cell(55, 8, utf8_decode('Descripcion'), 1, 0, 'C', 1);
                $this->pdf->Cell(40, 8, utf8_decode('Concepto'), 1, 0, 'C', 1);
                $this->pdf->Cell(0, 8, utf8_decode('Tipo de Comercio'), 1, 0, 'C', 1);
                $this->pdf->Ln();
                $this->pdf->SetTextColor(0, 0, 0);
                $this->pdf->SetFont($font, '', 6);

                foreach ($response['Model'] as $r) {

                    $this->pdf->Cell(25, 8, utf8_decode($r['Fecha_trx']), 1, 0, 'C');
                    $this->pdf->Cell(35, 8, utf8_decode(strtoupper($r['Plastico'])), 1, 0, 'C');
                    $this->pdf->Cell(30, 8, utf8_decode(strtoupper($r['Cliente'])), 1, 0, 'C');
                    if ($r['codtra_Descripcion'] == "CREDITOS                      ") {
                        $this->pdf->Cell(25, 8, '+' . utf8_decode(strtoupper($r['MtoTra'])), 1, 0, 'C');

                    } else {
                        $this->pdf->Cell(25, 8, '-' . utf8_decode(strtoupper($r['MtoTra'])), 1, 0, 'C');
                    }
                    $this->pdf->Cell(55, 8, utf8_decode(strtoupper($r['Descripcion'])), 1, 0, 'C');
                    $this->pdf->Cell(40, 8, utf8_decode(strtoupper($r['Concepto'])), 1, 0, 'C');
                    $this->pdf->Cell(0, 8, utf8_decode(strtoupper($r['TipoComercio'])), 1, 0, 'C');
                    $this->pdf->Ln();
                }
            }

            $this->pdf->Output('I', 'Reporte_de_Movimientos', true);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json($e->getMessage());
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
                $usersEbanking = Persona::where('nombrelegal', 'like', '%' . strtoupper($request->text) . '%')->where('CTIPOPERSONA', 'NAT')->where('FHASTA', Utils::FNCFHASTA())->limit(499)->get();
            }

            return response()->json(["ok" => true, 'users' => $usersEbanking]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function searchInfoEbanking($codId)
    {
        try {
            $u = Persona::where('CPERSONA', $codId)->where('CTIPOPERSONA', 'NAT')->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No está permitida la solicitud de tarjetas para usuarios jurídicos.');
            }

            $direccion = PersonaDirecciones::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->whereIn('CTIPODIRECCION', ['HA', 'DO', 'OF', 'MA'])->first();
            $correo = PersonaDirecciones::where('CPERSONA', $codId)->where('CTIPODIRECCION', 'CE')->where('FHASTA', Utils::FNCFHASTA())->first();
            $cuentas1 = Cuentas::where('CPERSONA_CLIENTE', $codId)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereNotIn('cproducto', ['121', '122', '123', '124', '401', '400'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $cuentas2 = Cuentas::where('CPERSONA_CLIENTE', $codId)
                ->where('cmoneda', 'USD')
                ->whereIn('cestatuscuenta', ['002'])
                ->whereIn('cproducto', ['401', '400'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $tlf = tbl_cb_telefonos::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->first();
            $info = [
                'persona' => $u,
                'correo' => $correo ?? '',
                'direccion' => $direccion ?? '',
                'cuentas1' => $cuentas1,
                'cuentas2' => $cuentas2,
                'telefono' => $tlf ?? '',
                'codigo' => $codId
            ];
            return response()->json(["ok" => true, 'information' => $info]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    public function traslado_view()
    {
        try {

            $title = 'Traslados de fondos entre cuentas Versatec';
            $users = tdc_user_tarjeta::where('activar', 1)->where('estatus', 5)->get();
            return view('mods.soltdc.traslado_view', compact('title', 'users'));

        } catch (\Exception $e) {
            $this->log('traslado de fondos view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function traslado(Request $request)
    {
        try {

            $userori = tdc_user_tarjeta::find($request->clienteori);
            $userdes = tdc_user_tarjeta::find($request->clientedes);
            $monto = str_replace(',', '', $request->monto);
            $monto = (double)$monto;

            $traspaso = new tdc_user_traspaso();
            $traspaso->cuenta_origen_decrypt = $userori->cuenta_versatec;
            $traspaso->cuenta_destino_decrypt = $userdes->cuenta_versatec;
            $traspaso->monto = $monto;
            $traspaso->descripcion = "Traslado Disponible";
            $traspaso->username = $userori->username;
            $traspaso->estatus = 'En proceso';
            $traspaso->save();

            $data = [
                "CuentaOrigen" => $userori->cuenta_versatec,
                "CuentaDestino" => $userdes->cuenta_versatec,
                "Monto" => $monto,
                "Descripcion" => "Traslado Disponible",
                "UserName" => $userori->username,
                "IdReferencia" => $traspaso->id
            ];


            $data = json_encode($data);
            $response = $this->curl('VtcAddTrasladoDisponible', 'POST', $data);
            $response = json_decode($response, true);


            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                $traspaso->estatus = 'Rechazada';
                $traspaso->respuesta_servicio = $response['InfoTran']['ReturnMessage'];
                $traspaso->save();
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }

            $traspaso->estatus = 'Procesada';
            $traspaso->respuesta_servicio = $response['InfoTran']['ReturnMessage'] . ' ' . $response['InfoTran']['ErrorCode'];
            $traspaso->save();

            try {
                $this->auditoria('Traslado de fondos', 'Se Cambio el estatus: ' . $userori->nombre_usuario, $userori->cod_compass, $userori->id, 'Respuesta del servicio' . $response['InfoTran']['ReturnMessage'] . ' ' . $response['InfoTran']['ErrorCode']);
            } catch (\Exception $e) {
                $this->log('Traslado de fondos', 'desc: ' . $e->getMessage());
            }
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            $this->log('traslado de fondos', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function bloqueo_view()
    {
        try {

            $title = 'Bloqueo de Usuarios';
            $users = tdc_user_tarjeta::where('activar', 1)->get();
            return view('mods.soltdc.bloqueo_view', compact('title', 'users'));

        } catch (\Exception $e) {
            $this->log('Bloqueo view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function bloqueo(Request $request)
    {
        try {
            $user = tdc_user_tarjeta::find($request->cliente);

            if ($request->bloqueo == '1') {
                if ($user->bloqueo_tarjeta == 0) {
                    throw new \Exception("La tarjeta se encuentra desbloqueada");
                }
                $data = [
                    "Gestion" => 3,
                    "Tarjeta" => $user->numero_tarjeta,
                    "Cuenta" => $user->cuenta_versatec,
                    "Descripcion" => "DesBloqueoTarjeta",
                    "UserName" => $user->username,
                ];
                $user->estatus = 5;
                $user->gestion = 0;
                $user->bloqueo_tarjeta = 0;
                $mensaje = 'Tarjeta desbloqueada Correctamente';
            } else {
                if ($user->bloqueo_tarjeta == 1) {
                    throw new \Exception("La tarjeta se encuentra bloqueada");
                }
                $data = [
                    "Gestion" => 2,
                    "Tarjeta" => $user->numero_tarjeta,
                    "Cuenta" => $user->cuenta_versatec,
                    "Descripcion" => "BloqueoTarjeta",
                    "UserName" => $user->username,
                ];
                $user->estatus = 4;
                $user->bloqueo_tarjeta = 1;
                $mensaje = 'Tarjeta Bloqueada Correctamente';

            }


            $data = json_encode($data);
            $response = $this->curl('VtcAddGestionesBloDesb', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }
            try {
                $this->auditoria('Bloqueo / Desbloqueo de Tarjeta', 'Se elimino el usuario: ' . $user->nombre_usuario, $user->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Bloqueo / Desbloqueo de Tarjeta', 'desc: ' . $e->getMessage());
            }

            $user->save();
            return response()->json(['ok' => true, 'message' => $mensaje]);


        } catch (\Exception $e) {
            $this->log('Bloque / Desbloqueo de usuario', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }


    public function gestion_view()
    {
        try {

            $title = 'Gestion de Tarjetas';
            $users = tdc_user_tarjeta::where('activar', 1)->get();
            return view('mods.soltdc.gestion_view', compact('title', 'users'));

        } catch (\Exception $e) {
            $this->log('traslado de fondos view', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function gestion(Request $request)
    {
        try {
            $user = tdc_user_tarjeta::find($request->cliente);

            switch ($request->bloqueo) {
                case'1':
                    $user->msj_reposicion = 'Reposicion Deterioro';
                    $data = [
                        "Gestion" => 4,
                        "Tarjeta" => $user->numero_tarjeta,
                        "Cuenta" => $user->cuenta_versatec,
                        "Descripcion" => "ReposicionDeterioro",
                        "UserName" => $user->username,
                    ];
                    $mensaje = 'Ejecutado Reposicion Deterioro: ' . $user->tarjeta_decrypt;
                    break;
                case'2':
                    $user->msj_reposicion = 'Reposicion Robo';
                    $data = [
                        "Gestion" => 5,
                        "Tarjeta" => $user->numero_tarjeta,
                        "Cuenta" => $user->cuenta_versatec,
                        "Descripcion" => "ReposicionRobo",
                        "UserName" => $user->username,
                    ];
                    $mensaje = 'Ejecutado Reposicion Robo: ' . $user->tarjeta_decrypt;
                    break;
                case'5':
                    $user->msj_reposicion = 'Reposicion Perdida';
                    $data = [
                        "Gestion" => 20,
                        "Tarjeta" => $user->numero_tarjeta,
                        "Cuenta" => $user->cuenta_versatec,
                        "Descripcion" => "ReposicionPerdida",
                        "UserName" => $user->username,
                    ];
                    $mensaje = 'Ejecutado Reposicion Perdida: ' . $user->tarjeta_decrypt;
                    break;
            }
            $user->estatus = 4;
            $user->gestion = 1;
            $user->bloqueo_tarjeta = 1;
            $user->save();

            $comision = tdc_comision::where('codigo', '1474')->first();
            $descripcion = $comision->description;
            try {
                $amount = $comision->monto;

                $response = \App\Extentions\UCIRest::nota_debito($user->cuenta_compass_debito, $descripcion, $amount, $comision->codigo, $comision->concepto, $comision->rubro);
                if ($response['ok'] == false) {
                    throw new \Exception($response['error']);
                }

            } catch (\Exception $e) {
                $this->log('Error al generar el pago de la reposicion', 'desc: ' . $e->getMessage());
                return response()->json(['ok' => false, 'message' => $e->getMessage()]);
            }

            $data = json_encode($data);
            $response = $this->curl('VtcAddGestionesBloDesb', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }

            try {
                $this->auditoria('Gestion Tarjeta', $mensaje . $user->nombre_usuario, $user->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Gestion Tarjeta', 'desc: ' . $e->getMessage());
            }

            return response()->json(['ok' => true, 'message' => $mensaje]);


        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Bloque / Desbloqueo de usuario', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    /// COMISIONES TDC
    public function comision_view()
    {
        try {
            $title = 'Tesoreria TDC (comisiones)';
            return view('mods.soltdc.comision', compact('title'));
        } catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function comision_record()
    {
        try {
            $model = tdc_comision::select(DB::raw('*'));
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function comision_select(Request $request)
    {
        try {
            $comi = tdc_comision::where('select', 1)->first();
            $comi->select = 0;
            $comi->save();

            $select = tdc_comision::find($request->id);
            $select->select = 1;
            $select->save();

            try {
                $this->auditoria('Cambio de comision comision', 'Se cambio la comision con id: ' . $select->id, null, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Cambio comision', 'desc: ' . $e->getMessage());
            }

            return response()->json(["ok" => true]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Comision select', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function new_comision()
    {
        try {
            $title = 'Nueva comsion';
            return view('mods.soltdc.addComision', compact('title'));
        } catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function editar_comision($id)
    {
        try {
            $title = 'Editar comsion';
            $edit = 'edit';
            $comision = tdc_comision::find($id);
            return view('mods.soltdc.addComision', compact('title', 'comision', 'edit'));
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function comision(Request $request)
    {
        try {

            if ($request->edit == 'edit') {
                $comi = tdc_comision::find($request->id);
            } else {
                $comi = new tdc_comision();
            }

            if ($request->monto) {
                $comi->monto = $request->monto;
                $comi->porcentaje = null;
            } else {
                $comi->porcentaje = $request->porcentaje;
                $comi->monto = null;
            }
            $comi->description = $request->description;
            $comi->select = $request->select;
            $comi->save();


            try {
                $this->auditoria('Creacion comision', 'Creacion de nueva comision con id:  ' . $comi->id, null, null);
            } catch (\Exception $e) {
                $this->log('Auditoria Creacion comision', 'desc: ' . $e->getMessage());
            }

            return response()->json(["ok" => true]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Comision guardar', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    public function cambio_pin_view()
    {

        $title = 'Cambio de Pin de Tarjeta';
        $users = tdc_user_tarjeta::where('activar', 1)->get();
        return view('mods.soltdc.formCambioPin', compact('title', 'users'));
    }

    public function cambio_pin(Request $request)
    {
        try {
            $user = tdc_user_tarjeta::find($request->cliente);
            $nuevo_pin = $this->encryptStringToBytesAes($request->pin);

            $data = [
                "Gestion" => 20,
                "Tarjeta" => $user->numero_tarjeta,
                "Cuenta" => $user->cuenta_versatec,
                "NuevoPin" => $nuevo_pin,
                "Descripcion" => "Cambio de PIN",
                "UserName" => $user->username,
            ];
            $response = $this->curl('VtcUpdPinTh', 'POST', $data);
            $response = json_decode($response, true);

            if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
            }

            $user->clave = $nuevo_pin;
            $user->save();

            try {
                $this->auditoria('Cambio de pin', 'Se Cambio el Pin del usuario : ' . $user->nombre_usuario, $user->cod_compass, $user->id, null);
            } catch (\Exception $e) {
                $this->log('Cambio de pin', 'desc: ' . $e->getMessage());
            }

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Guardado de Cambio de pin', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    public function ver_solicitud($id)
    {
        try {

            $user = tdc_user_tarjeta::find($id);
            $solicitud = tdc_solicitud::where('codigo_compass', $user->cod_compass)->whereNull('deleted_at')->first();
            $pais = tdc_paises::where('cod_pais', $solicitud->nacionalidad)->first();

            $this->pdf->footerText = "";
            $font = 'Arial';
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->AddPage('', 'letter');


            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->ln();

            $this->pdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->setY(10);
            $this->pdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $this->pdf->setY(30);

            $this->pdf->SetFont($font, 'B', 18);
            $this->pdf->Cell(0, 10, utf8_decode("Detalle de Solicitud"), 0, 0, "C");
            $this->pdf->Ln(16);


            $this->pdf->SetTextColor(0, 0, 0);
            $this->pdf->SetFont($font, '', 10);

            $this->pdf->Cell(45, 8, utf8_decode('Nombre del Cliente: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($user->nombre_usuario)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Nombre de usuario: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->username)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Número de identificación: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode($solicitud->noIdentificacion), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Correo: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->correo)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Nacionalidad: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($pais->pais)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Fecha de nacimiento: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->fecha_nacimiento)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Sexo: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->sexo)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Teléfono: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->telefono)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Dirección: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($solicitud->direccion)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Fecha de solicitud: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($user->created_at)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Numero de Tarjeta: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode($user->tarjeta_decrypt), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Cuenta Debito: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($user->cuenta_compass_debito)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Cuenta Credito: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode($user->cuenta_compass_credito), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Limite: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(number_format($user->limite, 2)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Saldo Disponible: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(number_format($user->saldo_disponible, 2)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Saldo consumido: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(number_format($user->saldo_consumido, 2)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Saldo saldo core: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(number_format($user->saldo_core, 2)), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Estatus: '), 0, 0, 'L', 0);
            switch ($user->estatus) {
                case 0:
                case '0':
                    $this->pdf->Cell(0, 8, utf8_decode('Pendiente por Enviar'), 0, 0, 'L', 0);
                    break;
                case 1:
                case '1':
                    $this->pdf->Cell(0, 8, utf8_decode('Pendiente por Recibir'), 0, 0, 'L', 0);
                    break;
                case 2:
                case '2':
                    $this->pdf->Cell(0, 8, utf8_decode('Tarjeta Recibida'), 0, 0, 'L', 0);
                    break;
                case 3:
                case '3':
                    $this->pdf->Cell(0, 8, utf8_decode('Pendiente por activacion'), 0, 0, 'L', 0);
                    break;
                case 4:
                case '4':
                    $this->pdf->Cell(0, 8, utf8_decode('Bloqueado'), 0, 0, 'L', 0);
                    break;
                case 5:
                case '5':
                    $this->pdf->Cell(0, 8, utf8_decode('Activo'), 0, 0, 'L', 0);
                    break;
                case 6:
                case '6':
                    $this->pdf->Cell(0, 8, utf8_decode('Cancelado'), 0, 0, 'L', 0);
                    break;
                case 7:
                case '7':
                    $this->pdf->Cell(0, 8, utf8_decode('Entregado al cliente'), 0, 0, 'L', 0);
                    break;
            }
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Mensaje de Emision: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode('TRANSACCION REALIZADA CORRECTAMENTE'), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Cell(45, 8, utf8_decode('Mensaje de Reposicion: '), 0, 0, 'L', 0);
            $this->pdf->Cell(0, 8, utf8_decode(strtoupper($user->msj_reposicion ?? ' ')), 0, 0, 'L', 0);
            $this->pdf->Ln();

            $this->pdf->Ln();
            $this->pdf->Output('I', 'Ver_solicitud', true);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Guardado de Cambio de pin', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }

    public function verificar($documento)
    {
        try {
            $u = Persona::where('CPERSONA', $documento)->where('CTIPOPERSONA', 'NAT')->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No está permitida la solicitud de tarjetas para usuarios jurídicos.');
            }
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => env('APIURL_OFAC'),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => array('nombre' => $u->nombrelegal),
                CURLOPT_HTTPHEADER => array(
                    'apikey:' . env('APIKEY_OFAC')
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            $data = json_decode($response, true);

            if ($data['ok'] == true) {
                return response()->json(["ok" => true, 'sancionado' => true]);
            } else {
                return response()->json(["ok" => true, 'sancionado' => false]);
            }

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Guardado de Cambio de pin', 'desc: ' . $e->getMessage());
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    /*
     *
     * PROCESO DE ENCRIPTACION DE VERSATEC AES 256
     *
     * */
    public function encryptStringToBytesAes($plainText)
    {
        try {
            if (empty($plainText)) {
                throw ValidationException::withMessages(['plainText' => 'The plainText field is required.']);
            }

            if (empty($this->responseKey) || empty($this->responseIv)) {
                throw ValidationException::withMessages(['responseKey' => 'The responseKey is required.', 'responseIv' => 'The responseIv is required.']);
            }

            $key = $this->resizeKey($this->responseKey);
            $iv = $this->resizeIv($this->responseIv);

            $encryptionResult = openssl_encrypt($plainText, "aes-128-cbc", $key, 0, $iv);

            if ($encryptionResult === false) {
                throw new RuntimeException("Error during encryption");
            }

            return $encryptionResult;
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Fallo de Encriptacion Versatec', 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile());
        }
    }

    function string_to_bytes($string)
    {
        $bytes = array();
        for ($i = 0; $i < strlen($string); $i++) {
            $bytes[] = ord($string[$i]);
        }
        return $bytes;
    }

    public function decryptStringFromBytesAes($text)
    {
        try {
            if (empty($text)) {
                throw new \InvalidArgumentException("cipherText is empty");
            }

            if (empty($this->responseKey) || empty($this->responseIv)) {
                throw new \InvalidArgumentException("key or IV is empty");
            }

            $key = $this->resizeKey($this->responseKey);
            $iv = $this->resizeIv($this->responseIv);


            $cipherText = base64_decode($text);
            $decrypted = openssl_decrypt($cipherText, 'aes-128-cbc', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);

            $lastByte = ord($decrypted[strlen($decrypted) - 1]);
            $decrypted = substr($decrypted, 0, -$lastByte);

            if ($decrypted === false) {
                throw new RuntimeException("Error during decryption");
            }

            return $decrypted;
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Fallo de Desencriptacion Versatec', 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile());

        }
    }

    private function resizeKey($key)
    {
        try {
            $keyLength = strlen($key);

            if ($keyLength > 0 && $keyLength < 16) {
                $key = $this->resizeKeyToLength($key, 16);
            } elseif (($keyLength > 16 && $keyLength < 32) || $keyLength > 32) {
                $key = $this->resizeKeyToLength($key, 32);
            }

            return $key;

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Fallo de resizeKey Versatec', 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile());
        }

    }

    private function resizeKeyToLength($key, $desiredLength)
    {
        try {
            if (strlen($key) < $desiredLength) {
                // Agrega bytes nulos al final para alcanzar la longitud deseada
                $key = str_pad($key, $desiredLength, "\0");
            } elseif (strlen($key) > $desiredLength) {
                // Trunca la clave a la longitud deseada
                $key = substr($key, 0, $desiredLength);
            }

            return $key;
        } catch (\Exception $e) {
            $this->log('Fallo de resizeKeyToLength Versatec', 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile());
        }

    }

    private function resizeIv($iv)
    {
        try {
            if (strlen($iv) > 0 && strlen($iv) !== 16) {
                $length = strlen($iv);
                if ($length < 16) {
                    $iv = str_pad($iv, 16, "\0");
                } else {
                    $iv = substr($iv, 0, 16);
                }
            }
            return $iv;
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $this->log('Fallo de resizeKeyToLength Versatec', 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile());
        }
    }


    private function log($title = null, $description = null)
    {
        try {
            $user = Auth::user();
            $log = new tdc_log();
            $log->user_id = $user->id;
            $log->usuario = $user->nombre . ' ' . $user->apellido;
            $log->title = $title;
            $log->description = $description;
            $log->save();

        } catch (\Exception $e) {
        }
    }

    private function auditoria($action = null, $description = null, $client_id = null, $sol_id = null, $comentario = null)
    {
        try {
            $user = Auth::user();
            $log = new tdc_aud();
            $log->user_id = $user->id;
            $log->user_name = $user->nombre . ' ' . $user->apellido;
            $log->client_id = $client_id;
            $log->sol_id = $sol_id;
            $log->action = $action;
            $log->description = $description;
            $log->comentario = $comentario;
            $log->save();

        } catch (\Exception $e) {
        }
    }


    /*
     *
     * Funcion generica de curl
     *
     * */
    private function curl($url, $method, $body)
    {
        try {
            $token = tdc_token_session::first();

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => env('TDC_URL') . $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token->token

                ),
            ));

            $response = curl_exec($curl);

            if (curl_error($curl)) {
                throw new \Exception("Error en el curl: " . curl_error($curl));
            }
            curl_close($curl);

            return $response;

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $this->log('Error de curl ', 'desc: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


}
