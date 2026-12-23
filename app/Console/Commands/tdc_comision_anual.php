<?php

namespace App\Console\Commands;

use App\Models\tdc_comision;
use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Models\tdc_log;
use App\Models\tdc_user_tarjeta;
use App\Models\tdc_token_session;
use App\Extentions\Utils;


class tdc_comision_anual extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tdc:taxanual';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Cobro de comision anual TDC.';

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
            $comision = tdc_comision::where('codigo', '1471')->first();

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxanual';
            $log->title = 'Cobro comision anual - TDC';
            $log->description = 'Se inicio el cron que consume el servicio de cobro comision TDC anual ';
            $log->save();

            foreach ($user as $u) {

                if (isset($u->utlimo_cobro_anual)) {
                    $fechaInicial = Carbon::parse($u->utlimo_cobro_anual);
                    $meses = Carbon::now()->diffInMonths($fechaInicial);
                } else {
                    $fechaInicial = Carbon::parse($u->created_at);
                    $meses = Carbon::now()->diffInMonths($fechaInicial);
                }

                if ($meses >= 12) {
                    try {
                        \App\Extentions\UCIRest::nota_debito($u->cuenta_compass_debito, $comision->description, $comision->monto, $comision->codigo, $comision->concepto, $comision->rubro);
                        $u->utlimo_cobro_anual = Carbon::now();
                        $u->save();

                    } catch (\Exception $e) {
                        $log = new tdc_log();
                        $log->user_id = 1;
                        $log->usuario = 'Cron taxanual';
                        $log->title = 'Cobro comision anual - TDC';
                        $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
                        $log->save();
                    }
                }

                Utils::auditoriaTdc(1, config('uci.user'), $u->cod_compass, $u->id, 'Comision anual TDC', 'Servicio de comision anual');
            }

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxanual';
            $log->title = 'Cobro comision anual - TDC';
            $log->description = 'Se finalizo el cron que consume el servicio de cobro comision anual TDC';
            $log->save();

        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron TDC taxanual';
            $log->title = 'Fallo el cobro anual de comision - TDC';
            $log->description = 'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }
}
