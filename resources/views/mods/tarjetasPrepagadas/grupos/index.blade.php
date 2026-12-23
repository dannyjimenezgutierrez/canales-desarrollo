<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! $title !!} @if(isset($description))
            @endif
        </h1>
    </div>

</div>

<div class="navbar">

    <div class="container-fluif">
        <button class="btn btn-primary" id="cmdCrear" onclick="mod.crear()">Crear Grupo</button>
        <button class="btn btn-info" id="cmdCrear" onclick="mod.editar()">Editar Grupo</button>
        <button class="btn btn-success" id="cmdActivar" onclick="mod.asignar()">Asignar Tarjetas</button>
        <button class="btn btn-danger" id="cmdActivar" onclick="mod.eliminar()">Eliminar Grupo</button>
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
                                <th hidden></th>
                                <th>Nombre</th>
                                <th>Limite Diario Minimo</th>
                                <th>Limite Diario Maximo</th>
                                <th>Limite Mensual</th>
                            </tr>
                            <tr>
                                <th hidden></th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtNombre"
                                           autocomplete="off"
                                           placeholder="Buscar Nombre">
                                </th>
                                <th>
                                    <input id="txtMin" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Minimo" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtMax" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Maximo" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtMen" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Mensual" autocomplete="off">
                                </th>

                            </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot></tfoot>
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
            mod.table.ajax.url('{!! route('tdp.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });


        mod.crear = function () {
            this.modal.modal("show");
            loadURL("{!! route('tdp.grupos.crear') !!}", this.modal_content);
        };

        mod.editar = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                this.modal.modal("show");
                loadURL("{!! route('tdp.grupos.editar') !!}/" + data[0].id, this.modal_content);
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

        mod.eliminar = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                this.modal.modal("show");
                loadURL("{!! route('tdp.grupos.eliminar') !!}/" + data[0].id, this.modal_content);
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

        mod.asignar = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length == 1) {

                this.modal.modal("show");
                loadURL("{!! route('tdp.grupos.asignar') !!}/" + data[0].id, this.modal_content);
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




        $("#txtNombre").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(1).search(this.value).draw();
            }
        });
        $("#txtMin").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });

        $("#txtMax").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });

        $("#txtMen").bind('change', function (e) {
            mod.table.column(4).search(this.value).draw();
        });



        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('tdp.grupos.records') !!}',
            order: [0, 'desc'],
            columns: [
                {data: 'id', title: 'Id', searchable: false, visible: false, type: "date"},
                {data: 'nombre_grupo', title: 'Nombre', searchable: true, visible: true},
                {data: 'limite_diario_min', title: 'Límite Diario mínimo ', searchable: true, visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                    }
                },
                {data: 'limite_diario_max', title: 'Límite Diario Máximo ', searchable: true, visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                    }
                },
                {data: 'limite_mensual', title: 'Límite Mensual ', searchable: true, visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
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
                        columns: [0, 1, 2, 3, 4]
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
