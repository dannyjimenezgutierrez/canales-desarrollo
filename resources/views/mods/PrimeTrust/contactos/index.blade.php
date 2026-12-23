<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!}
        </h1>
    </div>
</div>

<div class="navbar">
    <div class="container-fluid">
        @if($privileges['new_user'] == true)
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('crear_natural');"
                    data-toggle="tooltip"
                    data-placement="top" title="Crear Persona Natural">
                <i class="fa fa-user"></i> Crear Persona Natural
            </button>
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('crear_empresa');"
                    data-toggle="tooltip"
                    data-placement="top" title="Crear Empresa">
                <i class="fa fa-user"></i> Crear Empresa
            </button>
            <button class="btn btn-success navbar-btn" formtarget="_blank" onclick="mod.oper('editar_contacto');"
                    data-toggle="tooltip"
                    data-placement="top" title="Editar Contacto">
                <i class="fa fa-edit"></i> Editar Cliente
            </button>
            {{--            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('crear_relacionado');"--}}
            {{--                    data-toggle="tooltip"--}}
            {{--                    data-placement="top" title="Editar Contacto">--}}
            {{--                <i class="fa fa-edit"></i> Crear Contacto Relacionado--}}
            {{--            </button>--}}

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('ver_contactos');"
                    data-toggle="tooltip"
                    data-placement="top" title="Contactos Relacionados">
                <i class="fa fa-edit"></i> Ver Contactos Relacionados
            </button>

            <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.oper('enviar_pt');"
                    data-toggle="tooltip"
                    data-placement="top" title="Contactos Relacionados">
                <i class="fa fa-edit"></i> Enviar Solicitud a Prime Trust
            </button>
        @endif

            @if($privileges['delete_user'] == true)
                <button class="btn btn-danger navbar-btn" formtarget="_blank" onclick="mod.oper('delete_user');"
                        data-toggle="tooltip"
                        data-placement="top" title="Contactos Relacionados">
                    <i class="fa fa-times"></i> Eliminar Contacto
                </button>
            @endif
        @if($privileges['check_documento'] == true)
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('check_documento');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver documentos subidos del contacto">
                <i class="fa fa-file-text"></i> Documentos de KYC
            </button>
            <button class="btn btn-default navbar-btn" onclick="mod.oper('errors')">
                <i class="fa fa-warning"></i> Errores de KYC
            </button>
            <button class="btn btn-default navbar-btn" onclick="mod.oper('cip')">
                <i class="fa fa-warning"></i> Errores en CIP
            </button>
            <button class="btn btn-default navbar-btn" onclick="mod.oper('saldo')">
                <i class="fa fa-money"></i> Consultar Saldo
            </button>

{{--            <button class="btn btn-default navbar-btn" onclick="mod.oper('saldo_cliente')">--}}
{{--                <i class="fa fa-money"></i> Reporte de Saldos por Cliente--}}
{{--            </button>--}}
            <button class="btn btn-default navbar-btn" onclick="mod.oper('saldos-reporte')">
                <i class="fa fa-money"></i> Reporte de Saldos
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('estado-cuenta')">
                <i class="fa fa-archive"></i> Estado de Cuenta
            </button>

            @if(env('APP_ENV') =='local')
                <button class="btn btn-default navbar-btn" onclick="mod.oper('funding')">
                    <i class="fa fa-money"></i> Funding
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
                    <h2>Directorio de Contactos registrados</h2>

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

                        <table id="datatable_contact" class="table table-striped table-bordered table-hover"
                               width="100%">
                            <thead>
                            <tr>
                                <th hidden></th>
                                <th>Fecha de Registro</th>
                                <th>Cliente</th>
                                <th hidden>Cliente o empresa</th>
                                <th>Email</th>
                                <th>Estatus</th>
                                <th>Número de Teléfono</th>
                                <th>Número de Cuenta</th>
                                <th>Tipo de Cliente</th>
                                <th hidden>Subusuario</th>
                            </tr>
                            <tr>
                                <th>

                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtFecha"
                                           autocomplete="off"
                                           placeholder="Buscar Fecha">
                                </th>

                                <th>
                                    <input id="txtNombre" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Nombre" autocomplete="off">
                                </th>
                                <th hidden>
                                    <input id="txtAlias" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Alias" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtEmail" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Email" autocomplete="off">
                                </th>
                                <th>
                                    <select id="trxEstatus" class="form-control form-control-sm">
                                        <option value="" selected>Todos</option>
                                        <option value="Cliente Pre-Registrado">Pre-Registrado</option>
                                        <option value="Cuenta Aperturada">Aperturada</option>
                                        <option value="Pendiente por enviar">Pendiente por enviar</option>
                                        <option value="Cuenta Clausurada">Cuenta Clausurada</option>
                                    </select>
                                </th>
                                <th>
                                    <input id="txtTel" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Teléfono" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtCuenta" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Cuenta" autocomplete="off">
                                </th>
                                <th>
                                    <select id="trxTipo" class="form-control form-control-sm">
                                        <option value="" selected>Todos</option>
                                        <option value="Persona Natural">Persona Natural</option>
                                        <option value="Empresa">Empresa</option>
                                    </select>
                                </th>
                                <th hidden>
                                    <select id="trxSubUsuario" class="form-control form-control-sm">
                                        <option value="" selected>Todos</option>
                                        <option value="No">No</option>
                                        <option value="Si">Si</option>
                                    </select>
                                </th>
                            </tr>

                            </thead>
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

            mod.table.ajax.url('{!! route('Prime_trust.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        $("#txtNombre").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });

        $("#txtAlias").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });

        $("#txtEmail").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });

        $("#trxEstatus").on('change', function (e) {
            mod.table.column(5).search(this.value).draw();
        });

        $("#txtTel").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $("#txtCuenta").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });

        $("#trxTipo").on('change', function (e) {
            mod.table.column(8).search(this.value).draw();
        });

        $("#trxSubUsuario").on('change', function (e) {
            mod.table.column(9).search(this.value).draw();
        });

        mod.oper = function (action) {

            var data = mod.table.rows({selected: true}).data();

            if (data.length == 1) {
                switch (action) {
                    case 'check_documento':
                        if (data[0].status == 2) {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>El ususario debe estar Pre-registrado en Prime Trust</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        } else {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('Prime_trustContactos.check_documento') !!}/" + data[0].id, this.modal_content);
                        }

                        break;
                    case 'crear_relacionado':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.createRelated.view') !!}/" + data[0].id, this.modal_content);
                        break;
                    case 'upload_document':
                        console.log(data[0])
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.subir-documento') !!}/" + data[0].id, this.modal_content);
                        break;
                    case 'funding':
                        mod.funding(data[0].id)
                        break;
                    case 'errors':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.exceptions') !!}/" + data[0].id, this.modal_content);
                        break
                    case 'cip':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.exceptions.cip') !!}/" + data[0].id, this.modal_content);
                        break;
                    case 'editar_contacto':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.contact.edit') !!}/" + data[0].id, this.modal_content);
                        break;

                    case 'delete_user':


                        if(data[0].status != 2){
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> El cliente no se puede eliminar debido ha que ya se envio en Prime Trust<i></i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }else{
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");

                            loadURL("{!! route('Prime_trust.deleteContact.view') !!}/" + data[0].id, this.modal_content);
                        }

                        break;



                    case 'saldo':
                        if (data[0].status != 5) {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>El usuario no Tiene permitido ver saldos</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        } else {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('Prime_trustContactos.saldo') !!}/" + data[0].id, this.modal_content);
                        }

                        break;

                    case 'ver_contactos':
                        if (data[0].contact_type == 'company') {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('Prime_trust.ver_contactos') !!}/" + data[0].id, this.modal_content);
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>Esta opcion solo permite clientes de tipo Empresa</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                        break;
                    case 'enviar_pt':
                        if (data[0].contact_type == 'company') {
                            this.modal.modal({backdrop: 'static', keyboard: false});
                            this.modal.modal("show");
                            loadURL("{!! route('Prime_trust.enviar_pt_view') !!}/" + data[0].id, this.modal_content);
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>Esta opcion solo permite clientes de tipo Empresa</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                        break;

                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> Esta accion no admite seleccionar registro<i></i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                }
            } else {
                switch (action) {
                    case 'crear_natural':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.contactos.crear') !!}/" + 'Natural', this.modal_content);
                        break;
                    case 'crear_empresa':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.contactos.crear') !!}/" + 'Company', this.modal_content);
                        break;

                    case 'saldos-reporte':
                        window.open('{!! route('Prime_trust.contacts.saldos') !!}')
                        break;

                    {{--case 'parametros':--}}
                    {{--    this.modal.modal({backdrop: 'static', keyboard: false});--}}
                    {{--    this.modal.modal("show");--}}
                    {{--    loadURL("{!! route('Prime_trust.parameters.view') !!}", this.modal_content);--}}
                    {{--    break;--}}
                    case 'estado-cuenta':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.contactos.estado.cuenta.view') !!}", this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                    case 'saldo_cliente':
                        // this.modal.modal({backdrop: 'static', keyboard: false});
                        // this.modal.modal("show");
                        {{--loadURL("{!! route('Prime_trustContactos.saldo') !!}/" + data[0].id, this.modal_content);--}}
                        window.open("{!! route('Prime_trust.contacts.saldo.cliente') !!}/" + data[0].contact_id);
                        break;
                    case 'saldo':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.saldo') !!}/" + data[0].id, this.modal_content);
                        {{--                        window.open("{!! route('Prime_trust.contacts.saldo.cliente') !!}/" + data[0].contact_id);--}}
                            break;
                }
            }
        }

        mod.documents = function (id) {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('Prime_trustContactos.subir-documento') !!}/" + id, this.modal_content);
        }

        mod.funding = function (id) {
            $.get('{!! route('Prime_trust.funding_sandbox') !!}/' + id, function (res) {
                if (res.ok) {
                    $.smallBox({
                        title: "Fondos añadidos a la cuenta",
                        // content: "<i class='fa fa-clock-o'></i> <i>el usuario se ha registrado con exito.</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + res.message + "</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            })
        }

        mod.table = $('#datatable_contact').DataTable({
            processing: true,
            // serverSide: true,
            responsive: true,
            // fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    title: 'Ref.',
                    searchable: true,
                    visible: false
                },
                {
                    data: 'created_at',
                    title: 'Fecha de Registro',
                    searchable: true,
                    visible: true,
                    // //render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                    render: (data) => data.substring(0, 10)
                },
                {
                    data: 'name',
                    title: 'Cliente',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'alias',
                    title: 'Cliente o Empresa',
                    searchable: true,
                    visible: false
                },
                {
                    data: 'email',
                    title: 'Email',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'status',
                    title: 'Estatus',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        switch (data) {
                            case 5:
                                return '<p class="text-success">Cuenta Aperturada</p>';
                            case 1:
                                return '<p class="text-warning">Cliente Pre-Registrado</p>';
                            case 2:
                                return '<p class="text-primary">Pendiente por Enviar</p>';
                            case 7:
                                return '<p class="text-danger">Cuenta Clausurada</p>';

                            case '5':
                                return '<p class="text-success">Cuenta Aperturada</p>';
                            case '1':
                                return '<p class="text-warning">Cliente Pre-Registrado</p>';
                            case '2':
                                return '<p class="text-primary">Pendiente por Enviar</p>';
                            case '7':
                                return '<p class="text-danger">Cuenta Clausurada</p>';

                            default:
                                return '<p class="text-success">' + data + '</p>'
                        }
                    }
                },
                {
                    data: 'phone_number',
                    title: 'Numero de Telefono',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'account_number',
                    title: 'Numero de cuenta',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if (data != null) {

                            return data;

                        } else {
                            return '';

                        }

                    },
                },
                {
                    data: 'contact_type',
                    title: 'Tipo de cliente',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if (data === 'natural_person') {
                            return 'Persona Natural';
                        } else {
                            return 'Empresa';
                        }
                    }
                },
                {
                    data: 'subContact',
                    title: 'Subusuario',
                    searchable: true,
                    visible: false,
                    render: function (data) {
                        if (data) {
                            return 'Si'
                        } else {
                            return 'No'
                        }
                    }
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    //     exportOptions: {
                    //         columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 21, 22, 23, 24, 25]
                }
                // },
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                // {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
                // {extend: 'colvis', className: 'btn btn-default', text: '<i class="fa fa-list"></i> Ver'},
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
                    {{--"render": function (data, type, row, meta) {--}}
                    {{--    var titulo = $(mod.table.column(meta.col).header()).text();--}}
                    {{--    return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('transferencias.qedit') !!}" data-url="{!! route('transferencias.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                    {{--},--}}
                    {{--"targets": "_all"--}}
                },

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

    // pagefunction();

</script>
