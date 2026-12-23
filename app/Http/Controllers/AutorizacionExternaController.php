<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Mail\Tranfer_ejecutada;
use App\Mail\Tranfer_rechazada;
use App\Models\aud_transf;

use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_sol_transf;
use App\users_transfers_status;
use Codedge\Fpdf\Fpdf\Fpdf;
use Hamcrest\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use mysql_xdevapi\Exception;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;

class AutorizacionExternaController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Autorización De Transferencias Externas';
        $this->description = 'Modulo de Autorizacion de Solicitudes';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = true;
        $this->privileges['xls'] = true;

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
        $user = Auth::user();


        $status = [
            "Registrada" => "0",
            "Revisada" => "1",
            "Compliance" => "C",
            "Ejecutada" => "A",
            "Rechazada" => "X",
            "En proceso" => "6",
//            "Ejecutada" => "7",
            "Pendiente de aprobacion" => "8",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
            "Autorizado" => "T",
        ];


        $data = users_transfers_status::where('user_id', $user->id)->where('activo', true)->get();
        $data_status = [];
        foreach ($data as $datum) {
            foreach ($status as $label => $value)
                if ($value == $datum->status)
                    $data_status[$label] = $value;
        }


        return view('mods.AutorizacionExterna.index', compact('title', 'description', 'privileges', 'data_status'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.AutorizacionExterna.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('Autorizacion.store')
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

            $item = new Autorizacion();
            $item->tran_cod = $request->tran_cod;
            $item->tran_cod_cli = $request->tran_cod_cli;
            $item->tran_monto = $request->tran_monto;
            $item->tran_refer = $request->tran_refer;
            $item->tran_fch_reg = $request->tran_fch_reg;
            $item->tran_fch_sol = $request->tran_fch_sol;
            $item->tran_benef_nomb = $request->tran_benef_nomb;
            $item->tran_benef_cta = $request->tran_benef_cta;
            $item->tran_benef_dir = $request->tran_benef_dir;
            $item->tran_benef_dpago = $request->tran_benef_dpago;
            $item->tran_bco1_nomb = $request->tran_bco1_nomb;
            $item->tran_bco1_dir = $request->tran_bco1_dir;
            $item->tran_bco1_aba = $request->tran_bco1_aba;
            $item->tran_bco1_cta = $request->tran_bco1_cta;
            $item->tran_bco2_nomb = $request->tran_bco2_nomb;
            $item->tran_bco2_dir = $request->tran_bco2_dir;
            $item->tran_bco2_aba = $request->tran_bco2_aba;
            $item->tran_elim_sta = $request->tran_elim_sta;
            $item->tran_elim_fch = $request->tran_elim_fch;
            $item->tran_elim_user = $request->tran_elim_user;
            $item->tran_elim_mot = $request->tran_elim_mot;
            $item->tran_status = $request->tran_status;
            $item->tran_benef_rep = $request->tran_benef_rep;
            $item->tran_benef_rif = $request->tran_benef_rif;
            $item->tran_benef_id = $request->tran_benef_id;
            $item->tran_bco1_swift = $request->tran_bco1_swift;
            $item->tran_bco1_ciudad = $request->tran_bco1_ciudad;
            $item->tran_bco1_pais = $request->tran_bco1_pais;
            $item->tran_bco2_swift = $request->tran_bco2_swift;
            $item->tran_bco2_ciudad = $request->tran_bco2_ciudad;
            $item->tran_bco2_pais = $request->tran_bco2_pais;
            $item->tran_obs = $request->tran_obs;
            $item->tran_swift = $request->tran_swift;
            $item->tran_bco1_iban = $request->tran_bco1_iban;
            $item->tran_cod_user = $request->tran_cod_user;
            $item->tran_cli_portaf = $request->tran_cli_portaf;
            $item->tran_proposito = $request->tran_proposito;
            $item->tran_prop_otros = $request->tran_prop_otros;
            $item->tran_prop_wire = $request->tran_prop_wire;
            $item->tran_benef_relacion = $request->tran_benef_relacion;
            $item->tran_benef_otros = $request->tran_benef_otros;
            $item->tran_benef_accionista = $request->tran_benef_accionista;
            $item->tran_fch_valor = $request->tran_fch_valor;
            $item->tran_fch_authorize_reg = $request->tran_fch_authorize_reg;
            $item->tran_fch_auhtorize_valor = $request->tran_fch_auhtorize_valor;
            $item->tran_remitente = $request->tran_remitente;
            $item->tran_benef_diff = $request->tran_benef_diff;
            $item->tran_tipo_transf = $request->tran_tipo_transf;
            $item->tran_benef_ffurther = $request->tran_benef_ffurther;
            $item->tran_autorizada = $request->tran_autorizada;
            $item->tran_anulada_motivo = $request->tran_anulada_motivo;
            $item->tran_moneda = $request->tran_moneda;
            $item->tran_reg_quien = $request->tran_reg_quien;
            $item->tran_codigo2 = $request->tran_codigo2;
            $item->tran_tipo_pago = $request->tran_tipo_pago;
            $item->tran_hora_sol = $request->tran_hora_sol;
            $item->tran_benef_mail = $request->tran_benef_mail;
            $item->tran_bco2_zipcode = $request->tran_bco2_zipcode;
            $item->tran_ccuenta = $request->tran_ccuenta;
            $item->tran_bco1_zipcode = $request->tran_bco1_zipcode;
            $item->notificado = $request->notificado;
            $item->sis_error = $request->sis_error;
            $item->tran_icustodio = $request->tran_icustodio;
            $item->cli_bncmiga_name = $request->cli_bncmiga_name;
            $item->cli_bncmiga_id = $request->cli_bncmiga_id;
            $item->deleted_at = $request->deleted_at;

            $item->save();
            return response()->json(['message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
//        $item = Autorizacion::find($id);
//        return view('mods.AutorizacionExterna.form')->with([
//            'oper' => 'info',
//            'item' => $item,
//            'title' => 'Información de registro',
//        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $item = Autorizacion::find($id);
        return view('mods.AutorizacionExterna.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('AutorizacionExterna.update', ['id' => $id])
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
            $item->tran_cod = $request->tran_cod;
            $item->tran_cod_cli = $request->tran_cod_cli;
            $item->tran_monto = $request->tran_monto;
            $item->tran_refer = $request->tran_refer;
            $item->tran_fch_reg = $request->tran_fch_reg;
            $item->tran_fch_sol = $request->tran_fch_sol;
            $item->tran_benef_nomb = $request->tran_benef_nomb;
            $item->tran_benef_cta = $request->tran_benef_cta;
            $item->tran_benef_dir = $request->tran_benef_dir;
            $item->tran_benef_dpago = $request->tran_benef_dpago;
            $item->tran_bco1_nomb = $request->tran_bco1_nomb;
            $item->tran_bco1_dir = $request->tran_bco1_dir;
            $item->tran_bco1_aba = $request->tran_bco1_aba;
            $item->tran_bco1_cta = $request->tran_bco1_cta;
            $item->tran_bco2_nomb = $request->tran_bco2_nomb;
            $item->tran_bco2_dir = $request->tran_bco2_dir;
            $item->tran_bco2_aba = $request->tran_bco2_aba;
            $item->tran_elim_sta = $request->tran_elim_sta;
            $item->tran_elim_fch = $request->tran_elim_fch;
            $item->tran_elim_user = $request->tran_elim_user;
            $item->tran_elim_mot = $request->tran_elim_mot;
            $item->tran_status = $request->tran_status;
            $item->tran_benef_rep = $request->tran_benef_rep;
            $item->tran_benef_rif = $request->tran_benef_rif;
            $item->tran_benef_id = $request->tran_benef_id;
            $item->tran_bco1_swift = $request->tran_bco1_swift;
            $item->tran_bco1_ciudad = $request->tran_bco1_ciudad;
            $item->tran_bco1_pais = $request->tran_bco1_pais;
            $item->tran_bco2_swift = $request->tran_bco2_swift;
            $item->tran_bco2_ciudad = $request->tran_bco2_ciudad;
            $item->tran_bco2_pais = $request->tran_bco2_pais;
            $item->tran_obs = $request->tran_obs;
            $item->tran_swift = $request->tran_swift;
            $item->tran_bco1_iban = $request->tran_bco1_iban;
            $item->tran_cod_user = $request->tran_cod_user;
            $item->tran_cli_portaf = $request->tran_cli_portaf;
            $item->tran_proposito = $request->tran_proposito;
            $item->tran_prop_otros = $request->tran_prop_otros;
            $item->tran_prop_wire = $request->tran_prop_wire;
            $item->tran_benef_relacion = $request->tran_benef_relacion;
            $item->tran_benef_otros = $request->tran_benef_otros;
            $item->tran_benef_accionista = $request->tran_benef_accionista;
            $item->tran_fch_valor = $request->tran_fch_valor;
            $item->tran_fch_authorize_reg = $request->tran_fch_authorize_reg;
            $item->tran_fch_auhtorize_valor = $request->tran_fch_auhtorize_valor;
            $item->tran_remitente = $request->tran_remitente;
            $item->tran_benef_diff = $request->tran_benef_diff;
            $item->tran_tipo_transf = $request->tran_tipo_transf;
            $item->tran_benef_ffurther = $request->tran_benef_ffurther;
            $item->tran_autorizada = $request->tran_autorizada;
            $item->tran_anulada_motivo = $request->tran_anulada_motivo;
            $item->tran_moneda = $request->tran_moneda;
            $item->tran_reg_quien = $request->tran_reg_quien;
            $item->tran_codigo2 = $request->tran_codigo2;
            $item->tran_tipo_pago = $request->tran_tipo_pago;
            $item->tran_hora_sol = $request->tran_hora_sol;
            $item->tran_benef_mail = $request->tran_benef_mail;
            $item->tran_bco2_zipcode = $request->tran_bco2_zipcode;
            $item->tran_ccuenta = $request->tran_ccuenta;
            $item->tran_bco1_zipcode = $request->tran_bco1_zipcode;
            $item->notificado = $request->notificado;
            $item->sis_error = $request->sis_error;
            $item->tran_icustodio = $request->tran_icustodio;
            $item->cli_bncmiga_name = $request->cli_bncmiga_name;
            $item->cli_bncmiga_id = $request->cli_bncmiga_id;
            $item->deleted_at = $request->deleted_at;

            $item->save();

            return response()->json(['message' => 'Registro almacenado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = Autorizacion::find($id);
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

            $model = DB::connection('Quadrahosting_sqlserver')
                ->table('cmu_sol_transf')
                ->select(DB::raw('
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
            cust.per_sncorto as corresponsal,
            per_personas.per_sncorto'
                ))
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


            $model->where('cmu_sol_transf.tran_status', '=', '5')->where('tran_tipo_transf', 'E')->get();

            return Datatables::of($model)->make();


        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function status_view($id)
    {

        $user = Auth::user();
        $status = [
            "Registrada" => "0",
            "Revisada" => "1",
            "Compliance" => "C",
            "Rechazada" => "X",
            "En proceso" => "6",
//            "Ejecutada" => "7",
            "Ejecutada" => "A",
            "Pendiente de aprobacion" => "8",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
            "Autorizado" => "T",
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
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->whereIn('tran_cod', $ids)->get();

            if ($item != null) {
                return view('mods.AutorizacionExterna.formStatus2', compact('item', 'data_status', 'corresponsales'));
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
                return view('mods.AutorizacionExterna.formStatus', compact('item', 'data_status', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        }


    }

    public function status_save(Request $request)
    {

        $user = Auth::user();

        try {
            $item = tbl_sol_transf::where('tran_cod', $request->tran_cod)->first();
            if ($item != null) {

                $item->tran_status = 'T';
                $item->tran_anulada_motivo = " ";
                $item->tran_obs = $request->motivo;
                $item->tran_refer = $request->tran_refer;
//                $item->tran_refer_core = $request->tran_refer_core;
                $item->save();

                try {
                    aud_transf::create([
                        'user_id' => $user->id,
                        'user_name' => $user->nombre,
                        'transferencia_id' => $request->tran_cod,
                        'estatus' => 'T',
                        'description' => $request->motivo,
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

                    $item->tran_status = 'T';
                    $item->save();

                    try {
                        aud_transf::create([
                            'user_id' => $user->id,
                            'user_name' => $user->nombre,
                            'transferencia_id' => $id,
                            'estatus' => 'T',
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

    /*
     * RECHAZAR UNA TRASNFERENCIA
     * */

    public function decline_view($id)
    {

        $user = Auth::user();
        $status = [
            "Registrada" => "0",
            "Revisada" => "1",
            "Compliance" => "C",
            "Rechazada" => "X",
            "En proceso" => "6",
//            "Ejecutada" => "7",
            "Ejecutada" => "A",
            "Pendiente de aprobacion" => "8",
            "Pendiente por autorizar" => "5",
            "Pendiente por ejecutar" => "4",
            "Autorizado" => "T",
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
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->whereIn('tran_cod', $ids)->get();

            if ($item != null) {
                return view('mods.AutorizacionExterna.rechazo2', compact('item', 'data_status', 'corresponsales'));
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
                return view('mods.AutorizacionExterna.rechazo', compact('item', 'data_status', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        }


    }


    public function decline_save(Request $request)
    {

        $user = Auth::user();

        try {
            $item = tbl_sol_transf::where('tran_cod', $request->tran_cod)->first();
            if ($item != null) {

                $item->tran_status = 'X';

                if (!empty($request->corresponsal))
                    $item->tran_icustodio = $request->corresponsal;


                $item->tran_anulada_motivo = $request->motivo;
                $item->save();

                try {
                    aud_transf::create([
                        'user_id' => $user->id,
                        'user_name' => $user->nombre,
                        'transferencia_id' => $request->tran_cod,
                        'estatus' => 'X',
                        'description' => $request->motivo,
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


    public function decline_save2(Request $request)
    {

        $user = Auth::user();

        try {

            foreach ($request->data as $id => $datum) {

                $item = tbl_sol_transf::where('tran_cod', $id)->first();

                if ($item != null) {

                    $item->tran_status = 'X';
                    $item->save();

                    try {
                        aud_transf::create([
                            'user_id' => $user->id,
                            'user_name' => $user->nombre,
                            'transferencia_id' => $id,
                            'estatus' => 'X',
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


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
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
        $fpdf->Cell(30, $h, $item->per_sncorto, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Number ID:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->per_sid_pais, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Client code:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->car_cb_cliente, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("E-mail address:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $correo, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Account number:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_ccuenta, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Currency:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_moneda, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Request Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_reg)->format('M/d/Y (h:i:s a)'), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Value Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_valor)->format('M/d/Y (h:i:s a)'), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Authorize Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_fch_authorize_reg ? \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_authorize_reg)->format('M/d/Y (h:i:s a)') : ' ', 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("New Value Date:"), 0, 0, "l");
        $fpdf->Cell(30, $h, $item->tran_fch_authorize_reg ? \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $item->tran_fch_auhtorize_valor)->format('M/d/Y (h:i:s a)') : ' ', 0, 0, "l");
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
        $fpdf->Cell(155, $h, $item->tran_benef_nomb, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->MultiCell(150, $h, $item->tran_benef_dir, 0, "j");
        $fpdf->Cell(35, $h, utf8_decode("E-mail address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, $item->tran_benef_mail, 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Payment description:"), 0, 0, "l");
        $fpdf->MultiCell(150, $h, utf8_decode($item->tran_prop_otros), 0, "j");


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
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_nomb), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_dir), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Country:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->zpa_snombre), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("City:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_ciudad), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Zip code:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_zipcode), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Account number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_cta), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("IBAN number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_iban), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("ABA number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_aba), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("SWIFT number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco1_swift), 0, 0, "l");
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
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_nomb), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Physical address:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_dir), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Country:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_pais), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("City:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_ciudad), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("Zip code:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_zipcode), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("ABA number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_aba), 0, 0, "l");
        $fpdf->ln();
        $fpdf->Cell(35, $h, utf8_decode("SWIFT number:"), 0, 0, "l");
        $fpdf->Cell(150, $h, utf8_decode($item->tran_bco2_swift), 0, 0, "l");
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
                $fpdf->Cell(15, $h, utf8_decode($item->cli_bncmiga_name), 0, 0, "l");
                $fpdf->ln();

                $fpdf->Cell(35, $h, utf8_decode("Bancamiga ID:"), 0, 0, "l");
                $fpdf->Cell(150, $h, utf8_decode($item->cli_bncmiga_id), 0, 0, "l");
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

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all()
    {
        try {

            $items = Autorizacion::all();

            $h = 6;
            $w = 25;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Registros";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('L', 'letter');
            $this->pdf->SetMargins(12, 12);

            $this->pdf->ln();


            if ($items != null) {


                $this->pdf->SetFont($font, 'B', 8);

                $this->pdf->FancyTable([
                    'tran_cod',
                    'tran_cod_cli',
                    'tran_monto',
                    'tran_refer',
                    'tran_fch_reg',
                    'tran_fch_sol',
                    'tran_benef_nomb',
                    'tran_benef_cta',
                    'tran_benef_dir',
                    'tran_benef_dpago',
                    'tran_bco1_nomb',
                    'tran_bco1_dir',
                    'tran_bco1_aba',
                    'tran_bco1_cta',
                    'tran_bco2_nomb',
                    'tran_bco2_dir',
                    'tran_bco2_aba',
                    'tran_elim_sta',
                    'tran_elim_fch',
                    'tran_elim_user',
                    'tran_elim_mot',
                    'tran_status',
                    'tran_benef_rep',
                    'tran_benef_rif',
                    'tran_benef_id',
                    'tran_bco1_swift',
                    'tran_bco1_ciudad',
                    'tran_bco1_pais',
                    'tran_bco2_swift',
                    'tran_bco2_ciudad',
                    'tran_bco2_pais',
                    'tran_obs',
                    'tran_swift',
                    'tran_bco1_iban',
                    'tran_cod_user',
                    'tran_cli_portaf',
                    'tran_proposito',
                    'tran_prop_otros',
                    'tran_prop_wire',
                    'tran_benef_relacion',
                    'tran_benef_otros',
                    'tran_benef_accionista',
                    'tran_fch_valor',
                    'tran_fch_authorize_reg',
                    'tran_fch_auhtorize_valor',
                    'tran_remitente',
                    'tran_benef_diff',
                    'tran_tipo_transf',
                    'tran_benef_ffurther',
                    'tran_autorizada',
                    'tran_anulada_motivo',
                    'tran_moneda',
                    'tran_reg_quien',
                    'tran_codigo2',
                    'tran_tipo_pago',
                    'tran_hora_sol',
                    'tran_benef_mail',
                    'tran_bco2_zipcode',
                    'tran_ccuenta',
                    'tran_bco1_zipcode',
                    'notificado',
                    'sis_error',
                    'tran_icustodio',
                    'cli_bncmiga_name',
                    'cli_bncmiga_id',
                    'deleted_at',
                    'created_at',
                    'updated_at',

                ], $items->toArray());

            }

            $this->pdf->Output('I', $this->pdf->title, true);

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

            $items = Autorizacion::all();
            set_excel("Autorizacion.xls");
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
                $item = Autorizacion::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }

    /**
     * Funcion utilizada para la generación de un excel con la totalizacion de transacciones de los bancos corresponsales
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
            $model = tbl_sol_transf::select(DB::raw('
            cmu_sol_transf.tran_cod,
            cmu_sol_transf.tran_benef_nomb,
            cmu_sol_transf.tran_fch_valor,
            cmu_sol_transf.tran_monto,
            cmu_sol_transf.tran_moneda,
            cmu_sol_transf.tran_bco1_nomb,
            cmu_sol_transf.tran_refer,
            cmu_sol_transf.tran_cod_cli,
            cmu_sol_transf.cli_bncmiga_name,
            cust.per_sncorto as corresponsal,
            per_personas.per_sncorto'
            ))
                ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                ->where('cmu_sol_transf.tran_tipo_transf', '=', 'E')
                ->where('cmu_sol_transf.tran_status', '=', '5');


            if ((isset($fdesde) && isset($fhasta)) && ($fdesde <= $fhasta)) {

                $model = $model->where('cmu_sol_transf.tran_fch_sol', '>=', $fdesde . ' 00:00:00');
                $model = $model->where('cmu_sol_transf.tran_fch_sol', '<=', $fhasta . ' 23:59:59');
                $model = $model->where('cmu_sol_transf.tran_status', '=', '5');

//                $model = $model->join('aud_transf', function ($join) {
//                    $join->on('cmu_sol_transf.tran_cod', '=', 'aud_transf.transferencia_id');
//                })->where('aud_transf.created_at', '>=', $fdesde . ' 00:00:00')
//                    ->where('aud_transf.created_at', '<=', $fhasta . ' 23:59:59')
//                    ->where('aud_transf.estatus', '=', '5');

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

            //Guardo las transacciones por banco en un array
            foreach ($model as $trans) {
                array_push($transactions[$trans->corresponsal], $trans);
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
                $fpdf->Cell(0, 10, utf8_decode("Autorización De Transferencias Externas"), 0, 0, "C");
                $fpdf->Ln(13);

                if ($bancos) {
                    foreach ($bancos as $bank) {


                        $monedaTipo = [];

                        foreach ($transactions[$bank] as $tran) {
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
                            $fpdf->Cell(258, 10, utf8_decode($bank), 'LTB', 0, 'L', 1);

                            $montoTotal = 0;

//                            $fpdf->SetFont($font, '', 10);

                            $fpdf->Cell('15', 10, utf8_decode(isset($tranMoneda[0]->tran_moneda) ? $tranMoneda[0]->tran_moneda : ''), 'TBR', 0, 'C', 1);
                            $fpdf->Ln();

                            $fpdf->SetFont($font, 'B', 10);
                            $fpdf->SetFillColor(224, 224, 224);
                            $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->Cell(25, 8, utf8_decode('Referencia'), 1, 0, 'C', 1);
                            $fpdf->Cell(20, 8, utf8_decode('Fecha'), 1, 0, 'C', 1);
                            $fpdf->Cell(50, 8, utf8_decode('Cliente'), 1, 0, 'C', 1);
                            $fpdf->Cell(50, 8, utf8_decode('Cliente Originador'), 1, 0, 'C', 1);
                            $fpdf->Cell(50, 8, utf8_decode('Beneficiario'), 1, 0, 'C', 1);
                            $fpdf->Cell(25, 8, utf8_decode('Cantidad'), 1, 0, 'C', 1);
                            $fpdf->Cell(15, 8, utf8_decode('Moneda'), 1, 0, 'C', 1);
                            $fpdf->Cell(0, 8, utf8_decode('Banco Benef.'), 1, 0, 'C', 1);
                            $fpdf->Ln();



                            $fpdf->SetTextColor(0, 0, 0);

                            foreach ($tranMoneda as $tran) {
                                $fpdf->SetFont($font, '', 8);

                                $fecha = Carbon::createFromFormat('Y-m-d H:i:s', $tran->tran_fch_valor)->format('Y/m/d');
                                $fpdf->Cell(25, 8, utf8_decode(isset($tran->tran_cod) ? (strlen($tran->tran_cod) > 25 ? ('CBPSD' . substr($tran->tran_cod, 0, 25) . '...') : 'CBPSD' . $tran->tran_cod) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(20, 8, utf8_decode(isset($fecha) ? $fecha : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(50, 8, utf8_decode(isset($tran->per_sncorto) ? (strlen($tran->per_sncorto) > 26 ? substr($tran->per_sncorto, 0, 26) . '...' : $tran->per_sncorto) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(50, 8, utf8_decode(isset($tran->cli_bncmiga_name) ? (strlen($tran->cli_bncmiga_name) > 26 ? substr($tran->cli_bncmiga_name, 0, 26) . '...' : $tran->cli_bncmiga_name) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(50, 8, utf8_decode(isset($tran->tran_benef_nomb) ? (strlen($tran->tran_benef_nomb) > 26 ? substr($tran->tran_benef_nomb, 0, 26) . '...' : $tran->tran_benef_nomb) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(25, 8, utf8_decode(isset($tran->tran_monto) ? (strlen(number_format($tran->tran_monto, 2)) > 20 ? substr(number_format($tran->tran_monto, 2), 0, 20) . '...' : number_format($tran->tran_monto, 2)) : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(15, 8, utf8_decode(isset($tran->tran_moneda) ? $tran->tran_moneda : ''), 1, 0, 'C', 0);
                                $fpdf->Cell(0, 8, utf8_decode(isset($tran->tran_bco1_nomb) ? (strlen($tran->tran_bco1_nomb) > 25 ? substr($tran->tran_bco1_nomb, 0, 25) . '...' : $tran->tran_bco1_nomb) : ''), 1, 0, 'C', 0);
                                $fpdf->Ln();
                                $montoTotal += ($tran->tran_monto);
                            }
                            $fpdf->Cell(145, 8, '', 0, 0, 'C', 0);
                            $fpdf->Cell(50, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                            $fpdf->Cell(25, 8, utf8_decode(number_format($montoTotal, 2)), 1, 0, 'C', 0);
                            $fpdf->Ln();
                            $fpdf->Cell(145, 8, '', 0, 0, 'C', 0);
                            $fpdf->Cell(50, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                            $fpdf->Cell(25, 8, utf8_decode(count($tranMoneda)), 1, 0, 'C', 0);
                            $fpdf->Ln(20);

                        }

                    }
                } else {
                    $fpdf->SetFont($font, '', 20);
                    $fpdf->Ln('6');
                    $fpdf->Cell(0, 10, utf8_decode("No hay transferencias pendientes por autorizar"), 0, 0, "C");
                }

                $fpdf->Output('I', "TransferenciasPendientes.pdf", true);

            } else {
                if ($bancos) {
                    //Si hay bancos se recorren todos y se separan por el tipo de moneda
                    $i = 0;
                    $solicitudes = [];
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
                                $solicitudes[$i]['Cliente Originador'] = $tran->cli_bncmiga_name;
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
                            $solicitudes[$i]['Cliente Originador'] = '';
                            $solicitudes[$i]['Beneficiario'] = 'Monto total:';
                            $solicitudes[$i]['Cantidad'] = number_format($montoTotal, 2);

                            $i++;

                            $solicitudes[$i]['Referencia'] = '';
                            $solicitudes[$i]['Fecha'] = '';
                            $solicitudes[$i]['Cliente'] = '';
                            $solicitudes[$i]['Cliente Originador'] = '';
                            $solicitudes[$i]['Beneficiario'] = 'Cantidad de registros';
                            $solicitudes[$i]['Cantidad'] = count($tranMoneda);

                            $i++;
                            $solicitudes[$i]['Referencia'] = '';
                            $i++;

                        }
                    }

                    set_excel('TransferenciasPendientes.xls');
                    array_as_table($solicitudes);
                } else {
                    set_excel('TransferenciasPendientes.xls');
                    return 'No hay transferencias pendientes por autorizar en el rango de fecha seleccionado.';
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

    public function totalization()
    {

        $data = [
            'PDF' => 'PDF',
            'EXCEL' => 'EXCEL'
        ];

        return view('mods.AutorizacionExterna.reportePendientes', compact('data'));
    }
}
