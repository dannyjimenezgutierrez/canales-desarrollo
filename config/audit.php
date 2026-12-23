<?php

return [

    'enabled' => env('AUDIT_ENABLED', true),

    /*
     * Conexion propia (ver config/database.php) para que el insert de auditoria
     * no participe de las transacciones de negocio ni se pierda en un rollback.
     */
    'connection' => env('AUDIT_DB_CONNECTION', 'audit'),

    'table' => 'audit_events',

    /*
     * Canal de config/logging.php donde se escribe el evento completo
     * cuando el insert en base de datos falla.
     */
    'fallback_channel' => 'audit_fallback',

    /*
     * Claves que nunca se guardan en metadata ni en changes (comparacion sin
     * mayusculas, por coincidencia parcial).
     */
    'sensitive_keys' => [
        'password', 'pwd', 'pdw', 'pass', 'clave', 'token', 'secret', 'cvv', 'pin', 'otp', 'apikey', 'api_key', 'mfa_recovery', 'frase',
    ],

    /*
     * Claves que coinciden con sensitive_keys pero no guardan secretos.
     */
    'sensitive_except' => ['acceso_newpwd'],

    /*
     * Copia en audit_events lo que se sigue escribiendo en users_logs
     * (Utils::MakeLog) y exception_logs. Las tablas viejas no cambian.
     */
    'mirror_legacy' => env('AUDIT_MIRROR_LEGACY', true),

    /*
     * Cache del mapa ruta -> sys_apps usado para llenar module y app_id.
     */
    'modules_cache_seconds' => 600,

    'navigation' => [

        /*
         * Rutas GET que no se registran como navegacion (llamadas de datos o polling).
         * Las respuestas JSON nunca se registran. Admite comodines de Str::is.
         */
        'except' => [
            '*.records*',
            '*.searchInfoEbanking',
            '*.get_*',
            '*.get-base64',
            'dashboard.get*',
            'Sysapps.getFields',
            'search.swift',
        ],

        /*
         * Nombre legible para rutas que no pertenecen a ninguna aplicacion de sys_apps.
         * El resto se nombra "<area> / <aplicacion>[ / <accion>]".
         */
        'labels' => [
            'home' => 'Inicio',
        ],
    ],

    'api' => [

        /*
         * Campos de entrada que se guardan enmascarados (****1234). Tambien se
         * usa para los campos de writes.inputs.
         */
        'mask' => ['origen', 'destino', 'cuenta', 'tdc_num', 'tarjeta', 'cuenta_debito', 'cuenta_credito'],
    ],

    /*
     * Nombres de los estatus, para la descripcion de los eventos *.status_changed.
     * Son los mismos que muestran las pantallas de cada modulo.
     */
    'statuses' => [
        'transferencia' => [
            '0' => 'Registrada', '1' => 'Confirmada', 'C' => 'Compliance', 'A' => 'Ejecutada',
            'X' => 'Rechazada', '6' => 'En proceso', 'K' => 'En revision', 'Q' => 'Pendiente por enviar',
            '8' => 'Pendiente de aprobacion', '5' => 'Pendiente por autorizar', '4' => 'Pendiente por ejecutar',
            'N' => 'No procesado', 'T' => 'Autorizado', 'L' => 'Lista para enviar', 'S' => 'Pendiente por soporte',
            'O' => 'Debito en proceso', 'P' => 'Debitado core',
        ],
        'incoming' => [
            '1' => 'Notificado', '2' => 'En revision', '3' => 'Rechazado', '4' => 'Ejecutado',
            '5' => 'Liberado por banco', '6' => 'Enviado al core',
        ],
        'tdc' => [
            '0' => 'Solicitada', '1' => 'En proceso', '6' => 'Entregada', 'X' => 'Cancelada',
        ],
        'notificacion_cliente' => [
            '1' => 'Registrada', '2' => 'Enviada', '3' => 'Vencida', '4' => 'Procesando',
        ],
    ],

    /*
     * Modelos cuyos INSERT, UPDATE y DELETE hechos con Eloquent se registran como
     * "<event>.created|updated|deleted" con los campos que cambiaron.
     *
     *   event:   prefijo del event_type
     *   label:   nombre legible para la descripcion
     *   name:    atributo que identifica el registro en la descripcion
     *   cliente: atributo que se copia a cliente_id
     *   cuenta:  atributo que se copia a cuenta (enmascarada)
     *   amount, currency: atributos que se copian a amount y currency
     *   ignore:  atributos que no cuentan como cambio
     *   status:  atributo de estatus; si cambia, el evento es "<event>.status_changed"
     *   statuses: catalogo de nombres (clave de audit.statuses o lista propia)
     *   approve: estatus que cuentan como aprobacion (approved_by = operador)
     *   requested_by, approved_by: atributos con el users.id del maker y del checker
     *   core:    atributo que se copia a core_reference
     *   mask:    atributos que se guardan con los ultimos 4 caracteres (ademas de models_mask)
     *   hide:    atributos cuyo valor nunca se guarda
     *   bulk:    true si se escribe por cientos (destinatarios, precios, coincidencias):
     *            no genera eventos, solo un total por tabla en el resumen de la peticion
     *   bulk_routes: rutas donde el modelo se trata como bulk
     */
    'models' => [
        App\User::class => [
            'event' => 'admin.user', 'label' => 'usuario', 'name' => 'email',
            'ignore' => ['intentos_acceso', 'intentos_verificacion', 'bloqueado_at', 'bloqueo_origen'],
        ],
        App\Models\Groups::class => ['event' => 'admin.group', 'label' => 'grupo', 'name' => 'nombre'],
        App\Models\sys_apps::class => ['event' => 'admin.app', 'label' => 'aplicación del menú', 'name' => 'nombre'],
        App\Models\Sysapps::class => ['event' => 'admin.app', 'label' => 'aplicación del menú', 'name' => 'nombre'],
        App\Models\sys_areas::class => ['event' => 'admin.area', 'label' => 'área del menú', 'name' => 'nombre'],
        App\Models\Sysareas::class => ['event' => 'admin.area', 'label' => 'área del menú', 'name' => 'nombre'],
        App\users_transfers_status::class => ['event' => 'admin.transfer_status_permission', 'label' => 'permiso de estatus de transferencia', 'name' => 'status'],
        App\Models\tb_parametros::class => ['event' => 'admin.parametro', 'label' => 'parámetro', 'name' => 'codigo'],
        App\Models\ParametroTransaccional::class => ['event' => 'admin.parametro_transaccional', 'label' => 'parámetro transaccional', 'amount' => 'monto_maximo', 'currency' => 'moneda'],
        App\Models\AlertaCumplimientoMontoMaximo::class => ['event' => 'compliance.alerta_monto', 'label' => 'alerta de monto máximo'],
        App\Models\Clientesacceso::class => ['event' => 'ebanking.access', 'label' => 'acceso eBanking', 'name' => 'acceso_login', 'cliente' => 'acceso_cod_cli', 'cuenta' => 'acceso_cta'],
        App\Models\tbl_cb_acceso::class => ['event' => 'ebanking.access', 'label' => 'acceso eBanking', 'name' => 'acceso_login', 'cliente' => 'acceso_cod_cli', 'cuenta' => 'acceso_cta'],
        App\Models\tbl_cb_clientes::class => ['event' => 'ebanking.account', 'label' => 'cuenta visible en eBanking', 'cliente' => 'cta_cpersona_cliente', 'cuenta' => 'cta_ccuenta'],
        App\Models\tbl_coord_bcos::class => ['event' => 'admin.coordenada', 'label' => 'coordenada bancaria', 'name' => 'coord_benef_nomb'],

        // Transferencias, autorizaciones y beneficiarios
        App\Models\tbl_sol_transf::class => [
            'event' => 'transfer', 'label' => 'transferencia', 'name' => 'tran_benef_nomb',
            'cliente' => 'tran_cod_cli', 'cuenta' => 'tran_ccuenta', 'amount' => 'tran_monto', 'currency' => 'tran_moneda',
            'core' => 'tran_refer_core', 'status' => 'tran_status', 'statuses' => 'transferencia', 'approve' => ['T', 'A'],
            'mask' => ['tran_ccuenta', 'tran_benef_cta', 'tran_bco1_cta', 'tran_bco1_iban', 'cli_bncmiga_account'],
        ],
        App\Models\tbl_benef_transf::class => [
            'event' => 'transfer.beneficiary', 'label' => 'beneficiario', 'name' => 'benef_benef_nomb', 'cliente' => 'benef_cod_cli',
            'mask' => ['benef_benef_cta', 'benef_account_number', 'benef_acount_number', 'benef_bco1_cta', 'benef_bco1_iban', 'cli_bncmiga_account'],
        ],
        App\Models\transf_corresponsal::class => [
            'event' => 'transfer.corresponsal', 'label' => 'transferencia de corresponsal', 'cuenta' => 'transfc_cuenta_bco_origen',
            'amount' => 'transfc_monto', 'currency' => 'transfc_moneda', 'core' => 'transfc_core_refer',
            'status' => 'transfc_status', 'statuses' => 'incoming', 'approve' => ['4'],
            'mask' => ['transfc_cuenta_bco_origen', 'transfc_cuenta_bco_benef'],
        ],
        App\Models\incoming::class => [
            'event' => 'incoming', 'label' => 'incoming', 'name' => 'ic_nombre_cli', 'cliente' => 'ic_cod_cli', 'cuenta' => 'ic_cuenta_cli',
            'amount' => 'ic_monto', 'currency' => 'ic_moneda', 'core' => 'ic_core_refer',
            'status' => 'ic_status', 'statuses' => 'incoming', 'approve' => ['4'],
        ],
        App\Models\incoming_files::class => ['event' => 'incoming.document', 'label' => 'soporte de incoming', 'name' => 'file'],
        App\Models\users_files::class => ['event' => 'transfer.document', 'label' => 'soporte de transferencia', 'name' => 'file'],

        // Pagos masivos
        App\Models\pm_archivos::class => [
            'event' => 'pagos_masivos.lote', 'label' => 'lote de pagos masivos', 'name' => 'nombre_archivo', 'cuenta' => 'cuenta_debito',
            'amount' => 'monto_total', 'status' => 'estatus', 'approve' => ['Procesado', 'Procesado con Error'], 'requested_by' => 'usuario_id',
        ],
        App\Models\pm_transferencias::class => [
            'event' => 'pagos_masivos.transferencia', 'label' => 'transferencia de pago masivo', 'name' => 'cliente_credito',
            'cliente' => 'cod_cli_debit', 'cuenta' => 'cuenta_debito', 'amount' => 'monto', 'status' => 'estatus',
            'mask' => ['cuenta_credito', 'cuenta_bancamiga'],
        ],

        // Tarjetas de credito (TDC)
        App\Models\tdc_solicitud::class => [
            'event' => 'tdc.solicitud', 'label' => 'solicitud de TDC', 'name' => 'codigo_compass', 'cliente' => 'codigo_cliente',
            'cuenta' => 'cuenta', 'amount' => 'monto_solicitado', 'status' => 'estatus', 'statuses' => 'tdc',
            'mask' => ['cuenta_banco', 'noIdentificacion'],
        ],
        App\Models\tdc_user_tarjeta::class => [
            'event' => 'tdc.tarjeta', 'label' => 'TDC', 'name' => 'cod_compass', 'cuenta' => 'cuenta_compass_debito', 'amount' => 'limite',
            'core' => 'codigo_core', 'status' => 'estatus',
            'mask' => ['numero_tarjeta', 'cuenta_compass_credito'],
        ],
        App\Models\tdc_user_traspaso::class => [
            'event' => 'tdc.traspaso', 'label' => 'traspaso de TDC', 'name' => 'username', 'cuenta' => 'cuenta_origen_decrypt',
            'amount' => 'monto', 'status' => 'estatus', 'mask' => ['cuenta_destino_decrypt'],
        ],
        App\Models\tdc_comision::class => ['event' => 'tdc.comision', 'label' => 'comisión de TDC', 'name' => 'description', 'amount' => 'monto'],

        // Tarjetas prepagadas (TDP)
        App\Models\SolTdc::class => [
            'event' => 'tdp.tarjeta', 'label' => 'tarjeta prepagada', 'name' => 'nombre_usuario', 'cliente' => 'cod_cli',
            'cuenta' => 'cuenta_debito', 'status' => 'estatus', 'mask' => ['tdc_num', 'doc_usuario'],
        ],
        App\Models\cmu_sol_tdc_request::class => [
            'event' => 'tdp.solicitud', 'label' => 'solicitud de tarjeta prepagada', 'name' => 'nombre_usuario', 'cliente' => 'cod_cli',
            'cuenta' => 'cuenta_debito', 'status' => 'estatus', 'mask' => ['tdc_num', 'doc_usuario'],
        ],
        App\Models\cmu_sol_tdc_recarga::class => [
            'event' => 'tdp.recarga', 'label' => 'recarga de tarjeta prepagada', 'name' => 'nombre_usuario', 'cliente' => 'cod_cli',
            'cuenta' => 'cuenta_debito', 'amount' => 'monto', 'status' => 'estatus', 'mask' => ['tdc_num', 'doc_usuario'],
        ],
        App\Models\cmu_sol_tdc_comisiones::class => ['event' => 'tdp.comision', 'label' => 'comisión de tarjeta prepagada', 'amount' => 'monto'],
        App\Models\cmu_sol_tdc_limites::class => ['event' => 'tdp.limite', 'label' => 'límite de tarjeta prepagada', 'amount' => 'monto'],
        App\Models\cmu_sol_tdc_grupo_usuario::class => ['event' => 'tdp.grupo', 'label' => 'grupo de tarjetas prepagadas'],

        // Prime Trust
        App\Models\prime_trust_contacts::class => [
            'event' => 'prime_trust.contact', 'label' => 'contacto Prime Trust', 'name' => 'name', 'cliente' => 'cpbn_cod_cli',
            'cuenta' => 'account_number', 'status' => 'status', 'mask' => ['tax_number', 'tax_id'],
        ],
        App\Models\prime_trust_cash_trasaction::class => [
            'event' => 'prime_trust.cash', 'label' => 'transacción Prime Trust', 'cuenta' => 'trx_account_number',
            'amount' => 'trx_amount', 'currency' => 'trx_currency', 'core' => 'trx_id', 'status' => 'trx_status',
        ],
        App\Models\prime_trust_external_trasaction::class => [
            'event' => 'prime_trust.external', 'label' => 'transferencia externa Prime Trust', 'name' => 'bank_account_name',
            'cuenta' => 'bank_account_number', 'amount' => 'amount', 'currency' => 'currency', 'core' => 'funds_tranfer_id',
            'status' => 'status', 'mask' => ['iban', 'futher_benef_account', 'intermediary_bank_account'],
        ],
        App\Models\prime_trust_cash_internal_trasaction::class => [
            'event' => 'prime_trust.internal', 'label' => 'transferencia interna Prime Trust', 'amount' => 'amount',
            'currency' => 'currency', 'core' => 'cash_tranfer_id', 'status' => 'status',
        ],
        App\Models\prime_trust_assets_trasactions::class => [
            'event' => 'prime_trust.quote', 'label' => 'cotización Prime Trust', 'amount' => 'trx_quotes_amount',
            'core' => 'trx_quotes_id', 'status' => 'trx_quotes_status',
        ],
        App\Models\prime_trust_asset_internal_trasaction::class => [
            'event' => 'prime_trust.asset_internal', 'label' => 'transferencia interna de activo Prime Trust', 'amount' => 'amount',
            'core' => 'internal_asset_id', 'status' => 'status',
        ],
        App\Models\prime_trust_asset_disbursement_trasaction::class => [
            'event' => 'prime_trust.asset_disbursement', 'label' => 'retiro de activo Prime Trust', 'amount' => 'amount',
            'core' => 'disbursement_id', 'status' => 'status',
        ],
        App\Models\prime_trust_asset_deposit_trasaction::class => [
            'event' => 'prime_trust.asset_deposit', 'label' => 'depósito de activo Prime Trust', 'amount' => 'amount', 'status' => 'status',
        ],
        App\Models\prime_trust_deposit_trasaction::class => [
            'event' => 'prime_trust.deposit', 'label' => 'depósito Prime Trust', 'amount' => 'amount', 'currency' => 'currency',
            'core' => 'funds_tranfer_id', 'status' => 'status',
        ],
        App\Models\prime_trust_trade_trasaction::class => [
            'event' => 'prime_trust.trade', 'label' => 'operación Prime Trust', 'amount' => 'amount', 'core' => 'trade_id', 'status' => 'status',
        ],

        // Tesoreria, bloqueos y transacciones con tarjeta
        App\Models\cmu_posic_usdt::class => [
            'event' => 'usdt.posicion', 'label' => 'posición USDT', 'name' => 'cliente_nombre', 'cliente' => 'cliente_id',
            'amount' => 'monto', 'currency' => 'moneda', 'core' => 'referencia',
        ],
        App\Models\bloqueo_cuenta::class => [
            'event' => 'account.bloqueo', 'label' => 'bloqueo de cuenta', 'name' => 'usuario_nombre', 'cliente' => 'codigo_cliente',
            'cuenta' => 'cuenta', 'status' => 'bloqueo', 'statuses' => ['1' => 'Bloqueada', '0' => 'Desbloqueada'],
        ],
        App\Models\Transactions::class => [
            'event' => 'card.transaction', 'label' => 'transacción con tarjeta', 'name' => 'referencia', 'amount' => 'monto',
            'core' => 'respuesta_numero', 'mask' => ['numero_tarjeta', 'cedula_tarjeta'], 'hide' => ['vence_tarjeta'],
        ],

        // Contabilidad: cierre diario, comprobantes y tasa de cambio
        App\Models\CierreDiarioDia::class => [
            'event' => 'accounting.cierre_diario', 'label' => 'cierre diario', 'name' => 'fecha_cierre', 'status' => 'estatus',
            'requested_by' => 'user_id',
        ],
        App\Models\ComprobanteContable::class => [
            'event' => 'accounting.comprobante', 'label' => 'comprobante contable', 'name' => 'concepto', 'core' => 'numero_core',
            'status' => 'estatus', 'requested_by' => 'user_id_carga', 'approved_by' => 'user_id_autoriza',
        ],
        App\Models\ComprobanteContableLinea::class => [
            'event' => 'accounting.comprobante_linea', 'label' => 'línea de comprobante contable', 'name' => 'codigo_contable',
        ],
        App\Models\TasaCambioDiaria::class => [
            'event' => 'treasury.tasa_cambio', 'label' => 'tasa de cambio', 'name' => 'moneda', 'currency' => 'moneda',
            'core' => 'numero_mensaje', 'status' => 'estado', 'requested_by' => 'usuario_id',
        ],

        // Prime Trust: contactos, wallets y referencias
        App\Models\prime_trust_crypto_tranfer_method::class => [
            'event' => 'prime_trust.wallet', 'label' => 'método de transferencia cripto', 'name' => 'label', 'mask' => ['wallet_address'],
        ],
        App\Models\prime_trust_deposit_references_cash::class => [
            'event' => 'prime_trust.deposit_reference', 'label' => 'referencia de depósito Prime Trust', 'name' => 'reference',
        ],
        App\Models\prime_trust_contact_exception::class => ['event' => 'prime_trust.contact_exception', 'label' => 'excepción de contacto Prime Trust', 'name' => 'exception'],
        App\Models\prime_trust_contact_kyc_exception::class => ['event' => 'prime_trust.contact_kyc_exception', 'label' => 'excepción KYC de contacto Prime Trust', 'name' => 'exception'],
        App\Models\prime_trust_file_contacts::class => ['event' => 'prime_trust.contact_document', 'label' => 'documento de contacto Prime Trust', 'name' => 'file_name'],
        App\Models\M365TransactionAttachment::class => [
            'event' => 'document.m365', 'label' => 'soporte en SharePoint', 'name' => 'file_name', 'cliente' => 'client_code', 'requested_by' => 'user_id',
        ],
        App\Models\sys_parametros::class => ['event' => 'admin.sys_parametro', 'label' => 'parámetro del sistema', 'name' => 'nombre'],

        // Clientes, personas y notificaciones
        App\Models\cmu_clientes_notas::class => ['event' => 'client.nota', 'label' => 'nota de cliente', 'name' => 'titulo', 'cliente' => 'cliente_id'],
        App\Models\tbl_itt_personas::class => [
            'event' => 'client.persona', 'label' => 'persona', 'name' => 'per_sncorto', 'cliente' => 'per_icodigo',
            'mask' => ['per_sid_pais', 'per_sid_otro'],
        ],
        App\Models\buzon_general::class => [
            'event' => 'client.notificacion', 'label' => 'notificación a clientes', 'name' => 'titulo',
            'status' => 'estatus', 'statuses' => 'notificacion_cliente', 'requested_by' => 'user_id',
        ],
        App\Models\buzon_general_archivos::class => ['event' => 'client.notificacion.adjunto', 'label' => 'adjunto de notificación', 'name' => 'nombre_archivo'],
        App\Models\buzon_cliente::class => ['event' => 'client.notificacion.destinatario', 'label' => 'destinatario de notificación', 'bulk' => true],
        App\Models\notificacion::class => [
            'event' => 'admin.notificacion_dashboard', 'label' => 'imagen de notificación del dashboard', 'name' => 'file_name', 'requested_by' => 'user_id',
        ],

        // Inversiones y custodia
        App\Models\tbl_val_operacion::class => [
            'event' => 'investment.operacion', 'label' => 'operación de valores', 'name' => 'opv_svalor', 'amount' => 'opv_mbruto',
            'status' => 'opv_sestado', 'requested_by' => 'opv_suid',
        ],
        App\Models\tbl_val_transaccion::class => [
            'event' => 'investment.transaccion', 'label' => 'transacción de valores', 'name' => 'trv_svalor', 'cliente' => 'trv_ideudor',
            'amount' => 'trv_monto_neto', 'currency' => 'trv_sdivisa', 'status' => 'trv_cestado',
        ],
        App\Models\tbl_val_valores::class => [
            'event' => 'investment.valor', 'label' => 'título valor', 'name' => 'val_scodigo', 'currency' => 'val_sdiv_emision',
            'bulk_routes' => ['val_tipos_valor.getPrecios'],
        ],
        App\Models\tbl_val_atributos::class => ['event' => 'investment.valor_atributo', 'label' => 'atributo de título valor', 'name' => 'clv_satributo'],
        App\Models\tbl_val_eventos::class => ['event' => 'investment.valor_evento', 'label' => 'evento de título valor', 'name' => 'eve_atipo', 'status' => 'eve_aestado'],
        App\Models\tbl_precios_titulos::class => ['event' => 'investment.precio', 'label' => 'precio de título', 'bulk' => true],
        App\Models\tbl_precios_ejec::class => ['event' => 'investment.precio_ejecucion', 'label' => 'ejecución de precios', 'bulk' => true],
        App\Models\Val_tipos_valor::class => ['event' => 'investment.tipo_valor', 'label' => 'instrumento de inversión', 'name' => 'tva_sdesc'],
        App\Models\Valtiposvalor::class => ['event' => 'investment.tipo_valor', 'label' => 'instrumento de inversión', 'name' => 'tva_sdesc'],
        App\Models\adm_carteras::class => [
            'event' => 'investment.cartera', 'label' => 'cartera', 'name' => 'car_snum_contrato', 'cliente' => 'car_cb_cliente',
            'cuenta' => 'car_cb_cuenta', 'currency' => 'car_sdiv_base', 'status' => 'car_cestado',
        ],
        App\Models\tbl_adm_carteras::class => [
            'event' => 'investment.cartera', 'label' => 'cartera', 'name' => 'car_snum_contrato', 'cliente' => 'car_cb_cliente',
            'cuenta' => 'car_cb_cuenta', 'currency' => 'car_sdiv_base', 'status' => 'car_cestado',
        ],
        App\Models\tbl_cus_cuentas::class => [
            'event' => 'investment.custodia', 'label' => 'cuenta de custodia', 'cuenta' => 'cus_snumero', 'status' => 'cus_cestado',
            'mask' => ['cus_icta_banco'],
        ],
        App\Models\Divisas::class => ['event' => 'catalog.divisa', 'label' => 'divisa', 'name' => 'div_snombre'],

        // Fideicomiso
        App\Models\CuentaFideicomisoCliente::class => [
            'event' => 'trust.cuenta', 'label' => 'cuenta fideicomiso', 'name' => 'descripcion', 'cliente' => 'cod_cli',
            'cuenta' => 'cta_ccuenta', 'amount' => 'monto', 'currency' => 'divisa', 'status' => 'estado_cuenta',
        ],
        App\Models\movimientos_fideicomiso::class => [
            'event' => 'trust.movimiento', 'label' => 'movimiento de fideicomiso', 'name' => 'descripcion', 'cliente' => 'usuario_id',
            'cuenta' => 'cuenta_fide', 'amount' => 'monto', 'currency' => 'moneda', 'requested_by' => 'created_by',
        ],

        // Cumplimiento y auditorias
        App\Models\Reporte::class => [
            'event' => 'compliance.screening', 'label' => 'consulta de listas de sanciones', 'name' => 'id_reporte',
            'status' => 'existe', 'statuses' => ['0' => 'En proceso', '1' => 'Resultados recibidos'],
        ],
        App\Models\ReporteUsuarios::class => ['event' => 'compliance.screening.coincidencia', 'label' => 'coincidencia en listas de sanciones', 'bulk' => true],
        App\Models\aud_logs::class => ['event' => 'admin.aud_log', 'label' => 'registro de auditoría manual', 'name' => 'action'],
    ],

    'models_ignore' => ['created_at', 'updated_at', 'remember_token'],

    /*
     * Atributos que en cualquier modelo se guardan con los ultimos 4 caracteres.
     */
    'models_mask' => [
        'numero_tarjeta', 'tarjeta_decrypt', 'cuenta_decrypt', 'tdc_num', 'account_number', 'bank_account_number',
        'trx_account_number', 'cuenta_debito', 'cuenta_compass_debito', 'cuenta_origen_decrypt',
    ],

    /*
     * Rutas cuyos cambios en modelos ya quedan como evento auth.* propio.
     */
    'models_skip_routes' => ['password_update', 'password.update', 'password.forced.update'],

    'writes' => [

        /*
         * POST/PUT/DELETE de la web que solo consultan y no se registran.
         * Admite comodines de Str::is.
         */
        'except' => [
            '*.get*', '*.search*', '*.buscar*', '*.consulta*', '*.calculo*', '*.records*',
            '*.comision_select', 'pagosMasivos.check', 'login', 'logout',
            // La pantalla del cierre la consulta en bucle; los cambios del dia los registra el observer.
            'cierreDiario.estado',
            'categoriasContables.diagnosticarMultimoneda', 'categoriasContables.verificarCodigoContable',
            'Prime_trust.contactos.estado.cuenta.generate', 'Prime_trust.contactos.crear.agreement',
        ],

        /*
         * Rutas que coinciden con "except" pero si escriben (nombre exacto).
         */
        'include' => ['val_tipos_valor.getPrecios'],

        /*
         * Rutas de dinero y aprobaciones: se registran siempre como action.request
         * (aunque hayan escrito otros eventos), con la entidad, el monto y la
         * cuenta del primer registro que modificaron. Admite comodines de Str::is.
         */
        'always' => [
            'transferencias.*', 'Autorizacion.*', 'AutorizacionExterna.*', 'Trasnfer_lista.*',
            'transferManual.*', 'transfers.confirm.*', 'transfCorresponsal.*', 'incoming.*',
            'pagosMasivos.*', 'soltdc.*', 'tdp.*', 'Prime_trust*',
            'cierreDiario.*', 'comprobantesContables.*', 'cambioTasa.*', 'categoriasContables.*',
            'posicionesUsdt.*', 'bloqueos.*', 'Transactions.*', 'saldos.*', 'prestamos.*',
            'ctafideicomiso.*', 'movfideicomiso.*', 'valoresoperaciones.*', 'core.campana_correo.enviar',
        ],

        /*
         * Campos del formulario que se copian a metadata.input en las rutas de
         * "always" (solo valores simples; los de api.mask van enmascarados).
         */
        'inputs' => [
            'id', 'tran_cod', 'lote', 'status', 'estatus', 'monto', 'amount', 'moneda', 'currency',
            'motivo', 'tran_refer', 'tran_refer_core', 'ic_core_refer', 'transfc_core_refer',
            'cuenta', 'cuenta_debito', 'cod_compass', 'cliente', 'fecha', 'modo', 'codigo',
            'tipo', 'estado_cuenta', 'asunto', 'seleccionar_todos',
        ],

        /*
         * Campos de "inputs" que en una ruta guardan una cuenta y van enmascarados.
         */
        'input_mask' => [
            'movfideicomiso.crear' => ['cliente'],
        ],

        /*
         * Valores simples de la respuesta JSON que se copian a metadata.result en
         * las rutas con resumen.
         */
        'outputs' => ['enviados', 'fallidos', 'omitidos'],

        /*
         * Descripcion de las acciones principales. El resto se nombra
         * "<area> / <aplicacion> / <accion>".
         */
        'labels' => [
            'transferencias.status_save'                 => 'Cambio de estatus de transferencia',
            'transferencias.status_save2'                => 'Cambio de estatus de transferencias en lote',
            'transferencias.corresponsal_save'           => 'Asignación de corresponsal a transferencia',
            'transferencias.corresponsal_save2'          => 'Asignación de corresponsal a transferencias en lote',
            'transferencias.update'                      => 'Modificación de transferencia',
            'transferencias.upload'                      => 'Carga de soporte de transferencia',
            'Autorizacion.status_save'                   => 'Autorización de transferencia',
            'Autorizacion.status_save2'                  => 'Autorización de transferencias en lote',
            'Autorizacion.decline_save'                  => 'Rechazo de transferencia en autorización',
            'Autorizacion.decline_save2'                 => 'Rechazo de transferencias en lote en autorización',
            'AutorizacionExterna.status_save'            => 'Autorización externa de transferencia',
            'AutorizacionExterna.status_save2'           => 'Autorización externa de transferencias en lote',
            'AutorizacionExterna.decline_save'           => 'Rechazo de transferencia en autorización externa',
            'AutorizacionExterna.decline_save2'          => 'Rechazo de transferencias en lote en autorización externa',
            'Trasnfer_lista.status_save'                 => 'Cambio de estatus en lista de transferencias',
            'Trasnfer_lista.status_save2'                => 'Cambio de estatus en lote en lista de transferencias',
            'transferManual.saveInternal'                => 'Transferencia manual interna',
            'transferManual.saveExternal'                => 'Transferencia manual externa',
            'transferManual.saveBancamigaExternal'       => 'Transferencia manual Bancamiga externa',
            'transferManual.saveInternalGastoAdmin'      => 'Transferencia manual interna por gasto administrativo',
            'transferManual.saveExternalGastoAdmin'      => 'Transferencia manual externa por gasto administrativo',
            'incoming.create'                            => 'Registro de incoming',
            'incoming.edit'                              => 'Modificación de incoming',
            'incoming.status'                            => 'Cambio de estatus de incoming',
            'incoming.enviar'                            => 'Envío de incoming al core',
            'transfCorresponsal.create'                  => 'Registro de transferencia de corresponsal',
            'transfCorresponsal.edit'                    => 'Modificación de transferencia de corresponsal',
            'transfCorresponsal.status'                  => 'Cambio de estatus de transferencia de corresponsal',
            'transfCorresponsal.enviar'                  => 'Envío de transferencia de corresponsal al core',
            'pagosMasivos.upload'                        => 'Carga de lote de pagos masivos',
            'pagosMasivos.process'                       => 'Procesamiento de lote de pagos masivos',
            'pagosMasivos.rechazar'                      => 'Rechazo de lote de pagos masivos',
            'soltdc.enviar_solicitud'                    => 'Envío de solicitud de TDC',
            'soltdc.activar'                             => 'Activación de TDC',
            'soltdc.bloqueo'                             => 'Bloqueo de TDC',
            'soltdc.cambio_pin'                          => 'Cambio de PIN de TDC',
            'soltdc.cambio_status'                       => 'Cambio de estatus de TDC',
            'soltdc.traslado'                            => 'Traspaso de saldo de TDC',
            'soltdc.comision'                            => 'Cambio de comisión de TDC',
            'tdp.solicitudes.aceptar_solicitud'          => 'Aprobación de solicitud de tarjeta prepagada',
            'tdp.solicitudes.rechazar_solicitud'         => 'Rechazo de solicitud de tarjeta prepagada',
            'tdp.solicitudes.recarga'                    => 'Recarga de tarjeta prepagada',
            'tdp.activar_save'                           => 'Activación de tarjeta prepagada',
            'tdp.cancelar_save'                          => 'Cancelación de tarjeta prepagada',
            'tdp.limites'                                => 'Cambio de límites de tarjetas prepagadas',
            'tdp.limites_especiales_save'                => 'Cambio de límite especial de tarjeta prepagada',
            'tdp.comisiones'                             => 'Cambio de comisiones de tarjetas prepagadas',
            'Prime_trust.ejecutar_transfer'              => 'Ejecución de transferencia Prime Trust',
            'Prime_trust.denegar_transfer'               => 'Rechazo de transferencia Prime Trust',
            'Prime_trust.ejecutar_asset'                 => 'Ejecución de transferencia de activo Prime Trust',
            'Prime_trust.denegar_asset'                  => 'Rechazo de transferencia de activo Prime Trust',
            'Prime_trust.tranfer.internal.store'         => 'Solicitud de transferencia interna Prime Trust',
            'Prime_trust.tranfer.external.wire.store'    => 'Solicitud de transferencia wire Prime Trust',
            'Prime_trust.tranfer.external.ach.store'     => 'Solicitud de transferencia ACH Prime Trust',
            'Prime_trust.asset.internal.store'           => 'Solicitud de transferencia interna de activo Prime Trust',
            'Prime_trust.asset.external.store'           => 'Solicitud de transferencia externa de activo Prime Trust',
            'cierreDiario.ejecutar'                      => 'Ejecución de paso del cierre diario',
            'cierreDiario.liberar'                       => 'Liberación de cierre diario detenido',
            'comprobantesContables.ingresar'             => 'Ingreso de comprobante contable',
            'comprobantesContables.autorizar'            => 'Autorización de comprobante contable',
            'comprobantesContables.negar'                => 'Rechazo de comprobante contable',
            'comprobantesContables.alinearFecha'         => 'Alineación de fecha contable',
            'cambioTasa.store'                           => 'Registro de tasa de cambio',
            'categoriasContables.habilitarMultimoneda'   => 'Habilitación multimoneda de categoría contable',
            'posicionesUsdt.store'                       => 'Registro de posición USDT',
            'posicionesUsdt.edit_save'                   => 'Modificación de posición USDT',
            'bloqueos.store'                             => 'Bloqueo de cuenta',
            'bloqueos.editar_save'                       => 'Modificación de bloqueo de cuenta',
            'Transactions.trx'                           => 'Transacción con tarjeta',
            'saldos.update'                              => 'Modificación de saldo de cliente',
            'prestamos.store'                            => 'Registro de préstamo',
            'prestamos.update'                           => 'Modificación de préstamo',
            'ctafideicomiso.store'                       => 'Creación de cuenta fideicomiso',
            'ctafideicomiso.update'                      => 'Modificación de cuenta fideicomiso',
            'movfideicomiso.crear'                       => 'Registro de movimiento de fideicomiso',
            'valoresoperaciones.store'                   => 'Registro de operación de compra y venta de valores',
            'valoresoperaciones.destroy'                 => 'Eliminación de operación de valores',
            'val_tipos_valor.getPrecios'                 => 'Actualización de precios desde Bloomberg',
            'val_tipos_valor.update_single'              => 'Actualización de precio de un título desde Bloomberg',
            'carteras.store'                             => 'Creación de carteras del cliente',
            'clientes.save.comments'                     => 'Registro de nota de cliente',
            'notificacion_cliente.store'                 => 'Creación de notificación a clientes',
            'notificacion_cliente.udpate'                => 'Modificación de notificación a clientes',
            'notificacion_cliente.enviar'                => 'Envío de notificación a clientes',
            'notificacion_cliente.eliminar'              => 'Eliminación de notificación a clientes',
            'notificacion_cliente.eliminar_adjunto'      => 'Eliminación de adjunto de notificación a clientes',
            'notificacion.store'                         => 'Carga de imagen de notificación del dashboard',
            'notificacion.destroy'                       => 'Eliminación de imagen de notificación del dashboard',
            'core.campana_correo.enviar'                 => 'Envío de campaña por correo',
        ],
    ],

    'commands' => [

        /*
         * Comandos que no se registran. Admite comodines de Str::is.
         */
        'except' => [
            'schedule:*', 'tinker', 'list', 'help', 'package:discover', 'config:*', 'cache:*',
            'route:*', 'view:*', 'migrate*', 'key:generate', 'optimize*', 'vendor:publish',
            'queue:*', 'storage:link', 'clear-compiled', 'serve', 'inspire',
        ],

        /*
         * Comandos que corren cada minuto: solo se registran si fallan o si
         * escribieron algun otro evento de auditoria durante la corrida.
         */
        'quiet' => [
            'bancamiga:transfer',
            'pagosMasivos:masivo',
            'incomingAuto:consulta',
        ],
    ],

];
