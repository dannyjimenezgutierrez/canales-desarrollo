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
                <h2>Clientes</h2>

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

                            {{--<button class="btn btn-default">--}}
                            {{--E-Banking--}}
                            {{--</button>--}}

                            <button class="btn btn-default"
                                    onclick="mod.goto('{!! route('saldos.index', [], false) !!}')">
                                Saldos
                            </button>

                            <button class="btn btn-default"
                                    onclick="mod.nav('{!! route('core.campana_correo', [], false) !!}')">
                                <i class="fa fa-envelope"></i> Campaña por correo
                            </button>

                            {{--<button class="btn btn-default">--}}
                            {{--Historico--}}
                            {{--</button>--}}

                            {{--<button class="btn btn-default">--}}
                            {{--Coordenadas--}}
                            {{--</button>--}}

                        </div>

                    </div>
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

            mod.porfolio = function (id) {
                loadURL('{!! route('core.view.detail', []) !!}/' + id, mod.frmPpal);
            };

            var responsiveHelper_dt_basic = undefined;
            var responsiveHelper_datatable_fixed_column = undefined;
            var responsiveHelper_datatable_col_reorder = undefined;
            var responsiveHelper_datatable_tabletools = undefined;

            var breakpointDefinition = {
                tablet: 1024,
                phone: 480
            };


            mod.goto = function (url) {

                $("nav a[href='" + url + "']").trigger('click');

            }


            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('clientes.records') !!}',
                order: [[3, 'asc']],
                columns: [

                    //CPERSONA, FDESDE, CTIPOPERSONA, NOMBRELEGAL, NOMBREPREFERIDO, CPAIS, CIDIOMA, IDENTIFICACION, CTIPOIDENTIFICACION, EXONERADOIMPUESTO
                    {data: 'cpersona', title: 'Codigo de cliente'},
                    {data: 'ctipopersona', title: 'Tipo de cliente'},
                    {data: 'fdesde', title: 'fecha de inicio', render: $.fn.dataTable.render.moment('Do MMM YYYY')},
                    {data: 'nombrelegal', title: 'Nombre Legal', className: 'text-left'},
                    {data: 'identificacion', title: 'Identificación'},
                    {data: 'ctipoidentificacion', title: 'Tipo de identificación'},
                    {data: 'cpais', title: 'Pais'},
                    {data: 'cidioma', title: 'Idioma'},
                    {
                        data: 'exoneradoimpuesto', title: 'Exonerado de impuestos',
                        render: function (data, type, row) {
                            if (data == 1) {
                                return '<i class="fa fa-check-circle-o fa-2x txt-color-green" aria-hidden="true"></i>';
                            } else {
                                return '<i class="fa fa-circle-o fa-2x txt-color-red" aria-hidden="true"></i>';
                            }
                        }
                    },
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        visible:false,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            btn1 = '<a  href="javascript:mod.porfolio(' + row.cpersona + ');" class="btn btn-info">\n' +
                                '                <i class="fa fa-search-plus"></i> Detalles ' +
                                '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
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
                    {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i>'},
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
