<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">
    <form id="formulario" action="" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}


        <fieldset>

            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Primer Nombre', 'name' => 'nombre', 'required' => true, 'value'=>$user->primer_nombre])
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Segundo Nombre', 'name' => 'nombre2', 'value'=>$user->segundo_nombre])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Primer Apellido', 'name' => 'apellido', 'required' => true, 'value'=>$user->primer_apellido])
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Segundo Apellido', 'name' => 'apellido2','value'=>$user->segundo_apellido])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    <label class="label" for="">Cuentas a acreditar
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas2" id="cuentas2"  required  class="form-control form-control-sm"
                            style="width: 100%;">
                        @foreach($cuentas2 as $c)
                            @if($c->ccuenta == $user->cuenta_compass_credito)
                                <option value="{!! $c->ccuenta !!}" selected>{!! $c->ccuenta !!}</option>
                            @else
                                <option value="{!! $c->ccuenta !!}">{!! $c->ccuenta !!}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Numero de Indetificacion', 'name' => 'doc', 'required' => true, 'minlength'=>8, 'value'=>$user->noIdentificacion])
                </div>
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Correo', 'name' => 'email','type'=>'email', 'required' => true, 'value'=>$user->correo])
                </div>
                <div class="col col-md-4">
                    <label class="label" for="">Nacionalidad
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="nacionalidad" id="nacionalidad" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" disabled>Seleccione...</option>
                        @foreach($pais as $p)
                            @if($user->nacionalidad == $p->cod_pais)
                                <option value="{!! $p->cod_pais  !!}" selected>{!! $p->pais  !!}</option>
                            @endif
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
                               id="date_birth" required value="{!! (isset($user) ? $user->fecha_nacimiento : '') !!}">
                    </div>
                </div>


                <div class="col col-md-4">
                    <label class="label" for="">
                        Sexo
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="sexo" id="sexo" required class="form-control form-control-sm"
                            style="width: 100%;">
                        @if($user->sexo == 'M')
                            <option value="F">Femenino</option>
                            <option value="M" selected>Masculino</option>
                        @else
                            <option value="F" selected>Femenino</option>
                            <option value="M">Masculino</option>
                        @endif

                    </select>
                </div>

                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Telefono', 'name' => 'tlf', 'required' => true, 'value'=>$user->telefono])
                </div>

            </div>

            <div class="row">
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Direccion', 'name' => 'direccion', 'required' => true, 'value'=>$user->direccion])
                </div>
                <div class="col col-md-4">
                    <label class="label" for="">
                        Monto solicitado
                        <star class="star text-danger">*</star>
                    </label>
                    <input type="text" readonly name="monto" value="{!! $user->monto_solicitado !!}">
                </div>
                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Nombre de Usuario', 'name' => 'username', 'required' => true, 'maxlength'=>10,'minlength'=>5, 'value'=>$user->username])
                </div>

            </div>

            <input type="text" hidden id="cod_compass" name="cod_compass" value="{!! $user->codigo_compass !!}">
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


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })


    $("#formulario").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData = '';
            $('.modal-footer').attr('hidden', true)
            formData = $("form").serializeArray();
            $.post('{!! route('soltdc.edit_save') !!}', formData, function (response) {

                if (response.ok == true) {
                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i> <i>Usuario Editado con Exito</i>",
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
