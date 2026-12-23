<?php

namespace App\Console\Commands;

use App\Http\Controllers\SolTdcController;
use App\Models\sys_apps;
use App\Models\sys_areas;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\tdc_solicitud;
use App\Models\tdc_log;
use App\Models\tdc_user_tarjeta;
use App\Models\tdc_aud;
use App\Models\tdc_token_session;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;


class tdc_reposicion extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tdc:reposicion';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Solicitud de reposicion de plasticos de clientes ';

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

            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron tdc_reposicion';
            $log->title = 'Reposicion de tarjestas';
            $log->description = 'Se inicio el cron que consume el servicio de reposicion TDC ';
            $log->save();

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => env('TDC_URL') .'VtcObtenerPlasticosNuevos',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_HTTPHEADER => array(
                    'Content-Length: 0',
                    'Authorization: Bearer ' . $token->token
                ),
            ));

            $response = curl_exec($curl);

            if (curl_error($curl)) {
                throw new \Exception("Error en el curl: " . curl_error($curl));
            }
            curl_close($curl);
            $response = json_decode($response, true);

            foreach ($response['Model'] as $r) {

                $tarjetas = tdc_user_tarjeta::where('cod_versatec', $r['CodigoCliente'])->where('gestion', 1)->first();

                if ($tarjetas != null) {

                    $tarjeta = [
                        "tarjeta" => $r['Tarjeta'],
                    ];
                    $tarjeta = json_encode($tarjeta);
                    try {
                        $curl2 = curl_init();
                        curl_setopt_array($curl2, array(
                            CURLOPT_URL => env('TDC_URL').'VtcInfoTarjeta',
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_ENCODING => '',
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 30,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => 'POST',
                            CURLOPT_POSTFIELDS => $tarjeta,
                            CURLOPT_HTTPHEADER => array(
                                'Content-Type: application/json',
                                'Authorization: Bearer ' . $token->token
                            ),
                        ));
                        $res = curl_exec($curl2);

                        if (curl_error($curl2)) {
                            throw new \Exception("Error en el curl: " . curl_error($curl2));
                        }
                        curl_close($curl2);
                        $res = json_decode($res, true);

                        $tarjeta = $this->decryptStringFromBytesAes($r['Tarjeta']);
                        $tarjetas->tarjeta_decrypt = $tarjeta;
                        $tarjetas->gestion = 0;
                        $tarjetas->estatus = 1;
                        $tarjetas->activar = 0;
                        $tarjetas->bloqueo_tarjeta = 0;

                        $tarjetas->fecha_vence = $res['Model']['Vencimiento'];

                    } catch (\Exception $e) {
                        $log = new tdc_log();
                        $log->user_id = 1;
                        $log->usuario = 'Cron Tdc reposicion';
                        $log->title = 'Desencriptacsion. ';
                        $log->description =  $e->getMessage();
                        $log->save();
                    }
                    $tarjetas->numero_tarjeta = $r['Tarjeta'];
                    $tarjetas->save();


                  try{

                      $curl3 = curl_init();

                      $data = [
                          "Tarjeta" => $r['Tarjeta'],
                          "Cuenta" => $tarjetas->cuenta_versatec,
                          "CodigoCliente" => $tarjetas->cod_compass,
                          "UserName" => $tarjetas->username,
                      ];
                      $data = json_encode($data);

                      curl_setopt_array($curl3, array(
                          CURLOPT_URL => env('TDC_URL').'VtcAsociarPlastico',
                          CURLOPT_RETURNTRANSFER => true,
                          CURLOPT_ENCODING => '',
                          CURLOPT_MAXREDIRS => 10,
                          CURLOPT_TIMEOUT => 30,
                          CURLOPT_FOLLOWLOCATION => true,
                          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                          CURLOPT_CUSTOMREQUEST => 'POST',
                          CURLOPT_POSTFIELDS =>$data,
                          CURLOPT_HTTPHEADER => array(
                              'Content-Type: application/json',
                              'Authorization: Bearer ' . $token->token
                          ),
                      ));

                      $res = curl_exec($curl3);

                      if (curl_error($curl3)) {
                          throw new \Exception("Error en el curl: " . curl_error($curl3));
                      }
                      curl_close($curl3);

                      if (isset($res['InfoTran']['IsError']) && $res['InfoTran']['IsError'] == true) {
                          throw new \Exception("Error: " . $res['InfoTran']['ReturnMessage'] . " // Error Log: " . $res['InfoTran']['ErrorLog']);
                      }

                  }catch (\Exception $e) {
                      $log = new tdc_log();
                      $log->user_id = 1;
                      $log->usuario = 'Cron Tdc reposicion';
                      $log->title = 'Asociacion de tarjeta nueva';
                      $log->description =  $e->getMessage();
                      $log->save();
                  }

                }
            }


        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Reposicion';
            $log->title = 'Api Solicitud y Asociacion Plastico';
            $log->description =  'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }


    /*
 *
 * PROCESO DE ENCRIPTACION DE VERSATEC AES 256
 *
 * */

    function string_to_bytes($string)
    {
        $bytes = array();
        for ($i = 0; $i < strlen($string); $i++) {
            $bytes[] = ord($string[$i]);
        }
        return $bytes;
    }

    public function decryptStringFromBytesAes($text)
    {
        try {
            if (empty($text)) {
                throw new \InvalidArgumentException("cipherText is empty");
            }

            if (empty(env('TDC_KEY')) || empty(env('TDC_IV'))) {
                throw new \InvalidArgumentException("key or IV is empty");
            }

            $key = $this->resizeKey(env('TDC_KEY'));
            $iv = $this->resizeIv(env('TDC_IV'));


            $cipherText = base64_decode($text);
            Log::info("CipherText: " . $cipherText);
            $decrypted = openssl_decrypt($cipherText, 'aes-128-cbc', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);

            $lastByte = ord($decrypted[strlen($decrypted) - 1]);
            $decrypted = substr($decrypted, 0, -$lastByte);

            if ($decrypted === false) {
                throw new RuntimeException("Error during decryption");
            }

            return $decrypted;
        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Reposicion';
            $log->title = 'Fallo de Desencriptacion Versatec';
            $log->description =   'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }

    private function resizeKey($key)
    {
        try {
            Log::info("Key resizeKey: " . $key);
            $keyLength = strlen($key);

            if ($keyLength > 0 && $keyLength < 16) {
                $key = $this->resizeKeyToLength($key, 16);
            } elseif (($keyLength > 16 && $keyLength < 32) || $keyLength > 32) {
                $key = $this->resizeKeyToLength($key, 32);
            }

            Log::info("Key resizeKey: " . $key);
            return $key;

        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Reposicion';
            $log->title = 'Fallo de Desencriptacion Versatec';
            $log->description =   'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }

    }

    private function resizeKeyToLength($key, $desiredLength)
    {
        try {
            if (strlen($key) < $desiredLength) {
                // Agrega bytes nulos al final para alcanzar la longitud deseada
                $key = str_pad($key, $desiredLength, "\0");
            } elseif (strlen($key) > $desiredLength) {
                // Trunca la clave a la longitud deseada
                $key = substr($key, 0, $desiredLength);
            }

            return $key;
        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Reposicion';
            $log->title = 'Fallo de Desencriptacion Versatec';
            $log->description =   'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }

    }

    private function resizeIv($iv)
    {
        try {
            if (strlen($iv) > 0 && strlen($iv) !== 16) {
                $length = strlen($iv);
                if ($length < 16) {
                    $iv = str_pad($iv, 16, "\0");
                } else {
                    $iv = substr($iv, 0, 16);
                }
            }
            Log::info("IV resizeIv: " . $iv);
            return $iv;
        } catch (\Exception $e) {
            $log = new tdc_log();
            $log->user_id = 1;
            $log->usuario = 'Cron Tdc Reposicion';
            $log->title = 'Fallo de Desencriptacion Versatec';
            $log->description =   'desc: ' . $e->getMessage() . ' line: ' . $e->getLine() . ' file: ' . $e->getFile();
            $log->save();
        }
    }

}
