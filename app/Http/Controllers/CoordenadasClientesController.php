<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\Clientesacceso;
use App\Models\Cuentas;
use App\Models\Persona;
use App\Models\PersonaDirecciones;
use App\Models\tbl_coord_bcos;
use App\Models\tbl_coord_cli;
use App\Models\Tciudades;
use App\Models\Tpaises;
use App\Models\Tprovincias;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class CoordenadasClientesController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(Fpdf $pdf)
    {
        $this->pdf = $pdf;
        $this->title = 'Coordenadas por clientes';
        $this->description = 'Administración de coordenadas por clientes';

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
        return view('mods.coordenadas_clientes.index', compact('title', 'description', 'privileges'));
    }

    public function home()
    {

        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;
        $clientes = Clientesacceso::paginate(5);

        return view('mods.coordenadas_clientes.home', compact('title', 'description', 'privileges', 'clientes'));

    }

    public function create()
    {
        $title = $this->title;
        $route = route('coordcli.store');
        $oper = 'add';

        return view('mods.coordenadas_clientes.form', compact('title', 'route', 'oper'));

    }

    /**
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit($id)
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        $item = tbl_coord_bcos::find($id);
        $route = route('coordcli.update', ['id' => $id]);
        $oper = 'edit';

        return view('mods.coordenadas_clientes.form', compact('title', 'description', 'privileges', 'item', 'route', 'oper'));
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {

        try {

            return response()->json(['ok' => true, 'data' => 0]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storage(Request $request)
    {

        try {

            return response()->json(['ok' => true, 'data' => 0]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

    }

    public function records(Request $request)
    {
        try {
            $model = Clientesacceso::select(DB::raw('*'));
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    /**
     * retorna la voista del foirmulario de replaciones
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function relacion(Request $request)
    {

        $item = Clientesacceso::find($request->id);

        return view('mods.coordenadas_clientes.relacion', compact('item'));
    }

    /**
     * Crea las relaciones, segun la data suministrada desde el formulario
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setRelacion(Request $request)
    {

        try {


            if ($request->cliente != null) {

                $before = $this->coordenadasOf($request->cliente);

                DB::connection('Quadrahosting_sqlserver')
                    ->select("DELETE FROM cmu_coord_cli WHERE coord2_cod_cli = '$request->cliente' and coord2_cod > 0");

                if (isset($request->ids) && count($request->ids) > 0) {
                    foreach ($request->ids as $id) {

                        tbl_coord_cli::create([
                            'coord2_cod_cli' => $request->cliente,
                            'coord2_cod_coord' => $id
                        ]);

                    }
                }

                $this->auditCoordenadas($request->cliente, $before);
            }
            return response()->json([true]);

        } catch (\Exception $e) {
            return response()->json([$e->getMessage()], 404);
        }
    }

    /**
     * null si la consulta falla: la auditoria no debe cortar la asignacion.
     */
    private function coordenadasOf($cliente)
    {
        try {
            return DB::connection('Quadrahosting_sqlserver')
                ->table('cmu_coord_cli as cc')
                ->leftJoin('cmu_coord_bcos as cb', 'cb.coord_cod', '=', 'cc.coord2_cod_coord')
                ->where('cc.coord2_cod_cli', $cliente)
                ->orderBy('cc.coord2_cod_coord')
                ->pluck('cb.coord_benef_nomb', 'cc.coord2_cod_coord')
                ->all();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function auditCoordenadas($cliente, $before)
    {
        try {
            $after = $this->coordenadasOf($cliente);

            if ($before === null || $after === null) {
                return;
            }

            $changes = AuditLogger::listDiff($before, $after);

            if (empty($changes['added']) && empty($changes['removed'])) {
                return;
            }

            app(AuditLogger::class)->log('admin.coordenada.client_assigned', [
                'description' => 'Cambió las coordenadas bancarias asignadas al cliente ' . $cliente,
                'entity_type' => 'cmu_coord_cli',
                'entity_id'   => $cliente,
                'cliente_id'  => $cliente,
                'changes'     => ['coordenadas' => $changes],
            ]);
        } catch (\Throwable $e) {
        }
    }


    public function pdf(fpdf $fpdf, Request $request)
    {

        $cliente = Clientesacceso::find($request->id);

        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;
//        $fpdf->AddPage();
//        $fpdf->SetAutoPageBreak(false);
//        $fpdf->SetMargins(12, 12);
//        $fpdf->Image(asset('img/mail/coordenadas.png'), 5, 1, 200);

//        $fpdf->Image(asset('img/mail/compasslinea03.png'), 5, 285, 200, 4);


        $coordenadas = tbl_coord_cli::where('coord2_cod_cli', $cliente->acceso_cod_cli)->get();

        $persona = Persona::where('cpersona', $cliente->acceso_cod_cli)
            ->where('FHASTA', Utils::FNCFHASTA())
            ->first();

        $direcciones = PersonaDirecciones::where('CPERSONA', $cliente->acceso_cod_cli)
            ->whereIn('CTIPODIRECCION', ['HA', 'OF', 'DO'])
            ->where('FHASTA', Utils::FNCFHASTA())
            ->get();

        $tmp = "";
        foreach ($direcciones as $direccion) {

            $tmp .= PHP_EOL;

            if ($direccion->cpais != "") {

                $pais = Tpaises::
                where('cpais', $direccion->cpais)
                    ->where('FHASTA', Utils::FNCFHASTA())
                    ->first();
                $tmp .= ", $pais->descripcion ";
            }

            if (trim($direccion->numero) != "") {
                $tmp .= ", $direccion->numero";
            }

            if (trim($direccion->inmueble) != "") {
                $tmp .= ", $direccion->inmueble";
            }

            if (trim($direccion->departamento) != "") {
                $tmp .= ", $direccion->departamento";
            }

            if (trim($direccion->urbanizacion) != "") {
                $tmp .= ", $direccion->urbanizacion";
            }

            if (trim($direccion->direccion) != "") {
                $tmp .= ", $direccion->direccion";
            }


            if (trim($direccion->cprovincia) != "") {

                if (trim($direccion->cciudad) != "") {
                    $provincia = Tprovincias::
                    where('cpais', $direccion->cpais)
                        ->where('cprovincia', $direccion->cprovincia)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();
                    $tmp .= ", PROVINCIA $provincia->nombre";
                }


                if (trim($direccion->cciudad) != "") {
                    $ciudad = Tciudades::
                    where('cpais', $direccion->cpais)
                        ->where('cprovincia', $direccion->cprovincia)
                        ->where('cciudad', $direccion->cciudad)
                        ->where('FHASTA', Utils::FNCFHASTA())
                        ->first();
                    $tmp .= ", CIUDAD $ciudad->nombre";
                }


            }

        }
        $dir = substr(trim($tmp), 1);


        $fpdf->setY(55);
        $next_top = $fpdf->GetY();
        if (!is_null($coordenadas)) {

            $indice = 0;
            foreach ($coordenadas as $coordenada) {

                $indice++;

                $coordenadaInfo = tbl_coord_bcos::where('coord_cod', $coordenada->coord2_cod_coord)->first();

                $cuenta = Cuentas::where('CPERSONA_CLIENTE', $cliente->acceso_cod_cli)
                    ->whereIn('cestatuscuenta', ['002'])
                    ->where('fhasta', Utils::FNCFHASTA())
                    ->where('cproducto', '!=', '611')
                    ->where('cmoneda', $coordenadaInfo->coord_moneda)
                    ->first();

                if ($cuenta != null) {

//
                    if ($indice > 0) {
                        $fpdf->AddPage();
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);
                        $fpdf->Image(asset('img/mail/coordenadas.png'), 5, 1, 200);
                        $fpdf->Image(asset('img/mail/compasslinea03.png'), 5, 285, 200, 4);
                        $next_top = 55;
                    }

                    $fpdf->SetY($next_top);
                    $fpdf->ln();
                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->SetFillColor(30, 136, 229);
                    $fpdf->SetTextColor(255, 255, 255);
                    $fpdf->Image(asset('img/mail/compasslinea03.png'), 5, $fpdf->GetY(), 200, 5);
                    $fpdf->Cell(0, 5, utf8_decode($coordenadaInfo->coord_benef_nomb) . " (" . $coordenadaInfo->coord_moneda . ")", 0, 0, 'L', 0);
                    $fpdf->ln();

                    $top = $fpdf->GetY();
                    $left = $fpdf->GetX();

                    $this->draw_Beneficiary_bank($fpdf, $top, $left, $font, $coordenadaInfo);
                    $this->draw_Intermediary_bank($fpdf, $fpdf->GetY(), $left, $font, $coordenadaInfo);
                    $fpdf->ln();
                    $next_top = $fpdf->GetY();

                    $left = $fpdf->GetX() + 95;
                    $this->draw_Beneficiary($fpdf, $top, $left, $font, $coordenadaInfo, $persona, $dir, $cuenta->ccuenta, $cliente, $coordenadaInfo->coord_benef_iban);


                    $text = 'Compass Bank and Trust Corp.' . PHP_EOL;
                    $text .= '4 Castel Street, First Floor, Roseau, Commonwealth of Dominica' . PHP_EOL;
                    $text .= 'Master: +1(767)-4499272/ +1 (786)2920095 / +1(786)4088178' . PHP_EOL;
                    $text .= 'Website: www.compass-bank.com   email: operaciones@compass-bank.com' . PHP_EOL;

                    $fpdf->SetY(-25);
                    $fpdf->MultiCell(0, 3, $text, 0, 'C');
                }

            }
        }


//        $fpdf->Output('I', "Whire Transfer instructions", true);

        $pdfContent = $fpdf->Output('', 'S');
        return response($pdfContent, 200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Length' => strlen($pdfContent),
                'Content-Disposition' => 'inline; filename="' . Carbon::now()->format('dmY') . '.pdf"',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public'
            ]
        );


    }

    /**
     * @param Fpdf $fpdf
     * @param $font
     * @param $title
     * @param $value
     */
    private function draw_item(fpdf $fpdf, $font, $left, $title, $value): void
    {
        if ($value != "") {

            $fpdf->SetTextColor(120, 144, 156);
            $fpdf->SetX($left);
            $h = 4;

            if (strlen($value) > 30) {

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(30, $h, utf8_decode($title), 0, 0, 'L');
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont($font, '', 8);
                $fpdf->MultiCell(64, $h, utf8_decode($value), 0, 'L');

            } else {

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(30, $h, utf8_decode($title), 0, 0, 'L');
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(64, $h, utf8_decode($value), 0, 0, 'L');
                $fpdf->ln();

            }
        }
    }

    /**
     * @param Fpdf $fpdf
     * @param $top
     * @param $left
     * @param $font
     * @param $coordenadaInfo
     */
    private function draw_Intermediary_bank(fpdf $fpdf, $top, $left, $font, $coordenadaInfo): void
    {
        $fpdf->SetY($top);
        $fpdf->SetX($left);

        $fpdf->ln();
        $this->draw_item($fpdf, $font, $left, "Intermediary Bank", $coordenadaInfo->coord_bco2_nomb);
        $this->draw_item($fpdf, $font, $left + 5, "Physical Address", $coordenadaInfo->coord_bco2_dir);
        $this->draw_item($fpdf, $font, $left + 5, "Zip Code", $coordenadaInfo->coord_bco2_zipcode);
        $this->draw_item($fpdf, $font, $left + 5, "City", $coordenadaInfo->coord_bco2_ciudad);
        $this->draw_item($fpdf, $font, $left + 5, "Country", $coordenadaInfo->coord_bco2_pais);
        $this->draw_item($fpdf, $font, $left + 5, "ABA Number", $coordenadaInfo->coord_bco2_aba);
        $this->draw_item($fpdf, $font, $left + 5, "SWIFT Code(BIC)", $coordenadaInfo->coord_bco2_swift);
        $this->draw_item($fpdf, $font, $left + 5, "Account", $coordenadaInfo->coord_bco2_cuenta);


    }

    /**
     * @param Fpdf $fpdf
     * @param $top
     * @param $left
     * @param $font
     * @param $coordenadaInfo
     */
    private function draw_Beneficiary_bank(fpdf $fpdf, $top, $left, $font, $coordenadaInfo): void
    {
        $fpdf->SetY($top);
        $fpdf->SetX($left);

        $fpdf->ln();
        $this->draw_item($fpdf, $font, $left, "Beneficiary Bank", $coordenadaInfo->coord_bco1_nomb);
        $this->draw_item($fpdf, $font, $left + 5, "Physical Address", $coordenadaInfo->coord_bco1_dir);
        $this->draw_item($fpdf, $font, $left + 5, "Zip Code", $coordenadaInfo->coord_bco1_zipcode);
        $this->draw_item($fpdf, $font, $left + 5, "City", $coordenadaInfo->coord_bco1_ciudad);
        $this->draw_item($fpdf, $font, $left + 5, "Country", $coordenadaInfo->coord_bco1_pais);
        $this->draw_item($fpdf, $font, $left + 5, "ABA Number", $coordenadaInfo->coord_bco1_aba);
        $this->draw_item($fpdf, $font, $left + 5, "SWIFT Code(BIC)", $coordenadaInfo->coord_bco1_swift);
        $this->draw_item($fpdf, $font, $left + 5, "Account Number", $coordenadaInfo->coord_bco1_cuenta);
    }

    private function draw_Beneficiary($fpdf, $top, $left, $font, $coordenadaInfo, $persona, $direccion, $cuenta, $cliente, $iban)
    {
        $fpdf->SetY($top);
        $fpdf->SetX($left);

        $fpdf->ln();
        $this->draw_item($fpdf, $font, $left, "Beneficiary Name", $coordenadaInfo->coord_benef_nomb);
        $this->draw_item($fpdf, $font, $left + 5, "Physical Address", $coordenadaInfo->coord_benef_dir);
        $this->draw_item($fpdf, $font, $left + 5, "Zip Code", $coordenadaInfo->coord_benef_zipcode);
        $this->draw_item($fpdf, $font, $left + 5, "City", $coordenadaInfo->coord_benef_ciudad);
        $this->draw_item($fpdf, $font, $left + 5, "Country", $coordenadaInfo->coord_benef_pais);
        $this->draw_item($fpdf, $font, $left + 5, "IBAN", $iban);
        $this->draw_item($fpdf, $font, $left, "Reference:", $coordenadaInfo->coord_benef_ref . $persona->nombrelegal);
        $this->draw_item($fpdf, $font, $left, "", "Account: " . $cuenta);

    }


}
