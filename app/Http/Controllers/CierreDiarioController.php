<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Services\CierreDiarioService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CierreDiarioController extends Controller
{
    public $title;
    public $description;
    public $privileges = [];
    public $modulo = 'CierreDiario';

    private $cierreDiarioService;

    public function __construct(CierreDiarioService $cierreDiarioService)
    {
        $this->title = 'Cierre diario';
        $this->description = 'Ejecución unificada del cierre diario en el core';
        $this->cierreDiarioService = $cierreDiarioService;
    }

    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;
        $steps = $this->cierreDiarioService->getSteps();
        $accountingDate = $this->cierreDiarioService->getCoreAccountingDate();
        $accountingDateLabel = $accountingDate
            ? Carbon::parse($accountingDate)->format('d/m/Y')
            : null;

        return view(
            'mods.cierreDiario.index',
            compact(
                'title',
                'description',
                'privileges',
                'steps',
                'accountingDate',
                'accountingDateLabel'
            )
        );
    }

    public function ejecutar(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'fecha' => 'required|date_format:Y-m-d',
                'codigo' => 'required|string|max:20',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'stopped' => true,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $result = $this->cierreDiarioService->executeStep(
                $request->fecha,
                $request->codigo
            );

            Utils::MakeLog(
                $this->modulo,
                'Ejecutar paso de cierre diario',
                $request->codigo . ' | fecha: ' . $request->fecha
                    . ' | resultado: ' . json_encode($result),
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error ejecutar cierre diario',
                $e->getMessage() . ' | file: ' . $e->getFile()
                    . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'stopped' => true,
                'message' => 'Error en el servidor',
                'errors' => [],
            ], 500);
        }
    }

    public function estado(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'fecha' => 'required|date_format:Y-m-d',
                'codigo' => 'required|string|max:20',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'stopped' => true,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $result = $this->cierreDiarioService->consultStepStatus(
                $request->fecha,
                $request->codigo
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error consultar estado cierre diario',
                $e->getMessage() . ' | file: ' . $e->getFile()
                    . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'stopped' => true,
                'message' => 'Error en el servidor',
                'errors' => [],
            ], 500);
        }
    }

    public function liberar(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'fecha' => 'required|date_format:Y-m-d',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'stopped' => true,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $result = $this->cierreDiarioService->releaseStuckDay(
                $request->fecha
            );

            Utils::MakeLog(
                $this->modulo,
                'Liberar día de cierre trabado',
                'fecha: ' . $request->fecha
                    . ' | resultado: ' . json_encode($result),
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error liberar cierre diario',
                $e->getMessage() . ' | file: ' . $e->getFile()
                    . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'stopped' => true,
                'message' => 'Error en el servidor',
                'errors' => [],
            ], 500);
        }
    }

    public function fechaContable()
    {
        $fecha = $this->cierreDiarioService->getCoreAccountingDate();

        return response()->json([
            'ok' => $fecha !== null,
            'fecha' => $fecha,
            'fecha_label' => $fecha
                ? Carbon::parse($fecha)->format('d/m/Y')
                : null,
        ]);
    }

    public function historial()
    {
        $days = $this->cierreDiarioService->listHistory();

        return response()->json([
            'ok' => true,
            'days' => $days,
        ]);
    }
}
