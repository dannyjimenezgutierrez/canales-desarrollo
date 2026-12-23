<div class="modal-header">
    <h3 class="modal-title">Recuperar verificación en dos pasos</h3>
</div>
<div class="modal-body">

    <form id="mfa-recovery-form" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        <fieldset>
            <section>
                <label class="label">Cliente</label>
                <p>{{ $item->nombre }} {{ $item->apellido }} — {{ $item->email }}</p>
            </section>

            @if(!$item->hasConfirmedMfa())
                <section>
                    <p>Este usuario no tiene la verificación activa.</p>
                </section>
            @elseif($locked)
                <section>
                    <p>Demasiados intentos fallidos. La recuperación de este usuario está bloqueada unos minutos.</p>
                </section>
            @else
                <section>
                    <p>
                        Confirme la identidad del cliente en la llamada. Pida las seis palabras en orden
                        y léalas de vuelta antes de confirmar. El motivo queda en la auditoría.
                        Si las frases coinciden, se apaga la verificación: al entrar con su clave
                        tendrá que activarla de nuevo.
                    </p>
                </section>
                <div class="row">
                    @include('components.form.textarea', [
                        'label' => 'Frases que dicta el cliente',
                        'name' => 'frases',
                        'required' => true,
                        'col' => '12',
                        'value' => '',
                    ])
                </div>
                <div class="row">
                    @include('components.form.textarea', [
                        'label' => 'Motivo',
                        'name' => 'motivo',
                        'required' => true,
                        'col' => '12',
                        'value' => '',
                    ])
                </div>
            @endif
        </fieldset>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    @if($item->hasConfirmedMfa() && !$locked)
        <button type="button" class="btn btn-primary" id="cmdMfaFrases">
            <i class="fa fa-phone"></i>
            Verificar frases y reiniciar
        </button>
    @endif
</div>

<script>
    var pagefunction = function () {
        var form = $("form#mfa-recovery-form");

        $("#cmdMfaFrases").on("click", function () {
            form.submit();
        });

        form.validate({
            rules: {
                frases: {required: true},
                motivo: {required: true, minlength: 20, maxlength: 500}
            },
            messages: {
                motivo: {required: "El motivo es obligatorio.", minlength: "El motivo debe tener al menos 20 caracteres."}
            },
            submitHandler: function (current) {
                $(current).ajaxSubmit({
                    success: function (data) {
                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title: "Listo",
                            content: "<i class='fa fa-check'></i> <i>" + data.message + "</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        var message = data.responseJSON && data.responseJSON.message
                            ? data.responseJSON.message
                            : "No se pudo completar la recuperación";

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + message + "</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        if (data.status === 429) {
                            form.find("button, textarea").prop("disabled", true);
                            $("#cmdMfaFrases").prop("disabled", true);
                        }
                    }
                });
            },
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });
    };

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);
</script>
