<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!}  <span> > {!! $description !!}</span>
        </h1>
    </div>

</div>

<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-success" onclick="mod.oper('add')">
            NUEVA POSICION
        </button>

        <button class="btn navbar-btn btn-success" onclick="mod.oper('repo')">
            ESTADO DE CUENTA
        </button>

        <button class="btn navbar-btn btn-info" onclick="mod.oper('exch')">
            ESTADO DE CUENTA BANCO CORRESPONSAL
        </button>

        <button class="btn navbar-btn btn-primary" onclick="mod.oper('audit')">
            Historico de movimiento
        </button>

        <button class="btn navbar-btn btn-primary" onclick="mod.oper('certi')">
            CERTIFICACION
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

                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead>
                            <tr>
                                <th>Id</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Beneficiario</th>
                                <th>Banco Exchange</th>
                                <th>Tipo de Transacción</th>
                                <th>Monto</th>
                                <th>Moneda</th>
                                <th>Referencia</th>
                                <th>Tasa</th>
                                <th>Intercambio Moneda</th>
                                <th>Intercambio Monto</th>
                                <th>Acciones</th>
                            </tr>
                            <tr>
                                <th>
                                    <input id="txtId" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Id." autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtFecha" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Fecha." autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtCliente" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Cliente." autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtBenef" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Beneficiario." autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtExc" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Exchange." autocomplete="off">
                                </th>


                                <th>
                                    <select id="trxTipo" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="ci">Compra Interna</option>
                                        <option value="vi">Venta Interna</option>
                                        <option value="ce">Compra</option>
                                        <option value="ve">Venta</option>
                                        <option value="d">Deposito</option>
                                        <option value="co">Comision</option>
                                        <option value="t">Traspaso</option>
                                    </select>
                                </th>

                                <th>
{{--                                    <input id="txtMonto" type="text" class="form-control form-control-sm"--}}
{{--                                           placeholder="Buscar Monto." autocomplete="off">--}}
                                </th>
                                <th>
                                    <select id="txtMoneda" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="USDT" >USDT</option>
                                        <option value="ETH" >ETH</option>
                                        <option value="BTC" >BTC</option>
                                    </select>
                                </th>

                                <th>
                                    <input id="txtRef" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Referencia." autocomplete="off">
                                </th>
                                <th>
                                    <input id="txtTasa" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Tasa." autocomplete="off">
                                </th>

                                <th>
                                    <select id="trxInter" class="form-control form-control-sm">
                                        <option value="" selected>Todas</option>
                                        <option value="USD" >USD</option>
                                        <option value="EUR" >EUR</option>
                                        <option value="NO APLICA" >NO APLICA</option>
                                    </select>
                                </th>
                                <th>
                                    <input id="trxInterMonto" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Monto." autocomplete="off">
                                </th>
                                <th>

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


        mod.oper = function (action) {
            var data = mod.table.rows({selected: true}).data();

            if (data.length == 1) {

                switch (action) {
                    case 'audit':
                        this.modal.modal("show");
                        loadURL("{!! route('posicionesUsdt.audit')!!}/"+ data[0].id, this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i>Esta accion no admite elementos seleccionados<i></i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }

            }else {

                switch (action) {
                    case 'add':
                        this.modal.modal("show");
                        loadURL("{!! route('posicionesUsdt.create')!!}", this.modal_content);
                        break;

                    case 'certi':
                        this.modal.modal("show");
                        loadURL("{!! route('posicionesUsdt.certificado_view')!!}", this.modal_content);
                        break;

                    case 'repo':
                        this.modal.modal("show");
                        loadURL("{!! route('posicionesUsdt.estado_view')!!}", this.modal_content);
                        break;

                    case 'exch':
                        this.modal.modal("show");
                        loadURL("{!! route('posicionesUsdt.exchange_view')!!}", this.modal_content);
                        break;

                    default:
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un elemento de la lista</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;


                }
            }

        }



        mod.edit = function (id) {
            this.modal.modal("show");
            loadURL("{!! route('posicionesUsdt.editar')!!}/"+ id, this.modal_content);
        };

        mod.pdf = function (id) {

            window.open("{!! route('posicionesUsdt.pdf')!!}/" + id, 'width=500,height=600');
        };


        $("#txtId").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });

        $("#txtFecha").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(1).search(this.value).draw();
            }
        });

        $("#txtCliente").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#txtBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });

        $("#txtExc").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });


        $("#trxTipo").bind('change', function (e) {
            mod.table.column(5).search(this.value).draw();
        });

        $("#txtMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $("#txtMoneda").bind('change', function (e) {
            mod.table.column(7).search(this.value).draw();
        });


        $("#txtRef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(8).search(this.value).draw();
            }
        });
        $("#txtTasa").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(9).search(this.value).draw();
            }
        });

        $("#trxInter").bind('change', function (e) {
            mod.table.column(10).search(this.value).draw();
        });

        $("#trxInterMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(11).search(this.value).draw();
            }
        });


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('posicionesUsdt.records') !!}',
            lengthMenu: [[10, 25, 50, 100, 200, 300, -1], [10, 25, 50, 100, 200, 300, "Todos"]],
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    title: 'Id',
                    searchable: true,
                    visible: true,
                },

                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'cliente_nombre',
                    title: 'Cliente',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'benef_nombre',
                    title: 'Beneficiario',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'exchange_nombre',
                    title: 'Banco Exchange',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'tipo_trx',
                    name:'tipo_trx',
                    title: 'Tipo de Transaccion',
                    searchable: true,
                    visible: true,
                    render: function (data){
                        switch (data){
                            case "ci":
                                return '<span style="color: green; font-weight: 600">COMPRA INTERNA</span>';
                            case "vi":
                                return '<span style="color: #d70000; font-weight: 600">VENTA INTERNA</span>';
                            case "ce":
                                return '<span style="color: green; font-weight: 600">COMPRA</span>';
                            case "ve":
                                return '<span style="color: #d70000; font-weight: 600">VENTA</span>';
                            case "d":
                                return '<span style="color: green; font-weight: 600">DEPOSITO</span>';
                            case "co":
                                return '<span style="color: #d70000; font-weight: 600">COMISION</span>';
                            case "t":
                                return '<span style="color: #d70000; font-weight: 600">TRASPASO</span>';
                            default:
                                return '<span style="color: gray; font-weight: 600">TRANSACCION </span>';

                        }
                    }
                },
                {
                    data: null,
                    title: 'Monto',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        if(data.tipo_trx === 've' || data.tipo_trx === 'vi' ||  data.tipo_trx === 'co' || data.tipo_trx === 't'){
                            return '-<span class="text-right"><strong>'+ $.fn.dataTable.render.number(',', '.', 5, '').display(data.monto) + '</strong></span>';
                        }else{
                            return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 5, '').display(data.monto) + '</strong></span>';
                        }
                    }
                },
                {
                    data: 'moneda',
                    title: 'Instrumento',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'referencia',
                    title: 'Referencia',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'tasa',
                    title: 'Tasa',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 5, '').display(data) + '</strong></span>';
                    }
                },
                {
                    data: 'intercambio_moneda',
                    title: 'Intercambio Moneda',
                    searchable: true,
                    visible: true,
                    render: function (data){
                        switch (data){
                            case "USD":
                                return '<span class="txt-color-greenDark">USD</span>';
                            case "EUR":
                                return '<span class="txt-color-greenDark">EUR</span>';
                            default:
                                return '<span class="txt-color-greenDark">NO APLICA</span>';

                        }
                    }
                },
                {
                    data: 'intercambio',
                    title: 'Intercambio Monto',
                    searchable: true,
                    visible: true,
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 5, '').display(data) + '</strong></span>';
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: true,
                    visible: true,
                    render: function (data){
                        btnEdit = '<a  href="javascript:mod.edit(' + data.id + ');"  class="btn btn-success btn-sm"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Editar registro">\n' +
                            '                <i class="fa fa-pencil"></i> \n' +
                            '        </a>\n';
                        btnPrint = '<a  href="javascript:mod.pdf(' + data.id + ');"  class="btn btn-primary btn-sm"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver Movimiento">\n' +
                            '                <i class="fa fa-file-pdf-o"></i> \n' +
                            '        </a>\n';
                        return '<span class="txt-color-greenDark">'+ btnEdit +' '+ btnPrint +'</span>';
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
                         exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                    }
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

    // pagefunction();
    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);

</script>
