<div class="modal-header">
    <h2 class="modal-title text-center">Autorización de transferencias</h2>
</div>
<div class="modal-body">

    <h3 class="text-center text-capitalize" style="color: #00a300; font-weight: bold;"> ¿ Esta Seguro de que desea Autorizar esta transferencia ?</h3>

    <form id="formulario" action="{!! route('AutorizacionExterna.status_save') !!}" method="post" class="smart-form"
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

{{--            <div class="row">--}}
{{--                @include('components.form.select', [ 'name'=>'status','label'=>'Seleccione un nuevo status', 'selected'=>$item->tran_status, 'data'=>$data_status, 'required'=>'true'])--}}
{{--            </div>--}}

            <div class="row">
                @include('components.form.textarea', ['name'=>'motivo', 'label'=>'Motivo de Autorizacion'])
            </div>

{{--            <div class="row" id="referencia">--}}
{{--                <div class="col-4">--}}
{{--                    @include('components.form.text', ['name'=>'tran_refer_core', 'label'=>'Referencia Core Bancario','value'=>isset($item->tran_refer_core)? $item->tran_refer_core :'', 'required'=>'true'])--}}
{{--                </div>--}}
{{--            </div>--}}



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
