<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\CuentaFideicomisoCliente;
use App\Models\HistorialCuentaFideicomisoCliente;
use App\Models\movimientos_fideicomiso;
use App\Models\NombreCuentaFideicomiso;
use App\Models\Persona;
use App\Models\exception_logs;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class CuentasFideicomisoController extends Controller
{

    public $description;

    public $privileges = [];

    public $tipo = [
        "corriente" => "corriente",
        "ahorros" => "ahorros"
    ];

    public $monedas = [
        'USD'=>'USD',
        'EUR'=>'EUR'
    ];

    public $estadoDeCuenta = [
        "activa" => "activa",
        "inactiva" => "inactiva",
        "bloqueada" => "bloqueada"
    ];

    public $prefijoNroCuenta = 8010;

    public $modulo = "CuentasFideicomiso";

    function __construct()
    {
        $this->privileges['edit'] = true;
    }
    public function index(){
        try{

            $title = 'Gestión de cuentas - Fideicomiso';
            $description = $this->description;
            $privileges = $this->privileges;
            $user = Auth::user();

            return view(
                'mods.cuentas_fideicomiso.index',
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
                $this->modulo, 'Error ingreso al modulo',
                "Error al ingresar al modulo de {$this->modulo}: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function get_records(Request $request)
    {
        try {

            $searchValue = $request->search['value'];

            // Buscar si el dato dado coincide con un registro de TPERSONAS en el ORACLE, traer los registros y elaborar una consulta con los códigos de coincidencia
            $codsCliDetected = [];
            if (!empty($searchValue)) {
                if($searchValue != '' && $searchValue != null){
                    $sqlLikeText = 'AND (LOWER(PER.CPERSONA) LIKE LOWER( ? ) OR LOWER(PER.NOMBRELEGAL) LIKE LOWER( ? ) OR LOWER(PER.IDENTIFICACION) LIKE LOWER( ? ))';
                    $bindings = ["%{$searchValue}%", "%{$searchValue}%", "%{$searchValue}%"];
                }else{
                    $sqlLikeText = '';
                    $bindings = [];
                }
                $results = DB::connection("oracle")->select('
                    SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion
                        FROM TPERSONA PER
                        INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                        AND CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\'
                        AND CU.CESTATUSCUENTA IN (\'002\', \'005\')
                        WHERE PER.FHASTA = FNCFHASTA()
                        '.$sqlLikeText.'
                ', $bindings);
                foreach($results as $r){
                    if(!empty($r->cpersona) && !is_null($r->cpersona)){
                        $codsCliDetected[] = $r->cpersona;
                    }
                }
            }

            // La búsqueda de las cuentas de fideicomiso
            $model = CuentaFideicomisoCliente::select(
                DB::raw("id, cod_cli, cta_ccuenta, tipo, estado_cuenta,
                    divisa, descripcion, monto, nombre_cuenta_fideicomiso_id,
                    DATE_FORMAT(fecha_apertura, '%d-%m-%Y') as fecha_apertura_dmy,
                    DATE_FORMAT(created_at, '%d-%m-%Y %h:%i %p') as created_at_dmy_hia
                ")
            )
            ->with(['clienteAcceso', 'nombreCuenta'])
            ->orderBy('fecha_apertura', 'desc');
            return Datatables::of($model)
                ->filter(function ($query) use ($request, $codsCliDetected) {
                    $searchValue = $request->input('search.value');

                    // Customización del filtrado del datatable
                    if (!empty($searchValue)) {

                        // Filtrar lo encontrado en el oracle TPERSONAS
                        if (count($codsCliDetected) > 0){
                            $query->whereIn('cod_cli', $codsCliDetected);
                        }
                        // Filtrar en la tabla de cuenta de fideicomiso del mysql
                        else{
                            $query->where('cod_cli', 'like', "%{$searchValue}%")
                                ->orWhere('cta_ccuenta', 'like', "%{$searchValue}%")
                                ->orWhere('tipo', 'like', "%{$searchValue}%")
                                ->orWhere('estado_cuenta', 'like', "%{$searchValue}%")
                                ->orWhere('divisa', 'like', "%{$searchValue}%")
                                ->orWhere('descripcion', 'like', "%{$searchValue}%");
                        }

                    }

                })
                ->addColumn('tpersona_identificacion', function ($mainModel) {
                    // Columnas de la data que se encuentra en el oracle TPERSONAS
                    $results = DB::connection("oracle")->select('
                        SELECT PER.IDENTIFICACION as identificacion
                        FROM TPERSONA PER
                        INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                            CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA IN (\'002\', \'005\')
                        WHERE PER.FHASTA = FNCFHASTA()
                        AND PER.CPERSONA = '.$mainModel->cod_cli.'
                        GROUP BY PER.CPERSONA, PER.NOMBRELEGAL, PER.IDENTIFICACION
                    ');
                    return ($results) ? $results[0]->identificacion : null;
                })
                ->addColumn('tpersona_acceso_nombres', function ($mainModel) {
                    // Columnas de la data que se encuentra en el oracle TPERSONAS
                    $results = DB::connection("oracle")->select('
                        SELECT PER.NOMBRELEGAL as acceso_nombres
                        FROM TPERSONA PER
                        INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                            CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA IN (\'002\', \'005\')
                        WHERE PER.FHASTA = FNCFHASTA()
                        AND PER.CPERSONA = '.$mainModel->cod_cli.'
                        GROUP BY PER.CPERSONA, PER.NOMBRELEGAL, PER.IDENTIFICACION
                    ');
                    return ($results) ? $results[0]->acceso_nombres : null;
                })
                ->toJson();

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error records',
                'Error en el records:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function create(Request $request)
    {
        try{

            Utils::MakeLog(
                $this->modulo, 'Crear de cuenta de fideicomiso',
                'El ususario ingresó a la vista de creacion de cuenta de fideicomiso',
                Auth::user()->id
            );

            $nombresCuentas = NombreCuentaFideicomiso::select(DB::raw(
                'id as value, nombre as label'
            ))->get();

            return view('mods.cuentas_fideicomiso.form')
                ->with([
                    'oper' => 'add',
                    'item' => null,
                    'title' => 'Agregar nueva cuenta de fideicomiso',
                    'route' => route('ctafideicomiso.store'),
                    'tipo' => $this->tipo,
                    'monedas' => [],
                    'estadoDeCuenta' => $this->estadoDeCuenta,
                    'prefijoNroCuenta' => $this->prefijoNroCuenta,
                    'nombresCuentas' => $nombresCuentas,
                    'tieneMovimientoInicial' => false,
                ]);

        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error vista crear cuenta de fideicomiso',
                'Error en carga de vista para crear cuenta de cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            Validator::extend('monto_valid', function($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^\d+(\.\d{1,2})?$/', $valueSinComas);
            }, "Monto inicial es inválido");

            $validator = Validator::make(
                $request->all(),
                [
                    'cliente' => [
                        'required',
                        'integer',
                        function ($attribute, $value, $fail) {
                            if (!$this->existsClienteCuentaCoreFideicomiso((int) $value)){
                                $fail('Cliente no ha sido encontrado');
                            }
                        },
                        function ($attribute, $value, $fail)  use ($request)  {
                            $ctasFideicomiso = CuentaFideicomisoCliente::where('cod_cli', $value)
                                ->where('divisa', $request->moneda)->first();
                        }
                    ],
                    'moneda' => [
                        'required',
                        function ($attribute, $param, $fail) use ($request) {
                            $isFound = false;
                            foreach($this->monedas as $key => $value){
                                if($key == $param){
                                    $isFound = true;
                                    break;
                                }
                            }
                            if (!$isFound){
                                $fail('Moneda no ha sido encontrada');
                            }

                            $monedasPermitidasCliente = $this->doCheckMonedasPermitidas($request->cliente);
                            if(!in_array($param, $monedasPermitidasCliente)){
                                $fail('Cliente no posee una cuenta en la moneda '.$param);
                            }
                        }
                    ],
                    'fecha_apertura' => [
                        'required',
                        'date',
                        'before_or_equal:today'
                    ],
                    'estado_cuenta' => [
                        'required',
                        function ($attribute, $param, $fail) {
                            $isFound = false;
                            foreach($this->estadoDeCuenta as $key => $value){
                                if($key == $param){
                                    $isFound = true;
                                    break;
                                }
                            }
                            if (!$isFound){
                                $fail('Estado de cuenta no ha sido encontrado');
                            }
                        }
                    ],
                    'cta_ccuenta' => [
                        'nullable',
                        'numeric',
                        function ($attribute, $value, $fail) {
                            $ctaFideicomiso = CuentaFideicomisoCliente::where('cta_ccuenta', "{$this->prefijoNroCuenta}{$value}")->first();
                            if (!is_null($ctaFideicomiso)){
                                $fail('Cuenta de Fideicomiso ya existe en el sistema');
                            }
                            if(strlen($value) != 9){
                                $fail('Número de cuenta debe ser de 9 dígitos');
                            }
                        }
                    ],
                    'monto_inicial' => [
                        'required',
                        'monto_valid'
                    ],
                    'nombre_cuenta_fideicomiso_id' => [
                        'required',
                        'integer',
                        function ($attribute, $value, $fail) {
                            $nombreCuenta = NombreCuentaFideicomiso::where('id', $value)->first();
                            if (is_null($nombreCuenta)){
                                $fail('Nombre no existe en el sistema');
                            }
                        }
                    ],
                ],[
                    'cliente.required' => 'Cliente es requerido',
                    'cliente.integer' => 'Cliente es inválido',
                    'moneda.required' => 'Moneda es requerido',
                    'moneda.integer' => 'Moneda es inválido',
                    'fecha_apertura.required' => 'Fecha de apertura es requerido',
                    'fecha_apertura.date' => 'Fecha de apertura es inválida ddd',
                    'fecha_apertura.before_or_equal' => 'Fecha no puede ser mayor a la actual',
                    'estado_cuenta.required' => 'Estado de cuenta es requerido',
                    'cta_ccuenta.numeric' => 'Número de cuenta es inválido',
                    'monto_inicial.required' => 'Monto inicial es requerido',
                    'nombre_cuenta_fideicomiso_id.required' => 'Nombre es requerido',
                    'nombre_cuenta_fideicomiso_id.integer' => 'Nombre es inválido'
                ]
            );

            if($validator->fails()){
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 400);
            }

            $fechaAperturaFmt = Carbon::createFromFormat(
                "d-m-Y H:i:s",
                "{$request->fecha_apertura} 00:00:00")
                ->format('Y-m-d H:i:s');

            $cuentaFideicomiso = new CuentaFideicomisoCliente();
            $cuentaFideicomiso->cod_cli = $request->cliente;
            $cuentaFideicomiso->descripcion = $this->getClienteDisplayName((int) $request->cliente);
            $cuentaFideicomiso->divisa = $request->moneda;
            $cuentaFideicomiso->fecha_apertura = $fechaAperturaFmt;
            $cuentaFideicomiso->estado_cuenta = $request->estado_cuenta;
            if($request->cta_ccuenta != "" && $request->cta_ccuenta != null){
                $cuentaFideicomiso->cta_ccuenta = "{$this->prefijoNroCuenta}{$request->cta_ccuenta}";
            }else{
                $ctaAutogenerado = '';
                for ($i = 0; $i < 9; $i++) {
                    $ctaAutogenerado .= random_int(0, 9);
                }
                $cuentaFideicomiso->cta_ccuenta = "{$this->prefijoNroCuenta}{$ctaAutogenerado}";
            }
            $cuentaFideicomiso->monto = str_replace(',','',$request->monto_inicial);
            $cuentaFideicomiso->monto = (double) $cuentaFideicomiso->monto;
            $cuentaFideicomiso->nombre_cuenta_fideicomiso_id = $request->nombre_cuenta_fideicomiso_id;
            $cuentaFideicomiso->save();

            $nombreCuenta = NombreCuentaFideicomiso::where('id', $cuentaFideicomiso->nombre_cuenta_fideicomiso_id)->first();

            // Detalles de modificación para el histórico
            $detallesCreacion = "";
            $cliente = $this->getClienteDisplayName((int) $cuentaFideicomiso->cod_cli);
            $detallesCreacion .= "Cliente '{$cliente}'; ";
            $detallesCreacion .= "Código '{$cuentaFideicomiso->cta_ccuenta}'; ";
            $detallesCreacion .= "Estatus '{$cuentaFideicomiso->estado_cuenta}'; ";
            $detallesCreacion .= "Moneda '{$cuentaFideicomiso->divisa}'; ";
            $detallesCreacion .= "Descripción '{$cuentaFideicomiso->descripcion}'; ";
            $detallesCreacion .= "Fecha de apertura '{$cuentaFideicomiso->fecha_apertura}'; ";
            $detallesCreacion .= "Monto '{$cuentaFideicomiso->monto}'; ";
            if($nombreCuenta != null){
                $detallesCreacion .= "Nombre '{$nombreCuenta->nombre}'; ";
            }

            $historialCtaFideicomiso = new HistorialCuentaFideicomisoCliente();
            $historialCtaFideicomiso->cuenta_fideicomiso_cliente_id = $cuentaFideicomiso->id;
            $historialCtaFideicomiso->monto = $cuentaFideicomiso->monto;
            $historialCtaFideicomiso->user_id_assignacion = Auth::user()->id;
            $historialCtaFideicomiso->fecha_asignacion = Carbon::now()->format('Y-m-d H:i:s');
            $historialCtaFideicomiso->detalles = substr("Creación de la cuenta: {$detallesCreacion}", 0, 4000);
            $historialCtaFideicomiso->save();

            $this->registrarMovimientoInicialFideicomiso($cuentaFideicomiso, $request->fecha_apertura);


            Utils::MakeLog(
                $this->modulo, 'Creación de cuenta de fideicomiso',
                "El ususario creó la cuenta de fideicomiso ID:{$cuentaFideicomiso->id}",
                Auth::user()->id
            );

            return response()->json(['message' => 'Registro almacenado', 'result' => true], 200);

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error crear cuenta de fideicomiso',
                'Error en la creación de cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        try{
            $item = CuentaFideicomisoCliente::find($id);
            if(is_null($item)){
                return "No existe la cuenta de fideicomiso";
            }

            $cliente = DB::connection("oracle")
                ->select('
                    SELECT PER.CPERSONA as acceso_cod_cli, PER.NOMBRELEGAL as acceso_nombres, PER.IDENTIFICACION as identificacion
                    FROM TPERSONA PER
                    INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                            CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA IN (\'002\', \'005\')
                    WHERE PER.FHASTA = FNCFHASTA()
                    AND PER.CPERSONA = '.$item->cod_cli.'
                    GROUP BY PER.CPERSONA, PER.NOMBRELEGAL, PER.IDENTIFICACION'
                );

            Utils::MakeLog(
                $this->modulo, "Editar de cuenta de fideicomiso ID:{$id}",
                "El ususario ingresó a la vista de edición de cuenta de fideicomiso ID:{$id}",
                Auth::user()->id
            );

            $nombresCuentas = NombreCuentaFideicomiso::select(DB::raw(
                'id as value, nombre as label'
            ))->get();

            $tieneMovimientoInicial = $this->cuentaTieneMovimientoInicial((int) $item->id);

            return view('mods.cuentas_fideicomiso.form')
                ->with([
                    'oper' => 'edit',
                    'item' => $item,
                    'title' => 'Editar cuenta de fideicomiso',
                    'route' => route('ctafideicomiso.update', ['id' => $id]),
                    'selectEbankingClient' => isset($cliente[0]) ? $cliente[0] : null,
                    'tipo' => $this->tipo,
                    'monedas' => $this->monedas,
                    'estadoDeCuenta' => $this->estadoDeCuenta,
                    'prefijoNroCuenta' => $this->prefijoNroCuenta,
                    'nombresCuentas' => $nombresCuentas,
                    'tieneMovimientoInicial' => $tieneMovimientoInicial,
                ]);

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error vista editar cuenta de fideicomiso',
                'Error en carga de vista para editar cuenta de cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {

            $cuentaFideicomiso = CuentaFideicomisoCliente::find($id);
            if(is_null($cuentaFideicomiso)){
                return "No existe la cuenta de fideicomiso";
            }

            Validator::extend('monto_valid', function($attribute, $value, $parameters, $validator) {
                $valueSinComas = str_replace(',', '', $value);
                return is_numeric($valueSinComas) && preg_match('/^\d+(\.\d{1,2})?$/', $valueSinComas);
            }, "Monto es inválido");

            $validator = Validator::make(
                $request->all(),
                [
                    'cliente' => [
                        'required',
                        'integer',
                        function ($attribute, $value, $fail) {
                            if (!$this->existsClienteCuentaCoreFideicomiso((int) $value)){
                                $fail('Cliente no ha sido encontrado');
                            }
                        },
                        function ($attribute, $value, $fail)  use ($request, $id)  {
                            $ctasFideicomiso = CuentaFideicomisoCliente::where('cod_cli', $value)
                                ->where('divisa', $request->moneda)
                                ->where('id', '!=', $id)
                                ->first();
                        }
                    ],
                    'moneda' => [
                        'required',
                        function ($attribute, $param, $fail) use ($request) {
                            $isFound = false;
                            foreach($this->monedas as $key => $value){
                                if($key == $param){
                                    $isFound = true;
                                    break;
                                }
                            }
                            if (!$isFound){
                                $fail('Moneda no ha sido encontrada');
                            }

                            $monedasPermitidasCliente = $this->doCheckMonedasPermitidas($request->cliente);
                            if(!in_array($param, $monedasPermitidasCliente)){
                                $fail('Cliente no posee una cuenta en la moneda '.$param);
                            }
                        }
                    ],
                    'fecha_apertura' => [
                        'required',
                        'date',
                        'before_or_equal:today'
                    ],
                    'estado_cuenta' => [
                        'required',
                        function ($attribute, $param, $fail) {
                            $isFound = false;
                            foreach($this->estadoDeCuenta as $key => $value){
                                if($key == $param){
                                    $isFound = true;
                                    break;
                                }
                            }
                            if (!$isFound){
                                $fail('Estado de cuenta no ha sido encontrado');
                            }
                        }
                    ],
                    'cta_ccuenta' => [
                        'nullable',
                        'numeric',
                        function ($attribute, $value, $fail)use($id) {
                            $ctaFideicomiso = CuentaFideicomisoCliente::where('cta_ccuenta', "{$this->prefijoNroCuenta}{$value}")
                                ->where('id', '!=', $id)
                                ->first();
                            if (!is_null($ctaFideicomiso)){
                                $fail('Cuenta de Fideicomiso ya existe en el sistema');
                            }
                            if(strlen($value) != 9){
                                $fail('Número de cuenta debe ser de 9 dígitos');
                            }
                        }
                    ],
                    'monto_inicial' => [
                        'required',
                        'monto_valid'
                    ],
                    'nombre_cuenta_fideicomiso_id' => [
                        'required',
                        'integer',
                        function ($attribute, $value, $fail) {
                            $nombreCuenta = NombreCuentaFideicomiso::where('id', $value)->first();
                            if (is_null($nombreCuenta)){
                                $fail('Nombre no existe en el sistema');
                            }
                        }
                    ],
                ],[
                    'cliente.required' => 'Cliente es requerido',
                    'cliente.integer' => 'Cliente es inválido',
                    'moneda.required' => 'Moneda es requerido',
                    'moneda.integer' => 'Moneda es inválido',
                    'fecha_apertura.required' => 'Fecha de apertura es requerido',
                    'fecha_apertura.date' => 'Fecha de apertura es inválida',
                    'fecha_apertura.before_or_equal' => 'Fecha no puede ser mayor a la actual',
                    'estado_cuenta.required' => 'Estado de cuenta es requerido',
                    'cta_ccuenta.numeric' => 'Número de cuenta es inválido',
                    'monto_inicial.required' => 'Monto inicial es requerido',
                    'nombre_cuenta_fideicomiso_id.required' => 'Nombre es requerido',
                    'nombre_cuenta_fideicomiso_id.integer' => 'Nombre es inválido'
                ]
            );

            if($validator->fails()){
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 400);
            }

            $cuentaFideicomisoOld = CuentaFideicomisoCliente::with(['nombreCuenta'])->find($id);

            $fechaAperturaFmt = Carbon::createFromFormat(
                "d-m-Y H:i:s",
                "{$request->fecha_apertura} 00:00:00")
                ->format('Y-m-d H:i:s');


            $cuentaFideicomiso->descripcion = $this->getClienteDisplayName((int) $request->cliente);
            $cuentaFideicomiso->cod_cli = $request->cliente;
            $cuentaFideicomiso->divisa = $request->moneda;
            $cuentaFideicomiso->fecha_apertura = $fechaAperturaFmt;
            $cuentaFideicomiso->estado_cuenta = $request->estado_cuenta;
            if($request->cta_ccuenta != "" && $request->cta_ccuenta != null){
                $cuentaFideicomiso->cta_ccuenta = "{$this->prefijoNroCuenta}{$request->cta_ccuenta}";
            }else{
                $ctaAutogenerado = '';
                for ($i = 0; $i < 9; $i++) {
                    $ctaAutogenerado .= random_int(0, 9);
                }
                $cuentaFideicomiso->cta_ccuenta = "{$this->prefijoNroCuenta}{$ctaAutogenerado}";
            }
            if ($cuentaFideicomisoOld->estado_cuenta === 'activa'
                || $this->cuentaTieneMovimientoInicial((int) $id)) {
                $cuentaFideicomiso->monto = $cuentaFideicomisoOld->monto;
            } else {
                $cuentaFideicomiso->monto = str_replace(',','',$request->monto_inicial);
                $cuentaFideicomiso->monto = (double) $cuentaFideicomiso->monto;
            }
            $cuentaFideicomiso->nombre_cuenta_fideicomiso_id = $request->nombre_cuenta_fideicomiso_id;
            $cuentaFideicomiso->save();

            $this->registrarMovimientoInicialFideicomiso($cuentaFideicomiso, $request->fecha_apertura);

            // Detalles de modificación para el histórico
            $detallesModificacion = "";
            if($cuentaFideicomisoOld->cod_cli != $cuentaFideicomiso->cod_cli){
                $old = $this->getClienteDisplayName((int) $cuentaFideicomisoOld->cod_cli);
                $new = $this->getClienteDisplayName((int) $cuentaFideicomiso->cod_cli);
                $detallesModificacion .= "Cambio de cliente de '{$old}' a '{$new}'; ";
            }
            if($cuentaFideicomisoOld->cta_ccuenta != $cuentaFideicomiso->cta_ccuenta){
                $detallesModificacion .= "Cambio de código de '{$cuentaFideicomisoOld->cta_ccuenta}' a '{$cuentaFideicomiso->cta_ccuenta}'; ";
            }
            if($cuentaFideicomisoOld->estado_cuenta != $cuentaFideicomiso->estado_cuenta){
                $detallesModificacion .= "Cambio de estatus de '{$cuentaFideicomisoOld->estado_cuenta}' a '{$cuentaFideicomiso->estado_cuenta}'; ";
            }
            if($cuentaFideicomisoOld->divisa != $cuentaFideicomiso->divisa){
                $detallesModificacion .= "Cambio de moneda de '{$cuentaFideicomisoOld->divisa}' a '{$cuentaFideicomiso->divisa}'; ";
            }
            if($cuentaFideicomisoOld->descripcion != $cuentaFideicomiso->descripcion){
                $detallesModificacion .= "Cambio de descripción de '{$cuentaFideicomisoOld->descripcion}' a '{$cuentaFideicomiso->descripcion}'; ";
            }
            if($cuentaFideicomisoOld->fecha_apertura != $cuentaFideicomiso->fecha_apertura){
                $detallesModificacion .= " Cambio de fecha de apertura de '{$cuentaFideicomisoOld->fecha_apertura}' a '{$cuentaFideicomiso->fecha_apertura}'; ";
            }
            if($cuentaFideicomisoOld->monto != $cuentaFideicomiso->monto){
                $detallesModificacion .= " Cambio de monto de '{$cuentaFideicomisoOld->monto}' a '{$cuentaFideicomiso->monto}'; ";
            }
            if($cuentaFideicomisoOld->nombre_cuenta_fideicomiso_id != $cuentaFideicomiso->nombre_cuenta_fideicomiso_id){
                $nombreCuenta = NombreCuentaFideicomiso::where('id', $cuentaFideicomiso->nombre_cuenta_fideicomiso_id)->first();
                if($cuentaFideicomisoOld->nombre_cuenta_fideicomiso_id > 0){
                    $detallesModificacion .= " Cambio de nombre de '{$cuentaFideicomisoOld->nombreCuenta->nombre}' a '{$nombreCuenta->nombre}'; ";
                }else{
                    $detallesModificacion .= " Asignó nombre '{$nombreCuenta->nombre}'; ";
                }
            }

            $historialCtaFideicomiso = new HistorialCuentaFideicomisoCliente();
            $historialCtaFideicomiso->cuenta_fideicomiso_cliente_id = $cuentaFideicomiso->id;
            $historialCtaFideicomiso->monto = $cuentaFideicomiso->monto;
            $historialCtaFideicomiso->user_id_assignacion = Auth::user()->id;
            $historialCtaFideicomiso->fecha_asignacion = Carbon::now()->format('Y-m-d H:i:s');
            $historialCtaFideicomiso->detalles = $detallesModificacion != "" ?
                substr("Modificación de la cuenta: {$detallesModificacion}", 0, 4000) :
                'Ningún dato modificado';
            $historialCtaFideicomiso->save();

            Utils::MakeLog(
                $this->modulo, "Edición de cuenta de fideicomiso ID:{$id}",
                "El ususario editó la cuenta de fideicomiso ID:{$cuentaFideicomiso->id}",
                Auth::user()->id
            );

            return response()->json(['message' => 'Registro actualizado', 'result' => true], 200);

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error editar cuenta de fideicomiso',
                'Error en la edición de cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function checkMonedasPermitidas(Request $request, $codCli){

        try {
            return response()->json([
                "ok" => true,
                'monedasPermitidas' => $this->doCheckMonedasPermitidas($codCli)
            ]);
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error checkear monedas permitidas',
                'Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function auditoriaById(Request $request, $id)
    {
        try{
            $cuentaFideicomiso = CuentaFideicomisoCliente::select(
                DB::raw("id, cod_cli, cta_ccuenta, tipo, estado_cuenta,
                    divisa, descripcion, monto, nombre_cuenta_fideicomiso_id,
                    DATE_FORMAT(fecha_apertura, '%d-%m-%Y') as fecha_apertura_dmy_fmt,
                    DATE_FORMAT(created_at, '%d-%m-%Y %h:%i %p') as created_at_dmy_hia
                ")
            )
            ->with(['clienteAcceso', 'nombreCuenta'])
            ->where('id', $id)->first();
            if(is_null($cuentaFideicomiso)){
                return "No existe la cuenta de fideicomiso";
            }

            $historialCta = HistorialCuentaFideicomisoCliente::select(
                DB::raw("id, cuenta_fideicomiso_cliente_id, monto, fecha_asignacion,
                    detalles, user_id_assignacion, created_at, updated_at,
                    DATE_FORMAT(fecha_asignacion, '%d-%m-%Y %h:%i %p') as fecha_asignacion_dmy_hia,
                    DATE_FORMAT(created_at, '%d-%m-%Y %h:%i %p') as created_at_dmy_hia,
                    DATE_FORMAT(updated_at, '%d-%m-%Y %h:%i %p') as updated_at_dmy_hia
                ")
            )
            ->where('cuenta_fideicomiso_cliente_id', $id)
            ->with(['cuentaFideicomisoCliente', 'cuentaFideicomisoCliente.nombreCuenta'])
            ->orderBy('fecha_asignacion', 'asc')
            ->get();
            
            $cuentaFideicomiso->fecha_apertura_dmy = Carbon::parse($cuentaFideicomiso->fecha_apertura)->format('d-m-Y');

            $tpersona = DB::connection("oracle")->select('
                SELECT PER.CPERSONA as acceso_cod_cli, PER.NOMBRELEGAL as acceso_nombres, PER.IDENTIFICACION as identificacion
                FROM TPERSONA PER
                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                    CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA = \'002\'
                WHERE PER.FHASTA = FNCFHASTA()
                AND PER.CPERSONA = '.$cuentaFideicomiso->cod_cli.'
                GROUP BY PER.CPERSONA, PER.NOMBRELEGAL, PER.IDENTIFICACION
            ');

            foreach($historialCta as $hc){
                $usuario = \App\User::where('id', $hc->user_id_assignacion)->first();
                $nombreUsuario = "{$usuario->nombre} {$usuario->apellido}";
                $hc->usuario = $nombreUsuario;
            }

            Utils::MakeLog(
                $this->modulo, "Consulta auditoría de cuenta de fideicomiso ID:{$id}",
                "El ususario ingresó a la vista de aditoría de cuenta de fideicomiso ID:{$id}",
                Auth::user()->id
            );

            return view('mods.cuentas_fideicomiso.historial-auditoria')
                ->with([
                    'cuentaFideicomiso' => $cuentaFideicomiso,
                    'title' => 'Auditoria de cuenta de fideicomiso',
                    'historialCta' => $historialCta,
                    'tpersona' => isset($tpersona[0])? $tpersona[0] : null
                ]);

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error obtener la auditoria',
                'Error obtener la auditoria de una cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    private function cuentaTieneMovimientoInicial(int $cuentaId): bool
    {
        return movimientos_fideicomiso::where('cuenta_id', $cuentaId)
            ->where('tipo', 'I')
            ->exists();
    }

    /**
     * Registra el movimiento inicial (tipo I) cuando la cuenta está activa y aún no existe.
     */
    private function registrarMovimientoInicialFideicomiso(
        CuentaFideicomisoCliente $cuentaFideicomiso,
        string $fechaAperturaDmy
    ): void {
        if ($cuentaFideicomiso->estado_cuenta !== 'activa') {
            return;
        }
        $yaExiste = movimientos_fideicomiso::where('cuenta_id', $cuentaFideicomiso->id)
            ->where('tipo', 'I')
            ->exists();
        if ($yaExiste) {
            return;
        }
        try {
            $nombre = Persona::select('nombrelegal')->where('CPERSONA', $cuentaFideicomiso->cod_cli)->where('FHASTA', Utils::FNCFHASTA())->first();
            $mov = new movimientos_fideicomiso();
            $mov->usuario_id = $cuentaFideicomiso->cod_cli;
            $mov->cuenta_id = $cuentaFideicomiso->id;
            $mov->cuenta_fide = $cuentaFideicomiso->cta_ccuenta;
            $mov->usuario_nombre = $nombre->nombrelegal;
            $mov->tipo = 'I';
            $mov->moneda = $cuentaFideicomiso->divisa;
            $mov->monto = $cuentaFideicomiso->monto;
            $mov->fecha_mov = Carbon::createFromFormat("d-m-Y H:i:s", "{$fechaAperturaDmy} 00:00:00")->format('Y-m-d');
            $mov->saldo_anterior = 0;
            $mov->descripcion = 'Traspaso de fondos entre cuentas';
            $mov->save();
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error crear primer movimiento', 'Error en la creación de primer movimiento de cuenta de fideicomiso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
        }
    }

    private function existsClienteCuentaCoreFideicomiso(int $codCli): bool
    {
        return Cuentas::where('CPERSONA_CLIENTE', $codCli)
            ->whereIn('CESTATUSCUENTA', ['002', '005'])
            ->where('CCUENTA', 'like', '4%')
            ->where('FHASTA', Utils::FNCFHASTA())
            ->exists();
    }

    private function getClienteDisplayName(int $codCli): string
    {
        $clienteAcceso = Clientesacceso::whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
            ->where('acceso_cod_cli', $codCli)
            ->select('acceso_login')
            ->first();
        if (!is_null($clienteAcceso) && !empty($clienteAcceso->acceso_login)) {
            return $clienteAcceso->acceso_login;
        }

        $persona = Persona::select('nombrelegal')
            ->where('CPERSONA', $codCli)
            ->where('FHASTA', Utils::FNCFHASTA())
            ->first();
        if (!is_null($persona) && !empty($persona->nombrelegal)) {
            return $persona->nombrelegal;
        }

        return (string) $codCli;
    }

    private function doCheckMonedasPermitidas($codCli){

        $u = Persona::where('CPERSONA', $codCli)->where('FHASTA', Utils::FNCFHASTA())->first();
        if (!isset($u)) {
            throw new \Exception('No se encontro al usuario solicitado');
        }

        $cuentas = Cuentas::where('CPERSONA_CLIENTE', $u->cpersona)
            ->whereIn('CESTATUSCUENTA', ['002', '005'])
            ->where('CCUENTA', 'like','4%')
            ->where('FHASTA', Utils::FNCFHASTA())
            ->get();

        $monedasPermitidas = [];
        foreach($cuentas as $c){
            foreach($this->monedas as $m){
                if($c->cmoneda == $m){
                    $monedasPermitidas[] = $m;
                }
            }
        }
        return $monedasPermitidas;
    }
}
