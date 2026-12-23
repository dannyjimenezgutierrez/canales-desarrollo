<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('valoresoperaciones.store') !!}" class="smart-form" method="post"
          novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        <fieldset>

            <div class="row">
                <section class="col col-6">
                    <label class="label">Tipo de valor</label>
                    <label class="select">
                        <select name="TipoValor" id="TipoValor">
                            <option value="01">01 - Acciones Comunes</option>
                            <option value="02">02 - Acciones Preferidas</option>
                            <option value="03">03 - Acciones de Fondos Mutuales</option>
                            <option value="04">04 - GDSs ADRs Y Otros Equivalentes</option>
                            <option value="11" selected="">11 - Bonos Notas y Obligaciones</option>
                            <option value="12">12 - Activos y Pasivos Financieros a Plazo</option>
                            <option value="13">13 - Instrumentos de Agregación de Obligaciones Financieras</option>
                            <option value="19">19 - Contratos a Futuro</option>
                            <option value="21">21 - Opciones de Compra</option>
                            <option value="22">22 - Opciones de Venta</option>
                            <option value="81">81 - Indices</option>
                            <option value="99">99 - Otros Instrumentos de Inversión</option>
                        </select>
                        <i></i>
                    </label>
                </section>
            </div>

            <div class="formulario"></div>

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

<input type="hidden" name="Mercados" value="0">


<script>
    // Load form valisation dependency


    runAllForms();

    var pagefunction = function () {

        $("#TipoValor").on("change", function () {

            if (($(this).val() == '01') || ($(this).val() == '02')) {

                loadURL('{!! route('valoresoperaciones.form_acciones') !!}?tipo=' + $(this).val(), $(".formulario"));


            } else {

                loadURL('{!! route('valoresoperaciones.form_operaciones') !!}?tipo=' + $(this).val(), $(".formulario"));


            }
        });

        $("#TipoValor").trigger('change');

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
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i> El registro fue agregado...</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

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
    loadScript("js/plugin/select2/select2.min.js", function () {
        loadScript("js/plugin/mustache/mustache.min.js", function () {
            loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);
        });
    });

</script>
