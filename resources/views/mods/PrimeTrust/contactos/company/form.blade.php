<style>
    .star {
        color: #FB404B;
    }
    .d-none{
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
                    @include('components.form.prime_trust.input', [ 'label' => 'Alias', 'name' => 'alias', 'required' => true, 'value' => isset($contact) ? $contact->alias : '','disabled'=> $type == 'edit'])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Firma Autorizada', 'name' => 'authorized_signature', 'required' => true,'icon'=>true,'iconClass'=>'fa-question-circle', 'iconTitle'=>'Este nombre debe coincidir con el del representante que aparece en los documentos', 'value' => isset($related) ? $related->name : ''])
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
                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contact) ? $contact->address_region : ''])
                </div>
                <div class="col-md-3" id="stateSelectContainer"  hidden>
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
                @if($type == 'create')
                <div class="col-md-4">
                    <div class="form-group">
                            <labe> Fecha de Incorporacón <star class="star">*</star> </labe>
                            <input class="form-control" type="date"  date-format="dd-mm-yyyy" name="date_birth" id="date_birth" required value="{!! (isset($related) ? $related->date_birth->format('d-m-Y') : '') !!}">


                    </div>
                </div>
                @endif

                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region_formation', 'required' => true, 'value' => isset($contact) ? $contact->region_formation : '','icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)',])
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


            @if($type == 'create')
                <hr>
                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info ml-2">
                            Contacto de Representante Empresarial (PRINCIPAL).
                        </h5>
                    </div>
                </div>

                <div class="contacto">

                    <div class="relacion" >
                        <div hidden class="form-group" id="divSelect1">
                            <select name="selectContact1"  id="selectContact1" class="form-control">
                                <option disabled selected>Seleccione el tipo de contacto</option>
                                <option value="natural_person">Natural</option>
                                <option value="company">empresa</option>
                            </select>
                        </div>
                        {{--                      PERSONA NATURAL  --}}
                        <div class="natural" id="natural1">
                            <div class="mb-3">
                                <h6> PERSONA NATURAL</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Nombre y Apellido', 'name' => 'name_contacto_company1', 'required' => true, 'value' => isset($related) ? $related->name : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Correo Electronico', 'name' => 'email_contacto_company1', 'required' => true, 'value' => isset($related) ? $related->email : ''])
                                    </div>
                                    <div class="col-md-4">
                                        <label for="">Cargo que Desempeña</label>
                                        <input class="form-control" readonly required value="Authorized Signature" name="cargo_contact_company1" id="cargo_contact_company1">
{{--                                        @include('components.form.prime_trust.input', ['label' => '', 'name' => 'cargo_contact_company1' ,'required' => true, 'value' => 'Final Beneficiary', 'readonly'=>true])--}}
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentage1','value'=> (isset($related) && isset($related->percentage)) ? $related->percentage : '','icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar'])
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <labe> Fecha de Nacimiento</labe>
                                            <input class="form-control" type="date"  date-format="dd-mm-yyyy" name="date_birth1" id="date_birth" required value="{!! (isset($related) ? $related->date_birth->format('d-m-Y') : '') !!}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.select', ['label' => 'Género', 'name' => 'sex_contact_company1', 'required' => true, 'data' =>['Masculino'=>'male','Femenino'=>'female'],'placeholder'=>'Escoja un género','selected'=>isset($related) ? $related->sex : ''])
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id_contact1', 'required' => true, 'value' => isset($related) ? $related->tax_number : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country_contact1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($related) ? $related->tax_country : ''])
                                    </div>

                                    <div class="col-md-4 " id="state1" hidden>
                                        @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state_contact1', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])

                                    </div>


                                </div>
                                <div class="row">
                                    <div class="col-md-11">
                                        <h5 class="card-title text-info ml-2">
                                            Información Telefónica
                                        </h5>
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.select', ['label' => 'País del Teléfono', 'name' => 'country_phone_contact1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país','selected'=>isset($related) ? $related->country_phone_number : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Número Telefónico', 'name' => 'phone_number_contact1', 'required' => true, 'value' => isset($related) ? $related->phone_number : ''])
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label for="sms_phone_number_contact">¿Se pueden enviar SMS?</label>
                                        <div>
                                            <input class="ml-4" type="checkbox" name="sms_phone_number_contact1"
                                                   id="sms_phone_number_contact"
                                                   style="width: 21px; height: 21px; margin-left: 52px" {!! isset($related) ? ($related->sms_phone_number == 1 ? 'checked': '') : '' !!}>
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
                                        @include('components.form.prime_trust.input', ['label' => 'Dirección 1', 'name' => 'address_street_1_contact1', 'required' => true, 'value' => isset($related) ? $related->address_street_1 : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Dirección 2', 'name' => 'address_street_2_contact1', 'required' => false, 'value' => isset($related) ? $related->address_street_2 : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Codigo Postal', 'name' => 'address_postal_code_contact1', 'required' => true, 'value' => isset($related) ? $related->address_postal_code : ''])
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'address_country_contact1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($related) ? $related->address_country : ''])
                                    </div>
                                    <div class="col-md-4" id="address_regions1">
                                        @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'address_region_contact1', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($related) ? $related->address_region : ''])
                                    </div>
                                    <div class="col-md-4 " id="address_region1" hidden>
                                        @include('components.form.prime_trust.select', ['label' => 'Estado ', 'name' => 'address_regions_contact1', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])
                                    </div>
                                    <div class="col-md-4">
                                        @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'address_city_contact1', 'required' => true, 'value' => isset($related) ? $related->address_city : ''])
                                    </div>
                                </div>
                                <input hidden name="type1"  value="natural_person">
                            </div>
                        </div>

                        {{--                    FIN PERSONA NATURAL--}}


                        {{--                    PERSONA COMPAÑIA--}}
                        <div class="company d-none" id="company1">
                            <h6> PERSONA JURIDICA</h6>

                            <div class="row">
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Razon Social', 'name' => 'name_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Alias', 'name' => 'alias_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->alias : '','disabled'=> $type == 'edit'])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Firma Autorizada', 'name' => 'authorized_signature_contacto1', 'required' => true,'icon'=>true,'iconClass'=>'fa-question-circle', 'iconTitle'=>'Este nombre debe coincidir con el del representante que aparece en los documentos', 'value' => isset($related) ? $related->name : ''])
                                </div>
                            </div>

                            <div class="row" style="margin-top: 5px">
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Email', 'name' => 'email_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->email : ''])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Dirección 1', 'name' => 'street1_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->address_street_1 : ''])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Dirección 2', 'name' => 'street2_contacto1', 'required' => false, 'value' => isset($contact) ? $contact->address_street_2 : ''])
                                </div>
                            </div>

                            <div class="row" style="margin-top: 5px">
                                <div class="col-md-3">
                                    @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'country_contacto1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->address_country : ''])
                                </div>

                                <div class="col-md-3 " id="region_state1">
                                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region_contacto1', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contact) ? $contact->address_region : ''])
                                </div>

                                <div class="col-md-3" id="regions_state1" hidden>
                                    @include('components.form.prime_trust.select', ['label' => 'Estado ', 'name' => 'regions_contacto1', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])
                                </div>

                                <div class="col-md-3">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Ciudad', 'name' => 'city_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->address_city : ''])
                                </div>

                                <div class="col-md-3">
                                    @include('components.form.prime_trust.input', [ 'label' => 'Codigo Postal', 'name' => 'postal_code_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->address_postal_code : ''])
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-3">
                                    @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->tax_number : ''])
                                </div>
                                <div class="col-md-3">
                                    @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country_contacto1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->tax_country : ''])
                                </div>

                                <div class="col-md-3"  id="states1" hidden>
                                    @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state_contacto1', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])

                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', ['label' => 'Estado de Formacion', 'name' => 'region_formation_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->region_formation : '','icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)'])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentage_contacto1','value'=> (isset($related) && isset($related->percentage)) ? $related->percentage : '', 'required' => true,'icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar'])
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.select', ['label' => 'País del número de contacto', 'name' => 'phone_country_contacto1', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->country_phone_number : ''])
                                </div>
                                <div class="col-md-4">
                                    @include('components.form.prime_trust.input', ['label' => 'Teléfono', 'name' => 'phone_number_contacto1', 'required' => true, 'value' => isset($contact) ? $contact->phone_number : ''])
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="sms_text">¿Se pueden enviar SMS?</label>
                                    <div>
                                        <input class="ml-4" type="checkbox" name="sms_text_contacto1" id="sms_text"
                                               style="width: 21px; height: 21px; margin-left: 52px" {!! isset($contact) ? ($contact->sms_phone_number == 1 ? 'checked': '') : '' !!}
                                        >
                                    </div>
                                </div>
                                <input hidden name="type1"  value="company">

                            </div>
                        </div>
                        {{--                    FIN PERSONA COMPAÑIA--}}

                    </div>
                    <div class="accordion d-none" id="accordionContacto" data-show="false"></div>
                    <div class="mb-3">
                        <button type="button" class="btn btn-primary" id="add-contact"><i class="fa fa-plus"></i>
                            Nuevo Contacto
                        </button>
                    </div>
                    <br>
                </div>
            @endif



            <input hidden name="type"  value="company">
        </form>

        <div class="alert alert-warning">
            <p>IMPORTANT INFORMATION ABOUT PROCEDURES FOR OPENING A NEW ACCOUNT — To help the government fight the
                funding of terrorism and money laundering activities, federal law requires all financial institutions to
                obtain, verify, and record information that identifies each person who opens an account. What this means
                for you: When you open an account, we will ask for your name, address, date of birth, and other
                information that will allow us to identify you. We will require your driver’s license or other
                identifying documentation</p>
        </div>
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
        <button type="button" class="btn btn-danger cerrar" onclick="mod.volver()"><i class="fa fa-arrow-left"></i>
            Atrás
        </button>
        <button type="button" hidden class="btn btn-primary" id="cmdAccept" onclick="mod.contacto(this)"><i
                class="fa fa-check"></i>Aceptar Contrato
        </button>
    </div>
    <script>
        pageSetUp();

        var formData = '';

        $('#cmdSave').on('click', function (e) {
            e.preventDefault()
            $("#contacto").submit()
        })

        // ESTADOS DE USA
        $('#country').change(function (){
            var country = $(this).val()
            if (country == 'US'){
                if ($("#stateSelectContainer").prop("hidden"))
                    var inp = $("#region")
                inp.attr('id', "region_input");
                inp.attr('name',"region_input")

                var select = $("#region_select")
                select.attr("id","region")
                select.attr("name","region")
                $("#stateSelectContainer").prop("hidden",false)
                $("#stateInputContainer").prop("hidden",true)
            }
            else{
                if ($("#stateInputContainer").prop("hidden")){
                    var select = $("#region")
                    select.attr("id","region_select")
                    select.attr("name","region_select")

                    var inp = $("#region_input")
                    inp.attr('id', "region");
                    inp.attr('name',"region")
                    $("#stateInputContainer").prop("hidden",false)
                    $("#stateSelectContainer").prop("hidden",true)
                }
            }
        })

        $('#address_country_contact').change(function (){
            var country = $(this).val()
            if (country == 'US'){
                if ($("#stateSelectContainerContact").prop("hidden"))
                    var inp = $("#address_region_contac")
                inp.attr('id', "address_region_contac_input");
                inp.attr('name',"address_region_contac_input")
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
                var select = $("#address_region_contac_select")
                select.attr("id","address_region_contac")
                select.attr("name","address_region_contac")
                $("#stateSelectContainerContact").prop("hidden",false)
                $("#stateInputContainerContact").prop("hidden",true)
            }
            else{
                if ($("#stateInputContainerContact").prop("hidden")){
                    var select = $("#address_region_contac")
                    select.attr("id","address_region_contac_select")
                    select.attr("name","address_region_contac_select")

                    var inp = $("#address_region_contac_input")
                    inp.attr('id', "address_region_contac");
                    inp.attr('name',"address_region_contac")
                    $("#stateInputContainerContact").prop("hidden",false)
                    $("#stateSelectContainerContact").prop("hidden",true)
                }
            }
        })




        //PORCENTAJE
        $("#percentage").on('keyup', function () {
            var valor = $(this).val()
            if (valor > 100) {
                $("#percentage").val(valor.substr(0, valor.length - 1))
                return;
            }
            var re = new RegExp("^([0-9]{0,3})$");
            if (re.test(valor)) {
                $("#percentage").val(valor)
            } else {
                if (valor.length == 1) {
                    $("#percentage").val('')
                } else {
                    $("#percentage").val(valor.substr(0, valor.length - 1))
                }
            }

        })

        //Select contacto
        $('#selectContact1').change(function (){

            if( $(`#selectContact1`).val() === 'company'){

                $(`#natural1`).addClass('d-none')
                $(`#company1`).removeClass('d-none')

                for (const element of $(`#company1 select`)) {
                    element.removeAttribute('disabled')
                    element.setAttribute('required', true)
                }
                for (const element of $(`#company1 input`)) {
                    element.removeAttribute('disabled')
                    element.setAttribute('required', true)
                }

                for (const element of $(`#natural1 select`)) {
                    element.removeAttribute('required')
                    element.setAttribute('disabled', true)
                }

                for (const element of $(`#natural1 input`)) {
                    element.removeAttribute('required')
                    element.setAttribute('disabled', true)
                }


            }else{
                $(`#company1`).addClass('d-none')
                $(`#natural1`).removeClass('d-none')

                for (const element of $(`#natural1 select`)) {
                    element.removeAttribute('disabled')
                    element.setAttribute('required', true)

                }

                for (const element of $(`#natural1 input`)) {
                    element.removeAttribute('disabled')
                    element.setAttribute('required', true)

                }

                for (const element of $(`#company1 select`)) {
                    element.removeAttribute('required')
                    element.setAttribute('disabled', true)

                }

                for (const element of $(`#company1 input`)) {
                    element.removeAttribute('required')
                    element.setAttribute('disabled', true)

                }
            }

        });


        $('#tax_country_contact1').change(function (){

            if($('#tax_country_contact1').val() == 'US'){
                $('#state1').attr('hidden', false)
                $('#tax_state_contact1').attr('required', true)
            }else{
                $('#state1').attr('hidden', true)
                $('#tax_state_contact1').attr('required', false)
            }
        })

        $('#tax_country_contacto1').change(function (){

            if($('#tax_country_contacto1').val() == 'US'){
                $('#states1').attr('hidden', false)
                $('#tax_state_contacto1').attr('required', true)
            }else{
                $('#states1').attr('hidden', true)
                $('#tax_state_contacto1').attr('required', false)
            }
        })

        $('#address_country_contact1').change(function (){

            if($('#address_country_contact1').val() == 'US'){
                $('#address_region1').attr('hidden', false)
                $('#address_regions1').attr('hidden', true)
                $('#address_regions_contact1').attr('required', true)
                $('#address_region_contact1').attr('disabled', true)

            }else{
                $('#address_region1').attr('hidden', true)
                $('#address_regions1').attr('hidden', false)
                $('#address_regions_contact1').attr('required', false)
                $('#address_regions_contact1').attr('required', true)
                $('#address_region_contact1').attr('disabled', false)

            }
        })

        $('#country_contacto1').change(function (){

            if($('#country_contacto1').val() == 'US'){
                $('#regions_state1').attr('hidden', false)
                $('#region_state1').attr('hidden', true)
                $('#regions_state1').attr('hidden', false)
                $('#regions_contacto1').attr('required', true)
                $('#region_contacto1').attr('disabled', true)
                $('#regions_contacto1').attr('disabled', false)

            }else{
                $('#regions_state1').attr('hidden', true)
                $('#region_state1').attr('hidden', false)
                $('#regions_contacto1').attr('disabled', true)
                $('#region_contacto1').attr('required', true)
                $('#region_contacto1').attr('disabled', false)

            }
        })


        // ----------------- CONTACTOS ---------------------------------------------------------------------


        $('#add-contact').click(function () {
            const elements = $('.contacto .relacion');
            let length = elements.length;


            let c = elements[0];
            let clon = c.cloneNode(true);
            let accordion = document.querySelector('#accordionContacto');

            var arregloGay = [];
            for (const element of clon.querySelectorAll('input, select')) {
                if (element.tagName.toLowerCase() === 'select') {
                    element[0].setAttribute('selected', true);
                    const options = element.querySelectorAll('option');
                    options.forEach(option => {
                        option.removeAttribute('disabled');

                        if (option.value !== 'null')
                            option.toggleAttribute('selected', false);
                    });
                    options[0].setAttribute('disabled', true)
                } else {


                        element.value = '';
                }
                element.removeAttribute('readonly')
                element.name = `${element.name.substring(0, element.name.length - 1)}${length + 1}`;
                element.id = `${element.id.substring(0, element.id.length - 1)}${length + 1}`;


            }

            for (const element of clon.querySelectorAll('#company1, #natural1, #state1, #states1, #address_region1, #address_regions1, #region_state1, #regions_state1')) {
                element.id = `${element.id.substring(0, element.id.length - 1)}${length + 1}`;


            }
            for (const element of clon.querySelectorAll('#divSelect1')) {

                element.removeAttribute('hidden')
                element.id = `${element.id.substring(0, element.id.length - 1)}${length + 1}`;


            }



            switch (length) {
                case 1:
                    if (accordion.dataset.show !== 'false')
                        break;
                    accordion.dataset.show = true;
                    accordion.classList.toggle('d-none');
                    break;
                default:
                    // this.parentNode.classList.add('d-none');
                    $(`.delete-bank[data-btn="${length}"]`).addClass('d-none').removeClass('d-flex');
                    break;

            }

            accordion.insertAdjacentHTML('beforeend', `
   <div class="card z-depth-0 accordion-contacto" >
                                                    <div class="card-body body-contacto-${length + 1}">
                                                       <div class="row">
                                                            <div class="col-md-8">
                                                                <h5 class="text-info ml-2">
                                                                    Nuevo Contacto.
                                                                </h5>
                                                            </div>

                                                            <button type="button" class="btn btn-danger d-flex align-items-center mr-3 delete-bank" data-btn="${length + 1}" style="cursor: pointer" >Borrar</button>

                                                            <input type="text" hidden name="contactos" value="${length + 1}">
                                                        </div>
                                                        </div>
                                                    </div>`);


            $(`.body-contacto-${length + 1}`).append(clon);

            $('.delete-bank').off('click');
            activeDeleteBank();
            activeCambio(length+1);
            activeEstado(length+1)

        });

        var activeEstado = (e)=>{
            // ESTADOS DE USA

            $(`#tax_country_contact${e}`).change(function (){

                if($(`#tax_country_contact${e}`).val() == 'US'){
                    $(`#state${e}`).attr('hidden', false)
                    $(`#tax_state_contact${e}`).attr('required', true)
                }else{
                    $(`#state${e}`).attr('hidden', true)
                    $(`#tax_state_contact${e}`).attr('required', false)
                }
            })

            $(`#tax_country_contacto${e}`).change(function (){

                if($(`#tax_country_contacto${e}`).val() == 'US'){
                    $(`#states${e}`).attr('hidden', false)
                    $(`#tax_state_contacto${e}`).attr('required', true)
                }else{
                    $(`#states${e}`).attr('hidden', true)
                    $(`#tax_state_contacto${e}`).attr('required', false)
                }
            })

            $(`#address_country_contact${e}`).change(function (){

                if($(`#address_country_contact${e}`).val() == 'US'){
                    $(`#address_region${e}`).attr('hidden', false)
                    $(`#address_regions${e}`).attr('hidden', true)
                    $(`#address_regions_contact${e}`).attr('required', true)
                    $(`#address_region_contact${e}`).attr('disabled', true)
                    $(`#address_regions_contact${e}`).attr('disabled', false)



                }else{
                    $(`#address_region${e}`).attr('hidden', true)
                    $(`#address_regions${e}`).attr('hidden', false)
                    $(`#address_regions_contact${e}`).attr('required', false)
                    $(`#address_regions_contact${e}`).attr('disabled', true)
                    $(`#address_region_contact${e}`).attr('required', true)
                    $(`#address_region_contact${e}`).attr('disabled', false)

                }
            })

            $(`#country_contacto${e}`).change(function (){

                if($(`#country_contacto${e}`).val() == 'US'){
                    $(`#regions_state${e}`).attr('hidden', false)
                    $(`#region_state${e}`).attr('hidden', true)
                    $(`#regions_state1${e}`).attr('hidden', false)
                    $(`#regions_contacto${e}`).attr('required', true)
                    $(`#region_contacto${e}`).attr('disabled', true)
                    $(`#regions_contacto${e}`).attr('disabled', false)

                }else{
                    $(`#regions_state${e}`).attr('hidden', true)
                    $(`#region_state${e}`).attr('hidden', false)
                    $(`#regions_contacto${e}`).attr('disabled', true)
                    $(`#region_contacto${e}`).attr('required', true)
                    $(`#region_contacto${e}`).attr('disabled', false)

                }
            })

            $(`#country${e}`).change(function (){
                var country = $(this).val()
                if (country == 'US'){
                    if ($(`#stateSelectContainer${e}`).prop("hidden"))
                        var inp = $("#region")
                    inp.attr('id', "region_input");
                    inp.attr('name',"region_input")

                    var select = $("#region_select")
                    select.attr("id","region")
                    select.attr("name","region")
                    $(`#stateSelectContainer${e}`).prop("hidden",false)
                    $(`#stateInputContainer${e}`).prop("hidden",true)
                }
                else{
                    if ($(`#stateInputContainer${e}`).prop("hidden")){
                        var select = $("#region")
                        select.attr("id","region_select")
                        select.attr("name","region_select")

                        var inp = $(`#region_input${e}`)
                        inp.attr('id', "region");
                        inp.attr('name',"region")
                        $(`#stateInputContainer${e}`).prop("hidden",false)
                        $(`#stateSelectContainer${e}`).prop("hidden",true)
                    }
                }
            })

        }

        var activeCambio = (e)=>{


            $(`#selectContact${e}`).change(function (){
                if( $(`#selectContact${e}`).val() === 'company'){

                    $(`#natural${e}`).addClass('d-none')
                    $(`#company${e}`).removeClass('d-none')

                    for (const element of $(`#company${e} select`)) {
                        element.removeAttribute('disabled')
                        element.setAttribute('required', true)
                    }
                    for (const element of $(`#company${e} input`)) {
                        element.removeAttribute('disabled')
                        element.setAttribute('required', true)
                    }

                    for (const element of $(`#natural${e} select`)) {
                        element.removeAttribute('required')
                        element.setAttribute('disabled', true)
                    }

                    for (const element of $(`#natural${e} input`)) {
                        element.removeAttribute('required')
                        element.setAttribute('disabled', true)
                    }


                }else{
                    $(`#company${e}`).addClass('d-none')
                    $(`#natural${e}`).removeClass('d-none')

                    for (const element of $(`#natural${e} select`)) {
                        element.removeAttribute('disabled')
                        element.setAttribute('required', true)

                    }

                    for (const element of $(`#natural${e} input`)) {
                        element.removeAttribute('disabled')
                        element.setAttribute('required', true)

                    }

                    for (const element of $(`#company${e} select`)) {
                        element.removeAttribute('required')
                        element.setAttribute('disabled', true)

                    }

                    for (const element of $(`#company${e} input`)) {
                        element.removeAttribute('required')
                        element.setAttribute('disabled', true)

                    }
                }

            });
        }

        var activeDeleteBank = () => {
            $('.delete-bank').on('click', function () {
                const length = $('.contacto .relacion').length;
                switch (length) {
                    case 2:
                        let accordion = document.querySelector('#accordionContacto');
                        accordion.classList.toggle('d-none');
                        accordion.dataset.show = false;
                        break;
                    default:
                        console.log( $(`.delete-bank[data-btn="${length - 1}"]`));
                        $(`.delete-bank[data-btn="${length - 1}"]`).addClass('d-flex').removeClass('d-none');
                        break;
                }
                this.closest('div.accordion-contacto').remove();
            })
        }

        /* ----------------- END CONTACTOS ----------------------------------------------------------------- */


        var pagefunction = function () {

            @if($type == 'edit')
            @if($contact->tax_country == 'US')
            $('.state').attr('hidden', false)
            $('#tax_state').attr('required', true)
            @endif
            @if($related->tax_country == 'US')
            $('.state_contact').attr('hidden', false)
            $('#tax_state').attr('required', true)
            @endif

            @endif

            $("#ebankUsers").change(function () {
                var valor = $(this).val()
                $.get('{!! route('Prime_trust.searchInfoEbanking') !!}/' + valor, function (res) {
                    if (res.ok) {
                        $('#name').val(res.information.persona.nombrelegal ?? '')
                        $('#alias').val(res.information.persona.nombrelegal ?? '')
                        $('#email').val(res.information.correo.direccion ?? '')
                        $('#street1').val(res.information.direccion.direccion ?? '')
                        $('#postal_code').val(res.information.direccion.codigozip5 ?? res.information.direccion.codigozip4 ?? '')
                        $('#city').val(res.information.ciudad.nombre ?? '')
                        $('#country').val(res.information.pais.cpais ?? '')
                        $('#tax_id').val(res.information.persona.identificacion ?? '')
                        $('#tax_country').val(res.information.persona.cpais ?? '')
                        if (res.information.pais.cpais == 'US') {
                            $('.state').attr('hidden', false)
                            $('#tax_state').attr('required', true)
                        } else {
                            $('.state').attr('hidden', true)
                            $('#tax_state').attr('required', false)
                        }
                        $('#phone_number').val((res.information.telefono.codigotelefono ?? '') + (res.information.telefono.numerotelefono ?? ''))

                        if (res.information.vinculado) {
                            $('#tax_id_contact').val(res.information.vinculado.identificacion ?? '')
                            $('#tax_country_contact').val(res.information.vinculado.cpais ?? '')
                        }

                        if (res.information.correo_repre) {
                            $('#email_contacto_company').val(res.information.correo_repre.direccion ?? '')

                        }

                        if (res.information.direccion_repre) {
                            $('#address_street_1_contact').val(res.information.direccion_repre.direccion ?? '')
                            $('#address_postal_code_contact').val(res.information.direccion_repre.codigozip5 ?? res.information.direccion_repre.codigozip4 ?? '')

                        }

                        if (res.information.ciudad_repre) {
                            $('#address_city_contact').val(res.information.ciudad_repre.nombre ?? '')
                        }

                        if (res.information.pais_repre) {
                            $('#address_country_contact').val(res.information.pais_repre.cpais ?? '')
                            if (res.information.pais_repre.cpais == 'US') {
                                $('.state').attr('hidden', false)
                                $('#tax_state').attr('required', true)
                            } else {
                                $('.state').attr('hidden', true)
                                $('#tax_state').attr('required', false)
                            }
                        }

                        if (res.information.tlf_repre) {
                            $('#phone_number_contact').val((res.information.tlf_repre.codigotelefono ?? '') + (res.information.tlf_repre.numerotelefono ?? ''))
                        }


                    } else {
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

            $('#tax_country').change(function () {

                if ($('#tax_country').val() == 'US') {
                    $('.state').attr('hidden', false)
                    $('#tax_state').attr('required', true)

                } else {
                    $('.state').attr('hidden', true)
                    $('#tax_state').attr('required', false)
                    $('#tax_state').val('')
                }
            })


            $('#tax_country_contact').change(function () {

                if ($('#tax_country_contact').val() == 'US') {
                    $('.state_contact').attr('hidden', false)
                    $('#tax_state_contact').attr('required', true)

                } else {
                    $('.state_contact').attr('hidden', true)
                    $('#tax_state_contact').attr('required', false)
                    $('#tax_state_contact').val('')
                }
            })

            mod.volver = function () {
                $('#containerContrato').attr('hidden', true)
                $('#containerForm').attr('hidden', false)
            }

            mod.contacto = function () {
                $('.modal-footer').attr('hidden', true)
                $.post('{!! route('Prime_trust.contactos.crear.cuenta.company') !!}', formData, function (response) {
                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto Creado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Compañia creada exitosamente</i>",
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

                    formData = $("form").serializeArray();
                    $('.modal-footer').attr('hidden', true)
                    $.post('{!! route('Prime_trust.contactos.crear.cuenta.company') !!}', formData, function (response) {
                        if (response.ok) {
                            $.smallBox({
                                title: "Contacto Creado con Exito",
                                content: "<i class='fa fa-clock-o'></i> <i>Compañia creada exitosamente</i>",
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


                    {{--$.post('{!! $route !!}', formData, function (response) {--}}

                    {{--    if (response.ok) {--}}
                    {{--        @if($type == 'create')--}}
                    {{--        $('#modal-body2').replaceWith('<div class="modal-body" id="modal-body2"><div class="card" style="padding: 5px; overflow-y: auto; height: 600px">' + response.contenido.data.attributes.content + '</div></div>')--}}
                    {{--        $('#containerContrato').attr('hidden', false)--}}
                    {{--        $('#containerForm').attr('hidden', true)--}}
                    {{--        @else--}}
                    {{--        $.smallBox({--}}
                    {{--            title: "Contacto Editado Exitosamente",--}}
                    {{--            color: "#157e0e",--}}
                    {{--            iconSmall: "fa fa-check fa-2x fadeInRight animated",--}}
                    {{--            timeout: 4000--}}
                    {{--        });--}}
                    {{--        mod.table.ajax.reload();--}}
                    {{--        $("#remoteModal").modal("hide");--}}
                    {{--        @endif--}}
                    {{--    } else {--}}
                    {{--        $.smallBox({--}}
                    {{--            title: "Error",--}}
                    {{--            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",--}}
                    {{--            color: "#C46A69",--}}
                    {{--            iconSmall: "fa fa-times fa-2x fadeInRight animated",--}}
                    {{--            timeout: 4000--}}
                    {{--        });--}}
                    {{--    }--}}
                    {{--    $('.modal-footer').attr('hidden', false)--}}
                    {{--});--}}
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
