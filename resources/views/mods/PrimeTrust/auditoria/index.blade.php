<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!}
        </h1>
    </div>
</div>

<div class="navbar">
    <div class="container-fluid">

        {{--        @if($privileges['pagar'] == true)--}}
        {{--            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('pagar');"--}}
        {{--                    data-toggle="tooltip"--}}
        {{--                    data-placement="top" title="Ver el registro seleccionado">--}}
        {{--                <i class="fa fa-file-text"></i> Pagar--}}
        {{--            </button>--}}
        {{--        @endif--}}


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
                    <h2>Tabla de Auditoria de acciones de Prime Trust</h2>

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

                        <table id="DataTable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nombre de Usuario</th>
                                <th>Acción</th>
                                <th>ID de Transferencia Modificada</th>
                                <th>Tipo de Transferencia</th>
                                <th>Tipo de Transacción</th>
                                <th>Dirección IP</th>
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
                                           placeholder="Nombre Usuario">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtAccion"
                                           autocomplete="off"
                                           placeholder="Buscar por Acción">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtTrans"
                                           autocomplete="off"
                                           placeholder="Buscar por Trans.">
                                </th>
                                <th>
                                    <select name="" id="trxTipo" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="No/Aplica">No Aplica</option>
                                        <option value="3">Externa</option>
                                        <option value="2">Interna</option>
                                    </select>
                                </th>
                                <th>
                                    <select id="trxTipoTrans" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="NA">No Aplica</option>
                                        <option value="FIAT">FIAT</option>
                                        <option value="CRIPTO">CRIPTO</option>
                                    </select>
                                </th>
                                <th>
                                    <input id="txtIP" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar por IP" autocomplete="off">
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
            numberOfMonths: 1
        }).on("change", function () {

            mod.table.ajax.url('{!! route('Prime_trust.tranfer.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        $("#txtNombre").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(1).search(this.value).draw();
            }
        });

        $("#txtAccion").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });

        $("#txtTrans").bind('keyup', function (e) {
            mod.table.column(3).search(this.value).draw();
        });

        $("#trxTipo").on('change', function (e) {
                mod.table.column(4).search(this.value).draw();
        });

        $("#trxTipoTrans").on('change', function (e) {
            mod.table.column(5).search(this.value).draw();
        });

        $("#txtIP").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });


        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {

            mod.table.ajax.url('{!! route('Prime_trust.audit.records_audit') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        mod.oper = function (action) {
            // var data = mod.table.rows({selected: true}).data();

            switch (action) {
                case 'pagar':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("Prime_trust/solicitud", this.modal_content);
                    break;
            }
        }


        mod.table = $('#DataTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.audit.records_audit') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'user_nombre',
                    title: 'Nombre de Usuario',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'accion',
                    title: 'Acción',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'id_tranfer',
                    title: 'ID de Transferencia Modificada',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'tipo_tranfer',
                    title: 'Tipo de Trasferencia',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        switch (data) {

                            case 3:
                                return 'EXTERNA'
                                break;
                            case '3':
                                return 'EXTERNA'
                                break;
                            case 2:
                                return 'INTERNA'
                                break;
                            case '2':
                                return 'INTERNA'
                                break;

                            case '1':
                                return 'DEPOSITO'
                                break;

                            case 1:
                                return 'DEPOSITO'
                                break;

                                default:
                                    return 'NO APLICA'
                                    break;
                        }

                    }
                },
                {
                    data: 'tipo_transac',
                    title: 'Tipo de Transacción',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'ip',
                    title: 'Direccion IP',
                    searchable: true,
                    visible: true
                },


            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    // extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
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


</script>
