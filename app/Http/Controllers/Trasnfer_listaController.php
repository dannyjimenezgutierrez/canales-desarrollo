<?php

namespace App\Http\Controllers;

use App\Models\aud_transf;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_sol_transf;
use App\users_transfers_status;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

//use App\Models\Autorizacion;

class Trasnfer_listaController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $pdf)
    {
        $this->pdf = $pdf;
        $this->title = 'Transferencias listas para enviar';
        $this->description = 'Modulo de Transferencias listas para enviar';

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
            "Lista para enviar "=>"L",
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


        return view('mods.transfer_lista.index', compact('title', 'description', 'privileges', 'user', 'data_status'));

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
        $item = Autorizacion::find($id);
        return view('mods.AutorizacionExterna.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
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


            $model->where('cmu_sol_transf.tran_status', '=', 'L')->get();

            return Datatables::of($model)->make();



        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function status_view($id){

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
                return view('mods.transfer_lista.formStatus2', compact('item', 'data_status', 'corresponsales'));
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
                return view('mods.transfer_lista.formStatus', compact('item', 'data_status', 'corresponsales'));
            } else {
                return view('mods.transferencias.modal_error');
            }

        }


    }

    public function status_save(Request $request){

        $user = Auth::user();

        try {
            $item = tbl_sol_transf::where('tran_cod', $request->tran_cod)->first();
            if ($item != null) {

                $item->tran_status = '4';
                $item->tran_anulada_motivo = "";
//                $item->tran_obs = $request->motivo;
//                $item->tran_refer = $request->tran_refer;
//                $item->tran_refer_core = $request->tran_refer_core;
                $item->save();

                try {
                    aud_transf::create([
                        'user_id' => $user->id,
                        'user_name' => $user->nombre,
                        'transferencia_id' => $request->tran_cod,
                        'estatus' => '4',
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

    public function status_save2(Request $request){
        $user = Auth::user();

        try {

            foreach ($request->data as $id => $datum) {

                $item = tbl_sol_transf::where('tran_cod', $id)->first();

                if ($item != null) {

                    $item->tran_status = '4';
                    $item->save();

                    try {
                        aud_transf::create([
                            'user_id' => $user->id,
                            'user_name' => $user->nombre,
                            'transferencia_id' => $id,
                            'estatus' => '4',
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

    public function decline_view($id){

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
                return view('mods.AutorizacionExterna.rechazo', compact('item', 'data_status', 'corresponsales'));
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


    public function decline_save(Request $request){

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


}
