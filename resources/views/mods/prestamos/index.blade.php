<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span>
                </span>
            @endif
        </h1>
    </div>
</div>


<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-success" onclick="mod.print()">
            Reporte Histórico
        </button>
        <button class="btn navbar-btn btn-success" onclick="mod.print2()">
            Reporte Excel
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

        mod.print = function () {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('prestamos.informe_view') !!}", this.modal_content);
        };

        mod.Pdf_1 = function (id) {
            var url = '{!! route('prestamos.pdf_1', [''], false) !!}/' + id;
            window.open(url);
        };

        mod.print2 = function () {
            window.open("{!! route('prestamos.informe_view_print_2')!!}");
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
            ajax: '{!! route('prestamos.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'numpresta', name: 'numpresta', title: 'Préstamo'},
                {data: 'identificacion', name: 'identificacion', title: 'Identificación'},
                {data: 'name', name: 'name', title: 'Nombre Legal'},
                {data: 'producto', name: 'producto', title: 'Producto'},
                {data: 'cmoneda', name: 'cmoneda', title: 'Moneda'},
                {
                    data: 'fecdesem',
                    name: 'fecdesem',
                    title: 'Fecha Desembolso',
                    render: function (data) {
                        if (data === null) {
                            return '';
                        } else {
                            return moment(data, 'YYYY-MM-DD HH:mm:ss').format('DD-MM-YYYY');
                        }
                    }
                },
                {
                    data: 'fvencimiento',
                    name: 'fvencimiento',
                    title: 'Fecha Vencimiento',
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {
                    data: 'tasa', name: 'tasa', title: 'Tasa',
                    render: function (data) {
                        return data + '%'
                    }
                },
                {data: 'plazo', name: 'plazo', title: 'Plazo'},
                {
                    data: 'monto', name: 'monto', title: 'Monto',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: 'capital', name: 'capital', title: 'capital',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: 'interes', name: 'interes', title: 'interes',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: 'fvencimiento', name: 'fvencimiento', title: 'Mora',
                    render: function (data) {
                        var fechaActual = moment();
                        var fechaPasada = moment(data, 'YYYY-MM-DD HH:mm:ss');
                        var diasPasados = fechaActual.diff(fechaPasada, 'days');
                        if (diasPasados > 0) {
                            return diasPasados
                        } else {
                            return 0
                        }
                    }
                },
                {
                    data: 'cestatuscuenta', name: 'cestatuscuenta', title: 'Estatus',
                    render: function (data) {
                        switch (data) {
                            case '001':
                                return 'SOLICITADO'
                            case '002':
                                return 'APROBADO'
                            case '003':
                                return 'ACTIVO'
                            case '004':
                                return 'VENCIDO'
                            case '005':
                                return 'CASTIGADO'
                            case '006':
                                return 'CANCELADO'
                            case '007':
                                return 'SUSPENSO'
                            case '019':
                                return 'ANULADO'
                        }

                    }
                },

                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-right",
                    render: function (data, type, row) {


                        var btn = "";

                        btn += '<button class="btn btn-info btn-sm" onclick="mod.Pdf_1(\'' + row.numpresta + '\');" data-toggle="tooltip" data-placement="top" title="Ver el registro seleccionado">' +
                            ' <i class="fa fa-file-pdf-o"></i>' +
                            ' </button>\n';

                        // btn += '<button class="btn btn-primary btn-sm" onclick="mod.Pdf_2(\'' + row.numpresta + '\');" data-toggle="tooltip" data-placement="top" title="Ver el registro seleccionado">' +
                        //     ' <i class="fa fa-file-pdf-o"></i>' +
                        //     ' </button>\n';

                        // btn += '<button class="btn btn-danger btn-sm" onclick="mod.Delete(\'' + row.opv_inumop + '\');" data-toggle="tooltip" data-placement="top" title="Eliminar el registro seleccionado">' +
                        //     ' <i class="fa fa-times"></i>' +
                        //     ' </button>\n';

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
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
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
