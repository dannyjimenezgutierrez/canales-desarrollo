<?php

namespace App\Console\Commands;

use App\Models\tdc_comision;
use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Models\tdc_log;
use App\Models\SolTdc;
use App\Models\cmu_sol_tdc_comisiones;
use App\Extentions\Utils;


class tdp_cobro extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tdp:taxanual';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Cobro de comision anual Tarjeta Prepagada.';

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

            $tdp = SolTdc::all();
            $comi = cmu_sol_tdc_comisiones::where('concepto', '1469')->first();


            foreach ($tdp as $t) {
                $fechaHoy = Carbon::now()->format('Y-m-d');

                if( $t->fecha_cobro_anual == $fechaHoy){
                    try {
                        $response = \App\Extentions\UCIRest::nota_debito($t->cuenta_debito,$comi->description, $comi->monto, '1469', $comi->description, '387');
                        $response = json_encode($response);
                        $response = json_decode($response);
                        $response = $response->original;
                        if ($response->ok == false) {
                            // Prorrateo al dia siguiente cuando falló
                            $fechaNew = Carbon::now();
                            $fechaNew = $fechaNew->addDay();
                            $fechaNew = $fechaNew->format('Y-m-d');
                            $t->fecha_cobro_anual = $fechaNew;
                            $t->save();
                            throw new \Exception($response->message);
                        }else{
                            $fechaNew = Carbon::now();
                            $fechaNew = $fechaNew->addYear();
                            $fechaNew = $fechaNew->format('Y-m-d');
                            $t->fecha_cobro_anual = $fechaNew;
                            $t->save();
                        }
                    } catch (\Exception $e) {
                        Utils::MakeLog('TarjetaPrepagada', 'Error Cobro Comision Anual', 'Error en el cobro de comision anual de la tarjeta al usuario con id: '.$tdp->id.' error: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),null);
                    }
                }

            }


        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Cobro Comision Anual', 'Error en el cobro de comision anual de la tarjeta error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
        }
    }
}
