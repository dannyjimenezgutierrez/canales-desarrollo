<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title"><b>{!! $title !!}</b></h3>
</div>

<div class="modal-body">

    <form id="formulario" method="post" class="smart-form" novalidate="novalidate">
        @csrf

        <fieldset>
            <div class="row " style="margin-bottom: 15px;">
                <div class="col col-md-6">
                    <label class="label" for="">Cliente
                        <star class="star text-danger">*</star>
                    </label>

                    <span class="sap"></span>
                    <input class="form-control" type="text"  id="nombre" value="{!! $bloq->usuario_nombre!!}" aria-label="Disabled input example"
                           readonly>
                </div>
                <div class="col col-md-6">
                    <label class="label" for="">Cuenta
                        <star class="star text-danger">*</star>
                    </label>

                    <span class="sap"></span>
                    <input class="form-control" type="text" id="cuenta" value="{!! $bloq->cuenta !!}" aria-label="Disabled input example"
                           readonly>
                </div>
            </div>
            <div class="row">
                <div class="col col-md-6">
                    <label class="label" for="">Bloqueo / Desbloqueo
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="bloqueo" id="bloqueo" required class="form-control form-control-sm"
                            style="width: 100%;">
                        @if($bloq->bloqueo == '1')
                            <option value="1" selected >Bloqueado</option>
                            <option value="0"  >Desbloqueado</option>
                        @else
                            <option value="1" >Bloqueado</option>
                            <option value="0" selected>Desbloqueado</option>
                        @endif

                    </select>
                </div>
            </div>


            <input type="text" hidden name="id" id="id" value="{!! $bloq->id !!}">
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


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })

    $("#formulario").validate({

        // Rules for form validation
        rules: {},
        // messages:{
        // },
        // Ajax form submition
        submitHandler: function (form) {

            formData = $("form").serializeArray();
            $('.modal-footer').attr('hidden', true)
            $.post('{!! route('bloqueos.editar_save') !!}', formData, function (response) {
                if (response.ok) {
                    $.smallBox({
                        title: "Registro Editado Correctamente",
                        content: "<i class='fa fa-clock-o'></i> <i>Registro creada exitosamente</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });

                    mod.table.ajax.reload();
                    $(".cerrar").trigger("click");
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
