<div class="modal-header">
    <h2 class="modal-title text-center">{!! $title !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        <div class="smart-form">
            {{ csrf_field() }}

            <fieldset>
                <div class="row">
                    <div class="col col-md-6">
                        <label class="form-label" for="">Clientes Compass Bank
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="cliente" id="cliente" class="form-control select2" required
                                style="width: 100%;">
                            <option value="" selected disabled>Seleccione un cliente</option>
                            @foreach($users as $c)
                                <option value="{!! $c->id !!}">{!! $c->nombre_usuario !!}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col col-md-6">
                        <label class="form-label" for="">Bloqueo / Desbloqueo
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="bloqueo" id="bloqueo" class="form-control select2"
                                style="width: 100%;">
                            <option value="" selected disabled>Seleccione un cliente</option>
                            <option value="1">Desbloqueado</option>
                            <option value="0">Bloqueado</option>
                        </select>
                    </div>

                </div>

            </fieldset>
            <div class="text-center" id="loading" hidden>Cargando...</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
                    <i class="fa fa-times"></i>
                    Cerrar
                </button>
                <button type="button" class="btn btn-success btn-lg" id="cmdExe">
                    <i class="fa fa-save"></i>
                    Aceptar
                </button>
            </div>
        </div>

    </form>
</div>

<script>

    var pagefunction = function () {

        $("#cliente").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $('#cmdExe').on('click', function (e) {
            e.preventDefault()
            $("#formulario").submit()
        })


        $("#formulario").validate({

            // Rules for form validation
            rules: {},

            // Ajax form submition
            submitHandler: function (form) {
                formData = '';
                $('.modal-footer').attr('hidden', true)
                $("#loading").attr('hidden', false);
                formData = $("form").serializeArray();
                $.post('{!! route('soltdc.bloqueo') !!}', formData, function (response) {
                    $("#loading").attr('hidden', true);
                    if (response.ok == true) {
                        $.smallBox({
                            title: "Exito",
                            content: "<i class='fa fa-clock-o'></i>" + response.message + "<i></i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                        $("#remoteModal").modal("hide");
                    } else {
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $('.modal-footer').attr('hidden', false)

                    }

                });
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });


    }

    $(document).ready(function () {
        pagefunction();
    });

</script>
