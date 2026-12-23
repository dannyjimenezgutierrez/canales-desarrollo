<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} <span> > {!! $description !!}</span>
        </h1>
    </div>

</div>

<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-success" onclick="mod.oper('repo')">
            Reporte de Transacciones por lote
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
                 data-widget-sortable="false">

                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>Tabla de Transferencias Prime Trust</h2>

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
                                <th>No. Lote</th>
                                <th>Beneficiario</th>
                                <th>Cuenta Debito</th>
                                <th>Cliente Credito</th>
                                <th>Cuenta Credito</th>
                                <th>Monto</th>
                                <th>Estatus</th>
                                <th>fecha de Creacion</th>
                            </tr>
                            <tr>
                                <th>
                                    <input id="txtLote" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Lote." autocomplete="off">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="textBenef"
                                           autocomplete="off"
                                           placeholder="Buscar Beneficiario">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="textDebito"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="textCliente"
                                           autocomplete="off"
                                           placeholder="Buscar Cliente">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="textCredito"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="textMonto"
                                           autocomplete="off"
                                           placeholder="Buscar Monto">
                                </th>
                                <th>
                                    <select name="" id="lsEstatus" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="1">Registrada</option>
                                        <option value="2">Procesada</option>
                                        <option value="3">No Procesada</option>
                                    </select>
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtFecha"
                                           placeholder="Buscar Fecha">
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


        $("#txtLote").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });
        $("#textBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(1).search(this.value).draw();
            }
        });
        $("#textDebito").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#textCliente").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#textCredito").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });
        $("#textMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });


        $("#lsEstatus").bind('change', function (e) {
            mod.table.column(6).search(this.value).draw();
        });
        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {
            mod.table.ajax.url('{!! route('pagosMasivos.transfer.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();
        });



        mod.oper = function (action) {
            var data = mod.table.rows({selected: true}).data();

            if (data.length == 1) {

                switch (action) {

                    case 'process':
                        if (data[0].estatus_id == 2 || data[0].estatus_id == 3) {
                            $.smallBox({
                                title: "Error.",
                                content: "<i class='fa fa-clock-o'></i>Este lote ya fue procesado o rechazado.<i></i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        } else {
                            this.modal.modal("show");
                            loadURL("{!! route('pagosMasivos.process_view') !!}/" + data[0].id, this.modal_content);
                        }
                        break;

                    default:
                        $.smallBox({
                            title: "Error.",
                            content: "<i class='fa fa-clock-o'></i>Esta accion no admite elementos seleccionados<i></i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                }

            } else {

                switch (action) {
                    case 'repo':
                        this.modal.modal("show");
                        loadURL("{!! route('pagosMasivos.transfer.repor_view') !!}", this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Error.",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un elemento de la lista</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                }
            }

        }

        mod.Pdf = function (id) {
            window.open("{!! route('pagosMasivos.reporte') !!}/" + id);
        }


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('pagosMasivos.transfer.records') !!}',
            lengthMenu: [[10, 25, 50, 100, 200, 300, -1], [10, 25, 50, 100, 200, 300, "Todos"]],
            order: [0, 'desc'],
            columns: [
                {
                    data: 'numero_lote',
                    title: 'No. Lote',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right">00' + data + '</span>';
                    }
                },
                {
                    data: 'cliente_debito',
                    title: 'Beneficiario',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'cuenta_debito',
                    title: 'Cuenta Debito ',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'cliente_credito',
                    title: 'Cliente Credito',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'cuenta_credito',
                    title: 'Cuenta Credito ',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'monto',
                    title: 'Monto ',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                    }
                },
                {
                    data: 'estatus_id',
                    title: 'Estatus',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        switch (data) {
                            case 1:
                            case '1':
                                return "<span class='label bg-color-yellow'> " + row.estatus + "</span>";
                            case 2:
                            case '2':
                                return "<span class='label label-success'> " + row.estatus + "</span>";
                            case 3:
                            case '3':
                                return "<span class='label label-danger label-primary'> " + row.estatus + "</span>";

                        }
                        return '<span class="label label-danger"> ' + data + '</span>';
                    }
                },
                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    visible: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY') ?? ''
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
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                    }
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
                    "targets": "_all"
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

    // pagefunction();
    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);

</script>

