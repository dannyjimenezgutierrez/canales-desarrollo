<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span>
                </span>@endif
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


<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-success" onclick="mod.add()">
            NUEVA OPERACION
        </button>
        <button class="btn navbar-btn btn-success" onclick="mod.print()">
            INFORME DE OPERACIONES
        </button>
    </div>
</div>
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

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
    var mod = {
        modal: $("#remoteModal").modal({show: false, backdrop: 'static', keyboard: true}),
        modal_content: $("#remoteModal .modal-content"),
    };
    // pagefunction
    var pagefunction = function () {

        mod.add = function () {

            this.modal.modal("show");
            loadURL("{!! route('valoresoperaciones.create')!!}", this.modal_content);
        };

        mod.print = function () {

            this.modal.modal("show");
            loadURL("{!! route('valoresoperaciones.informe_view')!!}", this.modal_content);
        };

        mod.Pdf_1 = function (id) {
            var url = '{!! route('valoresoperaciones.pdf_1', [''], false) !!}/' + id;
            window.open(url);
        };

        mod.Pdf_2 = function (id) {
            var url = '{!! route('valoresoperaciones.pdf_2', [''], false) !!}/' + id;
            window.open(url);
        };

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
                            url: "{!! route('valoresoperaciones.destroy',['']) !!}/" + id,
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
                                url: "{!! route('valoresoperaciones.destroy',['']) !!}/" + data[0].id,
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
            ajax: '{!! route('valoresoperaciones.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'opv_inumop', name: 'val_operacion.opv_inumop', title: 'Código'},
                {data: 'opv_snumopm', name: 'val_operacion.opv_snumopm', title: 'Operación Mercado'},
                {
                    data: 'opv_fvalor',
                    name: 'val_operacion.opv_fvalor',
                    title: 'Fecha Valor',
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY'),
                },
                {data: 'per_custodio', name: 'custodio.per_sncorto', title: 'Custodio'},
                {data: 'per_sncorto_vendedor', name: 'vendedor.per_sncorto', title: 'Vende'},
                {data: 'per_sncorto_comprador', name: 'comprador.per_sncorto', title: 'Compra'},
                {data: 'opv_svalor', name: 'val_operacion.opv_svalor', title: 'C Valor'},
                {data: 'val_sdescripcion', name: 'valor.val_sdescripcion', title: 'Valor'},
                {
                    data: 'opv_dcantidad', name: 'val_operacion.opv_dcantidad', title: 'Cantidad',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: 'opv_dprecio', name: 'val_operacion.opv_dprecio', title: 'Precio', className: 'text-right',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },

                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-right",
                    render: function (data, type, row) {


                        var btn = "";

                        btn += '<button class="btn btn-info btn-sm" onclick="mod.Pdf_1(\'' + row.opv_inumop + '\');" data-toggle="tooltip" data-placement="top" title="Ver el registro seleccionado">' +
                            ' <i class="fa fa-file-pdf-o"></i>' +
                            ' </button>\n';

                        btn += '<button class="btn btn-primary btn-sm" onclick="mod.Pdf_2(\'' + row.opv_inumop + '\');" data-toggle="tooltip" data-placement="top" title="Ver el registro seleccionado">' +
                            ' <i class="fa fa-file-pdf-o"></i>' +
                            ' </button>\n';

                        btn += '<button class="btn btn-danger btn-sm" onclick="mod.Delete(\'' + row.opv_inumop + '\');" data-toggle="tooltip" data-placement="top" title="Eliminar el registro seleccionado">' +
                            ' <i class="fa fa-times"></i>' +
                            ' </button>\n';

                        return '<div class="btn-group">' + btn + '</div>';

                    }
                }
            ],
            "initComplete": function () {
                pageSetUp();
            },
            "sDom": "<'dt-toolbar'<'col-md-3  text-right'f><'col-md-3 text-center'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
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
