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

            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('custodiaClientes.records') !!}',
                order: [[0, 'asc']],
                columns: [

                    {data: 'trv_icartera', title: 'Nro Cartera', name: 'val_transaccion.trv_icartera'},
                    {data: 'per_sncorto', title: 'Custodio', name: 'per.per_sncorto'},
                    {data: 'val_sdescripcion', title: 'Valor', name: 'val_valores.val_sdescripcion'},
                    {data: 'trv_svalor', title: 'Cod.', name: 'val_transaccion.trv_svalor'},
                    {data: 'val_isin', title: 'ISIN', name: 'val_valores.val_isin'},
                    {data: 'val_sdiv_emision', title: 'MONEDA', name: 'val_valores.val_sdiv_emision'},

                    {
                        data: 'bono_saldo',
                        name: 'bono_saldo',
                        searchable:false,
                        title: 'Saldo',
                        className: 'text-right',
                        render: function (data, t, row) {
                            if (data > 0) {
                                return '<span class="txt-color-greenDark text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                            } else {
                                return '<span class="txt-color-red text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                            }
                        }
                    },
                    {{--{--}}
                    {{--    data: null,--}}
                    {{--    title: 'Acciones',--}}
                    {{--    searchable: false,--}}
                    {{--    className: "text-center",--}}
                    {{--    render: function (data, type, row) {--}}
                    {{--        var btn1 = "";--}}

                    {{--        btn1 = '<a  href="javascript:mod.open(\'{!! route('custodiaClientes.detalle', []) !!}/' + row.cus_icuenta + '\');" class="btn btn-warning">\n' +--}}
                    {{--            '<i class="fa fa-info"></i></a>';--}}


                    {{--        return "<div class='btn-group'>" + btn1 + "</div>";--}}
                    {{--    }--}}
                    {{--}--}}
                ],
                "sDom": "<'dt-toolbar'<'col-md-4'f><'col-md-4 text-center'l><'col-md-4 text-right'B>r>" +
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
