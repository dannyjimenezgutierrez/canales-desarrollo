<div class="navbar">
    <div class="container-fluid">

        <button class="btn navbar-btn btn-default" onclick="mod.Add()">
            <i class="fa fa-plus-square" aria-hidden="true"></i>
            Crear nueva cartera
        </button>

    </div>

</div>


<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

        <!-- Widget ID (each widget will need unique ID)-->
        <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
             data-widget-editbutton="false"
             data-widget-colorbutton="false"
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
                <h2>Listado de clientes</h2>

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

<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
        // pagefunction
    var pagefunction = function () {


            mod.Add = function () {
                mod.modal.modal({backdrop: 'static', keyboard: false});
                mod.modal.modal("show");
                loadURL("{!! route('carteras.create') !!}", mod.modal_content);
            }

            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('carteras.records') !!}',
                order: [[1, 'desc']],
                columns: [
                    {title: 'NUMERO', name: 'car_inumero', data: 'car_inumero'},
                    {title: 'CLIENTE COMPASS', name: 'car_cb_cliente', data: 'car_cb_cliente'},
                    {title: 'CUENTA COMPASS', name: 'car_cb_cuenta', data: 'car_cb_cuenta'},
                    {title: 'CLIENTE', name: 'cliente.per_sncorto', data: 'cliente.per_sncorto', className: 'text-left'},
                    {title: 'APERTURA', name: 'car_fapertura', data: 'car_fapertura'},
                    {title: 'DIVISA', name: 'car_sdiv_base', data: 'car_sdiv_base'},
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        visible: false,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            // btn1 = '<a  href="javascript:mod.porfolio(' + row.cpersona + ');" class="btn btn-info">\n' +
                            //     '                <i class="fa fa-search-plus"></i> Detalles ' +
                            //     '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
                        }
                    }
                ],
                "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                    "t" +
                    "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
                "buttons": [
                    {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                    // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                    {
                        extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
                        }
                    },
                    {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                    {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
                    {extend: 'colvis', className: 'btn btn-default', text: '<i class="fa fa-list"></i> Ver'},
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
