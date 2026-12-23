<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!}
        </h1>
    </div>

</div>

<div class="navbar">
    <div class="container-fluif">
{{--        <button class="btn btn-primary navbar-btn" onclick="mod.act('select')"--}}
{{--                data-toggle="tooltip"--}}
{{--                id="select"--}}
{{--                data-placement="top" title="Pre registro">--}}
{{--            <i class="fa fa-pencil"></i>Seleccionar--}}
{{--        </button>--}}
        <button class="btn btn-primary navbar-btn" onclick="mod.act('nueva')"
                data-toggle="tooltip"
                id="select"
                data-placement="top" title="Pre registro">
            <i class="fa fa-pencil"></i>Nueva comision
        </button>

        <button class="btn btn-primary navbar-btn" onclick="mod.act('editar')"
                data-toggle="tooltip"
                id="select"
                data-placement="top" title="Pre registro">
            <i class="fa fa-pencil"></i>Editar comision
        </button>

    </div>
</div>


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
    var mod = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
    };

    var pagefunction = function () {


        mod.act = function (action) {

            var data = mod.table.rows({selected: true}).data();

            if (data.length == 1) {

                switch (action) {
                    case 'editar':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.tesoreria.editar') !!}/"+data[0].id, this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Esta accion no admite seleccion</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }
            } else {

                switch (action) {
                    case 'nueva':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('soltdc.tesoreria.new_comision') !!}", this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleecionar un registro de la tabla</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;

                }



            }
        }


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('soltdc.tesoreria.records') !!}',
            order: [0, 'desc'],
            columns: [
                {data: 'id', title: 'id', searchable: false, visible: false},
                {
                    data: 'monto', title: 'Monto', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null) {
                            return '<span class="">0</span>';
                        } else {
                            return '<span class="">' + $.fn.dataTable.render.number(',', '.', 2, '').display(data)  + ' USD</span>';
                        }
                    }
                },
                {
                    data: 'porcentaje', title: 'Porcentaje', searchable: true, visible: true,
                    render: function (data) {
                        if (data == null) {
                            return '<span class="">%</span>';
                        } else {
                            return '<span class="">' + data + '%</span>';
                        }
                    }
                },
                {data: 'description', title: 'Descripcion', searchable: true, visible: true},
                {
                    data: 'select', title: 'Habilitado / Deshabilitado', searchable: true, visible: true,
                    render: function (data) {
                        if (data == 1) {
                            return '<span class="text-success"><i class="fa fa-check"></i></span>';
                        } else {
                            return '<span class="text-danger"> <i class="fa fa-times"></i></span>';

                        }
                    }
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [],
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



    }

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);
</script>
