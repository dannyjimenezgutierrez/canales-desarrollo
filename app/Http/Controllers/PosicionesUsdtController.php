<?php

namespace App\Http\Controllers;

use App\Models\adm_carteras;
use App\Models\aud_posic_usdt;
use App\Models\Clientesacceso;
use App\Models\exception_logs;
use App\Models\prime_trust_audit;
use App\Models\prime_trust_contacts;
use App\Models\tbl_cus_cuentas;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tbl_itt_personas;
use App\Models\tbl_val_transaccion;
use App\Models\cmu_posic_usdt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class PosicionesUsdtController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Posiciones USDT';
        $this->description = 'Subida Manual de posiciones USDT';
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {

            $title = 'Posiciones USDT';
            $description = 'Carga Manual de posiciones USDT';

            return view('mods.posicionesUsdt.index', compact('title', 'description'));

        } catch (\Exception $e) {
        }


    }

    public function records()
    {
        try {

            $model = cmu_posic_usdt::select(DB::raw('cmu_posic_usdt.*'))
                ->with(['cliente'=>function($query){
                    $query->select('cmu_clientes_acceso.acceso_nombres','cmu_clientes_acceso.acceso_cod_cli' );
                }]);

            return Datatables::of($model)->make();

        } catch (\Exception $e) {

        }

    }


    public function create()
    {
        try {

            $title = 'Nuevo Movimiento USDT';
            $cliente = Clientesacceso::whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                ->select(DB::raw('*'))->get();

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_cuentas.cus_itipo', 1)
                ->get();


            return view('mods.posicionesUsdt.frmAdd', compact('title', 'cliente', 'bancos'));

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }
    }

    public function editar($id)
    {
        try {


            $title = 'Editar Movimiento USDT No. ';
            $cliente = Clientesacceso::whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                ->select(DB::raw('*'))->get();

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_cuentas.cus_itipo', 1)
                ->get();

            $mov = cmu_posic_usdt::find($id);


            return view('mods.posicionesUsdt.frmEdit', compact('title', 'cliente', 'bancos', 'mov', 'id'));

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);
        }
    }

    public function edit_save(Request $request)
    {
        try {

            $monto = str_ireplace(',', '', $request->monto);
            $monto = (double)$monto;

            if($request->tipo_trx == 'd'  || $request->tipo_trx == 't' || $request->tipo_trx == 'co'){
                $tasa = 0;
            }else{
                $tasa = str_ireplace(',', '', $request->tasa);
                $tasa = (double)$tasa;

            }

            $cliente = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();
            $cliente2 = Clientesacceso::where('acceso_cod_cli', $request->benef)->first();

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_icustodio', $request->exchange)
                ->first();


            if($request->tipo_trx == 'd' || $request->tipo_trx == 't' || $request->tipo_trx == 'co'){
                $montoEx = 0;

            }else{
                if ($request->tipo_trx == 'ci' || $request->tipo_trx == 'ce')
                    $montoEx = $monto * $tasa;

                if ($request->tipo_trx == 'vi' || $request->tipo_trx == 've'){
                    if($tasa !=0){
                        $montoEx = $monto / $tasa;

                    }else{
                        $montoEx = 0;
                    }

                }

            }


            $mov = cmu_posic_usdt::find($request->id);
            $mov->cliente_id = $cliente->acceso_cod_cli;
            $mov->cliente_nombre = $cliente->acceso_nombres;
            $mov->benef_nombre = $cliente2->acceso_nombres;
            $mov->benef_id = $cliente2->acceso_cod_cli;
            $mov->exchange_id = $bancos->cus_icustodio;
            $mov->exchange_nombre = $bancos->per_sncorto;
            $mov->tipo_trx = $request->tipo_trx;
            $mov->monto = $monto;
            $mov->moneda = $request->moneda;
            $mov->tasa = $tasa;
            $mov->referencia = $request->ref;
            $mov->intercambio = $montoEx;
            $mov->intercambio_moneda = $request->inter;
            $mov->red_trx = strtoupper($request->red_trx);
            $mov->save();

            $user = Auth::user();
            $audit = new aud_posic_usdt();
            $audit->user_id = $user->id;
            $audit->user_nombre = $user->nombre . ' ' . $user->apellido;
            $audit->accion = 'Edicion de Movimiento ';
            $audit->user_email = $user->email;
            $audit->id_posic = $mov->id;
            $audit->save();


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

            return response()->json(['mensaje' => $e->getMessage()]);


        }

    }


    public function store(Request $request)
    {
        try {
            $monto = str_ireplace(',', '', $request->monto);
            $monto = (double)$monto;


            if($request->tipo_trx == 'd' || $request->tipo_trx == 't' || $request->tipo_trx == 'co'){
                $tasa = 0;
            }else{
                $tasa = str_ireplace(',', '', $request->tasa);
                $tasa = (double)$tasa;

            }

            $cliente = Clientesacceso::where('acceso_cod_cli', $request->cliente)->first();
            $cliente2 = Clientesacceso::where('acceso_cod_cli', $request->benef)->first();

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_icustodio', $request->exchange)
                ->first();


            if($request->tipo_trx == 'd' || $request->tipo_trx == 't' || $request->tipo_trx == 'co'){
                $montoEx = 0;

            }else{
                if ($request->tipo_trx == 'ci' || $request->tipo_trx == 'ce')
                    $montoEx = $monto * $tasa;

                if ($request->tipo_trx == 'vi' || $request->tipo_trx == 've'){
                    if($tasa !=0){
                        $montoEx = $monto / $tasa;

                    }else{
                        $montoEx = 0;
                    }

                }

            }



            $mov = new cmu_posic_usdt();
            $mov->cliente_id = $cliente->acceso_cod_cli;
            $mov->cliente_nombre = $cliente->acceso_nombres;
            $mov->benef_nombre = $cliente2->acceso_nombres;
            $mov->benef_id = $cliente2->acceso_cod_cli;
            $mov->exchange_id = $bancos->cus_icustodio;
            $mov->exchange_nombre = $bancos->per_sncorto;
            $mov->tipo_trx = $request->tipo_trx;
            $mov->monto = $monto;
            $mov->moneda = $request->moneda;
            $mov->tasa = $tasa;
            $mov->referencia = $request->ref;
            $mov->intercambio = $montoEx;
            $mov->intercambio_moneda = $request->inter;
            $mov->red_trx = strtoupper($request->red_trx);
            $mov->save();

            $user = Auth::user();
            $audit = new aud_posic_usdt();
            $audit->user_id = $user->id;
            $audit->user_nombre = $user->nombre . ' ' . $user->apellido;
            $audit->accion = 'Creacion de Movimiento ';
            $audit->user_email = $user->email;
            $audit->id_posic = $mov->id;
            $audit->save();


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

            return response()->json(['mensaje' => $e->getMessage(), 'liena' => $e->getLine()]);


        }
    }


    public function estado_view()
    {

        try {
            $title = 'Reporte de stado de movimientos USDT';
            $route = route('posicionesUsdt.estado_save');
            $cliente = Clientesacceso::whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                ->select(DB::raw('*'))->get();

            return view('mods.posicionesUsdt.frmEstado', compact('title', 'cliente'));

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }
    }

    public function estado_save(Fpdf $fpdf, $cliente, $desde, $hasta, $tipo, $moneda, $repo)
    {

        try {

            $client = Clientesacceso::where('acceso_cod_cli', $cliente)->first();

            $desde = Carbon::createFromFormat('d-m-Y', $desde);
            $desde->setTime(00, 00, 00);

            $hasta = Carbon::createFromFormat('d-m-Y', $hasta);
            $hasta->setTime(23, 59, 59);

            $array = ['TODAS', 'ci', 'vi', 'ce', 've', 'd'];
            $array2 = ['TODAS', 'USDT', 'ETH', 'BTC', 'USDC', 'LTC'];

            if (!in_array($tipo, $array, false)) {
                throw new \Exception('Envio datos errados');
            }
            if (!in_array($moneda, $array2, false)) {
                throw new \Exception('Envio datos errados');
            }


            switch ($repo) {

                case 'pdf':

                    $model = cmu_posic_usdt::where('cliente_id', $cliente);

                    if ($tipo != 'TODAS') {
                        $model->where('tipo_trx', $tipo);
                    }

                    if ($moneda != 'TODAS') {
                        $model->where('moneda', $moneda);
                    }

                    $model = $model->whereBetween('created_at', [$desde, $hasta])->get();

                    $total = 0;
                    $total2 = 0;

                    $font = 'Arial';
                    $fpdf->AddPage('l');
                    $fpdf->SetAutoPageBreak(false);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, \Illuminate\Support\Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(35);
//                    $fpdf->SetFillColor(8, 54, 103);
//                    $fpdf->SetTextColor(255, 255, 255);
                    $fpdf->SetFillColor(218, 218, 214);
                    $fpdf->SetTextColor(0, 0, 0);

                    $fpdf->SetFont($font, 'B', 15);
                    $fpdf->Cell(0, 7, strtoupper('Estado de Cuenta '), 0, 0, 'C', 0);

                    $fpdf->setY(50);
                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->ln();

                    $fpdf->Cell(20, 8, strtoupper('CLiente: '), 0, 0, 'L', 0);
                    $fpdf->Cell(0, 8, strtoupper($client->acceso_nombres), 0, 0, 'L', 0);
                    $fpdf->ln();
                    $fpdf->Cell(30, 8, strtoupper('Instrumento: '), 0, 0, 'L', 0);
                    $fpdf->Cell(0, 8, strtoupper($moneda), 0, 0, 'L', 0);
                    $fpdf->ln();

//                    $fpdf->SetFillColor(218, 218, 214);
//                    $fpdf->SetTextColor(0, 0, 0);

                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);
                    $fpdf->Cell(25, 8, strtoupper('Fecha'), 1, 0, 'C', 1);
                    $fpdf->Cell(45, 8, strtoupper('Tipo de Transaccion'), 1, 0, 'C', 1);
                    $fpdf->Cell(30, 8, strtoupper('Instrumento'), 1, 0, 'C', 1);
                    $fpdf->Cell(40, 8, strtoupper('Nominal'), 1, 0, 'C', 1);
                    $fpdf->Cell(40, 8, strtoupper('Tasa'), 1, 0, 'C', 1);
                    $fpdf->Cell(0, 8, strtoupper('Monto Fiat'), 1, 0, 'C', 1);

                    $fpdf->ln();


                    $fpdf->SetFont($font, '', 9);
                    $fpdf->SetTextColor(0, 0, 0);

                    foreach ($model as $m) {
                        $fecha = Carbon::createFromFormat('Y-m-d H:i:s', $m->created_at)->format('d-m-Y');


                        $fpdf->Cell(25, 7, strtoupper($fecha), 0, 0, 'C', 0);

                        switch ($m->tipo_trx){
                            case 'ci':
                                $fpdf->Cell(45, 7, strtoupper('COMPRA INTERNA'), 0, 0, 'C', 0);
                                break;

                            case 'ce':
                                $fpdf->Cell(45, 7, strtoupper('COMPRA'), 0, 0, 'C', 0);
                                break;

                            case 'vi':
                                $fpdf->Cell(45, 7, strtoupper('Venta INTERNA'), 0, 0, 'C', 0);
                                break;

                            case 've':
                                $fpdf->Cell(45, 7, strtoupper('Venta'), 0, 0, 'C', 0);
                                break;

                            case 'd':
                                $fpdf->Cell(45, 7, strtoupper('Deposito'), 0, 0, 'C', 0);
                                break;

                            default:
                                $fpdf->Cell(45, 7, strtoupper('Transaccion'), 0, 0, 'C', 0);
                                break;

                        }


                        $fpdf->Cell(30, 7,strtoupper($m->moneda), 0, 0, 'C', 0);
                        if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' ) {
                            $fpdf->Cell(40, 7, '-'.number_format($m->monto, 2, '.', ','), 0, 0, 'C', 0);

                        }else{
                            $fpdf->Cell(40, 7, number_format($m->monto, 2, '.', ','), 0, 0, 'C', 0);

                        }
                        $fpdf->Cell(40, 7, number_format($m->tasa, 4, '.', ','), 0, 0, 'C', 0);
                        $fpdf->Cell(0, 7, number_format($m->intercambio, 2, '.', ','), 0, 0, 'C', 0);
                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180) {
                            $font = 'Arial';
                            $fpdf->AddPage('l');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->setY(10);
                            $fpdf->Cell(0, 10, \Illuminate\Support\Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $fpdf->setY(35);
//                    $fpdf->SetFillColor(8, 54, 103);
//                    $fpdf->SetTextColor(255, 255, 255);
                            $fpdf->SetFillColor(218, 218, 214);
                            $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, 7, strtoupper('Estado de Cuenta '), 0, 0, 'C', 0);

                            $fpdf->setY(50);
                            $fpdf->SetFont($font, 'B', 10);
                            $fpdf->ln();

                            $fpdf->Cell(20, 8, strtoupper('CLiente: '), 0, 0, 'L', 0);
                            $fpdf->Cell(0, 8, strtoupper($client->acceso_nombres), 0, 0, 'L', 0);
                            $fpdf->ln();
                            $fpdf->Cell(20, 8, strtoupper('Instrumento: '), 0, 0, 'L', 0);
                            $fpdf->Cell(0, 8, strtoupper($moneda), 0, 0, 'L', 0);
                            $fpdf->ln();
//                    $fpdf->SetFillColor(218, 218, 214);
//                    $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);
                            $fpdf->Cell(25, 8, strtoupper('Fecha'), 1, 0, 'C', 1);
                            $fpdf->Cell(45, 8, strtoupper('Tipo de Transaccion'), 1, 0, 'C', 1);
                            $fpdf->Cell(30, 8, strtoupper('Instrumento'), 1, 0, 'C', 1);
                            $fpdf->Cell(40, 8, strtoupper('Nominal'), 1, 0, 'C', 1);
                            $fpdf->Cell(40, 8, strtoupper('Tasa'), 1, 0, 'C', 1);
                            $fpdf->Cell(0, 8, strtoupper('Monto Fiat'), 1, 0, 'C', 1);

                            $fpdf->ln();


                            $fpdf->SetFont($font, '', 9);
                            $fpdf->SetTextColor(0, 0, 0);
                        }


                        if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' || $m->tipo_trx == 'co' || $m->tipo_trx == 't' ) {
                            $total = $total - $m->monto;
                        }else{
                            $total = $total + $m->monto;
                        }

                        $total2 = $total2 + $m->intercambio;



                    }

                    $fpdf->ln();
                    $fpdf->SetFont($font, '', 9);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(25, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(45, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(30, 8, strtoupper('totales '), 1, 0, 'C', 0);
                    $fpdf->Cell(40, 8, number_format($total, 5, '.', ','), 1, 0, 'C', 0);
                    $fpdf->Cell(40, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(0, 8, number_format($total2, 5, '.', ','), 1, 0, 'C', 0);
                    $fpdf->ln();


                    return $fpdf->Output('', "Reporte de estado de cuenta Posiciones USDT", true);

                    break;

                case 'xls':


                    $model = cmu_posic_usdt::where('cliente_id', $cliente);

                    if ($tipo != 'TODAS') {
                        $model->where('tipo_trx', $tipo);
                    }

                    if ($moneda != 'TODAS') {
                        $model->where('moneda', $moneda);
                    }

                    $model = $model->whereBetween('created_at', [$desde, $hasta])->get();

                    $today = \Illuminate\Support\Carbon::now();
                    $total = 0;
                    $tran = 0;

                    $data = [];
                    $i = 0;

                    $tmp = "";
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
                    $tmp .= sprintf("<th>$today</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>ESTADO DE CUENTA DEL CLIENTE: " . $client->acceso_nombres . "</th>");
                    $tmp .= sprintf("<th>$desde</th>");
                    $tmp .= sprintf("<th>$hasta</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>Fecha</th>");
                    $tmp .= sprintf("<th>Banco Exchange </th>");
                    $tmp .= sprintf("<th>Beneficiario Final </th>");
                    $tmp .= sprintf("<th>Tipo</th>");
                    $tmp .= sprintf("<th>Nominal </th>");
                    $tmp .= sprintf("<th>Instrumento </th>");
                    $tmp .= sprintf("<th>Tasa</th>");
                    $tmp .= sprintf("<th>Monto Fiat</th>");
                    $tmp .= sprintf("<th>Referencia</th>");
                    $tmp .= sprintf("</tr>");

                    foreach ($model as $m) {

                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$m->created_at</td>");
                        $tmp .= sprintf("<td>$m->exchange_nombre</td>");
                        $tmp .= sprintf("<td>$m->benef_nombre</td>");

                        switch ($m->tipo_trx){
                            case 'ci':
                                $tmp .= sprintf("<td>COMPRA INTERNA</td>");
                                break;

                            case 'ce':
                                $tmp .= sprintf("<td>COMPRA</td>");
                                break;

                            case 'vi':
                                $tmp .= sprintf("<td>VENTA INTERNA</td>");
                                break;

                            case 've':
                                $tmp .= sprintf("<td>VENTA</td>");
                                break;

                            case 'd':
                                $tmp .= sprintf("<td>DEPOSITO</td>");
                                break;

                            default:
                                $tmp .= sprintf("<td>Transaccion</td>");
                                break;

                        }
                        if ($m->tipo_trx == 'ci' || $m->tipo_trx == 'ce' || $m->tipo_trx == 'd') {
                            $tmp .= sprintf("<td>" . number_format($m->monto, 5) . "</td>");

                        }else{
                            $tmp .= sprintf("<td>-" . number_format($m->monto, 5) . "</td>");

                        }
                        $tmp .= sprintf("<td>$m->moneda</td>");
                        $tmp .= sprintf("<td>" . number_format($m->tasa, 5, '.', '') . "</td>");
                        $tmp .= sprintf("<td>$m->intercambio_moneda " . number_format($m->intercambio, 2, '.', '') . " </td>");
                        $tmp .= sprintf("<td>$m->referencia </td>");
                        $tmp .= sprintf("</tr>");


                        if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' ) {
                            $total = $total - $m->monto;
                        }else{
                            $total = $total + $m->monto;
                        }

                    }
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<tr>");

                    $tmp .= sprintf("<th></th>");
                    $tmp .= sprintf("<th>Monto Total Calculado</th>");
                    $tmp .= sprintf("<th>" . number_format($total, 5) . "</th>");
                    $tmp .= sprintf("</tr>");

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Estado de cuenta USDT') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";

                    break;
            }


        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }
    }


    public function pdf(Fpdf $fpdf, $id)
    {
        try {
            $mov = cmu_posic_usdt::find($id);
            $fecha = Carbon::createFromFormat('Y-m-d H:i:s', $mov->created_at)->format('d-m-Y');
            $font = 'Arial';


            $fpdf->AddPage('');
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, \Illuminate\Support\Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(35);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);
            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('Detalle de Movimiento  '), 0, 0, 'C', 1);
            $fpdf->setY(60);


            $fpdf->setY(50);
            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('Fecha:'), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper(Carbon::createFromFormat('Y-m-d H:i:s', $mov->created_at)->format('d-m-Y')), 0, 0, 'l');
            $fpdf->ln();


            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper(utf8_decode('Banco Exchange: ')), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper(utf8_decode($mov->exchange_nombre)), 0, 0, 'l');
            $fpdf->ln();


            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('Tipo:'), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);

            switch ($mov->tipo_trx){
                case 'ci':
                    $fpdf->Cell(0, 8, strtoupper('COMPRA INTERNA'), 0, 0, 'l', 0);
                    break;

                case 'ce':
                    $fpdf->Cell(0, 8, strtoupper('COMPRA'), 0, 0, 'l', 0);
                    break;

                case 'vi':
                    $fpdf->Cell(0, 8, strtoupper('Venta INTERNA'), 0, 0, 'l', 0);
                    break;

                case 've':
                    $fpdf->Cell(0, 8, strtoupper('Venta'), 0, 0, 'l', 0);
                    break;

                case 'd':
                    $fpdf->Cell(0, 8, strtoupper('Deposito'), 0, 0, 'l', 0);
                    break;

                default:
                    $fpdf->Cell(0, 8, strtoupper('Transaccion'), 0, 0, 'l', 0);
                    break;

            }
            $fpdf->ln();


            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('Monto: '), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper(number_format($mov->monto, 5)), 0, 0, 'l');
            $fpdf->ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('Moneda: '), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper(utf8_decode($mov->moneda)), 0, 0, 'l');
            $fpdf->ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('tasa: '), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper(number_format($mov->tasa, 5)), 0, 0, 'l');
            $fpdf->ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 8, strtoupper('INTERCAMBIO USD-EUR: '), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 8, strtoupper($mov->intercambio_moneda . ' ' . number_format($mov->intercambio, 2)), 0, 0, 'l');
            $fpdf->ln();


            $fpdf->SetFont($font, 'B', 10);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(50, 7, strtoupper('Referencia: '), 0, 0, 'l');
            $fpdf->SetFont($font, '', 10);
            $fpdf->SetFillColor(255, 255, 255);
            $fpdf->Cell(0, 7, strtoupper($mov->referencia), 0, 0, 'l');
            $fpdf->ln();


            $fpdf->ln();


            $fpdf->SetFont($font, '', 7);
            $fpdf->SetFillColor(255, 255, 255);

            $fpdf->SetY(263);

            $fpdf->SetFont($font, '', 7);

            $fpdf->Cell(0, 6, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, 6, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");


            return $fpdf->Output('', "Reporte de estado de cuenta Posiciones USDT", true);

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }
    }

    public function audit($id)
    {
        try {

            $title = 'Auditoria del Movimiento No. ' . $id;

            $audit = aud_posic_usdt::where('id_posic', $id)->get();

            return view('mods.posicionesUsdt.audit', compact('title', 'audit'));

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }

    }


    public function estado_echange_view(){
        try {

            $title = 'Estado de Cuenta de Banco Corresponsal (Exchange)';

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_cuentas.cus_itipo', 1)
                ->get();

            return view('mods.posicionesUsdt.frmExchange', compact('title', 'bancos'));


        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }

    }


    public function estado_echange( $id, $repo){
        try {



            $model = cmu_posic_usdt::where('exchange_id', $id)->get();

            $bancos = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
                ->where('cus_cuentas.cus_icustodio', $id)
                ->first();



            switch ($repo) {

                case 'pdf':
                    break;

                case 'xls':

                    $today = \Illuminate\Support\Carbon::now();
                    $total = 0;
                    $tran = 0;

                    $data = [
                        'USDT'=>0,
                        'BTC'=>0,
                        'ETH'=>0,
                        'USDC'=>0,
                        'LTC'=>0,
                    ];
                    $i = 0;
                    $intr = 0;


                    foreach ($model as $m){

                        if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' ) {
                            $data [$m->moneda]= $data [$m->moneda] - $m->monto;
                        }else{
                            $data [$m->moneda]= $data [$m->moneda] + $m->monto;
                        }

                    }



                    $tmp = "";
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
                    $tmp .= sprintf("<th>$today</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>ESTADO DE CUENTA DEL: CLIENTE: " . $bancos->per_sncorto . "</th>");
//                    $tmp .= sprintf("<th>$desde</th>");
//                    $tmp .= sprintf("<th>$hasta</th>");
                    $tmp .= sprintf("</tr>");



                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<th>TOTAL GENERAL POR MONEDA</th>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("</tr>");

                    foreach ($data as $d =>$value){
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<th>$d</th>");
                        $tmp .= sprintf("<td>".number_format($value,5)."</td>");
                        $tmp .= sprintf("</tr>");
                    }


                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Estado de cuenta Por Banco') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";

                    break;
            }

        } catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }

    }

    public function certificado_view(){

        try {
            $title = 'Certificado de movimientos USDT';
            $cliente = Clientesacceso::whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                ->select(DB::raw('*'))->get();

            return view('mods.posicionesUsdt.frmCert', compact('title', 'cliente'));

        }catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }

    }

    public function certificado(Fpdf $fpdf, $id, $desde, $hasta, $moneda, $repo){

        try {

            $client = Clientesacceso::where('acceso_cod_cli', $id)->first();

            $desde = Carbon::createFromFormat('d-m-Y', $desde);
            $desde->setTime(00, 00, 00);

            $hasta = Carbon::createFromFormat('d-m-Y', $hasta);
            $hasta->setTime(23, 59, 59);

            $array2 = ['TODAS', 'USDT', 'ETH', 'BTC', 'USDC', 'LTC'];

            if (!in_array($moneda, $array2, false)) {
                throw new \Exception('Envio datos errados');
            }

            $model = cmu_posic_usdt::where('cliente_id', $id);
            if ($moneda != 'TODAS') {
                $model->where('moneda', $moneda);
            }
            $model = $model->whereBetween('created_at', [$desde, $hasta])->get();

           if($repo == 'pdf'){

               $total = 0;

               $font = 'helvetica';
               $fpdf->AddPage('');
               $fpdf->SetAutoPageBreak(false);
               $fpdf->SetMargins(12, 12);

               $fpdf->Image(public_path('img/logo.png'), 5, 10, 90);

               $fpdf->SetFont($font, 'B', 7);
               $fpdf->setY(10);
               $fpdf->Cell(0, 5, '4 Castle Street, First floor, Roseau,', 0, 0, 'R');
               $fpdf->ln();
               $fpdf->Cell(0, 5, 'Commonwealth of Dominica', 0, 0, 'R');
               $fpdf->ln();
               $fpdf->ln();

               $fpdf->setY(22);

               $fpdf->SetFont($font, 'B', 8);
               $fpdf->Cell(0, 7, '', 'B', 0, 'C');
               $fpdf->ln();

               $fpdf->Cell(0, 7, \Illuminate\Support\Carbon::now()->locale('en')->format('F d, Y'), 0, 0, 'R');
               $fpdf->ln();

               $fpdf->SetFont($font, '', 9);
               $fpdf->Cell(0, 7, 'Dear Sirs,', 0, 0, 'L');
               $fpdf->ln();

               $fpdf->SetFont($font, 'B', 10);
               $fpdf->Cell(0, 7, strtoupper($client->acceso_nombres), 0, 0, 'L');



               $fpdf->setY(60);

               $fpdf->SetFillColor(218, 218, 214);
               $fpdf->SetTextColor(0, 0, 0);

               $fpdf->SetFont($font, 'B', 12);
               $fpdf->Cell(0, 7, strtoupper('CERTIFICATE OF SECURITIES IN CUSTODY'), 0, 0, 'C', 0);
               $fpdf->ln();

               $fpdf->SetFont($font, '', 8);
               $fpdf->Cell(0, 7, strtoupper('We hereby acknowledge that we maintain in custody the position(s) below on your behalf'), 0, 0, 'C', 0);
               $fpdf->ln();
               $fpdf->ln();
               $fpdf->ln();


               $fpdf->SetFont($font, 'B', 8);
               $fpdf->SetFillColor(8, 54, 103);
               $fpdf->SetTextColor(255, 255, 255);
               $fpdf->Cell(30, 7, strtoupper(''), 0, 0, 'C', 0);
               $fpdf->Cell(30, 7, strtoupper('DATE'), 1, 0, 'C', 1);
               $fpdf->Cell(40, 7, strtoupper('Security Reference'), 1, 0, 'C', 1);
               $fpdf->Cell(40, 7, strtoupper('Face Value'), 1, 0, 'C', 1);
               $fpdf->Cell(30, 7, strtoupper('Network'), 1, 0, 'C', 1);
               $fpdf->Cell(0, 7, strtoupper(''), 0, 0, 'C', 0);

               $fpdf->ln();

               foreach ($model as $m){

                   $fpdf->SetFont($font, '', 7);
                   $fpdf->SetTextColor(0, 0, 0);

                   $fpdf->Cell(30, 7, strtoupper(''), 0, 0, 'C', 0);
                   $fpdf->Cell(30, 7, strtoupper(Carbon::createFromFormat('Y-m-d H:i:s',$m->created_at)->format('d/m/Y')), 1, 0, 'C', 0);
                   $fpdf->Cell(40, 7, strtoupper($m->moneda), 1, 0, 'C', 0);
                   $fpdf->Cell(40, 7, strtoupper(number_format($m->monto, 2, '.', ',')), 1, 0, 'C', 0);
                   $fpdf->Cell(30, 7, strtoupper($m->red_trx), 1, 0, 'C', 0);
                   $fpdf->Cell(0, 7, strtoupper(''), 0, 0, 'C', 0);

                   $fpdf->ln();

                   if ($fpdf->GetY() >= 250) {

                       $fpdf->SetY(-2);
                       $fpdf->Image(public_path('img/sello.png'), 83, 275, 40);

                       $font = 'helvetica';
                       $fpdf->AddPage('');
                       $fpdf->SetAutoPageBreak(false);
                       $fpdf->SetMargins(12, 12);

                       $fpdf->Image(public_path('img/logo.png'), 5, 10, 90);

                       $fpdf->SetFont($font, 'B', 7);
                       $fpdf->setY(10);
                       $fpdf->Cell(0, 5, '4 Castle Street, First floor, Roseau,', 0, 0, 'R');
                       $fpdf->ln();
                       $fpdf->Cell(0, 5, 'Commonwealth of Dominica', 0, 0, 'R');
                       $fpdf->ln();
                       $fpdf->ln();

                       $fpdf->setY(22);

                       $fpdf->SetFont($font, 'B', 8);
                       $fpdf->Cell(0, 7, '', 'B', 0, 'C');
                       $fpdf->ln();

                       $fpdf->Cell(0, 7, \Illuminate\Support\Carbon::now()->isoFormat('MMMM D, YYYY'), 0, 0, 'R');
                       $fpdf->ln();

                       $fpdf->SetFont($font, '', 9);
                       $fpdf->Cell(0, 7, 'Dear Sirs,', 0, 0, 'L');
                       $fpdf->ln();

                       $fpdf->SetFont($font, 'B', 10);
                       $fpdf->Cell(0, 7, strtoupper($client->acceso_nombres), 0, 0, 'L');



                       $fpdf->setY(60);

                       $fpdf->SetFillColor(218, 218, 214);
                       $fpdf->SetTextColor(0, 0, 0);

                       $fpdf->SetFont($font, 'B', 12);
                       $fpdf->Cell(0, 7, strtoupper('CERTIFICATE OF SECURITIES IN CUSTODY'), 0, 0, 'C', 0);
                       $fpdf->ln();

                       $fpdf->SetFont($font, '', 8);
                       $fpdf->Cell(0, 7, strtoupper('We hereby acknowledge that we maintain in custody the position(s) below on your behalf'), 0, 0, 'C', 0);
                       $fpdf->ln();
                       $fpdf->ln();
                       $fpdf->ln();


                       $fpdf->SetFont($font, 'B', 8);
                       $fpdf->SetFillColor(8, 54, 103);
                       $fpdf->SetTextColor(255, 255, 255);
                       $fpdf->Cell(30, 7, strtoupper(''), 0, 0, 'C', 0);
                       $fpdf->Cell(30, 7, strtoupper('DATE'), 1, 0, 'C', 1);
                       $fpdf->Cell(40, 7, strtoupper('Security Reference'), 1, 0, 'C', 1);
                       $fpdf->Cell(40, 7, strtoupper('Face Value'), 1, 0, 'C', 1);
                       $fpdf->Cell(30, 7, strtoupper('Network'), 1, 0, 'C', 1);
                       $fpdf->Cell(0, 7, strtoupper(''), 0, 0, 'C', 0);

                       $fpdf->ln();


                   }

                   if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' || $m->tipo_trx == 'co' || $m->tipo_trx == 't' ) {
                       $total = $total - $m->monto;
                   }else{
                       $total = $total + $m->monto;
                   }

               }

               $fpdf->SetFont($font, 'B', 8);
               $fpdf->SetTextColor(0, 0, 0);
               $fpdf->Cell(30, 8, '', 0, 0, 'C', 0);
               $fpdf->Cell(30, 8, '', 0, 0, 'C', 0);

               $fpdf->SetFillColor(8, 54, 103);
               $fpdf->SetTextColor(255, 255, 255);
               $fpdf->Cell(40, 8, strtoupper('Total In Custody'), 1, 0, 'C', 1);

               $fpdf->SetFont($font, 'B', 7);
               $fpdf->SetTextColor(0, 0, 0);
               $fpdf->Cell(40, 8, number_format($total, 5), 1, 0, 'C', 0);
               $fpdf->Cell(0, 8,'', 0, 0, 'C', 0);
               $fpdf->ln();



               $fpdf->SetY(-2);
               $fpdf->Image(public_path('img/sello.png'), 83, 275, 40);

               return $fpdf->Output('', "Reporte de estado de cuentas Posiciones USDT", true);

           }else{

               $model = cmu_posic_usdt::where('cliente_id', $id);


               if ($moneda != 'TODAS') {
                   $model->where('moneda', $moneda);
               }

               $model = $model->whereBetween('created_at', [$desde, $hasta])->get();

               $today = \Illuminate\Support\Carbon::now()->isoFormat('MMMM D, YYYY');
               $total = 0;
               $tran = 0;

               $data = [];
               $i = 0;

               $tmp = "";
               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th>4 Castle Street, First floor, Roseau, </th>");
               $tmp .= sprintf("</tr>");

               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th>Commonwealth of Dominica</th>");
               $tmp .= sprintf("</tr>");

               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("<th>CLIENTE: " . $client->acceso_nombres . "</th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th></th>");
               $tmp .= sprintf("<th>$today</th>");
               $tmp .= sprintf("</tr>");

               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("<th>".utf8_decode('Encuentre adjunto un resumen de la transaccionalidad a la fecha por concepto de posición: ') .$moneda ."</th>");
               $tmp .= sprintf("</tr>");

//               $tmp .= sprintf("<th> "."</th>");
//               $tmp .= sprintf();

               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("</tr>");

               $tmp .= sprintf("<tr>");
               $tmp .= sprintf("<th>Fecha</th>");
               $tmp .= sprintf("<th>Transaccion</th>");
               $tmp .= sprintf("<th>Monto</th>");
               $tmp .= sprintf("<th>Instrumeno</th>");
               $tmp .= sprintf("<th>Trade USD </th>");
               $tmp .= sprintf("<th>Network </th>");
               $tmp .= sprintf("</tr>");

               foreach ($model as $m) {

                   $tmp .= sprintf("<tr>");
                   $tmp .= sprintf("<td>$m->created_at</td>");
                   switch ($m->tipo_trx){
                       case 'ci':
                           $tmp .= sprintf("<td>COMPRA INTERNA</td>");
                           break;

                       case 'ce':
                           $tmp .= sprintf("<td>COMPRA</td>");
                           break;

                       case 'vi':
                           $tmp .= sprintf("<td>VENTA INTERNA</td>");
                           break;

                       case 've':
                           $tmp .= sprintf("<td>VENTA</td>");
                           break;

                       case 'd':
                           $tmp .= sprintf("<td>DEPOSITO</td>");
                           break;

                       default:
                           $tmp .= sprintf("<td>Transaccion</td>");
                                break;

                   }
                   $tmp .= sprintf("<td>" . number_format($m->monto, 5, '.', '') . "</td>");
                   $tmp .= sprintf("<td>$m->moneda</td>");
                   $tmp .= sprintf("<td>". number_format($m->intercambio, 2, '.', '') . " </td>");
                   $tmp .= sprintf("<td> </td>");
                   $tmp .= sprintf("</tr>");

                   if ( $m->tipo_trx == 've' || $m->tipo_trx == 'vi' || $m->tipo_trx == 'co' || $m->tipo_trx == 't' ) {
                       $total = $total - $m->monto;
                   }else{
                       $total = $total + $m->monto;
                   }

               }
//               $tmp .= sprintf("<tr>");
//               $tmp .= sprintf("<tr>");

//               $tmp .= sprintf("<th></th>");
//               $tmp .= sprintf("<th>Monto Total</th>");
//               $tmp .= sprintf("<th>" . number_format($total, 5) . "</th>");
//               $tmp .= sprintf("</tr>");

               header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
               header("Content-Disposition: attachment; filename=" . __('Estado de cuenta USDT') . ".xls");  //File name extension was wrong
               header("Expires: 0");
               header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
               header("Cache-Control: private", false);
               echo "<table border='1'>$tmp</table>";


           }



        }catch (\Exception $e) {
            return response()->json(['mensaje' => $e->getMessage()]);

        }

    }




}
