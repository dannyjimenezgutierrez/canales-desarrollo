<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">

    <form id="posicion" action="{!! route('posicionesUsdt.store') !!}" method="POST">
        @csrf

        <div class="row mb-2">
            <div class="col-md-6">
                <label for="">CLIENTE COMPASS BANK
                    <star class="star text-danger">*</star>
                </label>
                <select name="cliente" id="cliente" required class="form-control form-control-sm select2" style="width: 100%;">
                    <option value="" selected disabled>Seleccione un cliente</option>
                    @foreach($cliente as $c)
                        <option value="{!! $c->acceso_cod_cli !!}">{!! $c->acceso_nombres !!}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="">Beneficiario COMPASS BANK
                    <star class="star text-danger">*</star>
                </label>
                <select name="benef" id="benef" required class="form-control form-control-sm select2" style="width: 100%;">
                    <option value="" selected disabled>Seleccione un cliente</option>
                    @foreach($cliente as $c)
                        <option value="{!! $c->acceso_cod_cli !!}">{!! $c->acceso_nombres !!}</option>
                    @endforeach
                </select>
            </div>

        </div>

        <br>

        <div class="row mb-2">
            <div class="col-md-6">
                <label for="">BANCO EXCHANGE
                    <star class="star text-danger">*</star>
                </label>
                <select name="exchange" id="exchange" required class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione un Banco</option>
                    @foreach($bancos as $b)
                        <option value="{!! $b->cus_icustodio !!}">{!! $b->per_sncorto !!}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="">TIPO DE TRANSACCION
                    <star class="star text-danger">*</star>
                </label>
                <select name="tipo_trx" id="tipo_trx" required class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione</option>
                    <option value="ci">Compra Interna</option>
                    <option value="vi">Venta Interna</option>
                    <option value="ce">Compra</option>
                    <option value="ve">Venta</option>
                    <option value="d">Deposito</option>
                    <option value="co">Comision</option>
                    <option value="t">Traspaso</option>

                </select>
            </div>
        </div>

        <br>
        <div class="row">
            <div class="col-md-6">
                @include('components.form.prime_trust.input', ['label' => 'RED DE TRANSACCION', 'name' => 'red_trx'])
            </div>
        </div>


        <hr>

        <div class="row mb-2">
            <div class="col-md-4">
                <label for="">MONEDA
                    <star class="star text-danger">*</star>
                </label>
                <select name="moneda" id="moneda" required class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione una opcion</option>
                    <option value="USDT">USDT</option>
                    <option value="BTC">BTC</option>
                    <option value="ETH">ETH</option>
                    <option value="USDC">USDC</option>
                    <option value="LTC">LTC</option>
                </select>
            </div>

            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['label' => 'MONTO', 'name' => 'monto', 'required' => true, 'type'=>'number', 'class'=>'money'])

            </div>

            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['label' => 'REFERENCIA', 'name' => 'ref', 'required' => true])
            </div>


        </div>

        <hr>

        <div class="row mb-2 intercambio" hidden>

            <div class="col-md-4">
                <label for="">MONEDA DE INTERCAMBIO
                </label>
                <select name="inter" id="inter" class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione una opcion</option>
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                </select>
            </div>

            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['label' => 'TASA', 'name' => 'tasa', 'type'=>'number', 'class'=>'money'])
            </div>

        </div>


        <div class="modal-footer">
            <button type="button" class="btn btn-success" id="cmdSave"><i
                    class="fa fa-check"></i>Guardar
            </button>

            <button type="button" class="btn btn-danger cerrar" data-dismiss="modal"><i class="fa fa-times"></i>
                Cerrar
            </button>
        </div>
    </form>

</div>

<script>


    $(".money").on({
        "focus": function (event) {
            $(event.target).select();
        },
        "keyup": function (event) {
            $(event.target).val(function (index, value) {

                if (String(value).length > 5) {

                    let monto = value.replace(/\D/g, "")
                        .replace(/([0-9])([0-9]{5})$/, '$1.$2')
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

    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un banco custodio'
    });

    $("#benef").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar una cartera compradora'
    });


    $('#tipo_trx').change(function () {
        let trx = $('#tipo_trx').val();

        if (trx === 'd' ||  trx === 't'|| trx === 'co') {
            $('.intercambio').attr('hidden', true)
            $('#inter').attr('required', false)
            $('#tasa').attr('required', false)
            $('#inter').val('NO APLICA');
            $('#tasa').val('');
        } else {
            $('.intercambio').attr('hidden', false)

        }

    });


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#posicion").submit()
    })

    var pagefunction = function () {

        $("#posicion").validate({
            // Rules for form validation
            rules: {
                exchange: {
                    required: true,
                },
                cliente: {
                    required: true,
                },
                moneda: {
                    required: true,
                },
                tipo_trx: {
                    required: true,
                },
                ref: {
                    required: true,
                },
                monto: {
                    required: true,
                },
                benef: {
                    required: true,
                }
            },
            messages: {
                exchange: '<span class="text-danger">Ingrese un exchange valido<span/>',
                cliente: '<span class="text-danger">Seleccione un cliente<span/>',
                benef: '<span class="text-danger">Seleccione un Beneficiario<span/>',
                tasa: '<span class="text-danger">Ingrese una tasa valida<span/>',
                ref: '<span class="text-danger">Ingrese una Referencia<span/>',
                moneda: '<span class="text-danger">Seleccione una moneda valida<span/>',
                tipo_trx: '<span class="text-danger">Seleccion el tipo de transaccion<span/>',
                inter: '<span class="text-danger">Seleccion la moneda de intercambio<span/>',
                monto: {
                    required: '<span class="text-danger">Ingrese un monto valido<span/>',
                },
            },
            // Ajax form submition
            submitHandler: function (form) {
                $('.modal-footer').attr('hidden', true)
                $('form').ajaxSubmit({
                    success: function (resp) {
                        $('.modal-footer').attr('hidden', false)
                        if (resp.ok === true) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Movimiento creado con exito",
                                content: "<i class='fa fa-clock-o'></i> <i>Nuevo Movimiento Creado</i>",
                                color: "#157e0e",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                            $(".cerrar").trigger("click");
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            $('.modal-footer').attr('hidden', false)
                        }
                    },
                    error: function (data) {
                        $('.modal-footer').attr('hidden', false)
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });


    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();

</script>
