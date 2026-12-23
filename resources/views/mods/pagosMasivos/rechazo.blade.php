<style>
    .star {
        color: #FB404B;
    }

    .lds-ring {
        display: inline-block;
        background: rgba(124, 118, 118, 0.51);
        z-index: 1002;

        position: absolute;
        width: 100%;
        height: 100%;
    }

    .lds-ring div {

        box-sizing: border-box;
        display: block;
        position: absolute;
        top: 40%;
        bottom: 50%;
        left: 50%;
        width: 64px;
        height: 64px;
        margin: 8px;
        border: 8px solid #2477d7;
        border-radius: 50%;
        animation: lds-ring 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
        border-color: #2477d7 transparent transparent transparent;
    }

    .lds-ring div:nth-child(1) {
        animation-delay: -0.45s;
    }

    .lds-ring div:nth-child(2) {
        animation-delay: -0.3s;
    }

    .lds-ring div:nth-child(3) {
        animation-delay: -0.15s;
    }

    @keyframes lds-ring {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }
</style>


<div class="lds-ring">
    <div></div>
    <div></div>
    <div></div>
    <div></div>
</div>

<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>

<div class="modal-body">
    <form id="form" action="{!! route("pagosMasivos.rechazar") !!}" method="POST" enctype="multipart/form-data"
          class="smart-form">
        @csrf

        <div class="row">
            <h4 class="modal-title">Numero de lote 000{!! $lote->id !!}</h4>
        </div>

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Cliente a Debitar:', 'value'=>$lote->cliente_debito, 'col'=>4])
                @include('components.form.span', ['label'=>'Numero de Cuenta:', 'value'=>$lote->cuenta_debito, 'col'=>4])
                @include('components.form.span', ['label'=>'Numero de transacciones:', 'value'=>count($trx), 'col'=>4])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Monto Total:', 'value'=>number_format($montoTotal, 2), 'col'=>6])
            </div>
        </fieldset>
        <br>

        <div>
            <h3 class="text-center text-capitalize" style="color: #A90327; font-weight: bold; font-size: 25px;"> ¿ Esta Seguro de que desea Rechazar el lote ?</h3>
        </div>
        <div class="row" hidden>
            <input type="text" name="lote" value="{!! $lote->id !!}">
        </div>
    </form>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-success" id="enviar"><i
            class="fa fa-check"></i>Rechazar el lote
    </button>

    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal"><i class="fa fa-times"></i>
        Cerrar
    </button>
</div>


<script>
    var functionpage = function () {

        $(".lds-ring").hide();

        $('#enviar').on('click', function (e) {
            e.preventDefault();
            $(".modal-footer").attr('hidden', true);
            $('#form').submit();
        })

        $("#form").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {
                $(".lds-ring").show();
                $(form).ajaxSubmit({
                    success: function (res) {
                        if (res.ok == true) {

                            $(".lds-ring").hide();
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> El lote se ha procesado correctamente </i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            if(res.error > 0){
                                $.smallBox({
                                    title: "Adverntencia",
                                    content: "<i class='fa fa-clock-o'></i> <i>Procesado con errores en  " + res.error + " transacciones...</i>",
                                    color: "#ded062",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                });
                            }

                            $(".modal-footer").attr('hidden', false);
                            $("#remoteModal").modal("hide");
                            mod.table.ajax.reload();
                        } else {
                            $(".lds-ring").hide();
                            $(".modal-footer").attr('hidden', false);
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + res.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {

                        $(".modal-footer").attr('hidden', false);
                        $(".lds-ring").hide();
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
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
    loadScript("js/plugin/jquery-form/jquery-form.min.js", functionpage);
</script>

