<?php

namespace App\Http\Controllers;

use App\Models\tbl_itt_personas;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tbl_cus_cuentas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class tbl_cus_cuentasController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Bancos Custodios';
        $this->description = '';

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

        return view('mods.tbl_cus_cuentas.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $bank = tbl_itt_personas::select( DB::raw('per_icodigo as value, per_sncorto as label'))->get();

        foreach ($bank as $b){
            $banco = [
                $b->value =>$b->label,
            ];
        }

        return view('mods.tbl_cus_cuentas.form')->with([
            'oper' => 'add',
            'item' => null,
            'banco' => $banco,
            'title' => 'Nuevo registro',
            'route' => route('custodios.store')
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

            $item = new tbl_cus_cuentas();

            $item->cus_stp_cuenta = $request->cus_stp_cuenta;
            $item->cus_snumero = $request->cus_snumero;
            $item->cus_icustodio = $request->cus_icustodio;
            $item->cus_icta_banco = 0;
            $item->cus_itipo = $request->cus_itipo;
            $item->cus_ititular = 1000;
            $item->cus_fapertura = Carbon::now();
            $item->cus_cestado = 1;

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
        $item = tbl_cus_cuentas::find($id);
        $banco = tbl_itt_personas::select( DB::raw('per_icodigo as value, per_sncorto as label'))->get();
        return view('mods.tbl_cus_cuentas.form')->with([
            'oper' => 'info',
            'item' => $item,
            'banco' => $banco,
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
        $item = tbl_cus_cuentas::find($id);
        $banco = tbl_itt_personas::select( DB::raw('per_icodigo as value, per_sncorto as label'))->get();

        return view('mods.tbl_cus_cuentas.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'banco' => $banco,
            'title' => 'Modificacion de registro',
            'route' => route('custodios.update', ['id' => $id])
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
        $item = tbl_cus_cuentas::find($id);
        if ($item !== null) {

            $item->cus_stp_cuenta = $request->cus_stp_cuenta;
            $item->cus_snumero = $request->cus_snumero;
            $item->cus_icustodio = $request->cus_icustodio;
            $item->cus_icta_banco = $request->cus_icta_banco;
            $item->cus_itipo = $request->cus_itipo;
            $item->cus_ititular = $request->cus_ititular;
            $item->cus_fapertura = $request->cus_fapertura;
            $item->cus_cestado = $request->cus_cestado;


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
        $item = tbl_cus_cuentas::find($id);
        if ($item !== null) {

//            $item->delete();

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

            $model = tbl_cus_cuentas::select(DB::raw('cus_cuentas.*, per_personas.per_sncorto'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio');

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

            $item = tbl_cus_cuentas::findorfail($id);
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

            $items = tbl_cus_cuentas::all();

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

            $items = tbl_cus_cuentas::all();
            set_excel("tbl_cus_cuentas.xls");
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
                $item = tbl_cus_cuentas::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
