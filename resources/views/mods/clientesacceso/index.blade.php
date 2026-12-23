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
                    <h2>Acceso De Clientes</h2>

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


                        <table id="datatable" class="table table-condensed table-bordered" width="100%">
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
        modal_content: $("#remoteModal .modal-content")
    };
    // pagefunction
    var pagefunction = function () {


        @if($privileges['add'] == true)
        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.Add = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('clientesacceso.create')!!}", this.modal_content);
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
                loadURL("clientesacceso/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("clientesacceso/" + data[0].id + "/edit", this.modal_content);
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

        @if($privileges['send'] == true)
        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Send = function (id) {
            if (id != null) {

                $.SmartMessageBox({
                    title: "Cambio de clave",
                    content: "¿Desea realizar el cambio de clave para el usuario seleccinado?",
                    buttons: '[No][Si]'
                }, function (ButtonPressed) {
                    if (ButtonPressed === "Si") {
                        $.post('{!! route('clientesacceso.enviarInformacion') !!}', {
                            'codigo': id
                        }, function (resp) {
                            if (resp.ok) {

                                $.smallBox({
                                    title: "Información",
                                    content: "<i class='fa fa-clock-o'></i> <i>La informacion ha sido enviada con exito Nueva clave de usuario: " + resp.clave + "...</i>",
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                            }
                        })
                    }

                });

            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    if (confirm('Desea enviar la informacion al usuario')) {
                        $.post('{!! route('clientesacceso.enviarInformacion') !!}', {
                            'codigo': data[0].id
                        }, function (resp) {
                            if (resp.ok) {

                                $.smallBox({
                                    title: "Información",
                                    content: "<i class='fa fa-clock-o'></i> <i>La informacion ha sido enviada con exito Nueva clave de usuario: " + resp.clave + "...</i>",
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                            }
                        })
                    }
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
                window.open("clientesacceso/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("clientesacceso/pdf/" + data[0].id, '', '');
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
            window.open("clientesacceso/pdfall", '', '');
        };
        @endif

        @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("clientesacceso/xls", '', '');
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
                            url: "{!! route('clientesacceso.destroy',['']) !!}/" + id,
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
                                url: "{!! route('clientesacceso.destroy',['']) !!}/" + data[0].id,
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


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            ajax: '{!! route('clientesacceso.records') !!}',
            order: [[0, 'asc']],
            columns: [
                {data: 'acceso_cod_cli', title: 'Codigo banco', searchable: true},
                {data: 'acceso_nombres', title: 'Nombre', searchable: true},
                {data: 'acceso_login', title: 'Login', searchable: true},
                {data: 'acceso_email', title: 'Email', searchable: true},
                {
                    data: 'acceso_tipo_usuario', title: 'Tipo de Usuario', searchable: true,
                    render: function (data) {

                        var r = "";
                        switch (data) {

                            case null:
                                return "<span class='label bg-color-yellow'> Nulo</span>";
                            case "1":
                            case 1:
                                return "<span class='label label-info'>Master</span>";
                            case "2":
                            case 2:
                                return "<span class='label label-success'> Autorizador</span>";
                            case "3":
                            case 3:
                                return "<span class='label label-primary'> Administrador</span>";
                            case "4":
                            case 4:
                                return "<span class='label bg-color-yellow'> Consultor</span>";

                        }
                        return '<span class="label label-danger"> ' + data + '</span>';
                    }
                },
                {data: 'acceso_stat', title: 'Activo', searchable: true, className: 'text-center', render: status_icon},
                {
                    data: 'acceso_newpwd',
                    title: 'Cambio de Clave',
                    searchable: true,
                    className: 'text-center',
                    render: status_icon
                },
                {data: 'acceso_cta', title: 'Cta Ppal.', searchable: true},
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
                            btnEdit = '<a  href="javascript:mod.Edit(' + data.acceso_cod + ');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-pencil"></i>\n' +
                            '            </a>';
                        @endif

                            @if($privileges['send'] == true)
                            btnDelete = '<a href="javascript:mod.Send(' + data.acceso_cod + ');" class="btn btn-default txt-color-red" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Enviar informacion">\n' +
                            '                <i class="fa fa-envelope"></i> \n' +
                            '            </a>\n';
                        @endif
                            @if($privileges['pdf'] == true)
                            btnPrint = '<a  href="javascript:mod.Pdf(' + data.acceso_cod + ');"  class="btn btn-default txt-color-green"  data-toggle="tooltip"\n' +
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
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
                // {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i>'},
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
