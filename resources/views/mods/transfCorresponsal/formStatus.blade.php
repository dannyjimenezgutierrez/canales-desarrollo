<div class="modal-header">
    <h2 class="modal-title text-center">Autorización de transferencias</h2>
</div>
<div class="modal-body">

    <h3 class="text-center text-capitalize" style="color: #00a300; font-weight: bold;"> ¿Está seguro que desea actualizar el estatus de esta transferencia?</h3>

    <form id="formulario" action="{!! route('transfCorresponsal.status') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <input type="hidden" name="id" value="{!! $item->id !!}">

        <fieldset>
            <div class="row">
                <section class="col col-6">
                    <h3>Nro Transferencia <strong>{!! $item->id !!}</strong></h3>
                </section>
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Banco Origen:', 'value'=>$item->transfc_bco_origen])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Monto', 'value'=>number_format($item->transfc_monto, 2)." ".$item->transfc_moneda])
                @include('components.form.span', ['label'=>'Banco Beneficiario', 'value'=>$item->transfc_bco_benef])
            </div>

            <div class="row">
                @include('components.form.select', [ 'name'=>'status','label'=>'Seleccione un nuevo status', 'selected'=>$item->transfc_status, 'data'=>$status, 'required'=>'true'])
                @include('components.form.textarea', ['name'=>'motivo', 'label'=>'Motivo de cambio'])
            </div>

            <div class="row">
                <div class="col col-md-6">
                    <label for="" class="form-label">Referencia del core</label>
                    <input type="text" class="form-control" name="ic_core_refer" id="ic_core_refer">
                </div>
            </div>

        </fieldset>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success btn-lg" id="cmdExe">
        <i class="fa fa-save"></i>
        Actualizar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        $("#status").on('change', function (e) {

            if (this.value == 'A') {
                $("#referencia").removeAttr('hidden');
            } else {
                $("#tran_refer").val('');
                // $("#referencia").attr('hidden', 'hidden');
            }
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Transferencia Actualizada</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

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
