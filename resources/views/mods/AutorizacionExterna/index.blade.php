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

                @if(count($data_status) > 0)
                    <button class="btn btn-success navbar-btn" onclick="mod.oper('Estatus');"
                            data-toggle="tooltip"
                            data-placement="top" title="Cambio de status">
                        <i class="fa fa-pencil"></i> Autorizar Transferencias
                    </button>

            <button class="btn btn-danger navbar-btn" onclick="mod.oper('decline');"
                    data-toggle="tooltip"
                    data-placement="top" title="Cambio de status">
                <i class="fa fa-pencil"></i> Rechazar Transferencias
            </button>
                @endif

            <button class="btn btn-primary navbar-btn" onclick="mod.xls();"
                    data-toggle="tooltip"
                    data-placement="top" title="PDF Pendientes">
                <i class="fa fa-file-excel-o"></i> PDF Pendientes por Autorizar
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
                                <th>Acciones</th>
                                <th hidden>Cliente Originador</th>
                                <th hidden>Bancamiga ID</th>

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
                                        <option value="1">Revisada</option>
                                        <option value="C">Compliance</option>
                                        <option value="A">Ejecutado</option>
                                        <option value="X">Rechazada</option>
                                        <option value="6">En proceso</option>
                                        <option value="7">Aprobada</option>
                                        <option value="4">Pendiente por ejecutar</option>
                                        <option value="5">Pendiente por autorizar</option>
                                        <option value="8">Pendiente de aprobacion</option>
                                        <option value="T">Autorizado</option>


                                    </select>
                                </th>
                                <th></th>

                                <th>
                                    <input type="text" class="form-control form-control-sm" id="txtMotivo"
                                           autocomplete="off"
                                           placeholder="Buscar Motivo de Rechazo">
                                </th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th hidden></th>
                                <th hidden></th>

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
    // pagefunction
    var pagefunction = function () {

        // mod.Estatus = function (id) {
        //     if (id != null) {
        //
        //         this.modal.modal({backdrop: 'static', keyboard: false});
        //         this.modal.modal("show");
        //         loadURL("AutorizacionExterna/" + id + "/status", this.modal_content);
        //
        //     }
        // };

        mod.xls =  function(){
            this.modal.modal("show");
            loadURL("{!! route('AutorizacionExterna.reporte') !!}", this.modal_content);
{{--            window.open("{!! route('AutorizacionExterna.totalization',['2022-01-10','2022-03-10']) !!}");--}}
        }

        mod.Pdf = function (id) {
            if (id != null) {

                // this.modal.modal({backdrop: 'static', keyboard: false});
                // this.modal.modal("show");
                // loadURL("Autorizacion/" + id + "/status", this.modal_content);
                window.open("AutorizacionExterna/" + id + "/ver", 'TRAN' + id, 'width=500,height=600');


            }
        };

        // mod.Delete = function (id) {
        //     if (id != null) {
        //
        //         this.modal.modal({backdrop: 'static', keyboard: false});
        //         this.modal.modal("show");
        //         loadURL("AutorizacionExterna/" + id + "/decline", this.modal_content);
        //
        //
        //
        //     }
        // };



        mod.oper = function (action) {
            var data = mod.table.rows({selected: true}).data();

            if (data.length == 1) {

                switch (action) {
                    case 'Estatus':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("AutorizacionExterna/" + data[0].tran_cod + "/status", this.modal_content);
                        break;

                    case 'decline':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("AutorizacionExterna/" + data[0].tran_cod + "/decline", this.modal_content);
                        break;



                }
            }else if (data.length > 1) {
                var ids = '';
                for (var x = 0; x < data.length; x++) {

                    ids += ',' + data[x].tran_cod;
                }
                ids = ids.substr(1);

                switch (action) {
                    case 'Estatus':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("AutorizacionExterna/" + ids + "/status", this.modal_content);
                        break;

                    case 'decline':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("AutorizacionExterna/" + ids+ "/decline", this.modal_content);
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
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        };

        mod.getData = function () {
            var desde = $("#txtDesde").val();
            var hasta = $("#txtHasta").val();
            mod.table.ajax.url('{!! route('AutorizacionExterna.records') !!}?d=' + desde + '&h=' + hasta).load();
        };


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

            mod.table.ajax.url('{!! route('AutorizacionExterna.records') !!}?d=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate')) + '&h=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFecha").datepicker('getDate'))).load();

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
                mod.table.column(8).search(this.value).draw();
            }
        });

        $("#lstStatus").bind('change', function (e) {
            mod.table.column(17).search(this.value).draw();
        });

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: {
                style: 'multi'
            },
            ajax: '{!! route('AutorizacionExterna.records') !!}',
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
                    visible: false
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
                                return "<span class='label label-success'> Revisada</span>";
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
                }, {
                    data: 'corresponsal',
                    name: 'cust.per_sncorto',
                    title: 'Corresponsal',
                    searchable: true
                },
                {
                    data: 'tran_refer',
                    name: 'referencia',
                    title: 'Referencia',
                    searchable: true,


                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btnEdit = "";
                        var btnDelete = "";
                        var btnPrint = "";

{{--                        @if($privileges['edit'] == true)--}}
{{--                            btnEdit = '<a  href="javascript:mod.Estatus(' + data.tran_cod + ');" class="btn btn-info" data-toggle="tooltip"\n' +--}}
{{--                            '                    data-placement="top" title="Autorizar">\n' +--}}
{{--                            '                <i class="fa fa-check"></i>\n' +--}}
{{--                            '            Autorizar</a>';--}}
{{--                        @endif--}}
                            @if($privileges['pdf'] == true)
                            btnPrint = '<a  href="javascript:mod.Pdf(' + data.tran_cod + ');"  class="btn btn-success"  data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver solicitud del registro seleccionado">\n' +
                            '                <i class="fa fa-file-pdf-o"></i> \n' +
                            '            Ver Solicitud</a>\n';
                        @endif
{{--                            @if($privileges['delete'] == true)--}}
{{--                            btnDelete = '<a  href="javascript:mod.Delete(' + data.tran_cod + ');" class="btn btn-danger " data-toggle="tooltip"\n' +--}}
{{--                            '                    data-placement="top" title="Modificar un registro">\n' +--}}
{{--                            '                <i class="fa fa-close   "></i>\n' +--}}
{{--                            '            Rechazar</a>';--}}
{{--                        @endif--}}

                            return '<div class="btn-group">' + btnEdit + btnDelete + btnPrint  + '</div>';
                    }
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


                }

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
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 21, 22, 23]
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
    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);


</script>
