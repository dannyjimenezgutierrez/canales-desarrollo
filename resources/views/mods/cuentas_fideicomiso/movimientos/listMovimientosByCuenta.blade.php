
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">
        Cuenta:  <strong>{!! $cuentaFideicomiso->cta_ccuenta !!}</strong>
    </h3>
    <dl class="row">
        <dt class="col-sm-3">Código cliente</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->cod_cli !!}&nbsp;</dd>
        <dt class="col-sm-3">Identificación</dt>
        <dd class="col-sm-9">{!! $tpersona != null ? $tpersona->identificacion : '' !!}&nbsp;</dd>
        <dt class="col-sm-3">Nombre de cuenta</dt>
        <dd class="col-sm-9">
            {!! $cuentaFideicomiso->nombreCuenta != null ? $cuentaFideicomiso->nombreCuenta->nombre : '[Sin asignar]' !!}&nbsp;
        </dd>
        <dt class="col-sm-3">Cliente</dt>
        <dd class="col-sm-9">{!! $tpersona != null ? $tpersona->acceso_nombres : '' !!}&nbsp;</dd>
    </dl>

    <section id="widget-grid" class="">
    <div class="row">
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-collapsed="false"
                 data-widget-sortable="false"
            >
                {{-- <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>Cuentas de Fideicomiso</h2>
                </header> --}}
                <div>
                    <div class="jarviswidget-editbox">
                    </div>
                    <div class="widget-body no-padding">
                        <table id="datatableMovimientosByCuenta" class="table table-striped table-bordered table-hover" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

    {{-- <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Id Transferencia</th>
            <th>Usuario</th>
            <th>Observaciones </th>
            <th>Estatus </th>
            <th>Fecha de Modificacion</th>
        </tr>
        </thead>
        <tbody>
            @foreach($histTransfer as $transfer)
                    <tr>
                    <td>{!! $transfer->created_at->format('d-m-Y') !!}</td>
                    <td>{!! $transfer->transferencia_id !!}</td>
                    <td>{!! $transfer->user_name!!}</td>
                    <td>{!! $transfer->description!!}</td>
                    <td>
                        @foreach($data_status as $data =>$value)

                            @if($transfer->estatus == $value)
                                {!! $data !!}
                            @endif
                        @endforeach
                    </td>
                    <td>{!! $transfer->created_at!!}</td>
                </tr>
            @endforeach
        </tbody>
    </table> --}}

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
    var modMovByCta = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
    };
    // pagefunction
    var pagefunction = function () {

        modMovByCta.table = $('#datatableMovimientosByCuenta').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: false,
            ajax: `{{ route('movfideicomiso.recordsByAccount', ['cuentaId' => $cuentaFideicomiso->id]) }}`,
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'id', name: 'id', title: 'ID', visible: false
                },
                {
                    data: 'created_at_date', name: 'created_at_date', title: 'Fecha creación',
                },
                {
                    data: 'created_at_time', name: 'created_at_time', title: 'Hora creación',
                },
                {
                    data: 'fecha_mov_date', name: 'fecha_mov_date', title: 'Fecha de movimiento',
                },
                {
                    data: 'created_by_nombre', name: 'created_by_nombre', title: 'Creado por',
                },
                {
                    data: 'monto',
                    title: 'Monto',
                    searchable: true,
                    visible: true,
                    className: 'text-center font-monto',
                    render: function (data, type, row) {
                        let montoFmt = parseFloat(data)
                        if(!isNaN(montoFmt)){
                            return `<span class="currencyCol">${montoFmt.toFixed(2)}</span>`
                        }
                    }
                },
                {
                    data: 'moneda', name: 'moneda', title: 'Moneda'
                },
                {
                    data: 'tipo', name: 'tipo', title: 'Tipo de Movimiento',
                    render: function (data, type, row) {
                        if(data === "D"){
                            return "<span class='label label-danger'>Debito</span>";
                        }else{
                            return "<span class='label label-success'>Credito</span>";

                        }
                    }
                },
                {
                    data: 'descripcion', name: 'descripcion', title: 'Descripción',
                },

            ],
            initComplete: function () {
                pageSetUp();
            },
            sDom: "<'dt-toolbar'<'col-md-4 text-left'f><'col-md-4 centrar-columna'l><'col-md-4 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            buttons: [
                // {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
            ],
            language: {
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
            autoWidth: true,
            columnDefs: [
                {"className": "text-center", "targets": "_all"},
            ],
            initComplete: function (settings, json) {
                $('#datatable_filter input').unbind();
                $('#datatable_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table.search(this.value).draw();
                    }
                });
            }
        })
        mod.table.rows({selected: true})
        mod.table.on('draw', function () {
            $('.xeditable').editable({
                mode: 'inline', //popup
                ajaxOptions: {
                    type: 'post',
                    dataType: 'json'
                }
            });
        })

    }

    loadScript("js/plugin/datatables/Select-1.3.0/js/dataTables.select.js", pagefunction);
</script>
