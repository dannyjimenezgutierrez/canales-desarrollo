<style>
    /* En tu archivo CSS */
    .dt-toolbar .centrar-columna {
        display: flex;
        justify-content: center; /* Centrar horizontalmente */
    }
</style>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span>  {!! $description !!}</span>
            @endif
        </h1>
    </div>

</div>

<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-primary" onclick="mod.Add()">
            <i class="fa fa-plus-square" aria-hidden="true"></i>
            Crear Nuevo Movimiento
        </button>

        <button class="btn btn-default navbar-btn" onclick="mod.HistoricoMovimientos()"
            data-toggle="tooltip" data-placement="top" title="Histórico de Movimientos"
            style="margin-left: 20px;"
        ><i class="fa fa-list"></i> Histórico de Movimientos
        </button>

        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.ReporteMovimientos()"
            data-toggle="tooltip" data-placement="top" title="Ver reporte de movimientos de cuentas de fideicomiso" 
            style="margin-left: 20px;"
        ><i class="fa fa-file-text"></i> Reporte de movimientos
        </button>
    </div>
</div>

<!-- widget grid -->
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
                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2>Cuentas de Fideicomiso</h2>
                </header>
                <div>
                    <div class="jarviswidget-editbox">
                    </div>
                    <div class="widget-body no-padding">
                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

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
    var pagefunction = function () {

        mod.Add = function () {
            mod.modal.modal({backdrop: 'static', keyboard: false});
            mod.modal.modal("show");
            loadURL("{!! route('movfideicomiso.crear_view') !!}", mod.modal_content);
        }

        mod.HistoricoMovimientos = function () {
            var data = mod.table.rows({selected: true}).data();  
            if (data.length > 0) {
                this.modal.modal("show");
                loadURL("movfideicomiso/historicoCuenta/" + data[0].cuenta_id , this.modal_content);
            } else {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        }

        mod.ReporteMovimientos = function () {
            this.modal.modal({backdrop: 'static', keyboard: false})
            this.modal.modal("show")
            loadURL("{!! route('movfideicomiso.reporteView') !!}", this.modal_content)
        }

        /**
         * Constructor del Datatable de cuentas de fideicomiso
         * @type {*|jQuery}
         */
        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: `{!! route('movfideicomiso.records') !!}`,
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'id', name: 'id', title: 'ID', visible: false
                },
                {
                    data: 'fecha_mov', name: 'fecha_mov', title: 'Fecha de movimiento',
                },
                {
                    data: 'usuario_nombre', name: 'usuario_nombre', title: 'Cliente'
                },
                {
                    data: 'cuenta_fide', name: 'cta_ccuenta', title: 'Código cuenta'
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

    };

    loadScript("js/plugin/datatables/Select-1.3.0/js/dataTables.select.js", pagefunction);
</script>
