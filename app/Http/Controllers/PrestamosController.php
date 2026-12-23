<?php

namespace App\Http\Controllers;

use App\Models\adm_carteras;
use Codedge\Fpdf\Fpdf\Fpdf;
use App\Extentions\Utils;
use App\Models\tbl_cus_cuentas;
use App\Models\tbl_itt_personas;
use App\Models\tbl_trn_tipos_transac;
use App\Models\tbl_val_eventos;
use App\Models\tbl_val_operacion;
use App\Models\tbl_val_transaccion;
use App\Models\tbl_val_valores;
use App\Models\Persona;
use App\Models\TCuentaColocaciones;
use App\Models\TSaldos;
use App\Models\TCuenta;
use App\Models\TCuentaCategoriasTasas;
use App\Models\TProducto;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class PrestamosController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Prestamos';
        $this->description = 'Reporte Prestamos';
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

        return view('mods.prestamos.index', compact('title', 'description', 'privileges'));
    }

    public function get_records()
    {
        try {
            $model = DB::connection("oracle")->select('select "TCUENTA"."CCUENTA",
       "TCUENTA"."CSUBSISTEMA",
       "TCUENTA"."CCLASIFICACIONCONTABLE",
       "TCUENTA"."CPRODUCTO" as "COD",
       "TCUENTA"."CESTATUSCUENTA",
       "TCUENTA"."CPERSONA_CLIENTE",
       "TP"."NOMBRELEGAL"    as "NAME",
       "TP"."IDENTIFICACION" as "IDENTIFICACION",
       "TCC"."CCUENTA"       as "NUMPRESTA",
       "TCC"."FDESEMBOLSO"   as "FECDESEM",
       "TCC"."FVENCIMIENTO"  as "FECVENC",
       "TCC"."MONTOPRESTAMO" as "MONTO",
       "TCC"."PLAZO"         as "PLAZO",
       "TCT"."TASA"          as "TASA",
       SUM("TCCS"."CAPITAL") as "CAPITAL",
       SUM("TCCS"."INTERES") as "INTERES",
       "TCCS"."ESTATUSPAGO"  as "ESTATUSCUOTAS",
       "TCCS"."FPAGO"        as "FPAGO",
       "TCCS"."FVENCIMIENTO" as "FVENCIMIENTO",
       "TCCS"."CMONEDA"      as "CMONEDA",
       "TCCS"."FHASTA"       as "FHASTACUOTAS",
       "TPP"."DESCRIPCION"   as "PRODUCTO"
from "TCUENTA"
         inner join "TPERSONA" tp on "TCUENTA"."CPERSONA_CLIENTE" = "TP"."CPERSONA" AND "TP".FHASTA = FNCFHASTA()
         inner join "TCUENTACOLOCACIONES" tcc on "TCUENTA"."CCUENTA" = "TCC"."CCUENTA" AND "TCC".FHASTA = FNCFHASTA()
         inner join "TCUENTACATEGORIASTASAS" tct on "TCUENTA"."CCUENTA" = "TCT"."CCUENTA" AND "TCT".FHASTA = FNCFHASTA()
         INNER JOIN (
  SELECT
    "CCUENTA",
    SUM("CAPITAL") as "CAPITAL",
    SUM("INTERES") as "INTERES",
    MAX("ESTATUSPAGO") as "ESTATUSPAGO",
    MAX("FPAGO") as "FPAGO",
    MAX("CMONEDA") as "CMONEDA",
    MIN("FVENCIMIENTO") as "FVENCIMIENTO",
    MAX("FHASTA") as "FHASTA"
  FROM "TCUENTACUOTAS"
  WHERE "ESTATUSPAGO" IS NULL AND "FPAGO" IS NULL AND "FHASTA" = FNCFHASTA()
  GROUP BY "CCUENTA"
) "TCCS" ON "TCUENTA"."CCUENTA" = "TCCS"."CCUENTA" AND "TCCS".FHASTA = FNCFHASTA()
         inner join "TPRODUCTO" tpp on "TCUENTA"."CPRODUCTO" = "TPP"."CPRODUCTO" AND "TPP".CSUBSISTEMA = TCUENTA.CSUBSISTEMA AND "TPP".FHASTA = FNCFHASTA()
where "TCUENTA"."CCUENTA" LIKE \'6%\'
            and ("TCUENTA"."CPRODUCTO" = \'610\' or "TCUENTA"."CPRODUCTO" = \'611\')
            and "TCUENTA"."FHASTA" = FNCFHASTA()
            GROUP BY
  "TCUENTA"."CCUENTA",
  "TCUENTA"."CSUBSISTEMA",
  "TCUENTA"."CCLASIFICACIONCONTABLE",
  "TCUENTA"."CPRODUCTO",
  "TCUENTA"."CESTATUSCUENTA",
  "TCUENTA"."CPERSONA_CLIENTE",
  "TP"."NOMBRELEGAL",
  "TP"."IDENTIFICACION",
  "TCC"."CCUENTA",
  "TCC"."FDESEMBOLSO",
  "TCC"."FVENCIMIENTO",
  "TCC"."MONTOPRESTAMO",
  "TCC"."PLAZO",
  "TCT"."TASA",
  "TCCS"."ESTATUSPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FVENCIMIENTO",
  "TCCS"."CMONEDA",
  "TCCS"."FHASTA",
  "TPP"."DESCRIPCION"');

            return Datatables::of($model)->make($model);

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    public function informe_view()
    {
        try {
            $data = [
//                '0' =>'PDF',
                '1' => 'XLS'
            ];

            $status = [
              '001' => 'SOLICITADO',
              '002' => 'APROBADO',
              '003' => 'ACTIVO',
              '004' => 'VENCIDO',
              '005' => 'CASTIGADO',
              '006' => 'CANCELADO',
              '007' => 'SUSPENSO',
              '019' => 'ANULADO',
            ];

            $producto = DB::connection("oracle")->select('select "TPRODUCTO"."CPRODUCTO",
       "TPRODUCTO"."DESCRIPCION",
       "TPRODUCTO"."CSUBSISTEMA"
        from "TPRODUCTO"
        where ("TPRODUCTO"."CPRODUCTO" = \'610\' or "TPRODUCTO"."CPRODUCTO" = \'611\')
            and "TPRODUCTO"."FHASTA" = FNCFHASTA()');

            return view('mods.prestamos.reporte', compact('data','producto','status'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function informe_view_print($desde, $hasta, $producto, $status)
    {
        $csubsys = substr($producto,4);
        $producto = substr($producto,0,3);

        $desde = Carbon::createFromFormat('Y-m-d', $desde);
        $desde->setTime(00, 00, 00);
        $newdesde = $desde->format('Ymd');

        $hasta = Carbon::createFromFormat('Y-m-d', $hasta);
        $hasta->setTime(23, 59, 59);
        $newhasta = $hasta->format('Ymd');

        $model = DB::connection("oracle")->select('select "TCUENTA"."CCUENTA",
       "TCUENTA"."CSUBSISTEMA",
       "TCUENTA"."CCLASIFICACIONCONTABLE",
       "TCUENTA"."CPRODUCTO" as "COD",
       "TCUENTA"."CESTATUSCUENTA",
       "TCUENTA"."CPERSONA_CLIENTE",
       "TP"."NOMBRELEGAL"    as "NAME",
       "TP"."IDENTIFICACION" as "IDENTIFICACION",
       "TCC"."CCUENTA"       as "NUMPRESTA",
       "TCC"."FDESEMBOLSO"   as "FECDESEM",
       "TCC"."FVENCIMIENTO"  as "FECVENC",
       "TCC"."MONTOPRESTAMO" as "MONTO",
       "TCC"."PLAZO"         as "PLAZO",
       "TCT"."TASA"          as "TASA",
       SUM("TCCS"."CAPITAL") as "CAPITAL",
       SUM("TCCS"."INTERES") as "INTERES",
       "TCCS"."ESTATUSPAGO"  as "ESTATUSCUOTAS",
       "TCCS"."FPAGO"        as "FPAGO",
       "TCCS"."FVENCIMIENTO" as "FVENCIMIENTO",
       "TCCS"."FHASTA"       as "FHASTACUOTAS",
       "TPP"."DESCRIPCION"   as "PRODUCTO"
from "TCUENTA"
         inner join "TPERSONA" tp on "TCUENTA"."CPERSONA_CLIENTE" = "TP"."CPERSONA" AND "TP".FHASTA = FNCFHASTA()
         inner join "TCUENTACATEGORIASTASAS" tct on "TCUENTA"."CCUENTA" = "TCT"."CCUENTA" AND "TCT".FHASTA = FNCFHASTA()
         inner join (SELECT "CCUENTA",
         "FDESEMBOLSO",
         "FVENCIMIENTO",
         "MONTOPRESTAMO",
         "PLAZO",
         "FHASTA"
  FROM "TCUENTACOLOCACIONES"
  WHERE "FDESEMBOLSO" BETWEEN TO_DATE(\''.$desde.'\',\'YYYY-MM-DD HH24:MI:SS\') AND TO_DATE(\''.$hasta.'\',\'YYYY-MM-DD HH24:MI:SS\') AND "FHASTA" = FNCFHASTA()
  GROUP BY "CCUENTA", "FDESEMBOLSO", "FVENCIMIENTO", "MONTOPRESTAMO", "PLAZO", "FHASTA") tcc on "TCUENTA"."CCUENTA" = "TCC"."CCUENTA" AND "TCC".FHASTA = FNCFHASTA()
         INNER JOIN (
  SELECT
    "CCUENTA",
    SUM("CAPITAL") as "CAPITAL",
    SUM("INTERES") as "INTERES",
    MAX("ESTATUSPAGO") as "ESTATUSPAGO",
    MAX("FPAGO") as "FPAGO",
    MIN("FVENCIMIENTO") as "FVENCIMIENTO",
    MAX("FHASTA") as "FHASTA"
  FROM "TCUENTACUOTAS"
  WHERE "ESTATUSPAGO" IS NULL AND "FPAGO" IS NULL AND "FHASTA" = FNCFHASTA()
  GROUP BY "CCUENTA"
) "TCCS" ON "TCUENTA"."CCUENTA" = "TCCS"."CCUENTA" AND "TCCS".FHASTA = FNCFHASTA()
         inner join "TPRODUCTO" tpp on "TCUENTA"."CPRODUCTO" = "TPP"."CPRODUCTO" AND "TPP".FHASTA = FNCFHASTA()
where "TCUENTA"."CCUENTA" LIKE \'6%\'
            and "TCUENTA"."CPRODUCTO" = \''.$producto.'\'
            and "TCUENTA"."CESTATUSCUENTA" = \''.$status.'\'
            and "TCUENTA"."CSUBSISTEMA" = \''.$csubsys.'\'
            and "TCUENTA"."FHASTA" = FNCFHASTA()
            GROUP BY
  "TCUENTA"."CCUENTA",
  "TCUENTA"."CSUBSISTEMA",
  "TCUENTA"."CCLASIFICACIONCONTABLE",
  "TCUENTA"."CPRODUCTO",
  "TCUENTA"."CESTATUSCUENTA",
  "TCUENTA"."CPERSONA_CLIENTE",
  "TP"."NOMBRELEGAL",
  "TP"."IDENTIFICACION",
  "TCC"."CCUENTA",
  "TCC"."FDESEMBOLSO",
  "TCC"."FVENCIMIENTO",
  "TCC"."MONTOPRESTAMO",
  "TCC"."PLAZO",
  "TCT"."TASA",
  "TCCS"."ESTATUSPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FVENCIMIENTO",
  "TCCS"."FHASTA",
  "TPP"."DESCRIPCION"');


        $tmp = "";
        $tmp .= sprintf("<tr>");
        $tmp .= sprintf("<th>Prestamo</th>");
        $tmp .= sprintf("<th>Sucursal</th>");
        $tmp .= sprintf("<th>Oficina</th>");
        $tmp .= sprintf("<th>Identificacion</th>");
        $tmp .= sprintf("<th>Nombre Legal</th>");
        $tmp .= sprintf("<th>Cod</th>");
        $tmp .= sprintf("<th>Producto</th>");
        $tmp .= sprintf("<th>Fecha Desembolso</th>");
        $tmp .= sprintf("<th>Fecha Vencimiento</th>");
        $tmp .= sprintf("<th>Tasa</th>");
        $tmp .= sprintf("<th>Plazo</th>");
        $tmp .= sprintf("<th>Monto</th>");
        $tmp .= sprintf("<th>Capital</th>");
        $tmp .= sprintf("<th>Interes</th>");
        $tmp .= sprintf("<th>Mora</th>");
        $tmp .= sprintf("<th>Estatus</th>");
        $tmp .= sprintf("</tr>");

        $fechaActual = Carbon::now();


        foreach ($model as $models) {

            $fechaPasada = Carbon::createFromFormat('Y-m-d H:i:s', $models->fvencimiento);

            if ($fechaPasada->isPast()) {
                $diasPasados = $fechaActual->diffInDays($fechaPasada);
            } else {
                $diasPasados = '0';
            }

            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("<td>$models->ccuenta</td>");
            $tmp .= sprintf("<td>COMPASS BANK</td>");
            $tmp .= sprintf("<td>COMPASS BANK DOMINICA</td>");
            $tmp .= sprintf("<td>$models->identificacion</td>");
            $tmp .= sprintf("<td>$models->name</td>");
            $tmp .= sprintf("<td>$models->cod</td>");
            $tmp .= sprintf("<td>$models->producto</td>");
            $tmp .= sprintf("<td>$models->fecdesem</td>");
            $tmp .= sprintf("<td>$models->fecvenc</td>");
            $tmp .= sprintf("<td>$models->tasa</td>");
            $tmp .= sprintf("<td>$models->plazo</td>");
            $tmp .= sprintf("<td>$models->monto</td>");
            $tmp .= sprintf("<td>$models->capital</td>");
            $tmp .= sprintf("<td>$models->interes</td>");
            $tmp .= sprintf("<td>$diasPasados</td>");

            switch ($models->cestatuscuenta) {
                case '001':
                    $tmp .= sprintf("<td> SOLICITADO</td>");
                    break;
                case '002':
                    $tmp .= sprintf("<td> APROBADO</td>");
                    break;
                case '003':
                    $tmp .= sprintf("<td> ACTIVO</td>");
                    break;
                case '004':
                    $tmp .= sprintf("<td> VENCIDO</td>");
                    break;
                case '005':
                    $tmp .= sprintf("<td> CASTIGADO</td>");
                    break;
                case '006':
                    $tmp .= sprintf("<td> CANCELADO</td>");
                    break;
                case '007':
                    $tmp .= sprintf("<td> SUSPENSO</td>");
                    break;
                case '019':
                    $tmp .= sprintf("<td> ANULADO</td>");
                    break;
            }
            $tmp .= sprintf("</tr>");

        }

        header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=" . __('Reporte_Prestamos') . ".xls");  //File name extension was wrong
        header("Expires: 0");
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Cache-Control: private", false);
        echo "<table border='1'>$tmp</table>";
    }

    public function informe_view_print2()
    {
        $model = DB::connection("oracle")->select('select "TCUENTA"."CCUENTA",
       "TCUENTA"."CSUBSISTEMA",
       "TCUENTA"."CCLASIFICACIONCONTABLE",
       "TCUENTA"."CPRODUCTO" as "COD",
       "TCUENTA"."CESTATUSCUENTA",
       "TCUENTA"."CPERSONA_CLIENTE",
       "TP"."NOMBRELEGAL"    as "NAME",
       "TP"."IDENTIFICACION" as "IDENTIFICACION",
       "TCC"."CCUENTA"       as "NUMPRESTA",
       "TCC"."FDESEMBOLSO"   as "FECDESEM",
       "TCC"."FVENCIMIENTO"  as "FECVENC",
       "TCC"."MONTOPRESTAMO" as "MONTO",
       "TCC"."PLAZO"         as "PLAZO",
       "TCT"."TASA"          as "TASA",
       SUM("TCCS"."CAPITAL") as "CAPITAL",
       SUM("TCCS"."INTERES") as "INTERES",
       "TCCS"."ESTATUSPAGO"  as "ESTATUSCUOTAS",
       "TCCS"."FPAGO"        as "FPAGO",
       "TCCS"."FVENCIMIENTO" as "FVENCIMIENTO",
       "TCCS"."FHASTA"       as "FHASTACUOTAS",
       "TPP"."DESCRIPCION"   as "PRODUCTO"
from "TCUENTA"
         inner join "TPERSONA" tp on "TCUENTA"."CPERSONA_CLIENTE" = "TP"."CPERSONA" AND "TP".FHASTA = FNCFHASTA()
         inner join "TCUENTACATEGORIASTASAS" tct on "TCUENTA"."CCUENTA" = "TCT"."CCUENTA" AND "TCT".FHASTA = FNCFHASTA()
         inner join "TCUENTACOLOCACIONES" tcc on "TCUENTA"."CCUENTA" = "TCC"."CCUENTA" AND "TCC".FHASTA = FNCFHASTA()
         INNER JOIN (
  SELECT
    "CCUENTA",
    SUM("CAPITAL") as "CAPITAL",
    SUM("INTERES") as "INTERES",
    MAX("ESTATUSPAGO") as "ESTATUSPAGO",
    MAX("FPAGO") as "FPAGO",
    MIN("FVENCIMIENTO") as "FVENCIMIENTO",
    MAX("FHASTA") as "FHASTA"
  FROM "TCUENTACUOTAS"
  WHERE "ESTATUSPAGO" IS NULL AND "FPAGO" IS NULL AND "FHASTA" = FNCFHASTA()
  GROUP BY "CCUENTA"
) "TCCS" ON "TCUENTA"."CCUENTA" = "TCCS"."CCUENTA" AND "TCCS".FHASTA = FNCFHASTA()
         inner join "TPRODUCTO" tpp on "TCUENTA"."CPRODUCTO" = "TPP"."CPRODUCTO" AND "TPP".FHASTA = FNCFHASTA()
where "TCUENTA"."CCUENTA" LIKE \'6%\'
            and ("TCUENTA"."CPRODUCTO" = \'610\' or "TCUENTA"."CPRODUCTO" = \'611\')
            and "TCUENTA"."FHASTA" = FNCFHASTA()
            GROUP BY
  "TCUENTA"."CCUENTA",
  "TCUENTA"."CSUBSISTEMA",
  "TCUENTA"."CCLASIFICACIONCONTABLE",
  "TCUENTA"."CPRODUCTO",
  "TCUENTA"."CESTATUSCUENTA",
  "TCUENTA"."CPERSONA_CLIENTE",
  "TP"."NOMBRELEGAL",
  "TP"."IDENTIFICACION",
  "TCC"."CCUENTA",
  "TCC"."FDESEMBOLSO",
  "TCC"."FVENCIMIENTO",
  "TCC"."MONTOPRESTAMO",
  "TCC"."PLAZO",
  "TCT"."TASA",
  "TCCS"."ESTATUSPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FVENCIMIENTO",
  "TCCS"."FHASTA",
  "TPP"."DESCRIPCION"');


        $tmp = "";
        $tmp .= sprintf("<tr>");
        $tmp .= sprintf("<th>Prestamo</th>");
        $tmp .= sprintf("<th>Sucursal</th>");
        $tmp .= sprintf("<th>Oficina</th>");
        $tmp .= sprintf("<th>Identificacion</th>");
        $tmp .= sprintf("<th>Nombre Legal</th>");
        $tmp .= sprintf("<th>Cod</th>");
        $tmp .= sprintf("<th>Producto</th>");
        $tmp .= sprintf("<th>Fecha Desembolso</th>");
        $tmp .= sprintf("<th>Fecha Vencimiento</th>");
        $tmp .= sprintf("<th>Tasa</th>");
        $tmp .= sprintf("<th>Plazo</th>");
        $tmp .= sprintf("<th>Monto</th>");
        $tmp .= sprintf("<th>Capital</th>");
        $tmp .= sprintf("<th>Interes</th>");
        $tmp .= sprintf("<th>Mora</th>");
        $tmp .= sprintf("<th>Estatus</th>");
        $tmp .= sprintf("</tr>");

        $fechaActual = Carbon::now();


        foreach ($model as $models) {

            $fechaPasada = Carbon::createFromFormat('Y-m-d H:i:s', $models->fvencimiento);

            if ($fechaPasada->isPast()) {
                $diasPasados = $fechaActual->diffInDays($fechaPasada);
            } else {
                $diasPasados = '0';
            }

            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("<td>$models->ccuenta</td>");
            $tmp .= sprintf("<td>COMPASS BANK</td>");
            $tmp .= sprintf("<td>COMPASS BANK DOMINICA</td>");
            $tmp .= sprintf("<td>$models->identificacion</td>");
            $tmp .= sprintf("<td>$models->name</td>");
            $tmp .= sprintf("<td>$models->cod</td>");
            $tmp .= sprintf("<td>$models->producto</td>");
            $tmp .= sprintf("<td>$models->fecdesem</td>");
            $tmp .= sprintf("<td>$models->fecvenc</td>");
            $tmp .= sprintf("<td>$models->tasa</td>");
            $tmp .= sprintf("<td>$models->plazo</td>");
            $tmp .= sprintf("<td>$models->monto</td>");
            $tmp .= sprintf("<td>$models->capital</td>");
            $tmp .= sprintf("<td>$models->interes</td>");
            $tmp .= sprintf("<td>$diasPasados</td>");

            switch ($models->cestatuscuenta) {
                case '001':
                    $tmp .= sprintf("<td> SOLICITADO</td>");
                    break;
                case '002':
                    $tmp .= sprintf("<td> APROBADO</td>");
                    break;
                case '003':
                    $tmp .= sprintf("<td> ACTIVO</td>");
                    break;
                case '004':
                    $tmp .= sprintf("<td> VENCIDO</td>");
                    break;
                case '005':
                    $tmp .= sprintf("<td> CASTIGADO</td>");
                    break;
                case '006':
                    $tmp .= sprintf("<td> CANCELADO</td>");
                    break;
                case '007':
                    $tmp .= sprintf("<td> SUSPENSO</td>");
                    break;
                case '019':
                    $tmp .= sprintf("<td> ANULADO</td>");
                    break;
            }
            $tmp .= sprintf("</tr>");

        }

        header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=" . __('Reporte_Prestamos') . ".xls");  //File name extension was wrong
        header("Expires: 0");
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Cache-Control: private", false);
        echo "<table border='1'>$tmp</table>";
    }

    public function pdf_1(fpdf $fpdf, $id)
    {

        try {

            $model = DB::connection("oracle")->select('select "TCUENTA"."CCUENTA",
       "TCUENTA"."CSUBSISTEMA",
       "TCUENTA"."CCLASIFICACIONCONTABLE",
       "TCUENTA"."CPRODUCTO" as "COD",
       "TCUENTA"."CESTATUSCUENTA",
       "TCUENTA"."CPERSONA_CLIENTE",
       "TP"."NOMBRELEGAL"    as "NAME",
       "TP"."IDENTIFICACION" as "IDENTIFICACION",
       "TCC"."CCUENTA"       as "NUMPRESTA",
       "TCC"."FDESEMBOLSO"   as "FECDESEM",
       "TCC"."FVENCIMIENTO"  as "FECVENC",
       "TCC"."MONTOPRESTAMO" as "MONTO",
       "TCC"."PLAZO"         as "PLAZO",
       "TCT"."TASA"          as "TASA",
       SUM("TCCS"."CAPITAL") as "CAPITAL",
       SUM("TCCS"."INTERES") as "INTERES",
       "TCCS"."ESTATUSPAGO"  as "ESTATUSCUOTAS",
       "TCCS"."FPAGO"        as "FPAGO",
       "TCCS"."FVENCIMIENTO" as "FVENCIMIENTO",
       "TCCS"."FHASTA"       as "FHASTACUOTAS",
       "TCCS"."CMONEDA"      as "CMONEDA",
       "TPP"."DESCRIPCION"   as "PRODUCTO"
from "TCUENTA"
         inner join "TPERSONA" tp on "TCUENTA"."CPERSONA_CLIENTE" = "TP"."CPERSONA" AND "TP".FHASTA = FNCFHASTA()
         inner join "TCUENTACOLOCACIONES" tcc on "TCUENTA"."CCUENTA" = "TCC"."CCUENTA" AND "TCC".FHASTA = FNCFHASTA()
         inner join "TCUENTACATEGORIASTASAS" tct on "TCUENTA"."CCUENTA" = "TCT"."CCUENTA" AND "TCT".FHASTA = FNCFHASTA()
         INNER JOIN (
  SELECT
    "CCUENTA",
    SUM("CAPITAL") as "CAPITAL",
    SUM("INTERES") as "INTERES",
    MAX("ESTATUSPAGO") as "ESTATUSPAGO",
    MAX("FPAGO") as "FPAGO",
    MAX("CMONEDA") as "CMONEDA",
    MIN("FVENCIMIENTO") as "FVENCIMIENTO",
    MAX("FHASTA") as "FHASTA"
  FROM "TCUENTACUOTAS"
  WHERE "ESTATUSPAGO" IS NULL AND "FPAGO" IS NULL AND "FHASTA" = FNCFHASTA()
  GROUP BY "CCUENTA"
) "TCCS" ON "TCUENTA"."CCUENTA" = "TCCS"."CCUENTA" AND "TCCS".FHASTA = FNCFHASTA()
         inner join "TPRODUCTO" tpp on "TCUENTA"."CPRODUCTO" = "TPP"."CPRODUCTO" AND "TPP".FHASTA = FNCFHASTA()
where "TCUENTA"."CCUENTA" = ' . $id . '
            and "TCUENTA"."FHASTA" = FNCFHASTA()
            GROUP BY
  "TCUENTA"."CCUENTA",
  "TCUENTA"."CSUBSISTEMA",
  "TCUENTA"."CCLASIFICACIONCONTABLE",
  "TCUENTA"."CPRODUCTO",
  "TCUENTA"."CESTATUSCUENTA",
  "TCUENTA"."CPERSONA_CLIENTE",
  "TP"."NOMBRELEGAL",
  "TP"."IDENTIFICACION",
  "TCC"."CCUENTA",
  "TCC"."FDESEMBOLSO",
  "TCC"."FVENCIMIENTO",
  "TCC"."MONTOPRESTAMO",
  "TCC"."PLAZO",
  "TCT"."TASA",
  "TCCS"."ESTATUSPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FPAGO",
  "TCCS"."FVENCIMIENTO",
  "TCCS"."CMONEDA",
  "TCCS"."FHASTA",
  "TPP"."DESCRIPCION"');

            $fechaActual = Carbon::now();
            $fechaPasada = Carbon::createFromFormat('Y-m-d H:i:s', $model[0]->fvencimiento);

            if ($fechaPasada->isPast()) {
                $diasPasados = $fechaActual->diffInDays($fechaPasada);
            } else {
                $diasPasados = '0';
            }

            $tasa = $model[0]->tasa ? $model[0]->tasa . '%' : '';
            $status = '';
            switch ($model[0]->cestatuscuenta) {
                case '001':
                    $status = 'SOLICITADO';
                    break;
                case '002':
                    $status = 'APROBADO';
                    break;
                case '003':
                    $status = 'ACTIVO';
                    break;
                case '004':
                    $status = 'VENCIDO';
                    break;
                case '005':
                    $status = 'CASTIGADO';
                    break;
                case '006':
                    $status = 'CANCELADO';
                    break;
                case '007':
                    $status = 'SUSPENSO';
                    break;
                case '019':
                    $status = 'ANULADO';
                    break;
            }

            $h = 6;

            $fpdf = new Fpdf();

            $font = 'Arial';

            $fpdf->AddPage();
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);
            $fpdf->Image(public_path('img/logo.png'), 5, 5, 100);
            $fpdf->SetFont("Arial", '', 6);
            $fpdf->setY(15);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');
            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->setY(25);
            $fpdf->Cell(0, 10, utf8_decode($model[0]->cpersona_cliente), "B", 0, 'R');
            $fpdf->setY(35);
            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->Cell(0, 10, utf8_decode("REPORTE PRESTAMO"), "B", 0, 'C');
            $fpdf->setY(50);//

            $fpdf->SetFont($font, 'B', 10);

            $fpdf->Cell(50, 5, utf8_decode('Préstamo: ' . ($model[0]->ccuenta ?? '')));
            $fpdf->Cell(50, 5, utf8_decode('Sucursal: ' . 'COMPASS BANK'));
            $fpdf->Cell(45, 5, utf8_decode('Oficina: ' . 'COMPASS BANK DOMINICA'));
            $fpdf->Ln();
            $fpdf->Ln();

            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->Cell(0, 10, utf8_decode("Datos Cliente"), "TB", 0, 'C');
            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Ln();
            $fpdf->Ln();

            $fpdf->Cell(50, 5, utf8_decode('Identificación: ' . ($model[0]->identificacion ?? '')));
            $fpdf->Cell(50, 5, utf8_decode('Nombre Legal: ' . ($model[0]->name ?? '')));
            $fpdf->Ln();
            $fpdf->Ln();
            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->Cell(0, 10, utf8_decode("Datos Préstamo"), "TB", 0, 'C');
            $fpdf->SetFont($font, 'B', 10);
            $fpdf->Ln();
            $fpdf->Ln();
            $fpdf->Cell(25, 5, utf8_decode('Cod: ' . ($model[0]->cod ?? '')));
            $fpdf->Cell(35, 5, utf8_decode('Estatus: ' . $status));
            $fpdf->Cell(30, 5, utf8_decode('Moneda: ' . ($model[0]->cmoneda ?? '')));
            $fpdf->Cell(10, 5, utf8_decode('Producto: ' . ($model[0]->producto ?? '')));
            $fpdf->Ln();
            $fpdf->Ln();
            $fpdf->Cell(25, 5, utf8_decode('Tasa: ' . $tasa));
            $fpdf->Cell(25, 5, utf8_decode('Plazo: ' . ($model[0]->plazo ?? '')));
            $fpdf->Cell(40, 5, utf8_decode('Monto: ' . (number_format($model[0]->monto, 2) ?? '')));
            $fpdf->Cell(45, 5, utf8_decode('Capital: ' . (number_format($model[0]->capital, 2) ?? '')));
            $fpdf->Cell(5, 5, utf8_decode('Interés: ' . (number_format($model[0]->interes, 2) ?? '')));
            $fpdf->Ln();
            $fpdf->Ln();
            $fpdf->Cell(75, 5, utf8_decode('Fecha Desembolso: ' . ($model[0]->fecdesem ?? '')));
            $fpdf->Cell(73, 5, utf8_decode('Fecha Vencimiento: ' . ($model[0]->fvencimiento ?? '')));
            $fpdf->Cell(5, 5, utf8_decode('Mora: ' . $diasPasados));
            $fpdf->Ln();
            $pdfContent = $fpdf->Output('', 'S');
            return response($pdfContent, 200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Length' => strlen($pdfContent),
                    'Content-Disposition' => 'inline; filename="' . Carbon::now()->format('dmY') . '.pdf"',
                    'Cache-Control' => 'private, max-age=0, must-revalidate',
                    'Pragma' => 'public'
                ]
            );
        } catch (\Exception $e) {
            
            $respuesta['msg'] = $e->getMessage();
            return $respuesta;
        }
    }
}
