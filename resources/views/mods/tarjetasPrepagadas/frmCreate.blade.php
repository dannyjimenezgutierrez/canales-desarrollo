

<div class="modal-header">
    <h2 class="modal-title text-center">{!! $titulo !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="POST" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                <div class="col-md-5">
                    @include('components.form.prime_trust.input', [ 'label' => 'Nombre', 'name' => 'nombreBusqueda','value'=>isset($value)?$value:''])
                </div>
                <div class="col-md-1" style="margin-top: 2.3rem;">
                    <button id="ebankBuscar" class="btn btn-primary" type="button">
                        Buscar
                    </button>
                </div>
                <div class="col-md-6">
                    @include('components.form.prime_trust.select', [ 'label' => 'Usuario Ebanking', 'name' => 'ebankUsers', 'disabled'=>true, 'data'=>isset($selectData)? $selectData : null , 'selected'=>isset($selectSelected) ? $selectSelected:''])
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    @php
                        $tipoDocs = ["Venezolano" => "V", "Extranjero" => "E", "Pasaporte" => "P"]
                    @endphp
                    @include(
                        'components.form.prime_trust.select',
                        ['label' => 'Tipo de documento', 'name' => 'tipo_doc', 'data' => $tipoDocs,'placeholder'=>'Seleccione', 'required' => true]
                        )
                </div>
                <div class="col-md-4">
                    @include(
                        'components.form.prime_trust.input',
                        ['label' => 'Número de identificación', 'name' => 'doc', 'minlength'=>7, 'required' => true]
                    )
                </div>
                <div class="col-md-5">
                    @include(
                        'components.form.prime_trust.select',
                        ['label' => 'Cuenta débito', 'name' => 'cuentas1', 'data' => [],'placeholder'=>'Seleccione', 'required' => true]
                    )
                </div>
            </div>

            <div id="frmTo" class=" p-2">
                <hr>
            </div>


        </fieldset>
    </form>
</div>

<div class="modal-footer botones">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdExe">
        <i class="fa fa-save"></i>
        Crear solicitud
    </button>
</div>

<script>

    var pagefunction = function () {

        /**
         * Al cambiar, la opcoin, mostrar el formulario de beneficiarios
         */
        $("#frmTo").hide(300);
        $("#to").on('change', function () {
            if ($(this).val() == 'new') {
                $("#frmTo").show(300);
            } else {
                $("#frmTo").hide(300);
            }
        });


        $('#doc').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        })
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
                        return monto[0] + '.' + decimales
                    } else {
                        return value
                    }
                })
            }
        })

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
                $.post('{!! route('tdp.searchNameEbanking') !!}', {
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

        $("#ebankUsers").change(function () {
            var valor = $(this).val()
            $('#cuentas1').empty();

            $.get('{!! route('tdp.searchInfoEbanking') !!}/' + valor, function (res) {
                if (res.ok) {
                    $('#nombre').val(res.information.persona.nombrelegal ?? '')
                    $('#cod_compass').val(res.information.codigo ?? '')

                    if(res.information.persona.ctipopersona != 'JUR'){
                        $('#doc').val(res.information.persona.identificacion ?? '')
                    }
                    $('#codCLi').val(res.information.codigo ?? '')
                    var cuentas1 = res.information.cuentas1.length

                    for (var i = 0; i < cuentas1; i++) {
                        $('#cuentas1').append($("<option>", {
                            value: res.information.cuentas1[i].ccuenta,
                            text: res.information.cuentas1[i].cmoneda + ' ' + res.information.cuentas1[i].ccuenta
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



        $("#cliente").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $('.datepicker').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $('#cmdExe').on('click',function(e){
            e.preventDefault()
            $("#formulario").submit()

        })

        $("form#formulario").validate({
            // Rules for form validation
            rules: {
                tipo_doc: {
                    required: true
                },
                doc: {
                    required: true
                },
                cuentas1: {
                    required: true
                }
            },
            messages: {
                tipo_doc: '<span class="text-danger">Requerido<span/>',
                doc: '<span class="text-danger">Requerido<span/>',
                cuentas1: '<span class="text-danger">Requerido<span/>',

            },

            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $('#cmdExe').attr('disabled', false);

                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Solicitud creada exitosamente</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        $('#cmdExe').attr('disabled', false);
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                $('#cmdExe').attr('disabled', false);
                error.insertAfter(element.parent());
            }
        });

    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
