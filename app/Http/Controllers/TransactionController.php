<?php

namespace App\Http\Controllers;


use App\Models\transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use phpseclib\Crypt\RC4;

class TransactionController extends Controller
{


    /**
     * IMprelentacion de una compra simple de teclado abierto
     *
     * @param Request $request
     */
    public function compra(Request $request)
    {
        $in = "";
        $out = '';

        $referencia = 0001;

        $trx = new transaction();
        $trx->uuid = \Faker\Provider\Uuid::uuid();
        $trx->mti = "0200";
        $trx->fecha = Carbon::now()->format("Ymd");
        $trx->hora = Carbon::now()->format("His");
        $trx->referencia = $referencia;
        $trx->tipo_tarjeta = "01";
        $trx->numero_tarjeta = "4999290182604027";
        $trx->titular_tarjeta = "luis eduardo perez";
        $trx->cedula_tarjeta = "16672332";
        $trx->vence_tarjeta = "2210";
        $trx->cvv_tarjeta = "0234";
        $trx->codafi = "123456789";
        $trx->terminal = "AA12345";
        $trx->lote = "1";
        $trx->monto = 3620.45;
        $trx->save();

        $separador = "||";

        $in .= sprintf("%2u%s", "12", $separador);
        $in .= sprintf("%04s%s", $trx->mti, $separador);
        $in .= sprintf("%s%s", $trx->fecha, $separador);
        $in .= sprintf("%s%s", $trx->hora, $separador);
        $in .= sprintf("%06s%s", $trx->referencia, $separador);
        $in .= sprintf("%02u%s", $trx->tipo_tarjeta, $separador);
        $in .= sprintf("%019u%s", $trx->numero_tarjeta, $separador);
        $in .= sprintf("%-20s%s", $trx->titular_tarjeta, $separador);
        $in .= sprintf("%010u%s", $trx->cedula_tarjeta, $separador);
        $in .= sprintf("%04u%s", $trx->vence_tarjeta, $separador);
        $in .= sprintf("%04u%s", $trx->cvv_tarjeta, $separador);
        $in .= sprintf("%012u%s", number_format($trx->monto, 2, "", ""), $separador);
        $in .= sprintf("%09s%s", $trx->codafi, $separador);
        $in .= sprintf("%- 8s%s", $trx->terminal, $separador);
        $in .= sprintf("%06u%s", $trx->lote, $separador);

        $out = $this->send($in);
        return response()->json($out);
    }

    /**
     * implementacion de una devolucion de teclado
     *
     * @param Request $request
     */
    public function reverso(Request $request)
    {
        $in = "";
        $out = '';

        $in .= sprintf("%2u||", "12");
        $in .= sprintf("%04s||", "0400");
        $in .= sprintf("%s||", \Carbon\Carbon::now()->format("Ymd"));
        $in .= sprintf("%s||", \Carbon\Carbon::now()->format("His"));
        $in .= sprintf("%u6s||", "00346");
        $in .= sprintf("%02u||", "01");
        $in .= sprintf("%019u||", "5237391234567891");
        $in .= sprintf("%20s||", "LUIS PEREZ");
        $in .= sprintf("%10u||", "166972332");
        $in .= sprintf("%04u||", "2305");
        $in .= sprintf("%09||", "123456789");
        $in .= sprintf("%8s||", "AA123456");
        $in .= sprintf("%06u||", "000001");
        $in .= sprintf("%012u||", "100000");

        dd($in);

        /* Get the port for the WWW service. */
        $service_port = getservbyname('www', 'tcp');
        $service_port = 6000;

        /* Get the IP address for the target host. */
        $address = gethostbyname('10.2.1.231');

        /* Create a TCP/IP socket. */
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($socket === false) {
            echo "socket_create() failed: reason: " .
                socket_strerror(socket_last_error()) . "\n";
        }

        echo "Attempting to connect to '$address' on port '$service_port'...";
        $result = socket_connect($socket, $address, $service_port);
        if ($result === false) {
            echo "socket_connect() failed.\nReason: ($result) " .
                socket_strerror(socket_last_error($socket)) . "\n";
        }


        echo "Sending HTTP HEAD request...";
        socket_write($socket, $in, strlen($in));
        echo "OK.\n";

        echo "Reading response:\n\n";
        while ($out = socket_read($socket, 2048)) {
            echo $out;
        }

        socket_close($socket);
    }

    private function send($in)
    {


        try {
//
            $cipher = new RC4();
           // $in = '123456';
            $cipher->setKey('123456');
            $in = $cipher->encrypt($in);
            $in = base64_encode($in);


            $service_port = 6000;
            $address = gethostbyname('10.2.1.231');

            $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
            if ($socket === false) {
                echo "socket_create() failed: reason: " . socket_strerror(socket_last_error()) . "\n";
            }
            $result = socket_connect($socket, $address, $service_port);
            if ($result === false) {
                echo "socket_connect() failed.\nReason: ($result) " . socket_strerror(socket_last_error($socket)) . "\n";
            }

            socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, array('sec' => 1, 'usec' => 0));
            socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, array('sec' => 1, 'usec' => 0));

            socket_write($socket, $in, strlen($in));
            while ($buf = @socket_read($socket, 1024, PHP_NORMAL_READ))
                if ($buf = trim($buf))
                    break;

            socket_close($socket);

            return $buf;

        } catch (\Exception $e) {
            dump($e->getMessage());
        }
        return null;
    }
}
