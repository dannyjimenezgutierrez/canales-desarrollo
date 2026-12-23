<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\aud_logs;
use App\Models\Audlogs;
use App\Models\Imagenes;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\TPersonaDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;

class documentosController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Documentos';
        $this->description = 'Lista de documentos de clientes';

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

        return view('mods.documentos.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $imagen = Imagenes::where('cimagen', $id)->first();

        if (!is_null($imagen)) {
            return response($imagen->imagen)->header('Content-Type', $imagen->nombrearchivo);
        }

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {

    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {

    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records()
    {
        try {

            $model = TPersonaDocumentos::select(DB::raw('*'))->with('persona', 'imagen')
                ->where('fhasta', Utils::FNCFHASTA());
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


}
