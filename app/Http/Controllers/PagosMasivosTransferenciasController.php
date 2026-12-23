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


class PagosMasivosTransferenciasController extends Controller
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
            $title = 'Transferencias de Pagos Masivos';
            $description = 'Listado de Transferencias de pagos masivos ';

            return view('mods.pagosMasivos.transferencia.index', compact('title', 'description'));

        } catch (\Exception $e) {

        }

    }

    public function records(Request $request)
    {
        try {

            $model = pm_transferencias::select('*');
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

    public function repor_view()
    {
        try {
            $title = 'Movimientos de Pagos Masivos';
            $description = 'Listado de Movimientos de pagos masivos ';
            $lotes = pm_archivos::all();

            return view('mods.pagosMasivos.transferencia.reporte_tranfer', compact('title', 'description', 'lotes'));

        } catch (\Exception $e) {

        }
    }

    public function reporte($lote, $tipoTran, $tipoDoc, Fpdf $fpdf)
    {
        try {
            if ($tipoTran == 'T') {
                $transfer = pm_transferencias::where('numero_lote', $lote)->get();
            } else {
                $transfer = pm_transferencias::where('numero_lote', $lote)->where('estatus_id', $tipoTran)->get();
            }

            if ($tipoDoc == 'PDF') {

                $lote = pm_archivos::find($lote);
                $debito = Cuentas::where('CCUENTA', $lote->cuenta_debito)
                    ->where('CESTATUSCUENTA', '002')
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                $moneda = $debito->cmoneda;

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
                $fpdf->Cell(0, 10, utf8_decode("Reporte de Transacciones del Lote No. 000" . $lote->id), 0, 0, "C");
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
                $fpdf->Cell(0, 8, '...' . substr($lote->cuenta_debito, -4), 0, 0, 'L', 0);
                $fpdf->Ln();

                $fpdf->SetFont($font, 'B', 10);
                $fpdf->Cell(50, 8, strtoupper(utf8_decode('Moneda de la cuenta: ')), 0, 0, 'L', 0);
                $fpdf->SetFont($font, '', 10);
                $fpdf->Cell(0, 8, strtoupper($moneda), 0, 0, 'L', 0);
                $fpdf->Ln();


                $fpdf->ln();
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(85, 8, strtoupper(utf8_decode("Cliente")), 1, 0, "C", 1);
                $fpdf->Cell(40, 8, strtoupper(utf8_decode("Cuenta")), 1, 0, "C", 1);
                $fpdf->Cell(40, 8, strtoupper(utf8_decode("Cuenta Bancamiga")), 1, 0, "C", 1);
                $fpdf->Cell(40, 8, strtoupper(utf8_decode("Monto")), 1, 0, "C", 1);
                $fpdf->Cell(30, 8, strtoupper(utf8_decode("Estatus")), 1, 0, "C", 1);
                $fpdf->Cell(0, 8, strtoupper(utf8_decode("Concepto")), 1, 0, "C", 1);
                $fpdf->ln();

                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont($font, '', 8);

                foreach ($transfer as $t) {
                    $fpdf->Cell(85, 8, utf8_decode(strtoupper($t->cliente_credito)), 1, 0, 'C', 0);
                    $fpdf->Cell(40, 8, '...' . substr($t->cuenta_credito, -4), 1, 0, 'C', 0);
                    $fpdf->Cell(40, 8, '...' . substr($t->cuenta_bancamiga, -4), 1, 0, 'C', 0);
                    $fpdf->Cell(40, 8, number_format($t->monto, 2), 1, 0, 'C', 0);
                    $fpdf->Cell(30, 8, utf8_decode($t->estatus), 1, 0, 'C', 0);
                    $fpdf->Cell(0, 8, substr(utf8_decode($t->concepto), 0, 17), 1, 0, 'C', 0);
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
                        $fpdf->Cell(0, 10, utf8_decode("Reporte de Lote No. 000" . $lote->id), 0, 0, "C");
                        $fpdf->Ln(13);
                        $fpdf->Cell(0, 8, '', 'T', 0, "C");
                        $fpdf->Ln();

                        $fpdf->ln();
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);
                        $fpdf->SetFont($font, 'B', 9);
                        $fpdf->Cell(85, 8, strtoupper(utf8_decode("Cliente")), 1, 0, "C", 1);
                        $fpdf->Cell(40, 8, strtoupper(utf8_decode("Cuenta")), 1, 0, "C", 1);
                        $fpdf->Cell(40, 8, strtoupper(utf8_decode("Cuenta Bancamiga")), 1, 0, "C", 1);
                        $fpdf->Cell(40, 8, strtoupper(utf8_decode("Monto")), 1, 0, "C", 1);
                        $fpdf->Cell(30, 8, strtoupper(utf8_decode("Estatus")), 1, 0, "C", 1);
                        $fpdf->Cell(0, 8, strtoupper(utf8_decode("Concepto")), 1, 0, "C", 1);
                        $fpdf->ln();

                        $fpdf->SetTextColor(0, 0, 0);
                        $fpdf->SetFont($font, '', 9);

                    }

                    $montoTotal = $montoTotal + $t->monto;
                }
                $fpdf->Cell(85, 8, '', 0, 0, "C", 0);
                $fpdf->Cell(40, 8, strtoupper(utf8_decode("Monto Total: ")), 1, 0, "C", 0);
                $fpdf->Cell(40, 8, number_format($montoTotal, 2), 1, 0, "C", 0);
                $fpdf->Cell(0, 8, '', 0, 0, "C", 0);


                $fpdf->Output('', "Reporte_De_lote.pdf", true);

            } else {


                $lote = pm_archivos::find($lote);
//                $debito = Cuentas::where('CCUENTA', $lote->cuenta_debito)
//                    ->where('CESTATUSCUENTA', '002')
//                    ->where('FHASTA', Utils::FNCFHASTA())
//                    ->first();
//
//                $moneda = $debito->cmoneda;
                $moneda = 'USD';

                $today = Carbon::now();

                $montoTotal = 0;
                $tmp = "";
                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
                $tmp .= sprintf("<th>$today</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>REPORTE DE MOVIMIENTOS DE LOTE: 000$lote->id</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Cliente Debito</th>");
                $tmp .= sprintf("<th>$lote->cliente_debito</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Cuenta Debito</th>");
                $tmp .= sprintf("<th>$lote->cuenta_debito</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Moneda</th>");
                $tmp .= sprintf("<th>$moneda</th>");
                $tmp .= sprintf("</tr>");


                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Fecha PROCESADO</th>");
                $tmp .= sprintf("<th>Cliente</th>");
                $tmp .= sprintf("<th>Cuenta </th>");
                $tmp .= sprintf("<th>Cuenta Bancamiga </th>");
                $tmp .= sprintf("<th>Monto </th>");
                $tmp .= sprintf("<th>Estatus </th>");
                $tmp .= sprintf("<th>Concepto </th>");
                $tmp .= sprintf("</tr>");

                foreach ($transfer as $t) {
                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td>$t->fecha_proceso</td>");
                    $tmp .= sprintf("<td>$t->cliente_credito</td>");
                    $tmp .= sprintf("<td> $t->cuenta_credito</td>");
                    $tmp .= sprintf("<td> $t->cuenta_bancamiga</td>");
                    $tmp .= sprintf("<td> ". number_format($t->monto, 2)."</td>");
                    $tmp .= sprintf("<td> $t->estatus</td>");
                    $tmp .= sprintf("<td> $t->concepto</td>");
                    $tmp .= sprintf("</tr>");

                    $montoTotal = $montoTotal + $t->monto;
                }

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th></th>");
                $tmp .= sprintf("<th></th>");
                $tmp .= sprintf("<th> </th>");
                $tmp .= sprintf("<th> Monto Total Procesado </th>");
                $tmp .= sprintf("<th>".number_format($montoTotal, 2)." </th>");
                $tmp .= sprintf("<th> </th>");
                $tmp .= sprintf("<th> </th>");
                $tmp .= sprintf("</tr>");

                header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                header("Content-Disposition: attachment; filename=" . __('Reporte_de_Movimientos') . ".xls");  //File name extension was wrong
                header("Expires: 0");
                header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                header("Cache-Control: private", false);
                echo "<table border='1'>$tmp</table>";


            }


        } catch (\Exception $e) {

        }
    }


    private function auditoria($title = null, $description = null)
    {
        try {
            $user = Auth::user();
            $audit = new pm_audit();
            $audit->user_id = $user->id;
            $audit->usuario = $user->nombre . ' ' . $user->apellido;
            $audit->title = $title;
            $audit->description = $description;
            $audit->save();

        } catch (\Exception $e) {
        }
    }


    private function log_audit($title = null, $description = null, $lote = null, $trx = null)
    {
        try {
            $user = Auth::user();
            $audit = new pm_log_audit();
            $audit->user_id = $user->id;
            $audit->usuario = $user->nombre . ' ' . $user->apellido;
            $audit->lote = $lote;
            $audit->transaccion = $trx;
            $audit->title = $title;
            $audit->accion = $description;
            $audit->save();

        } catch (\Exception $e) {
        }
    }


}
