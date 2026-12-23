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
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Crear una transferencias incoming
        </button>
        <button class="btn btn-success navbar-btn" formtarget="_blank" onclick="mod.oper('status');"
                data-toggle="tooltip"
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Cambiar Estatus
        </button>
        <button class="btn btn-primary navbar-btn" formtarget="_blank" onclick="mod.oper('enviar');"
                data-toggle="tooltip"
                data-placement="top" title="Enviar al core la transferencias">
            <i class="fa fa-file-text"></i> Enviar al core
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('soporte');"
                data-toggle="tooltip"
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Cargar soporte
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('upload_soporte_adicional');"
                data-toggle="tooltip"
                data-placement="top" title="Cargar soportes adicionales">
            <i class="fa fa-file-text"></i> Soportes adicionales
        </button>
        @if(!empty($privileges['upload_debida_diligencia']))
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('upload_debida_diligencia');"
                    data-toggle="tooltip"
                    data-placement="top" title="Cargar debida diligencia">
                <i class="fa fa-file-text"></i> Debida diligencia
            </button>
        @endif
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('historico');"
                data-toggle="tooltip"
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Ver Historico
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('repo');"
                data-toggle="tooltip"
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Reporte de Transferencias Incoming
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('conso');"
                data-toggle="tooltip"
                data-placement="top" title="Ver reporte de transferencias">
            <i class="fa fa-file-text"></i> Reporte consolidado de Bancos Incoming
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
                        <div class="widget-body-toolbar"></div>
                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead>
                            <tr>
                                <th>Ref.</th>
                                <th>Fecha</th>
                                <th>Última actualización</th>
                                <th>Banco Beneficiario</th>
                                <th>ID Banco Beneficiario</th>
                                <th>Ordenante</th>
                                <th>Banco Originador</th>
                                <th>Código cliente</th>
                                <th>Beneficiario / Cliente</th>
                                <th>Nombre Cli</th>
                                <th>Número de cuenta (Cliente)</th>
                                <th>Concepto de Pago</th>
                                <th>Cod. país</th>
                                <th>Nombre país</th>
                                <th>Tipo</th>
                                <th>Monto</th>
                                <th>Moneda</th>
                                <th>Comisión</th>
                                <th>Estatus</th>
                                <th>Referencia Core</th>
                                <th>Solicitud Core</th>
                                <th>Comentarios</th>
                                <th>Acciones</th>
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
                                <th></th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtBancoBenef"
                                           autocomplete="off"
                                           placeholder="Buscar Banco Beneficiario">
                                </th>
                                <th></th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtOrdenante"
                                           autocomplete="off"
                                           placeholder="Buscar Ordenante">
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtBcoOrigen"
                                           autocomplete="off"
                                           placeholder="Buscar Banco Originador">
                                </th>
                                <th></th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtBeneficiario"
                                           autocomplete="off"
                                           placeholder="Buscar Beneficiario">
                                </th>
                                <th></th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtCuenta"
                                           autocomplete="off"
                                           placeholder="Buscar Numero de cuenta">
                                </th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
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
                                <th></th>
                                <th>
                                    <select type="text" class="form-control form-control-sm" id="lstStatus">
                                        <option value="" selected>Todas</option>
                                        @foreach ($status as $statusName => $statusCode)
                                            <option value="{{ $statusCode }}">{{ $statusName }}</option>
                                        @endforeach
                                    </select>
                                </th>
                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtRefCore"
                                           autocomplete="off"
                                           placeholder="Buscar referencia">
                                </th>
                                <th></th>
                                <th></th>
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

    var incomingStatusLabels = @json($incomingStatusByCode);

    mod.Edit =function (id) {
        this.modal.modal({backdrop: 'static', keyboard: false});
        this.modal.modal("show");
        loadURL("{!! route('incoming.edit_view') !!}/" + id, this.modal_content);
    }

    mod.Pdf =function (id) {
        {{--this.modal.modal({backdrop: 'static', keyboard: false});--}}
        {{--this.modal.modal("show");--}}
        {{--loadURL("{!! route('incoming.edit_view') !!}/" + id, this.modal_content);--}}
        window.open("{!! route('incoming.ver') !!}/" + id );
    }

    mod.oper = function (action) {
        var data = mod.table.rows({selected: true}).data();

        if (data.length == 1) {

            switch (action) {
                case 'status':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.status_view') !!}/" + data[0].id, this.modal_content);

                    // if( data[0].ic_status == "4"){
                    //     $.smallBox({
                    //         title: "Mensaje",
                    //         content: "<i class='fa fa-clock-o'></i> <i>Esta Transaccion ya fue enviada al core, no puede cambiar el status</i>",
                    //         color: "#C46A69",
                    //         iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    //         timeout: 4000
                    //     });
                    // }else{
                    //     this.modal.modal({backdrop: 'static', keyboard: false});
                    //     this.modal.modal("show");
                    //     loadURL("{!! route('incoming.status_view') !!}/" + data[0].id, this.modal_content);
                    // }

                    break;

                case 'enviar':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.enviar_view') !!}?ids=" + data[0].id, this.modal_content);
                    break;

                case 'historico':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.historico') !!}/" + data[0].id, this.modal_content);
                    break;
                case 'soporte':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.soporte_view') !!}/" + data[0].id, this.modal_content);
                    break;
                case 'upload_soporte_adicional':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.index') !!}/" + data[0].id + "/upload_soporte_adicional", this.modal_content);
                    break;
                case 'upload_debida_diligencia':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.index') !!}/" + data[0].id + "/upload_debida_diligencia", this.modal_content);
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

                ids += ',' + data[x].id;
            }
            ids = ids.substr(1);

            switch (action) {

                case 'enviar':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.enviar_view') !!}?ids=" + ids, this.modal_content);
                    break;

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
                    loadURL("{!! route('incoming.create_view') !!}", this.modal_content);
                    break;

                case 'repo':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.repo_view') !!}", this.modal_content);
                    break;
                case 'conso':

                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('incoming.repo_conso_view') !!}", this.modal_content);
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


    // pagefunction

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
            mod.table.ajax.url('{!! route('incoming.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });

        $("#txtBancoBenef").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });
        $("#txtOrdenante").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });
        $("#txtBcoOrigen").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });
        $("#txtBeneficiario").bind('keyup', function (e) { 
            if (e.keyCode == 13) {
                mod.table.column(8).search(this.value).draw();
            }
        });

        $("#txtCuenta").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(10).search(this.value).draw();
            }
        });

        $("#lstTipo").on('change', function (e) {
            mod.table.column(14).search(this.value).draw();
        });

        $("#txtMonto").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(15).search(this.value).draw();
            }
        });

        $("#txtMoneda").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(16).search(this.value).draw();
            }
        });

        $("#lstStatus").on('change', function (e) {
            mod.table.column(18).search(this.value).draw();
        });

        $("#txtRefCore").on('change', function (e) {
            mod.table.column(19).search(this.value).draw();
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
        };

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('incoming.records') !!}',
            order: [0, 'desc'],
            columns: [
                { // 0
                    data: 'id',
                    title: 'Ref.',
                    searchable: true,
                    render: function (data) {
                        return '<span class=""><strong>' + 'CBPIC' + data + '</strong></span>';
                    }
                },
                { // 1
                    data: 'created_at',
                    title: 'Fecha',
                    searchable: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                { // 2
                    data: 'updated_at',
                    title: 'Última actualización',
                    visible: false,
                    searchable: false,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                { // 3
                    data: 'ic_bco_benef',
                    title: 'Banco Beneficiario',
                    searchable: true,
                    render: function (data, type, row) {
                        if(row.ic_bco_benef_otro != "" && row.ic_bco_benef_otro != null ){
                            return row.ic_bco_benef_otro
                        } else {
                            return row.ic_bco_benef;
                        }
                    }
                },
                { // 4
                    data: 'ic_bco_benef_id',
                    title: 'ID Banco Beneficiario',
                    searchable: false,
                    visible: false,
                    render: function (data, type, row) {
                        if(row.ic_bco_benef_id_otro != "" && row.ic_bco_benef_id_otro != null ){
                            return row.ic_bco_benef_id_otro
                        } else {
                            return row.ic_bco_benef_id;
                        }
                    }
                },
                { // 5
                    data: 'ic_ordenante',
                    title: 'Ordenante',
                    searchable: true,
                },
                { // 6
                    data: 'ic_bco_origen',
                    title: 'Banco Originador',
                    searchable: true,
                },
                { // 7
                    data: 'ic_cod_cli',
                    title: 'Código cliente',
                    searchable: false,
                    visible: false,
                },
                { // 8
                    data: 'ic_nombre_benef',
                    title: 'Beneficiario / CLiente',
                    searchable: true,
                },
                { // 9
                    data: 'ic_nombre_cli',
                    title: 'Beneficiario / CLiente',
                    visible: false,
                    searchable: false,
                },
                { // 10
                    data: 'ic_cuenta_cli',
                    title: 'Cuenta (Cliente)',
                    searchable: true,
                },
                { // 11
                    data: 'ic_concepto',
                    title: 'Concepto de pago',
                    searchable: false,
                    visible: false,
                },
                { // 12
                    data: 'ic_pais_ord',
                    title: 'Cod país',
                    searchable: false,
                    visible: false,
                },
                { // 13
                    data: 'ic_pais_ord_nombre',
                    title: 'Nombre país',
                    searchable: true,
                    visible: false,
                },
                { // 14
                    data: 'ic_tipo',
                    title: 'Tipo',
                    searchable: true,

                },
                { // 15
                    data: 'ic_monto',
                    title: 'Monto',
                    searchable: true,
                    render: function (data) {
                        return '<span class="">'+ $.fn.dataTable.render.number(',', '.', 2, '').display(data) +'</span>';
                    }
                },
                { // 16
                    data: 'ic_moneda',
                    title: 'Moneda',
                    searchable: true
                },
                { // 17
                    data: 'ic_comision',
                    title: 'Comision',
                    searchable: false,
                    visible:false,
                    render: function (data) {
                        return '<span class="">'+formatMoney(data)+'</span>';
                    }
                },
                { // 18
                    data: 'ic_status',
                    title: 'Estatus',
                    searchable: true,
                    render: function (data) {
                        var code = data != null && data !== '' ? String(data) : '';
                        var label = incomingStatusLabels[code];
                        if (!label) {
                            return code;
                        }
                        var cls = 'label bg-color-grayDark';
                        switch (code) {
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_NOTIFICADO !!}':
                                cls = 'label bg-color-yellow';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_EN_REVISION !!}':
                                cls = 'label label-success';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_RECHAZADO !!}':
                                cls = 'label label-danger';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_EJECUTADO !!}':
                                cls = 'label label-primary';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_LIBERADO_POR_BANCO !!}':
                                cls = 'label bg-color-grayDark';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_ENVIADO_AL_CORE !!}':
                                cls = 'label label-warning';
                                break;
                            case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_COMPLIANCE !!}':
                                cls = 'label bg-color-grayDark';
                                break;
                        }
                        return "<span class='" + cls + "'> " + label + "</span>";
                    }
                },
                { // 19
                    data: 'ic_core_refer',
                    title: 'Ref. Core',
                    searchable: true,
                },
                { // 20
                    data: 'ic_core_codigo',
                    title: 'Solicitud Core',
                    visible: false,
                    searchable: false,
                },
                { // 21
                    data: 'ic_coment',
                    title: 'Comentarios',
                    visible: false,
                    searchable: false,
                },
                { // 22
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

                        if(data.ic_core == 1){

                            return '<div class="">' + btnPdf +'</div>';

                        }else{
                            return '<div class="">' + btnPdf +' ' + btnEdit  + '</div>';

                        }
                    }
                }
            ],
            sDom: "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            buttons: [
                {
                    extend: 'excel',
                    className: 'btn btn-default',
                    text: '<i class="fa fa-file-excel-o"></i>',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21]
                    }
                },
            ],
            lengthMenu: [10, 25, 50, 100, 500],
            language: {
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
            autoWidth: true,
            columnDefs: [
                {
                    "className": "text-center", "targets": "_all"
                }
            ],
            initComplete: function (settings, json) {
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
