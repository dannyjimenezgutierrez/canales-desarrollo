<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\adm_carteras;
use App\Models\Cuentas;
use App\Models\tbl_cb_clientes;
use App\Models\tbl_itt_personas;
use App\Models\TPersona;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;


class CarterasController extends Controller
{
    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Carteras de clientes';
        $this->description = 'Administracion de carteras';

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

        return view('mods.carteras.index', compact('title', 'description', 'privileges'));
    }

    public function view_list()
    {
        $privileges = $this->privileges;

        return view('mods.carteras.list', compact('privileges'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {

        $clientes = tbl_itt_personas::select(DB::raw('per_icodigo as value, per_sncorto as label'))->orderBy('per_sncorto', 'asc')->get();

        return view('mods.carteras.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Agregar nueva cartera',
            'route' => route('carteras.store'),
            'clientes' => $clientes,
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

            /**
             * Buscar el nro. de documento de cliente en el CORE
             */
            $persona = tbl_itt_personas::where('per_icodigo', $request->cliente)->first();
            if (is_null($persona))
                throw new \Exception('El nro de clienrte no encontrado!');

            /**
             * Agregar kas cuentas bancarias asociadas al cliente
             */
            $cuentas_core = Cuentas::where('cpersona_cliente', $request->codigo)
                ->where('fhasta', Utils::FNCFHASTA())
                ->get();


            if (!is_null($cuentas_core)) {

                foreach ($cuentas_core as $item) {

                    /**
                     * Agregar la cuenta a la cartera de cuentas de usuario
                     */
                    $cuenta = new tbl_cb_clientes();

                    $cuenta->cta_cpersona_cliente = $item->cpersona_cliente;
                    $cuenta->cta_nombrecuenta = $item->nombrecuenta;
                    $cuenta->cta_ccuenta = $item->ccuenta;
                    $cuenta->cta_fch_reg = Carbon::now();
                    $cuenta->cta_status = "0";
                    $cuenta->cta_moneda = $item->cmoneda;

                    $cuenta->save();

                    /**
                     * Crear la cartera de usuario
                     */
                    $cartera = new adm_carteras();

                    $cartera->car_fapertura = Carbon::now();
                    $cartera->car_stp_cartera = "CL02";
                    $cartera->car_icliente = $persona->per_icodigo;
                    $cartera->car_sdiv_base = $item->cmoneda;
                    $cartera->car_igerente = "1257";
                    $cartera->car_dmargen_per = "100";
                    $cartera->car_ctp_especial = true;
                    $cartera->car_cestado = "0";
                    $cartera->car_scontable = "00";
                    $cartera->car_cb_cliente = $request->codigo;
                    $cartera->car_cb_cuenta = $item->ccuenta;

                    $cartera->save();

                }
            }


            return response()->json(['message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $item = User::find($id);
        return view('mods.carteras.form')->with([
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
        $item = User::find($id);
        return view('mods.carteras.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('User.update', ['id' => $id])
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
        try {
            $item = adm_carteras::find($id);
            if ($item !== null) {


                $item->save();

                return response()->json(['message' => 'Registro almacenado'], 200);
            } else {
                return response()->json(['message' => 'Registro no encontrado'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = adm_carteras::find($id);
        if ($item !== null) {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }


    public function records()
    {
        try {

            $model = adm_carteras::select(DB::raw('*'))
                ->whereNotIn('car_cb_cliente', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')])
                ->whereRaw('car_cb_cuenta not in ('.base64_decode(env('DDDCU')).')')
                ->with('cliente');
            return Datatables::of($model)->toJson();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }


}
