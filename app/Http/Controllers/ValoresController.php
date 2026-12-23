<?php

namespace App\Http\Controllers;

use App\Models\adm_carteras;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\tbl_cus_cuentas;
use App\Models\tbl_itt_personas;
use App\Models\tbl_trn_tipos_transac;
use App\Models\tbl_val_eventos;
use App\Models\tbl_val_operacion;
use App\Models\tbl_val_transaccion;
use App\Models\tbl_val_valores;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class ValoresController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Compra y Venta de titulos';
        $this->description = 'Mantenimiento de Operaciones';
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

        return view('mods.valoresoperaciones.index', compact('title', 'description', 'privileges'));
    }


    public function create(Request $request)
    {

        $title = "Agregar una operacion";
        $route = route('valoresoperaciones.store');
        $oper = "add";


        if ($request->t == 'c') {
            return view('mods.valoresoperaciones.form'
                , compact('title', 'route', 'oper')
            );
        }
        if ($request->t == 'v') {
            return view('mods.valoresoperaciones.form'
                , compact('title', 'route', 'oper')
            );
        }

        $oper = "no";
        return view('mods.valoresoperaciones.form'
            , compact('title', 'route', 'oper')
        );
    }

    /**
     * @param Request $request
     */
    public function store(Request $request)
    {


        $operacion = new tbl_val_operacion();

        $VLCust1 = 0;

        $operacion->opv_imercado = "1000";
        $operacion->opv_svalor = $request->Txt_CodTitulo;
        $operacion->opv_stp_tran = $request->Cbo_Operacion;
        $operacion->opv_sestado = "1000";
        $operacion->opv_snumopm = Carbon::now()->format('ymdhis');
        $operacion->opv_foperacion = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Oper)->format('Y-m-d');
        $operacion->opv_fvalor = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $operacion->opv_freg_emisor = Carbon::now()->format('Y-m-d H:i:s');
        $operacion->opv_ireg_emisor = "1";
        $operacion->opv_monto_mercado = $this->get_numero($request->lbl_utilidad);
        $operacion->opv_icomprador = $request->Txt_CodComprador;
        $operacion->opv_ivendedor = $request->Txt_CodVendedor;
        $operacion->opv_dcantidad = $this->get_numero($request->Txt_Cantidad);
        $operacion->opv_dprecio = $this->get_numero($request->Txt_PrecioC);
        $operacion->opv_mint_vencidos = $this->get_numero($request->Txt_Intereses);
        $operacion->opv_mbruto = $this->get_numero($request->lbl_mto_bruto);
        $operacion->opv_dmonto1 = $this->get_numero($request->lbl_mto_cobrar);
        $operacion->opv_dmonto2 = $this->get_numero($request->Txt_Comision);
        $operacion->opv_dmonto3 = $this->get_numero($request->Txt_PrecioV);
        $operacion->opv_dmonto4 = "0";
        $operacion->opv_dmonto5 = "0";
//        $operacion->opv_fecha5 = ""; //Emision del titulo
        $operacion->opv_iasiento = "0";
        $operacion->opv_fliq = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $operacion->opv_cvcartera = "P";
        $operacion->opv_cccartera = "P";
        $operacion->opv_icust_compra = $request->Txt_CodCustodio;
        $operacion->opv_icust_venta = $request->Txt_CodCustodio;
        $operacion->opv_ctp_gen = "5";
        $operacion->opv_dmonto6 = $this->get_numero($request->lbl_mto_pagar);
        $operacion->opv_suid = Auth::user()->id;
        $operacion->save();

        /**
         * TRANSACCION DE COMPRA
         */
        $cartera = $this->FMBus_TipoCart2($request->Txt_CodComprador);

        $compra = new tbl_val_transaccion();
        $compra->trv_inumopv = $operacion->opv_inumop;
        $compra->trv_svalor = $request->Txt_CodTitulo;
        $compra->trv_icustodio = $request->Txt_CodCustodio;
        $compra->trv_fcie_val = Carbon::now()->endOfMonth()->format('Y-m-d');
        $compra->trv_imov_tes = 0;
        $compra->trv_iorden = 0;
        $compra->trv_ideudor = $cartera[0]->car_icliente;
        $compra->trv_iacreedor = $cartera[0]->car_icliente;
        $compra->trv_sdivisa = $request->Cbo_Divisas;
        $compra->trv_monto_neto = $this->get_numero($request->hdd_mto_cobrar);
        $compra->trv_icuenta = null;
        $compra->trv_icartera = $request->Txt_CodComprador;
        $compra->trv_stipogen = "C";
        $compra->trv_foperacion = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Oper)->format('Y-m-d');
        $compra->trv_fvalor = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $compra->trv_femisor = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $compra->trv_dcantidad = $this->get_numero($request->Txt_Cantidad);
        $compra->trv_dprecio = $this->get_numero($request->Txt_PrecioC);
        $compra->trv_monto_bruto = $this->get_numero($request->hdd_mto_bruto);
        $compra->trv_mint_vencido = $this->get_numero($request->Txt_Intereses);
        $compra->trv_dmonto1 = 0;
        $compra->trv_dmonto2 = 0;
        $compra->trv_dmonto3 = 0;
        $compra->trv_dmonto4 = 0;
        $compra->trv_dmonto5 = 0;
        $compra->trv_cestado = 0;
        $compra->save();


        $v20 = 0;
        if (!empty($request->hdd_mto_utilidad)) {
            $v20 = $request->hdd_mto_bruto - $request->Txt_Comision;
        } else {
            $v20 = $request->hdd_mto_bruto;
        }

        $cartera = $this->FMBus_TipoCart2($request->Txt_CodVendedor);

        $venta = new tbl_val_transaccion();
        $venta->trv_icartera = $request->Txt_CodVendedor;
        $venta->trv_monto_neto = $this->get_numero($request->hdd_mto_pagar);
        $venta->trv_monto_bruto = $v20;
        $venta->trv_mint_vencido = $this->get_numero($request->Txt_Intereses);
        $venta->trv_inumopv = $operacion->opv_inumop;
        $venta->trv_svalor = $request->Txt_CodTitulo;
        $venta->trv_icustodio = $request->Txt_CodCustodio;
        $venta->trv_fcie_val = Carbon::now()->endOfMonth()->format('Y-m-d');
        $venta->trv_imov_tes = 0;
        $venta->trv_iorden = 0;
        $venta->trv_ideudor = $cartera[0]->car_icliente;
        $venta->trv_iacreedor = $cartera[0]->car_icliente;
        $venta->trv_sdivisa = $request->Cbo_Divisas;
        $venta->trv_icuenta = null;
        $venta->trv_stipogen = "V";
        $venta->trv_foperacion = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Oper)->format('Y-m-d');
        $venta->trv_fvalor = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $venta->trv_femisor = Carbon::createFromFormat("d-m-Y", $request->Txt_Fch_Valor)->format('Y-m-d');
        $venta->trv_cestado = 0;
        $venta->trv_dcantidad = $this->get_numero($request->Txt_Cantidad);
        $venta->trv_dprecio = $this->get_numero($request->Txt_PrecioC);
        $venta->trv_dmonto1 = 0;
        $venta->trv_dmonto2 = 0;
        $venta->trv_dmonto3 = 0;
        $venta->trv_dmonto4 = 0;
        $venta->trv_dmonto5 = 0;
        $venta->save();


    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = tbl_val_operacion::find($id);
        if ($item !== null) {

            $item->delete();
            $transacciones = tbl_val_transaccion::where('trv_inumopv', $id)->get();
            foreach ($transacciones as $transaccion) {
                $transaccion->delete();
            }

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }

    /**
     * adm_tipos_cuenta_divisa
     *
     * @param $VT_Div
     * @param $VT_TipoCart
     * @return array
     */
    function FMBus_AdmTipCtaDiv($VT_Div, $VT_TipoCart)
    {
        try {
            $sql = " SELECT tcd_stp_cuenta, tcd_ioperadora, tcd_ccta_auto, tcd_ccosto FROM adm_tipos_cuenta_divisa WHERE tcd_sdivisa = '$VT_Div'  ";
            if ($VT_TipoCart) {
                $sql .= " AND tcd_stp_cartera = '$VT_TipoCart' ";
            }
            return DB::select(DB::raw($sql));
        } catch (\Exception $e) {
        }
    }

    /**
     *
     * @param $car_inumero
     * @return array
     */
    function FMBus_TipoCart2($car_inumero)
    {
        try {
            $sql = "SELECT
        adm_carteras.car_inumero,
        adm_carteras.car_stp_cartera,
        adm_carteras.car_icliente,
        adm_carteras.car_sdiv_base,
        adm_carteras.car_igerente,
        adm_carteras.car_dmargen_per,
        adm_tipos_cartera.tpc_iadminist,
        adm_carteras.car_fapertura,
        adm_carteras.car_cestado,
        tpc_cmargen,
        tpc_fcierre,
        tpc_cmodelo
    FROM
        adm_carteras
            LEFT JOIN
        adm_tipos_cartera ON adm_tipos_cartera.tpc_scodigo = adm_carteras.car_stp_cartera
    WHERE
        adm_carteras.car_inumero = $car_inumero; ";
            $data = DB::connection('Quadrahosting_sqlserver')->select(DB::raw($sql));
            return $data;
        } catch (\Exception $e) {
        }
        return null;
    }

    public function get_valores(Request $request)
    {

        $resultado = [];
        $resultado['items'] = [];

        try {
            $model = tbl_val_valores::select(DB::raw("
            val_scodigo as id,
            val_isin,
            val_sdescripcion as text,
            val_sdescripcion,
            val_stipo_val
            "));
            $search = $request->search;
            $model->where('val_ctipo', '=', $request->tipo);
            $model->where(function ($query) use ($search) {
                $query->where('val_scodigo', 'like', '%' . $search . '%');
                $query->OrWhere('val_isin', 'like', '%' . $search . '%');
                $query->OrWhere('val_sdescripcion', 'like', '%' . $search . '%');
                $query->OrWhere('val_stipo_val', 'like', '%' . $search . '%');
            });
            $data = $model->take(10)->get();
            $resultado['total_count'] = count($data);
            $resultado['items'] = $data;

        } catch (\Exception $e) {
        }

        $resultado['total_count'] = count($resultado['items']);
        return response()->json($resultado);
    }

    public function get_clientes(Request $request)
    {

        $resultado['total_count'] = 0;
        $resultado['items'] = [];
        try {

            if (strlen($request->search) >= 1) {

                $model = adm_carteras::select(DB::raw("
                car_inumero as id,
                adm_carteras.*,
                per.per_sncorto as text,
                per.*"));

                $model->Join("per_personas as per", "per.per_icodigo", "=", "adm_carteras.car_icliente");
                $model->OrWhere('car_inumero', 'like', '%' . $request->search . '%');
                $model->OrWhere('car_cb_cuenta', 'like', '%' . $request->search . '%');
                $model->OrWhere('car_cb_cliente', 'like', '%' . $request->search . '%');
                $model->OrWhere('per.per_sid_pais', 'like', '%' . $request->search . '%');
                $model->OrWhere('per.per_sncorto', 'like', '%' . $request->search . '%');
                $data = $model->take(10)->get();

                $resultado['total_count'] = count($data);
                $resultado['items'] = $data;
            }

        } catch (\Exception $e) {
        }

        return $resultado;


    }

    public function get_custodios(Request $request)
    {


        /**
         * select @tpport=car_stp_cartera, @titular=car_icliente from adm_carteras where car_inumero=@port
         * select @tpvalor=val_stipo_val from val_valores where val_scodigo=@valor
         */

        $resultado['total_count'] = 0;
        $resultado['items'] = [];
        try {

            if (strlen($request->search) >= 1) {

                $model = tbl_cus_cuentas::select(DB::raw("
                cus_cuentas.cus_icuenta as id,
                cus_cuentas.*,
                per.per_sncorto as text,
                per.*
                "));
                $model->Join("per_personas as per", "per.per_icodigo", "=", "cus_cuentas.cus_icustodio");

                $model->OrWhere('cus_stp_cuenta', 'like', '%' . $request->search . '%');
                $model->OrWhere('cus_snumero', 'like', '%' . $request->search . '%');
                $model->OrWhere('per.per_sid_pais', 'like', '%' . $request->search . '%');
                $model->OrWhere('per.per_sncorto', 'like', '%' . $request->search . '%');
                $data = $model->get();

                $resultado['total_count'] = count($data);
                $resultado['items'] = $data;
            } else {

                $model = tbl_cus_cuentas::select(DB::raw("
                cus_cuentas.cus_icuenta as id,
                cus_cuentas.*,
                per.*
                "));
                $model->Join("per_personas as per", "per.per_icodigo", "=", "cus_cuentas.cus_icustodio");
                $data = $model->take(15)->get();

                $resultado['total_count'] = count($data);
                $resultado['items'] = $data;
            }

        } catch (\Exception $e) {
        }

        return $resultado;


    }


    /**
     * Retorna el valor numerico para auqlos numeros que viene
     * en formato de texto con puntos y comas
     * si el valor enviado esta nulo, retorna nulo
     *
     * @param $valor
     * @param int $decimales
     * @return float|int|null
     */
    public function get_numero($valor, $decimales = 2)
    {
        try {
            if (!is_null($valor) && !empty($valor)) {
                $dec = intval(sprintf("1%0" . $decimales . "s", 0));
                $valor = intval(preg_replace("/[^0-9]/", "", $valor));
                if ($valor > 0) {
                    $valor = $valor / $dec;
                }

            }
        } catch (\Exception $e) {
            echo $e->getMessage() . " value: " . $valor . " line: " . $e->getLine();
            die();
        }
        return $valor;
    }

    /**
     * @param Request $request
     * @return array
     */
    public function calculoIntereses_acciones(Request $request)
    {

        $response = [];

        try {

            $VT_Cantid = $this->get_numero($request->qC, 2);
            $VT_Prec_C = $this->get_numero($request->qPC, 8);
            $VT_Comisi = $this->get_numero($request->qCo, 2);
            $VT_Operac = $request->qCOper;

            $FlagGo = ($VT_Cantid > 0);
            $FlagGo = ($VT_Prec_C > 0);
            $VecPrecio = [];
            $VecPrecio['1'] = 0;
            $VecPrecio['2'] = 0;

            $VecPrecio['1'] = $VT_Cantid * $VT_Prec_C;

            if ($VT_Operac != "") {
                switch ($VT_Operac) {
                    case "CCR$":
                    case "CRV$":
                    case "CVA$":
                    case "INRC":
                    case "MRV$":
                    case "TAA$":
                    case "TCC$":
                    case "TRV$":
                    case "CCRE":
                    case "CRVE":
                    case "CVAE":
                    case "TAAE":
                    case "TCCE":
                    case "TRVE":
                        $VecPrecio['2'] = $VecPrecio['1'] + $VT_Comisi;
                        break;
                    case "INRV":
                    case "VCRV":
                    case "VRC$":
                    case "VRV$":
                    case "VRCE":
                    case "VRVE":
                        $VecPrecio['2'] = $VecPrecio['1'] - $VT_Comisi;
                        break;
                }
            }


            $response = [
                'ok' => true,
                'mto_bruto' => round($VecPrecio['1'], 2) * 100,
                'mto_pagar' => round($VecPrecio['2'], 2) * 100,
            ];


        } catch (\Exception $e) {
            $response = [
                'ok' => false,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
            ];
        }

        return $response;
    }

    /**
     * @param Request $request
     * @return array
     */
    public function calculoIntereses_old(Request $request)
    {

        $response = [];

        try {

            $VT_Cantid = $this->get_numero($request->qC);
            $VT_FechaV = Carbon::createFromFormat("d-m-Y", $request->qF);
            $VT_CodTit = $request->qCT;
            $VT_Prec_C = $this->get_numero($request->qPC);
            $VT_Prec_V = $this->get_numero($request->qPV);
            $VT_Comisi = $this->get_numero($request->qCo);

            $VLFactor = 0;
            $VLDefault = 0;
            $VLInteres = 0;
            $VLFchPUC = "";
            $VLDiasInt = "";

            $VecTit = [];
            $FlagGo = true;
            $tt1 = 0;
            $VLBaseCalculo = 0;


            $titulo_eventos = tbl_val_eventos::where('eve_svalor', $VT_CodTit)->get();
            if ($titulo_eventos != null && count($titulo_eventos) > 0) {

                foreach ($titulo_eventos as $titulo_evento) {

                    $VecTit[] = [
                        "fecha" => $titulo_evento->eve_fpago,
                        "tasa" => $titulo_evento->eve_dtasa_interes
                    ];
                    $tt1++;
                }

            } else {

                $titulo = tbl_val_valores::where('val_scodigo', $VT_CodTit)->first();

                if ($titulo != null) {

                    if ($titulo->val_ctipo == "11") {

                        $VecTit[] = [
                            "fecha" => $titulo->vrf_femision,
                            "tasa" => $titulo->vrf_dtasa
                        ];

                        $VLFchPUC = ($titulo->vrf_femision != null) ? Carbon::createFromFormat('Y-m-d H:i:s', $titulo->vrf_femision) : "";
                        $VLTasai = $titulo->vrf_dtasa;
                        $VLFactor = $titulo->val_factor;
                        $VLDefault = $titulo->val_default;

                    } else {

                        $VecTit[] = [
                            "fecha" => "",
                            "tasa" => 0
                        ];
                        $VLFchPUC = "";
                        $VLTasai = 0;
                    }
                    $tt1++;
                } else {
                    $FlagGo = false;
                }
            }


            if ($FlagGo) {

                if (count($VecTit) > 0) {
                    $aa1 = 0;
                    foreach ($VecTit as $item) {
                        $aa1++;
                        $fecha = Carbon::createFromFormat("Y-m-d H:i:s", $item['fecha']);
                        if ($fecha > $VT_FechaV) {
                            if ($aa1 > 0) {
                                $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $VecTit[$aa1 - 1]['fecha']);
                                $VLTasai = $VecTit[$aa1 - 1]['tasa'];
                            } else {
                                $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $VecTit[$aa1]['fecha']);
                                $VLTasai = $VecTit[$aa1]['tasa'];
                            }
                        }

                    }

                }

                $ObjVal = tbl_val_valores::where('val_scodigo', $VT_CodTit)->first();
                if (!is_null($ObjVal)) {
                    $VL_Val_CTipo = $ObjVal->val_ctipo;
                    if (is_null($ObjVal->vrf_cfrecuencia)) {
                        $VLFrecuencia = "";
                    } else {
                        $VLFrecuencia = $ObjVal->vrf_cfrecuencia;
                    }

                    $VLBaseCalculo = $ObjVal->vrf_cbasecalculo;
                    $VLTasai = $ObjVal->vrf_dtasa;
                    $VLFactor = $ObjVal->val_factor;

                }

                if ($VLBaseCalculo != "") {
                    switch ($VLBaseCalculo) {
                        case "1":
                        case "4":
                        case "6":
                        case "7":
                            $VLDiasBaseCalc = 365;
                            break;
                        case "2":
                        case "3":
                        case "5":
                        case "8":
                            $VLDiasBaseCalc = 360;
                            break;
                        case "9":
                            $VLDiasBaseCalc = 368;
                            break;
                    }
                } else {
                    $VLDiasBaseCalc = 360;
                }

                if ($VL_Val_CTipo == "11") {
                    $VLDiasMT = 0;
                    $VLUltimoDiaMes = 0;
                    $VLCantMeses = $VLFchPUC->diffInMonths($VT_FechaV);

                    for ($bb1 = 1; $bb1 <= $VLCantMeses; $bb1++) {
                        $VLUltimoDiaMes = Carbon::createFromFormat("m-Y", $bb1 . "-" . $VT_FechaV->format('Y'))->endOfMonth()->format('d');
                        if ($VLUltimoDiaMes == 31) {
                            $VLDiasMT = $VLDiasMT + 1;
                        }
                    }

                    $VLDiasInt = $VLFchPUC->diffInMonths($VT_FechaV) - $VLDiasMT;

                    $VLFch1 = $VT_FechaV;
                    $VLFch2 = $VLFchPUC;

                    if ($VLBaseCalculo == "3" || $VLBaseCalculo == "8") {

                        if ($VLFch1->format("d") == 31) {
                            $VLFch1 = Carbon::createFromFormat("Y-m-d", $VLFch1->format("Y-m") . '30');
                        }

                        if ($VLFch2->format("d") == 31) {
                            $VLFch2 = Carbon::createFromFormat("Y-m-d", $VLFch2->format("Y-m") . '30');
                        }

                    }

                    switch ($VLFrecuencia) {
                        case 'A':
                        case '3':
                            $VLDiasInt = $VLFchPUC->diffInDays($VT_FechaV) - $VLDiasMT;
                            break;
                        case '6':
                            if ($VLDiasBaseCalc == 365 || $VLDiasBaseCalc == 368) {
                                $VLDiasInt = $VLFchPUC->diffInDays($VT_FechaV) - $VLDiasMT;
                            } else {
                                $VLDiasInt = $VLFch1->format('d') - $VLFch2->format('d') + 30 * ($VLFch1->format('m') - $VLFch2->format('m')) + $VLDiasBaseCalc * ($VLFch1->format('Y') - $VLFch2->format('Y'));
                            }
                            break;
                        default:
                            $VLDiasInt = $VLFch1->format('d') - $VLFch2->format('d') + 30 * ($VLFch1->format('m') - $VLFch2->format('m')) + $VLDiasBaseCalc * ($VLFch1->format('Y') - $VLFch2->format('Y'));
                            break;
                    }

                    if ($VT_Cantid > 0) {
                        $VLInteres = ($VT_Cantid * ($VLTasai / 100) * $VLDiasInt) / $VLDiasBaseCalc;
                    } else {
                        $VLInteres = 0;
                    }
                } // END $VL_Val_CTipo == "11"


                if ($VLDefault == 1)
                    $VLInteres = 0;

                if ($VT_Prec_C == "")
                    $VT_Prec_C = 0;

                if ($VT_Prec_V == "")
                    $VT_Prec_V = 0;

                if ($VT_Comisi == "")
                    $VT_Comisi = 0;

                $VecPrecio['0'] = $VT_Prec_C - $VT_Prec_V;

                if ($VL_Val_CTipo == "11") {

                    if ($VLFactor > 0) {
                        $VecPrecio['1'] = ($VT_Cantid * ($VT_Prec_C / 100)) * $VLFactor;
                    } else {
                        $VecPrecio['1'] = ($VT_Cantid * ($VT_Prec_C / 100));
                    }

                    $VecPrecio['3'] = ($VecPrecio['0'] / 100) * $VT_Cantid;

                } else {
                    $VecPrecio['1'] = ($VT_Cantid * $VT_Prec_C);
                    $VecPrecio['3'] = 0;
                } // END $VL_Val_CTipo == "11"

                $VecPrecio['4'] = $VecPrecio['1'] + $VLInteres + $VT_Comisi;

                $VecPrecio['5'] = $VecPrecio['4'] - $VecPrecio['3'];

                $response = [
                    'ok' => true,
                    'intereses' => $VLInteres,
                    'mto_cobrar' => round($VecPrecio['4'], 2),
                    'mto_pagar' => round($VecPrecio['5'], 2),
                    'mto_utilidad' => round($VecPrecio['3'], 2),
                    'mto_bruto' => round($VecPrecio['1'], 2),
                    'ultimo_pago_cupon' => $VLFchPUC->format('d-m-Y'),
                    'cantidad_dias' => $VLDiasInt,
                    'tasa_int' => $VLTasai,
                ];

            } else {
                $response = [
                    'ok' => false
                ];
            }

        } catch (\Exception $e) {
            $response = [
                'ok' => false,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
            ];
        }

        return $response;
    }

    public function get_records()
    {
        try {

            $model = tbl_val_operacion::select(DB::raw("
val_operacion.opv_inumop,
val_operacion.opv_fvalor,
val_operacion.opv_ivendedor,
val_operacion.opv_icomprador,
val_operacion.opv_svalor,
val_operacion.opv_svalor,
val_operacion.opv_dcantidad,
val_operacion.opv_dprecio,
val_operacion.opv_snumopm,
cartera_comprador.car_icliente as car_icliente_comprador ,
comprador.per_sncorto as per_sncorto_comprador,
cartera_vendedor.car_icliente as car_icliente_vendedor ,
vendedor.per_sncorto as per_sncorto_vendedor,
custodio.per_sncorto as per_custodio,
valor.val_sdescripcion,
valor.val_stipo_val

            "));
//(SELECT per_sncorto FROM per_personas WHERE per_personas.per_icodigo = (SELECT car_icliente FROM adm_carteras WHERE adm_carteras. ) )
            $model->join("val_valores as valor", "val_operacion.opv_svalor", "=", "valor.val_scodigo");

            $model->join("adm_carteras as cartera_comprador", "val_operacion.opv_icomprador", "=", "cartera_comprador.car_inumero");
            $model->join("per_personas as comprador", "comprador.per_icodigo", "=", "cartera_comprador.car_icliente");

            $model->join("adm_carteras as cartera_vendedor", "val_operacion.opv_ivendedor", "=", "cartera_vendedor.car_inumero");
            $model->join("per_personas as vendedor", "vendedor.per_icodigo", "=", "cartera_vendedor.car_icliente");

            $model->join("cus_cuentas as custodio_cuenta", "custodio_cuenta.cus_icuenta", "=", "val_operacion.opv_icust_compra");
            $model->join("per_personas as custodio", "custodio.per_icodigo", "=", "custodio_cuenta.cus_icustodio");

            return Datatables::of($model)->make($model);

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    public function form_operaciones(Request $request)
    {

        $carteras = adm_carteras::select(DB::raw("car_inumero as id,adm_carteras.*,per.per_sncorto as text,per.*"))->Join("per_personas as per", "per.per_icodigo", "=", "adm_carteras.car_icliente")->get();
        $valores = tbl_val_valores::where('val_ctipo', '=', $request->tipo)->get();
        $bancos = tbl_cus_cuentas::select(DB::raw("cus_cuentas.cus_icuenta as id,cus_cuentas.*,per.*"))
            ->Join("per_personas as per", "per.per_icodigo", "=", "cus_cuentas.cus_icustodio")
            ->get();

        return view('mods.valoresoperaciones.frmOperaciones', compact('bancos', 'valores', 'carteras'));
    }

    public function form_acciones(Request $request)
    {

        $carteras = adm_carteras::select(DB::raw("car_inumero as id,adm_carteras.*,per.per_sncorto as text,per.*"))->Join("per_personas as per", "per.per_icodigo", "=", "adm_carteras.car_icliente")->get();

        $valores = tbl_val_valores::where('val_ctipo', '=', $request->tipo)->get();

        $bancos = tbl_cus_cuentas::select(DB::raw("cus_cuentas.cus_icuenta as id,cus_cuentas.*,per.*"))
            ->Join("per_personas as per", "per.per_icodigo", "=", "cus_cuentas.cus_icustodio")
            ->get();

        return view('mods.valoresoperaciones.frmAcciones', compact('bancos', 'valores', 'carteras'));
    }

    public function get_tipo_transaccion(Request $request)
    {

        $model = tbl_trn_tipos_transac::select(DB::raw('ttr_scodigo, ttr_sdescripcion, ttr_stp_valor, ttr_sdivisa, ttr_cgrupogen, ttr_ctipogen'));

        $model->where(function ($query) use ($request) {
            $query->where('ttr_cgrupogen', '=', '1');
            $query->where('ttr_sdivisa', '=', $request->moneda);
            $query->where('ttr_stp_valor', '=', $request->tipo);
        });

        $model->where(function ($query) use ($model) {
            $query->where('ttr_ctipogen', '>=', '3');
            $query->where('ttr_ctipogen', '<=', '5');
            $query->orWhere('ttr_ctipogen', '=', 'G');
        });

        $model->orderBy('ttr_sdescripcion', 'ASC');
        $model = $model->get();
        return $model;
    }

    /**
     *
     *   <select name="Cbo_BaseCalculo">
     *   <option value="1">Actual/365</option>
     *   <option value="2">Actual/360</option>
     *   <option value="3">30/360 nasd</option>
     *   <option value="4">30/365 nasd</option>
     *   <option value="5">30/360 euro</option>
     *   <option value="6">30/365 euro</option>
     *   <option value="7">Tesoro USA</option>
     *   <option value="8">ISMA-30/360</option>
     *   <option value="9">Act/Act</option>
     *   /select>
     *
     * @param Carbon $desde
     * @param Carbon $hasta
     * @param $tipoCalculo
     * @return float|int
     */
    public function get_base(Carbon $hasta, Carbon $desde, $tipoCalculo)
    {

        $resp = [
            'desde' => 0,
            'hasta' => 0,
            'meses' => 0,
            'diasIni' => 0,
            'result' => 0,
            'base' => 0,
            'dias' => 0,
        ];


        try {
            $dias = $hasta->diffInDays($desde);
            $periodo = CarbonPeriod::create($desde, $hasta);
            $mesesarr = [];
            foreach ($periodo as $item) {
                $mesesarr[$item->format('Ym')] = $item->format('Ym');
            }
            $meses = count($mesesarr);
            $resultado = 0;
            $tipoCalculoTXT = "";
            switch ($tipoCalculo) {
                case '1':
                    $tipoCalculoTXT = "ACT/365";
                    break;
                case '2':
                    $tipoCalculoTXT = "ACT/360";
                    break;
                case '3':
                    $tipoCalculoTXT = "30/360";
                    break;
                case '4':
                    $tipoCalculoTXT = "30/365";
                    break;
                case '5':
                    $tipoCalculoTXT = "30/360";
                    break;
                case '6':
                    $tipoCalculoTXT = "30/365";
                    break;
                case '7':
                    $tipoCalculoTXT = "ACT/ACT";
                    break;
                case '8':
                    $tipoCalculoTXT = "30/360";
                    break;
                case '9':
                    $tipoCalculoTXT = "ACT/ACT";
                    break;
            }
            switch ($tipoCalculoTXT) {
                case '30/360':
                    $mes1 = ($desde->day > 30) ? 30 : $desde->day;
                    $mes2 = 30 - ($hasta->day);
                    $total = (30 * $meses) - $mes1 - $mes2;
                    $resultado = $total / 360;
                    break;
                case '30/365':
                    $mes1 = (30 - $desde->day);
                    $mes2 = ($hasta->day);
                    $total = (30 * $meses) - $mes1 - $mes2;

                    $resultado = $total / 365;
                    break;
                case 'ACT/365':
                    $total = $dias;
                    $resultado = $dias / 365;
                    break;
                case 'ACT/360':
                    $total = $dias;
                    $resultado = $dias / 360;
                    break;
                case 'ACT/ACT':
                    $total = $dias;
                    $resultado = $dias / $hasta->dayOfYear;
                    break;
            }
            $resp = [
                'desde' => $desde,
                'hasta' => $hasta,
                'meses' => $meses,
                'diasIni' => $dias,
                'result' => $resultado,
                'base' => $tipoCalculoTXT,
                'dias' => $total,
            ];

        } catch (\Exception $e) {
        }

        return $resp;
    }

    /**
     * @param Request $request
     * @return array
     */
    public function calculoIntereses(Request $request)
    {

        $response = [];

        try {

            $VT_Cantid = $this->get_numero($request->qC, 2);
            $VT_FechaV = Carbon::createFromFormat("d-m-Y", $request->qF);
            $VT_CodTit = $request->qCT;
            $VT_Prec_C = $this->get_numero($request->qPC, 8);
            $VT_Prec_V = $this->get_numero($request->qPV, 8);
            $VT_Comisi = $this->get_numero($request->qCo);

            $VLFactor = 0;
            $VLDefault = 0;
            $VLInteres = 0;
            $VLFchPUC = "";
            $VLDiasInt = 0;

            $VecTit = [];
            $FlagGo = true;
            $tt1 = 0;
            $VLBaseCalculo = 0;

            /**
             * En caso de qie existamn eventos de pago de cupones
             * buscar el ultimo cupon pagado para tener la cantidad de dias
             */
            $ultimoPago = tbl_val_eventos::where('eve_svalor', $VT_CodTit)
                ->where('eve_fpago', '<=', $VT_FechaV->format('Y-m-d H:i:s'))
                ->orderBy('eve_fpago', 'DESC')
                ->first();
            if (!is_null($ultimoPago)) {
                $VLDiasInt = $VT_FechaV->diffInDays($ultimoPago->eve_fpago);
                $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $ultimoPago->eve_fpago);
            } else {
                /**
                 * Para el caso que no existan dias, buscar el tipo de valor
                 * y con la fecha de emision utilizarla a la cantidad de dias
                 */
                $titulo = tbl_val_valores::where('val_scodigo', $VT_CodTit)->where('val_ctipo', '11')->first();
                if (!is_null($titulo)) {
                    $VLDiasInt = $VT_FechaV->diffInDays($titulo->vrf_femision);
                    $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $titulo->vrf_femision);
                }
            }

            $ObjVal = tbl_val_valores::where('val_scodigo', $VT_CodTit)->first();
            if (!is_null($ObjVal)) {
                $VL_Val_CTipo = $ObjVal->val_ctipo;
                $VLBaseCalculo = $ObjVal->vrf_cbasecalculo;
                $VLTasai = $ObjVal->vrf_dtasa;
                $VLFactor = $ObjVal->val_factor;
            }

            $base = [];

            if ($VL_Val_CTipo == "11") {

                if ($VT_Cantid > 0) {
                    $base = 1;
                    if ($VLBaseCalculo != "") {
                        $base = $this->get_base($VT_FechaV, $VLFchPUC, $VLBaseCalculo);
                    }
                    $VLInteres = ($VT_Cantid * ($VLTasai / 100)) * $base['result'];
//                    echo "$VLInteres = ($VT_Cantid * ($VLTasai / 100)) * $base[result];" . PHP_EOL;

                    $VLDiasInt = $base['dias'];
                } else {
                    $VLInteres = 0;
                }

            } // END $VL_Val_CTipo == "11"


            if ($VLDefault == 1)
                $VLInteres = 0;

            if ($VT_Prec_C == "")
                $VT_Prec_C = 0;

            if ($VT_Prec_V == "")
                $VT_Prec_V = 0;

            if ($VT_Comisi == "")
                $VT_Comisi = 0;

            $VecPrecio['0'] = $VT_Prec_C - $VT_Prec_V;

            if ($VL_Val_CTipo == "11") {

                if ($VLFactor > 0) {
                    $VecPrecio['1'] = ($VT_Cantid * ($VT_Prec_C / 100)) * $VLFactor;
                } else {
                    $VecPrecio['1'] = ($VT_Cantid * ($VT_Prec_C / 100));
                }

                $VecPrecio['3'] = ($VecPrecio['0'] / 100) * $VT_Cantid;

            } else {
                $VecPrecio['1'] = ($VT_Cantid * $VT_Prec_C);
                $VecPrecio['3'] = 0;
            } // END $VL_Val_CTipo == "11"

            $VecPrecio['4'] = $VecPrecio['1'] + $VLInteres + $VT_Comisi;

            $VecPrecio['5'] = $VecPrecio['4'] - $VecPrecio['3'];

            $response = [
                'ok' => true,
                'intereses' => number_format(round($VLInteres, 2), 2, '.', ''),
                'mto_cobrar' => number_format(round($VecPrecio['4'], 2), 2, '.', ''),
                'mto_pagar' => number_format(round($VecPrecio['5'], 2), 2, '.', ''),
                'mto_utilidad' => number_format(round($VecPrecio['3'], 2), 2, '.', ''),
                'mto_bruto' => number_format(round($VecPrecio['1'], 2), 2, '.', ''),
                'ultimo_pago_cupon' => $VLFchPUC->format('d-m-Y'),
                'cantidad_dias' => $VLDiasInt,
                'tasa_int' => $VLTasai,
            ];


        } catch (\Exception $e) {
            $response = [
                'ok' => false,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
            ];
        }

        return $response;
    }


    public function informe_view()
    {
        return view('mods.valoresoperaciones.frmInforme');
    }

    public function informe_make(Request $request)
    {


        try {

            $desde = (!is_null($request->d)) ? Carbon::createFromFormat('d/m/Y', $request->d) : Carbon::now();
            $hasta = (!is_null($request->h)) ? Carbon::createFromFormat('d/m/Y', $request->h) : Carbon::now();


            $model = tbl_val_operacion::select(DB::raw("
    date_format(val_operacion.opv_foperacion, '%d-%m-%Y') as 'Fecha Operación',
    date_format(val_operacion.opv_fvalor, '%d-%m-%Y') as 'Fecha Valor',
    val_operacion.opv_inumop as 'Número de Transacción',
    transaccion.trv_icartera as 'Número de Portafolio',
    cliente.per_sncorto as 'Cliente',
    valor.val_stipo_val as 'Tipo Valor',
    transaccion.trv_stipogen as 'Tipo Operación',
    emisor.per_sncorto as 'Emisor',
    val_operacion.opv_dcantidad as 'Cantidad',
    val_operacion.opv_dprecio as 'Precio',
    IF(val_operacion.opv_mbruto = 0, val_operacion.opv_dcantidad * val_operacion.opv_dprecio, val_operacion.opv_mbruto) as 'Monto Bruto',
    val_operacion.opv_mint_vencidos as 'Intereses',
    transaccion.trv_monto_neto as 'Valor Efectivo',
    IF(transaccion.trv_stipogen = 'C', val_operacion.opv_mbruto, 0) as 'Monto Compra',
    IF(transaccion.trv_stipogen != 'C', val_operacion.opv_mbruto, 0) as 'Monto Venta',
    val_operacion.opv_suid as 'Operador',
    val_operacion.opv_svalor as 'Título',
    valor.val_isin as 'ISIN',
    custodio.per_sncorto as 'Banco Custordio'"));

            $model->join("val_valores as valor", "val_operacion.opv_svalor", "=", "valor.val_scodigo");

            $model->join("val_transaccion as transaccion", "val_operacion.opv_inumop", "=", "transaccion.trv_inumopv");
            $model->join("adm_carteras as cartera", "val_operacion.opv_icomprador", "=", "transaccion.trv_icartera");

            $model->join("per_personas as cliente", "cliente.per_icodigo", "=", "cartera.car_icliente");
            $model->join("per_personas as emisor", "emisor.per_icodigo", "=", "valor.val_iemisor");

            $model->join("per_personas as custodio", "custodio.per_icodigo", "=", "transaccion.trv_icustodio");

            $model->where('val_operacion.opv_fvalor', '>=', $desde->format('Y-m-d'));
            $model->where('val_operacion.opv_fvalor', '<=', $hasta->format('Y-m-d'));

            $data = $model->get();

            if (!is_null($data) && count($data) > 0) {

                set_excel('rep_oper_inter.xls');
                array_as_table($data->toArray());

            } else {
                echo "Sin registros para estas fechas";
            }


        } catch (\Exception $e) {
            return $e->getMessage();
        }


    }


    /**
     *
     * TICKET INTERNO
     *
     * @param Fpdf $fpdf
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response|null
     */
    public function pdf_1(fpdf $fpdf, $id)
    {


        try {

            $operacion = tbl_val_operacion::where('opv_inumop', $id)
                ->with(['transacciones', 'comprador.cliente', 'vendedor.cliente', 'custodio_compra.cliente', 'titulo'])
                ->first();
//            $compra = tbl_val_transaccion::where('trv_inumopv', $operacion->opv_inumop)->where('trv_stipogen', 'C')->first();
//            $venta = tbl_val_transaccion::where('trv_inumopv', $operacion->opv_inumop)->where('trv_stipogen', 'V')->first();


//          Neto a pagar/cobrar.. multiplicacion entre monto bruto e interesese.
            $neto = $operacion->opv_mbruto * $operacion->opv_mint_vencidos;

            $h = 6;
            $fpdf->AddPage();
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);
            $fpdf->Image(public_path('img/logo.png'), 5, 5, 100);
            $fpdf->SetFont("Arial", '', 6);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');
            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->setY(20);
            $fpdf->Cell(0, 10, utf8_decode($operacion->opv_inumop), "B", 0, 'R');
            $fpdf->setY(30);
            $fpdf->SetFont("Arial", 'B', 12);
            $fpdf->Cell(0, 10, utf8_decode("DEAL TICKET (Intermediación)"), "B", 0, 'C');
            $fpdf->setY(45);//

//            $comprador = tbl_itt_personas::where('per_icodigo', $operacion->opv_icomprador)->first();
//            if (is_null($comprador))
//                return $comprador;
//
//            $vendedor = tbl_itt_personas::where('per_icodigo', $operacion->opv_ivendedor)->first();
//            if (is_null($vendedor))
//                return $vendedor;

            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Compra:"));

            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(20, 5, number_format($operacion->opv_dcantidad, 2));
            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, $operacion->comprador->cliente->per_sncorto);
            $fpdf->ln();

            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(20, 5, "");
            $fpdf->Cell(40, 5, "Portafolio #: " . $operacion->opv_icomprador);
            $fpdf->Cell(40, 5, "Tipo de Portafolio: " . $operacion->comprador->car_stp_cartera);
            $fpdf->ln();


            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Venta:"));
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(20, 5, number_format($operacion->opv_dcantidad, 2));
            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, $operacion->vendedor->cliente->per_sncorto);
            $fpdf->ln();
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(20, 5, "");
            $fpdf->Cell(40, 5, "Portafolio #: " . $operacion->opv_icomprador);
            $fpdf->Cell(40, 5, "Tipo de Portafolio: " . $operacion->comprador->car_stp_cartera);
            $fpdf->ln();

            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Valor Negociado:"));
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(40, 5, $operacion->titulo->val_scodigo);
            $fpdf->Cell(90, 5, $operacion->titulo->val_sdescripcion . " " . $operacion->titulo->vrf_fvencimiento);
            $fpdf->ln();

            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Nro de Transaccion:"));
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(40, 5, $operacion->opv_snumopm);
            $fpdf->ln();

            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Banco Custodio:"));
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(15, 5, $operacion->custodio_compra->cus_icuenta);
            $fpdf->Cell(15, 5, $operacion->custodio_compra->cus_stp_cuenta);
            $fpdf->Cell(15, 5, $operacion->custodio_compra->cus_snumero);
            $fpdf->Cell(40, 5, $operacion->custodio_compra->cliente->per_sncorto);
            $fpdf->ln();

            $fpdf->ln();
            $fpdf->SetFont("Arial", 'B', 10);
            $fpdf->Cell(0, 12, utf8_decode("Datos de la Transacción"), "TB", 0, 'C');
            $fpdf->ln();

            $h = 6;
            $align = "R";
            $ln = 0;
            $border = 0;

            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(40, $h, utf8_decode("Fecha Operación:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->opv_foperacion, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Fecha Valor:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->opv_fvalor, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Valor Nominal:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, number_format($operacion->opv_dcantidad, 2), $border, $ln, $align);
            $fpdf->ln();

            $porc1 = $operacion->opv_dprecio /1000000;
            $porc2 = $operacion->opv_dmonto3 /1000000;


            $fpdf->Cell(40, $h, utf8_decode("Precio Comprador:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $porc1, $border, $ln, $align);
            $fpdf->Cell(3, $h, "%", $border, $ln, $align);
            $fpdf->Cell(37, $h, utf8_decode("Rendimiento:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();

            //Se agrego el simbolo de % en el campo de abajo por Victor Saumelli el dia  20/11/2020
            $fpdf->Cell(40, $h, utf8_decode("Precio Vendedor:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $porc2 , $border, $ln, $align);
            $fpdf->Cell(3, $h, "%", $border, $ln, $align);
            $fpdf->Cell(37, $h, utf8_decode("Factor:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Monto Bruto:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, number_format($operacion->opv_mbruto, 2), $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Fecha Ult Cupón:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();



            $fpdf->Cell(40, $h, utf8_decode("Intereses Caídos:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Días de Intereses:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->opv_mint_vencidos, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Comisión:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->opv_dmonto2, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Instrucciones de Pago:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();

//          Se borro el campo de "Neto cobrar MOneda" y solo se dejo el de Monto neto por Victor Saumelli 20/11/2020
            $neto = $operacion->opv_mbruto + $operacion->opv_mint_vencidos;

            $fpdf->Cell(40, $h, utf8_decode("Monto neto MONEDA:"), $border, $ln, $align);
            $fpdf->Cell(40, $h , number_format($neto, 2), $border, $ln, $align);



           // $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Precios M.I.S:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();

           // $fpdf->Cell(40, $h, utf8_decode("Neto a Cobrar MONEDA:"), $border, $ln, $align);
           $fpdf->Cell(40, $h, "", $border, $ln, $align);


            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Utilidad:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->ln();

            $fpdf->SetFont("Arial", 'B', 10);
            $fpdf->Cell(0, 12, utf8_decode("Datos del Valor Negociado"), "TB", 0, 'C');
            $fpdf->ln();


            $h = 6;
            $align = "R";
            $ln = 0;
            $border = 0;
            $fpdf->SetFont("Arial", '', 9);

            $fpdf->Cell(40, $h, utf8_decode("Código:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->val_scodigo, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Emisor:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->val_iemisor, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Divisa:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->val_sdiv_emision, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("ISIN:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->val_isin, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Fecha de Emisión:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_femision, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Cupón:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_dtasa, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Base de Cálculo:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_cbasecalculo, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Fecha de vencimiento:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_fvencimiento, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, utf8_decode("Tipo de Tasa:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_cfrecuencia, $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Pagos de Capital:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_cfrecuencia, $border, $ln, $align);
            $fpdf->ln();

            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->Cell(40, $h, "", $border, $ln, $align);
            $fpdf->Cell(40, $h, utf8_decode("Pagos de Interés:"), $border, $ln, $align);
            $fpdf->Cell(40, $h, $operacion->titulo->vrf_cinteres, $border, $ln, $align);
            $fpdf->ln();


            $fpdf->SetY(280);
            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(35, $h, "");
            $fpdf->Cell(35, $h, utf8_decode("PROCESADO POR:"), "T", 0, "C");
            $fpdf->Cell(35, $h, "");
            $fpdf->Cell(35, $h, utf8_decode("AUTORIZADO POR:"), "T", 0, "C");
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

    public function pdf_2(fpdf $fpdf, $id)
    {

        try{

        $operacion = tbl_val_operacion::where('opv_inumop', $id)
        ->with(['transacciones', 'comprador.cliente', 'vendedor.cliente', 'custodio_compra.cliente', 'titulo'])
        ->first();
//            $compra = tbl_val_transaccion::where('trv_inumopv', $operacion->opv_inumop)->where('trv_stipogen', 'C')->first();
//            $venta = tbl_val_transaccion::where('trv_inumopv', $operacion->opv_inumop)->where('trv_stipogen', 'V')->first();


//          Neto a pagar/cobrar.. multiplicacion entre monto bruto e interesese.
    $neto = $operacion->opv_mbruto * $operacion->opv_mint_vencidos;

    //Se genero el PDF desde cero por Victor Saumelli el dia 20/11/2020
    //Se creo con las especificaciones que mando la señorita Esther Sechi



        $h = 6;

        $fpdf->AddPage();
        $fpdf->SetAutoPageBreak(false);
        $fpdf->SetMargins(12, 12);

        $fpdf->SetFont("Arial", '', 6);
        $fpdf->setY(3);


        $fpdf->Image(public_path('img/logo.png'), 10, 10, 100);
        $fpdf->SetFont("Arial", '', 6);
        $fpdf->setY(30);


        $fpdf->SetFont("Arial", 'B', 12);
        $fpdf->cell(0,3, utf8_decode(""),"B");
        $fpdf->ln();
        $fpdf->Cell(0, 6, utf8_decode("CONFIRMACIÓN DE COMPRA-VENTA DE TÍTULOS VALORES"), "B", 0, 'C');
        $fpdf->ln();
        $fpdf->setY(45);

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Para:"));
        $fpdf->SetFont("Arial", '', 9);

        $fpdf->Cell(10, 5, $operacion->comprador->cliente->per_sncorto);
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 7, utf8_decode("fecha:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(0, 7, Carbon::now()->format('d-m-Y h:i a'), 0, 'c');
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("N° de factura:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(0, 5, utf8_decode($operacion->opv_inumop),  0, 'C');
        $fpdf->ln();

        $fpdf->setY(63);

        $fpdf->SetFont("Arial", '', 7.8);
        $fpdf->Cell(0, 5, utf8_decode("Por medio de la presente nos es grato confirmar la operación de Títulos Valores de acuerdo a los términos y condiciones que se detallan a continuación:"));
        $fpdf->setY(63);
        $fpdf->ln();

        $fpdf->setY(72);


        if ($operacion->vendedor->cliente->per_sncorto == 'COMPASS BANK AND TRUST CORPORATION' || $operacion->vendedor->cliente->per_sncorto == 'COMPASS BANK (TREASURY)'){

        }else{
            $fpdf->SetFont("Arial", 'B', 9);
            $fpdf->Cell(40, 5, utf8_decode("Vendedor:"));
            $fpdf->SetFont("Arial", '', 9);
            $fpdf->Cell(20, 5, $operacion->vendedor->cliente->per_sncorto);
            $fpdf->ln();
        }



            if ($operacion->comprador->cliente->per_sncorto == 'COMPASS BANK AND TRUST CORPORATION' || $operacion->vendedor->cliente->per_sncorto == 'COMPASS BANK (TREASURY)'){

            }else{
                $fpdf->SetFont("Arial", 'B', 9);
                $fpdf->Cell(40, 5, utf8_decode("Comprador:"));
                $fpdf->SetFont("Arial", '', 9);
                $fpdf->Cell(20, 5, $operacion->comprador->cliente->per_sncorto);
                $fpdf->ln();
            }


        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Fecha de transaccion:"));
        $fpdf->SetFont("Arial", '', 9);
        $opv_foperacion = date('d-m-Y', strtotime($operacion->opv_foperacion));
        $fpdf->Cell(20, 5, $opv_foperacion);
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Fecha valor:"));
        $fpdf->SetFont("Arial", '', 9);
        $opv_fvalor = date('d-m-Y', strtotime($operacion->opv_fvalor));
        $fpdf->Cell(20, 5, $opv_fvalor );
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Titulos Valores:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, $operacion->titulo->val_sdescripcion);
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Codigo ISIN:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, $operacion->titulo->val_isin);
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Divisa:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, $operacion->titulo->val_sdiv_emision);
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Valor Nominal:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, number_format($operacion->opv_dcantidad, 2));
        $fpdf->ln();

        //Operacion para el precio promedio
        $ppromedio = $operacion->opv_dprecio /1000000;

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Precio:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, number_format($ppromedio, 2));
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Monto Bruto:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, number_format($operacion->opv_mbruto, 2));
        $fpdf->ln();

        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Cupon:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, $operacion->opv_mint_vencidos);
        $fpdf->ln();


        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Comision:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, number_format($operacion->opv_dmonto2, 2));
        $fpdf->ln();




        //          Neto a pagar/cobrar.. multiplicacion entre monto bruto e interesese.
        $neto = $operacion->opv_mbruto + $operacion->opv_mint_vencidos;


        $fpdf->SetFont("Arial", 'B', 9);
        $fpdf->Cell(40, 5, utf8_decode("Monto Neto:"));
        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(20, 5, number_format($neto, 2));
        $fpdf->ln();

        $fpdf->SetFont("Arial", '', 8);


        $fpdf->setY(150);
        $fpdf->Cell(0, 5, utf8_decode(""), "B");
        $fpdf->ln();

        $fpdf->setY(160);



        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("La presente operación de Compraventa y su liquidación está sujeta a los términos y condiciones del Contrato. El pago o transferencia de Títulos"));
        $fpdf->ln();
        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("Valores a favor de Compass Bank & Trust Corporation debe efectuarse a la Cuenta instruida."));
        $fpdf->ln();

        $fpdf->setY(170);

        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("El Cliente declara que cuenta con los recursos propios y suficientes para realizar operación, y que los mismos son de origen lícito y no provienen "));
        $fpdf->ln();
        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("(ni están destinados) directa o indirectamente de (o para) actividades ilícitas."));
        $fpdf->ln();

        $fpdf->setY(180);

        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("Atentamente,"));
        $fpdf->ln();

        $fpdf->setY(190);

        $fpdf->SetFont("Arial", '', 9);
        $fpdf->Cell(0, 10, utf8_decode("COMPASS BANK & TRUST CORPORATION"), "", 0, 'C');
        $fpdf->ln();

        $fpdf->SetFont("Arial", '', 8);
        $fpdf->Cell(0, 3, utf8_decode("Esta confirmación ha sido generada por nuestro sistema con código único de referencia asignado especificamente a esta operación, lo que "));
        $fpdf->ln();
        $fpdf->Cell(0, 3, utf8_decode("constituye un elemento de identificación suficiente para determinar su autenticidad."));
        $fpdf->ln();
        $fpdf->cell(0,3, utf8_decode(""),"B");
        $fpdf->ln();

        $fpdf->setY(210);



        $fpdf->SetFont("Arial", 'B', 8);
        $fpdf->Cell(0, 3, utf8_decode("4 Castle Street, First floor, Roseau, Commonwealth of Dominica."), "", 0, "C");
        $fpdf->ln();


        $fpdf->Cell(35, $h, "");
        $fpdf->Cell(35, $h, utf8_decode("Tel: +1 (767) 449.92.72"), "", 0, "C");
        $fpdf->Cell(35, $h, "");
        $fpdf->Cell(35, $h, utf8_decode("E-mail: operaciones@compass-bank.com"), "}", 0, "C");
        $fpdf->ln();

        $fpdf->setY(220);


        $fpdf->SetFont("Arial", 'B', 7);
        $fpdf->Cell(0, 3, utf8_decode("http://www.compass-bank.com"), "", 0, "C");
        $fpdf->ln();










       // $fpdf->SetY(280);

        //$fpdf->Cell(35, $h, "");
        //$fpdf->Cell(35, $h, utf8_decode("PROCESADO POR:"), "T", 0, "C");
        //$fpdf->Cell(35, $h, "");
        //$fpdf->Cell(35, $h, utf8_decode("AUTORIZADO POR:"), "T", 0, "C");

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
    }catch (\Exception $e) {
//            $respuesta['ok'] = false;
//            $respuesta['linea'] = $e->getLine();
            $respuesta['msg'] = $e->getMessage();

        dd($respuesta);

    }

    }


}
