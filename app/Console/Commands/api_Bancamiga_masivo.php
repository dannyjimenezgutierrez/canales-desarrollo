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
use App\Models\pm_transferencias;

class api_Bancamiga_masivo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pagosMasivos:masivo';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Envio de Transferencias de pagos masivo que estan en valor 0 notificado ';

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


        $this->info("INICIO");
        $items = pm_transferencias::where('notificado', 0)
            ->whereIn('cuenta_credito', ['4010441001274', '4010000000471'])
            ->where('estatus_id', '2')
            ->get();


        foreach ($items as $item) {

            $response = "";
            if (substr($item->cuenta_bancamiga, 0, 4) == '0172') {

                try {

                    $cuenta = preg_replace("/[^0-9]/", "", $item->cuenta_bancamiga);

                    if (strlen($cuenta) != 20)
                        throw new \Exception("Nro de Cuenta Invalida");

                    $dataTransfer = [
                        "cuenta" => $cuenta,
                        "monto" => $item->monto,
                        "banco_ordenante" => "COMPASSBANK",
                        "ordenante_nombre" => $item->cliente_credito,
                        "bco_ordenante_direccion" => "4 CASTLE STREET, FIRST FLOOR, ROSEAU, COMMONWEALTH OF DOMINICA",
                        "referencia_corresp" => $item->id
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

                    $item->notificado = 1;
                    $item->save();

                    if (isset($data->ok) && $data->ok == true) {
                    } else {
                        throw new \Exception("ERROR AL VALIDAR " . (string)$response);
                    }

                } catch (\Exception $e) {

                    aud_transf::create([
                        'user_id' => 1,
                        'user_name' => 'cron',
                        'transferencia_id' => $item->id,
                        'estatus' => "ERR",
                        'description' => 'Error en la api bancamiga pagos masivos: ' . $e->getMessage(),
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

