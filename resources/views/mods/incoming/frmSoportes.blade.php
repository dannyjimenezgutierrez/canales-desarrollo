<div class="modal-header">
    <h3 class="modal-title">Soportes de transferencia</h3>
</div>
<div class="modal-body">
    <div class="row">
        <form id="formulario" action="{!! route('incoming.soporte') !!}" method="post" class="smart-form"
              novalidate="novalidate" enctype="multipart/form-data">
            {{ csrf_field() }}
            <input type="hidden" name="id" value="{!! $id !!}">
            <fieldset>
                <section class="col col-6">
                    <label for="archivo"
                           class="label">Soporte de Transferencia<span class="txt-color-red">*</span></label>
                    <label for="" class="input">
                        <i class="icon-append fa fa-comment"></i>
                        <input type="file" name="archivo" id="archivo"
                               required/>
                    </label>
                </section>
                <section class="col col-6">
                    <label for="description"
                           class="label">Descripcion<span class="txt-color-red">*</span></label>
                    <label for="" class="input">
                        <input type="text" name="description" id="description" value=""/>
                    </label>
                </section>
            </fieldset>
        </form>
    </div>
    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped">
        <thead>
            <tr>
                <th>Descripción</th>
                <th>Mensaje</th>
                <th>Subido el</th>
                <th>Vista previa</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        @foreach($files as $row)
            <tr>
                <td>{!! $row->file !!}</td>
                <td>{!! $row->description !!}</td>
                <td>{!! $row->created_at->format('d-m-Y h:i a') !!}</td>
                <td>
                    @if($row->exists)
                        @php
                            $isImage = strpos($row->data_url, 'data:image') === 0;
                        @endphp
                        @if ($isImage)
                            <img 
                                src="{{ $row->data_url }}"
                                alt="Imagen soporte"
                                style="max-width: 250px; height: auto;"
                            >
                        @else
                            <iframe
                                src="{{ $row->data_url }}"
                                width="100%"
                                height="200px"
                                title="Documento soporte"
                            ></iframe>
                        @endif
                    @else
                        <div class="alert alert-warning" role="alert">
                            Archivo no disponible en disco
                        </div>
                    @endif
                </td>
                <td>
                    @if($row->exists)
                        <a href="{!! route('incoming.download', [$row->id]) !!}" target="_blank" class="btn btn-circle">
                            <i class="fa fa-download"  aria-hidden="true"></i>
                        </a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

</div>

<div class="modal-footer">
    <button type="button" class="btn btn-primary subir" id="cmdExec">
        <i class="fa fa-save"></i>
        Subir comprobante
    </button>
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExec").on('click', function () {
            $(".subir").attr('hidden', true);
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (res) {

                        $(".subir").attr('hidden', false);


                        if(res.ok == true){
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Archivo Subido correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                            $("#remoteModal").modal("hide");
                        }else{
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + res.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {

                        $(".subir").attr('hidden', false);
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


