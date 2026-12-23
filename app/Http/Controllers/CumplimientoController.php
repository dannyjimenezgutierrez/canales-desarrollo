<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\cmu_xml;
use App\Models\Pdf;
use App\Models\Persona;
use App\Models\PersonaDirecciones;
use App\Models\PersonaVinculada;
use App\Models\Reporte;
use App\Models\ReporteUsuarios;
use App\Models\tbl_cb_telefonos;
use App\Models\tbl_sol_transf;
use App\Models\Vinculaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Codedge\Fpdf\Fpdf\Fpdf;
use Yajra\DataTables\DataTables;

class CumplimientoController extends Controller
{


//    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Listas de cumplimiento';
        $this->description = 'Listado de las listas de sanciones por OFAC, ONU y OFSI';

        $this->privileges['add'] = false;
        $this->privileges['edit'] = false;
        $this->privileges['delete'] = false;
        $this->privileges['pdf'] = false;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;
        $this->privileges['lista'] = true;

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

        return view('mods.listas_cumplimiento.index', compact('title', 'description', 'privileges'));
    }


    public function records(Request $request)
    {
        try {
            $model = cmu_xml::select(DB::raw('
cmu_listas.lista_nombre,
cmu_xml.xml_cod,
cmu_xml.xml_lista_cod,
cmu_xml.xml_uid,
cmu_xml.xml_nombres,
cmu_xml.xml_apellidos,
cmu_xml.xml_tipo_pers,
cmu_xml.xml_pais,
cmu_xml.xml_alias,
cmu_xml.xml_fch_reg
            '))->leftjoin('cmu_listas', function ($join) {
                $join->on('cmu_listas.lista_cod', '=', 'cmu_xml.xml_lista_cod');
            });


            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function reporte()
    {
        try {
            $model = Reporte::where('existe', 1)->get();

            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    public static function lista()
    {
        try {


            $users = Persona::Select(DB::raw('NOMBRELEGAL as nombre ,  IDENTIFICACION as documento'))
                ->whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();


            $var = json_encode($users);


            $excel = fopen(storage_path('') . "/reporte.json", "w");
            fwrite($excel, $var);
            fclose($excel);

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => env('APIURL_OFAC') . 'upload',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => array('file' => new \CURLFile('/var/www/canales/storage/reporte.json'), 'origen' => 'compass'),
                CURLOPT_HTTPHEADER => array(
                    'apikey:' . env('APIKEY_OFAC')
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            unlink(storage_path('') . "/reporte.json");

            $data = json_decode($response, true);

            $report = new Reporte();
            $report->id_reporte = $data['id'];
            $report->existe = 0;
            $report->save();

//            return back();

//            $respuesta = ['Todo bien al parecer' => true];
//            return response()->json($respuesta);

        } catch (\Exception $e) {
            return dd([
                'linea' => $e->getLine(),
                'mensaje' => $e->getMessage(),
            ]);


//                response()->json();

        }
    }

    public static function sancionados()
    {

        $lista = Reporte::orderBy('id', 'desc')->first();

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => env('APIURL_OFAC') . 'solicitud',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => 'id=' . $lista->id_reporte . '',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded'
            ),
            CURLOPT_HTTPHEADER => array(
                'apikey:' . env('APIKEY_OFAC')
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);


        $data = json_decode($response, true);

        foreach ($data['coincidencias'] as $dat) {
            $usuarios = new ReporteUsuarios();
            $usuarios->id_reporte = $lista->id_reporte;
            $usuarios->nombre = $dat['nombre_completo'];
            $usuarios->documento = $dat['documento'];
            $usuarios->ofac_total = $dat['ofac_total'];
            $usuarios->ofac_documento = $dat['ofac_documento'];
            $usuarios->ofac_nombre_completo = $dat['ofac_nombre_completo'];
            $usuarios->onu_total = $dat['onu_total'];
            $usuarios->onu_documento = $dat['onu_documento'];
            $usuarios->onu_nombre_completo = $dat['onu_nombre_completo'];
            $usuarios->ofsi_total = $dat['ofsi_total'];
            $usuarios->ofsi_documento = $dat['ofsi_documento'];
            $usuarios->ofsi_nombre_completo = $dat['ofsi_nombre_completo'];
            $usuarios->save();
        }

        $lista->existe = 1;
        $lista->save();


//        return back();


    }

    public function busqueda(Fpdf $fpdf, $id)
    {

        try {
            $usuario = Persona::where('CPERSONA', $id)
                ->where('FHASTA', Utils::FNCFHASTA())
                ->first();

            $reporte = ReporteUsuarios::where('nombre', $usuario->nombrelegal)
                ->first();

            $fpdf->AddPage('');
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo-new.png'), 0, 0, 100);

            $fpdf->SetFont("Arial", 'B', 10);
            $fpdf->setY(10);
            $fpdf->Cell(0, 5, utf8_decode("Fecha de Reporte:"), 0, 0, 'R');
            $fpdf->ln();
            $fpdf->Cell(0, 5, Carbon::now()->format('Y/d/m'), 0, 0, 'R');

            $fpdf->setY(50);

            if ($reporte == null) {
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont('Arial', 'B', 14);
                $fpdf->Cell(0, 4, utf8_decode("No se encontro el usuario en las listas de Sancionados"), "", 1, 'C');
                $fpdf->ln();

                $fpdf->setY(70);


                $fpdf->SetFont('Arial', '', 10);
                $fpdf->Cell(25, 5, utf8_decode('Nombre: '), "", '', 'L');
                $fpdf->Cell(0, 5, utf8_decode($usuario->nombrelegal), "", '', 'L');
                $fpdf->ln();

                $fpdf->Cell(25, 5, utf8_decode('Documento: '), "", '', 'L');
                $fpdf->Cell(0, 5, utf8_decode($usuario->identificacion), "", '', 'L');
                $fpdf->ln();
            } else {
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont('Arial', 'B', 11);
                $fpdf->Cell(0, 4, utf8_decode("Se ha encontrado coincidencias en las listas"), "", 1, 'C');
                $fpdf->ln();

                $fpdf->SetFont('Arial', '', 10);
                $fpdf->Cell(25, 5, utf8_decode('Nombre: '), "", '', 'L');
                $fpdf->Cell(0, 5, utf8_decode($usuario->nombrelegal), "", '', 'L');
                $fpdf->ln();

                $fpdf->Cell(25, 5, utf8_decode('Documento: '), "", '', 'L');
                $fpdf->Cell(0, 5, utf8_decode($usuario->identificacion), "", '', 'L');
                $fpdf->ln();

            }


            $texto = "Compass Bank & Trust Corporation";

            $fpdf->setY(-10);
            $fpdf->SetFont('Arial', '', 7);
            $fpdf->MultiCell(0, 2, utf8_decode($texto), 0, "l");

            $fpdf->Output('I', "Reporte de Sancionados", true);


        } catch (\Exception $e) {
            $error = [
                'Archivo' => $e->getFile(),
                'linea' => $e->getLine(),
                'mensaje' => $e->getMessage(),
            ];
            dd($error);

        }

//        if ($reporte == null) {
//
//            return response()->json(['ok' => true]);
//        }else{
//            return response()->json(['error' => false]);
//
//        }


    }


    public function reportePdf(Fpdf $fpdf, $id)
    {

        try {

            $usuario = ReporteUsuarios::where('id_reporte', $id)->get();

            $lista = Reporte::where('id_reporte', $id)->first();

            $fpdf->AddPage('');
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo-new.png'), 0, 0, 100);

            $fpdf->SetFont("Arial", 'B', 10);
            $fpdf->setY(10);
            $fpdf->Cell(0, 5, utf8_decode("Fecha de Reporte:"), 0, 0, 'R');
            $fpdf->ln();
            $fpdf->Cell(0, 5, Carbon:: createFromFormat('Y-m-d H:i:s', $lista->updated_at)->format('d/m/Y'), 0, 0, 'R');

            $fpdf->setY(35);


            $fpdf->SetFont('Arial', '', 14);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->Cell(0, 6, utf8_decode("Reporte de Sancionados"), 0, 1, 'C', 1);
            $fpdf->ln();


            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont('Arial', 'B', 11);
            $fpdf->Cell(0, 4, utf8_decode("Coincidencias por nombre y documento"), "", 1, 'C');
            $fpdf->ln();


            foreach ($usuario as $user) {
                $users = Persona::where('NOMBRELEGAL', $user->nombre)
                    ->whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();

                if ($user->documento != '5') {


                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->SetFont('Arial', 'B', 9);
                    $fpdf->Cell(23, 5, utf8_decode("Documento: "), "TL", 0, "l");
                    $fpdf->SetFont('Arial', '', 10);
                    $fpdf->Cell(0, 5, utf8_decode($user->documento), "TR", 0, "l");
                    $fpdf->ln();
                    $fpdf->SetFont('Arial', 'B', 9);
                    $fpdf->Cell(23, 5, utf8_decode("Nombre: "), "LB", 0, "l");
                    $fpdf->SetFont('Arial', '', 10);
                    $fpdf->Cell(0, 5, utf8_decode($user->nombre), "BR", 0, "l");
                    $fpdf->ln();


                    $fpdf->SetFont('Arial', 'B', 10);
                    $fpdf->Cell(60, 6, utf8_decode("OFAC"), "L", 0, "C");
                    $fpdf->Cell(60, 6, utf8_decode("ONU"), "LR", 0, "C");
                    $fpdf->Cell(0, 6, utf8_decode("OFSI"), "R", 0, "C");
                    $fpdf->ln();

                    $fpdf->SetFont('Arial', '', 10);


                    $fpdf->Cell(40, 5, utf8_decode("Nombre: "), "L", 0, "R");
                    if ($user->ofac_nombre_completo == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, "", "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Nombre: "), "", 0, "R");
                    if ($user->onu_nombre_completo == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Nombre: "), "L", 0, "R");
                    if ($user->ofsi_nombre_completo == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(" "), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->ln();

                    $fpdf->Cell(40, 5, utf8_decode("Documento: "), "L", 0, "R");
                    if ($user->ofac_documento == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Documento: "), "", 0, "R");
                    if ($user->onu_documento == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Documento: "), "L", 0, "R");
                    if ($user->ofsi_documento == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(""), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(""), "R", 0, "l");
                    }
                    $fpdf->ln();

                    $fpdf->Cell(40, 5, utf8_decode("Coincidencia Total: "), "LB", 0, "R");
                    if ($user->ofac_total == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "BR", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "BR", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Coincidencia Total: "), "LB", 0, "R");
                    if ($user->onu_total == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 5);
                        $fpdf->Cell(20, 5, utf8_decode(""), "R", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(20, 5, utf8_decode(""), "B", 0, "l");
                    }
                    $fpdf->Cell(40, 5, utf8_decode("Coincidencia Total: "), "LB", 0, "R");
                    if ($user->ofsi_total == 1) {
                        $fpdf->Image(public_path('img/check2.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(""), "BR", 0, "l");
                    } else {
                        $fpdf->Image(public_path('img/x.png'), $fpdf->GetX(), $fpdf->GetY(), 4);
                        $fpdf->Cell(0, 5, utf8_decode(""), "BR", 0, "l");
                    }
                    $fpdf->ln();


                    $fpdf->SetFont('Arial', 'B', 9);
                    $fpdf->Cell(0, 9, utf8_decode("Personas o Empresas vinculadas"), "L", 0, "C");
                    $fpdf->Cell(0, 9, utf8_decode(""), "LR", 0, "C");
                    $fpdf->ln();

                    if($users){
                        $vinculacion = PersonaVinculada::where('CPERSONA_VINCULADA', $users['cpersona'])
                            ->where('FHASTA', Utils::FNCFHASTA())
                            ->get();

                        foreach ($vinculacion as $vincu) {
                            $usuario_vinculado = Persona::where('CPERSONA', $vincu->cpersona)
                                ->where('FHASTA', Utils::FNCFHASTA())
                                ->first();

                            $descripcion = Vinculaciones::where('CTIPOVINCULACION', $vincu->ctipovinculacion)
                                ->first();

                            $fpdf->SetFont('Arial', '', 7);
                            $fpdf->Cell(40, 4, utf8_decode($descripcion['descripcion']), "L", 0, "L");
                            $fpdf->Cell(90, 4, utf8_decode($usuario_vinculado['nombrelegal']), "", 0, "L");
                            $fpdf->Cell(0, 4, utf8_decode('Documento: ' . $usuario_vinculado['identificacion']), "R", 0, "L");
                            $fpdf->ln();


                        }
                    }
                    $fpdf->Cell(0, 5, utf8_decode(''), "BLR", 0, "L");
                    $fpdf->ln();
                    $fpdf->ln();


                    if ($fpdf->GetY() >= 230) {

                        $texto = "Compass Bank & Trust Corporation";
                        $fpdf->setY(-10);
                        $fpdf->SetFont('Arial', '', 7);
                        $fpdf->MultiCell(0, 2, utf8_decode($texto), 0, "l");


                        $fpdf->AddPage('');
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);

                        $fpdf->Image(public_path('img/logo-new.png'), 0, 0, 100);

                        $fpdf->SetFont("Arial", 'B', 10);
                        $fpdf->Cell(0, 5, utf8_decode("Fecha de Reporte:"), 0, 0, 'R');
                        $fpdf->ln();
                        $fpdf->Cell(0, 5, Carbon:: createFromFormat('Y-m-d H:i:s', $lista->updated_at)->format('d/m/Y'), 0, 0, 'R');


                        $fpdf->setY(35);
                        $fpdf->SetFont('Arial', '', 14);
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);

                        $fpdf->Cell(0, 6, utf8_decode("Reporte de Sancionados"), 0, 1, 'C', 1);
                        $fpdf->ln();


                        $fpdf->SetTextColor(0, 0, 0);
                        $fpdf->SetFont('Arial', 'B', 11);
                        $fpdf->Cell(0, 4, utf8_decode("Coincidencias Del Usuario por nombre y documento"), "", 1, 'C');
                        $fpdf->ln();


                    }

                } else {

                }


            }
            $total = count($usuario);

            $count = Persona::Select(DB::raw('NOMBRELEGAL as nombre ,  IDENTIFICACION as documento'))
                ->whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                ->where('FHASTA', Utils::FNCFHASTA())
                ->get();

            $fpdf->ln();
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->SetFont('Arial', 'B', 12);
            $fpdf->Cell(0, 6, utf8_decode("Totalizacion de Busqueda"), "TBLR", 1, 'C');

            $fpdf->SetFont('Arial', 'B', 10);
            $fpdf->Cell(90, 6, utf8_decode("Clientes"), "L", 0, "C");
            $fpdf->Cell(0, 6, utf8_decode("Coincidencias"), "R", 0, "C");
            $fpdf->ln();

            $fpdf->SetFont('Arial', 'B', 9);
            $fpdf->Cell(90, 6, utf8_decode(count($count)), "LB", 0, "C");
            $fpdf->Cell(0, 6, utf8_decode($total), "BR", 0, "C");


            $texto = "Compass Bank & Trust Corporation";

            $fpdf->setY(-10);
            $fpdf->SetFont('Arial', '', 7);
            $fpdf->MultiCell(0, 2, utf8_decode($texto), 0, "l");


            $fpdf->Output('I', "Reporte de Sancionados", true);
        } catch (\Exception $e) {
            $error = [
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getCode(),
            ];

            return response()->json($error);
        }


    }
}
