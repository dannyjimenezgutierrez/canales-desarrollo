<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!} <span> > {!! $description !!}</span>
        </h1>
    </div>

</div>

<div class="navbar">
    <div class="container-fluid">


        <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.notificacion();"
                data-toggle="tooltip"
                data-placement="top" title="Nueva Notificacion">
            <i class="fa fa-upload"></i> Nueva Notificación
        </button>

        <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.enviar();"
                data-toggle="tooltip"
                data-placement="top" title="Enviar Notificacion">
            <i class="fa fa-send"></i> Enviar notificación
        </button>

        <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.historico();"
                data-toggle="tooltip"
                data-placement="top" title="Ver Historico">
            <i class="fa fa-list"></i> Ver Histórico
        </button>

        <button class="btn btn-danger navbar-btn" formtarget="_blank" onclick="mod.eliminar();"
                data-toggle="tooltip"
                data-placement="top" title="Ver Historico">
            <i class="fa fa-times"></i> Eliminar notificación
        </button>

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
                data-widget-sortable="false"
            >

                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>{!! $description !!}</h2>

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
                        <div class="table-responsive">
                            <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                                <thead></thead>
                                <tbody></tbody>
                                <tfoot></tfoot>
                            </table>
                        </div>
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
    mod.oper = function (action) {

        let freepass = false; /*Flag para opciones que no necesitan seleccionar data de la tabla*/

        var data = mod.table.rows({selected: true}).data();
    }

    mod.notificacion =  function () {
        this.modal.modal({backdrop: 'static', keyboard: false});
        this.modal.modal("show");
        loadURL("{!! route('notificacion_cliente.crear_view') !!}", this.modal_content);
    }
    mod.historico =  function () {
        var data = mod.table.rows({selected: true}).data();
        if (data.length == 1) {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('notificacion_cliente.historico') !!}/"+data[0].id, this.modal_content);

        }else{
            $.smallBox({
                title: "Mensaje",
                content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro para esta accion</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }

    }
    mod.eliminar =  function () {
        var data = mod.table.rows({selected: true}).data();
        if (data.length == 1) {
                this.modal.modal({backdrop: 'static', keyboard: false});
                this.modal.modal("show");
                loadURL("{!! route('notificacion_cliente.eliminar_view') !!}/"+data[0].id, this.modal_content);

        }else{
            $.smallBox({
                title: "Mensaje",
                content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro para esta accion</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }
    }

    mod.enviar =  function () {
        var data = mod.table.rows({selected: true}).data();
        if (data.length == 1) {

            if(data[0].estatus == 2 || data[0].estatus == 3 ){
                $.smallBox({
                    title: "Mensaje",
                    content: "<i class='fa fa-clock-o'></i> <i>Esta notificacion no puede ser envida.</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }else{
                this.modal.modal({backdrop: 'static', keyboard: false});
                this.modal.modal("show");
                loadURL("{!! route('notificacion_cliente.enviar_view') !!}/"+data[0].id, this.modal_content);
            }

        }else{
            $.smallBox({
                title: "Mensaje",
                content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro para esta accion</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }

    }

    mod.Delete =  function (id) {
        this.modal.modal({backdrop: 'static', keyboard: false});
        this.modal.modal("show");
        loadURL("{!! route('notificacion.destroy_view') !!}/"+id, this.modal_content);
    }



    var pagefunction = function () {

        mod.getData = function () {
            var desde = $("#txtDesde").val();
            var hasta = $("#txtHasta").val();
            mod.table.ajax.url('{!! route('transferencias.records') !!}?d=' + desde + '&h=' + hasta).load();
        };

        mod.Edit = function(id) {
            if (id != null) {
                this.modal.modal("show")
                loadURL(`notificacion_cliente/${id}/edit`, this.modal_content)
            }else{
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                })
            }
        }

        mod.DeletAttach =  function (id, editView) {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            baseUrl = "{!! route('notificacion_cliente.eliminar_adjunto_view', ['id' => '__PARAM__', 'editView' => '__PARAMEDITVIEW__']) !!}";
            paramUrl = baseUrl.replace('__PARAM__', id)
            paramUrl = paramUrl.replace('__PARAMEDITVIEW__', editView)
            loadURL(paramUrl, this.modal_content);

        }

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('notificacion_cliente.records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {
                    data: 'titulo',
                    title: 'Titulo',
                    searchable: true,
                },
                {
                    data: 'mensaje',
                    title: 'Mensaje',
                    searchable: true,
                    render: function (data) {
                        return ln2br(data)
                    }
                },
                {
                    data: 'estatus',
                    title: 'Estatus',
                    searchable: true,
                    render: function (data) {

                        let status = Number(data)
                        switch (status){
                            case {{ \App\Extentions\Constants::NOTIFICACION_CLIENTE_REGISTRADA }}:
                                return '<span class="label bg-color-grayDark"> <strong>Registrado</strong></span>';
                                break;
                            case {{ \App\Extentions\Constants::NOTIFICACION_CLIENTE_ENVIADA }}:
                                return '<span class="label label-success"><strong>Enviado</strong></span>';
                                break;
                            case {{ \App\Extentions\Constants::NOTIFICACION_CLIENTE_VENCIDA }}:
                                return '<span class="label bg-color-yellow"> <strong>Vencido</strong></span>';
                                break;
                            case {{ \App\Extentions\Constants::NOTIFICACION_CLIENTE_PROCESANDO }}:
                                return '<span class="label label-info"> <strong>Procesando</strong></span>';
                                break;
                            default:
                                return '<span class="label label-danger"> <strong>N/A</strong></span>';
                                break;
                        }
                    }
                },
                {
                    data: 'fecha_exp',
                    title: 'fecha de expiracion',
                    searchable: true,
                },
                {
                    data: 'general',
                    title: 'Mensaje General',
                    searchable: true,
                    render: function (data) {
                        if(data == {{ \App\Extentions\Constants::NOTIFICACION_CLIENTE_GENERAL }}){
                            return '<span class=""> <strong>SI</strong></span>';
                        }else{
                            return '<span class=""> <strong>NO</strong></span>';
                        }
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    orderable: false,
                    render: function (data, type, row) {
                        var btnActions = ""

                        @if($privileges['edit'] == true)
                            btnActions += `<a  href="javascript:mod.Edit(${data.id});" class="btn btn-default txt-color-teal" data-toggle="tooltip"
                                                data-placement="top" title="Modificar notificación" style="margin-right: 15px;">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        `
                        @endif

                        return `<div class="btn-group">${btnActions}</div>`
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [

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
            },
            drawCallback: function(settings) {
            }
        });
    };

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);
</script>
