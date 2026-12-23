<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class CustodiaClientesController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Custodia Por Clientes';
        $this->description = 'Custodias por Clientes';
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


        return view('mods.CustodiaClientes.index', compact('title', 'description', 'privileges'));
    }

    public function home()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.CustodiaClientes.home', compact('title', 'description', 'privileges'));
    }

    /**
     * Extrae los salidos de las cient6a en euna solia consulta
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function records(Request $request)
    {
        try {

            $search = strtolower($request->search['value']);

            $searchStr = "";
            if (!empty($search)) {
                $searchStr = " and (lower(per_personas.per_sncorto) like '%{$search}%' or lower(val_valores.val_isin) like '%{$search}%')";
            }

            $sql = "
select val_transaccion.trv_icartera as trv_icartera,
       val_transaccion.trv_svalor as trv_svalor,
       tipoGenerico.descripcion as tipo_generico,
       val_valores.val_isin as val_isin,
       val_valores.vrf_fvencimiento as vrf_fvencimiento,
       val_valores.val_sdescripcion as val_sdescripcion,
       val_valores.val_ult_precio as val_ult_precio,
       val_valores.val_ult_fecha as val_ult_fecha,
       val_valores.val_sdiv_emision as val_sdiv_emision,
       per_personas.per_sncorto as per_sncorto,
       (select SUM(IF(i.trv_stipogen = 'C', i.trv_dcantidad, i.trv_dcantidad * -1))
        FROM ebanking_new.val_transaccion as i
        WHERE i.trv_icartera = val_transaccion.trv_icartera
          and i.trv_svalor = val_transaccion.trv_svalor
          and i.deleted_at is null
        limit 1)                as bono_saldo
from `val_transaccion`
         inner join adm_carteras carteraInfo on `carteraInfo`.`car_inumero` = `val_transaccion`.`trv_icartera`
         inner join `per_personas` on `per_personas`.`per_icodigo` = `carteraInfo`.`car_icliente`
         inner join `val_valores`
                    on `val_scodigo` = `val_transaccion`.`trv_svalor` and `vrf_fvencimiento` >= '2023-06-28' and
                       `val_ctipo` = '11'
         inner join tb_tipo_valores tipoGenerico on `tipoGenerico`.`codigo` = `val_valores`.`val_ctipo`
where `val_transaccion`.`trv_fvalor` <= '" . Carbon::now()->format('Y-m-d') . "'
  and `val_transaccion`.`deleted_at` is null {$searchStr}
HAVING bono_saldo > 0";

            $d = DB::connection('Quadrahosting_sqlserver')->select(DB::raw($sql));

            return Datatables::of($d)
                ->filter(function ($query) {
                })
                ->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

}
