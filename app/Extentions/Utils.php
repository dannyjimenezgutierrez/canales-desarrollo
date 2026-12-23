<?php
/**
 * Created by PhpStorm.
 * User: lperez
 * Date: 4/15/19
 * Time: 12:49 PM
 */

namespace App\Extentions;


use App\Extensions\MaskItems;
use App\Models\aud_transf;
use App\Models\exception_logs;
use App\Models\PersonaDirecciones;
use App\Models\prime_trust_cash_internal_trasaction;
use App\Models\prime_trust_cash_trasaction;
use App\Models\prime_trust_contacts;
use App\Models\prime_trust_token_session;
use App\Models\sys_parametros;
use App\Models\Tpaises;
use App\Models\UserLog;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\regiones_us;
use App\Models\tbl_coord_bcos;
use App\Models\tbl_coord_cli;
use App\Models\tbl_itt_pais;
use App\Models\tbl_val_valores;
use App\Models\tdc_aud;
use DateTime;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;


class Utils
{
    /**
     * @return string
     */
    public static function FNCFHASTA()
    {
        return '2999-12-31 00:00:00';
    }

    public static function FM_Clase_Portaf($tipo)
    {
        switch ($tipo) {
            case 0:
                return "Cuenta de Ahorros";
                break;
            case 1:
                return "Cuenta de Corriente";
                break;
        }
        return "";
    }


    /**
     * Funcion, del sistema anterior
     * @param $VTCodTipo
     * @return string
     */
    public static function FMSimbolo_Moneda($VTCodTipo)
    {
        switch ($VTCodTipo) {
            case "USD":
                return "$";
            case "EUR":
                return ".euro;";
            case "GBP":
                return ".pound;";
        }
        return "";
    }

    /**
     * Funcion, del sistema anterior
     * @param $VTCodTipo
     * @return string
     */
    public static function FMDes_Moneda($VTCodTipo)
    {
        switch ($VTCodTipo) {
            case "USD":
                return "US Dollar $";
            case "EUR":
                return "Euro .euro;";
            case "GBP":
                return "Pound .pound;";
        }
        return "";
    }

    /**
     * Retorna el estado de la transreferncia
     * @param $VTCod
     * @return string
     */
    public static function FM_StatusTransf_Cli($VTCod)
    {

        if (empty($VTCod) || $VTCod == "")
            $VTCod = "0";

        switch ($VTCod) {
            case "0":
                return "Registered";
            case "1":
                return "Revised";
            case "C":
                return "Compliance";
            case "A":
                return "Authorized";
            case "X":
                return "Rejected";
            case "6":
                return "In process";
            case "7":
                return "Approved";
            case "8":
                return "Rejected";
        }
        return "";
    }

    /**
     *
     * @param $VTCod_Cli
     * @param $VT_Cuenta
     * @param string $VTFechaCorte
     * @param string $VTFch1
     */
    public static function FMBus_Saldos_Clientes($VTCod_Cli = "", $VT_Cuenta = "", $VTFechaCorte = "", $VTFch1 = "")
    {
        if (!empty($VTFechaCorte)) {
            $VTFechaCorte = Carbon::createFromFormat("YYYY/MM/DD", $VTFechaCorte)->format("YYYY/MM/DD");
        } else {
            $VTFechaCorte = Carbon::now()->format("YYYY/MM/DD");
        }

        if (!empty($VTFch1)) {
            $VTFch1 = Carbon::createFromFormat("YYYY/MM/DD", $VTFch1)->format("YYYY/MM/DD");
        }

        if ((trim($VTCod_Cli) <> "") and (trim($VT_Cuenta) <> "")) {

            $VLStr_CBCli = "";
            $VLStr_CBCli = $VLStr_CBCli . " SELECT ";
            $VLStr_CBCli = $VLStr_CBCli . " ( ";
            $VLStr_CBCli = $VLStr_CBCli . "   SELECT CASE WHEN sum(VALORMONEDACUENTA) > 0 THEN sum(VALORMONEDACUENTA) ELSE 0 END ";
            $VLStr_CBCli = $VLStr_CBCli . "     FROM TMOVIMIENTOS ";
            $VLStr_CBCli = $VLStr_CBCli . " 	 WHERE CPERSONA_CLIENTE = " . trim($VTCod_Cli);
            $VLStr_CBCli = $VLStr_CBCli . "      AND DEBITOCREDITO = 'C' ";
            $VLStr_CBCli = $VLStr_CBCli . " 	   AND CCUENTA = '" . $VT_Cuenta . "' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND NUMEROMENSAJE_REVERSO = '' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND REVERSO = '0' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND VALORMONEDACUENTA > 0 ";

            if (trim($VTFechaCorte) <> "") {
                $VLStr_CBCli = $VLStr_CBCli . " 	   AND FVALOR <= '" . $VTFechaCorte . "' ";
            }

            if (trim($VTFch1) <> "") {
                $VLStr_CBCli = $VLStr_CBCli . " 	   AND FVALOR > '" . $VTFch1 . "' ";
            }

            $VLStr_CBCli = $VLStr_CBCli . " )";
            $VLStr_CBCli = $VLStr_CBCli . " - ";
            $VLStr_CBCli = $VLStr_CBCli . " ( ";
            $VLStr_CBCli = $VLStr_CBCli . "   SELECT CASE WHEN sum(VALORMONEDACUENTA) > 0 THEN sum(VALORMONEDACUENTA) ELSE 0 END ";
            $VLStr_CBCli = $VLStr_CBCli . "     FROM TMOVIMIENTOS ";
            $VLStr_CBCli = $VLStr_CBCli . " 	 WHERE CPERSONA_CLIENTE = " . trim($VTCod_Cli);
            $VLStr_CBCli = $VLStr_CBCli . "      AND DEBITOCREDITO = 'D' ";
            $VLStr_CBCli = $VLStr_CBCli . " 	   AND CCUENTA = '" . $VT_Cuenta . "' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND NUMEROMENSAJE_REVERSO = '' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND REVERSO = '0' ";
            $VLStr_CBCli = $VLStr_CBCli . "      AND VALORMONEDACUENTA > 0 ";

            if (trim($VTFechaCorte) <> "") {
                $VLStr_CBCli = $VLStr_CBCli . " 	   AND FVALOR <= '" . $VTFechaCorte . "' ";
            }

            if (trim($VTFch1) <> "") {
                $VLStr_CBCli = $VLStr_CBCli . " 	   AND FVALOR > '" . $VTFch1 . "' ";
            }

            $VLStr_CBCli = $VLStr_CBCli . " ) as cli_saldo";

            $rows = DB::connection('Quadrahosting_sqlserver')->select($VLStr_CBCli);

            return $rows;

        }

        return null;

    }

    /**
     * Verison de FMBus_Sol_Transf
     *
     * Original Desarrollada por: Carlos Munoz
     * Function FMBus_Sol_Transf(VTCod_Transf, VTCod_Cliente, VTFecha, VTFecha1, VTFecha2, VTEstatus, VTMes, VTAnio, VTOrden, VTSentido, VTAutorizada, VT_CCuenta)
     *
     * @param $tran_cod
     * @return \Illuminate\Support\Collection|null
     */
    public static function FMBus_Sol_Transf($tran_cod)
    {

        try {
            $item = DB::connection('FMBus_Generico_ITT')->table(DB::raw('cmu_sol_transf as a'))
                ->select(DB::raw('a.*, b.*, c.*'))
                ->leftJoin(DB::raw('per_personas as b'), DB::raw('a.tran_cod_cli'), '=', DB::raw('b.per_icodigo'))
                ->leftJoin(DB::raw('zon_paises as c'), DB::raw('a.tran_bco1_pais'), '=', DB::raw('c.zpa_scodigo'))
                ->leftJoin(DB::raw('zon_paises as d'), DB::raw('a.tran_bco2_pais'), '=', DB::raw('d.zpa_scodigo'))
                ->where(DB::raw('a.tran_cod'), '=', $tran_cod)
                ->first();
            return $item;
        } catch (\Exception $e) {
        }
        return null;
    }

    /**
     *
     *
     * @param $tran_cod
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Query\Builder|null|object
     */
    public static function FMBus_Cood_Bancos($coord_cod = "*")
    {

        try {

            if ($coord_cod == "*") {
                $item = tbl_coord_bcos::all();
            } else {
                $item = tbl_coord_bcos::where('coord_cod', $coord_cod)->first();
            }
            $item->pais1 = tbl_itt_pais::where('zpa_scodigo', $item->coord_benef_pais)->first();
            $item->pais2 = tbl_itt_pais::where('zpa_scodigo', $item->coord_bco1_pais)->first();
            $item->pais3 = tbl_itt_pais::where('zpa_scodigo', $item->coord_bco2_pais)->first();

            return $item;
        } catch (\Exception $e) {
        }
        return null;
    }

    /**
     *
     *
     * @param $tran_cod
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Query\Builder|null|object
     */
    public static function FMBus_Coord_Clientes($VTCod_Coor2 = "", $VTCod_Cliente = "", $VTCod_Coord = "")
    {

        try {

            $data = tbl_coord_cli::where('coord2_cod', '>=', 1);

            if (!empty($VTCod_Coor2))
                $data->where('coord2_cod', $VTCod_Coor2);

            if (!empty($VTCod_Cliente))
                $data->where('coord2_cod_cli', $VTCod_Cliente);

            if (!empty($VTCod_Coord))
                $data->where('coord2_cod_coord', $VTCod_Coord);


            return $data->get();

        } catch (\Exception $e) {
        }
        return null;
    }


    /**
     * Obtiene el incremento de la clave de la tabla
     *
     * @param $VT_Id
     * @param $VT_Table
     * @return int|mixed
     */
    public static function FMMax_Cod_ITT($VT_Id, $VT_Table)
    {
        $VTCodigo = 999;
        $row = DB::connection('Quadrahosting_sqlserver')
            ->table($VT_Table)
            ->select(DB::raw("MAX($VT_Id) as MaxCod"))->first();
        if ($row != null) {

            $VTCodigo = $row->MaxCod;
            if ($VTCodigo == "") $VTCodigo = 0;
            if ($VTCodigo == null) $VTCodigo = 0;
            $VTCodigo = $VTCodigo + 1;
        }
        return $VTCodigo;
    }


    /**
     * @param $VTCodCliente
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Query\Builder|null|object
     */
    public static function FMBus_CB_TPersona($VTCodCliente)
    {

        $item = DB::connection('Quadrahosting_sqlserver')
            ->table('TPERSONA')
            ->where('CPERSONA', $VTCodCliente)
            ->first();

        return $item;
    }


    /**
     * @param $VTCodCliente
     * @param $VT_Login
     * @return array|\Illuminate\Database\Eloquent\Model|\Illuminate\Database\Query\Builder|null|object
     */
    public static function FMBus_CuentasMonedas($VTCodCliente, $VT_Login)
    {

        $VLStr_CBCli = "";
        $VLStr_CBCli = $VLStr_CBCli . " SELECT b.cta_ccuenta, b.cta_moneda, b.cta_cod ";
        $VLStr_CBCli = $VLStr_CBCli . "   FROM cmu_clientes_cuentas2 a ";
        $VLStr_CBCli = $VLStr_CBCli . "   LEFT JOIN cmu_clientes_cuentas b ";
        $VLStr_CBCli = $VLStr_CBCli . " 	ON b.cta_cpersona_cliente = a.cta2_cpersona_cliente ";
        $VLStr_CBCli = $VLStr_CBCli . "    AND b.cta_ccuenta = a.cta2_cuentas_cta ";
        $VLStr_CBCli = $VLStr_CBCli . "  WHERE b.cta_cpersona_cliente = $VTCodCliente";
        $VLStr_CBCli = $VLStr_CBCli . "    AND a.cta2_cuentas_login = '$VT_Login' ";

        $rows = DB::connection('Quadrahosting_sqlserver')->select($VLStr_CBCli);

        return $rows;
//
//        return Utils::FMBus_CB_TPersona($VTCodCliente);
//        return Cuentas::where('CPERSONA_CLIENTE', $VTCodCliente)->get();
//
//        $data = [];
//
//        $cuentas = tbl_cb_clientes_ctas2::where('cta2_cuentas_login', $VT_Login)->get();
//        foreach ($cuentas as $cuenta) {
//            $data[$cuenta->cta2_cuentas_cta]['cta2_cuentas_cod'] = $cuenta->cta2_cuentas_cod;
//            $data[$cuenta->cta2_cuentas_cta]['cta2_cpersona_cliente'] = $cuenta;
//            $data[$cuenta->cta2_cuentas_cta]['cta2_cuentas_login'] = $cuenta;
//            $data[$cuenta->cta2_cuentas_cta]['cta2_cuentas_cta'] = $cuenta;
//            $data[$cuenta->cta2_cuentas_cta]['cta2_reg_user'] = $cuenta;
//            $data[$cuenta->cta2_cuentas_cta]['cta2_reg_fch'] = $cuenta;
//        }
//        $cuentas2 = tbl_cb_clientes::where('cta_cpersona_cliente', $VTCodCliente)->get();
//        foreach ($cuentas2 as $cuenta) {
//            $data[$cuenta->cta_ccuenta] = $cuenta;
//        }
//
//        return $data;
    }

    /**
     * @param $VTCodCliente
     * @return mixed
     */
    public static function FMBus_Group_Dir($VTCodCliente)
    {

        $data = PersonaDirecciones::where('CPERSONA', $VTCodCliente)
            ->whereIn('CTIPODIRECCION', ['HA', 'OF', 'DO'])
            ->get();

        return $data;
    }


    /*
   |--------------------------------------------------------------------------
   | Funciones para trabajar con la tarbla ce transacciones
   |--------------------------------------------------------------------------
   |
   | The application locale determines the default locale that will be used
   | by the translation service provider. You are free to set this value
   | to any of the locales which will be supported by the application.
   |
   */


    /**
     *
     * @param $VT_CodPortaf
     * @param $VT_FchValor "YYYY/MM/DD"
     */
    public static function FMBus_ValTrans_PosicSaldos($VT_CodPortaf, $VT_FchValor)
    {


        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT a.trv_icartera, a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion b ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE b.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_svalor   = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_stipogen = 'C' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " - ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion c ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE c.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_svalor   = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_stipogen = 'V' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) as bono_saldo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  FROM val_transaccion a, val_valores b ";
        $VLStr_ValTrans = $VLStr_ValTrans . " WHERE a.trv_icartera = " . trim($VT_CodPortaf);
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_fvalor <= '" . $VT_FchValor . "' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_svalor = b.val_scodigo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND b.vrf_fvencimiento >= '" . $VT_FchValor . "' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND b.val_ctipo = '11' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " GROUP BY a.trv_icartera, a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ORDER BY b.val_sdescripcion ";

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);

        return $rows;

    }

    /**
     * @param $VT_CodPortaf
     * @param $VT_FchValor
     * @return array
     */
    public static function FMBus_ValTrans_AccionSaldos($VT_CodPortaf, $VT_FchValor)
    {


        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT a.trv_icartera, a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion b ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE b.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_svalor   = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_stipogen = 'C' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " - ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion c ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE c.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_svalor   = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_stipogen = 'V' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) as bono_saldo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  FROM val_transaccion a, val_valores b ";
        $VLStr_ValTrans = $VLStr_ValTrans . " WHERE a.trv_icartera = " . trim($VT_CodPortaf);
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_fvalor <= '" . $VT_FchValor . "' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_svalor = b.val_scodigo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND b.val_ctipo = '01' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " GROUP BY a.trv_icartera, a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ORDER BY b.val_sdescripcion ";
        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);

        return $rows;

    }

    /**
     * @param $VT_iNumOper
     * @return array
     */
    public static function FMBus_Val_Transac_Elim($VT_iNumOper)
    {

        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT a.*, per_personas.per_sncorto";
        $VLStr_ValTrans = $VLStr_ValTrans . "   FROM val_transaccion_deleted as a, adm_carteras, per_personas ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  WHERE per_personas.per_icodigo = adm_carteras.car_icliente ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND adm_carteras.car_inumero = trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND trv_inumopv = " . trim($VT_iNumOper);

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);

        return $rows;
    }


    /**
     * @param $VT_CodPortaf
     * @param $VLFecha  YYYY/MM/DD
     * @return array
     */
    public static function FMBus_ValTrans_Posicion($VT_CodPortaf, $VLFecha)
    {

        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   FROM val_transaccion, val_valores ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  WHERE val_scodigo = trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND trv_icartera = " . trim($VT_CodPortaf);
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND vrf_fvencimiento >= '" . $VLFecha . "' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND trv_fvalor <= '" . $VLFecha . "' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  GROUP BY trv_svalor ";

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);

        return $rows;
    }


    /**
     * Retorna la informacion de la tabla cmu_precios_titulos utilizada en la funcion de calgulo de precio
     *
     * @param string $VT_ISIN
     * @param string $VT_CodEjec
     * @param string $VT_Tipo
     * @return mixed
     */
    public static function FMBus_Tit_Precio2($VT_ISIN = "", $VT_CodEjec = "", $VT_Tipo = "")
    {

        $VLStr_PrecTit = "";
        $VLStr_PrecTit = $VLStr_PrecTit . " SELECT * ";
        $VLStr_PrecTit = $VLStr_PrecTit . "   FROM cmu_precios_titulos";
        $VLStr_PrecTit = $VLStr_PrecTit . "  WHERE prec_emp = '1' ";

        if (trim($VT_ISIN) != "")
            $VLStr_PrecTit = $VLStr_PrecTit . "    AND prec_isin IN (" . $VT_ISIN . ") ";

        if (trim($VT_CodEjec) != "")
            $VLStr_PrecTit = $VLStr_PrecTit . "    AND prec_cod_ejec = " . $VT_CodEjec;

        if (trim($VT_Tipo) != "")
            $VLStr_PrecTit = $VLStr_PrecTit . "    AND prec_tipo = '" . $VT_Tipo . "' ";

        $VLStr_PrecTit = $VLStr_PrecTit . "  ORDER BY prec_isin";


        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_PrecTit);
        return (isset($rows)) ? $rows : null;

    }

    /**
     * Retorna la informacion de atributos dado el codigo del titulo
     *
     * @param $VT_SValor
     * @return array
     */
    public static function FM_Atributos_Titulos($VT_SValor, $atributo = "")
    {

        $VLStr_ClaValores = "";
        $VLStr_ClaValores = $VLStr_ClaValores . " SELECT val_atributos.clv_satributo, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        val_atributos.clv_sval_atrib, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        val_atributos.clv_svalor, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        val_atributos.clv_scalif, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        cla_valores.cav_sdescripcion, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        cla_atributos.cat_iorden ";
        $VLStr_ClaValores = $VLStr_ClaValores . "   FROM val_atributos, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        cla_atributos, ";
        $VLStr_ClaValores = $VLStr_ClaValores . "        cla_valores ";
        $VLStr_ClaValores = $VLStr_ClaValores . "  WHERE ( cla_valores.cav_satributo = cla_atributos.cat_scodigo ) ";
        $VLStr_ClaValores = $VLStr_ClaValores . "    AND ( cla_valores.cav_satributo = val_atributos.clv_satributo ) ";
        $VLStr_ClaValores = $VLStr_ClaValores . "    AND ( cla_valores.cav_scodigo = val_atributos.clv_sval_atrib ) ";
        $VLStr_ClaValores = $VLStr_ClaValores . "    AND ( ( val_atributos.clv_svalor = '$VT_SValor' ) ) ";
        $VLStr_ClaValores = $VLStr_ClaValores . "  ORDER BY cla_atributos.cat_iorden ASC, val_atributos.clv_satributo ASC ";

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ClaValores);

        return isset($rows) ? $rows : null;

    }

    /**
     * Retorna el calculo final, del saldo datdo un codigo de portafolio
     * y un codigo de BONO o producto
     *
     * @param $VT_CodPortaf
     * @param $VT_Codigo
     * @param $VT_Fch_Oper
     * @return array
     */
    public static function FMBus_Saldo_Bonos($VT_CodPortaf, $VT_Codigo, $VT_Fch_Oper)
    {
        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . "SELECT ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  SELECT ISNULL(SUM(trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    FROM val_transaccion ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   WHERE trv_svalor  = '$VT_Codigo' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_icartera = $VT_CodPortaf";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_stipogen = 'C' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_foperacion <= '$VT_Fch_Oper' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  ) - ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  (";
        $VLStr_ValTrans = $VLStr_ValTrans . "  SELECT ISNULL(SUM(trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    FROM val_transaccion ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   WHERE trv_svalor  = '$VT_Codigo' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_icartera = $VT_CodPortaf";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_stipogen = 'V' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "     AND trv_foperacion <= '$VT_Fch_Oper' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  ) as bono_saldo ";

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);
        return isset($rows) ? $rows : null;

    }

    /**
     * Retorna la informacion de los valores segun el criterio de busquetsa
     * @param $VT_Codigo
     * @param $VT_TipoVal
     * @param $VT_LikeCodigo
     * @return mixed
     */
    public static function FMBus_ValValores($VT_Codigo = "", $VT_TipoVal = "", $VT_LikeCodigo = "")
    {
        $data = tbl_val_valores::where(DB::raw('val_scodigo IS NOT NULL '));

        if (!empty($VT_Codigo))
            $data->where('val_scodigo', $VT_Codigo);

        if (!empty($VT_TipoVal))
            $data->where('val_stipo_val', $VT_TipoVal);

        if (!empty($VT_LikeCodigo)) {
            $data->where(DB::raw("val_scodigo LIKE '%$VT_LikeCodigo%' OR val_sdescripcion LIKE '%$VT_LikeCodigo%'"));
        }

        $data->orderBy('val_scodigo', 'asc');

        return $data->first();

    }

    /**
     * @param $VT_Cod_ISIN
     * @return string
     */
    public static function FL_VerPrecio($VT_Cod_ISIN)
    {
        $FL_VerPrecio = "0";

        if (!empty($VT_Cod_ISIN)) {

        }

        return $FL_VerPrecio;

    }

    /**
     * Buscar los precios de bonos o ejecuciones a la fecha indicada
     *
     * @param $VLFechaValor
     * @param $VLCodigos
     * @return array|null
     */
    public static function PLBus_BPX_Precios_Fecha($VT_Fecha, &$VecBPX)
    {
        $VecBPX = [];
        //Buscar el codigo de ejecucion de precios a la  fecha

        $VLCodEjec = "";
        $Obj_Ejec = Utils::FMBus_TOP_Precios_Bonos($VT_Fecha);
        if (isset($Obj_Ejec[0]) && $Obj_Ejec[0]->pre1_cod != null) {
            $VLCodEjec = $VLCodEjec = $Obj_Ejec[0]->pre1_cod;
        }
        unset($Obj_Ejec);


        //Buscar los Tit
        $ObjPrec = Utils::FMBus_Tit_Precio2("", $VLCodEjec, "");
        $bpx1 = 0;
        if ($ObjPrec != null) {
            foreach ($ObjPrec as $item) {
                $VecBPX[$bpx1] = [
                    'prec_precio' => $item->prec_precio,
                    'prec_isin' => $item->prec_isin
                ];
                $bpx1++;
            }
        }
        return null;
    }


    /**
     * Retorna el precio inical del activo (La primera ejecucion)
     *
     *
     * @param string $VT_Fecha YYYY/MM/DD
     * @return array
     */
    public static function FMBus_TOP_Precios_Bonos($VT_Fecha)
    {

        $VLStr_PrecEjec = "";
        $VLStr_PrecEjec = $VLStr_PrecEjec . " SELECT TOP 1 pre1_cod, pre1_fecha, pre1_company,  pre1_fecha2";
        $VLStr_PrecEjec = $VLStr_PrecEjec . "   FROM cmu_precios_ejec";
        $VLStr_PrecEjec = $VLStr_PrecEjec . "  WHERE pre1_fecha2  <= '$VT_Fecha' ";
        $VLStr_PrecEjec = $VLStr_PrecEjec . "  ORDER BY pre1_cod DESC";
        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_PrecEjec);

        return isset($rows) ? $rows : null;

    }


    /**
     * @param string $VT_CodPortaf
     * @param string $VT_Codigo
     * @param string $VT_TipoOper
     * @return mixed
     */
    public static function FMBus_Ult_Precio_Compra($VT_CodPortaf = "", $VT_Codigo = "", $VT_TipoOper = "")
    {

        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT TOP 1 trv_inumero, trv_dprecio, trv_fvalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   FROM val_transaccion ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  WHERE trv_stipogen = '$VT_TipoOper' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND trv_svalor = '$VT_Codigo' ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND trv_icartera = $VT_CodPortaf";
        $VLStr_ValTrans = $VLStr_ValTrans . "  ORDER BY trv_fvalor DESC, trv_inumero DESC ";


        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);


        return (isset($data[0])) ? $data[0] : null;
    }

    /**
     * @param $VT_Codigos
     * @return array|null
     */
    public static function FMBus_ValValores_IN($VT_Codigos)
    {
        if (!empty($VT_Codigos)) {


            $VLStr_ValValores = "";
            $VLStr_ValValores = $VLStr_ValValores . " SELECT * ";
            $VLStr_ValValores = $VLStr_ValValores . "   FROM val_valores ";
            $VLStr_ValValores = $VLStr_ValValores . "  WHERE val_scodigo IS NOT NULL ";
            $VLStr_ValValores = $VLStr_ValValores . "    AND val_scodigo IN ($VT_Codigos) ";

            $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValValores);

            return isset($rows) ? $rows : null;
        }

        return null;
    }


    /**
     * @param $VLCodPortaf
     * @param $VLFechaValor
     */
    public static function VLSaldoBonos($VLCodPortaf)
    {

        $VT_FechaV = "";
        $VLCodigos = [];
        $VecPosic = [];
        $VecTotal[1] = 0;
        $VecTotal[2] = 0;
        $VecTotal[3] = 0;

        $VLFechaValor = Carbon::now()->format('Y/m/d');

//        Busqueda de los codigos de los indices de los bonos
        $Obj_Posic = Utils::FMBus_ValTrans_PosicSaldos($VLCodPortaf, $VLFechaValor);
        $pp1 = 0;
        if ($Obj_Posic != null) {

            foreach ($Obj_Posic as $item) {

                if ($item->bono_saldo > 0) {

                    $VecPosic[$pp1] = strtoupper(trim($item->trv_svalor));

                    if ($pp1 == 0) {
                        $VLCodigos = "'" . $VecPosic[$pp1] . "'";
                    } else {
                        $VLCodigos = $VLCodigos . ", '" . $VecPosic[$pp1] . "'";
                    }
                    $pp1 = $pp1 + 1;
                }
            }//Fin del loop

        }//Fin de la verificaicon de la variable
        unset($Obj_Posic);

        if ($VLFechaValor != "") {
            $VT_FechaV = $VLFechaValor;
        }

        //Extrae los precios de la ultima ejecucion
        /**
         * Llenada de la variable $VecBPX
         */
        Utils::PLBus_BPX_Precios_Fecha($VT_FechaV, $VecBPX);

        $Vec_DetTit = Utils::FMBus_ValValores_IN($VLCodigos);

        if (!isset($Vec_DetTit) || count($Vec_DetTit) == 0)
            return 0;

        foreach ($Vec_DetTit as $_Vec_DetTit) {

            $VL_UltPrecioC = "";
            $VLIsin = "";
            $VL_BonoSaldo = "";
            $VLFchPUC = "";
            $VLDiasInt = "";
            $VLPrecio_BPX = "";
            $VLCupon = "";

            /**
             * Buscamos el ultimo precio de compra del titulo.
             */

            $Obj_UltPrecio = Utils::FMBus_Ult_Precio_Compra($VLCodPortaf, $_Vec_DetTit->val_scodigo, "C");
            if (!is_null($Obj_UltPrecio) && isset($Obj_UltPrecio->trv_dprecio)) {
                $VL_UltPrecioC = $Obj_UltPrecio->trv_dprecio;
            }


            if (empty($VL_UltPrecioC)) {

                $Obj_UltPrecio = Utils::FMBus_Ult_Precio_Compra($VLCodPortaf, $_Vec_DetTit->val_scodigo, "V");
                if (!is_null($Obj_UltPrecio) && isset($Obj_UltPrecio->trv_dprecio)) {
                    $VL_UltPrecioC = $Obj_UltPrecio->trv_dprecio;
                } else {
                    $VL_UltPrecioC = 0;
                }
            }
            unset($Obj_UltPrecio);


            /**
             * Buscamos el ISIN
             */
            $ObjAtribTit = Utils::FM_Atributos_Titulos($_Vec_DetTit->val_scodigo);
            if (!is_null($ObjAtribTit)) {
                foreach ($ObjAtribTit as $item) {
                    if ($item->clv_sval_atrib == "ISIN") {
                        $VLIsin = $item->clv_scalif;
                    } else {
                        $VLIsin = "";
                    }
                }
            }
            unset($ObjAtribTit);


            /**
             * Buscamos el saldo actual del titulo
             */
            $Obj_BonoSaldo = Utils::FMBus_Saldo_Bonos($VLCodPortaf, $_Vec_DetTit->val_scodigo, $VLFechaValor);
            if (!is_null($Obj_BonoSaldo)) {
                $VL_BonoSaldo = $Obj_BonoSaldo[0]->bono_saldo;
            }
            unset($Obj_BonoSaldo);


            /**
             * Buscamos las fechas de pago de cupon del titulo.
             */

            $fvalor = Carbon::createFromFormat("Y/m/d", $VLFechaValor);

            /*-------------------------------------------------------------------------------------*/
            $VecTit = [];
            if ($_Vec_DetTit->val_scodigo != "") {

                $ObjTit = Utils::FMBus_Val_Eventos($_Vec_DetTit->val_scodigo);
                if (!is_null($ObjTit)) {
                    //Preparando el vector de datos
                    foreach ($ObjTit as $evento) {
                        $VecTit[] = [
                            'eve_fpago' => Carbon::createFromFormat("Y-m-d H:i:s", $evento->eve_fpago)->format('Y/m/d'),
                            'eve_dtasa_interes' => $evento->eve_dtasa_interes
                        ];
                    }

                    for ($aa1 = 0; $aa1 < count($VecTit); $aa1++) {
//                    Si la fecha del pago es mayor a la fecha valor de la consulta

                        $fevento = Carbon::createFromFormat("Y/m/d", $VecTit[$aa1]['eve_fpago']);

                        if ($fevento->gt($fvalor)) {
                            if ($aa1 > 0) {
                                $VLFchPUC = $VecTit[$aa1 - 1]['eve_fpago'];
                            } else {
                                $VLFchPUC = $VecTit[$aa1]['eve_fpago'];
                            }
                            break;
                        } else {
                            $VLFchPUC = $VecTit[$aa1]['eve_fpago'];
                        }
                    }//Fin fel FOR
                } else {
                    $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $_Vec_DetTit->vrf_femision)->format('Y/m/d');
                }
                unset($ObjTit);

                if ($VLFchPUC == "") {
                    $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $_Vec_DetTit->vrf_femision)->format('Y/m/d');
                }

            }//Fin $_Vec_DetTit->val_scodigo


            if ($_Vec_DetTit->val_ctipo == '11') {
//
                $fPUC = Carbon::createFromFormat("Y/m/d", $VLFchPUC);
                if ($fPUC->gt($fvalor)) {
                    $ObjVal = Utils::FMBus_ValValores($_Vec_DetTit->val_scodigo, "", "");

                    if (!is_null($ObjVal)) {
                        $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $ObjVal->vrf_femision)->format('Y/m/d');
                    }

                    unset($ObjVal);

                }
            }

            /*-------------------------------------------------------------------------------------*/


            /*-------------------------------------------------------------------------------------*/

            if ($_Vec_DetTit->vrf_cbasecalculo != "") {
                switch ($_Vec_DetTit->vrf_cbasecalculo) {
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
                }
            } else {
                $VLDiasBaseCalc = 360;
            }


            /*-------------------------------------------------------------------------------------*/

            if ($VLFchPUC != "") {

                $VLDiasInt = Utils::diff360($VLFchPUC, $VLFechaValor, $VLDiasBaseCalc)['totaldays'];
//                dump("CODIGO $_Vec_DetTit->val_scodigo");
//                dump("FECHAs $VLFchPUC, $VLFechaValor");
//                dump("ISIN: $VLIsin");
//                dump("CUPON: $_Vec_DetTit->vrf_dtasa");
//                dump("DIAS: $VLDiasInt");


//                $VLFecha1 = Carbon::createFromFormat("Y/m/d", $VLFechaValor);
//                $VLFecha2 = Carbon::createFromFormat("Y/m/d", $VLFchPUC);
//
//                //                'Fecha Valor     Fch. UPC
//                $VLDiasInt = ($VLFecha1->day - $VLFecha2->day) + 30 * (($VLFecha1->month - $VLFecha2->month) + $VLDiasBaseCalc * ($VLFecha1->year - $VLFecha2->year));
                //$VLDiasInt = DAY(VLFecha1) - DAY(VLFecha2) + 30 * (MONTH(VLFecha1) - MONTH(VLFecha2)) + VLDiasBaseCalc * (YEAR(VLFecha1) - YEAR(VLFecha2))

            } else {
                $VLDiasInt = 0;
            }

//            dump("2: $VLDiasInt");

            /*-------------------------------------------------------------------------------------*/

            $VLPrecio_BPX = 0;

            if ($VLIsin != "") {
                if (count($VecBPX) > 0) {
                    foreach ($VecBPX as $item) {
                        if (trim(strtoupper($VLIsin)) == trim(strtoupper($item['prec_isin']))) {
                            if ($VLPrecio_BPX == 0) {
                                $VLPrecio_BPX = $item['prec_precio'];
                            }
                        }
                    }
                }
            }

            if ($VLPrecio_BPX == "") {
                //$VLPrecio_BPX = $VL_UltPrecioC;
            }
            /*-------------------------------------------------------------------------------------*/


            $VLCupon = $_Vec_DetTit->vrf_dtasa;

            $VLMonto1 = $VL_BonoSaldo * ($VLPrecio_BPX / 100);

            $VLMonto2 = $VL_BonoSaldo * ($VLCupon / 100) * ($VLDiasInt / $VLDiasBaseCalc);


//            ver ultimo precio

            if (is_null($VLMonto2) || $VLMonto2 == "")
                $VLMonto2 = 0;

            if ($VLMonto1 != 0) {
                $VLMonto3 = $VLMonto1 + $VLMonto2;
            } else {
                $VLMonto1 = 0;
                $VLMonto2 = 0;
                $VLMonto3 = 0;
            }

//            dump("========================================================================================");
//            dump("BONO : $_Vec_DetTit->val_scodigo");
//
//            dump("VLPrecio_BPX : $VLPrecio_BPX");
//            dump("VL_BonoSaldo : $VL_BonoSaldo");
//            dump(" VLMonto1 = $VL_BonoSaldo * ($VLPrecio_BPX / 100) = " . number_format($VLMonto1, 2));
//            dump(" VLMonto2 = ($VL_BonoSaldo * ($VLCupon / 100)) * $VLDiasInt / $VLDiasBaseCalc = " . number_format($VLMonto2, 2));
//            dump(" VLMonto3 = $VLMonto1 + $VLMonto2 = " . number_format($VLMonto3, 2));

            $VecTotal[1] += $VLMonto1;
            $VecTotal[2] += $VLMonto2;
            $VecTotal[3] += $VLMonto3;

        }

        return $VecTotal[3];
    }


    /**
     * @param $VLCodPortaf
     * @param $VLFechaValor
     * @return int
     */
    public static function VLSaldoAcciones($VLCodPortaf)
    {

        $VT_FechaV = "";
        $VLCodigos = [];
        $VecPosic = [];
        $VecTotal[1] = 0;
        $VecTotal[2] = 0;
        $VecTotal[3] = 0;

        $VLFechaValor = Carbon::now()->format('Y/m/d');

//        Busqueda de los codigos de los indices de los bonos
        $Obj_Posic = Utils::FMBus_ValTrans_AccionSaldos($VLCodPortaf, $VLFechaValor);
        $pp1 = 0;
        if ($Obj_Posic != null) {

            foreach ($Obj_Posic as $item) {

                if ($item->bono_saldo != 0) {

                    $VecPosic[$pp1] = strtoupper(trim($item->trv_svalor));

                    if ($pp1 == 0) {
                        $VLCodigos = "'" . $VecPosic[$pp1] . "'";
                    } else {
                        $VLCodigos = $VLCodigos . ", '" . $VecPosic[$pp1] . "'";
                    }
                    $pp1 = $pp1 + 1;
                }
            }//Fin del loop

        }//Fin de la verificaicon de la variable
        unset($Obj_Posic);

        if ($VLFechaValor != "") {
            $VT_FechaV = $VLFechaValor;
        }

        //Extrae los precios de la ultima ejecucion
        /**
         * Llenada de la variable $VecBPX
         */
        Utils::PLBus_BPX_Precios_Fecha($VT_FechaV, $VecBPX);

        $Vec_DetTit = Utils::FMBus_ValValores_IN($VLCodigos);

        if (!isset($Vec_DetTit) || count($Vec_DetTit) == 0)
            return 0;

        foreach ($Vec_DetTit as $_Vec_DetTit) {

            $VL_UltPrecioC = "";
            $VLIsin = "";
            $VL_BonoSaldo = "";
            $VLFchPUC = "";
            $VLDiasInt = "";
            $VLPrecio_BPX = "";
            $VLCupon = "";

            /**
             * Buscamos el ultimo precio de compra del titulo.
             */

            $Obj_UltPrecio = Utils::FMBus_Ult_Precio_Compra($VLCodPortaf, $_Vec_DetTit->val_scodigo, "C");
            if (!is_null($Obj_UltPrecio) && isset($Obj_UltPrecio->trv_dprecio)) {
                $VL_UltPrecioC = $Obj_UltPrecio->trv_dprecio;
            }


            if (empty($VL_UltPrecioC)) {

                $Obj_UltPrecio = Utils::FMBus_Ult_Precio_Compra($VLCodPortaf, $_Vec_DetTit->val_scodigo, "V");
                if (!is_null($Obj_UltPrecio) && isset($Obj_UltPrecio->trv_dprecio)) {
                    $VL_UltPrecioC = $Obj_UltPrecio->trv_dprecio;
                } else {
                    $VL_UltPrecioC = 0;
                }
            }
            unset($Obj_UltPrecio);


            /**
             * Buscamos el ISIN
             */
            $ObjAtribTit = Utils::FM_Atributos_Titulos($_Vec_DetTit->val_scodigo);
            if (!is_null($ObjAtribTit)) {
                foreach ($ObjAtribTit as $item) {
                    if ($item->clv_sval_atrib == "ISIN") {
                        $VLIsin = $item->clv_scalif;
                    } else {
                        $VLIsin = "";
                    }
                }
            }
            unset($ObjAtribTit);


            /**
             * Buscamos el saldo actual del titulo
             */
            $Obj_BonoSaldo = Utils::FMBus_Saldo_Bonos($VLCodPortaf, $_Vec_DetTit->val_scodigo, $VLFechaValor);

            if (!is_null($Obj_BonoSaldo)) {
                $VL_BonoSaldo = $Obj_BonoSaldo[0]->bono_saldo;
            }
            unset($Obj_BonoSaldo);


            /**
             * Buscamos las fechas de pago de cupon del titulo.
             */

            $fvalor = Carbon::createFromFormat("Y/m/d", $VLFechaValor);

            /*-------------------------------------------------------------------------------------*/
            $VecTit = [];
            if ($_Vec_DetTit->val_scodigo != "") {

                $ObjTit = Utils::FMBus_Val_Eventos($_Vec_DetTit->val_scodigo);
                if (!is_null($ObjTit)) {
                    //Preparando el vector de datos
                    foreach ($ObjTit as $evento) {
                        $VecTit[] = [
                            'eve_fpago' => Carbon::createFromFormat("Y-m-d H:i:s", $evento->eve_fpago)->format('Y/m/d'),
                            'eve_dtasa_interes' => $evento->eve_dtasa_interes
                        ];
                    }

                    for ($aa1 = 0; $aa1 < count($VecTit); $aa1++) {
//                    Si la fecha del pago es mayor a la fecha valor de la consulta

                        $fevento = Carbon::createFromFormat("Y/m/d", $VecTit[$aa1]['eve_fpago']);

                        if ($fevento->gt($fvalor)) {
                            if ($aa1 > 0) {
                                $VLFchPUC = $VecTit[$aa1 - 1]['eve_fpago'];
                            } else {
                                $VLFchPUC = $VecTit[$aa1]['eve_fpago'];
                            }
                            break;
                        } else {
                            $VLFchPUC = $VecTit[$aa1]['eve_fpago'];
                        }
                    }//Fin fel FOR
                } else {
                    try {
                        $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $_Vec_DetTit->vrf_femision)->format('Y/m/d');
                    } catch (\Exception $e) {
                    }
                }
                unset($ObjTit);

                if ($VLFchPUC == "") {
                    try {
                        $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $_Vec_DetTit->vrf_femision)->format('Y/m/d');
                    } catch (\Exception $e) {
                    }
                }

            }//Fin $_Vec_DetTit->val_scodigo


            if ($_Vec_DetTit->val_ctipo == '11') {
//
                $fPUC = Carbon::createFromFormat("Y/m/d", $VLFchPUC);
                if ($fPUC->gt($fvalor)) {
                    $ObjVal = Utils::FMBus_ValValores($_Vec_DetTit->val_scodigo, "", "");

                    if (!is_null($ObjVal)) {
                        $VLFchPUC = Carbon::createFromFormat("Y-m-d H:i:s", $ObjVal->vrf_femision)->format('Y/m/d');
                    }

                    unset($ObjVal);

                }
            }

            /*-------------------------------------------------------------------------------------*/


            /*-------------------------------------------------------------------------------------*/

            if ($_Vec_DetTit->vrf_cbasecalculo != "") {
                switch ($_Vec_DetTit->vrf_cbasecalculo) {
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
                }
            } else {
                $VLDiasBaseCalc = 360;
            }


            /*-------------------------------------------------------------------------------------*/

            if ($VLFchPUC != "") {

                $VLFecha1 = Carbon::createFromFormat("Y/m/d", $VLFechaValor);
                $VLFecha2 = Carbon::createFromFormat("Y/m/d", $VLFchPUC);

                //                'Fecha Valor     Fch. UPC
                $VLDiasInt = ($VLFecha1->day - $VLFecha2->day) + 30 * (($VLFecha1->month - $VLFecha2->month) + $VLDiasBaseCalc * ($VLFecha1->year - $VLFecha2->year));

            } else {
                $VLDiasInt = 0;
            }


            /*-------------------------------------------------------------------------------------*/

            $VLPrecio_BPX = 0;

            if ($VLIsin != "") {
                if (count($VecBPX) > 0) {
                    foreach ($VecBPX as $item) {
                        if (trim(strtoupper($VLIsin)) == trim(strtoupper($item['prec_isin']))) {
                            if ($VLPrecio_BPX == 0) {
                                $VLPrecio_BPX = $item['prec_precio'];
                            }
                        }
                    }
                }
            }

            if ($VLPrecio_BPX == 0) {
                $VLPrecio_BPX = $VL_UltPrecioC;
            }
            /*-------------------------------------------------------------------------------------*/


            $VLCupon = $_Vec_DetTit->vrf_dtasa;

            $VLMonto1 = $VL_BonoSaldo * $VLPrecio_BPX;

            $VLMonto2 = ($VL_BonoSaldo * $VLCupon) * $VLDiasInt / $VLDiasBaseCalc;


//            ver ultimo precio

            if (is_null($VLMonto2) || $VLMonto2 == "")
                $VLMonto2 = 0;

            if ($VLMonto1 != 0) {
                $VLMonto3 = $VLMonto1 + $VLMonto2;
            } else {
                $VLMonto1 = 0;
                $VLMonto2 = 0;
                $VLMonto3 = 0;
            }


            $VecTotal[1] += $VLMonto1;
            $VecTotal[2] += $VLMonto2;
            $VecTotal[3] += $VLMonto3;

        }

        return $VecTotal[3];
    }


    /**
     * @param $cta_cpersona_cliente
     * @param $cta_ccuenta
     */
    public static function FM_ITT_Datos_Cliente_Cart($cta_cpersona_cliente, $cta_ccuenta)
    {
        $VLStr_Pers = "";
        $VLStr_Pers = $VLStr_Pers . " SELECT adm_carteras.car_icliente, adm_carteras.car_inumero, adm_carteras.car_stp_cartera, adm_carteras.car_sdiv_base, per_personas.*, mail_buzon, car_cb_cliente, car_cb_cuenta ";
        $VLStr_Pers = $VLStr_Pers . "   FROM adm_carteras, per_personas ";
        $VLStr_Pers = $VLStr_Pers . "   LEFT JOIN cmu_correos ON mail_cli_cod = per_icodigo ";
        $VLStr_Pers = $VLStr_Pers . "  WHERE adm_carteras.car_icliente = per_icodigo ";
        $VLStr_Pers = $VLStr_Pers . "    AND adm_carteras.car_cb_cliente = " . $cta_cpersona_cliente;

        if (!empty($cta_ccuenta)) {
            $VLStr_Pers = $VLStr_Pers . "    AND adm_carteras.car_cb_cuenta  = '$cta_ccuenta' ";
        }

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_Pers);

        return isset($data[0]) ? $data[0] : null;

    }


    /**
     * @param $VT_Cta_Cod
     * @param $VTCod_Cli
     * @param $VTCuenta
     * @return array|null
     */
    public static function FMBus_CB_Clientes($VT_Cta_Cod = "", $VTCod_Cli = "", $VTCuenta = "")
    {

        $VLStr_CBCli = "";
        $VLStr_CBCli = $VLStr_CBCli . " SELECT *";
        $VLStr_CBCli = $VLStr_CBCli . "   FROM cmu_clientes_cuentas";
        $VLStr_CBCli = $VLStr_CBCli . "  WHERE cta_cod >= 1 ";

        if (!empty($VT_Cta_Cod))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_cod = " . $VT_Cta_Cod;
        if (!empty($VTCod_Cli))
            $VLStr_CBCli = $VLStr_CBCli . "    AND  cta_cpersona_cliente = " . $VTCod_Cli;
        if (!empty($VTCuenta))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_ccuenta = '$VTCuenta' ";

        $VLStr_CBCli = $VLStr_CBCli . "  ORDER BY cta_nombrecuenta";

        $data = DB::connection('Quadrahosting_sqlserver')->select($VLStr_CBCli);

        return isset($data) ? $data : null;
    }

    /**
     * @param string $VTCod_Cli
     * @param string $VTCuenta
     * @param string $VT_Order
     * @param string $VT_Sentido
     * @param string $VT_Cta_Cod
     * @return array
     */
    public static function FMBus_CB_Clientes_All($VTCod_Cli = "", $VTCuenta = "", $VT_Order = "", $VT_Sentido = "", $VT_Cta_Cod = "")
    {
        $VLStr_CBCli = "";
        $VLStr_CBCli = $VLStr_CBCli . "SELECT cta_cod, cta_cpersona_cliente, cta_nombrecuenta, saldomonedacuenta, cta_ccuenta, cta_moneda ";
        $VLStr_CBCli = $VLStr_CBCli . "   FROM cmu_clientes_cuentas a ";
        $VLStr_CBCli = $VLStr_CBCli . "   LEFT JOIN TSALDOS b ON b.CPERSONA_CLIENTE = a.cta_cpersona_cliente AND b.CCUENTA = cta_ccuenta ";
        $VLStr_CBCli = $VLStr_CBCli . "  WHERE cta_cod >= 1 ";

        if (!empty($VTCod_Cli))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_cpersona_cliente = $VTCod_Cli";

        if (!empty($VTCuenta))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_ccuenta = $VTCuenta";

        if (!empty($VT_Cta_Cod))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_cod = $VT_Cta_Cod";

        if (!empty($VT_Sentido))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_cpersona_cliente = $VT_Sentido";

        if (!empty($VT_Cta_Cod))
            $VLStr_CBCli = $VLStr_CBCli . "    AND cta_cpersona_cliente = $VT_Cta_Cod";

        if (empty($VT_Order))
            $VT_Order = "cta_nombrecuenta";

        if (empty($VT_Sentido))
            $VT_Sentido = "ASC";


        $VLStr_CBCli = $VLStr_CBCli . "  ORDER BY $VT_Order  $VT_Sentido";

        $data = DB::connection('Quadrahosting_sqlserver')->select($VLStr_CBCli);

        return isset($data) ? $data : null;

    }

    /**
     *
     * @param string $VTCod
     * @param string $VT_Login
     * @param string $VTCod_Cli
     * @return array|null
     */
    public static function FMBus_CB_Acceso($VTCod = "", $VT_Login = "", $VTCod_Cli = "")
    {

        if (!empty($VT_Login) || !empty($VTCod_Cli)) {

            $VLCB_Acceso = "";
            $VLCB_Acceso = $VLCB_Acceso . " SELECT a.* , b.* ";
            $VLCB_Acceso = $VLCB_Acceso . "   FROM cmu_clientes_acceso a ";
            $VLCB_Acceso = $VLCB_Acceso . "   LEFT JOIN cmu_clientes_cuentas b ON a.acceso_cod_cli = b.cta_cpersona_cliente ";
            $VLCB_Acceso = $VLCB_Acceso . "  WHERE acceso_cod >= 1 ";
            $VLCB_Acceso = $VLCB_Acceso . "    AND acceso_cta = cta_ccuenta ";

            if (!empty($VTCod))
                $VLCB_Acceso = $VLCB_Acceso . " AND acceso_cod = $VTCod";

            if (!empty($VT_Login))
                $VLCB_Acceso = $VLCB_Acceso . " AND acceso_login = '$VT_Login'";

            if (!empty($VTCod_Cli))
                $VLCB_Acceso = $VLCB_Acceso . " AND acceso_cod_cli = $VTCod_Cli";


            $VLCB_Acceso = $VLCB_Acceso . " ORDER BY acceso_cod";

            $data = DB::connection('Quadrahosting_sqlserver')->select($VLCB_Acceso);

            return $data[0];
        } else {
            return null;
        }


    }

    /**
     * @param $VTCod_Cliente
     * @return int
     */
    public static function FMBus_Cant_Cuentas($VTCod_Cliente)
    {
        if (!empty($VTCod_Cliente)) {

            $VLStr_CBCli = "";
            $VLStr_CBCli = $VLStr_CBCli . " SELECT cta_cpersona_cliente, COUNT(*) As cant_cuentas ";
            $VLStr_CBCli = $VLStr_CBCli . "   FROM cmu_clientes_cuentas ";
            $VLStr_CBCli = $VLStr_CBCli . "  WHERE cta_cpersona_cliente = $VTCod_Cliente";
            $VLStr_CBCli = $VLStr_CBCli . "  GROUP BY cta_cpersona_cliente ";

            $data = DB::connection('Quadrahosting_sqlserver')->select($VLStr_CBCli);

            return $data[0]->cant_cuentas;
        } else {
            return 0;
        }
    }

    /**
     * @param string $VT_SValor
     * @return array|null
     */
    public static function FMBus_Val_Eventos($VT_SValor = "")
    {
        $VLStr_ValEventos = "";
        $VLStr_ValEventos = $VLStr_ValEventos . " SELECT *";
        $VLStr_ValEventos = $VLStr_ValEventos . "   FROM val_eventos";

        if ($VT_SValor != "")
            $VLStr_ValEventos = $VLStr_ValEventos . " WHERE eve_svalor = '$VT_SValor' ";

        $VLStr_ValEventos = $VLStr_ValEventos . " ORDER BY eve_id ASC";

        $rows = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValEventos);

        return isset($rows) ? $rows : null;
    }

    /**
     * @param $date1
     * @param $date2
     * @param $base
     * @return array
     */
    public static function diff360($date1, $date2, $base)
    {
        $date1 = new DateTime($date1);
        $date2 = new DateTime($date2);
        $diff = $date1->diff($date2);
        $days = ($date2->format('d') + 30 - $date1->format('d')) % 30;
        return array(
            "y" => $diff->y,
            "m" => $diff->m,
            "d" => $days,
            "totaldays" => $diff->y * $base + $diff->m * 30 + $days
        );
    }


    /**
     * tbl_admin_carteras / FMBus_Cartera_Detalles
     * tablas adm_carteras, per_personas, adm_tipos_cartera
     *
     * @param $VT_iNumero
     * @return array|null
     */
    public static function FMBus_Cartera_Detalles($VT_iNumero)
    {
        $VLStr_AdmCart = "";
        $VLStr_AdmCart = $VLStr_AdmCart . " SELECT  adm_carteras.car_inumero,       adm_carteras.car_fapertura, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_stp_cartera,   adm_carteras.car_icliente, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_sdiv_base,     adm_carteras.car_igerente, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_snum_contrato, adm_carteras.car_dmargen_per, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_ctp_especial,  adm_carteras.car_cvalores_rv, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_cfinanzas,     adm_carteras.car_cdivisas, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_cvalores_rf,   adm_carteras.car_ccosto_rv, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_ccosto_rf,     adm_carteras.car_ccosto_div, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_cestado,       adm_carteras.car_dvalor_neto, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_dmargen_act,   adm_carteras.car_fcalculo, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_ifirmas_a,     adm_carteras.car_ifirmas_b, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_snotas,        adm_carteras.car_scontable, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         per_personas.per_sncorto,       adm_tipos_cartera.tpc_cmargen, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_smodelo,       adm_carteras.car_comad_ind, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_tipos_cartera.tpc_cmodelo,  adm_carteras.car_ibloqueador, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_fbloqueo,      adm_carteras.car_scausa_bloq,  ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_tipos_cartera.tpc_sdescripcion, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_cb_cliente, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_carteras.car_cb_cuenta ";

        $VLStr_AdmCart = $VLStr_AdmCart . "   FROM  adm_carteras, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         per_personas, ";
        $VLStr_AdmCart = $VLStr_AdmCart . "         adm_tipos_cartera ";
        $VLStr_AdmCart = $VLStr_AdmCart . "  WHERE  ( per_personas.per_icodigo = adm_carteras.car_icliente )  ";
        $VLStr_AdmCart = $VLStr_AdmCart . "    AND  ( adm_tipos_cartera.tpc_scodigo = adm_carteras.car_stp_cartera )  ";
        $VLStr_AdmCart = $VLStr_AdmCart . "    AND  ( ( adm_carteras.car_inumero = $VT_iNumero ) ) ";
        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_AdmCart);

        return (isset($data)) ? $data : null;
    }

    /**
     * Busca la informacion del los bonos
     *
     * @param $VTCod
     * @param $VT_Valor
     * @return array|null
     */
    public static function FMBus_Bonos($VTCod = "", $VT_Valor = "")
    {
        $VLStr_Bonos = "";
        $VLStr_Bonos = $VLStr_Bonos . " SELECT *";
        $VLStr_Bonos = $VLStr_Bonos . "   FROM cmu_bonos";
        $VLStr_Bonos = $VLStr_Bonos . "  WHERE bono_cod >= 1 ";

        if (!empty($VTCod))
            $VLStr_Bonos = $VLStr_Bonos . "    AND bono_cod = $VTCod";

        if (!empty($VT_Valor))
            $VLStr_Bonos = $VLStr_Bonos . "    AND bono_valor = '$VT_Valor' ";

        $VLStr_Bonos = $VLStr_Bonos . "  ORDER BY bono_cod";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_Bonos);

        return (isset($data)) ? $data : null;
    }

    /**
     * @param $VTCod_PI
     * @return string
     */
    public static function FM_Des_Pagos_Interes($VTCod_PI)
    {
        $VLDes = "";
        switch ($VTCod_PI) {
            case "1":
                $VLDes = "Monthly";
                break;
            case "2":
                $VLDes = "Bimonthly";
                break;
            case "3":
                $VLDes = "Quarterly";
                break;
            case "4":
                $VLDes = "Quarterly";
                break;
            case "6":
                $VLDes = "Biannual";
                break;
            case "A":
                $VLDes = "Annual";
                break;
            case "V":
                $VLDes = "Expiration";
                break;
            case "0":
                $VLDes = "Zero Coupon";
                break;
            case "X":
                $VLDes = "91 days";
                break;
            case "Y":
                $VLDes = "182 days";
                break;
            case "Z":
                $VLDes = "364 days";
                break;
        }
        return $VLDes;
    }

    /**
     * @param $VT_iNumOper
     * @param $VT_Cod_Cart
     * @return array|null
     */
    public static function FMBus_Val_Operacion($VT_iNumOper, $VT_Cod_Cart)
    {
        $VLStr_ValOper = "";
        $VLStr_ValOper = $VLStr_ValOper . " SELECT *";
        $VLStr_ValOper = $VLStr_ValOper . "   FROM val_operacion ";
        $VLStr_ValOper = $VLStr_ValOper . "  WHERE opv_inumop = $VT_iNumOper";
        $VLStr_ValOper = $VLStr_ValOper . "    AND (opv_icomprador = $VT_Cod_Cart OR opv_ivendedor = $VT_Cod_Cart) ";
        $VLStr_ValOper = $VLStr_ValOper . "  ORDER BY opv_inumop ASC";


        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValOper);

        return (isset($data)) ? $data : null;

    }

    /**
     * @param $VT_iNumOper
     * @return array|null
     */
    public static function FMBus_Val_Transaccion($VT_iNumOper)
    {
        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT *, per_personas.per_sncorto";
        $VLStr_ValTrans = $VLStr_ValTrans . "   FROM val_transaccion , adm_carteras, per_personas ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  WHERE per_personas.per_icodigo = adm_carteras.car_icliente ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND adm_carteras.car_inumero = val_transaccion.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . "    AND val_transaccion.trv_inumopv = $VT_iNumOper";


        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValTrans);

        return (isset($data)) ? $data : null;
    }

    /**
     * @param string $VT_SCodigo
     * @return array|null
     */
    public static function FMBus_Val_Valores($VT_SCodigo = "")
    {
        $VLStr_ValValores = "";
        $VLStr_ValValores = $VLStr_ValValores . " SELECT val_stipo_val, val_scodigo, val_sdescripcion, val_sdiv_emision, val_ctipo, vrf_femision, vrf_fvencimiento ";
        $VLStr_ValValores = $VLStr_ValValores . "   FROM val_valores ";

        if (!empty($VT_SCodigo))
            $VLStr_ValValores = $VLStr_ValValores . "  WHERE val_scodigo = '$VT_SCodigo' ";

        $VLStr_ValValores = $VLStr_ValValores . "  ORDER BY val_scodigo ASC ";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValValores);

        return (isset($data)) ? $data : null;
    }

    /**
     * @param string $VT_SCod
     * @return array|null
     */
    public static function FMBus_Adm_Tipos_Cartera($VT_SCod = "")
    {
        $VLStr_AdmTiposCart = "";
        $VLStr_AdmTiposCart = $VLStr_AdmTiposCart . " SELECT *";
        $VLStr_AdmTiposCart = $VLStr_AdmTiposCart . "   FROM adm_tipos_cartera";

        if (!empty($VT_SCod))
            $VLStr_AdmTiposCart = $VLStr_AdmTiposCart . "  WHERE tpc_scodigo = '$VT_SCod' ";

        $VLStr_AdmTiposCart = $VLStr_AdmTiposCart . "  ORDER BY tpc_scodigo ASC ";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_AdmTiposCart);

        return (isset($data)) ? $data : null;
    }

    /**
     * @param string $VTCod_Cli
     * @param string $VTDes_Cli
     * @param string $VTLetraC
     * @return array|null
     */
    public static function FMBus_Oper_Cartera_Clientes($VTCod_Cli = "", $VTDes_Cli = "", $VTLetraC = "")
    {
        $VLStr_AdmCart = "";
        $VLStr_AdmCart = $VLStr_AdmCart . " SELECT adm_carteras.car_inumero, adm_carteras.car_stp_cartera, adm_carteras.car_icliente, adm_carteras.car_sdiv_base, per_personas.per_sncorto, adm_carteras.car_snotas, per_personas.per_sid_pais, adm_carteras.car_icliente, adm_carteras.car_snum_contrato ";
        $VLStr_AdmCart = $VLStr_AdmCart . "   FROM adm_carteras, per_personas ";
        $VLStr_AdmCart = $VLStr_AdmCart . "  WHERE (( per_personas.per_icodigo = adm_carteras.car_icliente )) ";
        $VLStr_AdmCart = $VLStr_AdmCart . "   AND car_stp_cartera IN ('CL02','EXT','EXT1','PIC1','T001') ";
        $VLStr_AdmCart = $VLStr_AdmCart . "   AND ((per_iresp_relac in (select cla_ipersona from per_atributos where cla_satributo='TIPOGE' and cla_svalor in ('10','07','06','05','04','03','02','01') )) ";
        $VLStr_AdmCart = $VLStr_AdmCart . "    OR (car_igerente in (select cla_ipersona from per_atributos where cla_satributo='TIPOGE' and cla_svalor in ('10','07','06','05','04','03','02','01') ))) ";
        // ---;
        if (trim($VTCod_Cli) != "") {

            $VLStr_AdmCart = $VLStr_AdmCart . " AND adm_carteras.car_inumero like '%" . trim($VTCod_Cli) . "%'";
        };
        // ---;
        if (trim($VTCod_Cli) != "") {

            if (trim($VTLetraC) == "1") {

                $VLStr_AdmCart = $VLStr_AdmCart . " AND per_personas.per_sncorto like '" . trim($VTDes_Cli) . "%' ";
            } else {

                $VLStr_AdmCart = $VLStr_AdmCart . " AND per_personas.per_sncorto like '%" . trim($VTDes_Cli) . "%' ";
            };

        };
        // ---;
        $VLStr_AdmCart = $VLStr_AdmCart . " ORDER BY per_personas.per_sncorto";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_AdmCart);

        return (isset($data)) ? $data : null;
    }

    /**
     * @param string $iMonth
     * @param string $iYear
     * @return string
     */
    public static function FM_Ultimo_DiaDeMes($iMonth = "", $iYear = "")
    {
        return Carbon::createFromFormat('m Y', "$iMonth $iYear")->endOfMonth()->format('d');
    }

    /**
     * @param string $VLCodOper
     */
    public static function FMBus_DealTicket_Interm_Oper($VT_NumOper = "")
    {
        if (empty($VT_NumOper))
            return null;

        $VLStr_ValOper = "";
        $VLStr_ValOper = $VLStr_ValOper . " SELECT  per_nombres_a.per_icodigo,        adm_carteras_a.car_inumero,       adm_carteras_a.car_stp_cartera, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_inumop,         val_operacion.opv_snumopm,        val_operacion.opv_foperacion, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_fvalor,         val_operacion.opv_dcantidad,      val_operacion.opv_dprecio, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_mint_vencidos,  val_neto_transac.trv_monto_neto,  val_valores.val_scodigo, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_valores.val_sdescripcion,     val_valores.val_sdiv_emision,     val_valores.val_iemisor, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_valores.vrf_femision,         val_valores.vrf_fvencimiento,     val_valores.vrf_cbasecalculo, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_mbruto,         val_operacion.opv_dmonto2,        val_operacion.opv_dmonto5, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_dmonto6,        adm_carteras_b.car_inumero,       adm_carteras_b.car_stp_cartera, ";
        $VLStr_ValOper = $VLStr_ValOper . "         per_nombres_b.per_sncorto,        per_nombres_b.per_icodigo,        per_nombres_a.per_sncorto, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_fecha5,         val_operacion.opv_suid,           val_operacion.opv_svalor, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_neto_transac.trv_inumero,     val_valores.vrf_ctpamortizac,     val_valores.vrf_cinteres, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_valores.vrf_dtasa,            val_valores.vrf_cfrecuencia,      val_operacion.opv_ireg_emisor, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_operacion.opv_dmonto3,        val_operacion.opv_dmonto4,        per_nombres_c.per_sncorto,";
        $VLStr_ValOper = $VLStr_ValOper . "         val_neto_transac.trv_monto_bruto, val_operacion.opv_dmonto1,        clv_sval_atrib, clv_scalif ";
        $VLStr_ValOper = $VLStr_ValOper . "   FROM  adm_carteras adm_carteras_a, per_nombres per_nombres_a, val_operacion, ";
        $VLStr_ValOper = $VLStr_ValOper . "         val_valores,                 val_atributos,             val_neto_transac, ";
        $VLStr_ValOper = $VLStr_ValOper . "         adm_carteras adm_carteras_b, per_nombres per_nombres_b, per_nombres per_nombres_c ";
        $VLStr_ValOper = $VLStr_ValOper . " WHERE ( val_valores.val_scodigo = val_operacion.opv_svalor ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( per_nombres_a.per_icodigo = adm_carteras_a.car_icliente ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( per_nombres_b.per_icodigo = adm_carteras_b.car_icliente ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( val_neto_transac.trv_inumopv = val_operacion.opv_inumop ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( adm_carteras_a.car_inumero = val_operacion.opv_icomprador ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( val_operacion.opv_ivendedor = val_neto_transac.trv_icartera ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( val_operacion.opv_ivendedor = adm_carteras_b.car_inumero ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( adm_carteras_b.car_icliente = per_nombres_b.per_icodigo ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND ( per_nombres_c.per_icodigo = val_valores.val_iemisor ) ";
        //  $'VLStr_ValOper = $VLStr_ValOper . "   AND ( ( val_operacion.opv_stp_tran in ('IRF$','IRFB','IRFE', 'IRFM','RFI$','IBI$', 'IBIG', 'RFIG', 'INRC', 'IRFG') ) ) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND (val_operacion.opv_inumop = $VT_NumOper) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND (val_atributos.clv_svalor= val_operacion.opv_svalor) ";
        $VLStr_ValOper = $VLStr_ValOper . "   AND (clv_satributo = 'codigo') ";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_ValOper);

        return (isset($data)) ? $data : null;

    }

    public static function FMBus_Divisas($VTCod_Div)
    {

        $VLStr_Divisas = "";
        $VLStr_Divisas = $VLStr_Divisas . " SELECT *";
        $VLStr_Divisas = $VLStr_Divisas . " FROM div_divisas";

        if (!empty($VTCod_Div))
            $VLStr_Divisas = $VLStr_Divisas . " WHERE div_scodigo = '$VTCod_Div' ";

        $VLStr_Divisas = $VLStr_Divisas . " ORDER BY div_snombre";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_Divisas);

        return (isset($data)) ? $data : null;
    }

    public static function FM_BusCod_Tipos_Transac($VT_Codigo)
    {
        $Str_TTR = "";
        $Str_TTR = $Str_TTR . " SELECT *";
        $Str_TTR = $Str_TTR . "   FROM trn_tipos_transac";
        $Str_TTR = $Str_TTR . "  WHERE ttr_scodigo = '$VT_Codigo' ";

        $data = DB::connection('FMBus_Generico_ITT')->select($Str_TTR);

        return (isset($data)) ? $data : null;

    }


    public static function FMBus_Feriados($VTCod_Fer, $VT_Fecha, $VT_Pais, $VT_Anio)
    {

        $VLStr_Feriados = "";
        $VLStr_Feriados = $VLStr_Feriados . " SELECT *";
        $VLStr_Feriados = $VLStr_Feriados . "   FROM cmu_feriados";
        $VLStr_Feriados = $VLStr_Feriados . "  WHERE fer_cod >= 1 ";

        if (!empty($VTCod_Fer))
            $VLStr_Feriados = $VLStr_Feriados . "    AND fer_cod = $VTCod_Fer";

        if (!empty($VT_Fecha))
            $VLStr_Feriados = $VLStr_Feriados . "    AND fer_fch = $VT_Fecha";

        if (!empty($VT_Pais))
            $VLStr_Feriados = $VLStr_Feriados . "    AND fer_pais = $VT_Pais";

        if (!empty($VT_Anio))
            $VLStr_Feriados = $VLStr_Feriados . "    AND AND YEAR(fer_fch) = $VT_Anio";

        $VLStr_Feriados = $VLStr_Feriados . "  ORDER BY fer_pais, fer_fch";

        $data = DB::connection('FMBus_Generico_ITT')->select($VLStr_Feriados);

        return (isset($data)) ? $data : null;


    }

    public static function Promedio($monto = 0)
    {
        $i = 0;
        $result = "";
        /**
         * 1 .- Cifras BAJAS
         */
        if (($monto >= 10) && ($monto <= 39)) {
            $i = 2;
            $result = "cifras bajas";
        }

        if (($monto >= 100) && ($monto <= 399)) {
            $i = 3;
            $result = "cifras bajas";
        }

        if (($monto >= 1000) && ($monto <= 3999)) {
            $i = 4;
            $result = "cifras bajas";
        }

        if (($monto >= 10000) && ($monto <= 39999)) {
            $i = 5;
            $result = "cifras bajas";
        }

        if (($monto >= 100000) && ($monto <= 400999.99)) {
            $i = 6;
            $result = "cifras bajas";
        }

        if (($monto >= 1000000) && ($monto <= 4000999.99)) {
            $i = 7;
            $result = "cifras bajas";
        }

        if (($monto >= 10000000) && ($monto <= 40000999.99)) {
            $i = 8;
            $result = "cifras bajas";
        }


        /**
         * 1 .- Cifras MEDIAS
         */
        if (($monto >= 40) && ($monto <= 69)) {
            $i = 2;
            $result = "cifras medias";
        }

        if (($monto >= 400) && ($monto <= 699)) {
            $i = 3;
            $result = "cifras medias";
        }

        if (($monto >= 4000) && ($monto <= 6999)) {
            $i = 4;
            $result = "cifras medias";
        }

        if (($monto >= 40000) && ($monto <= 69999)) {
            $i = 5;
            $result = "cifras medias";
        }

        if (($monto >= 401000) && ($monto <= 600999.99)) {
            $i = 6;
            $result = "cifras medias";
        }

        if (($monto >= 4001000) && ($monto <= 6000999.99)) {
            $i = 7;
            $result = "cifras medias";
        }

        if (($monto >= 40001000) && ($monto <= 60000999.99)) {
            $i = 8;
            $result = "cifras medias";
        }


        /**
         * 1 .- Cifras ALTAS
         */

        if (($monto >= 70) && ($monto <= 99)) {
            $i = 2;
            $result = "cifras altas";
        }

        if (($monto >= 700) && ($monto <= 999)) {
            $i = 3;
            $result = "cifras altas";
        }

        if (($monto >= 7000) && ($monto <= 9999)) {
            $i = 4;
            $result = "cifras altas";
        }

        if (($monto >= 70000) && ($monto <= 99999)) {
            $i = 5;
            $result = "cifras altas";
        }

        if (($monto >= 601000) && ($monto <= 999000)) {
            $i = 6;
            $result = "cifras altas";
        }

        if (($monto >= 6001000) && ($monto <= 9990000)) {
            $i = 7;
            $result = "cifras altas";
        }

        if (($monto >= 60001000) && ($monto <= 99900000)) {
            $i = 8;
            $result = "cifras altas";
        }
        return "$i $result";
    }


    public static function FM_Portafolio_Custodia($VT_iCartera = "", $VT_Titulo = "")
    {

        if (!empty($VT_iCartera)) {

            $VLStr_AdmCustodia = "";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . " SELECT  adm_custodia.cuv_icartera,    adm_custodia.cuv_svalor, ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "         adm_custodia.cuv_icustodio,   adm_custodia.cuv_fult_cierre, ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "         adm_custodia.cuv_frecalculo,  adm_custodia.cuv_ctipo_costo, ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "         adm_custodia.cuv_fult_mov,    adm_custodia.cuv_dinventario, ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "         adm_custodia.cuv_ddisponible, nombre_titular, ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "         val_sdescripcion,             val_sdiv_emision, val_ctipo ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "   FROM  adm_custodia, cus_cuentas_custodia, val_valores ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "  WHERE  cus_icuenta = cuv_icustodio ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "    AND  ( adm_custodia.cuv_icartera = $VT_iCartera ) ";
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "    AND  val_scodigo = cuv_svalor ";


            if (!empty($VT_Titulo)) {
                $VLStr_AdmCustodia = $VLStr_AdmCustodia . "    AND  cuv_svalor = '" . trim($VT_Titulo) . "' ";

            }
            $VLStr_AdmCustodia = $VLStr_AdmCustodia . "  ORDER BY val_sdescripcion ";

            return DB::connection('Quadrahosting_sqlserver')->select($VLStr_AdmCustodia);
        }
        return false;
    }


    public static function FMBus_Saldos_Custodios($VT_Cartera = "", $VT_Tipo = "", $trv_icustodio = "")
    {


        $VLStr_ValTrans = "";
        $VLStr_ValTrans = $VLStr_ValTrans . " SELECT d.per_sncorto, a.trv_icartera, a.trv_svalor, b.val_sdiv_emision, b.val_sdescripcion, ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion b ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE b.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_svalor = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND a.trv_icustodio = b.trv_icustodio ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND b.trv_stipogen = 'C' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " - ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ( ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	  FROM val_transaccion c ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	 WHERE c.trv_icartera = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_svalor = a.trv_svalor ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND a.trv_icustodio = c.trv_icustodio ";
        $VLStr_ValTrans = $VLStr_ValTrans . " 	   AND c.trv_stipogen = 'V' ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ) as bono_saldo, trv_icustodio, b.val_ctipo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "  FROM val_transaccion a, val_valores b, adm_carteras c, per_personas d ";
        $VLStr_ValTrans = $VLStr_ValTrans . " WHERE a.trv_svalor = b.val_scodigo ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND c.car_inumero = a.trv_icartera ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND d.per_icodigo = c.car_icliente ";
        $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_icartera > 1 ";

        if (!empty(trim($VT_Cartera))) {
            $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_icartera = " . $VT_Cartera;
        }

        if (!empty(trim($VT_Tipo))) {
            $VLStr_ValTrans = $VLStr_ValTrans . "   AND b.val_ctipo = '" . $VT_Tipo . "' ";
        }

        if (!empty(trim($trv_icustodio))) {
            $VLStr_ValTrans = $VLStr_ValTrans . "   AND a.trv_icustodio = '" . $trv_icustodio . "' ";
        }

        $VLStr_ValTrans = $VLStr_ValTrans . " GROUP BY a.trv_icartera, a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, trv_icustodio, b.val_ctipo, d.per_sncorto ";
        $VLStr_ValTrans = $VLStr_ValTrans . " ORDER BY a.trv_svalor ";

        return DB::connection('Quadrahosting_sqlserver')->select($VLStr_ValTrans);

    }

    public static function FMBus_Saldos_Custodios2($trv_icustodio = "")
    {

        $sqlStr = "";
        $sqlStr = $sqlStr . " SELECT a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, trv_icustodio, b.val_ctipo, ";
        $sqlStr = $sqlStr . " ( ";
        $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(b.trv_dcantidad),0) ";
        $sqlStr = $sqlStr . " 	  FROM val_transaccion b ";
        $sqlStr = $sqlStr . " 	 WHERE b.trv_svalor = a.trv_svalor ";
        $sqlStr = $sqlStr . " 	   AND a.trv_icustodio = b.trv_icustodio ";
        $sqlStr = $sqlStr . " 	   AND b.trv_stipogen = 'C' ";
        $sqlStr = $sqlStr . " ) ";
        $sqlStr = $sqlStr . " - ";
        $sqlStr = $sqlStr . " ( ";
        $sqlStr = $sqlStr . " 	SELECT ISNULL(SUM(c.trv_dcantidad),0) ";
        $sqlStr = $sqlStr . " 	  FROM val_transaccion c ";
        $sqlStr = $sqlStr . " 	 WHERE c.trv_svalor = a.trv_svalor ";
        $sqlStr = $sqlStr . " 	   AND a.trv_icustodio = c.trv_icustodio ";
        $sqlStr = $sqlStr . " 	   AND c.trv_stipogen = 'V' ";
        $sqlStr = $sqlStr . " ) as bono_saldo ";
        $sqlStr = $sqlStr . "  FROM val_transaccion a, val_valores b ";
        $sqlStr = $sqlStr . " WHERE a.trv_svalor = b.val_scodigo ";
        $sqlStr = $sqlStr . "   AND a.trv_icartera > 1 ";
        $sqlStr = $sqlStr . " GROUP BY a.trv_svalor, b.val_sdescripcion, b.val_sdiv_emision, trv_icustodio, b.val_ctipo ";
        $sqlStr = $sqlStr . " ORDER BY a.trv_svalor ";

        if (!empty(trim($trv_icustodio))) {
            $sqlStr = $sqlStr . "   AND a.trv_icustodio = '" . $trv_icustodio . "' ";
        }

        return DB::connection('Quadrahosting_sqlserver')->select($sqlStr);

    }

    public static function getTipoDireccion($cTipoDireccion)
    {
        $tipo = "DIRECCION";
        switch ($cTipoDireccion) {
            case 'CE':
                $tipo = 'CORREO ELECTRONICO PERSONAL';
                break;
            case 'DO':
                $tipo = 'DOMICILIO';
                break;
            case 'HA':
                $tipo = 'DOMICILIO';
                break;
            case 'MA':
                $tipo = 'EMAIL';
                break;
            case 'ML':
                $tipo = 'CORREO';
                break;
            case 'OF':
                $tipo = 'OFICINA';
                break;
            case 'WE':
                $tipo = 'PAGINA WEB';
                break;

        }
        return ucfirst(strtolower($tipo));
    }

    public static function FMDes_Tipo_Titulo($VTCodTipo)
    {

        switch ($VTCodTipo) {
            case '01':
                return 'Acciones';
                break;
            case '11':
                return 'Bonos';
                break;
            case 'OR':
            case 'MO':
            case 'T1':
                return 'Indicadores';
                break;
        }
    }


    public static function curl($url, $method, $body, $headers)
    {
        try {
            //Flag para saber si hubo problema de token
            $tokenFlag = true;

            while ($tokenFlag) {

                $token = prime_trust_token_session::first();

                $curl = curl_init();

                $headerData = [];
                $headerKeys = array_keys($headers);

                foreach ($headerKeys as $head) {
                    array_push($headerData, $head . ': ' . $headers[$head]);
                }

                array_push($headerData, 'Authorization: Bearer ' . $token->token);

                switch ($method) {
                    case 'POST':
                    case 'PATCH':
                        curl_setopt_array($curl, array(
                            CURLOPT_URL => env('PRIME_TRUST_URL') . $url,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_ENCODING => '',
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 0,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => $method,
                            CURLOPT_POSTFIELDS => $body,
                            CURLOPT_HTTPHEADER => $headerData,
                        ));
                        break;
                    default:
                        curl_setopt_array($curl, array(
                            CURLOPT_URL => env('PRIME_TRUST_URL') . $url,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_ENCODING => '',
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 0,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => $method,
                            CURLOPT_HTTPHEADER => $headerData,
                        ));
                        break;
                }


                $response = curl_exec($curl);

                if (curl_error($curl)) {
                    echo "ERROR: " . curl_error($curl);

                    throw new \Exception("Error en el curl: " . curl_error($curl));
                }

                curl_close($curl);

                $response = json_decode($response, true);
//                dd(isset($response['errors'][0]['status']) && $response['errors'][0]['status'] == 401);

                if (isset($response['errors'][0]['status']) && $response['errors'][0]['status'] == 401) {
                    $curl = curl_init();

                    curl_setopt_array($curl, array(
                        CURLOPT_URL => env('PRIME_TRUST_URL') . '/auth/jwts',
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => '{
                        "email": "' . env('PRIME_TRUST_USER') . '",
                        "password": "' . env('PRIME_TRUST_PASS') . '"
                    }',
                        CURLOPT_HTTPHEADER => array(
                            'Content-Type: application/json'
                        ),
                    ));

                    $response = curl_exec($curl);


                    if (curl_error($curl)) {
                        echo "ERROR: " . curl_error($curl);
                        throw new \Exception("Error en el curl: " . curl_error($curl));

                    }

                    curl_close($curl);

                    $response = json_decode($response, true);


                    if (!isset($response['token'])) {
//                        /data/attributes/owner/date-of-birth
                        $error = $response['errors'][0]['source']['pointer'];
                        $error = explode('/', $error);
                        $error = str_replace('-', ' ', $error[count($error) - 1]);
                        $error = $error . ' ' . $response['errors'][0]['detail'];
                        throw new \Exception($error);
                    }

                    $token = prime_trust_token_session::first();
                    $token->token = $response['token'];
                    $token->save();
                } else if (!isset($response['data'])) {
                    if (isset($response['errors'][0]['source']['pointer'])) {
                        $error = $response['errors'][0]['source']['pointer'];
                        $error = explode('/', $error);
                        $error = $error[count($error) - 1];
                        $error = str_replace('-', ' ', $error);
                        $error = $error . ' ' . $response['errors'][0]['detail'];
                    }
                    else{
                        $error = $response['errors'][0]['detail'];
                    }
                    throw new \Exception($error);
                }

                if (isset($response['data'])) {
                    $tokenFlag = false;
                }
            }
            return $response;

        } catch (\Exception $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param $tipoTrans: enum wire-domestic-in, wire-int-in,wire-domestic-out, wire-int-out,ach-in, ach-out
     * @param $monto: Monto de la transacción
     */
    public static function montoComisionPrimeTrust($tipoTrans,$monto){
        try{
         if (!isset($tipoTrans) || !isset($monto)){
            throw new \Exception('Problema en el calculo de la comisión');
         }

         $comisionCB = sys_parametros::select('valor','tipo');
         $comisionPT = sys_parametros::select('valor','tipo');
         switch ($tipoTrans){
             case 'wire-domestic-in':
                 $comisionCB = $comisionCB->where('nombre','CB-Wire-Domestic-In');
                 $comisionPT = $comisionPT->where('nombre','PT-Wire');
                 break;
             case 'wire-domestic-out':
                 $comisionCB = $comisionCB->where('nombre','CB-Wire-Domestic-Out');
                 $comisionPT = $comisionPT->where('nombre','PT-Wire');
                 break;
             case 'wire-int-in':
                 $comisionCB = $comisionCB->where('nombre','CB-Wire-International-In');
                 $comisionPT = $comisionPT->where('nombre','PT-Wire-Int');
                 break;
             case 'wire-int-out':
                 $comisionCB = $comisionCB->where('nombre','CB-Wire-International-Out');
                 $comisionPT = $comisionPT->where('nombre','PT-Wire-Int');
                 break;
             case 'ach-in':
                 $comisionCB = $comisionCB->where('nombre','CB-ACH-In');
                 $comisionPT = $comisionPT->where('nombre','PT-ACH');
                 break;
             case 'ach-out':
                 $comisionCB = $comisionCB->where('nombre','CB-ACH-OUT');
                 $comisionPT = $comisionPT->where('nombre','PT-ACH');
                 break;
             default:
                 throw new \Exception('Tipo de comisión desconocido');
         }

            $comisionCB= $comisionCB->first();
            $comisionPT= $comisionPT->first();

         if (!isset($comisionCB) || !isset($comisionPT)){
             throw new \Exception('Comisión no encontrada');
         }

        $montoCom = 0;

         if ($comisionCB->tipo == 'porcentaje'){
             $montoCom += $monto*(floatval($comisionCB->valor)/100);
         }else{
            $montoCom += floatval($comisionCB->valor);
         }

        if ($comisionPT->tipo == 'porcentaje'){
            $montoCom += $monto*(floatval($comisionPT->valor)/100);
        }else{
            $montoCom += floatval($comisionPT->valor);
        }

         return ['ok'=>true,'monto'=>$montoCom,'comisionCB'=>floatval($comisionCB->valor)];

        }catch (\Exception $e){
            return ['ok'=>false,'message'=>$e->getMessage()];
        }
    }

    /**
     * @param $contacto: Contanto al que hizo la transaccion
     * @param $trx: transaccion (deposito, externa, trade, deposito cripto o externa cripto)
     * @param $referencia_id: Id de la transacción en la tabla general (si cripto es 1 es en la tabla general de cripto)
     * @param int $cripto: Bandera para saber si es cripto o no
     * @return array|bool[]
     */
    public static function cobrarComisionPrimeTrust($contacto,$trx,$referencia_id, $cripto = 0){
        try{
            if (!isset($trx))
                throw new \Exception('No se encontro la transacción');

            if (!isset($contacto))
                throw new \Exception('No se encontró el contacto emisor');

            if($contacto === 'cd1453cb-916f-4058-aa4f-10bb266f3a65' || $contacto === '7898d03e-08f5-45fc-b861-9c2666e78b52'){
                return ['ok' => true];
            }

            if (isset($trx->comision) && ($trx->comision > 0) ){
                if(env('APP_ENV') =='local') {
                    //Desarrollo
                    $compassContact = prime_trust_contacts::where('contact_id','cd1453cb-916f-4058-aa4f-10bb266f3a65')->first();
                }else{
                    //Producción
                    $compassContact = prime_trust_contacts::where('contact_id','7898d03e-08f5-45fc-b861-9c2666e78b52')->first();
                }
                if (!isset($compassContact))
                    throw new \Exception('No se encontró el contacto de Compass Bank');

                $url = '/v2/account-cash-transfers?include=from-account-cash-totals,to-account-cash-totals';

                $body['type'] = "account-cash-transfers";

                $attributes = [];
                $attributes['amount'] = $trx->comision;
                $attributes['reference'] = 'Cobro de comisión Compass Bank & Trust';
                $attributes['from-account-id'] = $contacto->account_id;
                $attributes['to-account-id'] = $compassContact->account_id;

                $body['attributes'] = $attributes;

                $data['data'] = $body;

                $header['Content-Type'] = 'application/json';

                $response = Utils::curl($url, 'POST', json_encode($data), $header);

                if (!isset($response['data'])) {
                    if (isset($response['errors']))
                        throw new \Exception($response['errors'][0]['detail']);
                    else {
                        throw new \Exception($response['message']);
                    }
                }

                $interna = new prime_trust_cash_internal_trasaction();
                $interna->cash_tranfer_id = $response['data']['id'];
                $interna->status = $response['data']['attributes']['status'];
                $interna->amount = $response['data']['attributes']['amount'];
                $interna->currency = $response['data']['attributes']['currency-type'];
                $interna->from_account_id = $contacto->account_id;
                $interna->to_account_id = $compassContact->account_id;
                $interna->reference = 'Cobro de comisión Compass Bank & Trust';
                $interna->trx_comision_id = $referencia_id;
                $interna->comision_cripto  = $cripto;
                $interna->save();


                $trx = new prime_trust_cash_trasaction();
                $trx->trx_id = $interna->id;
                $trx->trx_type = 2;
                $trx->trx_contact = $contacto->contact_id;
                $trx->trx_receptor_contact_id = $compassContact->contact_id;
                $trx->trx_amount = $interna->amount;
                $trx->trx_account_number = $contacto->account_number;
                $trx->trx_currency = 'USD';
                $trx->trx_status = 'settled';
                $trx->save();
            }

            return ['ok' => true];

        }catch (\Exception $e){
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }


    public static function regionesUS(){
        $usRegions = regiones_us::all();

        $regionsUs = [];
        foreach ($usRegions as $region) {
            $regionsUs[$region->estado] = $region->codigo;
        }
        return $regionsUs;
    }

    /**
     * @return array con paises autorizados para la creacion de contactos Prime Trust
     *
     */
    public static function paisesAutorizadosContactos(){
//        $countries =  Tpaises::whereIn('cpais', ['US', 'VE', 'PA', 'ES', 'IT', 'HK', 'MX', 'PE','BR', 'CO', 'CR', 'UY', 'BB'])->orderBy('CPAIS', 'asc')->get();
        $countries =  Tpaises::orderBy('CPAIS', 'asc')->get();

        $countryFormated = [];
        foreach ($countries as $country) {
            $countryFormated[$country->descripcion] = $country->cpais;
        }

        return $countryFormated;
    }

    public static function auditoriaTdc($userid,$username,$clientid,$solid,$action,$description,$comentario = null)
    {
        $log = new tdc_aud();
            $log->user_id = $userid;
            $log->user_name = $username;
            $log->client_id = $clientid;
            $log->sol_id = $solid;
            $log->action = $action;
            $log->description = $description;
            $log->comentario = $comentario;
            $log->save();
    }

    /*
   * Metodo para crear logs
   */
    public static function MakeLog($modulo, $action, $description, $user_id = null, $arrayExtra = [])
    {
        try {
            $data = [
                'user_id'=>$user_id,
                'descripcion'=>$description,
                'modulo'=>$modulo,
                'ip' =>  $_SERVER['REMOTE_ADDR'] ?? "",
                'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? "",
                'REMOTE_PORT' => $_SERVER['REMOTE_PORT'] ?? "",
                'browser_agent' => $_SERVER['HTTP_USER_AGENT'] ?? "",
                'accion' => $action,
                'usuario_afectado' => $user_id
            ];

            $data = array_merge($data, $arrayExtra);
            UserLog::create($data);
        } catch (\Exception $e) {
        }
    }

    public static function get_masked($cuenta, $tipo)
    {
        $result = "";
        try {
            if (!empty($cuenta)) {

                switch ($tipo) {
                    case MaskItems::cuenta_full:
                        $result = sprintf("%s-%s-%s-%s", substr($cuenta, 0, 4),
                            substr($cuenta, 4, 4),
                            substr($cuenta, 8, 2),
                            substr($cuenta, 10));
                        break;
                    case MaskItems::cuenta:
                        $result = sprintf("%s-****-**-*****%s", substr($cuenta, 0, 4), substr($cuenta, -4));;
                        break;
                    case MaskItems::tdc:
                        $cuenta = ltrim($cuenta, 0);
                        $result = sprintf("%s-****-****-%s", substr($cuenta, 0, 4), substr($cuenta, -4));
                        break;
                    case MaskItems::tdd:
                        $cuenta = ltrim($cuenta, 0);
                        $result = sprintf("%s-****-****-%s", substr($cuenta, 0, 4), substr($cuenta, -4));
                        break;
                    case MaskItems::creditos:
                        $result = sprintf("*****%s", substr($cuenta, -5));
                        break;
                }
            }
        } catch (Exception $e) {

        } finally {
            return $result;
        }
    }

    public static function curl2($method, $url, $body = null, $headers = null, $timeout = null, $verifySSL = true)
    {
        try {
            $curl = curl_init();
            $headerData = [];
            if ($headers) {
                $headerKeys = array_keys($headers);
                foreach ($headerKeys as $head) {
                    array_push($headerData, $head . ': ' . $headers[$head]);
                }
            }
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => $timeout ?? 3,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => ($method == 'GET' && $body != null) ? '' : json_encode($body),
                CURLOPT_HTTPHEADER => $headerData,
            ));

            if (!$verifySSL) {
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
            }

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if (curl_error($curl)) throw new \Exception("Error en el curl: " . curl_error($curl));
            curl_close($curl);
            $response = json_decode($response);
            $respuesta = [
                'ok' => $httpCode == 200,
                'code' => $httpCode,
                'data' => $response
            ];
        } catch (\Exception $e) {
            $respuesta = [
                "ok" => false,
                "message" => $e->getMessage()
            ];
        }
        return $respuesta;
    }


    public static function getMonedasCore(){
        try {
            $monedas = DB::connection("oracle")->select('
                SELECT 
                    TM.cmoneda,
                    TM.descripcion
                FROM 
                    TMONEDAS TM 
                WHERE 
                    FHASTA = FNCFHASTA()
            ');
            return $monedas;
        } catch (\Exception $e) {
            Utils::MakeLog('Utils', 'getMonedasCore', 'Error al buscar listado de monedas en el Core Bancario. Error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return null;
        }
    }

    /**
     * Almacenamiento de auditoria/historico de transferencia, cmu_sol_transf
     * 
     * @param mixed $user
     * @param mixed $transfer
     * @return void
     */
    public static function aud_transf($user, $transfer)
    {
        try {
            $aud_transf = new aud_transf();
            $aud_transf->user_id = $user->id;
            $aud_transf->user_name = $user->nombre .' '. $user->apellido;
            $aud_transf->transferencia_id = $transfer->tran_cod;
            $aud_transf->estatus = $transfer->tran_status;
            $aud_transf->description = 'Autorizacion y registro de la transaccion desde Canales';
            $aud_transf->canal_origen = $transfer->canal_origen;
            $aud_transf->save();
        }catch (\Exception $e) {
            Utils::MakeLog('Transferencias', 'Guardar auditoria', 'Error en guardado de auditoria de transferencias id: '.$transfer->tran_cod, $user->id.' error: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine() );
        }
    }
    
}
