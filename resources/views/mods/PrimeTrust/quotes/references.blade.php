<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">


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
                        <h2>Diccionario</h2>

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

                            <table id="references_datatable" class="table table-striped table-bordered table-hover" width="100%">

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

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>

<script>
    pageSetUp();

    var pagefunction = function () {

        mod.withdraw = function(id){
            loadURL("{!! route('Prime_trust.quotes.references_withdraw_view') !!}/"+id, this.modal_content);
        }

        mod.table = $('#references_datatable').DataTable({
            // processing: true,
            // serverSide: true,
            responsive: true,
            // fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.quotes.references_records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    title: 'Referencia',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'created_at',
                    title: 'Fecha Creacion',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'label',
                    title: 'Dirección(Address Wallet)',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'wallet_address',
                    title: 'Wallet',
                    searchable: true,
                    visible: true
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    visible: true,
                    render:function(data,type,row){
                        var btn = '';
                        if (data.transfer_direction == 'outgoing')
                            btn += '<button class="btn btn-primary btn-icon waves-effect waves-themed text-white" onclick="mod.withdraw(\'' + data.id + '\');" > <i class="fa fa-money"></i> Transferir (Externo)</button>'

                        return '<div class="btn-group">' + btn + '</div>'
                    }
                },
                {
                    data: 'transfer_direction',
                    title: 'Dirección',
                    searchable: false,
                    visible: true
                },
                {
                    data: 'asset_transfer_type',
                    title: 'Moneda',
                    searchable: false,
                    visible: true
                },
                {
                    data: 'contact.name',
                    title: 'Nombre del Contacto',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'contact.account_number',
                    title: 'Numero de cuenta',
                    searchable: true,
                    visible: true
                }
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
            ]
        });
    }

    pagefunction();
</script>
