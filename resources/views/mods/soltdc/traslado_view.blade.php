<div class="modal-header">
    <h2 class="modal-title text-center">{!! $title !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        <div class="smart-form">
            {{ csrf_field() }}

            <fieldset>
                <input hidden value="" id="saldodestino">
                <div class="row">
                    <div class="col col-md-6">
                        <label class="form-label" for="">Cliente Origen
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="clienteori" id="clienteori" class="form-control select2"
                                style="width: 100%;">
                            <option value="" selected disabled>Seleccione un cliente</option>
                            @foreach($users as $c)
                                <option value="{!! $c->id !!}">{!! $c->nombre_usuario !!}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col col-md-6">
                        <label class="form-label" for="">Cliente Destino
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="clientedes" id="clientedes" class="form-control select2"
                                style="width: 100%;">
                            <option value="" selected disabled>Seleccione un cliente</option>
                            @foreach($users as $c)
                                <option value="{!! $c->id !!}">{!! $c->nombre_usuario !!}</option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <fieldset hidden id="info1">
                    <div class="row">
                        <section class="col col-6">
                            <label class="">Numero de Cuenta</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-info-circle"></i>
                                <strong><span class="txt-color-blue" id="cuentaori"></span></strong>
                            </label>
                        </section>

                        <section class="col col-6">
                            <label class="">Numero de Cuenta</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-info-circle"></i>
                                <strong><span class="txt-color-blue" id="cuentades"></span></strong>
                            </label>
                        </section>
                    </div>
                </fieldset>

                <fieldset hidden id="info2">
                    <div class="row">
                        <section class="col col-6">
                            <label class="">Numero de Tarjeta</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-info-circle"></i>
                                <strong><span class="txt-color-blue" id="tarjetaori" mask="********"></span></strong>
                            </label>
                        </section>

                        <section class="col col-6">
                            <label class="">Numero de Tarjeta</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-info-circle"></i>
                                <strong><span class="txt-color-blue" id="tarjetades" mask="********"></span></strong>
                            </label>
                        </section>
                    </div>
                </fieldset>

                <fieldset hidden id="info3">
                    <div class="row">
                        <section class="col col-3">
                            <label class="">Limite - cliente origen</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-credit-card"></i>
                                <strong><span class="txt-color-blue" id="limiteori"></span></strong>
                            </label>
                        </section>

                        <section class="col col-3">
                            <label class="">Saldo Disp. - cliente origen</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-credit-card"></i>
                                <strong><span class="txt-color-blue" id="saldori"></span></strong>
                            </label>
                        </section>

                        <section class="col col-3">
                            <label class="">Limite - cliente destino</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-credit-card"></i>
                                <strong><span class="txt-color-blue" id="limitedes"></span></strong>
                            </label>
                        </section>

                        <section class="col col-3">
                            <label class="">Saldo Traslado - cliente destino</label>
                            <label for="" class="input">
                                <i class="icon-append fa fa-credit-card"></i>
                                <strong><span class="txt-color-blue" id="saldodes"></span></strong>
                            </label>
                        </section>
                    </div>
                </fieldset>

                <div class="row">
                    <div class="col col-md-4"></div>
                    <div class="col col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Monto', 'name' => 'monto', 'class'=>'money','required' => true])
                    </div>
                    <div class="col col-md-4"></div>
                </div>

            </fieldset>
            <div class="text-center" id="loading" hidden>Cargando...</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
                    <i class="fa fa-times"></i>
                    Cerrar
                </button>
                <button type="button" class="btn btn-success btn-lg" id="cmdExe">
                    <i class="fa fa-save"></i>
                    Trasladar
                </button>
            </div>
        </div>

    </form>
</div>

<script>

    var pagefunction = function () {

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


        function ocultarTarjeta(numeroTarjeta) {
            var longitud = numeroTarjeta.length;
            var ocultada = '';
            for (var i = 0; i < longitud - 4; i++) {
                ocultada += '*';
            }
            ocultada += numeroTarjeta.substring(longitud - 4);
            return ocultada;
        }


        //Buscar el numero de tarjeta
        $("#clienteori").change(function () {
            $('#info1').attr('hidden', true)
            $('#info3').attr('hidden', true)
            var valor = $(this).val()
            $('#cuentaori').empty();
            $('#tarjetaori').empty();
            $('#limiteori').empty();
            $('#saldori').empty();
            $.get('{!! route('soltdc.buscarUsuarioTarjeta') !!}/' + valor, function (res) {
                if (res.ok) {
                    var tarjeta = ocultarTarjeta(res.data.tarjeta_decrypt)
                    var cuenta = ocultarTarjeta(res.data.cuenta_decrypt)

                    $('#cuentaori').html(cuenta ?? '')
                    $('#tarjetaori').html(tarjeta ?? '')
                    $('#limiteori').html(res.data.limite ?? '')
                    $('#saldori').html(res.data.saldo_disponible ?? '')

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

            $("#clientedes option").not(':selected').each(function () {
                if ($(this).val() === valor) {
                    $(this).prop("disabled", true);
                } else {
                    $(this).prop("disabled", false);
                }
            });
        })

        $("#clientedes").change(function () {
            $('#info2').attr('hidden', true)
            var valor = $(this).val()
            $('#cuentades').empty();
            $('#tarjetades').empty();
            $('#limitedes').empty();
            $('#saldodes').empty();
            $.get('{!! route('soltdc.buscarUsuarioTarjeta') !!}/' + valor, function (res) {
                if (res.ok) {
                    var tarjeta = ocultarTarjeta(res.data.tarjeta_decrypt)
                    var cuenta = ocultarTarjeta(res.data.cuenta_decrypt)
                    var saldoreb = res.data.saldo_consumido;
                    saldoreb = saldoreb < 0 ? saldoreb * -1 : saldoreb;

                    $('#cuentades').html(cuenta ?? '');
                    $('#tarjetades').html(tarjeta ?? '');
                    $('#saldodes').html(saldoreb ?? '');
                    $('#limitedes').html(res.data.limite ?? '')
                    $('#saldodestino').val(saldoreb ?? '');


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

            $("#clienteori option").not(':selected').each(function () {
                if ($(this).val() === valor) {
                    $(this).prop("disabled", true);
                } else {
                    $(this).prop("disabled", false);
                }
            });
        })


        $("#clienteori").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $("#clientedes").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $('#cmdExe').on('click', function (e) {
            e.preventDefault();
            var montori = $('#monto').val();
            var montodes = $('#saldodestino').val();
            if (montori > montodes) {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>" + "El monto a traspasar no puede ser superior al monto a recibir del cliente destino" + "...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            } else {
                $("#formulario").submit()
            }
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
                $.post('{!! route('soltdc.traslado') !!}', formData, function (response) {
                    $("#loading").attr('hidden', true);

                    if (response.ok == true) {
                        $.smallBox({
                            title: "Exito",
                            content: "<i class='fa fa-clock-o'></i><i>Transaccion Realizada correctamente.</i>",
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


    }

    $(document).ready(function () {
        pagefunction();
    });

</script>
