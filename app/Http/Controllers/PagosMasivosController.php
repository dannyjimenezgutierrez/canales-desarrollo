<?php

namespace App\Http\Controllers;

use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Extentions\Utils;
use Yajra\DataTables\DataTables;
use App\Models\pm_archivos;
use App\Models\pm_transferencias;
use App\Models\pm_audit;
use App\Models\pm_log_audit;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\Persona;


class PagosMasivosController extends Controller
{


    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public $pdf;
    public function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->middleware('auth');
    }

    public function index()
    {
        try {
            $title = 'Pagos Masivos';
            $description = 'Listado de pagos masivos ';

            return view('mods.pagosMasivos.index', compact('title', 'description'));

        } catch (\Exception $e) {

        }

    }

    public function records(Request $request)
    {
        try {

            $model = pm_archivos::select('*');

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

        }
    }

    public function create_view()
    {
        try {
            $title = 'Nuevo lote de Pago Masivo';
            $description = 'Nuevo lote pagos masivos ';
            $cliente = Clientesacceso::select(DB::raw('*'))->get();

            return view('mods.pagosMasivos.frmNew', compact('title', 'description', 'cliente'));

        } catch (\Exception $e) {
            $this->auditoria('Vista de creacion de las transacciones', $e->getMessage() . ', ' . $e->getLine() . ', ' . $e->getFile());

        }
    }

    public function check(Request $request)
    {
        try {

            $file = $request->file('file');
            $debito = Cuentas::where('CCUENTA', $request->cuenta)
                ->where('CESTATUSCUENTA', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            if ($debito == null) {
                throw new \Exception('La cuenta numero ' . $request->cuenta . ' no existe en el core', 500);
            }

            $cuentaDebit = $debito->ccuenta;
            $usuarioDebit = $debito->nombrecuenta;
            $moneda = $debito->cmoneda;

            if ($file) {

                $filename = $file->getClientOriginalName();
                $tempPath = $file->getRealPath();

                $data = [];
                $fila = 2;

                if (($gestor = fopen($tempPath, "r")) !== FALSE) {

                    while (($datos = fgetcsv($gestor, 1000, ";")) !== FALSE) {

                        if ($fila > 1) {
                            $numero = count($datos);
                            if ($numero == 4) {
                                $cuenta = trim($datos[0]);
                                $cuentaBnca = trim($datos[1]);
                                $monto = trim($datos[2]);
                                $concepto = trim($datos[3]);
                                array_push($data, [
                                    'cuenta' => $cuenta,
                                    'cuentaBancamiga' => $cuentaBnca,
                                    'monto' => $monto,
                                    'concepto' => $concepto
                                ]);
                            }
                        }
                        $fila++;
                    }
                    fclose($gestor);
                }
            }

            if (count($data) <= 0) {
                throw new \Exception('Ha ocurrido un error en la importacion del lote, Porfavor verificar que los campos esten completados', 500);
            }

            //Verificacion de las cuentas.
            $transacciones = [];
            $error = [];
            $montoTotal = 0;
            $i = 1;
            foreach ($data as $d) {
                try {
                    $cuenta = Cuentas::where('CCUENTA', $d['cuenta'])
                        ->where('CESTATUSCUENTA', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();
                } catch (\Exception $e) {
                }
                if ($cuenta == null) {
                    $error = [$i];
                    array_push($transacciones, [
                        'fila' => $i,
                        'error' => 'la cuenta ' . $d['cuenta'] . ' no existe',
                        'cuenta' => $d['cuenta'],
                        'cuentaBancamiga' => $d['cuentaBancamiga'],
                        'monto' => $d['monto'],
                        'concepto' => $d['concepto'],
                    ]);
                    array_push($error, [
                        'fila' => $i,
                        'error' => 'la cuenta ' . $d['cuenta'] . ' no existe',
                        'cuenta' => $d['cuenta'],
                        'cuentaBancamiga' => $d['cuentaBancamiga'],
                        'monto' => $d['monto'],
                        'concepto' => $d['concepto'],
                    ]);
                } else {
                    array_push($transacciones, [
                        'fila' => $i,
                        'error' => null,
                        'cuenta' => $d['cuenta'],
                        'cuentaBancamiga' => $d['cuentaBancamiga'],
                        'monto' => $d['monto'],
                        'concepto' => $d['concepto'],
                    ]);
                }
                $montoTotal = $montoTotal + $d['monto'];
                $i++;
            }

            $title = 'Revision precargado de lote';

            return view('mods.pagosMasivos.frmCheck', compact('title', 'file', 'transacciones', 'data', 'error', 'montoTotal', 'cuentaDebit', 'usuarioDebit', 'moneda', 'request', 'filename'));
        } catch (\Exception $e) {
            $this->auditoria('Vista de Revision de las transacciones', $e->getMessage() . ', ' . $e->getLine() . ', ' . $e->getFile());
        }
    }


    public function create(Request $request)
    {
        try {

            $data = json_decode($request->data, true);

            $user = Auth::user();
            $filename = $request->filename;
            $monto_total = str_replace(',','', $request->monto_total);
            try {
                $debito = Cuentas::where('CCUENTA', $request->cuenta)
                    ->where('CESTATUSCUENTA', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
            } catch (\Exception $e) {
            }

            //Creacion del lote.
            try {
                $lote = new pm_archivos();
                $lote->usuario = $user->nombre . ' ' . $user->apellido;
                $lote->usuario_id = $user->id;
                $lote->cuenta_debito = $request->cuenta;
                $lote->cliente_debito = $debito->nombrecuenta;
                $lote->nombre_archivo = $filename;
                $lote->estatus_id = 1;
                $lote->estatus = 'Registrado';
                $lote->monto_total = (double)$monto_total;
                $lote->save();
            } catch (\Exception $e) {
                $this->auditoria('Creacion de Lote', $e->getMessage() . ', ' . $e->getLine() . ', ' . $e->getFile());
            }

            //Creacion de las transacciones.

            foreach ($data as $d) {
                try {
                    $cuenta = Cuentas::where('CCUENTA', $d['cuenta'])
                        ->where('CESTATUSCUENTA', '002')
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();
                    $trx = new pm_transferencias();
                    $trx->numero_lote = $lote->id;
                    $trx->cod_cli_debit = $debito->cpersona_cliente;
                    $trx->cuenta_debito = $debito->ccuenta;
                    $trx->cliente_debito = $debito->nombrecuenta;
                    $trx->cod_cli_credit = $cuenta->cpersona_cliente;
                    $trx->cuenta_credito = $cuenta->ccuenta;
                    $trx->cliente_credito = $cuenta->nombrecuenta;
                    $trx->cuenta_bancamiga = $d['cuentaBancamiga'];
                    $trx->monto = (double)$d['monto'];
                    $trx->estatus_id = 1;
                    $trx->estatus = 'Registrada';
                    $trx->concepto = $d['concepto'];
                    $trx->comentarios = 'registrada';
                    $trx->save();

                } catch (\Exception $e) {
                    $this->auditoria('Creacion de las transacciones', $e->getMessage() . ', ' . $e->getLine() . ', ' . $e->getFile());
                }
            }

            $this->log_audit('Creacion de lote', 'Creacion de lote numero: '.  $lote->id, $lote->id);

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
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
                ->whereIn('cestatuscuenta', ['002'])
                ->where('FHASTA', Utils::FNCFHASTA())
                ->whereNotIn('cproducto', ['121', '122', '123', '124'])
                ->get();

            $info = [
                'cuentas' => $cuentas
            ];

            return response()->json(["ok" => true, 'information' => $info]);

        } catch (\Exception $e) {
            return response()->json(["ok" => true, 'message' => $e->getMessage()]);
        }
    }

    public function process_view($id)
    {
        try {
            $lote = pm_archivos::find($id);
            $trx = pm_transferencias::where('numero_lote', $id)->get();
            $title = 'Procesar el lote';
            $montoTotal = 0;
            $debito = Cuentas::where('CCUENTA', $lote->cuenta_debito)
                ->where('CESTATUSCUENTA', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();
            foreach ($trx as $t) {
                $montoTotal = $montoTotal + $t->monto;
            }

            return view('mods.pagosMasivos.process', compact('title', 'lote', 'trx', 'montoTotal', 'debito'));

        } catch (\Exception $e) {
        }

    }

    public function process(Request $request)
    {
        $lote = pm_archivos::find($request->lote);
        $error = [];
        try {
            $trx = pm_transferencias::where('numero_lote', $request->lote)->get();

            foreach ($trx as $t) {
                //Pago de transacciones automaticas
                try {
                    \App\Extentions\UCIRest::makeInternalTransfer($t->cuenta_debito, $t->cuenta_credito, $t->monto, $t->concepto);
                    $t->estatus_id = 2;
                    $t->estatus = 'Procesada';
                    $t->comentarios = 'Procesada correctamente.';
                    $t->fecha_proceso = Carbon::now()->format('Y-m-d');
                    $t->save();
                } catch (\Exception $e) {
                    $error = [
                        'transccion' => $trx->id,
                        'cuenta' => $trx->cuenta_credito,
                        'monto' => $trx->monto,
                    ];

                    $this->auditoria('Error en el proceso de lote / transaccion automatica', $e->getMessage());
                    $t->estatus_id = 3;
                    $t->estatus = 'No Procesada';
                    $t->fecha_proceso = Carbon::now()->format('Y-m-d');
                    $t->comentarios = 'Error al procesar esta transacion.';
                    $t->save();
                }
            }
            $error = count($error);

            if($error > 0){
                $lote->estatus_id = 4;
                $lote->estatus = 'Procesado con Error';
            }else{
                $lote->estatus_id = 2;
                $lote->estatus = 'Procesado';
            }

            $lote->save();

            $this->log_audit('Procesado de lote', 'Lote proicesado con el status: '.  $lote->estatus, $lote->id);

            return response()->json(['ok' => true, 'error' => $error]);

        } catch (\Exception $e) {
            $this->auditoria('Error en el proceso de lote', $e->getMessage() . ' / ' . $e->getLine(), $lote->id);
            $lote->estatus_id = 3;
            $lote->estatus = 'No Procesada';
            $lote->save();
            return response()->json(['ok' => false, 'message' => 'Error en el proceso de lote']);
        }
    }

    public function rechazar_view ($id){

        try {
            $lote = pm_archivos::find($id);
            $trx = pm_transferencias::where('numero_lote', $id)->get();
            $title = 'Rechazar el lote';
            $montoTotal = 0;
            foreach ($trx as $t) {
                $montoTotal = $montoTotal + $t->monto;
            }

            return view('mods.pagosMasivos.rechazo', compact('title', 'lote', 'trx', 'montoTotal'));

        } catch (\Exception $e) {
        }

    }

    public function rechazar (Request $request){

        try {
            $lote = pm_archivos::find($request->lote);
            $lote->estatus_id = 3;
            $lote->estatus = 'Rechazado';
            $lote->save();
            $this->log_audit('Rechazo de lote', 'Lote Rechazado '. $lote->id);
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $this->auditoria('Error en el Rechazo de lote', $e->getMessage() . ' / ' . $e->getLine());
            return response()->json(['ok' => false, 'message' => 'Error en el Rechazo de lote']);
        }

    }

    public function reporte(Fpdf $fpdf, $id)
    {
        try {
            $lote = pm_archivos::find($id);
            $debito = Cuentas::where('CCUENTA', $lote->cuenta_debito)
                ->where('CESTATUSCUENTA', '002')
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $moneda = $debito->cmoneda;

            $trx = pm_transferencias::where('numero_lote', $id)->get();
            $montoTotal = 0;



            $fpdf->AddPage('l');
            $fpdf->SetAutoPageBreak(true, 20);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);
            $font = 'Arial';

            $fpdf->SetFont($font, 'B', 12);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(30);

            $fpdf->SetFont($font, 'B', 18);
            $fpdf->Cell(0, 10, utf8_decode("Reporte de Lote No. 000".$lote->id), 0, 0, "C");
            $fpdf->Ln(13);
            $fpdf->Cell(0, 8, '', 'T', 0, "C");
            $fpdf->Ln();



            $fpdf->SetFillColor(8, 54, 103);


            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Cell(50, 8, strtoupper(utf8_decode('Nombre Cliente Debito: ')), 0, 0, 'L', 0);
            $fpdf->SetFont($font, '', 10);
            $fpdf->Cell(0, 8, utf8_decode(strtoupper($lote->cliente_debito)), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Cell(50, 8, strtoupper(utf8_decode('Cuenta Cliente Debito: ')), 0, 0, 'L', 0);
            $fpdf->SetFont($font, '', 10);
            $fpdf->Cell(0, 8, '...'.substr($lote->cuenta_debito,-4), 0, 0, 'L', 0);
            $fpdf->Ln();

            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Cell(50, 8, strtoupper(utf8_decode('Moneda de la cuenta: ')), 0, 0, 'L', 0);
            $fpdf->SetFont($font, '', 10);
            $fpdf->Cell(0, 8, strtoupper($moneda) ,0, 0, 'L', 0);
            $fpdf->Ln();


            $fpdf->ln();
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);
            $fpdf->SetFont($font, 'B', 9);
            $fpdf->Cell(85,8 , strtoupper(utf8_decode("Cliente")), 1, 0, "C",1);
            $fpdf->Cell(40,8 , strtoupper(utf8_decode("Cuenta")), 1, 0, "C",1);
            $fpdf->Cell(40,8 , strtoupper(utf8_decode("Cuenta Bancamiga")), 1, 0, "C",1);
            $fpdf->Cell(40,8 , strtoupper(utf8_decode("Monto")), 1, 0, "C",1 );
            $fpdf->Cell(0,8 , strtoupper(utf8_decode("Concepto")), 1, 0, "C",1);
            $fpdf->ln();

            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont($font, '', 8);

            foreach ($trx as $t){
                $fpdf->Cell(85, 8, utf8_decode(strtoupper($t->cliente_credito)), 1, 0, 'C', 0);
                $fpdf->Cell(40, 8, '...'.substr($t->cuenta_credito,-4), 1, 0, 'C', 0);
                $fpdf->Cell(40, 8, '...'.substr($t->cuenta_bancamiga,-4), 1, 0, 'C', 0);
                $fpdf->Cell(40, 8, number_format($t->monto,2), 1, 0, 'C', 0);
                $fpdf->Cell(0, 8, substr(utf8_decode($t->concepto), 0, 40), 1, 0, 'C', 0);
                $fpdf->Ln();


                if ($fpdf->GetY() >= 180) {
                    $fpdf->AddPage('l');
                    $fpdf->SetAutoPageBreak(true, 20);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo-new.png'), 5, 0, 80);
                    $font = 'Arial';

                    $fpdf->SetFont($font, 'B', 12);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(30);

                    $fpdf->SetFont($font, 'B', 18);
                    $fpdf->Cell(0, 10, utf8_decode("Reporte de Lote No. 000".$lote->id), 0, 0, "C");
                    $fpdf->Ln(13);
                    $fpdf->Cell(0, 8, '', 'T', 0, "C");
                    $fpdf->Ln();

                    $fpdf->ln();
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);
                    $fpdf->SetFont($font, 'B', 9);
                    $fpdf->Cell(85,8 , strtoupper(utf8_decode("Cliente")), 1, 0, "C",1);
                    $fpdf->Cell(40,8 , strtoupper(utf8_decode("Cuenta")), 1, 0, "C",1);
                    $fpdf->Cell(40,8 , strtoupper(utf8_decode("Cuenta Bancamiga")), 1, 0, "C",1);
                    $fpdf->Cell(40,8 , strtoupper(utf8_decode("Monto")), 1, 0, "C",1 );
                    $fpdf->Cell(0,8 , strtoupper(utf8_decode("Concepto")), 1, 0, "C",1);
                    $fpdf->ln();

                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->SetFont($font, '', 9);

                }


                $montoTotal =$montoTotal + $t->monto;
            }
            $fpdf->Cell(85,8 , '', 0, 0, "C",0);
            $fpdf->Cell(40,8 , strtoupper(utf8_decode("Monto Total: ")), 1, 0, "C",0);
            $fpdf->Cell(40,8 , number_format($montoTotal, 2), 1, 0, "C",0 );
            $fpdf->Cell(0,8 , '', 0, 0, "C",0);





            $fpdf->Output('', "Reporte_De_lote.pdf", true);

        } catch (\Exception $e) {
        }
    }

    public function ver_historico($id){
        try {
            $title = 'Historico de Lote';
            $audit = pm_log_audit::where('lote',$id)->get();

            return view('mods.pagosMasivos.historico', compact('title', 'audit', 'id'));
        } catch (\Exception $e) {
        }
    }

    private function auditoria($title = null, $description = null)
    {
        try {
            $user = Auth::user();
            $audit = new pm_audit();
            $audit->user_id = $user->id;
            $audit->usuario = $user->nombre. ' '.$user->apellido;
            $audit->title = $title;
            $audit->description = $description;
            $audit->save();

        } catch (\Exception $e) {
        }
    }


    private function log_audit($title = null, $description = null, $lote=null, $trx= null)
    {
        try {
            $user = Auth::user();
            $audit = new pm_log_audit();
            $audit->user_id = $user->id;
            $audit->usuario = $user->nombre. ' '.$user->apellido;
            $audit->lote = $lote;
            $audit->transaccion = $trx;
            $audit->title = $title;
            $audit->accion = $description;
            $audit->save();

        } catch (\Exception $e) {
        }
    }



}
