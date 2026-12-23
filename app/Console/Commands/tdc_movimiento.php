<?php

namespace App\Console\Commands;

use App\Extentions\Utils;
use App\Models\tdc_log;
use App\Models\tdc_token_session;
use App\Models\tdc_user_tarjeta;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class tdc_movimiento extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tdc:movimiento';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Barrido de movimientos en el core bancario. ';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        try {

            $token = tdc_token_session::first();
            $user = tdc_user_tarjeta::where('estatus', '5')->where('activar', 1)->get();

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron tdc_movimiento';
            $log->title = 'Creacion de movimientos - TDC PURCHASE';
            $log->description = 'Se inicio el cron que consume el servicio de movimientos TDC ';
            $log->save();

            $fechaI = Carbon::now()->subDay()->format('Ymd');
            $fechaF = Carbon::now()->format('Ymd');

            foreach ($user as $u) {

                $data = [
                    "FechaInicio" => $fechaI,
                    "FechaFin" => $fechaF,
                    "Cuenta" => $u->cuenta_versatec
                ];

                $curl = curl_init();

                $data = json_encode($data);
                curl_setopt_array($curl, array(
                    CURLOPT_URL => env('TDC_URL').'VtcObtenerMovimientosCuentaPorFecha',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $data,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $token->token
                    ),
                ));
                $response = curl_exec($curl);
                $response = json_decode($response, true);
                if (isset($response['InfoTran']['IsError']) && $response['InfoTran']['IsError'] == true) {
                    throw new \Exception("Error: " . $response['InfoTran']['ReturnMessage'] . " // Error Log: " . $response['InfoTran']['ErrorLog']);
                }
                curl_close($curl);

                $saldo_consumido = 0;
                $total = 0;

                if (count($response['Model']) > 0) {
                    foreach ($response['Model'] as $r) {
                        if ($u->cuenta_compass_credito != null) {
                            try {
                                \App\Extentions\UCIRest::nota_debito($u->cuenta_compass_credito, 'COMPRA', $r['MtoTra'], '1475', 'TDC PURCHASE','399');

                            } catch (\Exception $e) {
                                $log = new tdc_log();
                                $log->user_id = 1;
                                $log->usuario = 'Cron tdc_movimiento';
                                $log->title = 'Creacion de movimientos - TDC PURCHASE';
                                $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
                                $log->save();
                            }
                        }
                        if ($r['codtra_Descripcion'] == "CREDITOS                      ") {
                            \App\Extentions\UCIRest::nota_credito($u->cuenta_compass_credito, 'COMPRA', $r['MtoTra'], '1459', 'TDC PURCHASE', '228');
                            $total = $total + doubleval($r['MtoTra']);
                        } else {
                            $total = $total - doubleval($r['MtoTra']);
                            $saldo_consumido = $saldo_consumido + doubleval($r['MtoTra']);
                        }
                    }
                }

                Utils::auditoriaTdc(1, config('uci.user'), $u->cod_compass, $u->id, 'Movimientos TDC', 'Servicio de movimientos');

                $saldox = $this->saldoCore($u->cuenta_compass_credito);

                $u->saldo_consumido = $total;
                $u->saldo_disponible = $u->limite - $saldo_consumido;
                $u->saldo_core = $saldox ?? $total;
                $u->save();

            }

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron tdc_movimiento';
            $log->title = 'Creacion de movimientos - TDC PURCHASE';
            $log->description = 'Se finalizo el cron que consume el servicio de movimientos TDC ';
            $log->save();

        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Movimiento';
            $log->title = 'Fallo la creacion de movimientos - TDC PURCHAS';
            $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }

    public function saldoCore($cuenta)
    {
        try {
            $saldo = DB::connection('oracle')->table('TSALDOS')
                ->select(DB::raw('SALDOMONEDACUENTA'))
                ->where(DB::raw("CCUENTA"), $cuenta)
                ->where(DB::raw("CATEGORIA"), 'DEPVEF')
                ->where(DB::raw("FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();
            $response = $saldo->saldomonedacuenta;
        }catch (\Exception $e){
            $response = null;
        }

        return $response;
    }


}
