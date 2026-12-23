<?php

namespace App\Http\Controllers;

use App\Models\TJuridicoCanalesTransferencia;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\transf_corresponsal;
use App\Models\transf_corresponsal_aud;
use App\Models\incoming_files;
use Illuminate\Support\Facades\DB;
use mysql_xdevapi\Exception;
use Yajra\DataTables\DataTables;
use App\users_transfers_status;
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
use function Luepow\array_as_table;
use function Luepow\set_excel;
use \App\Extentions\UCIRest;

class TransfCorresponsalController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Transferencias Entre Corresponsal';
        $this->description = 'Modulo de Transferencias Entre Corresponsal';
        $this->privileges['add'] = false;
        $this->privileges['edit'] = false;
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
            $privileges = $this->privileges;
            $user = Auth::user();


            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];


            $data = users_transfers_status::where('user_id', $user->id)->where('activo', true)->get();
            $data_status = [];
            foreach ($data as $datum) {
                foreach ($status as $label => $value)
                    if ($value == $datum->status)
                        $data_status[$label] = $value;
            }


            return view('mods.transfCorresponsal.index', compact('title', 'description', 'privileges', 'data_status'));

        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 404);
        }

    }

    public function records(Request $request)
    {
        try {

            $model = transf_corresponsal::select('*');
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
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 404);
        }
    }

    public function create_view()
    {
        try {

            $bancos = Cuentas::select('CCUENTA', 'NOMBRECUENTA', 'CPERSONA_CLIENTE', 'CMONEDA')->where('CPRODUCTO', '990')
                ->where('CESTATUSCUENTA','002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $title = 'Creacion de Transferencias Entre Corresponsal';
            $route = route('transfCorresponsal.create');

            $country = tbl_itt_pais::all();

            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];

            return view('mods.transfCorresponsal.frmCreate', compact('title', 'route', 'bancos', 'country', 'status'));

        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }
    }

    public function create(Request $request)
    {
        try {

            $monto = str_replace(',','',$request->monto);
            $monto = (double)$monto;
            $comision = str_replace(',','',$request->comision);
            $comision = (double)$comision;

            $transCorres = new transf_corresponsal();
            $transCorres->transfc_cuenta_bco_origen = $request->cuentas;
            $transCorres->transfc_bco_origen = strtoupper($request->nombreOrigen);
            $transCorres->transfc_bco_benef = strtoupper($request->nombreDestino);
            $transCorres->transfc_cuenta_bco_benef = $request->cuentas_benef;
            $transCorres->transfc_concepto = strtoupper($request->concepto);
            $transCorres->transfc_tipo = $request->tipo;
            $transCorres->transfc_moneda = strtoupper($request->moneda);
            $transCorres->transfc_monto = $monto;
            $transCorres->transfc_comision = $comision;
            $transCorres->transfc_status = 1;
            $transCorres->transfc_coment = $request->comentarios;
            $transCorres->save();

            try {
                $user = Auth::user();
                $aud = new transf_corresponsal_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $transCorres->id;
                $aud->user_name =  $user->nombre.' '.$user->apellido;
                $aud->estatus = $transCorres->transfc_status;
                $aud->action = 'Creacion';
                $aud->description = 'Creacion de nueva transaccion entre corresponsal';
                $aud->save();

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

            $title = 'Edicion de Transferencias Entre Corresponsal';
            $route = route('transfCorresponsal.edit');

            $bancos = Cuentas::select('CCUENTA', 'NOMBRECUENTA', 'CPERSONA_CLIENTE', 'CMONEDA')
                ->where('CESTATUSCUENTA','002')
                ->where('CPRODUCTO', '990')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];
            $transfCorresponsal = transf_corresponsal::find($id);

            return view('mods.transfCorresponsal.frmEdit', compact('title', 'route', 'bancos', 'status', 'transfCorresponsal'));

        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }
    }

    public function edit(Request $request)
    {
        try {

            $monto = str_replace(',','',$request->monto);
            $monto = (double)$monto;
            $comision = str_replace(',','',$request->comision);
            $comision = (double)$comision;
            $banco = Cuentas::select('CCUENTA', 'NOMBRECUENTA')
                ->where('CCUENTA',$request->banco_benef)
                ->where('CESTATUSCUENTA','002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $transCorres = transf_corresponsal::find($request->id);
            $transCorres->transfc_cuenta_bco_origen = $request->cuentas;
            $transCorres->transfc_bco_origen = strtoupper($request->nombreOrigen);
            $transCorres->transfc_bco_benef = strtoupper($request->nombreDestino);
            $transCorres->transfc_cuenta_bco_benef = $request->cuentas_benef;
            $transCorres->transfc_concepto = strtoupper($request->concepto);
            $transCorres->transfc_tipo = $request->tipo;
            $transCorres->transfc_moneda = strtoupper($request->moneda);
            $transCorres->transfc_monto = $monto;
            $transCorres->transfc_comision = $comision;
            $transCorres->transfc_coment = $request->comentarios;
            $transCorres->save();

            try {
                $user = Auth::user();
                $aud = new transf_corresponsal_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $transCorres->id;
                $aud->user_name =  $user->nombre.' '.$user->apellido;
                $aud->estatus = $transCorres->estatus;
                $aud->action = 'Edicion';
                $aud->description = 'Edicion de Transaccion corresponsal';
                $aud->save();

            } catch (\Exception $e) {

            }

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

    public function status_view($id)
    {
        try {
            $item = transf_corresponsal::find($id);
            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
            ];

            return view('mods.transfCorresponsal.formStatus', compact('item', 'status'));

        } catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

    //CAMBIO DE ESTATUS DE LA TRANSACCION
    public function status(Request $request)
    {
        try {
            $trx = transf_corresponsal::find($request->id);
            $trx->transfc_status = $request->status;
            if($request->transfc_core_refer){
                $trx->transfc_core_refer =  $request->transfc_core_refer;
            }
            $trx->save();


            try {
                $user = Auth::user();
                $aud = new transf_corresponsal_aud();
                $aud->user_id = $user->id;
                $aud->transferencia_id = $trx->id;
                $aud->user_name = $user->nombre.' '.$user->apellido;
                $aud->estatus = $request->status;
                $aud->action = 'Edicion';
                $aud->description = $request->motivo;
                $aud->save();

            } catch (\Exception $e) {
            }


            return response()->json(["ok" => true]);


        } catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }

    }

    public function historico($id)
    {
        try {
            $histo = transf_corresponsal_aud::where('transferencia_id', $id)->get();
            $title ='Historico de la transferencia CBPCO'. $id;
            $id = $id;
            $status = [
                "Notificado" => "1",
                "En revisión" => "2",
                "Rechazado" => "3",
                "Ejecutado" => "4",
                "Liberado por Banco" => "5",
                "Enviado al core" => "6",
            ];

            $data_status = [];
            foreach ($histo as $datum) {
                foreach ($status as $label => $value)
                    if ($value == $datum->estatus)
                        $data_status[$label] = $value;
            }


            return view('mods.transfCorresponsal.historico', compact('histo', 'title', 'status', 'data_status','id'));

        } catch (\Exception $e) {
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }
    
    public function ver(Fpdf $fpdf, $id){
        try {

            $data = transf_corresponsal::find($id);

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
            $fpdf->Cell(0, 10, utf8_decode("Transferencias Entre Corresponsales  Ref. ". $data->id ), 0, 0, "C");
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
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->transfc_bco_benef)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Cuenta: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode($data->transfc_cuenta_bco_benef), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Banco Corresponsal: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->transfc_bco_benef)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Moneda: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode($data->transfc_moneda), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Monto: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, number_format($data->transfc_monto, 2,',','.'), 0, 0, 'L', 0);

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
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->transfc_bco_origen)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->Cell(40, 8, utf8_decode('Banco originador: '), 0, 0, 'L', 0);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($data->transfc_cuenta_bco_origen)), 0, 0, 'L', 0);
            $fpdf->Ln();
            $fpdf->Cell(40, 8, utf8_decode('Referencia: '), 0, 0, 'L', 0);
            $fpdf->MultiCell(0, 8, utf8_decode($data->transfc_concepto), 0, 'L');
            $fpdf->Ln();

            $fpdf->Output('I', "TransferenciasCorresponsal.pdf", true);
        } catch (\Exception $e) {
            return response()->json(['ok' => false]);
        }
    }

    public function enviar_view($id){
        try {
            $title = 'Enviar Transacicon Incoming al Core Bancario';
            $incoming= transf_corresponsal::find($id);

            return view('mods.transfCorresponsal.frmEnviar', compact('incoming', 'title'));
        }catch (\Exception $e) {
            return response()->json(['ok' => false]);
        }
    }
    public function enviar_corresponsal(Request $request){
        try {
            $incoming= transf_corresponsal::find($request->id);
            if($incoming->transfc_core == 0){
                $response  =  \App\Extentions\UCIRest::transfCorresponsales($request->id);
                return response()->json(['ok'=>true, 'response'=>$response]);

            }else{
                return response()->json(['ok'=>false,'message'=>'Esta transaccion ya fue Ejecutada en el core.']);
            }


        }catch (\Exception $e) {
            return response()->json(['ok' => false]);
        }
    }


}
