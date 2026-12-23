<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Utils;
use App\Helper\AlertaCumplimientoHelper;
use App\Models\AlertaCumplimientoMontoMaximo;
use App\Models\EstatusAlertaCumplimiento;
use App\Models\HistorialAlertaCumplimientoMontoMaximo;
use App\Models\incoming;
use App\Models\ParametroTransaccional;
use App\Models\tbl_sol_transf;
use App\Models\TipoAlertaCumplimiento;
use App\Models\TransaccionesAfectadasCumplimientoMontoMaximo;
use App\User;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class AlertaMontosMaximosController extends Controller{

    public $description;

    public $privileges = [];

    public $modulo = "AlertasMontosMaximos";

    public $tiposCliente = [
        'Natural' => Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL,
        'Jurídico' => Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO
    ];

    public $tiposTransaccion = [
        'Outgoing' => Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING,
        'Incoming' => Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING
    ];

    public $monedas = [
        'USD' => 'USD',
        'EUR' => 'EUR',
        'GBP' => 'GBP'
    ];

    function __construct()
    {
        $this->privileges['edit'] = true;
    }

    public function index(){
        try{

            $title = 'Alertas de Cumplimiento de Montos Máximos';
            $description = $this->description;
            $privileges = $this->privileges;
            $user = Auth::user();

            $tiposAlertaCumplimiento = TipoAlertaCumplimiento::all();

            $estatusAlertaCumplimiento = EstatusAlertaCumplimiento::all();

            $tiposClientes = [
                Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL => "Natural",
                Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO => "Jurídico"
            ];

            $tiposOperacion = [
                Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING => "Outgoing",
                Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING => "Incoming"
            ];

            $monedas = [
                "USD" => "USD",
                "EUR" => "EUR"
            ];

            Utils::MakeLog($this->modulo, 'Ingreso al módulo de Alertas de Montos Máximos',
                'Ingreso al modulo de Alertas de Montos Máximos', Auth::user()->id);

            return view('mods.alertas_cumplimientos.montos_maximos.index', compact(
                'title', 'description', 'privileges', 'user', 'tiposAlertaCumplimiento',
                'tiposClientes', 'monedas', 'tiposOperacion', 'estatusAlertaCumplimiento'
            ));

        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo, 'Error ingreso al modulo de Alertas de Cumplimiento Montos Máximos',
                "Error al ingresar al modulo de {$this->modulo}: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function get_records(Request $request){
        try {
            $model = AlertaCumplimientoMontoMaximo::with([
                'tipoAlerta', 'parametroTransaccional', 'estatusAlerta'
                ]);

            if ($request->fechaTransaccion != null) {
                $fechaTransaccion = Carbon::createFromFormat("d.m.Y", $request->fechaTransaccion);
                $model->whereBetween('fecha_transaccion', [$fechaTransaccion->format('Y-m-d')." 00:00:00", $fechaTransaccion->format('Y-m-d')." 23:59:59"]);
            }

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('fecha_transaccion', '>=', $desde->format('Y-m-d'));
            }

            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('fecha_transaccion', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('fecha_transaccion', '<=', $hasta->format('Y-m-d'));
                }
            }

            return Datatables::of($model)
                ->addIndexColumn()
                ->editColumn('nombre_cliente', function($row) {
                    if (!empty($row->nombre_cliente)) {
                        return $row->nombre_cliente;
                    }
                    if ($row->tipo_transaccion === Constants::PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING) {
                        $tacmm = TransaccionesAfectadasCumplimientoMontoMaximo::where('alerta_cumplimiento_monto_maximo_id', $row->id)
                            ->where('tabla_referencial_nombre', Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
                            ->first();
                        if ($tacmm) {
                            $transf = tbl_sol_transf::where('tran_cod', $tacmm->tabla_referencial_id)
                                ->with('cliente')
                                ->first();
                            if ($transf && $transf->cliente) {
                                return $transf->cliente->per_sncorto;
                            }
                        }
                    }
                    return $row->nombre_cliente;
                })
                ->make(true);

        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo, 'Error records de Alertas de Cumplimiento Montos Máximos',
                'Error en el records de Parámetros transaccionales:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function edit($id){
        try{
            $item = AlertaCumplimientoMontoMaximo::find($id);
            if(is_null($item)){
                return "No existe la alerta de cumplimiento de monto máximo";
            }
            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de editar alerta de cumplimiento monto máximo',
                "Ingreso a la vista de edición de alerta de cumplimiento monto máximo ID:{$id}",
                Auth::user()->id
            );

            $estatusAlertaCumplimiento = [];

            foreach(EstatusAlertaCumplimiento::all() as $eac){
                $estatusAlertaCumplimiento[$eac->nombre] = $eac->id;
            }

            return view('mods.alertas_cumplimientos.montos_maximos.formEdit')
                ->with([
                    'item' => $item,
                    'title' => 'Editar alerta monto máxmo',
                    'route' => route('alertaMontoMaximo.update', ['id' => $id]),
                    'estatusAlertaCumplimiento' => $estatusAlertaCumplimiento
                ]);
        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de editar alerta de cumplimiento monto máximo',
                "Error en carga de vista para editar alerta de cumplimiento monto máximo: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function update(Request $request, $id){
        $user = Auth::user();
        try{

            $rules = [
                'estatus_alerta_cumplimiento_id' => [
                     'required',
                     function($attribute, $value, $fail) use ($request) {
                        $found = false;
                        foreach(EstatusAlertaCumplimiento::all() as $eac){
                            if($value == $eac->id){
                                $found = true;
                                break;
                            }
                        }
                        if(!$found){
                            $fail("Estatus no existe");
                        }
                    }
                ],
                'comentarios' => [
                    'required', 'string'

                ]
            ];
            $messages = [
                'estatus_alerta_cumplimiento_id.required' => 'Estatus es obligatorio',
                'comentarios.required' => 'Comentarios es obligatorio',
                'comentarios.string' => 'Comentarios es inválido',
            ];
            $validator = Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'message' => 'Validación de formulario'
                ], 400);
            }

            $alerta = AlertaCumplimientoMontoMaximo::find($id);
            if(is_null($alerta)){
                return response()->json("No existe la alerta de cumplimiento de monto máximo", 400);
            }
            $oldDataAlerta = $alerta;
            $arrayOldAlerta = $oldDataAlerta->toArray();

            $alerta->estatus_alerta_cumplimiento_id = $request->estatus_alerta_cumplimiento_id;
            $alerta->comentarios = $request->comentarios;
            $alerta->updated_by = $user->id;
            $alerta->save();

            // Auditoria
            $historial = new HistorialAlertaCumplimientoMontoMaximo();
            $historial->alerta_cumplimiento_monto_maximo_id = $alerta->id;
            $historial->user_id = $user->id;
            $historial->operacion = Constants::ALERTA_CUMPLIMIENTO_OPERACION_ACTUALIZACION;

            $arrayUpdatedAlerta = $alerta->toArray();
            $detectedUpdatedAlerta = array_diff_assoc($arrayUpdatedAlerta, $arrayOldAlerta);
            $jsonUpdatedData = json_encode($detectedUpdatedAlerta);
            $historial->data = (json_last_error() === JSON_ERROR_NONE) ? $jsonUpdatedData : null;

            $historial->save();

            Utils::MakeLog(
                $this->modulo, 'Edición de alerta de cumplimiento de monto máximo',
                "El usuario editó la alerta de cumplimiento de monto máximo ID:{$alerta->id}",
                $user->id
            );
            return response()->json([
                'message' => 'Registro actualizado', 'result' => true
            ], 200);

        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al editar alerta de cumplimiento monto máximo',
                "Error en la edición de alerta de cumplimiento monto máximol: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                $user->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function auditoriaById(Request $request, $id)
    {
        try{

            $alerta = AlertaCumplimientoMontoMaximo::find($id);
            if(is_null($alerta)){
                return "No existe la alerta de cumplimiento de montos máximos";
            }

            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de historial de alerta de cumplimiento de montos máximos',
                "Ingreso a la vista de historial del alerta de cumplimiento de montos máximos ID:{$id}",
                Auth::user()->id
            );

            $historial = HistorialAlertaCumplimientoMontoMaximo::where('alerta_cumplimiento_monto_maximo_id', $id)
                ->orderBy('created_at', 'desc')
                ->get();

            foreach($historial as $h) {
                $user = User::find($h->user_id);
                $h->user_names = $user ? "{$user->nombre} {$user->apellido}" : '--';
            }

            $title = 'Auditoría de Alerta de Cumpliento de Montos Máximos';

            return view('mods.alertas_cumplimientos.montos_maximos.historial',
            compact('title', 'alerta', 'historial')
            );

        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de historial de alerta de cumplimiento de monto máximo',
                "Error en carga de vista para historial de alerta de cumplimiento de monto máximo: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }

    public function transaccionesAfectadasById(Request $request, $id)
    {

        try{
            $alerta = AlertaCumplimientoMontoMaximo::find($id);
            $tacmm=TransaccionesAfectadasCumplimientoMontoMaximo::where('alerta_cumplimiento_monto_maximo_id',$id)->get();
            $trxs=[];
            foreach ($tacmm as $t) {
                switch ($t->tabla_referencial_nombre) {
                    case Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO:
                        $transf = tbl_sol_transf::where('tran_cod',$t->tabla_referencial_id)->with('cliente')->first();
                        array_push($trxs, ['transaccion' => $transf, 'alertaCumplimentoAfectada' => $t]);
                        break;
                    case Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO:
                        $transf = incoming::where('id', $t->tabla_referencial_id)->first();
                        array_push($trxs, ['transaccion' => $transf, 'alertaCumplimentoAfectada' => $t]);
                        break;
                }
                
            }

            // Reordenar el arreglo $trxs por la fecha de creación de la transacción
            $trxs = collect($trxs)->sortBy('transaccion.created_at')->values()->all();

            $title = 'Detalle de Alerta de Cumpliento de Montos Máximos';

            return view('mods.alertas_cumplimientos.montos_maximos.transaccionesAfectadas', compact('alerta','trxs', 'title'));
        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error detalle de alertas de cumplimientos de montos máximos', 'Error al ingresar en el detalle :' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function recordsOutputFile(fpdf $fpdf, Request $request)
    {
        try{

            $filtros = [];

            $model = AlertaCumplimientoMontoMaximo::with([
                'tipoAlerta', 'parametroTransaccional', 'estatusAlerta'
            ]);

            if ($request->fechaTransaccion != null) {
                $fechaTransaccion = Carbon::createFromFormat("d.m.Y", $request->fechaTransaccion);
                $model->whereBetween('fecha_transaccion', [$fechaTransaccion->format('Y-m-d')." 00:00:00", $fechaTransaccion->format('Y-m-d')." 23:59:59"]);
                $filtros['fechaTransaccion'] = "Fecha de transacción: ".$request->fechaTransaccion->format('d/m/Y');
            }

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('fecha_transaccion', '>=', $desde->format('Y-m-d'));
                $filtros['fecha_desde'] = "Desde: ".$desde->format('d/m/Y');
            }

            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('fecha_transaccion', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('fecha_transaccion', '<=', $hasta->format('Y-m-d'));
                }
                $filtros['fecha_hasta'] = "Hasta ".$hasta->format('d/m/Y');
            }

            if ($request->id != null){
                $model->where('id', $request->id);
                $filtros['id'] = "Código de alerta " . $request->id;
            }

            if ($request->tipoAlerta != null){
                $model->where('tipo_alerta_cumplimiento_id', $request->tipoAlerta);
                foreach(TipoAlertaCumplimiento::all() as $tac){
                    if($tac->id == $request->tipoAlerta){
                        $filtros['tipoAlerta'] = $tac->nombre;
                    }
                }
            }

            if ($request->tiposCliente != null){
                $model->where('tipo_cliente', $request->tiposCliente);
                foreach($this->tiposCliente as $key => $val){
                    if($val == $request->tiposCliente){
                        $filtros['tiposCliente'] = "Tipo cliente " . $key;
                    }
                }
            }

            if ($request->moneda != null){
                $model->where('moneda', $request->moneda);
                $filtros['moneda'] = "Moneda {$request->moneda}";
            }

            if ($request->montoMax != null){
                $model->where('monto_maximo', $request->montoMax);
                $filtros['montoMax'] = "Monto máximo {$request->montoMax}";
            }

            if ($request->codAccesoCliente != null){
                $model->where('acceso_cod_cli', $request->codAccesoCliente);
                $filtros['codAccesoCliente'] = "Código acceso cliente {$request->codAccesoCliente}";
            }

            if ($request->nombreCliente != null){
                $model->where('nombre_cliente', $request->nombreCliente);
                $filtros['nombreCliente'] = "Nombre cliente {$request->nombreCliente}";
            }

            if ($request->montoTransaccion != null){
                $model->where('monto_transaccion', $request->montoTransaccion);
                $filtros['montoTransaccion'] = "Monto transacción {$request->montoTransaccion}";
            }

            if ($request->cuenta != null){
                $model->where('cuenta_bancaria', $request->cuenta);
                $filtros['cuenta'] = "Cuenta {$request->cuenta}";
            }

            if ($request->tipoOperacion != null){
                $model->where('tipo_transaccion', $request->tipoOperacion);
                foreach($this->tiposTransaccion as $key => $val){
                    if($val == $request->tipoOperacion){
                        $filtros['tipoOperacion'] = "Transacción " . $key;
                    }
                }
            }

            if ($request->estatus != null){
                $model->where('estatus_alerta_cumplimiento_id', $request->estatus);
                foreach(EstatusAlertaCumplimiento::all() as $eac){
                    if($eac->id == $request->estatus){
                        $filtros['estatus'] = "Estatus {$eac->nombre}";
                    }
                }
            }

            $dataReport = $model->get();

            switch($request->type)
            {
                case 'pdf':

                    $font = 'Arial';
                    $h = 9;
                    $dataCellHeight = 9;
                    $h1 = 6;
                    $font_sm = 8;
                    $font_bg = 14;

                    $fpdf->AddPage('L');
                    $fpdf->SetAutoPageBreak(false);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                    $fpdf->SetFont($font, '', 7);
                    $fpdf->SetFont($font, 'B', 12);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, Carbon::now()->format('d/m/Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(35);
                    $fpdf->SetFont($font, 'B', 15);
                    $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper("Reporte de alertas de cumplimiento de montos máximos")), 0, 0, "C");
                    $fpdf->setY(40);

                    // width requerido a completar en la tabla: 273
                    $headWidthID = 14;
                    $headWidthFecha = 27;
                    $headWidthTipo = 22;
                    $headWidthCliente = 10;
                    $headWidthMoneda = 10;
                    $headWidthMontoMax = 30;
                    $headWidthNombreCliente = 65;
                    $headWidthMontoTransaccion = 30;
                    $headWidthCuenta = 25;
                    $headWidthTransaccion = 20;
                    $headWidthEstatus = 20;

                    $fpdf->ln();
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);
                    $fpdf->SetFont($font, 'B', 9);

                    if(count($filtros) > 0){
                        $leyendaFiltros = "";
                        $iter = 0;
                        foreach($filtros as $f){
                            $leyendaFiltros .= $iter > 0 ? ". " : "";
                            $leyendaFiltros .= $f;
                            $iter++;
                        }
                        $fpdf->MultiCell(0, $h, utf8_decode($leyendaFiltros), 1, "L", true);
                    }

                    $fpdf->ln();
                    $fpdf->SetFont($font, 'B', 10);
                    $fpdf->SetFillColor(224, 224, 224);
                    $fpdf->SetTextColor(0, 0, 0);

                    $fpdf->Cell($headWidthID, $h, utf8_decode(mb_strtoupper("Cod.")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthFecha, $h, utf8_decode(mb_strtoupper("Fecha")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthTipo, $h, utf8_decode(mb_strtoupper("Tipo")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthCliente, $h, utf8_decode(mb_strtoupper("Cli")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthMoneda, $h, utf8_decode(mb_strtoupper("Mon")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthMontoMax, $h, utf8_decode(mb_strtoupper("Monto Max.")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthNombreCliente, $h, utf8_decode(mb_strtoupper("Código - Nombre Cliente")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthMontoTransaccion, $h, utf8_decode(mb_strtoupper("Monto Trans.")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthCuenta, $h, utf8_decode(mb_strtoupper("Cuenta")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthTransaccion, $h, utf8_decode(mb_strtoupper("Trans.")), 1, 0, "C", 1);
                    $fpdf->Cell($headWidthEstatus, $h, utf8_decode(mb_strtoupper("Estatus")), 1, 0, "C", 1);

                    $fpdf->ln();

                    $fpdf->SetTextColor(0, 0, 0);

                    foreach ($dataReport as $r) {

                        $fpdf->SetFont($font, '', 7);

                        $fpdf->Cell($headWidthID, $dataCellHeight, utf8_decode(mb_strtoupper($r->id)), 1, 0, "C");
                        $fpdf->Cell($headWidthFecha, $dataCellHeight, utf8_decode(mb_strtoupper($r->fecha_transaccion->format('d/m/Y h:i a'))), 1, 0, "C");

                        $tipoAlertaStr = "";
                        switch ($r->tipoAlerta->id) {
                            case Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL:
                                $tipoAlertaStr = "Individual";
                                break;
                            case Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA:
                                $tipoAlertaStr = "Acumulado";
                                break;
                            default:
                                break;
                        }
                        $fpdf->Cell($headWidthTipo, $dataCellHeight, utf8_decode(mb_strtoupper($tipoAlertaStr)), 1, 0, "C");

                        $tipoClienteStr = "";
                        switch ($r->tipo_cliente) {
                            case Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL:
                                $tipoClienteStr = "Nat.";
                                break;
                            case Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO:
                                $tipoClienteStr = "Jur.";
                                break;
                            default:
                                break;
                        }
                        $fpdf->Cell($headWidthCliente, $dataCellHeight, utf8_decode(mb_strtoupper($tipoClienteStr)), 1, 0, "C");

                        $fpdf->Cell($headWidthMoneda, $dataCellHeight, utf8_decode(mb_strtoupper($r->moneda)), 1, 0, "C");
                        $fpdf->Cell($headWidthMontoMax, $dataCellHeight,
                            utf8_decode(isset($r->monto_maximo) ? (strlen(number_format($r->monto_maximo, 2)) > 20 ? substr(number_format($r->monto_maximo, 2), 0, 20) . '...' : number_format($r->monto_maximo, 2)) : ''), 1, 0, 'C', 0
                        );

                        $fpdf = $this->truncateTextInCell($fpdf, $headWidthNombreCliente, $dataCellHeight, utf8_decode(mb_strtoupper("{$r->acceso_cod_cli} - {$r->nombre_cliente}")), 1, 0,"C");

                        $fpdf->Cell($headWidthMontoTransaccion, $dataCellHeight,
                            utf8_decode(isset($r->monto_transaccion) ? (strlen(number_format($r->monto_transaccion, 2)) > 20 ? substr(number_format($r->monto_transaccion, 2), 0, 20) . '...' : number_format($r->monto_transaccion, 2)) : ''), 1, 0, 'C', 0
                        );
                        $fpdf->Cell($headWidthCuenta, $dataCellHeight, utf8_decode(mb_strtoupper($r->cuenta_bancaria)), 1, 0, "C");
                        $fpdf->Cell($headWidthTransaccion, $dataCellHeight, utf8_decode(mb_strtoupper($r->tipo_transaccion_label)), 1, 0, "C");

                        $fpdf = $this->truncateTextInCell($fpdf, $headWidthEstatus, $dataCellHeight, utf8_decode(mb_strtoupper($r->estatusAlerta->nombre)), 1, 0,"C");

                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180) {
                            $fpdf->AddPage('L');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
                            $fpdf->SetFont($font, '', 7);
                            $fpdf->setY(50);
                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, $h, utf8_decode(mb_strtoupper("Reporte de Movimientos de Cuentas de Fideicomiso")), 0, 0, "C");
                            $fpdf->setY(60);

                            $fpdf->ln();
                            $fpdf->SetFont($font, 'B', 10);
                            $fpdf->SetFillColor(224, 224, 224);
                            $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->Cell($headWidthID, $h, utf8_decode(mb_strtoupper("Cod.")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthFecha, $h, utf8_decode(mb_strtoupper("Fecha")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthTipo, $h, utf8_decode(mb_strtoupper("Tipo")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthCliente, $h, utf8_decode(mb_strtoupper("Cli")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthMoneda, $h, utf8_decode(mb_strtoupper("Mon")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthMontoMax, $h, utf8_decode(mb_strtoupper("Monto Max.")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthNombreCliente, $h, utf8_decode(mb_strtoupper("Cliente")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthMontoTransaccion, $h, utf8_decode(mb_strtoupper("Monto Trans.")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthCuenta, $h, utf8_decode(mb_strtoupper("Cuenta")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthTransaccion, $h, utf8_decode(mb_strtoupper("Trans.")), 1, 0, "C", 1);
                            $fpdf->Cell($headWidthEstatus, $h, utf8_decode(mb_strtoupper("Estatus")), 1, 0, "C", 1);

                            $fpdf->SetTextColor(0, 0, 0);

                            $fpdf->ln();
                        }
                    }

                    $fpdf->SetY(263);

                    $fpdf->SetFont($font, '', 7);

                    $fpdf->Output('I', "AlertasCumplimientosMontosMaximos.pdf", true);

                    break;
                case 'xls':

                    $i = 0;
                    $item = [];

                    $data = [];
                    $i = 0;

                    $tmpTitle = "";

                    $tmpTitle .= sprintf("<tr>");
                    $tmpTitle .= sprintf(utf8_decode("<th>Reporte de Movimientos de Cuentas de Fideicomiso.</th>"));
                    $tmpTitle .= sprintf("<th></th>");
                    $tmpTitle .= sprintf("</tr>");
                    $tmpTitle .= sprintf("<tr>");
                    $tmpTitle .= sprintf("<th></th>");
                    $tmpTitle .= sprintf("</tr>");

                    $tmpData = "";

                    $tmpData .= sprintf("<tr>");
                    $tmpData .= sprintf(utf8_decode("<th>FECHA DE EMISIÓN: </th>"));
                    $tmpData .= sprintf("<th>%s</th>", Carbon::now()->format('d/m/Y h:i a'));
                    $tmpData .= sprintf("</tr>");

                    $tmpData .= sprintf("<tr>");
                    $tmpData .= sprintf(utf8_decode("<th> </th>"));
                    $tmpData .= sprintf("</tr>");

                    if(count($filtros) > 0){
                        $leyendaFiltros = "";
                        $iter = 0;
                        foreach($filtros as $f){
                            $leyendaFiltros .= sprintf("<tr><td>%s</td></tr>", $f);
                            $iter++;
                        }
                        $tmpData .= $leyendaFiltros;
                    }

                    $tmpData .= sprintf("<tr>");
                    $tmpData .= sprintf("</tr>");


                    $tmpData .= sprintf("<tr>");
                    $tmpData .= sprintf("<th>Código</th>");
                    $tmpData .= sprintf("<th>Fecha transacción</th>");
                    $tmpData .= sprintf("<th>Tipo</th>");
                    $tmpData .= sprintf("<th>Cliente</th>");
                    $tmpData .= sprintf("<th>Moneda</th>");
                    $tmpData .= sprintf(utf8_decode("<th>Monto máximo</th>"));
                    $tmpData .= sprintf(utf8_decode("<th>Código - Nombre Cliente</th>"));
                    $tmpData .= sprintf(utf8_decode("<th>Monto transacción</th>"));
                    $tmpData .= sprintf("<th>Cuenta</th>");
                    $tmpData .= sprintf(utf8_decode("<th>Transacción</th>"));
                    $tmpData .= sprintf("<th>Estatus</th>");
                    $tmpData .= sprintf("</tr>");

                    foreach ($dataReport as $r) {
                        $tmpData .= sprintf("<tr>");
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->id)));
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->fecha_transaccion->format('d/m/Y h:i a'))));

                        $tipoAlertaStr = "";
                        switch ($r->tipoAlerta->id) {
                            case Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL:
                                $tipoAlertaStr = "Individual";
                                break;
                            case Constants::TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA:
                                $tipoAlertaStr = "Acumulado";
                                break;
                            default:
                                break;
                        }
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($tipoAlertaStr)));

                        $tipoClienteStr = "";
                        switch ($r->tipo_cliente) {
                            case Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL:
                                $tipoClienteStr = "Nat.";
                                break;
                            case Constants::PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO:
                                $tipoClienteStr = "Jur.";
                                break;
                            default:
                                break;
                        }
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($tipoClienteStr)));

                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->moneda)));

                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper(
                            utf8_decode(isset($r->monto_maximo) ? (strlen(number_format($r->monto_maximo, 2)) > 20 ? substr(number_format($r->monto_maximo, 2), 0, 20) . '...' : number_format($r->monto_maximo, 2)) : '')
                        )));

                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper("{$r->acceso_cod_cli} - {$r->nombre_cliente}")));

                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper(
                            utf8_decode(isset($r->monto_transaccion) ? (strlen(number_format($r->monto_transaccion, 2)) > 20 ? substr(number_format($r->monto_transaccion, 2), 0, 20) . '...' : number_format($r->monto_transaccion, 2)) : '')
                        )));

                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->cuenta_bancaria)));
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->tipo_transaccion_label)));
                        $tmpData .= sprintf("<td>%s</td>", utf8_decode(mb_strtoupper($r->estatusAlerta->nombre)));

                        $tmpData .= sprintf("</tr>");
                    }

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('AlertasCumplimientosMontosMaximos') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo <<<EOF
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<!--[if gte mso 9]><xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>Hoja1</x:Name>
    <x:WorksheetOptions>
     <x:Print>
      <x:ValidPrinterInfo/>
     </x:Print>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml><![endif]-->
<style>
table { border-collapse:collapse; }
th, td { border:0.1px solid black; }
/*th { background-color: #244d9a; color: white; }*/
td { mso-number-format:"\@"; } /* Trata todo como texto */
</style>
</head>
<body>
<table>
EOF;
                    echo "<table border='0'>$tmpTitle</table>";
                    echo "<table border='1'>$tmpData</table>";
                    echo "</body></html>";

                    break;
                default:

                    break;
            }
        } catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error reporte de alertas de cumplimientos de montos máximos', 'Error la generación de reporte:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    function truncateTextInCell($fpdf, $w, $h, $txt, $border=0, $ln=0, $align='', $fill=false, $link='', $cut=false) {
        if ($fpdf->GetStringWidth($txt) > $w) {
            $max_w = $w - 2; // Reserva 2mm para los puntos suspensivos

            while ($fpdf->GetStringWidth($txt . '...') > $max_w) {
                $txt = substr($txt, 0, -1);
            }
            $txt .= '...';
        }

        $fpdf->Cell($w, $h, $txt, $border, $ln, $align, $fill, $link, $cut);
        return $fpdf;
    }

    function detalle($id)
    {
        try {

            $alerta = AlertaCumplimientoMontoMaximo::find($id);
            if(is_null($alerta)){
                return "No existe la alerta de cumplimiento de montos máximos";
            }

            Utils::MakeLog(
                $this->modulo, 'Ingreso a la vista de transacciones afectadas en alerta de cumplimiento de montos máximos',
                "Ingreso a la vista de transacciones afectadas en alerta de cumplimiento de montos máximos ID:{$id}",
                Auth::user()->id
            );

            // Buscar aqui la transferencia o incoming relacionados...

            $outgoings = null;
            $incomings = null;

            switch($alerta->tabla_referencial_nombre){
                case Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO:

                    $outgoings = tbl_sol_transf::select(DB::raw('
                            cmu_sol_transf.tran_cod,
                            cmu_sol_transf.created_at,
                            cmu_sol_transf.tran_cod,
                            cmu_sol_transf.tran_ccuenta,
                            cmu_sol_transf.tran_benef_cta,
                            cmu_sol_transf.tran_tipo_transf,
                            cmu_sol_transf.tran_prop_otros,
                            cmu_sol_transf.tran_benef_nomb,
                            cmu_sol_transf.tran_fch_valor,
                            cmu_sol_transf.tran_monto,
                            cmu_sol_transf.tran_moneda,
                            cmu_sol_transf.tran_bco1_nomb,
                            cmu_sol_transf.tran_bco2_nomb,
                            cmu_sol_transf.tran_status,
                            cmu_sol_transf.tran_refer,
                            cmu_sol_transf.tran_cod_cli,
                            cmu_sol_transf.tran_anulada_motivo,
                            cmu_sol_transf.tran_bco1_iban,
                            cmu_sol_transf.tran_bco1_aba,
                            cmu_sol_transf.tran_bco1_swift,
                            cmu_sol_transf.tran_bco2_aba,
                            cmu_sol_transf.tran_bco2_swift,
                            cmu_sol_transf.tran_bco1_pais,
                            cmu_sol_transf.tran_benef_dpago,
                            cmu_sol_transf.tran_icustodio,
                            cmu_sol_transf.cli_bncmiga_id,
                            cmu_sol_transf.cli_bncmiga_name,
                            cmu_sol_transf.tran_refer_core,
                            cmu_sol_transf.tran_benef_dir,
                            cmu_sol_transf.tran_bco1_dir,
                            cmu_sol_transf.tran_bco1_country,
                            cmu_sol_transf.tran_benef_country,
                            cust.per_sncorto as corresponsal,
                            per_personas.per_sncorto,
                            per_personas.per_ctipo
                            '
                        ))
                        ->with('aud_T')
                        ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
                        ->leftJoin('per_personas as cust', 'cust.per_icodigo', 'cmu_sol_transf.tran_icustodio')
                        ->where('cmu_sol_transf.tran_cod', $alerta->tabla_referencial_id)
                        ->get();

                    foreach($outgoings as $o){

                        $cliente = DB::connection("oracle")->select("
                            SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                            FROM TPERSONA PER
                            INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                AND CU.FHASTA = FNCFHASTA()
                                AND CU.CCUENTA LIKE '4%'
                                AND CU.CESTATUSCUENTA = '002'
                            WHERE PER.FHASTA = FNCFHASTA()
                            AND CU.CCUENTA = '{$o->tran_ccuenta}'
                        ");
                        if(count($cliente) > 0){
                            $o->core_acceso_cod_cli = $cliente[0]->core_acceso_cod_cli;
                            $o->core_acceso_nombres = $cliente[0]->core_acceso_nombres;
                            $o->core_tipo_persona = $cliente[0]->tipo_persona;
                        }else{
                            $o->core_acceso_cod_cli = null;
                            $o->acceso_nombres = null;
                            $o->core_tipo_persona = null;
                        }
                    }

                    break;

                case Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO:

                    $tipoClienteCore = "";
                    switch ($alerta->tipo_cliente) {
                        case 'N':
                            $tipoClienteCore = "NAT";
                            break;
                        case 'J':
                            $tipoClienteCore = "JUR";
                            break;
                        default:
                            break;
                    }

                    $incomingsFoundPrefilted = incoming::where('id', $alerta->tabla_referencial_id)->get();

                    foreach($incomingsFoundPrefilted as $ifp){
                        $cliente = DB::connection("oracle")->select("
                            SELECT PER.CPERSONA as core_acceso_cod_cli, PER.NOMBRELEGAL as core_acceso_nombres, PER.CTIPOPERSONA as tipo_persona
                            FROM TPERSONA PER
                            INNER JOIN TCUENTA CU ON CU.CPERSONA_CLIENTE = PER.CPERSONA
                                AND CU.FHASTA = FNCFHASTA()
                                AND CU.CCUENTA LIKE '4%'
                                AND CU.CESTATUSCUENTA = '002'
                            WHERE PER.FHASTA = FNCFHASTA()
                            AND CU.CCUENTA = '{$ifp->ic_cuenta_cli}'
                        ");

                        if(count($cliente) > 0 && $cliente[0]->tipo_persona == $tipoClienteCore){
                            $incomings[] = $ifp;
                                if(count($cliente) > 0){
                                $ifp->core_acceso_cod_cli = $cliente[0]->core_acceso_cod_cli;
                                $ifp->core_acceso_nombres = $cliente[0]->core_acceso_nombres;
                                $ifp->core_tipo_persona = $cliente[0]->tipo_persona;
                            }else{
                                $ifp->core_acceso_cod_cli = null;
                                $ifp->acceso_nombres = null;
                                $ifp->core_tipo_persona = null;
                            }
                        }
                    }

                    break;
            }

            $title = 'Detalle de Alerta de Cumpliento de Montos Máximos';

            return view('mods.alertas_cumplimientos.montos_maximos.detalle',
            compact('title', 'alerta', 'incomings', 'outgoings')
            );

        } catch (\Exception $e){
            Utils::MakeLog(
                $this->modulo, 'Error al ingresar a la vista de trasnsacciones afectadas en alerta de cumplimiento de monto máximo',
                "Error en carga de vista de trasnsacciones afectadas en alerta de cumplimiento de monto máximo: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::user()->id
            );
            return response()->json("Error en el servidor");
        }
    }
}
