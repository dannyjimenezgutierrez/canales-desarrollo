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



@if($privileges['add'] == true)
    <button class="btn btn-default navbar-btn" onclick="mod.Add();" data-toggle="tooltip"
            data-placement="top" title="Agregar un registro">
        <i class="fa fa-plus-circle"></i> Agregar
    </button>
@endif
@if($privileges['edit'] == true)
    {{--<button class="btn btn-default navbar-btn" onclick="mod.Edit();" data-toggle="tooltip"--}}
    {{--data-placement="top" title="Modificar un registro">--}}
    {{--<i class="fa fa-edit"></i> Modificar--}}
    {{--</button>--}}
@endif
@if($privileges['delete'] == true)
    {{--<button class="btn btn-default navbar-btn" onclick="mod.Delete();" data-toggle="tooltip"--}}
    {{--data-placement="top" title="Borrar registro">--}}
    {{--<i class="fa fa-ban"></i> Borrar--}}
    {{--</button>--}}
@endif
@if($privileges['pdf'] == true)
    {{--<button class="btn btn-default navbar-btn" onclick="mod.Pdf();" data-toggle="tooltip"--}}
    {{--data-placement="top" title="Ver el registro seleccionado">--}}
    {{--<i class="fa fa-file-pdf-o"></i> Ver--}}
    {{--</button>--}}
@endif
@if($privileges['pdfall'] == true)
    <button class="btn btn-default navbar-btn" onclick="mod.PdfAll();" data-toggle="tooltip"
            data-placement="top" title="Ver Todos los registros">
        <i class="fa fa-file-pdf-o"></i> Ver Todos
    </button>
@endif
@if($privileges['xls'] == true)
    <button class="btn btn-default navbar-btn" onclick="mod.Xls();" data-toggle="tooltip"
            data-placement="top" title=" Exportar registros a Xls">
        <i class="fa fa-file"></i> Excel
    </button>
@endif


<!-- widget grid -->
<section id="widget-grid" class="">

    <!-- row -->
    <div class="row">

        <!-- NEW WIDGET START -->
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

            <!-- Widget ID (each widget will need unique ID)-->
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0" data-widget-editbutton="false">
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
                    <h2>Listado de aplicaciones</h2>
                    <div class="widget-body-toolbar">
                        hola
                    </div>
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

    /* DO NOT REMOVE : GLOBAL FUNCTIONS!
	 *
	 * pageSetUp(); WILL CALL THE FOLLOWING FUNCTIONS
	 *
	 * // activate tooltips
	 * $("[rel=tooltip]").tooltip();
	 *
	 * // activate popovers
	 * $("[rel=popover]").popover();
	 *
	 * // activate popovers with hover states
	 * $("[rel=popover-hover]").popover({ trigger: "hover" });
	 *
	 * // activate inline charts
	 * runAllCharts();
	 *
	 * // setup widgets
	 * setup_widgets_desktop();
	 *
	 * // run form elements
	 * runAllForms();
	 *
	 ********************************
	 *
	 * pageSetUp() is needed whenever you load a page.
	 * It initializes and checks for all basic elements of the page
	 * and makes rendering easier.
	 *
	 */

    pageSetUp();

    /*
	 * ALL PAGE RELATED SCRIPTS CAN GO BELOW HERE
	 * eg alert("my home function");
	 *
	 * var pagefunction = function() {
	 *   ...
	 * }
	 * loadScript("js/plugin/_PLUGIN_NAME_.js", pagefunction);
	 *
	 */

    // PAGE RELATED SCRIPTS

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

        @if($privileges['add'] == true)
        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.Add = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('apps.create')!!}", this.modal_content);
        };
        @endif

        @if($privileges['edit'] == true)
        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Edit = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("apps/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("apps/" + data[0].id + "/edit", this.modal_content);
                } else {
                    swal('', 'Debe seleccionar una registro de la tabla', 'warning')
                }
            }
        };
        @endif

        @if($privileges['pdf'] == true)
        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.Pdf = function (id) {
            if (id != null) {
                window.open("apps/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("apps/pdf/" + data[0].id, '', '');
                } else {
                    swal({
                        type: 'warning',
                        text: 'Debe seleccionar una fila de la tabla'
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
                window.open("apps/pdfall", '', '');
            };
        @endif

        @if($privileges['xls'] == true)
            /**
             * Funcion para crear un informe en excel de todos los elementos de la tabla
             */
            mod.Xls = function () {
                window.open("apps/xls", '', '');
            };
        @endif

        @if($privileges['delete'] == true)
            /**
             * Funcion para eliminar un registro de la tabla
             * @param id
             */
            mod.Delete = function (id) {
                if (id != null) {
                    swal({
                        text: "¿Desea eliminar el registro seleccionado?",
                        type: 'warning',
                        showCancelButton: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        allowEnterKey: false,
                        confirmButtonText: 'Si',
                        cancelButtonText: 'No'
                    }).then(function (result) {
                        if (result) {
                            $.ajax({
                                url: "{!! route('apps.destroy',['']) !!}/" + id,
                                method: 'DELETE',
                                success: function () {
                                    mod.table.ajax.reload();
                                }
                            });
                        }
                    }, function (cancel) {

                    });
                } else {
                    var data = mod.table.rows({selected: true}).data();
                    if (data.length > 0) {

                        swal({
                            text: "¿Desea eliminar el registro seleccionado?",
                            type: 'warning',
                            showCancelButton: true,
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            allowEnterKey: false,
                            confirmButtonText: 'Si',
                            cancelButtonText: 'No'
                        }).then(function (result) {
                            if (result) {
                                $.ajax({
                                    url: "{!! route('apps.destroy',['']) !!}/" + data[0].id,
                                    method: 'DELETE',
                                    success: function () {
                                        mod.table.ajax.reload();
                                    }
                                });
                            }
                        }, function (cancel) {

                        });

                    } else {
                        swal('', 'Debe seleccionar una registro de la tabla', 'warning')
                    }
                }

            };
        @endif



        //console.log("cleared");

        /* // DOM Position key index //

			l - Length changing (dropdown)
			f - Filtering input (search)
			t - The Table! (datatable)
			i - Information (records)
			p - Pagination (paging)
			r - pRocessing
			< and > - div elements
			<"#id" and > - div with an id
			<"class" and > - div with a class
			<"#id.class" and > - div with an id and class

			Also see: http://legacy.datatables.net/usage/features
		*/

        /* BASIC ;*/
        var responsiveHelper_dt_basic = undefined;
        var responsiveHelper_datatable_fixed_column = undefined;
        var responsiveHelper_datatable_col_reorder = undefined;
        var responsiveHelper_datatable_tabletools = undefined;

        var breakpointDefinition = {
            tablet: 1024,
            phone: 480
        };
        // custom toolbar
        /**
         * Constructor del Datatable
         * @type {*|jQuery}
         */
        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            // select: true,
            ajax: '{!! route('apps.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'id', title: 'id', searchable: false, visible: false, type: "num"},
                {data: 'nombre', title: 'Nombre', searchable: true, visible: true},
                {data: 'activo', title: 'Activo', searchable: true, visible: true},
                {data: 'icono', title: 'Icono', searchable: true, visible: true},
                {data: 'textcolor', title: 'Textcolor', searchable: true, visible: true},
                {data: 'bordercolor', title: 'Bordercolor', searchable: true, visible: true},
                {data: 'backgroundcolor', title: 'Backgroundcolor', searchable: true, visible: true},
                {data: 'created_at', title: 'created_at', searchable: false, visible: false, type: "date"},
                {data: 'updated_at', title: 'updated_at', searchable: false, visible: false, type: "date"},
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-right",
                    render: function (data, type, row) {
                        var btnEdit = "";
                        var btnDelete = "";
                        var btnPrint = "";

                        @if($privileges['edit'] == true)
                            btnEdit = '<button class="btn btn-primary btn-link  btn-sm" onclick="mod.Edit(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-edit"></i>\n' +
                            '            </button>';
                        @endif

                            @if($privileges['delete'] == true)
                            btnDelete = '<button class="btn btn-danger btn-link btn-sm" onclick="mod.Delete(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Borrar registro">\n' +
                            '                <i class="fa fa-ban"></i> \n' +
                            '            </button>\n';
                        @endif
                            @if($privileges['pdf'] == true)
                            btnPrint = '<button class="btn btn-info btn-link btn-sm" onclick="mod.Pdf(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver el registro seleccionado">\n' +
                            '                <i class="fa fa-file-pdf-o"></i> \n' +
                            '            </button>\n';
                        @endif

                            return btnEdit + btnDelete + btnPrint;
                    }
                }
            ],
            "initComplete": function () {
                pageSetUp();
            },
            "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
            "t" +
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                { extend: 'copy', className: 'btn btn-default' },
                { extend: 'csv', className: 'btn btn-default' },
                { extend: 'excel', className: 'btn btn-default' },
                { extend: 'pdf', className: 'btn btn-default' },
                { extend: 'print', className: 'btn btn-default' },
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
            "preDrawCallback": function () {
                // Initialize the responsive datatables helper once.
                if (!responsiveHelper_datatable_tabletools) {
                    responsiveHelper_datatable_tabletools = new ResponsiveDatatablesHelper($('#datatable'), breakpointDefinition);
                }
            },
            "rowCallback": function (nRow) {
                responsiveHelper_datatable_tabletools.createExpandIcon(nRow);
            },
            "drawCallback": function (oSettings) {
                responsiveHelper_datatable_tabletools.respond();
            },

            "columnDefs": [
                /*
                 {
                 "render": function (data, type, row) {
                 return '<img src="/img/data/' + data + '" at="' + data + '" width="30">';
                 },
                 "targets": [0]
                 },
                 {
                 "render": function (data, type, row) {
                 var icon = 'check';
                 var color = 'green-text';
                 if (data == "") {
                 icon = 'times';
                 color = 'red-text';
                 }
                 return '<i class="fa fa-' + icon + ' ' + color + '"></i>';
                 },
                 "targets": [7]
                 },
                {"className": "text-center", "targets": [0, 1, 2, 3]},
                 */
            ],

        });

        mod.table.rows({selected: true});

    };


    // load related plugins
    loadScript("js/plugin/datatables/jquery.dataTables.min.js", function () {
        loadScript("js/plugin/datatables/dataTables.colVis.min.js", function () {
            // loadScript("js/plugin/datatables/dataTables.tableTools.min.js", function(){
            loadScript("js/plugin/datatables/dataTables.bootstrap.min.js", function () {
                loadScript("js/plugin/datatable-responsive/datatables.responsive.min.js", function () {
                    loadScript("js/plugin/datatables/buttons/js/dataTables.buttons.min.js", function () {
                        loadScript("js/plugin/datatables/buttons/js/buttons.flash.min.js", function () {
                            loadScript("js/plugin/datatables/jszip/jszip.min.js", function () {
                                loadScript("js/plugin/datatables/pdfmake/pdfmake.min.js", function () {
                                    loadScript("js/plugin/datatables/pdfmake/vfs_fonts.js", function () {
                                        loadScript("js/plugin/datatables/buttons/js/buttons.html5.min.js", function () {
                                            loadScript("js/plugin/datatables/buttons/js/buttons.print.min.js", pagefunction)
                                        })
                                    })
                                })
                            })
                        })
                    })
                })
            });
            // });
        });
    });



</script>
