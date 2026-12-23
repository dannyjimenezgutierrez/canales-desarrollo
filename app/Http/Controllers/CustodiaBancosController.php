<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\adm_carteras;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_val_transaccion;
use App\Models\tbl_val_valores;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;


class CustodiaBancosController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Custodia Por Bancos';
        $this->description = 'Custodia por bancos';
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
        $data = [];
        $custodios = tbl_cus_cuentas::with('cliente')->get();
        foreach ($custodios as $custodio) {

            $titulos = tbl_val_transaccion::select(['trv_svalor'])
                ->where('trv_icustodio', $custodio->cus_icuenta)
                ->whereNotIn('trv_icartera', [1])
                ->groupBy('trv_svalor')
                ->join('val_valores', function ($join) {
                    $join->on("val_scodigo", '=', 'val_transaccion.trv_svalor');
                })->get();

            foreach ($titulos as $titulo) {
                $saldo = tbl_val_transaccion::select(DB::raw("SUM(IF(trv_stipogen='C',trv_dcantidad,trv_dcantidad*-1)) as saldo"))
                    ->where('trv_icustodio', $custodio->cus_icuenta)
                    ->whereNotIn('trv_icartera', [1])
                    ->where('trv_svalor', $titulo->trv_svalor)->first();
                if ($saldo->saldo > 0) {
                    $tituloInfo = tbl_val_valores::where('val_scodigo', $titulo->trv_svalor)->with('tipoGenerico')->first();
                    if (!empty($tituloInfo->vrf_fvencimiento)) {
                        if ($tituloInfo->vrf_fvencimiento->gt(Carbon::now())) {
                            $data[] = [
                                'carteraInfo' => $custodio,
                                'tituloInfo' => $tituloInfo,
                                'saldo' => $saldo->saldo
                            ];
                        }
                    } else {
                        $data[] = [
                            'carteraInfo' => $custodio,
                            'tituloInfo' => $tituloInfo,
                            'saldo' => $saldo->saldo
                        ];

                    }


                }
            }
        }

        return view('mods.custodiaBanco.index', compact('title', 'description', 'privileges', 'data'));
    }

    public function home()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;


        return view('mods.custodiaBanco.home', compact('title', 'description', 'privileges'));
    }

    public function detalle($codigo = "")
    {

        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        $info = tbl_cus_cuentas::select(DB::raw('*'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio')
            ->where('cus_icuenta', $codigo)->first();

//
//        $sqlStr = "val_transaccion.trv_svalor,
//        val_valores.val_sdescripcion,
//        val_valores.val_sdiv_emision,
//        trv_icustodio,
//        val_valores.val_ctipo, ";
//        $sqlStr = $sqlStr . " ( ";
//        $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
//        $sqlStr = $sqlStr . " 	  FROM val_transaccion b ";
//        $sqlStr = $sqlStr . " 	 WHERE b.trv_svalor = val_transaccion.trv_svalor ";
//        $sqlStr = $sqlStr . " 	   AND val_transaccion.trv_icustodio = b.trv_icustodio ";
//        $sqlStr = $sqlStr . " 	   AND b.trv_stipogen = 'C' ";
//        $sqlStr = $sqlStr . " ) ";
//        $sqlStr = $sqlStr . " as Compras, ";
//        $sqlStr = $sqlStr . " ( ";
//        $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
//        $sqlStr = $sqlStr . " 	  FROM val_transaccion c ";
//        $sqlStr = $sqlStr . " 	 WHERE c.trv_svalor = val_transaccion.trv_svalor ";
//        $sqlStr = $sqlStr . " 	   AND val_transaccion.trv_icustodio = c.trv_icustodio ";
//        $sqlStr = $sqlStr . " 	   AND c.trv_stipogen = 'V' ";
//        $sqlStr = $sqlStr . " ) as Ventas   ";
//
//        $valores = tbl_val_transaccion::select(DB::raw($sqlStr))
//            ->join('val_valores', 'val_valores.val_scodigo', 'val_transaccion.trv_svalor')
//            ->where('val_transaccion.trv_icustodio', $codigo)
//            ->where('val_transaccion.trv_icartera', '>', '1')
//            ->groupBy('val_transaccion.trv_svalor')
//            ->groupBy('val_valores.val_sdescripcion')
//            ->groupBy('val_valores.val_sdiv_emision')
//            ->groupBy('val_transaccion.trv_icustodio')
//            ->groupBy('val_valores.val_ctipo')->get();

        $saldos = Utils::FMBus_Saldos_Custodios("", "", $codigo);
//        $saldos2 = Utils::FMBus_Saldos_Custodios2($codigo);
        $valores_arr = [];
        foreach ($saldos as $item) {
            @$valores_arr[Utils::FMDes_Tipo_Titulo($item->val_ctipo)][$item->val_sdiv_emision]['saldo'] += $item->bono_saldo;
            @$valores_arr[Utils::FMDes_Tipo_Titulo($item->val_ctipo)][$item->val_sdiv_emision]['items'][] = $item;
        }

        return view('mods.custodiaBanco.detalles', compact('title', 'description', 'privileges', 'info', 'valores_arr'));


    }

    /**
     * Extrae los salidos de las cient6a en euna solia consulta
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function records()
    {
        try {

            $model = tbl_cus_cuentas::select(DB::raw('*'))
                ->join('per_personas', 'per_personas.per_icodigo', 'cus_cuentas.cus_icustodio');

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    /**
     * Extrae los salidos de las cient6a en euna solia consulta
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function detalle_decords($trv_icustodio)
    {
        try {

            $sqlStr = "val_transaccion.trv_svalor, val_valores.val_sdescripcion, val_valores.val_sdiv_emision, trv_icustodio, val_valores.val_ctipo, ";
            $sqlStr = $sqlStr . " ( ";
            $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
            $sqlStr = $sqlStr . " 	  FROM val_transaccion b ";
            $sqlStr = $sqlStr . " 	 WHERE b.trv_svalor = val_transaccion.trv_svalor ";
            $sqlStr = $sqlStr . " 	   AND val_transaccion.trv_icustodio = b.trv_icustodio ";
            $sqlStr = $sqlStr . " 	   AND b.trv_stipogen = 'C' ";
            $sqlStr = $sqlStr . " ) ";
            $sqlStr = $sqlStr . " - ";
            $sqlStr = $sqlStr . " ( ";
            $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
            $sqlStr = $sqlStr . " 	  FROM val_transaccion c ";
            $sqlStr = $sqlStr . " 	 WHERE c.trv_svalor = val_transaccion.trv_svalor ";
            $sqlStr = $sqlStr . " 	   AND val_transaccion.trv_icustodio = c.trv_icustodio ";
            $sqlStr = $sqlStr . " 	   AND c.trv_stipogen = 'V' ";
            $sqlStr = $sqlStr . " ) as bono_saldo   ";

            $model = tbl_val_transaccion::select(DB::raw($sqlStr))
                ->join('val_valores', 'val_valores.val_scodigo', 'val_transaccion.trv_svalor')
                ->where('val_transaccion.trv_icustodio', $trv_icustodio)
                ->where('val_transaccion.trv_icartera', '>', '1')
                ->groupBy('val_transaccion.trv_svalor')
                ->groupBy('val_valores.val_sdescripcion')
                ->groupBy('val_valores.val_sdiv_emision')
                ->groupBy('val_transaccion.trv_icustodio')
                ->groupBy('val_valores.val_ctipo');

//            $sqlStr = $sqlStr . "   AND a.trv_icartera > 1 ";
//            $sqlStr = $sqlStr . " GROUP BY a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, trv_icustodio, b.val_ctipo ";
//            $sqlStr = $sqlStr . " ORDER BY a.trv_svalor ";

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }


}
