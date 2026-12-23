<div class="modal-header">
    <h3 class="modal-title">{!! $titulo !!}</h3>
</div>
<div class="modal-body">

    <fieldset class=" smart-form mb-2">

        <div class="row">
            <section class="col col-4">
                <label for="">Concepto</label>
                <label class="input">
                    <input type="text" name="codigo" id="codigo" value="" disabled>
                </label>
            </section>
            <section class="col col-4">
                <label for="">Descripcion</label>
                <label class="input">
                    <input type="email" name="desc" id="desc" value="" readonly>
                </label>
            </section>
            <section class="col col-4">
                <label for="" class="input">Tipo de cobro</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="tipo" id="tipo">
                    <option value="0">Porcentaje</option>
                    <option value="1">Monto</option>

                </select>
            </section>

        </div>

        <div class="row">
            @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Monto', 'name'=>'monto', 'value' => "", 'col'=>'4' ])
            @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Porcentaje', 'name'=>'porce', 'value' => "", 'limit' => 6,'col'=>'4' ])
        </div>

        <div class="container-fluid text-right">
            <button class="btn btn-success padding-5 pull-right" onclick="mod.guardarComi()">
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


        $("#tipo").change(function (){
           let tipo=$("#tipo").val()

            if(tipo == 1){
                $("#monto").attr('readonly', false)
                $("#porce").attr('readonly', true)
                $("#porce").val(0)
            }else{
                $("#monto").attr('readonly', true)
                $("#porce").attr('readonly', false)
                $("#monto").val(0)
            }
        })

        mod.SelectComision = function (id) {
            $.post("{!! route('tdp.get_comsion') !!}", {
                id: id
            }, function (row) {
                $("#id").val(row.id);
                $("#codigo").val(row.concepto);
                $("#desc").val(row.description);

                if(row.porcentaje == 0){
                    $("#monto").attr('readonly', false)
                    $("#porce").attr('readonly', true)
                    $("#monto").val(row.monto)
                    $("#porce").val(0)
                }else{
                    $("#monto").attr('readonly', true)
                    $("#porce").attr('readonly', false)
                    $("#porce").val(row.porcentaje)
                    $("#monto").val(0)
                }

                if(row.concepto == '1469'){
                    $("#porce").attr('disabled', true)
                    $("#tipo").attr('disabled', true)
                    $("#monto").attr('readonly', false)
                }else{
                    $("#porce").attr('disabled', false)
                    $("#tipo").attr('disabled', false)
                }

            });

        };

        mod.guardarComi = function () {


            var monto = $("#monto").val();
            var porce = $("#porce").val();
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

            if (porce === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe llenar el porcentaje</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#porce").focus();
                return false;
            }



            $.SmartMessageBox({
                title: "Guardar Comisión",
                content: "¿Está seguro que desea continuar con la operación?",
                buttons: '[No][Si]'
            }, function (ButtonPressed) {
                if (ButtonPressed === "Si") {

                    $.post("{!! route('tdp.comisiones') !!}", {
                        id: id,
                        porce: porce,
                        monto: monto,
                    }, function (response) {

                        if (response.ok == true) {

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-check'></i> <i>Comision guardada exitosamente</i>",
                                color: "#659265",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                             $("#monto").val("");
                             $("#porce").val("");
                             $("#id").val("");
                             $("#codigo").val("");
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
            ajax: '{!! route('tdp.comisiones_records') !!}',
            order: [[0, 'asc']],
            columns: [
                {data: 'id', title: 'id', searchable: true, visible:false},
                {data: 'concepto', title: 'Codigo de Concepto', searchable: true},
                {data: 'monto', title: 'Monto', searchable: true},
                {data: 'porcentaje', title: 'Porcentaje', searchable: true},
                {data: 'description', title: 'Descripcion', searchable: true},
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn = "";

                        btn += '<a  href="javascript:mod.SelectComision(\'' + data.id + '\');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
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
            }

        });


    };

    pagefunction();

</script>
