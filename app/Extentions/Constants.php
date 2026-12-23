<?php 

namespace App\Extentions;

abstract class Constants {

    //=========================================================
    // estatus notificacion cliente
    const NOTIFICACION_CLIENTE_REGISTRADA = 1;
    const NOTIFICACION_CLIENTE_ENVIADA = 2;
    const NOTIFICACION_CLIENTE_VENCIDA = 3;
    const NOTIFICACION_CLIENTE_PROCESANDO = 4;

    //=========================================================
    // tipo notificacion cliente
    const NOTIFICACION_CLIENTE_GENERAL = 0;
    const NOTIFICACION_CLIENTE_POR_CLIENTE = 1;

    // Parametro transaccional - tipos
    const PARAMETRO_TRANSACCIONAL_CLIENTE_NATURAL = 'N';
    const PARAMETRO_TRANSACCIONAL_CLIENTE_JURIDICO = 'J';

    // Parametro transaccional - transaccion
    const PARAMETRO_TRANSACCIONAL_TRANSACCION_OUTGOING = 'O'; /** módulo de transferencias */
    const PARAMETRO_TRANSACCIONAL_TRANSACCION_INCOMING = 'I'; /** módulo de ingresos */

    // Auditoria de parámetros transaccionales - operaciones
    const PARAMETRO_TRANSACCIONAL_OPERACION_CREACION = 'I'; // Insert
    const PARAMETRO_TRANSACCIONAL_OPERACION_ACTUALIZACION = 'U'; // Update
    const PARAMETRO_TRANSACCIONAL_OPERACION_ELIMINACION = 'D'; // Delete

    // Tipo de alerta de cumplimiento
    const TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_INDIVIDUAL = 1;
    const TIPO_ALERT_CUMPLIMIENTO_TRANSACCION_ACUMULADA_DIARIA = 2;

    // Estatus de alerta de cumplimiento
    const ESTATUS_ALERTA_CUMPLIMIENTO_NUEVA = 1;
    const ESTATUS_ALERTA_CUMPLIMIENTO_EN_REVISION = 2;
    const ESTATUS_ALERTA_CUMPLIMIENTO_CERRADA = 3;
    const ESTATUS_ALERTA_CUMPLIMIENTO_FALSO_POSITIVO = 4;

    // Tablas para alerta de cumplimiento
    const TABLA_OUTGOING_ALERTA_CUMPLIMIENTO = 'tbl_sol_transf';
    const TABLA_INCOMING_ALERTA_CUMPLIMIENTO = 'incoming';

    // Auditoria de alertas de cumplimiento - operaciones
    const ALERTA_CUMPLIMIENTO_OPERACION_CREACION = 'I'; // Insert
    const ALERTA_CUMPLIMIENTO_OPERACION_ACTUALIZACION = 'U'; // Update
    const ALERTA_CUMPLIMIENTO_OPERACION_ELIMINACION = 'D'; // Delete

    // Estatus de transferencias
    const ESTATUS_TRANSFERENCIA_REGISTRADA             = '0';
    const ESTATUS_TRANSFERENCIA_CONFIRMADA             = '1';
    const ESTATUS_TRANSFERENCIA_COMPLIANCE             = 'C';
    const ESTATUS_TRANSFERENCIA_EJECUTADO_A            = 'A'; // Usando 'A' para evitar conflicto con '7'
    const ESTATUS_TRANSFERENCIA_RECHAZADA              = 'X';
    const ESTATUS_TRANSFERENCIA_EN_PROCESO             = '6';
    const ESTATUS_TRANSFERENCIA_EJECUTADO_7            = '7'; // Usando '7'
    const ESTATUS_TRANSFERENCIA_PENDIENTE_APROBACION   = '8';
    const ESTATUS_TRANSFERENCIA_PENDIENTE_AUTORIZAR    = '5';
    const ESTATUS_TRANSFERENCIA_PENDIENTE_EJECUTAR     = '4';
    const ESTATUS_TRANSFERENCIA_AUTORIZADO             = 'T';
    const ESTATUS_TRANSFERENCIA_EN_REVISION            = 'K';
    const ESTATUS_TRANSFERENCIA_PENDIENTE_ENVIAR       = 'Q';
    const ESTATUS_TRANSFERENCIA_LISTA_PARA_ENVIAR      = 'L';
    const ESTATUS_TRANSFERENCIA_PENDIENTE_SOPORTES     = 'S';
    const ESTATUS_TRANSFERENCIA_NO_PROCESADO           = 'N';
    const ESTATUS_TRANSFERENCIA_DEBITO_EN_PROCESO      = 'O';
    const ESTATUS_TRANSFERENCIA_DEBITADO_CORE          = 'P';

    // Estatus Incomings
    const ESTATUS_INCOMING_NOTIFICADO                  = '1';
    const ESTATUS_INCOMING_EN_REVISION                 = '2';
    const ESTATUS_INCOMING_RECHAZADO                   = '3';
    const ESTATUS_INCOMING_EJECUTADO                   = '4';
    const ESTATUS_INCOMING_LIBERADO_POR_BANCO          = '5';
    const ESTATUS_INCOMING_ENVIADO_AL_CORE             = '6';
    const ESTATUS_INCOMING_COMPLIANCE                  = 'C';

    //=========================================================
    // origen de las transferencias cmu_sol_transf
    const TRANSFERENCIA_ORIGEN_EBANKING = 'E';
    const TRANSFERENCIA_ORIGEN_CANALES = 'C';

    //=========================================================
    // estatus de transferencias bancarias cmu_sol_transf
    const ESTATUS_TBL_SOL_TRANSF_REGISTRADA = "0";
    const ESTATUS_TBL_SOL_TRANSF_CONFIRMADA = "1";
    const ESTATUS_TBL_SOL_TRANSF_COMPLIANCE = "C";
    const ESTATUS_TBL_SOL_TRANSF_EJECUTADA = "A";
    const ESTATUS_TBL_SOL_TRANSF_RECHAZADA = "X";
    const ESTATUS_TBL_SOL_TRANSF_EN_PROCESO = "6";
    const ESTATUS_TBL_SOL_TRANSF_EN_REVISION = "K";
    const ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_ENVIAR = "Q";
    const ESTATUS_TBL_SOL_TRANSF_PENDIENTE_DE_APROBACION = "8";
    const ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_AUTORIZAR = "5";
    const ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_EJECUTAR = "4";
    const ESTATUS_TBL_SOL_TRANSF_NO_PROCESADO = "N";
    const ESTATUS_TBL_SOL_TRANSF_AUTORIZADO = "T";
    const ESTATUS_TBL_SOL_TRANSF_LISTA_PARA_ENVIAR = "L";
    const ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_SOPORTE = "S";
    const ESTATUS_TBL_SOL_TRANSF_DEBITO_EN_PROCESO = "O";
    const ESTATUS_TBL_SOL_TRANSF_DEBITADO_CORE = "P";

    const ESTATUS_TBL_SOL_LIST = [
        self::ESTATUS_TBL_SOL_TRANSF_REGISTRADA => 'Registrada',
        self::ESTATUS_TBL_SOL_TRANSF_CONFIRMADA => 'Confirmada',
        self::ESTATUS_TBL_SOL_TRANSF_COMPLIANCE => 'Compliance',
        self::ESTATUS_TBL_SOL_TRANSF_EJECUTADA => 'Ejecutada',
        self::ESTATUS_TBL_SOL_TRANSF_RECHAZADA => 'Rechazada',
        self::ESTATUS_TBL_SOL_TRANSF_EN_PROCESO => 'En Proceso',
        self::ESTATUS_TBL_SOL_TRANSF_EN_REVISION => 'En Revisión',
        self::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_ENVIAR => 'Pendiente por Enviar',
        self::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_DE_APROBACION => 'Pendiente de Aprobación',
        self::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_AUTORIZAR => 'Pendiente por Autorizar',
        self::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_EJECUTAR => 'Pendiente por Ejecutar',
        self::ESTATUS_TBL_SOL_TRANSF_NO_PROCESADO => 'No Procesado',
        self::ESTATUS_TBL_SOL_TRANSF_AUTORIZADO => 'Autorizado',
        self::ESTATUS_TBL_SOL_TRANSF_LISTA_PARA_ENVIAR => 'Lista para Enviar',
        self::ESTATUS_TBL_SOL_TRANSF_PENDIENTE_POR_SOPORTE => 'Pendiente por Soporte',
        self::ESTATUS_TBL_SOL_TRANSF_DEBITO_EN_PROCESO => 'Débito en Proceso',
        self::ESTATUS_TBL_SOL_TRANSF_DEBITADO_CORE => 'Débito Core'
    ];

    //=========================================================
    // Tipo de uso de las transferencias cmu_sol_transf
    const TRANSFERENCIA_TIPO_USO_CANALES = 'C';
    const TRANSFERENCIA_TIPO_USO_ADMINISTRATIVO = 'A';
    
}
