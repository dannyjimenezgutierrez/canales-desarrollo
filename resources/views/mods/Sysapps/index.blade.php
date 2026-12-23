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
                 data-widget-sortable="false"
            >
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

                            <div class="btn-group">

                                @if($privileges['add'] == true)
                                    <button class="btn btn-default navbar-btn" onclick="mod.Add();"
                                            data-toggle="tooltip"
                                            data-placement="top" title="Agregar un registro">
                                        <i class="fa fa-plus-circle"></i> Agregar
                                    </button>
                                @endif
                                @if($privileges['add'] == true)
                                    <button class="btn btn-default navbar-btn" onclick="mod.MkApp();"
                                            data-toggle="tooltip"
                                            data-placement="top" title="Agregar un registro">
                                        <i class="fa fa-plus-circle"></i> Crear app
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
                                    <button class="btn btn-default navbar-btn" onclick="mod.PdfAll();"
                                            data-toggle="tooltip"
                                            data-placement="top" title="Ver Todos los registros">
                                        <i class="fa fa-file-pdf-o"></i> Ver Todos
                                    </button>
                                @endif
                                @if($privileges['xls'] == true)
                                    <button class="btn btn-default navbar-btn" onclick="mod.Xls();"
                                            data-toggle="tooltip"
                                            data-placement="top" title=" Exportar registros a Xls">
                                        <i class="fa fa-file"></i> Excel
                                    </button>
                                @endif

                            </div>

                        </div>
                        <table id="datatable" class="table" width="100%">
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

        var responsiveHelper_dt_basic = undefined;
        var responsiveHelper_datatable_fixed_column = undefined;
        var responsiveHelper_datatable_col_reorder = undefined;
        var responsiveHelper_datatable_tabletools = undefined;

        var breakpointDefinition = {
            tablet: 1024,
            phone: 480
        };


        @if($privileges['add'] == true)
        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.Add = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('Sysapps.create')!!}?t=1", this.modal_content);
        };
        @endif
        @if($privileges['add'] == true)
        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.MkApp = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('Sysapps.create')!!}?t=2", this.modal_content);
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
                loadURL("Sysapps/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("Sysapps/" + data[0].id + "/edit", this.modal_content);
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

        @if($privileges['pdf'] == true)
        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.Pdf = function (id) {
            if (id != null) {
                window.open("Sysapps/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("Sysapps/pdf/" + data[0].id, '', '');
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
            window.open("Sysapps/pdfall", '', '');
        };
        @endif

        @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("Sysapps/xls", '', '');
        };
        @endif

        @if($privileges['delete'] == true)
        /**
         * Funcion para eliminar un registro de la tabla
         * @param id
         */
        mod.Delete = function (id) {
            if (id != null) {
                $.SmartMessageBox({
                    title: "Eliminar",
                    content: "¿Desea eliminar el registro seleccionado?",
                    buttons: '[No][Si]'
                }, function (ButtonPressed) {
                    if (ButtonPressed === "Si") {

                        $.ajax({
                            url: "{!! route('Sysapps.destroy',['']) !!}/" + id,
                            method: 'DELETE',
                            success: function () {
                                $.smallBox({
                                    title: "Eliminado",
                                    content: "<i class='fa fa-clock-o'></i> <i>Registro eliminado...</i>",
                                    color: "#659265",
                                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                    timeout: 4000
                                });

                                mod.table.ajax.reload();
                            }
                        });


                    }

                });

            } else {
                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    $.SmartMessageBox({
                        title: "Eliminar",
                        content: "¿Desea eliminar el registro seleccionado?",
                        buttons: '[No][Si]'
                    }, function (ButtonPressed) {
                        if (ButtonPressed === "Si") {

                            $.ajax({
                                url: "{!! route('Sysapps.destroy',['']) !!}/" + data[0].id,
                                method: 'DELETE',
                                success: function () {
                                    $.smallBox({
                                        title: "Eliminado",
                                        content: "<i class='fa fa-clock-o'></i> <i>Registro eliminado...</i>",
                                        color: "#659265",
                                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                        timeout: 4000
                                    });

                                    mod.table.ajax.reload();
                                }
                            });


                        }

                    });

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


            mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            ajax: '{!! route('Sysapps.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'id', name: 'sys_apps.id', title: 'id', searchable: false, visible: false, type: "num"},
                {
                    data: 'area_nombre',
                    name: 'sys_area.nombre',
                    title: 'Grupo',
                    searchable: true,
                    visible: true,
                    type: "num",
                    className: 'text-left'
                },
                {data: 'nombre', name: 'sys_apps.nombre', title: 'Nombre', searchable: true, visible: true,  className: 'text-left'},
                {
                    data: 'descripcion',
                    name: 'sys_apps.descripcion',
                    title: 'Descripcion',
                    searchable: true,
                    visible: false,
                    className: 'text-left'

                },
                {
                    data: 'status', name: 'sys_apps.status', title: 'Status', searchable: true, visible: true,
                    render: function (data) {
                        return (data == 1) ? '<i class="fa fa-check txt-color-greenDark"></i>' : '<i class="fa fa-ban txt-color-red"></i>';
                    }
                },
                {
                    data: 'icon',
                    name: 'sys_apps.icon',
                    title: 'Icon',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        return '<i class="fa ' + data + '"></i>';
                    }
                },
                {
                    data: 'version',
                    name: 'sys_apps.version',
                    title: 'Version',
                    searchable: true,
                    visible: true,
                    type: "num"
                },
                {data: 'route', name: 'sys_apps.route', title: 'Route', searchable: true, visible: true},
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btnEdit = "";
                        var btnDelete = "";
                        var btnPrint = "";

                        @if($privileges['edit'] == true)
                            btnEdit = '<a  href="javascript:mod.Edit(' + data.id + ');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-pencil"></i>\n' +
                            '            </a>';
                        @endif

                            @if($privileges['delete'] == true)
                            btnDelete = '<a href="javascript:mod.Delete(' + data.id + ');" class="btn btn-default txt-color-red" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Borrar registro">\n' +
                            '                <i class="fa fa-ban"></i> \n' +
                            '            </a>\n';
                        @endif
                            @if($privileges['pdf'] == true)
                            btnPrint = '<a  href="javascript:mod.Pdf(' + data.id + ');"  class="btn btn-default txt-color-green"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver el registro seleccionado">\n' +
                            '                <i class="fa fa-print"></i> \n' +
                            '            </a>\n';
                        @endif

                            return '<div class="btn-group">' + btnEdit + btnPrint + btnDelete + '</div>';
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
            "t" +
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: 'Copiar'},
                {extend: 'csv', className: 'btn btn-default'},
                {extend: 'excel', className: 'btn btn-default'},
                {extend: 'pdf', className: 'btn btn-default'},
                //{extend: 'print', className: 'btn btn-default', text: 'Imprimir'},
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
                    "render": function (data, type, row, meta) {
                        var titulo = $(mod.table.column(meta.col).header()).text();
                        return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('Sysapps.qedit') !!}" data-url="{!! route('Sysapps.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';
                    },
                    "targets": [2, 3, 4]
                },
            ],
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
