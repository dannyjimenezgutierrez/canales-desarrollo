<div class="modal-header">
    <h3 class="modal-title">Autorización de transferencias</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('transferencias.corresponsal_save') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <input type="hidden" name="tran_cod" value="{!! $item->tran_cod !!}">

        <fieldset>
            <div class="row">
                <section class="col col-6">
                    <h3>Nro Transferencia <strong>{!! $item->tran_cod !!}</strong></h3>
                </section>
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Cliente:', 'value'=>$item->per_sncorto])
                @include('components.form.span', ['label'=>'Beneficiario:', 'value'=>$item->tran_benef_nomb])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Monto', 'value'=>number_format($item->tran_monto, 2)." ".$item->tran_moneda])
                @include('components.form.span', ['label'=>'Banco Beneficiario', 'value'=>$item->tran_bco1_nomb])
            </div>

            <div class="row">
                <section class="col col-6">
                    <label class="label">Banco Corresponsal: </label>
                    <label class="select">
                        <select name="corresponsal" id="corresponsal">
                            <option value="">Seleccione un corresponsal</option>
                            @foreach($corresponsales as $corresponsal)
                                <option
                                    value="{!! $corresponsal->cus_icustodio !!}"
                                    @if($item->tran_icustodio == $corresponsal->cus_icustodio)
                                    selected
                                    @endif
                                >{!! $corresponsal->cliente->per_sncorto !!}</option>
                            @endforeach

                        </select>
                        <i></i>
                    </label>
                </section>
            </div>

        </fieldset>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-save"></i>
        Autorizar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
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
                            content: "<i class='fa fa-clock-o'></i> <i> Transferencia autorizada</i>",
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
