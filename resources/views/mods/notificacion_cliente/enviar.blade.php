<div class="modal-header">
    <h4 class="m-0">{!! $title !!}</h4>
</div>


<div class="modal-body">

    <h3 class="text-center text-capitalize" style="color: rgba(1,77,229,0.78); font-weight: bold;"> ¿ Está Seguro de que desea
        Enviar La notificación ?</h3>

    <form id="form" action="" method="POST" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Titulo:', 'value'=>$noti->titulo])
                @include('components.form.span', ['label'=>'Mensaje:', 'value'=>$noti->mensaje])
            </div>


        </fieldset>

        <input type="text" hidden name="id" value="{!! $id !!}">

    </form>
</div>

<div class="text-center" id="loading" hidden>Cargando...</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-save"></i>
        Enviar Notificación
    </button>
</div>

<script>


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $('.modal-footer').attr('hidden', true)
        $("#form").submit()
    })



    $("#form").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData ='';
            $('.modal-footer').attr('hidden', true)
            $("#loading").attr('hidden', false);
            formData = $("form").serializeArray();
            $.post('{!! route('notificacion_cliente.enviar') !!}', formData, function (response) {
                $("#loading").attr('hidden', true);

                if (response.ok == true ) {
                    $('.modal-footer').attr('hidden', false)
                    $.smallBox({
                        title: "Notificación enviada con éxito ",
                        content: "<i class='fa fa-clock-o'></i>Notificación enviada con éxito <i></i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $("#remoteModal").modal("hide");

                }else{
                    $('.modal-footer').attr('hidden', false)
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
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
</script>
