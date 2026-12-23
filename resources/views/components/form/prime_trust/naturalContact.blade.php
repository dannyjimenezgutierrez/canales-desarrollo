
@if(isset($oper) && $oper == 'create' )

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

<div class="mb-3">
    <div class="row">
        <div class="col-md-4">
            @include('components.form.prime_trust.input', [ 'label' => 'Nombre y Apellido', 'name' => 'name', 'required' => true, 'value' => isset($contact) ? $contact->name : '' ])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.input', [ 'label' => 'E-mail', 'name' => 'email', 'required' => true, 'value' => isset($contact) ? $contact->email : ''])
        </div>
        <div class="col-md-4">
{{--            <div class="form-group">--}}
{{--                <labe> Fecha de Nacimiento</labe>--}}
{{--                <input class="form-control" type="date"  date-format="dd-mm-yyyy" name="date_birth" id="date_birth" required value="{!! (isset($contact->date_birth) ? $contact->date_birth->format('d-m-Y') : '') !!}">--}}
{{--            </div>--}}
            @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Fecha de Nacimiento', 'name' => 'date_birth', 'required' => true, 'value' => (isset($contact->date_birth) ? $contact->date_birth->format('d-m-Y') : '')])
        </div>
    </div>
</div>

<div class="mb-3">
    <div class="row">
        <div class="col-md-4">
            @include('components.form.prime_trust.select', ['label' => 'Género', 'name' => 'sex', 'required' => true, 'data' =>['Masculino'=>'male','Femenino'=>'female'],'placeholder'=>'Escoja un género', 'selected' => isset($contact) ? $contact->sex : ''])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.input', ['label' => 'Cargo', 'name' => 'label', 'required' => true,'value'=>isset($contact) ? $contact->label : ''])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.input', ['label' => 'Porcentaje de Propiedad', 'name' => 'percentage', 'required' => false,'icon'=>true,'iconClass'=>'fa-question-circle','iconTitle'=>'En caso de aplicar','value'=>isset($contact) ? $contact->percentage : ''])
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            @include('components.form.prime_trust.input', ['label' => 'Tax ID (SSN o ITIN)', 'name' => 'tax_id', 'required' => true, 'value' => isset($contact) ? $contact->tax_number : ''])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.select', ['label' => 'País de Tax', 'name' => 'tax_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país', 'selected' => isset($contact) ? $contact->tax_country : ''])
        </div>

{{--        <div class="col-md-4 state" hidden>--}}
{{--            @include('components.form.prime_trust.input', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'value' => isset($contact) ? $contact->tax_state : ''])--}}
{{--        </div>--}}

        <div class="col-md-4 state " id="state" hidden>
            @include('components.form.prime_trust.select', ['label' => 'Estado de Tax', 'name' => 'tax_state', 'data' =>$regionsUs,'placeholder'=>'Escoja un estado', 'selected' => isset($contact) ? $contact->tax_state : ''])

        </div>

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
            @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'city', 'required' => true, 'value' => isset($contact) ? $contact->address_city : ''])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.input', ['label' => 'Estado', 'name' => 'region', 'required' => true,'icon'=> true, 'iconClass'=>'fa-question-circle', 'iconTitle'=>'Siglas Ej: TX (Texas)', 'value' => isset($contact) ? $contact->address_region : ''])
        </div>
        <div class="col-md-4">
            @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país' , 'selected' => isset($contact) ? $contact->country_phone_number : '', 'selected' => isset($contact) ? $contact->address_country : ''])
        </div>
    </div>
</div>

<script>
    $("#date_birth").datepicker({
        dateFormat : "dd-mm-yy",
        prevText : '<i class="fa fa-chevron-left"></i>',
        nextText : '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });


    if(  $('#tax_country').val() == 'US'){

        $('.state').attr('hidden', false)
        $('#tax_state').attr('required', true)
    }



    $('#tax_country').change(function(){

        if($('#tax_country').val()== 'US'){
            $('.state').attr('hidden', false)
            $('#tax_state').attr('required', true)

        }else{
            $('.state').attr('hidden', true)
            $('#tax_state').attr('required', false)
            $('#tax_state').val('')
        }
    })
</script>
