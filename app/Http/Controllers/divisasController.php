<?php

namespace App\Http\Controllers;

use App\Models\Divisas;
use App\Models\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Codedge\Fpdf\Fpdf\Fpdf;

class divisasController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Divisas';
        $this->description = 'Mantenimiento de Divisas';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = false;
        $this->privileges['pdf'] = false;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;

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

        return view('mods.divisas.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.divisas.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('divisas.store')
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

            $item = new Divisas();
            $item->div_scodigo = $request->div_scodigo;
            $item->div_snombre = $request->div_snombre;
            $item->div_idecprecio = $request->div_idecprecio;
            $item->div_ideccantidad = $request->div_ideccantidad;
            $item->div_saux_cont = $request->div_saux_cont;
            $item->div_spais_fer = $request->div_spais_fer;
            $item->div_ctrl_cambio = $request->div_ctrl_cambio;
            $item->div_mostrar = $request->div_mostrar;
            $item->div_snombre_ing = $request->div_snombre_ing;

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
        $item = Divisas::find($id);
        return view('mods.divisas.form')->with([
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
        $item = Divisas::find($id);
        return view('mods.divisas.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('divisas.update', ['id' => $id])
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
        $item = Divisas::find($id);
        if ($item !== null) {
            $item->div_snombre = $request->div_snombre;
            $item->div_idecprecio = $request->div_idecprecio;
            $item->div_ideccantidad = $request->div_ideccantidad;
            $item->div_saux_cont = $request->div_saux_cont;
            $item->div_spais_fer = $request->div_spais_fer;
            $item->div_ctrl_cambio = $request->div_ctrl_cambio;
            $item->div_mostrar = $request->div_mostrar;
            $item->div_snombre_ing = $request->div_snombre_ing;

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
        $item = Divisas::find($id);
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

            $model = Divisas::select(DB::raw('*'));
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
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

            $item = Divisas::findorfail($id);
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
            // Field: div_scodigo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_scodigo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_scodigo);
            // ----------------------------------------------
            // Field: div_snombre
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_snombre');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_snombre);
            // ----------------------------------------------
            // Field: div_idecprecio
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_idecprecio');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_idecprecio);
            // ----------------------------------------------
            // Field: div_ideccantidad
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_ideccantidad');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_ideccantidad);
            // ----------------------------------------------
            // Field: div_saux_cont
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_saux_cont');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_saux_cont);
            // ----------------------------------------------
            // Field: div_spais_fer
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_spais_fer');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_spais_fer);
            // ----------------------------------------------
            // Field: div_ctrl_cambio
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_ctrl_cambio');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_ctrl_cambio);
            // ----------------------------------------------
            // Field: div_mostrar
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_mostrar');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_mostrar);
            // ----------------------------------------------
            // Field: div_snombre_ing
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'div_snombre_ing');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->div_snombre_ing);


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

            $items = Divisas::all();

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
                    'div_scodigo',
                    'div_snombre',
                    'div_idecprecio',
                    'div_ideccantidad',
                    'div_saux_cont',
                    'div_spais_fer',
                    'div_ctrl_cambio',
                    'div_mostrar',
                    'div_snombre_ing',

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

            $items = Divisas::all();
            set_excel("Divisas.xls");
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
                $item = Divisas::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
