<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Utils;
use App\Mail\Tranfer_ejecutada;
use App\Mail\Tranfer_rechazada;
use App\Mail\transferUpload;
use App\Models\aud_transf;
use App\Models\corresponsal_log;
use App\Models\exception_logs;
use App\Models\M365TransactionAttachment;
use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_itt_pais;
use App\Models\tbl_sol_transf;
use App\Models\users_files;
use App\Services\GraphFileService;
use App\Services\SharePointComplianceRelocationService;
use App\Support\M365SharePointPathHelper;
use Illuminate\Support\Facades\Log;
use App\User;
use App\users_transfers_status;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use phpseclib\Net\SFTP;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class TransferenciasController extends Controller
{
    /**
     * alter table cmu_sol_transf add tran_icustodio int null after sis_error;
     *
     * @var string
     */

    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Transferencias';
        $this->description = 'Listado de transferencias del banco';

        $this->privileges['status'] = true;
        $this->privileges['corresponsal'] = true;
        $this->privileges['upload'] = true;
        $this->privileges['upload_soporte_adicional'] = true;
        $this->privileges['upload_debida_diligencia'] = false;
        $this->privileges['autorizar'] = false;
        $this->privileges['rechazar'] = false;
        $this->privileges['compliance'] = false;
        $this->privileges['modificar'] = false;
        $this->privileges['borrar'] = false;
        $this->privileges['ver'] = true;
        $this->privileges['ver_txt'] = true;
        $this->privileges['historico'] = true;
        $this->privileges['historico_corresponsal'] = true;
        $this->privileges['soportes'] = false;
        $this->privileges['wire_request'] = true;
        $this->privileges['reporte_transferencias'] = true;
        $this->privileges['reporte_historico'] = true;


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
        $user = Auth::user();
        $privileges = $this->resolvePrivileges($user->id);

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
//            "Ejecutada" => "7",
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


        $pending = tbl_sol_transf::whereIn('tran_status', ['5', '4'])->get();
        $pending = count($pending);

        return view('mods.transferencias.index', compact('title', 'description', 'privileges', 'resumen', 'data_status', 'countries', 'pending'));
    }

    private function resolvePrivileges($userId)
    {
        $privileges = $this->privileges;

        $allowedActions = DB::table('users_groups as ug')
            ->join('group_app_actions as gaa', 'gaa.group_id', '=', 'ug.group_id')
            ->join('app_actions as aa', 'aa.id', '=', 'gaa.app_action_id')
            ->join('sys_apps as sa', 'sa.id', '=', 'aa.app_id')
            ->where('ug.user_id', $userId)
            ->where('sa.route', 'transferencias.index')
            ->where('aa.is_active', 1)
            ->where('gaa.allowed', 1)
            ->pluck('aa.action_key')
            ->unique()
            ->toArray();

        foreach ($allowedActions as $actionKey) {
            $privileges[$actionKey] = true;
        }

        if (isset($privileges['eliminar']) && !isset($privileges['borrar'])) {
            $privileges['borrar'] = $privileges['eliminar'];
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
            ->where('sa.route', 'transferencias.index')
            ->where('aa.action_key', $actionKey)
            ->where('aa.is_active', 1)
            ->where('gaa.allowed', 1)
            ->exists();
    }

    private function authorizeTransferAction($actionKey)
    {
        $user = Auth::user();
        if (!$user || !$this->hasActionPermission($user->id, $actionKey)) {
            abort(403, 'No autorizado para ejecutar esta accion.');
        }
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $item = tbl_sol_transf::find($id);
        return view('mods.transferencias.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('transferencias.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $item = tbl_sol_transf::find($id);
        if ($item !== null) {
            $item->div_snombre = $request->div_snombre;
            $item->div_idecprecio = $request->div_idecprecio;
            $item->div_ideccantidad = $request->div_ideccantidad;
            $item->div_saux_cont = $request->div_saux_cont;
            $item->div_spais_fer = $request->div_spais_fer;
            $item->div_ctrl_cambio = $request->div_ctrl_cambio;
            $item->div_mostrar = $request->div_mostrar;
            $item->div_snombre_ing = $request->div_snombre_ing;

            $item->save();

            return response()->json(['message' => 'Registro almacenado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }


    /**
     * Imprimir tranferencia en txt.0
     *
     * @return \Illuminate\Http\Response
     */
    public function ver_txt($id)
    {
        $solicitud = tbl_sol_transf::where('tran_cod', $id)->first();

        $item = tbl_sol_transf::select(DB::raw('*'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();

        $telefonos = tbl_cb_telefonos::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $date = str_replace(
            "-",
            "",
            date_format(date_create($solicitud->tran_fch_reg), 'y-m-d')
        );


        $monto = number_format($solicitud->tran_monto, 2, ',', '');

        if ($solicitud->cli_bncmiga_account) {
            $txt = fopen(storage_path('') . "/reporte.txt", "w");
            fwrite($txt, '{1:}{2:}{4:');
            fwrite($txt, "\n");
            fwrite($txt, ':20:CBPSD' . $solicitud->tran_cod);
            fwrite($txt, "\n");
            fwrite($txt, ':23B:CRED');
            fwrite($txt, "\n");
            fwrite($txt, ':32A:' . strtoupper($date . $solicitud->tran_moneda . $monto));
            fwrite($txt, "\n");
            fwrite($txt, ':33B:' . $solicitud->tran_moneda . $monto);
            fwrite($txt, "\n");
            fwrite($txt, ':50K:/' . $solicitud->cli_bncmiga_account);
            fwrite($txt, "\n");
            fwrite($txt, strtoupper($solicitud->cli_bncmiga_name));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->cli_bncmiga_adress, 0, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->cli_bncmiga_adress, 32, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->cli_bncmiga_adress, 64, 33)));
            fwrite($txt, "\n");
            fwrite($txt, ':53D:/2550255001042100');
            fwrite($txt, "\n");
            fwrite($txt, 'COMPASS BANK & TRUST');
            fwrite($txt, "\n");
            fwrite($txt, '4 CASTLE STREET FIRST FLOOR');
            fwrite($txt, "\n");
            fwrite($txt, 'ROSEAU');
            fwrite($txt, "\n");
            fwrite($txt, "DM");
            fwrite($txt, "\n");
            if ($item->tran_bco1_nomb == 'OCEAN BANK' || $item->tran_bco1_nomb == 'FACEBANK INTERNATIONAL CORP' || $item->tran_bco1_nomb == 'BNC International Banking Corporation' || $item->tran_bco1_nomb == 'BANCARIBE INTERNATIONAL BANK, INC.' || $item->tran_bco1_nomb == 'EBNA BANK' || $item->tran_bco1_nomb == 'BUSINESS ADV RELATIONSHIP BANK OF AMERICA' || $item->tran_bco1_nomb == 'BANK OF AMERICA') {
                fwrite($txt, ':57C://FW' . utf8_decode($item->tran_bco1_aba));
            } else {
                fwrite($txt, ':57A:' . strtoupper(utf8_decode($item->tran_bco1_swift)));
                fwrite($txt, "\n");
                fwrite($txt, strtoupper(utf8_decode($item->tran_bco1_nomb)));
                fwrite($txt, "\n");
                fwrite($txt, strtoupper(substr($item->tran_bco1_dir, 0, 33)));
            }
            fwrite($txt, "\n");
            fwrite($txt, ':59:/' . $solicitud->tran_benef_cta);
            fwrite($txt, "\n");
            fwrite($txt, strtoupper($item->tran_benef_nomb));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 0, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 32, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 64, 33)));
            fwrite($txt, "\n");
            fwrite($txt, ':70:' . strtoupper(substr($solicitud->tran_prop_otros, 0, 33)));
            fwrite($txt, "\n");
            if ($item->tran_bco1_nomb != 'OCEAN BANK' || $item->tran_bco2_nomb != 'FACEBANK INTERNATIONAL CORP' || $item->tran_bco2_nomb != 'BNC International Banking Corporation' || $item->tran_bco2_nomb != 'BANCARIBE INTERNATIONAL BANK, INC.' || $item->tran_bco2_nomb != 'EBNA BANK' || $item->tran_bco2_nomb != 'BUSINESS ADV RELATIONSHIP BANK OF AMERICA' || $item->tran_bco2_nomb != 'BANK OF AMERICA') {
                if (!empty($item->tran_bco2_nomb)) {
                    fwrite($txt, 'INTERM BANK:' . strtoupper($item->tran_bco2_nomb));
                    fwrite($txt, "\n");
                    fwrite($txt, 'ABA:' . utf8_decode($item->tran_bco2_aba));
                    fwrite($txt, "\n");
                }
            }
            fwrite($txt, ':71A:OUR');
            fwrite($txt, "\n");
            fwrite($txt, '-$}');
            fclose($txt);
            header("Content-disposition: attachment; filename=reporte.txt");
            header("Content-type: MIME");
            readfile(storage_path('') . "/reporte.txt");
            unlink(storage_path('') . "/reporte.txt");
        } else {
            $txt = fopen(storage_path('') . "/reporte.txt", "w");
            fwrite($txt, '{1:}{2:}{4:');
            fwrite($txt, "\n");
            fwrite($txt, ':20:CBPSD' . $solicitud->tran_cod);
            fwrite($txt, "\n");
            fwrite($txt, ':23B:CRED');
            fwrite($txt, "\n");
            fwrite($txt, ':32A:' . strtoupper($date . $solicitud->tran_moneda . $monto));
            fwrite($txt, "\n");
            fwrite($txt, ':33B:' . $solicitud->tran_moneda . $monto);
            fwrite($txt, "\n");
            fwrite($txt, ':50K:/' . $solicitud->tran_ccuenta);
            fwrite($txt, "\n");
            fwrite($txt, strtoupper($item->per_sncorto));
            fwrite($txt, "\n");
            $direccion = "";
            foreach ($direccion_perosna as $dir) {
                switch ($dir->ctipodireccion) {
                    case 'DO' :
                        $direccion = $dir->direccion;
                        fwrite($txt, strtoupper(substr($direccion, 0, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 32, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 64, 33)));
                        fwrite($txt, "\n");
                        break;
                    case 'HA' :
                        $direccion = $dir->direccion;
                        fwrite($txt, strtoupper(substr($direccion, 0, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 32, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 64, 33)));
                        fwrite($txt, "\n");
                        break;
                    case 'OF' :
                        $direccion = $dir->direccion;
                        fwrite($txt, strtoupper(substr($direccion, 0, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 32, 33)));
                        fwrite($txt, "\n");
                        fwrite($txt, strtoupper(substr($direccion, 64, 33)));
                        fwrite($txt, "\n");
                        break;
                }
            }
            fwrite($txt, ':53D:/2550255001042100');
            fwrite($txt, "\n");
            fwrite($txt, 'COMPASS BANK & TRUST');
            fwrite($txt, "\n");
            fwrite($txt, '4 CASTLE STREET FIRST FLOOR');
            fwrite($txt, "\n");
            fwrite($txt, 'ROSEAU');
            fwrite($txt, "\n");
            fwrite($txt, "DM");
            fwrite($txt, "\n");
            if ($item->tran_bco1_nomb == 'OCEAN BANK' || $item->tran_bco1_nomb == 'FACEBANK INTERNATIONAL CORP' || $item->tran_bco1_nomb == 'BNC International Banking Corporation' || $item->tran_bco1_nomb == 'BANCARIBE INTERNATIONAL BANK, INC.' || $item->tran_bco1_nomb == 'EBNA BANK' || $item->tran_bco1_nomb == 'BUSINESS ADV RELATIONSHIP BANK OF AMERICA' || $item->tran_bco1_nomb == 'BANK OF AMERICA') {
                fwrite($txt, ':57C://FW' . utf8_decode($item->tran_bco1_aba));
            } else {
                fwrite($txt, ':57A:' . strtoupper(utf8_decode($item->tran_bco1_swift)));
                fwrite($txt, "\n");
                fwrite($txt, strtoupper(utf8_decode($item->tran_bco1_nomb)));
                fwrite($txt, "\n");
                fwrite($txt, strtoupper(substr($item->tran_bco1_dir, 0, 33)));
            }
            fwrite($txt, "\n");
            fwrite($txt, ':59:/' . $solicitud->tran_bco1_cta);
            fwrite($txt, "\n");
            fwrite($txt, strtoupper($item->tran_benef_nomb));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 0, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 32, 33)));
            fwrite($txt, "\n");
            fwrite($txt, strtoupper(substr($item->tran_benef_dir, 64, 33)));
            fwrite($txt, "\n");
            fwrite($txt, ':70:' . strtoupper(substr($solicitud->tran_prop_otros, 0, 33)));
            fwrite($txt, "\n");
            if ($item->tran_bco1_nomb != 'OCEAN BANK' || $item->tran_bco2_nomb != 'FACEBANK INTERNATIONAL CORP' || $item->tran_bco2_nomb != 'BNC International Banking Corporation' || $item->tran_bco2_nomb != 'BANCARIBE INTERNATIONAL BANK, INC.' || $item->tran_bco2_nomb != 'EBNA BANK' || $item->tran_bco2_nomb != 'BUSINESS ADV RELATIONSHIP BANK OF AMERICA' || $item->tran_bco2_nomb != 'BANK OF AMERICA') {
                if (!empty($item->tran_bco2_nomb)) {
                    fwrite($txt, 'INTERM BANK:' . strtoupper($item->tran_bco2_nomb));
                    fwrite($txt, "\n");
                    fwrite($txt, 'ABA:' . utf8_decode($item->tran_bco2_aba));
                    fwrite($txt, "\n");
                }
            }
            fwrite($txt, ':71A:OUR');
            fwrite($txt, "\n");
            fwrite($txt, '-$}');
            fclose($txt);
            header("Content-disposition: attachment; filename=reporte.txt");
            header("Content-type: MIME");
            readfile(storage_path('') . "/reporte.txt");
            unlink(storage_path('') . "/reporte.txt");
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

//
//            $modelq = tbl_sol_transf::select(DB::raw('
//            cmu_sol_transf.tran_cod,
//            cmu_sol_transf.tran_ccuenta,
//            cmu_sol_transf.tran_benef_cta,
//            cmu_sol_transf.tran_tipo_transf,
//            cmu_sol_transf.tran_prop_otros,
//            cmu_sol_transf.tran_benef_nomb,
//            cmu_sol_transf.tran_fch_valor,
//            cmu_sol_transf.tran_monto,
//            cmu_sol_transf.tran_moneda,
//            cmu_sol_transf.tran_bco1_nomb,
//            cmu_sol_transf.tran_status,
//            cmu_sol_transf.tran_cod_cli,
//            cmu_sol_transf.tran_anulada_motivo,
//            per_personas.per_sncorto'))
//                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli');
//
//            $model = (object)[];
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
            '
            ))
                ->with('aud_T')
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio');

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
//
//            $model->whereRaw("(tran_benef_id not in ('".env('DDDSSI')."'))")
//                ->whereRaw("(tran_ccuenta not in ('".env('DDDSS')."'))")
//                ->whereRaw("(tran_benef_cta not in ('".env('DDDSS')."'))")
//                ->whereRaw("(tran_benef_nomb not like '%".env('DDDSSCCL')."%')");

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
//                ->where('cmu_sol_transf.tran_status', '!=', 'L');

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function historico($id)
    {
        $status = [
            "Registrada" => "0",
            "Confirmada" => "1",
            "Compliance" => "C",
            "Rechazada" => "X",
            "En proceso" => "6",
//            "Ejecutada" => "7",
            "Ejecutada" => "A",
            "En revision" => "K",
            "Pendiente por enviar" => "Q",
            "Pendiente de aprobacion" => "8",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
            "Autorizado" => "T",
            "Lista para enviar " => "L",
            "Pendiente por soportes" => "S",
            "No Procesado" => "N",
            "Débito en proceso " => "O",
            "Debitado core" => "P",

        ];

        $histTransfer = aud_transf::where('transferencia_id', $id)->get();

        $data_status = [];
        foreach ($histTransfer as $datum) {
            foreach ($status as $label => $value)
                if ($value == $datum->estatus)
                    $data_status[$label] = $value;
        }

        $title = "Historial de modificacion";
        return view('mods.transferencias.listHistorico', compact('histTransfer', 'id', 'title', 'data_status', 'status'));

    }

    public function status_view($id)
    {


        $user = Auth::user();

        $status = [
            "Registrada" => "0",
            "Confirmada" => "1",
            "Compliance" => "C",
            "Rechazada" => "X",
            "En proceso" => "6",
//            "Ejecutada" => "7",
            "En revision" => "K",
            "Pendiente por enviar" => "Q",
            "Ejecutada" => "A",
            "Pendiente de aprobacion" => "8",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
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

        $corresponsales = tbl_cus_cuentas::with('cliente')->get();


        if (strpos($id, ",") !== false) {
            $ids = explode(",", $id);
            $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_benef_cta,
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            cmu_sol_transf.tran_tipo_transf,
            cmu_sol_transf.tran_refer_core,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->whereIn('tran_cod', $ids)->get();

            if ($item != null) {
                return view('mods.transferencias.frmStatus2', compact('item', 'data_status', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        } else {
            $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_benef_cta,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            cmu_sol_transf.tran_tipo_transf,
            cmu_sol_transf.tran_refer_core,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->where('tran_cod', $id)->first();


            if ($item != null) {
                return view('mods.transferencias.frmStatus', compact('item', 'data_status', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        }


    }

    public function show()
    {

    }

    public function status_save(Request $request)
    {
        $user = Auth::user();

        try {

            $item = tbl_sol_transf::where('tran_cod', $request->tran_cod)->first();
            if ($item != null) {

                $previousStatus = $item->tran_status;

                if ($item->tran_status == $request->status) {
                    return response()->json(['ok' => false, 'message' => "El estatus que intenta cambiar es el que esta actualmente"], 400);
                }

                if ($request->status == null) {
                    $item->tran_status = '0';

                } else {
                    $item->tran_status = $request->status;
                }

                if (!empty($request->corresponsal))
                    $item->tran_icustodio = $request->corresponsal;

                if ($request->status == 'X') {
                    $item->tran_anulada_motivo = $request->motivo;

                    $usuario = tbl_sol_transf::select(DB::raw('*'))
                        ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                        ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                        ->where('tran_cod', $request->tran_cod)->first();

                    $direccion_perosna = PersonaDirecciones::where('cpersona', $usuario->car_cb_cliente)
                        ->where('fhasta', Utils::FNCFHASTA())
                        ->get();


                    $correo = "";
                    foreach ($direccion_perosna as $dir) {
                        switch ($dir->ctipodireccion) {
                            case 'CE' :
                                $correo = $dir->direccion;
                                break;
                            default:
                                break;

                        }
                    }


                    try {
                        if ($usuario->car_cb_cliente != 366609) {
                            Mail::to($correo)
                                ->bcc('soporte@compass-bank.com')
                                ->send(new Tranfer_rechazada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $request->motivo));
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
                    }


                } else if ($request->motivo != "") {
                    $item->tran_obs = $request->motivo;
                }


                if ($request->status == 'A') {

                    $item->tran_refer = $request->tran_refer;

                    $usuario = tbl_sol_transf::select(DB::raw('*'))
                        ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                        ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                        ->where('tran_cod', $request->tran_cod)->first();

                    $direccion_perosna = PersonaDirecciones::where('cpersona', $usuario->car_cb_cliente)
                        ->where('fhasta', Utils::FNCFHASTA())
                        ->get();


                    $correo = "";
                    foreach ($direccion_perosna as $dir) {
                        switch ($dir->ctipodireccion) {
                            case 'CE' :
                                $correo = $dir->direccion;
                                break;
                            default:
                                break;

                        }
                    }


                    try {

                        if (substr($usuario->tran_benef_cta, 0, 4) == '0172' && $item->tran_tipo_transf == 'I' && $item->notificado_2 == false) {


                            try {

                                $dataTransfer = [
                                    "cuenta" => $usuario->tran_benef_cta,
                                    "monto" => $item->tran_monto,
                                    "banco_ordenante" => "COMPASSBANK",
                                    "ordenante_nombre" => $item->tran_benef_nomb,
                                    "bco_ordenante_direccion" => "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA",
                                    "referencia_corresp" => $request->tran_refer ?? $item->tran_cod
                                ];


                                if (env('APP_ENV') == 'local') {
                                    $url = 'https://apidesa.bancamiga.com/api/v2/fondos/transfer/compass';
                                } else {
                                    $url = 'https://apiprod.bancamiga.com/api/v2/fondos/transfer/compass';
                                }

                                $curl = curl_init();
                                curl_setopt_array($curl, array(
                                    CURLOPT_URL => $url,
                                    CURLOPT_RETURNTRANSFER => true,
                                    CURLOPT_ENCODING => '',
                                    CURLOPT_MAXREDIRS => 10,
                                    CURLOPT_TIMEOUT => 0,
                                    CURLOPT_FOLLOWLOCATION => true,
                                    CURLOPT_SSL_VERIFYPEER => false,
                                    CURLOPT_SSL_VERIFYHOST => false,
                                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                    CURLOPT_CUSTOMREQUEST => 'POST',
                                    CURLOPT_POSTFIELDS => json_encode($dataTransfer),
                                    CURLOPT_HTTPHEADER => array(
                                        'apikey: ' . env('APIKEY_COMPASS_BANCAMIGA'),
                                        'Content-Type: application/json'
                                    ),
                                ));
                                $res = curl_exec($curl);


                                curl_close($curl);

                                $response = json_encode($res);

                                $item->notificado_2 = true;
                                $item->save();

                                aud_transf::create([
                                    'user_id' => $user->id,
                                    'user_name' => $user->nombre,
                                    'transferencia_id' => $item->tran_cod,
                                    'estatus' => "CANALES",
                                    'description' => "RESPUESTA API: " . (string)$response,
                                ]);


                            } catch (\Exception $e) {

                                aud_transf::create([
                                    'user_id' => $user->id,
                                    'user_name' => $user->nombre,
                                    'transferencia_id' => $item->tran_cod,
                                    'estatus' => "ERR",
                                    'description' => $e->getMessage(),
                                ]);

                            }


                            Mail::to('transferenciasinternacionales@bancamiga.com')
                                ->bcc('OperacionesFinancieras@bancamiga.com')
                                ->send(new Tranfer_ejecutada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $request->tran_refer));

                            Mail::to('soporte@compass-bank.com')
                                ->send(new Tranfer_ejecutada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $request->tran_refer));

                        } else {
                            if ($usuario->car_cb_cliente != 366609) {
                                Mail::to($correo)
                                    ->bcc('soporte@compass-bank.com')
                                    ->send(new Tranfer_ejecutada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $request->tran_refer));
                            }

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
                    }
                }
                $item->tran_refer_core = $request->tran_refer_core;
                $item->save();

                $this->relocateM365OnCompliance($item, $previousStatus);

                try {
                    aud_transf::create([
                        'user_id' => $user->id,
                        'user_name' => $user->nombre,
                        'transferencia_id' => $request->tran_cod,
                        'estatus' => $request->status,
                        'description' => $request->motivo,
                        'tran_obs_internas' => $request->observaciones_internas,
                    ]);
                } catch (\Exception $e) {
                }


                return response()->json(['ok' => true], 200);
            } else {
                return response()->json(['ok' => false, 'message' => 'Nro de transferencia no encontrada'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }

    }

    public function status_save2(Request $request)
    {

        try {

            $user = Auth::user();

            foreach ($request->data as $id => $datum) {

                $item = tbl_sol_transf::where('tran_cod', $id)->first();

                if ($item != null) {

                    $previousStatus = $item->tran_status;

                    $item->tran_status = $datum['status'];

                    if (!empty($datum['corresponsal']))
                        $item->tran_icustodio = $datum['corresponsal'];

                    if ($datum['status'] == 'X') {
                        $item->tran_anulada_motivo = $datum['motivo'];

                        $usuario = tbl_sol_transf::select(DB::raw('cmu_sol_transf.tran_cod,
                    cmu_sol_transf.tran_monto,
                    per_personas.per_sncorto'))
                            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                            ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                            ->where('tran_cod', $id)->first();

                        $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
                            ->where('fhasta', Utils::FNCFHASTA())
                            ->get();

                        $correo = "";
                        foreach ($direccion_perosna as $dir) {
                            switch ($dir->ctipodireccion) {
                                case 'CE' :
                                    $correo = $dir->direccion;
                                    break;
                                default:
                                    break;
                            }
                        }

                        try {
                            if ($usuario->car_cb_cliente != 366609) {
                                Mail::to($correo)
                                    ->bcc('soportesclientes@compass-bank.com')
                                    ->send(new Tranfer_rechazada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $datum['motivo']));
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
                        }

                    } else if ($datum['motivo'] != "") {
                        $item->tran_obs = $datum['motivo'];
                    }


                    if ($datum['status'] == 'A') {
                        $item->tran_refer = $datum['tran_refer'];


                        $usuario = tbl_sol_transf::select(DB::raw('cmu_sol_transf.tran_cod,
                    cmu_sol_transf.tran_monto,
                    per_personas.per_sncorto'))
                            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                            ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                            ->where('tran_cod', $id)->first();

                        $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
                            ->where('fhasta', Utils::FNCFHASTA())
                            ->get();

                        $correo = "";
                        foreach ($direccion_perosna as $dir) {
                            switch ($dir->ctipodireccion) {
                                case 'CE' :
                                    $correo = $dir->direccion;
                                    break;
                                default:
                                    break;
                            }
                        }

                        try {
                            if ($usuario->car_cb_cliente != 366609) {
                                Mail::to($correo)
                                    ->bcc('soportesclientes@compass-bank.com')
                                    ->send(new Tranfer_ejecutada($usuario->per_sncorto, $item->tran_cod, $item->tran_monto, $datum['tran_refer']));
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
                        }

                    }

                    $item->save();

                    $this->relocateM365OnCompliance($item, $previousStatus);

                    try {
                        aud_transf::create([
                            'user_id' => $user->id,
                            'user_name' => $user->nombre,
                            'transferencia_id' => $id,
                            'estatus' => $datum['status'],
                            'description' => $datum['motivo'],
                        ]);
                    } catch (\Exception $e) {
                    }


                }

            }

            return response()->json(['ok' => true], 200);


        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }

    }

    public function corresponsal_view($id)
    {

        $corresponsales = tbl_cus_cuentas::with('cliente')->get();

        if (strpos($id, ",") !== false) {
            $ids = explode(",", $id);
            $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->whereIn('tran_cod', $ids)->get();

            if ($item != null) {
                return view('mods.transferencias.frmCorresponsal2', compact('item', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        } else {
            $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->where('tran_cod', $id)->first();


            if ($item != null) {
                return view('mods.transferencias.frmCorresponsal', compact('item', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        }


    }

    public function corresponsal_save(Request $request)
    {

        try {
            $item = tbl_sol_transf::where('tran_cod', $request->tran_cod)->first();
            if ($item != null) {

                if (!empty($request->corresponsal)) {
                    $item->tran_icustodio = $request->corresponsal;
                } else {
                    $item->tran_icustodio = null;
                }

                $item->save();

                $user_log = new corresponsal_log();
                $user_log->tran_cod = $request->tran_cod;
                $user_log->user_id = Auth::user()->id;
                $user_log->tran_icustodio = $request->corresponsal;
                $user_log->save();

                return response()->json(['ok' => true], 200);
            } else {
                return response()->json(['ok' => false, 'message' => 'Nro de transferencia no encontrada'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }

    }

    public function corresponsal_save2(Request $request)
    {

        try {

//            dd($request->data);
            foreach ($request->data as $id => $datum) {

                $item = tbl_sol_transf::where('tran_cod', $datum['codigo'])->first();

                if ($item != null) {

                    if (!empty($datum['corresponsal'])) {
                        $item->tran_icustodio = $datum['corresponsal'];

                        $user_log = new corresponsal_log();
                        $user_log->tran_cod = $datum['codigo'];
                        $user_log->user_id = Auth::user()->id;
                        $user_log->tran_icustodio = $datum['corresponsal'];
                        $user_log->save();

                    }

                    $item->save();

                }

            }

            return response()->json(['ok' => true], 200);


        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }

    }

    public function autorizar_view($id)
    {
        $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_sol,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();

        if ($item != null) {
            return view('mods.transferencias.frmAutorizar', compact('item'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function rechazar_view($id)
    {
        $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_sol,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();
        if ($item != null) {
            return view('mods.transferencias.frmRechazar', compact('item'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function compliance_view($id)
    {
        $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_sol,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();
        if ($item != null) {
            return view('mods.transferencias.frmRechazar', compact('item'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function modificar_view($id)
    {
        $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_sol,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();
        if ($item != null) {
            return view('mods.transferencias.frmModificar', compact('item'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function eliminar_view($id)
    {
        $item = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_sol,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_status,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();
        if ($item != null) {
            return view('mods.transferencias.frmEliminar', compact('item'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function soportes_view($id)
    {
        $archivos = users_files::where('transactionId', $id)->get();
        if ($archivos != null) {
            return view('mods.transferencias.frmSoportes', compact('id', 'archivos'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function download($id)
    {
        try {
            $user = Auth::user();
            $archivo = users_files::find($id);
            $sftp = new SFTP(env('SFTP_NEW_HOST'));
            $conect = $sftp->login(env('SFTP_NEW_USERNAME'), env('SFTP_NEW_PASSWORD'));

            if ($conect) {
                $fileName = $sftp->get(env('SFTP_NEW_ROOT') . '/' . $archivo->user . '/' . $archivo->transactionId . '/' . $archivo->file);
                $sftp->disconnect();
            } else {
                $logs = new exception_logs();
                $logs->user_id = 1;
                $logs->user_name = $user->nombre . ' ' . $user->apellido;
                $logs->mensaje = 'No conecto al servidor';
                $logs->linea = '1225';
                $logs->archivo = 'TRransferenciaController.php';
                $logs->save();
            }

            if (!isset($fileName) || !$fileName) {
                throw new \Exception('Error en la descarga del archivo sftp');
            }

            header('Content-Type: application/x-download');
            header('Content-Disposition: attachment; filename="' . $archivo->file . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            echo $fileName;

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = 1;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = 'Falla en la descarga del archivo sftp: ' . $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
        }


    }

    public function upload_view($id)
    {

        $archivos = users_files::where('transactionId', $id)->get();
        if ($archivos != null) {
//            $user = PersonaDirecciones::where('id', $archivos->user);

            return view('mods.transferencias.frmUploads', compact('id', 'archivos'));
        } else {
            return view('mods.transferencias.modal_error');
        }

    }

    public function upload_soporte_adicional_view($id)
    {
        $archivosTableUrl = route('transferencias.m365_archivos_subidos', [
            'id' => $id,
            'documentType' => M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
        ]);

        return view('mods.transferencias.frmUploadsSoportesAdicionales', compact('id', 'archivosTableUrl'));
    }

    public function upload_debida_diligencia_view($id)
    {
        $this->authorizeTransferAction('upload_debida_diligencia');
        $archivosTableUrl = route('transferencias.m365_archivos_subidos', [
            'id' => $id,
            'documentType' => M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
        ]);

        return view('mods.transferencias.frmUploadsDebidaDiligencia', compact('id', 'archivosTableUrl'));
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
            $this->authorizeTransferAction('upload_debida_diligencia');
        }

        $page = $this->resolveCurrentAttachmentsPage();

        $this->syncSharePointFiles(
            M365TransactionAttachment::MODULE_TRANSFERENCIAS,
            $id,
            $documentType
        );

        $archivos = $this->paginateM365Attachments(
            M365TransactionAttachment::MODULE_TRANSFERENCIAS,
            $id,
            $documentType,
            $page
        );

        $downloadRoute = 'transferencias.download_m365';

        return view('mods.partials.m365_archivos_subidos', compact('archivos', 'downloadRoute'));
    }

    public function upload(Request $request)
    {

        try {
            $user = Auth::user();
            $item = tbl_sol_transf::select(DB::raw('*'))->with('cartera')->where('tran_cod', $request->id)->first();
            $codigo = $item->cartera->car_cb_cliente;
            $file = $request->file('archivo');

            if ($file->getSize() > 2000000) {
                throw new \Exception('El archivo debe ser MENOR a 2MB');
            }

            $fileName = 'CBO_' . str_ireplace(' ', '', $file->getClientOriginalName());

            $extension = strtolower($file->getClientOriginalExtension());
            $allowedExtensions = ['pdf', 'jpg', 'jpeg'];

            if (!in_array($extension, $allowedExtensions, true)) {
                throw new \Exception('El archivo debe ser PDF, JPG o JPEG');
            }


            if ($request->hasFile('archivo')) {

                try {

                    $sftp = new SFTP(env('SFTP_NEW_HOST'));
                    $sftp->login(env('SFTP_NEW_USERNAME'), env('SFTP_NEW_PASSWORD'));

                    $carpeta = $sftp->chdir(env('SFTP_NEW_ROOT') . '/' . $codigo);

                    if ($carpeta == false) {
                        $sftp->mkdir(env('SFTP_NEW_ROOT') . '/' . $codigo);
                        $carpeta2 = $sftp->chdir(env('SFTP_NEW_ROOT') . '/' . $codigo . '/' . $request->id);
                        if ($carpeta2 == false) {
                            $sftp->mkdir(env('SFTP_NEW_ROOT') . '/' . $codigo . '/' . $request->id);
                        }
                    } else {
                        $carpeta2 = $sftp->chdir(env('SFTP_NEW_ROOT') . '/' . $codigo . '/' . $request->id);
                        if ($carpeta2 == false) {
                            $sftp->mkdir(env('SFTP_NEW_ROOT') . '/' . $codigo . '/' . $request->id);
                        }
                    }

                    $sftp->put(env('SFTP_NEW_ROOT') . '/' . $codigo . '/' . $request->id . '/' . $fileName, $file, SFTP::SOURCE_LOCAL_FILE);

                } catch (\Exception $e) {
                    $logs = new exception_logs();
                    $logs->user_id = 1;
                    $logs->user_name = $user->nombre . ' ' . $user->apellido;
                    $logs->mensaje = 'Fallo en el envio de archivo sftp canales: ' . $e->getMessage();
                    $logs->linea = $e->getLine();
                    $logs->archivo = $e->getFile();
                    $logs->save();
                }

                $res = users_files::create([
                    'user' => $codigo,
                    'transactionId' => $request->id,
                    'user_id' => $user->id,
                    'user_name' => $user->nombre,
                    'file_type' => $file->getClientOriginalExtension(),
                    'file' => $fileName,
                    'description' => "COMPROBANTE DE TRANSFERENCIA",
                ]);

                return response()->json(['ok' => true, 'data' => $res]);
            }

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = 1;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = 'Upload sftp canales: ' . $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }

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
        $this->authorizeTransferAction('upload_debida_diligencia');

        return $this->uploadAttachmentToM365(
            $request,
            M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
            'DDI_'
        );
    }

    private function relocateM365OnCompliance(tbl_sol_transf $item, $previousStatus)
    {
        try {
            app(SharePointComplianceRelocationService::class)
                ->relocateTransferOnCompliance($item, $previousStatus);
        } catch (\Exception $e) {
            Log::warning('Relocate M365 transferencias Compliance: ' . $e->getMessage());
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

            $user             = Auth::user();
            $item             = tbl_sol_transf::select(DB::raw('*'))->with('cartera', 'cliente')->where('tran_cod', $request->id)->first();
            $codigo           = $item && $item->cartera ? $item->cartera->car_cb_cliente : null;
            $clientFolder = $item && $item->cliente ? $item->cliente->per_sncorto : $codigo;
            $transactionFolder = M365SharePointPathHelper::buildTransactionFolderName(
                'CBPSD',
                $request->id,
                $clientFolder,
                $item ? $item->tran_monto : null,
                $item ? $item->tran_moneda : null
            );
            $categoryFolder = M365TransactionAttachment::sharepointFolderForDocumentType($documentType);
            $groupingFolder = '';

            if ($item && $item->tran_status === Constants::ESTATUS_TBL_SOL_TRANSF_COMPLIANCE) {
                $groupingFolder = app(SharePointComplianceRelocationService::class)
                    ->resolveOutgoingGroupingName($item);
            }

            if (!$request->hasFile('archivo')) {
                return response()->json(['ok' => false, 'msg' => 'No se recibió ningún archivo.']);
            }

            $graph      = app(GraphFileService::class);
            $savedFiles = [];
            $existingTransactionFolderPath = $this->resolveExistingM365TransactionFolderPath(
                M365TransactionAttachment::MODULE_TRANSFERENCIAS,
                $request->id,
                'CBPSD'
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
                        M365TransactionAttachment::MODULE_TRANSFERENCIAS,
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
                    'module'         => M365TransactionAttachment::MODULE_TRANSFERENCIAS,
                    'transaction_id' => $request->id,
                    'client_code'    => $codigo,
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
                    'user_name'      => $user->nombre,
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
            $logs->mensaje   = 'Upload M365 canales: ' . $e->getMessage();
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
            $att = M365TransactionAttachment::where('module', M365TransactionAttachment::MODULE_TRANSFERENCIAS)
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
            $logs->mensaje   = 'Download M365 canales: ' . $e->getMessage();
            $logs->linea     = $e->getLine();
            $logs->archivo   = $e->getFile();
            $logs->save();
            abort(404, 'No se encuentra el archivo solicitado.');
        }
    }


    function ver_view(fpdf $fpdf, $id)
    {

        $item = tbl_sol_transf::select(DB::raw('*'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $id)->first();


        $telefonos = tbl_cb_telefonos::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $countries = tbl_itt_pais::orderBy('zpa_snombre', 'asc')->get();

        $correo = "";
        foreach ($direccion_perosna as $dir) {
            switch ($dir->ctipodireccion) {
                case 'CE' :
                    $correo = $dir->direccion;
                    break;
                default:
                    break;

            }
        }


        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;

        $fpdf->AddPage();
        $fpdf->SetAutoPageBreak(false);
        $fpdf->SetMargins(12, 12);

//        $fpdf->Image(asset('img/logo.png'), 5, 5, 100);
        $fpdf->Image(public_path('img/mail/mail_tope_compass.jpg'), 5, 0, 200);
        $fpdf->Image(public_path('img/mail/compasslinea03.png'), 5, 285, 200, 4);

        $fpdf->SetFont($font, 'B', 8);
        $fpdf->setY(10);
        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

        $fpdf->setY(60);

//        --------------------------------------------------------------------------------------------------------
//        Transfer request
//        --------------------------------------------------------------------------------------------------------
        $fpdf->SetFont($font, '', $font_bg);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->Cell(95, $h1, utf8_decode("Transfer request"), 0, 0, '', 1);
        $fpdf->Cell(90, $h1, sprintf("CBPSD%04s", $item->tran_cod), 0, 1, 'R', 1);

        $fpdf->SetTextColor(55, 71, 79);
        $fpdf->SetFont($font, '', $font_sm);

        $fpdf->ln($h);

        $fpdf->Cell(35, $h, utf8_decode("Customer name:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper($item->per_sncorto), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Number ID:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper($item->per_sid_pais), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Client code:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->car_cb_cliente, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("E-mail address:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper($correo), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Account number:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_ccuenta, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Currency:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_moneda, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Request Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper(\Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_reg)->format('M/d/Y (h:i:s a)')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Value Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper(\Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_valor)->format('M/d/Y (h:i:s a)')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Authorize Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper($item->tran_fch_authorize_reg ? \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_authorize_reg)->format('M/d/Y (h:i:s a)') : ' '), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("New Value Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, strtoupper($item->tran_fch_authorize_reg ? \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_auhtorize_valor)->format('M/d/Y (h:i:s a)') : ' '), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Amount:"), 0, 0, "l");
        $fpdf->Cell(30, $h, number_format($item->tran_monto, 2), 0, 0, "l");
        $fpdf->ln();
        $fpdf->ln();

//        --------------------------------------------------------------------------------------------------------
//        Final beneficiary
//        --------------------------------------------------------------------------------------------------------
        $fpdf->SetFont($font, '', $font_bg);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->Cell(0, $h1, utf8_decode("Final beneficiary"), 0, 1, '', 1);

        $fpdf->SetTextColor(55, 71, 79);
        $fpdf->SetFont($font, '', $font_sm);

        $fpdf->ln($h);
        $fpdf->Cell(35, $h, utf8_decode("Number ID:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_benef_rif, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Account number:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_benef_cta, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Beneficiary name:"), 0, 0, "l");
        $fpdf->Cell(155, $h, utf8_decode(mb_strtoupper($item->tran_benef_nomb, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Country:"), 0, 0, "l");
        foreach ($countries as $ct) {
            if ($ct->zpa_scodigo == $item->tran_benef_country) {
                $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($ct->zpa_snombre)), 0, 0, "l");
                break;
            }
        }
        $fpdf->Ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->MultiCell(150, $h, utf8_decode(mb_strtoupper($item->tran_benef_dir, 'UTF-8')), 0, "j");
        $fpdf->Cell(35, $h, utf8_decode("E-mail address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, strtoupper($item->tran_benef_mail), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Payment description:"), 0, 0, "l");
        $fpdf->MultiCell(150, $h, utf8_decode(mb_strtoupper($item->tran_prop_otros, 'UTF-8')), 0, "j");


//        --------------------------------------------------------------------------------------------------------
//        Beneficiary Bank
//        --------------------------------------------------------------------------------------------------------
        $fpdf->ln();
        $fpdf->SetFont($font, '', $font_bg);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->Cell(0, $h1, utf8_decode("Beneficiary bank"), 0, 1, '', 1);

        $fpdf->SetTextColor(55, 71, 79);
        $fpdf->SetFont($font, '', $font_sm);

        $fpdf->ln($h);
        $fpdf->Cell(35, $h, utf8_decode("Beneficiary bank:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_nomb, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_dir, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Country:"), 0, 0, "l");
        foreach ($countries as $ct) {
            if ($ct->zpa_scodigo == $item->tran_bco1_country) {
                $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($ct->zpa_snombre)), 0, 0, "l");
                break;
            }
        }
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("City:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_ciudad, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Zip code:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_zipcode, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Account number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_cta, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("IBAN number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_iban), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("ABA number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_aba), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("SWIFT number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode(mb_strtoupper($item->tran_bco1_swift, 'UTF-8')), 0, 0, "l");
        $fpdf->ln();

//        --------------------------------------------------------------------------------------------------------
//        Intermediary bank
//        --------------------------------------------------------------------------------------------------------

//        if (!empty(trim($item->tran_bco2_nomb))) {

        $fpdf->ln();
        $fpdf->SetFont($font, '', $font_bg);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->Cell(0, $h1, utf8_decode("Intermediary bank"), 0, 1, '', 1);
        $fpdf->SetTextColor(55, 71, 79);
        $fpdf->SetFont($font, '', $font_sm);

        $fpdf->ln($h);
        $fpdf->Cell(35, $h, utf8_decode("Bank name:"), 0, 0, "l");
        $fpdf->Cell(150, $h, strtoupper(utf8_decode($item->tran_bco2_nomb)), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, strtoupper(utf8_decode($item->tran_bco2_dir)), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Country:"), 0, 0, "l");
        foreach ($countries as $ct) {
            if ($item->tran_bco2_country == $ct->zpa_scodigo) {
                $fpdf->Cell(150, $h, strtoupper(utf8_decode($ct->zpa_snombre)), 0, 0, "l");
                break;
            }
        }
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("City:"), 0, 0, "l");
        $fpdf->Cell(150, $h, strtoupper(utf8_decode($item->tran_bco2_ciudad)), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Zip code:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_zipcode), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("ABA number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_aba), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("SWIFT number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, strtoupper(utf8_decode($item->tran_bco2_swift)), 0, 0, "l");
        $fpdf->ln();

        $fpdf->ln();
        $fpdf->SetFont($font, '', $font_bg);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);


        if ($item->car_cb_cliente == 3296165 || $item->car_cb_cliente == 4476204) {

            if ($fpdf->GetY() >= 190) {

                $font = 'Arial';
                $h = 4;
                $h1 = 6;
                $font_sm = 8;
                $font_bg = 14;

//        --------------------------------------------------------------------------------------------------------
//        Nueva Pagina
//        --------------------------------------------------------------------------------------------------------


                $fpdf->AddPage();
                $fpdf->SetAutoPageBreak(false);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/mail/mail_tope_compass.jpg'), 5, 0, 200);
                $fpdf->Image(public_path('img/mail/compasslinea03.png'), 5, 285, 200, 4);

//            $fpdf->SetFont($font, 'B', 8);
//            $fpdf->setY(10);
//            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                $fpdf->setY(65);

//        --------------------------------------------------------------------------------------------------------
//        Bancamiga External Request
//        --------------------------------------------------------------------------------------------------------

                $fpdf->Cell(0, $h1, utf8_decode("Bancamiga External Request"), 0, 1, '', 1);
                $fpdf->SetTextColor(55, 71, 79);
                $fpdf->SetFont($font, '', $font_sm);

                $fpdf->ln($h);
                $fpdf->Cell(40, $h, utf8_decode("Originating Client Bancamiga:"), 0, 0, "l");
                $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper($item->cli_bncmiga_name, 'UTF-8')), 0, 0, "l");
                $fpdf->ln();

                $fpdf->Cell(40, $h, utf8_decode("Bancamiga ID:"), 0, 0, "l");
                $fpdf->Cell(0, $h, utf8_decode($item->cli_bncmiga_id), 0, 0, "l");
                $fpdf->ln();

                $fpdf->Cell(40, $h, utf8_decode("Cuenta Bancamiga:"), 0, 0, "l");
                $fpdf->Cell(0, $h, $item->cli_bncmiga_account, 0, 0, "l");
                $fpdf->ln();

                $fpdf->Cell(40, $h, utf8_decode("Direccion del Ordenante:"), 0, 0, "l");
                $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper($item->cli_bncmiga_adress, 'UTF-8')), 0, 0, "l");
                $fpdf->ln();
//        }


//CUSTOMER CONTACT INFORMATION

                $fpdf->ln();
                $fpdf->SetFont($font, '', $font_bg);
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);

                $fpdf->Cell(0, $h1, utf8_decode("Customer Contact Information"), 0, 1, '', 1);
                $fpdf->SetTextColor(55, 71, 79);
                $fpdf->SetFont($font, '', $font_sm);


                foreach ($direccion_perosna as $dir) {

                    $tipo = "";
                    $direccion = "";
                    switch ($dir->ctipodireccion) {

                        case 'CE' :
                            $tipo = "correo electronico personal : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'HA' :
                            $tipo = "Dirección habitación : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'OF' :
                            $tipo = "Dirección oficina : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'WE' :
                            $tipo = "pagina web : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'DO' :
                            $tipo = "Dirección domicilio : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'MA' :
                            $tipo = "Dirección email : ";
                            $direccion = $dir->direccion;
                            break;
                        case 'ML' :
                            $tipo = "Dirección correo : ";
                            $direccion = $dir->direccion;
                            break;

                    }

                    $fpdf->SetFont($font, 'B', $font_sm);
                    $fpdf->Cell(50, $h, utf8_decode($tipo), 0, 0, "l");
                    $fpdf->SetFont($font, '', $font_sm);
                    $fpdf->Cell(150, $h, utf8_decode($direccion), 0, 0, "l");
                    $fpdf->ln();

                }


                /**
                 * Mostrar los telefonos de la persona
                 */
                $fpdf->ln($h);
                $fpdf->SetFont($font, 'B', $font_sm);

                $fpdf->Cell(10, $h, utf8_decode("Item"), "B", 0, "l");
                $fpdf->Cell(20, $h, utf8_decode("Tipo"), "B", 0, "l");
                $fpdf->Cell(25, $h, utf8_decode("Cod. Area"), "B", 0, "l");
                $fpdf->Cell(25, $h, utf8_decode("Co. Telf"), "B", 0, "l");
                $fpdf->Cell(30, $h, utf8_decode("Número"), "B", 0, "l");
                $i = 0;
                $fpdf->SetFont($font, '', $font_sm);
                foreach ($telefonos as $telefono) {

                    $i++;
                    $fpdf->ln();
                    $fpdf->Cell(10, $h, utf8_decode($i), 0, 0, "l");
                    $fpdf->Cell(20, $h, utf8_decode($telefono->ctipotelefono), 0, 0, "l");
                    $fpdf->Cell(25, $h, utf8_decode($telefono->codigoarea), 0, 0, "l");
                    $fpdf->Cell(25, $h, utf8_decode($telefono->codigotelefono), 0, 0, "l");
                    $fpdf->Cell(30, $h, utf8_decode($telefono->numerotelefono), 0, 0, "l");

                }


                $fpdf->SetY(280);

                $fpdf->Cell(35, $h, "");
                $fpdf->Cell(35, $h, utf8_decode("PROCESADO POR:"), "T", 0, "C");
                $fpdf->Cell(35, $h, "");
                $fpdf->Cell(35, $h, utf8_decode("AUTORIZADO POR:"), "T", 0, "C");


                $fpdf->Output('I', "Transfer request", true);

            }

        } else {
            $fpdf->SetFont($font, '', $font_bg);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->Cell(0, $h1, utf8_decode("Customer Contact Information"), 0, 1, '', 1);
            $fpdf->SetTextColor(55, 71, 79);
            $fpdf->SetFont($font, '', $font_sm);


            foreach ($direccion_perosna as $dir) {

                $tipo = "";
                $direccion = "";
                switch ($dir->ctipodireccion) {

                    case 'CE' :
                        $tipo = "correo electronico personal : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'HA' :
                        $tipo = "Dirección habitación : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'OF' :
                        $tipo = "Dirección oficina : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'WE' :
                        $tipo = "pagina web : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'DO' :
                        $tipo = "Dirección domicilio : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'MA' :
                        $tipo = "Dirección email : ";
                        $direccion = $dir->direccion;
                        break;
                    case 'ML' :
                        $tipo = "Dirección correo : ";
                        $direccion = $dir->direccion;
                        break;

                }

                $fpdf->SetFont($font, 'B', $font_sm);
                $fpdf->Cell(50, $h, utf8_decode($tipo), 0, 0, "l");
                $fpdf->SetFont($font, '', $font_sm);
                $fpdf->Cell(150, $h, utf8_decode($direccion), 0, 0, "l");
                $fpdf->ln();

            }


            /**
             * Mostrar los telefonos de la persona
             */
            $fpdf->SetFont($font, 'B', $font_sm);

            $fpdf->Cell(10, $h, utf8_decode("Item"), "B", 0, "l");
            $fpdf->Cell(20, $h, utf8_decode("Tipo"), "B", 0, "l");
            $fpdf->Cell(25, $h, utf8_decode("Cod. Area"), "B", 0, "l");
            $fpdf->Cell(25, $h, utf8_decode("Co. Telf"), "B", 0, "l");
            $fpdf->Cell(30, $h, utf8_decode("Número"), "B", 0, "l");
            $i = 0;
            $fpdf->SetFont($font, '', $font_sm);
            foreach ($telefonos as $telefono) {

                $i++;
                $fpdf->ln();
                $fpdf->Cell(10, $h, utf8_decode($i), 0, 0, "l");
                $fpdf->Cell(20, $h, utf8_decode($telefono->ctipotelefono), 0, 0, "l");
                $fpdf->Cell(25, $h, utf8_decode($telefono->codigoarea), 0, 0, "l");
                $fpdf->Cell(25, $h, utf8_decode($telefono->codigotelefono), 0, 0, "l");
                $fpdf->Cell(30, $h, utf8_decode($telefono->numerotelefono), 0, 0, "l");

            }


            $fpdf->SetY(280);

            $fpdf->Cell(35, $h, "");
            $fpdf->Cell(35, $h, utf8_decode("PROCESADO POR:"), "T", 0, "C");
            $fpdf->Cell(35, $h, "");
            $fpdf->Cell(35, $h, utf8_decode("AUTORIZADO POR:"), "T", 0, "C");


            $fpdf->Output('I', "Transfer request", true);
        }


    }

    function wire_view($id)
    {
        try {

            $title = 'Informacion para el pdf de Wire Request';

            $item = tbl_sol_transf::select(DB::raw('*'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                ->where('tran_cod', $id)->first();

            $monto = (float)$item->tran_monto;
            $montoLetra = $this->convertNumberToWords($monto, $item->tran_moneda);

            $cln = tbl_sol_transf::select(DB::raw('*'))
                ->join('per_personas as client', 'client.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->where('tran_cod', $id)->first();


            $telefonos = tbl_cb_telefonos::where('cpersona', $item->car_cb_cliente)
                ->where('fhasta', Utils::FNCFHASTA())
                ->get();

            $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
                ->where('fhasta', Utils::FNCFHASTA())
                ->get();

            return view('mods.transferencias.fom_wire', compact('title', 'item', 'direccion_perosna', 'id', 'cln', 'montoLetra'));

        } catch (\Exception $e) {
            $array = [
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'mesagge' => $e->getMessage(),
            ];
            return $array;
        }
    }

    function wire_request(Request $request, fpdf $fpdf, $id)
    {
        try {
            $item = tbl_sol_transf::select(DB::raw('*'))
                ->join('per_personas as client', 'client.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
                ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                ->where('tran_cod', $id)->first();

            $cln = tbl_sol_transf::select(DB::raw('*'))
                ->join('per_personas as client', 'client.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->where('tran_cod', $id)->first();

            if ($item->tran_moneda == 'USD') {
                $moneda = 'Dollars';
            } else {
                $moneda = 'Euros';
            }


            $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
                ->where('fhasta', Utils::FNCFHASTA())
                ->get();

            $correo = "";
            foreach ($direccion_perosna as $dir) {
                switch ($dir->ctipodireccion) {
                    case 'CE' :
                        $correo = $dir->direccion;
                        break;
                    default:
                        break;

                }
            }

            $decimales = substr($request->tran_monto, -2);
            if ($decimales > 0) {
                $cents = 'cents';
            } else {
                $cents = $moneda;
            }


            $font = 'Arial';
            $h = 4;
            $h1 = 6;
            $font_sm = 8;
            $font_bg = 14;

            $fpdf->AddPage();
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
            $fpdf->SetFont($font, '', 7);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, '4 Castle Street, First floor, Roseau', 0, 0, 'R');
            $fpdf->setY(15);
            $fpdf->Cell(0, 10, 'Commonwealth of Dominica', 0, 0, 'R');
            $fpdf->setY(20);
            $fpdf->Cell(0, 10, 'www.compass-bank.com', 0, 0, 'R');
            $fpdf->ln();


            $fpdf->setY(35);
            $fpdf->Cell(0, 1, '', 'T', 0, 'R');
            $fpdf->ln();


            $fpdf->SetFont($font, '', 8);
            $fpdf->setY(36);
//        $fpdf->Cell(0, 5, 'Roseau, January 6th, 2022 ', 0, 0, 'R');
            $fpdf->Cell(0, 5, 'Roseau, ' . Carbon::now()->format('d M Y'), 0, 0, 'R');

            $fpdf->ln();

            $fpdf->SetFont($font, '', 9);
            $fpdf->Cell(0, 7, 'DEAR SIRS.', 0, 0, 'L');
            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 8);
            $fpdf->Cell(0, 7, strtoupper(utf8_decode((isset($request->per_sncorto) ? $request->per_sncorto : $item->per_sncorto))), 0, 0, 'L');
            $fpdf->ln();

            $fpdf->setY(55);
            $fpdf->SetFont($font, 'B', 12);
            $fpdf->Cell(0, 7, 'WIRE TRANSFER REQUEST', 0, 0, 'C');


            $fpdf->ln();


            $fpdf->setY(65);
            $fpdf->SetFont($font, 'B', 10);
            $fpdf->MultiCell(0, 7, strtoupper('We hereby request you to transfer the amount of ' . (isset($request->monto_letra) ? strtoupper($request->monto_letra) : "") . ' ' . $cents . ', (' . $item->tran_moneda . ' ' . number_format((isset($request->tran_monto) ? $request->tran_monto : $item->tran_monto), 2) . ') from our Account held at ' . strtoupper(utf8_decode($item->per_sncorto)) . ' in favor of: '), 0, 'J');

            $fpdf->ln();
            $fpdf->ln();

            //BANCO BENEFICIARIO
            if (isset($request->tran_bco1_nomb)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(34, 7, 'BENEFICIARY BANK:', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper((isset($request->tran_bco1_nomb) ? $request->tran_bco1_nomb : '')), 0, 0, 'L');
                $fpdf->ln();

            }

            if (isset($request->tran_bco1_dir)) {
                $numero = (strlen($request->tran_bco1_dir));

                if ($numero > 70) {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(50, 7, 'BENEFICIARY BANK ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco1_dir, 0, 70)), 0, 'L');
                    $fpdf->ln();
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco1_dir, 70, 100)), 0, 'L');
                    $fpdf->ln();

                } else {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(50, 7, 'BENEFICIARY BANK ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco1_dir, 0, 70)), 0, 'L');
                    $fpdf->ln();
                }


            }

            if (isset($request->tran_bco1_swift)) {

                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(23, 7, 'SWIFT CODE: ', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode((isset($request->tran_bco1_swift) ? $request->tran_bco1_swift : ''))), 0, 0, 'L');
                $fpdf->ln();
            }


            if (isset($request->tran_bco1_aba)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(23, 7, 'ABA CODE: ', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode((isset($request->tran_bco1_aba) ? $request->tran_bco1_aba : ''))), 0, 0, 'L');
                $fpdf->ln();
            }

            if (isset($request->tran_bco1_iban)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(25, 7, 'IBAN NUMBER: ', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode((isset($request->tran_bco1_iban) ? $request->tran_bco1_iban : ''))), 0, 0, 'L');
                $fpdf->ln();
            }


            //BENEFICIARIO FINAL

            if (isset($request->tran_benef_nomb)) {

                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(25, 7, 'BENEFICIARY:', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper((isset($request->tran_benef_nomb) ? $request->tran_benef_nomb : '')), 0, 0, 'L');
                $fpdf->ln();
            }


            if (isset($request->tran_benef_dir)) {

                $numero = (strlen($request->tran_benef_dir));

                if ($numero > 75) {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(40, 7, 'BENEFICIARY ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_benef_dir, 0, 75)), 0, 'L');
                    $fpdf->ln();
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_benef_dir, 75, 100)), 0, 'L');
                    $fpdf->ln();

                } else {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(40, 7, 'BENEFICIARY ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_benef_dir, 0, 75)), 0, 'L');
                    $fpdf->ln();
                }

            }

            if (isset($request->tran_benef_cta)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(33, 7, 'ACCOUNT NUMBER: ', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode((isset($request->tran_benef_cta) ? $request->tran_benef_cta : ''))), 0, 0, 'L');
                $fpdf->ln();
            }


            //BANCO INTERMEDIARIO
            if (isset($request->tran_bco2_nomb)) {

                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(36, 7, 'INTERMEDIARY BANK:', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode(isset($request->tran_bco2_nomb) ? $request->tran_bco2_nomb : '')), 0, 0, 'L');
                $fpdf->ln();
            }

            if (isset($request->tran_bco2_dir)) {

                $numero = (strlen($request->tran_bco2_dir));

                if ($numero > 70) {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(50, 7, 'INTERMEDIARY BANK ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco2_dir, 0, 70)), 0, 'L');
                    $fpdf->ln();
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco2_dir, 70, 170)), 0, 'L');
                    $fpdf->ln();

                } else {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(50, 7, 'INTERMEDIARY BANK ADDRESS:', 0, 0, 'L');

                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(substr($request->tran_bco2_dir, 0, 70)), 0, 'L');
                    $fpdf->ln();
                }


            }


            if (isset($request->tran_bco2_aba)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(25, 7, 'ABA NUMBER:', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode(isset($request->tran_bco2_aba) ? $request->tran_bco2_aba : '')), 0, 0, 'L');
                $fpdf->ln();
            }


            if (isset($request->tran_bco2_swift)) {
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(28, 7, 'SWIFT NUMBER:', 0, 0, 'L');
                $fpdf->SetFont($font, '', 9);
                $fpdf->Cell(0, 7, strtoupper(utf8_decode(isset($request->tran_bco2_swift) ? $request->tran_bco2_swift : '')), 0, 0, 'L');
                $fpdf->ln();
            }


            if (isset($request->tran_prop_otros) && isset($request->originator)) {
                $referencia = $request->tran_prop_otros . ' / ORIGINATOR ' . $request->originator;
                $numero = (strlen($referencia));


                if ($numero > 84) {

                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(22, 7, 'REFERENCE:', 0, 0, 'L');
                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(utf8_decode(substr($referencia, 0, 84))), 0, 'L');
                    $fpdf->ln();

                    $fpdf->Cell(0, 7, strtoupper(utf8_decode(substr($referencia, 84, 100))), 0, 'L');
                    $fpdf->ln();

                } else {
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(22, 7, 'REFERENCE:', 0, 0, 'L');
                    $fpdf->SetFont($font, '', 9);
                    $fpdf->Cell(0, 7, strtoupper(utf8_decode(substr($referencia, 0, 84))), 0, 'L');
                    $fpdf->ln();

                }


            }


            $fpdf->ln();
            $fpdf->ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Cell(26, 10, 'Compass Bank & Trust Corporation.', 0, 0, 'L');

            $fpdf->ln();
            $fpdf->ln();
            $fpdf->ln();
            $fpdf->ln();

//
//        $fpdf->SetFont($font, 'B', 10);
//        $fpdf->Image(public_path('img/firma.png'), 15, 215, 40);
//        $fpdf->Image(public_path('img/sello.png'), 83, 240, 40);
//        $fpdf->Cell(26, 10, 'Garlina Requena President', 0, 0, 'L');

//        $fpdf->Cell(60  , 10, public_path('img/firma.jpeg'), 0, 0, 'L');


            $fpdf->SetY(263);

            $fpdf->SetFont($font, '', 7);

            $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");


            $fpdf->Output('I', "Transfer request", true);

        } catch (\Exception $e) {
            dd($e->getMessage());
        }


    }

    public
    function autorizar_save(Request $request)
    {
    }

    public
    function rechazar_save(Request $request)
    {
    }

    public
    function modificar_save(Request $request)
    {
    }

    public
    function eliminar_save(Request $request)
    {
    }

    public function historicoCorresponsal($id)
    {

        try {

            if (!isset($id)) {
                throw new \Exception('No se seleccionó ninguna transacción');
            }

            $trans_data = tbl_sol_transf::select('tran_fch_sol')->where('tran_cod', '=', $id)->first();
            $title = 'Historico de Corresponsales';
            $logs = corresponsal_log::where('tran_cod', '=', $id)->with('corresponsal')->get();

            foreach ($logs as $log) {
                $log->user = User::where('id', '=', $log->user_id)->first();
            }
            return view('mods.transferencias.historicoCorresponsal', compact('title', 'logs', 'id', 'trans_data'));

        } catch (\Exception $e) {
            dd($e->getMessage());
            return view('mods.transferencias.modal_error');
        }
    }

    /**
     * Funcion utilizada para la generación de un excel con la totalizacion de transferencias con determinado status
     * en un rango de tiempo determinado
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function totalization_report(Request $request)
    {


        try {
            $fdesde = $request->fdesde;
            $fhasta = $request->fhasta;
            $tipoDoc = $request->tipoDoc;
            $status = $request->status;

            if ($status == 'CT') {
                $model = tbl_sol_transf::
                select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            cust.per_sncorto as corresponsal,
            per_personas.per_sncorto'
                ))
                    ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                    ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                    ->where('cmu_sol_transf.tran_tipo_transf', '=', 'E')
                    ->whereIn('cmu_sol_transf.tran_status', ['0', 'K', 'Q', '5', '4']);
            } else {
                $model = tbl_sol_transf::
                select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            cust.per_sncorto as corresponsal,
            per_personas.per_sncorto'
                ))
                    ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                    ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                    ->where('cmu_sol_transf.tran_tipo_transf', '=', 'E')
                    ->where('cmu_sol_transf.tran_status', '=', $status);
            }


            if ((isset($fdesde) && isset($fhasta)) && ($fdesde <= $fhasta)) {

                if ($status == 'CT') {
                    $model = $model->join('aud_transf', function ($join) {
                        $join->on('cmu_sol_transf.tran_cod', '=', 'aud_transf.transferencia_id');
                    })
                        ->whereIn('cmu_sol_transf.tran_status', ['0', 'K', 'Q', '5', '4'])
                        ->whereBetween('cmu_sol_transf.tran_fch_valor', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                } else {
                    if ($status == '0') {
                        $model = $model
                            ->where('cmu_sol_transf.tran_status', '=', $status)
                            ->whereBetween('cmu_sol_transf.tran_fch_valor', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                    }
                    if ($status != '0') {
                        $model = $model->join('aud_transf', function ($join) {
                            $join->on('cmu_sol_transf.tran_cod', '=', 'aud_transf.transferencia_id');
                        })
                            ->where('aud_transf.estatus', '=', $status)
                            ->whereBetween('cmu_sol_transf.tran_fch_valor', [$fdesde . ' 00:00:00', $fhasta . ' 23:59:59']);
                    }
                }


            } elseif ((isset($fdesde) && isset($fhasta)) && ($fdesde > $fhasta)) {
                throw new \Exception('La fecha de inicio no puede ser mayor que la final', '1001');
            }

            $model = $model->get();

            //Encuentro los bancos disponibles
            $bancos = [];
            foreach ($model as $trans) {
                if (!in_array($trans->corresponsal, $bancos)) {
                    array_push($bancos, $trans->corresponsal);
                }
            }

            //Filtro las transacciones por el banco corresponsal
            $transactions = [];
            foreach ($bancos as $bank) {
                $transactions[$bank] = [];
            }

            //Variable para transacciones sin banco corresponsal
            $otherTransactions = [];

            //Guardo las transacciones por banco en un array
            foreach ($model as $trans) {
                if ($trans->corresponsal) {
                    if (!in_array($trans, $transactions[$trans->corresponsal]))
                        array_push($transactions[$trans->corresponsal], $trans);
                } else {
                    if (!in_array($trans, $otherTransactions))
                        array_push($otherTransactions, $trans);
                }
            }

            if ($tipoDoc == 'PDF') {
                $fpdf = new Fpdf();

                $font = 'Arial';

                $dataTotalizacion = [];

                $fpdf->AddPage('L');
                $fpdf->SetAutoPageBreak(true, 20);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->setY(10);
                $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                $fpdf->setY(30);

                $fpdf->SetFont($font, 'B', 20);

                switch ($status) {
                    case 'CT':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Consolidado De Transferencias"), 0, 0, "C");
                        break;
                    case '0':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Registrada"), 0, 0, "C");
                        break;
                    case 'K':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias En Revisión"), 0, 0, "C");
                        break;
                    case 'Q':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Pendiente Por Enviar"), 0, 0, "C");
                        break;
                    case '5':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Pendiente Por Autorizar"), 0, 0, "C");
                        break;
                    case '4':
                        $fpdf->Cell(0, 10, utf8_decode("Reporte De Transferencias Pendiente Por Ejecutar"), 0, 0, "C");
                        break;
                }
                $fpdf->Ln(20);

                if ($status == 'CT') {


                    if ($bancos) {
                        foreach ($bancos as $bank) {

                            $monedaTipo = [];

                            foreach ($transactions[$bank] as $tran) {

                                if (!isset($monedaTipo[$tran->tran_moneda])) {
                                    $monedaTipo[$tran->tran_moneda] = [$tran];
                                } else {
                                    array_push($monedaTipo[$tran->tran_moneda], $tran);

                                }
                            }
                            foreach ($monedaTipo as $tranMoneda) {

                                $montoTotal = 0;

                                foreach ($tranMoneda as $tran) {
                                    $montoTotal += ($tran->tran_monto);
                                }

                                $bankResume = (object)array(
                                    'banco' => $bank,
                                    'cantidadTransferencias' => $tranMoneda,
                                    'montoTotal' => $montoTotal,
                                    'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                                );
                                array_push($dataTotalizacion, $bankResume);
                            }
                        }
                    }

                    if ($otherTransactions) {

                        $monedaTipo = [];

                        foreach ($otherTransactions as $tran) {
                            if (!isset($monedaTipo[$tran->tran_moneda]))
                                $monedaTipo[$tran->tran_moneda] = [$tran];
                            else {
                                array_push($monedaTipo[$tran->tran_moneda], $tran);
                            }
                        }
                        foreach ($monedaTipo as $tranMoneda) {

                            $montoTotal = 0;

                            foreach ($tranMoneda as $tran) {
                                $montoTotal += ($tran->tran_monto);
                            }

                            $bankResume = (object)array(
                                'banco' => 'SIN BANCO CORRESPONSAL',
                                'cantidadTransferencias' => $tranMoneda,
                                'montoTotal' => $montoTotal,
                                'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                            );
                            array_push($dataTotalizacion, $bankResume);
                        }
                    }

                    if (count($dataTotalizacion) > 0) {
                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);
                        $fpdf->Cell(273, 10, 'CONSOLIDADO DE TRANSFERENCIAS', 'LTB', 0, 'L', 1);
                        $fpdf->Ln();

                        $fpdf->SetFont($font, 'B', 10);
                        $fpdf->SetFillColor(224, 224, 224);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->Cell(115, 8, utf8_decode('Banco Corresponsal'), 1, 0, 'C', 1);
                        $fpdf->Cell(56, 8, utf8_decode('Cantidad de Pagos'), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode('Monto en USD'), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode('Monto en EUR'), 1, 0, 'C', 1);
                        $fpdf->Ln();

                        $fpdf->SetTextColor(0, 0, 0);

                        $cantidadTotal = 0;
                        $cantidadTotalUSD = 0;
                        $cantidadTotalEUR = 0;

                        foreach ($dataTotalizacion as $totalData) {
                            $fpdf->SetFont($font, '', 8);

                            $fpdf->Cell(115, 8, utf8_decode(isset($totalData->banco) ? (strlen($totalData->banco) > 50 ? substr($totalData->banco, 0, 50) . '...' : $totalData->banco) : ''), 1, 0, 'C', 0);
                            $fpdf->Cell(56, 8, utf8_decode(count($totalData->cantidadTransferencias)), 1, 0, 'C', 0);
                            $fpdf->Cell(51, 8, utf8_decode(isset($totalData->montoTotal) && $totalData->moneda == 'USD' ? (strlen(number_format($totalData->montoTotal, 2)) > 20 ? substr(number_format($totalData->montoTotal, 2), 0, 20) . '...' : number_format($totalData->montoTotal, 2)) : ''), 1, 0, 'C', 0);
                            $fpdf->Cell(51, 8, utf8_decode(isset($totalData->montoTotal) && $totalData->moneda == 'EUR' ? (strlen(number_format($totalData->montoTotal, 2)) > 20 ? substr(number_format($totalData->montoTotal, 2), 0, 20) . '...' : number_format($totalData->montoTotal, 2)) : ''), 1, 0, 'C', 0);
                            $fpdf->Ln();

                            $cantidadTotal += count($totalData->cantidadTransferencias);
                            if ($totalData->moneda == 'USD') $cantidadTotalUSD += $totalData->montoTotal;
                            if ($totalData->moneda == 'EUR') $cantidadTotalEUR += $totalData->montoTotal;

                        }

                        $fpdf->Cell(115, 8, utf8_decode('TOTAL'), 1, 0, 'C', 1);
                        $fpdf->Cell(56, 8, utf8_decode($cantidadTotal), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode($cantidadTotalUSD ? (strlen(number_format($cantidadTotalUSD, 2)) > 20 ? substr(number_format($cantidadTotalUSD, 2), 0, 20) . '...' : number_format($cantidadTotalUSD, 2)) : ''), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode($cantidadTotalEUR ? (strlen(number_format($cantidadTotalEUR, 2)) > 20 ? substr(number_format($cantidadTotalEUR, 2), 0, 20) . '...' : number_format($cantidadTotalEUR, 2)) : ''), 1, 0, 'C', 1);
                        $fpdf->Ln();

                    }
                } else {
                    if ($bancos) {
                        foreach ($bancos as $bank) {

                            $monedaTipo = [];

                            foreach ($transactions[$bank] as $tran) {

                                if (!isset($monedaTipo[$tran->tran_moneda])) {
                                    $monedaTipo[$tran->tran_moneda] = [$tran];
                                } else {
                                    array_push($monedaTipo[$tran->tran_moneda], $tran);

                                }
                            }
                            foreach ($monedaTipo as $tranMoneda) {

                                $fpdf->SetFont($font, 'B', 15);
                                $fpdf->SetFillColor(8, 54, 103);
                                $fpdf->SetTextColor(255, 255, 255);
                                $fpdf->Cell(258, 10, utf8_decode($bank), 'LTB', 0, 'L', 1);

                                $montoTotal = 0;

//                            $fpdf->SetFont($font, '', 10);

                                $fpdf->Cell('15', 10, utf8_decode(isset($tranMoneda[0]->tran_moneda) ? $tranMoneda[0]->tran_moneda : ''), 'TBR', 0, 'C', 1);
                                $fpdf->Ln();

                                $fpdf->SetFont($font, 'B', 10);
                                $fpdf->SetFillColor(224, 224, 224);
                                $fpdf->SetTextColor(0, 0, 0);

                                $fpdf->Cell(30, 8, utf8_decode('Referencia'), 1, 0, 'C', 1);
                                $fpdf->Cell(30, 8, utf8_decode('Fecha'), 1, 0, 'C', 1);
                                $fpdf->Cell(55, 8, utf8_decode('Cliente'), 1, 0, 'C', 1);
                                $fpdf->Cell(55, 8, utf8_decode('Beneficiario'), 1, 0, 'C', 1);
                                $fpdf->Cell(30, 8, utf8_decode('Cantidad'), 1, 0, 'C', 1);
                                $fpdf->Cell(20, 8, utf8_decode('Moneda'), 1, 0, 'C', 1);
                                $fpdf->Cell(53, 8, utf8_decode('Banco Beneficiario'), 1, 0, 'C', 1);
                                $fpdf->Ln();

                                $fpdf->SetTextColor(0, 0, 0);

                                foreach ($tranMoneda as $tran) {
                                    $fpdf->SetFont($font, '', 8);

                                    $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_cod) ? (strlen($tran->tran_cod) > 25 ? ('CBPSD' . substr($tran->tran_cod, 0, 25) . '...') : 'CBPSD' . $tran->tran_cod) : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_fch_valor) ? $tran->tran_fch_valor : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(55, 8, utf8_decode(isset($tran->per_sncorto) ? (strlen($tran->per_sncorto) > 26 ? substr($tran->per_sncorto, 0, 26) . '...' : $tran->per_sncorto) : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(55, 8, utf8_decode(isset($tran->tran_benef_nomb) ? (strlen($tran->tran_benef_nomb) > 26 ? substr($tran->tran_benef_nomb, 0, 26) . '...' : $tran->tran_benef_nomb) : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_monto) ? (strlen(number_format($tran->tran_monto, 2)) > 20 ? substr(number_format($tran->tran_monto, 2), 0, 20) . '...' : number_format($tran->tran_monto, 2)) : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(20, 8, utf8_decode(isset($tran->tran_moneda) ? $tran->tran_moneda : ''), 1, 0, 'C', 0);
                                    $fpdf->Cell(53, 8, utf8_decode(isset($tran->tran_bco1_nomb) ? (strlen($tran->tran_bco1_nomb) > 25 ? substr($tran->tran_bco1_nomb, 0, 25) . '...' : $tran->tran_bco1_nomb) : ''), 1, 0, 'C', 0);
                                    $fpdf->Ln();
                                    $montoTotal += ($tran->tran_monto);
                                }
                                $fpdf->Cell(115, 8, '', 0, 0, 'C', 0);
                                $fpdf->Cell(55, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                                $fpdf->Cell(30, 8, utf8_decode(number_format($montoTotal, 2)), 1, 0, 'C', 0);
                                $fpdf->Ln();
                                $fpdf->Cell(115, 8, '', 0, 0, 'C', 0);
                                $fpdf->Cell(55, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                                $fpdf->Cell(30, 8, utf8_decode(count($tranMoneda)), 1, 0, 'C', 0);
                                $fpdf->Ln(20);

                                $bankResume = (object)array(
                                    'banco' => $bank,
                                    'cantidadTransferencias' => $tranMoneda,
                                    'montoTotal' => $montoTotal,
                                    'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                                );
                                array_push($dataTotalizacion, $bankResume);

                            }

                        }
                    }
                    if ($otherTransactions) {

                        $monedaTipo = [];

                        foreach ($otherTransactions as $tran) {
                            if (!isset($monedaTipo[$tran->tran_moneda]))
                                $monedaTipo[$tran->tran_moneda] = [$tran];
                            else {
                                array_push($monedaTipo[$tran->tran_moneda], $tran);
                            }
                        }
                        foreach ($monedaTipo as $tranMoneda) {

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);
                            $fpdf->Cell(258, 10, 'TRANSACCIONES SIN BANCO CORRESPONSAL', 'LTB', 0, 'L', 1);

                            $montoTotal = 0;

//                            $fpdf->SetFont($font, '', 10);

                            $fpdf->Cell('15', 10, utf8_decode(isset($tranMoneda[0]->tran_moneda) ? $tranMoneda[0]->tran_moneda : ''), 'TBR', 0, 'C', 1);
                            $fpdf->Ln();

                            $fpdf->SetFont($font, 'B', 10);
                            $fpdf->SetFillColor(224, 224, 224);
                            $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->Cell(30, 8, utf8_decode('Referencia'), 1, 0, 'C', 1);
                            $fpdf->Cell(30, 8, utf8_decode('Fecha'), 1, 0, 'C', 1);
                            $fpdf->Cell(55, 8, utf8_decode('Cliente'), 1, 0, 'C', 1);
                            $fpdf->Cell(55, 8, utf8_decode('Beneficiario'), 1, 0, 'C', 1);
                            $fpdf->Cell(30, 8, utf8_decode('Cantidad'), 1, 0, 'C', 1);
                            $fpdf->Cell(20, 8, utf8_decode('Moneda'), 1, 0, 'C', 1);
                            $fpdf->Cell(53, 8, utf8_decode('Banco Beneficiario'), 1, 0, 'C', 1);
                            $fpdf->Ln();

                            $fpdf->SetTextColor(0, 0, 0);

                            foreach ($tranMoneda as $tran) {
                                $fpdf->SetFont($font, '', 8);

                                $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_cod) ? (strlen($tran->tran_cod) > 25 ? ('CBPSD' . substr($tran->tran_cod, 0, 25) . '...') : 'CBPSD' . $tran->tran_cod) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_fch_valor) ? $tran->tran_fch_valor : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(55, 8, utf8_decode(isset($tran->per_sncorto) ? (strlen($tran->per_sncorto) > 26 ? substr($tran->per_sncorto, 0, 26) . '...' : $tran->per_sncorto) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(55, 8, utf8_decode(isset($tran->tran_benef_nomb) ? (strlen($tran->tran_benef_nomb) > 26 ? substr($tran->tran_benef_nomb, 0, 26) . '...' : $tran->tran_benef_nomb) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(30, 8, utf8_decode(isset($tran->tran_monto) ? (strlen(number_format($tran->tran_monto, 2)) > 20 ? substr(number_format($tran->tran_monto, 2), 0, 20) . '...' : number_format($tran->tran_monto, 2)) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(20, 8, utf8_decode(isset($tran->tran_moneda) ? $tran->tran_moneda : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(53, 8, utf8_decode(isset($tran->tran_bco1_nomb) ? (strlen($tran->tran_bco1_nomb) > 25 ? substr($tran->tran_bco1_nomb, 0, 25) . '...' : $tran->tran_bco1_nomb) : ''), 1, 0, 'C', 0);
                                $fpdf->Ln();
                                $montoTotal += ($tran->tran_monto);
                            }
                            $fpdf->Cell(115, 8, '', 0, 0, 'C', 0);
                            $fpdf->Cell(55, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                            $fpdf->Cell(30, 8, utf8_decode(number_format($montoTotal, 2)), 1, 0, 'C', 0);
                            $fpdf->Ln();
                            $fpdf->Cell(115, 8, '', 0, 0, 'C', 0);
                            $fpdf->Cell(55, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                            $fpdf->Cell(30, 8, utf8_decode(count($tranMoneda)), 1, 0, 'C', 0);
                            $fpdf->Ln(20);

                            $bankResume = (object)array(
                                'banco' => 'SIN BANCO CORRESPONSAL',
                                'cantidadTransferencias' => $tranMoneda,
                                'montoTotal' => $montoTotal,
                                'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                            );
                            array_push($dataTotalizacion, $bankResume);

                        }
                    }

                    // Totalizacion
                    if (count($dataTotalizacion) > 0) {
                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);
                        $fpdf->Cell(273, 10, 'CONSOLIDADO DE TRANSFERENCIAS', 'LTB', 0, 'L', 1);
                        $fpdf->Ln();

                        $fpdf->SetFont($font, 'B', 10);
                        $fpdf->SetFillColor(224, 224, 224);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->Cell(115, 8, utf8_decode('Banco Corresponsal'), 1, 0, 'C', 1);
                        $fpdf->Cell(56, 8, utf8_decode('Cantidad de Pagos'), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode('Monto en USD'), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode('Monto en EUR'), 1, 0, 'C', 1);
                        $fpdf->Ln();

                        $fpdf->SetTextColor(0, 0, 0);

                        $cantidadTotal = 0;
                        $cantidadTotalUSD = 0;
                        $cantidadTotalEUR = 0;

                        foreach ($dataTotalizacion as $totalData) {
                            $fpdf->SetFont($font, '', 8);

                            $fpdf->Cell(115, 8, utf8_decode(isset($totalData->banco) ? (strlen($totalData->banco) > 50 ? substr($totalData->banco, 0, 50) . '...' : $totalData->banco) : ''), 1, 0, 'C', 0);
                            $fpdf->Cell(56, 8, utf8_decode(count($totalData->cantidadTransferencias)), 1, 0, 'C', 0);
                            $fpdf->Cell(51, 8, utf8_decode(isset($totalData->montoTotal) && $totalData->moneda == 'USD' ? (strlen(number_format($totalData->montoTotal, 2)) > 20 ? substr(number_format($totalData->montoTotal, 2), 0, 20) . '...' : number_format($totalData->montoTotal, 2)) : ''), 1, 0, 'C', 0);
                            $fpdf->Cell(51, 8, utf8_decode(isset($totalData->montoTotal) && $totalData->moneda == 'EUR' ? (strlen(number_format($totalData->montoTotal, 2)) > 20 ? substr(number_format($totalData->montoTotal, 2), 0, 20) . '...' : number_format($totalData->montoTotal, 2)) : ''), 1, 0, 'C', 0);
                            $fpdf->Ln();

                            $cantidadTotal += count($totalData->cantidadTransferencias);
                            if ($totalData->moneda == 'USD') $cantidadTotalUSD += $totalData->montoTotal;
                            if ($totalData->moneda == 'EUR') $cantidadTotalEUR += $totalData->montoTotal;

                        }


                        $fpdf->Cell(115, 8, utf8_decode('TOTAL'), 1, 0, 'C', 1);
                        $fpdf->Cell(56, 8, utf8_decode($cantidadTotal), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode($cantidadTotalUSD ? (strlen(number_format($cantidadTotalUSD, 2)) > 20 ? substr(number_format($cantidadTotalUSD, 2), 0, 20) . '...' : number_format($cantidadTotalUSD, 2)) : ''), 1, 0, 'C', 1);
                        $fpdf->Cell(51, 8, utf8_decode($cantidadTotalEUR ? (strlen(number_format($cantidadTotalEUR, 2)) > 20 ? substr(number_format($cantidadTotalEUR, 2), 0, 20) . '...' : number_format($cantidadTotalEUR, 2)) : ''), 1, 0, 'C', 1);
                        $fpdf->Ln();

                    }

                    if (count($otherTransactions) == 0 && count($bancos) == 0) {
                        $fpdf->SetFont($font, '', 20);
                        $fpdf->Ln('6');
                        $fpdf->Cell(0, 10, utf8_decode("No existen transferencias para los datos de búsqueda ingresados"), 0, 0, "C");
                    }
                }

                $fpdf->Output('I', "Reporte de Transferencias.pdf", true);

            } else {
                $dataTotalizacion = [];

                if ($status == 'CT') {
                    if ($bancos) {
                        //Si hay bancos se recorren todos y se separan por el tipo de moneda
                        $i = 0;
                        $solicitudes = [];
                        $dataTotalizacion = [];

                        foreach ($bancos as $bank) {

                            $monedaTipo = [];

                            foreach ($transactions[$bank] as $tran) {
                                if (!isset($monedaTipo[$tran->tran_moneda]))
                                    $monedaTipo[$tran->tran_moneda] = [$tran];
                                else {
                                    array_push($monedaTipo[$tran->tran_moneda], $tran);
                                }
                            }
                            $montoTotal = 0;

                            foreach ($monedaTipo as $tranMoneda) {

                                foreach ($tranMoneda as $tran) {
                                    $montoTotal += ($tran->tran_monto);
                                }

                                $bankResume = (object)array(
                                    'banco' => $tran->corresponsal,
                                    'cantidadTransferencias' => $tranMoneda,
                                    'montoTotal' => $montoTotal,
                                    'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                                );
                                array_push($dataTotalizacion, $bankResume);
                                $montoTotal = 0;

                            }
                        }

                        set_excel('Reporte De Consolidado De Transferencias.xls');
                        array_as_table($solicitudes);
                    }
                    if ($otherTransactions) {
                        //Si hay transacciones se recorren todas y se separan por el tipo de moneda
                        $i = 0;
                        $solicitudes = [];

                        $monedaTipo = [];

                        foreach ($otherTransactions as $tran) {
                            if (!isset($monedaTipo[$tran->tran_moneda]))
                                $monedaTipo[$tran->tran_moneda] = [$tran];
                            else {
                                array_push($monedaTipo[$tran->tran_moneda], $tran);
                            }
                        }
                        $montoTotal = 0;

                        foreach ($monedaTipo as $tranMoneda) {

                            foreach ($tranMoneda as $tran) {
                                $montoTotal += ($tran->tran_monto);
                            }

                            $bankResume = (object)array(
                                'banco' => 'SIN BANCO CORRESPONSAL',
                                'cantidadTransferencias' => $tranMoneda,
                                'montoTotal' => $montoTotal,
                                'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                            );

                            array_push($dataTotalizacion, $bankResume);
                            $montoTotal = 0;

                        }

                        set_excel('Reporte De Consolidado De Transferencias.xls');
                        array_as_table($solicitudes);

                        $resumenTotal = [];
                        $transactionsCount = 0;
                        $totalUSD = 0;
                        $totalEUR = 0;
                        $count = 0;

                        foreach ($dataTotalizacion as $data) {
                            $cantidadTrans = $data->cantidadTransferencias;
                            $resumenTotal[$count]['Banco Corresponsal'] = $data->banco;
                            $resumenTotal[$count]['Cantidad'] = count($cantidadTrans);
                            $resumenTotal[$count]['Total USD'] = $data->moneda == 'USD' ? number_format($data->montoTotal, 2) : '';
                            $resumenTotal[$count]['Total EUR'] = $data->moneda == 'EUR' ? number_format($data->montoTotal, 2) : '';
                            $count++;
                            $transactionsCount += count($cantidadTrans);
                            if ($data->moneda == 'USD') $totalUSD += $data->montoTotal;
                            if ($data->moneda == 'EUR') $totalEUR += $data->montoTotal;

                        }
                        $count++;
                        $resumenTotal[$count]['Banco Corresponsal'] = 'Monto Total';
                        $resumenTotal[$count]['Cantidad'] = $transactionsCount;
                        $resumenTotal[$count]['Total USD'] = number_format($totalUSD, 2);
                        $resumenTotal[$count]['Total EUR'] = number_format($totalEUR, 2);
                        $count++;

                        set_excel('Reporte De Consolidado De Transferencias.xls');
                        array_as_table($resumenTotal);

                    } else {
                        set_excel('Reporte de Transferencias.xls');
                        return 'No hay transferencias pendientes por autorizar en el rango de fecha seleccionado.';
                    }
                    if (count($otherTransactions) == 0 && count($bancos) == 0) {
                        set_excel('Reporte de Transferencias.xls');
                        return 'No hay transferencias pendientes por autorizar en el rango de fecha seleccionado.';
                    }

                } else {
                    if ($bancos) {
                        //Si hay bancos se recorren todos y se separan por el tipo de moneda
                        $i = 0;
                        $solicitudes = [];
                        $dataTotalizacion = [];

                        foreach ($bancos as $bank) {

                            $monedaTipo = [];

                            foreach ($transactions[$bank] as $tran) {
                                if (!isset($monedaTipo[$tran->tran_moneda]))
                                    $monedaTipo[$tran->tran_moneda] = [$tran];
                                else {
                                    array_push($monedaTipo[$tran->tran_moneda], $tran);
                                }
                            }
                            $montoTotal = 0;

                            foreach ($monedaTipo as $tranMoneda) {

                                foreach ($tranMoneda as $tran) {
                                    $solicitudes[$i]['Referencia'] = $tran->tran_cod;
                                    $solicitudes[$i]['Fecha'] = $tran->tran_fch_valor;
                                    $solicitudes[$i]['Cliente'] = $tran->per_sncorto;
                                    $solicitudes[$i]['Beneficiario'] = $tran->tran_benef_nomb;
                                    $solicitudes[$i]['Cantidad'] = number_format($tran->tran_monto, 2);
                                    $solicitudes[$i]['Moneda'] = $tran->tran_moneda;
                                    $solicitudes[$i]['Banco Beneficiario'] = $tran->tran_bco1_nomb;
                                    $solicitudes[$i]['Corresponsal'] = $tran->corresponsal;

                                    $montoTotal += ($tran->tran_monto);
                                    $i++;
                                }

                                $solicitudes[$i]['Referencia'] = '';
                                $solicitudes[$i]['Fecha'] = '';
                                $solicitudes[$i]['Cliente'] = '';
                                $solicitudes[$i]['Beneficiario'] = 'Monto total:';
                                $solicitudes[$i]['Cantidad'] = number_format($montoTotal, 2);

                                $i++;

                                $solicitudes[$i]['Referencia'] = '';
                                $solicitudes[$i]['Fecha'] = '';
                                $solicitudes[$i]['Cliente'] = '';
                                $solicitudes[$i]['Beneficiario'] = 'Cantidad de registros';
                                $solicitudes[$i]['Cantidad'] = count($tranMoneda);

                                $i++;
                                $solicitudes[$i]['Referencia'] = '';
                                $i++;

                                $bankResume = (object)array(
                                    'banco' => $tran->corresponsal,
                                    'cantidadTransferencias' => $tranMoneda,
                                    'montoTotal' => $montoTotal,
                                    'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                                );
                                array_push($dataTotalizacion, $bankResume);
                                $montoTotal = 0;

                            }

                        }

                        set_excel('Reporte de Transferencias.xls');
                        array_as_table($solicitudes);
                    }
                    if ($otherTransactions) {
                        //Si hay transacciones se recorren todas y se separan por el tipo de moneda
                        $i = 0;
                        $solicitudes = [];

                        $monedaTipo = [];

                        foreach ($otherTransactions as $tran) {
                            if (!isset($monedaTipo[$tran->tran_moneda]))
                                $monedaTipo[$tran->tran_moneda] = [$tran];
                            else {
                                array_push($monedaTipo[$tran->tran_moneda], $tran);
                            }
                        }
                        $montoTotal = 0;

                        foreach ($monedaTipo as $tranMoneda) {

                            foreach ($tranMoneda as $tran) {
                                $solicitudes[$i]['Referencia'] = $tran->tran_cod;
                                $solicitudes[$i]['Fecha'] = $tran->tran_fch_valor;
                                $solicitudes[$i]['Cliente'] = $tran->per_sncorto;
                                $solicitudes[$i]['Beneficiario'] = $tran->tran_benef_nomb;
                                $solicitudes[$i]['Cantidad'] = number_format($tran->tran_monto, 2);
                                $solicitudes[$i]['Moneda'] = $tran->tran_moneda;
                                $solicitudes[$i]['Banco Beneficiario'] = $tran->tran_bco1_nomb;
                                $solicitudes[$i]['Corresponsal'] = $tran->corresponsal;

                                $montoTotal += ($tran->tran_monto);
                                $i++;
                            }

                            $solicitudes[$i]['Referencia'] = '';
                            $solicitudes[$i]['Fecha'] = '';
                            $solicitudes[$i]['Cliente'] = '';
                            $solicitudes[$i]['Beneficiario'] = 'Monto total:';
                            $solicitudes[$i]['Cantidad'] = number_format($montoTotal, 2);

                            $i++;

                            $solicitudes[$i]['Referencia'] = '';
                            $solicitudes[$i]['Fecha'] = '';
                            $solicitudes[$i]['Cliente'] = '';
                            $solicitudes[$i]['Beneficiario'] = 'Cantidad de registros';
                            $solicitudes[$i]['Cantidad'] = count($tranMoneda);

                            $i++;
                            $solicitudes[$i]['Referencia'] = '';
                            $i++;

                            $bankResume = (object)array(
                                'banco' => 'SIN BANCO CORRESPONSAL',
                                'cantidadTransferencias' => $tranMoneda,
                                'montoTotal' => $montoTotal,
                                'moneda' => $tranMoneda[0]->tran_moneda ?? ''
                            );

                            array_push($dataTotalizacion, $bankResume);
                            $montoTotal = 0;

                        }

                        set_excel('Reporte de Transferencias.xls');
                        array_as_table($solicitudes);

                        $resumenTotal = [];
                        $transactionsCount = 0;
                        $totalUSD = 0;
                        $totalEUR = 0;
                        $count = 0;

                        foreach ($dataTotalizacion as $data) {
                            $cantidadTrans = $data->cantidadTransferencias;
                            $resumenTotal[$count]['Banco Corresponsal'] = $data->banco;
                            $resumenTotal[$count]['Cantidad'] = count($cantidadTrans);
                            $resumenTotal[$count]['Total USD'] = $data->moneda == 'USD' ? number_format($data->montoTotal, 2) : '';
                            $resumenTotal[$count]['Total EUR'] = $data->moneda == 'EUR' ? number_format($data->montoTotal, 2) : '';
                            $count++;
                            $transactionsCount += count($cantidadTrans);
                            if ($data->moneda == 'USD') $totalUSD += $data->montoTotal;
                            if ($data->moneda == 'EUR') $totalEUR += $data->montoTotal;

                        }
                        $count++;
                        $resumenTotal[$count]['Banco Corresponsal'] = 'Monto Total';
                        $resumenTotal[$count]['Cantidad'] = $transactionsCount;
                        $resumenTotal[$count]['Total USD'] = number_format($totalUSD, 2);
                        $resumenTotal[$count]['Total EUR'] = number_format($totalEUR, 2);
                        $count++;


                        set_excel('Reporte de Transferencias.xls');
                        array_as_table($resumenTotal);

                    } else {
                        set_excel('Reporte de Transferencias.xls');
                        return 'No hay transferencias pendientes por autorizar en el rango de fecha seleccionado.';
                    }
                    if (count($otherTransactions) == 0 && count($bancos) == 0) {
                        set_excel('Reporte de Transferencias.xls');
                        return 'No hay transferencias pendientes por autorizar en el rango de fecha seleccionado.';
                    }
                }

            }

        } catch (\Exception $e) {
            if ($e->getCode() == '1001')
                $error = $e->getMessage();
            else
                $error = 'Error en el generado del archivo';
            return '<h2>' . $error . '</h2>';
        }
    }


    public function totalizationStatusSelector()
    {

        $status = [
            "Registrada" => "0",
            "En revision" => "K",
            "Pendiente por enviar" => "Q",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
            "Consolidado de transferencia" => "CT",
        ];

        $data = [
            'PDF' => 'PDF',
            'EXCEL' => 'EXCEL'
        ];

        return view('mods.transferencias.reporteTransferencias', compact('status', 'data'));
    }

    public static function bancamiga_api_request()
    {
        try {

            $items = tbl_sol_transf::where('notificado_2', 0)
                ->where('created_at', '>', '2023-04-27 12:00:00')
                ->where('tran_tipo_transf', 'I')
                ->where('tran_status', 'A')
                ->get();


            foreach ($items as $item) {

                if (substr($item->tran_benef_cta, 0, 4) == '0172' && $item->tran_tipo_transf == 'I' && $item->notificado_2 == 0) {

                    try {

                        $dataTransfer = [
                            "cuenta" => $item->tran_benef_cta,
                            "monto" => $item->tran_monto,
                            "banco_ordenante" => "COMPASSBANK",
                            "ordenante_nombre" => $item->tran_benef_nomb,
                            "bco_ordenante_direccion" => "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA",
                            "referencia_corresp" => $item->tran_cod
                        ];


                        if (env('APP_ENV') == 'local') {
                            $url = 'https://apidesa.bancamiga.com/api/v2/fondos/transfer/compass';
                        } else {
                            $url = 'https://apiprod.bancamiga.com/api/v2/fondos/transfer/compass';
                        }

                        $curl = curl_init();
                        curl_setopt_array($curl, array(
                            CURLOPT_URL => $url,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_ENCODING => '',
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 0,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_SSL_VERIFYPEER => false,
                            CURLOPT_SSL_VERIFYHOST => false,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => 'POST',
                            CURLOPT_POSTFIELDS => json_encode($dataTransfer),
                            CURLOPT_HTTPHEADER => array(
                                'apikey: ' . env('APIKEY_COMPASS_BANCAMIGA'),
                                'Content-Type: application/json'
                            ),
                        ));
                        $response = curl_exec($curl);
                        $data = $response;

                        curl_close($curl);

                        if ($data->ok == true) {
                            $item = tbl_sol_transf::find($item->tran_cod);
                            $item->notificado_2 = 1;
                            $item->save();
                        } else {
                            throw new \Exception((string)$response);
                        }


                    } catch (\Exception $e) {

                        aud_transf::create([
                            'user_id' => 1,
                            'user_name' => 'cron',
                            'transferencia_id' => $item->tran_cod,
                            'estatus' => "ERR",
                            'description' => $e->getMessage(),
                        ]);

                        $logs = new exception_logs();
                        $logs->user_id = 1;
                        $logs->user_name = 'cron';
                        $logs->mensaje = $e->getMessage();
                        $logs->linea = $e->getLine();
                        $logs->archivo = $e->getFile();
                        $logs->save();

                    }


                }

            }

        } catch (\Exception $e) {
            $logs = new exception_logs();
            $logs->user_id = 1;
            $logs->user_name = 'cron';
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
        }
    }

    public function reporte_historico_view()
    {
        try {
            $data = [
                '0' => 'PDF',
                '1' => 'XLS'
            ];
            return view('mods.transferencias.reporteHistorico', compact('data'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }

    }

    public function reporte_historico(fpdf $fpdf, Request $request)
    {
        try {

            try {
                $desde = Carbon::createFromFormat('d-m-Y', $request->d);
                $desde->setTime(00, 00, 00);
            } catch (\Exception $e) {
                $desde = Carbon::now();
            }

            try {
                $hasta = Carbon::createFromFormat('d-m-Y', $request->h);
                $hasta->setTime(23, 59, 59);
            } catch (\Exception $e) {
                $hasta = Carbon::now();
            }

            $repo = aud_transf::where('user_name', '!=', 'cron')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $tipo = $request->type ?? 'PDF';

            if ($tipo == 'PDF') {

                $font = 'Arial';
                $h = 6;
                $h1 = 6;
                $font_sm = 8;
                $font_bg = 14;

                $fpdf->AddPage('l');
                $fpdf->SetAutoPageBreak(false);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                $fpdf->SetFont($font, '', 7);
                $fpdf->setY(50);
                $fpdf->SetFont($font, 'B', 15);
                $fpdf->Cell(0, $h, strtoupper(utf8_decode("Reporte de historico de transacciones")), 0, 0, "C");
                $fpdf->setY(60);

                $fpdf->ln();
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(40, $h, strtoupper(utf8_decode("Fecha")), 1, 0, "C", 1);
                $fpdf->Cell(30, $h, strtoupper(utf8_decode("Referencia")), 1, 0, "C", 1);
                $fpdf->Cell(70, $h, strtoupper(utf8_decode("Usuario")), 1, 0, "C", 1);
                $fpdf->Cell(40, $h, strtoupper(utf8_decode("Estatus")), 1, 0, "C", 1);
                $fpdf->Cell(0, $h, strtoupper(utf8_decode("Observacion")), 1, 0, "C", 1);
                $fpdf->ln();

                $fpdf->SetTextColor(0, 0, 0);
                foreach ($repo as $r) {
                    $fpdf->SetFont($font, '', 7);
                    $fpdf->Cell(40, $h, Carbon::createFromFormat('Y-m-d H:i:s', $r->created_at)->format('Y/m/d'), 1, 0, "C");
                    $fpdf->Cell(30, $h, strtoupper(utf8_decode("$r->transferencia_id")), 1, 0, "C");
                    $fpdf->Cell(70, $h, strtoupper(substr(utf8_decode($r->user_name), 0, 68)), 1, 0, "C");
                    switch ($r->estatus) {
                        case'0':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Registrado")), 1, 0, "C");
                            break;
                        case'1':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Confirmado")), 1, 0, "C");
                            break;
                        case'C':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Compliance")), 1, 0, "C");
                            break;
                        case'A':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Ejecutaddo")), 1, 0, "C");
                            break;
                        case'X':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Rechazado")), 1, 0, "C");
                            break;
                        case'6':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("En Proceso")), 1, 0, "C");
                            break;
                        case'K':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("En Revision")), 1, 0, "C");
                            break;
                        case'Q':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Pendiente por enviar")), 1, 0, "C");
                            break;
                        case'8':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Pendiente por Aprobacion")), 1, 0, "C");
                            break;
                        case'5':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Pendiente por Autorizar")), 1, 0, "C");
                            break;
                        case'4':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Pendiente por Ejecutar")), 1, 0, "C");
                            break;
                        case'T':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Autorizado")), 1, 0, "C");
                            break;
                        case'L':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Lista para Enviar")), 1, 0, "C");
                            break;
                        case'S':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Pendiente por Soporte")), 1, 0, "C");
                            break;
                        case'O':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Debito en Proceso")), 1, 0, "C");
                            break;
                        case'P':
                            $fpdf->Cell(40, $h, strtoupper(utf8_decode("Debitado core")), 1, 0, "C");
                            break;
                        default:
                            $fpdf->Cell(40, $h, '', 1, 0, "C");
                            break;
                    }
                    $fpdf->Cell(0, $h, strtoupper(substr(utf8_decode($r->description), 0, 60)), 1, 0, "C");

                    $fpdf->ln();

                    if ($fpdf->GetY() >= 180) {
                        $fpdf->AddPage('l');
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);

                        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                        $fpdf->SetFont($font, '', 7);
                        $fpdf->setY(50);
                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->Cell(0, $h, strtoupper(utf8_decode("Reporte de historico de transacciones")), 0, 0, "C");
                        $fpdf->setY(60);

                        $fpdf->ln();
                        $fpdf->SetTextColor(255, 255, 255);
                        $fpdf->SetFont($font, 'B', 10);
                        $fpdf->Cell(40, $h, strtoupper(utf8_decode("Fecha")), 1, 0, "C", 1);
                        $fpdf->Cell(30, $h, strtoupper(utf8_decode("Referencia")), 1, 0, "C", 1);
                        $fpdf->Cell(70, $h, strtoupper(utf8_decode("Usuario")), 1, 0, "C", 1);
                        $fpdf->Cell(40, $h, strtoupper(utf8_decode("Estatus")), 1, 0, "C", 1);
                        $fpdf->Cell(0, $h, strtoupper(utf8_decode("Observacion")), 1, 0, "C", 1);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->ln();

                    }
                }


                $fpdf->SetY(263);

                $fpdf->SetFont($font, '', 7);


                $fpdf->Output('I', "Transfer request", true);

            } else {
                $today = Carbon::now();
                $i = 0;
                $item = [];

                $data = [];
                $i = 0;

                $tmp = "";
                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
                $tmp .= sprintf("<th>%s</th>", $today);
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>RESUMEN DE HISTORICO DE TRANSACCIONES USD PERIODO: </th>");
                $tmp .= sprintf("<th>%s</th>", $desde);
                $tmp .= sprintf("<th>%s</th>", $hasta);
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("</tr>");


                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Fecha</th>");
                $tmp .= sprintf("<th>Referencia</th>");
                $tmp .= sprintf("<th>Usuario </th>");
                $tmp .= sprintf("<th>Estatus </th>");
                $tmp .= sprintf("<th>Observaciones </th>");
                $tmp .= sprintf("</tr>");

                foreach ($repo as $r) {

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td>%s</td>", $r->created_at);
                    $tmp .= sprintf('<td  style="mso-number-format:\'0\';">%s</td>', $r->transferencia_id);
                    $tmp .= sprintf("<td>%s</td>", $r->user_name);

                    switch ($r->estatus) {
                        case'0':
                            $tmp .= sprintf("<td> Registrado</td>");
                            break;
                        case'1':
                            $tmp .= sprintf("<td> Confirmado</td>");
                            break;
                        case'C':
                            $tmp .= sprintf("<td> Compliance</td>");
                            break;
                        case'A':
                            $tmp .= sprintf("<td> Ejecutado</td>");
                            break;
                        case'X':
                            $tmp .= sprintf("<td> Rechazado</td>");
                            break;
                        case'6':
                            $tmp .= sprintf("<td> En Proceso</td>");
                            break;
                        case'K':
                            $tmp .= sprintf("<td> En Revision</td>");
                            break;
                        case'Q':
                            $tmp .= sprintf("<td> Pendiente por enviar</td>");
                            break;
                        case'8':
                            $tmp .= sprintf("<td> Pendiente por Aprobacion</td>");
                            break;
                        case'5':
                            $tmp .= sprintf("<td> Pendiente por Autorizar</td>");
                            break;
                        case'4':
                            $tmp .= sprintf("<td> Pendiente por Ejecutar</td>");
                            break;
                        case'T':
                            $tmp .= sprintf("<td> Autorizado</td>");
                            break;
                        case'L':
                            $tmp .= sprintf("<td> Lista para Enviar</td>");
                            break;
                        case'S':
                            $tmp .= sprintf("<td> Pendiente por Soporte</td>");
                            break;
                    }
                    $tmp .= sprintf("<td>%s</td>", $r->description);
                    $tmp .= sprintf("</tr>");


                }


                header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                header("Content-Disposition: attachment; filename=" . __('Reporte_de_Historico_de_transferencias') . ".xls");  //File name extension was wrong
                header("Expires: 0");
                header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                header("Cache-Control: private", false);
                echo <<<EOF
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<!--[if gte mso 9]><xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>Hoja1</x:Name>
    <x:WorksheetOptions>
     <x:Print>
      <x:ValidPrinterInfo/>
     </x:Print>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml><![endif]-->
<style>
table { border-collapse:collapse; }
th, td { border:0.1px solid black; }
/*th { background-color: #244d9a; color: white; }*/
td { mso-number-format:"\@"; } /* Trata todo como texto */
</style>
</head>
<body>
<table>
EOF;
                echo "<table border='1'>$tmp</table>";
                echo "</body></html>";


            }

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }
    }


    private function convertirNumeroEnLetras($numero)
    {
        $unidades = array(
            '',
            'uno',
            'dos',
            'tres',
            'cuatro',
            'cinco',
            'seis',
            'siete',
            'ocho',
            'nueve',
            'diez',
            'once',
            'doce',
            'trece',
            'catorce',
            'quince',
            'dieciséis',
            'diecisiete',
            'dieciocho',
            'diecinueve'
        );

        $decenas = array(
            '',
            '',
            'veinte',
            'treinta',
            'cuarenta',
            'cincuenta',
            'sesenta',
            'setenta',
            'ochenta',
            'noventa'
        );

        $centenas = array(
            '',
            'ciento',
            'doscientos',
            'trescientos',
            'cuatrocientos',
            'quinientos',
            'seiscientos',
            'setecientos',
            'ochocientos',
            'novecientos'
        );

        $decimales = array(
            '',
            'un',
            'dos',
            'tres',
            'cuatro',
            'cinco',
            'seis',
            'siete',
            'ocho',
            'nueve'
        );

        if ($numero == 0) {
            return 'cero';
        }

        if ($numero < 0) {
            return 'menos ' . $this->convertirNumeroEnLetras(abs($numero));
        }

        $letras = '';

        if (floor($numero / 1000000000000) > 0) {
            $billon = floor($numero / 1000000000000);
            $letras .= $this->convertirNumeroEnLetras($billon) . ' billones ';
            $numero %= 1000000000000;
        }

        if (floor($numero / 1000000000) > 0) {
            $milMillones = floor($numero / 1000000000);
            $letras .= $this->convertirNumeroEnLetras($milMillones) . ' mil ';
            $numero %= 1000000000;
        }

        if (floor($numero / 1000000) > 0) {
            $millon = floor($numero / 1000000);
            $letras .= $this->convertirNumeroEnLetras($millon) . ' millones ';
            $numero %= 1000000;
        }

        if (floor($numero / 1000) > 0) {
            $mil = floor($numero / 1000);
            $letras .= $this->convertirNumeroEnLetras($mil) . ' mil ';
            $numero %= 1000;
        }

        if (floor($numero / 100) > 0) {
            $centena = floor($numero / 100);
            $letras .= $centenas[$centena] . ' ';
            $numero %= 100;
        }

        if ($numero > 0) {
            if ($numero < 20) {
                $letras .= $unidades[$numero];
            } else {
                $decena = floor($numero / 10);
                $unidad = $numero % 10;
                $letras .= $decenas[$decena];
                if ($unidad > 0) {
                    $letras .= ' y ' . $unidades[$unidad];
                }
            }
        }

        $letras = trim($letras);
        // Procesar decimales
        $entero = floor($numero);
        $decimalesTexto = '';
        if ($numero - $entero > 0) {
            $decimales = round(($numero - $entero) * 100);
            $decimalesTexto = ' con ' . $this->convertirNumeroEnLetras($decimales) . ' centavos';
        }

        return $letras . $decimalesTexto;
    }

    private function convertNumberToWords($number, $moneda)
    {

        $units = array(
            0 => 'zero',
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            7 => 'seven',
            8 => 'eight',
            9 => 'nine',
            10 => 'ten',
            11 => 'eleven',
            12 => 'twelve',
            13 => 'thirteen',
            14 => 'fourteen',
            15 => 'fifteen',
            16 => 'sixteen',
            17 => 'seventeen',
            18 => 'eighteen',
            19 => 'nineteen'
        );

        $tens = array(
            2 => 'twenty',
            3 => 'thirty',
            4 => 'forty',
            5 => 'fifty',
            6 => 'sixty',
            7 => 'seventy',
            8 => 'eighty',
            9 => 'ninety'
        );

        $powers = array(
            0 => '',
            1 => 'thousand',
            2 => 'million',
            3 => 'billion',
            4 => 'trillion',
            5 => 'quadrillion',
            6 => 'quintillion',
            7 => 'sextillion',
            8 => 'septillion',
            9 => 'octillion',
            10 => 'nonillion',
            11 => 'decillion',
            12 => 'undecillion',
            13 => 'duodecillion',
            14 => 'tredecillion',
            15 => 'quattuordecillion',
            16 => 'quindecillion',
            17 => 'sexdecillion',
            18 => 'septendecillion',
            19 => 'octodecillion',
            20 => 'novemdecillion',
            21 => 'vigintillion',
            22 => 'centillion'
        );

        if ($moneda == "USD") {
            $decimalSeparator = 'dollars and';
        } else {
            $decimalSeparator = 'euros and';
        }

        $other = $number;

        if ($number == 0) {
            return $units[0];
        }

        if ($number < 0) {
            return 'minus ' . $this->convertNumberToWords(abs($number));
        }

        $words = '';
        $power = 0;
        while ($number > 0) {
            $group = $number % 1000;
            $number = floor($number / 1000);

            $groupWords = '';

            if ($group > 0) {
                $hundreds = floor($group / 100);
                $tensAndUnits = $group % 100;

                if ($hundreds > 0) {
                    $groupWords .= $units[$hundreds] . ' hundred';
                    if ($tensAndUnits > 0) {
                        $groupWords .= ' and ';
                    }
                }

                if ($tensAndUnits > 0) {
                    if ($tensAndUnits < 20) {
                        $groupWords .= $units[$tensAndUnits];
                    } else {
                        $tensDigit = floor($tensAndUnits / 10);
                        $unitDigit = $tensAndUnits % 10;
                        $groupWords .= $tens[$tensDigit];
                        if ($unitDigit > 0) {
                            $groupWords .= '-' . $units[$unitDigit];
                        }
                    }
                }

                $groupWords .= ' ' . $powers[$power];
                if ($words != '') {
                    $groupWords .= ', ';
                }
            }

            $words = $groupWords . $words;
            $power++;

            if ($power == 3 && $number > 0) {
                $words = $groupWords . ', ' . $words;
                break;
            }
        }

        //Decimales
        $decimalPart = '';
        $decimal = round(($other - floor($other)) * 100);

        if ($decimal > 0) {
            $decimalPart = ' ' . $decimalSeparator . ' ';
            if ($decimal < 20) {
                $decimalPart .= $units[$decimal];
            } else {
                $decimalTens = floor($decimal / 10);
                $decimalUnits = $decimal % 10;
                $decimalPart .= $tens[$decimalTens];
                if ($decimalUnits > 0) {
                    $decimalPart .= '-' . $units[$decimalUnits];
                }
            }
        }

        return $words . $decimalPart;
    }

}
