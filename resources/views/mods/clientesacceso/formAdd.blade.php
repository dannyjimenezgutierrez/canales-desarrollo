 <div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <fieldset class=" smart-form">

        <div class="row">
            <section class="col col-4">
                <label for="">Codigo</label>
                <label class="input">
                    <input type="text" name="codigo" id="codigo" value="">
                </label>
            </section>
            <section class="col col-4">
                <label for="">Cuenta</label>
                <label class="input">
                    <input type="email" name="cuenta" id="cuenta" value="">
                </label>
            </section>
            <section class="col col-4">
                <label for="" class="input">Tipo De Usuario</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="tipo_usuario" id="tipo_usuario">
                    <option value="1">Master</option>
                    <option value="2">Autorizador</option>
                    <option value="3">Administrador</option>
                    <option value="4">Consultor</option>
                </select>
            </section>

        </div>
        <div class="row">
            <section class="col col-4">
                <label for="">Login</label>
                <label class="input">
                    <input type="text" name="login" id="login" value="">
                </label>
            </section>
            <section class="col col-4">
                <label for="">Correo</label>
                <label class="input">
                    <input type="email" name="email" id="email" value="">
                </label>
            </section>
            <section class="col col-4">
                <label for="">Télefono</label>
                <label class="input">
                    <input type="text" name="telefono" id="telefono" value="">
                </label>
            </section>
        </div>
        <div class="row">
            <section class="col col-4">
                <label for="pt_flag" class="input">Habilitar Prime Trust</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="pt_flag" id="pt_flag">
                    <option value="0">Deshabilitar</option>
                    <option value="1">Habilitar</option>
                </select>
            </section>
            <section class="col col-4">
                <label for="pt_flag" class="input">Habilitar 3% de Comision en Externas</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="trx_flag" id="pt_flag">
                    <option value="1">Deshabilitar</option>
                    <option value="0">Habilitar</option>
                </select>
            </section>

            <section class="col col-4">
                <label for="pt_flag" class="input">Transacciones internas Automaticas</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="trx_flag" id="pt_flag">
                    <option value="1">Habilitar</option>
                    <option value="0">Deshabilitar</option>
                </select>
            </section>
        </div>

        <div class="row">
            <section class="col col-4">
                <label for="total" class="input">Totalizacion</label>
                <select class="form-control form-select form-select-lg w-100 " aria-label=".form-select-lg example"
                        name="total" id="total">
                    <option value="0">Deshabilitar</option>
                    <option value="1">Habilitar</option>
                </select>
            </section>
        </div>
        <div class="container-fluid text-right">
            <button class="btn btn-success padding-5 pull-right" onclick="mod.CreateUser()">
                <i class="fa fa-check-circle" aria-hidden="true"></i>
                Crear nuevo cliente
            </button>
        </div>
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



        mod.SelectUser = function (codigo) {
            $.post("{!! route('clientesacceso.get_cliente') !!}", {
                codigo: codigo,
            }, function (row) {
                $("#codigo").val(codigo);
                $("#cuenta").val(row.cuentas[0].ccuenta);
                $("#telefono").val("");

                var login = row.persona.nombrelegal;
                login = login.split(" ", 2);
                login = login.join("_");
                $("#login").val(login.toLowerCase());

                if (typeof row.direccion['CE'] !== 'undefined') {
                    $("#email").val(row.direccion['CE'].direccion);
                }

                if (typeof row.telefonos['TEL'] !== 'undefined') {
                    $("#telefono").val(row.telefonos['TEL'].codigoarea + row.telefonos['TEL'].codigotelefono + row.telefonos['TEL'].numerotelefono);
                } else {
                    if (row.telefonos.length > 0) {
                        $("#telefono").val(row.telefonos[0].codigoarea + row.telefonos[0].codigotelefono + row.telefonos[0].numerotelefono);
                    }
                }

            });

        };

        mod.CreateUser = function () {


            var telefono = $("#telefono").val();
            var email = $("#email").val();
            var login = $("#login").val();
            var codigo = $("#codigo").val();
            var cuenta = $("#cuenta").val();
            var tipo_usuario = $("#tipo_usuario").val();

            if (codigo === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>El codigo usuario es obligatorio</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#codigo").focus();
                return false;
            }

            if (cuenta === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>La cuenta de usuario es obligatorio</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#cuenta").focus();
                return false;
            }

            if (login === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>El login de usuario es obligatorio</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#login").focus();
                return false;
            }

            if (email === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>El correo electronico es obligatorio</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#email").focus();
                return false;
            }


            if (telefono === "") {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>El nro de telefono es obligatorio</i>",
                    color: "#920a09",
                    iconSmall: "fa fa-check fa-2x fadeInRight animated",
                    timeout: 4000
                });
                $("#telefono").focus();
                return false;
            }

            $.SmartMessageBox({
                title: "Crear usuario",
                content: "¿Desea crear un usuario de ebanking para " + codigo + " con la cuenta nro." + cuenta + "?",
                buttons: '[No][Si]'
            }, function (ButtonPressed) {
                if (ButtonPressed === "Si") {

                    $.post("{!! route('clientesacceso.store') !!}", {
                        codigo: codigo,
                        cuenta: cuenta,
                        email: email,
                        telefono: telefono,
                        login: login,
                        tipo_usuario: tipo_usuario,
                    }, function (response) {

                        if (response.ok == true) {

                            $.smallBox({
                                title: "Usuario creado",
                                content: "<i class='fa fa-check'></i> <i>Registro creado...</i>" + response,
                                color: "#659265",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            alert("Cla clave temporal del usuario es " + response.clave);

                        } else {

                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-exclamation-circle'></i>" + response.error,
                                color: "#921f23",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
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
            ajax: '{!! route('clientesacceso.records_2') !!}',
            order: [[0, 'asc']],
            columns: [
                {data: 'cpersona_cliente', title: 'Codigo de banco', searchable: true},
                {data: 'cmoneda', title: 'Moneda', searchable: true},
                {data: 'cproducto', title: 'Producto', searchable: true},
                {data: 'ccuenta', title: 'Nro de cuenta', searchable: true},
                {data: 'nombrecuenta', title: 'Nombre de cuenta', searchable: true},
                {
                    data: null, title: 'Lista', searchable: false,
                    render: function (data, type, row) {

                        var cumplimiento = "";

                        cumplimiento += '<a  href="cumplimiento/busqueda/'+ data.cpersona_cliente+'" target="_blank" class="btn btn-primary" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-search"></i> Verificar' +
                            '            </a>';


                        return '<div class="btn-group">' + cumplimiento + '</div>';
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btn = "";
                        var cumplimiento = "";
                        //console.log(row);

                        btn += '<a  href="javascript:mod.SelectUser(\'' + data.cpersona_cliente + '\');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-search"></i> Información\n' +
                            '            </a>';


                        return '<div class="btn-group">' + btn + ' ' + cumplimiento + '</div>';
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
