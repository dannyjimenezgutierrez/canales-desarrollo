<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title"><b>{!! $title !!}</b></h3>
</div>

<div class="modal-body">

    <form id="formulario" method="post" class="smart-form" novalidate="novalidate">
        @csrf

        <fieldset>
            <div class="row " style="margin-bottom: 15px;">
                @include('components.form.text', ['col'=>'6','label'=>'Numero de cuenta: ', 'name'=>'codigo', 'required'=>'true'])
                <div class="col-md-6 ">
                    <label class="label" for="">
                    </label>
                    <button type="button" class="btn btn-primary btn-lg" id="buscar">
                        <i class="fa fa-save"></i>
                        Buscar Cuentas
                    </button>
                </div>
            </div>
            <div class="row">
                <div class="col col-md-6">
                    <label class="label" for="">Cliente
                        <star class="star text-danger">*</star>
                    </label>

                    <span class="sap"></span>
                    <input class="form-control" type="text" id="nombre" value="" aria-label="input example"
                           readonly>
                </div>
                <div class="col col-md-6">
                    <label class="label" for="">Cuentas del cliente
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas" id="cuentas" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione...</option>
                    </select>
                </div>
            </div>



            <input type="text" hidden id="persona" name="persona" value="">
            <input type="text" hidden id="codigos" name="codigos" value="">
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
        Guardar
    </button>
</div>


<script>


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })


    $('#buscar').on('click', function () {
        $('#cuentas').empty();
        $('#nombre').empty();
        $('#codigos').empty();
        $('#persona').empty();
        var codigo = $('#codigo').val()
        $.get('{!! route('bloqueos.get_cuentas') !!}/' + codigo, function (res) {
            if (res.ok) {
                console.log(res)
                var cuentas = res.information.cuentas.length
                for (var i = 0; i < cuentas; i++) {
                    $('#cuentas').append($("<option>", {
                        value: res.information.cuentas[i].ccuenta,
                        text: res.information.cuentas[i].cmoneda + ' ' + res.information.cuentas[i].ccuenta
                    }));

                    $('#moneda').val(res.information.cuentas[i].cmoneda ?? '')

                }

                $('#nombre').val(res.information.persona.nombrelegal ?? '')
                $('#codigos').val(res.information.persona.cpersona ?? '')
                $('#persona').val(res.information.persona.nombrelegal ?? '')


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
    });


    $("#formulario").validate({

        // Rules for form validation
        rules: {},
        // messages:{
        // },
        // Ajax form submition
        submitHandler: function (form) {

            formData = $("form").serializeArray();
            $('.modal-footer').attr('hidden', true)
            $.post('{!! route('bloqueos.store') !!}', formData, function (response) {
                if (response.ok) {
                    $.smallBox({
                        title: "Cuenta registrada y bloqueada",
                        content: "<i class='fa fa-clock-o'></i> <i>Registro creada exitosamente</i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-check fa-2x fadeInRight animated",
                        timeout: 4000
                    });

                    mod.table.ajax.reload();
                    $(".cerrar").trigger("click");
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


</script>
