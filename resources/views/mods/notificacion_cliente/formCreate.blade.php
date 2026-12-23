<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title"><b>{!! $title !!}</b></h3>
</div>

<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" 
        novalidate="novalidate" enctype="multipart/form-data"
    >
        @csrf
        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        <fieldset>

            <div class="row">
                <div class="col col-md-4">
                    @include(
                        'components.form.text', [
                            'name' => 'titulo', 
                            'label' => 
                            'Titulo', 'maxlength'=>50, 
                            'required' => true, 
                            'noCool' => true,
                            'value' => isset($item->titulo) ? $item->titulo : ''
                    ])
                    <div class="form-invalid-msg text-danger" id="validationTitulo"></div>
                </div>
                
                <div class="col col-md-4">
                    <div>
                        <label for="general" class="label">Por cliente</label>
                        <select name="general" id="general" class="form-control">
                            <option value="0" {{ isset($item) && $item->general == 0 ? "selected" : "" }} >General</option>
                            <option value="1" {{ isset($item) && $item->general == 1 ? "selected" : "" }} >Por cliente</option>
                        </select>
                        <div class="form-invalid-msg text-danger" id="validationGeneral"></div>
                    </div>
                </div>
                <div class="col col-md-4">
                    <div>
                        <label for="fecha_exp" class="label">Fecha de expiración <span class="txt-color-red">*</span></label>
                        <input class="form-control" type="date" name="fecha_exp" id="fecha_exp" style="width: 100%;" min="{{ date('Y-m-d') }}"
                            value="{{ isset($item->fecha_exp) ? $item->fecha_exp : "" }}"
                        />
                        <div class="form-invalid-msg text-danger" id="validationFechaExp"></div>
                    </div>
                </div>
            </div>

            <div class="row" style="padding-top: 2em;">
                <div class="col col-xs-12">
                    <div>
                        <label for="mensaje" class="label">Mensaje de notificación <span class="txt-color-red">*</span></label>
                        <textarea 
                            class="form-control" name="mensaje" id="mensaje" 
                            style="width: 100%; resize: none;" required rows="5"
                        >{{ isset($item->mensaje) ? $item->mensaje : "" }}</textarea>
                        <div class="form-invalid-msg text-danger" id="validationMensaje"></div>
                    </div>
                </div>
            </div>

            <div class="row" style="padding-top: 2em;">
                <section class="col col-6 pt-3" id="file" {{ isset($item) && $item->general == 1 ? "" : "hidden" }}  >
                    <label for="archivo" class="label">
                        @if($oper == 'edit')
                            Cambiar clientes.
                            <br/><small>En caso de requerir cambiar la configuración de clientes, suba un nuevo archivo</small>
                        @else
                            Subir Archivo <span class="txt-color-red">*</span>
                        @endif
                    </label>
                    <label for="" class="input">
                        <i class="icon-append fa fa-comment"></i>
                        <input type="file" name="archivo" id="archivo"  class="form-control" value=""/>
                    </label>
                    <div class="form-invalid-msg text-danger" id="validationArchivo"></div>
                </section>
                <section class="col col-6" id="file_ex" style="margin-top: 1.1rem; cursor: pointer;" {{ isset($item) && $item->general == 1 ? "" : "hidden" }}>
                    <a href="{{ asset('img/file/notificaciones.xlsm') }}" 
                        target="_blank" class="btn btn-primary btn-lg"
                    >Archivo para colocar clientes</a>
                </section>
            </div>
            @if($oper == 'edit' && $adjuntoNotificacion != null)
                <div class="row" style="padding-top: 1em;">
                    <div class="col col-12">
                        <p>Imagen actual de la notificación:</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col col-6">
                        <div style="width: 100%; display: flex; center; align-items: center; justify-content:  flex-start;">
                            <div 
                                class="adjuntoBuzonGeneral" 
                                id="adjuntoBuzonGeneral" 
                                style="width: 400px; display: flex; justify-content: flex-start; align-items: center;"
                                data-id="{{isset($item) ? $item->id : "0" }}"
                            >
                                <div class="flag-cargando" role="status">
                                    Cargando...
                                </div>    
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div style="display: flex; align-items: center; justify-content: flex-start;">
                            <div id="btnAdjuntoBuzonGeneral" style="display: flex; justify-content: center; align-items: center;"></div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="row" style="padding-top: 1em;">
                @if($oper == 'edit' && $adjuntoNotificacion != null)
                <div class="col col-xs-10">
                @else
                <div class="col col-xs-12">
                @endif
                    @include('components.form.file', [
                        'name' => 'notificacion_attach_file', 
                        'label' => ($oper == 'edit' ? 
                            ($adjuntoNotificacion == null ? 'Añadir imagen de la notificación' : 'Sustituir imagen de la notificación:' ): 
                            'Sube imagen para tu notificación:'
                        ), 
                        'noCol' => true, 'accept' => ".png, .jpeg, .jpg, .pdf"
                    ])
                    <div class="form-invalid-msg text-danger" id="validationNotificacion_attach_file"></div>
                    <div>
                        <p class="text-muted">
                            Archivos permitidos: .png, .jpeg, .jpg, .pdf. Tamaño máximo: 2mb. Dimensiones máximas: 2000px ancho, 2000px alto.
                        </p>
                    </div>
                </div>
                @if($oper == 'edit' && $adjuntoNotificacion != null)
                    <div class="col col-xs-2">
                        <div style="display: flex; align-items: center; height: 40px;">
                            <div id="deleteAdjuntoBuzonGeneral" style="margin-top: 40px;"></div>
                        </div>
                    </div>
                @endif
            </div>
            
        </fieldset>

    </form>

</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-save"></i>
        @if($oper == 'edit')
            Editar
        @else
            Guardar
        @endif
    </button>
</div>

<script>

    var pagefunction = function () {

        $(".form-invalid-msg").empty();

        $('#cmdSave').on('click', function (e) {
            e.preventDefault()
            $("#formulario").submit()
        })

        $('#general').on('change', function (e) {
            if($("#general").val() == 1){
                $('#file').attr('hidden', false)
                $('#file').attr('required', true)
                $('#file_ex').attr('hidden', false)

            }else{
                $('#file').attr('hidden', true)
                $('#file').attr('required', false)
                $('#file_ex').attr('hidden', true)
            }
        })

        $.validator.addMethod("arvhivoRequerido", function(value, element) {
            if($(`#general`).val() == 1 && $(`#archivo`).val() == ''){
                return false
            }
            return true
        }, formatFormError(`Archivo es requerido`));

        $.validator.addMethod("arvhivoTipoInvalido", function(value, element) {
            var inputFile = $('#archivo');
            var file = inputFile[0].files[0];
            if (file) {
                var fileName = file.name;
                var fileExtension = fileName.split('.').pop().toLowerCase();
                if (fileExtension != 'csv') {
                    return false
                }
            }
            return true
        }, formatFormError(`El archivo debe ser tipo .csv`));

        $.validator.addMethod(`adjuntoNotificacionInvalido`, function(value, element) {
            var inputFile = $('#notificacion_attach_file')
            var file = inputFile[0].files[0]
            if(file){
                var fileName = file.name
                var fileExtension = fileName.split('.').pop().toLowerCase()
                const availables = ['pdf', 'jpg', 'jpeg', 'png']
                if(!availables.includes(fileExtension)){
                    return false
                }
            }
            return true
        }, formatFormError(`El adjunto de notificación debe ser tipo .pdf. jpg o png`))
        
        $("#formulario").validate({
            // Rules for form validation
            rules: {
                // Rules for form validation
                titulo: {
                    required: true
                },
                fecha_exp: {
                    required: true
                },
                general: {
                    required: true
                },
                mensaje: {
                    required: true
                },
                archivo: {
                    required: false,
                    arvhivoRequerido: true,
                    arvhivoTipoInvalido: true
                },
                notificacion_attach_file: {
                    adjuntoNotificacionInvalido: true
                }
            },
            messages: {
                titulo: {
                    required: formatFormError(`Título es requerido`)
                },
                fecha_exp: {
                    required: formatFormError(`Fecha de expiración es requerido`)
                },
                general: {
                    required: formatFormError(`Tipo de cliente`)
                },
                mensaje: {
                    required: formatFormError(`Mensaje de notificación es requerido`)
                },
                archivo: {
                    required: formatFormError(`Archivo de clientes a notificar es requerido`),
                    arvhivoRequerido: formatFormError(`Archivo de clientes a notificar es requerido`),
                    arvhivoTipoInvalido: formatFormError(`Archivo de clientes debe ser: csv`)
                },
                notificacion_attach_file: {
                    adjuntoNotificacionInvalido: formatFormError(`Archivo de adjunto a la notificación debe ser: pdf, png o jpg`)
                }
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                $('#cmdSave').attr('disabled', true)
                $(form).ajaxSubmit({
                    success: function (data) {

                        let msgSmallBox = ""
                        
                        if(data.ok == true){
                            $('#cmdSave').attr('disabled', false)
                            $("#remoteModal").modal("hide");
                            $(".subir").attr('hidden', false);

                            @if($oper == 'edit')
                                msgSmallBox = `Notificación editada correctamente`
                            @else
                                msgSmallBox = `Notificación creada correctamente`
                            @endif

                            $.smallBox({
                                title: "Exito",
                                content: `<i class='fa fa-clock-o'></i> ${msgSmallBox}`,
                                color: "#37c441",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{

                            if(data.validationMessage != undefined){
                                msgSmallBox = data.validationMessage
                            }else{
                                @if($oper == 'edit')
                                    msgSmallBox = `Error al intentar edición de notificación`
                                @else
                                    msgSmallBox = `Error al intentar creación de notificación`
                                @endif
                            }
                            
                            $('#cmdSave').attr('disabled', false)
                            $.smallBox({
                                title: "Error",
                                content: `<i class='fa fa-clock-o'></i> ${msgSmallBox}`,
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

                        if(data.responseJSON.validationErrors != undefined && data.responseJSON.validationErrors != null){
                            let formErrs = data.responseJSON.validationErrors

                            if(formErrs.titulo != undefined){
                                printValidationMsg(formErrs.titulo, "validationTitulo")
                            }
                            if(formErrs.mensaje != undefined){
                                printValidationMsg(formErrs.mensaje, "validationMensaje")
                            }
                            if(formErrs.general != undefined){
                                printValidationMsg(formErrs.general, "validationGeneral")
                            }
                            if(formErrs.fecha_exp != undefined){
                                printValidationMsg(formErrs.fecha_exp, "validationFechaExp")
                            }
                            if(formErrs.archivo != undefined){
                                printValidationMsg(formErrs.archivo, "validationArchivo")
                            }
                            if(formErrs.notificacion_attach_file != undefined){
                                printValidationMsg(formErrs.notificacion_attach_file, "validationNotificacion_attach_file")
                            }
                        }
                        $('#cmdSave').attr('disabled', false)
                        $(".subir").attr('hidden', false);
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.msg + "...</i>",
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
        })

        function getAdjuntoBase64(buzonGeneralId){
            const baseUrl = "{{ route('notificacion_cliente.get-base64', ['buzonGeneralId' => '__PARAM__']) }}"
            const urlAttach = baseUrl.replace('__PARAM__', buzonGeneralId)
            $.ajax({
                url: urlAttach,
                type: 'GET',
                success: function(response) {
                    if(response.file == true){

                        const mimeType = response.mime_type;
                        const fileContentBase64 = response.file_content;
                        const dataUrl = `data:${mimeType};base64,${fileContentBase64}`;

                        const deleteArchivo = `
                            <a href="javascript:mod.DeletAttach(${buzonGeneralId}, '1');" class="btn btn-danger" data-toggle="tooltip"
                                    data-placement="top" title="Eliminar el archivo adjunto">
                                <i class="fa fa-trash-o" style="padding: 10px;"></i>
                            </a>`

                        if (mimeType.includes('image')) {

                            const baseUrl = "{{ route('notificacion_cliente.download-file', ['buzonGeneralId' => '__PARAM__']) }}"
                            const downloadUrl = baseUrl.replace('__PARAM__', buzonGeneralId)

                            $(`#adjuntoBuzonGeneral`).html(`
                                <img src="${dataUrl}" alt="${response.filename}" style="max-width: 100%; height: auto; display: block; border: 1px solid #bcc1c1; padding: 2px;"/>
                            `)
                            $(`#btnAdjuntoBuzonGeneral`).html(``)
                            $(`#deleteAdjuntoBuzonGeneral`).html(deleteArchivo)
                        } else if (mimeType.includes('pdf')) {

                            const baseUrl = "{{ route('notificacion_cliente.download-file', ['buzonGeneralId' => '__PARAM__']) }}"
                            const downloadUrl = baseUrl.replace('__PARAM__', buzonGeneralId)
                            
                            $(`#adjuntoBuzonGeneral`).html(`
                                <iframe src="${dataUrl}" style="width:100%; height: auto; display: block;"></iframe>
                            `)
                            $(`#btnAdjuntoBuzonGeneral`).html(``)
                            $(`#deleteAdjuntoBuzonGeneral`).html(deleteArchivo)
                        } else {
                            $(`#adjuntoBuzonGeneral`).html(
                                `<p>Tipo de archivo no soportado para previsualización: ${mimeType}</p>`
                            )
                        }
                    }else{
                        $(`#adjuntoBuzonGeneral`).html('Sin adjunto')
                    }
                    return
                },
                error: function(xhr) { }
            })
        }
        @if(isset($item))
            getAdjuntoBase64({{$item->id}})
        @endif

    }

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    function formatFormError(str){
        return `<span class="form-invalid-msg text-danger">${str}</span>`
    }

    function printValidationMsg(objetDataErrors, fieldId){
        if (objetDataErrors instanceof Array) {
            objetDataErrors.forEach(function (error, index){
                if(index > 0){
                    $(`#${fieldId}`).append(`; `);
                }
                $(`#${fieldId}`).append(error);
            })
        }else{
            $(`#${fieldId}`).text(objetDataErrors);
        }
    }
</script>
