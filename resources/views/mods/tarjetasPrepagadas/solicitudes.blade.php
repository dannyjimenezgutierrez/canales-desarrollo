<style>
    .font-monto{
        font-weight: bold;
    }
</style>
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
        <button class="btn btn-success" id="cmdAceptar" onclick="mod.aceptar()">Aceptar Solicitud</button>
        <button class="btn btn-danger" id="cmdRechazar" onclick="mod.rechazar()">Rechazar Solicitud</button>
        <button class="btn btn-info" id="cmdHistorico" onclick="mod.historico()">Ver Historico</button>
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
                                <th>Ref.</th>
                                <th>Fecha de solicitud</th>
                                <th>Nombre</th>
                                <th>Cuenta Debito</th>
                                <th>Número Tarjeta</th>
                                <th>Monto</th>
                                <th>Estatus</th>

                            </tr>

                            <tr>
                                <th>
                                    <input id="txtReferencia" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Ref." autocomplete="off">

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtFecha"
                                           autocomplete="off"
                                           placeholder="Buscar Fecha">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtNombre"
                                           autocomplete="off"
                                           placeholder="Buscar Nombre">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCuenta"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta Débito">
                                </th>

                                <th></th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtMonto"
                                           autocomplete="off"
                                           placeholder="Buscar Monto">
                                </th>
                                <th>
                                    <select name="" id="lstEstatus" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="1">Registrada</option>
                                        <option value="2">Ejecutada</option>
                                        <option value="3">Rechazada</option>
                                    </select>
                                </th>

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

        mod.historico = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                this.modal.modal("show");
                loadURL("{!! route('tdp.historico_recarga') !!}/" + data[0].id, this.modal_content);

            } else {
                $.smallBox({
                    title: "Mensaje",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro de la tabla</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        };



        mod.aceptar = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                if(data[0].estatus == 1){
                    this.modal.modal("show");
                    loadURL("{!! route('tdp.solicitudes.aceptar_solicitud_view') !!}/" + data[0].id, this.modal_content);
                }else{
                    $.smallBox({
                        title: "Mensaje",
                        content: "<i class='fa fa-clock-o'></i> <i>Esta Solicitud ya fue Ejecutada o Rechazada</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }


            } else {
                $.smallBox({
                    title: "Mensaje",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro de la tabla</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        };

        mod.rechazar = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {
                if(data[0].estatus == 1){
                    this.modal.modal("show");
                    loadURL("{!! route('tdp.solicitudes.rechazar_solicitud_view') !!}/" + data[0].id, this.modal_content);
                }else{
                    $.smallBox({
                        title: "Mensaje",
                        content: "<i class='fa fa-clock-o'></i> <i>Esta Solicitud ya fue Ejecutada o Rechazada</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }


            } else {
                $.smallBox({
                    title: "Mensaje",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro de la tabla</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        };


        $("#txtReferencia").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });

        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {
            mod.table.ajax.url('{!! route('tdp.solicitudes.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();
        });

        $("#txtNombre").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#txtCuenta").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#txtTarjeta").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });
        $("#txtMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });

        $("#lstEstatus").bind('change', function (e) {
            mod.table.column(6).search(this.value).draw();
        });



        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('tdp.solicitudes.records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    name: 'id',
                    title: 'Ref.',
                    searchable: true,
                    render: function (data) {
                        return '<span class="txt-color-greenDark"><strong>' + 'CBTDP' + data + '</strong></span>';
                    }
                },
                {data: 'created_at', title: 'Fecha de solicitud', searchable: true, visible: true, type: "date"},
                {data: 'nombre_usuario', title: 'Nombre', searchable: true, visible: true},
                {data: 'cuenta_debito', title: 'Cuenta débito', searchable: true, visible: true},
                {
                    data: 'tdc_num', title: 'Número Tarjeta', searchable: true, visible: true,
                    render: function (data) {
                        if (data != null) {
                            return `${data.substring(0, 4)} *** ${data.substring(data.length - 4)}`;
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'monto',
                    title: 'Monto solicitado',
                    searchable: true,
                    visible: true,
                    className: 'text-center font-monto',
                    render: function (data, type, row) {
                        let montoFmt = parseFloat(data)
                        if(!isNaN(montoFmt)){
                            return `<span class="currencyCol">${montoFmt.toFixed(2)}</span>`
                        }
                    }
                },
                {
                    data: 'estatus', title: 'Estatus', searchable: true, visible: true,
                    render: function (data) {
                        switch (data) {
                            case 1:
                            case "1":
                                return "<span class='label label-primary'>Registrada</span>";
                            case 2:
                            case "2":
                                return "<span class='label label-success'>Ejecutada</span>";
                            case 3:
                            case "3":
                                return "<span class='label label-danger'>Rechazada</span>";

                        }
                        return '<span class="label label-yellow"> ' + data + '</span>';
                    }
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel',
                    className: 'btn btn-default',
                    text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6]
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


            },

            drawCallback: function(settings) {
                loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {
                    var e = $(".currencyCol");
                    e.priceFormat({
                        centsSeparator: '.',
                        thousandsSeparator: ',',
                        limit: 20,
                        centsLimit: 2
                    });
                });
                $(".currencyCol").trigger("blur")
            }

        });


    };

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);


</script>
