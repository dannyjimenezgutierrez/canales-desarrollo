<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\notificacion;
use App\Models\exception_logs;


class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {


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


        return view('mods.dashboard.home', compact('saldos'));
    }


    public function getlstSaldos()
    {
        $sql = "SELECT
        CPRODUCTO as producto,
        SUM(CASE WHEN DEBITOCREDITO = 'C' THEN VALORMONEDACUENTA ELSE 0 END) AS creditos,
        SUM(CASE WHEN DEBITOCREDITO = 'D' THEN VALORMONEDACUENTA ELSE 0 END) AS debitos,
        SUM(CASE WHEN DEBITOCREDITO = 'C' THEN VALORMONEDACUENTA ELSE 0 END) - SUM(CASE WHEN DEBITOCREDITO = 'D' THEN VALORMONEDACUENTA ELSE 0 END) AS saldo
    FROM TMOVIMIENTOS
        WHERE
        CATEGORIA = 'DEPVEF'
        GROUP BY CPRODUCTO";

        $saldos = DB::connection('oracle')->select($sql);

        return view('mods.dashboard.lstSaldosProductos', compact('saldos'));

    }


    public function getMovimientos($cmoneda = 'USD')
    {
        $sql = "    SELECT
        TO_CHAR(FCONTABLE, 'YYYY-MM-DD') as fcontable,
        SUM (CASE WHEN DEBITOCREDITO = 'C' THEN VALORMONEDACUENTA ELSE 0 END) AS credito,
        SUM (CASE WHEN DEBITOCREDITO = 'D' THEN VALORMONEDACUENTA ELSE 0 END) AS debito
    FROM TMOVIMIENTOS
        WHERE CATEGORIA = 'DEPVEF'
        AND CMONEDA_CUENTA = '$cmoneda'
        AND FCONTABLE BETWEEN sysdate - INTERVAL '12' MONTH AND sysdate
    GROUP BY FCONTABLE
    ORDER BY FCONTABLE DESC
";
        $data = DB::connection('oracle')->select($sql);

        $res = [];
        foreach ($data as $k => $datum) {

            if (!isset($res[$datum->fcontable])) {
                $res[$datum->fcontable]['credito'] = 0;
                $res[$datum->fcontable]['debito'] = 0;
            }

            $res[$datum->fcontable]['fcontable'] = $datum->fcontable;
            $res[$datum->fcontable]['credito'] += $datum->credito;
            $res[$datum->fcontable]['debito'] += $datum->debito;
        }

        $d = [];
        foreach ($res as $k => $re) {
            $d[] = $re;
        }

        return $d;

    }

    public function getCreditos()
    {

    }

    public function index_new()
    {
        $user = Auth::user();
            $noti = notificacion::first();
            $date = Carbon::now()->format('Y-m-d');

            return view('mods.dashboard.home_new', compact('noti', 'date', 'user'));


    }


}
