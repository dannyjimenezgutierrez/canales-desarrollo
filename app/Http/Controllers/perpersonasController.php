<?php

namespace App\Http\Controllers;

use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tbl_itt_pais;
use App\Models\tbl_itt_personas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class perpersonasController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Admin Personas';
        $this->description = 'Administración de Personas';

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

        return view('mods.perpersonas.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {

        $paises = tbl_itt_pais::select(DB::raw('zpa_scodigo as value, zpa_snombre as label'))->orderBy('zpa_snombre')->get();

        return view('mods.perpersonas.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Crear una Persona',
            'paises' => $paises,
            'route' => route('perpersonas.store')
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

            $item = new tbl_itt_personas();
            $item->per_spais = $request->per_spais;
            $item->per_sid_pais = $request->per_sid_pais;
            $item->per_sncorto = strtoupper($request->per_sncorto);
            $item->per_ctipo = $request->per_ctipo;
            $item->per_iresp_relac = 1257;
            $item->per_iapoderado = 0;
            $item->per_stelefono = $request->per_stelefono;
            $item->per_snotas = $request->per_snotas;
            $item->per_sid_otro = $request->per_sid_otro;
            $item->per_especial = $request->per_especial;

            //Datos de bancamiga
            $item->per_nombre_ba = $request->per_nombre_ba;
            $item->per_apellido_ba = $request->per_apellido_ba;
            $item->per_tipo_per_ba = $request->per_tipo_per_ba;
            $item->per_emailofic_ba = $request->per_emailofic_ba;
            $item->per_nacionalidad_ba = $request->per_nacionalidad_ba;
            $item->per_correo_ba = $request->per_correo_ba;
            $item->per_direccion_ba = $request->per_direccion_ba;
            $item->per_accionistas_ba = $request->per_accionistas_ba;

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
        $item = tbl_itt_personas::find($id);
        return view('mods.perpersonas.form')->with([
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
        $item = tbl_itt_personas::find($id);
        $paises = tbl_itt_pais::select(DB::raw('zpa_scodigo as value, zpa_snombre as label'))->get();
        return view('mods.perpersonas.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'paises' => $paises,
            'title' => 'Modificacion de registro de persona',
            'route' => route('perpersonas.update', ['id' => $id])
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

        $item = tbl_itt_personas::find($id);
        if ($item !== null) {
            $item->per_spais = $request->per_spais;
            $item->per_sid_pais = $request->per_sid_pais;
            $item->per_sncorto = $request->per_sncorto;
            $item->per_ctipo = $request->per_ctipo;
            $item->per_iresp_relac = $request->per_iresp_relac;
            $item->per_iapoderado = $request->per_iapoderado;
            $item->per_stelefono = $request->per_stelefono;
            $item->per_snotas = $request->per_snotas;
            $item->per_sid_otro = $request->per_sid_otro;
            $item->per_especial = $request->per_especial;

            //Datos de bancamiga
            $item->per_nombre_ba = $request->per_nombre_ba;
            $item->per_apellido_ba = $request->per_apellido_ba;
            $item->per_tipo_per_ba = $request->per_tipo_per_ba;
            $item->per_emailofic_ba = $request->per_emailofic_ba;
            $item->per_nacionalidad_ba = $request->per_nacionalidad_ba;
            $item->per_correo_ba = $request->per_correo_ba;
            $item->per_direccion_ba = $request->per_direccion_ba;
            $item->per_accionistas_ba = $request->per_accionistas_ba;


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
        $item = tbl_itt_personas::find($id);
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
    public function records()
    {
        try {

            $model = tbl_itt_personas::select(DB::raw('*'));
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function consultaBancamiga(Request $request)
    {
        $tipo = $request->tipo;
        $documento = $request->documento;


        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => env('APIURL_BANCAMIGA') . 'api/v1/consulta/documento',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => array('documento' => $tipo . $documento),
            CURLOPT_HTTPHEADER => array(
                "apikey: " . env('APIKEY_BA')
            ),
        ));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($curl);

        return $response;

    }


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
    public function pdf_id($id)
    {
        try {

            $item = tbl_itt_personas::findorfail($id);
            $attributes = array_keys($item->getOriginal());

            $h = 6;
            $w = 35;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Información de registro";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('P', 'letter');
            $this->pdf->SetMargins(45, 5);

            $this->pdf->ln();

            // ----------------------------------------------
            // Field: per_icodigo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_icodigo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_icodigo);
            // ----------------------------------------------
            // Field: per_spais
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_spais');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_spais);
            // ----------------------------------------------
            // Field: per_sid_pais
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_sid_pais');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_sid_pais);
            // ----------------------------------------------
            // Field: per_sncorto
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_sncorto');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_sncorto);
            // ----------------------------------------------
            // Field: per_ctipo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_ctipo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_ctipo);
            // ----------------------------------------------
            // Field: per_iresp_relac
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_iresp_relac');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_iresp_relac);
            // ----------------------------------------------
            // Field: per_iapoderado
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_iapoderado');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_iapoderado);
            // ----------------------------------------------
            // Field: per_stelefono
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_stelefono');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_stelefono);
            // ----------------------------------------------
            // Field: per_snotas
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_snotas');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_snotas);
            // ----------------------------------------------
            // Field: per_sid_otro
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_sid_otro');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_sid_otro);
            // ----------------------------------------------
            // Field: per_icreador
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_icreador');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_icreador);
            // ----------------------------------------------
            // Field: per_fcreacion
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_fcreacion');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_fcreacion);
            // ----------------------------------------------
            // Field: per_especial
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'per_especial');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->per_especial);
            // ----------------------------------------------
            // Field: deleted_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'deleted_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->deleted_at);
            // ----------------------------------------------
            // Field: created_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'created_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->created_at->format('d-m-Y H:i a'));
            // ----------------------------------------------
            // Field: updated_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'updated_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->updated_at->format('d-m-Y H:i a'));


            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd("No se encuentra el registro");
        }

    }

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all()
    {
        try {

            $items = tbl_itt_personas::all();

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
                    'per_icodigo',
                    'per_spais',
                    'per_sid_pais',
                    'per_sncorto',
                    'per_ctipo',
                    'per_iresp_relac',
                    'per_iapoderado',
                    'per_stelefono',
                    'per_snotas',
                    'per_sid_otro',
                    'per_icreador',
                    'per_fcreacion',
                    'per_especial',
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

            $items = tbl_itt_personas::all();
            set_excel("tbl_itt_personas.xls");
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
                $item = tbl_itt_personas::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
