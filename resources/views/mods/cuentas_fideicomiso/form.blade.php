<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}
        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        @php
            $tieneMovInicial = $tieneMovimientoInicial ?? false;
            $montoReadonlyEdit = $oper == 'edit'
                && $item != null
                && isset($item->estado_cuenta)
                && (
                    $item->estado_cuenta === 'activa'
                    || ($item->estado_cuenta === 'inactiva' && $tieneMovInicial)
                );
        @endphp
        <fieldset>
            @include(
            'components.form.buscador-cliente-core',
            [
                'selectorName' => 'cliente',
                'buscadorName' => 'buscadorCliente',
                'labelBuscador' => 'Buscar cliente',
                'required' => true,
                'dataComboUsuarios' => isset($selectData) ? $selectData : null, 
                'selectedUsuario' => isset($selectEbankingClient) ? $selectEbankingClient->acceso_cod_cli : '',
                'enableMsgErrorDiv' => true
            ])
            <div class="row">
                <div class="col col-6" style="margin-top: 1em;">
                    @include(
                        'components.form.select', 
                        [ 
                            'name'=>'moneda',
                            'label'=>'Moneda', 
                            'data'=> [], 
                            'required'=>'true',
                            'col' => "", 
                        ]
                    )
                    <div class="form-invalid-msg text-danger" id="validationMoneda" style="margin-top: -1em;"></div>
                </div>
                <div class="col col-6" style="margin-top: 1em;">
                    @include(
                    'components.form.datepicker',
                    [
                        'name'=>'fecha_apertura',
                        'label' => 'Fecha de apertura <star class="star text-danger">*</star>',
                        'col' => "",
                        'value'=> ($item != null && isset($item->fecha_apertura) && $item->fecha_apertura != "") ? \Carbon\Carbon::parse($item->fecha_apertura)->format('d-m-Y') : '', 
                    ])
                    <div class="form-invalid-msg text-danger" id="validationFechaApertura" style="margin-top: -1em;"></div>
                </div>
            </div>
            <div class="row">
                <div class="col col-6" style="margin-top: 1em;">
                    @include(
                        'components.form.select', 
                        [ 
                            'name'=>'estado_cuenta',
                            'label'=>'Estado de cuenta', 
                            'selected'=> ($item != null && isset($item->estado_cuenta) && $item->estado_cuenta != "") ? $item->estado_cuenta : '', 
                            'data'=>$estadoDeCuenta, 
                            'required'=>'true',
                            'col' => "",
                            'optionClass' => 'text-uppercase'
                        ]
                    )
                    <div class="form-invalid-msg text-danger" id="validationEstadoCuenta" style="margin-top: -1em;"></div>
                </div>
                <div class="col col-6" style="margin-top: 1em;">
                    <section>
                        <div class="row">
                            <div class="col-12" style="padding-left: 15px;">
                                <label for="cta_ccuenta" class="label">Específicar un número de cuenta</label>
                            </div>
                        </div>
                        <div class="row" style="margin-left: 0; margin-right: 0;">    
                            <div class="col col-3" style="padding-left: 0; padding-right: 0;">
                                <label for="" class="input">
                                    <input type="text" name="cta_ccuenta" id="cta_ccuenta"
                                        maxlength="4" readonly
                                        value="{!! $prefijoNroCuenta !!}" 
                                        class="text-right"
                                    />
                                </label>
                            </div>
                            <div class="col col-9" style="padding-left: 0; padding-right: 0;">
                                <label for="" class="input">
                                    <i class="icon-append fa fa-comment"></i>
                                    <input type="text" name="cta_ccuenta" id="cta_ccuenta"
                                        maxlength="9" required
                                        value="{!! ($item != null && isset($item->cta_ccuenta) && $item->cta_ccuenta != "") ? str_replace($prefijoNroCuenta, "", $item->cta_ccuenta) : '' !!}" 
                                    />
                                </label>
                                <div class="form-invalid-msg text-danger" id="validationCtaCCuenta"></div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <div class="row">
                <div class="col col-6" style="margin-top: 1em;">
                    @include(
                        'components.form.text',
                        [
                            'name'=>'monto_inicial', 
                            'label'=>'Monto inicial', 
                            'class'=>'money', 
                            'required'=>true,
                            'value' => ($item != null && isset($item->monto) && $item->monto != "") ? $item->monto : '',
                            'readonly' => $montoReadonlyEdit,
                            'col' => '12',
                        ]
                    )
                    <div class="form-invalid-msg text-danger" id="validationMontoInicial" style="margin-top: -1em; clear: both;"></div>
                    @if($oper == 'edit' && $item != null && isset($item->estado_cuenta) && $item->estado_cuenta === 'inactiva' && $tieneMovInicial)
                        <div style="clear: both; width: 100%; box-sizing: border-box; margin-top: 0.35em;">
                            <p class="text-danger" style="width: 100%; margin-bottom: 0;">
                                El monto no puede modificarse porque la cuenta ya fue activada y existe movimiento inicial (tipo I) registrado.
                            </p>
                        </div>
                    @endif
                </div>

                <div class="col col-6" style="margin-top: 1em;">
                    @include(
                        'components.form.select', 
                        [ 
                            'name'=>'nombre_cuenta_fideicomiso_id',
                            'label'=>'Nombre de cuenta', 
                            'selected'=> ($item != null && isset($item->nombre_cuenta_fideicomiso_id) && $item->nombre_cuenta_fideicomiso_id != "") ? $item->nombre_cuenta_fideicomiso_id : '', 
                            'data'=>$nombresCuentas, 
                            'required'=>'true',
                            'col' => "",
                            'optionClass' => 'text-uppercase'
                        ]
                    )
                    <div class="form-invalid-msg text-danger" id="validationNombreCuenta" style="margin-top: -1em;"></div>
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
    <button type="button" class="btn btn-primary" id="cmdExe" onclick="doCmdExe();">
        <i class="fa fa-save"></i>
        @if($oper == 'edit')
            Editar cuenta de fideicomiso
        @else
            Crear cuenta de fideicomiso
        @endif
    </button>
</div>

<script>

    $.validator.addMethod("fechaNoMayorAHoy", function(value, element) {
        if (!value) {
            return true
        }

        // parsear la fecha en formato dd-mm-yy
        const partes = value.split('-')
        if (partes.length !== 3) {
            return false
        }

        const dia = parseInt(partes[0], 10)
        const mes = parseInt(partes[1], 10) - 1
        const anio = parseInt(partes[2], 10)

        // Validar que las partes sean números válidos
        if (isNaN(dia) || isNaN(mes) || isNaN(anio)) {
            return false;
        }

        // Crear objetos Date para la fecha ingresada y la fecha actual
        const fechaIngresada = new Date(anio < 100 ? anio + 2000 : anio, mes, dia)
        const hoy = new Date()
        hoy.setHours(0, 0, 0, 0); // Comparar solo la fecha, no la hora

        return fechaIngresada <= hoy;
    }, formatFormError(`La fecha ingresada no puede ser mayor a la fecha actual`));

    // pageSetUp()
    function doCmdExe(){
        $(".form-invalid-msg").empty();
        $("form#formulario").submit();
    }

    var pagefunction = function () {

        $(".form-invalid-msg").empty();

        $('.datepicker').datepicker({
            dateFormat: 'dd-mm-yy',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $.validator.addMethod("montoValido", function(value, element) {
            return this.optional(element) || /^\d{1,3}(,\d{3})*(\.\d{2})?$/.test(value);
        }, formatFormError(`Monto inicial es inválido`));

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {
                cliente: {
                    required: true,
                    digits: true
                },
                // tipo: {
                //     required: true,
                // },
                moneda: {
                    required: true,
                },
                fecha_apertura: {
                    required: true,
                    // date: true
                    fechaNoMayorAHoy: true,
                },
                estado_cuenta: {
                    required: true,
                },
                cta_ccuenta: {
                    required: true,
                    digits: true
                },
                monto_inicial: {
                    required: true,
                    montoValido: true
                },
                nombre_cuenta_fideicomiso_id: {
                    required: true
                }
            },
            messages: {
                cliente: {
                    required: formatFormError(`Cliente es requerido`),
                    digits: formatFormError(`Cliente es inválido`)
                },
                // tipo: {
                //     required: formatFormError(`Tipo es requerido`)
                // },
                moneda: {
                    required: formatFormError(`Moneda es requerido`)
                },
                fecha_apertura: {
                    required: formatFormError(`Fecha de apertura es requerido`),
                    date: formatFormError(`Fecha de apertura es inválida  opopop`)
                },
                estado_cuenta: {
                    required: formatFormError(`Estado de cuenta es requerido`)
                },
                cta_ccuenta: {
                    required: formatFormError(`Número de cuenta es requerido`),
                    digits: formatFormError(`Número de cuenta es inválido`)
                },
                monto_inicial: {
                    required: formatFormError(`Monto inicial es requerido`),
                    pattern: formatFormError(`Monto inicial es inválido`),
                },
                nombre_cuenta_fideicomiso_id: {
                    required: formatFormError(`Nombre de cuenta es requerido`),
                },
            },
            // Ajax form submition
            submitHandler: function (form) {

                $("#cmdExe").prop('disabled', true)

                $(form).ajaxSubmit({
                    success: function (reponse) {
                        if(reponse.result == true){

                            @if($oper == 'edit')
                                let msgSmallBox = "Cuenta de fideicomiso editada correctamente..."
                            @else
                                let msgSmallBox = "Cuenta de fideicomiso agregada correctamente..."
                            @endif
                            
                            $("#cmdExe").prop('disabled', false);
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Mensaje",
                                content: `<i class='fa fa-clock-o'></i> <i> ${msgSmallBox}</i>`,
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }else{

                            @if($oper == 'edit')
                                let msgSmallBox = "Error al intentar editar cuenta de fideicomiso..."
                            @else
                                let msgSmallBox = "Error al intentar agregar cuenta de fideicomiso..."
                            @endif

                            $("#cmdExe").prop('disabled', false)
                            ({
                                title: "Error",
                                content: `<i class='fa fa-clock-o'></i> <i> ${msgSmallBox}</i>`,
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

                        if(data.responseJSON.validationErrors != undefined && data.responseJSON.validationErrors != null){
                            let formErrs = data.responseJSON.validationErrors
                            if(formErrs.cliente != undefined){
                                printValidationMsg(formErrs.cliente, "validationcliente")
                            }
                            // if(formErrs.tipo != undefined){
                            //     printValidationMsg(formErrs.tipo, "validationTipo")
                            // }
                            if(formErrs.moneda != undefined){
                                printValidationMsg(formErrs.moneda, "validationMoneda")
                            }
                            if(formErrs.fecha_apertura != undefined){
                                printValidationMsg(formErrs.fecha_apertura, "validationFechaApertura")
                            }
                            if(formErrs.estado_cuenta != undefined){
                                printValidationMsg(formErrs.estado_cuenta, "validationEstadoCuenta")
                            }
                            if(formErrs.cta_ccuenta != undefined){
                                printValidationMsg(formErrs.cta_ccuenta, "validationCtaCCuenta")
                            }
                            if(formErrs.monto_inicial != undefined){
                                printValidationMsg(formErrs.monto_inicial, "validationMontoInicial")
                            }
                            if(formErrs.nombre_cuenta_fideicomiso_id != undefined){
                                printValidationMsg(formErrs.nombre_cuenta_fideicomiso_id, "validationNombreCuenta")
                            }
                        }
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
                error.insertAfter(element.parent());
            }
        })
        
        $(".money").on({
            "focus": function (event) {
                $(event.target).select();
            },
            "keyup": function (event) {
                $(event.target).val(function (index, value) {

                    if (String(value).length > 2) {

                        let monto = value.replace(/\D/g, "")
                            .replace(/([0-9])([0-9]{2})$/, '$1.$2')
                            .replace(/\B(?=(\d{3})+(?!\d)\.?)/g, ",");

                        monto = monto.split(".")

                        let decimales = monto[1].replace(',', '');

                        return monto[0] + '.' + decimales;

                    } else {

                        return value;
                    }
                });
            }
        })

        $('.money').trigger('keyup');

        $(`#buscadorCliente`).keypress(function (e) {
            if (e.which == 13 || e.keyCode === 13) {
                e.preventDefault();
                $(`#ebankBuscar`).click();
            }
        })

        $('#buscadorCliente').on({
            "change": function (event) {
                $(".form-invalid-msg").empty()
            }
        })

        $('#cliente').on({
            "change": function (event) {
                $('#moneda option').each(function() {
                    const optionValue = $(this).val();
                    if($(this).val() != ""){
                        $(this).remove();
                    }
                })
                $(".form-invalid-msg").empty()
                $.ajax({
                    url: "{!! route('ctafideicomiso.check_monedas_permitidas') !!}/" + $('#cliente').val(),
                    method: 'GET',
                    success: function (data) {
                        $("#validationMoneda").empty()
                        if(data.monedasPermitidas != undefined && data.monedasPermitidas.length > 0){
                            $('#moneda option').each(function() {
                                const optionValue = $(this).val();
                                if($(this).val() != ""){
                                    $(this).remove();
                                }
                            })
                            let preselectedItem = "{!! ($item != null && isset($item->divisa) && $item->divisa != '') ? $item->divisa : '' !!}";
                            if(data.monedasPermitidas){
                                let monedasPermitidas = data.monedasPermitidas.filter((elemento, indice, self) => {
                                    return self.indexOf(elemento) === indice;
                                })
                                monedasPermitidas.forEach(function(elemento, indice, array) {
                                    let isSelected = preselectedItem == elemento ? 'selected' : ''
                                    $("#moneda").append(`
                                        <option value="${elemento}" ${isSelected} >
                                            ${elemento}
                                        </option>
                                    `);
                                })
                            }
                        }else{
                            let msgMoneda = "Este cliente no posee cuentas en USD o EUR"
                            printValidationMsg(msgMoneda, "validationMoneda")
                        }
                    },
                    error: function (data) {
                    }
                });
            }
        })

        var selectedCliente = "{{ (isset($selectEbankingClient) && isset($selectEbankingClient->acceso_cod_cli)) ? $selectEbankingClient->acceso_cod_cli : '' }}";
        if (selectedCliente !== '') {
            $.post('{!! route('utils.searchCodCliEbanking') !!}', {
                codCli: selectedCliente,
            }, function (res) {
                if (res.ok) {
                    var selector = $('#cliente');
                    selector.empty();
                    selector.append('<option value="" disabled>Seleccione un usuario</option>');
                    for (var i = 0; i < res.users.length; i++) {
                        var accesoLogin = res.users[i].acceso_login != undefined
                            ? res.users[i].acceso_login
                            : '(Sin usuario eBanking)';
                        selector.append(
                            `<option value='${res.users[i].cpersona}'>${res.users[i].nombrelegal} - ${accesoLogin}</option>`
                        );
                    }
                    selector.val(selectedCliente);
                    selector.prop('disabled', false);
                    selector.trigger('change');
                } else {
                    $.smallBox({
                        title: "Error",
                        content: res.message,
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            });
        }
        
    }

    pagefunction();

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    function printValidationMsg(objetDataErrors, fieldId){
        if (objetDataErrors instanceof Array) {
            objetDataErrors.forEach(function (error, index){
                if(index > 0){
                    $(`#${fieldId}`).append(`; `);
                }
                $(`#${fieldId}`).append(error);
            })
        }else{
            $(`#${fieldId}`).text(objetDataErrors);
        }
    }

    function formatFormError(str){
        return `<div class="form-invalid-msg text-danger" style="margin-top: -1em;">${str}</div>`
    }
</script>
