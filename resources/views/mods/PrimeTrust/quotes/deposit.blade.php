<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <form id="formulario"  method="POST" action="{!! route('Prime_trust.quotes.deposit_create') !!}">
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
                    @foreach($array as $asset)
                        <option value="{!! $asset['id'] !!}">{!! $asset['asset_name'] !!}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6" style="margin-top: 5px">
                <label for="label">Dirección del deposito (Deposit Address)<star class="star">*</star></label>
                <input type="text" name="label" id="label" class="form-control" required>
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

    var datica = '';
    var id_contact = '';

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })

    var pagefunction = function () {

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
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Creación de referencia exitosa</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            $('.modal-header').replaceWith('<div class="modal-header"><h3 class="modal-title">Datos de transferencia</h3></div>')
                            $('.modal-body').replaceWith('<div class="modal-body"><p>Para realizar exitosamente la transferencia del asset a su cuenta Prime Trust, debe realizar la transferencia a la siguiente wallet: <strong>'+ resp.wallet +'</strong></p></div>')
                            $('.modal-footer').replaceWith('<div class="modal-footer"><button type="button" class="btn btn-danger cerrar" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button></div>')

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
