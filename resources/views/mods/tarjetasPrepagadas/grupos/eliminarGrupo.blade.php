<div class="modal-header">
    <h4 class="m-0">{!! $title !!}</h4>
</div>


<div class="modal-body">

    <h3 class="text-center" style="color: #b41e1e; font-weight: bold;"> ¿Está seguro que desea Eliminar el Grupo de Usuario?</h3>

    <form id="form" action="" method="POST" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Nombre:', 'value'=>$item->nombre_grupo])
            </div>
        </fieldset>


        <div class="row">
            <div class="col-md-4"></div>
            <div class="col-md-4">
                <h3 class="text-center" style="font-weight: bold;"> Tarjetas Asignadas</h3>
            </div>
            <div class="col-md-4"></div>
        </div>

        <div class="row">
            @foreach($tarjetas as$t)
                @include('components.form.span', ['label'=>$t->nombre_usuario , 'value'=>substr($t->tdc_num,-4)])
            @endforeach
        </div>

        <input type="text" hidden id="id" name="id" value="{!! $item->id !!}">


    </form>
</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-save"></i>
        Eliminar Grupo
    </button>
</div>

<script>


    $('#cmdSave').on('click', function (e) {
        $('#cmdExe').attr('disabled', true);
        e.preventDefault()
        $("#form").submit()
    })



    $("#form").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData ='';
            formData = $("form").serializeArray();
            $.post('{!! $route !!}', formData, function (response) {
                if (response.ok == true ) {
                    $('#cmdExe').attr('disabled', false);

                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i><i>Grupo eliminado con exito</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $("#remoteModal").modal("hide");
                }else{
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
            error.insertAfter(element);
        }
    });
</script>
