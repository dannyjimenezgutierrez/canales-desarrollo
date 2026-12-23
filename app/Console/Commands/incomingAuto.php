<?php

namespace App\Console\Commands;

use App\Http\Controllers\CumplimientoController;
use App\Models\sys_apps;
use App\Models\sys_areas;
use App\Models\incoming;
use App\Models\incoming_aud;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Extentions\Utils;
use App\Models\exception_logs;


class incomingAuto extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'incomingAuto:consulta';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consulta de verificacion de ejecucion de transaccion incoming ';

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
            $incoming= incoming::where('ic_core', 1)->whereNull('ic_core_refer')->get();

            foreach ($incoming as $i){

                $data = DB::connection('oracle')->table('TGIROSTRANSFERENCIASAUTORIZADO')
                    ->select(DB::raw('*'))
                    ->where("NUMEROMENSAJE", $i->ic_core_codigo)
                    ->where(DB::raw("FHASTA"), DB::raw("'" . Utils::FNCFHASTA() . "'"))->first();
                if($data->estatusgirotransferencia == 'AUT'){
                    $i->ic_status = 4;
                    $i->ic_core_refer =  $data->sgirotransferenciaautorizado;
                    $i->save();

                    try {
                        $aud = new incoming_aud();
                        $aud->user_id = 1;
                        $aud->transferencia_id = $i->id;
                        $aud->user_name =  $data->cusuario;
                        $aud->estatus = $i->ic_status;
                        $aud->action = 'Ejecucion';
                        $aud->description = 'Se ejecuto la transaccion en el core';
                        $aud->save();
                    }catch (\Exception $e){
                    }



                }

            }



        } catch (\Exception $e) {
            $logs = new exception_logs();
            $logs->user_id = 1;
            $logs->user_name = 'Cron incoming auto';
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
        }


    }


}
