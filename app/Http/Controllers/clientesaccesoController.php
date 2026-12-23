<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Mail\envioInformacion;
use App\Mail\UsuarioCreado;
use App\Models\adm_carteras;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\exception_logs;
use App\Models\Pdf;
use App\Models\Persona;
use App\Models\tbl_cb_acceso;
use App\Models\tbl_cb_clientes;
use App\Models\tbl_itt_personas;
use App\Models\TCuenta;
use App\Models\TPersonaDirecciones;
use App\Models\TPersonaTelefonos;
use App\Services\TarifarioCuentaService;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;


class clientesaccesoController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];
    public $modulo = "ClientesAcceso";
    private $tarifarioCuentaService;

    function __construct(TarifarioCuentaService $tarifarioCuentaService)
    {
        $this->title = 'Acceso De Clientes';
        $this->description = 'Acceso De Clientes';
        $this->tarifarioCuentaService = $tarifarioCuentaService;

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = false;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;
        $this->privileges['send'] = true;
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.clientesacceso.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.clientesacceso.formAdd')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('clientesacceso.store')
        ]);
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
            $claveTemporal = Str::random(15);

            /**
             * Proceso
             * 1 per_personas
             * 2 cmu_clientes_cuentas
             * 3 cmu_clientes_acceso
             * 4 adm_carteras
             */

            /**
             * Validar que el usuario no exista en los accesos
             */
            $existe = tbl_cb_acceso::where("acceso_login", $request->login)->first();
            if (!is_null($existe))
                throw new \Exception("Un usuario ya existe con el login  $request->login", 1020);


            /**
             * Buscar a la perdona en el core
             */
            $persona_core = Persona::where('cpersona', $request->codigo)
                ->where('fhasta', Utils::FNCFHASTA())
                ->first();


            if (!is_null($persona_core)) {

                $existe = false;

                /**
                 * Buscar si ya existe un usuario con esta cuenta
                 */
                $persona = tbl_itt_personas::where('per_sid_pais', $persona_core->identificacion)
                    ->first();

                if (is_null($persona)) {

                    $persona = new tbl_itt_personas();

                    $persona->per_spais = $persona_core->cpais;
                    $persona->per_sid_pais = $persona_core->identificacion;
                    $persona->per_sncorto = $persona_core->nombrelegal;
                    $persona->per_ctipo = substr($persona_core->ctipopersona, 0, 1);
                    $persona->per_iresp_relac = 1257;
                    $persona->per_iapoderado = 0;
                    $persona->per_stelefono = 0;
                    $persona->per_snotas = "";
                    $persona->per_sid_otro = 0;
                    $persona->per_icreador = 17;
                    $persona->per_fcreacion = Carbon::now();
                    $persona->per_especial = 0;

                    $persona->save();

                } else {
                    $existe = true;
                }

                /**
                 * Crear el acceso web
                 */
                $acceso = new tbl_cb_acceso();

                $acceso->acceso_login = $request->login;
                $acceso->acceso_pdw = $claveTemporal;
                $acceso->acceso_email = $request->email;
                $acceso->acceso_cod_cli = $request->codigo;
                $acceso->acceso_stat = true;
                $acceso->acceso_fch_reg = Carbon::now();
                $acceso->acceso_nombres = $persona->per_sncorto;
                $acceso->acceso_reg_user = true;
                $acceso->acceso_inv_stat = true;
                $acceso->acceso_inv_fch = Carbon::now();
                $acceso->acceso_newpwd = true;
                $acceso->acceso_email2 = $request->email2;
                $acceso->acceso_tlf = $request->telefono;
                $acceso->acceso_cta = $request->cuenta;
                $acceso->acceso_pt_flag =$request->pt_flag;
                $acceso->acceso_tipo_usuario = $request->tipo_usuario;
                $acceso->acceso_comision_ext = $request->trx_flag;
                $acceso->mostrar_locked_balance = $request->locked_balance_flag;
                $acceso->acceso_totalizacion = $request->total;

                $acceso->save();

                /**
                 * Agregar las cuentas bancarias asociadas al cliente
                 */
                $cuentas_core = Cuentas::where('cpersona_cliente', $request->codigo)
                    ->where('fhasta', Utils::FNCFHASTA())
                    ->get();

                if ($existe == false) {

                    if (!is_null($cuentas_core)) {

                        foreach ($cuentas_core as $item) {

                            /**
                             * Agregar la cuenta a la cartera de cuentas de usuario
                             */
                            $cuenta = new tbl_cb_clientes();

                            $cuenta->cta_cpersona_cliente = $item->cpersona_cliente;
                            $cuenta->cta_nombrecuenta = $item->nombrecuenta;
                            $cuenta->cta_ccuenta = $item->ccuenta;
                            $cuenta->cta_fch_reg = Carbon::now();
                            $cuenta->cta_status = "0";
                            $cuenta->cta_moneda = $item->cmoneda;

                            $cuenta->save();

                            /**
                             * Crear la cartera de usuario
                             */
                            $cartera = new adm_carteras();

                            $cartera->car_fapertura = Carbon::now();
                            $cartera->car_stp_cartera = "CL02";
                            $cartera->car_icliente = $persona->per_icodigo;
                            $cartera->car_sdiv_base = $item->cmoneda;
                            $cartera->car_igerente = "1257";
                            $cartera->car_dmargen_per = "100";
                            $cartera->car_ctp_especial = true;
                            $cartera->car_cestado = "0";
                            $cartera->car_scontable = "00";
                            $cartera->car_cb_cliente = $request->codigo;
                            $cartera->car_cb_cuenta = $item->ccuenta;

                            $cartera->save();

                        }
                    }
                }

                try {
                    Mail::to($request->email)->bcc("atencionalcliente@compass-bank.com")->send(new UsuarioCreado($acceso, $claveTemporal));
                } catch (\Exception $e) {
                    $user = Auth::user();
                    $logs = new exception_logs();
                    $logs->user_id = $user->id;
                    $logs->user_name = $user->nombre.' '. $user->apellido;
                    $logs->mensaje = $e->getMessage();
                    $logs->linea = $e->getLine();
                    $logs->archivo = $e->getFile();
                    $logs->save();
                }

            }

            return response()->json(['ok' => true, 'clave' => $claveTemporal]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $item = Clientesacceso::find($id);
        return view('mods.clientesacceso.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
    }

    /**
     * Show the form for editing the specified resource.     
     */
    public function edit($id)
    {

        $item = Clientesacceso::find($id);

        $tipo = [
            "Master" => 1,
            "Autorizador" => 2,
            "Administrador" => 3,
            "Consultor" => 4,
        ];

        $pt_flag = [
            "Desabilitar" => 0,
            "Habilitar" => 1,
        ];

        $trx_flag = [
            "Desabilitar" => 1,
            "Habilitar" => 0,
        ];

        $locked_balance_flag = [
            "Habilitar" => 1,
            "Desabilitar" => 0,
        ];

        $total = [
            "Desabilitado" => 0,
            "Habilitado" => 1,
        ];


        $telefono = TPersonaTelefonos::where('CPERSONA', $item->acceso_cod_cli)
            ->where('fhasta', Utils::FNCFHASTA())
            ->first();

        $cuentasTarifar = $this->buildTariffAccountOptions(
            $item->acceso_cod_cli,
            $item->acceso_cta
        );

        return view('mods.clientesacceso.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'data_status' => $tipo,
            'telefono'=> $telefono,
            'pt_flag'=> $pt_flag,
            'trx_flag'=> $trx_flag,
            'locked_balance_flag'=> $locked_balance_flag,
            'total'=> $total,
            'cuentas_tarifar' => $cuentasTarifar,
            'title' => 'Modificacion de registro',
            'route' => route('clientesacceso.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     */
    public function update(Request $request, $id)
    {
        try{
            $item = Clientesacceso::find($id);
            if ($item !== null) {

                $item->acceso_login = $request->acceso_login;
                if ($request->acceso_pdw != null)
                    $item->acceso_pdw = Hash::make($request->acceso_pdw);

                $item->acceso_nombres = $request->acceso_nombres;
                $item->acceso_email = $request->acceso_email;
                $item->acceso_stat = ($request->acceso_stat == "1");
                $item->acceso_newpwd = ($request->acceso_newpwd == "1");
                $item->acceso_trx_ext = ($request->acceso_trx_ext == "1");
                $item->acceso_tipo_usuario = $request->tipo_usuario;
                $item->acceso_pt_flag = $request->pt_flag;
                $item->mostrar_locked_balance = $request->locked_balance_flag;
                $item->acceso_totalizacion = $request->total;

                $syncResult = $this->syncExternalCommissionFlag($request, $item);
                if ($syncResult['ok'] === false) {
                    return response()->json([
                        'message' => $syncResult['message'],
                    ], 500);
                }

                $item->save();

                Utils::MakeLog(
                    $this->modulo, 'Edición de cliente acceso',
                    "El ususario editó el cliente acceso ID:{$item->id}",
                    Auth::user()->id
                );

                return response()->json(['message' => 'Registro almacenado'], 200);
            } else {
                return response()->json(['message' => 'Registro no encontrado'], 404);
            }
        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog(
                $this->modulo, 'Error al intentar editar Cliente Acceso',
                'Error al intentar la ejecución de Cliente Acceso:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function syncExternalCommissionFlag(Request $request, $item)
    {
        $previousFlag = (int) $item->acceso_comision_ext;
        $newFlag = (int) $request->trx_flag;
        $accountScope = $request->input('cuenta_tarifar', 'ALL');

        if ($accountScope === null || $accountScope === '') {
            $accountScope = 'ALL';
        }

        if ($previousFlag === $newFlag && $newFlag === 0) {
            $item->acceso_comision_ext = $newFlag;
            return ['ok' => true];
        }

        $accounts = $this->resolveTariffAccounts(
            $item->acceso_cod_cli,
            $accountScope
        );

        if ($newFlag === 0) {
            $result = $this->tarifarioCuentaService
                ->enableExternalCommission($accounts);
        } else {
            $result = $this->tarifarioCuentaService
                ->disableExternalCommission($accounts);
        }

        if ($result['ok'] === false) {
            return $result;
        }

        $item->acceso_comision_ext = $newFlag;

        Utils::MakeLog(
            $this->modulo,
            'Tarifario 00 0087 comision externas',
            'Flag ' . $previousFlag . ' -> ' . $newFlag
                . ' | alcance: ' . $accountScope
                . ' | cuentas: ' . $accounts->pluck('ccuenta')->implode(','),
            Auth::user()->id
        );

        return ['ok' => true];
    }

    private function buildTariffAccountOptions($personCode, $primaryAccount)
    {
        $options = ['Todas las cuentas' => 'ALL'];
        $accounts = $this->findActiveClientAccounts($personCode);

        foreach ($accounts as $account) {
            $label = $account->ccuenta . ' - ' . $account->cmoneda;
            if ((string) $account->ccuenta === (string) $primaryAccount) {
                $label .= ' (principal)';
            }
            $options[$label] = $account->ccuenta;
        }

        return $options;
    }

    private function resolveTariffAccounts($personCode, $accountScope)
    {
        $query = $this->activeClientAccountsQuery($personCode);

        if ($accountScope !== 'ALL') {
            $query->where('ccuenta', $accountScope);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            throw new \Exception(
                'No hay cuentas vigentes con estatus 002 para tarifar'
            );
        }

        return $accounts;
    }

    private function findActiveClientAccounts($personCode)
    {
        return $this->activeClientAccountsQuery($personCode)->get();
    }

    private function activeClientAccountsQuery($personCode)
    {
        return Cuentas::where('cpersona_cliente', $personCode)
            ->where('cestatuscuenta', '002')
            ->where('fhasta', Utils::FNCFHASTA())
            ->where('ccuenta', 'like', '4%');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = Clientesacceso::find($id);
        if ($item !== null) {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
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

            $model = Clientesacceso::
            whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
            ->select(DB::raw('*'))
            ;

            if ((string) $request->input('activos') === '1') {
                $model->where('acceso_stat', 1)
                    ->where('envia_campana', 1);

                $seleccionables = (clone $model)
                    ->whereNotNull('acceso_email')
                    ->where('acceso_email', '<>', '')
                    ->count();

                return Datatables::of($model)
                    ->with('seleccionables', $seleccionables)
                    ->make();
            }

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records_2()
    {
        try {

            $model = Cuentas::select(DB::raw('*'))
                ->where('cpersona_cliente', '!=', '002')
                ->where('fhasta', Utils::FNCFHASTA());

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
    public function pdf_id(Fpdf $fpdf, $id)
    {
        try {


            $h = 6;
            $w = 50;
            $border = 0;
            $title = "Información de registro";
            $footerText = "";
            $font = 'Arial';

            $fpdf->AddPage();

            try {
                $fpdf->Image(public_path('img/logo.png'), 5, 5, 80);
            } catch (\Exception $e) {
            }

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->setY(30);
            $fpdf->Cell(0, 10, utf8_decode($title), 0, 0, 'C');
            $fpdf->Ln(10);


//            $fpdf->Output();
//            die();


            $item = Clientesacceso::findorfail($id);
            $attributes = array_keys($item->getOriginal());

            $fpdf->SetMargins(20, 5);

            $fpdf->ln();

            // ----------------------------------------------
            // Field: acceso_cod
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, utf8_decode('Código'));
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_cod);
            // ----------------------------------------------
            // Field: acceso_cod_cli
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, utf8_decode('Código Core-Banking'));
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_cod_cli);

            // ----------------------------------------------
            // Field: acceso_nombres
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'Nombre');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_nombres);
            // ----------------------------------------------
            // Field: acceso_login
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'Login');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_login);
            // ----------------------------------------------
            // Field: acceso_email
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'correo');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_email);
            // ----------------------------------------------
            // Field: acceso_stat
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'Estado activo');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, ($item->acceso_stat) ? "Si" : "No");
            // ----------------------------------------------
            // Field: acceso_fch_reg
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'Fecha registro');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_fch_reg);

            // ----------------------------------------------
            // Field: acceso_newpwd
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, 'Cambio de clave');
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, ($item->acceso_newpwd) ? "Si" : "No");

            // ----------------------------------------------
            // Field: acceso_tlf
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, utf8_decode('Teléfono'));
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_tlf);
            // ----------------------------------------------
            // Field: acceso_cta
            // ----------------------------------------------
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell($w, $h, utf8_decode('Cuenta principal'));
            $fpdf->SetFont($font, '', 12);
            $fpdf->Cell($w, $h, $item->acceso_cta);


            $pdfContent = $fpdf->Output('', "S");
//            $pdfContent = $this->fpdf->Output('', 'S');

            return response($pdfContent, 200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Length' => strlen($pdfContent),
                    'Content-Disposition' => 'inline; filename="' . Carbon::now()->format('dmY') . '.pdf"',
                    'Cache-Control' => 'private, max-age=0, must-revalidate',
                    'Pragma' => 'public'
                ]
            );

        } catch (Exception $e) {
            dd("No se encuentra el registro");
        }

    }

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all(Fpdf $fpdf)
    {
        try {

            $items = Clientesacceso::all();

            $h = 6;
            $w = 25;
            $border = 0;

            $font = 'Arial';

            $fpdf->title = "Registros";
            $fpdf->footerText = "";
            $fpdf->font = $font;
            $fpdf->AliasNbPages(false);
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(5, 10, 10);
            $fpdf->AddPage('L', 'letter');
            $fpdf->SetMargins(12, 12);

            $fpdf->ln();


            if ($items != null) {


                $fpdf->SetFont($font, 'B', 8);

                Pdf::FancyTable($fpdf, [
                    'acceso_cod',
                    'acceso_login',
                    'acceso_pdw',
                    'acceso_email',
                    'acceso_cod_cli',
                    'acceso_stat',
                    'acceso_fch_reg',
                    'acceso_nombres',
                    'acceso_reg_user',
                    'acceso_inv_stat',
                    'acceso_inv_fch',
                    'acceso_newpwd',
                    'acceso_email2',
                    'acceso_tlf',
                    'acceso_cta',

                ], $items->toArray());

            }

            $fpdf->Output('I', $fpdf->title, true);

        } catch (Exception $e) {
            dd($e);
        }

    }

    /**
     * Impresion de los registros a excel
     */
    public function xls()
    {
        try {

            $items = Clientesacceso::all();
            set_excel("Clientesacceso.xls");
            array_as_table($items->toArray());

        } catch (Exception $e) {
            dd($e);
        }
    }

    /**
     * Funcion para utilizar el xeditor automaticamnte
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function qedit(Request $request)
    {
        if ($request->name != null) {
            try {
                $item = Clientesacceso::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }

    /**
     * Obtiene la informacion del cliente desade el core bancario
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_cliente(Request $request)
    {
        try {
            if ($request->codigo != "") {
                $persona = Persona::where('cpersona', $request->codigo)->where('fhasta', Utils::FNCFHASTA())->first();
                $dir = [];
                $telf = [];

                if ($persona != null) {
                    $cuentas = TCuenta::where('cpersona_cliente', $persona->cpersona)
//                        ->whereRaw(DB::raw("cstatuscuenta = '002'"))
                        ->where('fhasta', Utils::FNCFHASTA())
                        ->get();
                    $direcciones = TPersonaDirecciones::where('cpersona', $persona->cpersona)->where('fhasta', Utils::FNCFHASTA())->get();
                    if ($direcciones != null) {
                        foreach ($direcciones as $direccion) {
                            $dir[$direccion->ctipodireccion] = $direccion;
                        }
                    }

                    $telefonos = TPersonaTelefonos::where('cpersona', $persona->cpersona)->where('fhasta', Utils::FNCFHASTA())->get();
                    if ($telefonos != null) {
                        foreach ($telefonos as $item) {
                            $telf[$item->ctipotelefono] = $item;
                        }
                    }
                }


                $res = [
                    'persona' => $persona,
                    'cuentas' => $cuentas,
                    'direccion' => $dir,
                    'telefonos' => is_array($telf) ? $telf : [$telf],
                ];

                return response()->json($res);

            }
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 404);
        }
    }


    public function enviarInformacion(Request $request)
    {

        $claveTemporal = Str::random(15);
        $acceso = tbl_cb_acceso::where("acceso_cod", $request->codigo)->first();
        $acceso->acceso_pdw = $claveTemporal;
        $acceso->acceso_newpwd = true;
        $acceso->save();

        try {
            Mail::to($acceso->acceso_email)->bcc("atencionalcliente@compass-bank.com")->send(new envioInformacion($acceso, $claveTemporal));
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
        }

        return response()->json(['ok' => true, 'clave' => $claveTemporal]);
    }


}
