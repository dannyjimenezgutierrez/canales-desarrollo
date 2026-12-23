<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">

    <form id="formulario" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                <h6>Crear nueva comision</h6>
            </div>
            <div class="row">
                <div class="col col-md-4">
                    <label for="">Tipo de cobro</label>
                    <select name="tipo" id="tipo" class="form-control">
                        @if(isset($comision))
                            @if($comision->porcentaje != null)
                                <option value="1">Porcentaje</option>
                                <option value="2">Monto</option>
                            @else
                                <option value="2">Monto</option>
                                <option value="1">Porcentaje</option>
                            @endif

                        @else
                            <option value="1">Porcentaje</option>
                            <option value="2">Monto</option>
                        @endif

                    </select>
                </div>

                @if(isset($comision))
                    @if($comision->porcentaje != null)
                        <div class="col col-md-4" id="montos" hidden>
                            @include('components.form.prime_trust.input', ['label' => 'Monto', 'name' => 'monto', 'required' => true, 'value'=>isset($comision) ? $comision->monto : ''])
                        </div>
                        <div class="col col-md-4" id="porcentajes">
                            @include('components.form.prime_trust.input', ['label' => 'Porcentaje', 'name' => 'porcentaje', 'required' => true,'value'=>isset($comision) ? $comision->porcentaje : ''])
                        </div>
                    @else
                        <div class="col col-md-4" id="montos" >
                            @include('components.form.prime_trust.input', ['label' => 'Monto', 'name' => 'monto', 'required' => true, 'value'=>isset($comision) ? $comision->monto : ''])
                        </div>
                        <div class="col col-md-4" id="porcentajes" hidden>
                            @include('components.form.prime_trust.input', ['label' => 'Porcentaje', 'name' => 'porcentaje', 'required' => true,'value'=>isset($comision) ? $comision->porcentaje : ''])
                        </div>
                    @endif

                @else
                    <div class="col col-md-4" id="montos" hidden>
                        @include('components.form.prime_trust.input', ['label' => 'Monto', 'name' => 'monto', 'required' => true, 'value'=>isset($comision) ? $comision->monto : ''])
                    </div>
                    <div class="col col-md-4" id="porcentajes">
                        @include('components.form.prime_trust.input', ['label' => 'Porcentaje', 'name' => 'porcentaje', 'required' => true,'value'=>isset($comision) ? $comision->porcentaje : ''])
                    </div>
                @endif



                <div class="col col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Descripcion', 'name' => 'description', 'required' => true, 'value'=>isset($comision) ? $comision->description : ''])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-4">
                    <label for="">Habilitar / Deshabilitar</label>
                    <select name="select" id="select" class="form-control">
                        <option value="1">Habilitado</option>
                        <option value="0">Desabilitado</option>
                    </select>
                </div>
            </div>
            <br>

            @if(isset($edit))
                <input type="text" value="edit" name="edit" hidden>
                <input type="text" value="{!! isset($comision) ? $comision->id : '' !!}" name="id" hidden>
            @endif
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

    $('#tipo').change(function(){
        let tipo =$('#tipo').val()
        if(tipo =='1'){
            $('#montos').attr('hidden', true)
            $('#montos').attr('required', false)
            $('#monto').val(null)
            $('#porcentajes').attr('hidden', false)
            $('#porcentajes').attr('required', true)
        }else{
            $('#montos').attr('hidden', false)
            $('#montos').attr('required', true)
            $('#porcentajes').attr('hidden', true)
            $('#porcentajes').attr('required', false)
            $('#porcentaje').val(null)

        }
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
            $('#select').attr('hidden', true)
            formData = $("form").serializeArray();
            $.post('{!! route('soltdc.comision') !!}', formData, function (response) {

                if (response.ok == true) {
                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i> <i>Comision Creada Exitosamente</i>",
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
                    $('#select').attr('hidden', false)

                }

            });
        },
        // Do not change code below
        errorPlacement: function (error, element) {
            error.insertAfter(element);
        }
    });


</script>
