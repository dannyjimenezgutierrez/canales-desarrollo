<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Services\CategoriaContableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CategoriasContablesController extends Controller
{
    public $title;
    public $description;
    public $privileges = [];
    public $modulo = 'CategoriasContables';

    private $categoriaContableService;

    public function __construct(CategoriaContableService $categoriaContableService)
    {
        $this->title = 'Categorías Contables';
        $this->description = 'Parametrización de Categorías Contables Multimoneda';
        $this->categoriaContableService = $categoriaContableService;
    }

    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.categoriasContables.index', compact('title', 'description', 'privileges'));
    }

    public function verificarCodigoContable(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'codigo_contable' => 'required|string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $codigoContable = trim($request->codigo_contable);
            $result = $this->categoriaContableService->consultarCodigoContable($codigoContable);

            Utils::MakeLog(
                $this->modulo,
                'Verificar código contable',
                'Consulta código contable: ' . $codigoContable . ' | resultado: ' . json_encode($result),
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error verificar código contable',
                'Error al consultar código contable: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'message' => 'Error en el servidor',
            ], 500);
        }
    }

    public function diagnosticarMultimoneda(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'codigo_contable' => 'required|string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $codigoContable = trim($request->codigo_contable);
            $result = $this->categoriaContableService->diagnosticarMultimoneda($codigoContable);

            Utils::MakeLog(
                $this->modulo,
                'Diagnosticar multimoneda',
                'Diagnóstico multimoneda código: ' . $codigoContable . ' | resultado: ' . json_encode($result),
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error diagnosticar multimoneda',
                'Error al diagnosticar multimoneda: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'message' => 'Error en el servidor',
            ], 500);
        }
    }

    public function habilitarMultimoneda(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'codigo_contable' => 'required|string|max:50',
                'categorias' => 'nullable|array',
                'categorias.*' => 'string|max:50',
                'operaciones' => 'nullable|array',
                'operaciones.*.categoria' => 'required_with:operaciones|string|max:50',
                'operaciones.*.grupo_balance' => 'nullable|string|max:50',
                'operaciones.*.accion' => 'required_with:operaciones|in:solo_mm,solo_reemplazo,reemplazo_mm',
                'operaciones.*.codigo_contable_nuevo' => 'nullable|string|max:50',
                'operaciones.*.comando_cuenta_automatica' => 'nullable|string|max:255',
                'operaciones.*.estructura_cuenta' => 'nullable|string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Datos inválidos',
                    'validationErrors' => $validator->errors(),
                ], 422);
            }

            $codigoContable = trim($request->codigo_contable);
            $categorias = $request->input('categorias', []);
            $operaciones = $request->input('operaciones', []);

            $result = $this->categoriaContableService->habilitarMultimoneda(
                $codigoContable,
                is_array($categorias) ? $categorias : [],
                is_array($operaciones) ? $operaciones : []
            );

            Utils::MakeLog(
                $this->modulo,
                'Habilitar multimoneda',
                'Habilitación multimoneda código: ' . $codigoContable
                    . ' | categorías: ' . json_encode($categorias)
                    . ' | operaciones: ' . json_encode($operaciones)
                    . ' | resultado: ' . json_encode($result),
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo,
                'Error habilitar multimoneda',
                'Error al habilitar multimoneda: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),
                Auth::id()
            );

            return response()->json([
                'ok' => false,
                'message' => 'Error en el servidor',
            ], 500);
        }
    }
}
