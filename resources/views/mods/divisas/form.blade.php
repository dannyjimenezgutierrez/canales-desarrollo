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

                @include('components.form.text', ['label'=>'Código Divisa', 'name'=>'div_scodigo', 'value' =>(isset($item->div_scodigo) && $item->div_scodigo!="")?$item->div_scodigo:"", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.text', ['label'=>'Divisa en Español', 'name'=>'div_snombre', 'value' =>(isset($item->div_snombre) && $item->div_snombre!="")?$item->div_snombre:"", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.text', ['label'=>'Divisa en Ingles', 'name'=>'div_snombre_ing', 'value' =>(isset($item->div_snombre_ing) && $item->div_snombre_ing!="")?$item->div_snombre_ing:"", 'required'=>'true' , 'col'=>'4' ])

            </div>
            <div class="row">

                @include('components.form.number', ['label'=>'Dec. Precio', 'name'=>'div_idecprecio', 'value' =>(isset($item->div_idecprecio) && $item->div_idecprecio!="")?$item->div_idecprecio:"", 'required'=>'true' , 'col'=>'3' ])
                @include('components.form.number', ['label'=>'Dec. Cant.', 'name'=>'div_ideccantidad', 'value' =>(isset($item->div_ideccantidad) && $item->div_ideccantidad!="")?$item->div_ideccantidad:"", 'required'=>'true' , 'col'=>'3' ])
                @include('components.form.number', ['label'=>'Aux. Cont.', 'name'=>'div_saux_cont', 'value' =>(isset($item->div_saux_cont) && $item->div_saux_cont!="")?$item->div_saux_cont:"", 'required'=>'true' , 'col'=>'3' ])
                @include('components.form.text', ['label'=>'País', 'name'=>'div_spais_fer', 'value' =>(isset($item->div_spais_fer) && $item->div_spais_fer!="")?$item->div_spais_fer:"", 'required'=>'true' , 'col'=>'3' ])

            </div>
            <div class="row">

                @include('components.form.checkbox', ['label'=>'Control Cambio', 'name'=>'div_ctrl_cambio', 'checked' =>(isset($item->div_ctrl_cambio) && $item->div_ctrl_cambio=="1")?"true":"false", 'required'=>'true' , 'col'=>'3' ])
                @include('components.form.checkbox', ['label'=>'Mostrar', 'name'=>'div_mostrar', 'checked' =>(isset($item->div_mostrar) && $item->div_mostrar=="1")?"true":"false", 'required'=>'true' , 'col'=>'3' ])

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
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i> El registro fue guardado con exito...</i>",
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
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
