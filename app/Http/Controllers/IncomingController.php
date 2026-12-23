<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Regex;
use App\Extentions\UCIRest;
use App\Models\TJuridicoCanalesTransferencia;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\incoming;
use App\Models\incoming_aud;
use App\Models\incoming_files;
use App\Models\M365TransactionAttachment;
use App\Services\GraphFileService;
use App\Services\SharePointComplianceRelocationService;
use App\Support\M365SharePointPathHelper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use mysql_xdevapi\Exception;
use Yajra\DataTables\DataTables;
use App\users_transfers_status;
use App\transactions_status;
use App\Models\exception_logs;
use App\Models\Clientesacceso;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_itt_pais;
use App\Models\tbl_cb_telefonos;
use App\Models\Tciudades;
use App\Models\Tpaises;
use App\Models\Tpersonasviculaciones;
use App\Models\Tpersonatelefonos;
use App\Models\Persona;
use App\Models\Cuentas;
use App\Models\PersonaDirecciones;
use App\Extentions\Utils;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use function Luepow\array_as_table;
use function Luepow\set_excel;

class IncomingController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];
    public $tipoIncoming = [
        "Deposito de Cliente" => "Deposito de Cliente",
        "Devolución de transferencia" => "Devolución de transferencia"
    ];
    public $monedas = [
        'USD'=>'USD',
        'EUR'=>'EUR'
    ];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Transferencias Incoming';
        $this->description = 'Modulo de Transferencias Incoming';
        $this->privileges['add'] = false;
        $this->privileges['edit'] = false;
        $this->privileges['upload_soporte_adicional'] = false;
        $this->privileges['upload_debida_diligencia'] = false;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = true;
        $this->privileges['xls'] = true;

    }

    public function index()
    {

        try {
            $title = $this->title;
            $description = $this->description;
            $user = Auth::user();
            $privileges = $this->resolvePrivileges($user->id);

            $status = transactions_status::orderBy('status')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->name => (string) $row->status])
                ->all();
            $incomingStatusByCode = array_flip($status);

            return view('mods.incoming.index', compact(
                'title',
                'description',
                'privileges',
                'status',
                'incomingStatusByCode'
            ));

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json($e->getMessage(), 404);
        }

    }

    public function records(Request $request)
    {
        try {

            $model = incoming::select('*');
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
            return Datatables::of($model)
                ->addColumn('ic_pais_ord_nombre', function($mainModel){
                    $country = tbl_itt_pais::where('zpa_scodigo',$mainModel->ic_pais_ord)->first();
                    return ($country  != null) ? $country->zpa_snombre : '';
                })
                ->make();
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json($e->getMessage(), 404);
        }
    }

    private function resolvePrivileges($userId)
    {
        $privileges = $this->privileges;

        $allowedActions = DB::table('users_groups as ug')
            ->join('group_app_actions as gaa', 'gaa.group_id', '=', 'ug.group_id')
            ->join('app_actions as aa', 'aa.id', '=', 'gaa.app_action_id')
            ->join('sys_apps as sa', 'sa.id', '=', 'aa.app_id')
            ->where('ug.user_id', $userId)
            ->where('sa.route', 'incoming.index')
            ->where('aa.is_active', 1)
            ->where('gaa.allowed', 1)
            ->pluck('aa.action_key')
            ->unique()
            ->toArray();

        foreach ($allowedActions as $actionKey) {
            $privileges[$actionKey] = true;
        }

        return $privileges;
    }

    private function hasActionPermission($userId, $actionKey)
    {
        return DB::table('users_groups as ug')
            ->join('group_app_actions as gaa', 'gaa.group_id', '=', 'ug.group_id')
            ->join('app_actions as aa', 'aa.id', '=', 'gaa.app_action_id')
            ->join('sys_apps as sa', 'sa.id', '=', 'aa.app_id')
            ->where('ug.user_id', $userId)
            ->where('sa.route', 'incoming.index')
            ->where('aa.action_key', $actionKey)
            ->where('aa.is_active', 1)
            ->where('gaa.allowed', 1)
            ->exists();
    }

    private function authorizeIncomingAction($actionKey)
    {
        $user = Auth::user();
        if (!$user || !$this->hasActionPermission($user->id, $actionKey)) {
            abort(403, 'No autorizado para ejecutar esta accion.');
        }
    }

    public function create_view()
    {
        try {

            $title = 'Creacion de Transferencias Incoming';
            $route = route('incoming.create');

            $cliente = DB::connection("oracle")->select('
                SELECT PER.CPERSONA as acceso_cod_cli, PER.NOMBRELEGAL as acceso_nombres
                FROM TPERSONA PER
                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                         CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA = \'002\'
                WHERE PER.FHASTA = FNCFHASTA()
                GROUP BY PER.CPERSONA, PER.NOMBRELEGAL');

            $country = tbl_itt_pais::all();

            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];

            $monedas = $this->monedas;

            $tipoIncoming = $this->tipoIncoming;

            return view('mods.incoming.frmCreate', compact('title', 'route', 'cliente', 'country', 'status', 'monedas', 'tipoIncoming'));

        } catch (\Exception $e) {

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json($e->getMessage(), 500);
        }
    }

    public function create(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'cliente' => [
                    function ($attribute, $value, $fail) use ($request) {
                        if(!isset($request->nombreNuevo) || $request->nombreNuevo == ""){
                            if(!$request->cuentas || $request->cuentas == ""){
                                $fail('Cliente no existe');
                                return;
                            }
                            $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                                ->where('CESTATUSCUENTA','002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if(!$cuenta){
                                $fail('cliente no existe');
                                return;
                            }
                        }
                    }
                ],
                'cuentas' => [
                    function ($attribute, $value, $fail) use ($request) {
                        if(!isset($request->nombreNuevo) || $request->nombreNuevo == ""){
                            if(!$request->cuentas || $request->cuentas == ""){
                                $fail('Cuenta no existe');
                                return;
                            }
                            $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                                ->where('CESTATUSCUENTA','002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if(!$cuenta){
                                $fail('Cuenta no existe');
                                return;
                            }
                        }
                    }
                ],
                'nombre' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'nombreNuevo' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'monedaNuevo' => [
                    'nullable',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->monedaNuevo) && $request->monedaNuevo != ""){
                            $found = false;
                            foreach($this->monedas as $m){
                                if($m == $value){
                                    $found = true;
                                    break;
                                }
                            }
                            if(!$found){
                                $fail('Moneda es requerido');
                                return;
                            }
                        }
                    }
                ],
                'cuentaNuevo' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                ],
                'banco_benef'=> [
                    function ($attribute, $value, $fail) use ($request) {
                        if($request->banco_benef_otro == ""){
                            if($request->banco_benef == ""){
                                $fail('Banco Beneficiario es requerido');
                                return;
                            }else{
                                $bancoBenef = Cuentas::select('CCUENTA', 'NOMBRECUENTA', 'CMONEDA')->where('CPERSONA_CLIENTE', '2')
                                    ->where('CESTATUSCUENTA','002')
                                    ->whereBetween('CGRUPOPRODUCTO',['90','92'])
                                    ->where('FHASTA', Utils::FNCFHASTA())
                                    ->where('CCUENTA', $request->banco_benef)
                                    ->first();
                                if(!$bancoBenef){
                                    $fail('Banco Beneficiario no existe');
                                    return;
                                }
                                /*if($request->moneda != "" && $bancoBenef->cmoneda != $request->moneda){
                                    $fail("Banco Beneficiario inválido | \$request->moneda:{$request->moneda}, \$bancoBenef->cmoneda:{$bancoBenef->cmoneda}");
                                    return;
                                }
                                elseif($request->monedaNuevo != "" && $bancoBenef->cmoneda != $request->monedaNuevo){
                                    $fail('Banco Beneficiario inválido');
                                    return;
                                }*/

                            }
                        }
                    }
                ],
                'banco_benef_otro' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $fail('Otro Banco Beneficiario es requerido');
                            return;
                        }
                    }
                ],
                'banco_benef_id_otro' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:255',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $fail('Cuenta de Otro Banco Beneficiario es requerido');
                            return;
                        }
                    }
                ],
                'banco_benef_otro_moneda' => [
                    'nullable',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $found = false;
                            foreach($this->monedas as $m){
                                if($m == $value){
                                    $found = true;
                                    break;
                                }
                            }
                            if(!$found){
                                $fail('Moneda de Otro Banco Beneficiario es requerido');
                                return;
                            }
                        }
                    }
                ],
                'ordenante' => [
                    'required',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'pais_ordenante' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        $countries = tbl_itt_pais::all();
                        $found = false;
                        if($countries){
                            foreach($countries as $c){
                                if($c->zpa_scodigo == $value){
                                    $found = true;
                                    break;
                                }
                            }
                        }
                        if(!$found){
                            $fail('País Ordenante no existe');
                            return;
                        }

                    }
                ],
                'banco_origen' => [
                    'required_without:banco_origen2',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'banco_origen2' => [
                    'required_without:banco_origen',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200',
                ],
                "tipo" => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        $found = false;
                        foreach($this->tipoIncoming as $t){
                            if($t == $value){
                                $found = true;
                                break;
                            }
                        }
                        if(!$found){
                            $fail('Tipo de incoming no existe');
                            return;
                        }
                    }
                ],
                'monto' => [
                    'required',
                    'numeric',
                    'min:0.01'
                ],
                'comision' => [
                    'nullable',
                    'numeric'
                ],
                'concepto' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:255'
                ],
                'comentarios' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:255'
                ]
            ], [
                'nombreNuevo.string' => 'Nuevo cliente es inválido',
                'nombreNuevo.regex' => 'Nuevo cliente es inválido',
                'nombreNuevo.max' => 'Nuevo cliente muy largo',
                'monedaNuevo.string' => 'Nueva moneda es inválida',
                'cuentaNuevo.string' => 'Nueva cuenta es inválida',
                'cuentaNuevo.regex' => 'Nueva cuenta es inválida',
                'cuentaNuevo.max' => 'Nueva cuenta muy larga',
                'banco_benef_otro.string' => 'Otro Banco Beneficiario es inválido',
                'banco_benef_otro.regex' => 'Otro Banco Beneficiario es inválido',
                'banco_benef_otro.max' => 'Otro Banco Beneficiario muy largo',
                'banco_benef_id_otro.string' => 'Cuenta de Otro Banco Beneficiario es inválida',
                'banco_benef_id_otro.regex' => 'Cuenta de Otro Banco Beneficiario es inválida',
                'banco_benef_id_otro.max' => 'Cuenta de Otro Banco Beneficiario muy larga',
                'banco_benef_otro_moneda.string' => 'Moneda de Otro Banco Beneficiario es inválida',
                'ordenante.required' => 'Ordenante es requerido',
                'ordenante.string' => 'Ordenante es inválido',
                'ordenante.regex' => 'Ordenante es inválido',
                'ordenante.max' => 'Ordenante muy largo',
                'pais_ordenante.required' => 'País Ordenante es requerido',
                'pais_ordenante.string' => 'País Ordenante es inválido',
                'banco_origen.required_without' => 'Algún banco origen es requerido',
                'banco_origen.string' => 'Banco Origen es inválido',
                'banco_origen.regex' => 'Banco Origen es inválido',
                'banco_origen.max' => 'Banco Origen muy largo',
                'banco_origen2.required_without' => 'Algún banco origen es requerido',
                'banco_origen2.string' => 'Banco Origen 2 es inválido',
                'banco_origen2.regex' => 'Banco Origen 2 es inválido',
                'banco_origen2.max' => 'Banco Origen 2 muy largo',
                'tipo.required' => 'Tipo de incoming es requerido',
                'tipo.string' => 'Tipo de incoming es inválido',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto es inválido',
                'monto.min' => 'Monto es inválido',
                'comision.numeric' => 'Comisión es inválida',
                'comision.min' => 'Comisión es inválida',
                'concepto.string' => 'Concepto es inválido',
                'concepto.regex' => 'Concepto es inválido',
                'concepto.max' => 'Concepto muy largo',
                'comentarios.string' => 'Comentarios es inválido',
                'comentarios.regex' => 'Comentarios es inválido',
                'comentarios.max' => 'Comentarios muy largo'
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $monto = str_replace(',','',$request->monto);
            $monto = (double)$monto;
            $comision = str_replace(',','',$request->comision);
            $comision = (double)$comision;

            $incoming = new incoming();

            if($request->banco_benef != ""){
                $banco = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                    ->where('CCUENTA',$request->banco_benef)
                    ->where('CESTATUSCUENTA','002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $incoming->ic_bco_benef = $banco->nombrecuenta;
                $incoming->ic_bco_benef_id = $banco->ccuenta;

            } else {
                // Otro banco beneficiario (Otro Corresponsal)
                $incoming->ic_bco_benef_otro = $request->banco_benef_otro;
                $incoming->ic_bco_benef_id_otro = $request->banco_benef_id_otro;
            }

            if($request->banco_origen != null){
                $incoming->ic_bco_origen = $request->banco_origen;
            }else{
                $incoming->ic_bco_origen = $request->banco_origen2;
            }

            $incoming->ic_ordenante = strtoupper($request->ordenante);
            $incoming->ic_pais_ord = $request->pais_ordenante;
            $incoming->ic_concepto = strtoupper($request->concepto);
            $incoming->ic_tipo = $request->tipo;
            $incoming->ic_monto = $monto;
            $incoming->ic_comision = $comision;
            $incoming->ic_status = 1;
            $incoming->ic_coment = $request->comentarios;

            // ingresando datos de un cliente que no existe.
            if($request->nombre == "" && isset($request->nombreNuevo) && $request->nombreNuevo != ""){
                $incoming->ic_moneda = $request->monedaNuevo;
                $incoming->ic_cod_cli = null;
                $incoming->ic_nombre_cli = strtoupper($request->nombreNuevo);
                $incoming->ic_cuenta_cli = $request->cuentaNuevo;
                $incoming->ic_nombre_benef = strtoupper($request->nombreNuevo);
            }
            // Seleccionando un cliente existente en el corebancario.
            else {
                $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                    ->where('CESTATUSCUENTA','002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                $incoming->ic_moneda = strtoupper($cuenta->cmoneda);
                $incoming->ic_cod_cli = $request->cliente;
                $incoming->ic_nombre_cli = strtoupper($request->nombre);
                $incoming->ic_cuenta_cli = $request->cuentas;
                $incoming->ic_nombre_benef = strtoupper($request->nombre);
            }

            $incoming->save();

            try {
                $user = Auth::user();
                $aud = new incoming_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $incoming->id;
                $aud->user_name =  $user->nombre.' '.$user->apellido;
                $aud->estatus = $incoming->estatus;
                $aud->action = 'Creacion';
                $aud->description = 'Creacion de nueva transaccion incoming';
                $aud->save();

            } catch (\Exception $e) {

            }

            Utils::MakeLog(
                "Incoming", 'Creación de transferencia de incoming',
                "El ususario creó el incoming ID:{$incoming->id}",
                Auth::user()->id
            );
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
            return response()->json(['ok' => false, 'message' => 'Error En el Guardado']);
        }
    }

    public function edit_view($id)
    {
        try {

            $title = 'Edicion de Transferencias Incoming';
            $route = route('incoming.edit');

            $cliente = DB::connection("oracle")->select('
                SELECT PER.CPERSONA as acceso_cod_cli, PER.NOMBRELEGAL as acceso_nombres
                FROM TPERSONA PER
                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                         CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA = \'002\'
                WHERE PER.FHASTA = FNCFHASTA()
                GROUP BY PER.CPERSONA, PER.NOMBRELEGAL');

            $country = tbl_itt_pais::all();

            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];
            $incoming = incoming::find($id);

            $monedas = $this->monedas;

            return view('mods.incoming.frmEdit', compact('title', 'route', 'cliente', 'country', 'status', 'incoming', 'monedas'));

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json($e->getMessage(), 500);
        }
    }

    public function edit(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'cliente' => [
                    function ($attribute, $value, $fail) use ($request) {
                        if(!isset($request->nombreNuevo) || $request->nombreNuevo == ""){
                            if(!$request->cuentas || $request->cuentas == ""){
                                $fail('Cliente no existe');
                                return;
                            }
                            $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                                ->where('CESTATUSCUENTA','002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if(!$cuenta){
                                $fail('cliente no existe');
                                return;
                            }
                        }
                    }
                ],
                'cuentas' => [
                    function ($attribute, $value, $fail) use ($request) {
                        if(!isset($request->nombreNuevo) || $request->nombreNuevo == ""){
                            if(!$request->cuentas || $request->cuentas == ""){
                                $fail('Cuenta no existe');
                                return;
                            }
                            $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                                ->where('CESTATUSCUENTA','002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if(!$cuenta){
                                $fail('Cuenta no existe');
                                return;
                            }
                        }
                    }
                ],
                'nombre' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'nombreNuevo' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'monedaNuevo' => [
                    'nullable',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->monedaNuevo) && $request->monedaNuevo != ""){
                            $found = false;
                            foreach($this->monedas as $m){
                                if($m == $value){
                                    $found = true;
                                    break;
                                }
                            }
                            if(!$found){
                                $fail('Moneda es requerido');
                                return;
                            }
                        }
                    }
                ],
                'cuentaNuevo' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                ],
                'banco_benef'=> [
                    function ($attribute, $value, $fail) use ($request) {
                        if($request->banco_benef_otro == ""){
                            if($request->banco_benef == ""){
                                $fail('Banco Beneficiario es requerido');
                                return;
                            }else{
                                $bancoBenef = Cuentas::select('CCUENTA', 'NOMBRECUENTA', 'CMONEDA')->where('CPERSONA_CLIENTE', '2')
                                    ->where('CESTATUSCUENTA','002')
                                    ->whereBetween('CGRUPOPRODUCTO',['90','92'])
                                    ->where('FHASTA', Utils::FNCFHASTA())
                                    ->where('CCUENTA', $request->banco_benef)
                                    ->first();
                                if(!$bancoBenef){
                                    $fail('Banco Beneficiario no existe');
                                    return;
                                }
                                /*if($request->moneda != "" && $bancoBenef->cmoneda != $request->moneda){
                                    $fail('Banco Beneficiario inválido');
                                    return;
                                }
                                elseif($request->monedaNuevo != "" && $bancoBenef->cmoneda != $request->monedaNuevo){
                                    $fail('Banco Beneficiario inválido');
                                    return;
                                }*/
                            }
                        }
                    }
                ],
                'banco_benef_otro' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $fail('Otro Banco Beneficiario es requerido');
                            return;
                        }
                    }
                ],
                'banco_benef_id_otro' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:255',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $fail('Cuenta de Otro Banco Beneficiario es requerido');
                            return;
                        }
                    }
                ],
                'banco_benef_otro_moneda' => [
                    'nullable',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        if(isset($request->banco_benef) && $request->banco_benef != ""){
                            $found = false;
                            foreach($this->monedas as $m){
                                if($m == $value){
                                    $found = true;
                                    break;
                                }
                            }
                            if(!$found){
                                $fail('Moneda de Otro Banco Beneficiario es requerido');
                                return;
                            }
                        }
                    }
                ],
                'ordenante' => [
                    'required',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                'pais_ordenante' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) use ($request) {
                        $countries = tbl_itt_pais::all();
                        $found = false;
                        if($countries){
                            foreach($countries as $c){
                                if($c->zpa_scodigo == $value){
                                    $found = true;
                                    break;
                                }
                            }
                        }
                        if(!$found){
                            $fail('País Ordenante no existe');
                            return;
                        }
                    }
                ],
                'banco_origen' => [
                    'required_without:banco_origen2',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:200'
                ],
                "tipo" => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        $found = false;
                        foreach($this->tipoIncoming as $t){
                            if($t == $value){
                                $found = true;
                                break;
                            }
                        }
                        if(!$found){
                            $fail('Tipo de incoming no existe');
                            return;
                        }
                    }
                ],
                'monto' => [
                    'required',
                    'numeric',
                    'min:0.01'
                ],
                'comision' => [
                    'nullable',
                    'numeric'
                ],
                'concepto' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:255'
                ],
                'comentarios' => [
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:255'
                ]
            ],[
                'nombreNuevo.string' => 'Nuevo cliente es inválido',
                'nombreNuevo.regex' => 'Nuevo cliente es inválido',
                'nombreNuevo.max' => 'Nuevo cliente muy largo',
                'monedaNuevo.string' => 'Nueva moneda es inválida',
                'cuentaNuevo.string' => 'Nueva cuenta es inválida',
                'cuentaNuevo.regex' => 'Nueva cuenta es inválida',
                'cuentaNuevo.max' => 'Nueva cuenta muy larga',
                'banco_benef_otro.string' => 'Otro Banco Beneficiario es inválido',
                'banco_benef_otro.regex' => 'Otro Banco Beneficiario es inválido',
                'banco_benef_otro.max' => 'Otro Banco Beneficiario muy largo',
                'banco_benef_id_otro.string' => 'Cuenta de Otro Banco Beneficiario es inválida',
                'banco_benef_id_otro.regex' => 'Cuenta de Otro Banco Beneficiario es inválida',
                'banco_benef_id_otro.max' => 'Cuenta de Otro Banco Beneficiario muy larga',
                'banco_benef_otro_moneda.string' => 'Moneda de Otro Banco Beneficiario es inválida',
                'ordenante.required' => 'Ordenante es requerido',
                'ordenante.string' => 'Ordenante es inválido',
                'ordenante.regex' => 'Ordenante es inválido',
                'ordenante.max' => 'Ordenante muy largo',
                'pais_ordenante.required' => 'País Ordenante es requerido',
                'pais_ordenante.string' => 'País Ordenante es inválido',
                'banco_origen.required_without' => 'Algún banco origen es requerido',
                'banco_origen.string' => 'Banco Origen es inválido',
                'banco_origen.regex' => 'Banco Origen es inválido',
                'banco_origen.max' => 'Banco Origen muy largo',
                'tipo.required' => 'Tipo de incoming es requerido',
                'tipo.string' => 'Tipo de incoming es inválido',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto es inválido',
                'monto.min' => 'Monto es inválido',
                'comision.numeric' => 'Comisión es inválida',
                'comision.min' => 'Comisión es inválida',
                'concepto.string' => 'Concepto es inválido',
                'concepto.regex' => 'Concepto es inválido',
                'concepto.max' => 'Concepto muy largo',
                'comentarios.string' => 'Comentarios es inválido',
                'comentarios.regex' => 'Comentarios es inválido',
                'comentarios.max' => 'Comentarios muy largo'
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $monto = str_replace(',','',$request->monto);
            $monto = (double)$monto;
            $comision = str_replace(',','',$request->comision);
            $comision = (double)$comision;
            $banco = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                ->where('CCUENTA',$request->banco_benef)
                ->where('CESTATUSCUENTA','002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                ->where('CESTATUSCUENTA','002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $incoming = incoming::find($request->id);

            if($request->banco_benef != ""){
                $banco = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                    ->where('CCUENTA',$request->banco_benef)
                    ->where('CESTATUSCUENTA','002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $incoming->ic_bco_benef = $banco->nombrecuenta;
                $incoming->ic_bco_benef_id = $banco->ccuenta;
                $incoming->ic_bco_benef_otro = null;
                $incoming->ic_bco_benef_id_otro = null;

            } else {
                // Otro banco beneficiario (Otro Corresponsal)
                $incoming->ic_bco_benef_otro = $request->banco_benef_otro;
                $incoming->ic_bco_benef_id_otro = $request->banco_benef_id_otro;
                $incoming->ic_bco_benef = null;
                $incoming->ic_bco_benef_id = null;
            }

            $incoming->ic_bco_origen = $request->banco_origen;
            $incoming->ic_ordenante = strtoupper($request->ordenante);
            $incoming->ic_pais_ord = $request->pais_ordenante;
            $incoming->ic_concepto = strtoupper($request->concepto);
            $incoming->ic_tipo = $request->tipo;
            $incoming->ic_monto = $monto;
            $incoming->ic_comision = $comision;
            $incoming->ic_coment = $request->comentarios;

            // ingresando datos de un cliente que no existe.
            if($request->nombre == "" && isset($request->nombreNuevo) && $request->nombreNuevo != ""){
                $incoming->ic_moneda = $request->monedaNuevo;
                $incoming->ic_cod_cli = null;
                $incoming->ic_nombre_cli = strtoupper($request->nombreNuevo);
                $incoming->ic_cuenta_cli = $request->cuentaNuevo;
                $incoming->ic_nombre_benef = strtoupper($request->nombreNuevo);
            }
            // Seleccionando un cliente existente en el corebancario.
            else {
                $cuenta = Cuentas::where('CCUENTA',$request->cuentas)
                    ->where('CESTATUSCUENTA','002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                $incoming->ic_moneda = strtoupper($cuenta->cmoneda);
                $incoming->ic_cod_cli = $request->cliente;
                $incoming->ic_nombre_cli = strtoupper($request->nombre);
                $incoming->ic_cuenta_cli = $request->cuentas;
                $incoming->ic_nombre_benef = strtoupper($request->nombre);
            }

            $incoming->save();

            try {
                $user = Auth::user();
                $aud = new incoming_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $incoming->id;
                $aud->user_name =  $user->nombre.' '.$user->apellido;
                $aud->estatus = $incoming->estatus;
                $aud->action = 'Edicion';
                $aud->description = 'Edicion de Transaccion incoming';
                $aud->save();

            } catch (\Exception $e) { }

            Utils::MakeLog(
                "Incoming", 'Edición de transferencia de incoming',
                "El ususario creó el incoming ID:{$incoming->id}",
                Auth::user()->id
            );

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
            return response()->json(['ok' => false, 'message' => 'Error En el Guardado']);
        }
    }

    public function searchInfoEbanking($codId)
    {
        try {
            $u = Persona::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No se encontro al usuario solicitado');
            }

            $cuentas = Cuentas::where('CPERSONA_CLIENTE', $u->cpersona)
                ->where('CESTATUSCUENTA', '002')
                ->where('CCUENTA', 'like','4%')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $info = [
                'persona' => $u,
                'cuentas' => $cuentas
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
            return response()->json(["ok" => true, 'message' => $e->getMessage()]);
        }
    }

    public function status_view($id)
    {
        try {
            $item = incoming::find($id);

            $status = transactions_status::orderBy('status')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->name => (string) $row->status])
                ->all();

            return view('mods.incoming.formStatus', compact('item', 'status'));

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

    //CAMBIO DE ESTATUS DE LA TRANSACCION
    public function status(Request $request)
    {
        try {
            $trx = incoming::find($request->id);
            $previousStatus = $trx ? $trx->ic_status : null;
            $trx->ic_status = $request->status;
            if($request->ic_core_refer){
                $trx->ic_core_refer =  $request->ic_core_refer;
            }
            $trx->save();

            $this->relocateM365OnCompliance($trx, $previousStatus);

            try {
                $user = Auth::user();
                $aud = new incoming_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $trx->id;
                $aud->user_name = $user->nombre.' '.$user->apellido;
                $aud->estatus = $request->status;
                $aud->action = 'Edicion';
                $aud->description = $request->motivo;
                $aud->ic_obs_internas = $request->observaciones_internas;
                $aud->save();

            } catch (\Exception $e) { }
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
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }

    public function soporte_view($id){
        try{

            $files= incoming_files::where('transactionId', $id)->get();

            foreach($files as $f){
                $filePath = "{$id}/{$f->file}";

                $f->data_url = null;
                $f->mime_type = null;
                $f->exists = false;
                if (Storage::disk('incomings')->exists($filePath))
                {

                    // Obtener el archivo
                    $fileObj = Storage::disk('incomings')->get($filePath);

                    // Obtener el mimme
                    $mimeType = Storage::disk('incomings')->mimeType($filePath);

                    // Convertir a base64
                    $base64Data = base64_encode($fileObj);

                    // Data URI schema
                    $dataUrl = "data:{$mimeType};base64,{$base64Data}";

                    $f->data_url = $dataUrl;
                    $f->mime_type = $mimeType;
                    $f->exists = true;
                }

            }

            return view('mods.incoming.frmSoportes', compact('files', 'id'));

        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            die('En estos momentos no puede ingresar al modulo.');
        }
    }
    public function soporte(Request $request){

        try {

            $item = incoming::find($request->id);
            $user = Auth::user();

            $file = $request->file('archivo');
            if(!$file)
                throw new \Exception('Por favor subir un archivo');

            if($file->getClientOriginalExtension() != 'pdf' && $file->getClientOriginalExtension() != 'jpg' && $file->getClientOriginalExtension() != 'jpeg' )
                throw new \Exception('El archivo debe ser PDF,JPG o JPEG');

            if(($file->getSize()/1024/1024) > 5)
                throw new \Exception('El archivo debe ser menor a 5 MB.');

            $destinationPath = storage_path('/uploads_incoming/' . $request->id);

            incoming_files::create([
                'user' => $item->ic_cod_cli,
                'transactionId' => $item->id,
                'user_id' => $user->id,
                'path' => $destinationPath,
                'user_name' =>  $user->nombre.' '.$user->apellido,
                'user_id' =>  $user->id,
                'file' => $file->getClientOriginalName(),
                'file_type' => $file->getClientOriginalExtension(),
                'description' =>$request->description,
            ]);

            $file->move(storage_path("/uploads_incoming/$request->id"), $file->getClientOriginalName());

            try {
                $aud = new incoming_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $item->id;
                $aud->user_name = $user->nombre.' '.$user->apellido;
                $aud->estatus = null;
                $aud->action = 'Carga de Soporte';
                $aud->description = 'Carga de Soporte de transferencia';
                $aud->save();

            } catch (\Exception $e) {
            }

            return response()->json(["ok" => true]);

        }catch (\Exception $e) {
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

    public function upload_soporte_adicional_view($id)
    {
        $archivosTableUrl = route('incoming.m365_archivos_subidos', [
            'id' => $id,
            'documentType' => M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
        ]);

        return view('mods.incoming.frmUploadsSoportesAdicionales', compact('id', 'archivosTableUrl'));
    }

    public function upload_debida_diligencia_view($id)
    {
        $this->authorizeIncomingAction('upload_debida_diligencia');
        $archivosTableUrl = route('incoming.m365_archivos_subidos', [
            'id' => $id,
            'documentType' => M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
        ]);

        return view('mods.incoming.frmUploadsDebidaDiligencia', compact('id', 'archivosTableUrl'));
    }

    public function m365_archivos_subidos($id, $documentType)
    {
        $documentType = strtoupper(trim((string) $documentType));
        $allowedTypes = [
            M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
            M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
        ];

        if (!in_array($documentType, $allowedTypes, true)) {
            abort(404, 'Tipo de documento no valido.');
        }

        if ($documentType === M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA) {
            $this->authorizeIncomingAction('upload_debida_diligencia');
        }

        $page = $this->resolveCurrentAttachmentsPage();

        $this->syncSharePointFiles(
            M365TransactionAttachment::MODULE_INCOMING,
            $id,
            $documentType
        );

        $archivos = $this->paginateM365Attachments(
            M365TransactionAttachment::MODULE_INCOMING,
            $id,
            $documentType,
            $page
        );

        $downloadRoute = 'incoming.download_m365';

        return view('mods.partials.m365_archivos_subidos', compact('archivos', 'downloadRoute'));
    }

    public function upload_soporte_adicional(Request $request)
    {
        return $this->uploadAttachmentToM365(
            $request,
            M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
            'SAD_'
        );
    }

    public function upload_debida_diligencia(Request $request)
    {
        $this->authorizeIncomingAction('upload_debida_diligencia');

        return $this->uploadAttachmentToM365(
            $request,
            M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
            'DDI_'
        );
    }

    private function relocateM365OnCompliance(incoming $incoming, $previousStatus)
    {
        try {
            app(SharePointComplianceRelocationService::class)
                ->relocateIncomingOnCompliance($incoming, $previousStatus);
        } catch (\Exception $e) {
            Log::warning('Relocate M365 incoming Compliance: ' . $e->getMessage());
        }
    }

    private function uploadAttachmentToM365(Request $request, $documentType, $prefix)
    {
        try {
            $request->validate([
                'id' => 'required',
                'archivo' => 'required|array|max:30',
                'archivo.*' => 'file|mimes:pdf,jpg,jpeg|max:10240',
                'descripciones' => 'nullable|array|max:30',
                'descripciones.*' => 'nullable|string|max:100',
            ], [
                'archivo.max' => 'Solo se permiten hasta 30 archivos por carga.',
                'archivo.*.uploaded' => 'Cada archivo debe ser MENOR o igual a 10MB.',
                'archivo.*.max' => 'Cada archivo debe ser MENOR o igual a 10MB.',
                'archivo.*.mimes' => 'Los archivos deben ser PDF, JPG o JPEG.',
            ]);

            $item = incoming::find($request->id);
            $user = Auth::user();

            if (!$request->hasFile('archivo')) {
                return response()->json(['ok' => false, 'message' => 'No se recibió ningún archivo.']);
            }

            $clientCode    = $item ? $item->ic_cod_cli : null;
            $clientFolder  = $item ? $item->ic_nombre_cli : null;
            $transactionId = $item ? $item->id : $request->id;
            $transactionFolder = M365SharePointPathHelper::buildTransactionFolderName(
                'CBPIC',
                $transactionId,
                $clientFolder,
                $item ? $item->ic_monto : null,
                $item ? $item->ic_moneda : null
            );
            $categoryFolder = M365TransactionAttachment::sharepointFolderForDocumentType($documentType);
            $groupingFolder = '';

            if ($item && $item->ic_status === Constants::ESTATUS_INCOMING_COMPLIANCE) {
                $groupingFolder = app(SharePointComplianceRelocationService::class)
                    ->resolveIncomingGroupingName($item);
            }

            $graph      = app(GraphFileService::class);
            $savedFiles = [];
            $existingTransactionFolderPath = $this->resolveExistingM365TransactionFolderPath(
                M365TransactionAttachment::MODULE_INCOMING,
                $transactionId,
                'CBPIC'
            );

            foreach ($request->file('archivo') as $index => $file) {
                if ($existingTransactionFolderPath !== '') {
                    $info = $graph->uploadTransactionFileToExistingFolder(
                        $existingTransactionFolderPath,
                        $file,
                        $prefix,
                        $categoryFolder
                    );
                } else {
                    $info = $graph->uploadTransactionFile(
                        M365TransactionAttachment::MODULE_INCOMING,
                        $clientFolder,
                        $transactionFolder,
                        $file,
                        $prefix,
                        $categoryFolder,
                        $groupingFolder
                    );
                }

                $description = trim((string) $request->input("descripciones.$index", ''));

                $savedFiles[] = $this->saveOrRestoreM365Attachment([
                    'module'         => M365TransactionAttachment::MODULE_INCOMING,
                    'transaction_id' => $transactionId,
                    'client_code'    => $clientCode,
                    'document_type'  => $documentType,
                    'category'       => $description,
                    'file_name'      => $info['name'],
                    'file_type'      => $file->getClientOriginalExtension(),
                    'file_size'      => $info['size'],
                    'graph_drive_id' => $graph->getDriveId(),
                    'graph_item_id'  => $info['graph_id'],
                    'graph_path'     => $info['path'],
                    'graph_web_url'  => $info['web_url'],
                    'user_id'        => $user->id,
                    'user_name'      => $user->nombre . ' ' . $user->apellido,
                ]);
            }

            return response()->json(['ok' => true, 'data' => $savedFiles, 'total' => count($savedFiles)]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            $message = $e->validator->errors()->first();

            return response()->json([
                'ok' => false,
                'msg' => $message,
                'message' => $message,
            ], 422);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id   = $user ? $user->id : 1;
            $logs->user_name = $user ? ($user->nombre . ' ' . $user->apellido) : 'unknown';
            $logs->mensaje   = 'Upload M365 incoming: ' . $e->getMessage();
            $logs->linea     = $e->getLine();
            $logs->archivo   = $e->getFile();
            $logs->save();
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo subir el archivo a SharePoint. Intente nuevamente.',
            ]);
        }
    }

    private function syncSharePointFiles($module, $transactionId, $documentType)
    {
        $archivos = M365TransactionAttachment::withTrashed()
            ->where('module', $module)
            ->where('transaction_id', $transactionId)
            ->where('document_type', $documentType)
            ->orderBy('id', 'asc')
            ->get();

        if ($archivos->isEmpty()) {
            return;
        }

        $graph = app(GraphFileService::class);

        foreach ($archivos as $archivo) {
            if (!$graph->exists($archivo->graph_item_id)) {
                if (!$archivo->trashed()) {
                    $archivo->delete();
                }
                continue;
            }

            if ($archivo->trashed()) {
                $archivo->restore();
            }
        }
    }

    private function paginateM365Attachments($module, $transactionId, $documentType, $page)
    {
        return M365TransactionAttachment::forTransaction($module, $transactionId, $documentType)
            ->paginate(10, ['*'], 'page', $page);
    }

    private function resolveCurrentAttachmentsPage()
    {
        $page = (int) request()->query('page', 1);

        return $page > 0 ? $page : 1;
    }

    private function resolveExistingM365TransactionFolderPath($module, $transactionId, $prefix)
    {
        $activeAttachments = M365TransactionAttachment::query()
            ->where('module', $module)
            ->where('transaction_id', $transactionId)
            ->whereIn('document_type', [
                M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
                M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
            ])
            ->whereNotNull('graph_path')
            ->where('graph_path', '<>', '')
            ->orderBy('id', 'desc')
            ->get(['graph_path']);

        foreach ($activeAttachments as $attachment) {
            $path = M365SharePointPathHelper::extractTransactionFolderPathFromGraphPath(
                $attachment->graph_path
            );

            if ($path !== '') {
                return $path;
            }
        }

        $trashedCount = M365TransactionAttachment::onlyTrashed()
            ->where('module', $module)
            ->where('transaction_id', $transactionId)
            ->whereIn('document_type', [
                M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
                M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
            ])
            ->whereNotNull('graph_path')
            ->where('graph_path', '<>', '')
            ->count();

        if ($trashedCount > 0) {
            return '';
        }

        $graph = app(GraphFileService::class);

        return trim(
            (string) $graph->findTransactionFolderPathByPrefix($module, $prefix . $transactionId),
            '/'
        );
    }

    private function saveOrRestoreM365Attachment(array $payload)
    {
        $attachment = M365TransactionAttachment::withTrashed()
            ->where('module', $payload['module'])
            ->where('transaction_id', $payload['transaction_id'])
            ->where('document_type', $payload['document_type'])
            ->where('graph_path', $payload['graph_path'])
            ->first();

        if ($attachment === null) {
            return M365TransactionAttachment::create($payload);
        }

        if ($attachment->trashed()) {
            $attachment->restore();
        }

        $attachment->fill($payload);
        $attachment->save();

        return $attachment;
    }

    public function download_m365($id)
    {
        try {
            $att = M365TransactionAttachment::where('module', M365TransactionAttachment::MODULE_INCOMING)
                ->findOrFail($id);
            $bytes = app(GraphFileService::class)->download($att->graph_item_id);

            return response($bytes, 200, [
                'Content-Type'        => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $att->file_name . '"',
                'Cache-Control'       => 'private, max-age=0, must-revalidate',
                'Pragma'              => 'public',
            ]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id   = $user ? $user->id : 1;
            $logs->user_name = $user ? ($user->nombre . ' ' . $user->apellido) : 'unknown';
            $logs->mensaje   = 'Download M365 incoming: ' . $e->getMessage();
            $logs->linea     = $e->getLine();
            $logs->archivo   = $e->getFile();
            $logs->save();
            abort(404, 'No se encuentra el archivo solicitado.');
        }
    }

    public function getSoporteBase64(Request $request, $incomingFilesId){

        try{

            // Verificación en base de datos
            $incomingFile = incoming_files::where('id', $incomingFilesId)->first();
            if(is_null($incomingFile)){
                return response()->json(["ok" => false, 'message' => "No existe el soporte"]);
            }

            // Búsqueda del archivo
            $filePath = "storage/uploads_incoming/{$incomingFile->id}/{$incomingFile->file}";
            if (!Storage::exists($filePath)) {
                return response()->json(['error' => 'Archivo no encontrado.'], 404);
            }

            // Obtener el archivo
            $fileObj = Storage::get($filePath);

            // Obtener el mimme
            $mimeType = Storage::mimeType($filePath);

            // Convertir a base64
            $base64Data = base64_encode($fileObj);

            // Data URI schema
            $dataUrl = "data:{$mimeType};base64,{$base64Data}";

            return response()->json([
                "ok" => true,
                'data_url' => $dataUrl,
                'mime_type' => $mimeType
            ]);

        } catch (\Exception $e) {
            Utils::MakeLog(
                "Incoming", "Error al tratar de descargar en Base 64 el soporte del incoming ID: {$incomingFilesId}",
                "Error al tratar de descargar en Base 64 el soporte del incoming ID: {$incomingFilesId}. " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json(["ok" => false, 'message' => "Error en el servidor"]);
        }
    }

    public function download($id){
        try{
            $archivo = incoming_files::find($id);
            $fileName = storage_path("uploads_incoming/$archivo->transactionId/$archivo->file");
            return response()->download($fileName, $archivo->file);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            die('No se encuenta el archivo solicitado.');
        }
    }


    public function historico($id)
    {
        try {
            $histo = incoming_aud::where('transferencia_id', $id)->get();
            $title ='Historico de la transferencia '. $id;
            $id = $id;
            $data_status = transactions_status::orderBy('status')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->name => (string) $row->status])
                ->all();

            return view('mods.incoming.historico', compact('histo', 'title', 'data_status', 'id'));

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


    public function repo_view(){
        try {
            $status = [
                "Todas" => "0",
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];
            $data=[
                'PDF'=>'PDF',
                'EXCEL'=>'XLS'
            ];
            $moneda = [
                'USD'=>'USD',
                'EUR'=>'EUR'
            ];
            return view('mods.incoming.frmReporte', compact('data', 'status', 'moneda'));
        }catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    public function reporte(Request $request){
        try{

            $fdesde = $request->fdesde;
            $fhasta = $request->fhasta;
            $tipoDoc = $request->tipoDoc;
            $status = $request->status;
            $moneda = $request->moneda == 'all' ? null : $request->moneda;

            if($fdesde != null && $fhasta != null){

                if($status == '0'){
                    $data = incoming::whereBetween('created_at', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }else{
                    $data = incoming::where('ic_status', $status)
                        ->whereBetween('created_at', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }

            }else{
                if($status == '0'){
                    if(!is_null($moneda)){
                        $data = incoming::where('ic_moneda', $moneda)->get();
                    }else{
                        $data = incoming::get();
                    }
                }else{
                    $data = incoming::where('ic_status', $status);
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }

            }

            $montosTotalMonedas = [];
            $monedasCore = Utils::getMonedasCore();
            foreach($monedasCore as $mc){
                $montosTotalMonedas[$mc->cmoneda] = 0;
            }

            if ($tipoDoc == 'PDF') {
                $fpdf = new Fpdf();

                $font = 'Arial';

                $fpdf->AddPage('L');
                $fpdf->SetAutoPageBreak(true, 20);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->setY(10);
                $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                $fpdf->setY(30);

                $fpdf->SetFont($font, 'B', 20);
                $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Incoming"), 0, 0, "C");
                $fpdf->Ln(13);

                if(count($data) != 0){


                    $montoTotal = 0;
                    foreach ($data as $d){

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->SetFillColor(8, 54, 103);

                        $fpdf->SetTextColor(255, 255, 255);

                        $fpdf->Cell(17, 8, utf8_decode('Refer.'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Fecha'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Beneficiario'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Ordenante'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Banco Beneficiario'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Banco Originador'), 1, 0, 'C', 1);
                        $fpdf->Cell(30, 8, utf8_decode('Pais Ordenante'), 1, 0, 'C', 1);
                        $fpdf->Cell(0, 8, utf8_decode('Cuenta Cliente'), 1, 0, 'C', 1);


                        $fpdf->Ln();

                        $fpdf->SetTextColor(0, 0, 0);
                        $fpdf->SetFont($font, '', 6);



                        $country = tbl_itt_pais::where('zpa_scodigo',$d->ic_pais_ord)->first();

                        $fpdf->Cell(17, 8, utf8_decode('CBPIC'.$d->id), 1, 0, 'C');
                        $fpdf->Cell(40, 8, Carbon::createFromFormat('Y-m-d H:i:s', $d->created_at)->format('Y/m/d') , 1, 0, 'C');
                        $fpdf->Cell(40, 8, utf8_decode(mb_strimwidth($d->ic_nombre_benef,0,27)), 1, 0, 'C');
                        $fpdf->Cell(40, 8, utf8_decode(mb_strimwidth($d->ic_ordenante, 0, 25)), 1, 0, 'C');
                        $fpdf->Cell(40, 8, utf8_decode(mb_strimwidth($d->ic_bco_benef, 0, 25)), 1, 0, 'C');
                        $fpdf->Cell(40, 8, utf8_decode(mb_strimwidth($d->ic_bco_origen, 0, 25)), 1, 0, 'C');
                        if($country != null){
                            $fpdf->Cell(30, 8, utf8_decode($country->zpa_snombre), 1, 0, 'C');
                        }else{
                            $fpdf->Cell(30, 8, utf8_decode($d->ic_pais_ord), 1, 0, 'C');
                        }
                        $fpdf->Cell(0, 8, utf8_decode(mb_strimwidth($d->ic_cuenta_cli, 0, 25)), 1, 0, 'C');

                        $fpdf->Ln();

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->SetFillColor(8, 54, 103);

                        $fpdf->SetTextColor(255, 255, 255);
                        $fpdf->Cell(30, 8, utf8_decode('Tipo'), 1, 0, 'C', 1);
                        $fpdf->Cell(30, 8, utf8_decode('Monto'), 1, 0, 'C', 1);
                        $fpdf->Cell(30, 8, utf8_decode('Comisión'), 1, 0, 'C', 1);
                        $fpdf->Cell(30, 8, utf8_decode('Estatus'), 1, 0, 'C', 1);
                        $fpdf->Cell(30, 8, utf8_decode('Ref. Core'), 1, 0, 'C', 1);
                        $fpdf->Cell(60, 8, utf8_decode('Concepto'), 1, 0, 'C', 1);
                        $fpdf->Cell(40, 8, utf8_decode('Comentario'), 1, 0, 'C', 1);
                        $fpdf->Cell(0, 8, utf8_decode('Swift / ABA'), 1, 0, 'C', 1);
                        $fpdf->Ln();

                        $fpdf->SetTextColor(0, 0, 0);
                        $fpdf->SetFont($font, '', 6);

                        $fpdf->Cell(30, 8, utf8_decode(mb_strimwidth($d->ic_tipo, 0, 25)), 1, 0, 'C');
                        $fpdf->Cell(30, 8, $d->ic_moneda. ' '.number_format($d->ic_monto, 2,'.',','), 1, 0, 'C');
                        $fpdf->Cell(30, 8, number_format($d->ic_comision, 2,'.',','), 1, 0, 'C');
                        $status = $d->ic_status;
                        switch ($status){
                            case '1':
                                $fpdf->Cell(30, 8, utf8_decode('Notificado'),  1, 0, 'C');
                                break;
                            case '2':
                                $fpdf->Cell(30, 8, utf8_decode('En revision'), 1, 0, 'C');
                                break;
                            case '3':
                                $fpdf->Cell(30, 8, utf8_decode('Rechazado'), 1, 0, 'C');
                                break;
                            case '4':
                                $fpdf->Cell(30, 8, utf8_decode('Ejecutado'), 1, 0, 'C');
                                break;
                            case '5':
                                $fpdf->Cell(30, 8, utf8_decode('Liberado por banco'), 1, 0, 'C');
                                break;
                        }
                        $fpdf->Cell(30, 8,$d->ic_core_refer, 1, 0, 'C');
                        $fpdf->Cell(60, 8,utf8_decode(mb_strimwidth($d->ic_concepto, 0, 30)), 1, 0, 'C');
                        $fpdf->Cell(40, 8,utf8_decode(mb_strimwidth($d->ic_coment, 0, 25)), 1, 0, 'C');

                        $banco = Persona::where('NOMBRELEGAL',$d->ic_bco_origen )->where('FHASTA',Utils::FNCFHASTA())->first();
                        if($banco != null){
                            $abaSwift = TJuridicoCanalesTransferencia::where('CPERSONA',$banco->cpersona)
                                ->where('fhasta',Utils::FNCFHASTA())
                                ->first();
                            $fpdf->Cell(0, 8,(isset($abaSwift->codigobanco) ? $abaSwift->codigobanco : ""), 1, 0, 'C');
                        }else{
                            $fpdf->Cell(0, 8,'', 1, 0, 'C');

                        }

                        $fpdf->Ln();
                        $fpdf->Ln();

                        if(isset($d->ic_moneda) && $d->ic_moneda != null){
                            $montosTotalMonedas[$d->ic_moneda] += ($d->ic_monto);
                        }

                    }

                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->SetFont($font, '', 6);

                    foreach($montosTotalMonedas as $kMoneda => $vTotal){
                        if($vTotal > 0){
                            $fpdf->Cell(198, 8, utf8_decode(''), 0, 0, 'C');
                            $fpdf->SetTextColor(255, 255, 255);
                            $fpdf->Cell(45, 8, utf8_decode("MONTO TOTAL {$kMoneda}"), 1, 0, 'R', 1);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(30, 8, number_format($vTotal, 2, ',', '.'), 1, 0, 'R');
                            $fpdf->Ln();
                        }
                    }

                    $fpdf->Cell(20, 8, utf8_decode(''), 0, 0, 'C');
                    $fpdf->Cell(0, 8, utf8_decode(''), 0, 0, 'C');
                    $fpdf->SetFont($font, '', 8);

                }else{

                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->SetFillColor(224, 224, 224);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(0, 8, utf8_decode('NO HAY DATA CON LOS FILTROS SELECCIONADOS'), 0, 0, 'C');

                }

                $fpdf->Output('I', "TransferenciasIncoming.pdf", true);

            } else {
                if (count($data) != 0) {
                    //Si hay bancos se recorren todos y se separan por el tipo de moneda
                    $i = 0;
                    $solicitudes = [];
                    $montoTotal = 0;

                    $today = Carbon::now()->isoFormat('MMMM D, YYYY');
                    $tmp = "";
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>$today</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>".utf8_decode('Reporte De Transferencias Incoming')."</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>Referencia</th>");
                    $tmp .= sprintf("<th>Fecha</th>");
                    $tmp .= sprintf("<th>Beneficiario</th>");
                    $tmp .= sprintf("<th>Ordenante</th>");
                    $tmp .= sprintf("<th>Moneda</th>");
                    $tmp .= sprintf("<th>Banco Beneficiario </th>");
                    $tmp .= sprintf("<th>Banco Originador </th>");
                    $tmp .= sprintf("<th>Pais Ordenante </th>");
                    $tmp .= sprintf("<th>Cuenta de Cliente</th>");
                    $tmp .= sprintf("<th>Tipo</th>");
                    $tmp .= sprintf("<th>Monto </th>");
                    $tmp .= sprintf("<th>Comision </th>");
                    $tmp .= sprintf("<th>Estatus </th>");
                    $tmp .= sprintf("<th>Swift / ABA </th>");
                    $tmp .= sprintf("<th>Comentario </th>");
                    $tmp .= sprintf("<th>Concepto </th>");
                    $tmp .= sprintf("<th>Referencia Core </th>");

                    $tmp .= sprintf("</tr>");

                    foreach ($data as $tran) {
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>CBPIC{$tran->id}</td>");
                        $tmp .= sprintf("<td>$tran->created_at</td>");
                        $tmp .= sprintf("<td>$tran->ic_nombre_benef</td>");
                        $tmp .= sprintf("<td>$tran->ic_ordenante</td>");
                        $tmp .= sprintf("<td>$tran->ic_moneda</td>");
                        $tmp .= sprintf("<td>$tran->ic_bco_benef</td>");
                        $tmp .= sprintf("<td>$tran->ic_bco_origen</td>");
                        $country = tbl_itt_pais::where('zpa_scodigo',$tran->ic_pais_ord)->first();

                        if($country != null){
                            $tmp .= sprintf("<td>$country->zpa_snombre</td>");
                        }else{
                            $tmp .= sprintf("<td></td>");
                        }
                        $tmp .= sprintf("<td>$tran->ic_cuenta_cli</td>");
                        $tmp .= sprintf("<td>$tran->ic_tipo</td>");
                        $tmp .= sprintf("<td>$tran->ic_monto</td>");
                        $tmp .= sprintf("<td>$tran->ic_comision</td>");

                        $status = $tran->ic_status;
                        switch ($status){
                            case '1':
                                $tmp .= sprintf("<td>Notificado</td>");
                                break;
                            case '2':
                                $tmp .= sprintf("<td>En revision</td>");
                                break;
                            case '3':
                                $tmp .= sprintf("<td>Rechazado</td>");
                                break;
                            case '4':
                                $tmp .= sprintf("<td>Ejecutado</td>");
                                break;
                            case '5':
                                $tmp .= sprintf("<td>Liberado por banco</td>");
                                break;
                        }
                        $banco = Persona::where('NOMBRELEGAL',$tran->ic_bco_origen )->where('FHASTA',Utils::FNCFHASTA())->first();
                        if($banco != null){
                            $abaSwift = TJuridicoCanalesTransferencia::where('CPERSONA',$banco->cpersona)
                                ->where('fhasta',Utils::FNCFHASTA())
                                ->first();
                            if($abaSwift != null){
                                $tmp .= sprintf("<td>$abaSwift->codigobanco</td>");
                            }else{
                                $tmp .= sprintf("<td></td>");
                            }
                        }else{
                            $tmp .= sprintf("<td></td>");
                        }

                        $tmp .= sprintf("<td>$tran->ic_coment</td>");
                        $tmp .= sprintf("<td>$tran->ic_concepto</td>");

                        $tmp .= sprintf("<td>$tran->ic_core_refer</td>");

                        $tmp .= sprintf("</tr>");

                        $i++;
                        if(isset($montosTotalMonedas[$tran->ic_moneda])){
                            $montosTotalMonedas[$tran->ic_moneda] += ($tran->ic_monto);
                        }
                    }

                    foreach($montosTotalMonedas as $kMoneda => $vTotal){
                        if($vTotal > 0){
                            $tmp .= sprintf("<tr>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td>MONTO TOTAL {$kMoneda}</td>");
                            $tmp .= sprintf("<td>{$vTotal}</td>");
                            $tmp .= sprintf("</tr>");
                        }
                    }

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Transferencias_Incoming') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                } else {
                    set_excel('TransferenciasIncoming.xls');
                    return 'NO HAY DATA CON LOS FILTROS SELECCIONADOS.';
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
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }

    public function repo_conso_view(){
        try {
            $status = [
                "Todas" => "0",
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al Core" => "6",
            ];
            $data=[
                'PDF'=>'PDF',
                'EXCEL'=>'XLS'
            ];
            $moneda = [
                'USD'=>'USD',
                'EUR'=>'EUR'
            ];
            $bancos = Cuentas::select('CCUENTA', 'NOMBRECUENTA')->where('CPERSONA_CLIENTE', '2')
                ->where('CESTATUSCUENTA','002')
                ->whereBetween('CGRUPOPRODUCTO',['90','92'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            return view('mods.incoming.frmReporteConso', compact('data', 'status', 'moneda', 'bancos'));
        }catch (\Exception $e) {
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


    public function repo_conso(Request $request){
        try{
            $fdesde = $request->fdesde;
            $fhasta = $request->fhasta;
            $tipoDoc = $request->tipoDoc;
            $moneda = $request->moneda;
            $status = $request->status;

            $banco = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                ->where('CCUENTA',$request->banco)
                ->where('CESTATUSCUENTA','002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            if($status == "0" || $status == 0){
                if($fdesde != null && $fhasta != null){
                    $data = incoming::where('ic_bco_benef_id', $banco->ccuenta )
                        ->whereBetween('created_at', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }else{
                    $data = incoming::where('ic_bco_benef_id', $banco->ccuenta );
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }
            }else{
                if($fdesde != null && $fhasta != null){
                    $data = incoming::where('ic_status', $status)
                        ->whereBetween('created_at', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59'])
                        ->where('ic_bco_benef_id', $banco->ccuenta );
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }else{
                    $data = incoming::where('ic_status', $status)
                        ->where('ic_bco_benef_id', $banco->ccuenta );
                    if(!is_null($moneda)){
                        $data = $data->where('ic_moneda', $moneda);
                    }
                    $data = $data->get();
                }
            }

            $montosTotalMonedas = [];
            $monedasCore = Utils::getMonedasCore();
            foreach($monedasCore as $mc){
                $montosTotalMonedas[$mc->cmoneda] = 0;
            }

            if ($tipoDoc == 'PDF') {
                $fpdf = new Fpdf();

                $font = 'Arial';

                $fpdf->AddPage('L');
                $fpdf->SetAutoPageBreak(true, 20);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->setY(10);
                $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                $fpdf->setY(30);

                $fpdf->SetFont($font, 'B', 20);
                $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Incoming por banco: ".  strtoupper($banco->per_sncorto)), 0, 0, "C");
                $fpdf->Ln(13);

                if(count($data) != 0){


                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->SetFillColor(8, 54, 103);

                    $fpdf->SetTextColor(255, 255, 255);

                    $fpdf->Cell(17, 8, utf8_decode('Refer.'), 1, 0, 'C', 1);
                    $fpdf->Cell(20, 8, utf8_decode('Fecha'), 1, 0, 'C', 1);
                    $fpdf->Cell(53, 8, utf8_decode('Beneficiario'), 1, 0, 'C', 1);
                    $fpdf->Cell(50, 8, utf8_decode('Ordenante'), 1, 0, 'C', 1);
                    $fpdf->Cell(35, 8, utf8_decode('Monto'), 1, 0, 'C', 1);
                    $fpdf->Cell(25, 8, utf8_decode('Comision'), 1, 0, 'C', 1);
                    $fpdf->Cell(0, 8, utf8_decode('Estatus'), 1, 0, 'C', 1);
                    $fpdf->Ln();

                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->SetFont($font, '', 8);

                    $montoTotal = 0;
                    foreach ($data as $d){
                        $fpdf->Cell(17, 8, utf8_decode('CBPIC'.$d->id), 1, 0, 'C');
                        $fpdf->Cell(20, 8, Carbon::createFromFormat('Y-m-d H:i:s', $d->created_at)->format('Y/m/d') , 1, 0, 'C');
                        $fpdf->Cell(53, 8, utf8_decode(mb_strimwidth($d->ic_nombre_benef,0,27)), 1, 0, 'C');
                        $fpdf->Cell(50, 8, utf8_decode(mb_strimwidth($d->ic_ordenante, 0, 25)), 1, 0, 'C');
                        $fpdf->Cell(35, 8, $d->ic_moneda. ' '.number_format($d->ic_monto, 2,'.',','), 1, 0, 'C');
                        $fpdf->Cell(25, 8, number_format($d->ic_comision, 2,'.',','), 1, 0, 'C');
                        $status = $d->ic_status;
                        switch ($status){
                            case '1':
                                $fpdf->Cell(0, 8, utf8_decode('Notificado'), 1, 0, 'C');
                                break;
                            case '2':
                                $fpdf->Cell(0, 8, utf8_decode('En revision'), 1, 0, 'C');
                                break;
                            case '3':
                                $fpdf->Cell(0, 8, utf8_decode('Rechazado'), 1, 0, 'C');
                                break;
                            case '4':
                                $fpdf->Cell(0, 8, utf8_decode('Ejecutado'), 1, 0, 'C');
                                break;
                            case '5':
                                $fpdf->Cell(0, 8, utf8_decode('Liberado por banco'), 1, 0, 'C');
                                break;
                            case '6':
                                $fpdf->Cell(0, 8, utf8_decode('Enviado al Core'), 1, 0, 'C');
                                break;
                        }
                        $fpdf->Ln();

                        $montosTotalMonedas[$d->ic_moneda] += ($d->ic_monto);
                    }


                    foreach($montosTotalMonedas as $kMoneda => $vTotal){
                        if($vTotal > 0){
                            $fpdf->Cell(17, 8, utf8_decode(''), 0, 0, 'C');
                            $fpdf->Cell(20, 8, utf8_decode(''), 0, 0, 'C');
                            $fpdf->Cell(53, 8, utf8_decode(''), 0, 0, 'C');
                            $fpdf->SetTextColor(255, 255, 255);
                            $fpdf->Cell(50, 8, utf8_decode("MONTO TOTAL"), 1, 0, 'C', 1);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(35, 8, $kMoneda." ".number_format($vTotal, 2, ',', '.'), 1, 0, 'C');
                            $fpdf->Cell(0, 8, utf8_decode(''), 0, 0, 'C');
                            $fpdf->SetFont($font, '', 8);
                            $fpdf->Ln();
                        }
                    }

                }else{

                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->SetFillColor(224, 224, 224);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(0, 8, utf8_decode('NO HAY DATA CON LOS FILTROS SELECCIONADOS'), 0, 0, 'C');
                }

                $fpdf->Output('I', "TransferenciasIncoming.pdf", true);

            } else {
                if (count($data) != 0) {
                    //Si hay bancos se recorren todos y se separan por el tipo de moneda
                    $i = 0;
                    $solicitudes = [];
                    $montoTotal = 0;

                    $today = \Illuminate\Support\Carbon::now()->isoFormat('MMMM D, YYYY');
                    $tmp = "";
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>$today</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>".utf8_decode('Reporte De Transferencias Incoming por Banco: '). " ". $banco->per_sncorto."</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>Referencia</th>");
                    $tmp .= sprintf("<th>Fecha</th>");
                    $tmp .= sprintf("<th>Beneficiario</th>");
                    $tmp .= sprintf("<th>Ordenante</th>");
                    $tmp .= sprintf("<th>Moneda</th>");
                    $tmp .= sprintf("<th>Monto </th>");
                    $tmp .= sprintf("<th>Comision </th>");
                    $tmp .= sprintf("</tr>");

                    foreach ($data as $tran) {
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>CBPIC{$tran->id}</td>");
                        $tmp .= sprintf("<td>$tran->created_at</td>");
                        $tmp .= sprintf("<td>$tran->ic_nombre_benef</td>");
                        $tmp .= sprintf("<td>$tran->ic_ordenante</td>");
                        $tmp .= sprintf("<td>$tran->ic_moneda</td>");
                        $tmp .= sprintf("<td>$tran->ic_monto</td>");
                        $tmp .= sprintf("<td>$tran->ic_comision</td>");
                        $tmp .= sprintf("</tr>");

                        $i++;

                        $montosTotalMonedas[$tran->ic_moneda] += ($tran->ic_monto);
                    }

                    foreach($montosTotalMonedas as $kMoneda => $vTotal){
                        if($vTotal > 0){
                            $tmp .= sprintf("<tr>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td></td>");
                            $tmp .= sprintf("<td>MONTO TOTAL {$kMoneda}</td>");
                            $tmp .= sprintf("<td>{$vTotal}</td>");
                            $tmp .= sprintf("</tr>");
                        }
                    }

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Transferencias_Incoming') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                } else {
                    set_excel('TransferenciasIncoming.xls');
                    return 'NO HAY DATA CON LOS FILTROS SELECCIONADOS.';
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
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }


    function searchSwift(Request $request)
    {

        try {
            if (!isset($request->data))
                return response()->json(['ok' => false]);


            $abaSwift = TJuridicoCanalesTransferencia::where('CODIGOBANCO', 'LIKE', '%' . $request->data . '%')
                ->where('fhasta',Utils::FNCFHASTA())
                ->with('person')->limit(500)->get();

            return response()->json(['ok' => true, 'data' => $abaSwift]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false]);
        }
    }

    public function getBancosBeneficiariosByCmoneda(Request $request, $cmoneda){
        try{
            $bancos = Cuentas::select('CCUENTA', 'NOMBRECUENTA', 'CMONEDA')->where('CPERSONA_CLIENTE', '2')
                ->where('CESTATUSCUENTA','002')
                ->whereBetween('CGRUPOPRODUCTO',['90','92'])
                ->where('FHASTA', Utils::FNCFHASTA())
                //->where('CMONEDA', $cmoneda)
                ->get();
            return response()->json(['ok' => true, 'data' => $bancos]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false]);
        }
    }

    public function ver(Fpdf $fpdf, $id){
        try {

            $data = incoming::find($id);
            $country = tbl_itt_pais::where('zpa_scodigo',$data->ic_pais_ord)->first();

            $fpdf->AddPage('');
            $fpdf->SetAutoPageBreak(true, 20);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);
            $font = 'Arial';

            $fpdf->SetFont($font, 'B', 12);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(30);

            $fpdf->SetFont($font, 'B', 18);
            $fpdf->Cell(0, 10, utf8_decode("Transferencias Incoming  Ref. CBPIC". $data->id ), 0, 0, "C");
            $fpdf->Ln(13);


            $fpdf->SetFont($font, 'B', 12);
            $fpdf->SetFillColor(8, 54, 103);

            $fpdf->SetTextColor(255, 255, 255);
            $fpdf->Cell(0, 8, utf8_decode('Beneficiario'), 1, 0, 'L', 1);
            $fpdf->Ln();
            $fpdf->Ln();


            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont($font, '', 10);

            $fpdf->Cell(40, 8, utf8_decode('Nombre del Cliente: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->ic_nombre_cli)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Cuenta: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode($data->ic_cuenta_cli), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Banco Corresponsal: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->ic_bco_benef)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Moneda: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode($data->ic_moneda), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Monto: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, number_format($data->ic_monto, 2,',','.'), 0, 0, 'L', 0);

            $fpdf->Ln();
            $fpdf->Ln();

            $fpdf->SetFont($font, 'B', 12);
            $fpdf->SetTextColor(255, 255, 255);
            $fpdf->Cell(0, 8, utf8_decode('Ordenante'), 1, 0, 'L', 1);
            $fpdf->Ln();
            $fpdf->Ln();

            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont($font, '', 10);

            $fpdf->Cell(40, 8, utf8_decode('Nombre de ordenante: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->ic_ordenante)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Pais ordenante: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($country->zpa_snombre)), 0, 0, 'L', 0);
            $fpdf->Ln();
            $fpdf->Cell(40, 8, utf8_decode('Banco originador: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->ic_bco_origen)), 0, 0, 'L', 0);
            $fpdf->Ln();
            $fpdf->Cell(40, 8, utf8_decode('Referencia: '), 0, 0, 'L', 0);
            $fpdf->MultiCell(0, 8, utf8_decode($data->ic_concepto), 0, 'L');
            $fpdf->Ln();

            $fpdf->Output('I', "TransferenciasIncoming.pdf", true);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false]);
        }
    }

    public function enviar_view(Request $request){
        try {

            $idsParam = $request->input('ids');
            $ids = $idsParam ? explode(',', $idsParam) : [];

            $incomings = [];
            $countries = [];
            $bancoCoreHabilitado = [];
            $i = 0;
            foreach($ids as $id){
                $incoming = incoming::find($id);
                $incomings[$i] = $incoming;
                $countries[$i] = tbl_itt_pais::where('zpa_scodigo',$incoming->ic_pais_ord)->first();

                $habilitado = false;
                if($incoming->ic_bco_benef_id != null){
                    $cuentaCore = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                        ->where('CCUENTA',$incoming->ic_bco_benef_id)
                        ->where('CESTATUSCUENTA','002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();
                    if($cuentaCore != null){
                        $habilitado = true;
                        $monedaCoincide = ($cuentaCore->cmoneda == $incoming->ic_moneda);
                    }
                }
                $bancoCoreHabilitado[$i] = [
                    'incomingId' => $id,
                    'habilitado' => $habilitado
                ];
                $i++;
            }

            $title = $i > 1 ?
                'Enviar transacciones de Incoming al Core Bancario' :
                'Enviar transacicón de Incoming al Core Bancario';

            Utils::MakeLog(
                "Incoming", 'Vista previa de envío de transferencia de incoming',
                "El ususario ingresó a la modal de envío de incomings IDs: {$idsParam}",
                Auth::user()->id
            );

            return view('mods.incoming.frmEnviar', compact('title', 'incomings', 'countries', 'bancoCoreHabilitado'));
        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false]);
        }
    }

    /**
     * consumo de template 2075 y 2085. Que son, solicitud y envío
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function autorizar_incoming(Request $request){
        try {
            $ids = $request->input('ids', []);
            $messages = [];
            $i = 0;
            foreach($ids as $id){
                $envioExitoso = false;
                $incoming = incoming::find($id);

                $cuentaCore = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                    ->where('CCUENTA',$incoming->ic_bco_benef_id)
                    ->where('CESTATUSCUENTA','002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                // if($cuentaCore != null && $incoming->ic_core == 0){
                //if($cuentaCore != null && $incoming->status != Constants::ESTATUS_INCOMING_EJECUTADO){
                if ($cuentaCore != null && $incoming->status != Constants::ESTATUS_INCOMING_EJECUTADO && $incoming->ic_core != 1){
                    $response = UCIRest::autorizar_incoming($id);
                    $msg = $response['message'];
                    $envioExitoso = $response['ok'];
                }else{
                    $msg = 'Esta transaccion ya fue Ejecutada en el core.';
                }
                $incoming = incoming::find($id);
                $messages[$i] = [
                    'incomingId' => "CBPIC{$incoming->id}",
                    'msg' => $msg,
                    'envioExitoso' => $envioExitoso,
                    'status' => $incoming->ic_status
                ];
                $i++;
            }

            Utils::MakeLog(
                "Incoming", 'Finalizó proceso de envío de transferencia de incoming',
                "El ejecutó el envío de incomings IDs: ".(implode(',', $ids))."",
                Auth::user()->id
            );

            return response()->json(['ok'=>true,'messages'=>$messages]);
        }catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false]);
        }
    }

}
