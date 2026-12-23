<?php

namespace App\Services;

use App\Extentions\Utils;
use App\Models\ComprobanteContable;
use App\Models\ComprobanteContableLinea;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprobanteContableService
{
    const MAX_REINTENTOS = 5;
    const POR_PAGINA_DEFECTO = 5;
    const TAMANOS_PAGINA = [5, 10, 25, 50, 100, 250, 500];

    private $core;

    public function __construct(ComprobanteContableCore $core)
    {
        $this->core = $core;
    }

    public function listar($estatus, $pagina, array $opciones = [])
    {
        $direccion = $this->direccionOrden($opciones['orden'] ?? 'desc');
        $tamano = $this->tamanoPagina($opciones['por_pagina'] ?? self::POR_PAGINA_DEFECTO);
        $consulta = $this->aplicarBusqueda(
            ComprobanteContable::where('estatus', $estatus),
            $opciones['busqueda'] ?? ''
        );
        $pagina = $this->paginaValida($pagina, $consulta, $tamano);

        $comprobantes = $consulta
            ->orderBy('id', $direccion)
            ->skip(($pagina['numero'] - 1) * $tamano)
            ->take($tamano)
            ->get();

        return [
            'ok' => true,
            'estatus' => $estatus,
            'pagina' => $pagina['numero'],
            'paginas' => $pagina['total'],
            'por_pagina' => $tamano,
            'orden' => $direccion,
            'comprobantes' => $comprobantes->map(function ($item) {
                return $this->resumen($item);
            })->values(),
            'totales' => $this->totales(),
        ];
    }

    private function paginaValida($pagina, $consulta, $tamano)
    {
        $total = (clone $consulta)->count();
        $paginas = max(1, (int) ceil($total / $tamano));
        $numero = min(max(1, (int) $pagina), $paginas);

        return [
            'numero' => $numero,
            'total' => $paginas,
        ];
    }

    private function aplicarBusqueda($consulta, $busqueda)
    {
        $texto = trim((string) $busqueda);
        if ($texto === '') {
            return $consulta;
        }

        $texto = mb_substr($texto, 0, 200);
        $termino = '%' . addcslashes($texto, '%_\\') . '%';

        return $consulta->where(function ($filtro) use ($termino, $texto) {
            $filtro->where('concepto', 'like', $termino)
                ->orWhere('numero_core', 'like', $termino);
            if (ctype_digit($texto)) {
                $filtro->orWhere('id', (int) $texto);
            }
        });
    }

    private function direccionOrden($orden)
    {
        return $orden === 'asc' ? 'asc' : 'desc';
    }

    private function tamanoPagina($solicitado)
    {
        $tamano = (int) $solicitado;
        if (!in_array($tamano, self::TAMANOS_PAGINA, true)) {
            return self::POR_PAGINA_DEFECTO;
        }

        return $tamano;
    }

    public function detalle($id)
    {
        $comprobante = ComprobanteContable::with('lineas')->find($id);
        if (!$comprobante) {
            return [
                'ok' => false,
                'message' => 'El comprobante no existe',
            ];
        }

        $dato = $this->resumen($comprobante);
        $dato['lineas'] = $this->lineasVisibles($comprobante);
        $totales = $this->sumarOficial(
            $comprobante->lineas,
            $comprobante->fechaIso()
        );
        $dato['totales_monto'] = $totales['ok']
            ? $totales
            : $this->sumarLineas($comprobante->lineas);

        return [
            'ok' => true,
            'comprobante' => $dato,
        ];
    }

    public function consultarFecha()
    {
        $resultado = $this->core->consultarFechaAbierta();
        if (!$resultado['ok']) {
            return $resultado;
        }

        return [
            'ok' => true,
            'fecha' => $resultado['fecha'],
            'fecha_label' => $this->etiquetaFecha($resultado['fecha']),
            'message' => $resultado['fecha']
                ? 'Fecha abierta en el core'
                : 'El core no devolvió una fecha abierta',
        ];
    }

    public function buscarCodigosContables($texto)
    {
        return $this->consultarCatalogo(
            'TCUENTACONTABLE',
            'CODIGOCONTABLE',
            'NOMBRECUENTA',
            $texto,
            null
        );
    }

    public function buscarCuentasAuxiliares($codigoContable, $fecha)
    {
        $codigo = trim((string) $codigoContable);
        if ($codigo === '') {
            return [
                'ok' => true,
                'cuentas' => [],
            ];
        }

        try {
            $filas = DB::connection('oracle')
                ->table('TCUENTA')
                ->select('CCUENTA', 'NOMBRECUENTA', 'CMONEDA')
                ->where('FHASTA', DB::raw("'" . Utils::FNCFHASTA() . "'"))
                ->where(function ($filtro) use ($codigo) {
                    $filtro->where('CCUENTA', $codigo)
                        ->orWhere('CCUENTA', 'like', $codigo . '-%');
                })
                ->orderBy('CCUENTA')
                ->limit(50)
                ->get();

            $cuentas = [];
            $cotizaciones = [];
            foreach ($filas as $fila) {
                $moneda = strtoupper((string) $this->valorFila($fila, 'CMONEDA'));
                $cuentas[] = [
                    'codigo' => (string) $this->valorFila($fila, 'CCUENTA'),
                    'nombre' => (string) $this->valorFila($fila, 'NOMBRECUENTA'),
                    'moneda' => $moneda,
                    'cotizacion' => $this->cotizacionDe($moneda, $fecha, $cotizaciones),
                ];
            }

            return [
                'ok' => true,
                'cuentas' => $cuentas,
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => 'No se pudieron cargar las cuentas auxiliares',
                'cuentas' => [],
            ];
        }
    }

    public function cambiarFecha($fecha, $modo)
    {
        $consulta = $this->core->consultarFechaAbierta();
        if (!$consulta['ok']) {
            return $consulta;
        }

        $abierta = $consulta['fecha'];
        $resultado = $modo === 'CERRAR'
            ? $this->core->cambiarEstadoFecha($fecha, 'CERRAR')
            : $this->core->cambiarEstadoFecha($fecha, 'ABRIR', $abierta ?: $fecha);

        if (!$resultado['ok']) {
            return $resultado;
        }

        $actual = $this->core->consultarFechaAbierta();
        $fechaAbierta = $actual['ok'] ? $actual['fecha'] : null;

        return [
            'ok' => true,
            'modo' => $modo,
            'fecha' => $fecha,
            'fecha_abierta' => $fechaAbierta,
            'fecha_label' => $this->etiquetaFecha($fechaAbierta),
            'message' => $modo === 'CERRAR'
                ? 'La fecha quedó cerrada'
                : 'La fecha quedó abierta',
        ];
    }

    public function alinearFecha($fecha)
    {
        $consulta = $this->core->consultarFechaAbierta();
        if (!$consulta['ok']) {
            return $consulta;
        }

        $abierta = $consulta['fecha'];
        if ($abierta === $fecha) {
            return $this->fechaAlineada($fecha, $abierta);
        }

        if ($abierta) {
            $cierre = $this->core->cambiarEstadoFecha($abierta, 'CERRAR');
            if (!$cierre['ok']) {
                return $cierre;
            }
        }

        $apertura = $this->core->cambiarEstadoFecha(
            $fecha,
            'ABRIR',
            $abierta ?: $fecha
        );
        if (!$apertura['ok']) {
            return $apertura;
        }

        return $this->fechaAlineada($fecha, $fecha);
    }

    public function ingresar(array $datos, array $usuario)
    {
        $preparado = $this->prepararLineas($datos);
        if (!$preparado['ok']) {
            return $preparado;
        }
        $datos = $preparado['datos'];

        $cuadre = $this->validarCuadre($datos['lineas']);
        if (!$cuadre['ok']) {
            return $cuadre;
        }

        $tabla = $this->tablaListaParaGuardar();
        if (!$tabla['ok']) {
            return $tabla;
        }

        $usuarioListo = $this->usuarioConCodigoCore($usuario);
        if (!$usuarioListo['ok']) {
            return $usuarioListo;
        }
        $usuario = $usuarioListo['usuario'];
        $datos['codigo_core'] = $usuario['codigo_core'];

        $alineacion = $this->alinearFecha($datos['fecha']);
        if (!$alineacion['ok']) {
            return $alineacion;
        }

        $core = $this->core->ingresarComprobante($datos);
        if (!$core['ok']) {
            return $core;
        }

        $comprobante = $this->guardarIngresado($datos, $usuario, $core);

        Utils::MakeLog(
            'ComprobantesContables',
            'Ingresar comprobante',
            'Comprobante ' . $comprobante->id
                . ' numero core ' . (string) $comprobante->numero_core,
            $usuario['id']
        );

        return [
            'ok' => true,
            'message' => 'Comprobante ingresado. Queda en espera de autorización',
            'comprobante' => $this->resumen($comprobante),
        ];
    }

    public function autorizar($id, array $usuario)
    {
        $comprobante = $this->comprobantePendiente($id);
        if (isset($comprobante['ok']) && !$comprobante['ok']) {
            return $comprobante;
        }

        $usuarioListo = $this->usuarioConCodigoCore($usuario);
        if (!$usuarioListo['ok']) {
            return $usuarioListo;
        }
        $usuario = $usuarioListo['usuario'];

        $alineacion = $this->alinearFecha($comprobante->fechaIso());
        if (!$alineacion['ok']) {
            return $alineacion;
        }

        $resultado = $this->autorizarConAjuste($comprobante, $usuario);
        if (!$resultado['ok']) {
            return $resultado;
        }

        return [
            'ok' => true,
            'message' => 'Comprobante autorizado',
            'comprobante' => $this->resumen($comprobante->fresh()),
        ];
    }

    public function negar($id, array $usuario)
    {
        $comprobante = $this->comprobantePendiente($id);
        if (isset($comprobante['ok']) && !$comprobante['ok']) {
            return $comprobante;
        }

        $usuarioListo = $this->usuarioConCodigoCore($usuario);
        if (!$usuarioListo['ok']) {
            return $usuarioListo;
        }
        $usuario = $usuarioListo['usuario'];

        $alineacion = $this->alinearFecha($comprobante->fechaIso());
        if (!$alineacion['ok']) {
            return $alineacion;
        }

        $datos = $this->datosCore($comprobante);
        if (isset($datos['ok']) && !$datos['ok']) {
            return $datos;
        }
        $datos['codigo_core'] = $usuario['codigo_core'];

        $core = $this->core->negarComprobante($datos);
        if (!$core['ok']) {
            return $core;
        }

        $this->marcarNegado($comprobante, $usuario, $core);

        return [
            'ok' => true,
            'message' => 'Comprobante negado',
            'comprobante' => $this->resumen($comprobante->fresh()),
        ];
    }

    private function autorizarConAjuste(ComprobanteContable $comprobante, array $usuario)
    {
        $ajustes = [];

        for ($intento = 0; $intento < self::MAX_REINTENTOS; $intento++) {
            $datos = $this->datosCore($comprobante);
            if (isset($datos['ok']) && !$datos['ok']) {
                return $datos;
            }
            $datos['codigo_core'] = $usuario['codigo_core'];
            $core = $this->core->autorizarComprobante($datos);
            if ($core['ok']) {
                $this->marcarAutorizado($comprobante, $usuario, $core, $ajustes);

                return ['ok' => true];
            }

            if (!$this->core->esSaldoNegativo($core['message'] ?? '')) {
                return $core;
            }

            $ajuste = $this->corregirSaldoNegativo($core['message'], $ajustes, $usuario);
            if (!$ajuste['ok']) {
                return $ajuste;
            }
        }

        return [
            'ok' => false,
            'message' => 'No se pudo autorizar después de corregir el saldo negativo',
        ];
    }

    private function corregirSaldoNegativo($mensaje, array &$ajustes, array $usuario)
    {
        $categoria = $this->core->extraerCategoria($mensaje);
        $cuenta = $this->core->extraerCuenta($mensaje);
        if ($categoria === null) {
            return [
                'ok' => false,
                'message' => 'No se pudo identificar la categoría para permitir saldo negativo',
            ];
        }

        $clave = $categoria . '|' . (string) $cuenta;
        if (isset($ajustes[$clave])) {
            return [
                'ok' => false,
                'message' => 'La categoría ' . $categoria . ' sigue rechazando el comprobante',
            ];
        }

        $correccion = $this->core->permitirSaldoNegativo($categoria, $cuenta);
        if (!$correccion['ok']) {
            return $correccion;
        }

        $ajustes[$clave] = [
            'categoria' => $categoria,
            'cuenta' => $cuenta,
        ];

        Utils::MakeLog(
            'ComprobantesContables',
            'Permitir saldo negativo',
            'Categoría ' . $categoria . ' cuenta ' . (string) $cuenta,
            $usuario['id']
        );

        return ['ok' => true];
    }

    private function marcarAutorizado(
        ComprobanteContable $comprobante,
        array $usuario,
        array $core,
        array $ajustes
    ) {
        $comprobante->estatus = ComprobanteContable::STATUS_AUTHORIZED;
        $comprobante->user_id_autoriza = $usuario['id'];
        $comprobante->user_nombre_autoriza = $usuario['nombre'];
        $comprobante->autorizado_at = Carbon::now();
        $comprobante->mensaje_core = $core['message'] ?? null;
        $comprobante->ajustes_json = json_encode(array_values($ajustes));
        $comprobante->save();

        Utils::MakeLog(
            'ComprobantesContables',
            'Autorizar comprobante',
            'Comprobante ' . $comprobante->id . ' autorizado',
            $usuario['id']
        );
    }

    private function comprobantePendiente($id)
    {
        $comprobante = ComprobanteContable::with('lineas')->find($id);
        if (!$comprobante || $comprobante->estatus !== ComprobanteContable::STATUS_ENTERED) {
            return [
                'ok' => false,
                'message' => 'El comprobante no está pendiente de autorización',
            ];
        }

        return $comprobante;
    }

    private function marcarNegado(ComprobanteContable $comprobante, array $usuario, array $core)
    {
        $comprobante->estatus = ComprobanteContable::STATUS_DENIED;
        $comprobante->user_id_autoriza = $usuario['id'];
        $comprobante->user_nombre_autoriza = $usuario['nombre'];
        $comprobante->autorizado_at = Carbon::now();
        $comprobante->mensaje_core = $core['message'] ?? null;
        $comprobante->save();

        Utils::MakeLog(
            'ComprobantesContables',
            'Negar comprobante',
            'Comprobante ' . $comprobante->id . ' negado',
            $usuario['id']
        );
    }

    private function guardarIngresado(array $datos, array $usuario, array $core)
    {
        return DB::transaction(function () use ($datos, $usuario, $core) {
            $comprobante = ComprobanteContable::create([
                'numero_core' => $core['numero'] ?? null,
                'fecha_contable' => $datos['fecha'],
                'concepto' => $datos['concepto'],
                'estatus' => ComprobanteContable::STATUS_ENTERED,
                'user_id_carga' => $usuario['id'],
                'user_nombre_carga' => $usuario['nombre'],
                'mensaje_core' => $core['message'] ?? null,
            ]);

            foreach ($datos['lineas'] as $indice => $linea) {
                ComprobanteContableLinea::create([
                    'comprobante_contable_id' => $comprobante->id,
                    'orden' => $indice + 1,
                    'codigo_contable' => $linea['codigo_contable'],
                    'cuenta' => $linea['cuenta'],
                    'debito' => $linea['debito'],
                    'credito' => $linea['credito'],
                    'cotizacion' => $linea['cotizacion'] !== ''
                        ? $linea['cotizacion']
                        : null,
                    'descripcion' => $linea['descripcion'],
                ]);
            }

            return $comprobante;
        });
    }

    private function usuarioConCodigoCore(array $usuario)
    {
        $codigo = trim((string) ($usuario['codigo_core'] ?? ''));
        if ($codigo === '') {
            return [
                'ok' => false,
                'message' => 'El usuario no tiene un código de contabilidad en el core',
            ];
        }

        $usuario['codigo_core'] = $codigo;

        return ['ok' => true, 'usuario' => $usuario];
    }

    private function datosCore(ComprobanteContable $comprobante)
    {
        $montos = $this->sumarOficial(
            $comprobante->lineas,
            $comprobante->fechaIso()
        );
        if (!$montos['ok']) {
            return $montos;
        }

        return [
            'id' => $comprobante->id,
            'numero_core' => (string) $comprobante->numero_core,
            'fecha' => $comprobante->fechaIso(),
            'concepto' => $comprobante->concepto,
            'moneda' => 'USD',
            'debitos' => $montos['debito'],
            'creditos' => $montos['credito'],
            'total' => number_format(
                ((float) $montos['debito'] + (float) $montos['credito']),
                2,
                '.',
                ''
            ),
        ];
    }

    private function fechaAlineada($fecha, $abierta)
    {
        return [
            'ok' => true,
            'alineada' => true,
            'fecha' => $fecha,
            'fecha_abierta' => $abierta,
            'fecha_label' => $this->etiquetaFecha($abierta),
            'message' => 'La fecha del comprobante está abierta en el core',
        ];
    }

    private function validarCuadre(array $lineas)
    {
        $debitos = 0;
        $creditos = 0;

        foreach ($lineas as $linea) {
            $debito = $this->centavos($linea['debito']);
            $credito = $this->centavos($linea['credito']);
            if (($debito > 0 && $credito > 0) || ($debito === 0 && $credito === 0)) {
                return [
                    'ok' => false,
                    'message' => 'Cada línea debe tener débito o crédito',
                ];
            }

            $oficial = array_key_exists('valor_oficial', $linea)
                ? $this->centavos($linea['valor_oficial'])
                : ($debito > 0 ? $debito : $credito);
            if ($debito > 0) {
                $debitos += $oficial;
            } else {
                $creditos += $oficial;
            }
        }

        if ($debitos === 0 || $debitos !== $creditos) {
            return [
                'ok' => false,
                'message' => 'El comprobante debe cuadrar: débitos y créditos iguales',
            ];
        }

        return ['ok' => true];
    }

    private function resumen(ComprobanteContable $item)
    {
        return [
            'id' => $item->id,
            'numero_core' => $item->numero_core,
            'fecha' => $item->fechaIso(),
            'fecha_label' => $item->fechaTexto(),
            'concepto' => $item->concepto,
            'estatus' => $item->estatus,
            'usuario_carga' => $item->user_nombre_carga,
            'usuario_autoriza' => $item->user_nombre_autoriza,
            'creado' => optional($item->created_at)->format('d/m/Y H:i'),
            'autorizado' => optional($item->autorizado_at)->format('d/m/Y H:i'),
        ];
    }

    private function lineasVisibles(ComprobanteContable $comprobante)
    {
        $monedas = $this->monedasPorCuentas(
            $comprobante->lineas->pluck('cuenta')->all()
        );

        return $comprobante->lineas->map(function ($linea) use ($monedas, $comprobante) {
            $moneda = $monedas[$linea->cuenta] ?? 'USD';
            $cotizacion = $this->cotizacionAplicada(
                $linea,
                $moneda,
                $comprobante->fechaIso()
            );
            $monto = (float) $linea->debito > 0
                ? (float) $linea->debito
                : (float) $linea->credito;
            $oficial = $cotizacion === ''
                ? $monto
                : round($monto * (float) $cotizacion, 2);

            return [
                'orden' => $linea->orden,
                'codigo_contable' => $linea->codigo_contable,
                'cuenta' => $linea->cuenta,
                'moneda' => $moneda,
                'cotizacion' => $cotizacion,
                'valor_ml' => number_format($oficial, 2, '.', ''),
                'debito' => number_format((float) $linea->debito, 2, '.', ''),
                'credito' => number_format((float) $linea->credito, 2, '.', ''),
                'descripcion' => $linea->descripcion,
            ];
        })->values();
    }

    private function monedasPorCuentas(array $cuentas)
    {
        $cuentas = array_values(array_filter(array_unique($cuentas)));
        if (!$cuentas) {
            return [];
        }

        try {
            $filas = DB::connection('oracle')
                ->table('TCUENTA')
                ->select('CCUENTA', 'CMONEDA')
                ->whereIn('CCUENTA', $cuentas)
                ->where('FHASTA', DB::raw("'" . Utils::FNCFHASTA() . "'"))
                ->get();
        } catch (\Exception $e) {
            return [];
        }

        $monedas = [];
        foreach ($filas as $fila) {
            $monedas[(string) $this->valorFila($fila, 'CCUENTA')] = strtoupper(
                (string) $this->valorFila($fila, 'CMONEDA')
            );
        }

        return $monedas;
    }

    private function sumarLineas($lineas)
    {
        $debitos = 0;
        $creditos = 0;
        foreach ($lineas as $linea) {
            $debitos += $this->centavos($linea->debito);
            $creditos += $this->centavos($linea->credito);
        }

        return [
            'debito' => number_format($debitos / 100, 2, '.', ''),
            'credito' => number_format($creditos / 100, 2, '.', ''),
        ];
    }

    private function sumarOficial($lineas, $fecha)
    {
        $monedas = $this->monedasPorCuentas(
            collect($lineas)->pluck('cuenta')->all()
        );
        $debitos = 0;
        $creditos = 0;

        foreach ($lineas as $linea) {
            $moneda = $monedas[$linea->cuenta] ?? 'USD';
            $cotizacion = $this->cotizacionAplicada($linea, $moneda, $fecha);
            if ($moneda !== 'USD' && $cotizacion === '') {
                return [
                    'ok' => false,
                    'message' => 'No hay cotización oficial de ' . $moneda
                        . ' para ' . $fecha,
                ];
            }
            $monto = (float) $linea->debito > 0
                ? (float) $linea->debito
                : (float) $linea->credito;
            $oficial = $cotizacion === ''
                ? $monto
                : round($monto * (float) $cotizacion, 2);
            if ((float) $linea->debito > 0) {
                $debitos += $oficial;
            } else {
                $creditos += $oficial;
            }
        }

        return [
            'ok' => true,
            'debito' => number_format($debitos, 2, '.', ''),
            'credito' => number_format($creditos, 2, '.', ''),
        ];
    }

    private function consultarCatalogo($tabla, $codigo, $nombre, $texto, $codigoContable)
    {
        try {
            $consulta = DB::connection('oracle')
                ->table($tabla)
                ->select($codigo, $nombre)
                ->where(
                    'FHASTA',
                    DB::raw("'" . Utils::FNCFHASTA() . "'")
                );

            if ($codigoContable !== null) {
                $consulta->where('CODIGOCONTABLE', $codigoContable);
            } else {
                $this->filtrarCatalogo($consulta, $codigo, $nombre, $texto);
            }

            $filas = $consulta->orderBy($codigo)->limit(150)->get();

            return [
                'ok' => true,
                'cuentas' => $this->filasCatalogo($filas, $codigo, $nombre),
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'cuentas' => [],
            ];
        }
    }

    private function filtrarCatalogo($consulta, $codigo, $nombre, $texto)
    {
        $texto = strtoupper(trim((string) $texto));
        if ($texto === '') {
            return;
        }

        $consulta->where(function ($filtro) use ($codigo, $nombre, $texto) {
            $filtro->where($codigo, 'like', $texto . '%')
                ->orWhere($nombre, 'like', '%' . $texto . '%');
        });
    }

    private function filasCatalogo($filas, $codigo, $nombre)
    {
        $cuentas = [];
        foreach ($filas as $fila) {
            $cuentas[] = [
                'codigo' => (string) $this->valorFila($fila, $codigo),
                'nombre' => (string) $this->valorFila($fila, $nombre),
            ];
        }

        return $cuentas;
    }

    private function valorFila($fila, $campo)
    {
        $minuscula = strtolower($campo);
        if (isset($fila->$campo)) {
            return $fila->$campo;
        }

        return $fila->$minuscula ?? '';
    }

    private function tablaListaParaGuardar()
    {
        $faltantes = [
            'codigo_contable' => 'ADD codigo_contable VARCHAR(50) NULL AFTER orden',
            'cotizacion' => 'ADD cotizacion DECIMAL(18,6) NULL AFTER credito',
        ];
        foreach ($faltantes as $columna => $sentencia) {
            if (Schema::hasColumn('comprobante_contable_lineas', $columna)) {
                continue;
            }

            return [
                'ok' => false,
                'message' => 'Falta la columna ' . $columna
                    . ' en comprobante_contable_lineas. Ejecuta: ALTER TABLE '
                    . 'comprobante_contable_lineas ' . $sentencia,
            ];
        }

        return ['ok' => true];
    }

    private function completarMonedas(array $datos)
    {
        foreach ($datos['lineas'] as $indice => $linea) {
            $datos['lineas'][$indice]['moneda'] = $this->monedaDeCuenta(
                $linea['cuenta']
            );
        }
        $datos['moneda'] = 'USD';

        return $datos;
    }

    private function prepararLineas(array $datos)
    {
        $datos = $this->completarMonedas($datos);
        foreach ($datos['lineas'] as $indice => $linea) {
            $aplicada = $this->aplicarCotizacion($linea, $datos['fecha']);
            if (!$aplicada['ok']) {
                return $aplicada;
            }
            $datos['lineas'][$indice] = $aplicada['linea'];
        }

        return ['ok' => true, 'datos' => $datos];
    }

    private function aplicarCotizacion(array $linea, $fecha)
    {
        $moneda = $linea['moneda'];
        $monto = (float) $linea['debito'] > 0
            ? (float) $linea['debito']
            : (float) $linea['credito'];
        $cotizacion = $this->cotizacionEscrita($linea, $moneda, $fecha);
        if ($cotizacion === null) {
            return [
                'ok' => false,
                'message' => 'Indique la cotización de ' . $moneda
                    . ' para ' . $fecha,
            ];
        }

        $linea['cotizacion'] = $cotizacion;
        $linea['valor_oficial'] = $cotizacion === ''
            ? $monto
            : round($monto * (float) $cotizacion, 2);

        return ['ok' => true, 'linea' => $linea];
    }

    private function cotizacionEscrita(array $linea, $moneda, $fecha)
    {
        if ($moneda === '' || $moneda === 'USD') {
            return '';
        }

        $escrita = trim((string) ($linea['cotizacion'] ?? ''));
        if ($escrita !== '' && (float) $escrita > 0) {
            return number_format((float) $escrita, 6, '.', '');
        }

        $oficial = $this->cotizacionOficial($moneda, $fecha);

        return $oficial === '' ? null : $oficial;
    }

    private function cotizacionAplicada($linea, $moneda, $fecha)
    {
        if ($moneda === '' || $moneda === 'USD') {
            return '';
        }

        $guardada = trim((string) ($linea->cotizacion ?? ''));
        if ($guardada !== '' && (float) $guardada > 0) {
            return number_format((float) $guardada, 6, '.', '');
        }

        return $this->cotizacionOficial($moneda, $fecha);
    }

    private function cotizacionDe($moneda, $fecha, array &$cotizaciones)
    {
        $moneda = strtoupper((string) $moneda);
        if (!array_key_exists($moneda, $cotizaciones)) {
            $cotizaciones[$moneda] = $this->cotizacionOficial($moneda, $fecha);
        }

        return $cotizaciones[$moneda];
    }

    private function cotizacionOficial($moneda, $fecha)
    {
        $moneda = strtoupper(trim((string) $moneda));
        if ($moneda === '' || $moneda === 'USD') {
            return '';
        }

        $dia = substr(trim((string) $fecha), 0, 10);
        if ($dia === '') {
            $dia = date('Y-m-d');
        }

        try {
            $fila = DB::connection('oracle')
                ->table('TMONEDATIPOSCAMBIO')
                ->select('COTIZACIONAPLICAR')
                ->where('CMONEDA', $moneda)
                ->where('CTIPOCAMBIO', 'O')
                ->where('CPERSONA_COMPANIA', 2)
                ->whereRaw("TRUNC(FDESDE) <= TO_DATE(?, 'YYYY-MM-DD')", [$dia])
                ->whereRaw("TRUNC(FHASTA) > TO_DATE(?, 'YYYY-MM-DD')", [$dia])
                ->orderBy('FDESDE', 'desc')
                ->first();
        } catch (\Exception $e) {
            return '';
        }

        $valor = $fila ? (float) $this->valorFila($fila, 'COTIZACIONAPLICAR') : 0;
        if ($valor <= 0) {
            return '';
        }

        return number_format($valor, 6, '.', '');
    }

    private function monedaDeCuenta($cuenta)
    {
        $cuenta = trim((string) $cuenta);
        if ($cuenta === '') {
            return 'USD';
        }

        try {
            $fila = DB::connection('oracle')
                ->table('TCUENTA')
                ->select('CMONEDA')
                ->where('CCUENTA', $cuenta)
                ->where('FHASTA', DB::raw("'" . Utils::FNCFHASTA() . "'"))
                ->first();
            $moneda = $fila ? strtoupper((string) $this->valorFila($fila, 'CMONEDA')) : '';

            return $moneda !== '' ? $moneda : 'USD';
        } catch (\Exception $e) {
            return 'USD';
        }
    }

    private function totales()
    {
        return [
            'ingresado' => ComprobanteContable::where(
                'estatus',
                ComprobanteContable::STATUS_ENTERED
            )->count(),
            'autorizado' => ComprobanteContable::where(
                'estatus',
                ComprobanteContable::STATUS_AUTHORIZED
            )->count(),
            'negado' => ComprobanteContable::where(
                'estatus',
                ComprobanteContable::STATUS_DENIED
            )->count(),
        ];
    }

    private function centavos($monto)
    {
        return (int) round(((float) $monto) * 100);
    }

    private function etiquetaFecha($fecha)
    {
        $dia = substr((string) $fecha, 0, 10);
        if (strlen($dia) < 10) {
            return '';
        }

        return substr($dia, 8, 2)
            . '/' . substr($dia, 5, 2)
            . '/' . substr($dia, 0, 4);
    }
}
