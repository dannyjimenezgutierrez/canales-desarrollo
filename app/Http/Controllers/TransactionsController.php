<?php

namespace App\Http\Controllers;

use App\Extentions\camellia\Camellia_Converter;
use Codedge\Fpdf\Fpdf\Fpdf;

use App\Models\Transactions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use phpseclib\Crypt\RC4;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class TransactionsController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Transacciones';
        $this->description = '';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = true;
        $this->privileges['xls'] = true;

    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.Transactions.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.Transactions.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('Transactions.store')
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $item = new Transactions();
            $item->uuid = $request->uuid;
            $item->mti = $request->mti;
            $item->fecha = $request->fecha;
            $item->hora = $request->hora;
            $item->referencia = $request->referencia;
            $item->tipo_tarjeta = $request->tipo_tarjeta;
            $item->numero_tarjeta = $request->numero_tarjeta;
            $item->titular_tarjeta = $request->titular_tarjeta;
            $item->cedula_tarjeta = $request->cedula_tarjeta;
            $item->vence_tarjeta = $request->vence_tarjeta;
            $item->cvv_tarjeta = $request->cvv_tarjeta;
            $item->codafi = $request->codafi;
            $item->terminal = $request->terminal;
            $item->lote = $request->lote;
            $item->monto = $request->monto;
            $item->respuesta_codigo = $request->respuesta_codigo;
            $item->respuesta_fecha = $request->respuesta_fecha;
            $item->respuesta_hora = $request->respuesta_hora;
            $item->respuesta_numero = $request->respuesta_numero;

            $item->save();
            return response()->json(['message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $item = Transactions::find($id);
        return view('mods.Transactions.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $item = Transactions::find($id);
        return view('mods.Transactions.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('Transactions.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $item = Transactions::find($id);
        if ($item !== null) {
            $item->uuid = $request->uuid;
            $item->mti = $request->mti;
            $item->fecha = $request->fecha;
            $item->hora = $request->hora;
            $item->referencia = $request->referencia;
            $item->tipo_tarjeta = $request->tipo_tarjeta;
            $item->numero_tarjeta = $request->numero_tarjeta;
            $item->titular_tarjeta = $request->titular_tarjeta;
            $item->cedula_tarjeta = $request->cedula_tarjeta;
            $item->vence_tarjeta = $request->vence_tarjeta;
            $item->cvv_tarjeta = $request->cvv_tarjeta;
            $item->codafi = $request->codafi;
            $item->terminal = $request->terminal;
            $item->lote = $request->lote;
            $item->monto = $request->monto;
            $item->respuesta_codigo = $request->respuesta_codigo;
            $item->respuesta_fecha = $request->respuesta_fecha;
            $item->respuesta_hora = $request->respuesta_hora;
            $item->respuesta_numero = $request->respuesta_numero;

            $item->save();

            return response()->json(['message' => 'Registro almacenado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = Transactions::find($id);
        if ($item !== null) {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records()
    {
        try {

            $model = Transactions::query();
            return Datatables::of($model)->toJson();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
    public function pdf_id($id)
    {
        try {

            $item = Transactions::findorfail($id);
            $attributes = array_keys($item->getOriginal());

            $h = 6;
            $w = 35;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Información de registro";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('P', 'letter');
            $this->pdf->SetMargins(45, 5);

            $this->pdf->ln();

            // ----------------------------------------------
            // Field: id
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'id');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->id);
            // ----------------------------------------------
            // Field: uuid
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'uuid');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->uuid);
            // ----------------------------------------------
            // Field: mti
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'mti');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->mti);
            // ----------------------------------------------
            // Field: fecha
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'fecha');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->fecha);
            // ----------------------------------------------
            // Field: hora
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'hora');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->hora);
            // ----------------------------------------------
            // Field: referencia
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'referencia');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->referencia);
            // ----------------------------------------------
            // Field: tipo_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tipo_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tipo_tarjeta);
            // ----------------------------------------------
            // Field: numero_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'numero_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->numero_tarjeta);
            // ----------------------------------------------
            // Field: titular_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'titular_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->titular_tarjeta);
            // ----------------------------------------------
            // Field: cedula_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'cedula_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->cedula_tarjeta);
            // ----------------------------------------------
            // Field: vence_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'vence_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->vence_tarjeta);
            // ----------------------------------------------
            // Field: cvv_tarjeta
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'cvv_tarjeta');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->cvv_tarjeta);
            // ----------------------------------------------
            // Field: codafi
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'codafi');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->codafi);
            // ----------------------------------------------
            // Field: terminal
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'terminal');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->terminal);
            // ----------------------------------------------
            // Field: lote
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'lote');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->lote);
            // ----------------------------------------------
            // Field: monto
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'monto');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->monto);
            // ----------------------------------------------
            // Field: respuesta_codigo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'respuesta_codigo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->respuesta_codigo);
            // ----------------------------------------------
            // Field: respuesta_fecha
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'respuesta_fecha');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->respuesta_fecha);
            // ----------------------------------------------
            // Field: respuesta_hora
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'respuesta_hora');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->respuesta_hora);
            // ----------------------------------------------
            // Field: respuesta_numero
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'respuesta_numero');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->respuesta_numero);
            // ----------------------------------------------
            // Field: created_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'created_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->created_at->format('d-m-Y H:i a'));
            // ----------------------------------------------
            // Field: updated_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'updated_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->updated_at->format('d-m-Y H:i a'));


            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd("No se encuentra el registro");
        }

    }

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all()
    {
        try {

            $items = Transactions::all();

            $h = 6;
            $w = 25;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Registros";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('L', 'letter');
            $this->pdf->SetMargins(12, 12);

            $this->pdf->ln();


            if ($items != null) {


                $this->pdf->SetFont($font, 'B', 8);

                $this->pdf->FancyTable([
                    'id',
                    'uuid',
                    'mti',
                    'fecha',
                    'hora',
                    'referencia',
                    'tipo_tarjeta',
                    'numero_tarjeta',
                    'titular_tarjeta',
                    'cedula_tarjeta',
                    'vence_tarjeta',
                    'cvv_tarjeta',
                    'codafi',
                    'terminal',
                    'lote',
                    'monto',
                    'respuesta_codigo',
                    'respuesta_fecha',
                    'respuesta_hora',
                    'respuesta_numero',
                    'created_at',
                    'updated_at',

                ], $items->toArray());

            }

            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd($e);
        }

    }

    /**
     * Impresion de los registros a excel
     */
    public function xls()
    {
        try {

            $items = Transactions::all();
            set_excel("Transactions.xls");
            array_as_table($items->toArray());

        } catch (Exception $e) {
            dd($e);
        }
    }

    /**
     * Funcion para utilizar el xeditor automaticamnte
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function qedit(Request $request)
    {
        if ($request->name != null) {
            try {
                $item = Transactions::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


    public function trx(Request $request)
    {


        $text = base64_encode("123456");

        $conv = new Camellia_Converter();

        $text = $conv->convert('utf-8', 'ebcdic-es', $text);

        //echo $this->send($text);

    }

    /**
     * IMprelentacion de una compra simple de teclado abierto
     *
     * @param Request $request
     */
    public function compra(Request $request)
    {


        $in = "";
        $out = '';

        $referencia = DB::table("transactions")->select(DB::raw("count(*)"))->where(DB::raw("date(created_at) = '" . Carbon::now()->format('Y-m-d') . "'"));

        $trx = new Transactions();
        $trx->user_id = 1;
        $trx->tran_key = '01';
        //$trx->resp_key = rand(1, 5);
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


        $f = sprintf("%2u%s", $trx->tran_key, $separador);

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


        $cipher = new RC4();
        $cipher->setKey('123456');
        $in = $cipher->encrypt($in);
        $in = base64_encode($in);


        $out = $this->send($f . $in);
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

    /**
     * Envio de la transaccion
     *
     * @param $in
     * @return null|string
     */
    private function send($in)
    {


        try {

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
