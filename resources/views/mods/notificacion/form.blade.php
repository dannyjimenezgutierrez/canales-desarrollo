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

            <input type="hidden" name="id" value="{!! $id !!}">
            <fieldset>
                @include('components.form.file', ['name' => 'archivo', 'label' => 'Archivo de notificacion:'])
                @include('components.form.text', ['name' => 'descripcion', 'label' => 'Descripcion del Archivo'])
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

    var pagefunction = function () {
        $('#cmdSave').on('click', function (e) {
            e.preventDefault()
            $("#formulario").submit()
        })


        $("#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (data) {

                        if(data.ok == true){
                            $(".modal-footer").attr('hidden', false);
                            $("#remoteModal").modal("hide");
                            $(".subir").attr('hidden', false);

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Archivo Subido correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{
                            $(".modal-footer").attr('hidden', false);
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> " + data.msg + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {
                        $(".modal-footer").attr('hidden', false);

                        $(".subir").attr('hidden', false);
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });
    }



    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);
</script>
