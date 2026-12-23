<style>
    .star {
        color: #FB404B;
    }
</style>
<div id="containerForm">
    <div class="modal-header">
        <h3 class="modal-title">
            {{ $title }}
        </h3>
    </div>
    <div class="modal-body">
        <form id="formulario" action="POST" class="smart-form">
            @csrf

            <div class="row">
                <div class="col-md-3"></div>
                <div class="col col-md-6">
                    <label class="" for="">Clientes Compass Bank
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cliente" id="cliente" required class="form-control form-control-sm select2"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione un cliente</option>
                        @foreach($users as $c)
                            <option value="{!! $c->id !!}">{!! $c->nombre_usuario !!}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"></div>

            </div>
            <br>

            <div class="row">
                <h6 class="text-center text-warning ">Seleccione el Cliente que aun no este activo...</h6>
            </div>

            <br>

            <fieldset hidden id="info">
                <div class="row">
                    <section class="col col-6">
                        <label class="">Nombre</label>
                        <label for="" class="input">
                            <i class="icon-append fa fa-info-circle"></i>
                            <strong><span class="txt-color-blue" id="nombre"></span></strong>
                        </label>
                    </section>

                    <section class="col col-6">
                        <label class="">Username</label>
                        <label for="" class="input">
                            <i class="icon-append fa fa-info-circle"></i>
                            <strong><span class="txt-color-blue" id="username"></span></strong>
                        </label>
                    </section>
                </div>
                <div class="row">
                    <section class="col col-6">
                        <label class="">No. Tarjeta</label>
                        <label for="" class="input">
                            <i class="icon-append fa fa-info-circle"></i>
                            <strong><span class="txt-color-blue" id="tarjeta"></span></strong>
                        </label>
                    </section>

                    <section class="col col-6">
                        <label class="label">No. Cuenta</label>
                        <label for="" class="input">
                            <i class="icon-append fa fa-info-circle"></i>
                            <strong><span class="txt-color-blue" id="cuenta"></span></strong>
                        </label>
                    </section>
                </div>

            </fieldset>

            <input hidden name="codigo" value="">
        </form>
    </div>

    <div class="text-center" id="loading" hidden>Cargando...</div>

    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            Activar
        </button>
    </div>
</div>

<script>
    pageSetUp();


    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un Cliente'
    });

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })
    var formData = '';


    $("#cliente").change(function () {
        $('#info').attr('hidden', true)
        var valor = $(this).val()
        $.get('{!! route('soltdc.buscarUsuarioTarjeta') !!}/' + valor, function (res) {
            if (res.ok) {
                $('#nombre').html(res.data.nombre_usuario ?? '')
                $('#cuenta').html(res.data.cuenta_decrypt ?? '')
                $('#tarjeta').html(res.data.tarjeta_decrypt ?? '')
                $('#username').html(res.data.username ?? '')
                $('#codigo').html(res.data.id ?? '')
                $('#info').attr('hidden', false)

            } else {
                $.smallBox({
                    title: "Error",
                    content: res.message,
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        })
    })


    var pagefunction = function () {

        $("#formulario").validate({

            // Rules for form validation
            rules: {},

            // Ajax form submition
            submitHandler: function (form) {
                formData = '';
                $('.modal-footer').attr('hidden', true)
                $("#loading").attr('hidden', false);
                formData = $("form").serializeArray();
                $.post('{!! route('soltdc.activar') !!}', formData, function (response) {
                    $("#loading").attr('hidden', true);
                    if (response.ok == true) {
                        $.smallBox({
                            title: "Tarjeta Activada con exito",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        // mod.table.ajax.reload();
                        $("#remoteModal").modal("hide");
                    } else {
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    }
                    $('.modal-footer').attr('hidden', false)

                });
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });

    }

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();
</script>
