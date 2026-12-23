<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        <h4 class="mensaje text-center">Este proceso puede tardar unos minutos desdea continuar?</h4>

        <br>
        <div class="espere">
            <p class="text-center">
                <img src="{!! asset('img/ajax-loader.gif') !!}" alt="">
            </p>
            <h4 class="text-center">Espere in momento</h4>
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
        Ejecutar calculo
    </button>
</div>

<script>
    // Load form valisation dependency

    var pagefunction = function () {

        $(".espere").hide();

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(".espere").show();
                $(".mensaje").hide();


                $(form).ajaxSubmit({
                    success: function () {
                        $(".espere").hide();
                        $(".mensaje").show();

                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i> Se ejecutó la actualización de saldos</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        $(".espere").hide();
                        $(".mensaje").show();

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
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
