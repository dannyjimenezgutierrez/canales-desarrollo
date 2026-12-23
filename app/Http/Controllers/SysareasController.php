<?php

namespace App\Http\Controllers;

use App\Models\Sysareas;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Codedge\Fpdf\Fpdf\Fpdf;


class SysareasController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Areas';
        $this->description = 'Administración de areas';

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

        return view('mods.Sysareas.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.Sysareas.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('Sysareas.store')
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $item = new Sysareas();
            $item->nombre = $request->nombre;
            $item->descripcion = $request->descripcion;
            $item->status = (isset($request->status) && $request->status == 'S');
            $item->icon = $request->icon;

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
        $item = Sysareas::find($id);
        return view('mods.Sysareas.form')->with([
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
        $item = Sysareas::find($id);
        return view('mods.Sysareas.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('Sysareas.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $item = Sysareas::find($id);
        if ($item !== null) {
            $item->nombre = $request->nombre;
            $item->descripcion = $request->descripcion;
            $item->status = (isset($request->status) && $request->status == 'S');
            $item->icon = $request->icon;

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
        $item = Sysareas::find($id);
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

            $model = Sysareas::query();
            return Datatables::of($model)->toJson();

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

            $item = Sysareas::findorfail($id);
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
            // Field: id
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'id');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->id);
            // ----------------------------------------------
            // Field: nombre
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'nombre');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->nombre);
            // ----------------------------------------------
            // Field: descripcion
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'descripcion');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->descripcion);
            // ----------------------------------------------
            // Field: status
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'status');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->status);
            // ----------------------------------------------
            // Field: icon
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'icon');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->icon);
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

            $items = Sysareas::all();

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
                    'id',
                    'nombre',
                    'descripcion',
                    'status',
                    'icon',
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

            $items = Sysareas::all();
            set_excel("Sysareas.xls");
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
                $item = Sysareas::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
