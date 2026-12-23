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
                @include('components.form.span', ['label'=>'Codigo de cliente Compass-Bank', 'name'=>'acceso_cod_cli', 'value' =>(isset($item->acceso_cod_cli) && $item->acceso_cod_cli!="")?$item->acceso_cod_cli:"", 'col'=>'4' ])
                @include('components.form.span', ['label'=>'Teléfono', 'name'=>'acceso_tlf', 'value' =>(isset($item->acceso_tlf) && $item->acceso_tlf!="")?$item->acceso_tlf:"", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.span', ['label'=>'Cuenta principal', 'name'=>'acceso_cta', 'value' =>(isset($item->acceso_cta) && $item->acceso_cta!="")?$item->acceso_cta:"", 'required'=>'true' , 'col'=>'4' ])
            </div>


            <div class="row">
                @include('components.form.text', ['label'=>'Nombre de cliente', 'name'=>'acceso_nombres', 'value' =>(isset($item->acceso_nombres) && $item->acceso_nombres!="")?$item->acceso_nombres:"", 'required'=>'true' , 'col'=>'6' ])
                @include('components.form.text', ['label'=>'Correo de cliente', 'name'=>'acceso_email', 'value' =>(isset($item->acceso_email) && $item->acceso_email!="")?$item->acceso_email:"", 'required'=>'true' , 'col'=>'6' ])
            </div>
            <div class="row">
                @include('components.form.text', ['label'=>'Login', 'name'=>'acceso_login', 'value' =>(isset($item->acceso_login) && $item->acceso_login!="")?$item->acceso_login:"", 'required'=>'true' , 'col'=>'6' ])
                @include('components.form.password', ['label'=>'Clave de acceso', 'name'=>'acceso_pdw', 'value' =>'', 'col'=>'6' ])
            </div>
            <div class="row">
                <div class="col-md-6"></div>
                @include('components.form.checkbox', ['label'=>'Activado', 'name'=>'acceso_stat', 'checked' =>(isset($item->acceso_stat) && $item->acceso_stat==true)?"true":"", 'col'=>'3' ])
                @include('components.form.checkbox', ['label'=>'Cambiar la clave al siguiente ingreso', 'name'=>'acceso_newpwd', 'checked' =>(isset($item->acceso_newpwd) && $item->acceso_newpwd==true)?"true":"" , 'col'=>'3' ])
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
