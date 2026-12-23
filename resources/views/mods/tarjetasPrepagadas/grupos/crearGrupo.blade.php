<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <fieldset class=" smart-form mb-2">
        <form id="form" action="{!! $route !!}" method="POST">
            @csrf
            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input',['label' => 'Nombre del grupo', 'name' => 'nombre', 'value' => isset($limite) ? $limite->nombre_grupo : '', 'required' => true, 'maxlength'=>50])
                </div>
            </div>

            <div class="row">
                @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Límite Mínimo', 'name'=>'min', 'value' => isset($limite) ? $limite->limite_diario_min : '', 'col'=>'4'])
                @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Límite Máximo ', 'name'=>'max', 'value' =>  isset($limite) ? $limite->limite_diario_max : '', 'col'=>'4'])
                @include('components.form.currency', ['centsLimit'=> 2,'label'=>'Límite Mensual', 'name'=>'men', 'value' =>  isset($limite) ? $limite->limite_mensual : '', 'col'=>'4'])
            </div>

            @if(isset($oper) && $oper == 'editar')
                <input type="text" hidden value="{!!  isset($limite) ? $limite->id : '' !!}" name="id">
            @endif
        </form>
    </fieldset>
</div>
<div class="modal-footer ">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdExe">
        <i class="fa fa-save"></i>
        Guardar Límites
    </button>
</div>


<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $('#cmdExe').on('click',function(e){
            $('#cmdExe').attr('disabled', true);
            e.preventDefault()
            $("#form").submit()

        })


        $("#form").validate({
            // Rules for form validation
            rules: {
            },
            messages: {
            },

            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $('#cmdExe').attr('disabled', false);
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Grupo creado exitosamente</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        $('#cmdExe').attr('disabled', false);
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
                $('#cmdExe').attr('disabled', false);
                error.insertAfter(element.parent());
            }
        });


    };

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
