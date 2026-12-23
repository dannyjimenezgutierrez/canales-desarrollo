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
                    <h2>Export to PDF / Excel</h2>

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


<script>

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
            loadURL("{!! route('User.create')!!}", this.modal_content);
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
                loadURL("User/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("User/" + data[0].id + "/edit", this.modal_content);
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
                window.open("User/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("User/pdf/" + data[0].id, '', '');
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
            window.open("User/pdfall", '', '');
        };
        @endif

        @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("User/xls", '', '');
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
                            url: "{!! route('User.destroy',['']) !!}/" + id,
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
                                url: "{!! route('User.destroy',['']) !!}/" + data[0].id,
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

            mod.Notificar = function (id) {
            if (id) {
                $.post('{!! route('User.notificar') !!}', {id: id}, function (resul) {
                    $.smallBox({
                        title: "Eliminado",
                        content: "<i class='fa fa-clock-o'></i> <i>Usuario notificado</i>",
                        color: "#659265",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });

                });
            }
        };

        mod.Relacion = function (id) {
            if (id) {
                loadURL('{!! route('User.relacion') !!}?id=' + id, $("#appContent"));
            }
        };

        mod.RecuperarMfa = function (id) {
            if (id) {
                this.modal.modal("show");
                loadURL("User/" + id + "/mfa-recuperacion", this.modal_content);
            }
        };


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            ajax: '{!! route('User.records') !!}',
            "order": [[1, 'asc']],
            columns: [
                {data: 'id', title: 'id', searchable: false, visible: false, type: "num"},
                {data: 'nombre', title: 'Nombre', searchable: true, visible: true},
                {data: 'apellido', title: 'Apellido', searchable: true, visible: true},
                {data: 'email',name:'email',  title: 'Email', searchable: true, visible: true},
                {
                    data: 'alerta_login',
                    title: 'Alerta de ingreso',
                    searchable: false,
                    visible: true,
                    className: 'text-center',
                    render: function (data) {
                        return data ? 'Sí' : 'No';
                    }
                },
                {
                    data: 'bloqueado_at',
                    title: 'Bloqueado',
                    searchable: false,
                    visible: true,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (!data) {
                            return 'No';
                        }
                        if (row.bloqueo_origen === 'verificacion') {
                            return 'Sí, verificación';
                        }
                        if (row.bloqueo_origen === 'acceso') {
                            return 'Sí, clave';
                        }
                        return 'Sí';
                    }
                },
                {
                    data: null,
                    title: '',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn = "";
                        btn += '<a  href="javascript:mod.Relacion(' + data.id + ');"  class="txt-color-green btn btn-default btn-sm" >\n' +
                            '                <i class="fa fa-list "></i> Grupo de usuario\n' +
                            '            </a>\n';
                        btn += '<a  href="javascript:mod.Notificar(' + data.id + ');"  class="txt-color-blueDark btn btn-default btn-sm" >\n' +
                            '                <i class="fa fa-envelope"></i> Notificar\n' +
                            '            </a>\n';
                        btn += '<a href="javascript:mod.RecuperarMfa(' + data.id + ');" class="txt-color-red btn btn-default btn-sm"><i class="fa fa-phone"></i> Recuperar verificación</a>';
                        btn += '<a  href="javascript:mod.Edit(' + data.id + ');"  class="txt-color-blueDark btn btn-default btn-sm" >\n' +
                            '                <i class="fa fa-pencil"></i> Modificar\n' +
                            '            </a>\n';

                        return '<div class="btn-group">' + btn + '</div>';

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
                {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i>'}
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
                        return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('User.qedit') !!}" data-url="{!! route('User.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';
                    },
                    "targets": [1, 2, 3]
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
