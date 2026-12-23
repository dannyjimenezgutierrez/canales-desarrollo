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

    var pagefunction = function () {


        mod.transactions = function (ccuenta) {
            this.modal.modal("show");
            loadURL("{!! route('saldos.view.movimientos')!!}?ccuenta=" + ccuenta, this.modal_content);
        }

        //
        // this.modal.on('hidden.bs.modal', function (e) {
        //
        //     $('#datatable_filter input').unbind();
        //     $('#datatable_filter input').bind('keyup', function (e) {
        //         if (e.keyCode == 13) {
        //             mod.table.search(this.value).draw();
        //         }
        //     });
        //
        // });

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            ajax: '{!! route('saldos.records') !!}',
            order: [[3, 'asc']],
            columns: [
                {data: 'ccuenta', name: 'tsaldos.ccuenta', title: 'Cuenta'},
                {data: 'descripcion', name: 'tproducto.descripcion', title: 'Tipo de cuenta '},
                {
                    data: 'cpersona_cliente',
                    name: 'tsaldos.cpersona_cliente',
                    className: 'text-center',
                    title: 'Codigo de cliente'
                },
                {data: 'nombrelegal', name: 'tpersona.nombrelegal', title: 'Cliente', className: 'text-left'},
                {data: 'cmoneda_cuenta', name: 'tsaldos.cmoneda_cuenta', title: 'Moneda'},
                {
                    data: 'saldomonedacuenta',
                    name: 'tsaldos.saldomonedacuenta',
                    title: 'Saldo en cuenta',
                    className: 'text-right', render: $.fn.dataTable.render.number(',', '.', 2, '')
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn1 = "";
                        btn1 = '<a  href="javascript:mod.open(\'{!! route('saldos.trx.core.view', []) !!}/' + row.ccuenta + '\');" class="btn btn-info">\n' +
                            '                <i class="fa fa-list"></i> Movimientos ' +
                            '            </a>';


                        return "<div class='btn-group'>" + btn1 + "</div>";
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-md-4  text-right'f><'col-md-4 text-center'l><'col-md-4 text-right'B>r>" +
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
