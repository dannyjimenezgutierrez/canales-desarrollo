<div class="modal-header">
    <h3 class="modal-title">Comprobantes de transferencia</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <form id="formulario" action="{!! route('transferencias.upload') !!}" method="post" class="smart-form"
          novalidate="novalidate" enctype="multipart/form-data">
        {{ csrf_field() }}
        <input type="hidden" name="id" value="{!! $id !!}">
        <fieldset>

            @include('components.form.file', ['name' => 'archivo', 'label' => 'Soporte de transferencia:'])

        </fieldset>
    </form>

    <div class="p-4" >
        <div>
            <h3 class="txt-color-teal">Archivos Subidos</h3>
            <table class="table">
                <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Descripcion</th>
                    <th scope="col">Usuario Encargado</th>
                    <th scope="col">Fecha de Subida</th>
                </tr>
                </thead>
                <tbody>
                @foreach($archivos as $archivo)
                    <tr>
                        <td>
                            <a href="{!! route('transferencias.download', [$archivo->id]) !!}" target="_blank" download>{!! $archivo->file !!} <i class="fa fa-eye"></i></a>
                        </td>
                        <td>{!! $archivo->description !!}</td>
                        <td>{!! $archivo->user_name!!}</td>
                        <td>{!! $archivo->created_at !!}</td>
                    </tr>
                @endforeach

                </tbody>
            </table>
        </div>

    </div>

</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary subir" id="cmdExec">
        <i class="fa fa-save"></i>
        Subir comprobante
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExec").on('click', function () {
            $(".subir").attr('hidden', true);


            $(".modal-footer").attr('hidden', true);
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (data) {

                        if(data.ok == true){
                            $(".modal-footer").attr('hidden', false);
                            $("#remoteModal").modal("hide");
                            $(".subir").attr('hidden', false);

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Archivo Subido correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{
                            $(".modal-footer").attr('hidden', false);
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> " + data.msg + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {
                        $(".modal-footer").attr('hidden', false);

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

