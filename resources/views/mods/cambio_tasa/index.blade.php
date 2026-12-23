<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-money fa-fw"></i>
            {!! ucfirst($title) !!}
            @if(isset($description))
                <span>{!! $description !!}</span>
            @endif
        </h1>
    </div>
</div>

<div id="tasa-feedback" class="alert" style="display:none;"></div>

<section id="widget-grid">
    <div class="row">
        <article class="col-xs-12">
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-tasa-vigente"
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-sortable="false">
                <header>
                    <span class="widget-icon"><i class="fa fa-exchange"></i></span>
                    <h2>Tasas oficiales vigentes</h2>
                </header>
                <div>
                    <div class="widget-body">
                        <p>Edite la cotización a aplicar y registre el cambio.</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="tasas-vigentes">
                                <thead>
                                <tr>
                                    <th>Inicio vigencia</th>
                                    <th>Moneda</th>
                                    <th class="text-right">Cot. aplicar</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div class="form-group" style="margin-top:12px;">
                            <label for="imagen-investing">Imagen de Investing</label>
                            <input type="file" class="form-control" id="imagen-investing"
                                   accept="image/png,image/jpeg" name="imagen">
                        </div>
                        <button type="button" class="btn btn-primary" id="btn-registrar-tasa">
                            <i class="fa fa-save"></i> Registrar tasa diaria
                        </button>
                        <button type="button" class="btn btn-default" id="btn-recargar-tasas">
                            <i class="fa fa-refresh"></i> Recargar vigentes
                        </button>
                    </div>
                </div>
            </div>
        </article>
    </div>

    <div class="row">
        <article class="col-xs-12">
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-tasa-historial"
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-sortable="false">
                <header>
                    <span class="widget-icon"><i class="fa fa-table"></i></span>
                    <h2>Tasas registradas</h2>
                </header>
                <div>
                    <div class="widget-body no-padding">
                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<script>
    pageSetUp();

    var mod = {};

    function showRateFeedback(type, message) {
        var alert = $('#tasa-feedback');
        alert.removeClass('alert-success alert-danger alert-warning');
        alert.addClass(type === 'success' ? 'alert-success' : 'alert-danger');
        alert.text(message);
        alert.show();

        $.smallBox({
            title: type === 'success' ? 'Éxito' : 'Error',
            content: '<i class="fa fa-clock-o"></i> <i>' + $('<div>').text(message).html() + '</i>',
            color: type === 'success' ? '#37c441' : '#C46A69',
            iconSmall: type === 'success' ? 'fa fa-check fa-2x fadeInRight animated' : 'fa fa-times fa-2x fadeInRight animated',
            timeout: 8000
        });
    }

    function readErrorMessage(xhr) {
        var body = xhr.responseJSON;
        if (body && body.message) {
            return body.message;
        }
        if (body && body.error) {
            return body.error;
        }
        if (xhr.responseText) {
            return xhr.responseText;
        }
        return 'No se pudo completar el registro de la tasa';
    }

    function renderOfficialRates(rates) {
        var body = $('#tasas-vigentes tbody');
        body.empty();
        if (!rates.length) {
            body.append('<tr><td colspan="3">No hay tasas oficiales vigentes para la compañía 2.</td></tr>');
            return;
        }
        $.each(rates, function (_, rate) {
            var row = $('<tr></tr>');
            var currencyLabel = rate.moneda;
            if (rate.descripcion_moneda) {
                currencyLabel += '  ' + rate.descripcion_moneda;
            }
            row.append($('<td></td>').text(rate.inicio_vigencia || ''));
            row.append($('<td></td>').text(currencyLabel));
            var input = $('<input type="text" class="form-control text-right tasa-nueva" autocomplete="off">');
            input.attr('data-moneda', rate.moneda);
            input.attr('data-compania', rate.cpersona_compania);
            input.attr('data-secuencia', rate.smoneda_tipo_cambio);
            input.val(rate.cotizacion_aplicar);
            input.css('max-width', '140px');
            input.css('margin-left', 'auto');
            row.append($('<td></td>').append(input));
            body.append(row);
        });
    }

    function loadOfficialRates() {
        $.ajax({
            url: '{!! route('cambioTasa.vigentes') !!}',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                renderOfficialRates(response.tasas || []);
            },
            error: function (xhr) {
                $('#tasas-vigentes tbody').html('<tr><td colspan="3"></td></tr>');
                $('#tasas-vigentes tbody td').text(readErrorMessage(xhr));
                showRateFeedback('error', readErrorMessage(xhr));
            }
        });
    }

    function collectRates() {
        var rates = [];
        $('.tasa-nueva').each(function () {
            rates.push({
                moneda: $(this).data('moneda'),
                cpersona_compania: $(this).data('compania'),
                smoneda_tipo_cambio: $(this).data('secuencia'),
                cotizacion_aplicar: $.trim($(this).val())
            });
        });
        return rates;
    }

    function buildRegistrationForm() {
        var formData = new FormData();
        $.each(collectRates(), function (index, rate) {
            formData.append('tasas[' + index + '][moneda]', rate.moneda);
            formData.append('tasas[' + index + '][cpersona_compania]', rate.cpersona_compania);
            formData.append('tasas[' + index + '][smoneda_tipo_cambio]', rate.smoneda_tipo_cambio);
            formData.append('tasas[' + index + '][cotizacion_aplicar]', rate.cotizacion_aplicar);
        });
        formData.append('imagen', $('#imagen-investing')[0].files[0]);
        return formData;
    }

    function registerDailyRate() {
        if (!$('#imagen-investing')[0].files.length) {
            showRateFeedback('error', 'Adjunte la imagen de Investing');
            return;
        }
        var button = $('#btn-registrar-tasa');
        button.prop('disabled', true);
        $.ajax({
            url: '{!! route('cambioTasa.store') !!}',
            type: 'POST',
            dataType: 'json',
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: buildRegistrationForm(),
            success: function (response) {
                showRateFeedback('success', response.message);
                $('#imagen-investing').val('');
                loadOfficialRates();
                mod.table.ajax.reload();
            },
            error: function (xhr) {
                showRateFeedback('error', readErrorMessage(xhr));
                mod.table.ajax.reload();
            },
            complete: function () {
                button.prop('disabled', false);
            }
        });
    }

    var pagefunction = function () {
        $('#btn-registrar-tasa').on('click', registerDailyRate);
        $('#btn-recargar-tasas').on('click', loadOfficialRates);
        loadOfficialRates();

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            responsive: true,
            ajax: {
                url: '{!! route('cambioTasa.records') !!}',
                error: function (xhr) {
                    showRateFeedback('error', readErrorMessage(xhr));
                }
            },
            order: [[0, 'desc']],
            columns: [
                {data: 'id', name: 'id', title: 'ID', visible: false},
                {data: 'fecha_registro', name: 'fecha_registro', title: 'Fecha'},
                {data: 'moneda', name: 'moneda', title: 'Moneda'},
                {data: 'cotizacion_aplicar', name: 'cotizacion_aplicar', title: 'Cotización aplicada'},
                {data: 'estado', name: 'estado', title: 'Estado'},
                {data: 'mensaje_core', name: 'mensaje_core', title: 'Mensaje del core'},
                {data: 'usuario_nombre', name: 'usuario_nombre', title: 'Usuario', orderable: false, searchable: false},
            ],
            buttons: [
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'}
            ],
            sDom: "<'dt-toolbar'<'col-md-4 text-left'f><'col-md-4 text-center'l><'col-md-4 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            language: {
                sProcessing: "Procesando...",
                sLengthMenu: "Mostrar _MENU_ registros",
                sZeroRecords: "No se encontraron resultados",
                sEmptyTable: "Ningún dato disponible en esta tabla",
                sInfo: "del _START_ al _END_ de un total de _TOTAL_ registros",
                sInfoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                sSearch: "Buscar:",
                oPaginate: {
                    sFirst: "Primero",
                    sLast: "Último",
                    sNext: "Siguiente",
                    sPrevious: "Anterior"
                }
            }
        });
    };

    pagefunction();
</script>
