<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span>  {!! $description !!}</span>
            @endif
        </h1>
    </div>

</div>

<div class="navbar">
    <div class="container-fluif">
        @if($privileges['edit'] == true && in_array($user->email, $usersPre))
            <button class="btn btn-default navbar-btn" onclick="mod.Edit()"
                    data-toggle="tooltip"
                    data-placement="top" title="Editar de Solicitud">
                <i class="fa fa-pencil"></i>Modificar Solicitud
            </button>
        @endif

        @if($privileges['create'] == true && in_array($user->email, $usersPre))
            <button class="btn btn-info navbar-btn" onclick="mod.pre()"
                    data-toggle="tooltip"
                    data-placement="top" title="Pre registro">
                <i class="fa fa-pencil"></i>Pre registro
            </button>

            <button class="btn btn-success navbar-btn" onclick="mod.oper('editar')"
                    data-toggle="tooltip"
                    data-placement="top" title="Pre registro">
                <i class="fa fa-pencil"></i>Editar
            </button>

            <button class="btn btn-danger navbar-btn" onclick="mod.oper('eliminar')"
                    data-toggle="tooltip"
                    data-placement="top" title="Eliminar">
                <i class="fa fa-pencil"></i>Eliminar
            </button>
        @endif
        @if ($privileges['create'] == true && in_array($user->email, $usersSend))
            <button class="btn btn-primary navbar-btn" onclick="mod.oper('enviar')"
                    data-toggle="tooltip"
                    data-placement="top" title="Enviar solicitud">
                <i class="fa fa-pencil"></i>Enviar Solicitud
            </button>
        @endif
        @if ($privileges['create'] == true && in_array($user->email, $usersPre))
            <button class="btn btn-primary navbar-btn" onclick="mod.oper('cambio_status')"
                    data-toggle="tooltip"
                    data-placement="top" title="Modificar Estatus">
                <i class="fa fa-pencil"></i>Cambio de Estatus
            </button>
        @endif
        @if($privileges['plastico'] == true && in_array($user->email, $usersPre))
            <button class="btn btn-default navbar-btn" onclick="mod.oper('activar')"
                    data-toggle="tooltip"
                    data-placement="top" title="Activar">
                <i class="fa fa-pencil"></i>Activar
            </button>
        @endif
        @if(in_array($user->email, $usersPre))
            <button class="btn btn-default navbar-btn" onclick="mod.oper('traslado')"
                    data-toggle="tooltip"
                    data-placement="top" title="Traslado">
                <i class="fa fa-pencil"></i>Traslado de fondos
            </button>
            <button class="btn btn-default navbar-btn" onclick="mod.oper('estado')"
                    data-toggle="tooltip"
                    data-placement="top" title="Estado de cuenta">
                <i class="fa fa-pencil"></i>Estado de cuenta
            </button>

            {{--        <button class="btn btn-default navbar-btn" onclick="mod.oper('movimientos')"--}}
            {{--                data-toggle="tooltip"--}}
            {{--                data-placement="top" title="Editar de Solicitud">--}}
            {{--            <i class="fa fa-pencil"></i>Reporte de Movimiento--}}
            {{--        </button>--}}

            <button class="btn btn-default navbar-btn" onclick="mod.oper('bloqueo')"
                    data-toggle="tooltip"
                    data-placement="top" title="Bloqueo / Desbloqueo">
                <i class="fa fa-pencil"></i>Bloqueo / Desbloqueo
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('gestion')"
                    data-toggle="tooltip"
                    data-placement="top" title="Reposiciones">
                <i class="fa fa-pencil"></i>Reposiciones
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('cambio_pin')"
                    data-toggle="tooltip"
                    data-placement="top" title="Cambio de pin">
                <i class="fa fa-pencil"></i>Cambio de Pin de Tarjeta
            </button>

            @if($privileges['historico'] == true)
                <button class="btn btn-default navbar-btn" onclick="mod.oper('historico')"
                        data-toggle="tooltip"
                        data-placement="top" title="Histotrial de Modificacion">
                    <i class="fa fa-list"></i> Historico
                </button>
            @endif
        @endif

    </div>
</div>

<!-- widget grid -->
<section id="widget-grid" class="">

    <!-- row -->
    <div class="row">

        <!-- NEW WIDGET START -->
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

            <!-- Widget ID (each widget will need unique ID)-->
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-collapsed="false"
                 data-widget-sortable="false">

                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2></h2>

                </header>

                <!-- widget div-->
                <div>

                    <!-- widget edit box -->
                    <div class="jarviswidget-editbox">
                        <!-- This area used as dropdown edit box -->

                    </div>
                    <!-- end widget edit box -->

                    <!-- widget content -->
                    <div class="widget-body no-padding">

                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nombre</th>
                                <th>Cuenta Debitada</th>
                                <th>Cuenta Acreditada</th>
                                <th>Numero de Tarjeta</th>
                                <th>Limite</th>
                                <th>Saldo Disponible</th>
                                <th>Saldo Consumido</th>
                                <th>Saldo Core</th>
                                <th>Estatus</th>
                                <th>Acciones</th>
                            </tr>

                            <tr>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtFecha"
                                           autocomplete="off"
                                           placeholder="Buscar Fecha">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtNombre"
                                           autocomplete="off"
                                           placeholder="Buscar nombre">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCuenta"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCuenta2"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txttarjeta"
                                           autocomplete="off"
                                           placeholder="Buscar tarjeta">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtLimite"
                                           autocomplete="off"
                                           placeholder="Buscar Limite">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtDisponible"
                                           autocomplete="off"
                                           placeholder="Buscar Disponible">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtConsumido"
                                           autocomplete="off"
                                           placeholder="Buscar Consumido">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCore"
                                           autocomplete="off"
                                           placeholder="Buscar Consumido">
                                </th>
                                <th>
                                    <select id="trxEstatus" class="form-control form-control-sm">
                                        <option value="" selected>Todos</option>
                                        <option value="0">Pendiente por Enviar</option>
                                        <option value="1">Pendiente por Recibir</option>
                                        <option value="3">Pendiente por activacion</option>
                                        <option value="4">Bloqueado</option>
                                        <option value="5">Activo</option>
                                        <option value="6">Cancelado</option>
                                        <option value="7">Entregado al cliente</option>
                                    </select>
                                </th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>

                    </div>
                    <!-- end widget content -->

                </div>
                <!-- end widget div -->

            </div>
            <!-- end widget -->

        </article>
        <!-- WIDGET END -->

    </div>

    <!-- end row -->

    <!-- end row -->

</section>
<!-- end widget grid -->

<!-- Mini Modal -->
<div class="modal fade modal-primary" id="remoteModal" tabindex="-1" role="dialog"
     aria-labelledby="remoteModal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

        </div>
    </div>
</div>
<!--  End Modal -->


<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
    var mod = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
    };
    // pagefunction
    var pagefunction = function () {


        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {
            mod.table.ajax.url('{!! route('soltdc.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();
        });


        $("#txtNombre").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(1).search(this.value).draw();
            }
        });
        $("#txtCuenta").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#txtCuenta2").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#txttarjeta").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });
        $("#txtLimite").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });
        $("#txtDisponible").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $("#txtConsumido").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });
        $("#txtCore").on('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(8).search(this.value).draw();
            }
        });

        $("#trxEstatus").on('change', function (e) {
            mod.table.column(9).search(this.value).draw();
        });


        mod.oper = function (action) {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                switch (action) {
                    case 'enviar':
                        if (data[0].estatus == 0) {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('soltdc.enviar_solicitud_view') !!}/" + data[0].cod_compass, this.modal_content);

                        } else {
                            $.smallBox({
                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i>El usuario ya fue enviado a Versatec</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                        break;

                    case 'editar':
                        if (data[0].estatus == 0) {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('soltdc.editar') !!}/" + data[0].cod_compass, this.modal_content);

                        } else {
                            $.smallBox({
                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i>El usuario ya fue enviado a Versatec</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                        break;

                    case'cambio_status':
                        if (data[0].estatus != '0' && data[0].estatus != 5 && data[0].estatus != 6 && data[0].estatus != 7) {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('soltdc.cambio_status') !!}/" + data[0].id, this.modal_content);
                        } else {
                            $.smallBox({
                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i>La tarjeta no se puede cambiar de estatus</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                        break;

                    case'historico':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.historico.view') !!}/" + data[0].id, this.modal_content);
                        break;

                    case 'eliminar':
                        if (data[0].estatus == 0) {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('soltdc.eliminar') !!}/" + data[0].cod_compass, this.modal_content);

                        } else {
                            $.smallBox({
                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i>El usuario ya fue enviado a Versatec</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                        break;


                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Esta accion no permite ninguna seleccion</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }


            }

            if (data.length == 0) {
                switch (action) {
                    case 'activar':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.activar_view') !!}", this.modal_content);
                        break;
                    case 'estado':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.estado_cuenta_view') !!}", this.modal_content);
                        break;
                    case 'movimientos':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.movimientos_cuenta_view') !!}", this.modal_content);
                        break;

                    case 'traslado':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.traslado_view') !!}", this.modal_content);
                        break;
                    case 'bloqueo':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.bloqueo_view') !!}", this.modal_content);
                        break;
                    case 'gestion':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.gestion_view') !!}", this.modal_content);
                        break;
                    case 'cambio_pin':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.cambio_pin_view') !!}", this.modal_content);
                        break;


                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro para esta accion</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }
            }

        }


        mod.pre = function () {
            this.modal.modal("show");
            loadURL("{!! route('soltdc.pre_registro_view') !!}", this.modal_content);
        }

        mod.Pdf = function (id) {
            window.open("{!! route('soltdc.ver_solicitud') !!}/" + id, 'width=500,height=600');
            {{--this.modal.modal("show");--}}
            {{--loadURL("{!! route('soltdc.ver_solicitud') !!}", this.modal_content);--}}
        }


        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Edit = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("soltdc/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("soltdc/" + data[0].id + "/edit", this.modal_content);
                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            }
        };

        /**
         * Funcion para ver en el historial de Modificacion de la solicitud de la tabla dado un ID
         * @param id
         */


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('soltdc.records') !!}',
            order: [0, 'desc'],
            columns: [
                {data: 'created_at', title: 'Fecha de Solicitud', searchable: true, visible: true, type: "date"},
                {data: 'nombre_usuario', title: 'Nombre', searchable: true, visible: true},
                {data: 'cuenta_compass_debito', title: 'Cuenta Debito', searchable: true, visible: true},
                {data: 'cuenta_compass_credito', title: 'Cuenta Credito', searchable: true, visible: true},
                {data: 'tarjeta_decrypt', title: 'Numero de Tarjeta', searchable: true, visible: true},
                {
                    data: 'limite', title: 'Limite', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null || data == '') {
                            return '';
                        } else {
                            return '<span class="">' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</span>';

                        }
                    }
                },
                {
                    data: 'saldo_disponible', title: 'Saldo Disponible', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null || data == '') {
                            return '';
                        } else {
                            return '<span class="">' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</span>';

                        }
                    }
                },
                {
                    data: 'saldo_consumido', title: 'Saldo Consumido', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null || data == '') {
                            return '0.00';
                        } else {
                            return '<span class="">' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</span>';

                        }
                    }
                },
                {
                    data: 'saldo_core', title: 'Saldo Core', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null || data == '') {
                            return '0.00';
                        } else {
                            return '<span class="">' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</span>';

                        }
                    }
                },

                {
                    data: 'estatus', title: 'Estatus', searchable: true, visible: true,
                    render: function (data) {
                        switch (data) {
                            case "0":
                                return "<span class='label bg-color-blue'>Pendiente por Enviar</span>";
                            case "1":
                                return "<span class='label bg-color-yellow'>Pendiente por Recibir</span>";
                            case "2":
                                return "<span class='label bg-color-grayDark'>Tarjeta Recibida</span>";
                            case "3":
                                return "<span class='label label-warning'>Pendiente por activacion</span>";
                            case "4":
                                return "<span class='label label-danger'>Bloqueado</span>";
                            case "5":
                                return "<span class='label label-success'>Activo</span>";
                            case "6":
                                return "<span class='label label-danger'>Cancelado</span>";
                            case "7":
                                return "<span class='label label-danger'>Entregado al cliente</span>";
                        }
                    }
                },
                {
                    data: null, title: 'Acciones', searchable: false, visible: true,
                    render: function (data, type, row) {
                        var btnPrint = "";

                        btnPrint = '<a  href="javascript:mod.Pdf(' + data.id + ');"  class="btn btn-success"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver solicitud del registro seleccionado">\n' +
                            '                <i class="fa fa-file-pdf-o"></i> \n' +
                            '            Ver</a>\n';

                        return '<div class="btn-group">' + btnPrint + '</div>';
                    }
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                    }
                },
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
            ],
            "language": {
                "sProcessing": "Procesando...",
                "sLengthMenu": "Mostrar _MENU_ registros",
                "sZeroRecords": "No se encontraron resultados",
                "sEmptyTable": "Ningún dato disponible en esta tabla",
                "sInfo": "del _START_ al _END_ de un total de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
                "sInfoFiltered": "(filtrado de un total de _MAX_ registros)",
                "sInfoPostFix": "",
                "sSearch": "Buscar:",
                "sUrl": "",
                "sInfoThousands": ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst": "Primero",
                    "sLast": "Último",
                    "sNext": "Siguiente",
                    "sPrevious": "Anterior"
                },
                "oAria": {
                    "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
                }
            },
            "autoWidth": true,
            "columnDefs": [


                {
                    "className": "text-center", "targets": "_all"
                }
            ],
            "initComplete": function (settings, json) {
                $('#datatable_filter input').unbind();
                $('#datatable_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table.search(this.value).draw();
                    }
                });


            }

        });


    };

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);


</script>
