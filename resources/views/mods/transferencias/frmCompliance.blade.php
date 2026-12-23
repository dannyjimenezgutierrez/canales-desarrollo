<div class="modal-header">
    <h3 class="modal-title">Cumplimiento de transferencia</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('transferencias.rechazar_save') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        {{--cmu_sol_transf.tran_cod,--}}
        {{--cmu_sol_transf.tran_benef_nomb,--}}
        {{--cmu_sol_transf.tran_fch_sol,--}}
        {{--cmu_sol_transf.tran_monto,--}}
        {{--cmu_sol_transf.tran_moneda,--}}
        {{--cmu_sol_transf.tran_bco1_nomb,--}}
        {{--cmu_sol_transf.tran_status,--}}
        {{--cmu_sol_transf.tran_cod_cli,--}}
        {{--per_personas.per_sncorto'))--}}

        <fieldset>
            <div class="row">
                <section class="col col-6">
                    <h3 class="txt-color-red">Nro Transferencia <strong>{!! $item->tran_cod !!}</strong></h3>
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
                <div class="col col-4"></div>
                @include('components.form.password', ['name'=>'psw', 'label'=>'Infique su clave para cambiar el estado de la transferencia', 'col'=>'4', 'required'=>'true'])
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
        Cambiar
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
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i> Transferencia cambiada</i>",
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
