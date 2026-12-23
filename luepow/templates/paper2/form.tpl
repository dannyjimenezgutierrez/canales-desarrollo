<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post">
        {{ csrf_field() }}

        @if($oper == 'edit')
        {{ method_field('PUT') }}
        @endif

        <div class="row">
            {{fields}}
        </div>
    </form>

</div>
<div class="modal-footer p-3">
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

    var pagefunction = function () {

        $("[data-toggle='switch']").bootstrapSwitch();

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
                        swal("", "El registro fue agregado", "success");
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        swal("", data.responseJSON.message, "error")
                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });
    };

    pagefunction();
</script>
