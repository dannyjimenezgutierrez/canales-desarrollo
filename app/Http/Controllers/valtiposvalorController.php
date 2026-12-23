<?php

namespace App\Http\Controllers;

use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tb_tipo_valores;
use App\Models\tbl_adm_tipos_cartera;
use App\Models\Valtiposvalor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class valtiposvalorController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Tipo De Valores';
        $this->description = 'Administración de tipos de valores';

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

        return view('mods.valtiposvalor.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $tiposValores = tb_tipo_valores::select(DB::raw('codigo as value, descripcion as label'))->get();

        $eventosEmisor = tbl_adm_tipos_cartera::select(DB::raw('tpc_scodigo as value, tpc_sdescripcion as label'))->get();

        return view('mods.valtiposvalor.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('valtiposvalor.store'),
            'tiposValores' => $tiposValores,
            'eventosEmisor' => $eventosEmisor,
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

            $item = new Valtiposvalor();
            $item->tva_scodigo = $request->tva_scodigo;
            $item->tva_sdesc = $request->tva_sdesc;
            $item->tva_ctipo = $request->tva_ctipo;
            $item->tva_idecprecio = $request->tva_idecprecio;
            $item->tva_ideccantidad = $request->tva_ideccantidad;
            $item->tva_saux_cont = $request->tva_saux_cont;
            $item->tva_stp_emisor = $request->tva_stp_emisor;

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
        $item = Valtiposvalor::find($id);
        return view('mods.valtiposvalor.form')->with([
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
        $item = Valtiposvalor::find($id);
        return view('mods.valtiposvalor.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('valtiposvalor.update', ['id' => $id])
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
        $item = Valtiposvalor::find($id);
        if ($item !== null) {
            $item->tva_scodigo = $request->tva_scodigo;
            $item->tva_sdesc = $request->tva_sdesc;
            $item->tva_ctipo = $request->tva_ctipo;
            $item->tva_idecprecio = $request->tva_idecprecio;
            $item->tva_ideccantidad = $request->tva_ideccantidad;
            $item->tva_saux_cont = $request->tva_saux_cont;
            $item->tva_stp_emisor = $request->tva_stp_emisor;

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
        $item = Valtiposvalor::find($id);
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

            $model = Valtiposvalor::with('tipo');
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

            $item = Valtiposvalor::findorfail($id);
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
            // Field: tva_scodigo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_scodigo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_scodigo);
            // ----------------------------------------------
            // Field: tva_sdesc
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_sdesc');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_sdesc);
            // ----------------------------------------------
            // Field: tva_ctipo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_ctipo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_ctipo);
            // ----------------------------------------------
            // Field: tva_idecprecio
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_idecprecio');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_idecprecio);
            // ----------------------------------------------
            // Field: tva_ideccantidad
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_ideccantidad');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_ideccantidad);
            // ----------------------------------------------
            // Field: tva_saux_cont
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_saux_cont');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_saux_cont);
            // ----------------------------------------------
            // Field: tva_stp_emisor
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_stp_emisor');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_stp_emisor);
            // ----------------------------------------------
            // Field: tva_dmonto_pr
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_dmonto_pr');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_dmonto_pr);
            // ----------------------------------------------
            // Field: tva_iplazo_pr
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_iplazo_pr');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_iplazo_pr);
            // ----------------------------------------------
            // Field: tva_ctpop_pr
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tva_ctpop_pr');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tva_ctpop_pr);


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

            $items = Valtiposvalor::all();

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
                    'tva_scodigo',
                    'tva_sdesc',
                    'tva_ctipo',
                    'tva_idecprecio',
                    'tva_ideccantidad',
                    'tva_saux_cont',
                    'tva_stp_emisor',
                    'tva_dmonto_pr',
                    'tva_iplazo_pr',
                    'tva_ctpop_pr',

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

            $items = Valtiposvalor::all();
            set_excel("Valtiposvalor.xls");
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
                $item = Valtiposvalor::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
