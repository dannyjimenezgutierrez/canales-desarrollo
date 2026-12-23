<style>
    .star {
        color: #FB404B;
    }
</style>
<div id="containerForm">
    <div class="modal-header">
        <h3 class="modal-title">
            {{ $title }}
            @if($type != 'create')
                @if($contact->subContact != 0)
                    (Contacto relacionado)
                @endif
            @endif
        </h3>
    </div>
    <div class="modal-body">
        <form id="contacto" action="">
            @csrf
            @if($type == 'create')
                @include('components.form.prime_trust.searchUserEbanking', [ 'label' => 'Nombre y Apellido', 'name' => 'name', 'required' => true,'value' => isset($contact) ? $contact->name : '','selectData'=>isset($contact->cpbn_cod_cli) ?[ $contact->name => $contact->cpbn_cod_cli]:null,'selectSelected'=>isset($contact->cpbn_cod_cli) ? $contact->cpbn_cod_cli:''])
            @endif


            <div class="mb-3">
                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', [ 'label' => 'Primer Nombre', 'name' => 'first_name', 'required' => true, 'value' => isset($contact) ? $contact->first_name : '' ])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', [ 'label' => 'Segundo Nombre', 'name' => 'middle_name', 'required' => false, 'value' => isset($contact) ? $contact->middle_name : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', [ 'label' => 'Apellido', 'name' => 'last_name', 'required' => true, 'value' => isset($contact) ? $contact->lasta_name : ''])
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <div class="row">
{{--                    <div class="col-md-4">--}}
{{--                        @include('components.form.prime_trust.input', [ 'label' => 'Nombre y Apellido', 'name' => 'name', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])--}}
{{--                    </div>--}}
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', [ 'label' => 'Alias', 'name' => 'alias', 'required' => true, 'value' => isset($contact) ? $contact->alias : '','disabled'=> $type == 'edit'])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', [ 'label' => 'E-mail', 'name' => 'email', 'required' => true, 'value' => isset($contact) ? $contact->email : ''])
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Fecha de Nacimiento', 'name' => 'date_birth', 'required' => true, 'value' => isset($contact) ? $contact->date_birth->format('d-m-Y') : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'Género', 'name' => 'sex', 'required' => true, 'data' =>['Masculino'=>'male','Femenino'=>'female'],'placeholder'=>'Escoja un género', 'selected' => isset($contact) ? $contact->sex : ''])
                    </div>
                    @if($type =='edit' && isset($contact) && $contact->subContact)
                        <div class="col-md-4">
                            @include('components.form.prime_trust.input', [ 'label' => 'Cargo', 'name' => 'label', 'required' => true, 'value' => isset($contact) ? $contact->label : '' ])
                        </div>
                    @endif
                </div>
                @if($type =='edit' && isset($contact) && $contact->subContact)
                    <div class="row">
                        <div class="col-md-4">
                            @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentage','value'=> (isset($contact) && isset($contact->percentage)) ? $contact->percentage : '', 'required' => false,'icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar'])
                        </div>
                    </div>
                @endif
                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id', 'required' => true, 'value' => isset($contact) ? $contact->tax_number : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->tax_country : ''])
                    </div>

                    <div class="col-md-4 state" id="state" hidden>
                        @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])

                    </div>

{{--                    <div class="col-md-4 state" hidden>--}}
{{--                        @include('components.form.prime_trust.input', ['label' => 'Estado de Tax', 'name' => 'tax_state','placeholder'=>'EJ:TX (TEXAS)','value'=>isset($contact) ? $contact->tax_state : ''])--}}
{{--                    </div>--}}

                </div>
                <div class="row">
                    <div class="col-md-11">
                        <h5 class="card-title text-info ml-2">
                            Información Telefónica
                        </h5>
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'País del Teléfono', 'name' => 'phone_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->country_phone_number : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Número Telefónico', 'name' => 'phone_number', 'required' => true, 'value' => isset($contact) ? $contact->phone_number : ''])
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="sms_text">¿Se pueden enviar SMS?</label>
                        <div>
                            <input class="ml-4" type="checkbox" name="sms_text" id="sms_text"
                                   style="width: 21px; height: 21px; margin-left: 52px" {!! isset($contact) ? ($contact->sms_phone_number == 1 ? 'checked': '') : '' !!}>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-11">
                        <h5 class="card-title text-info ml-2">
                            Dirección
                        </h5>
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Dirección 1', 'name' => 'street1', 'required' => true, 'value' => isset($contact) ? $contact->address_street_1 : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Dirección 2', 'name' => 'street2', 'required' => false, 'value' => isset($contact) ? $contact->address_street_2 : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Codigo Postal', 'name' => 'postal_code', 'required' => true, 'value' => isset($contact) ? $contact->address_postal_code : ''])
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país' , 'selected' => isset($contact) ? $contact->country_phone_number : '', 'selected' => isset($contact) ? $contact->address_country : ''])
                    </div>
                    <div class="col-md-4" id="stateSelectContainer1">
                        @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contact) ? $contact->address_region : ''])
                    </div>
                    <div class="col-md-4" id="stateSelectContainer"  hidden>
                        @include('components.form.prime_trust.select', ['label' => 'Estado', 'name' => 'region_select', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->address_region : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'city', 'required' => true, 'value' => isset($contact) ? $contact->address_city : ''])
                    </div>

                </div>
            </div>
            <input hidden name="type" value="natural">
        </form>
    </div>
        <div class="alert alert-warning">
            <p>IMPORTANT INFORMATION ABOUT PROCEDURES FOR OPENING A NEW ACCOUNT — To help the government fight the funding of terrorism and money laundering activities, federal law requires all financial institutions to obtain, verify, and record information that identifies each person who opens an account. What this means for you: When you open an account, we will ask for your name, address, date of birth, and other information that will allow us to identify you. We will require your driver’s license or other identifying documentation</p>
        </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            {!! $type == 'create' ? 'Crear': 'Editar'!!}
        </button>

    </div>
</div>

<div id="containerContrato" hidden>
    <div class="modal-header">
        <h3 class="modal-title">Vista previa contrato</h3>
    </div>
    <div class="modal-body" id="modal-body2">

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" onclick="mod.volver()"><i class="fa fa-arrow-left"></i> Atrás</button>
        <button type="button" hidden class="btn btn-primary" id="cmdAccept" onclick="mod.contacto(this)"><i class="fa fa-check"></i>Aceptar Contrato</button>
    </div>
    <script>
        pageSetUp();

        $('#country').change(function (){
           if($('#country').val() == 'US'){
               $('#stateSelectContainer1').attr('hidden', true)
               $('#region').attr('required', false)
               $('#stateSelectContainer').attr('hidden', false)
               $('#region_select').attr('required', true)
           }else{
               $('#stateSelectContainer1').attr('hidden', false)
               $('#region').attr('required', true)
               $('#stateSelectContainer').attr('hidden', true)
               $('#region_select').attr('required', false)
           }

        })



        $('#cmdSave').on('click', function (e) {
            e.preventDefault()
            $("#contacto").submit()
        })
        var formData = '';

        @if($type =='edit' && isset($contact) && $contact->subContact)
        $("#percentage").on('keyup',function (){
            var valor = $(this).val()
            if (valor > 100){
                $("#percentage").val(valor.substr(0,valor.length - 1))
                return;
            }
            var re = new RegExp("^([0-9]{0,3})$");
            if(re.test(valor)) {
                $("#percentage").val(valor)
            }
            else{
                if (valor.length == 1){
                    $("#percentage").val('')
                }else{
                    $("#percentage").val(valor.substr(0,valor.length - 1))
                }
            }

        })
        @endif

        var pagefunction = function () {

            $("#date_birth").datepicker({
                dateFormat : "dd-mm-yy",
                prevText : '<i class="fa fa-chevron-left"></i>',
                nextText : '<i class="fa fa-chevron-right"></i>',
                changeYear: true,
                changeMonth: true
            });


            $('#tax_country').change(function(){
                if($('#tax_country').val() == 'US'){
                    $('.state').attr('hidden', false)
                    $('#tax_state').attr('required', true)
                }else{
                    $('.state').attr('hidden', true)
                    $('#tax_state').attr('required', false)
                    $('#tax_state').val('')
                }
            })
            @if($type == 'edit')
            @if($contact->tax_country == 'US')
            $('.state').attr('hidden', false)
            $('#tax_state').attr('required', true)
            @endif
                @if($contact->address_country == 'US')
            if ($("#stateSelectContainer").prop("hidden"))
                var inp = $("#region")
            inp.attr('id', "region_input");
            inp.attr('name',"region_input")

            var select = $("#region_select")
            select.attr("id","region")
            select.attr("name","region")
            $("#stateSelectContainer").prop("hidden",false)
            $("#stateInputContainer").prop("hidden",true)
            @endif
            @endif

            {{--        @if($type == 'edit')--}}
            {{--            @if($contact->tax_country == 'US')--}}
            {{--                $('.state').attr('hidden', false)--}}
            {{--                $('#tax_state').attr('required', true)--}}
            {{--            @endif--}}
            {{--        @endif--}}

            $("#ebankUsers").change(function (){
                var valor = $(this).val()
                $.get('{!! route('Prime_trust.searchInfoEbanking') !!}/' + valor,function (res){
                    if(res.ok){
                        $('#alias').val(res.information.persona.nombrelegal ?? '')
                        $('#email').val(res.information.correo.direccion ?? '')
                        $('#street1').val(res.information.direccion.direccion ?? '')
                        $('#postal_code').val(res.information.direccion.codigozip5 ?? res.information.direccion.codigozip4 ?? '')
                        $('#city').val(res.information.ciudad.nombre ?? '')
                        $('#country').val(res.information.pais.cpais ?? '')
                        $('#tax_id').val(res.information.persona.identificacion ?? '')
                        $('#tax_country').val(res.information.persona.cpais ?? '')
                        if(res.information.pais.cpais == 'US'){
                            $('.state').attr('hidden', false)
                            $('#tax_state').attr('required', true)
                        }else{
                            $('.state').attr('hidden', true)
                            $('#tax_state').attr('required', false)
                        }

                        $('#phone_number').val((res.information.telefono.codigotelefono ?? '') + (res.information.telefono.numerotelefono ?? '' ))
                    }else{
                        $.smallBox({
                            title: "Error",
                            content: res.message,
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    }
                })
            })

            mod.volver = function(){
                $('#containerContrato').attr('hidden', true)
                $('#containerForm').attr('hidden', false)
            }

            mod.contacto = function () {

                $('.modal-footer').attr('hidden', true)
                $.post('{!! route('Prime_trust.contactos.crear.cuenta.natural') !!}', formData, function (response) {
                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto Creado con Exito",
                            // content: "<i class='fa fa-clock-o'></i> <i>el usuario se ha registrado con exito.</i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        mod.table.ajax.reload();
                        $("#remoteModal").modal("hide");

                    } else {
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $('.modal-footer').attr('hidden', false)
                    }

                });
            }

            $("#contacto").validate({

                // Rules for form validation
                rules: {},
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
                    formData ='';
                    $('.modal-footer').attr('hidden', true)
                    formData = $("form").serializeArray();
                    $.post('{!! $route !!}', formData, function (response) {

                        if (response.ok) {
                            @if($type == 'create')
                            $('#modal-body2').replaceWith('<div class="modal-body" id="modal-body2"><div class="card" style="padding: 5px; overflow-y: auto; height: 600px">' + response.contenido.data.attributes.content + '</div></div>')
                            $('#containerContrato').attr('hidden', false)
                            $('#containerForm').attr('hidden', true)

                            @else
                            $.smallBox({
                                title: "Contacto Editado Exitosamente",
                                color: "#157e0e",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                            $("#remoteModal").modal("hide");
                            @endif
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                        $('.modal-footer').attr('hidden', false)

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
</div>
