<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!}
        </h1>
    </div>

</div>


<div class="navbar">
    <div class="container-fluid">

        @if($privileges['add'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.add();" data-toggle="tooltip"
                    data-placement="top" title="agregar un registro">
                <i class="fa fa-plus-circle"></i> Agregar Registro
            </button>
        @endif

        <button class="btn btn-default navbar-btn" onclick="mod.getConsulta();" data-toggle="tooltip"
                data-placement="top" title="ver todos los precios">
            <i class="fa fa-search"></i> {{ __('Consulta ISIN') }}
        </button>

        <button class="btn btn-default navbar-btn" onclick="mod.getPrecios();" data-toggle="tooltip"
                data-placement="top" title="ver todos los precios">
            <i class="fa fa-file-pdf-o"></i> {{ __('Actualización de precios') }}
        </button>

        <button class="btn btn-default navbar-btn" onclick="mod.getInforme();" data-toggle="tooltip"
                data-placement="top">
            <i class="fa fa-file-excel-o"></i> Informe excel 1
        </button>

        @if($privileges['edit'] == true)
            {{--<button class="btn btn-default navbar-btn" onclick="mod.edit();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="modificar un registro">--}}
            {{--<i class="fa fa-edit"></i> modificar--}}
            {{--</button>--}}
        @endif
        @if($privileges['delete'] == true)
            {{--<button class="btn btn-default navbar-btn" onclick="mod.delete();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="borrar registro">--}}
            {{--<i class="fa fa-ban"></i> borrar--}}
            {{--</button>--}}
        @endif
        @if($privileges['pdf'] == true)
            {{--<button class="btn btn-default navbar-btn" onclick="mod.pdf();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="ver el registro seleccionado">--}}
            {{--<i class="fa fa-file-pdf-o"></i> ver--}}
            {{--</button>--}}
        @endif
        @if($privileges['pdfall'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.pdfall();" data-toggle="tooltip"
                    data-placement="top" title="ver todos los registros">
                <i class="fa fa-file-pdf-o"></i> ver todos
            </button>
        @endif
        @if($privileges['xls'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.xls();" data-toggle="tooltip"
                    data-placement="top" title=" exportar registros a xls">
                <i class="fa fa-file"></i> excel
            </button>
        @endif

        <form class="navbar-form navbar-right">
            <div class="form-group">
                <div class="input-group">
                    <input type="text" autocomplete="off" id="txtDesde" value=""
                           class="form-control datepicker">
                    <span class="input-group-addon"><i class="fa fa-ca-lendar"></i></span>
                </div>
            </div>
            <button type="button" onclick="mod.buscar()" class="btn btn-default"> Buscar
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
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-collapsed="false"
                 data-widget-sortable="false"
            >
                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>@if(isset($description)) <span> {!! $description !!}</span>@endif</h2>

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
<div class="modal fade modal-primary" id="remoteModal" role="dialog"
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


        mod.getConsulta = function () {
            this.modal.modal("show");
            loadURL("{!! route('val_tipos_valor.blpapi.view')!!}", this.modal_content);
        }


        mod.getPrecios = function () {

            this.modal.modal("show");
            loadURL("{!! route('val_tipos_valor.getPreciosView')!!}", this.modal_content);
        }


        mod.buscar = function () {

            var desde = $("#txtDesde").val();
            mod.datatable_detalle.ajax.url('{!! route('val_tipos_valor.records') !!}?fecha=' + desde).load();

        }

        mod.getInforme = function () {

            var desde = $("#txtDesde").val();
            window.open('{!! route('val_tipos_valor.xls') !!}?fecha=' + desde);

        }


        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.add = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('val_tipos_valor.create')!!}", this.modal_content);
        };

        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Edit = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("val_tipos_valor/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("val_tipos_valor/" + data[0].id + "/edit", this.modal_content);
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
        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Update = function (isin) {

            if (isin != null) {
                $.SmartMessageBox({
                    title: "Actualizar",
                    content: "¿Desea actualizar el precio de ISIN: " + isin + " ?",
                    buttons: '[No][Si]'
                }, function (ButtonPressed) {
                    if (ButtonPressed === "Si") {

                        $.ajax({
                            url: "val_tipos_valor/update/" + isin,
                            method: 'POST',
                            success: function () {
                                $.smallBox({
                                    title: "Eliminado",
                                    content: "<i class='fa fa-clock-o'></i> <i>Registro Actualizado...</i>",
                                    color: "#659265",
                                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                                mod.table.ajax.reload();
                            }
                        });
                    }
                });
            }
        }

        @if($privileges['pdf'] == true)
        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.Pdf = function (id) {
            if (id != null) {
                window.open("val_tipos_valor/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("val_tipos_valor/pdf/" + data[0].id, '', '');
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
            window.open("val_tipos_valor/pdfall", '', '');
        };
        @endif

        @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("val_tipos_valor/xls", '', '');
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
                            url: "{!! route('val_tipos_valor.destroy',['']) !!}/" + id,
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
                                url: "{!! route('val_tipos_valor.destroy',['']) !!}/" + data[0].id,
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
                        content: "<i class='fa faclock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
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
            select: true,
            responsive: true,
            ajax: '{!! route('val_tipos_valor.records') !!}',
            "aLengthMenu": [[10, 50, 75, -1], [10, 50, 75, "All"]],
            "iDisplayLength": 10,
            order: [[0, 'desc'], [1, 'desc']],
            columns: [
                {data: 'id', title: 'Id', visible: false},
                {
                    data: 'val_ctipo', title: 'Tipo', render: function (data) {
                        switch (data) {
                            case '01':
                                return 'Acciones';
                                break;
                            case '11':
                                return 'Bonos';
                                break;
                            case 'OR':
                            case 'MO':
                            case 'T1':
                                return 'Indicadores';
                            default:
                                return data;
                                break;
                        }
                    }
                },
                {data: 'val_scodigo', title: 'Código'},
                {data: 'val_isin', title: 'ISIN'},
                {data: 'val_stipo_val', title: 'Tipo'},
                {data: 'val_sdescripcion', title: 'Descripción', className: 'text-left'},
                {
                    data: 'vrf_femision', title: 'Fecha de Emisión',
                    render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'vrf_fvencimiento', title: 'Fecha de Vencimiento',
                    render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'vrf_famort1', title: 'Amortización Inicial',
                    render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'vrf_fcupon1', title: 'Cupón Inicial:',
                    render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'val_ult_precio',
                    title: 'Precio actual',
                    className: 'text-right',
                    render: $.fn.dataTable.render.number(',', '.', 2, '')
                },
                {
                    data: 'val_ult_fecha', title: 'F. Precio actual', render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: null,
                    visible: true,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn = "";

                        btn += '<a  href="javascript:mod.Edit(' + data.id + ');" class="btn btn-default" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-pencil"></i>\n' +
                            '            </a>';

                        btn += '<a  href="javascript:mod.Delete(' + data.id + ');" class="btn btn-danger" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Eliminar un registro">\n' +
                            '                <i class="fa fa-times"></i>\n' +
                            '            </a>';

                        btn += '<a  href="javascript:mod.Update(\'' + row.val_isin + '\');" class="btn btn-success" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Actualizar precio">\n' +
                            '                <i class="fa fa-refresh"></i>\n' +
                            '            </a>';

                        return '<div class="btn-group">' + btn + '</div>';
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-xs-12 col-md-4'f><'col-md-4 text-center'l><'col-md-4 col-xs-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> CSV'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Excel'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> PDF'},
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
                {{--{--}}
                {{--"render": function (data, type, row, meta) {--}}
                {{--var titulo = $(mod.table.column(meta.col).header()).text();--}}
                {{--return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('Sysapps.qedit') !!}" data-url="{!! route('Sysapps.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                {{--},--}}
                {{--"targets": [2, 3, 4]--}}
                {{--},--}}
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
                 */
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

    // load related plugins
    pagefunction();


</script>
