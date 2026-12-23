<?php

namespace App\Http\Controllers;

use App\Services\ComprobanteContableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ComprobantesContablesController extends Controller
{
    public $modulo = 'ComprobantesContables';

    private $comprobantes;

    public function __construct(ComprobanteContableService $comprobantes)
    {
        $this->comprobantes = $comprobantes;
    }

    public function index()
    {
        $title = 'Contabilidad';
        $description = 'Comprobantes contables';
        $privileges = [];

        return view(
            'mods.ComprobantesContables.index',
            compact('title', 'description', 'privileges')
        );
    }

    public function lista(Request $request)
    {
        $estatus = $request->get('estatus', 'ingresado');
        if (!in_array($estatus, ['ingresado', 'autorizado', 'negado'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Capa no válida',
            ], 422);
        }

        return response()->json(
            $this->comprobantes->listar($estatus, $request->get('pagina', 1), [
                'orden' => $request->get('orden', 'desc'),
                'por_pagina' => $request->get('por_pagina', 5),
                'busqueda' => $request->get('busqueda', ''),
            ])
        );
    }

    public function ver($id)
    {
        $resultado = $this->comprobantes->detalle($id);
        $codigo = $resultado['ok'] ? 200 : 404;

        return response()->json($resultado, $codigo);
    }

    public function fecha()
    {
        return response()->json($this->comprobantes->consultarFecha());
    }

    public function alinearFecha(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha' => 'required|date_format:Y-m-d',
            'modo' => 'required|in:ABRIR,CERRAR',
        ]);

        if ($validator->fails()) {
            return $this->datosInvalidos($validator);
        }

        return response()->json(
            $this->comprobantes->cambiarFecha($request->fecha, $request->modo)
        );
    }

    public function ingresar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha' => 'required|date_format:Y-m-d',
            'concepto' => 'required|string|max:200',
            'lineas' => 'required|array|min:2',
            'lineas.*.codigo_contable' => 'required|string|max:50',
            'lineas.*.cuenta' => 'required|string|max:50',
            'lineas.*.debito' => 'nullable|numeric|min:0',
            'lineas.*.credito' => 'nullable|numeric|min:0',
            'lineas.*.cotizacion' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return $this->datosInvalidos($validator);
        }

        $resultado = $this->comprobantes->ingresar(
            $this->datosComprobante($request),
            $this->usuarioActual()
        );

        return response()->json($resultado, $resultado['ok'] ? 200 : 422);
    }

    public function codigosContables(Request $request)
    {
        return response()->json(
            $this->comprobantes->buscarCodigosContables($request->get('q', ''))
        );
    }

    public function cuentasAuxiliares(Request $request)
    {
        return response()->json(
            $this->comprobantes->buscarCuentasAuxiliares(
                $request->get('codigo', ''),
                $request->get('fecha', '')
            )
        );
    }

    public function autorizar($id)
    {
        $resultado = $this->comprobantes->autorizar($id, $this->usuarioActual());

        return response()->json($resultado, $resultado['ok'] ? 200 : 422);
    }

    public function negar($id)
    {
        $resultado = $this->comprobantes->negar($id, $this->usuarioActual());

        return response()->json($resultado, $resultado['ok'] ? 200 : 422);
    }

    private function datosComprobante(Request $request)
    {
        $concepto = trim($request->concepto);
        $lineas = [];
        foreach ($request->lineas as $linea) {
            $lineas[] = [
                'codigo_contable' => trim($linea['codigo_contable']),
                'cuenta' => trim($linea['cuenta']),
                'debito' => (float) ($linea['debito'] ?? 0),
                'credito' => (float) ($linea['credito'] ?? 0),
                'cotizacion' => $linea['cotizacion'] ?? '',
                'descripcion' => $concepto,
                'moneda' => strtoupper(trim((string) ($linea['moneda'] ?? 'USD'))),
            ];
        }

        return [
            'fecha' => $request->fecha,
            'concepto' => $concepto,
            'moneda' => $lineas[0]['moneda'] ?? 'USD',
            'lineas' => $lineas,
        ];
    }

    private function usuarioActual()
    {
        $usuario = Auth::user();

        return [
            'id' => $usuario->id,
            'nombre' => trim($usuario->nombre . ' ' . $usuario->apellido),
            'codigo_core' => trim((string) $usuario->usuario_core),
        ];
    }

    private function datosInvalidos($validator)
    {
        return response()->json([
            'ok' => false,
            'message' => $validator->errors()->first() ?: 'Datos inválidos',
            'validationErrors' => $validator->errors(),
        ], 422);
    }
}
