<style>
    #campana-correo {
        color: #334155;
    }

    #campana-correo .campana-page-header {
        align-items: center;
        display: flex;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    #campana-correo .campana-page-title {
        color: #1f2937;
        font-size: 24px;
        font-weight: 600;
        margin: 0 0 4px;
    }

    #campana-correo .campana-page-subtitle {
        color: #64748b;
        font-size: 13px;
        margin: 0;
    }

    #campana-correo .campana-card {
        background: #fff;
        border: 1px solid #d8dee6;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
        margin-bottom: 20px;
        overflow: hidden;
    }

    #campana-correo .campana-card-header {
        align-items: center;
        background: #1f5b83;
        color: #fff;
        display: flex;
        justify-content: space-between;
        min-height: 46px;
        padding: 11px 16px;
    }

    #campana-correo .campana-card-title {
        font-size: 15px;
        font-weight: 600;
        margin: 0;
    }

    #campana-correo .campana-card-title i {
        margin-right: 7px;
    }

    #campana-correo .campana-card-body {
        padding: 20px;
    }

    #campana-correo .campana-field-label {
        color: #374151;
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 7px;
    }

    #campana-correo .form-control {
        border-radius: 3px;
        height: 38px;
    }

    #campana-correo input[type="file"].form-control {
        height: auto;
        padding: 7px 10px;
    }

    #campana-correo .campana-help {
        color: #6b7280;
        display: block;
        font-size: 12px;
        margin-top: 6px;
    }

    #campana-correo .campana-preview {
        background: #f8fafc;
        border: 1px dashed #aeb8c4;
        border-radius: 4px;
        margin-top: 18px;
        max-height: 520px;
        overflow: auto;
        padding: 16px;
        text-align: center;
    }

    #campana-correo .campana-preview img {
        box-shadow: 0 2px 8px rgba(15, 23, 42, .12);
        display: block;
        height: auto;
        margin: 0 auto;
        max-width: 100%;
    }

    #campana-correo .campana-cliente-check,
    #campana-correo #campana-check-pagina {
        cursor: pointer;
        height: 16px;
        margin: 0;
        width: 16px;
    }

    #campana-correo .campana-clientes-widget {
        margin-bottom: 20px;
    }

    #campana-correo .campana-clientes-widget .widget-body-toolbar {
        min-height: 42px;
        padding: 11px 13px;
    }

    #campana-correo #campana-seleccionados {
        font-size: 12px;
    }

    #campana-correo .campana-actions {
        align-items: center;
        background: #f8fafc;
        border-top: 1px solid #d8dee6;
        display: flex;
        justify-content: flex-end;
        padding: 14px 16px;
    }

    @media (max-width: 767px) {
        #campana-correo .campana-page-header {
            align-items: flex-start;
            flex-direction: column;
        }

    }
</style>

<div id="campana-correo">
    <div class="campana-page-header">
        <div>
            <h1 class="campana-page-title">
                <i class="fa fa-envelope-o"></i> Campaña por correo
            </h1>
            <p class="campana-page-subtitle">Seleccione la imagen y destilde únicamente los usuarios que no deben recibirla.</p>
        </div>
    </div>

    <form id="campana-form" enctype="multipart/form-data">
        @csrf

        <div class="campana-card">
            <div class="campana-card-header">
                <h2 class="campana-card-title"><i class="fa fa-picture-o"></i> Contenido de la campaña</h2>
            </div>
            <div class="campana-card-body">
                <div class="row">
                    <div class="col-xs-12 col-md-6">
                        <div class="form-group">
                            <label class="campana-field-label" for="asunto">
                                Asunto <span class="txt-color-red">*</span>
                            </label>
                            <input type="text" class="form-control" name="asunto" id="asunto" maxlength="150"
                                   placeholder="Asunto del correo" required>
                        </div>
                    </div>
                    <div class="col-xs-12 col-md-6">
                        <div class="form-group">
                            <label class="campana-field-label" for="imagen">
                                Imagen <span class="txt-color-red">*</span>
                            </label>
                            <input type="file" class="form-control" name="imagen" id="imagen"
                                   accept=".png,.jpg,.jpeg,image/png,image/jpeg" required>
                            <span class="campana-help">
                                JPG o PNG · Máximo 10 MB · Sin límite de dimensiones · Se enviará sin recomprimir.
                            </span>
                        </div>
                    </div>
                </div>

                <div id="campana-preview-container" style="display:none;">
                    <label class="campana-field-label">Vista previa de la imagen</label>
                    <div class="campana-preview">
                        <img id="campana-preview" alt="Vista previa de la campaña">
                    </div>
                </div>
            </div>
        </div>

        <div class="jarviswidget jarviswidget-color-blueDark campana-clientes-widget" id="campana-clientes-widget"
             data-widget-colorbutton="false"
             data-widget-editbutton="false"
             data-widget-togglebutton="false"
             data-widget-deletebutton="false"
             data-widget-fullscreenbutton="false"
             data-widget-custombutton="false"
             data-widget-collapsed="false"
             data-widget-sortable="false">
            <header>
                <span class="widget-icon"><i class="fa fa-table"></i></span>
                <h2>Acceso de clientes activos</h2>
            </header>
            <div>
                <div class="widget-body no-padding">
                    <div class="widget-body-toolbar">
                        <span class="label label-info" id="campana-seleccionados">Cargando usuarios...</span>
                    </div>
                    <div class="table-responsive">
                        <table id="campana-clientes" class="table table-condensed table-bordered" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="campana-actions">
            <button type="button" class="btn btn-primary btn-lg" id="campana-enviar">
                <i class="fa fa-send"></i> Enviar campaña
            </button>
        </div>
    </form>
</div>

<script>
    pageSetUp();

    (function () {
        var mod = window.mod || {};
        window.mod = mod;

        var seleccionarTodos = true;
        var excluidos = {};
        var incluidos = {};
        var totalSeleccionables = 0;
        var previewUrl = null;
        var $botonEnviar = $('#campana-enviar');

        function actualizarConteo() {
            var cantidad = seleccionarTodos
                ? Math.max(0, totalSeleccionables - Object.keys(excluidos).length)
                : Object.keys(incluidos).length;
            $('#campana-seleccionados').text(cantidad + (cantidad === 1 ? ' seleccionado' : ' seleccionados'));
        }

        function sincronizarChecks() {
            $('.campana-cliente-check').each(function () {
                var id = String(this.value);
                this.checked = seleccionarTodos
                    ? excluidos[id] !== true
                    : incluidos[id] === true;
            });

            var cantidad = seleccionarTodos
                ? Math.max(0, totalSeleccionables - Object.keys(excluidos).length)
                : Object.keys(incluidos).length;
            $('#campana-check-pagina')
                .prop('checked', totalSeleccionables > 0 && cantidad === totalSeleccionables)
                .prop('indeterminate', cantidad > 0 && cantidad < totalSeleccionables);
        }

        function mostrarMensaje(titulo, mensaje, color, icono) {
            $.smallBox({
                title: titulo,
                content: "<i class='fa fa-clock-o'></i> <i>" + mensaje + "</i>",
                color: color,
                iconSmall: icono + " fa-2x fadeInRight animated",
                timeout: 6000
            });
        }

        mod.campanaTable = $('#campana-clientes').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            pageLength: 25,
            lengthChange: false,
            ajax: {
                url: '{!! route('clientesacceso.records') !!}?activos=1',
                dataSrc: function (respuesta) {
                    totalSeleccionables = Number(respuesta.seleccionables || 0);
                    actualizarConteo();
                    return respuesta.data;
                }
            },
            order: [[1, 'asc']],
            columns: [
                {
                    data: 'acceso_cod',
                    title: '<input type="checkbox" id="campana-check-pagina" title="Tildar o destildar todos los usuarios">',
                    searchable: false,
                    orderable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (!row.acceso_email || !$.trim(row.acceso_email)) {
                            return '<input type="checkbox" disabled title="Usuario sin correo disponible">';
                        }
                        var id = String(data);
                        var checked = seleccionarTodos
                            ? (excluidos[id] === true ? '' : ' checked')
                            : (incluidos[id] === true ? ' checked' : '');
                        return '<input type="checkbox" class="campana-cliente-check" value="' + data + '"' + checked + '>';
                    }
                },
                {data: 'acceso_cod_cli', title: 'Codigo banco', searchable: true},
                {data: 'acceso_nombres', title: 'Nombre', searchable: true},
                {data: 'acceso_login', title: 'Login', searchable: true},
                {
                    data: 'acceso_email',
                    title: 'Email',
                    searchable: true,
                    render: function (data) {
                        return data && $.trim(data)
                            ? data
                            : '<span class="label label-default">Sin correo</span>';
                    }
                },
                {
                    data: 'acceso_tipo_usuario',
                    title: 'Tipo de Usuario',
                    searchable: true,
                    render: function (data) {
                        switch (data) {
                            case null:
                                return "<span class='label bg-color-yellow'> Nulo</span>";
                            case '1':
                            case 1:
                                return "<span class='label label-info'>Master</span>";
                            case '2':
                            case 2:
                                return "<span class='label label-success'> Autorizador</span>";
                            case '3':
                            case 3:
                                return "<span class='label label-primary'> Administrador</span>";
                            case '4':
                            case 4:
                                return "<span class='label bg-color-yellow'> Consultor</span>";
                        }
                        return '<span class="label label-danger"> ' + data + '</span>';
                    }
                }
            ],
            sDom: "<'dt-toolbar'<'col-xs-12'f>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            language: {
                sProcessing: 'Procesando...',
                sLengthMenu: 'Mostrar _MENU_ registros',
                sZeroRecords: 'No se encontraron resultados',
                sEmptyTable: 'Ningún dato disponible en esta tabla',
                sInfo: 'del _START_ al _END_ de un total de _TOTAL_ registros',
                sInfoEmpty: 'Mostrando registros del 0 al 0 de un total de 0 registros',
                sInfoFiltered: '(filtrado de un total de _MAX_ registros)',
                sInfoPostFix: '',
                sSearch: 'Buscar:',
                sUrl: '',
                sInfoThousands: ',',
                sLoadingRecords: 'Cargando...',
                oPaginate: {
                    sFirst: 'Primero',
                    sLast: 'Último',
                    sNext: 'Siguiente',
                    sPrevious: 'Anterior'
                },
                oAria: {
                    sSortAscending: ': Activar para ordenar la columna de manera ascendente',
                    sSortDescending: ': Activar para ordenar la columna de manera descendente'
                }
            },
            autoWidth: true,
            initComplete: function () {
                $('#campana-clientes_filter input').unbind();
                $('#campana-clientes_filter input').bind('keyup', function (e) {
                    if (e.keyCode === 13) {
                        mod.campanaTable.search(this.value).draw();
                    }
                });
            },
            drawCallback: function () {
                sincronizarChecks();
            }
        });

        $('#campana-clientes').on('change', '.campana-cliente-check', function () {
            var id = String(this.value);
            if (seleccionarTodos) {
                if (this.checked) {
                    delete excluidos[id];
                } else {
                    excluidos[id] = true;
                }
            } else {
                if (this.checked) {
                    incluidos[id] = true;
                } else {
                    delete incluidos[id];
                }
            }
            sincronizarChecks();
            actualizarConteo();
        });

        $('#campana-clientes').on('change', '#campana-check-pagina', function () {
            seleccionarTodos = this.checked;
            excluidos = {};
            incluidos = {};
            sincronizarChecks();
            actualizarConteo();
        });

        $('#imagen').on('change', function () {
            var archivo = this.files && this.files[0] ? this.files[0] : null;

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            if (!archivo) {
                $('#campana-preview-container').hide();
                $('#campana-preview').removeAttr('src');
                return;
            }

            previewUrl = URL.createObjectURL(archivo);
            $('#campana-preview').attr('src', previewUrl);
            $('#campana-preview-container').show();
        });

        function procesarEnvio() {
            var asunto = $.trim($('#asunto').val());
            var imagen = $('#imagen')[0].files[0];
            var idsSeleccionados = seleccionarTodos ? Object.keys(excluidos) : Object.keys(incluidos);
            var cantidad = seleccionarTodos
                ? Math.max(0, totalSeleccionables - idsSeleccionados.length)
                : idsSeleccionados.length;

            if (!asunto) {
                mostrarMensaje('Validación', 'Debe ingresar el asunto del correo.', '#C46A69', 'fa fa-times');
                return;
            }
            if (!imagen) {
                mostrarMensaje('Validación', 'Debe seleccionar una imagen.', '#C46A69', 'fa fa-times');
                return;
            }
            if (cantidad === 0) {
                mostrarMensaje('Validación', 'Debe tildar al menos un usuario.', '#C46A69', 'fa fa-times');
                return;
            }

            $.SmartMessageBox({
                title: 'Enviar campaña',
                content: 'Se enviará la imagen por correo a ' + cantidad + ' usuario(s) seleccionado(s). ¿Desea continuar?',
                buttons: '[No][Si]'
            }, function (respuesta) {
                if (respuesta !== 'Si') {
                    return;
                }

                var formData = new FormData($('#campana-form')[0]);
                formData.append('seleccionar_todos', seleccionarTodos ? '1' : '0');
                formData.append('seleccion_json', JSON.stringify(idsSeleccionados));

                $botonEnviar.prop('disabled', true).html('<i class="fa fa-refresh fa-spin"></i> Enviando...');

                $.ajax({
                    url: '{!! route('core.campana_correo.enviar') !!}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (respuesta) {
                        mostrarMensaje('Éxito', respuesta.msg, '#37c441', 'fa fa-check');
                        $('#campana-form')[0].reset();
                        $('#campana-preview-container').hide();
                        seleccionarTodos = true;
                        excluidos = {};
                        incluidos = {};
                        sincronizarChecks();
                        actualizarConteo();
                    },
                    error: function (xhr) {
                        var respuesta = xhr.responseJSON || {};
                        var mensaje = respuesta.msg || 'No fue posible enviar la campaña.';

                        if (respuesta.errors) {
                            var errores = [];
                            $.each(respuesta.errors, function (campo, mensajes) {
                                errores = errores.concat(mensajes);
                            });
                            mensaje = errores.join(' ');
                        }

                        mostrarMensaje('Error', mensaje, '#C46A69', 'fa fa-times');
                    },
                    complete: function () {
                        $botonEnviar.prop('disabled', false).html('<i class="fa fa-send"></i> Enviar campaña');
                    }
                });
            });
        }

        $botonEnviar.on('click', procesarEnvio);
    })();
</script>
