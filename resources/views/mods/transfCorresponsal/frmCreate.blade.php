<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title"><b>{!! $title !!}</b></h3>
</div>

<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        @csrf

        <fieldset>
            <div class="row " style="margin-bottom: 15px;">
                <div class="col col-md-6">
                    <label class="label" for="">Banco Origen
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cliente" id="cliente" required class="form-control form-control-sm select2"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione un Banco</option>
                        @foreach($bancos as $c)
                            <option value="{!! $c->ccuenta.'-'.$c->cmoneda !!}">{!! $c->nombrecuenta !!}</option>
                        @endforeach
                    </select>
                </div>

                <input type="text" hidden name="nombreOrigen" id="nombreOrigen" >
                <input type="text" hidden name="nombreDestino" id="nombreDestino" >

                <div class="col col-md-6">
                    <label class="label" for="">Cuentas del banco origen
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas" id="cuentas" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                    </select>
                </div>

            </div>

            <div class="row">
                <div class="col col-md-6">
                    <label class="label" for="">Banco Destino
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="banco_benef" id="banco_benef" required class="form-control form-control-sm select2"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione un cliente</option>
                        @foreach($bancos as $c)
                            <option value="{!! $c->ccuenta.'-'.$c->cmoneda !!}">{!! $c->nombrecuenta !!}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col col-md-6">
                    <label class="label" for="">Cuentas del banco destino
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas_benef" id="cuentas_benef" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                    </select>
                </div>
            </div>

            <br>

            <div class="row">

                @include('components.form.text',['name'=>'tipo', 'label'=>'Tipo', 'col'=>4, 'value'=>'Traspaso entre corresponsal', 'readonly'=>true])

                <div class="col col-md-4">
                    <label for="" class="label">Moneda
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="moneda" id="moneda" required class="form-control" style="width: 100%;" disabled>
                        <option value="" selected disabled>Seleccione...</option>
                        <option value="USD">USD</option>
                        <option value="EUR">EUR</option>
                    </select>
                </div>

                @include('components.form.text',['name'=>'monto', 'label'=>'Monto', 'col'=>4, 'class'=>'money', 'required'=>true])

            </div>

            <div class="row">

                @include('components.form.text',['name'=>'comision', 'label'=>'Comision', 'col'=>4, 'class'=>'money'])
                @include('components.form.text',['name'=>'concepto', 'label'=>'Concepto', 'col'=>4])

            </div>


            <div class="row">
                @include('components.form.textarea',['name'=>'comentarios', 'label'=>'Comentarios',  'col'=>6])
            </div>
        </fieldset>
    </form>

</div>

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
    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un Banco'
    });

    $("#banco_benef").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un Banco'
    });

    $('#monto, #comision').on('input', function () {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    $(".money").on({
        "focus": function (event) {
            $(event.target).select();
        },
        "keyup": function (event) {
            $(event.target).val(function (index, value) {

                if (String(value).length > 2) {

                    if ($('#monto').val() <= 0 || $('#monto').val() === ''){
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + "Debe colocar un monto mayor a 0" + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        return false;
                    }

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

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    });

    var cuenta;
    var opcionesDesactivadas = [];

    $("#cliente").change(function () {

        $('#cuentas').empty();
        let valor = $(this).val();
        let opcionSeleccionada = $(this).find("option:selected");
        let textoOpcionSeleccionada = opcionSeleccionada.text();
        let elementos = valor.split('-');
        let posicionUSD = -1;
        let posicionCta = -1;
        cuenta = valor.split('-')[0];

        for (var i = 0; i < elementos.length; i++) {
            if (elementos[i] !== cuenta && elementos[i] !== 'USD') {
                posicionCta = valor.split('-')[i];
            }
            if (elementos[i] === 'USD') {
                posicionUSD = i;
                break;
            }
        }

        if (posicionCta === -1){
            posicionCta = '';
        }

        let moneda = valor.split('-')[posicionUSD];

        $('#cuentas').append($("<option>", {
            value: cuenta,
            text: moneda + ' ' + cuenta + posicionCta
        }));

        $('#moneda').val(moneda);
        $('#nombreOrigen').val(textoOpcionSeleccionada);

        $("#banco_benef option").not(':selected').each(function() {
            if ($(this).val() === valor) {
                $(this).prop("disabled", true);
            } else {
                $(this).prop("disabled", false);
            }
        });
    });

    $("#banco_benef").change(function () {

        $('#cuentas_benef').empty();
        let valor = $(this).val();
        let opcionSeleccionada = $(this).find("option:selected");
        let textoOpcionSeleccionada = opcionSeleccionada.text();
        let elementos = valor.split('-');
        let posicionUSD = -1;
        let posicionCta = -1;
        let cuenta2 = valor.split('-')[0];

        for (var i = 0; i < elementos.length; i++) {
            if (elementos[i] !== cuenta2 && elementos[i] !== 'USD') {
                posicionCta = valor.split('-')[i];
            }
            if (elementos[i] === 'USD') {
                posicionUSD = i;
                break;
            }
        }

        if (posicionCta === -1){
            posicionCta = '';
        }

        let moneda = valor.split('-')[posicionUSD];
        $('#nombreDestino').val(textoOpcionSeleccionada);

        $('#cuentas_benef').append($("<option>", {
            value: cuenta2,
            text: moneda + ' ' + cuenta2 + posicionCta
        }));

        $("#cliente option").not(':selected').each(function() {
            if ($(this).val() === valor) {
                $(this).prop("disabled", true);
            } else {
                $(this).prop("disabled", false);
            }
        });
    });


    $("#formulario").validate({

        // Rules for form validation
        rules: {},
        // messages:{
        // },
        // Ajax form submition
        submitHandler: function (form) {
            $('#moneda').prop('disabled', false);

            if ($('#monto').val() <= 0 || $('#monto').val() === ''){
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>" + "Debe colocar un monto mayor a 0" + "...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
                return false;
            }

            formData = $("form").serializeArray();
            $('.modal-footer').attr('hidden', true)
            $.post('{!! route('transfCorresponsal.create') !!}', formData, function (response) {
                if (response.ok) {
                    $.smallBox({
                        title: "Registro Creado con Exito",
                        content: "<i class='fa fa-clock-o'></i> <i>Registro creada exitosamente</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });

                    mod.table.ajax.reload();
                    $(".cerrar").trigger("click");
                    $("#remoteModal").modal("hide");

                } else {
                    $('#moneda').prop('disabled', true);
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
