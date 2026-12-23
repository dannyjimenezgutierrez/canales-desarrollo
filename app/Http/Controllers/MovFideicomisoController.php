<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\CuentaFideicomisoCliente;
use App\Models\HistorialCuentaFideicomisoCliente;
use App\Models\movimientos_fideicomiso;
use App\Models\NombreCuentaFideicomiso;
use App\Models\Persona;
use App\Models\exception_logs;
use App\User;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class MovFideicomisoController extends Controller
{

    public function index(){
        try {
            $title = 'Gestión de Movimientos de cuentas - Fideicomiso';
            $description = "Gestión de Movimientos de cuentas";
            $user = Auth::user();

            return view(
                'mods.cuentas_fideicomiso.movimientos.index',
                compact(
                    'title',
                    'description',
                    'user'
                )
            );

        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error index', 'Error en el index:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function records()
    {
        try {
            $model= movimientos_fideicomiso::all();
            return DataTables::of($model)->make();
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error records', 'Error en el records:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function crear_view(){
        try {
            $title = 'Creacion de nuevo movimiento';
            $route = route('movfideicomiso.crear');
            $cuentas = CuentaFideicomisoCliente::whereIn('estado_cuenta', ['activa', 'bloqueada'])->with('persona')->get();
            $user = Auth::user();
            Utils::MakeLog("MovFideicomiso", 'Creacion', 'Ingreso al modulo de creacion de movimientos fideicomsio ', $user->id);
            return view('mods.cuentas_fideicomiso.movimientos.form', compact('title', 'user', 'route', 'cuentas'));
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error crear_view', 'Error al ingresar a la vista de creacion:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }
    public function crear(Request $request){
        try {
            $cuentas = CuentaFideicomisoCliente::where('cta_ccuenta',$request->cliente)->with('persona')->first();
            $monto=str_replace(',','',$request->monto);
            $monto= floatval($monto);

            if($request->moneda != $cuentas->divisa){
                throw new \Exception("La moneda seleccionada no coincide con la moneda de la cuenta seleccionada");
            }

            //Calculo de nuevo saldo luego de agregar el movimiento
            if($request->tipo == "C"){
                $saldo = $cuentas->monto +$monto;
            }else{
                $saldo = $cuentas->monto - $monto;
                if($saldo < 0){
                    throw new \Exception("EL monto a transferir sobregira la cuenta ");
                }
            }

            $mov = new movimientos_fideicomiso();
            $mov->usuario_id=$cuentas->cod_cli;
            $mov->cuenta_id=$cuentas->id;
            $mov->cuenta_fide=$cuentas->cta_ccuenta;
            $mov->usuario_nombre=$cuentas->persona->nombrelegal;
            $mov->tipo=$request->tipo;
            $mov->moneda=$request->moneda;
            $mov->monto=$monto;
            $mov->fecha_mov=$request->fecha;
            $mov->saldo_anterior = $cuentas->monto;
            $mov->descripcion = $request->descripcion;
            $mov->created_by = Auth::user()->id;
            $mov->save();

            $cuentas->monto=$saldo;
            $cuentas->save();

            Utils::MakeLog("MovFideicomiso", 'Creacion', "El usuario creo un nuevo movimiento de: {$monto} para el usuario : {$cuentas->persona->nombrelegal} ", Auth::user()->id);
            return response()->json(['ok'=>true], 200);
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error crear', 'Error al ingresar a la vista de creacion:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            return response()->json(['ok'=>false, 'msg'=>$e->getMessage()]);
        }
    }

    public function cuentas($id)
    {
        try {
            $user = Auth::user();
            $cuentas = CuentaFideicomisoCliente::where('cod_cli',$id)->get();
            return response()->json(["ok" => true, 'cuentas' => $cuentas]);
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error records', 'Error en el records:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            return response()->json(['ok'=>false]);
        }
    }

    public function historicoMovimiento($cuentaId){

        try{
            $cuentaFideicomiso = CuentaFideicomisoCliente::where('id',$cuentaId)->first();
            if(is_null($cuentaFideicomiso)){
                throw new \Exception("La cuenta de fideicomiso seleccionada no existe");
            }

            $movimientos = movimientos_fideicomiso::where('cuenta_id', $cuentaId)->orderBy('created_at', 'desc')->get();

            $tpersona = DB::connection("oracle")->select('
                SELECT PER.CPERSONA as acceso_cod_cli, PER.NOMBRELEGAL as acceso_nombres, PER.IDENTIFICACION as identificacion
                FROM TPERSONA PER
                INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA AND
                                    CU.FHASTA = FNCFHASTA() AND CU.CCUENTA LIKE \'4%\' AND CU.CESTATUSCUENTA = \'002\'
                WHERE PER.FHASTA = FNCFHASTA()
                AND PER.CPERSONA = '.$cuentaFideicomiso->cod_cli.'
                GROUP BY PER.CPERSONA, PER.NOMBRELEGAL, PER.IDENTIFICACION
            ');

            Utils::MakeLog("MovFideicomiso", 'Listar movimientos de cuenta de fideicomiso', "Ingreso al modulo de visualización de movimientos de la cuenta de fideicomiso ID {$cuentaId}", Auth::user()->id);

            $title = "Histórico de Movimientos";
            // return view('mods.cuentas_fideicomiso.movimientos.listMovimientosByCuenta', compact('title', 'cuentaFideicomiso', 'movimientos', 'tpersona'));
            return view('mods.cuentas_fideicomiso.movimientos.listMovimientosByCuenta')
                ->with([
                    'title' => $title, 
                    'cuentaFideicomiso' => $cuentaFideicomiso, 
                    'movimientos' => $movimientos, 
                    'tpersona' => isset($tpersona[0])? $tpersona[0] : null
                ]);

        } catch (\Exception $e) {
            Utils::MakeLog("MovFideicomiso", 'Error modal de histórico de movimientos', 'Error al ingresar a la vista de histórico de movimientos:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function recordsByCuenta($cuentaId)
    {
        try {
            $cuentaFideicomiso = CuentaFideicomisoCliente::where('id',$cuentaId)->first();
            if(is_null($cuentaFideicomiso)){
                throw new \Exception("La cuenta de fideicomiso seleccionada no existe");
            }

            $model= movimientos_fideicomiso::where('cuenta_id', $cuentaId)
                ->get();
            return DataTables::of($model)
            ->addColumn('fecha_mov_date', function($movimiento) {
                $fecha_mov = Carbon::createFromFormat('Y-m-d', $movimiento->fecha_mov);
                return $fecha_mov->format('d/m/Y');
            })
            ->addColumn('created_at_date', function($movimiento) {
                return $movimiento->created_at->format('d/m/Y');
            })
            ->addColumn('created_at_time', function($movimiento) {
                return $movimiento->created_at->format('h:i A');
            })
            ->addColumn('created_by_user', function($movimiento) {
                $user = User::where('id', $movimiento->created_by)->first();
                return !is_null($user) ? $user->email : null;
            })
            ->addColumn('created_by_nombre', function($movimiento) {
                $user = User::where('id', $movimiento->created_by)->first();
                return !is_null($user) ? "{$user->nombre} {$user->apellido}" : null;
            })
            ->make();
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error records by cuenta seleccionada', 'Error en el records:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function reporteHistoricoView(){
        try{

            return view('mods.cuentas_fideicomiso.movimientos.reporteMovimientos');
        }catch(\Exception $e){
            Utils::MakeLog("MovFideicomiso", 'Error cargar vista reporte movimiento cuentas fideicomiso', 'Error al intentar levantar la modal:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('Error en el servidor');
        }
    }

    public function reporteHistoricoOutput(fpdf $fpdf, Request $request)
    {
        try {

            $filtros = [];

            try {
                $desde = Carbon::createFromFormat('d-m-Y', $request->d);
                $desde->setTime(00, 00, 00);
                $filtros['fecha_desde'] = "Desde: ".$desde->format('d/m/Y');
            } catch (\Exception $e) {
                $desde = Carbon::now();
            }

            try {
                $hasta = Carbon::createFromFormat('d-m-Y', $request->h);
                $hasta->setTime(23, 59, 59);
                $filtros['fecha_hasta'] = "Hasta ".$hasta->format('d/m/Y');
            } catch (\Exception $e) {
                $hasta = Carbon::now();
            }

            $dataReport = movimientos_fideicomiso::whereBetween('fecha_mov', [$desde->toDateString(), $hasta->toDateString()]);
            if($request->tipoOperacion && in_array($request->tipoOperacion, ['C', 'D'])){
                $dataReport = $dataReport->where('tipo', $request->tipoOperacion);
                switch($request->tipoOperacion){
                    case "D": $filtros['tipo'] = "Tipo: Débito"; break;
                    case "C": case "I": $filtros['tipo'] = "Tipo: Crédito"; break;
                    default: break;
                }
            }
            if($request->tipoMoneda && in_array($request->tipoMoneda, ['USD', 'EUR'])){
                $filtros['moneda'] = "Moneda: ".$request->tipoMoneda;
                $dataReport = $dataReport->where('moneda', $request->tipoMoneda);
            }
            $dataReport = $dataReport->get();

            // formatos y datos especificios
            foreach($dataReport as $dr){
                $dr->fecha_mov = Carbon::createFromFormat('Y-m-d', $dr->fecha_mov)->format('d/m/Y');
                $dr->created_at_date = $dr->created_at->format('d/m/Y');
                $dr->created_at_time = $dr->created_at->format('h:i A');
                if($dr->created_by){
                    $user = User::where('id', $dr->created_by)->first();
                    $dr->created_by_user = !is_null($user) ? $user->email : null;
                    $dr->created_by_nombre = !is_null($user) ? "{$user->nombre} {$user->apellido}" : null;
                }
            }

            $tipo = $request->tipoDoc ?? 'PDF';

            if ($tipo == 'PDF') {

                $font = 'Arial';
                $h = 9;
                $dataCellHeight = 9;
                $h1 = 6;
                $font_sm = 8;
                $font_bg = 14;

                $fpdf->AddPage('L');
                $fpdf->SetAutoPageBreak(false);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                $fpdf->SetFont($font, '', 7);
                $fpdf->SetFont($font, 'B', 12);
                $fpdf->setY(10);
                $fpdf->Cell(0, 10, Carbon::now()->format('d/m/Y h:i a'), 0, 0, 'R');

                $fpdf->setY(35);
                $fpdf->SetFont($font, 'B', 15);
                $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper("Reporte de histórico de movimientos cuenta de fideicomiso")), 0, 0, "C");
                $fpdf->setY(40);

                $headFechaWidth = 16;
                $headClienteWidth = 70;
                $headNroCuentaWidth = 23;
                $headMontoWidth = 30;
                $headMonedaWidth = 12;
                $headTipoWidth = 15;
                $headDescripcionWidth = 107;

                $fpdf->ln();
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->SetFont($font, 'B', 9);

                if(count($filtros) > 0){
                    $leyendaFiltros = "";
                    $iter = 0;
                    foreach($filtros as $f){
                        $leyendaFiltros .= $iter > 0 ? ". " : "";
                        $leyendaFiltros .= $f;
                        $iter++;
                    }
                    $fpdf->MultiCell(0, $h, utf8_decode($leyendaFiltros), 1, "L", true);
                }

                $fpdf->ln();
                $fpdf->SetFont($font, 'B', 10);
                $fpdf->SetFillColor(224, 224, 224);
                $fpdf->SetTextColor(0, 0, 0);

                $fpdf->Cell($headFechaWidth, $h, utf8_decode(mb_strtoupper("Fecha")), 1, 0, "C", 1);
                $fpdf->Cell($headClienteWidth, $h, utf8_decode(mb_strtoupper("Cliente")), 1, 0, "L", 1);
                $fpdf->Cell($headNroCuentaWidth, $h, utf8_decode(mb_strtoupper("Cuenta")), 1, 0, "C", 1);
                $fpdf->Cell($headMontoWidth, $h, utf8_decode(mb_strtoupper("Monto")), 1, 0, "C", 1);
                $fpdf->Cell($headMonedaWidth, $h, utf8_decode(mb_strtoupper("Mon.")), 1, 0, "C", 1);
                $fpdf->Cell($headTipoWidth, $h, utf8_decode(mb_strtoupper("Tipo")), 1, 0, "C", 1);
                $fpdf->Cell($headDescripcionWidth, $h, utf8_decode(mb_strtoupper("Descripción")), 1, 0, "L", 1);

                $fpdf->ln();

                $fpdf->SetTextColor(0, 0, 0);
                foreach ($dataReport as $r) {

                    $fpdf->SetFont($font, '', 7);
                    $fpdf->Cell($headFechaWidth, $dataCellHeight, utf8_decode(mb_strtoupper($r->fecha_mov)), 1, 0, "C");
                    $fpdf = $this->truncateTextInCell($fpdf, $headClienteWidth, $dataCellHeight, utf8_decode(mb_strtoupper($r->usuario_nombre)), 1, 0,"L");
                    $fpdf->Cell($headNroCuentaWidth, $dataCellHeight, utf8_decode(mb_strtoupper($r->cuenta_fide)), 1, 0, "C");

                    $fpdf->Cell(
                        $headMontoWidth, $dataCellHeight, 
                        utf8_decode(isset($r->monto) ? (strlen(number_format($r->monto, 2)) > 20 ? substr(number_format($r->monto, 2), 0, 20) . '...' : number_format($r->monto, 2)) : ''), 1, 0, 'R', 0
                    );
                    $fpdf->Cell(
                        $headMonedaWidth, $dataCellHeight, 
                        utf8_decode(mb_strtoupper($r->moneda)), 
                        1, 0, "C"
                    );
                    
                    $tipoMovimiento = "";
                    switch($r->tipo){
                        case "D": $tipoMovimiento = "débito"; break;
                        case "C": case "I": $tipoMovimiento = "crédito"; break;
                        default: break;
                    }
                    
                    $fpdf->Cell(
                        $headTipoWidth, $dataCellHeight, 
                        utf8_decode(mb_strtoupper($tipoMovimiento, 'UTF-8')), 
                        1, 0, "C"
                    );

                    $fpdf = $this->truncateTextInCell($fpdf, $headDescripcionWidth, $dataCellHeight, utf8_decode(mb_strtoupper($r->descripcion)), 1, 0,"L");

                    $fpdf->ln();

                    if ($fpdf->GetY() >= 180) {
                        $fpdf->AddPage('L');
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);

                        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                        $fpdf->SetFont($font, '', 7);
                        $fpdf->setY(50);
                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper("Reporte de Movimientos de Cuentas de Fideicomiso")), 0, 0, "C");
                        $fpdf->setY(60);

                        $fpdf->ln();
                        $fpdf->SetFont($font, 'B', 10);
                        $fpdf->SetFillColor(224, 224, 224);
                        $fpdf->SetTextColor(0, 0, 0);
                        $fpdf->Cell($headFechaWidth, $h, utf8_decode(mb_strtoupper("Fecha")), 1, 0, "C", 1);
                        $fpdf->Cell($headClienteWidth, $h, utf8_decode(mb_strtoupper("Cliente")), 1, 0, "L", 1);
                        $fpdf->Cell($headNroCuentaWidth, $h, utf8_decode(mb_strtoupper("Cuenta")), 1, 0, "C", 1);
                        $fpdf->Cell($headMontoWidth, $h, utf8_decode(mb_strtoupper("Monto")), 1, 0, "C", 1);
                        $fpdf->Cell($headMonedaWidth, $h, utf8_decode(mb_strtoupper("Mon.")), 1, 0, "C", 1);
                        $fpdf->Cell($headTipoWidth, $h, utf8_decode(mb_strtoupper("Tipo")), 1, 0, "C", 1);
                        $fpdf->Cell($headDescripcionWidth, $h, utf8_decode(mb_strtoupper("Descripción")), 1, 0, "L", 1);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->ln();

                    }
                }

                $fpdf->SetY(263);

                $fpdf->SetFont($font, '', 7);

                $fpdf->Output('I', "ReporteMovimientosCtaFideicomiso.pdf", true);

            } else {
                
                $i = 0;
                $item = [];

                $data = [];
                $i = 0;

                $tmpTitle = "";

                $tmpTitle .= sprintf("<tr>");
                $tmpTitle .= sprintf(utf8_decode("<th>Reporte de histórico de movimientos cuenta de fideicomiso.</th>"));
                $tmpTitle .= sprintf("<th></th>");
                $tmpTitle .= sprintf("</tr>");
                $tmpTitle .= sprintf("<tr>");
                $tmpTitle .= sprintf("<th></th>");
                $tmpTitle .= sprintf("</tr>");

                $tmpData = "";
                
                $tmpData .= sprintf("<tr>");
                $tmpData .= sprintf(utf8_decode("<th>FECHA DE EMISIÓN: </th>"));
                $tmpData .= sprintf("<th>%s</th>", Carbon::now()->format('d/m/Y h:i a'));
                $tmpData .= sprintf("</tr>");

                $tmpData .= sprintf("<tr>");
                $tmpData .= sprintf(utf8_decode("<th> </th>"));
                $tmpData .= sprintf("</tr>");

                if(count($filtros) > 0){
                    $leyendaFiltros = "";
                    $iter = 0;
                    foreach($filtros as $f){
                        $leyendaFiltros .= sprintf("<tr><td>%s</td></tr>", $f);
                        $iter++;
                    }
                    $tmpData .= $leyendaFiltros;
                }

                $tmpData .= sprintf("<tr>");
                $tmpData .= sprintf("</tr>");

                $tmpData .= sprintf("<tr>");
                $tmpData .= sprintf("<th>Fecha</th>");
                $tmpData .= sprintf("<th>Cliente</th>");
                $tmpData .= sprintf("<th>Cuenta</th>");
                $tmpData .= sprintf("<th>Monto</th>");
                $tmpData .= sprintf("<th>Moneda</th>");
                $tmpData .= sprintf("<th>Tipo</th>");
                $tmpData .= sprintf(utf8_decode("<th>Descripción</th>"));
                $tmpData .= sprintf("</tr>");

                foreach ($dataReport as $r) {

                    $tmpData .= sprintf("<tr>");
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->fecha_mov)));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->created_at_time)));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->usuario_nombre)));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->cuenta_fide)));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper(isset($r->monto) ? (strlen(number_format($r->monto, 2)) > 20 ? substr(number_format($r->monto, 2), 0, 20) . '...' : number_format($r->monto, 2)) : '')));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->moneda)));

                    $tipoMovimiento = "";
                    switch($r->tipo){
                        case "D": $tipoMovimiento = "débito"; break;
                        case "C": case "I": $tipoMovimiento = "crédito"; break;
                        default: break;
                    }
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($tipoMovimiento)));
                    $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->descripcion)));
                    $tmpData .= sprintf("</tr>");


                }

                header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                header("Content-Disposition: attachment; filename=" . __('ReporteMovimientosCtaFideicomiso') . ".xls");  //File name extension was wrong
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
                echo "<table border='0'>$tmpTitle</table>";
                echo "<table border='1'>$tmpData</table>";
                echo "</body></html>";


            }

        } catch (\Exception $e) {
            Utils::MakeLog("MovFideicomiso", 'Error reporte', 'Error la generación de reporte:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }
    }

    function getMultiCellHeight($fpdf, $width, $text, $lineHeight) {
        $text = utf8_decode($text);
        $text = strtoupper($text);
        $text = str_replace("\r", "", $text);
        $text = str_replace("\t", "", $text);
        $lines = 1;
        $currentLine = "";
        $words = explode(" ", $text);

        foreach ($words as $word) {
            $test_string = $currentLine." ".$word;
            $test_width = $fpdf->GetStringWidth($test_string);

            if($test_width < $width){
                $currentLine .= " ".$word;
            } else {
                $lines++;
                $currentLine = $word;
            }
        }
        return $lines * $lineHeight;
    }

    function truncateTextInCell($fpdf, $w, $h, $txt, $border=0, $ln=0, $align='', $fill=false, $link='', $cut=false) {
        if ($fpdf->GetStringWidth($txt) > $w) {
            $max_w = $w - 2; // Reserva 2mm para los puntos suspensivos
            
            while ($fpdf->GetStringWidth($txt . '...') > $max_w) {
                $txt = substr($txt, 0, -1);
            }
            $txt .= '...';
        }
        
        $fpdf->Cell($w, $h, $txt, $border, $ln, $align, $fill, $link, $cut);
        return $fpdf;
    }

}
