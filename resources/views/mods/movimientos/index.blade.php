<div class="col-sm-12">
    <h1 class="page-title txt-color-blueDark">
        <i class="fa fa-bank fa-fw "></i>
        {!! ucfirst($title) !!}
    </h1>
</div>


<div class="navbar">
    <div class="container-fluid">

        <button type="button" onclick="mod.getReporte()" class="btn btn-default"> Informe
        </button>

        <form class="navbar-form navbar-right">
            <div class="form-group">
                <div class="input-group">
                    <input type="text" autocomplete="off" id="txtDesde" value=""
                           class="form-control datepicker">
                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>
            <div class="form-group">
                <div class="input-group">
                    <input type="text" autocomplete="off" id="txtHasta" value=""
                           class="form-control datepicker">
                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>
            <button type="button" onclick="mod.getData()" class="btn btn-default">Buscar
            </button>
        </form>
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
                 data-widget-editbutton="false"
                 data-widget-fullscreenbutton="true">
                <!-- widget options:
				usage: <div class="jarviswidget" id="wid-id-0" data-widget-editbutton="false">

				data-widget-colorbutton="false"
				data-widget-editbutton="false"
				data-widget-togglebutton="false"
				data-widget-deletebutton="false"
				data-widget-fullscreenbutton="false"
				data-widget-custombutton="false"
				data-widget-collapsed="true"
				data-widget-sortable="false"

				-->
                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>{!! ucfirst($title) !!}</h2>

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

                        <table id="datatable" class="table table-condensed table-striped table-bordered" width="100%">
                            <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Usuario</th>
                                <th>Movimiento</th>
                                <th>Descripción</th>
                                <th>Débito</th>
                                <th>Crédito</th>
                                <th>Cuenta Debitada</th>
                                <th>Cuenta acreditada</th>
                                <th>Monto</th>
                                <th>Moneda</th>
                            </tr>
                            <tr>
                                <th><input id="txtFecha" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Fecha" autocomplete="off"></th>
                                <th>
                                    <select class="form-control form-control-sm" id="txtTipo">
                                        <option value="" selected>Todas</option>
                                        <option value="I">Interna</option>
                                        <option value="E">Externa</option>
{{--                                        <option value="O">Mercado y Otras</option>--}}
                                    </select>
                                </th>
                                <th><input id="txtUsuario" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Usuario" autocomplete="off"></th>
                                <th><input id="txtMovimiento" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Movimiento" autocomplete="off"></th>
                                <th><input id="txtDescripcion" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Descripción" autocomplete="off"></th>
                                <th><input id="txtDebito" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Débito" autocomplete="off"></th>
                                <th><input id="txtCredito" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Crédito" autocomplete="off"></th>
                                <th><input id="txtCuentaD" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Cuenta Debitada" autocomplete="off"></th>
                                <th><input id="txtCuentaC" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Cuenta acreditada" autocomplete="off"></th>
                                <th><input id="txtMonto" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Monto" autocomplete="off"></th>
                                <th>
                                    <select class="form-control form-control-sm" id="lstMoneda">
                                        <option value="" selected>Todas</option>
                                        <option>USD</option>
                                        <option>EUR</option>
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


        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 1
        }).on("change", function () {

            mod.table.ajax.url('{!! route('movimientos.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        $("#txtTipo").bind('change', function (e) {

            if(this.value == 'E'){

                let equis = '2083 2085 2073 2075';
                // /2083|2085|2073|2075/g
                console.log(mod.table.column(1).search(2083).draw());
                mod.table.column(1).search(/2083|2085|2073|2075/g,true, false  ).draw();

            }else if(this.value == 'I'){

                let datika = '6042';
                mod.table.column(1).search(datika).draw();
            }else{
                mod.table.column(1).search(this.value).draw();

            }
        });

        $("#txtUsuario").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#txtMovimiento").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#txtDescripcion").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                if (this.value == '')
                    mod.table.column(4).search(this.value).draw();
            }
        });
        $("#txtDebito").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });
        $("#txtCredito").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });
        $("#txtCuentaD").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });
        $("#txtCuentaC").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(8).search(this.value).draw();
            }
        });
        $("#txtMonto").bind('change', function (e) {
            mod.table.column(9).search(this.value).draw();
        });

        $("#lstMoneda").bind('change', function (e) {
            mod.table.column(10).search(this.value).draw();
        });


        mod.getReporte = function () {
            $("#remoteModal").modal('show');
            loadURL('{!! route('movimientos.form') !!}', mod.modal_content);
        };

        mod.getData = function () {
            var desde = $("#txtDesde").val();
            var hasta = $("#txtHasta").val();
            mod.table.ajax.url('{!! route('movimientos.records') !!}?d=' + desde + '&h=' + hasta).load();
        };


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('movimientos.records') !!}',
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'freal',
                    title: 'Fecha',
                    name: 'debito.freal',
                    width: '10%',
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY HH:mm'),
                    searchable: true
                },
                {
                    data: 'ctransaccion',
                    name: 'debito.ctransaccion',
                    title: 'Tipo',
                    width: '10%',
                    searchable: true,
                    render: function (data, type) {
                        var tipo = data;
                        var color = "txt-color-green";
                        if (data == '2083' || data == '2085' || data == '2073' || data == '2075') {
                            tipo = "Externa";
                            color = "txt-color-red";
                        } else if (data == '6042') {
                            tipo = "Interna";
                            color = "txt-color-green";
                        } else {
                            tipo = "Mercado y Otras";
                            color = "txt-color-teal";
                        }
                            return '<strong class="' + color + '">' + tipo + '</strong>';
                    }
                },
                {data: 'cusuario', title: 'Usuario', name: 'debito.cusuario', searchable: true},
                {data: 'detalle', title: 'Movimiento', name: 'debito.detalle', searchable: true},
                {data: 'descripcion', title: 'Descripción', name: 'subs.descripcion', searchable: true},
                {data: 'cliente_debito', title: 'Débito', name: 'persona_d.nombrelegal', searchable: true},
                {data: 'cliente_credito', title: 'Crédito', name: 'persona_c.nombrelegal', searchable: true},
                {
                    data: 'ccuenta_debito',
                    title: 'Cuenta Debitada',
                    name: 'debito.ccuenta',
                    className: 'text-center txt-color-red',
                    searchable: true,
                },
                {
                    data: 'ccuenta_credito',
                    title: 'Cuenta acreditada',
                    name: 'credito.ccuenta',
                    className: 'txt-color-green',
                    searchable: true,

                },
                {
                    data: 'monto_operacion',
                    title: 'Monto',
                    name: 'debito.valormonedacuenta',
                    className: 'text-right  txt-color-teal',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: 'cmoneda_cuenta',
                    title: 'Moneda',
                    name: 'credito.cmoneda_cuenta',
                    className: 'text-center txt-color-green',
                    searchable: true,

                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-3  text-right'f><'col-md-3 text-center'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
            ],
            "language": {
                "sProcessing": " <img src='{!! asset('img/ajax-loader.gif') !!}' alt='...'/>    Procesando...",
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

                {"className": "text-center", "targets": "_all"},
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
        mod.table.rows({selected: true});
        mod.table.on('draw', function () {
            $('.xeditable').editable({
                mode: 'inline', //popup
                ajaxOptions: {
                    type: 'post',
                    dataType: 'json'
                }
            });

        });

    };

    pagefunction();


</script>
