<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset style="padding: 0;">
            <input type="hidden" name="rDate" id="rDate" value="{!! $requestDate->format('Y-m-d') !!}" />
            <input type="hidden" name="vDate" id="vDate" value="{!! $valueDate->format('Y-m-d') !!}" />

            <div class="custom-card" style="padding-bottom: 0px;">
                @include(
                    'components.form.buscador-cliente-core',
                    [
                        'selectorName' => 'cliente',
                        'buscadorName' => 'buscadorCliente',
                        'labelBuscador' => 'Buscar Cliente',
                        'labelComboUsuarios' => 'Cliente',
                        'required' => true,
                        'dataComboUsuarios' => isset($selectData) ? $selectData : null,
                        'selectedUsuario' => isset($selectEbankingClient) ? $selectEbankingClient->acceso_cod_cli : '',
                        'enableMsgErrorDiv' => true,
                        'rowClass' => 'row custom-padding-row'
                    ]
                )
                <div class="row custom-padding-row">
                    <div class="col col-6">
                        <div class="form-group">
                            <label class="label" for="cuentas">Cuentas del Cliente:
                                <star class="star text-danger">*</star>
                            </label>
                            <select name="cuentas" id="cuentas" 
                                required 
                                class="form-control form-control-sm" style="width: 100%;"
                            >
                                <option value="" selected disabled>Seleccione...</option>
                            </select>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-cuentas"></div>
                    </div>
                    <div class="col col-6">
                        <div class="form-group" id="divBlockBeneficiario">
                            <label class="label" for="benef">Beneficiario:
                                <star class="star text-danger">*</star>
                            </label>
                            <select name="benef" id="benef" 
                                    required 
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
                            'required' => true,
                            'value' => "0"
                        ])
                        <div class="form-invalid-msg text-danger" id="validation-monto"></div>
                    </div>
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="memo">Descripción de Pago:
                                <star class="star text-danger">*</star>
                            </label>
                            <textarea name="memo" id="memo" rows="4" class="form-control" 
                                required 
                                style="resize: none !important;"
                            ></textarea>
                            <div class="form-invalid-msg text-danger" id="validation-memo"></div>
                        </div>
                    </div>
                </div>
                <div class="row custom-padding-row" style="margin-top: 20px !important;">
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="generatorClient">Nombre del Cliente Generador:
                                <star class="star text-danger">*</star>
                            </label>
                            <input type="text" class="form-control" name="generatorClient"
                                id="generatorClient" maxlength="200" value=""
                                required
                            />
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-generatorClient"></div>
                    </div>
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="bancamigaAccount">ID Usuario:
                                <star class="star text-danger">*</star>
                            </label>
                            <input type="text" class="form-control" name="bancamigaAccount"
                                id="bancamigaAccount" maxlength="30" value=""
                                required
                            />
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-bancamigaAccount"></div>
                    </div>
                </div>
                <div class="row custom-padding-row" style="margin-top: 20px !important;">
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="cli_bncmiga_adress">Dirección del Pagador:
                                <star class="star text-danger">*</star>
                            </label>
                            <textarea type="text" class="form-control"  name="cli_bncmiga_adress" 
                                id="cli_bncmiga_adress" style="resize: none !important;"
                            ></textarea>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-cli_bncmiga_adress"></div>
                    </div>
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label class="label" for="cli_bncmiga_account">Nro. Cuenta Bancamiga:
                                <star class="star text-danger">*</star>
                            </label>
                            <input type="text" class="form-control text-right" name="cli_bncmiga_account"
                                id="cli_bncmiga_account" maxlength="20" value=""
                                required
                            />
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-cli_bncmiga_account"></div>
                    </div>
                </div>
            </div>

            {{-- Creación de nuevo beneficiario cuando aplique --}}
            <div id="frmToExternal" class=" p-2" style="display: none">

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
                        <div class="col  col-md-4">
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
                                <label class="label" for="tran_benef_country">País:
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
                                <label class="label" for="benef_benef_dir">Dirección del Beneficiario:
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
                                Detalles del Banco Beneficiario
                            </h5>
                        </div>
                    </div>
                    <div class="row custom-padding-row" style="padding-top: 1em;">
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_nomb">Banco Beneficiario:
                                    <star class="star text-danger">*</star>
                                </label>
                                <input type="text" class="form-control" name="benef_bco1_nomb" id="benef_bco1_nomb"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_nomb"></div>
                        </div>
                        <div class="col col-md-4">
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
                                <label class="label" for="benef_bco1_dir">Direccion Física:
                                    <star class="star text-danger">*</star>
                                </label>
                                <textarea type="text" class="form-control"  name="benef_bco1_dir" 
                                    id="benef_bco1_dir" style="resize: none !important;"></textarea>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_dir"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_aba">Número Aba:</label>
                                <input type="text" class="form-control" name="benef_bco1_aba" id="benef_bco1_aba" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_aba"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_swift">Número Swift:</label>
                                <input type="text" class="form-control" name="benef_bco1_swift" id="benef_bco1_swift" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco1_swift"></div>
                        </div>
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco1_iban">Número de cuenta / Número IBAN:</label>
                                <input type="text" class="form-control" name="benef_bco1_iban" id="benef_bco1_iban" />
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
                        <div class="col col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco2_nomb">Banco intermediario</label>
                                <input type="text" class="form-control" name="benef_bco2_nomb" id="benef_bco2_nomb"/>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_nomb"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group" id="div_tran_bco2_country">
                                <label class="label" for="tran_bco2_country">País:</label>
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
                                <label class="label" for="benef_bco2_dir">Dirección Física:</label>
                                <textarea type="text" class="form-control"  name="benef_bco2_dir" 
                                    id="benef_bco2_dir" style="resize: none !important;"></textarea>
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_dir"></div>
                        </div>
                    </div>
                    <div class="row custom-padding-row">
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco2_aba">Número Aba:</label>
                                <input type="text" class="form-control" name="benef_bco2_aba" id="benef_bco2_aba" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_aba"></div>
                        </div>
                        <div class="col  col-md-4">
                            <div class="form-group">
                                <label class="label" for="benef_bco2_swift">Número Swift:</label>
                                <input type="text" class="form-control" name="benef_bco2_swift" id="benef_bco2_swift" />
                            </div>
                            <div class="form-invalid-msg text-danger" id="validation-benef_bco2_swift"></div>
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
    // Load form valisation dependency

    pageSetUp();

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
            
            if($(`#cuentas`).val() != null && $(`#cuentas`).val() != ''){
                $.get('{!! route('transferManual.adressBook') !!}/' + valor + '/bancamigaExt/' + current_cmoneda, function (res) {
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
        });

        $("#benef").on('change', function () {
            if ($(this).val() == 'new') {
                $("#frmToExternal").show(300);
            } else {
                $("#frmToExternal").hide(300);
            }
        })

        $("#cmdSave").on('click', function (e) {
            e.preventDefault();
            $("#formulario").submit();
        })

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
        }, formatFormError("El importe ingresado es mayor al saldo disponible"))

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
        }, formatFormError("El importe ingresado debe ser mayor a 1"))

        /**
         * Validador de campos,
         * Verifica que el que el campo dependa de la opcion
         */
        $.validator.addMethod("is_new_benef", function (value, element) {
            if ($("#benef").val() == 'new') {
                return (value != "");
            }
            return true;
        }, formatFormError("Este campo es requerido"));

        $("#formulario").validate({
            ignore: "",
            rules: {
                cliente: {
                    required: true
                },
                monto: {
                    required: true,
                    balance: true,
                    minimo: true
                },
                tran_benef_country: {
                    is_new_benef: true,
                },
                buscadorCliente:{
                    required: true
                },
                cuentas: {
                    required: true
                },
                benef: {
                    required: true
                },
                memo: {
                    required: true
                },
                generatorClient: {
                    required: true
                },
                bancamigaAccount: {
                    required: true
                },
                cli_bncmiga_adress: {
                    required: true
                },
                cli_bncmiga_account: {
                    required: true
                },
                benef_benef_nomb: {
                    is_new_benef: true
                },
                benef_benef_cta: {
                    is_new_benef: true
                },
                tran_benef_country: {
                    is_new_benef: true
                },
                benef_benef_dir: {
                    is_new_benef: true
                },
                benef_bco1_nomb: {
                    is_new_benef: true
                },
                tran_bco1_country: {
                    is_new_benef: true
                },
                benef_bco1_dir: {
                    is_new_benef: true
                }
            },
            messages: {
                cliente: {
                    required: formatFormError("El cliente es requerido")
                },
                monto: {
                    required: formatFormError("El monto es requerido")
                },
                buscadorCliente:{
                    required: formatFormError("El cliente es requerido")
                },
                cuentas: {
                    required: formatFormError("La cuenta es requerida")
                },
                benef: {
                    required: formatFormError("El beneficiario es requerido")
                },
                memo: {
                    required: formatFormError("La descripción es requerida")
                },
                generatorClient: {
                    required: formatFormError("El nombre del cliente generador es requerido")
                },
                bancamigaAccount: {
                    required: formatFormError("El ID de usuario es requerido")
                },
                cli_bncmiga_adress: {
                    required: formatFormError("La dirección del pagador es requerida")
                },
                cli_bncmiga_account: {
                    required: formatFormError("El número de cuenta Bancamiga es requerido")
                }
            },
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                var data = $("#formulario").serializeArray();

                $("#cmdSave").prop('disabled', true)

                $.ajax({
                    url: '{!! route('transfers.confirm.data.bancamigaExternal') !!}',
                    type: 'POST',
                    data: data,
                    success: function (response) {

                        // Esta parte se ejecuta solo si la respuesta es exitosa (status 2xx)
                        // El código que estaba en el `else` va aquí.
                        $.post('{!! route('transfers.confirm.bancamigaExternal') !!}', data, function (response) {

                            if(response.ok == true){
                                var modal = $("#remoteModal").modal({show: false});
                                var modal_content = $("#remoteModal .modal-content");
                                modal.modal({backdrop: 'static', keyboard: false});
                                modal.modal("show");
                                loadURLCustom("{!! route('transferManual.formBancamigaExternalConfirm') !!}", modal_content, data);
                            } else {
                                $.smallBox({
                                    title: response.title != undefined ? response.title :"Algún error de validación",
                                    content: response.msg,
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                                return
                            }

                            // dump data to container
                            $(".actions").css({
                                opacity: '0.0'
                            }).html(response).delay(50).animate({
                                opacity: '1.0'
                            }, 300);
                        })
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

                            if(jqXHR.responseJSON.ok !== undefined && jqXHR.responseJSON.ok == false){

                                $.smallBox({
                                    title: "Error de validación",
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
                })
            }
        })

        $(`#buscadorCliente`).keypress(function (e) {
            if (e.which == 13|| e.keyCode === 13) {
                e.preventDefault();
                $('#ebankBuscar').click();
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

    }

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
