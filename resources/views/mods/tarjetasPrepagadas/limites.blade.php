<div class="modal-header">
    <h3 class="modal-title">{!! $titulo !!}</h3>
</div>
<div class="modal-body">
    <fieldset class=" smart-form mb-2">
        <div class="row">
            <section class="col col-6">
                <label for="">Descripcion</label>
                <label class="input">
                    <input type="email" name="desc" id="desc" value="" readonly>
                </label>
            </section>
            @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Monto', 'name'=>'monto', 'value' => "", 'col'=>'6' ])
        </div>
        <div class="container-fluid text-right">
            <button class="btn btn-success padding-5 pull-right" onclick="mod.guardarLimi()">
                <i class="fa fa-check-circle" aria-hidden="true"></i>
                Guardar
            </button>
        </div>
        <input type="email" name="id" id="id" value="" readonly hidden>
    </fieldset>
    <table id="datatable_2" class="table table-condensed table-bordered" width="100%">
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
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {


        mod.SelectLimites = function (id) {
            $.post("{!! route('tdp.get_limites') !!}", {
                id: id,
            }, function (row) {
                $("#id").val(row.id);
                $("#desc").val(row.descripcion);

                let montoFmt = parseFloat(row.monto)
                if(!isNaN(montoFmt)){
                    $("#monto").val(montoFmt.toFixed(2)).trigger("blur")
                }

            });
        };

        mod.guardarLimi = function () {

            var monto = $("#monto").val();
            var id = $("#id").val();

            if (id === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>El Id de la comision No se encontro</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#id").focus();
                return false;
            }

            if (monto === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe llenar el campo monto</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#monto").focus();
                return false;
            }

            $.SmartMessageBox({
                title: "Guardar Limite",
                content: "¿Está seguro que desea continuar con la operación?",
                buttons: '[No][Si]'
            }, function (ButtonPressed) {
                if (ButtonPressed === "Si") {

                    $.post("{!! route('tdp.limites') !!}", {
                        id: id,
                        monto: monto,
                    }, function (response) {

                        if (response.ok == true) {

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-check'></i> <i>Límites actualizados exitosamente</i>",
                                color: "#659265",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            $("#monto").val("");
                            $("#id").val("");
                            $("#desc").val("");
                            mod.table_2.ajax.reload()
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-exclamation-circle'></i>" + response.msg,
                                color: "#921f23",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    });
                }
            });

        };

        mod.table_2 = $('#datatable_2').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            ajax: '{!! route('tdp.limites_records') !!}',
            order: [[0, 'asc']],
            columns: [
                {data: 'id', title: 'id', searchable: true, visible:false},
                {data: 'descripcion', title: 'ddd Descripcion', searchable: true},
                {
                    data: 'monto',
                    title: 'Monto',
                    searchable: true,
                    visible: true,
                    className: 'text-right',
                    render: function (data, type, row) {
                        let montoFmt = parseFloat(data)
                        if(!isNaN(montoFmt)){
                            return `<span class="currencyCol">${montoFmt.toFixed(2)}</span>`
                        }
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn = "";

                        btn += '<a  href="javascript:mod.SelectLimites(\'' + data.id + '\');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-search"></i> Información\n' +
                            '            </a>';


                        return '<div class="btn-group">' + btn + '</div>';
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'l>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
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

            "initComplete": function (settings, json) {
                $('#datatable_2_filter input').unbind();
                $('#datatable_2_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table_2.search(this.value).draw();
                    }
                });
            },

            drawCallback: function(settings) {
                loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {
                    var e = $(".currencyCol");
                    e.priceFormat({
                        centsSeparator: '.',
                        thousandsSeparator: ',',
                        limit: 20,
                        centsLimit: 2
                    });
                });
                $(".currencyCol").trigger("blur")
            }

        });

    };

    pagefunction();

</script>
