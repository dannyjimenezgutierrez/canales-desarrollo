<?php

namespace App\Http\Controllers;

use App\Extentions\BloombergApi;
use App\Models\cla_atributo;
use App\Models\cla_valor;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tb_tipo_valores;
use App\Models\tbl_adm_tipos_cartera;
use App\Models\tbl_divisas;
use App\Models\tbl_itt_personas;
use App\Models\tbl_precios_ejec;
use App\Models\tbl_precios_titulos;
use App\Models\tbl_val_atributos;
use App\Models\tbl_val_eventos;
use App\Models\tbl_val_valores;
use App\Models\Val_tipos_valor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

/**
 * Class Val_tipos_valorController
 * @package App\Http\Controllers
 */
class Val_tipos_valorController extends Controller
{
    /**
     * @var Pdf
     */
    public $fpdf;
    /**
     * @var string
     */
    public $title;
    /**
     * @var string
     */
    public $description;
    /**
     * @var array
     */
    public $privileges = [];

    /**
     * Val_tipos_valorController constructor.
     * @param Pdf $pdf
     */
    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Instrumentos De Inversión';
        $this->description = 'Definición de Instrumentos de Inversión';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = false;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = false;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;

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

        return view('mods.val_tipos_valor.index', compact('title', 'description', 'privileges'));
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function create(Request $request)
    {

        $tiposValores = tb_tipo_valores::select(DB::raw('codigo as value, descripcion as label'))->get();
        $tiposValor = [];
        $div_divisas = tbl_divisas::get();
        $emisores = tbl_itt_personas::select(DB::raw('per_icodigo as value, concat(per_icodigo, \' \', per_sncorto) as label'))->where('per_ctipo', 'J')->get();

        return view('mods.val_tipos_valor.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('val_tipos_valor.store'),
            'tiposValores' => $tiposValores,
            'tiposValor' => $tiposValor,
            'emisores' => $emisores,
            'div_divisas' => $div_divisas,
        ]);
    }


    public function buscar_emisor(Request $request)
    {
        try {
            $emisores = tbl_itt_personas::select(DB::raw('per_icodigo as value, concat(per_icodigo, \' \', per_sncorto) as label'))->where('per_ctipo', 'J')
                ->where('per_sncorto', 'LIKE', '%' . $request->usuario . '%')
                ->orWhere('per_icodigo', 'LIKE', '%' . $request->usuario . '%')
                ->limit(500)
                ->get();
//            $contactos = prime_trust_contacts::select('id', 'name')->where('name', 'LIKE', '%' . $request->usuario . '%')->where('status', 5)->where('subContact', 0)->limit(500)->get();

            return response()->json(['ok' => true, 'emisores' => $emisores]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {

            $item = new tbl_val_valores();

            if (($request->Cbo_TipoGenerico == "01") || ($request->Cbo_TipoGenerico == "02")) {

                $item->val_stipo_val = $request->Cbo_TipoValor;
                $item->val_iemisor = $request->Txt_Emisor;
                $item->val_sdiv_emision = $request->Cbo_Divisas;
                $item->val_ctipo = $request->Cbo_TipoGenerico;
                $item->val_sdescripcion = $request->Txt_DesTitulo;
                $item->vrv_dval_nom = $request->Txt_Valor_Nominal;
                $item->vrf_dtasa = $request->Txt_En_Circulacion;

            } else {

                $item->val_stipo_val = $request->Cbo_TipoValor;
                $item->val_iemisor = $request->Txt_Emisor;
                $item->val_sdiv_emision = $request->Cbo_Divisas;
                $item->val_ctipo = $request->Cbo_TipoGenerico;
                $item->val_sdescripcion = $request->Txt_DesTitulo;
                $item->vrv_dval_nom = $request->Cbo_Metodo_Red;
                $item->vrf_femision = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Emision)->format('Y-m-d');
                $item->vrf_fvencimiento = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Venc)->format('Y-m-d');
                $item->vrf_ctpamortizac = $request->Cbo_PagoCapital;
                $item->vrf_cinteres = $request->Cbo_TasaInteres;
                $item->vrf_cfrecuencia = $request->Cbo_PagoInteres;
                $item->vrf_cbasecalculo = $request->Cbo_BaseCalculo;
                $item->vrf_dtasa = $request->Txt_Tasa_Inter_Fija;
                $item->vrf_famort1 = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Amort_Ini)->format('Y-m-d');
                $item->vrf_fcupon1 = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Cupon_Ini)->format('Y-m-d');
                $item->vrf_cupon1_fcol = $request->Cbo_Primer_Cupon;

            }

            $item->val_scodigo = strtoupper($request->Txt_CodTitulo);
            $item->val_factor = $request->Txt_Factor;
            $item->val_isin = $request->Txt_CodTituloISIN;
            $item->val_codigo_edocta = '';
            $item->val_estatus = true;
            $item->val_default = 0;
            $item->save();

//            $this->PL_Generar_Atributos($request->Cbo_TipoGenerico, $request->Txt_CodTitulo); //Request . Form("Cbo_TipoGenerico"), Request . Form("Txt_CodTitulo")
//            $this->PLVerif_Existe_Custodia($request->Cbo_TipoValor);// Request . Form("Cbo_TipoValor")


            return response()->json(['ok' => true, 'message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function show($id)
    {
        $item = Val_tipos_valor::find($id);
        return view('mods.val_tipos_valor.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit($id)
    {

        try {

            $item = tbl_val_valores::where('id', $id)
                ->with('tipoValor')
                ->with('tipoGenerico')
                ->with('atributos')
                ->with('eventos')
                ->first();

            if (is_null($item))
                throw new \Exception('El regisatro no fue encontrado');
            $tiposValores = tb_tipo_valores::select(DB::raw('codigo as value, descripcion as label'))->get();
            $tiposValor = [];
            $div_divisas = tbl_divisas::get();
            $emisores = tbl_itt_personas::select(DB::raw('per_icodigo as value, concat(per_icodigo, \' \', per_sncorto) as label'))->where('per_ctipo', 'J')->get();

            $eventosEmisor = tbl_adm_tipos_cartera::select(DB::raw('tpc_scodigo as value, tpc_sdescripcion as label'))->get();
            $pagoCapital = [];
            $pagoCapital["1"] = "Mensual";
            $pagoCapital["2"] = "Bimensual";
            $pagoCapital["3"] = "Trimestral";
            $pagoCapital["4"] = "Cuatrimestral";
            $pagoCapital["6"] = "Semestral";
            $pagoCapital["A"] = "Anual";
            $pagoCapital["V"] = "Al Vencimiento";
            $pagoCapital["X"] = "cada 91 días";
            $pagoCapital["Y"] = "cada 182 días";
            $pagoCapital["Z"] = "cada 364 días";


            $pagoInteres = [];
            $pagoInteres["1"] = "Mensual";
            $pagoInteres["2"] = "Bimensual";
            $pagoInteres["3"] = "Trimestral";
            $pagoInteres["4"] = "Cuatrimestral";
            $pagoInteres["6"] = "Semestral";
            $pagoInteres["A"] = "Anual";
            $pagoInteres["V"] = "Vencimiento";
            $pagoInteres["0"] = "Cero Cupón";
            $pagoInteres["X"] = "91 días";
            $pagoInteres["Y"] = "182 días";
            $pagoInteres["Z"] = "364 días";

            $tasaInteres = [];
//$tasaInteres["1"] = "Cero Cup�n";
            $tasaInteres["2"] = "Fija";
            $tasaInteres["3"] = "Variable";

            $baseCalculo = [];
            $baseCalculo["1"] = "Actual/365";
            $baseCalculo["2"] = "Actual/360";
            $baseCalculo["3"] = "30/360 nasd";
            $baseCalculo["4"] = "30/365 nasd";
            $baseCalculo["5"] = "30/360 euro";
            $baseCalculo["6"] = "30/365 euro";
            $baseCalculo["7"] = "Tesoro USA";
            $baseCalculo["8"] = "ISMA-30/360";
            $baseCalculo["9"] = "Act/Act";

            $Cbo_Metodo_Red = [];
            $Cbo_Metodo_Red["0"] = "Sorteos";
            $Cbo_Metodo_Red["1"] = "Rescates";

            $Cbo_Primer_Cupon = [];
            $Cbo_Primer_Cupon["0"] = "Devenga desde Emisión";
            $Cbo_Primer_Cupon["1"] = "Devenga desde colocación";


//            $atributos = tbl_val_atributos::select(DB::raw("
//            val_atributos.clv_satributo,
//            val_atributos.clv_sval_atrib,
//            val_atributos.clv_svalor,
//            val_atributos.clv_scalif,
//            cla_valores.cav_sdescripcion,
//            cla_atributos.cat_iorden,
//             cla_atributos.cat_sdescripcion
//             "))
//                ->join('cla_atributos', 'cla_valores.cav_satributo', '=', 'cla_atributos.cat_scodigo')
//                ->join('cla_valores', function ($join) {
//                    $join->on('cla_valores.cav_satributo', '=', 'val_atributos.clv_satributo');
//                    $join->on('cla_valores.cav_scodigo', '=', 'val_atributos.clv_sval_atrib');
//                })
//                ->where('clv_svalor', $item->val_scodigo)
//                ->orderBy('cla_atributos.cat_iorden', 'ASC')
//                ->orderBy('val_atributos.clv_satributo', 'ASC')
////                ->toSql();
//                ->get();
//
////            dd($atributos);


            $eventos = tbl_val_eventos::where('eve_svalor', $item->val_scodigo)->get();

            return view('mods.val_tipos_valor.formEditar')->with([
                'oper' => 'edit',
                'item' => $item,
                'title' => 'Modificación de Registro',
                'route' => route('val_tipos_valor.update', ['id' => $id]),
                'tiposValores' => $tiposValores,
                'tiposValor' => $tiposValor,
                'emisores' => $emisores,
                'div_divisas' => $div_divisas,
                'pagoCapital' => $pagoCapital,
                'pagoInteres' => $pagoInteres,
                'tasaInteres' => $tasaInteres,
                'baseCalculo' => $baseCalculo,
                'eventos' => $eventos,
                'Cbo_Metodo_Red' => $Cbo_Metodo_Red,
                'Cbo_Primer_Cupon' => $Cbo_Primer_Cupon,
            ]);
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            //val_sdiv_emision


            $item = tbl_val_valores::where('id', $id)->first();
            if ($item !== null) {

                if (($request->Cbo_TipoGenerico == "01") || ($request->Cbo_TipoGenerico == "02")) {

                    $item->val_sdescripcion = $request->val_sdescripcion;
                    $item->vrv_dval_nom = $request->vrv_dval_nom;
                    $item->vrf_dtasa = $request->vrf_dtasa;

                } else {

                    $item->val_sdescripcion = $request->val_sdescripcion;
                    $item->vrv_dval_nom = $request->Cbo_Metodo_Red;
                    $item->vrf_femision = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Emision)->format('Y-m-d');
                    $item->vrf_fvencimiento = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Venc)->format('Y-m-d');
                    $item->vrf_ctpamortizac = $request->Cbo_PagoCapital;
                    $item->vrf_cinteres = $request->Cbo_TasaInteres;
                    $item->vrf_cfrecuencia = $request->Cbo_PagoInteres;
                    $item->vrf_cbasecalculo = $request->Cbo_BaseCalculo;
                    $item->vrf_dtasa = $request->Txt_Tasa_Inter_Fija;
                    $item->vrf_famort1 = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Amort_Ini)->format('Y-m-d');
                    $item->vrf_fcupon1 = Carbon::createFromFormat("d/m/Y", $request->Txt_Fch_Cupon_Ini)->format('Y-m-d');
                    $item->vrf_cupon1_fcol = $request->Cbo_Primer_Cupon;

                }
                $item->val_iemisor = $request->val_iemisor;
                $item->val_isin = $request->val_isin;
                $item->save();

                return response()->json(['ok' => true, 'message' => 'Registro almacenado']);
            } else {
                return response()->json(['ok' => false, 'msg' => 'Registro no encontrado']);
            }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {

        $item = tbl_val_valores::find($id);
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
    public function records(Request $request)
    {
        try {


            if ($request->fecha != null) {
                $fecha = Carbon::createFromFormat("d.m.Y", $request->fecha);
                $precio = "SELECT prec_precio FROM cmu_precios_titulos WHERE prec_fecha='" . $fecha->format("Y-m-d H:i:s") . "' AND cmu_precios_titulos.prec_isin = val_atributos.clv_scalif  limit 1";
                $fPrecio = "SELECT prec_fecha FROM cmu_precios_titulos WHERE prec_fecha='" . $fecha->format("Y-m-d H:i:s") . "' AND cmu_precios_titulos.prec_isin = val_atributos.clv_scalif ORDER BY prec_fecha DESC  limit 1";
            } else {
                $precio = "SELECT prec_precio FROM cmu_precios_titulos WHERE cmu_precios_titulos.prec_isin = val_atributos.clv_scalif ORDER BY prec_fecha DESC  limit 1";
                $fPrecio = "SELECT  prec_fecha FROM cmu_precios_titulos WHERE cmu_precios_titulos.prec_isin = val_atributos.clv_scalif ORDER BY prec_fecha DESC  limit 1";
            }


            $sql = "


SELECT val_atributos.clv_scalif      ISIN,
       ($precio) as precio,
       ($fPrecio) as fecha_precio,
       val_valores.val_ctipo,
       val_valores.val_security_name,
       val_valores.val_des_notes,
       val_valores.vrf_femision,
       val_valores.vrf_fvencimiento,
       val_valores.val_sdescripcion,
       val_valores.val_stipo_val,
       val_valores.val_sdiv_emision,
       val_valores.val_scodigo
FROM val_valores
       JOIN val_atributos
         ON val_atributos.clv_svalor = val_valores.val_scodigo AND val_atributos.clv_sval_atrib = 'ISIN'
         WHERE  val_valores.val_ctipo != 11
         UNION ALL
         SELECT val_atributos.clv_scalif      ISIN,
       ($precio) as precio,
       ($fPrecio) as fecha_precio,
       val_valores.val_ctipo,
       val_valores.val_security_name,
       val_valores.val_des_notes,
       val_valores.vrf_femision,
       val_valores.vrf_fvencimiento,
       val_valores.val_sdescripcion,
       val_valores.val_stipo_val,
       val_valores.val_sdiv_emision,
       val_valores.val_scodigo
FROM val_valores
       JOIN val_atributos
         ON val_atributos.clv_svalor = val_valores.val_scodigo AND val_atributos.clv_sval_atrib = 'ISIN'
         WHERE  val_valores.val_ctipo = 11 AND val_valores.vrf_fvencimiento >= '" . Carbon::now()->format('Y-m-d') . " 00:00:00'
         ";

//            $model = DB::connection('Quadrahosting_sqlserver')->select(DB::raw($sql));
            $model = tbl_val_valores::query();

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function records_eventos($codigo)
    {

        try {
            $model = tbl_val_eventos::where('eve_svalor', $codigo)->get();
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

            $item = Val_tipos_valor::findorfail($id);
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

            $items = Val_tipos_valor::all();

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
    public function xls(Request $request)
    {
        try {


            if ($request->fecha != null) {
                $fecha = Carbon::createFromFormat("d.m.Y", $request->fecha);

                $precio = "SELECT TOP 1 prec_precio FROM cmu_precios_titulos WHERE prec_fecha='" . $fecha->format("Y-m-d H:i:s") . "' AND cmu_precios_titulos.prec_isin = CONVERT(NVARCHAR(MAX), val_atributos.clv_scalif)";
                $fPrecio = "SELECT TOP 1 prec_fecha FROM cmu_precios_titulos WHERE prec_fecha='" . $fecha->format("Y-m-d H:i:s") . "' AND cmu_precios_titulos.prec_isin = CONVERT(NVARCHAR(MAX), val_atributos.clv_scalif) ORDER BY prec_fecha DESC";
            } else {
                $precio = "SELECT TOP 1 prec_precio FROM cmu_precios_titulos WHERE cmu_precios_titulos.prec_isin = CONVERT(NVARCHAR(MAX), val_atributos.clv_scalif) ORDER BY prec_fecha DESC";
                $fPrecio = "SELECT TOP 1 prec_fecha FROM cmu_precios_titulos WHERE cmu_precios_titulos.prec_isin = CONVERT(NVARCHAR(MAX), val_atributos.clv_scalif) ORDER BY prec_fecha DESC";
            }


            $sql = "
SELECT val_atributos.clv_scalif ISIN,
       ($precio) as precio,
       ($fPrecio) as fecha_precio,
       val_valores.val_security_name,
       val_valores.val_des_notes,
       val_valores.val_ctipo tipo,
       val_valores.vrf_femision femision,
       val_valores.vrf_fvencimiento fvencimiento,
       val_valores.val_sdescripcion nombre,
       val_valores.val_sdiv_emision moneda,
       val_tipos_valor.tva_sdesc tipoValor,
       val_valores.val_scodigo
    FROM val_valores
       JOIN val_atributos ON val_atributos.clv_svalor = val_valores.val_scodigo AND val_atributos.clv_sval_atrib = 'ISIN'
       JOIN val_tipos_valor ON val_valores.val_stipo_val = val_tipos_valor.tva_scodigo
         WHERE  val_valores.val_ctipo != 11
         UNION ALL
SELECT val_atributos.clv_scalif ISIN,
       ($precio) as precio,
       ($fPrecio) as fecha_precio,
       val_valores.val_security_name,
       val_valores.val_des_notes,
       val_valores.val_ctipo tipo,
       val_valores.vrf_femision femision,
       val_valores.vrf_fvencimiento fvencimiento,
       val_valores.val_sdescripcion nombre,
       val_valores.val_sdiv_emision moneda,
       val_tipos_valor.tva_sdesc tipoValor,
       val_valores.val_scodigo
    FROM val_valores
       JOIN val_atributos ON val_atributos.clv_svalor = val_valores.val_scodigo AND val_atributos.clv_sval_atrib = 'ISIN'
       JOIN val_tipos_valor ON val_valores.val_stipo_val = val_tipos_valor.tva_scodigo
         WHERE  val_valores.val_ctipo = 11 AND val_valores.vrf_fvencimiento >= '" . Carbon::now()->format('Y-m-d') . " 00:00:00'

         ";
            $items = DB::connection('Quadrahosting_sqlserver')
                ->select(DB::raw($sql));


            $data = [];
            $i = 0;

            $tipos = tb_tipo_valores::all();


            foreach ($items as $item) {

                $fecha = ($item->fecha_precio != "") ? Carbon::createFromFormat("Y-m-d H:i:s", $item->fecha_precio)->format('d-m-Y') : "";
                $fechavencimiento = ($item->fvencimiento != "") ? Carbon::createFromFormat("Y-m-d H:i:s", $item->fvencimiento)->format('d-m-Y') : "";

                $tipoD = "";
                foreach ($tipos as $tipo) {
                    if ($tipo->codigo == $item->tipo) {
                        $tipoD = $tipo->descripcion;
                        break;
                    }
                }

                $data[$i]['ISIN'] = $item->ISIN;
                $data[$i]['NOMBRE'] = $item->val_security_name;
                $data[$i]['DESCRIPCION'] = $item->nombre;
                $data[$i]['PRECIO'] = $item->precio;
                $data[$i]['FECHA ACTUALIZACION'] = $fecha;
                $data[$i]['TIPO'] = $tipoD;
                $data[$i]['DIVISA'] = $item->moneda;
                $data[$i]['NOTAS'] = $item->val_des_notes;
                $data[$i]['FECHA VENCIMIENTO'] = $fechavencimiento;

                $i++;
            }


            set_excel("valores-" . Carbon::now()->format('dmyHis') . ".xls");
            array_as_table($data);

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
                $item = tbl_val_valores::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }

    /**
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function getPreciosView()
    {
        return view('mods.val_tipos_valor.formActualizacion')->with([
            'title' => 'Actualización de precios',
            'route' => route('val_tipos_valor.getPrecios')
        ]);
    }

    /**
     * @return array
     */
    public function getPrecios()
    {

        $resp = [];
//        $sql = "SELECT val_atributos.clv_scalif as ISIN, val_valores.val_scodigo, val_valores.val_ctipo FROM val_valores
//       JOIN val_atributos
//         ON val_atributos.clv_svalor = val_valores.val_scodigo
//         AND val_atributos.clv_sval_atrib = 'ISIN' ORDER BY val_atributos.clv_scalif";

//        $valores = DB::connection('Quadrahosting_sqlserver')->select(DB::raw($sql));


        try {

            $codigos = "";
            $preciosArr = [];
            $codigosArr = [];
            $contadorc = 0;

            $valores = tbl_val_valores::where('val_isin', '!=', "")->get();

            if (!is_null($valores)) {
                foreach ($valores as $datum) {
                    if ($contadorc < 20) {
                        $contadorc++;
                        $codigos .= ",$datum->val_isin";
                    } else {
                        $contadorc = 0;
                        $codigosArr[] = substr($codigos, 1);
                        $codigos = "";
                    }
                }
            }

            if (!is_null($codigosArr)) {

                foreach ($codigosArr as $ind => $codigos) {

                    $precios = BloombergApi::getISINArray($codigos);

                    if (is_null($precios)) {

                        throw new \Exception('DATA MULL EN ' . $datum->val_isin, '0001');

                    } else {

//                        $precios = json_decode($response, false, 512, JSON_INVALID_UTF8_IGNORE);

                        $preciosArr[] = $precios;
                        $ejecucion = $this->getEjecucion();
                        foreach ($precios as $isin => $item) {

                            foreach ($valores as $valor) {

                                if ($valor->val_isin == $isin) {

                                    if (isset($item['SECURITY_NAME']))
                                        $valor->val_security_name = $item['SECURITY_NAME'];
                                    if (isset($item['DES_NOTES']))
                                        $valor->val_des_notes = $item['DES_NOTES'];
                                    if (isset($item['ID_ISIN']))
                                        $valor->val_isin = $item['ID_ISIN'];
                                    if (isset($item['ID_CUSIP_ID_NUM']))
                                        $valor->val_cusip = $item['ID_CUSIP_ID_NUM'];
                                    if (isset($item['ID_BB']))
                                        $valor->val_id_bb = $item['ID_BB'];
                                    if (isset($item['PX_LAST'])) {
                                        $valor->val_ult_precio = $item['PX_LAST'];
                                        $valor->val_ult_fecha = Carbon::now();
                                    }

                                    $valor->save();


                                    switch ($valor->val_ctipo) {
                                        case '01':

//                                    return 'Acciones';
                                            if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                                $precio = new tbl_precios_titulos();
                                                $precio->prec_isin = $isin;
                                                $precio->prec_precio = $item->PX_LAST;
                                                $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                                $precio->prec_tipo = "01";
                                                $precio->prec_emp = "1";
                                                $precio->prec_cod_ejec = $ejecucion;
                                                $precio->prec_chg_pct = "0";
                                                $precio->save();

                                            }
                                            break;
                                        case '11':
//                                    return 'Bonos';
                                            if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                                $precio = new tbl_precios_titulos();
                                                $precio->prec_isin = $isin;
                                                $precio->prec_precio = $item->PX_LAST;
                                                $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                                $precio->prec_tipo = "01";
                                                $precio->prec_emp = "1";
                                                $precio->prec_cod_ejec = $ejecucion;
                                                $precio->prec_chg_pct = "0";
                                                $precio->save();

                                            } else {
                                                if (isset($item->PX_BID) && $item->PX_BID != "") {

                                                    $precio = new tbl_precios_titulos();
                                                    $precio->prec_isin = $isin;
                                                    $precio->prec_precio = $item->PX_BID;
                                                    $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                                    $precio->prec_tipo = "01";
                                                    $precio->prec_emp = "1";
                                                    $precio->prec_cod_ejec = $ejecucion;
                                                    $precio->prec_chg_pct = "0";
                                                    $precio->save();
                                                }
                                            }
                                            break;
                                        case 'OR':
                                        case 'MO':
                                        case 'T1':
                                        default:
//                                    return 'Indicadores';
                                            if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                                $precio = new tbl_precios_titulos();
                                                $precio->prec_isin = $isin;
                                                $precio->prec_precio = $item->PX_LAST;
                                                $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                                $precio->prec_tipo = "01";
                                                $precio->prec_emp = "1";
                                                $precio->prec_cod_ejec = $ejecucion;
                                                $precio->prec_chg_pct = (isset($item->CHG_PCT_1D) && $item->CHG_PCT_1D != "") ? $item->CHG_PCT_1D : "0";
                                                $precio->save();

                                            }
                                            break;
                                    }
                                }
                            }
                        }
                    }
                }


                /**
                 * ORO
                 */
                $valor_item = tbl_val_valores::where('val_scodigo', 'XAU')->first();
                $preciosArr[] = $valor_item;
                $xauusd = $this->getXAU("USD");
                $precio = new tbl_precios_titulos();
                $precio->prec_isin = 'XAUUSD';
                $precio->prec_precio = $xauusd;
                $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                $precio->prec_tipo = "01";
                $precio->prec_emp = "1";
                $precio->prec_cod_ejec = $ejecucion;
                $precio->prec_chg_pct = "0";
                $precio->save();


                $valor_item = tbl_val_valores::where('val_scodigo', 'XAUEUR')->first();
                $preciosArr[] = $valor_item;
                $xauusd = $this->getXAU("EUR");
                $precio = new tbl_precios_titulos();
                $precio->prec_isin = 'XAUEUR';
                $precio->prec_precio = $xauusd;
                $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                $precio->prec_tipo = "01";
                $precio->prec_emp = "1";
                $precio->prec_cod_ejec = $ejecucion;
                $precio->prec_chg_pct = "0";
                $precio->save();


            }

            $resp = [
                'ok' => true,
                'data' => $preciosArr
            ];


        } catch (\Exception $e) {
            $resp = [
                'error' => true,
                'msg' => $e->getMessage(),
                'line' => $e->getLine()
            ];
        }

        return $resp;
    }

    public function update_single($ISIN)
    {

        $resp = [];

        try {

            $codigos = "";
            $preciosArr = [];
            $codigosArr = [];
            $contadorc = 0;

            $valor = tbl_val_valores::where('val_isin', $ISIN)->first();

            if (!is_null($valor)) {

                $precios = BloombergApi::getISINArray($ISIN);

                if (is_null($precios)) {
                    throw new \Exception('DATA MULL EN ' . $ISIN, '0001');
                } else {

                    $preciosArr[] = $precios;
                    $ejecucion = $this->getEjecucion();
                    foreach ($precios as $isin => $item) {
                        if ($valor->val_isin == $isin) {

                            if (isset($item['SECURITY_NAME']))
                                $valor->val_security_name = $item['SECURITY_NAME'];
                            if (isset($item['DES_NOTES']))
                                $valor->val_des_notes = $item['DES_NOTES'];
                            if (isset($item['ID_ISIN']))
                                $valor->val_isin = $item['ID_ISIN'];
                            if (isset($item['ID_CUSIP_ID_NUM']))
                                $valor->val_cusip = $item['ID_CUSIP_ID_NUM'];
                            if (isset($item['ID_BB']))
                                $valor->val_id_bb = $item['ID_BB'];
                            if (isset($item['PX_LAST'])) {
                                $valor->val_ult_precio = $item['PX_LAST'];
                                $valor->val_ult_fecha = Carbon::now();
                            }

                            $valor->save();


                            switch ($valor->val_ctipo) {
                                case '01':

//                                    return 'Acciones';
                                    if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                        $precio = new tbl_precios_titulos();
                                        $precio->prec_isin = $isin;
                                        $precio->prec_precio = $item->PX_LAST;
                                        $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                        $precio->prec_tipo = "01";
                                        $precio->prec_emp = "1";
                                        $precio->prec_cod_ejec = $ejecucion;
                                        $precio->prec_chg_pct = "0";
                                        $precio->save();

                                    }
                                    break;
                                case '11':
//                                    return 'Bonos';
                                    if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                        $precio = new tbl_precios_titulos();
                                        $precio->prec_isin = $isin;
                                        $precio->prec_precio = $item->PX_LAST;
                                        $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                        $precio->prec_tipo = "01";
                                        $precio->prec_emp = "1";
                                        $precio->prec_cod_ejec = $ejecucion;
                                        $precio->prec_chg_pct = "0";
                                        $precio->save();

                                    } else {
                                        if (isset($item->PX_BID) && $item->PX_BID != "") {

                                            $precio = new tbl_precios_titulos();
                                            $precio->prec_isin = $isin;
                                            $precio->prec_precio = $item->PX_BID;
                                            $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                            $precio->prec_tipo = "01";
                                            $precio->prec_emp = "1";
                                            $precio->prec_cod_ejec = $ejecucion;
                                            $precio->prec_chg_pct = "0";
                                            $precio->save();
                                        }
                                    }
                                    break;
                                case 'OR':
                                case 'MO':
                                case 'T1':
                                default:
//                                    return 'Indicadores';
                                    if (isset($item->PX_LAST) && $item->PX_LAST != "") {

                                        $precio = new tbl_precios_titulos();
                                        $precio->prec_isin = $isin;
                                        $precio->prec_precio = $item->PX_LAST;
                                        $precio->prec_fecha = Carbon::now()->format('Y-m-d H:i:s');
                                        $precio->prec_tipo = "01";
                                        $precio->prec_emp = "1";
                                        $precio->prec_cod_ejec = $ejecucion;
                                        $precio->prec_chg_pct = (isset($item->CHG_PCT_1D) && $item->CHG_PCT_1D != "") ? $item->CHG_PCT_1D : "0";
                                        $precio->save();

                                    }
                                    break;
                            }
                        }
                    }
                }

            }

            $resp = [
                'ok' => true,
                'data' => $preciosArr
            ];


        } catch (\Exception $e) {
            $resp = [
                'error' => true,
                'msg' => $e->getMessage(),
                'line' => $e->getLine()
            ];
        }

        return $resp;
    }

    /**
     * @param string $currency
     * @return int|mixed
     * @throws \Exception
     */
    public function getXAU($currency = "USD")
    {

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_PORT => "8080",
            CURLOPT_URL => env('URL_ISIN') . "/v2/XAU/$currency",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
        ));
        $response = curl_exec($curl);

        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            throw new \Exception($err, '0001');
        } else {
            $precio = json_decode($response, true, 512, JSON_INVALID_UTF8_IGNORE);
            return isset($precio["/ticker/XAU$currency BGN Curncy"]['PX_LAST']) ? $precio["/ticker/XAU$currency BGN Curncy"]['PX_LAST'] : 0;
        }
        return 0;
    }


    /**
     * @return mixed
     */
    private function getEjecucion()
    {

        $precio = tbl_precios_ejec::create([
            'pre1_fecha' => Carbon::now()->format('Y-m-d H:i:s'),
            'pre1_company' => 1,
            'pre1_fecha2' => Carbon::now()->format('Y-m-d'),
        ]);

        return $precio->pre1_cod;

    }

    /**
     * @param $Cbo_TipoGenerico
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function getAjaxForm($Cbo_TipoGenerico)
    {
        switch ($Cbo_TipoGenerico) {
            case '1':
            case '2':
                return view('mods.val_tipos_valor.accion');
                berak;
            default:


                $eventosEmisor = tbl_adm_tipos_cartera::select(DB::raw('tpc_scodigo as value, tpc_sdescripcion as label'))->get();
                $pagoCapital = [];
                $pagoCapital["1"] = "Mensual";
                $pagoCapital["2"] = "Bimensual";
                $pagoCapital["3"] = "Trimestral";
                $pagoCapital["4"] = "Cuatrimestral";
                $pagoCapital["6"] = "Semestral";
                $pagoCapital["A"] = "Anual";
                $pagoCapital["V"] = "Al Vencimiento";
                $pagoCapital["X"] = "cada 91 días";
                $pagoCapital["Y"] = "cada 182 días";
                $pagoCapital["Z"] = "cada 364 días";


                $pagoInteres = [];
                $pagoInteres["1"] = "Mensual";
                $pagoInteres["2"] = "Bimensual";
                $pagoInteres["3"] = "Trimestral";
                $pagoInteres["4"] = "Cuatrimestral";
                $pagoInteres["6"] = "Semestral";
                $pagoInteres["A"] = "Anual";
                $pagoInteres["V"] = "Vencimiento";
                $pagoInteres["0"] = "Cero Cupón";
                $pagoInteres["X"] = "91 días";
                $pagoInteres["Y"] = "182 días";
                $pagoInteres["Z"] = "364 días";

                $tasaInteres = [];
//$tasaInteres["1"] = "Cero Cup�n";
                $tasaInteres["2"] = "Fija";
                $tasaInteres["3"] = "Variable";

                $baseCalculo = [];
                $baseCalculo["1"] = "Actual/365";
                $baseCalculo["2"] = "Actual/360";
                $baseCalculo["3"] = "30/360 nasd";
                $baseCalculo["4"] = "30/365 nasd";
                $baseCalculo["5"] = "30/360 euro";
                $baseCalculo["6"] = "30/365 euro";
                $baseCalculo["7"] = "Tesoro USA";
                $baseCalculo["8"] = "ISMA-30/360";
                $baseCalculo["9"] = "Act/Act";

                $Cbo_Metodo_Red = [];
                $Cbo_Metodo_Red["0"] = "Sorteos";
                $Cbo_Metodo_Red["1"] = "Rescates";

                $Cbo_Primer_Cupon = [];
                $Cbo_Primer_Cupon["0"] = "Devenga desde Emisión";
                $Cbo_Primer_Cupon["1"] = "Devenga desde colocación";


                return view('mods.val_tipos_valor.bono')->with([
                    'pagoCapital' => $pagoCapital,
                    'pagoInteres' => $pagoInteres,
                    'tasaInteres' => $tasaInteres,
                    'baseCalculo' => $baseCalculo,
                    'Cbo_Metodo_Red' => $Cbo_Metodo_Red,
                    'Cbo_Primer_Cupon' => $Cbo_Primer_Cupon,
                ]);
                break;
        }
    }

    /**
     * @param $Cbo_TipoGenerico
     * @return mixed
     */
    public function getAjaxTipos($Cbo_TipoGenerico)
    {
        $tiposValores = Val_tipos_valor::where('tva_ctipo', $Cbo_TipoGenerico)->orderBy('tva_scodigo', 'asc')->get();
        return $tiposValores;
    }

    private function PL_Generar_Atributos($Cbo_TipoGenerico, $Txt_CodTitulo)
    {

        $atributos = cla_atributo::where('cat_ctipo', 4)->where('cat_cobligatorio', true)->get();
        if (!is_null($atributos)) {
            foreach ($atributos as $atributo) {
                if ($atributo->cat_svaldef == '<N/A>') {
                    $VLDef = cla_valor::select(DB::raw("MAX(cav_scodigo)"))->where('cav_satributo', $atributo->cat_scodigo)->first();
                } else {
                    $VLDef = $atributo->cat_svaldef;
                }

                switch ($atributo->cat_scodigo) {

                    case "CCNV01":
                        if (($Cbo_TipoGenerico == "01") || ($Cbo_TipoGenerico == "02")) {
                            $VLDef = "10";
                        }
                        break;


                    case "CCNV09":
                        if (($Cbo_TipoGenerico == "01") || ($Cbo_TipoGenerico == "02")) {
                            $VLDef = "02";
                        }
                        break;

                    case "CCNV10":
                        if (($Cbo_TipoGenerico == "01") || ($Cbo_TipoGenerico == "02")) {
                            $VLDef = "33";
                        }
                        break;

                    case "MARGEN":
                        if (($Cbo_TipoGenerico == "01") || ($Cbo_TipoGenerico == "02")) {
                            $VLDef = "499";
                        }
                        break;

                    case "CODIGO":
                        if (($Cbo_TipoGenerico == "01") || ($Cbo_TipoGenerico == "02")) {
                            $VLDef = "ISIN";
                        }
                        break;
                }

                tbl_val_atributos::create([
                    'clv_svalor' => $Txt_CodTitulo,
                    'clv_satributo' => $atributo->cat_sdescripcion,
                    'clv_sval_atrib' => $VLDef
                ]);

            }
        }

        return true;
    }

    private function PLVerif_Existe_Custodia($Cbo_TipoValor)
    {

    }


    public function PLGeneraAmortizacion(Request $request)
    {

        $respuesta = [];
        try {

            $titulo = tbl_val_valores::where('val_scodigo', $request->codigo)->first();
//            return $titulo;
//PASO 1
            $sql = "DELETE FROM val_eventos WHERE eve_svalor='$request->codigo';";
            DB::connection('Quadrahosting_sqlserver')->select(DB::raw($sql));
//PASO 2
            $VLFechaIni = $titulo->vrf_fcupon1;
            $VLFch_Venc = $titulo->vrf_fvencimiento;

            if (!empty($VLFch_Venc)) {
                $VLAno_Venc = $VLFch_Venc->format('Y') + 1;
            }

            switch ($titulo->vrf_cfrecuencia) {
                case "1":
                    $VLFrec = "1";
                    $VLPer = "M";
                    $VL_DVal_Rec = "30";
                    break;
                case "2":
                    $VLFrec = "2";
                    $VLPer = "M";
                    $VL_DVal_Rec = "60";
                    break;
                case "3":
                    $VLFrec = "3";
                    $VLPer = "M";
                    $VL_DVal_Rec = "90";
                    break;

                case "4":
                    $VLFrec = "4";
                    $VLPer = "M";
                    $VL_DVal_Rec = "120";
                    break;

                case "6":
                    $VLFrec = "6";
                    $VLPer = "M";
                    $VL_DVal_Rec = "180";
                    break;

                case "A":
                    $VLFrec = "12";
                    $VLPer = "M";
                    $VL_DVal_Rec = "360";
                    break;

                case "V":
                case "0":
                    $VLFrec = "";
                    $VLPer = "";
                    $VL_DVal_Rec = 0;
                    break;

                case "X":
                    $VLFrec = "91";
                    $VLPer = "D";
                    $VL_DVal_Rec = "91";
                    break;

                case "Y":
                    $VLFrec = "182";
                    $VLPer = "D";
                    $VL_DVal_Rec = "182";
                    break;

                case "Z":
                    $VLFrec = "364";
                    $VLPer = "D";
                    $VL_DVal_Rec = "364";
                    break;

            }

            $VLTasa = $titulo->vrf_dtasa;
            $VLFechaPro = "";


            for ($xx1 = 0; $xx1 <= 70; $xx1++) {

                if (empty($VLFechaPro)) {
                    $VLFechaPro = $VLFechaIni;
                    $VLFechaPago = $VLFechaPro;
                } else {
                    if ($VLFechaPro->format('Y') == $VLAno_Venc) {
                        $xx1 = 71;
                        continue;
                    }
                    $VLFechaPro = $VLFechaPro;
                    $VLFechaPago = $VLFechaPro;
                }

                if (empty($VLFechaPago)) {
                    $VLFechaPago = $VLFechaPro;
                }


                $respuesta['evento'][] = tbl_val_eventos::create([
                    'eve_svalor' => $titulo->val_scodigo,
                    'eve_atipo' => 5,
                    'eve_fcalculo' => $VLFechaPro,
                    'eve_fpago' => $VLFechaPago,
                    'eve_aestado' => 0,
                    'eve_dval_rec' => $VL_DVal_Rec,
                    'eve_dval_ten' => 0,
                    'eve_dprecio_compra' => $VL_DVal_Rec,
                    'eve_dtasa_interes' => $VLTasa,
                    'eve_dporcent_rescate' => 0,
                    'eve_dprecio' => 100
                ]);

                $VLFechaPro->add(new \DateInterval("P" . $VLFrec . $VLPer));

                if ($VLFechaPro->gt($VLFch_Venc)) {
                    $xx1 = 71;
                    continue;
                }

            }

            $respuesta['ok'] = true;

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['msg'] = $e->getMessage();
            $respuesta['ln'] = $e->getLine();
        }

        return $respuesta;
    }

    public function getInfo($isin)
    {
        return BloombergApi::getISIN($isin);
    }

    public function getInfoView()
    {
        return view('mods.val_tipos_valor.formIsin');
    }

}


