<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Utils;
use App\Models\HistorialParametroTransaccional;
use App\Models\ParametroTransaccional;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class ParametrosTransaccionalesController extends Controller
{

    public $description;

    public $privileges = [];

    public $modulo = "ParametrosTransaccionales";

    public $tiposCliente = [
        'Natural' => Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL,
        'Jurídico' => Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO
    ];

    public $tiposTransaccion = [
        'Outgoing' => Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING,
        'Incoming' => Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING
    ];

    public $monedas = [
        'USD' => 'USD',
        'EUR' => 'EUR',
        'GBP' => 'GBP'
    ];

    function __construct()
    {
        $this->privileges['edit'] = true;
    }
    public function index(){
        try{

            $title = 'Gestión de Parametros Transaccionales';
            $description = $this->description;
            $privileges = $this->privileges;
            $user = Auth::user();

            Utils::MakeLog($this->modulo, 'Ingreso al módulo de Parámetros transaccionales', 
                'Ingreso al modulo de Parámetros Transaccionales', $user->id);

            return view(
                'mods.parametros_transaccionales.index',
                compact(
                    'title',
                    'description',
                    'privileges',
                    'user'
                )
            );

        } catch (\Exception $e){
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error ingreso al modulo de Parámetros transaccionales',
                "Error al ingresar al modulo de {$this->modulo}: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function get_records(Request $request){
        try{
            $model = ParametroTransaccional::all();
            return DataTables::of($model)
                ->addIndexColumn()
                ->make(true);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo, 'Error records de Parámetros transaccionales',
                'Error en el records de Parámetros transaccionales:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function create(Request $request){
        try{
            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de crear parámetro transaccional',
                "Ingreso a la vista de creación de parámetro transaccional",
                Auth::user()->id
            );
            return view('mods.parametros_transaccionales.formParametroTransaccional')
                ->with([
                    'oper' => 'add',
                    'item' => null,
                    'title' => 'Crear Parámetro Transaccional',
                    'route' => route('paramTransaccionales.store'),
                    'tiposCliente' => $this->tiposCliente,
                    'tiposTransaccion' => $this->tiposTransaccion,
                    'monedas' => $this->monedas
                ]);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error en ingreso a la vista parámetro transaccional',
                "Error al crear parámetro: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function store(Request $request){
        $user = Auth::user();
        try{

            Validator::extend('monto_valid', function ($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^\d+(\.\d{1,2})?$/', $valueSinComas);
            }, "Monto máximo inválido. Debe ser un número con hasta dos decimales.");
            Validator::extend('monto_maxlength', function ($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^-?\d{1,16}(\.\d+)?$/', $valueSinComas);
            }, "Monto máximo inválido. sobrepasa los 16 números enteros posibles.");

            $rules = [
                'tipo_cliente' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach($this->tiposCliente as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Tipo de cliente seleccionado no es válido');
                        }
                    },
                    function ($attribute, $value, $fail) use ($request) {
                        $parametroExistente = ParametroTransaccional::where('tipo_cliente', $request->tipo_cliente)
                            ->where('tipo_transaccion', $request->tipo_transaccion)
                            ->where('moneda', $request->moneda)
                            ->first();
                        if ($parametroExistente!=null) {
                            $fail('Ya existe un parámetro transaccional con el mismo tipo de cliente, tipo de transacción y moneda.');
                        }
                    }
                ],
                'tipo_transaccion' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach($this->tiposTransaccion as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Tipo de transacción seleccionado no es válido');
                        }
                    },
                ],
                'monto_maximo' => ['required', 'min:0', 'monto_valid', 'monto_maxlength'],
                'moneda' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach($this->monedas as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Moneda seleccionada no es válida');
                        }
                    },
                ]
            ];
            $messages = [
                'tipo_cliente.required' => 'Tipo de cliente es obligatorio',
                'tipo_transaccion.required' => 'Tipo de transacción es obligatorio',
                'monto_maximo.required' => 'Monto máximo es obligatorio',
                'monto_maximo.min' => 'Monto máximo debe ser mayor o igual a 0',
                'moneda.required' => 'Moneda es obligatoria'
            ];
            $validator = Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 400);
            }

            $parametro = new ParametroTransaccional();
            $parametro->tipo_cliente = $request->tipo_cliente;
            $parametro->tipo_transaccion = $request->tipo_transaccion;
            $parametro->monto_maximo = str_replace(',','',$request->monto_maximo);
            $parametro->moneda = $request->moneda;
            $parametro->created_by = $user->id;
            $parametro->save();

            // Auditoria
            $historial = new HistorialParametroTransaccional();
            $historial->parametro_transaccional_id = $parametro->id;
            $historial->user_id = $user->id;
            $historial->operacion = Constants::PARAMETRO_TRANSACCIONAL_OPERACION_CREACION;
            $jsonData = json_encode($parametro->toArray());
            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
            $historial->save();

            Utils::MakeLog(
                $this->modulo, 'Creación de parámetro transaccional',
                "El usuario creó el parámetro transaccional ID:{$parametro->id}",
                $user->id
            );

            return response()->json([
                'message' => 'Registro almacenado', 'result' => true
            ], 200);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al guardar creación de parámetro transaccional',
                "Error en la creación de parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function edit($id){
        try{
            $item = ParametroTransaccional::find($id);
            if(is_null($item)){
                return "No existe el parámetro transaccional";
            }
            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de editar parámetro transaccional',
                "Ingreso a la vista de edición del parámetro transaccional ID:{$id}",
                Auth::user()->id
            );
            return view('mods.parametros_transaccionales.formParametroTransaccional')
                ->with([
                    'oper' => 'edit',
                    'item' => $item,
                    'title' => 'Editar Parámetro Transaccional',
                    'route' => route('paramTransaccionales.update', ['id' => $id]),
                    'tiposCliente' => $this->tiposCliente,
                    'tiposTransaccion' => $this->tiposTransaccion,
                    'monedas' => $this->monedas
                ]);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de editar parámetro transaccional',
                "Error en carga de vista para editar parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }
            
    public function update(Request $request, $id){
        $user = Auth::user();
        try{

            Validator::extend('monto_valid', function ($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^\d+(\.\d{1,2})?$/', $valueSinComas);
            }, "Monto máximo inválido. Debe ser un número con hasta dos decimales.");
            Validator::extend('monto_maxlength', function ($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^-?\d{1,16}(\.\d+)?$/', $valueSinComas);
            }, "Monto máximo inválido. sobrepasa los 16 números enteros posibles.");


            $rules = [
                'tipo_cliente' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request, $id) {
                        $found = false;
                        foreach($this->tiposCliente as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Tipo de cliente seleccionado no es válido');
                        }
                    },
                    function ($attribute, $value, $fail) use ($request, $id) {
                        $parametroExistente = ParametroTransaccional::where('tipo_cliente', $request->tipo_cliente)
                            ->where('tipo_transaccion', $request->tipo_transaccion)
                            ->where('moneda', $request->moneda)
                            ->where('id', '!=', $id)
                            ->first();
                        if ($parametroExistente!=null) {
                            $fail('Ya existe un parámetro transaccional con el mismo tipo de cliente,
                                tipo de transacción y moneda.');
                        }
                    }
                ],
                'tipo_transaccion' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach($this->tiposTransaccion as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Tipo de transacción seleccionado no es válido');
                        }
                    },
                ],
                'monto_maximo' => ['required', 'min:0', 'monto_valid', 'monto_maxlength'],
                'moneda' => [
                    'required', 
                    function ($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach($this->monedas as $key => $val) {
                            if ($val == $value) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $fail('Moneda seleccionada no es válida');
                        }
                    },
                ]
            ];
            $messages = [
                'tipo_cliente.required' => 'Tipo de cliente es obligatorio',
                'tipo_transaccion.required' => 'Tipo de transacción es obligatorio',
                'monto_maximo.required' => 'Monto máximo es obligatorio',
                'monto_maximo.min' => 'Monto máximo debe ser mayor o igual a 0',
                'moneda.required' => 'Moneda es obligatoria'
            ];
            $validator = Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 400);
            }

            $parametro = ParametroTransaccional::find($id);
            if(is_null($parametro)){
                return response()->json("No existe el parámetro transaccional", 400);
            }

            $parametro->tipo_cliente = $request->tipo_cliente;
            $parametro->tipo_transaccion = $request->tipo_transaccion;
            $parametro->monto_maximo = str_replace(',','',$request->monto_maximo);
            $parametro->moneda = $request->moneda;
            $parametro->save();

            // Auditoria
            $historial = new HistorialParametroTransaccional();
            $historial->parametro_transaccional_id = $parametro->id;
            $historial->user_id = $user->id;
            $historial->operacion = Constants::PARAMETRO_TRANSACCIONAL_OPERACION_ACTUALIZACION;
            $jsonData = json_encode($parametro->toArray());
            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
            $historial->save();

            Utils::MakeLog(
                $this->modulo, 'Edición de parámetro transaccional',
                "El usuario editó el parámetro transaccional ID:{$parametro->id}",
                $user->id
            );
            return response()->json([
                'message' => 'Registro actualizado', 'result' => true
            ], 200);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al editar parámetro transaccional',
                "Error en la edición de parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function eliminar_view($id){
        try{
            $parametro = ParametroTransaccional::find($id);
            if(is_null($parametro)){
                return "No existe el parámetro transaccional";
            }
            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de eliminar parámetro transaccional',
                "Ingreso a la vista de eliminación del parámetro transaccional ID:{$id}",
                Auth::user()->id
            );
            $title = 'Eliminar Parámetro Transaccional';
            return view('mods.parametros_transaccionales.deleteParametroTransaccional', 
            compact('id', 'title', 'parametro')
            );
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de eliminar parámetro transaccional',
                "Error en carga de vista para eliminar parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function eliminar(Request $request){
        $user = Auth::user();
        try{
            $parametro = ParametroTransaccional::find($request->id);
            if(is_null($parametro)){
                return response()->json([
                        "ok" => false,
                        "message" =>"No existe el parámetro transaccional"
                    ], 400
                );
            }
            $parametro->delete();

            // Auditoria
            $historial = new HistorialParametroTransaccional();
            $historial->parametro_transaccional_id = $parametro->id;
            $historial->user_id = $user->id;
            $historial->operacion = Constants::PARAMETRO_TRANSACCIONAL_OPERACION_ELIMINACION;
            $jsonData = json_encode($parametro->toArray());
            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonData : null;
            $historial->save();

            Utils::MakeLog(
                $this->modulo, 'Eliminación de parámetro transaccional',
                "El usuario eliminó el parámetro transaccional ID:{$parametro->id}",
                $user->id
            );
            return response()->json([  
                'message' => 'Registro eliminado', 'ok' => true
            ], 200);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al eliminar parámetro transaccional',
                "Error en la eliminación de parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function auditoriaById(Request $request, $id)
    {
        try{
            
            $parametro = ParametroTransaccional::find($id);
            if(is_null($parametro)){
                return "No existe el parámetro transaccional";
            }

            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de historial de parámetro transaccional',
                "Ingreso a la vista de historial del parámetro transaccional ID:{$id}",
                Auth::user()->id
            );

            $historial = HistorialParametroTransaccional::where('parametro_transaccional_id', $id)
                ->orderBy('created_at', 'desc')
                ->get();

            foreach($historial as $h) {
                $user = User::find($h->user_id);
                $h->user_names = $user ? "{$user->nombre} {$user->apellido}" : '--';
            }

            $title = 'Auditoría de Parámetro Transaccional';

            return view('mods.parametros_transaccionales.historialParametroTransaccional', 
            compact('title', 'parametro', 'historial')
            );
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de historial de parámetro transaccional',
                "Error en carga de vista para historial de parámetro transaccional: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }
    
}
