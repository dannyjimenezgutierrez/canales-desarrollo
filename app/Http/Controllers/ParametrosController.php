<?php

namespace App\Http\Controllers;

use App\DTOs\AdmCartera;
use App\DTOs\CPersonaCliente;
use App\Extentions\Regex;
use App\Models\tb_parametros;
use App\Models\tbl_itt_pais;
use App\Models\tbl_itt_personas;
use Illuminate\Http\Request;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;
use App\Extentions\Utils;
use App\Models\adm_carteras;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ParametrosController extends BaseController
{
   public function index()
   {
       try {
           $user = Auth::user();
           $title="Parametros generales del sistema";
           $description="modulo de parametros generales del sistema";
           Utils::MakeLog('Parametros', 'Parametros', 'El usuario ingreso en el modulo de Parametros generales', $user->id);
           return view('mods.parametros.index', compact('title', 'description'));
       }catch (\Exception $e) {
           $user = Auth::user();
           Utils::MakeLog('Parametros', 'Error modulo', 'Error al ingresar al modulo de parametros:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);

           die('En estos momentos no puede ingresar al modulo.');
       }
   }
   

    public function records()
    {
        try {

            $model = tb_parametros::whereNotIn('codigo', ['trxmanual.gastosadministrativos.cliente'])
            ->get();
            return Datatables::of($model)->make();
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error records', 'Error al consultar el records :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function edicion_view($id)
    {
        try {
            $user = Auth::user();
            $titulo = 'Editar parametro';
            $param =tb_parametros::find($id);
            $route = route('parametros.editar');
            Utils::MakeLog('Parametros', 'Editar Parametro', 'El usuario ingreso en el modulo de edicion de parametro', $user->id);
            return view('mods.parametros.editar', compact('param', 'titulo', 'route'));
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al ingresar en la vista de edicion error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function edicion(Request $request)
    {
        try {
            $user = Auth::user();
            $param = tb_parametros::find($request->id);
            $param->valor =$request->valor;
            $param->save();
            Utils::MakeLog('Parametros', 'Editar Parametro', 'El usuario edito el parametro con id: '.$param->id, $user->id);
            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al ingresar en la vista de edicion error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }

    public function indexGastoAdministrativo()
    {
        try {
            $user = Auth::user();
            $title="Parámetros de gastos administrativos";
            $description="Modulo de parámetros de gastos administrativos";

            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            Utils::MakeLog('Parametros', 'Parametros', 'El usuario ingreso en el módulo de Parámetros de gastos adminsitrativos', $user->id);
            return view('mods.parametros.indexGastosAdministrativos', compact(
                'title', 'description', 'parametroConfig', 'countries'
                )
            );
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error modulo', 'Error al ingresar al modulo de Parámetros de gastos adminsitrativos:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);

            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function loadDataGastoAdministrativo()
    {
        try {
            
            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $countriesDB = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $countries = [];
            foreach ($countriesDB as $c) {
                $countries[] = [
                    'zpa_scodigo' => $c->zpa_scodigo,
                    'zpa_snombre' => $c->zpa_snombre
                ];
            }

            return response()->json([
                'ok' => true,
                'parametroConfig' => $parametroConfig,
                'countries' => $countries

            ]);
            
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error modulo', 'Error al ingresar al cargar data de Parámetros de gastos adminsitrativos:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg' => 'Error en la carga de datos.'], 500);
        }
    }

    public function edicionGastoAdministrativo_view()
    {
        try {
            $user = Auth::user();
            $titulo = 'Editar cliente de gasto administrativo';

            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $route = route('parametros-gastoadministrativo.editar');
            Utils::MakeLog('Parametros', $titulo, 'El usuario ingresó en el módulo de edición de cliente de gasto administrativo', $user->id);
            return view('mods.parametros.editarGastosAdministrativos', compact('titulo', 'route', 'parametroConfig', 'countries'));
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al ingresar en la vista de edicion de cliente de gasto administrativo error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function edicionGastoAdministrativo(Request $request)
    {
        try {
            $user = Auth::user();
            
            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $validator = Validator::make($request->all(), [
                'nombre' => [
                    'required',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:100'
                ],
                'pais' => [
                    'required',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país es inválido');
                        }
                    }
                ],
                'tipo' => [
                    'required',
                    'string',
                    'in:J,N',
                ]

            ],[
                'nombre.required' => 'El nombre es requerido',
                'nombre.string' => 'El nombre es inválido',
                'nombre.max' => 'El nombre es muy largo',
                'nombre.regex' => 'El nombre es inválido',
                'pais.required' => 'El país es requerido',
                'pais.string' => 'El país es inválido',
                'pais.max' => 'El país es muy largo',
                'pais.regex' => 'El país es inválido',
                'tipo.required' => 'El tipo es requerido',
                'tipo.string' => 'El tipo es inválido',
                'tipo.in' => 'El tipo es inválido'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $valoresParametros = $parametroConfig->valor;
            $valoresParametros->per_personas->per_sncorto = $request->nombre;
            $valoresParametros->per_personas->per_spais = $request->pais;
            $valoresParametros->per_personas->per_ctipo = $request->tipo;
            $parametroConfig->valor = $valoresParametros;
            $parametroConfig->save();

            $perPersona = tbl_itt_personas::where('per_icodigo', $parametroConfig->valor->per_personas->per_icodigo)->first();
            $perPersona->per_spais = $parametroConfig->valor->per_personas->per_spais;
            $perPersona->per_sncorto = $parametroConfig->valor->per_personas->per_sncorto;
            $perPersona->per_ctipo = $parametroConfig->valor->per_personas->per_ctipo;
            $perPersona->save();

            Utils::MakeLog('Parametros', 'Editar cliente de gasto administrativo', 'El usuario editó el cliente de gasto administrativo.', $user->id);
            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al editar cliente de gasto administrativo. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }

    function creacionCuentaGastoAdministrativo_view()
    {
        try {
            $user = Auth::user();
            $titulo = 'Crear cuenta de gasto administrativo';
            $tipoOperacion = "new";

            $route = 'parametros-gastoadministrativo.crearcuenta';
            Utils::MakeLog('Parametros', $titulo, 'El usuario ingresó en el módulo de creación de cuenta de gasto administrativo', $user->id);

            return view('mods.parametros.formCuentaGastosAdministrativos', compact('titulo', 'route', 'tipoOperacion'));
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al ingresar en la vista de creación de cuenta de gasto administrativo error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    function edicionCuentaGastoAdministrativo_view($cuenta, $moneda)
    {
        try {
            $user = Auth::user();
            $titulo = 'Editar cuenta de gasto administrativo';
            $tipoOperacion = "edit";

            $route = "parametros-gastoadministrativo.editarcuenta";
            Utils::MakeLog('Parametros', $titulo, 'El usuario ingresó en el modulo de edición de cuenta de gasto administrativo', $user->id);
            return view('mods.parametros.formCuentaGastosAdministrativos', compact('titulo', 'route', 'cuenta', 'moneda', 'tipoOperacion'));
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edicion', 'Error al ingresar en la vista de edicion de cuenta de gasto administrativo error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function creacionCuentaGastoAdministrativo(Request $request)
    {
        try {
            $user = Auth::user();
            
            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $validator = Validator::make($request->all(), [
                'cuenta' => [
                    'required',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:50',
                    function ($attribute, $value, $fail) use ($request, $parametroConfig) {
                        foreach($parametroConfig->valor->CPERSONA_CLIENTE as $c){
                            if($c->moneda == $request->moneda && $c->ccuenta == $value){
                                $fail('La cuenta ya existe');
                            }
                        }
                    }
                ],
                'moneda' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        $monedas = DB::connection("oracle")->select('
                            SELECT 
                                TM.cmoneda,
                                TM.descripcion
                            FROM 
                                TMONEDAS TM 
                            WHERE 
                                FHASTA = FNCFHASTA()
                        ');
                        if($monedas){
                            foreach($monedas as $m){
                                if($m->cmoneda == $value){
                                    return;
                                }
                            }
                            $fail('La moneda es inválida');
                        }else{
                            $fail('No hay monedas en el Core');
                        }
                    }
                ]

            ],[
                'cuenta.required' => 'La cuenta es requerida',
                'cuenta.string' => 'La cuenta es inválida',
                'cuenta.max' => 'La cuenta es muy larga',
                'cuenta.regex' => 'La cuenta es inválida',
                'moneda.required' => 'La moneda es requerida',
                'moneda.string' => 'La moneda es inválida',
                'moneda.in' => 'La moneda es inválida'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $valoresParametros = $parametroConfig->valor;
            $nuevaCuenta = new CPersonaCliente([
                'moneda' => $request->moneda,
                'ccuenta' => $request->cuenta
            ]);
            $valoresParametros->CPERSONA_CLIENTE[] = $nuevaCuenta;
            $parametroConfig->valor = $valoresParametros;
            $parametroConfig->save();

            $carteraGastoAdministrativo = adm_carteras::where('car_icliente', $parametroConfig->valor->per_personas->per_icodigo)
                ->where('car_cb_cuenta', $request->cuenta)
                ->where('car_sdiv_base', $request->moneda)
                ->first();
            if(!$carteraGastoAdministrativo){
                $newCartera = new adm_carteras([
                    'car_icliente' => $parametroConfig->valor->per_personas->per_icodigo,
                    'car_cb_cuenta' => $request->cuenta,
                    'car_sdiv_base' => $request->moneda,
                    'car_stp_cartera' => 'CL02',
                    'car_igerente' => '1257'
                ]);
                $newCartera->save();

                $valoresParametros = $parametroConfig->valor;
                $nuevaCartera = new AdmCartera([
                    'car_inumero' => $newCartera->car_inumero,
                    'car_icliente' => $parametroConfig->valor->per_personas->per_icodigo,
                    'car_cb_cuenta' => $request->cuenta,
                    'car_sdiv_base' => $request->moneda,
                    'car_stp_cartera' => 'CL02',
                    'car_igerente' => '1257'
                ]);
                $valoresParametros->adm_carteras[] = $nuevaCartera;
                $parametroConfig->valor = $valoresParametros;
                $parametroConfig->save();
            }
             
            Utils::MakeLog('Parametros', 'Crear cuenta de gasto administrativo', 
                "El usuario creó cuenta de gasto administrativo. Cuenta:{$request->cuenta}, Moneda:{$request->moneda}.", $user->id
            );
            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error creación cuenta de gasto administrativo', 'Error al crear cuenta de gasto administrativo. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }

    public function edicionCuentaGastoAdministrativo(Request $request, $currentCuenta, $currentMoneda)
    {
        try {
            $user = Auth::user();
            
            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $validator = Validator::make($request->all(), [
                'cuenta' => [
                    'required',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS
                ],
                'moneda' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        $monedas = DB::connection("oracle")->select('
                            SELECT 
                                TM.cmoneda,
                                TM.descripcion
                            FROM 
                                TMONEDAS TM 
                            WHERE 
                                FHASTA = FNCFHASTA()
                        ');
                        if($monedas){
                            foreach($monedas as $m){
                                if($m->cmoneda == $value){
                                    return;
                                }
                            }
                            $fail('La moneda es inválida');
                        }else{
                            $fail('No hay monedas en el Core');
                        }
                    }
                ]

            ],[
                'cuenta.required' => 'La cuenta es requerida',
                'cuenta.string' => 'La cuenta es inválida',
                'cuenta.max' => 'La cuenta es muy larga',
                'cuenta.regex' => 'La cuenta es inválida',
                'moneda.required' => 'La moneda es requerida',
                'moneda.string' => 'La moneda es inválida',
                'moneda.in' => 'La moneda es inválida'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $valoresParametros = $parametroConfig->valor;
            foreach($valoresParametros->CPERSONA_CLIENTE as $c){
                if($c->moneda == $currentMoneda && $c->ccuenta == $currentCuenta){
                    $c->ccuenta = $request->cuenta;
                    $c->moneda = $request->moneda;
                }
            }
            $parametroConfig->valor = $valoresParametros;
            $parametroConfig->save();

            $currentCarteraGastoAdministrativo = adm_carteras::where('car_icliente', $parametroConfig->valor->per_personas->per_icodigo)
                ->where('car_cb_cuenta', $currentCuenta)
                ->where('car_sdiv_base', $currentMoneda)
                ->first();
            if(!$currentCarteraGastoAdministrativo){

                // CREAR SI NO EXISTE

                $newCartera = new adm_carteras([
                    'car_icliente' => $parametroConfig->valor->per_personas->per_icodigo,
                    'car_cb_cuenta' => $request->cuenta,
                    'car_sdiv_base' => $request->moneda,
                    'car_stp_cartera' => 'CL02',
                    'car_igerente' => '1257'
                ]);
                $newCartera->save();

                $valoresParametros = $parametroConfig->valor;
                $nuevaCartera = new AdmCartera([
                    'car_inumero' => $newCartera->car_inumero,
                    'car_icliente' => $parametroConfig->valor->per_personas->per_icodigo,
                    'car_cb_cuenta' => $request->cuenta,
                    'car_sdiv_base' => $request->moneda,
                    'car_stp_cartera' => 'CL02',
                    'car_igerente' => '1257'
                ]);
                $valoresParametros->adm_carteras[] = $nuevaCartera;
                $parametroConfig->valor = $valoresParametros;
                $parametroConfig->save();

            } else {

                // EDITAR EXISTENTE

                $currentCarteraGastoAdministrativo->car_cb_cuenta = $request->cuenta;
                $currentCarteraGastoAdministrativo->car_sdiv_base = $request->moneda;
                $currentCarteraGastoAdministrativo->save();

                $valoresParametros = $parametroConfig->valor;
                foreach($valoresParametros->adm_carteras as $c){
                    if($c->car_inumero == $currentCarteraGastoAdministrativo->car_inumero){
                        $c->car_cb_cuenta = $request->cuenta;
                        $c->car_sdiv_base = $request->moneda;
                        break;
                    }
                }
                $parametroConfig->valor = $valoresParametros;
                $parametroConfig->save();

            }
             
            Utils::MakeLog('Parametros', 'Editar cuenta de gasto administrativo', 
                "El usuario editó cuenta de gasto administrativo. Cuenta:{$request->cuenta}, Moneda:{$request->moneda}.", $user->id
            );
            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error edición cuenta de gasto administrativo', 'Error al editar cuenta de gasto administrativo. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }

    public function eliminarCuentaGastoAdministrativo(Request $request, $currentCuenta, $currentMoneda){
        try{

            $user = Auth::user();
            
            $parametroConfig = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $currentCarteraGastoAdministrativo = adm_carteras::where('car_icliente', $parametroConfig->valor->per_personas->per_icodigo)
                ->where('car_cb_cuenta', $currentCuenta)
                ->where('car_sdiv_base', $currentMoneda)
                ->first();
            if(!$currentCarteraGastoAdministrativo){
                return response()->json(['ok' => false, 'msg' => 'No existe la cuenta de gasto administrativo']);
            }

            $currentCarteraGastoAdministrativo->delete();

            $valoresParametros = $parametroConfig->valor;
            foreach($valoresParametros->CPERSONA_CLIENTE as $k => $c){
                if($c->moneda == $currentMoneda && $c->ccuenta == $currentCuenta){
                    unset($valoresParametros->CPERSONA_CLIENTE[$k]);
                    break;
                }
            }
            $parametroConfig->valor = $valoresParametros;
            $parametroConfig->save();

            $valoresParametros = $parametroConfig->valor;
            foreach($valoresParametros->adm_carteras as $k => $c){
                if($c->car_inumero == $currentCarteraGastoAdministrativo->car_inumero){
                    unset($valoresParametros->adm_carteras[$k]);
                    break;
                }
            }
            $parametroConfig->valor = $valoresParametros;
            $parametroConfig->save();
                
            Utils::MakeLog('Parametros', 'Eliminar cuenta de gasto administrativo', 
                "El usuario eliminó cuenta de gasto administrativo. Cuenta:{$currentCuenta}, Moneda:{$currentMoneda}.", $user->id
            );
            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('Parametros', 'Error eliminación de cuenta de gasto administrativo', 'Error al eliminar cuenta de gasto administrativo. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'msg'=>$e->getMessage()]);
        }
    }

}
