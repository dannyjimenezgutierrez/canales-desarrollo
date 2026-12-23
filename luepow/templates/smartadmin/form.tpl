<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
        {{ method_field('PUT') }}
        @endif
        <fieldset>
            <div class="row">
                {{fields}}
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
        Guardar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title : "Error",
                            content : "<i class='fa fa-clock-o'></i> <i> El registro fue guardado con exito...</i>",
                            color : "#37c441",
                            iconSmall : "fa fa-times fa-2x fadeInRight animated",
                            timeout : 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

                        $.smallBox({
                            title : "Error",
                            content : "<i class='fa fa-clock-o'></i> <i>"+data.responseJSON.message+"...</i>",
                            color : "#C46A69",
                            iconSmall : "fa fa-times fa-2x fadeInRight animated",
                            timeout : 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
