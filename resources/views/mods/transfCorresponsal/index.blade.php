<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> {!! $title !!}
        </h1>
    </div>

</div>

<div class="navbar">
    <div class="container-fluid">
        <button class="btn btn-success navbar-btn" formtarget="_blank" onclick="mod.oper('create');"
                data-toggle="tooltip"
                data-placement="top" title="Crear transferencias">
            <i class="fa fa-file-text"></i> Crear una transferencias corresponsal
        </button>
        <button class="btn btn-success navbar-btn" formtarget="_blank" onclick="mod.oper('status');"
                data-toggle="tooltip"
                data-placement="top" title="Cambiar Estatus de transferencias">
            <i class="fa fa-file-text"></i> Cambiar Estatus
        </button>

        <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.oper('enviar');"
                data-toggle="tooltip"
                data-placement="top" title="Enviar al core la transferencias">
            <i class="fa fa-file-text"></i> Enviar al core
        </button>

{{--        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('soporte');"--}}
{{--                data-toggle="tooltip"--}}
{{--                data-placement="top" title="Cargar soporte de transferencias">--}}
{{--            <i class="fa fa-file-text"></i> Cargar soporte--}}
{{--        </button>--}}

        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('historico');"
                data-toggle="tooltip"
                data-placement="top" title="Ver Historico de transferencias">
            <i class="fa fa-file-text"></i> Ver Historico
        </button>

{{--        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('repo');"--}}
{{--                data-toggle="tooltip"--}}
{{--                data-placement="top" title="Reporte de transferencias">--}}
{{--            <i class="fa fa-file-text"></i> Reporte de Transferencias Corresponsal--}}
{{--        </button>--}}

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
                    <h2>Transferencias entre corresponsales</h2>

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
                                <th>Ref.</th>
                                <th>Fecha</th>
                                <th>Banco Beneficiario</th>
                                <th>Ordenante</th>
                                <th>Banco Originador</th>
                                <th>Beneficiario / Cliente</th>
                                <th>Número de cuenta (Cliente)</th>
                                <th>Concepto de Pago</th>
                                <th>Tipo</th>
                                <th>Monto</th>
                                <th>Moneda</th>
                                <th>Comisión</th>
                                <th>Estatus</th>
                                <th>Comentarios</th>
                            </tr>
                            <tr>
                                <th>
                                    <input id="txtReferencia" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Ref." autocomplete="off">
                                </th>

                                <th>
                                    <input id="txtFecha" type="text" class="form-control form-control-sm"
                                           placeholder="Buscar Fecha." autocomplete="off">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtBcoOrigen"
                                           autocomplete="off"
                                           placeholder="Buscar Banco Originador">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCtaOrigen"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta (Origen)">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtBcoBenef"
                                           autocomplete="off"
                                           placeholder="Buscar Banco Beneficiario">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCtaBenef"
                                           autocomplete="off"
                                           placeholder="Buscar Cuenta (Cliente)">
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCuenta"
                                           autocomplete="off"
                                           placeholder="Buscar Numero de cuenta">
                                </th>

                                <th></th>

                                <th>
{{--                                    <select type="text" class="form-control form-control-sm" id="lstTipo">--}}
{{--                                        <option value="" selected>Todas</option>--}}
{{--                                    </select>--}}
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtMonto"
                                           autocomplete="off"
                                           placeholder="Buscar Monto">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtMoneda"
                                           autocomplete="off"
                                           placeholder="Buscar Moneda">
                                </th>

                                <th>
                                    <select type="text" class="form-control form-control-sm" id="lstStatus">
                                        <option value="" selected>Todas</option>
                                        <option value="1">Notificado</option>
                                        <option value="2">En revision</option>
                                        <option value="3">Rechazado</option>
                                        <option value="4">Ejecutado</option>
                                        <option value="5">Liberado por Banco</option>
                                        <option value="6">Enviado al Core</option>
                                    </select>
                                </th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtRefCore"
                                           autocomplete="off"
                                           placeholder="Buscar referencia">
                                </th>

                                <th></th>


                            </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot></tfoot>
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

    mod.Edit =function (id) {
        this.modal.modal({backdrop: 'static', keyboard: false});
        this.modal.modal("show");
        loadURL("{!! route('transfCorresponsal.edit_view') !!}/" + id, this.modal_content);
    }

    mod.Pdf =function (id) {
        window.open("{!! route('transfCorresponsal.ver') !!}/" + id );
    }

    mod.oper = function (action) {
        var data = mod.table.rows({selected: true}).data();
        if (data.length == 1) {

            switch (action) {
                case 'status':
                    if( data[0].transfc_status == "4" && data[0].transfc_core == "1"){
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Esta Transaccion ya fue enviada al core, no puede cambiar el status</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    }else{
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('transfCorresponsal.status_view') !!}/" + data[0].id, this.modal_content);
                    }

                    break;

                case 'enviar':
                    if(data[0].transfc_core == "1"){
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i>Esta Transaccion ya fue enviada al core</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    }else{
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('transfCorresponsal.enviar_view') !!}/" + data[0].id, this.modal_content);
                    }
                    break;

                case 'historico':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transfCorresponsal.historico') !!}/" + data[0].id, this.modal_content);
                    break;
                case 'soporte':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transfCorresponsal.soporte_view') !!}/" + data[0].id, this.modal_content);
                    break;

                default:
                    $.smallBox({
                        title: "Mensaje",
                        content: "<i class='fa fa-clock-o'></i> <i>Esta accion no permite ninguna seleccion</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    break;


            }
        }else if (data.length > 1) {
            var ids = '';
            for (var x = 0; x < data.length; x++) {

                ids += ',' + data[x].tran_cod;
            }
            ids = ids.substr(1);

            switch (action) {

                default:
                    $.smallBox({
                        title: "Mensaje",
                        content: "<i class='fa fa-clock-o'></i> <i>Esta accion no soporta mas de 1 elemento</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    break;

            }
        }  else {
            switch (action) {
                case 'create':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transfCorresponsal.create_view') !!}", this.modal_content);
                    break;

                case 'repo':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transfCorresponsal.repo_view') !!}", this.modal_content);
                    break;
                case 'conso':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transfCorresponsal.repo_conso_view') !!}", this.modal_content);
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
    };

    var pagefunction = function () {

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
            mod.table.ajax.url('{!! route('transfCorresponsal.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();
        });

        $("#txtBcoOrigen").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(2).search(this.value).draw();
            }
        });
        $("#txtCtaOrigen").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#txtBcoBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });

        $("#txtCtaBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });

        $("#txtMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(9).search(this.value).draw();
            }
        });

        $("#lstStatus").on('change', function (e) {
            mod.table.column(11).search(this.value).draw();
        });

        $("#txtRefCore").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(12).search(this.value).draw();
            }
        });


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
        }


        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('transfCorresponsal.records') !!}',
            order: [0, 'desc'],
            columns: [

                {
                    data: 'id',
                    title: 'Ref.',
                    searchable: true,
                    render: function (data) {
                        return '<span class=""><strong>' + 'CBPCO' + data + '</strong></span>';
                    }
                },
                {
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {
                    data: 'transfc_bco_origen',
                    title: 'Banco Originador',
                    searchable: true,

                },

                {
                    data: 'transfc_cuenta_bco_origen',
                    title: 'Cuenta (Origen)',
                    searchable: true,

                },

                {
                    data: 'transfc_bco_benef',
                    title: 'Banco Beneficiario',
                    searchable: true,

                },

                {
                    data: 'transfc_cuenta_bco_benef',
                    title: 'Cuenta (Cliente)',
                    searchable: true,

                },

                {
                    data: 'transfc_concepto',
                    title: 'Concepto de pago',
                    searchable: true,
                    visible:false,

                },

                {
                    data: 'transfc_tipo',
                    title: 'Tipo',
                    searchable: true,

                }, {
                    data: 'transfc_monto',
                    title: 'Monto',
                    searchable: true,
                    render: function (data) {
                        return '<span class="">'+ $.fn.dataTable.render.number(',', '.', 2, '').display(data) +'</span>';
                    }

                },

                {
                    data: 'transfc_moneda',
                    title: 'Moneda',
                    searchable: true,

                },

                {
                    data: 'transfc_comision',
                    title: 'Comision',
                    searchable: true,
                    visible:false,
                    render: function (data) {
                        return '<span class="">'+formatMoney(data)+'</span>';
                    }

                },

                {
                    data: 'transfc_status',
                    title: 'Estatus',
                    searchable: true,
                    render: function (data) {

                        switch (data) {

                            case "1":
                                return "<span class='label bg-color-yellow'> Notificado</span>";
                            case "2":
                                return "<span class='label label-success'> En revisión</span>";
                            case "3":
                                return "<span class='label label-danger'> Rechazado</span>";
                            case "4":
                                return "<span class='label label-primary'> Ejecutado</span>";
                            case "5":
                                return "<span class='label  bg-color-grayDark'> Liberado por Banco</span>";
                            case "6":
                                return "<span class='label label-warning'> Enviado al Core</span>";


                        }
                    }
                },
                {
                    data: 'transfc_core_refer',
                    title: 'Ref. Core',
                    searchable: true,
                },

                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    render: function (data) {

                        btnEdit = '<a  href="javascript:mod.Edit(' + data.id + ');"  class="btn btn-success btn-sm ml-2"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Editar el registro seleccionado">\n' +
                            '                 <i class="fa fa-pencil"></i> \n' +
                            '            </a>\n';

                        btnPdf = '<a  href="javascript:mod.Pdf(' + data.id + ');"  class="btn btn-primary btn-sm ml-2"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver PDF del registro seleccionado">\n' +
                            '                 <i class="fa fa-file-pdf-o"></i> \n' +
                            '            </a>\n';

                        if(data.transfc_core == 1){


                            return '<div class="">' + btnPdf +'</div>';

                        }else{
                            return '<div class="">' + btnPdf +' ' + btnEdit  + '</div>';

                        }
                    }

                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                    }
                },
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
