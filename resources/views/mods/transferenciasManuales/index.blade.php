<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span> > {!! $description !!}</span>@endif
        </h1>
    </div>

</div>
<div class="navbar">
    <div class="container-fluid">
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.internal();"
                data-toggle="tooltip"
                data-placement="top" title="Crear transferencia interna">
            <i class="fa fa-file-text"></i> Crear Internas
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.external();"
                data-toggle="tooltip"
                data-placement="top" title="Crear transferencia externa"
                style="margin-left: 10px;">
            <i class="fa fa-file-text"></i> Crear Externas
        </button>
        <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.bancamigaExternal();"
                data-toggle="tooltip"
                data-placement="top" title="Crear transferencia Bancamiga externa"
                style="margin-left: 10px;">
            <i class="fa fa-file-text"></i> Crear Externas Bancamiga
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
                    <h2>Auditoria de Logs </h2>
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
                        <div class="table-responsive">
                            <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                                <thead>
                                    <tr>
                                        <th data-hide="phone">Ref.</th>
                                        <th data-hide="phone">Tipo</th>
                                        <th data-hide="phone">Fecha</th>
                                        <th data-hide="phone">Canal</th>
                                        <th data-hide="phone">Usuario</th>
                                        <th data-hide="phone">Cliente</th>
                                        {{-- <th data-hide="phone">Cuenta origen</th>
                                        <th data-hide="phone">Cuenta beneficiario</th> --}}
                                        <th data-hide="phone">Beneficiario</th>
                                        <th data-hide="phone">Cantidad</th>
                                        <th data-hide="phone">Moneda</th>
                                        <th data-hide="phone">Banco Beneficiario</th>
                                        <th data-hide="phone">Estatus</th>
                                        <th data-hide="phone">Motivo de Rechazo</th>
                                        <th data-hide="phone">Corresponsal</th>
                                        <th data-hide="phone">Referencia</th>
                                        <th data-hide="phone">Referencia Core</th>
                                    </tr>
                                    <tr>
                                        <th>
                                            <input type="text" id="txtTranCod" class="form-control form-control-sm"
                                                placeholder="Buscar Ref." autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <select id="lstTranTipo" class="form-control form-control-sm">
                                                <option value="" selected>Todos</option>
                                                <option value="I">Interna</option>
                                                <option value="E">Externa</option>
                                                {{-- <option value="EB">Externa Bancamiga</option> --}}
                                            </select>
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranFchValor" class="form-control form-control-sm"
                                                placeholder="Buscar Fecha" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <select id="lstCanalOrigen" class="form-control form-control-sm">
                                                <option value="" selected>Todos</option>
                                                <option value="E">E-banking</option>
                                                <option value="C">Canales</option>
                                            </select>
                                        </th>
                                        <th>
                                            <input type="text" id="txtCreadoPor" class="form-control form-control-sm"
                                                placeholder="Buscar Usuario" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtPerSncorto" class="form-control form-control-sm"
                                                placeholder="Buscar Cliente" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranBenefNomb" class="form-control form-control-sm"
                                                placeholder="Buscar Beneficiario" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranMonto" class="form-control form-control-sm"
                                                placeholder="Buscar Cantidad" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <select id="lstMonedas" class="form-control form-control-sm">
                                                <option value="" selected>Todos</option>
                                                @foreach ($monedas as $km => $vm)
                                                    <option value="{{$km}}">{!! $vm !!}</option>
                                                @endforeach
                                            </select>
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranBco1Nomb" class="form-control form-control-sm"
                                                placeholder="Buscar Banco Beneficiario" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <select id="lstTranStatus" class="form-control form-control-sm">
                                                <option value="" selected>Todos</option>
                                                @foreach (\App\Extentions\Constants::ESTATUS_TBL_SOL_LIST as $k => $v)
                                                    <option value="{{$k}}">{!! $v !!}</option>
                                                @endforeach
                                            </select>
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranAnuladaMotivo" class="form-control form-control-sm"
                                                placeholder="Buscar Motivo de Rechazo" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtCorresponsal" class="form-control form-control-sm"
                                                placeholder="Buscar Corresponsal" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranRefer" class="form-control form-control-sm"
                                                placeholder="Buscar Referencia" autocomplete="off"
                                            />
                                        </th>
                                        <th>
                                            <input type="text" id="txtTranReferCore" class="form-control form-control-sm"
                                                placeholder="Buscar Referencia Core" autocomplete="off"
                                            />
                                        </th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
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

        mod.internal = function () {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('transferManual.formInternal') !!}", this.modal_content);
        };

        mod.external = function () {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('transferManual.formExternal') !!}", this.modal_content);
        };

        mod.bancamigaExternal = function () {
            this.modal.modal({backdrop: 'static', keyboard: false});
            this.modal.modal("show");
            loadURL("{!! route('transferManual.formBancamigaExternal') !!}", this.modal_content);
        };

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('transferManual.records') !!}',
            order: [[0, 'desc']],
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
                    data: 'canal_origen',
                    name: 'canal_origen',
                    title: 'Canal',
                    searchable: true,
                    className: 'text-center',
                    render: function (data, type, row) {
                        switch (data) {
                            case 'E':
                                return "E-banking"
                                break;
                            case 'C':
                                return "Canales"
                                break;
                            default:
                                return ""
                                break;
                        }
                    }
                },
                {
                    data: 'creadoPor',
                    name: 'creadoPor',
                    title: 'Usuario',
                    searchable: true,
                    className: 'text-left',
                    render: function (data, type, row) {
                        if ( data != null && data.user_name != undefined && data.user_name != null) {
                            return data.user_name;
                        }
                        return "";
                    }
                },
                {
                    data: 'per_sncorto',
                    name: 'per_personas.per_sncorto',
                    title: 'Cliente DT',
                    searchable: true,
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
                    data: 'tran_refer_core',
                    name: 'tran_refer_core',
                    title: 'Referencia Core',
                    searchable: true,
                    visible: true,
                },
            ],
            sDom: "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            buttons: [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
            ],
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
            initComplete: function (settings, json) {
                $('#datatable_filter input').unbind();
                $('#datatable_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table.api().search(this.value).draw();
                    }
                });
            }
        });

        // mod.table.on('draw', function () {
        //     $('.xeditable').editable({
        //         mode: 'inline', //popup
        //         ajaxOptions: {
        //             type: 'post',
        //             dataType: 'json'
        //         }
        //     });
        // });

        $(`#txtTranCod`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(0).search(this.value).draw();
            }
        });

        $(`#lstTranTipo`).bind('change', function () {
            mod.table.column(1).search(this.value).draw();
        });

        $("#txtTranFchValor").datepicker({
            dateFormat: "dd-mm-yy", changeMonth: true, numberOfMonths: 3
        }).on("change", function () {
            mod.table.ajax.url(
                '{!! route('transferManual.records') !!}?fechaValor=' + $.datepicker.formatDate("dd.mm.yy", $("#txtTranFchValor").datepicker('getDate'))
            ).load();
        });

        $(`#lstCanalOrigen`).bind('change', function (e) {
            mod.table.column(3).search(this.value).draw();
        });

        $(`#txtCreadoPor`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(4).search(this.value).draw();
            }
        });

        $(`#txtPerSncorto`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(5).search(this.value).draw();
            }
        });

        $(`#txtTranBenefNomb`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(6).search(this.value).draw();
            }
        });

        $(`#txtTranMonto`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(7).search(this.value).draw();
            }
        });

        $(`#lstMonedas`).bind('change', function (e) {
            mod.table.column(8).search(this.value).draw();
        });

        $(`#txtTranBco1Nomb`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(9).search(this.value).draw();
            }
        });

        $(`#lstTranStatus`).bind('change', function (e) {
            mod.table.column(10).search(this.value).draw();
        });

        $(`#txtTranAnuladaMotivo`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(11).search(this.value).draw();
            }
        });

        $(`#txtCorresponsal`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(12).search(this.value).draw();
            }
        });

        $(`#txtTranRefer`).bind('keyup', function (e) {
            if (e.keyCode == 13) {
                mod.table.column(13).search(this.value).draw();
            }
        });

        $(`#txtTranReferCore`).bind('keyup', function (e) {
            if (e.keyCode == 13) {  
                mod.table.column(14).search(this.value).draw();
            }
        })
    };
    pagefunction();


</script>
