<div class="modal-header">
    <h2 class="modal-title text-center">Ejecutar Transferencias Prime Trust</h2>
</div>
<div class="modal-body">

    <h3 class="text-center text-capitalize" style="color: #00a300; font-weight: bold;"> ¿ Esta Seguro de que desea
        Ejecutar esta transferencia ?</h3>

    <form id="formulario" action="{!! route('Prime_trust.ejecutar_transfer') !!}" method="POST" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <input type="hidden" name="tran_id" value="{!! $referencia->id !!}">

        <fieldset>
            <div class="row">
                <section class="col col-6">
                    <h3>Nro Transferencia: <strong> PT{!! $referencia->trx_id !!}</strong></h3>
                </section>
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Cliente:', 'value'=>$user->name])
                @include('components.form.span', ['label'=>'Tipo de TRansferecnia:', 'value'=>'EXTERNA'])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Cuenta Prime Trust', 'value'=>$referencia->trx_account_number])
                @include('components.form.span', ['label'=>'Monto', 'value'=>number_format($referencia->trx_amount, 2)." ".$referencia->trx_currency])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'ABA / SWIFT', 'value'=>$transfer->routing_number])

                @switch($transfer->type)
                    @case('wire_international')
                    @include('components.form.span', ['label'=>'Typo de Externa', 'value'=>'Wire Internacional'])
                    @break

                    @case('wire')
                    @include('components.form.span', ['label'=>'Typo de Externa', 'value'=>'WIRE'])
                    @break

                    @default
                    @include('components.form.span', ['label'=>'Typo de Externa', 'value'=>'ACH'])
                    @break
                @endswitch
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
        Ejecutar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdExe").on('click', function () {
            $("#cmdExe").hide();
            $("form#formulario").submit();
        });


        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (data) {
                        $("#remoteModal").modal("hide");

                        if(data.ok === false){
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                        }else{
                            $.smallBox({
                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i> Transferencia Ejecutada  </i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }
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
