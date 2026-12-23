<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <form id="formulario"  method="POST" action="{!! route('Prime_trust.quotes.references_withdraw_create') . '/'. $tranfer->id!!}">
        @csrf
        <div class="row">
            <div class="col-md-3">
                <label for="usuario">Contacto
                </label>
                <input type="text" name="contacto" id="contacto" class="form-control" disabled value="{!! $contacto->name !!}">
            </div>
            <div class="col-md-3">
                <label for="usuario">Wallet destino
                </label>
                <input type="text" name="wallet_add" id="wallet_add" class="form-control" disabled value="{!! $tranfer->wallet_address !!}">
            </div>
            <div class="col-md-3">
                <label for="usuario">Dirección de Recepción
                </label>
                <input type="text" name="label" id="label" class="form-control" disabled value="{!! $tranfer->label !!}">
            </div>
            <div class="col-md-3">
                <label for="usuario">Moneda
                </label>
                <input type="text" name="moneda" id="moneda" class="form-control" disabled value="{!! $tranfer->asset_transfer_type !!}">
            </div>
        </div>


        <div class="row" style="margin-top: 15px">
            <div class="col-md-3" style="margin-top: 5px">
                <label for="amount">Monto<star class="star">*</star></label>
                <input type="number" name="amount" id="amount" class="form-control" required>
            </div>
        </div>
    </form>


</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>

</div>
<script>
    pageSetUp();

    $('#buscar').on('click', function (e) {
        e.preventDefault()
        var usuario = $('#usuario').val()
        $.post('{!! route('Prime_trust.buscar_contactos') !!}', {
            token: "{!! csrf_token() !!}",
            usuario: usuario
        }, function (resp) {

            var select = $("#contacto2")
            select.empty()

            if (resp.ok && resp.contactos.length > 0) {
                select.attr('disabled', false)
                select.append('<option selected disabled value="">Seleccione un Contacto</option>')
                for (var i = 0; i < resp.contactos.length; i++) {
                    select.append('<option value=' + resp.contactos[i].id + ' >' + resp.contactos[i].name + '</option>')
                }
            } else {
                select.attr('disabled', true)
                select.append('<option selected disabled value="">No se encontró coincidencia</option>')
            }

        })
    })

    $('#contacto2').on('change',function (){
        if ($('#contacto2').val()){
            mod.searchAsset($('#contacto2').val())
        }
    })

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })

    var pagefunction = function () {

        mod.searchAsset = function (id){
            $.get('{!! route('Prime_trust.buscar_assets') !!}/'+ id,function (res){
                var asset = $('#asset')
                if(res.ok){
                    asset.empty()
                    if (res.data.length > 0){
                        asset.append('<option value="">Seleccione un Asset del Cliente</option>')
                        for (var i = 0 ; i < res.data.length ; i++){
                            asset.append('<option value="' + res.data[i].id +'">'+ res.data[i].asset_type +' ---- '+ res.data[i].amount +'  </option>')
                        }
                        asset.attr('disabled',false)
                    }else{
                        asset.append('<option value="">No posee Assets</option>')
                        asset.attr('disabled',true)
                    }
                }
                else{
                    asset.attr('disabled',true)
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            })

        }

        $("#formulario").validate({

            // Rules for form validation
            rules: {
            },
            // messages:{
            //     usuario:'Ingrese un usuario',
            //     cartera:'Ingrese un número de cartera',
            //     monto:{
            //         required:'Ingrese un monto valido',
            //         min:'Ingrese un monto mayor a 0'
            //     },
            //     descripcion:'Ingrese una descripción',
            //     nombreBenef:'Ingrese el nombre del Beneficiario',
            //     numeroCuentaBenef:'Ingrese el número de cuenta del beneficiario',
            //     tran_benef_country:'Ingrese el país del beneficiario',
            //     direccionBenef:'Ingrese la dirección del beneficiario'
            // },
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Creación de transferencia exitosa</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload()
                        }
                        else{
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });
    }



    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();
</script>
