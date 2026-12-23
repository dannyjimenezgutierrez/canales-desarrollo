<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">
    <form id="formulario" action="" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}


        <fieldset>
            <div class="row">
                <div class="col col-md-5">
                    @include('components.form.prime_trust.input', [ 'label' => 'Nombre', 'name' => 'nombreBusqueda','value'=>isset($value)?$value:''])
                </div>
                <div class="col col-md-1" style="margin-top: 2.3rem">
                    <button id="ebankBuscar" class="btn btn-primary " type="button">
                        Buscar
                    </button>
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.select', [ 'label' => 'Usuario Ebanking', 'name' => 'ebankUsers', 'required' => true, 'disabled'=>true, 'data'=>isset($selectData)? $selectData : null , 'selected'=>isset($selectSelected) ? $selectSelected:''])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    <label class="label" for="">Cuentas a debitar
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas1" id="cuentas1" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                    </select>
                </div>
                <div class="col col-md-6">
                    <label class="label" for="">Cuentas a acreditar
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas2" id="cuentas2" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Primer Nombre', 'name' => 'nombre', 'required' => true])
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Segundo Nombre', 'name' => 'nombre2'])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Primer Apellido', 'name' => 'apellido', 'required' => true])
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Segundo Apellido', 'name' => 'apellido2'])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Numero de Indetificacion', 'name' => 'doc', 'required' => true, 'minlength'=>8])
                </div>
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Correo', 'name' => 'email','type'=>'email', 'required' => true])
                </div>
                <div class="col col-md-4">
                    <label class="label" for="">Nacionalidad
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="nacionalidad" id="nacionalidad" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                        @foreach($pais as $p)
                            <option value="{!! $p->cod_pais  !!}">{!! $p->pais  !!}</option>
                        @endforeach

                    </select>
                </div>
            </div>

            <div class="row">

                <div class="col col-md-4">
                    <div class="form-group">
                        <labe> Fecha de Nacimiento
                            <star class="star">*</star>
                        </labe>
                        <input class="form-control" type="date" date-format="dd-mm-yyyy" name="date_birth"
                               id="date_birth" required
                               value="{!! (isset($contact) ? $contact->date_of_birth : '') !!}">
                    </div>
                </div>


                <div class="col col-md-4">
                    <label class="label" for="">Sexo
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="sexo" id="sexo" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                        <option value="F">Femenino</option>
                        <option value="M">Masculino</option>
                    </select>
                </div>

                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Telefono', 'name' => 'tlf', 'required' => true])
                </div>

            </div>

            <div class="row">
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Direccion', 'name' => 'direccion', 'required' => true])
                </div>
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Monto solicitado', 'name' => 'MontoSolicitado', 'class'=>'money','required' => true, 'prere' => true])
                </div>
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Nombre de Usuario', 'name' => 'username', 'required' => true, 'maxlength'=>10, 'minlength'=>5 ])
                </div>

            </div>

            <input type="text" hidden id="cod_compass" name="cod_compass">
        </fieldset>
    </form>

</div>
<div class="mensaje" hidden>
    <h3 class="text-center text-capitalize" style="color: #b41e1e; font-weight: bold;"> El usuario se encontro en las
        listas de sancionados.</h3>
</div>

<div class="text-center" id="loading" hidden>Cargando...</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-save"></i>
        Guardar
    </button>
</div>


<script>


    $(".money").on({
        "focus": function (event) {
            $(event.target).select();
        },
        "keyup": function (event) {
            $(event.target).val(function (index, value) {

                if (String(value).length > 2) {

                    let monto = value.replace(/\D/g, "")
                        .replace(/([0-9])([0-9]{2})$/, '$1.$2')
                        .replace(/\B(?=(\d{3})+(?!\d)\.?)/g, ",");

                    monto = monto.split(".")

                    let decimales = monto[1].replace(',', '');

                    return monto[0] + '.' + decimales;

                } else {

                    return value;
                }


            });

        }
    });


    $('#ebankBuscar').on('click', function () {
        var texto = $('#nombreBusqueda').val();

        if (texto.length == 0) {
            $.smallBox({
                title: "Error",
                content: "Debe ingresar información para la busqueda",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        } else {
            $.post('{!! route('soltdc.searchNameEbanking') !!}', {
                text: texto,
            }, function (res) {
                if (res.ok) {
                    var selector = $("#ebankUsers")
                    selector.empty()
                    selector.append('<option value="" disabled selected>Seleccione un usuario</option>')
                    for (var i = 0; i < res.users.length; i++) {
                        selector.append('<option value="' + res.users[i].cpersona + '">' + res.users[i].nombrelegal + '</option>')
                    }
                    selector.prop('disabled', false)
                } else {
                    $.smallBox({
                        title: "Error",
                        content: res.message,
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            })
        }
    })


    //Verificar el ususario
    $("#ebankUsers").change(function () {
        var valor = $(this).val()
        $.get('{!! route('soltdc.verificar') !!}/' + valor, function (res) {
            if (res.ok === true) {
                if (res.sancionado === true) {
                    $('#cmdSave').hide();
                    $('.mensaje').attr('hidden', false);
                } else {
                    $('#cmdSave').show();
                    $('.mensaje').attr('hidden', true);
                }

            } else {
                $.smallBox({
                    title: "Error",
                    content: res.message,
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }

        });
    })


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })


    $("#ebankUsers").change(function () {
        var valor = $(this).val()
        $('#cuentas1').empty();
        $('#cuentas2').empty();

        $.get('{!! route('soltdc.searchInfoEbanking') !!}/' + valor, function (res) {
            if (res.ok) {
                $('#nombre').val(res.information.persona.nombrelegal ?? '')
                $('#cod_compass').val(res.information.codigo ?? '')
                $('#codCLi').val(res.information.codigo ?? '')
                $('#email').val(res.information.correo.direccion ?? '')
                $('#direccion').val(res.information.direccion.direccion ?? '')
                $('#doc').val(res.information.persona.identificacion ?? '')
                $('#tlf').val((res.information.telefono.codigotelefono ?? '') + (res.information.telefono.numerotelefono ?? ''))

                var cuentas1 = res.information.cuentas1.length
                var cuentas2 = res.information.cuentas2.length

                for (var i = 0; i < cuentas1; i++) {
                    $('#cuentas1').append($("<option>", {
                        value: res.information.cuentas1[i].ccuenta,
                        text: res.information.cuentas1[i].cmoneda + ' ' + res.information.cuentas1[i].ccuenta
                    }));
                }

                for (var f = 0; f < cuentas2; f++) {
                    $('#cuentas2').append($("<option>", {
                        value: res.information.cuentas2[f].ccuenta,
                        text: res.information.cuentas2[f].cmoneda + ' ' + res.information.cuentas2[f].ccuenta
                    }));
                }


            } else {
                $.smallBox({
                    title: "Error",
                    content: res.message,
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        })
    })


    $("#formulario").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData = '';
            $('.modal-footer').attr('hidden', true)
            $("#loading").attr('hidden', false);
            formData = $("form").serializeArray();
            $.post('{!! route('soltdc.pre_registro') !!}', formData, function (response) {
                $("#loading").attr('hidden', true);
                if (response.ok == true) {
                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i> <i>Usuario Creado con Exito</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $("#remoteModal").modal("hide");
                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    $('.modal-footer').attr('hidden', false)

                }

            });
        },
        // Do not change code below
        errorPlacement: function (error, element) {
            error.insertAfter(element);
        }
    });


</script>
