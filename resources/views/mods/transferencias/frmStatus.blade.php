<div class="modal-header">
    <h3 class="modal-title">Autorización de transferencias</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('transferencias.status_save') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <input type="hidden" name="tran_cod" value="{!! $item->tran_cod !!}">

        <fieldset>
            <div id="statusLoader" class="alert alert-info text-center" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i>
                Actualizando estatus, por favor espere...
            </div>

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

                @if($item->tran_refer_core != null)
                    @include('components.form.span', ['label'=>'Referencia Core Bancario', 'value'=>$item->tran_refer_core])
                @endif

            </div>

            <div class="row">
                @include('components.form.select', [ 'name'=>'status','label'=>'Seleccione un nuevo status', 'selected'=>$item->tran_status, 'data'=>$data_status, 'required'=>'true'])
            </div>

            <div class="row">
                @include('components.form.textarea', ['name'=>'motivo', 'label'=>'Motivo de cambio'])
            </div>

            <div class="row">
                @include('components.form.textarea', ['name'=>'observaciones_internas', 'label'=>'Observaciones internas'])
            </div>

            <div class="row" hidden id="referencia">
                <div class="col-4">
                    @include('components.form.text', ['name'=>'tran_refer', 'label'=>'Numero de Referencia'])
                </div>
            </div>

            <div class="row" hidden id="referencia_core">
                <div class="col-4">
                    @include('components.form.text', ['name'=>'tran_refer_core',  'maxlength'=>100, 'label'=>'Referencia Core Bancario','value'=>$item->tran_refer_core])
                </div>
            </div>


            <input class="tipo_transf" hidden disabled type="text" value="{!! $item->tran_tipo_transf !!}">


        </fieldset>
    </form>
    <div class="mensaje" id="alerta" hidden>
        <h3 class="text-warning text-center"><b>Esta Transaccion sera enviada a Bancamiga ¿Desea Ejecutar esta Transaccion?</b></h3>
    </div>

</div>
<div class="modal-footer botones">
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
            $(".botones").hide();
            $("#statusLoader").show();
            $("form#formulario").submit();
        });

        var tipo = $('.tipo_transf').val();
        var cuenta = '{{ substr($item->tran_benef_cta, 0, 4) }}';


        $("#status").on('change', function (e) {

            switch (this.value){

                    case 'A':
                        if( tipo == 'I' && cuenta == '0172'){
                            $("#alerta").removeAttr('hidden');
                        }
                        $("#referencia").removeAttr('hidden');
                    break;
                case '6':
                    if(tipo == 'E'){
                        $("#referencia_core").removeAttr('hidden');
                        $("#tran_refer_core").attr('required', true);
                    }else{

                    }
                    break;
                default:
                    $("#tran_refer").val('');
                    $("#referencia").attr('hidden', 'hidden');
                    $("#referencia_core").attr('hidden',  'hidden');
                    $("#tran_refer_core").attr('required', false);
                    break;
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
                        $("#statusLoader").hide();
                        $("#remoteModal").modal("hide");
                        $(".botones").show();
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Cambio de Status exitoso</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {
                        $("#statusLoader").hide();
                        $(".botones").show();
                        var message = data.responseJSON && data.responseJSON.message
                            ? data.responseJSON.message
                            : 'Ocurrió un error al actualizar el estatus.';
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + message + "...</i>",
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
