<?php

namespace App\Services;

use App\Extentions\UCIRest;

class ComprobanteContableCore
{
    public function consultarFechaAbierta()
    {
        $resultado = $this->enviar(
            'consulta_fecha_124055',
            'CON',
            '12',
            '4055',
            $this->cuerpoFechaAbierta()
        );

        if (!$resultado['ok']) {
            return $resultado;
        }

        $resultado['fecha'] = $this->leerFechaAbierta($resultado['data']);

        return $resultado;
    }

    public function cambiarEstadoFecha($fecha, $modo, $fechaAnterior = null)
    {
        $anterior = $fechaAnterior ?: $fecha;
        $cuerpo = $modo === 'CERRAR'
            ? $this->cuerpoCerrarFecha($fecha)
            : $this->cuerpoAbrirFecha($fecha, $anterior);

        return $this->enviar(
            'apertura_cierre_123055',
            'MAN',
            '12',
            '3055',
            $cuerpo,
            ['fcn' => substr((string) $fecha, 0, 10)]
        );
    }

    public function ingresarComprobante(array $comprobante)
    {
        $lineas = $this->xmlLineas(
            $comprobante['lineas'],
            $comprobante['concepto']
        );
        $resultado = $this->enviar(
            'ingreso_comprobante_123023',
            'MAN',
            '12',
            '3023',
            $this->cuerpoIngreso($comprobante, $lineas),
            [
                'fcn' => $comprobante['fecha'],
                'tpp' => 'Legacy',
                'usuario' => $comprobante['codigo_core'] ?? '',
            ]
        );

        if ($resultado['ok']) {
            $resultado['numero'] = $this->leerNumero($resultado['data']);
            if (!$resultado['numero']) {
                $resultado['numero'] = $this->numeroEnMensaje($resultado['message']);
            }
        }

        return $resultado;
    }

    public function autorizarComprobante(array $comprobante)
    {
        return $this->decidirComprobante($comprobante, 'A');
    }

    public function negarComprobante(array $comprobante)
    {
        return $this->decidirComprobante($comprobante, 'C');
    }

    private function decidirComprobante(array $comprobante, $estatus)
    {
        return $this->enviar(
            'autorizacion_comprobante_123025',
            'MAN',
            '12',
            '3025',
            $this->cuerpoAutorizacion($comprobante, $estatus),
            [
                'fcn' => $comprobante['fecha'],
                'usuario' => $comprobante['codigo_core'] ?? '',
            ]
        );
    }

    public function permitirSaldoNegativo($categoria, $cuenta)
    {
        $registro = $this->buscarCategoria($categoria, $cuenta);
        if (!$registro['ok']) {
            return $registro;
        }

        if ((string) $registro['data']['PERMITESALDONEGATIVO'] === '1') {
            return [
                'ok' => true,
                'categoria' => $categoria,
                'message' => 'La categoría ya permite saldo negativo',
            ];
        }

        $cuerpo = $this->cuerpoSaldoNegativo($registro['data']);

        return $this->enviar(
            'habilitar_saldo_negativo_0307',
            'MAN',
            '00',
            '0307',
            $cuerpo
        );
    }

    public function esSaldoNegativo($mensaje)
    {
        $texto = $this->normalizar($mensaje);

        return strpos($texto, 'NO PUEDE SER NEGATIVO') !== false
            && strpos($texto, 'CATEGORIA') !== false;
    }

    public function extraerCategoria($mensaje)
    {
        if (!preg_match('/CATEGORIA\s+([A-Z0-9]+)/', $this->normalizar($mensaje), $coincidencia)) {
            return null;
        }

        return $coincidencia[1];
    }

    public function extraerCuenta($mensaje)
    {
        if (!preg_match('/CUENTA\s+([A-Z0-9]+)/', $this->normalizar($mensaje), $coincidencia)) {
            return null;
        }

        return $coincidencia[1];
    }

    private function buscarCategoria($categoria, $cuenta)
    {
        $consulta = $this->consultarCategoria($categoria, (string) $cuenta);
        if (!$consulta['ok']) {
            return $consulta;
        }

        if ($consulta['data'] === null && $cuenta) {
            $consulta = $this->consultarCategoria($categoria, '');
        }

        if (!$consulta['ok']) {
            return $consulta;
        }

        if ($consulta['data'] === null) {
            return [
                'ok' => false,
                'message' => 'No se encontró la categoría ' . $categoria . ' en 00-0307',
            ];
        }

        return $consulta;
    }

    private function consultarCategoria($categoria, $codigoContable)
    {
        $respuesta = UCIRest::enviarConsultaCore(
            'consulta_detalle_categoria_0307',
            'CON',
            '00',
            '0307',
            [
                '{{categoria}}' => $categoria,
                '{{grupo_balance}}' => '',
                '{{codigo_contable}}' => $codigoContable,
            ]
        );

        if ($respuesta['ok'] === false) {
            return [
                'ok' => false,
                'message' => $respuesta['message'] ?? 'Error al consultar 00-0307',
            ];
        }

        $registros = $this->leerRegistros($respuesta['data'], $this->camposCategoria());
        $registro = $this->elegirRegistro($registros, $codigoContable);

        return [
            'ok' => true,
            'data' => $registro,
        ];
    }

    private function elegirRegistro(array $registros, $codigoContable)
    {
        if ($codigoContable !== '') {
            foreach ($registros as $registro) {
                if ((string) $registro['CODIGOCONTABLE'] === (string) $codigoContable) {
                    return $registro;
                }
            }
        }

        foreach ($registros as $registro) {
            if ((string) $registro['PERMITESALDONEGATIVO'] !== '1') {
                return $registro;
            }
        }

        return $registros[0] ?? null;
    }

    private function cuerpoSaldoNegativo(array $registro)
    {
        $campos = [];
        $campos[] = $this->campoMan(
            'CATEGORIA',
            true,
            $registro['CATEGORIA'],
            $registro['CATEGORIA']
        );
        $campos[] = $this->campoMan(
            'CGRUPOBALANCE',
            true,
            $registro['CGRUPOBALANCE'],
            $registro['CGRUPOBALANCE']
        );

        foreach ($this->camposCategoria() as $nombre) {
            if ($nombre === 'CATEGORIA' || $nombre === 'CGRUPOBALANCE') {
                continue;
            }

            $anterior = (string) ($registro[$nombre] ?? '');
            $nuevo = $nombre === 'PERMITESALDONEGATIVO' ? '1' : $anterior;
            $campos[] = $this->campoMan($nombre, false, $nuevo, $anterior);
        }

        $categoria = $this->xml($registro['CATEGORIA']);

        return '
        <TBL alias="tcatde" blq="0" mpg="0" name="TCATEGORIASDETALLE" npg="1" nrg="15" ract="0">
            <CRI alias="tcatde" cond="=" name="CATEGORIA" val="' . $categoria . '"/>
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
        ' . $this->controlMantenimiento();
    }

    private function camposCategoria()
    {
        return [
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
    }

    private function controlMantenimiento()
    {
        return '
        <CTL>
            <CAM name="_REAL_CHANNEL" pk="0"><VAL>W3</VAL></CAM>
            <CAM alias="" name="_DATE_TIME" pk="0"><VAL>2999-12-31 00:00:00.0</VAL></CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0"><VAL>{{uci_profiles}}</VAL></CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0"><VAL>{{uci_user}}</VAL></CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0"><VAL>960</VAL></CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0"><VAL>{{uci_persona}}</VAL></CAM>
            <CAM alias="" name="_ClientName" pk="0"><VAL>{{uci_client_name}}</VAL></CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0"><VAL>0</VAL></CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
    }

    private function enviar(
        $plantilla,
        $tipo,
        $subsistema,
        $transaccion,
        $cuerpo,
        array $opciones = []
    ) {
        $reemplazos = ['{{det_body}}' => $cuerpo];
        if (!empty($opciones['fcn'])) {
            $reemplazos['{{fcn}}'] = $opciones['fcn'];
        }
        if (!empty($opciones['tpp'])) {
            $reemplazos['{{tpp}}'] = $opciones['tpp'];
        }
        if (!empty($opciones['usuario'])) {
            $reemplazos['{{voucher_user}}'] = $this->xml($opciones['usuario']);
        }

        $respuesta = UCIRest::enviarConsultaCore(
            $plantilla,
            $tipo,
            $subsistema,
            $transaccion,
            $reemplazos,
            $opciones['usuario'] ?? null
        );

        if ($respuesta['ok'] === false) {
            return [
                'ok' => false,
                'message' => $respuesta['message'] ?? 'Error en consulta al core',
            ];
        }

        $mensaje = $this->mensaje($respuesta['data']);
        if (!$this->esExitoso($mensaje)) {
            return [
                'ok' => false,
                'message' => $mensaje,
                'data' => $respuesta['data'],
            ];
        }

        return [
            'ok' => true,
            'message' => $mensaje,
            'data' => $respuesta['data'],
        ];
    }

    private function cuerpoFechaAbierta()
    {
        return '<TBL alias="tosa" blq="0" mpg="0" name="TSUBSISTEMAFECHACONTABLE" npg="1" nrg="10" ract="0">'
            . '<CRI alias="tosa" cond="LIKE" name="CSUCURSAL" val=""/>'
            . '<CRI alias="tosa" cond="LIKE" name="COFICINA" val=""/>'
            . '<CRI alias="tosa" cond="=" name="FCONTABLE" val=""/>'
            . '<CRI alias="tosa" cond="LIKE" name="MAYORIZADO" val=""/>'
            . '<CRI alias="tosa" cond="LIKE" name="CERRADO" val="0"/>'
            . '<REG numero="0">'
            . '<CAM alias="tosa" name="CSUCURSAL" pk="0"/>'
            . '<CAM alias="TSUCURSALES" name="NOMBRE" pk="0" tipo="INNER_SELECT">'
            . '<DEP aliasDesde="tosa" desde="CSUCURSAL" hacia="CSUCURSAL" val=""/>'
            . '</CAM>'
            . '<CAM alias="tosa" name="COFICINA" pk="0"/>'
            . '<CAM alias="TOFICINAS" name="NOMBRE" pk="0" tipo="INNER_SELECT">'
            . '<DEP aliasDesde="tosa" desde="COFICINA" hacia="COFICINA" val=""/>'
            . '</CAM>'
            . '<CAM alias="tosa" name="FCONTABLE" pk="0"/>'
            . '<CAM alias="tosa" name="MAYORIZADO" pk="0"/>'
            . '<CAM alias="tosa" name="CERRADO" pk="0"/>'
            . '</REG></TBL>';
    }

    private function cuerpoAbrirFecha($fecha, $anterior)
    {
        return $this->tablaEstadoFecha(
            $this->fechaHora($fecha),
            $this->fechaHora($anterior),
            '0',
            '1'
        ) . $this->controlFecha();
    }

    private function cuerpoCerrarFecha($fecha)
    {
        return $this->tablaEstadoFecha(
            $this->fechaHora($fecha),
            $this->fechaHora($fecha),
            '1',
            '0'
        ) . $this->controlFecha();
    }

    private function tablaEstadoFecha($fecha, $anterior, $cerrado, $cerradoAnterior)
    {
        return '<TBL alias="tccc" blq="0" mpg="0" name="TSUBSISTEMAFECHACONTABLE" npg="1" ract="0">'
            . '<REG numero="0">'
            . $this->campoDoble('tccc', 'CSUCURSAL', '1000', '1000')
            . $this->campoDoble('tccc', 'COFICINA', '1', '1')
            . $this->campoDoble('tccc', 'FCONTABLE', $fecha, $anterior)
            . $this->campoDoble('tccc', 'CERRADO', $cerrado, $cerradoAnterior)
            . '</REG></TBL>';
    }

    private function controlFecha()
    {
        return '<CTL><CAM name="FCONTABLE" pk="0"><VAL>'
            . $this->xml($this->fechaHora(date('Y-m-d')))
            . '</VAL></CAM>'
            . $this->controlCanal()
            . '</CTL>';
    }

    private function cuerpoIngreso(array $comprobante, $lineas)
    {
        $fecha = $this->xml($this->fechaHora($comprobante['fecha']));
        $concepto = $this->xml($comprobante['concepto']);

        return '<TBL alias="tcomprobantescontables1" blq="0" mpg="0" name="TCOMPROBANTESCONTABLES" npg="1" ract="0">'
            . '<CRI cond="LIKE" name="NUMEROCOMPROBANTE" val=""/>'
            . '<REG numero="0">'
            . '<CAM name="CCODIGOPLANTILLA" pk="0"/>'
            . '<CAM name="TCOMPROBANTEPLANTILLA+DESCRIPCION" pk="0" tipo="INNER_SELECT"/>'
            . '<CAM name="FCONTABLE" pk="0"><VAL>' . $fecha . '</VAL></CAM>'
            . '<CAM name="NUMEROCOMPROBANTEORIGINAL" pk="0"/>'
            . '<CAM name="CSUCURSAL" pk="0"><VAL>1000</VAL></CAM>'
            . '<CAM name="TSUCURSALES+NOMBRE" pk="0" tipo="INNER_SELECT"/>'
            . '<CAM name="COFICINA" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM name="DETALLECONCEPTO" pk="0"><VAL>' . $concepto . '</VAL></CAM>'
            . '<CAM name="TOFICINAS+NOMBRE" pk="0" tipo="INNER_SELECT"/>'
            . '<CAM name="CUADRADO" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM name="ESTATUSCOMPROBANTE" pk="0"><VAL>I</VAL></CAM>'
            . '</REG></TBL>'
            . '<TBL alias="tcomprobantescontablesdetalle1" blq="0" mpg="0" name="TCOMPROBANTESCONTABLESDETALLE" npg="1" ract="1">'
            . '<CRI cond="LIKE" name="NUMEROCOMPROBANTE" val=""/>'
            . $lineas
            . '</TBL>'
            . $this->controlIngreso(
                $fecha,
                $concepto,
                $comprobante['codigo_core'] ?? ''
            );
    }

    private function controlIngreso($fecha, $concepto, $codigoCore)
    {
        $proceso = $this->xml($this->fechaHora(date('Y-m-d')));

        return '<CTL>'
            . '<CAM name="F2Sucursal" pk="0"><VAL>1000</VAL></CAM>'
            . '<CAM name="F2DesSucursal" pk="0"><VAL>COMPASS BANK</VAL></CAM>'
            . '<CAM name="F2Oficina" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM name="F2DesOficina" pk="0"/>'
            . '<CAM name="F2Abierto" pk="0"><VAL>0</VAL></CAM>'
            . '<CAM name="F2Numero" pk="0"/>'
            . '<CAM name="F2Descripcion" pk="0"><VAL>' . $concepto . '</VAL></CAM>'
            . '<CAM name="FECHACONTABLE" pk="0"><VAL>' . $fecha . '</VAL></CAM>'
            . '<CAM name="F2Fechajj" pk="0"><VAL>' . $proceso . '</VAL></CAM>'
            . '<CAM name="CMONEDA_OFICIAL" pk="0"><VAL>USD</VAL></CAM>'
            . '<CAM name="CUSUARIO" pk="0"><VAL>'
            . $this->xml($codigoCore)
            . '</VAL></CAM>'
            . '<CAM name="CAREA" pk="0"><VAL>CON</VAL></CAM>'
            . '<CAM name="CMONEDA" pk="0"><VAL>USD</VAL></CAM>'
            . '<CAM name="CAMBIO" pk="0"/>'
            . '<CAM name="DEBITOSML" pk="0"/>'
            . '<CAM name="CREDITOSML" pk="0"/>'
            . '<CAM name="DEBITOSML1" pk="0"/>'
            . '<CAM name="CREDITOSML1" pk="0"/>'
            . '<CAM name="CROL" pk="0"><VAL>1</VAL></CAM>'
            . '</CTL>';
    }

    private function cuerpoAutorizacion(array $comprobante, $estatus)
    {
        $fecha = $this->xml($this->fechaHora($comprobante['fecha']));
        $concepto = $this->xml($comprobante['concepto']);
        $numero = $this->xml($comprobante['numero_core'] ?? '');
        $debitos = $this->xml($comprobante['debitos'] ?? '0.00');
        $creditos = $this->xml($comprobante['creditos'] ?? '0.00');
        $total = $this->xml($comprobante['total'] ?? '0.00');
        $marca = $this->xml($estatus);

        return '<TBL alias="tcomprobantescontables1" blq="0" mpg="0" name="TCOMPROBANTESCONTABLES" npg="1" nrg="1" ract="0">'
            . '<CRI alias="tcomprobantescontables1" cond="=" name="NUMEROCOMPROBANTE" val="' . $numero . '"/>'
            . '<CRI alias="tcomprobantescontables1" cond="LIKE" name="NUMEROCOMPROBANTE" ord="1" tipo="ORDER"/>'
            . '<REG numero="0">'
            . '<CAM alias="tcomprobantescontables1" name="ESTATUSCOMPROBANTE" pk="0"><VAL>' . $marca . '</VAL><OLDVAL>I</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="CCODIGOPLANTILLA" pk="0"/>'
            . '<CAM alias="tcomprobantescontables1" name="FCONTABLE" pk="0"><VAL>' . $fecha . '</VAL><OLDVAL>' . $fecha . '</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="NUMEROCOMPROBANTEORIGINAL" pk="0"/>'
            . '<CAM alias="tcomprobantescontables1" name="CSUCURSAL" pk="0"><VAL>1000</VAL><OLDVAL>1000</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="COFICINA" pk="0"><VAL>1</VAL><OLDVAL>1</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="DETALLECONCEPTO" pk="0"><VAL>' . $concepto . '</VAL><OLDVAL>' . $concepto . '</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="CUADRADO" pk="0"><VAL>1</VAL><OLDVAL>1</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="CUSUARIO_AUTORIZACION" pk="0"><VAL>'
            . $this->xml($comprobante['codigo_core'] ?? '')
            . '</VAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="NUMEROCOMPROBANTE" pk="1"><VAL>' . $numero . '</VAL><OLDVAL>' . $numero . '</OLDVAL></CAM>'
            . '<CAM alias="tcomprobantescontables1" name="VERSIONCONTROL" pk="0"><VAL>0</VAL><OLDVAL>0</OLDVAL></CAM>'
            . '</REG></TBL>'
            . $this->controlAutorizacion($fecha, $concepto, $numero, $debitos, $creditos, $total, $marca);
    }

    private function controlAutorizacion($fecha, $concepto, $numero, $debitos, $creditos, $total, $estatus)
    {
        return '<CTL>'
            . '<CAM name="F2Sucursal" pk="0"><VAL>1000</VAL></CAM>'
            . '<CAM name="F2DesSucursal" pk="0"><VAL>COMPASS BANK</VAL></CAM>'
            . '<CAM name="F2Oficina" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM name="F2DesOficina" pk="0"><VAL>COMPASS BANK DOMINICA</VAL></CAM>'
            . '<CAM name="F2Numero" pk="0"><VAL>' . $numero . '</VAL></CAM>'
            . '<CAM name="CPLANTILLA" pk="0"/>'
            . '<CAM name="F2DesPlantilla" pk="0"/>'
            . '<CAM name="FVALOR" pk="0"><VAL>' . $fecha . '</VAL></CAM>'
            . '<CAM name="FECHACONTABLE" pk="0"><VAL>' . $fecha . '</VAL></CAM>'
            . '<CAM name="F2Descripcion" pk="0"><VAL>' . $concepto . '</VAL></CAM>'
            . '<CAM name="CAREA" pk="0"><VAL>CON</VAL></CAM>'
            . '<CAM name="ESTADO" pk="0"><VAL>I</VAL></CAM>'
            . '<CAM name="CMONEDA" pk="0"><VAL>USD</VAL></CAM>'
            . '<CAM name="DEBITOSML" pk="0"><VAL>' . $debitos . '</VAL></CAM>'
            . '<CAM name="CREDITOSML" pk="0"><VAL>' . $creditos . '</VAL></CAM>'
            . '<CAM name="ESTATUS" pk="0"><VAL>' . $estatus . '</VAL></CAM>'
            . '<CAM name="_REAL_CHANNEL" pk="0"><VAL>W3</VAL></CAM>'
            . '<CAM alias="" name="_DATE_TIME" pk="0"><VAL>2999-12-31 00:00:00.0</VAL></CAM>'
            . '<CAM alias="" name="FIT_PROFILES" pk="0"><VAL>{{uci_profiles}}</VAL></CAM>'
            . '<CAM alias="" name="CUSUARIOREAL" pk="0"/>'
            . '<CAM alias="" name="USR" pk="0"><VAL>{{voucher_user}}</VAL></CAM>'
            . '<CAM alias="" name="DIASVIGENCIA" pk="0"><VAL>960</VAL></CAM>'
            . '<CAM alias="" name="CPERSONA_USUARIO" pk="0"><VAL>{{uci_persona}}</VAL></CAM>'
            . '<CAM alias="" name="_ClientName" pk="0"><VAL>{{uci_client_name}}</VAL></CAM>'
            . '<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0"><VAL>0</VAL></CAM>'
            . '<CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>'
            . '<CAM alias="" name="TOTALML" pk="0"><VAL>' . $total . '</VAL></CAM>'
            . '<CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>'
            . '<CAM alias="" name="__BPM_CALL_" pk="0"/>'
            . '</CTL>';
    }

    private function controlCanal()
    {
        return '<CAM name="_REAL_CHANNEL" pk="0"><VAL>W3</VAL></CAM>'
            . '<CAM alias="" name="_DATE_TIME" pk="0"><VAL>2999-12-31 00:00:00.0</VAL></CAM>'
            . '<CAM alias="" name="FIT_PROFILES" pk="0"><VAL>{{uci_profiles}}</VAL></CAM>'
            . '<CAM alias="" name="CUSUARIOREAL" pk="0"/>'
            . '<CAM alias="" name="USR" pk="0"><VAL>{{uci_user}}</VAL></CAM>'
            . '<CAM alias="" name="DIASVIGENCIA" pk="0"><VAL>960</VAL></CAM>'
            . '<CAM alias="" name="CPERSONA_USUARIO" pk="0"><VAL>{{uci_persona}}</VAL></CAM>'
            . '<CAM alias="" name="_ClientName" pk="0"><VAL>{{uci_client_name}}</VAL></CAM>'
            . '<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0"><VAL>0</VAL></CAM>'
            . '<CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>'
            . '<CAM alias="" name="_IS_MAIN_ERROR" pk="0"/>'
            . '<CAM alias="" name="_EXECUTEBPM_" pk="0"/>'
            . '<CAM alias="" name="NUMMSJBPM" pk="0"/>'
            . '<CAM alias="" name="STATUSBPM" pk="0"/>'
            . '<CAM alias="" name="SECUENCIABPM" pk="0"/>'
            . '<CAM alias="" name="NOPROCESSPOSFINANCIAL" pk="0"><VAL>0</VAL></CAM>'
            . '<CAM alias="" name="AUTHPROCESS" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM alias="" name="ACCOUNTINGVALIDATOR" pk="0"/>'
            . '<CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>'
            . '<CAM alias="" name="CODIGO_FLUJO_WORKFLOW" pk="0"/>'
            . '<CAM alias="" name="__BPM_CALL_" pk="0"/>';
    }

    private function campoDoble($alias, $nombre, $valor, $anterior)
    {
        return '<CAM alias="' . $alias . '" name="' . $nombre . '" pk="0">'
            . '<VAL>' . $this->xml($valor) . '</VAL>'
            . '<OLDVAL>' . $this->xml($anterior) . '</OLDVAL>'
            . '</CAM>';
    }

    private function esExitoso($mensaje)
    {
        $texto = $this->normalizar($mensaje);
        if ($texto === '') {
            return true;
        }

        return strpos($texto, 'REALIZADA CORRECTAMENTE') !== false
            || strpos($texto, 'CONSULTA REALIZADA') !== false;
    }

    private function mensaje($respuesta)
    {
        if (!is_object($respuesta) || !isset($respuesta->GRS)) {
            return '';
        }

        return trim((string) $respuesta->GRS->MSGU);
    }

    private function leerFechaAbierta($respuesta)
    {
        $fechaSucursal = null;
        $primera = null;

        foreach ($this->registros($respuesta) as $registro) {
            $fecha = $this->fechaDelRegistro($registro);
            if ($fecha === null || (string) ($registro['CERRADO'] ?? '') === '1') {
                continue;
            }

            if ($primera === null) {
                $primera = $fecha;
            }

            if ((string) ($registro['CSUCURSAL'] ?? '') === '1000') {
                $fechaSucursal = $fecha;
            }
        }

        return $fechaSucursal ?: $primera;
    }

    private function fechaDelRegistro(array $registro)
    {
        foreach ($registro as $nombre => $valor) {
            $clave = $this->normalizar($nombre);
            if (strpos($clave, 'FECHA') === false && $clave !== 'FCONTABLE') {
                continue;
            }

            if (preg_match('/(\d{4}-\d{2}-\d{2})/', (string) $valor, $coincidencia)) {
                return $coincidencia[1];
            }
        }

        return null;
    }

    private function leerNumero($respuesta)
    {
        foreach ($this->campos($respuesta) as $campo) {
            $nombre = $this->normalizar($campo['name']);
            if (strpos($nombre, 'MENSAJE') !== false) {
                continue;
            }

            if (strpos($nombre, 'COMPROBANTE') === false && strpos($nombre, 'NUMERO') === false) {
                continue;
            }

            if (preg_match('/\d+/', (string) $campo['value'])) {
                return trim((string) $campo['value']);
            }
        }

        return null;
    }

    private function leerRegistros($respuesta, array $nombres)
    {
        $registros = [];
        foreach ($this->registros($respuesta) as $registro) {
            $fila = array_fill_keys($nombres, null);
            foreach ($nombres as $nombre) {
                if (array_key_exists($nombre, $registro)) {
                    $fila[$nombre] = $registro[$nombre];
                }
            }

            if ($this->filaConDatos($fila)) {
                $registros[] = $fila;
            }
        }

        return $registros;
    }

    private function registros($respuesta)
    {
        $registros = [];
        if (!is_object($respuesta)) {
            return $registros;
        }

        $tablas = $respuesta->xpath('//TBL');
        if (!is_array($tablas)) {
            return $registros;
        }

        foreach ($tablas as $tabla) {
            $filas = $tabla->xpath('REG');
            if (!is_array($filas)) {
                continue;
            }

            foreach ($filas as $fila) {
                $registros[] = $this->mapaCampos($fila);
            }
        }

        return $registros;
    }

    private function mapaCampos($fila)
    {
        $mapa = [];
        $campos = $fila->xpath('CAM');
        if (!is_array($campos)) {
            return $mapa;
        }

        foreach ($campos as $campo) {
            $mapa[(string) $campo['name']] = isset($campo->VAL)
                ? (string) $campo->VAL
                : trim((string) $campo);
        }

        return $mapa;
    }

    private function campos($respuesta)
    {
        $lista = [];
        if (!is_object($respuesta)) {
            return $lista;
        }

        $campos = $respuesta->xpath('//CAM');
        if (!is_array($campos)) {
            return $lista;
        }

        foreach ($campos as $campo) {
            $lista[] = [
                'name' => (string) $campo['name'],
                'value' => isset($campo->VAL)
                    ? (string) $campo->VAL
                    : trim((string) $campo),
            ];
        }

        return $lista;
    }

    private function numeroEnMensaje($mensaje)
    {
        if (preg_match('/COMPROBANTE\D+(\d+)/', $this->normalizar($mensaje), $coincidencia)) {
            return $coincidencia[1];
        }

        return null;
    }

    private function filaConDatos(array $fila)
    {
        foreach ($fila as $valor) {
            if ($valor !== null && $valor !== '') {
                return true;
            }
        }

        return false;
    }

    private function xmlLineas(array $lineas, $concepto)
    {
        $bloques = [];
        foreach ($lineas as $indice => $linea) {
            $moneda = strtoupper((string) ($linea['moneda'] ?? 'USD'));
            $bloques[] = $this->lineaComprobante($indice, $linea, $moneda, $concepto);
        }

        return implode("\n", $bloques);
    }

    private function lineaComprobante($indice, array $linea, $moneda, $concepto)
    {
        $cuentas = [
            'codigo' => $linea['codigo_contable'] ?? '',
            'cuenta' => $linea['cuenta'] ?? '',
        ];
        if ($cuentas['codigo'] === '' || $cuentas['cuenta'] === '') {
            $cuentas = $this->cuentasDeLinea($linea['cuenta'] ?? '');
        }
        $debito = (float) $linea['debito'];
        $credito = (float) $linea['credito'];
        $esDebito = $debito > 0;
        $monto = $this->monto($esDebito ? $debito : $credito);
        $oficial = $this->monto($linea['valor_oficial'] ?? $monto);
        $cotizacion = (string) ($linea['cotizacion'] ?? '');
        $extranjera = strtoupper((string) $moneda) === 'USD'
            ? '<CAM name="VALORMONEDAEXTRANJERA" pk="0"/>'
            : $this->campoValor('VALORMONEDAEXTRANJERA', $monto);
        $tipoCambio = $cotizacion === ''
            ? '<CAM name="TIPODECAMBIO" pk="0"/>'
            : $this->campoValor('TIPODECAMBIO', $cotizacion);

        return '<REG numero="' . $indice . '">'
            . '<CAM name="TCOMPROBANTESCONTABLES+CCODIGOPLANTILLA" pk="0" tipo="INNER_SELECT"/>'
            . '<CAM name="SCOMPROBANTECONTABLE" pk="0"/>'
            . '<CAM name="NUMEROCOMPROBANTE" pk="0"/>'
            . $this->campoValor('CSUCURSAL', '1000')
            . '<CAM name="TSUCURSALES+NOMBRE" pk="0" tipo="INNER_SELECT"/>'
            . $this->campoValor('COFICINA', '1')
            . '<CAM name="TOFICINAS+NOMBRE" pk="0" tipo="INNER_SELECT"/>'
            . $this->campoValor('CAREA', 'CON')
            . $this->campoValor('CODIGOCONTABLE', $cuentas['codigo'])
            . '<CAM name="TCUENTACONTABLE+NOMBRECUENTA" pk="0" tipo="INNER_SELECT"/>'
            . $this->campoValor('CCUENTA', $cuentas['cuenta'])
            . '<CAM name="TCUENTA+NOMBRECUENTA" pk="0" tipo="INNER_SELECT"/>'
            . $this->campoValor('DESCRIPCIONADICIONAL', $concepto)
            . $this->campoValor('DEBITOCREDITO', $esDebito ? 'D' : 'C')
            . $this->campoValor('VALORMONEDAOFICIAL', $oficial)
            . $this->campoValor('CMONEDA', $moneda)
            . $tipoCambio
            . $extranjera
            . '</REG>';
    }

    private function cuentasDeLinea($cuenta)
    {
        $cuenta = trim((string) $cuenta);
        $separador = strpos($cuenta, '-');
        if ($separador === false) {
            return [
                'codigo' => $cuenta,
                'cuenta' => $cuenta . '-01',
            ];
        }

        return [
            'codigo' => substr($cuenta, 0, $separador),
            'cuenta' => $cuenta,
        ];
    }

    private function fechaHora($fecha)
    {
        return substr((string) $fecha, 0, 10) . ' 00:00:00.000';
    }

    private function campoValor($nombre, $valor)
    {
        return '<CAM name="' . $nombre . '" pk="0"><VAL>'
            . $this->xml($valor)
            . '</VAL></CAM>';
    }

    private function campoMan($nombre, $pk, $valor, $anterior)
    {
        $marca = $pk ? ' pk="1"' : ' pk="0"';

        return '<CAM alias="tcatde" name="' . $nombre . '"' . $marca . '>'
            . '<VAL>' . $this->xml($valor) . '</VAL>'
            . '<OLDVAL>' . $this->xml($anterior) . '</OLDVAL>'
            . '</CAM>';
    }

    private function monto($valor)
    {
        return number_format((float) $valor, 2, '.', '');
    }

    private function xml($valor)
    {
        return htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function normalizar($texto)
    {
        $texto = strtoupper(trim((string) $texto));

        return strtr($texto, [
            'Á' => 'A',
            'É' => 'E',
            'Í' => 'I',
            'Ó' => 'O',
            'Ú' => 'U',
            'Ñ' => 'N',
        ]);
    }
}
