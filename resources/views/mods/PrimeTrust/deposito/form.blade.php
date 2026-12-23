<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">


    <form id="pagar" action="{!! route('Prime_trustContactos.deposito_wire') !!}" method="POST">
        <div class="mb-3">
            <h5 class="card-title text-info">
                Información Solicitud
            </h5>
            <div class="row">
                <div class="col-md-3">
                    <label for="usuario">Busqueda Contacto <star class="star">*</star> </label>
                    <input type="text" name="usuario" id="usuario" class="form-control">
                </div>
                <div class="col-md-1" style="margin-top: 23px; margin-right: 5px">
                    <button class="btn-primary btn" id="buscar" type="button">Buscar</button>
                </div>
                <div class="col-md-4" style="margin-top: 5px">
                    <lable for="contacto">Seleccione un Contacto<star class="star">*</star></lable>
                    <select id="contacto" name='contacto' class="form-control" disabled>
                        <option disabled selected>Seleccione un Contacto</option>
                    </select>
                </div>
                <div class="col-md-3" style="margin-top: 5px">
                    <lable for="deposit_type" >Seleccione el tipo de Depósito<star class="star">*</star></lable>
                    <select id="deposit_type" class="form-control" name="deposit_type" id="deposit_type">
                        <option value="wire" selected>Wire</option>
                        <option value="ach">ACH</option>
                    </select>
                </div>

            </div>
            <div class="row" style="margin-top: 10px"  id="datos" hidden>

                <div class="col-md-3">
                    <label for="name_deposit">Nombre del Titular<star class="star">*</star> </label>
                    <input type="text" class="form-control"   name="name_deposit" id="name_deposit" />
                </div>
                <div class="col-md-3">
                    <label for="account_number">Número de Cuenta<star class="star">*</star> </label>
                    <input type="text" class="form-control"   name="account_number" id="account_number" />
                </div>
                <div class="col-md-3">
                    <label for="account_type">Tipo de Cuenta<star class="star">*</star> </label>
                    <select class="form-control" name="account_type" id="account_type">
                        <option value="checking">Checking</option>
                        <option value="savings">Saving</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="routing_number">ABA del Banco<star class="star">*</star> </label>
                    <input type="text" class="form-control"   name="routing_number" id="routing_number" />
                </div>

            </div>
            <div class="row" id="datos2" style="margin-top: 15px" hidden>
                <div class="col-md-3">
                    <label for="account_type">Tipo chequeo ACH<star class="star">*</star> </label>
                    <select class="form-control" name="ach_type" id="ach_type">
                        <option value="personal">Personal</option>
                        <option value="business">Negocio</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="monto">Monto<star class="star">*</star> </label>
                    <input type="number" step='0.01' class="form-control text-right money" value="0.00"  name="amount" id="amount"/>
                </div>

            </div>
        </div>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>
</div>

<script>
    $('#deposit_type').on('change',function (){
        console.log('a');
        if($('#deposit_type').val() == 'ach'){
            $('#datos').attr('hidden',false)
            $('#datos2').attr('hidden',false)
            $("#name_deposit").attr('required', true);
            $("#account_number").attr('required', true);
            $("#account_type").attr('required', true);
            $("#ach_type").attr('required', true);
            $("#amount").attr('required', true);
        }else{
            $('#datos').attr('hidden',true)
            $('#datos2').attr('hidden',true)
            $("#name_deposit").attr('required', false);
            $("#account_number").attr('required', false);
            $("#account_type").attr('required', false);
            $("#ach_type").attr('required', false);
            $("#amount").attr('required', false);
        }
    })

    pageSetUp();

    $('#buscar').on('click',function (e){
        e.preventDefault()
        var usuario = $('#usuario').val()
        $.post('{!! route('Prime_trust.buscar_contactos') !!}',{
            token: "{!! csrf_token() !!}",
            usuario: usuario
        }, function (resp){

            var select = $("#contacto")
            select.empty()

            if (resp.ok && resp.contactos.length > 0){
                select.attr('disabled',false)
                select.append('<option selected disabled value="">Seleccione un Contacto</option>')
                for(var i=0; i < resp.contactos.length; i++){
                    select.append('<option value='+ resp.contactos[i].id +' >' + resp.contactos[i].name +'</option>')
                }
            }
            else {
                select.attr('disabled',true)
                select.append('<option selected disabled value="">No se encontró coincidencia</option>')
            }

        })
    })

    $('#cmdSave').on('click',function (e){
        e.preventDefault()
        $("#pagar").submit()
    })

    var pagefunction = function () {

        $("#pagar").validate({

            // Rules for form validation
            rules: {
                monto:{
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

                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $("#remoteModal").modal("hide");
                            if ($('#deposit_type').val() == 'ach')
                            {
                                $.smallBox({
                                    title: "Exito",
                                    content: "<i class='fa fa-clock-o'></i> <i> Creacion de transferencia ACH exitosa</i>",
                                    color: "#37c441",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                                mod.table.ajax.reload()
                            }
                            else{
                                $.smallBox({
                                    title: "Exito",
                                    content: "<i class='fa fa-clock-o'></i> <i> Creación de referencia exitosa</i>",
                                    color: "#37c441",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                                loadURL("{!! route('Prime_trustContactos.show_instructions') !!}", this.modal_content);
                            }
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
                            content: "<i class='fa fa-clock-o'></i> <i>Error en la creacion del deposito.</i>",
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
