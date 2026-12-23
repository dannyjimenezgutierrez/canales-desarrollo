<?php

namespace App\Http\Controllers;

use App\Models\aud_logs;
use App\Models\Audlogs;
use App\Models\bloqueo_cuenta;
use App\Models\bloqueo_cuenta_log;
use App\Models\tbl_itt_personas;
use App\Models\Cuentas;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;
use App\Models\Persona;
use App\Extentions\Utils;

class BloqueosController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(Fpdf $pdf)
    {
        $this->pdf = $pdf;
        $this->title = 'Bloqueo de Cuentas';
        $this->description = 'Modulo de Bloqueo de transacciones automaticas a cuentas';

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

        return view('mods.bloqueo_tarjetas.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

        try {
            $title = 'Asignar bloqueo a cuentas';
            return view('mods.bloqueo_tarjetas.form', compact('title'));
        }catch (\Exception $e) {
            return response()->json(['ok' => false]);
        }
    }

    public function store(Request $request)
    {
        try {

            $rev = bloqueo_cuenta::where('cuenta',$request->cuentas)->first();

            if($rev == null){
                $bloq = new bloqueo_cuenta();
                $bloq->codigo_cliente = $request->codigos;
                $bloq->cuenta = $request->cuentas;
                $bloq->usuario_nombre = $request->persona;
                $bloq->bloqueo =1;
                $bloq->save();
            }else{
                throw new \Exception('La cuenta ya existe en la tabla');
            }



            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }

    public function editar($id){
        try {
            $title='Editar Cuenta bloqueada';
            $bloq = bloqueo_cuenta::where('id', $id)
                ->first();

            return view('mods.bloqueo_tarjetas.formEdit', compact('title', 'bloq'));
        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }

    public function editar_save(Request $request){
        try {

            $bloq = bloqueo_cuenta::where('id', $request->id)
                ->first();

            $bloq->bloqueo =$request->bloqueo;
            $bloq->save();
            return response()->json(['ok' => true]);


        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }

    public function records(){
        try {
            $model = bloqueo_cuenta::select('*');
            return Datatables::of($model)->make();
        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }


    public function get_cuentas($codigo){
        try {
            $cuentas_core = Cuentas::where('ccuenta', $codigo)
                ->where('cestatuscuenta','002')
                ->where('fhasta', Utils::FNCFHASTA())
                ->get();
            $cod_core = Cuentas::where('ccuenta', $codigo)
                ->where('cestatuscuenta','002')
                ->where('fhasta', Utils::FNCFHASTA())
                ->first();
            $persona = Persona::where('cpersona', $cod_core->cpersona_cliente)
                ->where('fhasta', Utils::FNCFHASTA())
                ->first();


            $info = [
                'persona' => $persona,
                'cuentas' => $cuentas_core
            ];


            return response()->json(["ok" => true, 'information' => $info]);

        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }

    private function historico(){
        try {

        }catch (\Exception $e) {
            return response()->json(['ok' => false, 'message'=>$e->getMessage()]);
        }
    }




}
