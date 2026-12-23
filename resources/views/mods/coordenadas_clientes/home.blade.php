<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

        <!-- Widget ID (each widget will need unique ID)-->
        <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
             data-widget-editbutton="false"
             data-widget-colorbutton="false"
             data-widget-togglebutton="false"
             data-widget-deletebutton="false">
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
                <h2>{!! $description !!}</h2>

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


<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
        // pagefunction
    var pagefunction = function () {

            mod.goto = function (url) {
                $("nav a[href='" + url + "']").trigger('click');
            };

            mod.Relacion = function (id) {
                if (id) {
                    loadURL('{!! route('coordcli.relacion') !!}?id=' + id, mod.frmPpal);
                }
            };

            mod.PDF = function (id) {
                if (id) {
                    window.open('{!! route('coordcli.pdf') !!}?id=' + id);
                }
            };

            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('coordcli.records') !!}',
                order: [[0, 'asc']],
                "autoWidth": true,
                "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
                "buttons": [
                    // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                    // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                    {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
                    // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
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
                columns: [
                    {data: 'acceso_cod', title: 'Codigo', searchable: false, visible: false, type: "num"},
                    {data: 'acceso_nombres', title: 'Nombre', searchable: true, visible: true},
                    {data: 'acceso_login', title: 'Login', searchable: true, visible: true},
                    {data: 'acceso_email', title: 'Email', searchable: true, visible: true},
                    {data: 'acceso_cod_cli', title: 'Cod. Compass', searchable: true, visible: true},
                    {data: 'acceso_cta', title: 'Cuenta Ppal', searchable: true, visible: true},
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        className: "text-right",
                        render: function (data, type, row) {
                            var btn = "";

                            btn += '<a  href="javascript:mod.PDF(' + data.acceso_cod + ');"  class="txt-color-red btn btn-default btn-sm" >\n' +
                                '                <i class="fa fa-file-pdf-o "></i> ver PDf\n' +
                                '            </a>\n';
                            btn += '<a  href="javascript:mod.Relacion(' + data.acceso_cod + ');"  class="txt-color-green btn btn-default btn-sm" >\n' +
                                '                <i class="fa fa-list "></i> Coordenadas\n' +
                                '            </a>\n';

                            return '<div class="btn-group">' + btn + '</div>';
                        }
                    }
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


        };

    pagefunction();

</script>
