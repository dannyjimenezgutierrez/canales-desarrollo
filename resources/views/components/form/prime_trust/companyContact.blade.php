<h5 class="card-title text-info ml-2">
    Información de la Empresa
</h5>
@if(isset($oper) && $oper == 'crear')
<div class="row">
    <div class="col-md-6">
        <label for="contactoEmpresa">Contacto a Relacionar   <star class="star">*</star></label>
        <select class="form-control form-control-lg" required name="contactoEmpresa">
            <option disabled selected>Seleccione un usuario</option>
            @foreach($contactosEmpresa as $c)
                <option value="{!! $c->id !!}">{!! $c->name !!}</option>
            @endforeach
        </select>

    </div>
</div>
<hr>

@endif


<div class="row">
    <div class="col-md-4">
        @include('components.form.prime_trust.input', [ 'label' => 'Razon Social', 'name' => 'name', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])
    </div>
    <div class="col-md-4">
        @include('components.form.prime_trust.input', [ 'label' => 'Alias', 'name' => 'alias', 'required' => true, 'value' => isset($contact) ? $contact->alias : ''])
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
        @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contact) ? $contact->address_region : ''])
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
        <div class="form-group">
            {{--            <labe> Fecha de Incorporacón <star class="star">*</star> </labe>--}}
            {{--            <input class="form-control" type="date"  date-format="dd-mm-yyyy" name="date_birth" id="date_birth" required value="{!! (isset($related) ? $related->date_birth->format('d-m-Y') : '') !!}">--}}
            @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Fecha de Incorporacón', 'name' => 'date_birth', 'required' => true, 'value' =>( isset($contact->date_birth) ? $contact->date_birth->format('d-m-Y') : '')])

        </div>
    </div>

    <div class="col-md-3">
        @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id', 'required' => true, 'value' => isset($contact) ? $contact->tax_number : ''])
    </div>
    <div class="col-md-3">
        @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->tax_country : ''])
    </div>

{{--    <div class="col-md-3" id="containerState" hidden>--}}
{{--        @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])--}}
{{--    </div>--}}

    <div class="col-md-3 state " id="containerState" hidden>
        @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])

    </div>


</div>


<div class="row">
    <div class="col-md-4">
        @include('components.form.prime_trust.input', ['label' => 'Cargo', 'name' => 'label', 'required' => true,'value'=>isset($contact) ? $contact->percentage : ''])
    </div>
    <div class="col-md-4">
        @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentage', 'required' => false,'icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar','value'=>isset($contact) ? $contact->percentage : ''])
    </div>
    <div class="col-md-4">
        @include('components.form.prime_trust.input', ['label' => 'Estado de Formación', 'name' => 'region_formation', 'required' => true, 'value' => isset($contact) ? $contact->region_formation : '','icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)'])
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
@if(isset($oper) && $oper == 'crear')
    <hr>
        {{--        <div class="col-md-4 form-group">--}}
        {{--            <label for="related_check">¿Posee contacto Relacionado?</label>--}}
        {{--            <div>--}}
        {{--                <input class="ml-4" type="checkbox" name="related_check" id="related_check"--}}
        {{--                       style="width: 21px; height: 21px; margin-left: 52px" {!! isset($contactRelated) ?  'checked': '' !!}--}}
        {{--                >--}}
        {{--            </div>--}}
        {{--        </div>--}}

        <h5 class="text-center">Beneficiario final</h5>
    <hr>

    <div id="related-container" >
        <div class="mb-3">
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'Nombre y Apellido', 'name' => 'nameRelated', 'required' =>true, 'value' => isset($contactRelated) ? $contactRelated->name : '' ])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', [ 'label' => 'E-mail', 'name' => 'emailRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->email : ''])
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <labe> Fecha de nacimiento
                            <star class="star">*</star>
                        </labe>
                        <input class="form-control" type="date" date-format="dd-mm-yyyy" name="date_birthRelated"
                               id="date_birthRelated" required
                               value="{!! (isset($contactRelated) ? $contactRelated->date_birth->format('d-m-Y') : '') !!}">
                    </div>
                    {{--                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Fecha de Nacimiento', 'name' => 'date_birthRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->date_birth->format('d-m-Y') : ''])--}}
                </div>
            </div>
        </div>

        <div class="mb-3">
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'Género', 'name' => 'sexRelated', 'required' => true, 'data' =>['Masculino'=>'male','Femenino'=>'female'],'placeholder'=>'Escoja un género', 'selected' => isset($contactRelated) ? $contactRelated->sex : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Cargo', 'name' => 'labelRelated', 'required' => true,'value'=>isset($contactRelated) ? $contactRelated->percentage : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentageRelated', 'required' => false,'icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar','value'=>isset($contactRelated) ? $contactRelated->percentage : ''])
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_idRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->tax_number : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_countryRelated', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contactRelated) ? $contactRelated->tax_country : ''])
                </div>

                <div class="col-md-4" id="containerStateRelated" hidden>
                    @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_stateRelated', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contactRelated) ? $contactRelated->tax_state : ''])
                </div>

                <div class="col-md-4">
                        <label for="">Rol en la empresa</label>
                        <select class="form-control"  name="account_roles" id="account_roles" required>
                            <option value="owner">Owner</option>
                            <option value="beneficiary">Beneficiary</option>
                        </select>
                    </div>

            </div>
            <div class="row">
                <div class="col-md-11">
                    <h5 class="card-title text-info ml-2">
                        Información Telefónica
                    </h5>
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'País del Teléfono', 'name' => 'phone_countryRelated', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contactRelated) ? $contactRelated->country_phone_number : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Número Telefónico', 'name' => 'phone_numberRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->phone_number : ''])
                </div>
                <div class="col-md-4 form-group">
                    <label for="sms_text">¿Se pueden enviar SMS?</label>
                    <div>
                        <input class="ml-4" type="checkbox" name="sms_textRelated" id="sms_textRelated"
                               style="width: 21px; height: 21px; margin-left: 52px" {!! isset($contactRelated) ? ($contactRelated->sms_phone_number == 1 ? 'checked': '') : '' !!}>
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
                    @include('components.form.prime_trust.input', ['label' => 'Dirección 1', 'name' => 'street1Related', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->address_street_1 : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Dirección 2', 'name' => 'street2Related', 'required' => false, 'value' => isset($contactRelated) ? $contactRelated->address_street_2 : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Codigo Postal', 'name' => 'postal_codeRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->address_postal_code : ''])
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'countryRelated', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país' , 'selected' => isset($contactRelated) ? $contactRelated->country_phone_number : ''])
                </div>

                <div class="col-md-4" id="stateSelect1">
                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'regionRelated', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contactRelated) ? $contactRelated->address_region : ''])
                </div>
                <div class="col-md-4" id="stateSelect"  hidden>
                    @include('components.form.prime_trust.select', ['label' => 'Estado', 'name' => 'regionRelated_select', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contactRelated) ? $contactRelated->address_region : ''])
                </div>
{{--                <div class="col-md-4">--}}
{{--                    @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'regionRelated', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contactRelated) ? $contactRelated->address_region : ''])--}}
{{--                </div>--}}

                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'cityRelated', 'required' => true, 'value' => isset($contactRelated) ? $contactRelated->address_city : ''])
                </div>


            </div>
        </div>
    </div>

@endif

<script>

    if(  $('#tax_country').val() == 'US'){

        $('.state').attr('hidden', false)
        $('#tax_state').attr('required', true)
    }
    if(  $('#countryRelated').val() == 'US'){
        $('#stateSelect').attr('hidden', false)
        $('#regionRelated_select').attr('required', true)
        $('#stateSelect1').attr('hidden', true)
        $('#regionRelated').attr('required', false)

    }

    $('#countryRelated').change(function (){

        if($('#countryRelated').val() == 'US'){
            $('#stateSelect').attr('hidden', false)
            $('#regionRelated_select').attr('required', true)
            $('#stateSelect1').attr('hidden', true)
            $('#regionRelated').attr('required', false)
        }else{
            $('#stateSelect1').attr('hidden', false)
            $('#regionRelated').attr('required', true)
            $('#stateSelect').attr('hidden', true)
            $('#regionRelated_select').attr('required', false)
        }

    })


    @if(!isset($contactRelated))
    // $("#related-container").attr('hidden', true)
    $("#nameRelated").attr('require', false)
    $("#emailRelated").attr('require', false)
    $("#date_birthRelated").attr('require', false)
    $("#sexRelated").attr('require', false)
    $("#labelRelated").attr('require', false)
    $("#percentageRelated").attr('require', false)
    $("#tax_idRelated").attr('require', false)
    $("#tax_countryRelated").attr('require', false)
    $("#phone_countryRelated").attr('require', false)
    $("#street1Related").attr('require', false)
    $("#postal_codeRelated").attr('require', false)
    $("#cityRelated").attr('require', false)
    $("#regionRelated").attr('require', false)
    $("#countryRelated").attr('require', false)
    @else
    // $("#related-container").attr('hidden', true)
    @endif

    $("#date_birth").datepicker({
        dateFormat: "dd-mm-yy",
        prevText: '<i class="fa fa-chevron-left"></i>',
        nextText: '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });

    // $("#related_check").change(function (e){
    //     const cb = document.querySelector('#related_check');
    //     if (cb.checked){
    //         $("#related-container").attr('hidden', false)
    //         $("#nameRelated").attr('require', true)
    //         $("#emailRelated").attr('require', true)
    //         $("#date_birthRelated").attr('require', true)
    //         $("#sexRelated").attr('require', true)
    //         $("#labelRelated").attr('require', true)
    //         $("#percentageRelated").attr('require', true)
    //         $("#tax_idRelated").attr('require', true)
    //         $("#tax_countryRelated").attr('require', true)
    //         $("#phone_countryRelated").attr('require', true)
    //         $("#street1Related").attr('require', true)
    //         $("#postal_codeRelated").attr('require', true)
    //         $("#cityRelated").attr('require', true)
    //         $("#regionRelated").attr('require', true)
    //         $("#countryRelated").attr('require', true)
    //
    //     }else{
    //         $("#related-container").attr('hidden', true)
    //         $("#nameRelated").attr('require', false)
    //         $("#emailRelated").attr('require', false)
    //         $("#date_birthRelated").attr('require', false)
    //         $("#sexRelated").attr('require', false)
    //         $("#labelRelated").attr('require', false)
    //         $("#percentageRelated").attr('require', false)
    //         $("#tax_idRelated").attr('require', false)
    //         $("#tax_countryRelated").attr('require', false)
    //         $("#phone_countryRelated").attr('require', false)
    //         $("#street1Related").attr('require', false)
    //         $("#postal_codeRelated").attr('require', false)
    //         $("#cityRelated").attr('require', false)
    //         $("#regionRelated").attr('require', false)
    //         $("#countryRelated").attr('require', false)
    //     }
    // })

    $('#tax_country').change(function () {

        if ($('#tax_country').val() == 'US') {
            $('#containerState').attr('hidden', false)
            $('#tax_state').attr('required', true)

        } else {
            $('#containerState').attr('hidden', true)
            $('#tax_state').attr('required', false)
            $('#tax_state').val('')
        }
    })

    $('#tax_countryRelated').change(function () {

        if ($('#tax_countryRelated').val() == 'US') {
            $('#containerStateRelated').attr('hidden', false)
            $('#tax_stateRelated').attr('required', true)

        } else {
            $('#containerStateRelated').attr('hidden', true)
            $('#tax_stateRelated').attr('required', false)
            $('#tax_stateRelated').val('')
        }
    })

    // ESTADOS DE USA
    $('#country').change(function () {
        var country = $(this).val()
        if (country == 'US') {
            if ($("#stateSelectContainer").prop("hidden"))
                var inp = $("#region")
            inp.attr('id', "region_input");
            inp.attr('name', "region_input")

            var select = $("#region_select")
            select.attr("id", "region")
            select.attr("name", "region")
            $("#stateSelectContainer").prop("hidden", false)
            $("#stateInputContainer").prop("hidden", true)
        } else {
            if ($("#stateInputContainer").prop("hidden")) {
                var select = $("#region")
                select.attr("id", "region_select")
                select.attr("name", "region_select")

                var inp = $("#region_input")
                inp.attr('id', "region");
                inp.attr('name', "region")
                $("#stateInputContainer").prop("hidden", false)
                $("#stateSelectContainer").prop("hidden", true)
            }
        }
    })

    $('#address_country_contact').change(function () {
        var country = $(this).val()
        if (country == 'US') {
            if ($("#stateSelectContainerContact").prop("hidden"))
                var inp = $("#address_region_contac")
            inp.attr('id', "address_region_contac_input");
            inp.attr('name', "address_region_contac_input")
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
            var select = $("#address_region_contac_select")
            select.attr("id", "address_region_contac")
            select.attr("name", "address_region_contac")
            $("#stateSelectContainerContact").prop("hidden", false)
            $("#stateInputContainerContact").prop("hidden", true)
        } else {
            if ($("#stateInputContainerContact").prop("hidden")) {
                var select = $("#address_region_contac")
                select.attr("id", "address_region_contac_select")
                select.attr("name", "address_region_contac_select")

                var inp = $("#address_region_contac_input")
                inp.attr('id', "address_region_contac");
                inp.attr('name', "address_region_contac")
                $("#stateInputContainerContact").prop("hidden", false)
                $("#stateSelectContainerContact").prop("hidden", true)
            }
        }
    })
</script>
