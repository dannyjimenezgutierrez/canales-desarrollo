<?php

namespace App\Services;

use App\Extentions\UCIRest;

class CategoriaContableService
{
    private $catalogoMultimoneda = [
        'CTIPOCATEGORIA' => 'ANUAL',
        'CTIPOSALDOCATEGORIA' => 'SAL',
        'CESTRUCTURACUENTA' => '10',
        'CAGRUPACIONCONTABLE_AUTOMATICA' => '001',
        'CSUBSISTEMA_CUENTAAUTOMATICA' => '03',
        'CESTATUSCUENTA_AUTOMATICA' => '001',
        'ACTUALIZASALDOENLINEA' => '1',
    ];

    private $flagsMultimoneda0307 = [
        'PROVISIONA' => '0',
        'PRINCIPAL' => '0',
        'EFECTIVO' => '0',
        'PERMITESALDONEGATIVO' => '1',
        'REGISTRAENSALDOS' => '1',
        'DISMINUYESALDO' => '0',
    ];

    private $flagsMan3001 = [
        'PROVISIONA' => '0',
        'ACTUALIZASALDOENLINEA' => '1',
        'ACTUALIZASALDOFECHAVALOR' => '0',
        'PRINCIPAL' => '0',
        'EFECTIVO' => '0',
        'USACACHE' => '0',
        'PERMITESALDONEGATIVO' => '1',
        'SUBCUENTAGENERAL' => '0',
        'REGISTRAENSALDOS' => '1',
        'NOCIERREEJERCICIO' => '0',
        'NUMERODECIMALES' => '0',
        'DISMINUYESALDO' => '0',
    ];

    public function consultarCodigoContable($codigoContable)
    {
        $result = $this->consultarCategoriasContables3001($codigoContable);

        if (!$result['ok']) {
            return $result;
        }

        if (empty($result['registros'])) {
            return [
                'ok' => true,
                'existe' => false,
                'message' => 'El código contable no existe en el core',
            ];
        }

        $registros = $result['registros'];
        $first = $registros[0];

        return [
            'ok' => true,
            'existe' => true,
            'total' => count($registros),
            'data' => [
                'CODIGOCONTABLE' => $first['CODIGOCONTABLE'] ?? null,
                'DESCRIPCION' => $first['DESCRIPCION'] ?? null,
                'CATEGORIA' => $first['CATEGORIA'] ?? null,
                'CGRUPOBALANCE' => $first['CGRUPOBALANCE'] ?? null,
            ],
            'categorias' => array_map(function ($registro) {
                return [
                    'CODIGOCONTABLE' => $registro['CODIGOCONTABLE'] ?? null,
                    'DESCRIPCION' => $registro['DESCRIPCION'] ?? null,
                    'CATEGORIA' => $registro['CATEGORIA'] ?? null,
                    'CGRUPOBALANCE' => $registro['CGRUPOBALANCE'] ?? null,
                ];
            }, $registros),
        ];
    }

    public function consultarCategoriasContables3001($codigoContable)
    {
        try {
            $response = UCIRest::enviarConsultaCore('consulta_codigo_contable', 'CON', '12', '3001', [
                '{{codigo_contable}}' => $codigoContable,
            ]);

            if ($response['ok'] === false) {
                return $response;
            }

            $fieldNames = [
                'CATEGORIA',
                'DESCRIPCION',
                'CGRUPOBALANCE',
                'CODIGOCONTABLE',
                'CTIPOCATEGORIA',
                'CESTRUCTURACUENTA',
                'CSUBSISTEMA_CUENTAAUTOMATICA',
                'CESTATUSCUENTA_AUTOMATICA',
                'COMANDO_CUENTAAUTOMATICA',
                'PROVISIONA',
                'ACTUALIZASALDOENLINEA',
                'ACTUALIZASALDOFECHAVALOR',
                'PRINCIPAL',
                'EFECTIVO',
                'USACACHE',
                'PERMITESALDONEGATIVO',
                'SUBCUENTAGENERAL',
                'REGISTRAENSALDOS',
                'NOCIERREEJERCICIO',
                'NUMERODECIMALES',
                'DISMINUYESALDO',
            ];

            $registros = $this->getResponseRecords($response['data'], $fieldNames);

            return [
                'ok' => true,
                'registros' => $registros,
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function consultarDetalleCategoria0307($categoria, $grupoBalance, $codigoContable)
    {
        try {
            $response = UCIRest::enviarConsultaCore('consulta_detalle_categoria_0307', 'CON', '00', '0307', [
                '{{categoria}}' => $categoria,
                '{{grupo_balance}}' => $grupoBalance,
                '{{codigo_contable}}' => $codigoContable,
            ]);

            if ($response['ok'] === false) {
                return $response;
            }

            $fieldNames = [
                'CATEGORIA',
                'CGRUPOBALANCE',
                'CTIPOCATEGORIA',
                'CTIPOSALDOCATEGORIA',
                'CODIGOCONTABLE',
                'CESTRUCTURACUENTA',
                'CAGRUPACIONCONTABLE_AUTOMATICA',
                'CSUBSISTEMA_CUENTAAUTOMATICA',
                'CESTATUSCUENTA_AUTOMATICA',
                'ACTUALIZASALDOENLINEA',
                'PROVISIONA',
                'PRINCIPAL',
                'EFECTIVO',
                'PERMITESALDONEGATIVO',
                'REGISTRAENSALDOS',
                'DISMINUYESALDO',
            ];

            $registros = $this->getResponseRecords($response['data'], $fieldNames);

            return [
                'ok' => true,
                'existe' => !empty($registros),
                'data' => $registros[0] ?? null,
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function diagnosticarMultimoneda($codigoContable)
    {
        try {
            $consulta3001 = $this->consultarCategoriasContables3001($codigoContable);

            if (!$consulta3001['ok']) {
                return $consulta3001;
            }

            if (empty($consulta3001['registros'])) {
                return [
                    'ok' => true,
                    'codigo_contable' => $codigoContable,
                    'filas' => [],
                    'resumen' => [
                        'total' => 0,
                        'completos' => 0,
                        'pendientes' => 0,
                    ],
                    'message' => 'El código contable no existe en 12-3001',
                ];
            }

            $filas = [];

            foreach ($consulta3001['registros'] as $registro3001) {
                $categoria = $registro3001['CATEGORIA'] ?? '';
                $grupoBalance = $registro3001['CGRUPOBALANCE'] ?? '';

                if ($categoria === '' || $grupoBalance === '') {
                    continue;
                }

                $registro0307 = $this->buscarRegistro0307(
                    $categoria,
                    $grupoBalance,
                    $codigoContable
                );

                $evaluacion = $this->evaluarEstadoMultimoneda(
                    $registro3001,
                    empty($registro0307) ? null : $registro0307,
                    $codigoContable
                );

                $filas[] = array_merge($evaluacion, [
                    'descripcion' => $registro3001['DESCRIPCION'] ?? null,
                    'detalle_3001' => $registro3001,
                    'detalle_0307' => empty($registro0307) ? null : $registro0307,
                ]);
            }

            $completos = count(array_filter($filas, function ($fila) {
                return $fila['estado'] === 'COMPLETO';
            }));

            return [
                'ok' => true,
                'codigo_contable' => $codigoContable,
                'catalogo' => $this->catalogoMultimoneda,
                'filas' => $filas,
                'resumen' => [
                    'total' => count($filas),
                    'completos' => $completos,
                    'pendientes' => count($filas) - $completos,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function habilitarMultimoneda($codigoContable, array $categorias = [], array $operaciones = [])
    {
        try {
            $diagnostico = $this->diagnosticarMultimoneda($codigoContable);

            if (!$diagnostico['ok']) {
                return $diagnostico;
            }

            if (empty($diagnostico['filas'])) {
                return [
                    'ok' => false,
                    'message' => $diagnostico['message'] ?? 'No se encontraron categorías para habilitar',
                ];
            }

            $operacionesIndexadas = $this->indexarOperacionesMultimoneda($operaciones);
            $resultados = [];
            $huboError = false;

            foreach ($diagnostico['filas'] as $fila) {
                $categoria = $fila['categoria'] ?? '';

                if (!empty($categorias) && !in_array($categoria, $categorias, true)) {
                    continue;
                }

                if ($fila['estado'] === 'COMPLETO' && !isset($operacionesIndexadas[$categoria])) {
                    $resultados[] = [
                        'ok' => true,
                        'skipped' => true,
                        'categoria' => $categoria,
                        'message' => 'La categoría ya está habilitada para multimoneda',
                    ];
                    continue;
                }

                $operacion = $operacionesIndexadas[$categoria] ?? [
                    'accion' => $fila['accion_sugerida'] ?? 'solo_mm',
                ];

                $resultado = $this->procesarOperacionMultimoneda(
                    $codigoContable,
                    $fila,
                    $operacion
                );

                $resultados[] = $resultado;

                if (!$resultado['ok']) {
                    $huboError = true;
                }
            }

            if (empty($resultados)) {
                return [
                    'ok' => false,
                    'message' => 'No se seleccionaron categorías para habilitar',
                ];
            }

            $codigoConsulta = $this->resolverCodigoConsultaPostOperacion($codigoContable, $operaciones);

            return [
                'ok' => !$huboError,
                'codigo_contable' => $codigoContable,
                'resultados' => $resultados,
                'diagnostico' => $this->diagnosticarMultimoneda($codigoConsulta),
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function indexarOperacionesMultimoneda(array $operaciones)
    {
        $indexadas = [];

        foreach ($operaciones as $operacion) {
            $categoria = $operacion['categoria'] ?? '';

            if ($categoria === '') {
                continue;
            }

            $indexadas[$categoria] = $operacion;
        }

        return $indexadas;
    }

    private function resolverCodigoConsultaPostOperacion($codigoContable, array $operaciones)
    {
        foreach ($operaciones as $operacion) {
            $codigoNuevo = trim($operacion['codigo_contable_nuevo'] ?? '');

            if ($codigoNuevo !== '') {
                return $codigoNuevo;
            }
        }

        return $codigoContable;
    }

    private function procesarOperacionMultimoneda($codigoContable, array $fila, array $operacion)
    {
        $categoria = $fila['categoria'] ?? '';
        $grupoBalance = $fila['grupo_balance'] ?? '';
        $accion = $operacion['accion'] ?? ($fila['accion_sugerida'] ?? 'solo_mm');
        $registro3001 = $fila['detalle_3001'] ?? [];
        $codigoAnterior = $registro3001['CODIGOCONTABLE'] ?? $fila['codigo_contable'] ?? $codigoContable;
        $codigoNuevo = trim($operacion['codigo_contable_nuevo'] ?? '');

        if ($codigoNuevo === '') {
            $codigoNuevo = $codigoAnterior;
        }

        $aplicaReemplazo = in_array($accion, ['solo_reemplazo', 'reemplazo_mm'], true)
            && $codigoNuevo !== $codigoAnterior;
        $aplicaMm3001 = in_array($accion, ['solo_mm', 'reemplazo_mm'], true);
        $aplica0307 = in_array($accion, ['solo_mm', 'reemplazo_mm'], true);

        if ($accion === 'solo_reemplazo' && !$aplicaReemplazo) {
            return [
                'ok' => false,
                'categoria' => $categoria,
                'accion' => $accion,
                'message' => 'Indique una cuenta nueva distinta a la existente para reemplazar',
            ];
        }

        $pasos = [];

        if ($aplicaReemplazo || $aplicaMm3001) {
            $resultado3001 = $this->actualizarCategoriaContable3001(
                $categoria,
                $grupoBalance,
                $registro3001,
                $codigoAnterior,
                $codigoNuevo,
                $aplicaReemplazo,
                $aplicaMm3001,
                $operacion
            );

            $pasos['3001'] = $resultado3001;

            if (!$resultado3001['ok']) {
                return array_merge($resultado3001, [
                    'categoria' => $categoria,
                    'accion' => $accion,
                    'pasos' => $pasos,
                ]);
            }
        }

        if ($aplica0307) {
            $resultado0307 = $this->habilitarMultimoneda0307(
                $codigoContable,
                $categoria,
                $grupoBalance,
                $codigoNuevo
            );

            $pasos['0307'] = $resultado0307;

            if (!$resultado0307['ok']) {
                return array_merge($resultado0307, [
                    'accion' => $accion,
                    'pasos' => $pasos,
                ]);
            }
        }

        $mensaje = $this->buildMensajeOperacionMultimoneda($accion, $aplicaReemplazo, $aplicaMm3001, $aplica0307);

        return [
            'ok' => true,
            'categoria' => $categoria,
            'grupo_balance' => $grupoBalance,
            'accion' => $accion,
            'codigo_contable_anterior' => $codigoAnterior,
            'codigo_contable_nuevo' => $codigoNuevo,
            'pasos' => $pasos,
            'message' => $mensaje,
        ];
    }

    private function buildMensajeOperacionMultimoneda($accion, $reemplazo, $mm3001, $mm0307)
    {
        $partes = [];

        if ($reemplazo) {
            $partes[] = 'cuenta reemplazada en 12-3001';
        }

        if ($mm3001) {
            $partes[] = 'MM parametrizado en 12-3001';
        }

        if ($mm0307) {
            $partes[] = 'habilitación completada en 00-0307';
        }

        if (empty($partes)) {
            return 'Operación multimoneda ejecutada';
        }

        return ucfirst(implode(', ', $partes));
    }

    public function actualizarCategoriaContable3001(
        $categoria,
        $grupoBalance,
        array $registro3001,
        $codigoAnterior,
        $codigoNuevo,
        $actualizarCodigo,
        $actualizarMm,
        array $operacion = []
    ) {
        try {
            $estructuraCuenta = trim($operacion['estructura_cuenta'] ?? '')
                ?: ($registro3001['CESTRUCTURACUENTA'] ?? '')
                ?: $this->catalogoMultimoneda['CESTRUCTURACUENTA'];

            $comandoCuenta = trim($operacion['comando_cuenta_automatica'] ?? '');

            if ($comandoCuenta === '' && $actualizarMm) {
                $comandoCuenta = $this->construirComandoMm($operacion['comando_cuenta_automatica'] ?? null);
            }

            $tipoCategoria = trim($registro3001['CTIPOCATEGORIA'] ?? '')
                ?: $this->catalogoMultimoneda['CTIPOCATEGORIA'];

            $subsistema = trim($registro3001['CSUBSISTEMA_CUENTAAUTOMATICA'] ?? '')
                ?: $this->catalogoMultimoneda['CSUBSISTEMA_CUENTAAUTOMATICA'];

            $estatus = trim($registro3001['CESTATUSCUENTA_AUTOMATICA'] ?? '')
                ?: $this->catalogoMultimoneda['CESTATUSCUENTA_AUTOMATICA'];

            $detBody = $this->buildCuerpoMan3001(
                $categoria,
                $grupoBalance,
                $registro3001,
                $codigoAnterior,
                $codigoNuevo,
                $actualizarCodigo,
                $actualizarMm,
                $estructuraCuenta,
                $comandoCuenta,
                $tipoCategoria,
                $subsistema,
                $estatus
            );

            $response = UCIRest::enviarConsultaCore('mantener_categoria_contable_3001', 'MAN', '12', '3001', [
                '{{det_body}}' => $detBody,
            ]);

            if ($response['ok'] === false) {
                return array_merge($response, [
                    'categoria' => $categoria,
                    'grupo_balance' => $grupoBalance,
                ]);
            }

            $validacion = $this->consultarCategoriasContables3001($codigoNuevo);

            return [
                'ok' => true,
                'categoria' => $categoria,
                'grupo_balance' => $grupoBalance,
                'codigo_contable_anterior' => $codigoAnterior,
                'codigo_contable_nuevo' => $codigoNuevo,
                'estructura_cuenta' => $estructuraCuenta,
                'comando_cuenta_automatica' => $comandoCuenta,
                'validacion' => $validacion['registros'] ?? [],
                'message' => 'Mantenimiento 12-3001 ejecutado correctamente',
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'categoria' => $categoria,
                'grupo_balance' => $grupoBalance,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function buildCuerpoMan3001(
        $categoria,
        $grupoBalance,
        array $registro,
        $codigoAnterior,
        $codigoNuevo,
        $actualizarCodigo,
        $actualizarMm,
        $estructuraCuenta,
        $comandoCuenta,
        $tipoCategoria,
        $subsistema,
        $estatus
    ) {
        $codigoVal = $actualizarCodigo ? $codigoNuevo : $codigoAnterior;
        $campos = [];
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CATEGORIA', true, $categoria, $categoria);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CGRUPOBALANCE', true, $grupoBalance, $grupoBalance);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CODIGOCONTABLE', false, $codigoVal, $codigoAnterior);

        $valorTipoAnterior = $registro['CTIPOCATEGORIA'] ?? '';
        $valorTipo = $actualizarMm ? $tipoCategoria : ($valorTipoAnterior ?: $tipoCategoria);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CTIPOCATEGORIA', false, $valorTipo, $valorTipoAnterior);

        $valorEstructuraAnterior = $registro['CESTRUCTURACUENTA'] ?? '';
        $valorEstructura = $actualizarMm ? $estructuraCuenta : ($valorEstructuraAnterior ?: $estructuraCuenta);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CESTRUCTURACUENTA', false, $valorEstructura, $valorEstructuraAnterior);

        $valorSubsistemaAnterior = $registro['CSUBSISTEMA_CUENTAAUTOMATICA'] ?? '';
        $valorSubsistema = $actualizarMm ? $subsistema : ($valorSubsistemaAnterior ?: $subsistema);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CSUBSISTEMA_CUENTAAUTOMATICA', false, $valorSubsistema, $valorSubsistemaAnterior);

        $valorEstatusAnterior = $registro['CESTATUSCUENTA_AUTOMATICA'] ?? '';
        $valorEstatus = $actualizarMm ? $estatus : ($valorEstatusAnterior ?: $estatus);
        $campos[] = $this->buildXmlCampoMan('tcd0', 'CESTATUSCUENTA_AUTOMATICA', false, $valorEstatus, $valorEstatusAnterior);

        $valorComandoAnterior = $registro['COMANDO_CUENTAAUTOMATICA'] ?? '';
        $valorComando = $actualizarMm ? $comandoCuenta : $valorComandoAnterior;
        $campos[] = $this->buildXmlCampoMan('tcd0', 'COMANDO_CUENTAAUTOMATICA', false, $valorComando, $valorComandoAnterior);

        foreach ($this->flagsMan3001 as $campo => $valorDefault) {
            $valorAnterior = array_key_exists($campo, $registro) && $registro[$campo] !== ''
                ? (string) $registro[$campo]
                : $valorDefault;
            $campos[] = $this->buildXmlCampoMan('tcd0', $campo, false, $valorAnterior, $valorAnterior);
        }

        $codigoEsc = htmlspecialchars($codigoAnterior, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '
        <TBL alias="tcd0" blq="0" mpg="0" name="TCATEGORIASDETALLE" npg="1" nrg="10" ract="0">
            <CRI alias="tcd0" cond="LIKE" name="CODIGOCONTABLE" val="' . $codigoEsc . '"/>
            <CRI alias="tcd0" cond="LIKE" name="CATEGORIA" ord="1" tipo="ORDER" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="CGRUPOBALANCE" ord="1" tipo="ORDER" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="CATEGORIA" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="CGRUPOBALANCE" val=""/>
            <CRI alias="tcd0" cond="LIKE" name="DESCRIPCION" val=""/>
            <REG numero="0">
                ' . implode("\n                ", $campos) . '
            </REG>
        </TBL>
        ' . $this->getCtlMan3001();
    }

    private function getCtlMan3001()
    {
        return '
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="A" pk="0"/>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
    }

    public function construirComandoMm($comandoOverride = null)
    {
        $comando = trim((string) $comandoOverride);

        return $comando !== '' ? $comando : 'mm';
    }

    private function comandoTieneMm($comando)
    {
        return stripos((string) $comando, 'mm') !== false;
    }

    private function sugerirAccionMultimoneda(array $pendientes)
    {
        $pendiente3001 = in_array('COMANDO_MM_3001', $pendientes, true)
            || in_array('CESTRUCTURACUENTA_3001', $pendientes, true);
        $pendiente0307 = (bool) array_filter($pendientes, function ($item) {
            return $item !== 'COMANDO_MM_3001' && $item !== 'CESTRUCTURACUENTA_3001';
        });

        if ($pendiente3001 && $pendiente0307) {
            return 'reemplazo_mm';
        }

        if ($pendiente3001) {
            return 'solo_mm';
        }

        if ($pendiente0307) {
            return 'solo_mm';
        }

        return 'solo_mm';
    }

    public function habilitarMultimoneda0307($codigoContable, $categoria, $grupoBalance, $codigoDestino = null)
    {
        try {
            $codigoOperacion = $codigoDestino ?? $codigoContable;
            $codigoMm = $this->aplicarVariableMmCodigoContable($codigoOperacion);
            $registro = $this->buscarRegistro0307($categoria, $grupoBalance, $codigoOperacion);
            $codigoAnterior = $registro['CODIGOCONTABLE'] ?? $codigoOperacion;

            $detBody = $this->buildCuerpoMan0307(
                $categoria,
                $grupoBalance,
                $registro,
                $codigoAnterior,
                $codigoMm
            );

            $response = UCIRest::enviarConsultaCore('habilitar_multimoneda_0307', 'MAN', '00', '0307', [
                '{{det_body}}' => $detBody,
            ]);

            if ($response['ok'] === false) {
                return array_merge($response, [
                    'categoria' => $categoria,
                    'grupo_balance' => $grupoBalance,
                ]);
            }

            $validacion = $this->consultarDetalleCategoria0307($categoria, $grupoBalance, $codigoMm);

            if (!$validacion['ok']) {
                return array_merge($validacion, [
                    'categoria' => $categoria,
                    'grupo_balance' => $grupoBalance,
                ]);
            }

            return [
                'ok' => true,
                'categoria' => $categoria,
                'grupo_balance' => $grupoBalance,
                'codigo_contable_anterior' => $codigoAnterior,
                'codigo_contable_nuevo' => $codigoMm,
                'validacion' => $validacion['data'],
                'message' => 'Habilitación multimoneda 00-0307 ejecutada correctamente',
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'categoria' => $categoria,
                'grupo_balance' => $grupoBalance,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function aplicarVariableMmCodigoContable($codigoContable)
    {
        if ($this->codigoContableContieneMm($codigoContable)) {
            return $codigoContable;
        }

        return substr($codigoContable, 0, 5) . 'MM' . substr($codigoContable, 6);
    }

    private function buscarRegistro0307($categoria, $grupoBalance, $codigoContable)
    {
        $consultas = [
            $this->consultarDetalleCategoria0307($categoria, $grupoBalance, $codigoContable),
        ];

        $codigoMm = $this->aplicarVariableMmCodigoContable($codigoContable);

        if ($codigoMm !== $codigoContable) {
            $consultas[] = $this->consultarDetalleCategoria0307($categoria, $grupoBalance, $codigoMm);
        }

        $consultas[] = $this->consultarDetalleCategoria0307($categoria, $grupoBalance, '');

        foreach ($consultas as $consulta) {
            if (!$consulta['ok']) {
                continue;
            }

            if (!empty($consulta['data'])) {
                return $consulta['data'];
            }
        }

        return [];
    }

    private function buildCuerpoMan0307(
        $categoria,
        $grupoBalance,
        array $registro,
        $codigoAnterior,
        $codigoNuevo
    ) {
        $campos = [];
        $campos[] = $this->buildXmlCampoMan('tcatde', 'CATEGORIA', true, $categoria, $categoria);
        $campos[] = $this->buildXmlCampoMan('tcatde', 'CGRUPOBALANCE', true, $grupoBalance, $grupoBalance);

        foreach ($this->catalogoMultimoneda as $campo => $valorEsperado) {
            $valorAnterior = $registro[$campo] ?? '';
            $campos[] = $this->buildXmlCampoMan('tcatde', $campo, false, $valorEsperado, $valorAnterior);
        }

        $campos[] = $this->buildXmlCampoMan(
            'tcatde',
            'CODIGOCONTABLE',
            false,
            $codigoNuevo,
            $codigoAnterior
        );

        foreach ($this->flagsMultimoneda0307 as $campo => $valorDefault) {
            $valorAnterior = array_key_exists($campo, $registro)
                ? (string) $registro[$campo]
                : $valorDefault;
            $campos[] = $this->buildXmlCampoMan('tcatde', $campo, false, $valorAnterior, $valorAnterior);
        }

        $categoriaEsc = htmlspecialchars($categoria, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '
        <TBL alias="tcatde" blq="0" mpg="0" name="TCATEGORIASDETALLE" npg="1" nrg="15" ract="0">
            <CRI alias="tcatde" cond="=" name="CATEGORIA" val="' . $categoriaEsc . '"/>
            <CRI alias="tcatde" cond="LIKE" name="CATEGORIA" ord="1" tipo="ORDER"/>
            <CRI alias="tcatde" cond="LIKE" name="CGRUPOBALANCE" ord="1" tipo="ORDER" val=""/>
            <CRI alias="tcatde" cond="=" name="CGRUPOBALANCE" val=""/>
            <CRI alias="tcatde" cond="=" name="CTIPOCATEGORIA" val=""/>
            <CRI alias="tcatde" cond="=" name="CTIPOSALDOCATEGORIA" val=""/>
            <CRI alias="tcatde" cond="=" name="CODIGOCONTABLE" val=""/>
            <CRI alias="tcatde" cond="=" name="CAGRUPACIONCONTABLE_AUTOMATICA" val=""/>
            <CRI alias="tcatde" cond="=" name="CSUBSISTEMA_CUENTAAUTOMATICA" val=""/>
            <CRI alias="tcatde" cond="=" name="CESTATUSCUENTA_AUTOMATICA" val=""/>
            <REG numero="0">
                ' . implode("\n                ", $campos) . '
            </REG>
        </TBL>
        ' . $this->getCtlManCantransf();
    }

    private function buildXmlCampoMan($alias, $name, $pk, $val, $oldVal)
    {
        $pkAttr = $pk ? ' pk="1"' : ' pk="0"';
        $valEsc = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $oldEsc = htmlspecialchars((string) $oldVal, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<CAM alias="' . $alias . '" name="' . $name . '"' . $pkAttr . '>'
            . '<VAL>' . $valEsc . '</VAL>'
            . '<OLDVAL>' . $oldEsc . '</OLDVAL>'
            . '</CAM>';
    }

    private function getCtlManCantransf()
    {
        return '
        <CTL>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
    }

    private function evaluarEstadoMultimoneda(array $registro3001, $registro0307, $codigoContable)
    {
        $pendientes = [];
        $codigoMmPropuesto = $this->aplicarVariableMmCodigoContable($codigoContable);
        $comando3001 = $registro3001['COMANDO_CUENTAAUTOMATICA'] ?? '';
        $estructura3001 = $registro3001['CESTRUCTURACUENTA'] ?? '';

        if (!$this->comandoTieneMm($comando3001)) {
            $pendientes[] = 'COMANDO_MM_3001';
        }

        if ($estructura3001 === '' || $estructura3001 === null) {
            $pendientes[] = 'CESTRUCTURACUENTA_3001';
        }

        if ($registro0307 === null) {
            foreach (array_keys($this->catalogoMultimoneda) as $campo) {
                $pendientes[] = $campo;
            }
            $pendientes[] = 'CODIGOCONTABLE_MM';

            $pendientes = array_values(array_unique($pendientes));
            $estado = empty($pendientes) ? 'COMPLETO' : 'PENDIENTE';

            return $this->buildResultadoEvaluacionMultimoneda(
                $registro3001,
                null,
                $codigoContable,
                $codigoMmPropuesto,
                $estado,
                $pendientes,
                $comando3001,
                $estructura3001
            );
        }

        foreach ($this->catalogoMultimoneda as $campo => $valorEsperado) {
            $valorActual = $registro0307[$campo] ?? null;
            if ((string) $valorActual !== (string) $valorEsperado) {
                $pendientes[] = $campo;
            }
        }

        $codigoEn0307 = $registro0307['CODIGOCONTABLE'] ?? $codigoContable;

        if (!$this->codigoContableContieneMm($codigoEn0307)) {
            $pendientes[] = 'CODIGOCONTABLE_MM';
        }

        $pendientes = array_values(array_unique($pendientes));
        $estado = empty($pendientes) ? 'COMPLETO' : 'PENDIENTE';

        return $this->buildResultadoEvaluacionMultimoneda(
            $registro3001,
            $registro0307,
            $codigoContable,
            $codigoMmPropuesto,
            $estado,
            $pendientes,
            $comando3001,
            $estructura3001
        );
    }

    private function buildResultadoEvaluacionMultimoneda(
        array $registro3001,
        $registro0307,
        $codigoContable,
        $codigoMmPropuesto,
        $estado,
        array $pendientes,
        $comando3001 = '',
        $estructura3001 = ''
    ) {
        $codigoEn0307 = $registro0307['CODIGOCONTABLE'] ?? null;

        return [
            'categoria' => $registro3001['CATEGORIA'] ?? ($registro0307['CATEGORIA'] ?? null),
            'grupo_balance' => $registro3001['CGRUPOBALANCE'] ?? ($registro0307['CGRUPOBALANCE'] ?? null),
            'codigo_contable' => $codigoContable,
            'codigo_mm_propuesto' => $codigoMmPropuesto,
            'codigo_en_0307' => $codigoEn0307,
            'estado' => $estado,
            'pendientes' => $pendientes,
            'accion_sugerida' => $this->sugerirAccionMultimoneda($pendientes),
            'tiene_comando_mm' => $this->comandoTieneMm($comando3001),
            'comando_cuenta_automatica' => $comando3001 !== '' ? $comando3001 : null,
            'estructura_cuenta_3001' => $estructura3001 !== '' ? $estructura3001 : null,
            'codigo_contiene_mm' => $this->codigoContableContieneMm($codigoEn0307 ?? $codigoContable),
            'subsistema' => $registro0307['CSUBSISTEMA_CUENTAAUTOMATICA']
                ?? ($registro3001['CSUBSISTEMA_CUENTAAUTOMATICA'] ?? null),
            'tipo_saldo' => $registro0307['CTIPOSALDOCATEGORIA'] ?? null,
            'estructura_cuenta' => $registro0307['CESTRUCTURACUENTA']
                ?? ($estructura3001 !== '' ? $estructura3001 : null),
        ];
    }

    private function codigoContableContieneMm($codigoContable)
    {
        return stripos($codigoContable, 'MM') !== false;
    }



    private function getResponseRecords($response, array $fieldNames)
    {
        $records = [];

        if (!isset($response->DET->TBL)) {
            return $records;
        }

        foreach ($response->DET->TBL as $table) {
            if (!isset($table->REG)) {
                continue;
            }

            foreach ($table->REG as $register) {
                $row = array_fill_keys($fieldNames, null);

                foreach ($register->CAM as $field) {
                    $name = (string) $field['name'];
                    if (in_array($name, $fieldNames, true) && isset($field->VAL)) {
                        $row[$name] = (string) $field->VAL;
                    }
                }

                if ($this->registroTieneDatos($row)) {
                    $records[] = $row;
                }
            }
        }

        return $records;
    }

    private function registroTieneDatos(array $row)
    {
        foreach ($row as $value) {
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }


}
