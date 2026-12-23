<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        <fieldset>
            <div class="row custom-padding-row">
                @include(
                    'components.form.checkbox',
                    [
                        'label'=>'Gasto administrativo',
                        'name'=>'is_gasto_administrativo',
                        'checked' => "",
                        'col'=>'12'
                ])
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
                            class="form-control form-control-sm"
                            style="width: 100%;"
                        >
                            <option value="" selected disabled>Seleccione...</option>
                        </select>
                        <div class="form-invalid-msg text-danger" id="validation-cuentas"></div>
                    </div>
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
                        <div class="form-invalid-msg text-danger" id="validation-benef"></div>
                    </div>
                </div>
            </div>
            <div id="divBlockClienteBeneficiario" style="display: none;">
                @include(
                'components.form.buscador-cuentacliente-core',
                [
                    'selectorName' => 'cliente_beneficiario',
                    'buscadorName' => 'buscadorClienteBeneficiario',
                    'labelBuscador' => 'Buscar beneficiario',
                    'labelComboClientes' => 'Beneficiario',
                    'dataComboClientes' => isset($selectData) ? $selectData : null,
                    'enableMsgErrorDiv' => true,
                    'rowClass' => 'row custom-padding-row',
                    'idBuscarBtn' => 'ebankBuscarClienteBeneficiario'
                ])
                <input type="hidden" id="monedaBuscadorCuentaCliente" name="monedaBuscadorCuentaCliente" />
            </div>
            <div class="row custom-padding-row">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', [
                        'label' => 'Monto',
                        'name' => 'monto',
                        'value' => "0"
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-monto"></div>
                </div>
                <div class="col col-md-6">
                    <div class="form-group">
                        <label for="memo" class="label">Descripcion de Pago:
                            <star class="star text-danger">*</star>
                        </label>
                        <textarea name="memo" id="memo" rows="4" class="form-control" style="resize: none !important;"></textarea>
                        <div class="form-invalid-msg text-danger" id="validation-memo"></div>
                    </div>
                </div>
            </div>

            <div class="row custom-padding-row" id="divBlockConceptoInternasCore" style="display: none;">
                <div class="col col-md-6">
                    @include(
                    'components.form.buscador-conceptostrxinternas-core',
                    [
                        'selectorName' => 'concepto',
                        'enableMsgErrorDiv' => true,
                        'enableSelect2' => true,
                        'placeholder' => 'Seleccione...'
                    ])
                </div>
            </div>

            {{-- Creación de nuevo beneficiario cuando aplique --}}
            <div id="frmTo" class=" p-2">
                <hr style="padding-top: 1rem; padding-bottom: 1rem;"/>
                <div class="row mb-2">
                    <div class="col  col-12">
                        <h5 class="card-title">
                            Detalles del Beneficiario Final
                        </h5>
                    </div>
                </div>
                <div class="row custom-padding-row" style="padding-top: 1em;">
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label for="benef_benef_nomb" class="label">Nombre del Beneficiario
                                <star class="star text-danger">*</star>
                            </label>
                            <input type="text" class="form-control" name="benef_benef_nomb"
                                id="benef_benef_nomb"
                                value="{!! isset($old->benef_benef_nomb)?$old->benef_benef_nomb:'' !!}"/>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-benef_benef_nomb"></div>
                    </div>
                    <div class="col  col-md-6">
                        <div class="form-group">
                            <label for="benef_benef_cta" class="label">Cuenta del Beneficiario
                                <star class="star text-danger">*</star>
                            </label>
                            <input type="text" class="form-control" name="benef_benef_cta" id="benef_benef_cta"/>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-benef_benef_cta"></div>
                    </div>
                </div>
                <div class="row custom-padding-row">
                    <div class="col col-md-6">
                        <div class="form-group">
                            <label for="benef_benef_mail" class="label">Correo del Beneficiario</label>
                            <input type="text" class="form-control" name="benef_benef_mail"
                                id="benef_benef_mail">
                            <div class="form-invalid-msg text-danger" id="validation-benef_benef_mail"></div>
                        </div>
                        
                    </div>
                    <div class="col  col-md-6">
                        <div class="form-group">
                            <label for="benef_benef_dir" class="label">Dirección del Beneficiario
                                <star class="star text-danger">*</star>
                            </label>
                            <textarea type="text" class="form-control"  name="benef_benef_dir" 
                                id="benef_benef_dir" style="resize: none !important;"></textarea>
                        </div>
                        <div class="form-invalid-msg text-danger" id="validation-benef_benef_dir"></div>
                    </div>
                </div>
            </div>
        </fieldset>
        <input type="hidden" name="rDate" value="{!! $requestDate->format('Y-m-d') !!}">
        <input type="hidden" name="vDate" value="{!! $valueDate->format('Y-m-d') !!}">
        <input type="hidden" name="rDate" value="{!! $requestDate->format('Y-m-d') !!}">
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-arrow-right"></i>
        Siguiente
    </button>
</div>
<script>

    pageSetUp();

    var cuentasLoaded = []

    var cuentasGastosAdministrativos = @json($cuentasGastosAdministrativos)

    var pagefunction = function () {

        const dataTableApi = $('#datatable').DataTable();

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        $("#frmTo").hide(300);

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
        });

        $("#cuentas").on('change', function () {
            let valor = $("#cliente").val();
            $('#benef').empty();
            $('#cliente_beneficiario').empty();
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
            
            if (!$(`#is_gasto_administrativo`).is(":checked")) {

                if($(`#cuentas`).val() != null && $(`#cuentas`).val() != ''){

                    $.get('{!! route('transferManual.adressBook') !!}/' + valor + '/int/' + current_cmoneda, function (res) {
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
                $("#frmTo").show(300);
            } else {
                $("#frmTo").hide(300);
            }
        });

        $("#cuentas").on('change', function () {
            limitacionMonto()
        })
        $("#cuentas").on('optionsLoaded', function () {
            limitacionMonto()
        })
        $("#monto").on('keyup', function () {
            limitacionMonto()
        })

        function loadInternalConfirmContent(url, modal_content, data) {
            modal_content.html('<h1 class="ajax-loading-animation"><i class="fa fa-cog fa-spin"></i> Loading...</h1>');
            $.ajax({
                type: 'POST',
                url: url,
                data: data,
                dataType: 'html',
                success: function (html) {
                    modal_content.css({ opacity: '0.0' }).html(html).delay(50).animate({ opacity: '1.0' }, 300);
                },
                error: function (jqXHR) {
                    $("#remoteModal").modal('hide');
                    $("#cmdExe").prop('disabled', false);
                    if (jqXHR.status === 422 && jqXHR.responseJSON && jqXHR.responseJSON.ok === false) {
                        $.smallBox({
                            title: jqXHR.responseJSON.title !== undefined ? jqXHR.responseJSON.title : "Error de validación",
                            content: jqXHR.responseJSON.msg,
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                    } else {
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

        // Registration validation script
        $("form#formulario").validate({
            ignore: "",
            // Rules for form validation
            rules: { },
            // Messages for form validation
            messages: {
                cliente: {
                    required: formatFormError("El cliente es requerido CALLBACK LN 396")
                },
                cliente_beneficiario: {
                    required: formatFormError("El beneficiario es requerido CALLBACK LN 399")
                },
                cuentas: {
                    required: formatFormError("La cuenta es requerida")
                },
                benef: {
                    required: formatFormError("El beneficiario es requerido")
                },
                monto: {
                    required: formatFormError("El monto es requerido")
                },
                memo: {
                    required: formatFormError("La descripción es requerida")
                },
                concepto: {
                    required: formatFormError("El concepto es requerido")
                },
                benef_benef_nomb: {
                    required: formatFormError("El nombre del beneficiario es requerido")
                },
                benef_benef_cta: {
                    required: formatFormError("La cuenta del beneficiario es requerida")
                },
                benef_benef_dir: {
                    required: formatFormError("La dirección del beneficiario es requerida")
                }
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(".form-invalid-msg").empty();

                var data = $("#formulario").serializeArray();

                $("#cmdExe").prop('disabled', true)

                $.ajax({
                    url: "{!! route('transfers.confirm.data.internal') !!}",
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function (response) {
                        if (response.ok === false) {
                            $("#cmdExe").prop('disabled', false);
                            $.smallBox({
                                title: response.title !== undefined ? response.title : "Error de validación",
                                content: response.msg,
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            return;
                        }

                        var modal = $("#remoteModal").modal({show: false});
                        var modal_content = $("#remoteModal .modal-content");
                        modal.modal({backdrop: 'static', keyboard: false});
                        modal.modal("show");

                        var confirmUrl = $(`#is_gasto_administrativo`).is(":checked")
                            ? "{!! route('transferManual.formInternalConfirmGastoAdmin') !!}"
                            : "{!! route('transferManual.formInternalConfirm') !!}";

                        loadInternalConfirmContent(confirmUrl, modal_content, data);

                        $(".actions").css({
                            opacity: '0.0'
                        }).html(response).delay(50).animate({
                            opacity: '1.0'
                        }, 300);
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        $("#cmdExe").prop('disabled', false)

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
                                    title: jqXHR.responseJSON.title !== undefined ? jqXHR.responseJSON.title : "Error de Validación",
                                    content: "Por favor, revise los campos marcados en rojo.",
                                    color: "#C46A69",
                                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                    timeout: 4000
                                });
                            }

                            if(jqXHR.responseJSON.ok !== undefined && jqXHR.responseJSON.ok == false){

                                $.smallBox({
                                    title: jqXHR.responseJSON.title !== undefined ? jqXHR.responseJSON.title : "Error de validación",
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

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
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
        $(`#cliente_beneficiario-requiredIcon`).hide(300)
        $(`#concepto-requiredIcon`).hide(300)

        $(`#is_gasto_administrativo`).change(function () {

            $('#benef').empty();
            $('#cuentas').empty();

            $('#monto').val("0.00");
            $('#memo').val("");

            if ($(this).is(":checked")) {
                $(`#buscadorCliente`).val('')
                $(`#buscadorCliente`).prop('disabled', true)
                $(`#buscadorCliente-requiredIcon`).hide(300)
                $(`#ebankBuscar`).prop('disabled', true)
                $(`#cliente`).val('')
                $(`#cliente`).prop('disabled', true)
                $(`#cliente-requiredIcon`).hide(300)
                $(`#divBlockCliente`).hide(300)
                $(`#divBlockBeneficiario`).hide(300)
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

                $(`#benef`).prop('disabled', false)
                $(`#divBlockClienteBeneficiario`).show(300)
                $(`#buscadorClienteBeneficiario`).val('')
                $(`#buscadorClienteBeneficiario`).prop('disabled', false)
                $(`#buscadorClienteBeneficiario-requiredIcon`).show(300)
                $(`#idBuscarBtn`).prop('disabled', false)
                $(`#cliente_beneficiario`).prop('disabled', false)
                $(`#cliente_beneficiario-requiredIcon`).show(300)
                $(`#divBlockConceptoInternasCore`).show(300)
                $(`#concepto-requiredIcon`).show(300)

                $("#frmTo").hide(300);

            } else {
                $(`#buscadorCliente`).val('')
                $(`#buscadorCliente`).prop('disabled', false)
                $(`#buscadorCliente-requiredIcon`).show(300)
                $(`#ebankBuscar`).prop('disabled', false)
                $(`#cliente`).val('')
                $(`#cliente`).prop('disabled', false)
                $(`#cliente-requiredIcon`).show(300)
                $(`#divBlockBeneficiario`).show(300)
                $(`#cuentas-label-str`).text(`Cuenta del cliente`)
                $(`#benef`).prop('disabled', false)
                $(`#divBlockCliente`).show(300)
                $(`#divBlockClienteBeneficiario`).hide(300)
                $(`#buscadorClienteBeneficiario`).val('')
                $(`#buscadorClienteBeneficiario`).prop('disabled', true)
                $(`#buscadorClienteBeneficiario-requiredIcon`).hide(300)
                $(`#idBuscarBtn`).prop('disabled', true)
                $(`#cliente_beneficiario`).prop('disabled', true)
                $(`#cliente_beneficiario-requiredIcon`).hide(300)
                $(`#divBlockConceptoInternasCore`).hide(300)
                $(`#concepto-requiredIcon`).hide(300)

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
