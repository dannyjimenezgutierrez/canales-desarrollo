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
                <h2>Listado de lientes del core</h2>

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

                        </div>

                    </div>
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

            mod.porfolio = function (id) {
                loadURL('{!! route('clientes.view.detail', []) !!}/' + id, mod.frmPpal);
            };

            var responsiveHelper_dt_basic = undefined;
            var responsiveHelper_datatable_fixed_column = undefined;
            var responsiveHelper_datatable_col_reorder = undefined;
            var responsiveHelper_datatable_tabletools = undefined;

            var breakpointDefinition = {
                tablet: 1024,
                phone: 480
            };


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
                                return '<i class="fa fa-check-circle-o txt-color-green" aria-hidden="true"></i>';
                            } else {
                                return '<i class="fa fa-circle-o  txt-color-red" aria-hidden="true"></i>';
                            }
                        }
                    },
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            btn1 = '<a  href="javascript:mod.porfolio(' + row.cpersona + ');" class="btn btn-default" data-toggle="tooltip"\n' +
                                '                    data-placement="top" title="">\n' +
                                '                <i class="fa fa-suitcase"></i> Detalles ' +
                                '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
                        }
                    },
                    {
                        data: null,
                        title: 'hola',
                        searchable: false,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            btn1 = '<a  href="javascript:mod.porfolio(' + row.cpersona + ');" class="btn btn-default" data-toggle="tooltip"\n' +
                                '                    data-placement="top" title="">\n' +
                                '                <i class="fa fa-suitcase"></i> Detalles ' +
                                '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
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
                    {extend: 'print', className: 'btn btn-default', text: 'Imprimir'},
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

    loadScript("js/plugin/x-editable/moment.min.js", loadMockJax);

    function loadMockJax() {
        loadScript("js/plugin/x-editable/jquery.mockjax.min.js", loadXeditable);
    }

    function loadXeditable() {
        loadScript("js/plugin/x-editable/x-editable.min.js", loadTypeHead);
    }

    function loadTypeHead() {
        loadScript("js/plugin/typeahead/typeahead.min.js", loadTypeaheadjs);
    }

    function loadTypeaheadjs() {

        loadScript("js/plugin/typeahead/typeaheadjs.min.js", function () {
            loadScript("js/plugin/datatables/jquery.dataTables.min.js", function () {
                loadScript("js/plugin/datatables/dataTables.colVis.min.js", function () {
                    loadScript("js/plugin/datatables/dataTables.bootstrap.min.js", function () {
                        loadScript("js/plugin/datatable-responsive/datatables.responsive.min.js", function () {
                            loadScript("js/plugin/datatables/datetime.js", function () {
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
                        })
                    });
                });
            });
        });
    }


</script>
