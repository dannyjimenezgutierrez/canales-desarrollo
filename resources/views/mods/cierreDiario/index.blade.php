<style>
    .cd-step {
        border-left: 3px solid #3276b1;
        padding-left: 12px;
        margin-bottom: 20px;
    }
    .cd-step-title {
        font-size: 15px;
        font-weight: 600;
        color: #3276b1;
        margin: 0 0 12px 0;
    }
    .cd-step-num {
        display: inline-block;
        width: 22px;
        height: 22px;
        line-height: 22px;
        text-align: center;
        border-radius: 50%;
        background: #3276b1;
        color: #fff;
        font-size: 12px;
        margin-right: 6px;
    }
    .cd-help-text {
        font-size: 12px;
        color: #888;
        margin-top: 6px;
    }
    .cd-step-list { margin: 0; padding: 0; list-style: none; }
    .cd-step-item {
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 8px;
        padding: 10px 12px;
        background: #fafafa;
    }
    .cd-step-item.is-running { border-color: #c79121; background: #fff8e5; }
    .cd-step-item.is-ok { border-color: #739e73; background: #f0f7f0; }
    .cd-step-item.is-error { border-color: #a90329; background: #fde8e8; }
    .cd-step-code { font-weight: 700; font-family: monospace; }
    .cd-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 11px;
        text-transform: uppercase;
        background: #ddd;
        color: #444;
    }
    .cd-badge-pending { background: #e5e5e5; }
    .cd-badge-running { background: #c79121; color: #fff; }
    .cd-badge-ok { background: #739e73; color: #fff; }
    .cd-badge-error { background: #a90329; color: #fff; }
    .cd-stat { font-size: 12px; color: #555; margin-top: 6px; }
    .cd-counts { font-size: 12px; color: #3276b1; margin-top: 4px; font-weight: 600; }
    .cd-count-errors { color: #a90329; font-weight: 700; }
    .cd-subsystems { margin-top: 8px; }
    .cd-subsystems table { margin-bottom: 0; background: #fff; }
    .cd-error-box { display: none; margin-top: 16px; }
</style>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-calendar-check-o fa-fw"></i>
            {!! ucfirst($title) !!}
            @if(isset($description))
                <span> > {!! $description !!}</span>
            @endif
        </h1>
    </div>
</div>

<section id="widget-grid" class="">
    <div class="row">
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-cierre"
                 data-widget-editbutton="false">
                <header>
                    <span class="widget-icon"> <i class="fa fa-calendar-check-o"></i> </span>
                    <h2>Cierre diario</h2>
                </header>
                <div>
                    <div class="jarviswidget-editbox"></div>
                    <div class="widget-body">

                        <div class="cd-step">
                            <h3 class="cd-step-title">
                                <span class="cd-step-num">1</span> Ejecutar cierre
                            </h3>
                            <form id="formCierreDiario" class="smart-form" novalidate="novalidate">
                                {{ csrf_field() }}
                                <fieldset>
                                    <div class="row">
                                        <section class="col col-4">
                                            <label class="label" for="fecha_cierre">Fecha de cierre</label>
                                            <label class="input">
                                                <input type="date" name="fecha_cierre" id="fecha_cierre"
                                                       value="{!! $accountingDate ?: date('Y-m-d') !!}"
                                                       @if($accountingDate) max="{!! $accountingDate !!}" @endif
                                                       required />
                                            </label>
                                            <p class="cd-help-text">
                                                Se ejecutan en orden 05-3100, 01-2004, 01-2000, 12-2000 y 01-2001.
                                                Cada proceso debe pasar de PROCESANDO a TERMINADO antes del siguiente.
                                                Si un paso falla, el proceso se detiene.
                                            </p>
                                            <p class="cd-help-text" id="textoFechaContable">
                                                @if($accountingDateLabel)
                                                    Fecha contable del core: <strong>{!! $accountingDateLabel !!}</strong>.
                                                    No se puede cerrar una fecha posterior.
                                                @else
                                                    No se pudo leer la fecha contable del core. El cierre se validará al ejecutar.
                                                @endif
                                            </p>
                                        </section>
                                        <section class="col col-8">
                                            <label class="label">&nbsp;</label>
                                            <button type="button" class="btn btn-primary" id="btnEjecutarCierre">
                                                <i class="fa fa-play"></i> Ejecutar cierre diario
                                            </button>
                                        </section>
                                    </div>
                                </fieldset>
                            </form>

                            <ul class="cd-step-list" id="listaPasos">
                                @foreach($steps as $step)
                                    <li class="cd-step-item" data-code="{!! $step['code'] !!}"
                                        id="paso-{!! $step['code'] !!}">
                                        <div>
                                            <span class="cd-step-code">{!! $step['code'] !!}</span>
                                            — {!! $step['name'] !!}
                                            <span class="cd-badge cd-badge-pending pull-right" data-badge>Pendiente</span>
                                        </div>
                                        <div class="cd-stat" data-message></div>
                                        <div class="cd-counts" data-counts></div>
                                        <div class="cd-subsystems" data-subsystems></div>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="alert alert-danger cd-error-box" id="panelError">
                                <strong id="errorTitulo">Error</strong>
                                <p id="errorMensaje"></p>
                                <p class="cd-counts" id="resumenErrores"></p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" id="tablaErrores"
                                           style="display:none;">
                                        <thead>
                                        <tr>
                                            <th>Subsistema</th>
                                            <th>Cuenta</th>
                                            <th>Resultado</th>
                                            <th>Error</th>
                                            <th>Código</th>
                                        </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <hr class="simple" />

                        <div class="cd-step">
                            <h3 class="cd-step-title">
                                <span class="cd-step-num">2</span> Días procesados desde canales
                            </h3>
                            <p class="cd-help-text" style="margin-bottom: 12px;">
                                La fecha de cada fila es la <strong>fecha de cierre</strong> seleccionada al ejecutar.
                                Si un día quedó en procesando y el core no inició el paso, use Liberar.
                                El día pasa a error y se puede ejecutar de nuevo.
                            </p>
                            <div class="table-responsive">
                                <table id="tablaDias" class="table table-striped table-bordered table-hover"
                                       width="100%">
                                    <thead>
                                    <tr>
                                        <th>Fecha de cierre</th>
                                        <th>Estatus</th>
                                        <th>Paso</th>
                                        <th>Usuario</th>
                                        <th>Errores</th>
                                        <th>Acciones</th>
                                    </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<div class="modal fade modal-primary" id="modalErroresCierre" tabindex="-1" role="dialog"
     aria-labelledby="modalErroresCierreLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="modalErroresCierreLabel">
                    <i class="fa fa-exclamation-triangle"></i>
                    Errores del cierre
                </h4>
            </div>
            <div class="modal-body" id="cuerpoErroresCierre"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">
                    <i class="fa fa-check"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    pageSetUp();

    var pagefunction = function () {
        var steps = {!! json_encode(array_column($steps, 'code')) !!};
        var running = false;
        var token = $('#formCierreDiario input[name="_token"]').val();
        var pollCount = 0;
        var maxPolls = 120;
        var table = null;
        var accountingDate = {!! json_encode($accountingDate) !!};

        function escapeHtml(text) {
            if (!text) {
                return '';
            }
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function estatusLabel(estatus) {
            if (estatus === 'cerrado') {
                return "<span class='label label-success'>Cerrado</span>";
            }
            if (estatus === 'procesando') {
                return "<span class='label label-warning'>Procesando</span>";
            }
            if (estatus === 'error') {
                return "<span class='label label-danger'>Error</span>";
            }
            return "<span class='label label-default'>" + escapeHtml(estatus || '') + "</span>";
        }

        function countLabel(value) {
            return value === null || value === undefined || value === '' ? '—' : value;
        }

        function formatCounts(counts) {
            if (!counts) {
                return '';
            }
            var errors = countLabel(counts.errors);
            var errorHtml = errors;
            if (counts.errors > 0) {
                errorHtml = '<span class="cd-count-errors">' + errors + '</span>';
            }
            return 'A procesar: ' + countLabel(counts.to_process)
                + ' · Procesadas: ' + countLabel(counts.processed)
                + ' · Correctas: ' + countLabel(counts.ok)
                + ' · Errores: ' + errorHtml;
        }

        function formatCoreDate(value) {
            if (!value) {
                return '—';
            }
            return String(value).replace('T', ' ').replace('.0', '').substring(0, 19);
        }

        function renderSubsystemTable(code, subsystems, errors, clickable) {
            if (!subsystems || !subsystems.length) {
                return '';
            }
            var allowClick = clickable !== false;
            var html = '<div class="table-responsive"><table class="table table-bordered table-condensed">'
                + '<thead><tr>'
                + '<th>Subsistema</th><th>Fecha de inicio</th><th>A procesar</th>'
                + '<th>Procesados</th><th>Fecha de finalización</th><th>Ok</th><th>Error</th>'
                + '</tr></thead><tbody>';
            subsystems.forEach(function (row) {
                var err = row.errors || 0;
                var errCell = countLabel(err);
                if (err > 0 && allowClick) {
                    errCell = '<a href="#" class="cd-count-errors js-ver-sub-errores" data-code="'
                        + escapeHtml(code) + '" data-sub="'
                        + escapeHtml(row.CSUBSISTEMA || '') + '">' + err + '</a>';
                } else if (err > 0) {
                    errCell = '<span class="cd-count-errors">' + err + '</span>';
                }
                html += '<tr>'
                    + '<td>' + escapeHtml(row.CSUBSISTEMA || '') + '</td>'
                    + '<td>' + escapeHtml(formatCoreDate(row.started_at)) + '</td>'
                    + '<td>' + countLabel(row.to_process) + '</td>'
                    + '<td>' + countLabel(row.processed) + '</td>'
                    + '<td>' + escapeHtml(formatCoreDate(row.finished_at)) + '</td>'
                    + '<td>' + countLabel(row.ok) + '</td>'
                    + '<td>' + errCell + '</td>'
                    + '</tr>';
            });
            html += '</tbody></table></div>';
            return html;
        }

        function setStepState(code, state, message, counts, subsystems, errors) {
            var item = $('#paso-' + code);
            var badge = item.find('[data-badge]');
            item.removeClass('is-running is-ok is-error');
            badge.removeClass('cd-badge-pending cd-badge-running cd-badge-ok cd-badge-error');

            if (state === 'running') {
                item.addClass('is-running');
                badge.addClass('cd-badge-running').text('Procesando');
            } else if (state === 'ok') {
                item.addClass('is-ok');
                badge.addClass('cd-badge-ok').text('Terminado');
            } else if (state === 'error') {
                item.addClass('is-error');
                badge.addClass('cd-badge-error').text('Error');
            } else {
                badge.addClass('cd-badge-pending').text('Pendiente');
            }

            item.data('errors', errors || []);
            item.find('[data-message]').text(message || '');
            item.find('[data-counts]').html(formatCounts(counts));
            item.find('[data-subsystems]').html(
                renderSubsystemTable(code, subsystems, errors)
            );
        }

        function resetSteps() {
            steps.forEach(function (code) {
                setStepState(code, 'pending', '', null, [], []);
            });
            $('#panelError').hide();
            $('#tablaErrores').hide().find('tbody').empty();
            $('#resumenErrores').empty();
        }

        function fillErrorTable(errors) {
            var body = $('#tablaErrores tbody').empty();
            if (!errors || !errors.length) {
                $('#tablaErrores').hide();
                return;
            }
            errors.forEach(function (row) {
                body.append(
                    '<tr>' +
                    '<td>' + escapeHtml(row.CSUBSISTEMA || '') + '</td>' +
                    '<td>' + escapeHtml(row.CCUENTA || '') + '</td>' +
                    '<td>' + escapeHtml(row.CRESULTADO || '') + '</td>' +
                    '<td>' + escapeHtml(row.TEXTOERROR || '') + '</td>' +
                    '<td>' + escapeHtml(row.CCODIGOPROCESAR || '') + '</td>' +
                    '</tr>'
                );
            });
            $('#tablaErrores').show();
        }

        function showErrors(result) {
            $('#panelError').show();
            $('#errorTitulo').text(result.code ? ('Error en ' + result.code) : 'Error');
            $('#errorMensaje').text(result.message || 'La transacción devolvió error');
            $('#resumenErrores').html(formatCounts(result.counts));
            fillErrorTable(result.errors || []);
        }

        function errorsForSubsystem(errors, subsystem) {
            var rows = (errors || []).filter(function (row) {
                return String(row.CSUBSISTEMA || '') === String(subsystem || '');
            });
            return rows.length ? rows : (errors || []);
        }

        function buildErroresHtml(day) {
            var html = '<p><strong>Fecha de cierre:</strong> '
                + escapeHtml(day.fecha_cierre_label || day.fecha_cierre || '')
                + '</p>';

            if (!day.errors || !day.errors.length) {
                return html + '<div class="alert alert-info">No hay errores registrados.</div>';
            }

            day.errors.forEach(function (item) {
                html += '<div class="alert alert-danger">'
                    + '<strong>' + escapeHtml(item.code || '') + '</strong> — '
                    + escapeHtml(item.message || 'Error')
                    + '</div>';
                if (item.counts) {
                    html += '<p class="cd-counts">' + formatCounts(item.counts) + '</p>';
                }
                if (item.subsystems && item.subsystems.length) {
                    html += renderSubsystemTable(item.code, item.subsystems, item.errors, false);
                }

                if (item.errors && item.errors.length) {
                    html += '<div class="table-responsive"><table class="table table-bordered table-condensed">'
                        + '<thead><tr><th>Subsistema</th><th>Cuenta</th><th>Resultado</th><th>Error</th><th>Código</th></tr></thead><tbody>';
                    item.errors.forEach(function (row) {
                        html += '<tr>'
                            + '<td>' + escapeHtml(row.CSUBSISTEMA || '') + '</td>'
                            + '<td>' + escapeHtml(row.CCUENTA || '') + '</td>'
                            + '<td>' + escapeHtml(row.CRESULTADO || '') + '</td>'
                            + '<td>' + escapeHtml(row.TEXTOERROR || '') + '</td>'
                            + '<td>' + escapeHtml(row.CCODIGOPROCESAR || '') + '</td>'
                            + '</tr>';
                    });
                    html += '</tbody></table></div>';
                }
            });

            return html;
        }

        function showDayErrors(day) {
            $('#modalErroresCierreLabel').html(
                '<i class="fa fa-exclamation-triangle"></i> Errores del cierre '
                + escapeHtml(day.fecha_cierre_label || day.fecha_cierre || '')
            );
            $('#cuerpoErroresCierre').html(buildErroresHtml(day));
            $('#modalErroresCierre').modal('show');
        }

        table = $('#tablaDias').DataTable({
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50],
            order: [[0, 'desc']],
            autoWidth: true,
            ajax: {
                url: "{!! route('cierreDiario.historial') !!}",
                dataSrc: 'days'
            },
            columns: [
                {
                    data: 'fecha_cierre',
                    title: 'Fecha de cierre',
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return row.fecha_cierre_label || data || '';
                        }
                        return data || '';
                    }
                },
                {
                    data: 'estatus',
                    render: function (data) {
                        return estatusLabel(data);
                    }
                },
                {
                    data: 'paso_actual',
                    defaultContent: ''
                },
                {
                    data: 'user_nombre',
                    defaultContent: ''
                },
                {
                    data: 'has_errors',
                    orderable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (!data) {
                            return '—';
                        }
                        return '<button type="button" class="btn btn-xs btn-danger btn-ver-errores">'
                            + '<i class="fa fa-exclamation-triangle"></i> Ver</button>';
                    }
                },
                {
                    data: 'estatus',
                    orderable: false,
                    className: 'text-center',
                    render: function (data) {
                        if (data !== 'procesando') {
                            return '—';
                        }
                        return '<button type="button" class="btn btn-xs btn-warning btn-liberar-dia">'
                            + '<i class="fa fa-unlock"></i> Liberar</button>';
                    }
                }
            ],
            language: {
                sProcessing: "Procesando...",
                sLengthMenu: "Mostrar _MENU_ registros",
                sZeroRecords: "No se encontraron resultados",
                sEmptyTable: "Ningún dato disponible en esta tabla",
                sInfo: "del _START_ al _END_ de un total de _TOTAL_ registros",
                sInfoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                sInfoFiltered: "(filtrado de un total de _MAX_ registros)",
                sSearch: "Buscar:",
                sLoadingRecords: "Cargando...",
                oPaginate: {
                    sFirst: "Primero",
                    sLast: "Último",
                    sNext: "Siguiente",
                    sPrevious: "Anterior"
                }
            }
        });

        $('#tablaDias tbody').on('click', '.btn-ver-errores', function () {
            var day = table.row($(this).closest('tr')).data();
            if (day) {
                showDayErrors(day);
            }
        });

        $('#tablaDias tbody').on('click', '.btn-liberar-dia', function () {
            var day = table.row($(this).closest('tr')).data();
            if (!day || !day.fecha_cierre) {
                return;
            }

            var label = day.fecha_cierre_label || day.fecha_cierre;
            var question = 'Liberar el cierre del ' + label
                + '? Quedará en error para ejecutarlo de nuevo.';
            if (!confirm(question)) {
                return;
            }

            $.post("{!! route('cierreDiario.liberar') !!}", {
                _token: token,
                fecha: day.fecha_cierre
            }).done(function (result) {
                var released = result && result.ok;
                $.smallBox({
                    title: 'Cierre diario',
                    content: (result && result.message) || 'Día liberado',
                    color: released ? '#739e73' : '#a90329',
                    timeout: 5000,
                    icon: released ? 'fa fa-check' : 'fa fa-warning'
                });
                table.ajax.reload(null, false);
            }).fail(function (xhr) {
                var result = xhr.responseJSON || {};
                $.smallBox({
                    title: 'Cierre diario',
                    content: result.message
                        || 'Error de comunicación con el servidor',
                    color: '#a90329',
                    timeout: 5000,
                    icon: 'fa fa-warning'
                });
            });
        });

        $('#listaPasos').on('click', '.js-ver-sub-errores', function (event) {
            event.preventDefault();
            var code = $(this).data('code');
            var sub = String($(this).data('sub') || '');
            var errors = $('#paso-' + code).data('errors') || [];
            var filtered = errorsForSubsystem(errors, sub);
            if (!filtered.length) {
                $.smallBox({
                    title: 'Cierre diario',
                    content: 'El detalle de cuentas del subsistema '
                        + sub
                        + ' se muestra cuando el proceso termina.',
                    color: '#c79121',
                    timeout: 4000,
                    icon: 'fa fa-info'
                });
                return;
            }
            showErrors({
                code: code,
                message: 'Errores del subsistema ' + sub,
                counts: null,
                errors: filtered
            });
        });

        function handleStepResult(code, fecha, index, result) {
            if (result.blocked) {
                running = false;
                $('#btnEjecutarCierre').prop('disabled', false);
                resetSteps();
                $.smallBox({
                    title: 'Cierre diario',
                    content: result.message || 'No se inicia el cierre',
                    color: '#a90329',
                    timeout: 5000,
                    icon: 'fa fa-warning'
                });
                return;
            }
            if (result.status === 'procesando') {
                pollCount += 1;
                if (pollCount > maxPolls) {
                    setStepState(
                        code,
                        'error',
                        'El proceso sigue en PROCESANDO más de lo esperado',
                        result.counts,
                        result.subsystems,
                        result.errors
                    );
                    running = false;
                    $('#btnEjecutarCierre').prop('disabled', false);
                    table.ajax.reload(null, false);
                    return;
                }
                setStepState(
                    code,
                    'running',
                    result.message || 'Procesando en el core...',
                    result.counts,
                    result.subsystems,
                    result.errors
                );
                setTimeout(function () {
                    pollStep(code, fecha, index);
                }, 3000);
                return;
            }

            if (!result.ok) {
                setStepState(
                    code,
                    'error',
                    result.message || 'Error',
                    result.counts,
                    result.subsystems,
                    result.errors
                );
                showErrors(result);
                running = false;
                $('#btnEjecutarCierre').prop('disabled', false);
                table.ajax.reload(null, false);
                return;
            }

            setStepState(
                code,
                'ok',
                result.message || 'Terminado',
                result.counts,
                result.subsystems,
                result.errors
            );
            runStep(index + 1, fecha);
        }

        function pollStep(code, fecha, index) {
            $.post("{!! route('cierreDiario.estado') !!}", {
                _token: token,
                fecha: fecha,
                codigo: code
            }).done(function (result) {
                handleStepResult(code, fecha, index, result);
            }).fail(function (xhr) {
                var result = xhr.responseJSON || {
                    message: 'Error de comunicación con el servidor',
                    errors: []
                };
                setStepState(
                    code,
                    'error',
                    result.message || 'Error',
                    result.counts,
                    result.subsystems,
                    result.errors
                );
                showErrors(result);
                running = false;
                $('#btnEjecutarCierre').prop('disabled', false);
                table.ajax.reload(null, false);
            });
        }

        function runStep(index, fecha) {
            if (index >= steps.length) {
                running = false;
                $('#btnEjecutarCierre').prop('disabled', false);
                $.smallBox({
                    title: 'Cierre diario',
                    content: 'El cierre de ' + fecha + ' finalizó correctamente',
                    color: '#739e73',
                    timeout: 4000,
                    icon: 'fa fa-check'
                });
                table.ajax.reload(null, false);
                return;
            }

            var code = steps[index];
            pollCount = 0;
            setStepState(code, 'running', 'Enviando transacción al core...');

            $.post("{!! route('cierreDiario.ejecutar') !!}", {
                _token: token,
                fecha: fecha,
                codigo: code
            }).done(function (result) {
                handleStepResult(code, fecha, index, result);
            }).fail(function (xhr) {
                var result = xhr.responseJSON || {
                    message: 'Error de comunicación con el servidor',
                    errors: []
                };
                setStepState(
                    code,
                    'error',
                    result.message || 'Error',
                    result.counts,
                    result.subsystems,
                    result.errors
                );
                showErrors(result);
                running = false;
                $('#btnEjecutarCierre').prop('disabled', false);
                table.ajax.reload(null, false);
            });
        }

        function rejectFutureDate(fecha, coreDate) {
            if (!coreDate || !fecha || fecha <= coreDate) {
                return false;
            }

            var label = coreDate.split('-').reverse().join('/');
            $.smallBox({
                title: 'Cierre diario',
                content: 'La fecha de cierre no puede ser mayor a la fecha contable del core (' + label + ').',
                color: '#a90329',
                timeout: 5000,
                icon: 'fa fa-warning'
            });
            return true;
        }

        $('#btnEjecutarCierre').on('click', function () {
            if (running) {
                return;
            }

            var fecha = $('#fecha_cierre').val();
            if (!fecha) {
                $.smallBox({
                    title: 'Cierre diario',
                    content: 'Indique la fecha de cierre',
                    color: '#a90329',
                    timeout: 3000,
                    icon: 'fa fa-warning'
                });
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true);

            $.get("{!! route('cierreDiario.fechaContable') !!}").done(function (res) {
                if (res && res.fecha) {
                    accountingDate = res.fecha;
                    $('#fecha_cierre').attr('max', res.fecha);
                    $('#textoFechaContable').html(
                        'Fecha contable del core: <strong>' + (res.fecha_label || '') + '</strong>. '
                        + 'No se puede cerrar una fecha posterior.'
                    );
                }

                if (rejectFutureDate(fecha, res && res.fecha ? res.fecha : accountingDate)) {
                    $btn.prop('disabled', false);
                    return;
                }

                running = true;
                pollCount = 0;
                resetSteps();
                runStep(0, fecha);
            }).fail(function () {
                if (rejectFutureDate(fecha, accountingDate)) {
                    $btn.prop('disabled', false);
                    return;
                }

                running = true;
                pollCount = 0;
                resetSteps();
                runStep(0, fecha);
            });
        });
    };

    loadScript("js/plugin/datatables/jquery.dataTables.min.js", function () {
        loadScript("js/plugin/datatables/dataTables.colVis.min.js", function () {
            loadScript("js/plugin/datatables/dataTables.bootstrap.min.js", pagefunction);
        });
    });
</script>
