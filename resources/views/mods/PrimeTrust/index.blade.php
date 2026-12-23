<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!}
        </h1>
    </div>
</div>

<div class="navbar">
    <div class="container-fluid">

        @if($user->email == 'mabraham@compass-bank.com' || $user->email == 'svidela@compass-bank.com' || env('APP_ENV') =='local')

            <button class="btn btn-success navbar-btn" formtarget="_blank" onclick="mod.oper('excuteTranfer');"
                    data-toggle="tooltip"
                    data-placement="top" title="Transferencia Interna">
                <i class="fa fa-arrow-up"></i> Ejecutar transferencia
            </button>

            <button class="btn btn-danger navbar-btn" formtarget="_blank" onclick="mod.oper('deniedTranfer');"
                    data-toggle="tooltip"
                    data-placement="top" title="Transferencia Interna">
                <i class="fa fa-arrow-up"></i> Rechazar transferencia
            </button>

        @endif



        @if($privileges['retiro'] == true)

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('tranfer_interno');"
                    data-toggle="tooltip"
                    data-placement="top" title="Transferencia Interna">
                <i class="fa fa-arrow-up"></i> Crear Transferencia Interna
            </button>
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('tranfer_externa_wire');"
                    data-toggle="tooltip"
                    data-placement="top" title="Transferencia Interna">
                <i class="fa fa-arrow-up"></i> Transferencia Externa Wire
            </button>
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('tranfer_externa_ach');"
                    data-toggle="tooltip"
                    data-placement="top" title="Transferencia Interna">
                <i class="fa fa-arrow-up"></i> Transferencia Externa ACH
            </button>
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('editTransfer');"
                    data-toggle="tooltip"
                    data-placement="top" title="Editar Transaccion">
                <i class="fa fa-arrow-up"></i> Editar Transacción
            </button>
        @endif

        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('ver');"
                data-toggle="tooltip"
                data-placement="top" title="Ver Transferencia">
            <i class="fa fa-file-pdf-o"></i> Ver Transferencia
        </button>


        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('soportes');"
                    data-toggle="tooltip"
                    data-placement="top" title="Reporte por rango de fecha">
                <i class="fa fa-file-pdf-o"></i> ver Soportes de transferencias
        </button>

        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('reporte');"
                data-toggle="tooltip"
                data-placement="top" title="Ver Transferencia">
            <i class="fa fa-file-pdf-o"></i> Reporte de transferencias
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('reporteCompleto');"
                data-toggle="tooltip"
                data-placement="top" title="Reporte por rango de fecha">
            <i class="fa fa-file-pdf-o"></i> Reporte de transferencias Prime Trust
        </button>

        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('reporte_externas');"
                data-toggle="tooltip"
                data-placement="top" title="Reporte por rango de fecha">
            <i class="fa fa-file-pdf-o"></i> Resumen de Transacciones Compass
        </button>

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('general');"
                    data-toggle="tooltip"
                    data-placement="top" title="Reporte general">
                <i class="fa fa-file-pdf-o"></i> Reporte general
            </button>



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
                    <h2>Tabla de Transferencias Prime Trust</h2>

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

                        <table id="DataTable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead>
                            <tr>
                                <th>Ref.</th>
                                <th>Fecha</th>
                                <th>Contacto</th>
                                <th>Beneficiario final</th>
                                <th>Tipo de Transacción</th>
                                <th>Monto</th>
                                <th>Número de Cuenta</th>
                                <th>Moneda</th>
                                <th>Estatus</th>
                            </tr>
                            <tr>
                                <th>
                                    <input id="txtReferencia" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Ref." autocomplete="off">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtFecha"
                                           autocomplete="off"
                                           placeholder="Buscar Fecha">
                                </th>

                                <th>
                                    <input id="txtContacto" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Contacto" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtBenef" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Contacto" autocomplete="off">
                                </th>
                                <th>
                                    <select name="" id="trxTipo" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="1">Deposito</option>
                                        <option value="2">Internas</option>
                                        <option value="3">Externas</option>
                                    </select>
                                </th>
                                <th>
                                    <input id="txtMonto" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Monto" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtCuenta" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Cuenta" autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtMoneda" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Moneda" autocomplete="off">
                                </th>
                                <th>
                                    <select name="" id="trxEstatus" class="form-control form-control-sm">
                                        <option value="" selected>Todos</option>
                                        <option value="confirmacion">Confirmación</option>
                                        <option value="DENEGADO">Denegada</option>
                                        <option value="pending">Pendiente</option>
                                        <option value="settle">Ejecutada</option>
                                        <option value="reversed">Reversada</option>
                                        <option value="cancelled">Cancelada</option>
                                    </select>
                                </th>
                            </tr>
                            </thead>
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
    var pagefunction = function () {

        function formatMoney(amount, decimalCount = 2, decimal = ".", thousands = ",") {
            try {
                decimalCount = Math.abs(decimalCount);
                decimalCount = isNaN(decimalCount) ? 2 : decimalCount;

                const negativeSign = amount < 0 ? "-" : "";

                let i = parseInt(amount = Math.abs(Number(amount) || 0).toFixed(decimalCount)).toString();
                let j = (i.length > 3) ? i.length % 3 : 0;

                return negativeSign + (j ? i.substr(0, j) + thousands : '') + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thousands) + (decimalCount ? decimal + Math.abs(amount - i).toFixed(decimalCount).slice(2) : "");
            } catch (e) {
            }
        };

        $("#txtReferencia").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });

        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {

            mod.table.ajax.url('{!! route('Prime_trust.tranfer.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        $("#txtContacto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });

        $("#txtBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });

        $("#trxTipo").on('change', function (e) {
            mod.table.column(4).search(this.value).draw();
        });

        $("#txtMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search("^"+this.value+"$",true).draw();
            }
        });

        $("#txtCuenta").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $("#txtMoneda").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });

        $("#trxEstatus").on('change', function (e) {
                mod.table.column(8).search(this.value).draw();
        });

        mod.oper = function (action) {
            var data = mod.table.rows({selected: true}).data();

            if (data.length === 1) {


                switch (action) {
                    case 'excuteTranfer':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.ejecutar_tranfer_view') !!}/" + data[0].id + "/" + data[0].contacto.id, this.modal_content);
                        break;
                    case 'deniedTranfer':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.denegar_transfer_view') !!}/" + data[0].id + "/" + data[0].contacto.id, this.modal_content);
                        break;
                    case 'editTransfer':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.editTranfer') !!}/" + data[0].id, this.modal_content);
                        break;
                    case 'ver':
                        window.open("{!! route('Prime_trust.ver_tranfer') !!}/" + data[0].id + "/" + data[0].contacto.id);
                        break;

                    case 'soportes':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.soportes_view') !!}/" + data[0].id + "", this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>Esta accion no admite seleccionar registro</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                }

            } else {


                switch (action) {
                    case 'tranfer_interno':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.tranfer.internal.view') !!}", this.modal_content);
                        break;
                    case 'tranfer_externa_wire':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.tranfer.external.wire.view') !!}", this.modal_content);
                        break;
                    case 'tranfer_externa_ach':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.tranfer.external.ach.view') !!}", this.modal_content);
                        break;
                    case 'reporte':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.reporte_view') !!}", this.modal_content);
                        break;
                    case 'reporteCompleto':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trustContactos.reporte.tranferences.view') !!}", this.modal_content);
                        break;

                    case 'general':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.general_view') !!}", this.modal_content);
                        break;


                    case 'reporte_externas':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.reporte_transacction_view') !!}", this.modal_content);
                        break;


                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }

            }
        }

        mod.table = $('#DataTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.tranfer.records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    title: 'Ref.',
                    searchable: true,
                    visible: true,
                    render:function (data){
                        return 'PTF'+data
                    }
                },
                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    visible: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {
                    data: 'contacto.name',
                    title: 'Cliente',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        if(data){
                            return data
                        }else {
                            return 'Contacto externo Prime';
                        }

                    }
                },
                {
                    data: 'contacto2.name',
                    title: 'Beneficiario final',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if (data) {
                            return data
                        } else {
                            return 'Contacto externo Prime';
                        }

                    }
                },
                {
                    data: 'trx_type',
                    title: 'Tipo de Transaccion',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        // console.log(data.)
                        switch (data) {
                            case '1':
                                return 'DEPOSITO'
                            case '2':
                                return 'TRANSFERENCIA INTERNA'
                            case '3':
                                return 'TRANSFERENCIA EXTERNA'
                            case 1:
                                return 'DEPOSITO'
                            case 2:
                                return 'TRANSFERENCIA INTERNA'
                            case 3:
                                return 'TRANSFERENCIA EXTERNA'
                        }
                    }
                },
                {
                    data: 'trx_amount',
                    title: 'Monto',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                            return '<span class="">'+formatMoney(data)+'</span>'

                    }
                },
                {
                    data: 'trx_account_number',
                    title: 'Numero de Cuenta',
                    searchable: true,
                    visible: true,
                    render: function (data) {
                        if (data === null) {
                            return 'CUENTA EXTERNA';
                        } else {
                            return data;
                        }
                    }
                },
                {
                    data: 'trx_currency',
                    title: 'Moneda',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'trx_status',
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
                            case 'reversed' :
                                return '<span class="label bg-color-red"> REVERSADA</span>';
                                break;
                            case 'cancelled' :
                                return '<span class="label bg-color-red">CACELADA</span>';
                                break;

                        }

                    }
                },
                // {
                //     data: null,
                //     title: 'Accion',
                //     searchable: true,
                //     visible: true,
                //     render: function () {
                //         return '<a class="btn btn-primary">Detalle</a>'
                //     }
                // }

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
