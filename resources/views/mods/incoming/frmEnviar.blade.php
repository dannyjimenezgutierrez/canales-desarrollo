@php
    // verificar si al menos hay algún registro
    $atLeastOneEnabled = false;
    foreach ($incomings as $idx => $incoming){
        $habilitado = false;
        foreach($bancoCoreHabilitado as $f){
            if($f['incomingId'] == $incoming['id'] && $f['habilitado'] == true){
                $atLeastOneEnabled = true;
            }
        }
    }
@endphp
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

    .texto-swal {
        font-size: 1.5rem;
        line-height: 1.5;
    }
    .title-body-swal {
        font-size: 1.5rem;
        line-height: 1.5;
        margin-bottom: 10px;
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
    <h3 class="text-center" style="color: #00a300; font-weight: bold;">
        @if($atLeastOneEnabled)
            @if(count($incomings) == 1)
                ¿Está seguro de que desea ejecutar esta transferencia?
            @else
                ¿Está seguro de que desea ejecutar estas transferencias?
            @endif
        @endif
    </h3>
    <form id="formulario" action="" method="POST" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        @php
            $countToCore = 1;
        @endphp
        @foreach ($incomings as $idx => $incoming)
            @php
                $habilitado = false;
                foreach($bancoCoreHabilitado as $f){
                    if($f['incomingId'] == $incoming['id'] && $f['habilitado'] == true){
                        $habilitado = true;
                    }
                }
            @endphp

            @if($habilitado)
                <input type="hidden" name="ids[]" value="{!! $incoming->id !!}" />
            @endif
            <fieldset>
                @if($idx > 0)
                    <hr style="margin-bottom: 20px; border: none; border-top: 5px solid #EEEEEE;"/>
                @endif
                <div class="row">
                    <section class="col col-12">
                        <h5 class="{!! !$habilitado ? 'alert alert-warning' : 'alert alert-info' !!}" style="padding: 8px;" role="alert">
                            @if($habilitado)
                                @if(count($incomings) > 1)
                                    <strong>#{!! $countToCore !!}</strong>
                                @endif
                                Referencia de Transferencia: <strong>CBPIC{!! $incoming->id !!}</strong>
                            @else
                                El corresponsal para la referencia CBPIC{!! $incoming->id !!} no existe en el Core Bancario.
                            @endif
                        </h5>
                    </section>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info text-center ml-2">Datos Del Beneficiario</h5>
                    </div>
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Cliente:', 'value'=>$incoming->ic_nombre_cli])
                    @include('components.form.span', ['label'=>'Cuenta:', 'value'=>$incoming->ic_cuenta_cli])
                </div>
                <div class="row">
                    @php
                        $corresponsal = $incoming->ic_bco_benef_id != null ? $incoming->ic_bco_benef : $incoming->ic_bco_benef_otro;
                    @endphp
                    @include('components.form.span', ['label'=>'Banco Corresponsal:', 'value'=>$corresponsal])
                    @include('components.form.span', ['label'=>'Comision:', 'value'=>$incoming->ic_comision??'0.00'])
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Monto:', 'value'=>number_format($incoming->ic_monto, 2)])
                    @include('components.form.span', ['label'=>'Moneda:', 'value'=>$incoming->ic_moneda])
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info text-center ml-2">Datos Del Ordenante</h5>
                    </div>
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Ordenante:', 'value'=>$incoming->ic_ordenante ])
                    @include('components.form.span', ['label'=>'Pais Ordenante:', 'value'=>$countries[$idx]->zpa_snombre])
                </div>
                <div class="row">
                    @include('components.form.span', ['label'=>'Banco Originador:', 'value'=>$incoming->ic_bco_origen])
                    @include('components.form.span', ['label'=>'Referencia:', 'value'=>$incoming->ic_concepto])
                </div>
            </fieldset>
            @php
                if($habilitado){
                    $countToCore++;
                }
            @endphp
        @endforeach
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="nc-icon nc-simple-remove icon-bold"></i>
        Cerrar
    </button>
    @if($atLeastOneEnabled)
        <button type="submit" class="btn btn-success" id="cmdSave">
            <i class="nc-icon nc-check-2 icon-bold"></i>
            Enviar
        </button>
    @endif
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
                $.post('{!! route('incoming.enviar') !!}', data, function (response) {

                    if (response.ok == true) {
                        
                        if(response.ok == false){

                            $(".lds-ring").hide();
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>Ha ocurrido un error: " + response.message + "</i>",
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

                            var incomingsMsg = '<ul class="list-group">'

                            for(var i = 0; i < response.messages.length; i++){

                                var statusClass = ''
                                var stage = ''

                                if(response.messages[i].envioExitoso){
                                    statusClass = 'list-group-item-success'
                                    stage = " Autorizada:<br>"
                                }else{
                                    switch (response.messages[i].status) {
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_NOTIFICADO !!}':
                                            statusClass = 'list-group-item-warning'
                                            break;
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_EN_REVISION !!}':
                                            statusClass = 'list-group-item-warning'
                                            break;
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_RECHAZADO !!}':
                                            statusClass = 'list-group-item-danger'
                                            break;
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_EJECUTADO !!}':
                                            statusClass = 'list-group-item-primary'
                                            stage = " Autorizada:<br>"
                                            break;
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_LIBERADO_POR_BANCO !!}':
                                            statusClass = 'list-group-item-warning'
                                            break;
                                        case '{!! \App\Extentions\Constants::ESTATUS_INCOMING_ENVIADO_AL_CORE !!}':
                                            statusClass = 'list-group-item-info'
                                            stage = " Se encuentra en buzón en buzón de solicitud:<br>"
                                            break;
                                        default:
                                            break;
                                    }
                                }
                                incomingsMsg += `<li class="list-group-item ${statusClass}" style="margin-bottom: 10px;">
                                    ${stage}<span style="font-weight: bold;">${response.messages[i].incomingId}: </span>
                                    ${response.messages[i].msg}
                                </li>`
                            }

                            incomingsMsg += '</ul>'

                            var bodyHtml = `<div class="title-body-swal">
                                        <i class='fa fa-clock-o'></i> Resultados de envío al Core:
                                    </div>
                                    ${incomingsMsg}`
                            
                            Swal.fire({
                                width: '800px',
                                customClass: {
                                    htmlContainer: 'texto-swal'
                                },
                                html: bodyHtml,
                                icon: 'success',
                                showCancelButton: false,
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                confirmButtonText: 'Ok',
                            }).then(function (result) {
                                if (result.isConfirmed) {}
                            });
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
