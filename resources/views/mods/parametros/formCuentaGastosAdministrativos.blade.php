<div class="modal-header">
    <h2 class="modal-title text-center">{!! $titulo !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="POST"  class="smart-form">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                <div class="col col-md-4">
                    <div class="form-group">
                        <label class="label" for="cuenta">Número de cuenta:
                            <star class="star text-danger">*</star>
                        </label>
                        <input type="text" class="form-control" name="cuenta"
                            id="cuenta"
                            value="{!! isset($cuenta)?$cuenta:'' !!}"/>
                    </div>
                    <div class="form-invalid-msg text-danger" id="validation-cuenta"></div>
                </div>
                <div class="col col-md-4">
                    @include(
                    'components.form.buscador-monedas-core',
                    [
                        'selectorName' => 'moneda',
                        'enableMsgErrorDiv' => true,
                        'selected' => isset($moneda) ? $moneda : null
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-moneda"></div>
                </div>
            </div>
        </fieldset>
    </form>
</div>

<div class="modal-footer botones">
    <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success btn-lg" id="cmdExe">
        <i class="fa fa-save"></i>
        Guardar
    </button>
</div>
<script>

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExe").on('click', function (e) {
            e.preventDefault();
            $("#formulario").submit();
        });

        $("#formulario").validate({
            ignore: "",
            // Rules for form validation
            rules: {
                cuenta: {
                    required: true
                },
                moneda: {
                    required: true
                }
            },
            // Messages for form validation
            messages: {
                cuenta: {
                    required: formatFormError("El número de cuenta es requerido")
                },
                moneda: {
                    required: formatFormError("La moneda es requerida")
                }
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                var data = $("#formulario").serializeArray();

                $("#cmdExe").prop('disabled', true)

                @if($tipoOperacion == 'new')
                    var urlForm = `{{ route($route) }}`
                @else
                    var urlForm = `{{ route($route).'/'.$cuenta.'/'.$moneda }}`
                @endif

                $.ajax({
                    url: urlForm,
                    type: 'POST',
                    data: data,
                    success: function(response) {

                        if(response.ok == true){

                            var strSuccess = `{{ $tipoOperacion == 'new' ? 'Cuenta para gastos administrativos creada con éxito' : 'Cuenta para gastos administrativos actualizada con éxito' }}`

                            Swal.fire({
                                html: strSuccess,
                                icon: 'success',
                                showCancelButton: false,
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                confirmButtonText: 'Ok',
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    $('#remoteModal').modal('hide');
                                }
                            })
                            loadData()
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        $("#cmdExe").prop('disabled', false)

                        if (jqXHR.status === 422) {

                            if(jqXHR.responseJSON.validationErrors != undefined && jqXHR.responseJSON.validationErrors != null){
                                let validationErrors = jqXHR.responseJSON.validationErrors
                                const formId = 'formulario';
                                const formFields = $(`#${formId} input, #${formId} select, #${formId} textarea`)
                                formFields.each(function (idx, elment) {
                                    const fieldId = $(this).attr('id'); 
                                    if(validationErrors[fieldId] != undefined){
                                        printValidationMsg(validationErrors[fieldId], `validation-${fieldId}`)
                                    }
                                })

                                $.smallBox({
                                    title: "Error de Validación",
                                    content: "Por favor, revise los campos marcados en rojo.",
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                            }
                        } else {
                            // Manejar otros tipos de errores (500, 404, etc.)
                            $.smallBox({
                                title: "Error Inesperado",
                                content: "Ocurrió un error en el servidor. Por favor, intente más tarde.",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    }
                })

            }
        })

    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
