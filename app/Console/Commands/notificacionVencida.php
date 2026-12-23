<?php

namespace App\Console\Commands;

use App\Extentions\Constants;
use App\Http\Controllers\CumplimientoController;
use App\Models\buzon_cliente;
use App\Models\buzon_general;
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


class notificacionVencida extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notificacion:vencida';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Borrado de notificaiones vencidas';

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
            $noti = buzon_general::all();
            foreach ($noti as $n) {
                if($n->fecha_exp <= Carbon::now()){
                    buzon_cliente::where('mensaje_id',$n->id)->delete();
                    $n->estatus=Constants::NOTIFICACION_CLIENTE_VENCIDA;
                    $n->save();

                    Utils::MakeLog('NotificacionCliente', 'Notificación vencida', 'Se ajusta estatus de notificación vencida a buzon_general.ID: '.$n->id,null);
                }
            }

        } catch (\Exception $e) {
            Utils::MakeLog('NotificacionCliente', 'Error en notificacion vencida', 'Error en el borrado de notificacion vencida: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),null);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


}
