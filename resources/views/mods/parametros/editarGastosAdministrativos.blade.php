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
                        <label class="label" for="nombre">Nombre del cliente:
                            <star class="star text-danger">*</star>
                        </label>
                        <input type="text" class="form-control" name="nombre"
                            id="nombre"
                            value="{!! isset($parametroConfig->valor->per_personas->per_sncorto)?$parametroConfig->valor->per_personas->per_sncorto:'' !!}"/>
                    </div>
                    <div class="form-invalid-msg text-danger" id="validation-nombre"></div>
                </div>
                <div class="col col-md-4">
                    <div class="form-group">
                        <label class="label" for="pais">País:
                            <star class="star text-danger">*</star>
                        </label>
                        <select class="form-control" name="pais" id="pais">
                            <option value="">Seleccione...</option>
                            @foreach($countries as $country)
                                <option
                                    value="{!! $country->zpa_scodigo !!}"
                                    {{ isset($parametroConfig->valor->per_personas->per_spais) && $parametroConfig->valor->per_personas->per_spais == $country->zpa_scodigo ? 'selected' : '' }}
                                >
                                    {!! $country->zpa_snombre !!}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-invalid-msg text-danger" id="validation-pais"></div>
                </div>
                <div class="col col-md-4">
                    <div class="form-group">
                        <label class="label" for="tipo">Tipo persona:
                            <star class="star text-danger">*</star>
                        </label>
                        <select class="form-control" name="tipo" id="tipo">
                            <option value="">Seleccione...</option>
                            <option value="J"
                                {{ isset($parametroConfig->valor->per_personas->per_ctipo) && $parametroConfig->valor->per_personas->per_ctipo == 'J' ? 'selected' : ''}}
                            >Jurídico</option>
                            <option value="N"
                                {{ isset($parametroConfig->valor->per_personas->per_ctipo) && $parametroConfig->valor->per_personas->per_ctipo == 'N' ? 'selected' : ''}}
                            >Natural</option>
                        </select>
                    </div>
                    <div class="form-invalid-msg text-danger" id="validation-tipo"></div>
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
                nombre: {
                    required: true
                },
                pais: {
                    required: true
                },
                tipo: {
                    required: true
                }
            },
            // Messages for form validation
            messages: {
                nombre: {
                    required: formatFormError("El nombre es requerido")
                },
                pais: {
                    required: formatFormError("El país es requerido")
                },
                tipo: {
                    required: formatFormError("El tipo es requerido")
                }
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                var data = $("#formulario").serializeArray();

                $("#cmdExe").prop('disabled', true)

                $.ajax({
                    url: '{!! route('parametros-gastoadministrativo.editar') !!}',
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if(response.ok == true){
                            Swal.fire({
                                html: `Cliente para gastos administrativos actualizado con éxito`,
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
