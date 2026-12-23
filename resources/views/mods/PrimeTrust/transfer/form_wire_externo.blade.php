<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>

@if($method == 'edit')
    @php
        $benefAdd = json_decode($trasaction->benef_address,true);

        if (isset($trasaction->bank_address))
            $bankAdd = json_decode($trasaction->bank_address,true);

        if (isset($trasaction->intermediary_bank_address))
            $intermediaryBankAdd = json_decode($trasaction->intermediary_bank_address,true);


    @endphp
@endif
<div class="modal-body">

    <form id="pagar" action="{!! route($route) !!}" method="POST">
        <div class="mb-3">
            @if($method =='edit')
                <div class="row">
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input',['name'=>'contacto1', 'label'=>'Contacto Emisor', 'disabled' => true, 'value' => $contactEmisor->name])
                    </div>
                </div>
                <input hidden value="{{$id_trx}}" name="id_trx" id="id_trx">
            @else
                @include('components.form.prime_trust.searchContact',['name'=>'contacto', 'label'=>'Busqueda Contacto Emisor'])
            @endif
            <div class="row">

                <div class="col-md-6">
                    @include('components.form.prime_trust.select', ['label' => 'Tipo de Wire', 'name' => 'tranfer_type', 'required' => true, 'data' =>['Wire USA'=>'wire','Wire Internacional'=>'wire_international'],'selected'=>(isset($trasaction))? $trasaction->type : 'wire'])
                </div>

            </div>

            <h3>Información Bancaria</h3>
            <div class="row mt-3" style="margin-top: 10px">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Titular de la Cuenta', 'name' => 'account_holder', 'maxlength'=>49, 'required' => true, 'value'=> isset($trasaction) ? $trasaction->bank_account_name : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Número de Cuenta', 'name' => 'account_number', 'required' => true, 'value'=> isset($trasaction) ? $trasaction->bank_account_number : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.inputmask', ['inputmask' => "'alias':'currency', 'autoUnmask':'true'", 'label' => 'Amount', 'name' => 'amount', 'required' => true, 'value'=> isset($trasaction) ? $trasaction->amount : ''])
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Referencia', 'name' => 'reference_trans','maxlength'=>100, 'required' => true,'value'=> (isset($trasaction) && isset($trasaction->reference))? $trasaction->reference : ''])
                </div>
                <div class="col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'ABA', 'name' => 'routing_number','maxlength'=>35, 'required' => true,'value'=> (isset($trasaction))? $trasaction->routing_number : ''])
                </div>

            </div>

            <h3>Información del Beneficiario</h3>
            <div class="row" style="margin-top: 10px">
                <div class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'country', 'required' => true, 'data' =>$countries,'placeholder'=>'Select a country','selected'=>(isset($benefAdd) && isset($benefAdd['country']) ) ? $benefAdd['country'] : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'city','maxlength'=>35, 'required' => true,'value'=>(isset($benefAdd) && isset($benefAdd['city']) ) ? $benefAdd['city'] : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Región', 'name' => 'region','maxlength'=>35, 'required' => false,'value'=>(isset($benefAdd) && isset($benefAdd['region']) ) ? $benefAdd['region'] : ''])
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Calle 1', 'name' => 'street1','maxlength'=>35, 'required' => true,'value'=>(isset($benefAdd) && isset($benefAdd['street-1']) ) ? $benefAdd['street-1'] : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Calle 2', 'name' => 'street2','maxlength'=>35, 'required' => false,'value'=>(isset($benefAdd) && isset($benefAdd['street-2']) ) ? $benefAdd['street-2'] : ''])
                </div>
                <div class="col-md-4">
                    @include('components.form.prime_trust.input', ['label' => 'Codigo Postal', 'name' => 'postal_code', 'maxlength'=>35,'required' => true,'value'=>(isset($benefAdd) && isset($benefAdd['postal-code']) ) ? $benefAdd['postal-code'] : ''])
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Nombre del Futuro Beneficiario', 'name' => 'benef_account_name', 'maxlength'=>40, 'required' => false,'value'=>(isset($trasaction) && isset($trasaction->futher_benef_name)) ? $trasaction->futher_benef_name : ''])
                </div>
                <div class="col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Número de Cuenta del Futuro Beneficiario', 'name' => 'benef_account_number','maxlength'=>35 ,'required' => false,'value'=>(isset($trasaction) && isset($trasaction->futher_benef_account)) ? $trasaction->futher_benef_account : ''])
                </div>
            </div>
            <div id="intermediaryDiv" hidden>
                <h3>Información Adicional del Banco Beneficiario</h3>

                <div class="row" style="margin-top: 10px">
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'Nombre del Banco', 'name' => 'bank_name', 'required' => true,'minlength'=>4,'maxlength'=>35,'value'=>(isset($trasaction) && isset($trasaction->bank_name)) ? $trasaction->bank_name : ''])
                    </div>
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'IBAN', 'name' => 'iban', 'required' => false,'maxlength'=>35,'value'=>(isset($trasaction) && isset($trasaction->iban)) ? $trasaction->iban : ''])
                    </div>

                </div>

                <div class="row" style="margin-top: 10px">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'País','placeDisable'=>false, 'name' => 'country_bank', 'required' => false, 'data' =>$countries,'placeholder'=>'Seleccione un País','selected'=>(isset($bankAdd) && isset($bankAdd['country'])) ? $bankAdd['country'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'city_bank', 'required' => false,'maxlength'=>35,'value'=>(isset($bankAdd) && isset($bankAdd['city'])) ? $bankAdd['city'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Región', 'name' => 'region_bank', 'required' => false,'minlength'=>2,'maxlength'=>35,'value'=>(isset($bankAdd) && isset($bankAdd['region'])) ? $bankAdd['region'] : ''])
                    </div>

                </div>

                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Calle 1', 'name' => 'street1_bank', 'required' => false,'minlength'=>4,'maxlength'=>35,'value'=>(isset($bankAdd) && isset($bankAdd['street-1'])) ? $bankAdd['street-1'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Calle 2', 'name' => 'street2_bank','maxlength'=>35, 'required' => false,'value'=>(isset($bankAdd) && isset($bankAdd['street-2'])) ? $bankAdd['street-2'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Codigo Postal', 'name' => 'postal_bank', 'required' => false,'maxlength'=>35,'value'=>(isset($bankAdd) && isset($bankAdd['postal-code'])) ? $bankAdd['postal-code'] : ''])
                    </div>
                </div>

                <h3>Información del Banco Intermediario (Optional)</h3>

                <div class="row mt-2">
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'Nombre del Banco', 'name' => 'intermediary_bank_name', 'required' => false,'minlength'=>4,'maxlength'=>35,'value'=>(isset($trasaction) && isset($trasaction->intermediary_bank_name)) ? $trasaction->intermediary_bank_name : ''])
                    </div>
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'Número de Cuenta', 'name' => 'intermediary_account_number',  'required' => false,'minlength'=>4,'maxlength'=>35,'value'=>(isset($trasaction) && isset($trasaction->intermediary_bank_account)) ? $trasaction->intermediary_bank_account : ''])
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.select', ['label' => 'País', 'name' => 'intermediary_country_bank', 'required' => false, 'data' =>$countries,'placeholder'=>'Seleccione un País','placeDisable'=>false,'selected'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['country'])) ? $intermediaryBankAdd['country'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Ciudad', 'name' => 'intermediary_city_bank', 'required' => false,'minlength'=>4,'maxlength'=>35,'value'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['city'])) ? $intermediaryBankAdd['city'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Región', 'name' => 'intermediary_region_bank', 'required' => false,'minlength'=>2,'maxlength'=>35,'value'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['region'])) ? $intermediaryBankAdd['region'] : ''])
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Código Postal', 'name' => 'intermediary_bank_postal', 'required' => false,'minlength'=>2,'maxlength'=>35,'value'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['postal-code'])) ? $intermediaryBankAdd['postal-code'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Calle 1', 'name' => 'intermediary_street1', 'required' => false,'minlength'=>4,'maxlength'=>35,'value'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['street-1'])) ? $intermediaryBankAdd['street-1'] : ''])
                    </div>
                    <div class="col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Call 2', 'name' => 'intermediary_street2', 'required' => false,'minlength'=>2,'maxlength'=>35,'value'=>(isset($intermediaryBankAdd) && isset($intermediaryBankAdd['street-2'])) ? $intermediaryBankAdd['street-2'] : ''])
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'Referencia del Banco Intermediario', 'name' => 'intermediary_bank_reference', 'required' => false,'minlength'=>4,'maxlength'=>100,'value'=>(isset($trasaction) && isset($trasaction->intermediary_bank_reference)) ? $trasaction->intermediary_bank_reference : ''])
                    </div>
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input', ['label' => 'ABA/Codigo Swift', 'name' => 'intermediary_routing','required' => false,'minlength'=>2,'maxlength'=>35,'value'=>(isset($trasaction) && isset($trasaction->intermediary_bank_routing)) ? $trasaction->intermediary_bank_routing : ''])
                    </div>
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
        {!! $method == 'edit' ? 'Editar': 'Crear' !!}
    </button>
</div>

<script>
    pageSetUp();

    var saldo = [];

    $("#contacto_resultado").change(function (){
        var contacto = $(this)

    })

    $('#cmdSave').on('click',function (e){
        e.preventDefault()
        $("#pagar").submit()
    })

    var pagefunction = function () {

        @if($method == 'edit')
            @if($trasaction->type == 'wire_international')
                $('#intermediaryDiv').attr('hidden',false)
                $('#routing_number-label').text('Swift Code')
                $('#bank_name').attr('required',true)
                $('#routing_number-label').html( 'Swift Code <star class="star">*</star>')
            @endif
        @endif


        $("#tranfer_type").on('change',function(){
            var type = $(this).val();
            if (type=="wire"){
                $('#intermediaryDiv').attr('hidden',true)
                // $('#routing_number-label').text('Routing Number ')
                $('#routing_number-label').html( 'Routing Number <star class="star">*</star>')
                $('#bank_name').attr('required',false)
                $('#country').attr('required', false)
                try{
                    $('#routing_number').val(benef.benef_bco1_aba??"")
                }catch (e){}
            }else{
                $('#intermediaryDiv').attr('hidden',false)
                $('#routing_number-label').text('Swift Code')
                $('#bank_name').attr('required',true)


                // $('#routing_number-label').text('Swift Code')
                $('#routing_number-label').html( 'Swift Code <star class="star">*</star>')

                try{
                    $('#routing_number').val(benef.benef_bco1_swift??"")
                }catch (e){}
            }
        })

        $('#intermediary_bank_name').on('change',function(){

            if($('#intermediary_bank_name').val() != null && $('#intermediary_account_number').val() != null ){

                $('#intermediary_bank_name').attr('required',true)
                $('#intermediary_account_number').attr('required',true)
                $('#intermediary_routing').attr('required',true)
                $('#intermediary_street1').attr('required',true)
                $('#intermediary_country_bank').attr('required',true)
                $('#intermediary_city_bank').attr('required',true)
                // $('#intermediary_bank_name').attr('required',true)
            }else{
                $('#intermediary_bank_name').attr('required',false)
                $('#intermediary_account_number').attr('required',false)
                $('#intermediary_routing').attr('required',false)
                $('#intermediary_street1').attr('required',false)
                $('#intermediary_country_bank').attr('required',false)
                $('#intermediary_city_bank').attr('required',false)
            }

        });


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
                $('.modal-footer').attr('hidden', true)
                $(form).ajaxSubmit({
                    success: function (resp) {
                        $('.modal-footer').attr('hidden', false)
                        if (resp.ok) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Transferencia creada exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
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
                        $('.modal-footer').attr('hidden', false)
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.message + "...</i>",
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
