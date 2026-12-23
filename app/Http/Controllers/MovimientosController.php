<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class MovimientosController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Movimientos del core';
        $this->description = 'Movimientos de core';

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

        return view('mods.movimientos.index', compact('title', 'description', 'privileges'));
    }

    public function records(Request $request)
    {
        try {
            $user= Auth::user();
            $model = DB::connection('oracle')
                ->table('TMOVIMIENTOS DEBITO')
                ->select(DB::raw('
                CREDITO.CMONEDA_CUENTA,
                DEBITO.CTRANSACCION,
                DEBITO.FREAL,
                DEBITO.FCONTABLE,
                DEBITO.NUMEROMENSAJE,
                DEBITO.CUSUARIO,
                DEBITO.DETALLE,
                SUBS.DESCRIPCION,
                DEBITO.CPERSONA_CLIENTE CLIENTE_DEBITO_CODIGO,
                PERSONA_D.NOMBRELEGAL CLIENTE_DEBITO,
                CREDITO.CPERSONA_CLIENTE CLIENTE_CREDITO_CODIGO,
                PERSONA_C.NOMBRELEGAL CLIENTE_CREDITO,
                DEBITO.VALORMONEDACUENTA MONTO_OPERACION,
                DEBITO.CCUENTA CCUENTA_DEBITO,
                CREDITO.CCUENTA CCUENTA_CREDITO'))
                ->join('TMOVIMIENTOS CREDITO', function ($join) {
                    $join->on("CREDITO.NUMEROMENSAJE", DB::raw('DEBITO.NUMEROMENSAJE'));
                    $join->on("CREDITO.DEBITOCREDITO", DB::raw("'C'"));
                    $join->on("CREDITO.VALORMONEDACUENTA", DB::raw('DEBITO.VALORMONEDACUENTA'));
                })
                ->join('TSUBSISTEMATRANSACCIONES SUBS', function ($join) {
                    $join->on("SUBS.CSUBSISTEMA", DB::raw('DEBITO.CSUBSISTEMA_TRANSACCION'));
                    $join->on("SUBS.CTRANSACCION", DB::raw('DEBITO.CTRANSACCION'));
                    $join->on("SUBS.VERSIONTRANSACCION", DB::raw('DEBITO.VERSIONTRANSACCION'));
                    $join->on("SUBS.CIDIOMA", DB::raw("'ES'"));
                    $join->on("SUBS.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->join('TPERSONA PERSONA_D', function ($join) {
                    $join->on("PERSONA_D.CPERSONA", DB::raw('DEBITO.CPERSONA_CLIENTE'));
                    $join->on("PERSONA_D.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->join('TPERSONA PERSONA_C', function ($join) {
                    $join->on("PERSONA_C.CPERSONA", DB::raw('CREDITO.CPERSONA_CLIENTE'));
                    $join->on("PERSONA_C.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
                })
                ->whereIn('DEBITO.CATEGORIA', ['DEPVEF', 'TRANS2', 'TRANST'])
//                ->where('DEBITO.CTRANSACCION', '=', '6042')
//                ->where('DEBITO.CATEGORIA', '!=', 'CTMBCO')
                ->where('DEBITO.DEBITOCREDITO', 'D')
                ->where('DEBITO.VALORMONEDACUENTA', '>', '0')
                ->where('DEBITO.CUSUARIO', '!=', 'ESECHI')
                ->where('DEBITO.REVERSO', '0')
                ->whereNull('DEBITO.NUMEROMENSAJE_REVERSO')


                ->whereRaw("(PERSONA_D.CPERSONA not in ('".env('DDDSSCC')."', '".env('DDDSSCC2')."', '".env('DDDSSCC3')."', '".env('DDDSSCC4')."'))")
                ->whereRaw("(PERSONA_C.CPERSONA not in ('".env('DDDSSCC')."', '".env('DDDSSCC2')."', '".env('DDDSSCC3')."', '".env('DDDSSCC4')."'))")

                ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL')."%')")
                ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL2')."%')")

                ->whereRaw("(DEBITO.DETALLE not like '%".base64_decode('TVRDTQ==')."%')")
                ->whereRaw("(DEBITO.DETALLE not like '%".base64_decode('TVRDTQ==')."%')")

                ->whereRaw("(DEBITO.CCUENTA not in (".base64_decode(env('DDDCU'))."))")
                ->whereRaw("(CREDITO.CCUENTA not in (".base64_decode(env('DDDCU'))."))")

//                ->whereRaw("DEBITO.NUMERODOCUMENTOFINAL != 999")
//                ->whereRaw("CREDITO.NUMERODOCUMENTOFINAL != 999")

                ->where('DEBITO.CSUBSISTEMA', '!=', '12');
//                ->where('DEBITO.CODIGOCONTABLE', 'LIKE IN', '2%')
//                ->where('DEBITO.CPRODUCTO', '!=', '118')
//                ->where('CREDITO.CPRODUCTO', '!=', '118');
//                ->whereNotIn('DEBITO.CTRANSACCION', ['2083', '2085', '2073', '2075']);


            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('DEBITO.FREAL', '>=', $desde->format('Y-m-d'));
            }

            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('DEBITO.FREAL', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('DEBITO.FREAL', '<=', $hasta->format('Y-m-d'));
                }
            }

            switch (Auth::user()->email)
            {
                case 'luepow@hotmail.com':
                case 'vsaumelli@puropago.com':
                case 'grequena@compass-bank.com':
                case 'esechi@compass-bank.com':
                case 'vrodriguez@compass-bank.com':
                    break;
                default:
                    $model->where('DEBITO.CPRODUCTO', '!=', '118');
                    $model->where('CREDITO.CPRODUCTO', '!=', '118');
                    break;
            }


            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


//
//    public function index()
//    {
//
////        $movimientos = Movimientos::where('FCONTABLE', Carbon::now()->format('Y-m-d') . " 00:00:00")
////            ->whereIn('CATEGORIA', ['DEPVEF'])
////            ->where('DEBITOCREDITO', 'D')
////            ->where('VALORMONEDACUENTA', '>', '0')
////            ->where('REVERSO', '0')
////            ->whereNull('NUMEROMENSAJE_REVERSO')
////            ->where('CSUBSISTEMA', '!=', '12')
////            ->groupBy('NUMEROMENSAJE')
////            ->orderBy('FREAL', 'DESC')
////            ->orderBy('STRANSACCION', 'ASC')
////            ->get();
//
//        return view('mods.movimientos.index')->with();
//    }

    public function form()
    {
        $usuarios = DB::connection('oracle')
            ->table('TUSUARIOS')
            ->where('FHASTA', Utils::FNCFHASTA())
            ->where('CESTATUSUSUARIO', 'ACT')
            ->where('CTIPOUSUARIO', 'ECG')
            ->get();

        return view('mods.movimientos.form', compact('usuarios'));
    }


    public function get_records()
    {

        try {

            return null;

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    public function pdf(Request $request)
    {
        $model = DB::connection('oracle')
            ->table('TMOVIMIENTOS DEBITO')
            ->select(DB::raw('
                CREDITO.CMONEDA_CUENTA,
                DEBITO.CTRANSACCION,
                DEBITO.FREAL,
                DEBITO.FCONTABLE,
                DEBITO.NUMEROMENSAJE,
                DEBITO.CUSUARIO,
                DEBITO.DETALLE,
                SUBS.DESCRIPCION,
                DEBITO.CPERSONA_CLIENTE CLIENTE_DEBITO_CODIGO,
                PERSONA_D.NOMBRELEGAL CLIENTE_DEBITO,
                CREDITO.CPERSONA_CLIENTE CLIENTE_CREDITO_CODIGO,
                PERSONA_C.NOMBRELEGAL CLIENTE_CREDITO,
                DEBITO.VALORMONEDACUENTA MONTO_OPERACION,
                DEBITO.CCUENTA CCUENTA_DEBITO,
                CREDITO.CCUENTA CCUENTA_CREDITO'))
            ->join('TMOVIMIENTOS CREDITO', function ($join) {
                $join->on("CREDITO.NUMEROMENSAJE", DB::raw('DEBITO.NUMEROMENSAJE'));
                $join->on("CREDITO.DEBITOCREDITO", DB::raw("'C'"));
                $join->on("CREDITO.VALORMONEDACUENTA", DB::raw('DEBITO.VALORMONEDACUENTA'));
            })
            ->join('TSUBSISTEMATRANSACCIONES SUBS', function ($join) {
                $join->on("SUBS.CSUBSISTEMA", DB::raw('DEBITO.CSUBSISTEMA_TRANSACCION'));
                $join->on("SUBS.CTRANSACCION", DB::raw('DEBITO.CTRANSACCION'));
                $join->on("SUBS.VERSIONTRANSACCION", DB::raw('DEBITO.VERSIONTRANSACCION'));
                $join->on("SUBS.CIDIOMA", DB::raw("'ES'"));
                $join->on("SUBS.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->join('TPERSONA PERSONA_D', function ($join) {
                $join->on("PERSONA_D.CPERSONA", DB::raw('DEBITO.CPERSONA_CLIENTE'));
                $join->on("PERSONA_D.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->join('TPERSONA PERSONA_C', function ($join) {
                $join->on("PERSONA_C.CPERSONA", DB::raw('CREDITO.CPERSONA_CLIENTE'));
                $join->on("PERSONA_C.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->whereIn('DEBITO.CATEGORIA', ['DEPVEF', 'TRANS2', 'TRANST'])
            ->where('DEBITO.DEBITOCREDITO', 'D')
            ->where('DEBITO.VALORMONEDACUENTA', '>', '0')
            ->where('DEBITO.CUSUARIO', '!=', 'ESECHI')
            ->where('DEBITO.REVERSO', '0')
            ->whereNull('DEBITO.NUMEROMENSAJE_REVERSO')
            ->where('DEBITO.CSUBSISTEMA', '!=', '12')
//                ->where('DEBITO.CODIGOCONTABLE', 'LIKE IN', '2%')
            ->whereRaw("(PERSONA_D.CPERSONA not in ('".env('DDDSSCC')."', '".env('DDDSSCC2')."', '".env('DDDSSCC3')."'))")
            ->whereRaw("(PERSONA_C.CPERSONA not in ('".env('DDDSSCC')."', '".env('DDDSSCC2')."', '".env('DDDSSCC3')."'))")

            ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL')."%')")
            ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL2')."%')")

            ->where('DEBITO.CPRODUCTO', '!=', '118')
            ->where('CREDITO.CPRODUCTO', '!=', '118');
//                ->whereNotIn('DEBITO.CTRANSACCION', ['2083', '2085', '2073', '2075']);


        if ($request->d != null) {
            $desde = Carbon::createFromFormat("d.m.Y", $request->d);
            $model->where('DEBITO.FREAL', '>=', $desde->format('Y-m-d'));
        } else {
            $model->where('DEBITO.FREAL', '>=', Carbon::now()->format('Y-m-d'));
        }

        if ($request->h != null) {
            $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
            if ($request->h == $request->d) {
                $model->where('DEBITO.FREAL', '<', $hasta->addDay()->format('Y-m-d'));
            } else {
                $model->where('DEBITO.FREAL', '<=', $hasta->format('Y-m-d'));
            }
        } else {
            $model->where('DEBITO.FREAL', '<=', Carbon::now()->addDay()->format('Y-m-d'));
        }

        switch (Auth::user()->email)
        {
            case 'luepow@hotmail.com':
            case 'vsaumelli@puropago.com':
            case 'grequena@compass-bank.com':
            case 'esechi@compass-bank.com':
            case 'vrodriguez@compass-bank.com':
                break;
            default:
                $model->where('DEBITO.CPRODUCTO', '!=', '118');
                $model->where('CREDITO.CPRODUCTO', '!=', '118');
                break;
        }


            $registros = $model->get();

        $temp = "";
        $temp .= sprintf("<tr>");
        $temp .= sprintf("<th>%s</th>", 'Freal');
        $temp .= sprintf("<th>%s</th>", 'Tipo');
        $temp .= sprintf("<th>%s</th>", 'Usuario');
        $temp .= sprintf("<th>%s</th>", 'Movimiento');
        $temp .= sprintf("<th>%s</th>", 'Descripción');
        $temp .= sprintf("<th>%s</th>", 'Débito');
        $temp .= sprintf("<th>%s</th>", 'Crédito');
        $temp .= sprintf("<th>%s</th>", 'Cuenta Debitada');
        $temp .= sprintf("<th>%s</th>", 'Cuenta acreditada');
        $temp .= sprintf("<th>%s</th>", 'Monto');
        $temp .= sprintf("<th>%s</th>", 'Moneda');
        $temp .= sprintf("</tr>");

        foreach ($registros as $registro) {

            $temp .= sprintf("<tr>");
            $temp .= sprintf("<td>%s</td>", Carbon::createFromFormat('Y-m-d H:i:s', $registro->freal)->format('d/m/Y'));

            if ($registro->ctransaccion == '2083' || $registro->ctransaccion == '2085' || $registro->ctransaccion == '2073' || $registro->ctransaccion == '2075') {
                $tipo = "Externa";
            } else if ($registro->ctransaccion == '6042') {
                $tipo = "Interna";
            } else {
                $tipo = "Mercado y Otras";
            }
            $temp .= sprintf("<td>%s</td>", $tipo);


            $temp .= sprintf("<td>%s</td>", $registro->cusuario);
            $temp .= sprintf("<td>%s</td>", $registro->descripcion);
            $temp .= sprintf("<td>%s</td>", $registro->detalle);
            $temp .= sprintf("<td>%s</td>", $registro->cliente_debito);
            $temp .= sprintf("<td>%s</td>", $registro->cliente_credito);
            $temp .= sprintf("<td>%s</td>", $registro->ccuenta_debito);
            $temp .= sprintf("<td>%s</td>", $registro->ccuenta_credito);
            $temp .= sprintf("<td>%s</td>", $registro->monto_operacion);
            $temp .= sprintf("<td>%s</td>", $registro->cmoneda_cuenta);

            $temp .= sprintf("</tr>");
        }

        echo "<table border='1'> $temp </table>";


//        $nombre = "Transacciones-" . $desde->format('dmY') . "-" . $hasta->format('dmY');
//        header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
//        header("Content-type:   application/x-msexcel; charset=utf-8");
//        header("Content-Disposition: attachment; filename=$nombre.xls");
//        header("Expires: 0");
//        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
//        header("Cache-Control: private", false);


    }

    public function pdfOld(Request $request)
    {
        return  null;

        try {
            $user = Auth::user();
            $font = 'Times';
            $thousand_sep = '.';
            $dec_point = ',';
            /**
             * GET THE MONTH
             */

            try {
                $desde = \Carbon\Carbon::createFromFormat("m/d/Y", (!empty($request->input('d'))) ? $request->input('d') : Carbon::now()->format("m/d/Y"));
            } catch (\Exception $e) {
                $desde = Carbon::now();
            }
            try {
                $hasta = \Carbon\Carbon::createFromFormat("m/d/Y", (!empty($request->input('h'))) ? $request->input('h') : Carbon::now()->format("m/d/Y"));
            } catch (\Exception $e) {
                $hasta = Carbon::now();
            }

            $usuario = ($request->input('u') != null) ? $request->input('u') : "all";

            $WHERE = " WHERE TMOVI.CATEGORIA NOT IN('CAJA','CABO') AND TMOVI.REVERSO=0 AND TMOVI.NUMEROMENSAJE_REVERSO IS NULL AND TMOVI.CSUBSISTEMA NOT IN ('12') ";

            $WHERE .= ($usuario != "all" && $usuario != 'undefined') ? " AND TMOVI.CUSUARIO = '$usuario'" : "";

            $WHERE .= " AND TMOVI.CUSUARIO != 'ESECHI'";

            if ($desde != $hasta) {
                $WHERE .= " AND TMOVI.FCONTABLE BETWEEN TO_DATE ('" . $desde->format('Y/m/d') . "', 'yyyy/mm/dd')
                AND TO_DATE ('" . $hasta->format('Y/m/d') . "', 'yyyy/mm/dd')";
            } else {
                $WHERE .= " AND TMOVI.FCONTABLE =to_date('" . $desde->format('Y/m/d') . "','yyyy/mm/dd')";
            }


            $WHERE .= " AND TMOVI.CODIGOCONTABLE like '2%'";

            if ($user->id != 12)
                $WHERE .= " AND TMOVI.CPRODUCTO != '118'";

            //Externas
            $transacciones = "'2083','2085','2073','2075'";

            /**
             * Query para transacciones inernas
             */

            $sqlStrInt = "SELECT
(SELECT f620679592_table.DESCRIPCION FROM TSUBSISTEMATRANSACCIONES f620679592_table WHERE f620679592_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA_TRANSACCION AND f620679592_table.CTRANSACCION = TMOVI.CTRANSACCION AND f620679592_table.VERSIONTRANSACCION = TMOVI.VERSIONTRANSACCION AND f620679592_table.CIDIOMA = 'ES' AND f620679592_table.FHASTA >sysdate) nombre,
      (SELECT f133984483_table.SIGLAS FROM TGRUPOSPRODUCTO f133984483_table WHERE f133984483_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f133984483_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f133984483_table.CIDIOMA = 'ES' AND f133984483_table.FHASTA >sysdate) grupoproducto,
      (SELECT f1753447887_table.SIGLAS FROM TPRODUCTO f1753447887_table WHERE f1753447887_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f1753447887_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f1753447887_table.CPRODUCTO = TMOVI.CPRODUCTO AND f1753447887_table.CIDIOMA = 'ES' AND f1753447887_table.FHASTA >sysdate ) producto,
      (SELECT CUE.NOMBRECUENTA FROM TCUENTA CUE WHERE CUE.CCUENTA = TMOVI.CCUENTA AND CUE.fhasta>sysdate) NOMBRECUENTA, TO_CHAR(TMOVI.Fcontable,'dd-mm-yyyy') ftransaccion,
      (select cl.nombrelegal from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) cliente,
      (select (SELECT PA.DESCRIPCION FROM TPAISES PA WHERE PA.CPAIS = cl.CPAIS AND PA.FHASTA = fncfhasta) from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) pais,
      (SELECT JUR.OBJETIVOSOCIAL FROM TJURIDICOINFORMACIONBASICA JUR WHERE JUR.cpersona=tmovi.CPERSONA_CLIENTE AND JUR.FHASTA = fncfhasta )  obj_social,
      TMOVI.CSUBSISTEMA_TRANSACCION subsistema,
      TMOVI.CTRANSACCION transaccion,
      TMOVI.DEBITOCREDITO debitocredito,
      TMOVI.CCUENTA cuenta,
      TMOVI.CODIGOCONTABLE codcontable,
      TMOVI.DETALLE descripcion,
      TMOVI.VALORMONEDAOFICIAL valor,
      TMOVI.VALORMONEDACUENTA valormoneda,
      TMOVI.CMONEDA_CUENTA moneda,
      TMOVI.NUMEROMENSAJE nrotransaccion,
      TMOVI.CUSUARIO cusuario,
      TMOVI.CPERSONA_CLIENTE codigo_cliente
FROM TMOVIMIENTOS TMOVI
$WHERE
AND TMOVI.CTRANSACCION NOT IN ($transacciones)
ORDER BY TMOVI.CUSUARIO DESC, TMOVI.FREAL DESC ";

            /**
             * Query para transacciones externas
             */
            $sqlStrExt = "SELECT
(SELECT f620679592_table.DESCRIPCION FROM TSUBSISTEMATRANSACCIONES f620679592_table WHERE f620679592_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA_TRANSACCION AND f620679592_table.CTRANSACCION = TMOVI.CTRANSACCION AND f620679592_table.VERSIONTRANSACCION = TMOVI.VERSIONTRANSACCION AND f620679592_table.CIDIOMA = 'ES' AND f620679592_table.FHASTA >sysdate) nombre,
      (SELECT f133984483_table.SIGLAS FROM TGRUPOSPRODUCTO f133984483_table WHERE f133984483_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f133984483_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f133984483_table.CIDIOMA = 'ES' AND f133984483_table.FHASTA >sysdate) grupoproducto,
      (SELECT f1753447887_table.SIGLAS FROM TPRODUCTO f1753447887_table WHERE f1753447887_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f1753447887_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f1753447887_table.CPRODUCTO = TMOVI.CPRODUCTO AND f1753447887_table.CIDIOMA = 'ES' AND f1753447887_table.FHASTA >sysdate ) producto,
      (SELECT CUE.NOMBRECUENTA FROM TCUENTA CUE WHERE CUE.CCUENTA = TMOVI.CCUENTA AND CUE.fhasta>sysdate) NOMBRECUENTA, TO_CHAR(TMOVI.Fcontable,'dd-mm-yyyy') ftransaccion,
      (select cl.nombrelegal from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) cliente,
      (select (SELECT PA.DESCRIPCION FROM TPAISES PA WHERE PA.CPAIS = cl.CPAIS AND PA.FHASTA = fncfhasta) from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) pais,
    (SELECT JUR.OBJETIVOSOCIAL FROM TJURIDICOINFORMACIONBASICA JUR WHERE JUR.cpersona=tmovi.CPERSONA_CLIENTE AND JUR.FHASTA = fncfhasta )  obj_social,

      TMOVI.CSUBSISTEMA_TRANSACCION subsistema,
      TMOVI.CTRANSACCION transaccion,
      TMOVI.DEBITOCREDITO debitocredito,
      TMOVI.CCUENTA cuenta,
      TMOVI.CODIGOCONTABLE codcontable,
      TMOVI.DETALLE descripcion,
      TMOVI.VALORMONEDAOFICIAL valor,
      TMOVI.VALORMONEDACUENTA valormoneda,
      TMOVI.CMONEDA_CUENTA moneda,
      TMOVI.NUMEROMENSAJE nrotransaccion,
      TMOVI.CUSUARIO cusuario,
      TMOVI.CPERSONA_CLIENTE codigo_cliente
FROM TMOVIMIENTOS TMOVI
$WHERE
AND TMOVI.CTRANSACCION IN ($transacciones)
ORDER BY TMOVI.CUSUARIO DESC, TMOVI.FREAL DESC ";


            /**
             * Informacion del del producto que se esta consultando4
             * desde la memoria de la sesion
             */
            $this->pdf->title = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);

            $border = "0";
            $height = "4";

//
            /**
             * Transacciones Internas
             */
            $movimientos = DB::connection('oracle')->select($sqlStrInt);
            if ($movimientos != null) {
                $this->pdf->title = "";
                $this->pdf->footerText = "";

                $this->pdf->AddPage('l', "A4");
                $this->pdf->SetY(5);
                $this->pdf->SetFont($font, 'B', 12);
                $this->pdf->Cell(0, $height, "Transacciones Internas", 0, 0, "R");
                $this->pdf->SetFont($font, 'B', 7);
                $this->pdf->SetY(25);

                $this->pdf->Cell(10, $height, "Fecha", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Tipo de Transaccion", 'B', 0, 'C');
                $this->pdf->Cell(40, $height, "pais", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Obj.", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Cliente", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Corresponsal", "B", 0, 'C');
                $this->pdf->Cell(15, $height, "Cuenta", "B", 0, 'C');
                $this->pdf->Cell(15, $height, "Cod. Cont", "B", 0, 'C');
                $this->pdf->Cell(5, $height, "CD", "B", 0, 'C');
                $this->pdf->Cell(20, $height, "Moneda Local", "B", 0, 'C');
                $this->pdf->Cell(20, $height, "Moneda Ext", "B", 0, 'C');
                $this->pdf->Cell(60, $height, "Descripcion", "B", 0, 'C');
                $this->pdf->Cell(10, $height, "Tran", "B", 0, 'C');
                $this->pdf->Cell(13, $height, "Usuario", "B", 0, 'C');

                $this->pdf->ln();
                $this->pdf->SetFont($font, '', 5);

                $total_moneda_local = 0;
                $total_moneda_extranjera = 0;

                foreach ($movimientos as $row) {

                    if ($this->pdf->getY() > 190) {
                        $this->pdf->title = "";
                        $this->pdf->footerText = "";

                        $this->pdf->AddPage('l', "A4");
                        $this->pdf->SetY(5);
                        $this->pdf->Cell(0, $height, "Transacciones Internas", 0, 0, "R");
                        $this->pdf->SetY(25);
                    }

                    $this->pdf->Cell(10, $height, $row->ftransaccion, $border, 0);

                    //Tipo de transaccion
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->nombre)), $border, 0, 'L');

                    //Pais
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->pais)), $border, 0, 'L');

                    //Objeto Social
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->obj_social)), $border, 0, 'L');

                    //Nombred del cliente
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->cliente)), $border, 0, 'L');

                    // Corresponsal
                    $this->pdf->Cell(40, $height, ($row->codigo_cliente != 2) ? "" : $row->nombrecuenta, $border, 0);

                    //Nuro. de cuenta
                    $this->pdf->Cell(15, $height, $row->cuenta, $border, 0, "C");

                    //Contable
                    $this->pdf->Cell(15, $height, $row->codcontable, $border, 0, "C");

                    //Debito/credito
                    $this->pdf->Cell(5, $height, $row->debitocredito, $border, 0, "C");

                    //Moneda Local
                    $this->pdf->Cell(20, $height, number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousand_sep), $border, 0, "R");

                    //moneda Extranjera
                    $this->pdf->Cell(20, $height, number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousand_sep), $border, 0, "R");

                    //descripcion
                    $this->pdf->Cell(60, $height, utf8_decode(substr($row->descripcion, 0, 55)), $border, 0);

                    //numero
                    $this->pdf->Cell(10, $height, substr(trim($row->nrotransaccion), -4), $border, 0);

                    //usuario
                    $this->pdf->Cell(13, $height, $row->cusuario, $border, 0, "C");


                    $this->pdf->ln();

                    $total_moneda_local += ($row->moneda == 'USD') ? $row->valor : 0;
                    $total_moneda_extranjera += ($row->moneda != 'USD') ? $row->valormoneda : 0;
                }

                $this->pdf->SetFont($font, 'B', 6);
                $border = "TB";
                $this->pdf->Cell(165, $height + 2, "Total", $border, 0);
                $this->pdf->Cell(20, $height + 2, number_format($total_moneda_local, 2), $border, 0, "R");
                $this->pdf->Cell(20, $height + 2, number_format($total_moneda_extranjera, 2), $border, 0, "R");
                $this->pdf->Cell(83, $height + 2, "", $border, 0);

                $this->pdf->ln();


            }

            /**
             * Transacciones Externas
             */

            $border = "0";

            $movimientos = DB::connection('oracle')->select($sqlStrExt);
            if ($movimientos != null) {
                $this->pdf->title = "";
                $this->pdf->footerText = "";

                $this->pdf->AddPage('l', "A4");
                $this->pdf->SetY(5);
                $this->pdf->SetFont($font, 'B', 12);
                $this->pdf->Cell(0, $height, "Transacciones Externas", 0, 0, "R");
                $this->pdf->SetFont($font, 'B', 7);
                $this->pdf->SetY(25);
                $this->pdf->Cell(10, $height, "Fecha", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Tipo de Transaccion", 'B', 0, 'C');
                $this->pdf->Cell(40, $height, "pais", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Obj.", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Cliente", "B", 0, 'C');
                $this->pdf->Cell(40, $height, "Corresponsal", "B", 0, 'C');
                $this->pdf->Cell(15, $height, "Cuenta", "B", 0, 'C');
                $this->pdf->Cell(15, $height, "Cod. Cont", "B", 0, 'C');
                $this->pdf->Cell(5, $height, "CD", "B", 0, 'C');
                $this->pdf->Cell(20, $height, "Moneda Local", "B", 0, 'C');
                $this->pdf->Cell(20, $height, "Moneda Ext", "B", 0, 'C');
                $this->pdf->Cell(60, $height, "Descripcion", "B", 0, 'C');
                $this->pdf->Cell(10, $height, "Tran", "B", 0, 'C');
                $this->pdf->Cell(13, $height, "Usuario", "B", 0, 'C');
                $this->pdf->ln();
                $this->pdf->SetFont($font, '', 5);

                $total_moneda_local = 0;
                $total_moneda_extranjera = 0;

                foreach ($movimientos as $row) {

                    if ($this->pdf->getY() > 190) {
                        $this->pdf->title = "";
                        $this->pdf->footerText = "";
                        $this->pdf->AddPage('l', "A4");
                        $this->pdf->SetY(5);
                        $this->pdf->Cell(0, $height, "Transacciones Externas", 0, 0, "R");
                        $this->pdf->SetY(25);
                    }

                    $this->pdf->Cell(10, $height, $row->ftransaccion, $border, 0);

                    //Tipo de transaccion
                    $this->pdf->Cell(40, $height, utf8_decode(trim(substr($row->nombre, 0, 35))), $border, 0, 'L');

                    //Pais
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->pais)), $border, 0, 'L');

                    //Objeto Social
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->obj_social)), $border, 0, 'L');

                    //Nombre del cliente
                    $this->pdf->Cell(40, $height, utf8_decode(trim($row->cliente)), $border, 0, 'L');

                    // Corresponsal
                    $this->pdf->Cell(40, $height, ($row->codigo_cliente != 2) ? "" : $row->nombrecuenta, $border, 0);

                    //Nuro. de cuenta
                    $this->pdf->Cell(15, $height, $row->cuenta, $border, 0, "C");

                    //Contable
                    $this->pdf->Cell(15, $height, $row->codcontable, $border, 0, "C");

                    //Debito/credito
                    $this->pdf->Cell(5, $height, $row->debitocredito, $border, 0, "C");

                    //Moneda Local
                    $this->pdf->Cell(20, $height, number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousand_sep), $border, 0, "R");

                    //moneda Extranjera
                    $this->pdf->Cell(20, $height, number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousand_sep), $border, 0, "R");

                    //descripcion
                    $this->pdf->Cell(60, $height, utf8_decode(substr($row->descripcion, 0, 55)), $border, 0);

                    //numero
                    $this->pdf->Cell(10, $height, substr(trim($row->nrotransaccion), -4), $border, 0);

                    //usuario
                    $this->pdf->Cell(13, $height, $row->cusuario, $border, 0, "C");


                    $this->pdf->ln();

                    $total_moneda_local += ($row->moneda == 'USD') ? $row->valor : 0;
                    $total_moneda_extranjera += ($row->moneda != 'USD') ? $row->valormoneda : 0;
                }

                $this->pdf->SetFont($font, 'B', 6);
                $border = "TB";
                $this->pdf->Cell(165, $height + 2, "Total", $border, 0);
                $this->pdf->Cell(20, $height + 2, number_format($total_moneda_local, 2), $border, 0, "R");
                $this->pdf->Cell(20, $height + 2, number_format($total_moneda_extranjera, 2), $border, 0, "R");
                $this->pdf->Cell(83, $height + 2, "", $border, 0);

                $this->pdf->ln();


            }

            $this->pdf->Output('I', __('modAccounts.pdf.fileName'), true);

        } catch (\Exception $e) {
        }

    }

    /**
     * @param Request $request
     */
    public function xls(Request $request)
    {


//        $model = DB::connection('oracle')
//            ->table('TMOVIMIENTOS DEBITO')
//            ->select(DB::raw('
//                CONCEPTO.DESCRIPCION CONCEPTO,
//                CREDITO.CMONEDA_CUENTA,
//                DEBITO.CTRANSACCION,
//                DEBITO.FREAL,
//                DEBITO.FCONTABLE,
//                DEBITO.NUMEROMENSAJE,
//                DEBITO.CUSUARIO,
//                DEBITO.DETALLE,
//                SUBS.DESCRIPCION,
//                DEBITO.CPERSONA_CLIENTE CLIENTE_DEBITO_CODIGO,
//                PERSONA_D.NOMBRELEGAL CLIENTE_DEBITO,
//                CREDITO.CPERSONA_CLIENTE CLIENTE_CREDITO_CODIGO,
//                PERSONA_C.NOMBRELEGAL CLIENTE_CREDITO,
//                DEBITO.VALORMONEDACUENTA MONTO_OPERACION,
//                DEBITO.CCUENTA CCUENTA_DEBITO,
//                CREDITO.CCUENTA CCUENTA_CREDITO'))
//            ->join('TMOVIMIENTOS CREDITO', function ($join) {
//                $join->on("CREDITO.NUMEROMENSAJE", DB::raw('DEBITO.NUMEROMENSAJE'));
//                $join->on("CREDITO.DEBITOCREDITO", DB::raw("'C'"));
//                $join->on("CREDITO.VALORMONEDACUENTA", DB::raw('DEBITO.VALORMONEDACUENTA'));
//            })
//            ->join('TSUBSISTEMATRANSACCIONES SUBS', function ($join) {
//                $join->on("SUBS.CSUBSISTEMA", DB::raw('DEBITO.CSUBSISTEMA_TRANSACCION'));
//                $join->on("SUBS.CTRANSACCION", DB::raw('DEBITO.CTRANSACCION'));
//                $join->on("SUBS.VERSIONTRANSACCION", DB::raw('DEBITO.VERSIONTRANSACCION'));
//                $join->on("SUBS.CIDIOMA", DB::raw("'ES'"));
//                $join->on("SUBS.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
//            })
//            ->join('TPERSONA PERSONA_D', function ($join) {
//                $join->on("PERSONA_D.CPERSONA", DB::raw('DEBITO.CPERSONA_CLIENTE'));
//                $join->on("PERSONA_D.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
//            })
//            ->join('TPERSONA PERSONA_C', function ($join) {
//                $join->on("PERSONA_C.CPERSONA", DB::raw('CREDITO.CPERSONA_CLIENTE'));
//                $join->on("PERSONA_C.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
//            })
//            ->join('TCONCEPTOS CONCEPTO', function ($join) {
//                $join->on("CONCEPTO.CCONCEPTO", DB::raw('CREDITO.CCONCEPTO'));
//                $join->on("CONCEPTO.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
//            })
//            ->whereIn('DEBITO.CATEGORIA', ['DEPVEF', 'TRANS2', 'TRANST'])
//            ->where('DEBITO.DEBITOCREDITO', 'D')
//            ->where('DEBITO.VALORMONEDACUENTA', '>', '0')
//            ->where('DEBITO.CUSUARIO', '!=', 'ESECHI')
//            ->where('DEBITO.REVERSO', '0')
//            ->whereNull('DEBITO.NUMEROMENSAJE_REVERSO')
//            ->where('DEBITO.CSUBSISTEMA', '!=', '12')
////                ->where('DEBITO.CODIGOCONTABLE', 'LIKE IN', '2%')
//            ->where('DEBITO.CPRODUCTO', '!=', '118')
//            ->where('CREDITO.CPRODUCTO', '!=', '118')
//            ->orderBy('DEBITO.CPRODUCTO', 'desc');
////                ->whereIn('DEBITO.CTRANSACCION', ['2083', '2085', '2073', '2075']);
//
//
//        if ($request->d != null) {
//            $desde = Carbon::createFromFormat("d/m/Y", $request->d);
//            $model->where('DEBITO.FREAL', '>=', $desde->format('Y-m-d'));
//        }
//
//
//        if ($request->h != null) {
//            $hasta = Carbon::createFromFormat("d/m/Y", $request->h);
//            if ($request->h == $request->d) {
//                $model->where('DEBITO.FREAL', '<', $hasta->addDay()->format('Y-m-d'));
//            } else {
//                $model->where('DEBITO.FREAL', '<=', $hasta->format('Y-m-d'));
//            }
//        } else {
//            $model->where('DEBITO.FREAL', '<=', Carbon::now()->addDay()->format('Y-m-d'));
//        }


        $model = DB::connection('oracle')
            ->table('TMOVIMIENTOS DEBITO')
            ->select(DB::raw('
                CONCEPTO.DESCRIPCION CONCEPTO,
                CREDITO.CMONEDA_CUENTA,
                DEBITO.CTRANSACCION,
                DEBITO.FREAL,
                DEBITO.FCONTABLE,
                DEBITO.NUMEROMENSAJE,
                DEBITO.CUSUARIO,
                DEBITO.DETALLE,
                SUBS.DESCRIPCION,
                DEBITO.CPERSONA_CLIENTE CLIENTE_DEBITO_CODIGO,
                PERSONA_D.NOMBRELEGAL CLIENTE_DEBITO,
                CREDITO.CPERSONA_CLIENTE CLIENTE_CREDITO_CODIGO,
                PERSONA_C.NOMBRELEGAL CLIENTE_CREDITO,
                DEBITO.VALORMONEDACUENTA MONTO_OPERACION,
                DEBITO.CCUENTA CCUENTA_DEBITO,
                CREDITO.CCUENTA CCUENTA_CREDITO'))
            ->join('TMOVIMIENTOS CREDITO', function ($join) {
                $join->on("CREDITO.NUMEROMENSAJE", DB::raw('DEBITO.NUMEROMENSAJE'));
                $join->on("CREDITO.DEBITOCREDITO", DB::raw("'C'"));
                $join->on("CREDITO.VALORMONEDACUENTA", DB::raw('DEBITO.VALORMONEDACUENTA'));
            })
            ->join('TSUBSISTEMATRANSACCIONES SUBS', function ($join) {
                $join->on("SUBS.CSUBSISTEMA", DB::raw('DEBITO.CSUBSISTEMA_TRANSACCION'));
                $join->on("SUBS.CTRANSACCION", DB::raw('DEBITO.CTRANSACCION'));
                $join->on("SUBS.VERSIONTRANSACCION", DB::raw('DEBITO.VERSIONTRANSACCION'));
                $join->on("SUBS.CIDIOMA", DB::raw("'ES'"));
                $join->on("SUBS.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->join('TPERSONA PERSONA_D', function ($join) {
                $join->on("PERSONA_D.CPERSONA", DB::raw('DEBITO.CPERSONA_CLIENTE'));
                $join->on("PERSONA_D.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->join('TPERSONA PERSONA_C', function ($join) {
                $join->on("PERSONA_C.CPERSONA", DB::raw('CREDITO.CPERSONA_CLIENTE'));
                $join->on("PERSONA_C.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->leftJoin('TCONCEPTOS CONCEPTO', function ($join) {
                $join->on("CONCEPTO.CCONCEPTO", DB::raw('CREDITO.CCONCEPTO'));
                $join->on("CONCEPTO.FHASTA", DB::raw("'" . Utils::FNCFHASTA() . "'"));
            })
            ->whereIn('DEBITO.CATEGORIA', ['DEPVEF', 'TRANS2', 'TRANST'])
            ->where('DEBITO.DEBITOCREDITO', 'D')
            ->where('DEBITO.VALORMONEDACUENTA', '>', '0')
            ->where('DEBITO.CUSUARIO', '!=', 'ESECHI')
            ->where('DEBITO.REVERSO', '0')
            ->whereNull('DEBITO.NUMEROMENSAJE_REVERSO')
            ->where('DEBITO.CSUBSISTEMA', '!=', '12')
//                ->where('DEBITO.CODIGOCONTABLE', 'LIKE IN', '2%')
            ->whereRaw("(PERSONA_D.CPERSONA not in ('".env('DDDSSCC')."'))")
            ->whereRaw("(PERSONA_C.CPERSONA not in ('".env('DDDSSCC')."'))")

            ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL')."%')")
            ->whereRaw("(DEBITO.DETALLE not like '%".env('DDDSSCCL2')."%')")

            ->whereRaw("(DEBITO.CCUENTA not in (".base64_decode(env('DDDCU'))."))")
            ->whereRaw("(CREDITO.CCUENTA not in (".base64_decode(env('DDDCU'))."))")

            ->where('DEBITO.CPRODUCTO', '!=', '118')
            ->where('CREDITO.CPRODUCTO', '!=', '118');

//                ->whereNotIn('DEBITO.CTRANSACCION', ['2083', '2085', '2073', '2075']);


        if ($request->d != null) {
            $desde = Carbon::createFromFormat("d/m/Y", $request->d);
            $model->where('DEBITO.FREAL', '>=', $desde->format('Y-m-d'));
        }

        if ($request->h != null) {
            $hasta = Carbon::createFromFormat("d/m/Y", $request->h);
            if ($request->h == $request->d) {
                $model->where('DEBITO.FREAL', '<', $hasta->addDay()->format('Y-m-d'));
            } else {
                $model->where('DEBITO.FREAL', '<=', $hasta->format('Y-m-d'));
            }
        }


        $registros = $model->get();

        $temp = "";
        $temp .= sprintf("<tr>");
        $temp .= sprintf("<th>%s</th>", 'Freal');
        $temp .= sprintf("<th>%s</th>", 'Tipo');
        $temp .= sprintf("<th>%s</th>", 'Transaccion');
        $temp .= sprintf("<th>%s</th>", 'Usuario');
        $temp .= sprintf("<th>%s</th>", 'Concepto');
        $temp .= sprintf("<th>%s</th>", 'Movimiento');
        $temp .= sprintf("<th>%s</th>", 'Descripción');
        $temp .= sprintf("<th>%s</th>", 'Débito');
        $temp .= sprintf("<th>%s</th>", 'Crédito');
        $temp .= sprintf("<th>%s</th>", 'Cuenta Debitada');
        $temp .= sprintf("<th>%s</th>", 'Cuenta acreditada');
        $temp .= sprintf("<th>%s</th>", 'Monto');
        $temp .= sprintf("<th>%s</th>", 'Moneda');
        $temp .= sprintf("</tr>");

        foreach ($registros as $registro) {

            $temp .= sprintf("<tr>");
            $temp .= sprintf("<td>%s</td>", Carbon::createFromFormat('Y-m-d H:i:s', $registro->freal)->format('d/m/Y h:i a'));

            if ($registro->ctransaccion == '2083' || $registro->ctransaccion == '2085' || $registro->ctransaccion == '2073' || $registro->ctransaccion == '2075') {
                $tipo = "Externa";
            } else if ($registro->ctransaccion == '6042') {
                $tipo = "Interna";
            } else {
                $tipo = "Mercado y Otras";
            }
            $temp .= sprintf("<td>%s</td>", $tipo);


            $temp .= sprintf("<td>%s</td>", $registro->ctransaccion);
            $temp .= sprintf("<td>%s</td>", $registro->cusuario);
            $temp .= sprintf("<td>%s</td>", $registro->concepto);
            $temp .= sprintf("<td>%s</td>", $registro->descripcion);
            $temp .= sprintf("<td>%s</td>", $registro->detalle);
            $temp .= sprintf("<td>%s</td>", $registro->cliente_debito);
            $temp .= sprintf("<td>%s</td>", $registro->cliente_credito);
            $temp .= sprintf("<td>'%s</td>", $registro->ccuenta_debito);
            $temp .= sprintf("<td>'%s</td>", $registro->ccuenta_credito);
            $temp .= sprintf("<td>%s</td>", $registro->monto_operacion);
            $temp .= sprintf("<td>%s</td>", $registro->cmoneda_cuenta);

            $temp .= sprintf("</tr>");
        }


        $nombre = "Transacciones-" . $desde->format('dmY') . "-" . $hasta->format('dmY');
        header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
        header("Content-type:   application/x-msexcel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$nombre.xls");
        header("Expires: 0");
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Cache-Control: private", false);


        echo "<table border='1'> $temp </table>";


    }

    public function xls_old(Request $request)
    {

        return  null;
        $thousand_sep = '.';
        $dec_point = ',';

        $user = Auth::user();

        try {

            try {
                $desde = \Carbon\Carbon::createFromFormat("m/d/Y", (!empty($request->input('d'))) ? $request->input('d') : Carbon::now()->format("m/d/Y"));
            } catch (\Exception $e) {
                $desde = Carbon::now();
            }
            try {
                $hasta = \Carbon\Carbon::createFromFormat("m/d/Y", (!empty($request->input('h'))) ? $request->input('h') : Carbon::now()->format("m/d/Y"));
            } catch (\Exception $e) {
                $hasta = Carbon::now();
            }

            $usuario = ($request->input('u') != null) ? $request->input('u') : "all";

            $WHERE = " WHERE TMOVI.CATEGORIA NOT IN('CAJA','CABO') AND TMOVI.REVERSO =0 AND TMOVI.NUMEROMENSAJE_REVERSO IS NULL AND TMOVI.CSUBSISTEMA NOT IN ('12') ";

            $WHERE .= ($usuario != "all" && $usuario != 'undefined') ? " AND TMOVI.CUSUARIO = '$usuario'" : "";

            $WHERE .= " AND TMOVI.CUSUARIO != 'ESECHI'";

            if ($desde != $hasta) {
                $WHERE .= " AND TMOVI.FCONTABLE BETWEEN TO_DATE ('" . $desde->format('Y/m/d') . "', 'yyyy/mm/dd')
                AND TO_DATE ('" . $hasta->format('Y/m/d') . "', 'yyyy/mm/dd')";
            } else {
                $WHERE .= " AND TMOVI.FCONTABLE =to_date('" . $desde->format('Y/m/d') . "','yyyy/mm/dd')";
            }


            $WHERE .= " AND TMOVI.CODIGOCONTABLE like '2%'";

            if ($user->id != 12)
                $WHERE .= " AND TMOVI.CPRODUCTO != '118'";


            //Externas
            $transacciones = "'2083','2085','2073','2075'";

            /**
             * Query para transacciones inernas
             */

            $sqlStrInt = "SELECT
(SELECT f620679592_table.DESCRIPCION FROM TSUBSISTEMATRANSACCIONES f620679592_table WHERE f620679592_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA_TRANSACCION AND f620679592_table.CTRANSACCION = TMOVI.CTRANSACCION AND f620679592_table.VERSIONTRANSACCION = TMOVI.VERSIONTRANSACCION AND f620679592_table.CIDIOMA = 'ES' AND f620679592_table.FHASTA >sysdate) nombre,
      (SELECT f133984483_table.SIGLAS FROM TGRUPOSPRODUCTO f133984483_table WHERE f133984483_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f133984483_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f133984483_table.CIDIOMA = 'ES' AND f133984483_table.FHASTA >sysdate) grupoproducto,
      (SELECT f1753447887_table.SIGLAS FROM TPRODUCTO f1753447887_table WHERE f1753447887_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f1753447887_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f1753447887_table.CPRODUCTO = TMOVI.CPRODUCTO AND f1753447887_table.CIDIOMA = 'ES' AND f1753447887_table.FHASTA >sysdate ) producto,
      (SELECT CUE.NOMBRECUENTA FROM TCUENTA CUE WHERE CUE.CCUENTA = TMOVI.CCUENTA AND CUE.fhasta>sysdate) NOMBRECUENTA, TO_CHAR(TMOVI.Fcontable,'dd-mm-yyyy') ftransaccion,
      (select cl.nombrelegal from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) cliente,
      (select (SELECT PA.DESCRIPCION FROM TPAISES PA WHERE PA.CPAIS = cl.CPAIS AND PA.FHASTA = fncfhasta) from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) pais,
    (SELECT JUR.OBJETIVOSOCIAL FROM TJURIDICOINFORMACIONBASICA JUR WHERE JUR.cpersona=tmovi.CPERSONA_CLIENTE AND JUR.FHASTA = fncfhasta )  obj_social,
      TMOVI.CSUBSISTEMA_TRANSACCION subsistema,
      TMOVI.CTRANSACCION transaccion,
      TMOVI.DEBITOCREDITO debitocredito,
      TMOVI.CCUENTA cuenta,
      TMOVI.CODIGOCONTABLE codcontable,
      TMOVI.DETALLE descripcion,
      TMOVI.VALORMONEDAOFICIAL valor,
      TMOVI.VALORMONEDACUENTA valormoneda,
      TMOVI.CMONEDA_CUENTA moneda,
      TMOVI.NUMEROMENSAJE nrotransaccion,
      TMOVI.CUSUARIO cusuario,
      TMOVI.CPERSONA_CLIENTE codigo_cliente
FROM TMOVIMIENTOS TMOVI
$WHERE
AND TMOVI.CTRANSACCION NOT IN ($transacciones)
ORDER BY TMOVI.CUSUARIO DESC, TMOVI.FREAL DESC ";

            /**
             * Query para transacciones externas
             */
            $sqlStrExt = "SELECT
(SELECT f620679592_table.DESCRIPCION FROM TSUBSISTEMATRANSACCIONES f620679592_table WHERE f620679592_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA_TRANSACCION AND f620679592_table.CTRANSACCION = TMOVI.CTRANSACCION AND f620679592_table.VERSIONTRANSACCION = TMOVI.VERSIONTRANSACCION AND f620679592_table.CIDIOMA = 'ES' AND f620679592_table.FHASTA >sysdate) nombre,
      (SELECT f133984483_table.SIGLAS FROM TGRUPOSPRODUCTO f133984483_table WHERE f133984483_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f133984483_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f133984483_table.CIDIOMA = 'ES' AND f133984483_table.FHASTA >sysdate) grupoproducto,
      (SELECT f1753447887_table.SIGLAS FROM TPRODUCTO f1753447887_table WHERE f1753447887_table.CSUBSISTEMA = TMOVI.CSUBSISTEMA AND f1753447887_table.CGRUPOPRODUCTO = TMOVI.CGRUPOPRODUCTO AND f1753447887_table.CPRODUCTO = TMOVI.CPRODUCTO AND f1753447887_table.CIDIOMA = 'ES' AND f1753447887_table.FHASTA >sysdate ) producto,
      (SELECT CUE.NOMBRECUENTA FROM TCUENTA CUE WHERE CUE.CCUENTA = TMOVI.CCUENTA AND CUE.fhasta>sysdate) NOMBRECUENTA, TO_CHAR(TMOVI.Fcontable,'dd-mm-yyyy') ftransaccion,
      (select cl.nombrelegal from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) cliente,
      (select (SELECT PA.DESCRIPCION FROM TPAISES PA WHERE PA.CPAIS = cl.CPAIS AND PA.FHASTA = fncfhasta) from tpersona cl where cl.cpersona=tmovi.CPERSONA_CLIENTE and cl.fhasta>sysdate) pais,
    (SELECT JUR.OBJETIVOSOCIAL FROM TJURIDICOINFORMACIONBASICA JUR WHERE JUR.cpersona=tmovi.CPERSONA_CLIENTE AND JUR.FHASTA = fncfhasta )  obj_social,
      TMOVI.CSUBSISTEMA_TRANSACCION subsistema,
      TMOVI.CTRANSACCION transaccion,
      TMOVI.DEBITOCREDITO debitocredito,
      TMOVI.CCUENTA cuenta,
      TMOVI.CODIGOCONTABLE codcontable,
      TMOVI.DETALLE descripcion,
      TMOVI.VALORMONEDAOFICIAL valor,
      TMOVI.VALORMONEDACUENTA valormoneda,
      TMOVI.CMONEDA_CUENTA moneda,
      TMOVI.NUMEROMENSAJE nrotransaccion,
      TMOVI.CUSUARIO cusuario,
      TMOVI.CPERSONA_CLIENTE codigo_cliente
FROM TMOVIMIENTOS TMOVI
$WHERE
AND TMOVI.CTRANSACCION IN ($transacciones)
ORDER BY TMOVI.CUSUARIO DESC, TMOVI.FREAL DESC ";


            $temp = "<table border='1' cellpadding='3'>";


            $temp .= sprintf("<tr>");
            $temp .= sprintf("<th colspan='12' align='left' height='55'><img src='https://www.compass-bank.com/images/logo-new.png' alt='%s' height='50' /></th>", "Compass Bank & Trust");
            $temp .= sprintf("</tr>");

            $temp .= sprintf("<tr>");
            $temp .= sprintf("<th colspan='12' align='left'><h2>%s</h2></th>", "Compass Bank & Trust");
            $temp .= sprintf("</tr>");

            $temp .= sprintf("<tr>");
            $temp .= sprintf("<th colspan='12' align='left'><h3>%s</h3></th>", "Informe de transacciones diarias");
            $temp .= sprintf("</tr>");

            $temp .= sprintf("<tr>");
            $temp .= sprintf("<th colspan='12' align='left'>%s</th>", "Desde " . $desde->format('d/m/Y') . " Hasta " . $desde->format('d/m/Y') . "");
            $temp .= sprintf("</tr>");


            $movimientos = DB::connection('oracle')->select($sqlStrInt);

            if ($movimientos != null) {

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th colspan='12' align='left'><h3>%s</h3></th>", "Transacciones Internas");
                $temp .= sprintf("</tr>");

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th>%s</th>", "Fecha");
                $temp .= sprintf("<th>%s</th>", "Tipo de Transaccion");
                $temp .= sprintf("<th>%s</th>", "Pais");
                $temp .= sprintf("<th>%s</th>", "Objeto Social");
                $temp .= sprintf("<th>%s</th>", "Cliente");
                $temp .= sprintf("<th>%s</th>", "Corresponsal");
                $temp .= sprintf("<th>%s</th>", "Cuenta");
                $temp .= sprintf("<th>%s</th>", "Cod. Contable");
                $temp .= sprintf("<th>%s</th>", "Debito");
                $temp .= sprintf("<th>%s</th>", "Moneda Local");
                $temp .= sprintf("<th>%s</th>", "Moneda Extranjera");
                $temp .= sprintf("<th>%s</th>", "Descripción");
                $temp .= sprintf("<th>%s</th>", "Numero");
                $temp .= sprintf("<th>%s</th>", "Usuario");
                $temp .= sprintf("</tr>");

                $total_moneda_local = 0;
                $total_moneda_extranjera = 0;


                foreach ($movimientos as $row) {


                    $temp .= sprintf("<tr>");

                    $temp .= sprintf("<td>%s</td>", $row->ftransaccion);

                    //Tipo de transaccion
                    $temp .= sprintf("<td>%s</td>", $row->nombre);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->pais);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->obj_social);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->cliente);

                    // Corresponsal
                    $temp .= sprintf("<td>%s</td>", ($row->codigo_cliente != 2) ? "" : $row->nombrecuenta);

                    //Nuro. de cuenta
                    $temp .= sprintf("<td>'%s</td>", $row->cuenta);

                    //Contable
                    $temp .= sprintf("<td>'%s</td>", $row->codcontable);

                    //Debito/credito
                    $temp .= sprintf("<td>%s</td>", $row->debitocredito);

                    //Moneda Local
                    $temp .= sprintf("<td>%s</td>", number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousand_sep));

                    //moneda Extranjera
                    $temp .= sprintf("<td>%s</td>", number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousand_sep));

                    //descripcion
                    $temp .= sprintf("<td>%s</td>", $row->descripcion);

                    //numero
                    $temp .= sprintf("<td>%s</td>", substr(trim($row->nrotransaccion), -4));

                    //usuario
                    $temp .= sprintf("<td>%s</td>", $row->cusuario);

                    $temp .= sprintf("</tr>");

                    $total_moneda_local += ($row->moneda == 'USD') ? $row->valor : 0;
                    $total_moneda_extranjera += ($row->moneda != 'USD') ? $row->valormoneda : 0;

                }

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", number_format($total_moneda_local, 2, $dec_point, $thousand_sep));
                $temp .= sprintf("<th>%s</th>", number_format($total_moneda_extranjera, 2, $dec_point, $thousand_sep));
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("</tr>");

            }


            $movimientos = DB::connection('oracle')->select($sqlStrExt);

            if ($movimientos != null) {

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th colspan='12' align='left'><h3>%s</h3></th>", "Transacciones Externas");
                $temp .= sprintf("</tr>");

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th>%s</th>", "Fecha");
                $temp .= sprintf("<th>%s</th>", "Tipo de Transaccion");
                $temp .= sprintf("<th>%s</th>", "Cliente");
                $temp .= sprintf("<th>%s</th>", "Corresponsal");
                $temp .= sprintf("<th>%s</th>", "Cuenta");
                $temp .= sprintf("<th>%s</th>", "Cod. Contable");
                $temp .= sprintf("<th>%s</th>", "Debito");
                $temp .= sprintf("<th>%s</th>", "Moneda Local");
                $temp .= sprintf("<th>%s</th>", "Moneda Extranjera");
                $temp .= sprintf("<th>%s</th>", "Descripción");
                $temp .= sprintf("<th>%s</th>", "Numero");
                $temp .= sprintf("<th>%s</th>", "Usuario");
                $temp .= sprintf("</tr>");

                $total_moneda_local = 0;
                $total_moneda_extranjera = 0;

                foreach ($movimientos as $row) {


                    $temp .= sprintf("<tr>");

                    $temp .= sprintf("<td>%s</td>", $row->ftransaccion);

                    //Tipo de transaccion
                    $temp .= sprintf("<td>%s</td>", $row->nombre);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->pais);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->obj_social);

                    //Nombred del cliente
                    $temp .= sprintf("<td>%s</td>", $row->cliente);

                    // Corresponsal
                    $temp .= sprintf("<td>%s</td>", ($row->codigo_cliente != 2) ? "" : $row->nombrecuenta);

                    //Nuro. de cuenta
                    $temp .= sprintf("<td>'%s</td>", $row->cuenta);

                    //Contable
                    $temp .= sprintf("<td>'%s</td>", $row->codcontable);

                    //Debito/credito
                    $temp .= sprintf("<td>%s</td>", $row->debitocredito);

                    //Moneda Local
                    $temp .= sprintf("<td>%s</td>", number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousand_sep));

                    //moneda Extranjera
                    $temp .= sprintf("<td>%s</td>", number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousand_sep));

                    //descripcion
                    $temp .= sprintf("<td>%s</td>", $row->descripcion);

                    //numero
                    $temp .= sprintf("<td>%s</td>", substr(trim($row->nrotransaccion), -4));

                    //usuario
                    $temp .= sprintf("<td>%s</td>", $row->cusuario);

                    $temp .= sprintf("</tr>");


                    $total_moneda_local += ($row->moneda == 'USD') ? $row->valor : 0;
                    $total_moneda_extranjera += ($row->moneda != 'USD') ? $row->valormoneda : 0;

                }

                $temp .= sprintf("<tr>");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", number_format($total_moneda_local, 2, $dec_point, $thousand_sep));
                $temp .= sprintf("<th>%s</th>", number_format($total_moneda_extranjera, 2, $dec_point, $thousand_sep));
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("<th>%s</th>", "");
                $temp .= sprintf("</tr>");

            }


            $temp .= sprintf("</table>");

            $nombre = "Transacciones-" . $desde->format('dmY') . "-" . $hasta->format('dmY');
            header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
            header("Content-type:   application/x-msexcel; charset=utf-8");
            header("Content-Disposition: attachment; filename=$nombre.xls");
            header("Expires: 0");
            header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
            header("Cache-Control: private", false);

            echo $temp;


        } catch (\Exception $e) {
        }

    }
}
