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

                @include('components.form.text', ['label'=>'Nombre:', 'name'=>'nombre', 'required'=>'true', 'value'=>(isset($item->nombre) && $item->nombre!="")?$item->nombre:""])
                @include('components.form.text', ['label'=>'Apellido:', 'name'=>'apellido', 'required'=>'true', 'value'=>(isset($item->apellido) && $item->apellido!="")?$item->apellido:""])
            </div>
            <div class="row">
                @include('components.form.email', ['label'=>'Correo de acceso:', 'name'=>'email', 'required'=>'true', 'value'=>(isset($item->email) && $item->email!="")?$item->email:""])

                @if($oper == 'edit')
                    @include('components.form.password', ['label'=>'Clave de acceso:', 'name'=>'password', 'required'=>false, 'value'=>""])
                @else
                    @include('components.form.password', ['label'=>'Clave de acceso:', 'name'=>'password', 'required'=>true, 'value'=>""])
                @endif


            </div>
            <div class="row">
                @include('components.form.checkbox', [
                    'label' => 'Alertar al iniciar sesión',
                    'name' => 'alerta_login',
                    'checked' => (isset($item->alerta_login) && $item->alerta_login) ? 'true' : 'false',
                    'col' => '12'
                ])
            </div>

            @if($oper == 'edit')
                <div class="row">
                    @include('components.form.text', [
                        'label' => 'Usuario del core:',
                        'name' => 'usuario_core',
                        'required' => false,
                        'maxlength' => 30,
                        'value' => (isset($item->usuario_core) && $item->usuario_core != '')
                            ? $item->usuario_core
                            : '',
                    ])
                </div>
                @if($item->isLocked())
                    <div class="row">
                        <section class="col col-12">
                            <p>
                                Este usuario está bloqueado
                                @if($item->bloqueo_origen === \App\User::LOCK_MFA)
                                    por intentos fallidos de verificación.
                                @else
                                    por intentos fallidos de clave.
                                @endif
                                Para que pueda entrar hay que desbloquearlo.
                            </p>
                        </section>
                        @include('components.form.checkbox', [
                            'label' => 'Desbloquear usuario',
                            'name' => 'desbloquear',
                            'checked' => 'false',
                            'col' => '12',
                        ])
                    </div>
                    <div class="row" id="motivo-desbloqueo" style="display:none;">
                        @include('components.form.textarea', [
                            'label' => 'Motivo del desbloqueo',
                            'name' => 'motivo_desbloqueo',
                            'required' => true,
                            'col' => '12',
                            'value' => '',
                        ])
                    </div>
                @endif
                @if($item->hasConfirmedMfa())
                    <div class="row">
                        @include('components.form.checkbox', [
                            'label' => 'Reiniciar verificación sin frases',
                            'name' => 'reiniciar_mfa',
                            'checked' => 'false',
                            'col' => '12',
                        ])
                    </div>
                    <div class="row" id="motivo-reinicio-mfa" style="display:none;">
                        <section class="col col-12">
                            <p>
                                Se apaga la verificación en dos pasos.
                                Además, al entrar hay cambio de clave obligatorio, antes de activar la verificación de nuevo.
                                El motivo queda en la auditoría.
                            </p>
                        </section>
                        @include('components.form.textarea', [
                            'label' => 'Motivo',
                            'name' => 'motivo',
                            'required' => true,
                            'col' => '12',
                            'value' => '',
                        ])
                    </div>
                @endif
            @endif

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

    var pagefunction = function () {


        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        var motivoReinicio = $("#motivo-reinicio-mfa");
        var reiniciarMfa = $("#reiniciar_mfa");
        var motivoDesbloqueo = $("#motivo-desbloqueo");
        var desbloquear = $("#desbloquear");

        var syncMotivoReinicio = function () {
            var activo = reiniciarMfa.is(":checked");
            motivoReinicio.toggle(activo);
            if (!activo) {
                $("#motivo").val("");
            }
        };

        var syncMotivoDesbloqueo = function () {
            var activo = desbloquear.is(":checked");
            motivoDesbloqueo.toggle(activo);
            if (!activo) {
                $("#motivo_desbloqueo").val("");
            }
        };

        reiniciarMfa.on("change", syncMotivoReinicio);
        desbloquear.on("change", syncMotivoDesbloqueo);
        syncMotivoReinicio();
        syncMotivoDesbloqueo();

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {
                motivo: {
                    required: {
                        depends: function () {
                            return $("#reiniciar_mfa").is(":checked");
                        }
                    },
                    minlength: {
                        depends: function () {
                            return $("#reiniciar_mfa").is(":checked");
                        },
                        param: 20
                    },
                    maxlength: 500
                },
                motivo_desbloqueo: {
                    required: {
                        depends: function () {
                            return $("#desbloquear").is(":checked");
                        }
                    },
                    minlength: {
                        depends: function () {
                            return $("#desbloquear").is(":checked");
                        },
                        param: 20
                    },
                    maxlength: 500
                }
            },
            messages: {
                motivo: {
                    required: "El motivo es obligatorio.",
                    minlength: "El motivo debe tener al menos 20 caracteres.",
                    maxlength: "El motivo no puede pasar de 500 caracteres."
                },
                motivo_desbloqueo: {
                    required: "El motivo es obligatorio.",
                    minlength: "El motivo debe tener al menos 20 caracteres.",
                    maxlength: "El motivo no puede pasar de 500 caracteres."
                }
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (data) {
                        $("#remoteModal").modal("hide");
                        var message = data && data.message ? data.message : "El registro fue agregado...";
                        $.smallBox({
                            title: "Listo",
                            content: "<i class='fa fa-check'></i> <i> " + message + "</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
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
