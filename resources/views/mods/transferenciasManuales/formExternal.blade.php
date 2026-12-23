<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset style="padding: 0;">
            <input type="hidden" name="rDate" id="rDate" value="{!! $requestDate->format('Y-m-d') !!}" />
            <input type="hidden" name="vDate" id="vDate" value="{!! $valueDate->format('Y-m-d') !!}" />
            
            {{-- start card --}}
            <div class="custom-card" style="padding-bottom: 0px;">
                <div class="row custom-padding-row">
                    @include(
                        'components.form.checkbox',
                        [
                                'label'=>'Gasto administrativo',
                                'name'=>'is_gasto_administrativo',
                                'checked' => "",
                                'col'=>'12' ]
                    )
                </div>
                <div id="divBlockCliente">
                    @include(
                    'components.form.buscador-cliente-core',
                    [
                        'selectorName' => 'cliente',
                        'buscadorName' => 'buscadorCliente',
                        'labelBuscador' => 'Buscar Cliente',
                        'labelComboUsuarios' => 'Cliente',
                        'dataComboUsuarios' => isset($selectData) ? $selectData : null,
                        'selectedUsuario' => isset($selectEbankingClient) ? $selectEbankingClient->acceso_cod_cli : '',
                        'enableMsgErrorDiv' => true,
                        'rowClass' => 'row custom-padding-row'
                    ])
                </div>
                <div class="row custom-padding-row">
                    <div class="col col-6">
                        <div class="form-group">
                            <label class="label" for="cuentas">
                                <span id="cuentas-label-str">Cuentas del Cliente</span>
                                <star class="star text-danger">*</star>
                            </label>
                            <select name="cuentas" id="cuentas" 
                                class="form-control form-control-sm" style="width: 100%;"
                            >
                                <option value="" selected disabled>Seleccione...</option>
                            </select>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-cuentas"></div>
                    </div>
                    <div class="col col-6">
                        <div class="form-group" id="divBlockBeneficiario">
                            <label class="label" for="benef">Beneficiario
                                <star class="star text-danger">*</star>
                            </label>
                            <select name="benef" id="benef"
                                class="form-control form-control-sm select2"
                                style="width: 100%;"
                            >
                                <option value="" selected disabled>Seleccione...</option>
                            </select>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-benef"></div>
                    </div>
                </div>
                <div class="row custom-padding-row" style="margin-top: 20px !important;">
                    <div class="col col-md-6">
                        @include('components.form.prime_trust.input',
                        [
                            'label' => 'Monto',
                            'name' => 'monto',
                            'value' => "0"
                        ])
                        <div class="form-invalid-msg text-danger" id="validation-monto"></div>
                    </div>
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="memo">Descripción de Pago:
                                <star class="star text-danger">*</star>
                            </label>
                            <textarea name="memo" id="memo" rows="4" class="form-control" style="resize: none !important;"
                            ></textarea>
                            <div class="form-invalid-msg text-danger" id="validation-memo"></div>
                        </div>
                    </div>
                </div>
                <div class="row custom-padding-row" id="divBlockConceptoExternasCore" style="display: none;">
                    <div class="col col-md-6">
                        @include(
                        'components.form.buscador-conceptostrxexternas-core',
                        [
                            'selectorName' => 'concepto',
                            'enableMsgErrorDiv' => true,
                            'enableSelect2' => true,
                            'placeholder' => 'Seleccione...'
                        ])
                    </div>
                    <div class="col col-md-6">
                        @include(
                        'components.form.buscador-cuentasnostro-core',
                        [
                            'selectorName' => 'cuenta_nostro',
                            'enableMsgErrorDiv' => true,
                            'enableSelect2' => true,
                            'placeholder' => 'Seleccione...'
                        ])
                    </div>
                </div>
            </div>
            {{-- end card --}}

            {{-- Creación de nuevo beneficiario cuando aplique --}}
            <div id="frmToExternal" class="p-2" style="display: none">
                <div class="custom-card" style="padding-bottom: 0px;">
                    <div class="row mb-2">
                        <div class="col col-12">
                            <h5 class="card-title" style="font-weight: 800;">
                                Detalles del Beneficiario Final
                            </h5>
                        </div>
                    </div>
                    <div class="row custom-padding-row" style="padding-top: 1em;">
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_benef_nomb">Nombre del Beneficiario:
                                    <star class="star text-danger">*</star>
                                </label>
                                <input type="text" class="form-control" name="benef_benef_nomb"
                                    id="benef_benef_nomb"
                                    value="{!! isset($old->benef_benef_nomb)?$old->benef_benef_nomb:'' !!}"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_benef_nomb"></div>
                        </div>
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_benef_cta">Cuenta del Beneficiario:
                                    <star class="star text-danger">*</star>
                                </label>
                                <input type="text" class="form-control" name="benef_benef_cta" id="benef_benef_cta"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_benef_cta"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group" id="div_tran_benef_country">
                                <label class="label" for="tran_benef_country">País
                                    <star class="star text-danger">*</star>
                                </label>
                                <select class="form-control select2" name="tran_benef_country" id="tran_benef_country" style="width: 100%;">
                                    <option value="">Seleccione...</option>
                                    @foreach($countries as $country)
                                        <option value="{!! $country->zpa_scodigo !!}">{!! $country->zpa_snombre !!}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-tran_benef_country"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-6">
                            <div class="form-group">
                                <label class="label" for="benef_benef_mail">Correo del Beneficiario:</label>
                                <input type="text" class="form-control" name="benef_benef_mail"
                                    id="benef_benef_mail" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_benef_mail"></div>
                        </div>
                        <div class="col  col-md-6">
                            <div class="form-group">
                                <label class="label" for="benef_benef_dir">Dirección del Beneficiario
                                    <star class="star text-danger">*</star>
                                </label>
                                <textarea type="text" class="form-control"  name="benef_benef_dir" 
                                    id="benef_benef_dir" style="resize: none !important;"></textarea>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_benef_dir"></div>
                        </div>
                    </div>
                </div>

                <div class="custom-card" style="padding-bottom: 0px;">
                    <div class="row mb-2">
                        <div class="col  col-12">
                            <h5 class="card-title" style="font-weight: 800;">
                                Detalles del Banco del Beneficiario
                            </h5>
                        </div>
                    </div>
                    <div class="row custom-padding-row" style="padding-top: 1em;">
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_nomb">
                                    Banco Beneficiario: <star class="star text-danger">*</star>
                                </label>
                                <input type="text" class="form-control" name="benef_bco1_nomb" id="benef_bco1_nomb"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_nomb"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group" id="div_tran_bco1_country">
                                <label class="label" for="tran_bco1_country">País:
                                    <star class="star text-danger">*</star>
                                </label>
                                <select class="form-control select2" name="tran_bco1_country" id="tran_bco1_country" style="width: 100%;">
                                    <option value="">Seleccione...</option>
                                    @foreach($countries as $country)
                                        <option value="{!! $country->zpa_scodigo !!}">{!! $country->zpa_snombre !!}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-tran_bco1_country"></div>
                        </div>
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_dir">Dirección Física
                                    <star class="star text-danger">*</star>
                                </label>
                                <textarea type="text" class="form-control"  name="benef_bco1_dir" 
                                    id="benef_bco1_dir" style="resize: none !important;"></textarea>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_dir"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-5" style="padding-right: 0;">
                            <div class="form-group">
                                <label class="label" for="swiftBeneficiary">Buscar Swift</label>
                                <input type="text" class="form-control" name="swiftBeneficiary" id="swiftBeneficiary" placeholder="Introduzca un Swift/Aba">
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-swiftBeneficiary"></div>
                        </div>
                        <div class="col col-md-1"style="padding-left: 0; padding-right: 0;">
                            <button disabled type="button" 
                                class="btn btn-primary mt-3 searchBtn" 
                                style="margin-top: 2.5rem; padding: 0.7rem;"
                                onclick="searchSwift(this)" id="swiftBtnBeneficiary"
                            >Buscar</button>
                        </div>
                        <div class="col col-md-6">
                            <label class="label" for="benef_bco1_swift">Seleccione Swift</label>
                            <select class="form-control"  name="benef_bco1_swift" id="benef_bco1_swift" disabled></select>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_swift"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-5" style="padding-right: 0;">
                            <div class="form-group">
                                <label class="label" for="abaBeneficiary">Buscar Aba</label>
                                <input type="text" class="form-control" name="abaBeneficiary" id="abaBeneficiary" placeholder="Introduzca un Swift/Aba"/>
                                <div class="form-invalid-msg text-danger" id="validation-abaBeneficiary"></div>
                            </div>
                        </div>
                        <div class="col col-md-1"style="padding-left: 0; padding-right: 0;">
                            <button disabled type="button" 
                                class="btn btn-primary mt-3 searchBtn" 
                                style="margin-top: 2.5rem; padding: 0.7rem;"
                                onclick="searchAba(this)" id="abaBtnBeneficiary"
                            >Buscar</button>
                        </div>
                        <div class="col col-md-6">
                            <label class="label" for="benef_bco1_aba">Seleccione Aba</label>
                            <select class="form-control"  name="benef_bco1_aba" id="benef_bco1_aba" disabled></select>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_aba"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_iban">
                                    Número de Cuenta / Número IBAN
                                </label>
                                <input type="text" class="form-control" name="benef_bco1_iban" id="benef_bco1_iban">
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_iban"></div>
                        </div>
                    </div>
                </div>

                <div class="custom-card" style="padding-bottom: 0px;">
                    <div class="row mb-2">
                        <div class="col  col-12">
                            <h5 class="card-title" style="font-weight: 800;">
                                Detalles del Banco Intermediario
                            </h5>
                        </div>
                    </div>
                    <div class="row custom-padding-row" style="padding-top: 1em;">
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco2_nomb">Banco Intermediario <star class="star text-danger">*</star></label>
                                <input type="text" class="form-control" name="benef_bco2_nomb" id="benef_bco2_nomb"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_nomb"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group" id="div_tran_bco2_country">
                                <label class="label" for="tran_bco2_country">País:
                                    <star class="star text-danger">*</star>
                                </label>
                                <select class="form-control select2" name="tran_bco2_country" id="tran_bco2_country" style="width: 100%;">
                                    <option value="">Seleccione...</option>
                                    @foreach($countries as $country)
                                        <option value="{!! $country->zpa_scodigo !!}">{!! $country->zpa_snombre !!}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-tran_bco2_country"></div>
                        </div>
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco2_dir">Dirección Física:
                                    <star class="star text-danger">*</star>
                                </label>
                                <textarea type="text" class="form-control"  name="benef_bco2_dir" 
                                    id="benef_bco2_dir" style="resize: none !important;"></textarea>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_dir"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-5" style="padding-right: 0;">
                            <div class="form-group">
                                <label class="label" for="swiftIntermediary">Buscar Swift</label>
                                <input type="text" class="form-control" name="swiftIntermediary" id="swiftIntermediary" placeholder="Introduzca un Swift/Aba">
                                <div class="form-invalid-msg text-danger" id="validation-swiftIntermediary"></div>
                            </div>
                        </div>
                        <div class="col col-md-1"style="padding-left: 0; padding-right: 0;">
                            <button disabled type="button" 
                                class="btn btn-primary mt-3 searchBtn" 
                                style="margin-top: 2.5rem; padding: 0.7rem;"
                                onclick="searchSwift(this)" id="swiftBtnIntermediary"
                            >Buscar</button>
                        </div>
                        <div class="col col-md-6">
                            <label class="label" for="benef_bco2_swift">Seleccione Swift</label>
                            <select class="form-control"  name="benef_bco2_swift" id="benef_bco2_swift" disabled></select>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_swift"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col col-md-5" style="padding-right: 0;">
                            <div class="form-group">
                                <label class="label" for="abaIntermediary">Buscar Aba</label>
                                <input type="text" class="form-control" name="abaIntermediary" id="abaIntermediary" placeholder="Introduzca un Swift/Aba" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-abaIntermediary"></div>
                        </div>
                        <div class="col col-md-1"style="padding-left: 0; padding-right: 0;">
                            <button disabled type="button" 
                                class="btn btn-primary mt-3 searchBtn" 
                                style="margin-top: 2.5rem; padding: 0.7rem;"
                                onclick="searchAba(this)" id="abaBtnIntermediary"
                            >Buscar</button>
                        </div>
                        <div class="col col-md-6">
                            <label class="label" for="benef_bco2_aba">Seleccione Aba</label>
                            <select class="form-control" name="benef_bco2_aba" id="benef_bco2_aba" disabled></select>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_aba"></div>
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdSave">
        <i class="fa fa-arrow-right"></i>
        Siguiente
    </button>
</div>

<script>
    
    pageSetUp();

    var cuentasLoaded = []

    var cuentasGastosAdministrativos = @json($cuentasGastosAdministrativos)

    function searchSwift (e){
        if (e.id == 'swiftBtnBeneficiary') {
            var value = $('#swiftBeneficiary').val()
            var select = $('#benef_bco1_swift')
        }
        else{
            var value = $('#swiftIntermediary').val()
            var select = $('#benef_bco2_swift')
        }
        $.get('{!! route('search.swift') !!}',
            {data: value},
            function (res){
                select.empty();
                if (res.ok && (res.data.length > 0)){
                    var options = []
                    for (var i = 0 ; i < res.data.length ; i++){
                        //Si no es solo numerico, entonces es swift
                        if ((/[a-zA-Z]{4}/.test(res.data[i].codigobanco)) && res.data[i].person != null)
                            options.push(res.data[i])
                    }
                    if (options.length > 0){
                        select.append('<option value=null disabled selected>Seleccione una opción</option>')
                        for (var i = 0 ; i < options.length ; i++){
                            select.append('<option value=' + options[i].codigobanco + ' >'+ options[i].person.nombrelegal+ ' - ' + options[i].codigobanco +'</option>')
                        }
                        select.prop('disabled',false)
                    }
                    else{
                        select.append('<option value=null disabled selected>No hay coincidencias</option>')
                    }
                }
                else{
                    select.prop('disabled',true)
                    select.append('<option value=null disabled selected>No hay coincidencias</option>')
                }
            }
        )
    }

    function searchAba (e){
        if (e.id == 'abaBtnBeneficiary') {
            var value = $('#abaBeneficiary').val()
            var select = $('#benef_bco1_aba')
        }
        else{
            var value = $('#abaIntermediary').val()
            var select = $('#benef_bco2_aba')
        }
        $.get('{!! route('search.swift') !!}',
            {data: value},
            function (res){
                select.empty();
                if (res.ok && (res.data.length > 0)){
                    var options = []
                    for (var i = 0 ; i < res.data.length ; i++){
                        if (/([0-9])+/.test(res.data[i].codigobanco) && res.data[i].person != null)
                            options.push(res.data[i])
                    }
                    if (options.length > 0){
                        select.append('<option value=null disabled selected>Seleccione una opción</option>')
                        for (var i = 0 ; i < options.length ; i++){
                            select.append('<option value=' + options[i].codigobanco + ' >'+ options[i].person.nombrelegal+ ' - ' + options[i].codigobanco +'</option>')
                        }
                        select.prop('disabled',false)
                    }else{
                        select.append('<option value=null disabled selected>No hay coincidencias</option>')
                    }
                }
                else{
                    select.prop('disabled',true)
                    select.append('<option value=null disabled selected>No hay coincidencias</option>')
                }
            }
        )
    }

    var pagefunction = function () {

        $(".form-invalid-msg").empty();
        $("frmToExternal").hide(300);

        /**
         * Rutina para el evento onchange del campo de búsqueda de cliente.
         * Se ejecuta cuando el valor del campo cambia y pierde el foco.
         */
        $('#buscadorCliente').on('keyup', function() {
            var nuevoValor = $(this).val();
            $(".form-invalid-msg").empty();
        });

        $("#cliente").on('change', function () {
            let valor = $("#cliente").val();
            $('#benef').empty();
            $('#cuentas').empty();

            cuentasLoaded = []

            $.get('{!! route('transferManual.accountBook') !!}/' + valor , function (res) {
                if (res.ok) {
                    var cuentas = res.information.cuentas.length
                    
                    if (cuentas == 0) {
                        $.smallBox({
                            title: "Cliente no disponible",
                            content: `Cliente no posee cuentas ascociadas`,
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 8000
                        });
                    }
                    
                    $('#cuentas').append($("<option>", {
                        value: "",
                        text: "Seleccione..."
                    }));
                    for (var i = 0; i < cuentas; i++) {
                        $('#cuentas').append($("<option>", {
                            value: res.information.cuentas[i].ccuenta,
                            text: res.information.cuentas[i].cmoneda + ' ' + res.information.cuentas[i].ccuenta
                        }));
                        cuentasLoaded.push(res.information.cuentas[i])
                    }
                    $('#cuentas').trigger('optionsLoaded');
                } else {
                    $.smallBox({
                        title: "Error",
                        content: res.msg,
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            })
        })

        $("#cuentas").on('change', function () {
            let valor = $("#cliente").val();
            $('#benef').empty();
            $('#buscadorClienteBeneficiario').val("");

            $('#benef').append($("<option>", {
                value: "",
                text: "Seleccione..."
            }));

            var current_cmoneda = null;
            for(var i = 0; i < cuentasLoaded.length; i++){
                if(cuentasLoaded[i] !== undefined && cuentasLoaded[i]['ccuenta'] == $(`#cuentas`).val()){
                    current_cmoneda = cuentasLoaded[i]['cmoneda'];
                }
            }

            $(`#monedaBuscadorCuentaCliente`).val(current_cmoneda)

            if ($(`#is_gasto_administrativo`).is(":checked")) {
                if($(`#cuentas`).val() != null && $(`#cuentas`).val() != ''){
                    $.get('{!! route('transferManual.addressBookExtGastosAdmin') !!}/' + current_cmoneda, function (res) {
                        if (res.ok) {
                            var benef = res.information.benef.length
                            $('#benef').append($("<option>", {
                                value: "new",
                                text: "Otro beneficiario"
                            }));
                            for (var j = 0; j < benef; j++) {
                                $('#benef').append($("<option>", {
                                    value: res.information.benef[j].benef_cod,
                                    text: `${res.information.benef[j].benef_benef_nomb} (...${res.information.benef[j].benef_benef_cta.slice(-5)})`
                                }));
                            }
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: res.msg,
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    })
                }
            } else {
                if($(`#cuentas`).val() != null && $(`#cuentas`).val() != ''){
                    $.get('{!! route('transferManual.adressBook') !!}/' + valor + '/ext/' + current_cmoneda, function (res) {
                        if (res.ok) {
                            var benef = res.information.benef.length
                            $('#benef').append($("<option>", {
                                value: "new",
                                text: "Otro beneficiario"
                            }));
                            for (var j = 0; j < benef; j++) {
                                $('#benef').append($("<option>", {
                                    value: res.information.benef[j].benef_cod,
                                    text: `${res.information.benef[j].benef_benef_nomb} (...${res.information.benef[j].benef_benef_cta.slice(-5)})`
                                }));
                            }
                        } else {
                            $.smallBox({
                                title: "Error",
                                content: res.msg,
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    })
                }
            }
        });

        $("#benef").on('change', function () {
            if ($(this).val() == 'new') {
                $("#frmToExternal").show(300);
            } else {
                $("#frmToExternal").hide(300);
            }
        })

        $('#swiftBtnBeneficiary').on('change',function (e){
            $('#swiftBeneficiary').val(e.target.value)
        })

        $('#abaBtnBeneficiary').on('change',function (e){
            $('#abaBeneficiary').val(e.target.value)
        })

        $('#swiftBtnIntermediary').on('change',function (e){
            $('#swiftIntermediary').val(e.target.value)
        })

        $('#abaBtnIntermediary').on('change',function (e){
            $('#abaIntermediary').val(e.target.value)
        })

        $('#swiftBeneficiary').on('keyup',function(e){
            var btn = $('#swiftBtnBeneficiary')
            if((e.key === 'Enter' || e.keyCode === 13) && btn.attr('disabled',false)){
                btn.click()
            }
            else{
                if ($('#swiftBeneficiary').val().length >= 8){
                    btn.attr('disabled',false)
                    btn.removeClass('searchBtn')
                }
                else{
                    btn.attr('disabled',true)
                    btn.addClass('searchBtn')
                }
            }
        })

        $('#abaBeneficiary').on("keyup",function(e){
            var btn =$('#abaBtnBeneficiary')
            if((e.key === 'Enter' || e.keyCode === 13) && btn.attr('disabled',false)){
                btn.click()
            }
            else {
                if ($('#abaBeneficiary').val().length >= 8) {
                    btn.prop('disabled', false)
                    btn.removeClass('searchBtn')
                } else {
                    btn.prop('disabled', true)
                    btn.addClass('searchBtn')
                }
            }
        })

        $('#swiftIntermediary').on('keyup',function(e){
            var btn =$('#swiftBtnIntermediary')
            if((e.key === 'Enter' || e.keyCode === 13) && btn.attr('disabled',false)){
                btn.click()
            }
            else {
                if ($('#swiftIntermediary').val().length >= 8) {
                    btn.prop('disabled', false)
                    btn.removeClass('searchBtn')
                } else {
                    btn.prop('disabled', true)
                    btn.addClass('searchBtn')
                }
            }
        })

        $('#abaIntermediary').on('keyup',function(e){
            var btn =$('#abaBtnIntermediary')
            if((e.key === 'Enter' || e.keyCode === 13) && btn.attr('disabled',false)){
                btn.click()
            }
            else {
                if ($('#abaIntermediary').val().length >= 8) {
                    btn.prop('disabled', false)
                    btn.removeClass('searchBtn')
                } else {
                    btn.prop('disabled', true)
                    btn.addClass('searchBtn')
                }
            }
        })

        $("#cmdSave").on('click', function (e) {
            e.preventDefault();
            $("#formulario").submit();
        });

        /**
         * Validador de campos,
         * Verifica que el monto no sea mayor al saldo de la cuenta seleccionada
         */
        $.validator.addMethod("balance", function (amount, element) {
            amount = amount.replace(/[\,\.]/g, '');

            var balance = $("#from").find(":selected").data('balance');

            amount = amount.replace(/[\,\.]/g, '');
            amount = parseInt(amount) / 100;

            if (amount > balance) {
                return false;
            } else {
                return true;
            }
        }, formatFormError("El importe ingresado es mayor al saldo disponible"));

        /**
         * Validador de campos,
         * Verifica que el monto no sea menor a 1$?1E
         */
        $.validator.addMethod("minimo", function (amount, element) {

            amount = amount.replace(/[\,\.]/g, '');
            amount = parseInt(amount) / 100;

            if (amount < 1) {
                return false;
            } else {
                return true;
            }
        }, formatFormError("El importe ingresado debe ser mayor a 1"));

        $("#cuentas").on('change', function () {
            limitacionMonto()
        })
        $("#cuentas").on('optionsLoaded', function () {
            limitacionMonto()
        })
        $("#monto").on('keyup', function () {
            limitacionMonto()
        })

        $("#formulario").validate({
            ignore: "",
            rules: {},
            messages: {
                cliente: {
                    required: formatFormError("El cliente es requerido")
                },
                monto: {
                    required: formatFormError("El monto es requerido")
                },
                buscadorCliente: {
                    required: formatFormError("El cliente es requerido")
                },
                cuentas: {
                    required: formatFormError("La cuenta es requerida")
                },
                concepto: {
                    required: formatFormError("El concepto es requerido")
                },
                cuenta_nostro: {
                    required: formatFormError("La Cuenta Nostro es requerida")
                },
                benef: {
                    required: formatFormError("El beneficiario es requerido")
                },
                memo: {
                    required: formatFormError("La descripción del pago es requerida")
                },
                benef_benef_nomb: {
                    required: formatFormError("El nombre del beneficiario es requerido")
                },
                benef_benef_cta: {
                    required: formatFormError("El número de cuenta del beneficiario es requerido")
                },
                benef_benef_dir: {
                    required: formatFormError("La dirección del beneficiario es requerida")
                },
                benef_bco1_nomb: {
                    required: formatFormError("El nombre del banco es requerido")
                },
                benef_bco1_dir: {
                    required: formatFormError("La dirección del banco es requerida")
                },
                tran_bco1_country: {
                    required: formatFormError("El país del banco es requerido")
                }
            },
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                var data = $("#formulario").serializeArray();

                $("#cmdSave").prop('disabled', true)

                $.ajax({
                    url: '{!! route('transfers.confirm.data.external') !!}',
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        
                        if ($(`#is_gasto_administrativo`).is(":checked")) {
                            var urlConfirmExternal = "{!! route('transfers.confirm.externalGastoAdmin') !!}"
                        } else {
                            var urlConfirmExternal = "{!! route('transfers.confirm.external') !!}"
                        }
                        
                        $.post(urlConfirmExternal, data, function (response) {

                            if(response.ok == true){

                                var modal = $("#remoteModal").modal({show: false});
                                var modal_content = $("#remoteModal .modal-content");
                                modal.modal({backdrop: 'static', keyboard: false});
                                modal.modal("show");
                                if ($(`#is_gasto_administrativo`).is(":checked")) {
                                    loadURLCustom("{!! route('transferManual.formExternalConfirmGastoAdmin') !!}", modal_content, data);
                                } else {
                                    loadURLCustom("{!! route('transferManual.formExternalConfirm') !!}", modal_content, data);
                                }
                                
                            }

                            // dump data to container
                            $(".actions").css({
                                opacity: '0.0'
                            }).html(response).delay(50).animate({
                                opacity: '1.0'
                            }, 300);
                        });
                    },
                    error: function(jqXHR, textStatus, errorThrown) {

                        // Esta parte se ejecuta si hay un error (status 4xx o 5xx)

                        $("#cmdSave").prop('disabled', false)

                        // Verificamos si el error es específicamente por validación (422)
                        if (jqXHR.status === 422) {

                            if(jqXHR.responseJSON.validationErrors != undefined && jqXHR.responseJSON.validationErrors != null){
                                let validationErrors = jqXHR.responseJSON.validationErrors
                                const formId = 'formulario';
                                const formFields = $(`#${formId} input, #${formId} select, #${formId} textarea`)
                                formFields.each(function (idx, elment) {
                                    const fieldId = $(this).attr('id'); 
                                    if(validationErrors[fieldId] != undefined){
                                        printValidationMsg(validationErrors[fieldId], `validation-${fieldId}`)
                                    }
                                })

                                $.smallBox({
                                    title: "Error de Validación",
                                    content: "Por favor, revise los campos marcados en rojo.",
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                            }

                            if(jqXHR.responseJSON?.cancelBanks == true){

                                $("#cmdSave").prop('disabled', false)

                                let str="\n"+
                                    "El banco beneficiario seleccionado por usted, no está\n" +
                                    "en nuestra lista de contrapartes aceptadas, por\n" +
                                    "favor seleccione otra institución."

                                $.smallBox({
                                    title: jqXHR.responseJSON.title != undefined ? jqXHR.responseJSON.title : "Error banco beneficiario",
                                    content: str,
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });

                            }
                            if(jqXHR.responseJSON.ok == false){

                                $("#cmdSave").prop('disabled', false)

                                $.smallBox({
                                    title: jqXHR.responseJSON.title != undefined ? jqXHR.responseJSON.title : "Error validación",
                                    content: jqXHR.responseJSON.msg,
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });

                            }
                        } else {
                            // Manejar otros tipos de errores (500, 404, etc.)
                            $.smallBox({
                                title: "Error Inesperado",
                                content: "Ocurrió un error en el servidor. Por favor, intente más tarde.",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    }
                });

            }
        });

        function limitacionMonto(){
            printValidationMsg("", "validation-monto")
            if (!$(`#is_gasto_administrativo`).is(":checked")) {
                if(cuentasLoaded.length > 0){
                    for(var i = 0; i < cuentasLoaded.length; i++){
                        if(cuentasLoaded[i] !== undefined && cuentasLoaded[i]['ccuenta'] == $(`#cuentas`).val()){
                            var montoInput = $(`#monto`).val().replace(/,/g, '');
                            if(parseFloat(montoInput) > parseFloat(cuentasLoaded[i]['saldoObj']['saldomonedacuenta'])){
                                printValidationMsg("Sobrepasado el saldo de la cuenta", "validation-monto")
                                $(`#monto`).val( $(`#monto`).val().slice(0, -1) )
                            }
                        }
                    }
                }
            }
        }

        $(`#buscadorCliente`).keypress(function (e) {
            if (e.which == 13|| e.keyCode === 13) {
                e.preventDefault();
                $('#ebankBuscar').click();
            }
        })

        $(`#buscadorClienteBeneficiario`).keypress(function (e) {
            if (e.which == 13|| e.keyCode === 13) {
                e.preventDefault();
                $('#ebankBuscarClienteBeneficiario').click();
            }
        })

        $(`#buscadorCliente-requiredIcon`).show(300)
        $(`#cliente-requiredIcon`).show(300)
        $(`#buscadorClienteBeneficiario-requiredIcon`).hide(300)
        $(`#concepto-requiredIcon`).hide(300)
        $(`#cuenta_nostro-requiredIcon`).hide(300)

        $(`#is_gasto_administrativo`).change(function () {

            $('#benef').empty();
            $('#cuentas').empty();

            if ($(this).is(":checked")) {
                $(`#buscadorCliente`).val('')
                $(`#buscadorCliente`).prop('disabled', true)
                $(`#buscadorCliente-requiredIcon`).hide(300)
                $(`#ebankBuscar`).prop('disabled', true)
                $(`#cliente`).val('')
                $(`#cliente`).prop('disabled', true)
                $(`#cliente-requiredIcon`).hide(300)
                $(`#divBlockCliente`).hide(300)
                $(`#cuentas-label-str`).text(`Cuenta administrativa`)

                cuentasLoaded = []
                $('#cuentas').append($("<option>", {
                    value: "",
                    text: "Seleccione..."
                }));
                cuentasGastosAdministrativos.forEach(e => {
                    $('#cuentas').append($("<option>", {
                        value: e.ccuenta,
                        text: `${e.moneda} ${e.ccuenta}`
                    }));

                    cuentasLoaded.push({
                        'cmoneda': e.moneda,
                        'ccuenta': e.ccuenta
                    })
                })

                $(`#divBlockConceptoExternasCore`).show(300)
                $(`#concepto-requiredIcon`).show(300)
                $(`#cuenta_nostro-requiredIcon`).show(300)
                
            } else {

                $(`#divBlockCliente`).show(300)
                $(`#buscadorCliente`).val('')
                $(`#buscadorCliente`).prop('disabled', false)
                $(`#buscadorCliente-requiredIcon`).show(300)
                $(`#ebankBuscar`).prop('disabled', false)
                $(`#cliente`).val('')
                $(`#cliente`).prop('disabled', false)
                $(`#cliente-requiredIcon`).show(300)
                $(`#cuentas-label-str`).text(`Cuenta del cliente`)
                $(`#divBlockConceptoExternasCore`).hide(300)
                $(`#concepto-requiredIcon`).hide(300)
                $(`#cuenta_nostro-requiredIcon`).hide(300)

                cuentasLoaded = []

            }
        })

        $('#benef').select2({
            dropdownParent: $('#divBlockBeneficiario'),
            placeholder: 'Seleccione...',
            language: {
                noResults: function() {
                    return "No se encontraron resultados";
                }
            }
        })
        $('#tran_benef_country').select2({
            dropdownParent: $('#div_tran_benef_country'),
            placeholder: 'Seleccione...',
            language: {
                noResults: function() {
                    return "No se encontraron resultados";
                }
            }
        })
        $('#tran_bco1_country').select2({
            dropdownParent: $('#div_tran_bco1_country'),
            placeholder: 'Seleccione...',
            language: {
                noResults: function() {
                    return "No se encontraron resultados";
                }
            }
        })
        $('#tran_bco2_country').select2({
            dropdownParent: $('#div_tran_bco2_country'),
            placeholder: 'Seleccione...',
            language: {
                noResults: function() {
                    return "No se encontraron resultados";
                }
            }
        })

    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {
        var e = $("#monto");
        e.priceFormat({
            centsSeparator: '.',
            thousandsSeparator: ',',
            limit: parseInt('20'),
            centsLimit: parseInt('2')
        });
    });

</script>
