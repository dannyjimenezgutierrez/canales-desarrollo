<style>
    #ui-datepicker-div
    {
        z-index: 10000 !important;
    }
</style>
<div class="modal-header">
    <h3 class="modal-title">Movimientos de : <strong class="txt-color-teal">{!! $cuenta->nombrecuenta !!}</strong></h3>
</div>
<div class="modal-body ">

    <div class="text-left">
        <form class="navbar-form">
            <div class="form-group">
                <div class="input-group">
                    <input type="text" autocomplete="off" id="txtDesde" value=""
                           class="form-control datepicker">
                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>
            <div class="form-group">
                <div class="input-group">
                    <input type="text" autocomplete="off" id="txtHasta" value=""
                           class="form-control datepicker">
                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>
            <button type="button" onclick="mod.getData()" class="btn btn-default">Buscar
            </button>
        </form>
    </div>
    <table id="datatable_detalle" class="table table-condensed table-bordered">
        <thead></thead>
        <tbody></tbody>
    </table>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>

</div>

<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */

    var pagefunction = function () {


        $("#txtDesde, #txtHasta").datepicker();

        mod.getData = function () {
            var desde = $("#txtDesde").val();
            var hasta = $("#txtHasta").val();
            mod.datatable_detalle.ajax.url('{!! route('saldos.trx.core',[$ccuenta]) !!}?d=' + desde + '&h=' + hasta).load();
        };

        mod.datatable_detalle = $('#datatable_detalle').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            select: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            ajax: '{!! route('saldos.trx.core',[$ccuenta]) !!}',
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'fvalor',
                    name: 'tmovimientos.fvalor',
                    title: 'Fecha',
                    width: "10%",
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {data: 'descripcion', name: 'tsub.ctransaccion', title: 'Tipo de transaccion', width:'20%'},
                {data: 'detalle', name: 'tmovimientos.detalle', title: 'Comentarios', width:'30%'},
                {data: 'cmoneda_cuenta', name: 'tmovimientos.cmoneda_cuenta', title: 'Moneda', width:'10%'},
                {
                    data: 'valormonedacuenta',
                    width: "30%",
                    visible: true,
                    name: 'tmovimientos.valormonedamovimiento',
                    title: 'Monto',
                    className: 'text-right',
                    render: function (data, t, row) {
                        if (row.debitocredito == 'C') {
                            return '<span class="txt-color-greenDark text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                        } else {
                            return '<span class="txt-color-red text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                        }
                    }
                },
                {data: 'cusuario', name: 'tmovimientos.cusuario', title: 'Usuario', "visible": false},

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
                $('#datatable_detalle_filter input').unbind();
                $('#datatable_detalle_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.datatable_detalle.search(this.value).draw();
                    }
                });
            }
        });

        mod.datatable_detalle.rows({selected: true});
        mod.datatable_detalle.on('draw', function () {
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
