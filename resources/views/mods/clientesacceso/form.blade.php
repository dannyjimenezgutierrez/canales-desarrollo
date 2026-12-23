<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
            <fieldset>
                <div class="row">
                    @include('components.form.span', ['label'=>'Codigo de cliente Compass-Bank', 'name'=>'acceso_cod_cli', 'value' =>(isset($item->acceso_cod_cli) && $item->acceso_cod_cli!="")?$item->acceso_cod_cli:"", 'col'=>'4' ])
                    @include('components.form.span', ['label'=>'Teléfono', 'name'=>'acceso_tlf', 'value' =>(isset($telefono->numerotelefono) && $telefono->numerotelefono !="")?  '+'.$telefono->codigoarea. ' ' . $telefono->codigotelefono. ' ' .$telefono->numerotelefono :"", 'required'=>'true' , 'col'=>'4' ])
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
                    @include('components.form.select', [ 'name'=>'tipo_usuario','label'=>'seleccion Tipo de Usuario nuevo', 'selected'=>$item->acceso_tipo_usuario, 'data'=>$data_status, 'required'=>'true'])
                    @include('components.form.select', [ 'name'=>'pt_flag','label'=>'Habilitar Prime Trust', 'selected'=>$item->acceso_pt_flag, 'data'=>$pt_flag, 'required'=>'true'])
                </div>
                <div class="row">
                    @include('components.form.select', [ 'name'=>'trx_flag','label'=>'Habilitar 3% de Comision en Externas', 'selected'=>$item->acceso_comision_ext, 'data'=>$trx_flag, 'required'=>'true'])
                    @include('components.form.select', [ 'name'=>'cuenta_tarifar','label'=>'Cuenta a tarifar (3% externas)', 'selected'=>'ALL', 'data'=>$cuentas_tarifar, 'required'=>'true', 'notEmptyAvailable'=>true])
                </div>
                <div class="row">
                    @include('components.form.select', [ 'name'=>'total','label'=>'Totalizacion', 'selected'=>$item->acceso_totalizacion, 'data'=>$total, 'required'=>'true'])
                    @include('components.form.select', [ 'name'=>'locked_balance_flag','label'=>'Locked Balance', 'selected'=>$item->mostrar_locked_balance, 'data'=>$locked_balance_flag, 'required'=>'true'])
                </div>
                <div class="row">
                    <div class="col-md-3"></div>
                    @include('components.form.checkbox', ['label'=>'Transferencias Externas', 'name'=>'acceso_trx_ext', 'checked' =>(isset($item->acceso_trx_ext) && $item->acceso_trx_ext==true)?"true":"", 'col'=>'3' ])
                    @include('components.form.checkbox', ['label'=>'Activado', 'name'=>'acceso_stat', 'checked' =>(isset($item->acceso_stat) && $item->acceso_stat==true)?"true":"", 'col'=>'3' ])
                    @include('components.form.checkbox', ['label'=>'Cambiar la clave al siguiente ingreso', 'name'=>'acceso_newpwd', 'checked' =>(isset($item->acceso_newpwd) && $item->acceso_newpwd==true)?"true":"" , 'col'=>'3' ])
                </div>
            </fieldset>
        @else
            <div class="row">
                @include('components.form.text', ['label'=>'Código de cliente CORE-COMPASS', 'name'=>'cpersona', 'value' =>"", 'required'=>'true' , 'col'=>'3' ])
                <button id="cmdSearch" type="button" class="btn btn-default margin-top-10"
                        style="padding: 5px; margin-top: 10px;">
                    <img id="iLoading" src="{!! asset('img/ajax-loader.gif') !!}" alt="" width="20">
                    <i id="iSearch" class="fa fa-search" aria-hidden="true"></i>
                    Buscar información
                </button>
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Codigo de cliente Compass-Bank', 'name'=>'acceso_cod_cli', 'value' =>(isset($item->acceso_cod_cli) && $item->acceso_cod_cli!="")?$item->acceso_cod_cli:"", 'col'=>'4' ])
                @include('components.form.span', ['label'=>'Cliente', 'name'=>'nombre', 'value' =>(isset($item->acceso_tlf) && $item->acceso_tlf!="")?$item->acceso_tlf:"", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.span', ['label'=>'Cuenta principal', 'name'=>'acceso_cta', 'value' =>(isset($item->acceso_cta) && $item->acceso_cta!="")?$item->acceso_cta:"", 'required'=>'true' , 'col'=>'4' ])
            </div>

        @endif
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

        data = {};

        $("#iLoading").hide();

        $("#cmdSearch").on('click', function (e) {
            e.preventDefault();

            var cpersona = $('#cpersona').val();
            if (cpersona != "") {
                $("#iLoading").show();
                $("#iSearch").hide();

                $.post('{!! route('clientesacceso.get_cliente') !!}', {
                    cpersona: cpersona
                }, function (respuesta) {
                    $("#iLoading").hide();
                    $("#iSearch").show();

                    data = respuesta;
                    console.log(respuesta);

                    $("#acceso_cod_cli").text(respuesta.persona.cpersona);
                    $("#nombre").text(respuesta.cuentas[0].nombrecuenta);
                    $("#acceso_cta").text(respuesta.cuentas[0].ccuenta);

                });
            }

        });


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
                            title: "Registro almacenado",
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
