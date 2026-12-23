<?php

namespace App\Http\Controllers;

use App\Models\{{model}};
use App\Models\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;

class {{controllerName}} extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(PDF $pdf)
    {
        $this->pdf = $pdf;
        $this->title = '{{title}}';
        $this->description = '{{description}}';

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

        return view('{{folder}}.{{folderName}}.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('{{folder}}.{{folderName}}.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('{{rutasName}}.store')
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

            $item = new {{model}}();
            {{create_fields}}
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
        $item = {{model}}::find($id);
        return view('{{folder}}.{{folderName}}.form')->with([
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
        $item = {{model}}::find($id);
        return view('{{folder}}.{{folderName}}.form')->with([
         'oper' => 'edit',
         'item' => $item,
         'title' => 'Modificacion de registro',
         'route' => route('{{rutasName}}.update',['id'=>$id])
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
        $item = {{model}}::find($id);
        if($item!==null)
        {
            {{update_fields}}
            $item->save();

            return response()->json(['message' => 'Registro almacenado'], 200);
        }else{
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
        $item = {{model}}::find($id);
        if($item!==null)
        {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        }else{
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

            $model = {{model}}::select(DB::raw('*'));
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

            $item = {{model}}::findorfail($id);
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

            {{pdf_ids}}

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

            $items = {{model}}::all();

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
                {{pdf_all}}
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

            $items = {{model}}::all();
            set_excel("{{model}}.xls");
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
        if($request->name != null)
        {
            try {
                $item = {{model}}::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
    }

}



}
