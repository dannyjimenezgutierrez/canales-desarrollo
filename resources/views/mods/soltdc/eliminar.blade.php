<div class="modal-header">
    <h4 class="m-0">{!! $title !!}</h4>
</div>


<div class="modal-body">

    <h3 class="text-center text-capitalize" style="color: #b41e1e; font-weight: bold;"> ¿ Esta Seguro de que desea
        Eliminar este usuario ?</h3>

    <form id="form" action="" method="POST" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Primer Nombre:', 'value'=>$user->primer_nombre])
                @include('components.form.span', ['label'=>'Segundo Nombre:', 'value'=>$user->segundo_nombre])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Primer Apellido', 'value'=>$user->primer_apellido])
                @include('components.form.span', ['label'=>'Segundo Apellido', 'value'=>$user->segundo_apellido])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'No. Identificacion:', 'value'=>$user->noIdentificacion])
                @include('components.form.span', ['label'=>'nacionalidad:', 'value'=>$user->nacionalidad])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Email:', 'value'=>$user->correo])
                @include('components.form.span', ['label'=>'Fecha de Nacimiento:', 'value'=>$user->fecha_nacimiento])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Sexo:', 'value'=>$user->sexo])
                @include('components.form.span', ['label'=>'Telefono:', 'value'=>$user->telefono])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Direccion:', 'value'=>$user->direccion])
                @include('components.form.span', ['label'=>'Monto solicitado:', 'value'=>number_format($user->monto_solicitado,2)])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Nombre de Usuario:', 'value'=>$user->username])
            </div>

        </fieldset>


        <input type="text" hidden id="cod_compass" name="cod_compass" value="{!!$user->codigo_compass  !!}">


    </form>
</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-times"></i>
        Eliminar Usuario
    </button>
</div>

<script>


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#form").submit()
    })



    $("#form").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData ='';
            $('.modal-footer').attr('hidden', true)
            formData = $("form").serializeArray();
            $.post('{!! route('soltdc.eliminar_save') !!}', formData, function (response) {

                if (response.ok == true ) {

                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i><i>Usuario Eliminado con exito</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $("#remoteModal").modal("hide");
                }else{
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
