<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!}
        </h1>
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
                 data-widget-sortable="false">

                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>Solicitudes de transferencias</h2>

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

                        <table id="transf_datatable" class="table table-striped table-bordered table-hover" width="100%">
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
        modal_content: $("#remoteModal .modal-content"),
    };
    // pagefunction
    var pagefunction = function(){

        function formatMoney(amount, decimalCount = 8, decimal = ".", thousands = ",") {
            try {
                decimalCount = Math.abs(decimalCount);
                decimalCount = isNaN(decimalCount) ? 2 : decimalCount;

                const negativeSign = amount < 0 ? "-" : "";

                let i = parseInt(amount = Math.abs(Number(amount) || 0).toFixed(decimalCount)).toString();
                let j = (i.length > 3) ? i.length % 3 : 0;

                return negativeSign + (j ? i.substr(0, j) + thousands : '') + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thousands) + (decimalCount ? decimal + Math.abs(amount - i).toFixed(decimalCount).slice(2) : "");
            } catch (e) {
            }
        }

        mod.table = $('#transf_datatable').DataTable({
            // processing: true,
            serverSide: true,
            responsive: true,
            // fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.quotes.records') !!}',
            columns: [
                {
                    data: 'ref',
                    title: 'Referencia',
                    searchable: true,
                    visible: true,
                    render:function (data){
                        return 'PTA' + data
                    }
                },
                {
                    data: 'created_at',
                    title: 'Fecha Creación',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'contacto.name',
                    title: 'Contacto',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'contacto.account_number',
                    title: 'Número de cuenta',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'trades.transaction_type',
                    title: 'Tipo de Trade',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if(data == 'c'){
                            return 'COMPRA';
                        }else{
                            return 'VENTA';
                        }
                    }
                },
                {
                    data: 'trades.amount_usd',
                    title: 'Monto Total USD',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        return formatMoney(data,2);
                    }
                },
                {
                    data: 'trades.amount',
                    title: 'Monto Asset',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        return formatMoney(data);
                    }
                },
                {
                    data: 'trades.type',
                    title: 'Asset',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'trades.status',
                    title: 'Estatus',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        switch (data) {
                            case 'confirmacion' :
                                return '<span class="label bg-color-yellow"> CONFIRMACION</span>';
                                break;
                            case 'pending' :
                                return '<span class="label bg-color-blue"> PENDIENTE</span>';
                                break;
                            case 'settled' :
                                return '<span class="label bg-color-greenLight"> EJECUTADA</span>';
                                break;
                            case 'DENEGADO' :
                                return '<span class="label bg-color-red"> DENEGADA</span>';
                                break;
                            case 'executed_pending_settlement' :
                                return '<span class="label bg-color-blue"> LIQUIDACION PENDIENTE</span>';
                                break;

                        }

                    }
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    //     exportOptions: {
                    //         columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 21, 22, 23, 24, 25]
                }
                // },
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                // {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
                // {extend: 'colvis', className: 'btn btn-default', text: '<i class="fa fa-list"></i> Ver'},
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
                    {{--"render": function (data, type, row, meta) {--}}
                    {{--    var titulo = $(mod.table.column(meta.col).header()).text();--}}
                    {{--    return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('transferencias.qedit') !!}" data-url="{!! route('transferencias.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                    {{--},--}}
                    {{--"targets": "_all"--}}
                },

                {
                    "className": "text-center", "targets": "_all"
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


    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);


</script>
