<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>

<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row"  style="margin-bottom: 15px;">
                <div class="col col-md-6">
                    <label class="label" for="cliente">Cuentas fideicomiso
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cliente" id="cliente" required class="form-control form-control-sm select2"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione un cliente</option>
                        @foreach($cuentas as $c)
                            <option value="{!! $c->cta_ccuenta !!}"> {!! $c->divisa !!} - ***{!! substr($c->cta_ccuenta,-4) !!} - {!! $c->persona->nombrelegal !!}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col col-6">
                    <div class="form-group">
                        <label for="fecha">Fecha de movimiento</label>
                        <input type="date" required name="fecha" id="fecha" class="form-control">
                    </div>
                </div>
            </div>

            <div class="row"  style="margin-bottom: 15px;">

                <div class="col col-md-4">
                    <div class="form-group">
                        <label for="tipo" class="label">Tipo de operacion
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="tipo" id="tipo" class="form-control" style="width: 100%;" required>
                            <option value="" selected disabled>Seleccione un tipo</option>
                            <option value="D">Debito</option>
                            <option value="C">Credito</option>

                        </select>
                    </div>
                </div>

                <div class="col col-md-4">
                    <div class="form-group">
                        <label for="moneda" class="label">Moneda
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="moneda" id="moneda" class="form-control" style="width: 100%;" required>
                            <option value="" selected disabled>Seleccione una MONEDA</option>
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>

                        </select>
                    </div>
                </div>

                @include('components.form.text',['name'=>'monto', 'label'=>'Monto', 'col'=>4, 'class'=>'money', 'required'=>true])

            </div>
            <div class="row">
                @include('components.form.textarea',['name'=>'descripcion', 'label'=>'Descripción ',  'col'=>6])
            </div>


        </fieldset>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-save"></i>
            Crear Movimiento
    </button>
</div>

<script>

    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un Cliente'
    });

    $('#cmdExe').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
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

                    return monto[0] + '.' + decimales;

                } else {

                    return value;
                }


            });

        }
    });


    $("#formulario").validate({

        // Rules for form validation
        rules: {},
        // messages:{
        // },
        // Ajax form submition
        submitHandler: function (form) {

            formData = $("form").serializeArray();
            $('#cmdExe').attr('disabled', true);
            $.post('{!! route('movfideicomiso.crear') !!}', formData, function (response) {
                if (response.ok) {
                    $('#cmdExe').attr('disabled', false);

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
                    $('#cmdExe').attr('disabled', false);

                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + response.msg + "...</i>",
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
            $('#cmdExe').attr('disabled', false);

            error.insertAfter(element);
        }
    });


</script>
