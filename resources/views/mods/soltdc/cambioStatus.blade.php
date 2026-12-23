<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('soltdc.cambio_status') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <input type="hidden" name="tran_cod" value="{!! $item->tran_cod !!}">

        <fieldset>

            <div class="row">
                @include('components.form.span', ['label'=>'Cliente:', 'value'=>$item->nombre_usuario])
                @include('components.form.span', ['label'=>'Tarjeta', 'value'=>$item->cuenta_decrypt])

            </div>


            <div class="row">
                @include('components.form.select', [ 'name'=>'estatus','label'=>'Seleccione un nuevo status', 'selected'=>$item->estatus, 'data'=>$data_status, 'required'=>'true'])

                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Comentario', 'name' => 'comen', 'required' => true])
                </div>

            </div>

            <input type="text" value="{!! $item->id !!}" name="id" hidden>

        </fieldset>

    </form>


</div>

<div class="text-center" id="loading" hidden>Cargando...</div>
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
                $(".botones").hide();
                $("#loading").attr('hidden', false);
                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $("#loading").attr('hidden', true);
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
                        $(".botones").show();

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
