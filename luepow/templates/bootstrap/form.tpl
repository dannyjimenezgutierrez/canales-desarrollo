<div class="modal-header">
    <h4 class="modal-title">{!! $title !!}</h4>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                aria-hidden="true">&times;</span>
    </button>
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
                        swal("Agregado", "El registro fur agregado", "success");
                        $("#menu > li.nav-item.active a").trigger("click");
                    },
                    error: function (data) {
                        swal("Error", data.responseJSON.message, "error")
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