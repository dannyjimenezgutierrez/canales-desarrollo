<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <form id="formulario" >
        @csrf
        <div class="row">
            <div class="col-md-5">
                <label for="usuario">Busqueda Contacto
                </label>
                <input type="text" name="usuario" id="usuario" class="form-control">
            </div>
            <div class="col-md-1" style="margin-top: 23px;  padding-left: 0">
                <button class="btn-primary btn" id="buscar" type="button">Buscar</button>
            </div>
            <div class="col-md-6" style="margin-top: 5px">
                <lable for="contacto2">Seleccione un Contacto
                    <star class="star">*</star>
                </lable>
                <select id="contacto2" name='contacto2' class="form-control" disabled>
                    <option disabled selected>Seleccione un Contacto</option>
                </select>
            </div>
        </div>


        <div class="row">
            <div class="col-md-6" style="margin-top: 5px">
                <lable for="asset">Seleccione un Asset
                    <star class="star">*</star>
                </lable>
                <select id="asset" name='asset' class="form-control">
                    <option selected>Seleccione un Asset</option>
                    @foreach($array as $d)
                        <option selected value="{!! $d['id'] !!}">{!! $d['asset_name'] !!}</option>
                    @endforeach

                </select>
            </div>

            <div class="col-md-6" style="margin-top: 5px">
                <lable for="asset">Monto en dolares
                    <star class="star">*</star>
                </lable>
                <input type="text" name="amount" class="form-control">
            </div>

        </div>


        <div class="row">
            <div class="col-md-4" style="margin-top: 5px">
                <lable for="costo_unidad">Costo por unidad
                    <star class="star">*</star>
                </lable>
                <input type="text" name="costo_unidad"  id='costo_unidad' class="form-control" disabled>
            </div>
            <div class="col-md-4" style="margin-top: 5px">
                <lable for="cantidad_comprada">Cantidad a comprar</lable>
                <input type="text" name="cantidad_comprada"  id='cantidad_comprada' class="form-control" disabled>
            </div>
            <div class="col-md-4" style="margin-top: 5px">
                <lable for="expiracion">Fecha Expiración del Quote</lable>
                <input type="text" name="expiracion" id='expiracion' class="form-control" disabled>
            </div>
        </div>
        <input type="hidden" name="quote_id" id="quote_id" >
    </form>


</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Consunltar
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

    var datica = '';
    var id_contact = '';

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })

    var pagefunction = function () {

        mod.ExecuteQuote = function (e){
            var quote_id =  $('#quote_id').val()
            var contact_id = $('#contacto2').val()
            var asset = $('#asset').val()
            if(quote_id){
               $.post('{!! route('Prime_trustContactos.executeQuote') !!}',{
                   contact_id: contact_id,
                   quote_id:quote_id,
                   asset: asset
               }, function(res){
                   if(res.ok){
                       $("#remoteModal").modal("hide");
                       $.smallBox({
                           title: "Exito",
                           content: "<i class='fa fa-clock-o'></i> <i> Quote ejecutado exitosamente</i>",
                           color: "#37c441",
                           iconSmall: "fa fa-times fa-2x fadeInRight animated",
                           timeout: 4000
                       });
                        mod.table.ajax.reload();
                   }
                   else{
                       $.smallBox({
                           title: "Error",
                           content: "<i class='fa fa-clock-o'></i> <i>" + res.message + "...</i>",
                           color: "#C46A69",
                           iconSmall: "fa fa-times fa-2x fadeInRight animated",
                           timeout: 4000
                       });
                   }
               })
            }
        }

        $("#formulario").validate({

            // Rules for form validation
            rules: {
                amount:{
                    min:0.01
                }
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

                var data = $("form").serializeArray();
                $.post('{!! route('Prime_trustContactos.createQuote') !!}', data, function (response) {
                    if(response.ok){
                        $.smallBox({
                            title: "Exito",
                            content: "<i class='fa fa-clock-o'></i> <i> Quote generado exitosamente</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        $('#quote_id').val(response.data['quote_id'])
                        $('#costo_unidad').val(response.data['costo_unidad'])
                        $('#expiracion').val(response.data['expiracion'])
                        $('#cantidad_comprada').val(response.data['cantidad_comprada'])

                        $('.modal-footer').replaceWith('<div class="modal-footer"><button type="button" class="btn btn-danger cerrar" data-dismiss="modal"><i class="fa fa-times"></i>Cerrar</button> <button type="button" hidden class="btn btn-primary" id="cmdAccept" onclick="mod.ExecuteQuote(this)"><i class="fa fa-check"></i>Ejecutar Quote</button></div>')
                    }
                    else{
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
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



    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();
</script>
