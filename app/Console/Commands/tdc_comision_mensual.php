<?php

namespace App\Console\Commands;

use App\Extentions\Utils;
use App\Models\tdc_comision;
use App\Models\tdc_log;
use App\Models\tdc_token_session;
use App\Models\tdc_user_tarjeta;
use Carbon\Carbon;
use Illuminate\Console\Command;


class tdc_comision_mensual extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tdc:taxmensual';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Cobro de comision mensual TDC.';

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
            $comision = tdc_comision::where('codigo', '1472')->first();

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxmensual';
            $log->title = 'Cobro comision mensual - TDC';
            $log->description = 'Se inicio el cron que consume el servicio de cobro comision TDC ';
            $log->save();

            $fecha = Carbon::now();

            foreach ($user as $u) {

                if (isset($u->ultimo_cobro_mes)) {
                    $fechaInicial = Carbon::parse($u->ultimo_cobro_mes);
                    $dias = $fecha->diffInDays($fechaInicial);
                } else {
                    $fechaInicial = Carbon::parse($u->created_at);
                    $dias = $fecha->diffInDays($fechaInicial);
                }

                if ($dias >= 30) {
                    try {

                        \App\Extentions\UCIRest::nota_debito($u->cuenta_compass_debito, $comision->description, $comision->monto, $comision->codigo, $comision->concepto, $comision->rubro);
                        $u->ultimo_cobro_mes = Carbon::now();
                        $u->save();

                    } catch (\Exception $e) {
                        $log = new tdc_log();
                        $log->user_id = 1;
                        $log->usuario = 'Cron taxmensual';
                        $log->title = 'Cobro comision mensual - TDC';
                        $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
                        $log->save();
                    }
                }

                Utils::auditoriaTdc(1, config('uci.user'), $u->cod_compass, $u->id, 'Comision mensual TDC', 'Servicio de comision mensual');
            }

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxmensual';
            $log->title = 'Cobro comision mensual - TDC';
            $log->description = 'Se finalizo el cron que consume el servicio de cobro comision TDC';
            $log->save();

        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxmensual';
            $log->title = 'Fallo el cobro mensual de comision - TDC';
            $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }
}
