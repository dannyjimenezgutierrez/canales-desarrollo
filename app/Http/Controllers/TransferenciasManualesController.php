<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Regex;
use App\Extentions\UCIRest;
use App\Extentions\Utils;
use App\Mail\TransfersInternal;
use App\Models\adm_carteras;
use App\Models\aud_transf;
use App\Models\bloqueo_cuenta;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\Persona;
use App\Models\Productos;
use App\Models\Saldos;
use App\Models\tb_parametros;
use App\Models\tbl_benef_transf;
use App\Models\tbl_itt_pais;
use App\Models\tbl_itt_personas;
use App\Models\tbl_sol_transf;
use App\Models\TJuridicoCanalesTransferencia;
use App\Models\TtarifarioCuenta;
use App\Models\TtarifarioProducto;
use App\users_transfers_status;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Pusher\Pusher;
use Yajra\DataTables\DataTables;

class TransferenciasManualesController extends Controller
{

    public $title;
    public $description;
    public $privileges = [];

    public $modulo = "TransferenciasManuales";
    public $conexion = 'Quadrahosting_sqlserver';

    public $monedas = [
        'USD' => 'USD',
        'EUR' => 'EUR',
        'GBP' => 'GBP'
    ];

    function __construct()
    {
        $this->title = 'Transferencias Manuales';
        $this->description = 'Listado de transferencias del banco';
        $this->privileges['status'] = false;
        $this->privileges['autorizar'] = false;
        $this->privileges['rechazar'] = false;
        $this->privileges['compliance'] = false;
        $this->privileges['modificar'] = false;
        $this->privileges['borrar'] = false;
        $this->privileges['ver'] = true;
        $this->privileges['ver_txt'] = true;
        $this->privileges['historico'] = true;
        $this->privileges['soportes'] = false;
        $this->privileges['corresponsal'] = true;
        $this->privileges['ver historico'] = true;
        $this->privileges['wire_request'] = true;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {

            $title = $this->title;
            $description = $this->description;
            $privileges = $this->privileges;

            $user = Auth::user();

            $resumen = [];
            $fecha = Carbon::now()->format('Y-m-d') . " 00:00";
            $data = tbl_sol_transf::where('tran_fch_sol', '>=', $fecha)->get();
            foreach ($data as $datum) {
                @$resumen[$datum->tran_moneda]['total'] += $datum->tran_monto;
                @$resumen[$datum->tran_moneda]['items'][] = $datum->tran_monto;
            }

            $status = [
                "Registrada" => "0",
                "Confirmada" => "1",
                "Compliance" => "C",
                "Ejecutada" => "A",
                "Rechazada" => "X",
                "En proceso" => "6",
                "En revision" => "K",
                "Pendiente por enviar" => "Q",
                "Pendiente de aprobacion" => "8",
                "Pendiente por autorizar" => "5",
                "Pendiente por ejecutar" => "4",
                "No Procesado" => "N",
                "Autorizado" => "T",
                "Lista para enviar " => "L",
                "Pendiente por soporte" => "S",
                "Débito en proceso " => "O",
                "Debitado core" => "P",
            ];

            $data = users_transfers_status::where('user_id', $user->id)->where('activo', true)->get();
            $data_status = [];
            foreach ($data as $datum) {
                foreach ($status as $label => $value)
                    if ($value == $datum->status)
                        $data_status[$label] = $value;
            }

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $pending = tbl_sol_transf::whereIn('tran_status', [
                Constants::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_AUTORIZAR, Constants::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_EJECUTAR
            ])->get();
            $pending = count($pending);

            $monedas = $this->monedas;

            Utils::MakeLog($this->modulo, 'Ingreso al index', 'El usuario ingreso al index de trx manuales', Auth::user()->id);
            return view(
                'mods.transferenciasManuales.index',
                compact(
                    'title', 'description', 'privileges', 'resumen', 'data_status',
                    'countries', 'pending', 'monedas'
                )
            );
        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error index', 'Error en index de trx manuales:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Ha ocurrido un error');
        }
    }

    /**
     * Trabajo para interactuar con datatable en forma de ajax
     */
    public function records(Request $request)
    {
        try {
            $primerasAuditorias = DB::table('aud_transf')
                ->select('transferencia_id', 'user_name', 'created_at')
                ->whereIn('id', function($query) {
                    $query->select(DB::raw('MIN(id)'))
                        ->from('aud_transf')
                        ->groupBy('transferencia_id');
                });

            $model = tbl_sol_transf::select(DB::raw('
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
                cmu_sol_transf.canal_origen,
                cmu_sol_transf.tipo_uso,
                cmu_sol_transf.tconceptos_id,
                cmu_sol_transf.tconceptos_nombre,
                cmu_sol_transf.tcuenta_nostro_id,
                cmu_sol_transf.tcuenta_nostro_nombre

            '))
                ->with('aud_T')
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                ->leftJoinSub($primerasAuditorias, 'audit', function ($join) {
                    $join->on('cmu_sol_transf.tran_cod', '=', 'audit.transferencia_id');
                })
                ->where('canal_origen', Constants::TRANSFERENCIA_ORIGEN_CANALES)
                ->whereDate('cmu_sol_transf.created_at', Carbon::today());

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('cmu_sol_transf.tran_fch_valor', '>=', $desde->format('Y-m-d'));
            }

            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('cmu_sol_transf.tran_fch_valor', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('cmu_sol_transf.tran_fch_valor', '<=', $hasta->format('Y-m-d'));
                }
            }

            switch (Auth::user()->id) {
                case 4: //Carmelo
                case 5: // DanielDG
                case 6: // Garlina
                case 10: // Valery
                    break;
                default:
                    $model->whereRaw("(tran_cod_cli not in ('" . env('DDDSSI2') . "'))")
                        ->whereRaw("(tran_benef_nomb not like '%" . env('DDDSSCCL2') . "%')");
                    break;
            }

            $model->where('cmu_sol_transf.tran_status', '!=', '9');

            if ($request->fechaValor != null) {
                $fechaValor = Carbon::createFromFormat("d.m.Y", $request->fechaValor);
                $model->whereBetween('tran_fch_valor', [$fechaValor->format('Y-m-d')." 00:00:00", $fechaValor->format('Y-m-d')." 23:59:59"]);
            }

            if ($request->columns[4]["search"]["value"] != null) {
                $model->where('audit.user_name', 'like', '%' . $request->columns[4]["search"]["value"] . '%');
            }

            return DataTables::of($model)
                ->addColumn('creadoPor', function($mainModel) {
                    $audTransf = aud_transf::where('transferencia_id', $mainModel->tran_cod)->orderBy('created_at', 'asc')->first();
                    return $audTransf ? $audTransf->toArray() : null;
                })
                ->make();

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error records', 'Error en la consulta records datatable de trx manuales:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            return response()->json("Error en el servidor");
        }
    }

    public function formInternal()
    {
        try {
            $title='Transferencias Internas';
            $route=route('transferManual.saveInternal');
            $requestDate = Carbon::now();
            $valueDate = $this->getFechaValor();

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $cuentasGastosAdministrativos = $parametroGastoAdministrativo->valor->CPERSONA_CLIENTE;

            Utils::MakeLog($this->modulo, 'formInternal', 'El usuario ingresó en el formulario de trx manual interna' , Auth::user()->id);
            return view('mods.transferenciasManuales.formInternal', compact('title', 'route','requestDate','valueDate','cuentasGastosAdministrativos'));
        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formInternal', 'Error en formulario de trx manual interna:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die("Error en el servidor");
        }
    }

    public function confirmExistingDataFromInternalBen(Request $request)
    {
        try{

            // Validaciones

            if ($request->has('monto')) {
                $montoLimpio = str_replace(',', '', $request->monto);
                $request->merge(['monto' => $montoLimpio]);
            }

            $validator = Validator::make($request->all(), [
                'cliente' => [
                    'required_unless:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'cuentas' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        if($request->is_gasto_administrativo == 1){
                            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
                            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                                if($c->ccuenta == $value){
                                    return;
                                }
                            }
                            $fail('Cuenta para gasto administrativo no existe');
                            return;
                        } else {
                            $user = Persona::where('CPERSONA', $request->cliente)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$user) {
                                $fail('Cliente no existe');
                                return;
                            }
                            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                                ->where('CCUENTA',$value)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$from) {
                                $fail('Cuenta origen no pertenece al cliente');
                                return;
                            }
                        }

                    }
                ],
                'cliente_beneficiario' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $cliente = DB::connection("oracle")->select('
                            SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion,
                                CU.CCUENTA as ccuenta, CU.NOMBRECUENTA as nombrecuenta, CU.CMONEDA as cmoneda, CU.CSUBSISTEMA as csubsistema,
                                CU.CGRUPOPRODUCTO as cgrupoproducto, CU.CPRODUCTO as cproducto, CU.CMONEDA as cmoneda
                            FROM TPERSONA PER
                            INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                            WHERE CU.CSUBSISTEMA = \'04\'
                                AND CU.CGRUPOPRODUCTO IN (\'01\', \'02\', \'03\', \'04\')
                                AND CU.CESTATUSCUENTA = \'002\'
                                AND CU.CCUENTA = \''.$value.'\'
                        ');
                        if (!$cliente) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'concepto' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $concepto = DB::connection("oracle")->select('
                            SELECT
                                trd.cconcepto as cconcepto
                            FROM
                                ttransaccionrubrosdefinicion trd
                            INNER JOIN
                                tconceptos tc ON trd.cconcepto = tc.cconcepto
                            WHERE
                                trd.csubsistema = \'04\'
                                AND trd.ctransaccion = \'6041\'
                                AND trd.categoria = \'DEPVEF\'
                                AND tc.FHASTA = FNCFHASTA()
                                AND tc.cconcepto = \''.$value.'\'
                        ');
                        if (!$concepto) {
                            $fail('Concepto no existe');
                            return;
                        }
                    }
                ],
                'benef' => [
                    'required_unless:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        if($request->is_gasto_administrativo == 1){
                            return;
                        } else {
                            if ($value != 'new') {
                                if (!tbl_benef_transf::where('benef_cod', $value)->first()) {
                                    $fail('Beneficiario no existe en el directorio');
                                }
                            }
                        }
                    }
                ],

                'benef_benef_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:100'
                ],
                'benef_benef_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:500'
                ],
                'benef_benef_mail' => [
                    'nullable',
                    'email',
                    'max:100'
                ],
                'benef_benef_cta' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:50',
                    function ($attribute, $value, $fail) use ($request) {
                        if ($request->benef == 'new'){

                            $cuenta = Cuentas::where('CCUENTA',$value)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$cuenta) {
                                $fail('Cuenta no existe');
                                return;
                            }

                            $user = Persona::where('CPERSONA', $request->cliente)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$user) {
                                $fail('Cliente no existe');
                                return;
                            }
                            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                                ->where('CCUENTA',$request->cuentas)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if ($cuenta->cmoneda != $from->cmoneda) {
                                $fail("Cuenta no es moneda {$from->cmoneda}");
                                return;
                            }

                            $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();
                            if(!is_null($clienteAcceso)){
                                $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)
                                    ->where('car_cb_cuenta', $clienteAcceso->acceso_cta)
                                    ->first();
                                if(!is_null($carteraCliente)){
                                    $existingBenef = tbl_benef_transf::where('benef_benef_cta', $value)
                                        ->where('benef_cod_cli', $carteraCliente->car_icliente)
                                        ->first();
                                    if ($existingBenef){
                                        $fail("Cuenta ya se encuentra asociada a otro beneficiario: {$existingBenef->benef_benef_nomb}");
                                        return;
                                    }
                                }
                            }else{
                                $persona_core = Persona::where('CPERSONA', $request->cliente)
                                    ->where('FHASTA', Utils::FNCFHASTA())->first();
                                $persona_ebanking = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                                    ->first();
                                if (!is_null($persona_ebanking)) {
                                    $existingBenef = tbl_benef_transf::where('benef_benef_cta', $value)
                                        ->where('benef_cod_cli', $persona_ebanking->per_icodigo )
                                        ->first();
                                    if ($existingBenef){
                                        $fail("Cuenta ya se encuentra asociada a otro beneficiario: {$existingBenef->benef_benef_nomb}");
                                        return;
                                    }
                                }
                            }
                        }
                    }
                ],
                'monto' => 'required|numeric|min:0.01',
                'rDate' => 'required|date',
                'vDate' => 'required|date|after_or_equal:rDate',
                'memo' => 'required|string|max:255',
            ],[
                'cliente.required_unless' => 'Cliente es requerido',
                'cuentas.required' => 'La cuenta es requerida',
                'cliente_beneficiario.required_if' => 'Beneficiario es requerido',
                'concepto.required_if' => 'Concepto es requerido',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto inválido',
                'monto.min' => 'Monto debe ser mayor a cero',
                'rDate.required' => 'Requerida',
                'rDate.date' => 'Debe ser una fecha válida.',
                'vDate.required' => 'Requerida',
                'vDate.date' => 'Debe ser una fecha válida',
                'vDate.after_or_equal' => 'Debe ser igual o mayor a la fecha de solicitud',
                'memo.required' => 'Descripción es requerida',
                'memo.string' => 'Descripción es inválida',
                'memo.max' => 'Descripción es muy larga',
                'benef.required_unless' => 'El beneficiario es requerido',
                'benef_benef_nomb.required_if' => 'El beneficiario es requerido',
                'benef_benef_nomb.string' => 'El beneficiario es inválido',
                'benef_benef_nomb.regex' => 'El beneficiario es inválido',
                'benef_benef_nomb.max' => 'El beneficiario es muy largo',
                'benef_benef_dir.required_if' => 'La dirección es requerida',
                'benef_benef_dir.string' => 'La dirección es inválida.',
                'benef_benef_dir.regex' => 'La dirección es inválida',
                'benef_benef_dir.max' => 'La dirección es muy larga',
                'benef_benef_mail.email' => 'Debe ser un correo válido.',
                'benef_benef_mail.max' => 'No debe ser mayor a 100 caracteres',
                'benef_benef_cta.required_if' => 'Obligatoria cuando se crea uno nuevo',
                'benef_benef_cta.string' => 'Cuenta de benefiario es inválida',
                'benef_benef_cta.regex' => 'Cuenta de benefiario es inválida',
                'benef_benef_cta.max' => 'Cuenta de benefiario es muy larga',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $is_gasto_administrativo = $request->is_gasto_administrativo;

            // !!! Skip de todo el proceso cuando es gasto administrativo
            if($is_gasto_administrativo == 1){
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', 'Ok, flujo trx manual interna de tipo Gasto Administrativo', Auth::user()->id);
                return response()->json(['ok' => true]);
            }

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;

            $data = $request;

            $user = Persona::where('CPERSONA', $request->cliente)
                ->where('FHASTA', Utils::FNCFHASTA())->first();
            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            if ($request->benef != 'new') {

                // $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
                $portafolio = adm_carteras::where('car_cb_cuenta', $from->ccuenta)->first();

                if (is_null($portafolio)) {
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Portafolio de cliente no existe. adm_carteras.car_cb_cuenta:{$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => 'Portafolio de cliente no existe'], 422);
                }
            }

            $cuenta = $data->benef_benef_cta;
            if ($request->benef != 'new') {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
                $cuenta = $to->benef_benef_cta;
            }


            $existe = Cuentas::where('CCUENTA', $cuenta)->first();

            if (is_null($existe)) {


                $user = Auth::user();

                $cuentas = Cuentas::where('CPERSONA_CLIENTE', $user->acceso_cod_cli)
                    ->whereIn('cestatuscuenta', ['002'])
                    ->where('fhasta', Utils::FNCFHASTA())
                    ->get();

                $carteraCliente = adm_carteras::where('car_cb_cliente', $user->acceso_cod_cli)
                    ->where('car_cb_cuenta', $user->acceso_cta)
                    ->first();

                $addressList = tbl_benef_transf::where('benef_cod_cli', $carteraCliente->car_icliente)
                    ->where("benef_bco1_nomb", "LIKE", "%COMPASS%")
                    ->get();

                $blSaldo = [];
                $blocki = 0;
                $cobro = 0;

                foreach ($cuentas as $cuento) {

                    $solicitude = tbl_sol_transf::where('tran_ccuenta', $cuento->ccuenta)
                        ->whereIn('tran_status', [
                            Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                            Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                            Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                        ])
                        ->get();

                    foreach ($solicitude as $sol) {

                        if ($sol->tran_tipo_transf == 'I') {

                            $comision = TtarifarioCuenta::where('ccuenta', $cuento->ccuenta)
                                ->where('ctransaccion', 6042)
                                ->where('rubro', 4)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();

                            if ($comision == null || count($comision) == 0) {

                                $comision = TtarifarioProducto::where('cproducto', $cuento->cproducto)
                                    ->where('ctransaccion', 6042)
                                    ->where('cgrupoproducto', $cuento->cgrupoproducto)
                                    ->where('csubsistema_cuenta', $cuento->csubsistema)
                                    ->where('cestatuscuenta', '002')
                                    ->where('FHASTA', Utils::FNCFHASTA())
                                    ->get();
                                foreach ($comision as $comi) {

                                    if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {


                                        if (is_null($comi->porcentaje)) {
                                            $cobro = $comi->cobromaximo;
                                        } else {
                                            $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                        }
                                    }
                                }
                            }

                        } else {

                            $comision = TtarifarioCuenta::where('ccuenta', $cuento->ccuenta)
                                ->where('ctransaccion', 2083)
                                ->where('rubro', 4)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();

                            if ($comision == null) {

                                $comision = TtarifarioProducto::where('cproducto', $cuento->cproducto)
                                    ->where('ctransaccion', 2083)
                                    ->where('cgrupoproducto', $cuento->cgrupoproducto)
                                    ->where('csubsistema_cuenta', $cuento->csubsistema)
                                    ->where('cestatuscuenta', '002')
                                    ->where('FHASTA', Utils::FNCFHASTA())
                                    ->get();
                                foreach ($comision as $comi) {

                                    if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                        if (is_null($comi->porcentaje)) {
                                            $cobro = $comi->cobromaximo;
                                        } else {
                                            $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                        }
                                    }
                                }
                            }

                            if ($user->acceso_comision_ext == 0) {
                                if ($sol->tran_monto >= 6300) {
                                    $cobro = 0;
                                    $cobro = ($sol->tran_monto * 0.03);
                                }
                            }

                        }

                        $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

                    }

                    $blSaldo[$cuento->ccuenta] = [
                        'saldo_bloqueado' => $blocki,
                    ];

                    $blocki = 0;

                }
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Cuenta no existe en nuestros registros. Acceso usuario: {$user->acceso_cod_cli}", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta no existe en nuestros registros.'], 422);
            }

            if($existe->cmoneda != $from->cmoneda){
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Validación, La moneda de origen debe ser igual a la moneda de destino. Cuenta en cuestión: {$request->cuentas} {$from->cmoneda}", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'La moneda de origen debe ser igual a la moneda de destino.'], 422);
            }

            if ($from != null) {

                //En caso que el beneficiario, sea manual
                if ($request->benef != 'new') {

                    $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                    //Nombre del beneficiario
                    $data->benef_benef_nomb = $to->benef_benef_nomb;
                    $data->benef_benef_dir = $to->benef_benef_dir;
                    $data->benef_benef_mail = $to->benef_benef_mail;
                    $data->benef_benef_rif = $to->benef_benef_rif;
                    $data->benef_benef_cta = $to->benef_benef_cta;
                    //Informacion del banco beneficiario
                    $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                    $data->benef_bco1_dir = $to->benef_bco1_dir;
                    $data->benef_bco1_pais = $to->benef_bco1_pais;
                    $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                    $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                    $data->benef_bco1_cta = $to->benef_bco1_cta;
                    $data->benef_bco1_iban = $to->benef_bco1_iban;
                    $data->benef_bco1_aba = $to->benef_bco1_aba;
                    $data->benef_bco1_swift = $to->benef_bco1_swift;
                    //Informacion del banco intermedio
                    $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                    $data->benef_bco2_dir = $to->benef_bco2_dir;
                    $data->benef_bco2_pais = $to->benef_bco2_pais;
                    $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                    $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                    $data->benef_bco2_aba = $to->benef_bco2_aba;
                    $data->benef_bco2_swift = $to->benef_bco2_swift;

                } else {
                    //Informacion del banco beneficiario
//                $data->benef_cod = Utils::FMMax_Cod_ITT('benef_cod', 'cmu_benef_transf');
                    $data->benef_bco1_nomb = "COMPASS BANK & TRUST CORPORATION";
                    $data->benef_bco1_dir = "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMO]      i8NWEALTH OF DOMINICA";
                    $data->benef_bco1_pais = "DOMI";
                    $data->benef_bco1_ciudad = "ROSEAU";
                    $data->benef_bco1_zipcode = "00109-8000";
                    $data->benef_bco1_cta = $data->benef_benef_cta;
                    $data->benef_bco1_iban = "";
                    $data->benef_bco1_aba = "";
                    $data->benef_bco1_swift = "";
                }

                $cobro = 0;

                //Cobro de Comision..
                $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                    ->where('ctransaccion', 6042)
                    ->where('rubro', 4)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                if ($comision == null || count($comision) == 0) {

                    $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                        ->where('ctransaccion', 6042)
                        ->where('cgrupoproducto', $from->cgrupoproducto)
                        ->where('csubsistema_cuenta', $from->csubsistema)
                        ->where('cestatuscuenta', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                } else {
                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                }

                $amount = $amount + $this->aplicarCobroComision($cobro);

                //Calculo de saldo Bloqueado acumulado

                $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'DEPVEF')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                $blocki = 0;

                $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                    ->whereIn('tran_status', [
                        Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                        Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                        Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                    ]) //registrada
                    ->get();

                foreach ($solicitude as $sol) {

                    if ($sol->tran_tipo_transf == 'I') {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 6042)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();

                        if ($comision == null || count($comision) == 0) {
                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 6042)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }

                    } else {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 2083)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();

                        if ($comision == null) {
                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 2083)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }

                        if ($user->acceso_comision_ext == 0) {
                            if ($sol->tran_monto >= 6300) {
                                $cobro = 0;
                                $cobro = ($sol->tran_monto * 0.03);
                            }
                        }
                    }

                    $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

                }

                $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);

                if (floatval($blocki) > 0 && floatval($blocki) >= $saldoMonedaCuenta) {
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Validación, Saldo insuficiente por balance bloqueado. Cuenta: {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => 'Saldo insuficiente por balance bloqueado.'], 422);
                }

                $saldoTotal = $saldoMonedaCuenta - $blocki;
                if ($amount > $saldoTotal) {

                    $sobregiro = \App\Models\Saldos::where('CCUENTA', $from->ccuenta)
                        ->where('CATEGORIA', 'AUTSOC')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    $invalid = false;
                    $invalidMsg = "";
                    if(isset($sobregiro)){
                        if( $sobregiro->saldomonedacuenta <= 0){
                            $invalid = true;
                            $invalidMsg = 'Sobregiro (saldomonedacuenta).';
                        }
                        $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                        if($amount > $saldoTotal){
                            $invalid = true;
                            $invalidMsg = 'Sobregiro (saldo total).';
                        }
                    }else{
                        $invalid = true;
                        $invalidMsg = 'Saldo insuficiente.';
                    }

                    if($invalid){
                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Validación, {$invalidMsg}. Cuenta: {$from->ccuenta}", Auth::user()->id);
                        return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                    }

                }

                $amount2 = $amount;

                $amount = 0;
                $amount = preg_replace('/[^0-9]/', '', $request->monto);
                $amount = $amount / 100;

                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromInternalBen', "Ok, Flujo confirmación trx manual interna", Auth::user()->id);
                return response()->json(['ok' => true]);

            }

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmExistingDataFromInternalBen', 'Error en confirmación de data de formulario de trx manual interna:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formInternalConfirm(Request $request)
    {
        try {

            $data = $request;

            $userLogged = Auth::user();

            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;

            if ($from != null) {

                //En caso que el beneficiario existente
                if ($request->benef != 'new') {
                    $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                    //Nombre del beneficiario
                    $data->benef_benef_nomb = $to->benef_benef_nomb;
                    $data->benef_benef_dir = $to->benef_benef_dir;
                    $data->benef_benef_mail = $to->benef_benef_mail;
                    $data->benef_benef_rif = $to->benef_benef_rif;
                    $data->benef_benef_cta = $to->benef_benef_cta;
                    //Informacion del banco beneficiario
                    $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                    $data->benef_bco1_dir = $to->benef_bco1_dir;
                    $data->benef_bco1_pais = $to->benef_bco1_pais;
                    $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                    $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                    $data->benef_bco1_cta = $to->benef_bco1_cta;
                    $data->benef_bco1_iban = $to->benef_bco1_iban;
                    $data->benef_bco1_aba = $to->benef_bco1_aba;
                    $data->benef_bco1_swift = $to->benef_bco1_swift;
                    //Informacion del banco intermedio
                    $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                    $data->benef_bco2_dir = $to->benef_bco2_dir;
                    $data->benef_bco2_pais = $to->benef_bco2_pais;
                    $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                    $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                    $data->benef_bco2_aba = $to->benef_bco2_aba;
                    $data->benef_bco2_swift = $to->benef_bco2_swift;
                }

                $cobro = 0;

                //Cobro de Comision..
                $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                    ->where('ctransaccion', 6042)
                    ->where('rubro', 4)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                if ($comision == null || count($comision) == 0) {

                    $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                        ->where('ctransaccion', 6042)
                        ->where('cgrupoproducto', $from->cgrupoproducto)
                        ->where('csubsistema_cuenta', $from->csubsistema)
                        ->where('cestatuscuenta', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    foreach ($comision as $comi) {

                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                } else {

                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                }

                $amount = $amount + $this->aplicarCobroComision($cobro);

                //Calculo de saldo Bloqueado acumulado

                $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'DEPVEF')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                $blocki = 0;

                $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                    ->whereIn('tran_status', [
                        Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                        Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                        Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                    ]) //registrada
                    ->get();

                foreach ($solicitude as $sol) {

                    if ($sol->tran_tipo_transf == 'I') {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 6042)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();


                        if ($comision == null || count($comision) == 0) {

                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 6042)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {

                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {

                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }

                                }
                            }
                        }

                    } else {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 2083)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();

                        if ($comision == null) {

                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 2083)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {

                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {

                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }

                        if ($user->acceso_comision_ext == 0) {
                            if ($sol->tran_monto >= 6300) {
                                $cobro = 0;
                                $cobro = ($sol->tran_monto * 0.03);
                            }
                        }

                    }

                    $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

                }

                $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);

                if (floatval($blocki) > 0 && floatval($blocki) >= $saldoMonedaCuenta) {
                    Utils::MakeLog($this->modulo, 'Procesamiento en formInternalConfirm', "Validación, Saldo insuficiente por balance bloqueado. Cuenta: {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => 'Saldo insuficiente por balance bloqueado.'], 422);
                }

                $saldoTotal = $saldoMonedaCuenta - $blocki;
                if ($amount > $saldoTotal) {

                    $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                        ->where('CATEGORIA', 'AUTSOC')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    $invalid = false;
                    $invalidMsg = "";
                    if(isset($sobregiro)){
                        if( $sobregiro->saldomonedacuenta <= 0){
                            $invalid = true;
                            $invalidMsg = 'Sobregiro (saldomonedacuenta).';
                        }
                        $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                        if($amount > $saldoTotal){
                            $invalid = true;
                            $invalidMsg = 'Sobregiro (saldo total).';
                        }
                    }else{
                        $invalid = true;
                        $invalidMsg = 'Saldo insuficiente.';
                    }

                    if($invalid){
                        Utils::MakeLog($this->modulo, 'Procesamiento en formInternalConfirm', "Validación, {$invalidMsg}. Cuenta: {$from->ccuenta}", Auth::user()->id);
                        return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                    }

                }

                $amount2 = $amount;

                $producto = Productos::where('CPRODUCTO', $from->cproducto)
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $amount = 0;
                $amount = preg_replace('/[^0-9]/', '', $request->monto);
                $amount = $amount / 100;

            }

            $title='Confirmación de Transferencia Interna';

            $cobro = $this->aplicarCobroComision($cobro ?? 0);

            Utils::MakeLog($this->modulo, 'formInternalConfirm', 'Ok, flujo ingreso formulario de confirmación de trx manual interna' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formInternalConfirm',
                compact(
                    'title', 'from', 'saldo', 'producto', 'cobro',
                    'saldoTotal', 'amount2', 'data', 'amount'
                )
            );

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formInternalConfirm', 'Error en formulario de confirmación de trx manual interna:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function saveInternal(Request $request)
    {
        try {

            $userLogged=Auth::user();

            // Validaciones

            if ($request->has('monto')) {
                $montoLimpio = str_replace(',', '', $request->monto);
                $request->merge(['monto' => $montoLimpio]);
            }

            $validator = Validator::make($request->all(), [
                'cliente' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'cuentas' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $request->cliente)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            $fail('Cliente no existe');
                            return;
                        }
                        $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                            ->where('CCUENTA',$value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$from) {
                            $fail('Cuenta origen no pertenece al cliente');
                            return;
                        }
                    }
                ],
                'benef' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        if ($value != 'new') {
                            if (!tbl_benef_transf::where('benef_cod', $value)->first()) {
                                $fail('Beneficiario no existe en el directorio');
                            }
                        }
                    }
                ],
                'benef_benef_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:100'
                ],
                'benef_benef_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,
                    'max:500'
                ],
                'benef_benef_mail' => [
                    'nullable',
                    'sometimes',
                    'email',
                    'max:100'
                ],
                'benef_benef_cta' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:50',
                    function ($attribute, $value, $fail) use ($request) {
                        if ($request->benef == 'new'){

                            $cuenta = Cuentas::where('CCUENTA',$value)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$cuenta) {
                                $fail('Cuenta no existe');
                                return;
                            }

                            $user = Persona::where('CPERSONA', $request->cliente)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$user) {
                                $fail('Cliente no existe');
                                return;
                            }
                            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                                ->where('CCUENTA',$request->cuentas)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if ($cuenta->cmoneda != $from->cmoneda) {
                                $fail("Cuenta no es moneda {$from->cmoneda}");
                                return;
                            }

                            $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();
                            if(!is_null($clienteAcceso)){
                                $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)
                                    ->where('car_cb_cuenta', $clienteAcceso->acceso_cta)
                                    ->first();
                                if(!is_null($carteraCliente)){
                                    $existingBenef = tbl_benef_transf::where('benef_benef_cta', $value)
                                        ->where('benef_cod_cli', $carteraCliente->car_icliente)
                                        ->first();
                                    if ($existingBenef){
                                        $fail("Cuenta ya se encuentra asociada a otro beneficiario: {$existingBenef->benef_benef_nomb}");
                                        return;
                                    }
                                }
                            }else{
                                $persona_core = Persona::where('CPERSONA', $request->cliente)
                                    ->where('FHASTA', Utils::FNCFHASTA())->first();
                                $persona_ebanking = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                                    ->first();
                                if (!is_null($persona_ebanking)) {
                                    $existingBenef = tbl_benef_transf::where('benef_benef_cta', $value)
                                        ->where('benef_cod_cli', $persona_ebanking->per_icodigo )
                                        ->first();
                                    if ($existingBenef){
                                        $fail("Cuenta ya se encuentra asociada a otro beneficiario: {$existingBenef->benef_benef_nomb}");
                                        return;
                                    }
                                }
                            }

                        }
                    }
                ],
                'monto' => 'required|numeric|min:0.01',
                'rDate' => 'required|date',
                'vDate' => 'required|date|after_or_equal:rDate',
                'memo' => 'required|string|max:255',
            ],[
                'cliente.required' => 'Cliente es requerido',
                'cuentas.required' => 'La cuenta es requerida',
                'benef.required' => 'el beneficiario es requerido',
                'benef_benef_nomb.required_if' => 'El beneficiario es requerido',
                'benef_benef_nomb.string' => 'El beneficiario es inválido',
                'benef_benef_nomb.regex' => 'El beneficiario es inválido',
                'benef_benef_nomb.max' => 'El beneficiario es muy largo',
                'benef_benef_dir.required_if' => 'La dirección es requerida',
                'benef_benef_dir.string' => 'La dirección es inválida.',
                'benef_benef_dir.regex' => 'La dirección es inválida',
                'benef_benef_dir.max' => 'La dirección es muy larga',
                'benef_benef_mail.email' => 'Debe ser un correo válido.',
                'benef_benef_mail.max' => 'No debe ser mayor a 100 caracteres',
                'benef_benef_cta.required_if' => 'Obligatoria cuando se crea uno nuevo',
                'benef_benef_cta.string' => 'Cuenta de benefiario es inválida',
                'benef_benef_cta.regex' => 'Cuenta de benefiario es inválida',
                'benef_benef_cta.max' => 'Cuenta de benefiario es muy larga',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto inválido',
                'monto.min' => 'Monto debe ser mayor a cero',
                'rDate.required' => 'Requerida',
                'rDate.date' => 'Debe ser una fecha válida.',
                'vDate.required' => 'Requerida',
                'vDate.date' => 'Debe ser una fecha válida',
                'vDate.after_or_equal' => 'Debe ser igual o mayor a la fecha de solicitud',
                'memo.required' => 'Descripción es requerida',
                'memo.string' => 'Descripción es inválida',
                'memo.max' => 'Descripción es muy larga',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $persona_core = Persona::where('CPERSONA', $request->cliente)
                ->where('FHASTA', Utils::FNCFHASTA())->first();
            $from = Cuentas::where('CPERSONA_CLIENTE', $persona_core->cpersona)
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();
            $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();

            /**
             * Buscar si ya existe un usuario con esta cuenta
             */
            $isNewPersonaEbanking = false;
            $persona_ebanking = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                ->first();

            if (is_null($persona_ebanking)) {
                $persona_ebanking = new tbl_itt_personas();
                $persona_ebanking->per_spais = $persona_core->cpais;
                $persona_ebanking->per_sid_pais = $persona_core->identificacion;
                $persona_ebanking->per_sncorto = $persona_core->nombrelegal;
                $persona_ebanking->per_ctipo = substr($persona_core->ctipopersona, 0, 1);
                $persona_ebanking->per_iresp_relac = 1257;
                $persona_ebanking->per_iapoderado = 0;
                $persona_ebanking->per_stelefono = 0;
                $persona_ebanking->per_snotas = "";
                $persona_ebanking->per_sid_otro = 0;
                $persona_ebanking->per_icreador = 17;
                $persona_ebanking->per_fcreacion = Carbon::now();
                $persona_ebanking->per_especial = 0;
                $persona_ebanking->save();
                $isNewPersonaEbanking = true;
            }

            if ($request->benef == 'new') {

                // $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)->first();

                if($clienteAcceso){
                $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)
                        ->where('car_cb_cuenta', $clienteAcceso->acceso_cta)
                        ->first();
                }else{
                    $carteraCliente = adm_carteras::where('car_icliente',  $persona_ebanking->per_icodigo)
                        ->where('car_cb_cuenta', $from->ccuenta)
                        ->first();
                }

                $to = new tbl_benef_transf();
                $to->benef_cod_cli = $isNewPersonaEbanking == true ? $persona_ebanking->per_icodigo : $carteraCliente->car_icliente;
                $to->benef_fch_reg = Carbon::now()->format('Y-m-d H:i:s');
                $to->benef_benef_nomb = $request->benef_benef_nomb;
                $to->benef_benef_dir = $request->benef_benef_dir;
                $to->benef_benef_mail = $request->benef_benef_mail;
                $to->benef_benef_rif = "";
                $to->benef_benef_cta = $request->benef_benef_cta;//Informacion del banco beneficiario
                $to->benef_bco1_nomb = "COMPASS BANK & TRUST CORPORATION";
                $to->benef_bco1_dir = "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA";
                $to->benef_bco1_pais = "DOMI";
                $to->benef_bco1_ciudad = "ROSEAU";
                $to->benef_bco1_zipcode = "00109-8000";
                $to->benef_bco1_cta = $request->benef_benef_cta;
                $to->created_at = Carbon::now()->format('Y-m-d H:i:s');
                $to->save();

            } else {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
            }

            $portafolio = adm_carteras::where('car_cb_cliente', $request->cliente)
                ->where('car_cb_cuenta', $from->ccuenta)
                ->first();

            if (is_null($portafolio)) {
                $portafolio = adm_carteras::where('car_icliente', $persona_ebanking->per_icodigo)
                    ->where('car_cb_cuenta', $from->ccuenta)
                    ->first();
            }

            if (is_null($portafolio)) {
                // throw new \Exception('Portafolio de cliente no existe', 1001);

                /**
                 * Crear la cartera de usuario
                 */
                $portafolio = new adm_carteras();
                $portafolio->car_fapertura = Carbon::now();
                $portafolio->car_stp_cartera = "CL02";
                $portafolio->car_icliente = $persona_ebanking->per_icodigo;
                $portafolio->car_sdiv_base = $from->cmoneda;
                $portafolio->car_igerente = "1257";
                $portafolio->car_dmargen_per = "100";
                $portafolio->car_ctp_especial = true;
                $portafolio->car_cestado = "0";
                $portafolio->car_scontable = "00";
                $portafolio->car_cb_cliente = $request->cliente;
                $portafolio->car_cb_cuenta = $from->ccuenta;
                $portafolio->save();
            }

            $item = new tbl_sol_transf();

            $item->tran_cod_cli = $portafolio->car_icliente;
            $item->tran_monto = $request->monto;
            $item->tran_fch_reg = Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s');
            $item->tran_fch_sol = Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s');
            $item->tran_fch_valor = Carbon::createFromFormat('Y-m-d', $request->vDate)->format('Y-m-d H:i:s');
            $item->tran_benef_nomb = $to->benef_benef_nomb;
            $item->tran_benef_cta = $to->benef_benef_cta;
            $item->tran_benef_dir = $to->benef_benef_dir;
            $item->tran_benef_dpago = $request->memo;
            $item->tran_benef_rep = '';
            $item->tran_benef_rif = $to->benef_benef_rif;
            $item->tran_benef_id = $to->benef_cod;
            $item->tran_benef_relacion = "";
            $item->tran_benef_otros = "";
            $item->tran_benef_accionista = "";
            $item->tran_benef_mail = $to->benef_benef_mail;
            $item->tran_bco1_nomb = "COMPASS BANK & TRUST CORPORATION";
            $item->tran_bco1_dir = "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA";
            $item->tran_bco1_aba = $to->benef_bco1_aba;
            $item->tran_bco1_cta = $to->benef_bco1_cta;
            $item->tran_bco1_swift = $to->benef_bco1_swift;
            $item->tran_bco1_ciudad = "ROSEAU";
            $item->tran_bco1_pais = "DOMI";
            $item->tran_bco1_zipcode = "00109-8000";
            $item->tran_bco2_nomb = $to->benef_bco2_nomb;
            $item->tran_bco2_dir = $to->benef_bco2_dir;
            $item->tran_bco2_aba = $to->benef_bco2_aba;
            $item->tran_bco2_swift = $to->benef_bco2_swift;
            $item->tran_bco2_ciudad = $to->benef_bco2_ciudad;
            $item->tran_bco2_pais = $to->benef_bco2_pais;
            $item->tran_bco2_zipcode = $to->benef_bco2_zipcode;
            $item->tran_ccuenta = $portafolio->car_cb_cuenta;
            $item->tran_elim_sta = "0";
            $item->tran_elim_fch = null;
            $item->tran_elim_user = null;
            $item->tran_elim_mot = null;
            $item->tran_status = Constants::ESTATUS_TBL_SOL_TRANSF_EN_PROCESO;
            $item->tran_obs = "";
            $item->tran_swift = null;
            $item->tran_bco1_iban = $to->benef_bco1_iban;
            $item->tran_cod_user = $clienteAcceso->acceso_login ?? null;
            $item->tran_cli_portaf = $portafolio->car_inumero;
            $item->tran_proposito = "5";
            $item->tran_prop_otros = $request->memo;
            $item->tran_prop_wire = "";
            $item->tran_remitente = "";
            $item->tran_benef_diff = "";
            $item->tran_tipo_transf = "I";
            $item->tran_benef_ffurther = "";
            $item->tran_autorizada = "0";
            $item->tran_anulada_motivo = "";
            $item->tran_moneda = $from->cmoneda;
            $item->tran_reg_quien = "C"; //Cliente
            $item->tran_tipo_pago = "0";
            $item->canal_origen = Constants::TRANSFERENCIA_ORIGEN_CANALES;
            $item->tran_hora_sol = Carbon::now()->format("h:i:s A");
            $item->created_at = Carbon::now()->format("Y-m-d H:i:s");
            $item->save();

            // Obtener el último tran_cod insertado
            $ultimoIdArray = DB::connection($this->conexion)->select("SELECT LAST_INSERT_ID() AS lastInsertId");
            $item->tran_cod = $ultimoIdArray[0]->lastInsertId;

            Utils::aud_transf($userLogged,$item);

            $options = array(
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'useTLS' => true
            );

            $pusher = new Pusher(
                env('PUSHER_APP_KEY'),
                env('PUSHER_APP_SECRET'),
                env('PUSHER_APP_ID'),
                $options
            );
            $data = array('message' => 'Nueva Transaccion Internal Request ' . sprintf("CBPSD%04s", $item->tran_cod));
            $pusher->trigger('transfer', 'transfer', $data);


            if (env('APP_ENV') == 'Production') {

                if ($clienteAcceso->acceso_login != null){
                    try {
                        $to_mail = ($clienteAcceso->acceso_email != "") ? $clienteAcceso->acceso_email : "webmaster@compass-bank.com";
                        Mail::to($to_mail)
                            ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                        $item->notificado = true;
                        $item->save();
                    } catch (\Exception $e) {
                        Utils::MakeLog($this->modulo, 'Error mail saveInternal', "Error en saveInternal, envío de mail (Trx ID: {$item->tran_cod}): " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                        $item->sis_error = $e->getMessage();
                        $item->notificado = false;
                        $item->save();
                    }
                }

                if (Auth::user()->acceso_cod_cli != 3666099) {
                    try {
                        Mail::to('operaciones@compass-bank.com')
                            ->bcc('webmaster@compass-bank.com')
                            ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                    } catch (\Exception $e) {
                        Utils::MakeLog($this->modulo, 'Error mail saveInternal', "Error en saveInternal, envío de mail (Trx ID: {$item->tran_cod}): " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                    }
                }

            }

            //Enviar al core la transaccion
            if ($clienteAcceso->acceso_login != null && $clienteAcceso->acceso_tipo_usuario == 1) {
                $cuenta= bloqueo_cuenta::where('cuenta',$item->tran_ccuenta)->first();
                $cuenta2= bloqueo_cuenta::where('cuenta',$item->tran_benef_cta)->first();

                if(!isset($cuenta) || isset($cuenta) && $cuenta->bloqueo == 0){
                    try {
                        if(!isset($cuenta2) || isset($cuenta2) && $cuenta2->bloqueo == 0){
                            $response  =  UCIRest::makeInternalTransfer($item->tran_ccuenta,$item->tran_benef_cta,  number_format($item->tran_monto, 2, '.', ''), $item->tran_benef_dpago);
                            $item->codigo_core = $response["codigo"];
                            $item->save();
                        }else{
                            $response  =  UCIRest::makeRequestInternal($item->tran_ccuenta,$item->tran_benef_cta, number_format($item->tran_monto, 2, '.', ''), $item->tran_benef_dpago);
                            $item->codigo_core = $response["codigo"];
                            $item->save();
                        }

                    } catch (\Exception $e) {
                        $item->tran_status = Constants::ESTATUS_TBL_SOL_TRANSF_NO_PROCESADO;
                        $item->save();
                        Utils::MakeLog($this->modulo, 'Error saveInternal', "Error en el envio de la trx #{$item->tran_cod} al core: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                    }

                }else{
                    try {
                        $response  =  UCIRest::makeRequestInternal($item->tran_ccuenta,$item->tran_benef_cta, number_format($item->tran_monto, 2, '.', ''), $item->tran_benef_dpago);
                        $response = json_decode($response);
                        $item->codigo_core = $response->response->codigo;
                        $item->save();

                    } catch (\Exception $e) {
                        $item->tran_status = Constants::ESTATUS_TBL_SOL_TRANSF_NO_PROCESADO;
                        $item->save();
                        Utils::MakeLog($this->modulo, 'Error saveInternal', "Error en el envio de la trx #{$item->tran_cod} al core:" . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);

                    }
                }
            }

            Utils::MakeLog($this->modulo, 'Procesamiento saveInternal', 'Se guardó correctamente la trx manual internal con id: '.$item->tran_cod, Auth::user()->id);
            return response()->json(['ok' => true, 'id' => sprintf("CBPSD%04s", $item->tran_cod)]);

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error saveInternal', 'Error en guardado de trx manual interna:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine() , Auth::user()->id);

            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formInternalConfirmGastoAdmin(Request $request)
    {
        try {

            $data = $request;

            $userLogged = Auth::user();

            $cliente_beneficiario = DB::connection("oracle")->select('
                            SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion,
                                CU.CCUENTA as ccuenta, CU.NOMBRECUENTA as nombrecuenta, CU.CMONEDA as cmoneda, CU.CSUBSISTEMA as csubsistema,
                                CU.CGRUPOPRODUCTO as cgrupoproducto, CU.CPRODUCTO as cproducto, CU.CMONEDA as cmoneda
                            FROM TPERSONA PER
                            INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                            WHERE CU.CSUBSISTEMA = \'04\'
                                AND CU.CGRUPOPRODUCTO IN (\'01\', \'02\', \'03\', \'04\')
                                AND CU.CESTATUSCUENTA = \'002\'
                                AND CU.CCUENTA = \''.$request->cliente_beneficiario.'\'
                        ');

            if ($cliente_beneficiario[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento formInternalConfirmGastoAdmin', "Validación, Cliente beneficiario '{$request->cliente_beneficiario}' no existe en core bancario", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cliente beneficiario no existe en core bancario']);
            }
            $cliente_beneficiario = $cliente_beneficiario[0];

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $isCuentaValida = false;
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $isCuentaValida = true;
                    $cuentaAdministrativa = $c;
                }
            }
            if(!$isCuentaValida){
                Utils::MakeLog($this->modulo, 'Procesamiento formInternalConfirmGastoAdmin', "Validación, Cuenta administrativa '{$request->cuentas}' inválida", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta administrativa inválida']);
            }

            $concepto = DB::connection("oracle")->select('
                SELECT
                    tc.cconcepto as cconcepto,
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
                    AND tc.cconcepto = \''.$request->concepto.'\'
            ');
            if ($concepto[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento formInternalConfirmGastoAdmin', "Validación, Concepto '{$request->concepto}' no existe en core bancario", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Concepto no existe en core bancario']);
            }
            $concepto = $concepto[0];

            $amount = 0;

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;

            $amount2 = $amount;

            $title='Confirmación de Transferencia Interna de Gasto Administrativo';

            Utils::MakeLog($this->modulo, 'Procesamiento formInternalConfirmGastoAdmin', 'Ok, flujo ingreso al formulario de confirmación de trx manual internas de gasto administrativo' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formInternalConfirmGastoAdministrativo',
                compact(
                    'title', 'cuentaAdministrativa', 'cliente_beneficiario',
                    'amount2', 'data', 'amount', 'concepto'
                )
            );

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formInternalConfirmGastoAdmin', 'Error en formulario de confirmación de trx manual interna de gasto adminsitrativo:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function saveInternalGastoAdministrativo(Request $request)
    {
        try {

            $userLogged=Auth::user();

            // Validaciones

            if ($request->has('monto')) {
                $montoLimpio = str_replace(',', '', $request->monto);
                $request->merge(['monto' => $montoLimpio]);
            }

            $validator = Validator::make($request->all(), [
                'cuentas' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
                        foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                            if($c->ccuenta == $value){
                                return;
                            }
                        }
                        $fail('Cuenta para gasto administrativo no existe');
                        return;
                    }
                ],
                'cliente_beneficiario' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $cliente = DB::connection("oracle")->select('
                            SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion,
                                CU.CCUENTA as ccuenta, CU.NOMBRECUENTA as nombrecuenta, CU.CMONEDA as cmoneda, CU.CSUBSISTEMA as csubsistema,
                                CU.CGRUPOPRODUCTO as cgrupoproducto, CU.CPRODUCTO as cproducto, CU.CMONEDA as cmoneda
                            FROM TPERSONA PER
                            INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                            WHERE CU.CSUBSISTEMA = \'04\'
                                AND CU.CGRUPOPRODUCTO IN (\'01\', \'02\', \'03\', \'04\')
                                AND CU.CESTATUSCUENTA = \'002\'
                                AND CU.CCUENTA = \''.$value.'\'
                        ');
                        if (!$cliente) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'concepto' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $concepto = DB::connection("oracle")->select('
                            SELECT
                                trd.cconcepto as cconcepto
                            FROM
                                ttransaccionrubrosdefinicion trd
                            INNER JOIN
                                tconceptos tc ON trd.cconcepto = tc.cconcepto
                            WHERE
                                trd.csubsistema = \'04\'
                                AND trd.ctransaccion = \'6041\'
                                AND trd.categoria = \'DEPVEF\'
                                AND tc.cconcepto = \''.$value.'\'
                        ');
                        if (!$concepto) {
                            $fail('Concepto no existe');
                            return;
                        }
                    }
                ],
                'monto' => 'required|numeric|min:0.01',
                'rDate' => 'required|date',
                'vDate' => 'required|date|after_or_equal:rDate',
                'memo' => 'required|string|max:255'
            ],[
                'cuentas.required' => 'La cuenta es requerida',
                'cliente_beneficiario.required' => 'Beneficiario es requerido',
                'concepto.required' => 'Concepto es requerido',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto inválido',
                'monto.min' => 'Monto debe ser mayor a cero',
                'rDate.required' => 'Requerida',
                'rDate.date' => 'Debe ser una fecha válida.',
                'vDate.required' => 'Requerida',
                'vDate.date' => 'Debe ser una fecha válida',
                'vDate.after_or_equal' => 'Debe ser igual o mayor a la fecha de solicitud',
                'memo.required' => 'Descripción es requerida',
                'memo.string' => 'Descripción es inválida',
                'memo.max' => 'Descripción es muy larga',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $cuentaAdministrativa = $c;
                }
            }

            $portafolio = adm_carteras::where('car_cb_cuenta', $cuentaAdministrativa->ccuenta)->first();
            if (is_null($portafolio)) {
                Utils::MakeLog($this->modulo, 'Procesamiento saveInternalGastoAdministrativo', "Error al asociar la cartera '{$cuentaAdministrativa->ccuenta}' de cuenta administrativa", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Error al asociar la cartera de cuenta administrativa.']);

            }

            $cliente_beneficiario = DB::connection("oracle")->select('
                SELECT PER.CPERSONA as cpersona, PER.NOMBRELEGAL as nombrelegal, PER.IDENTIFICACION as identificacion,
                    CU.CCUENTA as ccuenta, CU.NOMBRECUENTA as nombrecuenta, CU.CMONEDA as cmoneda, CU.CSUBSISTEMA as csubsistema,
                    CU.CGRUPOPRODUCTO as cgrupoproducto, CU.CPRODUCTO as cproducto, CU.CMONEDA as cmoneda
                FROM TPERSONA PER
                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                WHERE CU.CSUBSISTEMA = \'04\'
                    AND CU.CGRUPOPRODUCTO IN (\'01\', \'02\', \'03\', \'04\')
                    AND CU.CESTATUSCUENTA = \'002\'
                    AND CU.CCUENTA = \''.$request->cliente_beneficiario.'\'
            ');
            $cliente_beneficiario = $cliente_beneficiario[0];

            $concepto = DB::connection("oracle")->select('
                SELECT
                    tc.cconcepto as cconcepto,
                    tc.descripcion AS descripcion_concepto
                FROM
                    ttransaccionrubrosdefinicion trd
                INNER JOIN
                    tconceptos tc ON trd.cconcepto = tc.cconcepto
                WHERE
                    trd.csubsistema = \'04\'
                    AND trd.ctransaccion = \'6041\'
                    AND trd.categoria = \'DEPVEF\'
                    AND tc.cconcepto = \''.$request->concepto.'\'
            ');
            $concepto = $concepto[0];

            $item = new tbl_sol_transf();

            $item->tran_cod_cli = $portafolio->car_icliente;
            $item->tran_monto = $request->monto;
            $item->tran_fch_reg = Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s');
            $item->tran_fch_sol = Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s');
            $item->tran_fch_valor = Carbon::createFromFormat('Y-m-d', $request->vDate)->format('Y-m-d H:i:s');
            $item->tran_benef_nomb = $cliente_beneficiario->nombrelegal;
            $item->tran_benef_cta = $cliente_beneficiario->ccuenta;
            $item->tran_benef_dir = null;
            $item->tran_benef_dpago = $request->memo;
            $item->tran_benef_rep = '';
            $item->tran_benef_rif = $cliente_beneficiario->identificacion;
            $item->tran_benef_id = null;
            $item->tran_benef_relacion = "";
            $item->tran_benef_otros = "";
            $item->tran_benef_accionista = "";
            $item->tran_benef_mail = null;
            $item->tran_bco1_nomb = "COMPASS BANK & TRUST CORPORATION";
            $item->tran_bco1_dir = "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA";
            $item->tran_bco1_aba = null;
            $item->tran_bco1_cta = null;
            $item->tran_bco1_swift = null;
            $item->tran_bco1_ciudad = "ROSEAU";
            $item->tran_bco1_pais = "DOMI";
            $item->tran_bco1_zipcode = "00109-8000";
            $item->tran_bco2_nomb = null;
            $item->tran_bco2_dir = null;
            $item->tran_bco2_aba = null;
            $item->tran_bco2_swift = null;
            $item->tran_bco2_ciudad = null;
            $item->tran_bco2_pais = null;
            $item->tran_bco2_zipcode = null;
            $item->tran_ccuenta = $portafolio->car_cb_cuenta;
            $item->tran_elim_sta = "0";
            $item->tran_elim_fch = null;
            $item->tran_elim_user = null;
            $item->tran_elim_mot = null;
            $item->tran_status = Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA;
            $item->tran_obs = "";
            $item->tran_swift = null;
            $item->tran_bco1_iban = null;
            $item->tran_cod_user = null;
            $item->tran_cli_portaf = $portafolio->car_inumero;
            $item->tran_proposito = "5";
            $item->tran_prop_otros = $request->memo;
            $item->tran_prop_wire = "";
            $item->tran_remitente = "";
            $item->tran_benef_diff = "";
            $item->tran_tipo_transf = "I";
            $item->tran_benef_ffurther = "";
            $item->tran_autorizada = "0";
            $item->tran_anulada_motivo = "";
            $item->tran_moneda = $cliente_beneficiario->cmoneda;
            $item->tran_reg_quien = "C"; //Cliente
            $item->tran_tipo_pago = "0";
            $item->canal_origen = Constants::TRANSFERENCIA_ORIGEN_CANALES;
            $item->tipo_uso = Constants::TRANSFERENCIA_TIPO_USO_ADMINISTRATIVO;
            $item->tconceptos_id = $concepto->cconcepto;
            $item->tconceptos_nombre = mb_substr($concepto->descripcion_concepto, 0, 100, "UTF-8");
            $item->tran_hora_sol = Carbon::now()->format("h:i:s A");
            $item->created_at = Carbon::now()->format("Y-m-d H:i:s");
            $item->save();

            // Obtener el último tran_cod insertado
            $ultimoIdArray = DB::connection($this->conexion)->select("SELECT LAST_INSERT_ID() AS lastInsertId");
            $item->tran_cod = $ultimoIdArray[0]->lastInsertId;

            Utils::aud_transf($userLogged,$item);

            Utils::MakeLog($this->modulo, 'procesamiento saveInternalGastoAdministrativo', 'Se guardó correctamente la trx manual interna de gasto administrativo: '.$item->tran_cod, Auth::user()->id);
            return response()->json(['ok' => true, 'id' => sprintf("CBPSD%04s", $item->tran_cod)]);

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error saveInternalGastoAdministrativo', 'Error en guardado de trx manual interna:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine() , Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formExternal()
    {
        try {

            $user = Auth::user();
            $title='Transferencias Externas';

            $route=route('transferManual.saveExternal');
            $requestDate = \Carbon\Carbon::now();
            $valueDate = $this->getFechaValor();

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $cuentasGastosAdministrativos = $parametroGastoAdministrativo->valor->CPERSONA_CLIENTE;

            Utils::MakeLog($this->modulo, 'formExternal', 'El usuario ingresó en el formulario de trx manual externa' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formExternal',
                compact('title', 'route','requestDate','valueDate', 'countries','cuentasGastosAdministrativos')
            );
        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formExternal', 'Error en formulario de trx manual externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die("Error en el servidor");
        }
    }

    /**
     * Verifica si el beneficiario seleccionado del directorio posee
     * data en el campo:
     * -Pais de banco beneficiario final
     * -Pais de beneficiario final
     *
     * @param Request $request
     */
    public function confirmExistingDataFromExternalBen(Request $request)
    {
        try{
            $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

            // validacion de formulario

            if ($request->has('monto')) {
                $montoLimpio = str_replace(',', '', $request->monto);
                $request->merge(['monto' => $montoLimpio]);
            }

            $validator = Validator::make($request->all(), [
                'cliente' => [
                    'required_unless:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'cuentas' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        if($request->is_gasto_administrativo == 1){
                            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
                            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                                if($c->ccuenta == $value){
                                    return;
                                }
                            }
                            $fail('Cuenta para gasto administrativo no existe');
                            return;
                        } else {
                            $user = Persona::where('CPERSONA', $request->cliente)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$user) {
                                // Esta validación es redundante si 'cliente' ya fue validado, pero se mantiene por seguridad.
                                $fail('Cliente no existe');
                                return;
                            }
                            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                                ->where('CCUENTA', $value)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();
                            if (!$from) {
                                $fail('Cuenta origen no pertenece al cliente');
                                return;
                            }
                        }
                    }
                ],
                'concepto' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $concepto = DB::connection("oracle")->select('
                            SELECT
                                trd.cconcepto as cconcepto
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
                        if (!$concepto) {
                            $fail('Concepto no existe sdfsdf '.$value);
                            return;
                        }
                    }
                ],
                'cuenta_nostro' => [
                    'required_if:is_gasto_administrativo,1',
                    function ($attribute, $value, $fail) use ($request) {
                        $cuentaNostro = DB::connection("oracle")->select('
                            SELECT
                                TC.ccuenta
                            FROM
                                TCUENTA TC
                            WHERE
                                TC.csubsistema = \'04\'
                                AND TC.cgrupoproducto = \'90\'
                                AND TC.cestatuscuenta = \'002\'
                                AND TC.ccuenta = \''.$value.'\'
                        ');
                        if (!$cuentaNostro) {
                            $fail('Cuenta Nostro no existe');
                            return;
                        }
                    }
                ],
                'benef' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        if ($value != 'new') {
                            if (!tbl_benef_transf::where('benef_cod', $value)->first()) {
                                $fail('Beneficiario no existe en el directorio');
                            }
                        }
                    }
                ],

                'monto' => 'required|numeric|min:0.01',
                'memo' => 'required|string|max:255|'.'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,

                'rDate' => 'required|date',
                'vDate' => 'required|date|after_or_equal:rDate',

                // =================================================================================
                // CAMPOS CONDICIONALES PARA CREACIÓN DE NUEVO BENEFICIARIO (required_if:benef,new)
                // =================================================================================

                // DETALLES DEL BENEFICIARIO
                'benef_benef_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_benef_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:500',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_benef_mail' => [
                    'nullable',
                    'sometimes',
                    'email',
                    'max:100'
                ],
                'benef_benef_cta' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:50',
                ],
                'tran_benef_country' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del beneficiario es inválido');
                        }
                    }
                ],

                // DETALLES DEL BANCO BENEFICIARIO (BCO1)
                'benef_bco1_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'tran_bco1_country' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del banco beneficiario es inválido');
                        }
                    }
                ],
                'benef_bco1_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:500',
                ],
                // SWIFT/ABA/IBAN (Beneficiario)
                'benef_bco1_swift' => [
                    'nullable',
                    'sometimes',
                    function ($attribute, $value, $fail) use ($request) {
                        $abaSwift = TJuridicoCanalesTransferencia::
                            where('CODIGOBANCO', $value)
                            ->where('fhasta',Utils::FNCFHASTA())->exists();
                        if (!$abaSwift) {
                            $fail('El Swift banco beneficiario es inválido');
                        }
                    }
                ],
                'benef_bco1_aba' => [
                    'nullable',
                    'sometimes',
                    function ($attribute, $value, $fail) use ($request) {
                        $abaSwift = TJuridicoCanalesTransferencia::
                            where('CODIGOBANCO', $value)
                            ->where('fhasta',Utils::FNCFHASTA())->exists();
                        if (!$abaSwift) {
                            $fail('El Swift banco beneficiario es inválido');
                        }
                    }
                ],
                'benef_bco1_iban' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],

                // DETALLES DEL BANCO INTERMEDIARIO (BCO2)
                'benef_bco2_nomb' => [ // AÑADIDO: Nombre del Banco Intermediario
                    'nullable',
                    'sometimes',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'tran_bco2_country' => [ // AÑADIDO: País del Banco Intermediario
                    'nullable',
                    'sometimes',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del banco intermediario es inválido');
                        }
                    }
                ],
                'benef_bco2_dir' => [ // AÑADIDO: Dirección Física del Banco Intermediario
                    'nullable',
                    'sometimes',
                    'string',
                    'max:500',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                // SWIFT/ABA (Intermediario)
                'benef_bco2_swift' => [
                    'nullable',
                    'sometimes',
                    function ($attribute, $value, $fail) use ($request) {
                        $abaSwift = TJuridicoCanalesTransferencia::
                            where('CODIGOBANCO', $value)
                            ->where('fhasta',Utils::FNCFHASTA())->exists();
                        if (!$abaSwift) {
                            $fail('El Swift banco intermediario es inválido');
                        }
                    }
                ],
                'benef_bco2_aba' => [
                    'nullable',
                    'sometimes',
                    function ($attribute, $value, $fail) use ($request) {
                        $abaSwift = TJuridicoCanalesTransferencia::
                            where('CODIGOBANCO', $value)
                            ->where('fhasta',Utils::FNCFHASTA())->exists();
                        if (!$abaSwift) {
                            $fail('El Swift banco beneficiario es inválido');
                        }
                    }
                ],

            ], [
                // MENSAJES GENERALES
                'cliente.required_unless' => 'Cliente es requerido',
                'cuentas.required' => 'La cuenta es requerida',
                'cliente_beneficiario.required_if' => 'Beneficiario es requerido',
                'concepto.required_if' => 'Concepto es requerido',
                'cuenta_nostro.required_if' => 'Cuenta Nostro es requerida',
                'benef.required' => 'El beneficiario es requerido',
                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto inválido',
                'monto.min' => 'Monto debe ser mayor a cero',
                'memo.required' => 'Descripción es requerida',
                'memo.string' => 'Descripción es inválida',
                'memo.max' => 'Descripción es muy larga',
                'memo.regex' => 'Descripción es inválida',
                'rDate.required' => 'La fecha de solicitud es requerida',
                'vDate.required' => 'La fecha de validación es requerida',
                'vDate.after_or_equal' => 'Debe ser igual o mayor a la fecha de solicitud',

                // MENSAJES PARA NUEVOS BENEFICIARIOS

                'benef_benef_nomb.required_if' => 'El nombre del beneficiario es requerido',
                'benef_benef_nomb.string' => 'El nombre del beneficiario es inválido',
                'benef_benef_nomb.max' => 'El nombre del beneficiario es muy largo',
                'benef_benef_nomb.regex' => 'El nombre del beneficiario es inválido',

                'benef_benef_dir.required_if' => 'La dirección del beneficiario es requerida',
                'benef_benef_dir.string' => 'La dirección del beneficiario es inválida',
                'benef_benef_dir.max' => 'La dirección del beneficiario es muy largo',
                'benef_benef_dir.regex' => 'La dirección del beneficiario es inválida',

                'benef_benef_mail.email' => 'Email del beneficiario es inválido',
                'benef_benef_mail.max' => 'Email del beneficiario es muy largo',

                'benef_benef_cta.required_if' => 'La cuenta del beneficiario es requerida',
                'benef_benef_cta.string' => 'La cuenta del beneficiario es inválida',
                'benef_benef_cta.max' => 'La cuenta del beneficiario es muy larga',
                'benef_benef_cta.regex' => 'La cuenta del beneficiario es inválida',

                'tran_benef_country.required_if' => 'El país del beneficiario es requerido',
                'tran_benef_country.string' => 'El país del beneficiario es inválido',
                'tran_benef_country.max' => 'El país del beneficiario es muy largo',
                'tran_benef_country.regex' => 'El país del beneficiario es inválido',

                // MENSAJES PARA BANCO BENEFICIARIO

                'benef_bco1_nomb.required_if' => 'El nombre del banco beneficiario es requerido',
                'benef_bco1_nomb.string' => 'El nombre del banco beneficiario es inválido',
                'benef_bco1_nomb.max' => 'El nombre del banco beneficiario es muy largo',
                'benef_bco1_nomb.regex' => 'El nombre del banco beneficiario es inválido',

                'tran_bco1_country.required_if' => 'El país del banco beneficiario es requerido',
                'tran_bco1_country.string' => 'El país del banco beneficiario es inválido',
                'tran_bco1_country.max' => 'El país del banco beneficiario es muy largo',
                'tran_bco1_country.regex' => 'El país del banco beneficiario es inválido',

                'benef_bco1_dir.required_if' => 'La dirección del banco beneficiario es requerida',
                'benef_bco1_dir.string' => 'La dirección del banco beneficiario es inválido',
                'benef_bco1_dir.max' => 'La dirección del banco beneficiario es muy largo',

                'benef_bco1_iban.string' => 'El Aba del banco beneficiario es inválido',
                'benef_bco1_iban.max' => 'El Aba del banco beneficiario es muy largo',
                'benef_bco1_iban.regex' => 'El Aba del banco beneficiario es inválido',

                // MENSAJES PARA BANCO INTERMEDIARIO

                'benef_bco2_nomb.string' => 'El nombre del banco intermediario es inválido',
                'benef_bco2_nomb.max' => 'El nombre del banco intermediario es muy largo',
                'benef_bco2_nomb.regex' => 'El nombre del banco intermediario es inválido',

                'tran_bco2_country.string' => 'El país del banco intermediario es inválido',
                'tran_bco2_country.max' => 'El país del banco intermediario es muy largo',
                'tran_bco2_country.regex' => 'El país del banco intermediario es inválido',

                'benef_bco2_dir.string' => 'La dirección del banco intermediario es inválida',
                'benef_bco2_dir.max' => 'La dirección del banco intermediario es muy largo',
                'benef_bco2_dir.regex' => 'La dirección del banco intermediario es inválida',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            $is_gasto_administrativo = $request->is_gasto_administrativo;

            // !!! Skip de todo el proceso cuando es gasto administrativo
            if($is_gasto_administrativo == 1){
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Ok, flujo de confirmación de beneficiario de trx manual externa de gasto administrativo", Auth::user()->id);
                return response()->json(['ok' => true]);
            }

            //=============================================================
            // validaciones de saldo

            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();
            $clientAccess = Clientesacceso::where('acceso_cod_cli', $user->cpersona)->first();
            $hasExternalCommissionEnabled = $clientAccess && (int) $clientAccess->acceso_comision_ext === 0;

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $producto = Productos::where('CPRODUCTO', $from->cproducto)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();


            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';

            //Cobro de comision
            $cobro = 0;
            $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                ->where('ctransaccion', 2083)
                ->where('rubro', 4)
                ->where('csubsistema_cuenta', $from->csubsistema)
                ->where('cestatuscuenta', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();


            if ($comision == null || count($comision) == 0) {

                $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                    ->where('ctransaccion', 2083)
                    ->where('cgrupoproducto', $from->cgrupoproducto)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            } else {
                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            }

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            //Monto mayor a 6300
            if ($hasExternalCommissionEnabled) {
                if ($amount >= 6300) {
                    $cobro = 0;
                    $cobro = ($amount * 0.03);
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }else{
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }
            }else{
                $amount = $amount + $this->aplicarCobroComision($cobro);
            }

            //Comienzo de saldo BlOQUEADO
            $blocki = 0;

            $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                ->whereIn('tran_status', [
                    Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                    Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                ])
                ->get();

            foreach ($solicitude as $sol) {

                if ($sol->tran_tipo_transf == 'I') {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 6042)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    if ($comision == null || count($comision) == 0) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 6042)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }
                } else {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 2083)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    if ($comision == null) {
                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 2083)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                    if ($hasExternalCommissionEnabled) {
                        if ($sol->tran_monto >= 6300) {
                            $cobro = 0;
                            $cobro = ($sol->tran_monto * 0.03);
                        }
                    }
                }

                $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);
            }

            $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
            $saldoTotal = $saldoMonedaCuenta;

            if (floatval($blocki) > 0 && floatval($blocki) >= $saldoTotal) {
                $invalid = true;
                $invalidMsg = "Saldo insuficiente por balance bloqueado.";
                return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
            }

            $amount2 = $amount;

            $amount = 0;
            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $amount2 = number_format($amount2, 2, '.','');

            if (floatval($amount2) > floatval($saldoTotal)) {
                $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'AUTSOC')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $invalid = false;
                $invalidMsg = "";

                if (isset($sobregiro)) {
                    if( $sobregiro->saldomonedacuenta <= 0){
                        $invalid = true;
                        $invalidMsg = "Sobregiro (saldomonedacuenta).";
                        return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                    }

                    $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;

                    if (floatval($saldoTotal) <= floatval($blocki)) {
                        $invalid = true;
                        $invalidMsg = "Saldo insuficiente.";
                        return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                    }

                    if(floatval($amount2) > $saldoTotal){
                        $invalid = true;
                        $invalidMsg = "Sobregiro (saldo total).";
                        return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                    }
                } else {
                    $invalid = true;
                    $invalidMsg = "Saldo insuficiente.";
                    return response()->json(['ok' => false, 'msg' => $invalidMsg], 422);
                }

                if($invalid){
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Validación, {$invalidMsg}. Cuenta {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => $invalidMsg]);
                }

            }

            // FIN validaciones de saldo
            //=============================================================

            if ($to == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Ok, flujo de confirmación de beneficiario de trx manual externa flujo beneficiario nuevo", Auth::user()->id);
                return response()->json(['ok' => true]);
            } else {

                // Verificacion de bancos no permitidos

                if (isset($to->benef_bco1_nomb)) {
                    $nombre = str_replace(' ', '', strtolower($to->benef_bco1_nomb));
                    $cleanNombre = preg_replace('/[^A-Za-z0-9\-]/', '', $nombre);

                    $invalid = false;
                    $invalidMsg = "";
                    $title = "";

                    if (
                        substr($cleanNombre, 0, 9) == "banescosa" ||
                        substr($cleanNombre, 0, 13) == "banescopanama"
                    ) {
                        $str = "El banco beneficiario '{$to->benef_bco1_nomb}', no está\n" .
                            "en nuestra lista de contrapartes aceptadas, por\n" .
                            "favor seleccione otra institución.";
                        $title = "Error en banco beneficiario";

                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Validación, {$str}", Auth::user()->id);
                        $invalidMsg = '<pre style="font-size: 1rem;line-height: 1.5;font-family: Roboto, Helvetica Neue, Arial, sans-serif;font-weight: 400;">' . $str . '</pre>';
                        $invalid = true;
                    }

                    if ($to->benef_bco1_swift != "") {
                        $swiftCode = str_replace(' ', '', strtolower($to->benef_bco1_swift));
                        if (
                            substr($swiftCode, 0, 6) == "banspa"
                        ) {
                            $str = "El banco beneficiario '{$to->benef_bco1_swift}', no está\n" .
                                "en nuestra lista de contrapartes aceptadas, por\n" .
                                "favor seleccione otra institución.";

                            $title = "Error en banco beneficiario";

                            Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Validación, {$str}", Auth::user()->id);
                            $invalidMsg = '<pre style="font-size: 1rem;line-height: 1.5;font-family: Roboto, Helvetica Neue, Arial, sans-serif;font-weight: 400;">' . $str . '</pre>';
                            $invalid = true;
                        }
                    }

                    if($invalid){
                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Validación, {$invalidMsg}", Auth::user()->id);
                        return response()->json(['ok' => false, 'msg' => $invalidMsg, 'title' => $title]);
                    }
                }

                // Verificacion de datos faltatantes en el beneficiario seleccionado

                $invalid = false;
                $invalidMsg = "";
                $title = "";
                $isDatosFaltantes = null;

                if (($to->benef_bco1_pais != "") && ($to->final_benef_bco_pais != "")) {
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Ok, flujo de confirmación de beneficiario de trx manual externa flujo beneficiario existente", Auth::user()->id);
                    return response()->json(['ok' => true]);
                } else if (($to->benef_bco1_pais != "") && ($to->final_benef_bco_pais == "")) {
                    $invalid = true;
                    $title = "Falta el país beneficiario final";
                    $invalidMsg = "Este beneficiario necesita ser actualizado";
                } else if (($to->benef_bco1_pais == "") && ($to->final_benef_bco_pais != "")) {
                    $invalid = true;
                    $invalidMsg = "Este beneficiario necesita ser actualizado";
                    $title = "Falta el país del banco beneficiario";
                } else if (($to->benef_bco1_pais == "") && ($to->final_benef_bco_pais == "")) {
                    $invalid = true;
                    $invalidMsg = "Estos campos deben actualizarse, País Beneficiario Final y País del Banco Beneficiario";
                    $title = "Datos faltantes";
                    $isDatosFaltantes = true;
                }

                if($invalid){
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromExternalBen', "Validación, {$invalidMsg}. benef_bco1_pais={$to->benef_bco1_pais}, final_benef_bco_pais={$to->final_benef_bco_pais}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => $invalidMsg, 'title' => $title, 'isDatosFaltantes' => $isDatosFaltantes]);
                }

            }

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmExistingDataFromExternalBen', 'Error en confirmación de data de formulario de trx manual externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }

    }

    /**
     * Retorna el formulario de confirmacion para
     * transferencias externas
     *
     * @param Request $request
     */
    public function confirmExternal(Request $request)
    {
        try{

            $data = $request;
            $userLogged = Auth::user();
            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';
            $cobro = 0;

            $invalid = false;

            if (isset($request->benef_bco1_nomb)) {
                $nombre = str_replace(' ', '', strtolower($request->benef_bco1_nomb));
                $cleanNombre = preg_replace('/[^A-Za-z0-9\-]/', '', $nombre);

                if (
                    substr($cleanNombre,0,9) == "banescosa" ||
                    substr($cleanNombre,0,13) == "banescopanama"
                ) {
                    $invalid = true;
                }

                if ($request->swiftBeneficiary != "") {
                    $swiftCode = str_replace(' ', '', strtolower($request->swiftBeneficiary));
                    if (
                        substr($swiftCode,0,6) == "banspa"
                    ) {
                        $invalid = true;
                    }
                }
            }

            if($invalid){
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternal', "Validación, cancel banks. benef_bco1_nomb={$request->benef_bco1_nomb}, swiftBeneficiary={$request->swiftBeneficiary}", Auth::user()->id);
                return response()->json(['ok' => false]);
            }

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            /**
             * Validar que exista la cuenat en el core
             */

            $cuenta = $data->benef_benef_cta;
            if ($request->benef != 'new') {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
                $cuenta = $to->benef_benef_cta;
            }

            if ($from != null) {

                //En caso que el beneficiario, sea manual
                if ($request->benef != 'new') {

                    $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                    //Nombre del beneficiario
                    $data->benef_benef_nomb = $to->benef_benef_nomb;
                    $data->benef_benef_dir = $to->benef_benef_dir;
                    $data->benef_benef_mail = $to->benef_benef_mail;
                    $data->benef_benef_rif = $to->benef_benef_rif;
                    $data->benef_benef_cta = $to->benef_benef_cta;
                    $data->tran_benef_country = $to->final_benef_bco_pais;
//                $data->tran_benef_country = $request->tran_benef_country;

                    //Informacion del banco beneficiario
                    $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                    $data->benef_bco1_dir = $to->benef_bco1_dir;
                    $data->benef_bco1_pais = $to->benef_bco1_pais;
                    $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                    $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                    $data->benef_bco1_cta = $to->benef_bco1_cta;
                    $data->benef_bco1_iban = $to->benef_bco1_iban;
                    $data->benef_bco1_aba = $to->benef_bco1_aba;
                    $data->benef_bco1_swift = $to->benef_bco1_swift;
                    $data->tran_bco1_country = $to->benef_bco1_pais;
//                $data->tran_bco1_country = $request->tran_bco1_country;

                    //Informacion del banco intermedio
                    $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                    $data->benef_bco2_dir = $to->benef_bco2_dir;
                    $data->benef_bco2_pais = $to->benef_bco2_pais;
                    $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                    $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                    $data->benef_bco2_aba = $to->benef_bco2_aba;
                    $data->benef_bco2_swift = $to->benef_bco2_swift;
                    $data->tran_bco2_country = $to->benef_bco2_pais;
//                $data->tran_bco2_country = $request->tran_bco2_country;

                }

                //Cobro de comision
                $cobro = 0;
                $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                    ->where('ctransaccion', 2083)
                    ->where('rubro', 4)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                if ($comision == null || count($comision) == 0) {

                    $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                        ->where('ctransaccion', 2083)
                        ->where('cgrupoproducto', $from->cgrupoproducto)
                        ->where('csubsistema_cuenta', $from->csubsistema)
                        ->where('cestatuscuenta', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                } else {
                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                }

                $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'DEPVEF')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                //Monto mayor a 6300
                if ($user->acceso_comision_ext == 0) {
                    if ($amount >= 6300) {
                        $cobro = 0;
                        $cobro = ($amount * 0.03);
                        $amount = $amount + $this->aplicarCobroComision($cobro);

                    }else{
                        $amount = $amount + $this->aplicarCobroComision($cobro);
                    }
                }else{
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }

                //Comienzo de saldo BlOQUEADO
                $blocki = 0;

                $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                    ->whereIn('tran_status', [
                        Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                        Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                        Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                    ]) //registrada
                    ->get();

                foreach ($solicitude as $sol) {

                    if ($sol->tran_tipo_transf == 'I') {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 6042)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();

                        if ($comision == null || count($comision) == 0) {
                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 6042)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }
                    } else {

                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 2083)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();

                        if ($comision == null) {

                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 2083)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }

                        if ($user->acceso_comision_ext == 0) {
                            if ($sol->tran_monto >= 6300) {
                                $cobro = 0;
                                $cobro = ($sol->tran_monto * 0.03);
                            }
                        }
                    }

                    $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

                }

                $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
                $saldoTotal = $saldoMonedaCuenta - $blocki;

                $countries = tbl_itt_pais::all();
                $amount2 = $amount;

                $amount = 0;
                $amount = preg_replace('/[^0-9]/', '', $request->monto);
                $amount = $amount / 100;
                $amount2 = number_format($amount2, 2, '.','');

                if (floatval($amount2) > $saldoTotal) {

                    $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                        ->where('CATEGORIA', 'AUTSOC')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    $invalid = false;
                    $invalidMsg = "";

                    if(isset($sobregiro)){
                        if( $sobregiro->saldomonedacuenta <= 0){
                            $invalid = true;
                            $invalidMsg = "Sobregiro (saldomonedacuenta).";
                        }
                        $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                        if(floatval($amount2) > $saldoTotal){
                            $invalid = true;
                            $invalidMsg = "Sobregiro (saldo total).";
                        }
                    }else{
                        $invalid = true;
                        $invalidMsg = "Saldo insuficiente.";
                    }

                    if(!$invalid){
                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternal', "{$invalidMsg}. Cuenta: {$from->ccuenta}", Auth::user()->id);
                        return response()->json(['ok' => false, 'msg' => $invalidMsg]);
                    }
                }
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternal', "Ok, flujo de confirmación de trx manual externa", Auth::user()->id);
                return response()->json(['ok' => true]);
            } else {
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternal',  'Beneficiario no encontrado', Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Beneficiario no encontrado']);
            }

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmExternal', 'Error en confirmación de external de trx manual externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    /**
     * Retorna el formulario de confirmacion para
     * transferencias externas modalidad gastos administrativos
     *
     * @param Request $request
     */
    public function confirmExternalGastoAdministrativo(Request $request)
    {
        try{

            $data = $request;
            $userLogged = Auth::user();

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $isCuentaValida = false;
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $isCuentaValida = true;
                    $cuentaAdministrativa = $c;
                }
            }
            if(!$isCuentaValida){
                Utils::MakeLog($this->modulo, 'Procesamiento confirmExternalGastoAdministrativo', "Validación, Cuenta administrativa '{$request->cuenta}' inválida", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta administrativa inválida']);
            }

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $isCuentaValida = false;
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $isCuentaValida = true;
                    $cuentaAdministrativa = $c;
                }
            }
            if(!$isCuentaValida){
                Utils::MakeLog($this->modulo, 'Procesamiento confirmExternalGastoAdministrativo', "Validación, Cuenta administrativa '{$request->cuentas}' inválida", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta administrativa inválida']);
            }

            $concepto = DB::connection("oracle")->select('
                SELECT
                    tc.cconcepto as cconcepto,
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
                    AND tc.cconcepto = \''.$request->concepto.'\'
            ');
            if ($concepto[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento confirmExternalGastoAdministrativo', "Validación, Concepto '{$request->concepto}' no existe en core bancario", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Concepto no existe en core bancario']);
            }
            $concepto = $concepto[0];

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;

            if (isset($request->benef_bco1_nomb)) {
                $nombre = str_replace(' ', '', strtolower($request->benef_bco1_nomb));
                $cleanNombre = preg_replace('/[^A-Za-z0-9\-]/', '', $nombre);

                if (
                    substr($cleanNombre,0,9) == "banescosa" ||
                    substr($cleanNombre,0,13) == "banescopanama"
                ) {
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternalGastoAdministrativo', "Validación, cancel banks. benef_bco1_nomb={$request->benef_bco1_nomb}, swiftBeneficiary={$request->swiftBeneficiary}", Auth::user()->id);
                    return response()->json(['cancelBanks' => true], 422);
                }

                if ($request->swiftBeneficiary != "") {
                    $swiftCode = str_replace(' ', '', strtolower($request->swiftBeneficiary));
                    if (
                        substr($swiftCode,0,6) == "banspa"
                    ) {
                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternalGastoAdministrativo', "Validación, cancel banks. benef_bco1_nomb={$request->benef_bco1_nomb}, swiftBeneficiary={$request->swiftBeneficiary}", Auth::user()->id);
                        return response()->json(['cancelBanks' => true], 422);
                    }
                }
            }

            Utils::MakeLog($this->modulo, 'Procesamiento en confirmExternalGastoAdministrativo', "Ok, flujo de confirmación de trx manual externa de gasto administrativo", Auth::user()->id);
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmExternalGastoAdministrativo', 'Error en confirmación de external de trx manual externa de gastos administrativos:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formExternalConfirm(Request $request)
    {
        try {

            $data = $request;

            $userLogged = Auth::user();

            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $producto = Productos::where('CPRODUCTO', $from->cproducto)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();


            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';
            $cobro = 0;

            //Cobro de comision
            $cobro = 0;
            $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                ->where('ctransaccion', 2083)
                ->where('rubro', 4)
                ->where('csubsistema_cuenta', $from->csubsistema)
                ->where('cestatuscuenta', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();


            if ($comision == null || count($comision) == 0) {

                $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                    ->where('ctransaccion', 2083)
                    ->where('cgrupoproducto', $from->cgrupoproducto)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            } else {
                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            }

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            //Monto mayor a 6300
            if ($user->acceso_comision_ext == 0) {
                if ($amount >= 6300) {
                    $cobro = 0;
                    $cobro = ($amount * 0.03);
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }else{
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }
            }else{
                $amount = $amount + $this->aplicarCobroComision($cobro);
            }


            //Comienzo de saldo BlOQUEADO
            $blocki = 0;

            $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                ->whereIn('tran_status', [
                    Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                    Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                ]) //registrada
                ->get();

            foreach ($solicitude as $sol) {

                if ($sol->tran_tipo_transf == 'I') {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 6042)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    if ($comision == null || count($comision) == 0) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 6042)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {

                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {

                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                } else {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 2083)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    if ($comision == null) {
                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 2083)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                    if ($user->acceso_comision_ext == 0) {
                        if ($sol->tran_monto >= 6300) {
                            $cobro = 0;
                            $cobro = ($sol->tran_monto * 0.03);
                        }
                    }
                }

                $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

            }

            $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
            $saldoTotal = $saldoMonedaCuenta - $blocki;

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $amount2 = $amount;

            $amount = 0;
            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $amount2 = number_format($amount2, 2, '.','');

            if (floatval($amount2) > $saldoTotal) {

                $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'AUTSOC')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $invalid = false;
                $invalidMsg = "";

                if(isset($sobregiro)){

                    if( $sobregiro->saldomonedacuenta <= 0){
                        $invalidMsg = 'Sobregiro (saldomonedacuenta).';
                        $invalid = true;
                    }

                    $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                    if(floatval($amount2) > $saldoTotal){
                        $invalidMsg = 'Sobregiro (saldo total).';
                        $invalid = true;
                    }
                }else{
                    $invalidMsg = 'Saldo insuficiente.';
                    $invalid = true;
                }

                if(!$invalid){
                    Utils::MakeLog($this->modulo, 'Procesamiento en formExternalConfirm', "Validación, {$invalidMsg}. Cuenta: {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => $invalidMsg]);
                }

            }

            $title='Confirmación de Transferencia Externa';

            if ($request->benef != 'new') {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                //Nombre del beneficiario
                $data->benef_benef_nomb = $to->benef_benef_nomb;
                $data->benef_benef_dir = $to->benef_benef_dir;
                $data->benef_benef_mail = $to->benef_benef_mail;
                $data->benef_benef_rif = $to->benef_benef_rif;
                $data->benef_benef_cta = $to->benef_benef_cta;
                $data->tran_benef_country = $to->final_benef_bco_pais;
//                $data->tran_benef_country = $request->tran_benef_country;

                //Informacion del banco beneficiario
                $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                $data->benef_bco1_dir = $to->benef_bco1_dir;
                $data->benef_bco1_pais = $to->benef_bco1_pais;
                $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                $data->benef_bco1_cta = $to->benef_bco1_cta;
                $data->benef_bco1_iban = $to->benef_bco1_iban;
                $data->benef_bco1_aba = $to->benef_bco1_aba;
                $data->benef_bco1_swift = $to->benef_bco1_swift;
                $data->tran_bco1_country = $to->benef_bco1_pais;
//                $data->tran_bco1_country = $request->tran_bco1_country;

                //Informacion del banco intermedio
                $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                $data->benef_bco2_dir = $to->benef_bco2_dir;
                $data->benef_bco2_pais = $to->benef_bco2_pais;
                $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                $data->benef_bco2_aba = $to->benef_bco2_aba;
                $data->benef_bco2_swift = $to->benef_bco2_swift;
                $data->tran_bco2_country = $to->benef_bco2_pais;
            }

            $cobro = $this->aplicarCobroComision($cobro ?? 0);

            Utils::MakeLog($this->modulo, 'Procesamiento formExternalConfirm', 'Ok, flujo de formulario de confirmación de trx manual externa' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formExternalConfirm',
                compact(
                    'title', 'from', 'saldo', 'producto', 'cobro',
                    'saldoTotal', 'amount2', 'data', 'countries', 'amount'
                )
            );

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formExternalConfirm', 'Error en formulario de confirmación de trx manual externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function formExternalConfirmGastoAdministrativo(Request $request)
    {
        try {

            $data = $request;

            $userLogged = Auth::user();

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $isCuentaValida = false;
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $isCuentaValida = true;
                    $cuentaAdministrativa = $c;
                }
            }
            if(!$isCuentaValida){
                Utils::MakeLog($this->modulo, 'Procesamiento formExternalConfirmGastoAdministrativo', "Cuenta administrativa '{$request->cuentas}' inválida", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta administrativa inválida']);
            }

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $isCuentaValida = false;
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $isCuentaValida = true;
                    $cuentaAdministrativa = $c;
                }
            }
            if(!$isCuentaValida){
                Utils::MakeLog($this->modulo, 'Procesamiento formExternalConfirmGastoAdministrativo', "Cuenta administrativa '{$request->cuentas}' inválida", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta administrativa inválida']);
            }

            $concepto = DB::connection("oracle")->select('
                SELECT
                    tc.cconcepto as cconcepto,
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
                    AND tc.cconcepto = \''.$request->concepto.'\'
            ');
            if ($concepto[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento formExternalConfirmGastoAdministrativo', "Concepto '{$request->concepto}' no existe en core bancario", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Concepto no existe en core bancario']);
            }
            $concepto = $concepto[0];

            $cuentaNostro = DB::connection("oracle")->select('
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
                    TC.csubsistema = \'04\'
                    AND TC.cgrupoproducto = \'90\'
                    AND TC.cestatuscuenta = \'002\'
                    AND TC.ccuenta = \''.$request->cuenta_nostro.'\'
            ');
            if ($cuentaNostro[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento formExternalConfirmGastoAdministrativo', "Cuenta nostro '{$request->cuenta_nostro}' no existe en core bancario", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta nostro no existe en core bancario']);
            }
            $cuentaNostro = $cuentaNostro[0];

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';
            $cobro = 0;

            $amount2 = $amount;

            $amount = 0;
            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $amount2 = number_format($amount2, 2, '.','');

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            if ($request->benef != 'new') {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                //Nombre del beneficiario
                $data->benef_benef_nomb = $to->benef_benef_nomb;
                $data->benef_benef_dir = $to->benef_benef_dir;
                $data->benef_benef_mail = $to->benef_benef_mail;
                $data->benef_benef_rif = $to->benef_benef_rif;
                $data->benef_benef_cta = $to->benef_benef_cta;
                $data->tran_benef_country = $to->final_benef_bco_pais;
//                $data->tran_benef_country = $request->tran_benef_country;

                //Informacion del banco beneficiario
                $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                $data->benef_bco1_dir = $to->benef_bco1_dir;
                $data->benef_bco1_pais = $to->benef_bco1_pais;
                $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                $data->benef_bco1_cta = $to->benef_bco1_cta;
                $data->benef_bco1_iban = $to->benef_bco1_iban;
                $data->benef_bco1_aba = $to->benef_bco1_aba;
                $data->benef_bco1_swift = $to->benef_bco1_swift;
                $data->tran_bco1_country = $to->benef_bco1_pais;
//                $data->tran_bco1_country = $request->tran_bco1_country;

                //Informacion del banco intermedio
                $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                $data->benef_bco2_dir = $to->benef_bco2_dir;
                $data->benef_bco2_pais = $to->benef_bco2_pais;
                $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                $data->benef_bco2_aba = $to->benef_bco2_aba;
                $data->benef_bco2_swift = $to->benef_bco2_swift;
                $data->tran_bco2_country = $to->benef_bco2_pais;
            }

            $title='Confirmación de Transferencia Externa de Gasto Administrativo';

            Utils::MakeLog($this->modulo, 'formExternalConfirmGastoAdministrativo', 'Ok, flujo de formulario de confirmación de trx manual externa de gasto administrativo', Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formExternalConfirmGastoAdministrativo',
                compact(
                    'title', 'amount2', 'data', 'amount',
                    'concepto', 'cuentaAdministrativa', 'cuentaNostro', 'countries'

                )
            );

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formExternalConfirmGastoAdministrativo', 'Error en formulario de confirmación de trx manual externa de gastos administrativos:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function saveExternal(Request $request)
    {
        try {

            $userLogged = Auth::user();

            $persona_core = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();
            $from = Cuentas::where('CPERSONA_CLIENTE', $persona_core->cpersona)
                ->where('CCUENTA',$request->from)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();
            $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();
            $shouldPersistNewBeneficiary = $request->benef == 'new' && !is_null($clienteAcceso);

            /**
             * Buscar si ya existe un usuario con esta cuenta
             */
            $isNewPersonaEbanking = false;
            $persona_ebanking = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                ->first();

            if (is_null($persona_ebanking)) {
                $persona_ebanking = new tbl_itt_personas();
                $persona_ebanking->per_spais = $persona_core->cpais;
                $persona_ebanking->per_sid_pais = $persona_core->identificacion;
                $persona_ebanking->per_sncorto = $persona_core->nombrelegal;
                $persona_ebanking->per_ctipo = substr($persona_core->ctipopersona, 0, 1);
                $persona_ebanking->per_iresp_relac = 1257;
                $persona_ebanking->per_iapoderado = 0;
                $persona_ebanking->per_stelefono = 0;
                $persona_ebanking->per_snotas = "";
                $persona_ebanking->per_sid_otro = 0;
                $persona_ebanking->per_icreador = 17;
                $persona_ebanking->per_fcreacion = Carbon::now();
                $persona_ebanking->per_especial = 0;
                $persona_ebanking->save();
                $isNewPersonaEbanking = true;
            }

            if ($request->benef == 'new') {
                $carteraCliente = null;
                if ($shouldPersistNewBeneficiary) {
                    $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)
                        ->where('car_cb_cuenta', $clienteAcceso->acceso_cta)
                        ->first();
                    if (is_null($carteraCliente)) {
                        $carteraCliente = adm_carteras::where('car_icliente', $persona_ebanking->per_icodigo)
                            ->where('car_cb_cuenta', $from->ccuenta)
                            ->first();
                    }
                    if (is_null($carteraCliente)) {
                        throw new \Exception('Cartera de cliente con acceso web no existe', 1001);
                    }
                }

                $to = new tbl_benef_transf();
                if ($shouldPersistNewBeneficiary) {
                    $to->benef_cod_cli = $isNewPersonaEbanking == true ? $persona_ebanking->per_icodigo : $carteraCliente->car_icliente;
                }
                $to->benef_fch_reg = Carbon::now()->format('Y-m-d H:i:s');//Nombre del beneficiario
                $to->benef_benef_nomb = $request->benef_benef_nomb;
                $to->benef_benef_dir = $request->benef_benef_dir;
                $to->benef_benef_mail = $request->benef_benef_mail;
                $to->benef_benef_rif = $request->benef_benef_rif;
                $to->final_benef_bco_pais = $request->tran_benef_country;
                $to->benef_benef_cta = $request->benef_benef_cta;//Informacion del banco beneficiario
                $to->benef_bco1_nomb = $request->benef_bco1_nomb;
                $to->benef_bco1_dir = $request->benef_bco1_dir;
                $to->benef_bco1_pais = $request->benef_bco1_pais;
                $to->benef_bco1_ciudad = $request->benef_bco1_ciudad;
                $to->benef_bco1_zipcode = $request->benef_bco1_zipcode;
                $to->benef_bco1_cta = $request->benef_bco1_cta;
                $to->benef_bco1_iban = $request->benef_bco1_iban;
                $to->benef_bco1_aba = $request->benef_bco1_aba;
                $to->benef_bco1_swift = $request->benef_bco1_swift;//Informacion del banco intermedio
                $to->benef_bco2_nomb = $request->benef_bco2_nomb;
                $to->benef_bco2_dir = $request->benef_bco2_dir;
                $to->benef_bco2_pais = $request->benef_bco2_pais;
                $to->benef_bco2_ciudad = $request->benef_bco2_ciudad;
                $to->benef_bco2_zipcode = $request->benef_bco2_zipcode;
                $to->benef_bco2_aba = $request->benef_bco2_aba;
                $to->benef_bco2_swift = $request->benef_bco2_swift;
                $to->created_at = Carbon::now()->format('Y-m-d H:i:s');
                if ($shouldPersistNewBeneficiary) {
                    $to->save();
                }
                // $ultimoBenefCod = tbl_benef_transf::max('benef_cod');

            } else {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
            }

            if ($to != null) {

                $portafolio = adm_carteras::where('car_cb_cliente', $request->cliente)
                    ->where('car_cb_cuenta', $from->ccuenta)
                    ->first();

                if (is_null($portafolio)) {
                    $portafolio = adm_carteras::where('car_icliente', $persona_ebanking->per_icodigo)
                        ->where('car_cb_cuenta', $from->ccuenta)
                        ->first();
                }

                if (is_null($portafolio)) {
                    // throw new \Exception('Portafolio no existe', 1001);

                    /**
                     * Crear la cartera de usuario
                     */
                    $portafolio = new adm_carteras();
                    $portafolio->car_fapertura = Carbon::now();
                    $portafolio->car_stp_cartera = "CL02";
                    $portafolio->car_icliente = $persona_ebanking->per_icodigo;
                    $portafolio->car_sdiv_base = $from->cmoneda;
                    $portafolio->car_igerente = "1257";
                    $portafolio->car_dmargen_per = "100";
                    $portafolio->car_ctp_especial = true;
                    $portafolio->car_cestado = "0";
                    $portafolio->car_scontable = "00";
                    $portafolio->car_cb_cliente = $request->cliente;
                    $portafolio->car_cb_cuenta = $from->ccuenta;
                    $portafolio->save();
                }

                $data = [
                    'tran_cod'             => Utils::FMMax_Cod_ITT("tran_cod", "cmu_sol_transf"),
                    'tran_cod_cli'         => $portafolio->car_icliente ?? '0',
                    'tran_monto'           => $request->monto,
                    'tran_fch_reg'         => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                    'tran_fch_sol'         => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                    'tran_fch_valor'       => Carbon::createFromFormat('Y-m-d', $request->vDate)->format('Y-m-d H:i:s'),
                    'tran_benef_nomb'      => $to->benef_benef_nomb,
                    'tran_benef_cta'       => $to->benef_benef_cta,
                    'tran_benef_dir'       => $to->benef_benef_dir,
                    'tran_benef_dpago'     => $request->memo,
                    'tran_benef_rep'       => '',
                    'tran_benef_rif'       => $to->benef_benef_rif,
                    'tran_benef_id'        => ($request->benef == 'new' && !$shouldPersistNewBeneficiary) ? null : $to->benef_cod,
                    'tran_benef_relacion'  => "",
                    'tran_benef_otros'     => "",
                    'tran_benef_accionista' => "",
                    'tran_benef_mail'      => $to->benef_benef_mail,
                    'tran_benef_country'   => $request->tran_benef_country,

                    /*
                    * BANCO BENEFICIARIO
                    */
                    'tran_bco1_nomb'       => $to->benef_bco1_nomb,
                    'tran_bco1_dir'        => $to->benef_bco1_dir,
                    'tran_bco1_aba'        => $to->benef_bco1_aba,
                    'tran_bco1_cta'        => $to->benef_bco1_cta,
                    'tran_bco1_swift'      => $to->benef_bco1_swift,
                    'tran_bco1_ciudad'     => $to->benef_bco1_ciudad,
                    'tran_bco1_pais'       => $to->benef_bco1_pais,
                    'tran_bco1_zipcode'    => $to->benef_bco1_zipcode,
                    'tran_bco1_country'    => $request->tran_bco1_country,

                    /**
                     * BANCO INTERMEDIARIO
                     */
                    'tran_bco2_nomb'       => $to->benef_bco2_nomb,
                    'tran_bco2_dir'        => $to->benef_bco2_dir,
                    'tran_bco2_aba'        => $to->benef_bco2_aba,
                    'tran_bco2_swift'      => $to->benef_bco2_swift,
                    'tran_bco2_ciudad'     => $to->benef_bco2_ciudad,
                    'tran_bco2_pais'       => $to->benef_bco2_pais,
                    'tran_bco2_zipcode'    => $to->benef_bco2_zipcode,
                    'tran_ccuenta'         => $from->ccuenta,
                    'tran_elim_sta'        => "0",
                    'tran_elim_fch'        => null,
                    'tran_elim_user'       => null,
                    'tran_elim_mot'        => null,
                    'tran_bco2_country'    => $request->tran_bco2_country,
                    'tran_status'          => ($clienteAcceso && ($clienteAcceso->acceso_tipo_usuario == 3)) ?
                                                "9" :
                                                Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    'tran_obs'             => "",
                    'tran_swift'           => null,
                    'tran_bco1_iban'       => $to->benef_bco1_iban,
                    'tran_cod_user'        => $clienteAcceso->acceso_login ?? null,
                    'tran_cli_portaf'      => $portafolio->car_inumero ?? 0,
                    'tran_proposito'       => "5",
                    'tran_prop_otros'      => $request->memo,
                    'tran_prop_wire'       => "",
                    'tran_remitente'       => "",
                    'tran_benef_diff'      => "",
                    'tran_tipo_transf'     => "E",
                    'tran_benef_ffurther'  => "",
                    'tran_autorizada'      => "0",
                    'tran_anulada_motivo'  => "",
                    'tran_moneda'          => $from->cmoneda,
                    'tran_reg_quien'       => "C",
                    'tran_tipo_pago'       => "0",
                    'canal_origen'         => Constants::TRANSFERENCIA_ORIGEN_CANALES,
                    'tran_hora_sol'        => Carbon::now()->format("h:i:s A"),
                    'created_at'           => Carbon::now()->format('Y-m-d H:i:s'),
                ];

                $lastInsertId = tbl_sol_transf::insertGetId($data);
                $item = tbl_sol_transf::where('tran_cod', $lastInsertId)->first();

                Utils::aud_transf($userLogged,$item);

                if (env('APP_ENV') == 'Production') {

                    if($clienteAcceso){
                        try {
                            $to_mail = ($clienteAcceso->acceso_email != "") ? $clienteAcceso->acceso_email : "webmaster@compass-bank.com";
                            Mail::to($to_mail)
                                ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                            $item->notificado = true;
                            $item->save();
                        } catch (\Exception $e) {
                            Utils::MakeLog($this->modulo, 'Error envio mail saveExternal', "Error en saveExternal (trx #{$item->tran_cod}), envío de mail: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                            $item->sis_error = $e->getTraceAsString();
                            $item->notificado = false;
                            $item->save();
                        }
                    }

                    if (Auth::user()->acceso_cod_cli != 3666099) {
                        try {
                            Mail::to('operacionesfinancieras@compass-bank.com')
                                ->bcc('webmaster@compass-bank.com')
                                ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                        } catch (\Exception $e) {
                            Utils::MakeLog($this->modulo, 'Error envio mail saveExternal', "Error en saveExternal (trx #{$item->tran_cod}), envío de mail: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                        }
                    }

                }

                $options = array(
                    'cluster' => env('PUSHER_APP_CLUSTER'),
                    'useTLS' => true
                );

                $pusher = new Pusher(
                    env('PUSHER_APP_KEY'),
                    env('PUSHER_APP_SECRET'),
                    env('PUSHER_APP_ID'),
                    $options
                );
                $data = array('message' => 'Nueva Transaccion External Request ' . sprintf("CBPSD%04s", $item->tran_cod));
                $pusher->trigger('transfer', 'transfer', $data);

                Utils::MakeLog($this->modulo, 'Procesamiento saveExternal', 'Se guardó correctamente la trx manual externa con id: '.$item->tran_cod, Auth::user()->id);

                return response()->json(['ok' => true, 'id' => sprintf("CBPSD%04s", $item->tran_cod)]);

            } else {
                Utils::MakeLog($this->modulo, 'Procesamiento saveExternal', "Cliente no encontrado, ni nuevo, ni existente. benef={$request->benef}", Auth::user()->id);
                throw new \Exception('Cliente no encontrado, ni nuevo, ni existente', 1001);
            }

         }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error saveExternal', 'Error en guardado de trx manual externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function saveExternalGastoAdministrativo(Request $request)
    {
        try {

            $userLogged = Auth::user();

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();
            $cuentaAdministrativa = null;
            foreach($parametroGastoAdministrativo->valor->CPERSONA_CLIENTE as $c){
                if($c->ccuenta == $request->cuentas){
                    $cuentaAdministrativa = $c;
                }
            }

            $portafolio = adm_carteras::where('car_cb_cuenta', $cuentaAdministrativa->ccuenta)->first();
            if (is_null($portafolio)) {
                Utils::MakeLog($this->modulo, 'Procesamiento saveExternalGastoAdministrativo', "Validación, Error al asociar la cartera de cuenta administrativa: {$request->cuentas}", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Error al asociar la cartera de cuenta administrativa.']);

            }

            $concepto = DB::connection("oracle")->select('
                SELECT
                    tc.cconcepto as cconcepto,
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
                    AND tc.cconcepto = \''.$request->concepto.'\'
            ');
            $concepto = $concepto[0];

            $cuentaNostro = DB::connection("oracle")->select('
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
                    TC.csubsistema = \'04\'
                    AND TC.cgrupoproducto = \'90\'
                    AND TC.cestatuscuenta = \'002\'
                    AND TC.ccuenta = \''.$request->cuenta_nostro.'\'
            ');
            if ($cuentaNostro[0] == null) {
                Utils::MakeLog($this->modulo, 'Procesamiento saveExternalGastoAdministrativo', "Validación, Cuenta nostro no existe en core bancario: {$request->cuenta_nostro}", Auth::user()->id);
                return response()->json(['ok' => false, 'msg' => 'Cuenta nostro no existe en core bancario']);
            }
            $cuentaNostro = $cuentaNostro[0];

            if ($request->benef == 'new') {

                $carteraCliente = adm_carteras::where('car_icliente', $parametroGastoAdministrativo->valor->per_personas->per_icodigo)
                        ->where('car_sdiv_base', $cuentaAdministrativa->moneda)
                        ->where('car_cb_cuenta', $cuentaAdministrativa->ccuenta)
                        ->first();

                $to = new tbl_benef_transf();
                $to->benef_cod_cli = $carteraCliente->car_icliente;
                $to->benef_fch_reg = Carbon::now()->format('Y-m-d H:i:s');//Nombre del beneficiario
                $to->benef_benef_nomb = $request->benef_benef_nomb;
                $to->benef_benef_dir = $request->benef_benef_dir;
                $to->benef_benef_mail = $request->benef_benef_mail;
                $to->benef_benef_rif = $request->benef_benef_rif;
                $to->final_benef_bco_pais = $request->tran_benef_country;
                $to->benef_benef_cta = $request->benef_benef_cta;//Informacion del banco beneficiario
                $to->benef_bco1_nomb = $request->benef_bco1_nomb;
                $to->benef_bco1_dir = $request->benef_bco1_dir;
                $to->benef_bco1_pais = $request->benef_bco1_pais;
                $to->benef_bco1_ciudad = $request->benef_bco1_ciudad;
                $to->benef_bco1_zipcode = $request->benef_bco1_zipcode;
                $to->benef_bco1_cta = $request->benef_bco1_cta;
                $to->benef_bco1_iban = $request->benef_bco1_iban;
                $to->benef_bco1_aba = $request->benef_bco1_aba;
                $to->benef_bco1_swift = $request->benef_bco1_swift;//Informacion del banco intermedio
                $to->benef_bco2_nomb = $request->benef_bco2_nomb;
                $to->benef_bco2_dir = $request->benef_bco2_dir;
                $to->benef_bco2_pais = $request->benef_bco2_pais;
                $to->benef_bco2_ciudad = $request->benef_bco2_ciudad;
                $to->benef_bco2_zipcode = $request->benef_bco2_zipcode;
                $to->benef_bco2_aba = $request->benef_bco2_aba;
                $to->benef_bco2_swift = $request->benef_bco2_swift;
                $to->created_at = Carbon::now()->format('Y-m-d H:i:s');
                $to->save();

            } else {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
            }

            $data = [
                'tran_cod'             => Utils::FMMax_Cod_ITT("tran_cod", "cmu_sol_transf"),
                'tran_cod_cli'         => $portafolio->car_icliente,
                'tran_monto'           => $request->monto,
                'tran_fch_reg'         => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                'tran_fch_sol'         => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                'tran_fch_valor'       => Carbon::createFromFormat('Y-m-d', $request->vDate)->format('Y-m-d H:i:s'),
                'tran_ccuenta'         => $portafolio->car_cb_cuenta,
                'tran_status'          => Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                'tran_cli_portaf'      => $portafolio->car_inumero,
                'tran_moneda'          => $cuentaAdministrativa->moneda,
                'tconceptos_id'        => $concepto->cconcepto,
                'tconceptos_nombre'    => mb_substr($concepto->descripcion_concepto, 0, 100, "UTF-8"),
                'tcuenta_nostro_id'    => $cuentaNostro->ccuenta,
                'tcuenta_nostro_nombre'=> mb_substr($cuentaNostro->nombrecuenta, 0, 100, "UTF-8"),

                'tran_benef_nomb'      => $to->benef_benef_nomb,
                'tran_benef_cta'       => $to->benef_benef_cta,
                'tran_benef_dir'       => $to->benef_benef_dir,
                'tran_benef_dpago'     => $request->memo,
                'tran_benef_rep'       => '',
                'tran_benef_rif'       => $to->benef_benef_rif,
                'tran_benef_id'        => $to->benef_cod,
                'tran_benef_relacion'  => "",
                'tran_benef_otros'     => "",
                'tran_benef_accionista' => "",
                'tran_benef_mail'      => $to->benef_benef_mail,
                'tran_benef_country'   => $request->tran_benef_country,

                /*
                * BANCO BENEFICIARIO
                */
                'tran_bco1_nomb'       => $to->benef_bco1_nomb,
                'tran_bco1_dir'        => $to->benef_bco1_dir,
                'tran_bco1_aba'        => $to->benef_bco1_aba,
                'tran_bco1_cta'        => $to->benef_bco1_cta,
                'tran_bco1_swift'      => $to->benef_bco1_swift,
                'tran_bco1_ciudad'     => $to->benef_bco1_ciudad,
                'tran_bco1_pais'       => $to->benef_bco1_pais,
                'tran_bco1_zipcode'    => $to->benef_bco1_zipcode,
                'tran_bco1_country'    => $request->tran_bco1_country,
                'tran_bco1_iban'       => $to->benef_bco1_iban,

                /**
                 * BANCO INTERMEDIARIO
                 */
                'tran_bco2_nomb'       => $to->benef_bco2_nomb,
                'tran_bco2_dir'        => $to->benef_bco2_dir,
                'tran_bco2_aba'        => $to->benef_bco2_aba,
                'tran_bco2_swift'      => $to->benef_bco2_swift,
                'tran_bco2_ciudad'     => $to->benef_bco2_ciudad,
                'tran_bco2_pais'       => $to->benef_bco2_pais,
                'tran_bco2_zipcode'    => $to->benef_bco2_zipcode,
                'tran_bco2_country'    => $request->tran_bco2_country,

                'tran_elim_sta'        => "0",
                'tran_elim_fch'        => null,
                'tran_elim_user'       => null,
                'tran_elim_mot'        => null,
                'tran_obs'             => "",
                'tran_swift'           => null,
                'tran_cod_user'        => null,
                'tran_proposito'       => "5",
                'tran_prop_otros'      => $request->memo,
                'tran_prop_wire'       => "",
                'tran_remitente'       => "",
                'tran_benef_diff'      => "",
                'tran_tipo_transf'     => "E",
                'tran_benef_ffurther'  => "",
                'tran_autorizada'      => "0",
                'tran_anulada_motivo'  => "",
                'tran_reg_quien'       => "C",
                'tran_tipo_pago'       => "0",
                'canal_origen'         => Constants::TRANSFERENCIA_ORIGEN_CANALES,
                'tipo_uso'             => Constants::TRANSFERENCIA_TIPO_USO_ADMINISTRATIVO,
                'tran_hora_sol'        => Carbon::now()->format("h:i:s A"),
                'created_at'           => Carbon::now()->format('Y-m-d H:i:s'),
            ];

            $lastInsertId = tbl_sol_transf::insertGetId($data);
            $item = tbl_sol_transf::where('tran_cod', $lastInsertId)->first();

            Utils::aud_transf($userLogged,$item);

            if (env('APP_ENV') == 'Production') {
                if (Auth::user()->acceso_cod_cli != 3666099) {
                    try {
                        Mail::to('operacionesfinancieras@compass-bank.com')
                            ->bcc('webmaster@compass-bank.com')
                            ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                    } catch (\Exception $e) {
                        Utils::MakeLog($this->modulo, 'Error saveExternalGastoAdministrativo', "Error en saveExternalGastoAdministrativo trx #{$item->tran_cod}, envío de mail: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
                    }
                }
            }

            $options = array(
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'useTLS' => true
            );

            $pusher = new Pusher(
                env('PUSHER_APP_KEY'),
                env('PUSHER_APP_SECRET'),
                env('PUSHER_APP_ID'),
                $options
            );
            $data = array('message' => 'Nueva Transaccion External Request Gastos Administrativos' . sprintf("CBPSD%04s", $item->tran_cod));
            $pusher->trigger('transfer', 'transfer', $data);

            Utils::MakeLog($this->modulo, 'Procesamiento saveExternalGastoAdministrativo', 'Se guardó correctamente la trx manual externa de gasto administrativo con id: '.$item->tran_cod, Auth::user()->id);

            return response()->json(['ok' => true, 'id' => sprintf("CBPSD%04s", $item->tran_cod)]);

         }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error saveExternalGastoAdministrativo', 'Error en guardado de trx manual externa de gasto administrativo:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formBancamigaExternal()
    {
        try {

            $user = Auth::user();
            $title='Transferencia Externa Bancamiga';

            $route=route('transferManual.saveBancamigaExternal');
            $requestDate = \Carbon\Carbon::now();
            $valueDate = $this->getFechaValor();

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            Utils::MakeLog($this->modulo, 'Form formBancamigaExternal', 'El usuario ingresó en el formulario de trx manual Bancamiga externa' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formBancamigaExternal',
                compact('title', 'route','requestDate','valueDate', 'countries')
            );
        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formBancamigaExternal', 'Error en formulario de trx manual Bancamiga externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            return response()->json("Error en el servidor");
        }
    }

    /**
     * Verifica si el beneficiario seleccionado del directorio posee
     * data en el campo:
     * -Pais de banco beneficiario final
     * -Pais de beneficiario final
     *
     * @param Request $request
     */
    public function confirmExistingDataFromBancamigaExternalBen(Request $request)
    {
        try{

            $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

            // validacion de formulario

            if ($request->has('monto')) {
                $montoLimpio = str_replace(',', '', $request->monto);
                $request->merge(['monto' => $montoLimpio]);
            }

            $validator = Validator::make($request->all(), [
                'cliente' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            $fail('Cliente no existe');
                            return;
                        }
                    }
                ],
                'cuentas' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        $user = Persona::where('CPERSONA', $request->cliente)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$user) {
                            // Esta validación es redundante si 'cliente' ya fue validado, pero se mantiene por seguridad.
                            $fail('Cliente no existe');
                            return;
                        }
                        $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                            ->where('CCUENTA', $value)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if (!$from) {
                            $fail('Cuenta origen no pertenece al cliente');
                            return;
                        }
                    }
                ],
                'benef' => [
                    'required',
                    function ($attribute, $value, $fail) use ($request) {
                        if ($value != 'new') {
                            if (!tbl_benef_transf::where('benef_cod', $value)->first()) {
                                $fail('Beneficiario no existe en el directorio');
                            }
                        }
                    }
                ],
                'generatorClient' => [
                    'required',
                    'string',
                    'max:250',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'bancamigaAccount' => [
                    'required',
                    'string',
                    'max:20',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'cli_bncmiga_adress' => [
                    'required',
                    'string',
                    'max:200',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'cli_bncmiga_account' => [
                    'required',
                    'string',
                    'size:20',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],

                'monto' => 'required|numeric|min:0.01',
                'memo' => 'required|string|max:255|'.'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS,

                'rDate' => 'required|date',
                'vDate' => 'required|date|after_or_equal:rDate',

                // =================================================================================
                // CAMPOS CONDICIONALES PARA CREACIÓN DE NUEVO BENEFICIARIO (required_if:benef,new)
                // =================================================================================

                // DETALLES DEL BENEFICIARIO
                'benef_benef_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_benef_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:500',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_benef_mail' => [
                    'nullable',
                    'sometimes',
                    'email',
                    'max:100'
                ],
                'benef_benef_cta' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'regex:'.Regex::REGEX_CUENTAS,
                    'max:50',
                ],
                'tran_benef_country' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del beneficiario es inválido');
                        }
                    }
                ],

                // DETALLES DEL BANCO BENEFICIARIO (BCO1)
                'benef_bco1_nomb' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'tran_bco1_country' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del banco beneficiario es inválido');
                        }
                    }
                ],
                'benef_bco1_dir' => [
                    'required_if:benef,new',
                    'nullable',
                    'string',
                    'max:500',
                ],
                // SWIFT/ABA/IBAN (Beneficiario)
                'benef_bco1_swift' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_bco1_aba' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_bco1_iban' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],

                // DETALLES DEL BANCO INTERMEDIARIO (BCO2)
                'benef_bco2_nomb' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:100',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'tran_bco2_country' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:10',
                    'regex:'.Regex::REGEX_ONLY_LETTERS,
                    function ($attribute, $value, $fail) use ($request) {
                        if (!tbl_itt_pais::where('zpa_scodigo', $value)->exists()){
                            $fail('El país del banco intermediario es inválido');
                        }
                    }
                ],
                'benef_bco2_dir' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:500',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                // SWIFT/ABA (Intermediario)
                'benef_bco2_swift' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],
                'benef_bco2_aba' => [
                    'nullable',
                    'sometimes',
                    'string',
                    'max:50',
                    'regex:'.Regex::REGEX_ALPHANUMERIC_WITH_CHARS
                ],

            ], [
                'cliente.required' => 'Cliente es requerido',
                'cuentas.required' => 'La cuenta es requerida',
                'benef.required' => 'el beneficiario es requerido',

                'monto.required' => 'Monto es requerido',
                'monto.numeric' => 'Monto inválido',
                'monto.min' => 'Monto debe ser mayor a cero',

                'memo.required' => 'Descripción es requerida',
                'memo.string' => 'Descripción es inválida',
                'memo.max' => 'Descripción es muy larga',
                'memo.regex' => 'Descripción es inválida',

                'generatorClient.required' => 'El nombre del cliente generador es requerido',
                'generatorClient.string' => 'El nombre del cliente generador es inválido',
                'generatorClient.max' => 'El nombre del cliente generador es muy largo',
                'generatorClient.regex' => 'El nombre del cliente generador es inválido',

                'bancamigaAccount.required' => 'La ID usuario es requerida',
                'bancamigaAccount.string' => 'La  ID usuario es inválida',
                'bancamigaAccount.max' => 'La  ID usuario es muy larga',
                'bancamigaAccount.regex' => 'La  ID usuario es inválida',

                'cli_bncmiga_adress.required' => 'La dirección del pagador es requerida',
                'cli_bncmiga_adress.string' => 'La dirección del pagador es inválida',
                'cli_bncmiga_adress.max' => 'La dirección del pagador es muy larga',
                'cli_bncmiga_adress.regex' => 'La dirección del pagador es inválida',

                'cli_bncmiga_account.required' => 'La cuenta Bancamiga es requerida',
                'cli_bncmiga_account.string' => 'La cuenta Bancamiga es inválida',
                'cli_bncmiga_account.size' => 'La cuenta Bancamiga debe ser de 20 números',
                'cli_bncmiga_account.regex' => 'La cuenta Bancamiga es inválida',

                'rDate.required' => 'La fecha de solicitud es requerida',
                'vDate.required' => 'La fecha de validación es requerida',
                'vDate.after_or_equal' => 'Debe ser igual o mayor a la fecha de solicitud',

                // MENSAJES PARA NUEVOS BENEFICIARIOS

                'benef_benef_nomb.required_if' => 'El nombre del beneficiario es requerido',
                'benef_benef_nomb.string' => 'El nombre del beneficiario es inválido',
                'benef_benef_nomb.max' => 'El nombre del beneficiario es muy largo',
                'benef_benef_nomb.regex' => 'El nombre del beneficiario es inválido',

                'benef_benef_dir.required_if' => 'La dirección del beneficiario es requerida',
                'benef_benef_dir.string' => 'La dirección del beneficiario es inválida',
                'benef_benef_dir.max' => 'La dirección del beneficiario es muy largo',
                'benef_benef_dir.regex' => 'La dirección del beneficiario es inválida',

                'benef_benef_mail.email' => 'Email del beneficiario es inválido',
                'benef_benef_mail.max' => 'Email del beneficiario es muy largo',

                'benef_benef_cta.required_if' => 'La cuenta del beneficiario es requerida',
                'benef_benef_cta.string' => 'La cuenta del beneficiario es inválida',
                'benef_benef_cta.max' => 'La cuenta del beneficiario es muy larga',
                'benef_benef_cta.regex' => 'La cuenta del beneficiario es inválida',

                'tran_benef_country.required_if' => 'El país del beneficiario es requerido',
                'tran_benef_country.string' => 'El país del beneficiario es inválido',
                'tran_benef_country.max' => 'El país del beneficiario es muy largo',
                'tran_benef_country.regex' => 'El país del beneficiario es inválido',

                // MENSAJES PARA BANCO BENEFICIARIO

                'benef_bco1_nomb.required_if' => 'El nombre del banco beneficiario es requerido',
                'benef_bco1_nomb.string' => 'El nombre del banco beneficiario es inválido',
                'benef_bco1_nomb.max' => 'El nombre del banco beneficiario es muy largo',
                'benef_bco1_nomb.regex' => 'El nombre del banco beneficiario es inválido',

                'tran_bco1_country.required_if' => 'El país del banco beneficiario es requerido',
                'tran_bco1_country.string' => 'El país del banco beneficiario es inválido',
                'tran_bco1_country.max' => 'El país del banco beneficiario es muy largo',
                'tran_bco1_country.regex' => 'El país del banco beneficiario es inválido',

                'benef_bco1_dir.required_if' => 'La dirección del banco beneficiario es requerida',
                'benef_bco1_dir.string' => 'La dirección del banco beneficiario es inválido',
                'benef_bco1_dir.max' => 'La dirección del banco beneficiario es muy largo',

                'benef_bco1_swift.string' => 'El Swift del banco beneficiario es inválido',
                'benef_bco1_swift.max' => 'El Swift del banco beneficiario es muy largo',
                'benef_bco1_swift.regex' => 'El Swift del banco beneficiario es inválido',

                'benef_bco1_aba.string' => 'El Aba del banco beneficiario es inválido',
                'benef_bco1_aba.max' => 'El Aba del banco beneficiario es muy largo',
                'benef_bco1_aba.regex' => 'El Aba del banco beneficiario es inválido',

                'benef_bco1_iban.string' => 'El Aba del banco beneficiario es inválido',
                'benef_bco1_iban.max' => 'El Aba del banco beneficiario es muy largo',
                'benef_bco1_iban.regex' => 'El Aba del banco beneficiario es inválido',

                // MENSAJES PARA BANCO INTERMEDIARIO

                'benef_bco2_nomb.string' => 'El nombre del banco intermediario es inválido',
                'benef_bco2_nomb.max' => 'El nombre del banco intermediario es muy largo',
                'benef_bco2_nomb.regex' => 'El nombre del banco intermediario es inválido',

                'tran_bco2_country.string' => 'El país del banco intermediario es inválido',
                'tran_bco2_country.max' => 'El país del banco intermediario es muy largo',
                'tran_bco2_country.regex' => 'El país del banco intermediario es inválido',

                'benef_bco2_dir.string' => 'La dirección del banco intermediario es inválida',
                'benef_bco2_dir.max' => 'La dirección del banco intermediario es muy largo',
                'benef_bco2_dir.regex' => 'La dirección del banco intermediario es inválida',

                'benef_bco2_swift.string' => 'El Swift del banco intermediario es inválido',
                'benef_bco2_swift.max' => 'El Swift del banco intermediario es muy largo',
                'benef_bco2_swift.regex' => 'El Swift del banco intermediario es inválido',

                'benef_bco2_aba.string' => 'El Aba del banco intermediario es inválido',
                'benef_bco2_aba.max' => 'El Aba del banco intermediario es muy largo',
                'benef_bco2_aba.regex' => 'El Aba del banco intermediario es inválido',

            ]);

            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 422);
            }

            //=============================================================
            // validaciones de saldo

            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $producto = Productos::where('CPRODUCTO', $from->cproducto)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();


            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';
            $cobro = 0;

            //Cobro de comision
            $cobro = 0;
            $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                ->where('ctransaccion', 2083)
                ->where('rubro', 4)
                ->where('csubsistema_cuenta', $from->csubsistema)
                ->where('cestatuscuenta', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();


            if ($comision == null || count($comision) == 0) {

                $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                    ->where('ctransaccion', 2083)
                    ->where('cgrupoproducto', $from->cgrupoproducto)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            } else {
                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            }

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            //Monto mayor a 6300
            if ($user->acceso_comision_ext == 0) {
                if ($amount >= 6300) {
                    $cobro = 0;
                    $cobro = ($amount * 0.03);
                    $amount = $amount + $this->aplicarCobroComision($cobro);

                }else{
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }
            }else{
                $amount = $amount + $this->aplicarCobroComision($cobro);
            }

            //Comienzo de saldo BlOQUEADO
            $blocki = 0;

            $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                ->whereIn('tran_status', [
                    Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                    Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                ]) //registrada
                ->get();

            foreach ($solicitude as $sol) {

                if ($sol->tran_tipo_transf == 'I') {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 6042)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    if ($comision == null || count($comision) == 0) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 6042)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                } else {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 2083)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    if ($comision == null) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 2083)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                    if ($user->acceso_comision_ext == 0) {
                        if ($sol->tran_monto >= 6300) {
                            $cobro = 0;
                            $cobro = ($sol->tran_monto * 0.03);
                        }
                    }
                }

                $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

            }

            $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
            $saldoTotal = $saldoMonedaCuenta - $blocki;

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $amount2 = $amount;

            $amount = 0;
            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $amount2 = number_format($amount2, 2, '.','');

            if (floatval($amount2) > $saldoTotal) {

                $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'AUTSOC')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $invalid = false;
                $invalidMsg = '';

                if(isset($sobregiro)){
                    if( $sobregiro->saldomonedacuenta <= 0){
                        $invalid = true;
                        $invalidMsg = 'Sobregiro (saldomonedacuenta).';
                    }
                    $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                    if(floatval($amount2) > $saldoTotal){
                        $invalid = true;
                        $invalidMsg = 'Sobregiro (saldo total).';
                    }
                }else{
                    $invalid = true;
                    $invalidMsg = 'Saldo insuficiente.';
                }

                if(!$invalid){
                    Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromBancamigaExternalBen', "Validación, {$invalidMsg}. Cuenta {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => $invalidMsg]);
                }


            }

            // FIN validaciones de saldo
            //=============================================================

            Utils::MakeLog($this->modulo, 'Procesamiento en confirmExistingDataFromBancamigaExternalBen', "Ok, flujo confirmación de beneficiario trx manual Bancamiga externa", Auth::user()->id);
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmExistingDataFromBancamigaExternalBen', 'Error en confirmación de data de formulario de trx manual Bancamiga externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }

    }

    /**
     * Retorna el formulario de confirmacion para
     * transferencias bancamiga externas
     *
     * @param Request $request
     */
    public function confirmBancamigaExternal(Request $request)
    {
        try{

            $data = $request;
            $userLogged = Auth::user();
            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $blSaldo = [];
            $blocki = 0;
            $cobro = 0;
            $to = '';

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            /**
             * Validar que exista la cuenat en el core
             */

            $cuenta = $data->benef_benef_cta;
            if ($request->benef != 'new') {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
                $cuenta = $to->benef_benef_cta;
            }

            if ($from != null) {

                //En caso que el beneficiario, sea manual
                if ($request->benef != 'new') {

                    $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                    //Nombre del beneficiario
                    $data->benef_benef_nomb = $to->benef_benef_nomb;
                    $data->benef_benef_dir = $to->benef_benef_dir;
                    $data->benef_benef_mail = $to->benef_benef_mail;
                    $data->benef_benef_rif = $to->benef_benef_rif;
                    $data->benef_benef_cta = $to->benef_benef_cta;
                    $data->tran_benef_country = $to->final_benef_bco_pais;

                    //Informacion del banco beneficiario
                    $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                    $data->benef_bco1_dir = $to->benef_bco1_dir;
                    $data->benef_bco1_pais = $to->benef_bco1_pais;
                    $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                    $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                    $data->benef_bco1_cta = $to->benef_bco1_cta;
                    $data->benef_bco1_iban = $to->benef_bco1_iban;
                    $data->benef_bco1_aba = $to->benef_bco1_aba;
                    $data->benef_bco1_swift = $to->benef_bco1_swift;
                    $data->tran_bco1_country = $to->benef_bco1_pais;

                    //Informacion del banco intermedio
                    $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                    $data->benef_bco2_dir = $to->benef_bco2_dir;
                    $data->benef_bco2_pais = $to->benef_bco2_pais;
                    $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                    $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                    $data->benef_bco2_aba = $to->benef_bco2_aba;
                    $data->benef_bco2_swift = $to->benef_bco2_swift;
                    $data->tran_bco2_country = $to->benef_bco2_pais;

                    $data->cli_bncmiga_name = $data->generatorClient;
                    $data->cli_bncmiga_id = $data->bancamigaAccount;
                    $data->cli_bncmiga_adress = $data->cli_bncmiga_adress;
                    $data->cli_bncmiga_account = $data->cli_bncmiga_account;

                }

                //Cobro de Comision..
                $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                    ->where('ctransaccion', 6042)
                    ->where('rubro', 4)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                if ($comision == null || count($comision) == 0) {
                    $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                        ->where('ctransaccion', 6042)
                        ->where('cgrupoproducto', $from->cgrupoproducto)
                        ->where('csubsistema_cuenta', $from->csubsistema)
                        ->where('cestatuscuenta', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                } else {
                    foreach ($comision as $comi) {
                        if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                            if (is_null($comi->porcentaje)) {
                                $cobro = $comi->cobromaximo;
                            } else {
                                $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                            }
                        }
                    }
                }

                $amount = $amount + floatval($cobro);

                //COMIENZO DE CALCULO DE SALDO BLOQUEADO
                $blSaldo = [];
                $blocki = 0;
                $cobro = 0;

                $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'DEPVEF')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                    ->whereIn('tran_status', [
                        Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                        Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                        Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                    ]) //registrada
                    ->get();

                foreach ($solicitude as $sol) {
                    if ($sol->tran_tipo_transf == 'I') {
                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 6042)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        if ($comision == null || count($comision) == 0) {
                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 6042)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }
                    } else {
                        $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                            ->where('ctransaccion', 2083)
                            ->where('rubro', 4)
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->first();
                        if ($comision == null) {
                            $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                                ->where('ctransaccion', 2083)
                                ->where('cgrupoproducto', $from->cgrupoproducto)
                                ->where('csubsistema_cuenta', $from->csubsistema)
                                ->where('cestatuscuenta', '002')
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->get();
                            foreach ($comision as $comi) {
                                if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                    if (is_null($comi->porcentaje)) {
                                        $cobro = $comi->cobromaximo;
                                    } else {
                                        $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                    }
                                }
                            }
                        }
                    }
                    $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);
                }

                $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
                $saldoTotal = $saldoMonedaCuenta - $blocki;

                if ($amount > $saldoTotal) {
                    $sobregiro = \App\Models\Saldos::where('CCUENTA', $from->ccuenta)
                        ->where('CATEGORIA', 'AUTSOC')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    if(isset($sobregiro)){
                        if( $sobregiro->saldomonedacuenta <= 0){
                            Utils::MakeLog($this->modulo, 'Procesamiento en confirmBancamigaExternal', "Validación, saldo moneda cuenta '{$from->ccuenta}'", Auth::user()->id);
                            return response()->json(['ok' => false, 'saldoMonedaCuenta' => false]);
                        }
                        $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                        if($amount > $saldoTotal){
                            Utils::MakeLog($this->modulo, 'Procesamiento en confirmBancamigaExternal', "Validación, saldo total cuenta '{$from->ccuenta}'", Auth::user()->id);
                            return response()->json(['ok' => false, 'saldoTotal' => false]);
                        }
                    }else{
                        Utils::MakeLog($this->modulo, 'Procesamiento en confirmBancamigaExternal', "Validación, sobregiro cuenta '{$from->ccuenta}'", Auth::user()->id);
                        return response()->json(['ok' => false, 'sobregiroTrue']);
                    }

                }

                $amount = 0;
                $amount = preg_replace('/[^0-9]/', '', $request->monto);
                $amount = $amount / 100;

                Utils::MakeLog($this->modulo, 'Procesamiento en confirmBancamigaExternal', "Ok, flujo de confirmación de trx manual Bancamiga externa", Auth::user()->id);
                return response()->json(['ok' => true]);

            } else {
                Utils::MakeLog($this->modulo, 'Procesamiento en confirmBancamigaExternal', "Cliente no encontrado, ni nuevo, ni existente. Benef={$request->benef}", Auth::user()->id);
                throw new \Exception('Cliente no encontrado, ni nuevo, ni existente', 1001);
            }

        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error confirmBancamigaExternal', 'Error en confirmación de trx manual Bancamiga externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error = ($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    public function formBancamigaExternalConfirm(Request $request)
    {
        try {

            $data = $request;

            $userLogged = Auth::user();

            $user = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();

            $from = Cuentas::where('CPERSONA_CLIENTE', $user->cpersona)
                // ->whereRaw(DB::raw("substr(CCUENTA,-4) = '$request->cuentas'"))
                ->where('CCUENTA',$request->cuentas)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            if ($from != null) {

                //En caso que el beneficiario existente
                if ($request->benef != 'new') {

                    $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();

                    //Nombre del beneficiario
                    $data->benef_benef_nomb = $to->benef_benef_nomb;
                    $data->benef_benef_dir = $to->benef_benef_dir;
                    $data->benef_benef_mail = $to->benef_benef_mail;
                    $data->benef_benef_rif = $to->benef_benef_rif;
                    $data->benef_benef_cta = $to->benef_benef_cta;
                    $data->tran_benef_country = $to->final_benef_bco_pais;

                    //Informacion del banco beneficiario
                    $data->benef_bco1_nomb = $to->benef_bco1_nomb;
                    $data->benef_bco1_dir = $to->benef_bco1_dir;
                    $data->benef_bco1_pais = $to->benef_bco1_pais;
                    $data->benef_bco1_ciudad = $to->benef_bco1_ciudad;
                    $data->benef_bco1_zipcode = $to->benef_bco1_zipcode;
                    $data->benef_bco1_cta = $to->benef_bco1_cta;
                    $data->benef_bco1_iban = $to->benef_bco1_iban;
                    $data->benef_bco1_aba = $to->benef_bco1_aba;
                    $data->benef_bco1_swift = $to->benef_bco1_swift;
                    $data->tran_bco1_country = $to->benef_bco1_pais;

                    //Informacion del banco intermedio
                    $data->benef_bco2_nomb = $to->benef_bco2_nomb;
                    $data->benef_bco2_dir = $to->benef_bco2_dir;
                    $data->benef_bco2_pais = $to->benef_bco2_pais;
                    $data->benef_bco2_ciudad = $to->benef_bco2_ciudad;
                    $data->benef_bco2_zipcode = $to->benef_bco2_zipcode;
                    $data->benef_bco2_aba = $to->benef_bco2_aba;
                    $data->benef_bco2_swift = $to->benef_bco2_swift;
                    $data->tran_bco2_country = $to->benef_bco2_pais;


                    $data->cli_bncmiga_name = $data->generatorClient;
                    $data->cli_bncmiga_id = $data->bancamigaAccount;
                    $data->cli_bncmiga_adress = $data->cli_bncmiga_adress;
                    $data->cli_bncmiga_account = $data->cli_bncmiga_account;

                }
            }

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $producto = Productos::where('CPRODUCTO', $from->cproducto)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();


            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $to = '';
            $cobro = 0;

            //Cobro de comision
            $cobro = 0;
            $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                ->where('ctransaccion', 2083)
                ->where('rubro', 4)
                ->where('csubsistema_cuenta', $from->csubsistema)
                ->where('cestatuscuenta', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();


            if ($comision == null || count($comision) == 0) {

                $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                    ->where('ctransaccion', 2083)
                    ->where('cgrupoproducto', $from->cgrupoproducto)
                    ->where('csubsistema_cuenta', $from->csubsistema)
                    ->where('cestatuscuenta', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->get();

                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            } else {
                foreach ($comision as $comi) {
                    if ($amount >= $comi->montominimo && $amount <= $comi->montomaximo) {
                        if (is_null($comi->porcentaje)) {
                            $cobro = $comi->cobromaximo;
                        } else {
                            $cobro = ($amount * floatval($comi->porcentaje)) / 100;
                        }
                    }
                }
            }

            $saldo = Saldos::where('CCUENTA', $from->ccuenta)
                ->where('CATEGORIA', 'DEPVEF')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            //Monto mayor a 6300
            if ($user->acceso_comision_ext == 0) {
                if ($amount >= 6300) {
                    $cobro = 0;
                    $cobro = ($amount * 0.03);
                    $amount = $amount + $this->aplicarCobroComision($cobro);

                }else{
                    $amount = $amount + $this->aplicarCobroComision($cobro);
                }
            }else{
                $amount = $amount + $this->aplicarCobroComision($cobro);
            }

            //Comienzo de saldo BlOQUEADO
            $blocki = 0;

            $solicitude = tbl_sol_transf::where('tran_ccuenta', $from->ccuenta)
                ->whereIn('tran_status', [
                    Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    Constants::ESTATUS_TBL_SOL_TRANSF_EN_REVISION,
                    Constants::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA
                ]) //registrada
                ->get();

            foreach ($solicitude as $sol) {

                if ($sol->tran_tipo_transf == 'I') {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 6042)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->get();

                    if ($comision == null || count($comision) == 0) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 6042)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                } else {

                    $comision = TtarifarioCuenta::where('ccuenta', $from->ccuenta)
                        ->where('ctransaccion', 2083)
                        ->where('rubro', 4)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();

                    if ($comision == null) {

                        $comision = TtarifarioProducto::where('cproducto', $from->cproducto)
                            ->where('ctransaccion', 2083)
                            ->where('cgrupoproducto', $from->cgrupoproducto)
                            ->where('csubsistema_cuenta', $from->csubsistema)
                            ->where('cestatuscuenta', '002')
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();
                        foreach ($comision as $comi) {
                            if ($sol->tran_monto >= $comi->montominimo && $sol->tran_monto <= $comi->montomaximo) {
                                if (is_null($comi->porcentaje)) {
                                    $cobro = $comi->cobromaximo;
                                } else {
                                    $cobro = ($sol->tran_monto * floatval($comi->porcentaje)) / 100;
                                }
                            }
                        }
                    }

                    if ($user->acceso_comision_ext == 0) {
                        if ($sol->tran_monto >= 6300) {
                            $cobro = 0;
                            $cobro = ($sol->tran_monto * 0.03);
                        }
                    }
                }

                $blocki = $blocki + $sol->tran_monto + $this->aplicarCobroComision($cobro);

            }

            $saldoMonedaCuenta = $this->resolveSaldoMonedaCuenta($saldo);
            $saldoTotal = $saldoMonedaCuenta - $blocki;

            $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

            $amount2 = $amount;

            $amount = 0;
            $amount = preg_replace('/[^0-9]/', '', $request->monto);
            $amount = $amount / 100;
            $amount2 = number_format($amount2, 2, '.','');

            if (floatval($amount2) > $saldoTotal) {

                $sobregiro = Saldos::where('CCUENTA', $from->ccuenta)
                    ->where('CATEGORIA', 'AUTSOC')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $invalid = true;
                $invalidMsg = '';

                if(isset($sobregiro)){
                    if( $sobregiro->saldomonedacuenta <= 0){
                        $invalid = true;
                        $invalidMsg = 'Sobregiro (saldomonedacuenta).';
                    }
                    $saldoTotal = $saldoTotal + $sobregiro->saldomonedacuenta;
                    if(floatval($amount2) > $saldoTotal){
                        $invalid = true;
                        $invalidMsg = 'Sobregiro (saldo total).';
                    }
                }else{
                    $invalid = true;
                    $invalidMsg = 'Saldo insuficiente.';
                }

                if(!$invalid){
                    Utils::MakeLog($this->modulo, 'Procesamiento en formBancamigaExternalConfirm', "Validación, {$invalidMsg}. Cuenta: {$from->ccuenta}", Auth::user()->id);
                    return response()->json(['ok' => false, 'msg' => $invalidMsg]);
                }
            }

            $title='Confirmación de Transferencia Bancamiga Externa';

            $cobro = $this->aplicarCobroComision($cobro ?? 0);

            Utils::MakeLog($this->modulo, 'Procesamiento formBancamigaExternalConfirm', 'El usuario ingresó en el formulario de confirmación de trx manual Bancamiga externa' , Auth::user()->id);
            return view(
                'mods.transferenciasManuales.formBancamigaExternalConfirm',
                compact(
                    'title', 'from', 'saldo', 'producto', 'cobro',
                    'saldoTotal', 'amount2', 'data', 'countries', 'amount'
                )
            );

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error formExternalConfirm', 'Error en formulario de confirmación de trx manual Bancamiga externa:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function saveBancamigaExternal(Request $request)
    {
        try {

            $userLogged = Auth::user();

            $persona_core = Persona::where('CPERSONA', $request->cliente)->where('FHASTA', Utils::FNCFHASTA())->first();
            $from = Cuentas::where('CPERSONA_CLIENTE', $persona_core->cpersona)
                ->where('CCUENTA',$request->from)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();
            $clienteAcceso = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();

            /**
             * Buscar si ya existe un usuario con esta cuenta
             */
            $isNewPersonaEbanking = false;
            $persona_ebanking = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                ->first();

            if (is_null($persona_ebanking)) {
                $persona_ebanking = new tbl_itt_personas();
                $persona_ebanking->per_spais = $persona_core->cpais;
                $persona_ebanking->per_sid_pais = $persona_core->identificacion;
                $persona_ebanking->per_sncorto = $persona_core->nombrelegal;
                $persona_ebanking->per_ctipo = substr($persona_core->ctipopersona, 0, 1);
                $persona_ebanking->per_iresp_relac = 1257;
                $persona_ebanking->per_iapoderado = 0;
                $persona_ebanking->per_stelefono = 0;
                $persona_ebanking->per_snotas = "";
                $persona_ebanking->per_sid_otro = 0;
                $persona_ebanking->per_icreador = 17;
                $persona_ebanking->per_fcreacion = Carbon::now();
                $persona_ebanking->per_especial = 0;
                $persona_ebanking->save();
                $isNewPersonaEbanking = true;
            }

            if ($request->benef == 'new') {

                if($clienteAcceso){
                    $carteraCliente = adm_carteras::where('car_cb_cliente', $clienteAcceso->acceso_cod_cli)
                        ->where('car_cb_cuenta', $clienteAcceso->acceso_cta)
                        ->first();
                }else{
                    $carteraCliente = adm_carteras::where('car_icliente',  $persona_ebanking->per_icodigo)
                        ->where('car_cb_cuenta', $from->ccuenta)
                        ->first();
                }

                $to = new tbl_benef_transf();
                $to->benef_cod_cli = $isNewPersonaEbanking == true ? $persona_ebanking->per_icodigo : $carteraCliente->car_icliente;
                $to->benef_fch_reg = Carbon::now()->format('Y-m-d H:i:s');
                $to->benef_benef_nomb = $request->benef_benef_nomb;
                $to->benef_benef_dir = $request->benef_benef_dir;
                $to->benef_benef_mail = $request->benef_benef_mail;
                $to->benef_benef_rif = $request->benef_benef_rif;
                $to->benef_benef_cta = $request->benef_benef_cta;
                $to->final_benef_bco_pais = $request->tran_benef_country;

                //Informacion del banco beneficiario
                $to->benef_bco1_nomb = $request->benef_bco1_nomb;
                $to->benef_bco1_dir = $request->benef_bco1_dir;
                $to->benef_bco1_ciudad = $request->benef_bco1_ciudad;
                $to->benef_bco1_zipcode = $request->benef_bco1_zipcode;
                $to->benef_bco1_cta = $request->benef_bco1_cta;
                $to->benef_bco1_iban = $request->benef_bco1_iban;
                $to->benef_bco1_aba = $request->benef_bco1_aba;
                $to->benef_bco1_swift = $request->benef_bco1_swift;
                $to->benef_bco1_pais = $request->tran_bco1_country;

                //Informacion del banco intermedio
                $to->benef_bco2_nomb = $request->benef_bco2_nomb;
                $to->benef_bco2_dir = $request->benef_bco2_dir;
                $to->benef_bco2_ciudad = $request->benef_bco2_ciudad;
                $to->benef_bco2_zipcode = $request->benef_bco2_zipcode;
                $to->benef_bco2_aba = $request->benef_bco2_aba;
                $to->benef_bco2_swift = $request->benef_bco2_swift;
                $to->benef_bco2_pais = $request->tran_bco2_country;

                $to->cli_bncmiga_name = $request->generatorClient;
                $to->cli_bncmiga_id = $request->bancamigaAccount;
                $to->created_at = Carbon::now()->format('Y-m-d H:i:s');

                $to->save();

            } else {
                $to = tbl_benef_transf::where('benef_cod', $request->benef)->first();
            }

            if ($to != null) {

                $portafolio = adm_carteras::where('car_cb_cuenta', $from->ccuenta)->first();

                if (is_null($portafolio)) {
                    $portafolio = adm_carteras::where('car_cb_cliente', $persona_core->acceso_cod_cli)->first();
                }

                if (is_null($portafolio)) {
                    // throw new \Exception('Portafolio no existe', 1001);

                    /**
                     * Crear la cartera de usuario
                     */
                    $portafolio = new adm_carteras();
                    $portafolio->car_fapertura = Carbon::now();
                    $portafolio->car_stp_cartera = "CL02";
                    $portafolio->car_icliente = $persona_ebanking->per_icodigo;
                    $portafolio->car_sdiv_base = $from->cmoneda;
                    $portafolio->car_igerente = "1257";
                    $portafolio->car_dmargen_per = "100";
                    $portafolio->car_ctp_especial = true;
                    $portafolio->car_cestado = "0";
                    $portafolio->car_scontable = "00";
                    $portafolio->car_cb_cliente = $request->cliente;
                    $portafolio->car_cb_cuenta = $from->ccuenta;
                    $portafolio->save();
                }

                $data = [
                    'tran_cod'              => Utils::FMMax_Cod_ITT("tran_cod", "cmu_sol_transf"),
                    'tran_cod_cli'          => $portafolio->car_icliente ?? '0',
                    'tran_monto'            => $request->monto,
                    'tran_fch_reg'          => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                    'tran_fch_sol'          => Carbon::createFromFormat('Y-m-d', $request->rDate)->format('Y-m-d H:i:s'),
                    'tran_fch_valor'        => Carbon::createFromFormat('Y-m-d', $request->vDate)->format('Y-m-d H:i:s'),
                    'tran_benef_nomb'       => $to->benef_benef_nomb,
                    'tran_benef_cta'        => $to->benef_benef_cta,
                    'tran_benef_dir'        => $to->benef_benef_dir,
                    'tran_benef_dpago'      => $request->memo,
                    'tran_benef_rep'        => '',
                    'tran_benef_rif'        => $to->benef_benef_rif,
                    'tran_benef_id'         => $to->benef_cod,
                    'tran_benef_relacion'   => "",
                    'tran_benef_otros'      => "",
                    'tran_benef_accionista' => "",
                    'tran_benef_mail'       => $to->benef_benef_mail,
                    'tran_benef_country'    => $request->tran_benef_country,

                    /*
                    * BANCO BENEFICIARIO
                    */
                    'tran_bco1_nomb'        => $to->benef_bco1_nomb,
                    'tran_bco1_dir'         => $to->benef_bco1_dir,
                    'tran_bco1_aba'         => $to->benef_bco1_aba,
                    'tran_bco1_cta'         => $to->benef_bco1_cta,
                    'tran_bco1_swift'       => $to->benef_bco1_swift,
                    'tran_bco1_ciudad'      => $to->benef_bco1_ciudad,
                    'tran_bco1_pais'        => $to->benef_bco1_pais,
                    'tran_bco1_zipcode'     => $to->benef_bco1_zipcode,
                    'tran_bco1_country'     => $to->benef_bco1_pais,

                    /**
                     * BANCO INTERMEDIARIO
                     */
                    'tran_bco2_nomb'        => $to->benef_bco2_nomb,
                    'tran_bco2_dir'         => $to->benef_bco2_dir,
                    'tran_bco2_aba'         => $to->benef_bco2_aba,
                    'tran_bco2_swift'       => $to->benef_bco2_swift,
                    'tran_bco2_ciudad'      => $to->benef_bco2_ciudad,
                    'tran_bco2_pais'        => $to->benef_bco2_pais,
                    'tran_bco2_zipcode'     => $to->benef_bco2_zipcode,
                    'tran_bco2_country'     => $to->benef_bco2_pais,

                    'tran_ccuenta'          => $from->ccuenta,
                    'tran_elim_sta'         => "0",
                    'tran_elim_fch'         => null,
                    'tran_elim_user'        => null,
                    'tran_elim_mot'         => null,

                    'tran_status'           => ($clienteAcceso && ($clienteAcceso->acceso_tipo_usuario == 3)) ?
                                                "9" :
                                                Constants::ESTATUS_TBL_SOL_TRANSF_REGISTRADA,
                    'tran_obs'              => "",
                    'tran_swift'            => null,
                    'tran_bco1_iban'        => $to->benef_bco1_iban,
                    'tran_cod_user'         => ($clienteAcceso && $clienteAcceso->acceso_login) ?? null,
                    'tran_cli_portaf'       => $portafolio->car_inumero ?? 0,
                    'tran_proposito'        => "5",
                    'tran_prop_otros'       => $request->memo,
                    'tran_prop_wire'        => "",
                    'tran_remitente'        => "",
                    'tran_benef_diff'       => "",
                    'tran_tipo_transf'      => "E",
                    'tran_benef_ffurther'   => "",
                    'tran_autorizada'       => "0",
                    'tran_anulada_motivo'   => "",
                    'tran_moneda'           => $from->cmoneda,

                    'tran_reg_quien'        => "C", //Cliente

                    'tran_tipo_pago'        => "0",
                    'canal_origen'          => Constants::TRANSFERENCIA_ORIGEN_CANALES,
                    'tran_hora_sol'         => Carbon::now()->format("h:i:s A"),
                    'cli_bncmiga_name'      => $request->generatorClient,
                    'cli_bncmiga_id'        => $request->bancamigaAccount,
                    'cli_bncmiga_adress'    => $request->cli_bncmiga_adress,
                    'cli_bncmiga_account'   => $request->cli_bncmiga_account,
                    'created_at'            => Carbon::now()->format('Y-m-d H:i:s'),
                ];

                $lastInsertId = tbl_sol_transf::insertGetId($data);
                $item = tbl_sol_transf::where('tran_cod', $lastInsertId)->first();

                Utils::aud_transf($userLogged,$item);

                if (env('APP_ENV') == 'Production') {

                    if($clienteAcceso){
                        try{
                            $to_mail = ($clienteAcceso->acceso_email != "") ? $clienteAcceso->acceso_email : "webmaster@compass-bank.com";
                            Mail::to($to_mail)
                                ->send(new TransfersInternal($item->tran_cod, $item->tran_tipo_transf));
                            $item->notificado = true;
                            $item->save();
                        } catch (\Exception $e) {
                            $item->sis_error = $e->getTraceAsString();
                            $item->notificado = false;
                            $item->save();
                        }
                    }
                }

                $options = array(
                    'cluster' => env('PUSHER_APP_CLUSTER'),
                    'useTLS' => true
                );

                $pusher = new Pusher(
                    env('PUSHER_APP_KEY'),
                    env('PUSHER_APP_SECRET'),
                    env('PUSHER_APP_ID'),
                    $options
                );
                $data = array('message' => 'Nueva Treansferencia Bancamiga External Request ' . sprintf("CBPSD%04s", $item->tran_cod));
                $pusher->trigger('transfer', 'transfer', $data);

                Utils::MakeLog($this->modulo, 'Procesamiento saveBancamigaExternal', "Se guardó correctamente la trx manual Bancamiga externa con id: {$item->tran_cod}", Auth::user()->id);
                return response()->json(['ok' => true, 'id' => sprintf("CBPSD%04s", $item->tran_cod)]);

            } else {
                throw new \Exception('Beneficiario no encontrado, ni nuevo, ni existente', 1001);
            }

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error saveBancamigaExternal', 'Error en guardado de trx manual externa bancamiga :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error = ($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    /**
     * Summary of accountBook
     * Account book de cliente
     *
     * @param mixed $id
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function accountBook($id){
        try {

            $u = Persona::where('CPERSONA', $id)->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No se encontró al usuario solicitado', 1001);
            }

            $cuentas = Cuentas::where('CPERSONA_CLIENTE', $u->cpersona)
                ->where('CESTATUSCUENTA', '002')
                ->where('CCUENTA', 'like','4%')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            foreach($cuentas as $cta) {
                $cta->saldoObj = Saldos::where('CCUENTA', $cta->ccuenta)
                    ->where('CATEGORIA', 'DEPVEF')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $cta->sobregiroObj = Saldos::where('CCUENTA', $cta->ccuenta)
                    ->where('CATEGORIA', 'AUTSOC')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
            }

            $info = [
                'persona' => $u,
                'cuentas' => $cuentas,
            ];

            return response()->json(["ok" => true, 'information' => $info]);

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error adressbook', 'Error en consulta de adressbook :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    /**
     * Summary of adressBook
     * Address book de beneficiarios según el cliente y el tipo solicitado (para internal o external)
     *
     * @param mixed $id
     * @param mixed $tipo
     * @param string $cmoneda
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function adressBook($id, $tipo, $cmoneda){
        try {

            $persona = Persona::where('CPERSONA', $id)->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($persona)) {
                throw new \Exception('No se encontró la persona solicitada', 1001);
            }

            $user = Clientesacceso::where('acceso_cod_cli',$persona->cpersona)->first();

            if(!is_null($user)){
                $carteraCliente = adm_carteras::where('car_cb_cliente', $user->acceso_cod_cli)
                    ->where('car_cb_cuenta', $user->acceso_cta)
                    ->first();
            }else{
                $carteraCliente = adm_carteras::where('car_cb_cliente', $persona->cpersona)
                    ->first();
            }

            if(is_null($carteraCliente)){
                $info = [
                    'persona' => $persona,
                    'benef' => []
                ];
                return response()->json(["ok" => true, 'information' => $info, 'msg' => 'No tiene cartera asignada']);
            }

            $addressListPrefiltered = null;
            $addressList = [];

            switch ($tipo) {
                case 'int':
                    $addressListPrefiltered = tbl_benef_transf::where('benef_cod_cli', $carteraCliente->car_icliente)
                        ->where("benef_bco1_nomb", "LIKE", "%COMPASS%")
    //                ->where("benef_benef_cta", "LIKE", "0172%")
                        ->get();
                    break;
                case 'ext':
                    $addressListPrefiltered = tbl_benef_transf::where('benef_cod_cli', $carteraCliente->car_icliente)
                        ->where("benef_bco1_nomb", "NOT LIKE", "%COMPASS%")
    //                ->where("benef_benef_cta", "LIKE", "0172%")
                        ->get();

                    break;
                case 'bancamigaExt':
                    $addressListPrefiltered = tbl_benef_transf::where('benef_cod_cli', $carteraCliente->car_icliente)
                        ->where("benef_benef_cta", "LIKE", "0172%")
                        ->get();
                    break;
                default:
                    throw new \Exception('Tipo de transferencia no reconocido');
            }

            if($addressListPrefiltered != null && count($addressListPrefiltered) > 0){
                if($tipo == 'int' && isset($cmoneda) ){
                    foreach($addressListPrefiltered as $benef){
                        $cuentaBenef = Cuentas::where('CCUENTA',$benef->benef_benef_cta)->first();
                        if($cuentaBenef && $cuentaBenef->cmoneda == $cmoneda){
                            $benef->cmoneda = $cmoneda;
                            $addressList[] = $benef;
                        }
                    }
                } else {
                    foreach($addressListPrefiltered as $benef){
                        // Buscar la moneda relacionada
                        $oldTransf = tbl_sol_transf::where('tran_benef_cta', $benef->benef_benef_cta)
                            ->where('tran_moneda', $cmoneda)
                            ->first();
                        if($oldTransf){
                            $benef->cmoneda = $cmoneda;
                            $addressList[] = $benef;
                        }
                        // $benef->cmoneda = Cuentas::where('CCUENTA',$benef->benef_benef_cta)->first()->cmoneda ?? null;
                        // $addressList[] = $benef;
                    }
                }
            }

            $info = [
                'persona' => $persona,
                'benef' => $addressList
            ];

            return response()->json(["ok" => true, 'information' => $info]);

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error adressbook', 'Error en consulta de adressbook :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    /**
     * Summary of adressBook
     * Address book de beneficiarios según el cliente y el tipo solicitado (para internal o external)
     *
     * @param string $cmoneda
     * @throws \Exception
     * @return \Illuminate\Http\JsonResponse
     */
    public function addressBookExtGastosAdminin($cmoneda){
        try{

            $parametroGastoAdministrativo = tb_parametros::where('codigo', ['trxmanual.gastosadministrativos.cliente'])->first();

            $carteraAdministrativa = adm_carteras::where('car_icliente', $parametroGastoAdministrativo->valor->per_personas->per_icodigo)
                    ->where('car_sdiv_base', $cmoneda)
                    ->first();

            $persona = Persona::where('CPERSONA', $parametroGastoAdministrativo->valor->per_personas->per_icodigo)
                ->where('FHASTA', Utils::FNCFHASTA())->first();

            if(!$carteraAdministrativa){
                $info = [
                    'persona' => $persona,
                    'benef' => []
                ];
                return response()->json(["ok" => true, 'information' => $info, 'msg' => "No hay cartera disponible {$cmoneda} para el parámetro de gasto administrativo"]);
            }

            $addressListPrefiltered = null;
            $addressList = [];

            $addressListPrefiltered = tbl_benef_transf::where('benef_cod_cli', $carteraAdministrativa->car_icliente)
                        ->where("benef_bco1_nomb", "NOT LIKE", "%COMPASS%")
    //                ->where("benef_benef_cta", "LIKE", "0172%")
                        ->get();

            if($addressListPrefiltered != null && count($addressListPrefiltered) > 0){
                foreach($addressListPrefiltered as $benef){
                    // Buscar la moneda relacionada
                    $oldTransf = tbl_sol_transf::where('tran_benef_cta', $benef->benef_benef_cta)
                        ->where('tran_moneda', $cmoneda)
                        ->first();
                    if($oldTransf){
                        $benef->cmoneda = $cmoneda;
                        $addressList[] = $benef;
                    }
                }
            }

            $info = [
                'persona' => $persona,
                'benef' => $addressList
            ];

            return response()->json(["ok" => true, 'information' => $info]);

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error addressBookExtGastosAdminin', 'Error en consulta de addressBookExtGastosAdminin :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            $error =($e->getCode() == '1001') ? $e->getMessage() : 'Error en el el servidor';
            return response()->json(['ok' => false, 'msg' => $error]);
        }
    }

    private function comisionTransferenciasManualesActiva(): bool
    {
        static $activa = null;

        if ($activa === null) {
            $param = tb_parametros::where('codigo', 'comisionTransferenciasManuales')->first();
            $activa = $param && (int) $param->valor === 1;
        }

        return $activa;
    }

    private function resolveSaldoMonedaCuenta(?Saldos $saldo): float
    {
        return (float) ($saldo->saldomonedacuenta ?? 0);
    }

    private function aplicarCobroComision($cobro)
    {
        return $this->comisionTransferenciasManualesActiva() ? $cobro : 0;
    }

    public function getFechaValor()
    {
        $fechaValor = \Carbon\Carbon::now();

        /**
         * Si la fecha es mayor
         */
        if (Carbon::now()->hour > 16) {
            if (Carbon::now()->minute > 30) {
                $fechaValor->addDays(1);
            }
        }

        if ($fechaValor->isWeekend()) {
            $fechaValor = $fechaValor->nextWeekday();
        }

        /**
         * Hoydays.
         */

        if ($fechaValor->format('d-m-Y') == '07-09-2020') {

            $fechaValor->addDays(1);

            if ($fechaValor->isWeekend()) {
                $fechaValor = $fechaValor->nextWeekday();
            }

        }

        return $fechaValor;
    }

}
