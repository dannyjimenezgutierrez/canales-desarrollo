<div class="modal-header">
    <h3 class="modal-title">Soportes adicionales de transferencia</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <form id="formulario" action="{!! route('transferencias.upload_soporte_adicional') !!}" method="post" class="smart-form"
          novalidate="novalidate" enctype="multipart/form-data">
        {{ csrf_field() }}
        <input type="hidden" name="id" value="{!! $id !!}">
        <fieldset>
            <section class="col col-6">
                <label for="archivo" class="label">Soporte(s) adicional(es): <span class="txt-color-red">*</span></label>
                <label for="archivo" class="input">
                    <i class="icon-append fa fa-comment"></i>
                    <input type="file" name="archivo[]" id="archivo" accept=".pdf,.jpg,.jpeg" multiple>
                </label>
                <small class="help-block">Puedes subir hasta 30 archivos simultaneos. Maximo 10MB por archivo.</small>
            </section>

        </fieldset>

        <div id="uploadLoader" class="alert alert-info text-center" style="display: none;">
            <i class="fa fa-spinner fa-spin"></i>
            Subiendo archivos, por favor espere...
        </div>
        
        <div id="archivosSeleccionados" style="display: none;">
            <label class="label">Archivos seleccionados</label>
            <small class="help-block">Indique una descripción opcional al lado de cada archivo.</small>
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th scope="col">Archivo</th>
                    <th scope="col">Descripción (opcional)</th>
                </tr>
                </thead>
                <tbody id="archivosSeleccionadosBody"></tbody>
            </table>
        </div>
    </form>

    <div class="p-4">
        <div id="archivosSubidosLoader" class="alert alert-info text-center">
            <i class="fa fa-spinner fa-spin"></i>
            Cargando archivos subidos, por favor espere...
        </div>
        <div id="archivosSubidosContainer"></div>
    </div>

</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary subir" id="cmdExec">
        <i class="fa fa-save"></i>
        Subir soporte adicional
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {
        var m365ArchivosEndpoint = @json($archivosTableUrl);
        var selectedFiles = [];

        var renderSelectedFiles = function () {
            var $contenedor = $("#archivosSeleccionados");
            var $body = $("#archivosSeleccionadosBody");

            $body.empty();

            if (selectedFiles.length === 0) {
                $contenedor.hide();
                return;
            }

            $.each(selectedFiles, function (index, entry) {
                var $row = $("<tr>");
                var $description = $("<input>", {
                    type: "text",
                    class: "form-control descripcion-archivo",
                    maxlength: 100,
                    placeholder: "Descripción (opcional)",
                    value: entry.description || ""
                }).attr("data-index", index);

                $("<td>").text(entry.file.name).appendTo($row);
                $("<td>").append($description).appendTo($row);
                $body.append($row);
            });

            $contenedor.show();
        };

        var loadM365ArchivosSubidos = function (url) {
            var endpoint = url || m365ArchivosEndpoint;
            $("#archivosSubidosLoader").show();

            $.get(endpoint)
                .done(function (html) {
                    $("#archivosSubidosContainer").html(html);
                })
                .fail(function () {
                    $("#archivosSubidosContainer").html(
                        "<p class='text-danger'>No se pudieron cargar los archivos subidos.</p>"
                    );
                })
                .always(function () {
                    $("#archivosSubidosLoader").hide();
                });
        };

        var appendSelectedFiles = function (files) {
            $.each(files, function (_, file) {
                var exists = selectedFiles.some(function (entry) {
                    return entry.file.name === file.name
                        && entry.file.size === file.size
                        && entry.file.lastModified === file.lastModified;
                });

                if (!exists) {
                    selectedFiles.push({
                        file: file,
                        description: ""
                    });
                }
            });

            renderSelectedFiles();
        };

        $("#cmdExec").on('click', function () {
            $("form#formulario").submit();
        });

        $("#archivo").on('change', function () {
            if (!this.files || this.files.length === 0) {
                return;
            }

            appendSelectedFiles(this.files);
            this.value = "";
        });

        $(document).on('input', '.descripcion-archivo', function () {
            var index = Number($(this).data('index'));
            if (!Number.isNaN(index) && selectedFiles[index]) {
                selectedFiles[index].description = $(this).val();
            }
        });

        $(document).off('click.m365ArchivosPaginate')
            .on('click.m365ArchivosPaginate', '#archivosSubidos .pagination a', function (e) {
                e.preventDefault();
                loadM365ArchivosSubidos($(this).attr('href'));
            });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {
                if (selectedFiles.length === 0) {
                    $("#uploadLoader").hide();
                    $(".modal-footer").attr('hidden', false);
                    $(".subir").attr('hidden', false);

                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i> Debe seleccionar al menos un archivo...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    return;
                }

                $(".subir").attr('hidden', true);
                $(".modal-footer").attr('hidden', true);
                $("#uploadLoader").show();

                var formData = new FormData();
                formData.append('_token', $("input[name='_token']").val());
                formData.append('id', $("input[name='id']").val());

                $.each(selectedFiles, function (index, entry) {
                    formData.append('archivo[]', entry.file);
                    formData.append('descripciones[' + index + ']', entry.description || '');
                });

                $.ajax({
                    url: $(form).attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (data) {
                        $("#uploadLoader").hide();

                        if(data.ok == true){
                            selectedFiles = [];
                            renderSelectedFiles();
                            $(".modal-footer").attr('hidden', false);
                            $("#remoteModal").modal("hide");
                            $(".subir").attr('hidden', false);

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> " + data.total + " archivo(s) subido(s) correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{
                            $(".modal-footer").attr('hidden', false);
                            $(".subir").attr('hidden', false);
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> " + (data.msg || data.message || "Ocurrió un error al subir el archivo.") + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {
                        $("#uploadLoader").hide();
                        $(".modal-footer").attr('hidden', false);

                        $(".subir").attr('hidden', false);

                        let message = "Ocurrió un error al subir el archivo.";

                        if (data.responseJSON) {
                            message = data.responseJSON.msg
                                || data.responseJSON.message
                                || message;

                            if (data.responseJSON.errors) {
                                const firstField = Object.keys(data.responseJSON.errors)[0];
                                if (firstField) {
                                    message = data.responseJSON.errors[firstField][0];
                                }
                            }
                        }

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + message + "...</i>",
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

        loadM365ArchivosSubidos();
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
