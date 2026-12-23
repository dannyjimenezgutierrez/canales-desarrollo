<div class="modal-header">
    <h4 class="m-0">{!! $title !!}</h4>
</div>

<div class="modal-body">
    <h3 class="text-center" style="color: rgba(229,1,1,0.78); font-weight: bold;">
        ¿Está seguro de que desea eliminar el Parámetro Transaccional?
    </h3>

    <form id="form" action="" method="POST" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Tipo de Cliente:', 'value'=>$parametro->tipo_cliente_label])
                @include('components.form.span', ['label'=>'Tipo de Transacción:', 'value'=>$parametro->tipo_transaccion_label])
                @include('components.form.span', ['label'=>'Moneda:', 'value'=>$parametro->moneda])
                @include('components.form.span', ['label'=>'Monto Máximo:', 'value'=>number_format($parametro->monto_maximo, 2, '.', ',')])
            </div>
        </fieldset>
        <input type="text" hidden name="id" value="{!! $id !!}" />
    </form>
</div>

<div class="text-center" id="loading" hidden>Cargando...</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-save"></i> Elminar Parámetro Transaccional
    </button>
</div>

<script>
    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $('.modal-footer').attr('hidden', true)
        $("#form").submit()
    })

    $("#form").validate({

        // Rules for form validation
        rules: {},

        // Ajax form submition
        submitHandler: function (form) {
            formData = $(form).serialize();
            $('#loading').attr('hidden', false);
            $.ajax({
                type: "POST",
                url: '{!! route('paramTransaccionales.eliminar') !!}',
                data: formData,
                dataType: "json",
                success: function (response) {
                    if (response.ok == true) {
                        $('#loading').attr('hidden', true);
                        $('.modal-footer').removeAttr('hidden');
                        $('#form')[0].reset();
                        $('#form').validate().resetForm();
                        mod.table.ajax.reload(null, false);
                        $('.modal').modal('hide');
                        $.smallBox({
                            title: "Parámetro transacional eliminado con éxito",
                            content: "<i class='fa fa-clock-o'></i>Parámetro transacional eliminado con éxito <i></i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    } else {
                        $('#loading').attr('hidden', true);
                        $('.modal-footer').removeAttr('hidden');
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    }
                },
                error: function (xhr, status, error) {
                    $('#loading').attr('hidden', true);
                    $('.modal-footer').removeAttr('hidden');
                    $.smallBox({
                        title: "Error",
                        content: "Ha ocurrido un error inesperado. Por favor intente nuevamente.",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            });
        },
    })
</script>
