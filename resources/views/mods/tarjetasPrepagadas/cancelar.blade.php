<div class="modal-header">
    <h4 class="m-0">{!! $titulo !!}</h4>
</div>


<div class="modal-body">

    <h3 class="text-center" style="color: #b41e1e; font-weight: bold;"> ¿Está seguro que desea cancelar esta tarjeta?</h3>

    <form id="form" action="" method="POST" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Nombre:', 'value'=>$item->nombre_usuario])
                @include('components.form.span', ['label'=>'Tarjeta:', 'value'=> sprintf("%s-****-****-%s", substr($item->tdc_num, 0, 4), substr($item->tdc_num, -4))])
            </div>

        </fieldset>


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
            $.post('{!! route('tdp.cancelar_save') !!}', formData, function (response) {

                if (response.ok == true ) {

                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i><i>Tarjeta Cancelada con exito</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $("#remoteModal").modal("hide");
                }else{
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
