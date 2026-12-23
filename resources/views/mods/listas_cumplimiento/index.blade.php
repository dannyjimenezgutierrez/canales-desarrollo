<style>

    table.dataTable span.highlight {
        background-color: #FFFF88;
        border-radius: 0.28571429rem;
    }

    table.dataTable span.column_highlight {
        background-color: #ffcc99;
        border-radius: 0.28571429rem;
    }

    #sparks li {
        overflow: visible;
        display: inline-block;
        max-height: 55px;
    }

</style>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-4">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-list fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <br><span class="text-muted">{!! $description !!}</span>@endif
        </h1>
    </div>


    <div class="col-xs-12 col-sm-5 col-md-5 col-lg-8">
        <ul id="sparks" class="">

            <li class="sparks-info">
                <img src="{!! asset('img/logos/ofac.jpeg') !!}" alt="" srcset="" style="width: 40px;">
            </li>

{{--            <li class="sparks-info">--}}
{{--                <img src="{!! asset('img/logos/dea.png') !!}" alt="" srcset="" style="width: 40px;">--}}
{{--            </li>--}}

{{--            <li class="sparks-info">--}}
{{--                <img src="{!! asset('img/logos/fbi.png') !!}" alt="" srcset="" style="width: 40px;">--}}
{{--            </li>--}}

            <li class="sparks-info">
                <img src="{!! asset('img/logos/onu.png') !!}" alt="" srcset="" style="width: 40px;">
            </li>

{{--            <li class="sparks-info">--}}
{{--                <img src="{!! asset('img/logos/treasury.png') !!}" alt="" srcset="" style="width: 40px;">--}}
{{--            </li>--}}

        </ul>
    </div>
</div>

{{--<div class="navbar">--}}
{{--    <div class="container-fluid">--}}

{{--        @if($privileges['lista'] == true)--}}
{{--            <button class="btn btn-default navbar-btn" onclick="mod.lista()"--}}
{{--                    data-toggle="tooltip"--}}
{{--                    data-placement="top" title="Agregar un registro">--}}
{{--                <i class="fa fa-plus-circle"></i> Lista--}}
{{--            </button>--}}
{{--        @endif--}}


{{--            <a href="{!! route('cumplimiento.sancionados') !!}" class="btn btn-default"> sancionados</a>--}}

{{--    </div>--}}
{{--</div>--}}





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
                    <h2>Tabla de reporte de Sancionados OFAC, ONU, INTERPOL.</h2>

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

                        <table id="datatable" class="table table-condensed table-bordered table-striped" width="100%">
                            <thead></thead>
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
        modal_content: $("#remoteModal .modal-content")
    };
    // pagefunction
    var pagefunction = function () {


        @if($privileges['pdf'] == true)
        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.Pdf = function (id) {
            if (id != null) {
                window.open("cumplimiento/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("cumplimiento/pdf/" + data[0].id, '', '');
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
        @endif

        @if($privileges['pdfall'] == true)
        /**
         * Funcion para crear un informe en PDF de todos los elementos de la tabla
         */
        mod.PdfAll = function () {
            window.open("cumplimiento/pdfall", '', '');
        };
        @endif

        @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("cumplimiento/xls", '', '');
        };

        @endif


        /**
         * Funcion para hacer render en datatabe
         * @param data
         * @param b
         * @param row
         * @param meta
         * @returns {string}
         */
        function status_icon(data, type, row, meta) {

            if (data == '1') {
                return '<i class="fa fa-check-circle txt-color-greenDark"></i>';
            } else if (data == '0') {
                return '<i class="fa fa-ban txt-color-red"></i>';
            } else {
                return '<i class="fa fa-info txt-color-yellow"></i>';
            }

        };

        mod.lista = function () {
            // window.open("cumplimiento/pdfall", '', '');
            loadURL("{!! route('cumplimiento.lista') !!}", this.modal_content);

        };


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            ajax: '{!! route('cumplimiento.reporte') !!}',
            order: [[1, 'desc']],
            columns: [

                {data: 'id', title: ' ', searchable: true},
                {data: 'updated_at', title: 'Fecha de creacion', searchable: true, render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD/MM/YYYY HH:mm')},
                {data: null, title: 'Lista',
                    searchable: false,
                    orderable:false,
                    render: function (){
                    return 'Reporte de Listas ' ;
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    orderable:false,
                    className: "text-center",
                    render: function (data) {

                            return '<a class="btn btn-primary" target="_blank" href="cumplimiento/pdf/'+ data.id_reporte +'"><i class="fa fa-file-pdf-o"></i> Ver Reporte</a>';
                    }
                }

            ],
            "sDom": "<'dt-toolbar'<'col-md-4'f><'col-sm-4 text-center'l><'col-md-4 text-right'B>r>" +
            "t" +
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                // {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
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
            "initComplete": function (settings, json) {
                $('#datatable_filter input').unbind();
                $('#datatable_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table.search(this.value).draw();
                    }
                });
            }

        });


        mod.table.on('draw', function () {
            var body = $(mod.table.table().body());
            body.unhighlight();
            body.highlight(mod.table.search());
        });


    };

    loadScript('//cdn.datatables.net/plug-ins/1.10.20/features/searchHighlight/dataTables.searchHighlight.min.js', function () {
        loadScript('//bartaz.github.io/sandbox.js/jquery.highlight.js', pagefunction);
    });


</script>
