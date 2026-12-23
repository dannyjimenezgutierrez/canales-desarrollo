<style>
    .cc-page { color: #1f2933; }
    .cc-top {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
    }
    .cc-tabs {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 12px;
    }
    .cc-tabs-capas .btn { margin-right: 6px; }
    .cc-tabs .badge {
        margin-left: 4px;
        background: #fff;
        color: #333;
    }
    .cc-tabs .btn-primary .badge {
        background: #fff;
        color: #3276b1;
    }
    .cc-layout { display: none; gap: 16px; align-items: flex-start; }
    .cc-layout.is-visible { display: flex; }
    .cc-layout.is-wizard .cc-list { display: none; }
    .cc-list, .cc-panel {
        background: #fff;
        border: 1px solid #ddd;
    }
    .cc-list {
        width: 340px;
        flex: 0 0 340px;
        display: flex;
        flex-direction: column;
        max-height: calc(100vh - 220px);
        overflow: hidden;
    }
    .cc-filtros {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding: 10px 12px;
        border-bottom: 1px solid #ddd;
        background: #fafafa;
    }
    .cc-filtros-fila { display: flex; gap: 8px; }
    .cc-filtros label {
        flex: 1;
        margin: 0;
        font-size: 11px;
        font-weight: 600;
        color: #52606d;
    }
    .cc-filtros select,
    .cc-filtros input { margin-top: 4px; }
    #cc-lista {
        overflow: auto;
        flex: 1 1 auto;
        min-height: 0;
    }
    .cc-panel { flex: 1; min-height: 420px; padding: 20px; }
    .cc-item {
        display: block;
        width: 100%;
        text-align: left;
        border: 0;
        border-bottom: 1px solid #f0f4f8;
        background: #fff;
        padding: 14px 16px;
    }
    .cc-item.active { background: #f5f5f5; }
    .cc-paginas {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 12px;
        border-top: 1px solid #ddd;
    }
    .cc-item-title { font-weight: 700; margin: 0 0 4px; }
    .cc-item-meta { color: #7b8794; font-size: 12px; }
    .cc-empty { padding: 28px 16px; color: #7b8794; text-align: center; }
    .cc-kicker {
        font-size: 12px;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #7b8794;
        margin-bottom: 6px;
    }
    .cc-steps { display: flex; gap: 8px; margin-bottom: 18px; }
    .cc-step {
        display: inline-block;
        margin-right: 8px;
        padding: 4px 10px;
        border-radius: 4px;
        background: #eee;
        color: #666;
        font-size: 13px;
        font-weight: 600;
    }
    .cc-step.is-active { background: #3276b1; color: #fff; }
    .cc-step.is-done { background: #739e73; color: #fff; }
    .cc-fecha-card {
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 16px;
        background: #fafafa;
        margin-bottom: 16px;
    }
    .cc-fecha-abierta { font-size: 22px; font-weight: 700; margin: 0; }
    .cc-actions { display: flex; gap: 8px; margin-top: 16px; }
    .cc-actions-center { justify-content: center; }
    #cc-app .cc-cotizacion { width: 120px; }
    #cc-app .cc-monto { min-width: 110px; }
    .cc-note { color: #52606d; margin-top: 8px; }
    #cc-aviso { display: none; }
    .cc-lookup { position: relative; min-width: 240px; }
    .cc-opciones {
        display: none;
        position: fixed;
        z-index: 2000;
        width: 460px;
        max-height: 280px;
        overflow: auto;
        background: #fff;
        border: 1px solid #ddd;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
    }
    .cc-opcion {
        display: flex;
        gap: 12px;
        align-items: baseline;
        width: 100%;
        text-align: left;
        border: 0;
        border-bottom: 1px solid #f0f4f8;
        background: #fff;
        padding: 8px 12px;
    }
    .cc-opcion:hover { background: #f4f8fb; }
    .cc-opcion strong {
        min-width: 96px;
        color: #3276b1;
        font-weight: 700;
    }
    .cc-opcion small { color: #52606d; white-space: normal; }
    .cc-codigo-nombre {
        display: block;
        min-height: 16px;
        margin-top: 4px;
        color: #52606d;
        font-size: 11px;
        line-height: 1.3;
    }
    .cc-auxiliar { min-width: 260px; }
    .cc-moneda-linea {
        display: inline-block;
        min-width: 42px;
        font-weight: 700;
        color: #3276b1;
    }
    .cc-total { font-weight: 700; }
    @media (max-width: 991px) {
        .cc-top { display: block; }
        .cc-layout.is-visible { display: block; }
        .cc-list { width: 100%; flex-basis: auto; margin-bottom: 16px; }
    }
</style>

<div id="cc-app">
    <div class="row">
        <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
            <h1 class="page-title txt-color-blueDark">
                <i class="fa fa-money fa-fw"></i>
                {!! ucfirst($title) !!}
                <span> > {!! $description !!}</span>
            </h1>
        </div>
    </div>

    <section id="widget-grid">
        <div class="row">
            <article class="col-xs-12">
                <div class="jarviswidget jarviswidget-color-blueDark" id="wid-comprobantes"
                     data-widget-colorbutton="false"
                     data-widget-editbutton="false"
                     data-widget-togglebutton="false"
                     data-widget-deletebutton="false"
                     data-widget-fullscreenbutton="false"
                     data-widget-custombutton="false"
                     data-widget-sortable="false">
                    <header>
                        <span class="widget-icon"><i class="fa fa-money"></i></span>
                        <h2>Comprobantes contables</h2>
                    </header>
                    <div>
                        <div class="widget-body">
                            <div class="cc-tabs">
                                <div class="cc-tabs-capas">
                                    <button type="button" class="btn btn-default cc-tab" data-estatus="ingresado">
                                        Ingresados <span class="badge" id="cc-count-ingresado">0</span>
                                    </button>
                                    <button type="button" class="btn btn-default cc-tab" data-estatus="autorizado">
                                        Autorizados <span class="badge" id="cc-count-autorizado">0</span>
                                    </button>
                                    <button type="button" class="btn btn-default cc-tab" data-estatus="negado">
                                        Negados <span class="badge" id="cc-count-negado">0</span>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-default cc-tab" id="cc-nuevo">
                                    <i class="fa fa-plus"></i> Nuevo comprobante
                                </button>
                            </div>

                            <div class="cc-layout" id="cc-layout">
                                <div class="cc-list">
                                    <div class="cc-filtros">
                                        <label class="cc-buscar">
                                            Buscar
                                            <input type="search" id="cc-buscar" class="form-control input-sm"
                                                   maxlength="200" placeholder="Descripción o número">
                                        </label>
                                        <div class="cc-filtros-fila">
                                            <label>
                                                Orden
                                                <select id="cc-orden" class="form-control input-sm">
                                                    <option value="desc">Más recientes</option>
                                                    <option value="asc">Más antiguos</option>
                                                </select>
                                            </label>
                                            <label>
                                                Registros
                                                <select id="cc-por-pagina" class="form-control input-sm">
                                                    <option value="5">5</option>
                                                    <option value="10">10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="100">100</option>
                                                    <option value="250">250</option>
                                                    <option value="500">500</option>
                                                </select>
                                            </label>
                                        </div>
                                    </div>
                                    <div id="cc-lista"></div>
                                </div>
                                <div class="cc-panel" id="cc-panel"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>
</div>

<script>
(function () {
    var estatus = 'ingresado';
    var pagina = 1;
    var orden = 'desc';
    var porPagina = 5;
    var busqueda = '';
    var buscarTimer = null;
    var fechaAbierta = '';
    var rutas = {
        lista: "{!! route('comprobantesContables.lista') !!}",
        fecha: "{!! route('comprobantesContables.fecha') !!}",
        alinear: "{!! route('comprobantesContables.alinearFecha') !!}",
        codigos: "{!! route('comprobantesContables.codigosContables') !!}",
        auxiliares: "{!! route('comprobantesContables.cuentasAuxiliares') !!}",
        ingresar: "{!! route('comprobantesContables.ingresar') !!}",
        ver: "{!! url('comprobantesContables') !!}",
        autorizar: "{!! url('comprobantesContables') !!}"
    };

    function token() {
        return $('meta[name="csrf-token"]').attr('content');
    }

    function escapeHtml(valor) {
        return $('<div>').text(valor == null ? '' : valor).html();
    }

    function numero(valor) {
        var texto = String(valor == null ? '' : valor).replace(/,/g, '').trim();
        if (texto === '' || texto === '.') {
            return 0;
        }
        var cantidad = parseFloat(texto);
        return isNaN(cantidad) ? 0 : cantidad;
    }

    function dinero(valor) {
        return numero(valor).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function milesAlEscribir(texto) {
        var limpio = String(texto == null ? '' : texto).replace(/[^\d.]/g, '');
        var partes = limpio.split('.');
        var entero = partes[0].replace(/^0+(?=\d)/, '');
        entero = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        if (partes.length === 1) {
            return entero;
        }

        return entero + '.' + partes.slice(1).join('').slice(0, 2);
    }

    function aplicarMiles($campo) {
        var entrada = $campo[0];
        var inicio = entrada.selectionStart || 0;
        var anterior = $campo.val();
        var marcas = anterior.slice(0, inicio).replace(/[^\d.]/g, '').length;
        var formateado = milesAlEscribir(anterior);
        if (formateado === anterior) {
            return;
        }

        $campo.val(formateado);
        var posicion = 0;
        var vistas = 0;
        while (posicion < formateado.length && vistas < marcas) {
            if (/[\d.]/.test(formateado.charAt(posicion))) {
                vistas += 1;
            }
            posicion += 1;
        }
        entrada.setSelectionRange(posicion, posicion);
    }

    function aviso(tipo, texto) {
        var clase = tipo === 'ok' ? 'alert alert-success' : 'alert alert-danger';
        $('#cc-aviso').attr('class', clase).show().text(texto);
    }

    function mostrarBandeja() {
        $('#cc-layout').addClass('is-visible').removeClass('is-wizard');
    }

    function mostrarAsistente() {
        $('#cc-layout').addClass('is-visible is-wizard');
    }

    function cargarLista(idSeleccionado) {
        $.get(rutas.lista, {
            estatus: estatus,
            pagina: pagina,
            orden: orden,
            por_pagina: porPagina,
            busqueda: busqueda
        }).done(function (res) {
            pagina = res.pagina || 1;
            pintarTotales(res.totales || {});
            pintarLista(res.comprobantes || [], idSeleccionado, res.paginas || 1);
        }).fail(function () {
            $('#cc-lista').html('<div class="cc-empty">No se pudo cargar la bandeja.</div>');
        });
    }

    function pintarTotales(totales) {
        $('#cc-count-ingresado').text(totales.ingresado || 0);
        $('#cc-count-autorizado').text(totales.autorizado || 0);
        $('#cc-count-negado').text(totales.negado || 0);
    }

    function cargarTotales() {
        $.get(rutas.lista, { estatus: 'ingresado', pagina: 1 }).done(function (res) {
            pintarTotales(res.totales || {});
        });
    }

    function pintarLista(comprobantes, idSeleccionado, paginas) {
        if (!comprobantes.length) {
            var vacio = busqueda
                ? 'No hay comprobantes que coincidan con la búsqueda.'
                : 'No hay comprobantes en esta capa.';
            $('#cc-lista').html('<div class="cc-empty">' + vacio + '</div>');
            if (!idSeleccionado) {
                panelVacio();
            }
            return;
        }

        var html = '';
        comprobantes.forEach(function (item) {
            var activo = String(item.id) === String(idSeleccionado) ? ' active' : '';
            html += '<button type="button" class="cc-item' + activo + '" data-id="' + item.id + '">'
                + '<p class="cc-item-title">' + escapeHtml(item.concepto) + '</p>'
                + '<div class="cc-item-meta">' + escapeHtml(item.fecha_label)
                + ' · ' + escapeHtml(item.numero_core || ('Local ' + item.id))
                + '<br>' + escapeHtml(item.usuario_carga) + '</div>'
                + '</button>';
        });
        html += piePagina(paginas);
        $('#cc-lista').html(html);
    }

    function piePagina(paginas) {
        if (!paginas || paginas <= 1) {
            return '';
        }
        var anterior = pagina <= 1 ? ' disabled' : '';
        var siguiente = pagina >= paginas ? ' disabled' : '';

        return '<div class="cc-paginas">'
            + '<button type="button" class="btn btn-default btn-sm cc-pagina" data-direccion="-1"' + anterior + '>Anterior</button>'
            + '<span>' + pagina + ' / ' + paginas + '</span>'
            + '<button type="button" class="btn btn-default btn-sm cc-pagina" data-direccion="1"' + siguiente + '>Siguiente</button>'
            + '</div>';
    }

    function panelVacio() {
        $('#cc-panel').html(
            '<div class="cc-empty">'
            + '<p><i class="fa fa-file-text-o fa-2x"></i></p>'
            + '<p>Seleccione un comprobante ingresado o cree uno nuevo.</p>'
            + '</div>'
        );
    }

    function abrirDetalle(id) {
        $('.cc-item').removeClass('active');
        $('.cc-item[data-id="' + id + '"]').addClass('active');
        $.get(rutas.ver + '/' + id).done(function (res) {
            if (!res.ok) {
                panelVacio();
                return;
            }
            pintarDetalle(res.comprobante);
        });
    }

    function pintarDetalle(item) {
        var chip = '<span class="label label-warning">Ingresado</span>';
        var extra = '<p class="cc-note">Cargado por ' + escapeHtml(item.usuario_carga)
            + '. En espera de autorización.</p>';
        var boton = '<div class="cc-actions">'
            + '<button type="button" class="btn btn-primary" id="cc-autorizar" data-id="'
            + item.id + '"><i class="fa fa-check"></i> Autorizar</button>'
            + '<button type="button" class="btn btn-default" id="cc-negar" data-id="'
            + item.id + '"><i class="fa fa-times"></i> Negar</button></div>';
        if (item.estatus === 'autorizado') {
            chip = '<span class="label label-success">Autorizado</span>';
            extra = '<p class="cc-note">Autorizado por ' + escapeHtml(item.usuario_autoriza || '')
                + ' el ' + escapeHtml(item.autorizado || '') + '</p>';
            boton = '';
        }
        if (item.estatus === 'negado') {
            chip = '<span class="label label-danger">Negado</span>';
            extra = '<p class="cc-note">Negado por ' + escapeHtml(item.usuario_autoriza || '')
                + ' el ' + escapeHtml(item.autorizado || '') + '</p>';
            boton = '';
        }

        $('#cc-panel').html(
            '<div id="cc-aviso" class="alert" style="display:none;"></div>'
            + '<div class="cc-kicker">Comprobante ' + escapeHtml(item.numero_core || item.id) + '</div>'
            + '<h2 style="margin-top:0;">' + escapeHtml(item.concepto) + '</h2>'
            + chip
            + '<p class="cc-note">Fecha contable ' + escapeHtml(item.fecha_label) + '</p>'
            + extra
            + tablaLineas(item.lineas, item.totales_monto, true)
            + boton
        );
    }

    function tablaLineas(lineas, totales, soloLectura) {
        var filas = '';
        (lineas || []).forEach(function (linea) {
            if (soloLectura) {
                filas += '<tr><td>' + escapeHtml(linea.codigo_contable || '') + '</td>'
                    + '<td>' + escapeHtml(linea.cuenta) + '</td>'
                    + '<td>' + escapeHtml(linea.moneda || '') + '</td>'
                    + '<td>' + escapeHtml(linea.cotizacion || '') + '</td>'
                    + '<td>' + escapeHtml(linea.descripcion || '') + '</td>'
                    + '<td class="text-right">' + dinero(linea.debito) + '</td>'
                    + '<td class="text-right">' + dinero(linea.credito) + '</td>'
                    + '<td class="text-right">' + dinero(linea.valor_ml) + '</td></tr>';
                return;
            }
            filas += filaEditable();
        });

        var pie = soloLectura && totales
            ? '<tfoot><tr><td colspan="5" class="cc-total">Total ML</td>'
                + '<td class="text-right cc-total">' + dinero(totales.debito) + '</td>'
                + '<td class="text-right cc-total">' + dinero(totales.credito) + '</td>'
                + '<td></td></tr></tfoot>'
            : '';

        return '<div class="table-responsive"><table class="table table-bordered table-striped">'
            + '<thead><tr><th>Código contable</th><th>Auxiliar</th><th>Moneda</th>'
            + '<th>Cotización</th>'
            + (soloLectura ? '<th>Descripción</th>' : '')
            + '<th class="text-right">Débito</th><th class="text-right">Crédito</th>'
            + '<th class="text-right">Valor ML</th>'
            + (soloLectura ? '' : '<th></th>')
            + '</tr></thead><tbody>' + filas + '</tbody>' + pie + '</table></div>';
    }

    function filaEditable() {
        return '<tr>'
            + '<td class="cc-lookup"><input class="form-control cc-codigo" placeholder="Código o nombre" autocomplete="off">'
            + '<span class="cc-codigo-nombre"></span>'
            + '<div class="cc-opciones"></div></td>'
            + '<td><select class="form-control cc-auxiliar" disabled><option value="">Auxiliar</option></select></td>'
            + '<td><span class="cc-moneda-linea"></span></td>'
            + '<td><input class="form-control cc-cotizacion text-right" type="text" inputmode="decimal" disabled></td>'
            + '<td><input class="form-control cc-monto cc-debito text-right" type="text" inputmode="decimal" value="0.00"></td>'
            + '<td><input class="form-control cc-monto cc-credito text-right" type="text" inputmode="decimal" value="0.00"></td>'
            + '<td class="text-right"><span class="cc-valor-ml"></span></td>'
            + '<td><button type="button" class="btn btn-default btn-xs cc-quitar"><i class="fa fa-times"></i></button></td>'
            + '</tr>';
    }

    function abrirAsistente() {
        $('#cc-panel').html(
            '<div id="cc-aviso" class="alert" style="display:none;"></div>'
            + '<div class="cc-steps">'
            + '<span class="cc-step is-active" id="cc-paso-1">1. Fecha</span>'
            + '<span class="cc-step" id="cc-paso-2">2. Comprobante</span>'
            + '</div>'
            + '<div id="cc-wizard-fecha">'
            + '<div class="cc-kicker">Fecha abierta en el core</div>'
            + '<p class="cc-fecha-abierta" id="cc-fecha-abierta">Consultando...</p>'
            + '<div class="cc-fecha-card">'
            + '<label>Fecha del comprobante</label>'
            + '<input type="date" class="form-control" id="cc-fecha">'
            + '<p class="cc-note" id="cc-fecha-nota"></p>'
            + '<div class="cc-actions cc-actions-center">'
            + '<button type="button" class="btn btn-primary" id="cc-abrir" data-modo="ABRIR">Abrir</button>'
            + '<button type="button" class="btn btn-default" id="cc-cerrar" data-modo="CERRAR">Cerrar</button>'
            + '</div>'
            + '<div class="cc-actions cc-actions-center">'
            + '<button type="button" class="btn btn-primary" id="cc-continuar" disabled>Continuar</button>'
            + '</div></div></div>'
            + '<div id="cc-wizard-lineas" style="display:none;">'
            + '<p class="cc-note" id="cc-contexto">Sucursal 1000 · Oficina 1</p>'
            + '<div class="form-group"><label>Descripción</label>'
            + '<input class="form-control" id="cc-concepto" maxlength="200">'
            + '<p class="cc-note">Se copia en la descripción de cada línea. '
            + 'En EUR, débito y crédito son el valor en euros. '
            + 'La cotización se propone con la tasa oficial de la fecha '
            + 'y se puede corregir; el valor en dólares usa esa cotización.</p></div>'
            + '<div id="cc-grilla"></div>'
            + '<button type="button" class="btn btn-default btn-sm" id="cc-agregar"><i class="fa fa-plus"></i> Agregar línea</button>'
            + '<p class="cc-note" id="cc-cuadre">Débitos y créditos deben ser iguales.</p>'
            + '<div class="cc-actions">'
            + '<button type="button" class="btn btn-default" id="cc-volver">Volver</button>'
            + '<button type="button" class="btn btn-primary" id="cc-ingresar">Ingresar</button>'
            + '</div></div>'
        );
        $('#cc-grilla').html(tablaLineas([{}, {}], null, false));
        consultarFechaAbierta();
    }

    function consultarFechaAbierta() {
        $.get(rutas.fecha).done(function (res) {
            if (!res.ok) {
                $('#cc-fecha-abierta').text('Sin fecha');
                aviso('error', res.message || 'No se pudo consultar la fecha');
                return;
            }
            $('#cc-fecha-abierta').text(res.fecha_label || 'Sin fecha abierta');
            fechaAbierta = res.fecha || '';
            if (res.fecha) {
                $('#cc-fecha').val(res.fecha);
            }
            actualizarContinuar();
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            aviso('error', res.message || 'No se pudo consultar la fecha');
        });
    }

    function actualizarContinuar() {
        var fecha = $('#cc-fecha').val();
        $('#cc-continuar').prop('disabled', !fecha || fecha !== fechaAbierta);
    }

    $('#cc-app').on('change', '#cc-fecha', actualizarContinuar);

    function lineasFormulario() {
        var lineas = [];
        $('#cc-grilla tbody tr').each(function () {
            lineas.push({
                codigo_contable: $(this).find('.cc-codigo').val(),
                cuenta: $(this).find('.cc-auxiliar').val(),
                moneda: $(this).find('.cc-moneda-linea').text(),
                cotizacion: $(this).find('.cc-cotizacion').val() || '',
                debito: numero($(this).find('.cc-debito').val()),
                credito: numero($(this).find('.cc-credito').val())
            });
        });
        return lineas;
    }

    function ubicarOpciones($input, $lista) {
        if (!$lista.parent().is('body')) {
            $lista.appendTo('body');
        }
        $lista.data('input', $input);
        var caja = $input[0].getBoundingClientRect();
        $lista.css({
            top: (caja.bottom + 4) + 'px',
            left: caja.left + 'px'
        });
    }

    function reposicionarOpciones(evento) {
        if (evento && $(evento.target).closest('.cc-opciones').length) {
            return;
        }
        $('.cc-opciones:visible').each(function () {
            var $lista = $(this);
            var $input = $lista.data('input');
            if (!$input || !$input.length || !$input.is(':visible')) {
                $lista.hide();
                return;
            }
            ubicarOpciones($input, $lista);
        });
    }

    if (window.ccReposicionarCuentas) {
        document.removeEventListener('scroll', window.ccReposicionarCuentas, true);
        window.removeEventListener('resize', window.ccReposicionarCuentas);
    }
    window.ccReposicionarCuentas = reposicionarOpciones;
    document.addEventListener('scroll', window.ccReposicionarCuentas, true);
    window.addEventListener('resize', window.ccReposicionarCuentas);

    function pintarOpciones($input, $lista, cuentas) {
        if (!cuentas.length) {
            $lista.html('<div class="cc-opcion">Sin cuentas</div>');
            ubicarOpciones($input, $lista);
            $lista.show();
            return;
        }
        var html = '';
        cuentas.forEach(function (cuenta) {
            html += '<button type="button" class="cc-opcion" data-codigo="'
                + escapeHtml(cuenta.codigo) + '"><strong>'
                + escapeHtml(cuenta.codigo) + '</strong><small>'
                + escapeHtml(cuenta.nombre) + '</small></button>';
        });
        $lista.html(html);
        ubicarOpciones($input, $lista);
        $lista.show();
    }

    function cargarAuxiliares($fila, codigo) {
        var $select = $fila.find('.cc-auxiliar');
        $select.prop('disabled', true).html('<option value="">Cargando...</option>');
        mostrarMoneda($fila, '');
        $.get(rutas.auxiliares, { codigo: codigo, fecha: $('#cc-fecha').val() }).done(function (res) {
            var cuentas = res.cuentas || [];
            if (!res.ok || !cuentas.length) {
                $select.html('<option value="">Sin auxiliares</option>').prop('disabled', true);
                mostrarMoneda($fila, '');
                mostrarCotizacion($fila, '');
                return;
            }
            var html = '<option value="">Seleccione</option>';
            cuentas.forEach(function (cuenta) {
                html += '<option value="' + escapeHtml(cuenta.codigo) + '"'
                    + ' data-moneda="' + escapeHtml(cuenta.moneda || '') + '"'
                    + ' data-cotizacion="' + escapeHtml(cuenta.cotizacion || '') + '">'
                    + escapeHtml(cuenta.codigo + ' — ' + cuenta.nombre) + '</option>';
            });
            $select.html(html).prop('disabled', false);
            if (cuentas.length === 1) {
                $select.val(cuentas[0].codigo);
            }
            var datos = datosDeCodigo(cuentas, $select);
            mostrarMoneda($fila, datos.moneda);
            mostrarCotizacion($fila, datos.cotizacion);
        }).fail(function () {
            $select.html('<option value="">Sin auxiliares</option>').prop('disabled', true);
            mostrarMoneda($fila, '');
            mostrarCotizacion($fila, '');
        });
    }

    function datosDeCodigo(cuentas, $select) {
        var $opcion = $select.find('option:selected');
        var moneda = $opcion.attr('data-moneda') || '';
        var cotizacion = $opcion.attr('data-cotizacion') || '';
        if (moneda) {
            return { moneda: moneda, cotizacion: cotizacion };
        }
        var vistas = {};
        cuentas.forEach(function (cuenta) {
            if (cuenta.moneda) {
                vistas[cuenta.moneda] = cuenta.cotizacion || '';
            }
        });
        var claves = Object.keys(vistas);
        if (claves.length !== 1) {
            return { moneda: '', cotizacion: '' };
        }
        return { moneda: claves[0], cotizacion: vistas[claves[0]] };
    }

    function textoContexto() {
        var partes = ($('#cc-fecha').val() || '').split('-');
        var fecha = partes.length === 3
            ? partes[2] + '/' + partes[1] + '/' + partes[0]
            : '';
        return 'Sucursal 1000 · Oficina 1 · Fecha ' + fecha;
    }

    function mostrarCotizacion($fila, cotizacion) {
        var moneda = $fila.find('.cc-moneda-linea').text();
        var $campo = $fila.find('.cc-cotizacion');
        var editable = moneda !== '' && moneda !== 'USD';
        $campo.val(editable ? (cotizacion || '') : '').prop('disabled', !editable);
        actualizarValorMl($fila);
    }

    function actualizarValorMl($fila) {
        var debito = numero($fila.find('.cc-debito').val());
        var credito = numero($fila.find('.cc-credito').val());
        var monto = debito > 0 ? debito : credito;
        var tasa = numero($fila.find('.cc-cotizacion').val());
        if (!monto) {
            $fila.find('.cc-valor-ml').text('');
            return;
        }
        var oficial = tasa ? Math.round(monto * tasa * 100) / 100 : monto;
        $fila.find('.cc-valor-ml').text(dinero(oficial));
    }

    function mostrarMoneda($fila, moneda) {
        $fila.find('.cc-moneda-linea').text(moneda || '');
    }

    function aplicarMoneda($select) {
        var $opcion = $select.find('option:selected');
        var $fila = $select.closest('tr');
        mostrarMoneda($fila, $opcion.attr('data-moneda') || '');
        mostrarCotizacion($fila, $opcion.attr('data-cotizacion') || '');
    }

    function listaDe($input) {
        var $lista = $input.data('lista');
        if ($lista && $lista.length) {
            return $lista;
        }
        $lista = $input.siblings('.cc-opciones');
        $input.data('lista', $lista);
        return $lista;
    }

    var buscaCodigo = null;
    $('#cc-app').on('input focus', '.cc-codigo', function () {
        var $input = $(this);
        var $lista = listaDe($input);
        var texto = $input.val();
        clearTimeout(buscaCodigo);
        buscaCodigo = setTimeout(function () {
            $.get(rutas.codigos, { q: texto }).done(function (res) {
                if ($input.val() !== texto) {
                    return;
                }
                if (!res.ok) {
                    $lista.html('<div class="cc-opcion">No se pudieron cargar las cuentas</div>');
                    ubicarOpciones($input, $lista);
                    $lista.show();
                    return;
                }
                pintarOpciones($input, $lista, res.cuentas || []);
            }).fail(function () {
                if ($input.val() !== texto) {
                    return;
                }
                $lista.html('<div class="cc-opcion">No se pudieron cargar las cuentas</div>');
                ubicarOpciones($input, $lista);
                $lista.show();
            });
        }, 250);
    });

    $(document).off('click.ccCodigo').on('click.ccCodigo', '.cc-opciones .cc-opcion', function () {
        var codigo = $(this).attr('data-codigo');
        var $lista = $(this).closest('.cc-opciones');
        var $input = $lista.data('input');
        if (!codigo || !$input) {
            return;
        }
        var $fila = $input.closest('tr');
        $fila.find('.cc-codigo').val(codigo);
        $fila.find('.cc-codigo-nombre').text($(this).find('small').text());
        $lista.hide().empty();
        cargarAuxiliares($fila, codigo);
    });

    $('#cc-app').on('change', '.cc-auxiliar', function () {
        aplicarMoneda($(this));
    });

    function activarTab(filtro) {
        $('.cc-tab').removeClass('btn-primary').addClass('btn-default');
        var $boton = filtro === 'nuevo'
            ? $('#cc-nuevo')
            : $('.cc-tab[data-estatus="' + filtro + '"]');
        $boton.removeClass('btn-default').addClass('btn-primary');
    }

    $('#cc-app').on('input', '.cc-debito, .cc-credito', function () {
        aplicarMiles($(this));
        actualizarValorMl($(this).closest('tr'));
    });

    $('#cc-app').on('input', '.cc-cotizacion', function () {
        actualizarValorMl($(this).closest('tr'));
    });

    $('#cc-app').on('blur', '.cc-debito, .cc-credito', function () {
        $(this).val(dinero($(this).val()));
        actualizarValorMl($(this).closest('tr'));
    });

    $('#cc-app').on('focus', '.cc-debito, .cc-credito', function () {
        if (!numero($(this).val())) {
            $(this).val('');
        }
    });

    $('#cc-app').on('click', '.cc-tab', function () {
        var filtro = $(this).data('estatus');
        if (!filtro) {
            return;
        }
        estatus = filtro;
        pagina = 1;
        busqueda = '';
        clearTimeout(buscarTimer);
        $('#cc-buscar').val('');
        activarTab(filtro);
        mostrarBandeja();
        panelVacio();
        cargarLista(null);
    });

    $('#cc-app').on('click', '.cc-pagina', function () {
        if ($(this).prop('disabled')) {
            return;
        }
        pagina += parseInt($(this).data('direccion'), 10);
        cargarLista(null);
    });

    $('#cc-app').on('change', '#cc-orden', function () {
        orden = $(this).val() === 'asc' ? 'asc' : 'desc';
        pagina = 1;
        cargarLista(null);
    });

    $('#cc-app').on('change', '#cc-por-pagina', function () {
        porPagina = parseInt($(this).val(), 10) || 5;
        pagina = 1;
        cargarLista(null);
    });

    $('#cc-app').on('input', '#cc-buscar', function () {
        var texto = $.trim($(this).val());
        clearTimeout(buscarTimer);
        buscarTimer = setTimeout(function () {
            if (texto === busqueda) {
                return;
            }
            busqueda = texto;
            pagina = 1;
            cargarLista(null);
        }, 300);
    });

    $('#cc-app').on('click', '#cc-nuevo', function () {
        mostrarAsistente();
        activarTab('nuevo');
        abrirAsistente();
    });

    $('#cc-app').on('click', '.cc-item', function () {
        abrirDetalle($(this).data('id'));
    });

    $('#cc-app').on('click', '#cc-abrir, #cc-cerrar', function () {
        var fecha = $('#cc-fecha').val();
        var modo = $(this).data('modo');
        var $boton = $(this);
        if (!fecha) {
            aviso('error', 'Indique la fecha del comprobante');
            return;
        }
        $('#cc-abrir, #cc-cerrar').prop('disabled', true);
        $.post(rutas.alinear, { _token: token(), fecha: fecha, modo: modo }).done(function (res) {
            if (!res.ok) {
                aviso('error', res.message || 'No se pudo cambiar la fecha');
                return;
            }
            aviso('ok', res.message);
            $('#cc-fecha-abierta').text(res.fecha_label || 'Sin fecha abierta');
            fechaAbierta = res.fecha_abierta || '';
            actualizarContinuar();
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            aviso('error', res.message || 'No se pudo cambiar la fecha');
        }).always(function () {
            $boton.prop('disabled', false);
            $('#cc-abrir, #cc-cerrar').prop('disabled', false);
        });
    });

    $('#cc-app').on('click', '#cc-continuar', function () {
        $('#cc-contexto').text(textoContexto());
        $('#cc-wizard-fecha').hide();
        $('#cc-wizard-lineas').show();
        $('#cc-paso-1').removeClass('is-active').addClass('is-done');
        $('#cc-paso-2').addClass('is-active');
        $('#cc-aviso').hide().text('');
    });

    $('#cc-app').on('click', '#cc-volver', function () {
        $('#cc-wizard-lineas').hide();
        $('#cc-wizard-fecha').show();
        $('#cc-paso-2').removeClass('is-active');
        $('#cc-paso-1').addClass('is-active');
    });

    $('#cc-app').on('click', '#cc-agregar', function () {
        $('#cc-grilla tbody').append(filaEditable());
    });

    $('#cc-app').on('click', '.cc-quitar', function () {
        if ($('#cc-grilla tbody tr').length <= 2) {
            aviso('error', 'El comprobante necesita al menos dos líneas');
            return;
        }
        $(this).closest('tr').remove();
    });

    $('#cc-app').on('click', '#cc-ingresar', function () {
        var $boton = $(this);
        $boton.prop('disabled', true);
        $.post(rutas.ingresar, {
            _token: token(),
            fecha: $('#cc-fecha').val(),
            concepto: $('#cc-concepto').val(),
            lineas: lineasFormulario()
        }).done(function (res) {
            if (!res.ok) {
                aviso('error', res.message || 'No se pudo ingresar');
                $boton.prop('disabled', false);
                return;
            }
            estatus = 'ingresado';
            pagina = 1;
            activarTab('ingresado');
            mostrarBandeja();
            cargarLista(res.comprobante.id);
            abrirDetalle(res.comprobante.id);
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            aviso('error', res.message || 'No se pudo ingresar');
            $boton.prop('disabled', false);
        });
    });

    $('#cc-app').on('click', '#cc-autorizar', function () {
        var id = $(this).data('id');
        var $boton = $(this);
        $boton.prop('disabled', true);
        $.post(rutas.autorizar + '/' + id + '/autorizar', { _token: token() })
            .done(function (res) {
                if (!res.ok) {
                    aviso('error', res.message || 'No se pudo autorizar');
                    $boton.prop('disabled', false);
                    return;
                }
                estatus = 'autorizado';
                pagina = 1;
                activarTab('autorizado');
                mostrarBandeja();
                cargarLista(id);
                abrirDetalle(id);
            }).fail(function (xhr) {
                var res = xhr.responseJSON || {};
                aviso('error', res.message || 'No se pudo autorizar');
                $boton.prop('disabled', false);
            });
    });

    $('#cc-app').on('click', '#cc-negar', function () {
        var id = $(this).data('id');
        var $boton = $(this);
        $boton.prop('disabled', true);
        $.post(rutas.autorizar + '/' + id + '/negar', { _token: token() })
            .done(function (res) {
                if (!res.ok) {
                    aviso('error', res.message || 'No se pudo negar');
                    $boton.prop('disabled', false);
                    return;
                }
                estatus = 'negado';
                pagina = 1;
                activarTab('negado');
                mostrarBandeja();
                cargarLista(id);
                abrirDetalle(id);
            }).fail(function (xhr) {
                var res = xhr.responseJSON || {};
                aviso('error', res.message || 'No se pudo negar');
                $boton.prop('disabled', false);
            });
    });

    cargarTotales();
})();
</script>
