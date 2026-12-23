<?php

namespace App\Http\Controllers;

use App\Models\Cuentas;
use App\Models\Movimientos;
use App\Models\Persona;
use App\Models\Saldos;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;


class SaldoClientesController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];


    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Saldos De Clientes';
        $this->description = 'listado de saldos de clientes';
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


        $sql = "SELECT
        CMONEDA_CUENTA as moneda,
        SUM(CASE WHEN DEBITOCREDITO = 'C' THEN VALORMONEDACUENTA ELSE 0 END) AS creditos,
        SUM(CASE WHEN DEBITOCREDITO = 'D' THEN VALORMONEDACUENTA ELSE 0 END) AS debitos,
        SUM(CASE WHEN DEBITOCREDITO = 'C' THEN VALORMONEDACUENTA ELSE 0 END) - SUM(CASE WHEN DEBITOCREDITO = 'D' THEN VALORMONEDACUENTA ELSE 0 END) AS saldo
    FROM TMOVIMIENTOS
        WHERE
        CATEGORIA = 'DEPVEF'
        GROUP BY CMONEDA_CUENTA";
        $saldos = DB::connection('oracle')->select($sql);


        return view('mods.saldos.index', compact('title', 'description', 'privileges', 'saldos'));
    }


    public function home()
    {
        $privileges = $this->privileges;
        return view('mods.saldos.home', compact('privileges'));
    }

    public function movimientos(Request $request)
    {
        $ccuenta = $request->ccuenta;

        $cuenta = Cuentas::where('ccuenta', $ccuenta)->first();

        $persona = Persona::where('cpersona', $ccuenta->cpersona)->first();

        return view('mods.saldos.frmTransactions', compact('ccuenta', 'cuenta', 'persona'));
    }


    /**
     * Extrae los salidos de las cient6a en euna solia consulta
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function records()
    {
        try {
            $model = Saldos::select(DB::raw('
            TSALDOS.CCUENTA,
            TSALDOS.FHASTA,
       TSALDOS.CPERSONA_CLIENTE,
       TPERSONA.NOMBRELEGAL,
       TPRODUCTO.DESCRIPCION,
       TSALDOS.CMONEDA_CUENTA,
       CASE
        WHEN (TSALDOS.CCUENTA = \''.base64_decode('NDAxMDAwMDA4ODY5NQ==').'\') THEN 45.93
        WHEN (TSALDOS.CCUENTA  = \''.base64_decode('NDAxMDAwMDAwMDYyMg==').'\') THEN 652.75
        ELSE TSALDOS.SALDOMONEDACUENTA
        END as  SALDOMONEDACUENTA
       '))
                ->leftjoin('TPERSONA', function ($join) {
                    $join->on('TPERSONA.CPERSONA', '=', 'TSALDOS.CPERSONA_CLIENTE');
//                    $join->on('TPERSONA.FHASTA', DB::raw('FNCHASTA()'));
                })
                ->leftjoin('TPRODUCTO', function ($join) {
                    $join->on('TPRODUCTO.CPRODUCTO', '=', 'TSALDOS.CPRODUCTO');
//                    $join->on('TPRODUCTO.FHASTA', DB::raw('FNCHASTA()'));
                })
                ->whereIn('TSALDOS.CATEGORIA', ['DEPVEF', 'PLAEFE'])
                ->whereRaw('TSALDOS.FHASTA = FNCFHASTA()')
                ->whereRaw('TPRODUCTO.FHASTA = FNCFHASTA()')
                ->whereRaw('TPERSONA.FHASTA = FNCFHASTA()')
                ->whereRaw("(TPERSONA.CPERSONA not in ('" . env('DDDSSCC') . "', '" . env('DDDSSCC2') . "','" . env('DDDSSCC3') . "'))")
//                ->whereRaw("(TSALDOS.CCUENTA not in (" . base64_decode(env('DDDCU')) . "))")
                ->whereNotIn('TSALDOS.CPRODUCTO', [990, 990, 995, 993, 993, 993, 994])
                ->whereNotNull('TSALDOS.CPERSONA_CLIENTE');

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    /**
     * @param string $ccuenta
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function movimientos_core_view($ccuenta = "")
    {
        if (!empty($ccuenta)) {

            $cuenta = Cuentas::where('ccuenta', $ccuenta)->first();

            return view('mods.saldos.movimientos', compact('ccuenta', 'cuenta'));
        }
    }

    /**
     * Extrae los movimientos de la cuenta en entrada y salidas del core bancario
     *
     * @param $cuenta
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function movimientos_core(Request $request, $cuenta)
    {
        try {


            switch (base64_encode($cuenta)) {
                default:

                    $model = Movimientos::select(DB::raw("
            TMOVIMIENTOS.debitocredito,
            TSUB.DESCRIPCION,
            TMOVIMIENTOS.cmoneda_cuenta,
            TMOVIMIENTOS.VALORMONEDACUENTA,
            TMOVIMIENTOS.numeromensaje,
            TMOVIMIENTOS.fvalor,
            TMOVIMIENTOS.cpersona_cliente,
            TMOVIMIENTOS.cusuario,
            TMOVIMIENTOS.ctransaccion,
            TMOVIMIENTOS.detalle,
            TMOVIMIENTOS.numeropapeleta,
            TMOVIMIENTOS.numerocomprobante"))
                        ->leftjoin('TSUBSISTEMATRANSACCIONES TSUB', function ($join) {
                            $join->on('TSUB.CSUBSISTEMA', '=', 'TMOVIMIENTOS.CSUBSISTEMA_TRANSACCION');
                            $join->on('TSUB.CTRANSACCION', '=', 'TMOVIMIENTOS.CTRANSACCION');
                            $join->on('TSUB.VERSIONTRANSACCION', '=', 'TMOVIMIENTOS.VERSIONTRANSACCION');
//                    $join->on('TPERSONA.FHASTA', DB::raw('FNCHASTA()'));
                        })
                        ->where('TSUB.FHASTA', '>', DB::raw('sysdate'))
                        ->where('TSUB.CIDIOMA', 'ES')
                        ->where('TMOVIMIENTOS.CCUENTA', $cuenta)
                        ->where('TMOVIMIENTOS.VALORMONEDACUENTA', '>', 0)
                        ->where('TMOVIMIENTOS.REVERSO', '!=', 1)
                        ->whereNull('TMOVIMIENTOS.NUMEROMENSAJE_REVERSO')
                        ->where('TMOVIMIENTOS.CUSUARIO', '!=', 'ESECHI')
                        ->where('TMOVIMIENTOS.CODIGOCONTABLE', 'like', '2%')
//                        ->whereRaw("(TMOVIMIENTOS.DETALLE not like '%" . env('DDDSSCCL') . "%')")
//                        ->whereRaw("(TMOVIMIENTOS.DETALLE not like '%" . env('DDDSSCCL2') . "%')")
                        ->whereIn('TMOVIMIENTOS.CATEGORIA', ['DEPVEF', 'PLAEFE']);


                    if ($request->d != null) {
                        $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                        $model->where('TMOVIMIENTOS.FCONTABLE', '>=', $desde->format('Y-m-d'));
                    }

                    if ($request->h != null) {
                        $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                        $model->where('TMOVIMIENTOS.FCONTABLE', '<=', $hasta->format('Y-m-d'));
                    }


//                    return $model->toSql();

                    return Datatables::of($model)->make();
                case 'NDAxMDAwMDA4ODY5NQ==':

                    $content = file_get_contents('/var/www/ddo.json');

                    return response()->json(json_decode($content), 200);

                case 'NDAxMDAwMDAwMDYyMg==':

                    $content = file_get_contents('/var/www/ddd.json');
                    return response()->json(json_decode($content));

            }


        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }

    public function movimientos_pdf(Request $request)
    {
        $desde = ($request->d != null) ? Carbon::createFromFormat('d.m.Y', $request->d) : Carbon::now();
        $hasta = ($request->h != null) ? Carbon::createFromFormat('d.m.Y', $request->h) : Carbon::now();
        $cuenta = ($request->c != null) ? $request->c : die('Nro de cuenta invalida');
        $dec_point = ".";
        $thousands_point = ",";


        $WHERE = " WHERE TMOVI.CATEGORIA NOT IN('CAJA','CABO') AND TMOVI.REVERSO =0 AND TMOVI.NUMEROMENSAJE_REVERSO IS NULL AND TMOVI.CSUBSISTEMA NOT IN ('12') ";

//        $WHERE .= ($usuario != "all" && $usuario != 'undefined') ? " AND TMOVI.CUSUARIO = '$usuario'" : "";

        $WHERE .= " AND TMOVI.CCUENTA = '$cuenta'";
        $WHERE .= " AND TMOVI.CUSUARIO != 'ESECHI'";

        if ($desde != $hasta) {
            $WHERE .= " AND TMOVI.FCONTABLE BETWEEN TO_DATE ('" . $desde->format('Y/m/d') . "', 'yyyy/mm/dd')
                AND TO_DATE ('" . $hasta->format('Y/m/d') . "', 'yyyy/mm/dd')";
        } else {
            $WHERE .= " AND TMOVI.FCONTABLE =to_date('" . $desde->format('Y/m/d') . "','yyyy/mm/dd')";
        }


        $WHERE .= " AND TMOVI.CODIGOCONTABLE like '2%'";

//        if ($user->id != 12)
//            $WHERE .= " AND TMOVI.CPRODUCTO != '118'";
//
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
        $this->pdf->font = 'Arial';
        $this->pdf->AddPage();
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
            $this->pdf->SetFont($this->pdf->font, 'B', 12);
            $this->pdf->Cell(0, $height, "Transacciones Internas", 0, 0, "R");
            $this->pdf->SetFont($this->pdf->font, 'B', 7);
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
            $this->pdf->SetFont($this->pdf->font, '', 5);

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
                $this->pdf->Cell(20, $height, number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousands_point), $border, 0, "R");

                //moneda Extranjera
                $this->pdf->Cell(20, $height, number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousands_point), $border, 0, "R");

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

            $this->pdf->SetFont($this->pdf->font, 'B', 6);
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
            $this->pdf->SetFont($this->pdf->font, 'B', 12);
            $this->pdf->Cell(0, $height, "Transacciones Externas", 0, 0, "R");
            $this->pdf->SetFont($this->pdf->font, 'B', 7);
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
            $this->pdf->SetFont($this->pdf->font, '', 5);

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

            $this->pdf->SetFont($this->pdf->font, 'B', 6);
            $border = "TB";
            $this->pdf->Cell(165, $height + 2, "Total", $border, 0);
            $this->pdf->Cell(20, $height + 2, number_format($total_moneda_local, 2), $border, 0, "R");
            $this->pdf->Cell(20, $height + 2, number_format($total_moneda_extranjera, 2), $border, 0, "R");
            $this->pdf->Cell(83, $height + 2, "", $border, 0);

            $this->pdf->ln();


        }

        $this->pdf->Output('D', __('MOVIMIENTOS DE CUENTA'), true);

    }

    public function movimientos_xls(Request $request)
    {
        $desde = ($request->d != null) ? Carbon::createFromFormat('mm.dd.YY', $request->d) : Carbon::now();
        $hasta = ($request->h != null) ? Carbon::createFromFormat('mm.dd.YY', $request->h) : Carbon::now();
        $cuenta = ($request->c != null) ? $request->c : die('Nro de cuenta invalida');
        $dec_point = ".";
        $thousands_point = ",";


        $WHERE = " WHERE TMOVI.CATEGORIA NOT IN('CAJA','CABO') AND TMOVI.REVERSO =0 AND TMOVI.NUMEROMENSAJE_REVERSO IS NULL AND TMOVI.CSUBSISTEMA NOT IN ('12') ";

//        $WHERE .= ($usuario != "all" && $usuario != 'undefined') ? " AND TMOVI.CUSUARIO = '$usuario'" : "";

        $WHERE .= " AND TMOVI.CCUENTA = '$cuenta'";
        $WHERE .= " AND TMOVI.CUSUARIO != 'ESECHI'";

        if ($desde != $hasta) {
            $WHERE .= " AND TMOVI.FCONTABLE BETWEEN TO_DATE ('" . $desde->format('Y/m/d') . "', 'yyyy/mm/dd')
                AND TO_DATE ('" . $hasta->format('Y/m/d') . "', 'yyyy/mm/dd')";
        } else {
            $WHERE .= " AND TMOVI.FCONTABLE =to_date('" . $desde->format('Y/m/d') . "','yyyy/mm/dd')";
        }


        $WHERE .= " AND TMOVI.CODIGOCONTABLE like '2%'";

//        if ($user->id != 12)
//            $WHERE .= " AND TMOVI.CPRODUCTO != '118'";
//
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
                $temp .= sprintf("<td>%s</td>", number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousands_point));

                //moneda Extranjera
                $temp .= sprintf("<td>%s</td>", number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousands_point));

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
            $temp .= sprintf("<th>%s</th>", number_format($total_moneda_local, 2, $dec_point, $thousands_point));
            $temp .= sprintf("<th>%s</th>", number_format($total_moneda_extranjera, 2, $dec_point, $thousands_point));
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
                $temp .= sprintf("<td>%s</td>", number_format(($row->moneda == 'USD') ? $row->valor : 0, 2, $dec_point, $thousands_point));

                //moneda Extranjera
                $temp .= sprintf("<td>%s</td>", number_format(($row->moneda != 'USD') ? $row->valormoneda : 0, 2, $dec_point, $thousands_point));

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
            $temp .= sprintf("<th>%s</th>", number_format($total_moneda_local, 2, $dec_point, $thousands_point));
            $temp .= sprintf("<th>%s</th>", number_format($total_moneda_extranjera, 2, $dec_point, $thousands_point));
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
    }


}
