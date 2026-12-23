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
    <h4 class="m-0">{!! $title !!}</h4>
</div>



<div class="modal-body">


    <div class="modal-body">

        <h3 class="text-center text-capitalize" style="color: #00a300; font-weight: bold;"> ¿ Esta Seguro de que desea Ejecutar esta transferencia ?</h3>

        <form id="formulario" action="" method="POST" class="smart-form"
              novalidate="novalidate">
            {{ csrf_field() }}
            <input type="hidden" name="id" value="{!! $incoming->id !!}">

            <fieldset>
                <div class="row">
                    <section class="col col-12">
                        <h5>Referencia de Transferencia: <strong>{!! $incoming->id !!}</strong></h5>
                    </section>
                </div>

                <br>
                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info text-center ml-2">
                            Datos Del Banco Beneficiario
                        </h5>
                    </div>
                </div>
                <hr>
                <br>


                <div class="row">
                    @include('components.form.span', ['label'=>'Banco Destino:', 'value'=>$incoming->transfc_bco_benef])
                    @include('components.form.span', ['label'=>'Cuenta:', 'value'=>$incoming->transfc_cuenta_bco_benef])
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Comision:', 'value'=>$incoming->transfc_comision??'0.00'])
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Monto:', 'value'=>number_format($incoming->transfc_monto, 2)])
                    @include('components.form.span', ['label'=>'Moneda:', 'value'=>$incoming->transfc_moneda])
                </div>
                <br>
                <hr>
                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info text-center ml-2">
                            Datos Del Banco Origen
                        </h5>
                    </div>
                </div>
                <hr>
                <br>

                <div class="row">
                    @include('components.form.span', ['label'=>'Banco Origen:', 'value'=>$incoming->transfc_bco_origen ])
                    @include('components.form.span', ['label'=>'Cuenta:', 'value'=>$incoming->transfc_cuenta_bco_origen ])
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Concepto:', 'value'=>$incoming->transfc_concepto])
                </div>



            </fieldset>
        </form>

    </div>

</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="nc-icon nc-simple-remove icon-bold"></i>
        Cerrar
    </button>
    <button type="submit" class="btn btn-success" id="cmdSave">
        <i class="nc-icon nc-check-2 icon-bold"></i>
        Enviar
    </button>
</div>

<script type="text/javascript">


    var pagefunction = function () {
        $(".lds-ring").hide();

        $('#cmdSave').on('click', function (e) {
            e.preventDefault()
            $("#formulario").submit()
        })


        //Envio de formulario
        $("#formulario").validate({

            submitHandler: function (form) {
                $(".lds-ring").show();

                var data = $("form").serializeArray();
                $.post('{!! route('transfCorresponsal.enviar') !!}', data, function (response) {

                    if (response.ok == true) {

                        var response = response.response;

                        if(response.original.ok == false){

                            $(".lds-ring").hide();
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>Ha ocurrido un error: " + response.original.message + "</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                        }else{
                            $(".lds-ring").hide();

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Transaccion enviada con exito !!</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                            $("#remoteModal").modal("hide");
                        }



                    } else {

                        $(".lds-ring").hide();

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>Ha ocurrido un error: " + response.message + "</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                })
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });


    }



    pagefunction();

</script>
