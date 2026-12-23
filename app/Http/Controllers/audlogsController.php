<?php

namespace App\Http\Controllers;

use App\Models\aud_logs;
use App\Models\Audlogs;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;

class audlogsController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(Fpdf $pdf)
    {
        $this->pdf = $pdf;
        $this->title = 'Auditorias';
        $this->description = 'Lista de Auditorias del sistema';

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

        return view('mods.audlogs.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.audlogs.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('audlogs.store')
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

            $item = new aud_logs();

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
        $item = aud_logs::find($id);
        return view('mods.audlogs.form')->with([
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
        $item = aud_logs::find($id);
        return view('mods.audlogs.form')->with([
         'oper' => 'edit',
         'item' => $item,
         'title' => 'Modificacion de registro',
         'route' => route('audlogs.update',['id'=>$id])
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
        $item = aud_logs::find($id);
        if($item!==null)
        {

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
        $item = aud_logs::find($id);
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

            $model = aud_logs::select(DB::raw('*'));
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

            $item = aud_logs::findorfail($id);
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
		// Field: user_id
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'user_id');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->user_id);
		// ----------------------------------------------
		// Field: user_name
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'user_name');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->user_name);
		// ----------------------------------------------
		// Field: action
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'action');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->action);
		// ----------------------------------------------
		// Field: description
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'description');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->description);
		// ----------------------------------------------
		// Field: remote_ip
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'remote_ip');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->remote_ip);
		// ----------------------------------------------
		// Field: local_ip
		// ----------------------------------------------
		$this->pdf->ln();
		$this->pdf->SetFont($font, 'B', 12);
		$this->pdf->Cell($w, $h, 'local_ip');
		$this->pdf->SetFont($font, '', 12);
		$this->pdf->Cell($w, $h, $item->local_ip);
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

            $items = Audlogs::all();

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
		'user_id',
		'user_name',
		'action',
		'description',
		'remote_ip',
		'local_ip',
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

            $items = Audlogs::all();
            set_excel("Audlogs.xls");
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
                $item = Audlogs::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
    }

}



}
