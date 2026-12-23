<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\cmu_clientes_notas;
use App\Models\Persona;
use App\Models\tbl_adm_carteras;
use App\Models\TPersona;
use App\Models\TPersonaDirecciones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;


class ClientesController extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Clientes';
        $this->description = 'Fichas de clientes';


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

        return view('mods.clientes.index', compact('title', 'description', 'privileges'));
    }

    public function view_list()
    {
        $privileges = $this->privileges;
        return view('mods.clientes.home', compact('privileges'));
    }

    public function view_detail($id = 0)
    {
        if ($id != 0) {

            $cliente = TPersona::whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                ->where('CPERSONA', $id)
                ->where('FHASTA', Utils::FNCFHASTA())->first();

            $direcciones = TPersonaDirecciones::where('CPERSONA', $id)->where('fhasta', Utils::FNCFHASTA())->get();

            $data = tbl_adm_carteras::where('car_cb_cliente', $id)->get();

            $carteras = [];
            foreach ($data as $cartera) {


                $posiciones = Utils::FM_Portafolio_Custodia($cartera->car_inumero);

                $carteras[] = [
                    'numero' => $cartera->car_inumero,
                    'tipo_cuenta' => Utils::FM_Clase_Portaf($cartera->car_ctp_especial),
                    'divisa' => $cartera->car_sdiv_base,
                    'numero_cuenta' => $cartera->car_cb_cuenta,
                    'posiciones' => $posiciones,
                ];
            }

            return view('mods.clientes.view_detail', compact('cliente', 'carteras', 'direcciones'));
        } else {
            return $this->view_list();
        }
    }

    public function view_portfolio($id = 0)
    {
        if ($id != 0) {

            $posiciones = Utils::FM_Portafolio_Custodia($id);

            $saldos = Utils::FMBus_Saldos_Custodios($id);

            $cartera = tbl_adm_carteras::where('car_inumero', $id)->first();

            return view('mods.clientes.view_portfolio', compact('cartera', 'posiciones', 'saldos'));

        } else {
        }
    }

    public function records()
    {
        try {

            $model = TPersona::select(DB::raw('
            TPERSONADIRECCIONES.DIRECCION,
            TPERSONA.CPERSONA,
            TPERSONA.FDESDE,
            TPERSONA.CTIPOPERSONA,
            TPERSONA.NOMBRELEGAL,
            TPERSONA.NOMBREPREFERIDO,
            TPERSONA.CPAIS,
            TPERSONA.CIDIOMA,
            TPERSONA.IDENTIFICACION,
            TPERSONA.CTIPOIDENTIFICACION,
            TPERSONA.EXONERADOIMPUESTO'))
                ->whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                ->leftJoin('TPERSONADIRECCIONES', function ($q) {
                    $q->on('TPERSONADIRECCIONES.CPERSONA', '=', 'TPERSONA.CPERSONA')
                        ->where('TPERSONADIRECCIONES.CTIPODIRECCION', '=', 'CE');
                })
                ->whereRaw("(TPERSONA.CPERSONA not in ('".env('DDDSSCC')."', '".env('DDDSSCC2')."', '".env('DDDSSCC3')."'))")
                ->where('TPERSONA.FHASTA', Utils::FNCFHASTA());

            return Datatables::of($model)->toJson();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    /**
     * Mostrar el formulario del cliente para los comentarios
     */
    public function view_comments($cpersona)
    {
        $cliente = Persona::where('cpersona', $cpersona)->first();
        $title = "Comentarios de Clientes";
        $route = route('clientes.save.comments');
        $notas = cmu_clientes_notas::where('cliente_id', $cpersona)->get();
        return view('mods.clientes.frmComentarios', compact('cliente', 'title', 'route', 'notas'));
    }

    /**
     * Guardar el comentario del cliente
     *
     * @param Request $request
     */
    public function save_comments(Request $request)
    {
        $respuesta = [];
        try {
            $cliente = Persona::where('cpersona', $request->cpersona)->first();
            if (!is_null($cliente)) {

                $nota = cmu_clientes_notas::create([
                    'cliente_id' => $request->cpersona,
                    'titulo' => $request->titulo,
                    'texto' => $request->texto,
                ]);

                $respuesta['ok'] = true;
                $respuesta['data'] = $cliente;
                $respuesta['nota'] = $nota;

            } else {
                $respuesta['ok'] = false;
            }
        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['linea'] = $e->getLine();
            $respuesta['msg'] = $e->getMessage();
        }

        return response()->json($respuesta);

    }

    // public function delete_comments($id)
    // {


    //     try {
    //         $cliente = Persona::where('cpersona', $request->cpersona)->first();
    //         if (!is_null($cliente)) {

    //             $nota = cmu_clientes_notas::find([
    //                 'cliente_id' => $request->cpersona,
    //                 'titulo' => $request->titulo,
    //                 'texto' => $request->texto,
    //             ]);

    //             $nota->delete();

    //             $respuesta['ok'] = true;
    //             $respuesta['data'] = $cliente;
    //             $respuesta['nota'] = $nota;

    //         } else {
    //             $respuesta['ok'] = false;
    //         }
    //     } catch (\Exception $e) {
    //         $respuesta['ok'] = false;
    //         $respuesta['linea'] = $e->getLine();
    //         $respuesta['msg'] = $e->getMessage();
    //     }


    // }


}
