<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-8">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> Transferencias de e-banking
        </h1>
    </div>
    <div class="col-xs-12 col-sm-5 col-md-5 col-lg-4">
        <ul id="sparks" class="">

            @foreach($resumen as $moneda => $res)

                <li class="sparks-info">
                    <h5> {!! $moneda !!} <span class="txt-color-blue">{!! number_format($res['total']) !!}</span></h5>
                    <div class="sparkline txt-color-blue hidden-mobile hidden-md hidden-sm">
                        @foreach($res['items'] as $row)
                            {!! $row !!},
                        @endforeach
                    </div>
                </li>

            @endforeach
        </ul>
    </div>
</div>

<div class="navbar">
    <div class="container-fluid">

        @if(count($data_status) > 0)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('status');"
                    data-toggle="tooltip"
                    data-placement="top" title="Agregar un registro">
                <i class="fa fa-plus-circle"></i> Cambio de status
            </button>
        @endif

            <button class="btn btn-default navbar-btn" onclick="mod.oper('corresponsal');"
                    data-toggle="tooltip"
                    data-placement="top" title="Cambio de Corresponsal">
                <i class="fa fa-bank"></i> Cambio de Corresponsal
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('upload');"
                    data-toggle="tooltip"
                    data-placement="top" title="Cambio de Corresponsal">
                <i class="fa fa-bank"></i> Comprobante de transferencia
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('upload_soporte_adicional');"
                    data-toggle="tooltip"
                    data-placement="top" title="Soportes adicionales">
                <i class="fa fa-file-text-o"></i> Soportes adicionales
            </button>

        @if($privileges['upload_debida_diligencia'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('upload_debida_diligencia');"
                    data-toggle="tooltip"
                    data-placement="top" title="Debida diligencia">
                <i class="fa fa-folder-open-o"></i> Debida diligencia
            </button>
        @endif


        @if($privileges['autorizar'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('autorizar');"
                    data-toggle="tooltip"
                    data-placement="top" title="Agregar un registro">
                <i class="fa fa-plus-circle"></i> Autorizar
            </button>
        @endif

        @if($privileges['rechazar'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('rechazar');"
                    data-toggle="tooltip"
                    data-placement="top" title="Agregar un registro">
                <i class="fa fa-plus-circle"></i> Rechazar
            </button>
        @endif

        @if($privileges['compliance'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('compliance');"
                    data-toggle="tooltip"
                    data-placement="top" title="Agregar un registro">
                <i class="fa fa-plus-circle"></i> Compliance
            </button>
        @endif
        @if($privileges['modificar'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('modificar');"
                    data-toggle="tooltip"
                    data-placement="top" title="Modificar un registro">
                <i class="fa fa-edit"></i> Modificar
            </button>
        @endif
        @if($privileges['borrar'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('eliminar');" data-toggle="tooltip"
                    data-placement="top" title="Borrar registro">
                <i class="fa fa-ban"></i> Eliminar
            </button>
        @endif

        @if($privileges['ver'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('ver');" data-toggle="tooltip"
                    data-placement="top" title="Ver el registro seleccionado">
                <i class="fa fa-file-pdf-o"></i> Ver
            </button>
        @endif
        @if($privileges['soportes'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('soportes');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver el registro seleccionado">
                <i class="fa fa-file-pdf-o"></i> Ver soportes
            </button>
        @endif
        @if($privileges['historico'] == true)
            <button class="btn btn-default navbar-btn" onclick="mod.oper('historico');"
                    data-toggle="tooltip"
                    data-placement="top">
                <i class="fa fa-file-text-o"></i> Ver historico
            </button>

            <button class="btn btn-default navbar-btn" onclick="mod.oper('Historico Corresponsal');"
                    data-toggle="tooltip"
                    data-placement="top">
                <i class="fa fa-file-text-o"></i> Historico Corresponsal
            </button>
        @endif

        @if($privileges['ver_txt'] == true)
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('ver_txt');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver el registro seleccionado">
                <i class="fa fa-file-text"></i> Ver Txt
            </button>
        @endif

        @if($privileges['wire_request'] == true)
            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('wire_request');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver el registro seleccionado">
                <i class="fa fa-file-text"></i> Wire transfer request
            </button>
        @endif

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('Reporte_Transferencias');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver reporte de transferencias">
                <i class="fa fa-file-text"></i> Reporte de transferencias
            </button>

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.oper('reporte_historico');"
                    data-toggle="tooltip"
                    data-placement="top" title="Ver reporte de transferencias">
                <i class="fa fa-file-text"></i> Reporte de Historico de transferencias
            </button>

        <form class="navbar-form navbar-right">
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
                        <div class="table-responsive">
                            <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                                <thead>
                                <tr>
                                    <th>Ref.</th>
                                    <th>Tipo</th>
                                    <th>Fecha</th>
                                    <th>Cliente</th>
                                    <th>Cuenta origen</th>
                                    <th>Cuenta Beneficiario</th>
                                    <th>Beneficiario</th>
                                    <th>Cantidad</th>
                                    <th>Moneda</th>
                                    <th>Banco beneficiario</th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th>Estatus</th>
                                    <th>Motivo de Rechazo</th>
                                    <th>Descripción del pago</th>
                                    <th>Corresponsal</th>
                                    <th>N° Referencia</th>
                                    <th hidden>Cliente Originador</th>
                                    <th hidden>Bancamiga ID</th>
                                    <th>Referencia Core</th>
                                    <th hidden>Fecha Autorización</th>

                                </tr>
                                <tr>
                                    <th>
                                        <input id="txtReferencia" type="text" class="form-control form-control-sm"
                                               placeholder="Buscar Ref." autocomplete="off">
                                    </th>

                                    <th>
                                        <select name="" id="lstTipo" class="form-control form-control-sm">
                                            <option value="" selected>Todas</option>
                                            <option value="I">Internas</option>
                                            <option value="E">Externas</option>
                                        </select>
                                    </th>

                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtFecha"
                                               autocomplete="off"
                                               placeholder="Buscar Fecha">
                                    </th>

                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtCliente"
                                               autocomplete="off"
                                               placeholder="Buscar Cliente">
                                    </th>
                                    <th></th>
                                    <th></th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtBenediciario"
                                               autocomplete="off"
                                               placeholder="Buscar Beneficiario">
                                    </th>

                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtCantidad"
                                               autocomplete="off"
                                               placeholder="Buscar Cantidad">
                                    </th>
                                    <th></th>


                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtBanco"
                                               autocomplete="off"
                                               placeholder="Buscar Banco beneficiario">
                                    </th>
                                    <th></th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtIban"
                                               autocomplete="off"
                                               placeholder="Buscar IBAN">
                                    </th>
                                    <th></th>
                                    <th></th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtIntermediario"
                                               autocomplete="off"
                                               placeholder="Buscar Banco Inter">
                                    </th>
                                    <th></th>
                                    <th></th>
                                    <th>
                                        <select type="text" class="form-control form-control-sm" id="lstStatus">
                                            <option value="" selected>Todas</option>
                                            <option value="0">Registrada</option>
                                            <option value="1">Confirmada</option>
                                            <option value="C">Compliance</option>
                                            <option value="A">Ejecutado</option>
                                            <option value="X">Rechazada</option>
                                            <option value="6">En proceso</option>
                                            <option value="7">Aprobada</option>
                                            <option value="4">Pendiente por ejecutar</option>
                                            <option value="5">Pendiente por autorizar</option>
                                            <option value="8">Pendiente de aprobacion</option>
                                            <option value="K">En revision</option>
                                            <option value="Q">Pendiente por enviar</option>
                                            <option value="T">Autorizado</option>
                                            <option value="L">Lista para enviar</option>
                                            <option value="S">Pendiente por Soportes</option>
                                            <option value="N">No Procesado</option>
                                            <option value="O">Debito en proceso</option>
                                            <option value="P">Debitado del core</option>


                                        </select>
                                    </th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtMotivo"
                                               autocomplete="off"
                                               placeholder="Motivo">
                                    </th>

                                    <th></th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtCorresponsal"
                                               autocomplete="off"
                                               placeholder="Corresponsal">
                                    </th>

                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="txtRefer"
                                               autocomplete="off"
                                               placeholder="Referencia">
                                    </th>

                                    <th></th>
                                    <th hidden></th>
                                    <th>
                                        <input type="text" class="form-control form-control-sm" id="refe_core"
                                               autocomplete="off"
                                               placeholder="Buscar por refe core">
                                    </th>
                                    <th hidden></th>

                                    <th hidden></th>
                                    <th hidden></th>
                                    <th hidden></th>
                                    <th hidden></th>
                                    <th hidden></th>
                                    <th hidden></th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot></tfoot>
                            </table>
                        </div>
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
    mod.oper = function (action) {

        let freepass = false; /*Flag para opciones que no necesitan seleccionar data de la tabla*/


        var data = mod.table.rows({selected: true}).data();

        if (data.length == 1) {

            switch (action) {
                case 'status':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/status", this.modal_content);
                    break;

                case 'upload':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/upload", this.modal_content);
                    break;

                case 'upload_soporte_adicional':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/upload_soporte_adicional", this.modal_content);
                    break;

                case 'upload_debida_diligencia':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/upload_debida_diligencia", this.modal_content);
                    break;

                case 'corresponsal':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/corresponsal", this.modal_content);
                    break;

                case 'soportes':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/soportes", this.modal_content);
                    break;
                case 'ver':
                    window.open("transferencias/" + data[0].tran_cod + "/ver", 'TRAN' + data[0].tran_cod, 'width=500,height=600');
                    break;
                case 'historico':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/historico", this.modal_content);
                    console.log('hola2');
                    break;

                case 'ver_txt':
                    // this.modal.modal({backdrop: 'static', keyboard: false});
                    // this.modal.modal("show");
                    window.open("transferencias/" + data[0].tran_cod + "/vertxt");
                    break;

                case 'wire_request':
                    // this.modal.modal({backdrop: 'static', keyboard: false});
                    // this.modal.modal("show");
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/wire_view/" + data[0].tran_cod, this.modal_content);
                    // window.open("transferencias/wire_view/" + data[0].tran_cod );

                    // window.open("transferencias/" + data[0].tran_cod + "/wire_request");
                    break;

                case 'Historico Corresponsal':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + data[0].tran_cod + "/historico_corresponsal", this.modal_content);
                    break;

                case 'Reporte_Transferencias':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/totalization", this.modal_content);
                    freepass = true; /*Activar Flag*/
                    break;
            }
        } else if (data.length > 1) {
            var ids = '';
            for (var x = 0; x < data.length; x++) {

                ids += ',' + data[x].tran_cod;
            }
            ids = ids.substr(1);

            switch (action) {
                case 'status':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + ids + "/status", this.modal_content);
                    break;

                case 'corresponsal':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/" + ids + "/corresponsal", this.modal_content);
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
        } else {
            switch (action) {
                case 'Reporte_Transferencias':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("transferencias/totalization", this.modal_content);
                    freepass = true; /*Activar Flag*/
                    break;

                case 'reporte_historico':
                    this.modal.modal({backdrop: 'static', keyboard: false});
                    this.modal.modal("show");
                    loadURL("{!! route('transferencias.reporte_historico_view') !!}", this.modal_content);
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
    ;


    var pagefunction = function () {

        mod.getData = function () {
            var desde = $("#txtDesde").val();
            var hasta = $("#txtHasta").val();
            mod.table.ajax.url('{!! route('transferencias.records') !!}?d=' + desde + '&h=' + hasta).load();
        };

        @if($pending > 0)
        var pending = "{!! $pending !!}"
        $.smallBox({
            title: "ALERTA!!",
            content: `Existen ${pending} transacciones pendientes por Autorizar/Ejecutar`,
            color: "rgba(230,185,17,0.98)",
            iconSmall: "fa fa-times fa-2x fadeInRight animated",
            // timeout: 4000
        });
        @endif

        $("#txtReferencia").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });

        $("#lstTipo").bind('change', function (e) {
            mod.table.column(1).search(this.value).draw();
        });


        $("#txtFecha").datepicker({
            dateFormat: "dd-mm-yy",
            defaultDate: "+1w",
            changeMonth: true,
            numberOfMonths: 3
        }).on("change", function () {

            mod.table.ajax.url('{!! route('transferencias.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

        });


        $("#txtCliente").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(3).search(this.value).draw();
            }
        });

        $("#txtBenediciario").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $("#txtCantidad").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });

        $("#txtBanco").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(9).search(this.value).draw();
            }
        });


        $("#lstStatus").bind('change', function (e) {
            mod.table.column(17).search(this.value).draw();
        });

        $("#txtMotivo").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(18).search(this.value).draw();
            }
        });
        $("#txtCorresponsal").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(20).search(this.value).draw();
            }
        });
        $("#txtRefer").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(21).search(this.value).draw();
            }
        });

        $("#refe_core").bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(24).search(this.value).draw();
            }
        });

        // Setup - add a text input to each footer cell
        // $('#datatable thead tr').clone(true).appendTo('#datatable thead');
        // $('#datatable thead tr:eq(1) th').each(function (i) {
        //     var title = $(this).text();
        //     $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Buscar ' + title + '" />');
        //
        //     $('input', this).on('keyup change', function () {
        //         if (mod.table.column(i).search() !== this.value) {
        //             mod.table
        //                 .column(i)
        //                 .search(this.value)
        //                 .draw();
        //         }
        //     });
        // });

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('transferencias.records') !!}',
            lengthMenu: [[10, 25, 50, 100, 200, 300, -1], [10, 25, 50, 100, 200, 300, "Todos"]],
            order: [0, 'desc'],
            columns: [

                {
                    data: 'tran_cod',
                    name: 'cmu_sol_transf.tran_cod',
                    title: 'Ref.',
                    searchable: true,
                    render: function (data) {
                        return '<span class="txt-color-greenDark"><strong>' + 'CBPSD' + data + '</strong></span>';
                    }
                },
                {
                    data: 'tran_tipo_transf',
                    name: 'cmu_sol_transf.tran_tipo_transf',
                    title: 'Tipo',
                    width: '10%',
                    searchable: true,
                    render: function (data) {
                        var tipo = data;
                        var color = "txt-color-green";
                        if (data == 'I') {
                            tipo = "Interna";
                            color = "txt-color-green";
                        }
                        if (data == 'E') {
                            tipo = "Externa";
                            color = "txt-color-red";
                        }

                        return '<strong class="' + color + '">' + tipo + '</strong>';
                    }
                },
                {
                    data: 'tran_fch_valor',
                    name: 'cmu_sol_transf.tran_fch_valor',
                    title: 'Fecha',
                    width: '10%',
                    searchable: true,
                    render: $.fn.dataTable.render.moment('YYYY-MM-DD HH:mm:ss', 'DD-MM-YYYY')
                },
                {
                    data: 'per_sncorto',
                    name: 'per_personas.per_sncorto',
                    title: 'Cliente',
                    searchable: true,
                    className: 'text-left'
                },
                {
                    data: 'tran_ccuenta',
                    name: 'cmu_sol_transf.tran_ccuenta',
                    title: 'Cuenta origen',
                    visible: false,
                    className: 'text-left'
                },
                {
                    data: 'tran_benef_cta',
                    name: 'cmu_sol_transf.tran_benef_cta',
                    title: 'Cuenta beneficiario',
                    visible: false,
                    className: 'text-left'
                },
                {
                    data: 'tran_benef_nomb',
                    name: 'cmu_sol_transf.tran_benef_nomb',
                    title: 'Beneficiario',
                    searchable: true,
                    className: 'text-left'
                },
                {
                    data: 'tran_monto',
                    name: 'cmu_sol_transf.tran_monto',
                    title: 'Cantidad',
                    width: '10%',
                    searchable: true,
                    className: 'text-right',
                    render: function (data, type, row) {
                        return '<span class="text-right"><strong>' + $.fn.dataTable.render.number(',', '.', 2, '').display(data) + '</strong></span>';
                    }
                },
                {
                    data: 'tran_moneda',
                    name: 'cmu_sol_transf.tran_moneda',
                    title: 'Moneda',
                    searchable: true
                },
                {
                    data: 'tran_bco1_nomb',
                    name: 'cmu_sol_transf.tran_bco1_nomb',
                    title: 'Banco Beneficiario',
                    searchable: true
                },
                {
                    data: 'tran_bco1_pais',
                    name: 'cmu_sol_transf.tran_bco1_pais',
                    title: 'PAIS',
                    searchable: false,
                    visible: false,
                    render: function (data) {
                        if (data != null) {
                            @foreach($countries as $country)
                            var code = '{!! $country->zpa_scodigo !!}'
                            if (data === code)
                                return '{!! $country->zpa_snombre !!}'
                            @endforeach
                                return ' '
                        } else {
                            return ' '
                        }
                    }
                },
                {
                    data: 'tran_bco1_iban',
                    name: 'cmu_sol_transf.tran_bco1_iban',
                    title: 'IBAN',
                    visible: false,
                    searchable: true
                },
                {
                    data: 'tran_bco1_swift',
                    name: 'cmu_sol_transf.tran_bco1_swift',
                    title: 'SWIFT',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_bco1_aba',
                    name: 'cmu_sol_transf.tran_bco1_aba',
                    title: 'ABA',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_bco2_nomb',
                    name: 'cmu_sol_transf.tran_bco2_nomb',
                    title: 'BANCO INTERMEDIARIO',
                    visible: false,
                    searchable: true
                },
                {
                    data: 'tran_bco2_swift',
                    name: 'cmu_sol_transf.tran_bco2_swift',
                    title: 'SWIFT',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_bco2_aba',
                    name: 'cmu_sol_transf.tran_bco2_aba',
                    title: 'ABA',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_status', name: 'cmu_sol_transf.tran_status', title: 'Estatus', searchable: true,
                    render: function (data) {

                        var r = "";
                        switch (data) {

                            case "0":
                                return "<span class='label bg-color-yellow'> Registrada</span>";
                            case "1":
                                return "<span class='label label-success'> Confirmada</span>";
                            case "C":
                                return "<span class='label bg-color-grayDark'> Compliance</span>";
                            case "A":
                                return "<span class='label label-primary'> Ejecutado</span>";
                            case "X":
                                return "<span class='label label-danger'> Rechazada</span>";
                            case "6":
                                return "<span class='label bg-color-yellow'>En proceso</span>";
                            case "7":
                                return "<span class='label bg-color-blueDark'> Ejecutado</span>";
                            case "8":
                                return "<span class='label bg-color-blueLight'> Pendiente de aprobacion</span>";
                            case "5":
                                return "<span class='label bg-color-orange'> Pendiente por autorizar</span>";
                            case "4":
                                return "<span class='label bg-color-purple'>Pendiente por ejecutar</span>";
                            case "T":
                                return "<span class='label bg-color-greenDark'> Autorizado</span>";
                            case "K":
                                return "<span class='label bg-color-yellow'> En revision</span>";
                            case "Q":
                                return "<span class='label bg-color-grayDark'> Pendiente por enviar</span>";
                            case "L":
                                return "<span class='label bg-color-grayDark'>Lista para enviar </span>";
                            case "S":
                                return "<span class='label bg-color-grayDark'>Pendiente por Soportes</span>";
                            case "N":
                                return "<span class='label bg-color-grayDark'>No Procesado</span>";
                            case "O":
                                return "<span class='label bg-color-orange'>Débito en proceso</span>";
                            case "P":
                                return "<span class='label label-success'>Debitado core</span>";

                        }
                        return '<span class="label label-danger"> ' + data + '</span>';
                    }
                },
                {
                    data: 'tran_anulada_motivo',
                    name: 'cmu_sol_transf.tran_anulada_motivo',
                    title: 'Motivo de Rechazo',
                    searchable: true
                },
                {
                    data: 'tran_prop_otros',
                    name: 'cmu_sol_transf.tran_benef_dpago',
                    title: 'Descripción del pago',
                    searchable: false,
                    visible: false,
                },
                {
                    data: 'corresponsal',
                    name: 'cust.per_sncorto',
                    title: 'Corresponsal',
                    searchable: true,
                    render: function (data, type, row) {
                        if(row.tran_icustodio != null){
                            // Parece ilógico...
                            return row.corresponsal
                        }else
                        if(row.tipo_uso == "A" && row.tcuenta_nostro_id != null){
                            return row.tcuenta_nostro_nombre
                        }else{
                            // pero sí, asi funciona...
                            return row.corresponsal
                        }
                    }
                },
                {
                    data: 'tran_refer',
                    title: 'Referencia',
                    searchable: true,
                    visible: true,

                },
                {
                    data: 'cli_bncmiga_name',
                    name: 'Usuario Bancamiga',
                    title: 'Cliente Originador',
                    searchable: true,
                    visible: false,


                },
                {
                    data: 'cli_bncmiga_id',
                    name: 'Bancamiga ID',
                    title: 'Bancamiga ID',
                    searchable: true,
                    visible: false,


                },
                {
                    data: 'tran_refer_core',
                    name: 'tran_refer_core',
                    title: 'Referencia Core',
                    searchable: true,
                    visible: true,


                }
                ,
                {
                    data: null,
                    name: null,
                    title: 'Fecha Autorización',
                    searchable: false,
                    visible: false,
                    render: function (data, type, row) {
                        if (data.aud__t)
                            return data.aud__t.created_at
                        else {
                            return ''
                        }
                    }
                },
                {
                    data: 'tran_benef_dir',
                    name: 'cmu_sol_transf.tran_benef_dir',
                    title: 'Dirección Física Final Beneficiario',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_bco1_dir',
                    name: 'cmu_sol_transf.tran_bco1_dir',
                    title: 'Dirección Física Banco Beneficiario',
                    searchable: false,
                    visible: false
                },
                {
                    data: 'tran_benef_country',
                    name: 'cmu_sol_transf.tran_benef_country',
                    title: 'Pais Final Beneficiario',
                    searchable: false,
                    visible: false,
                    render: function (data) {
                        if (data != null) {
                            @foreach($countries as $country)
                            var code = '{!! $country->zpa_scodigo !!}'
                            if (data === code)
                                return '{!! $country->zpa_snombre !!}'
                            @endforeach
                                return ' '
                        } else {
                            return ' '
                        }
                    }

                },
                {
                    data: 'tran_bco1_country',
                    name: 'cmu_sol_transf.tran_bco1_country',
                    title: 'Pais Banco Beneficiario',
                    searchable: false,
                    visible: false,
                    render: function (data) {
                        if (data != null) {
                            @foreach($countries as $country)
                            var code = '{!! $country->zpa_scodigo !!}'
                            if (data === code)
                                return '{!! $country->zpa_snombre !!}'
                            @endforeach
                                return ' '
                        } else {
                            return ' '
                        }
                    }

                },
                {
                    data: 'tconceptos_id',
                    name: 'cmu_sol_transf.tconceptos_id',
                    title: 'ID Concepto',
                    visible: false,
                    className: 'text-left'
                },
                {
                    data: 'tconceptos_nombre',
                    name: 'cmu_sol_transf.tconceptos_nombre',
                    title: 'Concepto',
                    visible: false,
                    className: 'text-left'
                }
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 26, 27, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 21, 22, 23, 24, 25, 28, 29, 30, 31]
                    }
                },
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
                {extend: 'colvis', className: 'btn btn-default', text: '<i class="fa fa-list"></i> Ver'},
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
                    {{--{--}}
                    {{--"render": function (data, type, row, meta) {--}}
                    {{--var titulo = $(mod.table.column(meta.col).header()).text();--}}
                    {{--return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('transferencias.qedit') !!}" data-url="{!! route('transferencias.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                    {{--},--}}
                    {{--"targets": "_all"--}}
                    {{--},--}}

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

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", function () {
        // Enable pusher logging - don't include this in production
        Pusher.logToConsole = true;

        var pusher = new Pusher('385cf4770efb02291e0a', {
            cluster: 'us2'
        });

        var channel = pusher.subscribe('transfer');
        channel.bind('transfer', function (data) {
            $.smallBox({
                title: "ALERTA!!",
                content: `<i class='fa fa-clock-o'></i> ${data.message} <i></i>`,
                color: "rgba(14,197,19,0.98)",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 9000
            });
            mod.table.ajax.reload()

        });


        pagefunction();
    });


</script>
