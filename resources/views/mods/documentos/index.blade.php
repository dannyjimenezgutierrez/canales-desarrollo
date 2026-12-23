<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span> > {!! $description !!}</span>@endif
        </h1>
    </div>
    {{--<div class="co.l-xs-12 col-sm-5 col-md-5 col-lg-8">--}}
    {{--<ul id="sparks" class="">--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> My Income <span class="txt-color-blue">$47,171</span></h5>--}}
    {{--<div class="sparkline txt-color-blue hidden-mobile hidden-md hidden-sm">--}}
    {{--1300, 1877, 2500, 2577, 2000, 2100, 3000, 2700, 3631, 2471, 2700, 3631, 2471--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> Site Traffic <span class="txt-color-purple"><i class="fa fa-arrow-circle-up" data-rel="bootstrap-tooltip" title="Increased"></i>&nbsp;45%</span></h5>--}}
    {{--<div class="sparkline txt-color-purple hidden-mobile hidden-md hidden-sm">--}}
    {{--110,150,300,130,400,240,220,310,220,300, 270, 210--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> Site Orders <span class="txt-color-greenDark"><i class="fa fa-shopping-cart"></i>&nbsp;2447</span></h5>--}}
    {{--<div class="sparkline txt-color-greenDark hidden-mobile hidden-md hidden-sm">--}}
    {{--110,150,300,130,400,240,220,310,220,300, 270, 210--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--</ul>--}}
    {{--</div>--}}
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
                    <h2>Lista de Auditorias del sistema</h2>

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

                        <div class="widget-body-toolbar">

                            {{--                            @if($privileges['pdfall'] == true)--}}
                            {{--                                <button class="btn btn-default navbar-btn" onclick="mod.PdfAll();" data-toggle="tooltip"--}}
                            {{--                                        data-placement="top" title="Ver Todos los registros">--}}
                            {{--                                    <i class="fa fa-file-pdf-o"></i> Ver Todos--}}
                            {{--                                </button>--}}
                            {{--                            @endif--}}
                            {{--                            @if($privileges['xls'] == true)--}}
                            {{--                                <button class="btn btn-default navbar-btn" onclick="mod.Xls();" data-toggle="tooltip"--}}
                            {{--                                        data-placement="top" title=" Exportar registros a Xls">--}}
                            {{--                                    <i class="fa fa-file"></i> Excel--}}
                            {{--                                </button>--}}
                            {{--                            @endif--}}


                        </div>

                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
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

        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.View = function (id) {
            window.open("documentos/" + id, id, 'width=500, height=500');
        };


        mod.table = $('#datatable').dataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            aLengthMenu: [
                [25, 50, 100, 1000],
                [25, 50, 100, 1000]
            ],
            ajax: '{!! route('documentos.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'cpersona', title: 'CODIGO', searchable: false, visible: true, type: "num"},
                {
                    data: 'persona.nombrelegal',
                    title: 'CLIENTE',
                    name: 'persona.nombrelegal',
                    searchable: true,
                    visible: true
                },
                {data: 'ctipopersona', title: 'TIPO', searchable: false, visible: true},
                {
                    data: 'fingreso', title: 'FECHA INGRESO', searchable: true, visible: true, render: function (data) {
                        var UserDate = new Date(data);
                        return new Intl.DateTimeFormat('en-US').format(UserDate)
                    }
                },
                {
                    data: 'femision', title: 'FECHA EMISION', searchable: true, visible: true, render: function (data) {
                        var UserDate = new Date(data);
                        return new Intl.DateTimeFormat('en-US').format(UserDate)
                    }
                },
                {data: 'finscripcion', title: 'FECHA INSCRIPCION', searchable: true, visible: true},
                {
                    data: 'fcaducidad',
                    title: 'FECHA CADUCA',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if (data == null) {
                            return "N/F";
                        }

                        var UserDate = new Date(data);
                        var ToDate = new Date();
                        var color = "danger";

                        if (new Date(UserDate).getTime() <= ToDate.getTime()) {
                            color = "danger";
                        } else {
                            color = "success";
                        }

                        return "<span class='text-" + color + "'>" + new Intl.DateTimeFormat('en-US').format(UserDate) + "</span>";

                    }
                },
                {data: 'numerodocumento', title: 'NUMERO DOCUMENTO', searchable: true, visible: true},
                {data: 'notaria', title: 'NOTARIA', searchable: true, visible: true},
                {data: 'cpais', title: 'PAIS', searchable: true, visible: true},
                {
                    data: null,
                    title: 'ARCHIVO',
                    searchable: false,
                    visible: true,
                    render: function (dara, ind, row) {
                        if (row.imagen !== null) {
                            return row.imagen.tipoarchivo;
                        } else {
                            return 'S/A';
                        }
                    }
                },
                {data: 'cusuario_ingreso', title: 'USUARIO', searchable: true, visible: true},
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btnPrint = '';
                        if (row.cimagen !== null) {

                            btnPrint = '<a  href="javascript:mod.View(' + row.cimagen + ');"  class="btn btn-default txt-color-green"  data-toggle="tooltip"\n' +
                                '                    data-placement="top" title="Ver el registro seleccionado">\n' +
                                '                <i class="fa fa-print"></i> \n' +
                                '            </a>\n';
                        }

                        return '<div class="btn-group">' + btnPrint + '</div>';
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-4'f><'col-sm-4 col-xs-4 text-right'l><'col-sm-4 col-xs-4 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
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

            }

        });

    };
    pagefunction();


</script>
