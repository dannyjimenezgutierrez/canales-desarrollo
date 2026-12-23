<?php

namespace App\Console\Commands;

use App\Http\Controllers\CumplimientoController;
use App\Http\Controllers\TransferenciasController;
use App\Models\aud_transf;
use App\Models\exception_logs;
use App\Models\sys_apps;
use App\Models\sys_areas;
use App\Models\tbl_sol_transf;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class api_Bancamiga_transfer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bancamiga:transfer';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Envio de Transferencias que estan en valor 0 notificado_2 ';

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
//        TransferenciasController::bancamiga_api_request();


        $this->info("INICIO");
        $items = tbl_sol_transf::where('notificado_2', 0)
            ->where('created_at','>','2023-04-27 12:00:00')
            ->where('tran_tipo_transf','I')
            ->where('tran_status','A')
            ->get();


        foreach ($items as $item ){
            if (substr($item->tran_benef_cta, 0, 4) == '0172' && $item->tran_tipo_transf == 'I' && $item->notificado_2 == 0) {

                $response = "";
                try {

                    $this->info("$item->tran_cod $item->tran_benef_cta $item->tran_monto >>");

                    $cuenta = preg_replace("/[^0-9]/", "", $item->tran_benef_cta);

                    if (strlen($cuenta) != 20)
                        throw new \Exception("Nro de Cuenta Invalida");

                    $dataTransfer = [
                        "cuenta" => $cuenta,
                        "monto" => $item->tran_monto,
                        "banco_ordenante" => "COMPASSBANK",
                        "ordenante_nombre" => $item->tran_benef_nomb,
                        "bco_ordenante_direccion" => "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA",
                        "referencia_corresp" => $item->tran_cod
                    ];


                    if (env('APP_ENV') == 'local') {
                        $url = 'https://apidesa.bancamiga.com/api/v2/fondos/transfer/compass';
                    } else {
                        $url = 'https://apiprod.bancamiga.com/api/v2/fondos/transfer/compass';
                    }

                    $curl = curl_init();
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => $url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => json_encode($dataTransfer),
                        CURLOPT_HTTPHEADER => array(
                            'apikey: ' . env('APIKEY_COMPASS_BANCAMIGA'),
                            'Content-Type: application/json'
                        ),
                    ));
                    $response = curl_exec($curl);
                    $data = json_decode($response);

                    curl_close($curl);

                    $this->info("$response");

                    $item->notificado_2 = 1;
                    $item->save();

                    if(isset($data->ok) && $data->ok == true){
                    }else{
                        throw new \Exception("ERROR AL VALIDAR ". (string)$response);
                    }


                } catch (\Exception $e) {

                    aud_transf::create([
                        'user_id' => 1,
                        'user_name' => 'cron',
                        'transferencia_id' => $item->tran_cod,
                        'estatus' => "ERR",
                        'description' => $e->getMessage(),
                    ]);

                    $logs = new exception_logs();
                    $logs->user_id = 1;
                    $logs->user_name = 'cron';
                    $logs->mensaje = $e->getMessage();
                    $logs->linea = $e->getLine();
                    $logs->archivo = $e->getFile();
                    $logs->save();

                }

            }

        }

        $this->info("FIN");


    }


}

