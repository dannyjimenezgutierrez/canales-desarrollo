<style>
    .star {
        color: #FB404B;
    }

    .d-none {
        display: none !important;
    }
</style>
<div id="containerForm">
    <div class="modal-header">
        <h3 class="modal-title">
            @if($type != 'create')
                @if($contact->subContact != 0)
                    (Contacto relacionado)
                @endif

            @endif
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
                @include('components.form.prime_trust.searchUserEbanking', [ 'label' => 'Nombre y Apellido', 'name' => 'name', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])
            @endif

            <h5 class="card-title text-info ml-2">
                Información de la Empresa
            </h5>
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Razon Social', 'name' => 'name', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Alias', 'readonly'=>true ,'name' => 'alias', 'required' => true, 'value' => isset($contact) ? $contact->alias : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Firma Autorizada', 'name' => 'authorized_signature', 'required' => true,'icon'=>true,'iconClass'=>'fa-question-circle', 'iconTitle'=>'Este nombre debe coincidir con el del representante que aparece en los documentos', 'value' => isset($contact) ? $contact->authorized_signature : ''])
                </div>
            </div>

            <div class="row" style="margin-top: 5px">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Email', 'name' => 'email', 'required' => true, 'value' => isset($contact) ? $contact->email : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Dirección 1', 'name' => 'street1', 'required' => true, 'value' => isset($contact) ? $contact->address_street_1 : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Dirección 2', 'name' => 'street2', 'required' => false, 'value' => isset($contact) ? $contact->address_street_2 : ''])
                </div>
            </div>

            <div class="row" style="margin-top: 5px">
                <div class="col-md-3">
                    @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->address_country : ''])
                </div>
                <div class="col-md-3" id="stateInputContainer">
                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)','value' => isset($contact) ? $contact->address_region : ''])
                </div>
                <div class="col-md-3" id="stateSelectContainer" hidden>
                    @include('components.form.prime_trust.select', ['label' => 'Estado', 'name' => 'region_select', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->address_region : ''])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.input', [ 'label' => 'Codigo Postal', 'name' => 'postal_code', 'required' => true, 'value' => isset($contact) ? $contact->address_postal_code : ''])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.input', [ 'label' => 'Ciudad', 'name' => 'city', 'required' => true, 'value' => isset($contact) ? $contact->address_city : ''])
                </div>

            </div>

            <div class="row">

                <div class="col-md-3">
                    @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id', 'required' => true, 'value' => isset($contact) ? $contact->tax_number : ''])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->tax_country : ''])
                </div>

                <div class="col-md-3 state" hidden>
                    @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])
                </div>


            </div>

            <div class="row">
                    <div class="col-md-4">

                        <div class="form-group">
                            @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Fecha de Nacimiento', 'name' => 'date_birth', 'required' => true, 'value' => (isset($contact->date_birth) ? $contact->date_birth->format('d-m-Y') : '')])

{{--                            <labe> Fecha de Incorporacón--}}
{{--                                <star class="star">*</star>--}}
{{--                            </labe>--}}
{{--                            <input class="form-control" type="date" date-format="dd-mm-yyyy" name="date_birth"--}}
{{--                                   id="date_birth" required--}}
{{--                                   value="{!! (isset($related) ? $related->date_birth->format('d-m-Y') : '') !!}">--}}


                        </div>
                    </div>

                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region_formation', 'required' => true, 'value' => isset($contact) ? $contact->region_formation : '','icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)'])
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'País del número de contacto', 'name' => 'phone_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->country_phone_number : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Teléfono', 'name' => 'phone_number', 'required' => true, 'value' => isset($contact) ? $contact->phone_number : ''])
                </div>
                <div class="col-md-4 form-group">
                    <label for="sms_text">¿Se pueden enviar SMS?</label>
                    <div>
                        <input class="ml-4" type="checkbox" name="sms_text" id="sms_text"
                               style="width: 21px; height: 21px; margin-left: 52px" {!! isset($contact) ? ($contact->sms_phone_number == 1 ? 'checked': '') : '' !!}
                        >
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="alert alert-warning">
        <p>IMPORTANT INFORMATION ABOUT PROCEDURES FOR OPENING A NEW ACCOUNT — To help the government fight the
            funding of terrorism and money laundering activities, federal law requires all financial institutions to
            obtain, verify, and record information that identifies each person who opens an account. What this means
            for you: When you open an account, we will ask for your name, address, date of birth, and other
            information that will allow us to identify you. We will require your driver’s license or other
            identifying documentation</p>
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

<script>
    pageSetUp();

    var formData = '';


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#contacto").submit()
    })

    var pagefunction = function () {

        $("#date_birth").datepicker({
            dateFormat : "dd-mm-yy",
            prevText : '<i class="fa fa-chevron-left"></i>',
            nextText : '<i class="fa fa-chevron-right"></i>',
            changeYear: true,
            changeMonth: true
        });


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

                formData = $("form").serializeArray();
                $('.modal-footer').attr('hidden', true)
                $.post('{!! $route !!}', formData, function (response) {

                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto Editado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Compañia editada exitosamente</i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        mod.table.ajax.reload();
                        $(".cerrar").trigger("click");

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
