<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title"><b>{!! $title !!} No. CBPIC{!! $incoming->id !!}</b></h3>
</div>

<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form">
        @csrf
        <fieldset>
            <div class="row " style="margin-bottom: 15px;">
                <div class="col col-md-6">
                    <label class="label" for="">Cliente Compass Bank
                        <star class="star text-danger" id="clienteRequiredIcn">*</star>
                    </label>
                    <select name="cliente" id="cliente" class="form-control form-control-sm select2"
                            style="width: 100%;">
                        @foreach($cliente as $c)
                            @if($incoming->ic_cod_cli== $c->acceso_cod_cli)
                                <option value="{!! $c->acceso_cod_cli !!}" selected>{!! $c->acceso_nombres !!}</option>
                            @else
                                <option value="{!! $c->acceso_cod_cli !!}">{!! $c->acceso_nombres !!}</option>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-invalid-msg text-danger" id="validation-cliente"></div>
                    <div class="form-invalid-msg text-danger" id="validation-nombre"></div>
                </div>
                <input type="text" hidden name="nombre" id="nombre" value="{!! !is_null($incoming->ic_cod_cli) && $incoming->ic_cod_cli != "" ? $incoming->ic_nombre_benef : '' !!}">
                <div class="col col-md-6">
                    <label class="label" for="">Cuentas del cliente
                        <star class="star text-danger" id="cuentasRequiredIcn">*</star>
                    </label>
                    <select name="cuentas" id="cuentas" class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="{!! $incoming->ic_cuenta_cli !!}" selected >{!! $incoming->ic_cuenta_cli !!}</option>
                    </select>
                    <div class="form-invalid-msg text-danger" id="validation-cuentas"></div>
                </div>
            </div>
            <div class="row" id="newClientDiv" style="margin-bottom: 15px; {{ is_null($incoming->ic_cod_cli) || $incoming->ic_cod_cli == "" ? '' : 'display: none;'}}">
                <div class="col col-md-4">
                    @include('components.form.text', [
                        'name'=>'nombreNuevo',
                        'label'=>'Nuevo Cliente Compass Bank',
                        'disabled' => is_null($incoming->ic_cod_cli) || $incoming->ic_cod_cli == "" ? true : false,
                        'required' => true,
                        'noCool' => true,
                        'value' => $incoming->ic_nombre_cli
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-nombreNuevo"></div>
                </div>
                <div class="col col-md-4">
                    @include(
                        'components.form.select',
                        [
                            'name'=>'monedaNuevo',
                            'label'=>'Moneda',
                            'data'=> $monedas,
                            'required'=> true,
                            'col' => "",
                            'selected' => $incoming->ic_moneda
                        ]
                    )
                    <div class="form-invalid-msg text-danger" id="validation-monedaNuevo"></div>
                </div>
                <div class="col col-md-4">
                    @include('components.form.text', [
                        'name'=>'cuentaNuevo',
                        'label'=>'Cuenta del nuevo cliente',
                        'disabled' => is_null($incoming->ic_cod_cli) || $incoming->ic_cod_cli == "" ? true : false,
                        'required' => true,
                        'noCool' => true,
                        'value' => $incoming->ic_cuenta_cli
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-cuentaNuevo"></div>
                </div>
            </div>
            
            <div class="row" style="margin-bottom: 15px;">
                <div class="col col-md-4">
                    <label class="label" for="">Banco Beneficiario
                        <star class="star text-danger" id="bancoBenefRequiredIcn" style="{{ $incoming->ic_bco_benef_otro != null ? 'display: none;' : ''}};">*</star>
                    </label>
                    <select name="banco_benef" id="banco_benef" class="form-control form-control-sm select2"
                            style="width: 100%;">
                        <option value="{!! $incoming->ic_bco_benef_id !!}">{!! $incoming->ic_bco_benef !!}</option>
                    </select>
                    <div class="form-invalid-msg text-danger" id="validation-banco_benef"></div>
                </div>
            </div>
            {{-- @dd($incoming, $incoming->ic_bco_benef_otro) --}}
            <div class="row" id="newBancoBenefDiv" style="margin-bottom: 15px; {{ $incoming->ic_bco_benef_otro == null ? 'display: none;' : ''}};">
                <div class="col col-md-4">
                    @include('components.form.text', [
                        'name'=>'banco_benef_otro',
                        'label'=>'Nombre de Otro Banco Beneficiario',
                        'noCool' => true,
                        'onlyShowRequiredIco'=>true,
                        'value' => $incoming->ic_bco_benef_otro
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-banco_benef_otro"></div>
                </div>
                <div class="col col-md-4">
                    @include('components.form.text', [
                        'name'=>'banco_benef_id_otro',
                        'label'=>'Cuenta de Otro Banco Beneficiario',
                        'noCool' => true,
                        'onlyShowRequiredIco'=>true,
                        'value' => $incoming->ic_bco_benef_id_otro
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-banco_benef_id_otro"></div>
                </div>
                <div class="col col-md-4">
                    @include('components.form.select', [
                        'name'=>'banco_benef_otro_moneda',
                        'label'=>'Moneda Otro Banco beneficiario',
                        'data'=> $monedas,
                        'col' => "",
                        'onlyShowRequiredIco'=>true,
                        'selected' => $incoming->ic_moneda
                    ])
                    <div class="form-invalid-msg text-danger" id="validation-banco_benef_otro_moneda"></div>
                </div>
            </div>

            <div class="row" style="margin-bottom: 15px;">
                <div class="col col-md-4">
                    @include('components.form.text',['name'=>'ordenante', 'label'=>'Ordenante', 'onlyShowRequiredIco' => true, 'noCool' => true, 'value'=>$incoming->ic_ordenante ])
                    <div class="form-invalid-msg text-danger" id="validation-ordenante"></div>
                </div>
                <div class="col col-md-4">
                    <div class="form-group">
                        <label for="" class="label">Pais Ordenante
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="pais_ordenante" id="pais_ordenante" class="form-control form-control-sm select2" style="width: 100%;">
                            @foreach($country as $c)
                                @if($incoming->ic_pais_ord == $c->zpa_scodigo)
                                    <option value="{!! $c->zpa_scodigo !!}" selected>{!! $c->zpa_snombre !!}</option>
                                @endif
                                    <option value="{!! $c->zpa_scodigo !!}">{!! $c->zpa_snombre !!}</option>
                            @endforeach
                        </select>
                        <div class="form-invalid-msg text-danger" id="validation-pais_ordenante"></div>
                    </div>
                </div>
            </div>

            <div class="row" style="margin-bottom: 15px;">
                <div class="col col-md-5">
                    <label class="form-label" for="">Buscar Aba</label>
                    <input type="text" class="form-control" name="abaIntermediary" id="abaIntermediary"
                           placeholder="Introduzca un Swift/Aba">
                </div>
                <div class=" col-md-1" style="margin-top: 20px">
                    <button type="button" class="btn btn-primary form-control" onclick="searchAba(this)"  id="abaBtnIntermediary">Buscar
                    </button>

                </div>
                <div class="col col-md-6 pl-4">
                    <label for=" " class="form-label">Banco Origen</label>
                    <select class="form-control" name="banco_origen" id="abaSelectedIntermediary">
                        <option value="{!! $incoming->ic_bco_origen  !!}" selected>{!! $incoming->ic_bco_origen  !!}</option>
                    </select>
                    <div class="form-invalid-msg text-danger" id="validation-banco_origen"></div>
                    <div class="form-invalid-msg text-danger" id="validation-abaSelectedIntermediary"></div>
                </div>
            </div>
            <div class="row" style="margin-bottom: 15px;">
                <div class="col col-md-4">
                    <label for="" class="label">Tipo
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="tipo" id="tipo" class="form-control" style="width: 100%;">
                        <option value="{!! $incoming->ic_tipo  !!}" selected>{!! $incoming->ic_tipo  !!}</option>
                        <option value="Deposito de Cliente">Depósito de Cliente</option>
                        <option value="Devolución de transferencia">Devolución de transferencia</option>
                    </select>
                    <div class="form-invalid-msg text-danger" id="validation-tipo"></div>
                </div>
                <div class="col col-md-4">
                    @include('components.form.text',[
                        'name'=>'monto', 'label'=>'Monto', 'onlyShowRequiredIco'=>true, 
                        'noCool' => true, 'class'=>'money', 'value'=> number_format($incoming->ic_monto, 2)
                    ])
                </div>
                <div class="col col-md-4">
                    @include('components.form.text',[
                        'name'=>'comision', 'label'=>'Comision', 'noCool' => true, 
                        'class'=>'money', 'value'=> number_format($incoming->ic_comision, 2)
                    ])
                </div>
            </div>

            <div class="row">
                <div class="col col-md-6">
                    @include('components.form.text',['name'=>'concepto', 'label'=>'Concepto', 'noCool' => true, 'value'=>$incoming->ic_concepto])
                </div>
                <div class="col col-md-6">
                    @include('components.form.textarea',['name'=>'comentarios', 'label'=>'Comentarios',  'col'=>"",'value'=>$incoming->ic_coment])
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
        <i class="fa fa-save"></i>
        Guardar
    </button>
</div>


<script>

    var cuentasDelCliente = null

    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un Cliente',

        // CUANDO NO EXISTE:
        // 1. Crear un nuevo elemento si el texto no existe en la lista.
        tags: true,
        // 2. Controlar la apariencia del nuevo elemento
        createTag: function (params) {
            $('#nombreNuevo').val(params.term);

            // Devuelve el objeto que representa la nueva opción
            return {
                id: params.term, // El ID será el texto ingresado
                text: `'${params.term}' (Crear nuevo cliente)`,
                newTag: true // Propiedad personalizada para identificarlo después
            };
        },
        // 3. Opcional: Esto ayuda a que el usuario pueda hacer clic fuera
        tokenSeparators: [','],
        // 4. Mínimo de caracteres para buscar
        minimumInputLength: 1
    })

    $("#cliente").on('change', function(e){
        $("#newClientDiv").hide()
        $('#nombreNuevo').prop('disabled', true);
        $('#cuentaNuevo').prop('disabled', true);
        $('#monedaNuevo').prop('disabled', true);
        $('#nombreNuevo').prop('required', true);
        $('#cuentaNuevo').prop('required', true);
        $('#monedaNuevo').prop('required', true);
        $('#cuentas').prop('required', true);
        $('#cuentas').prop('disabled', false);
        $('#cuentasRequiredIcn').show();
        $('#clienteRequiredIcn').show();
        $('#moneda').val("")
    })

    $('#cliente').on('select2:select', function (e) {
        var data = e.params.data;

        // Verificar si es una opción NUEVA
        if (data.newTag) {
            // El texto que el usuario ingresó está en data.id y data.text
            var nuevoValor = data.id;
            
            // Función para añadir el valor a otro componente:
            agregarClienteNoExistente(nuevoValor);
        }
    })

    $("#cuentas").on('change', function(e){
        if(cuentasDelCliente != null){
            for(var i = 0; i < cuentasDelCliente.length; i++){
                if(cuentasDelCliente[i].ccuenta == $(`#cuentas`).val()){
                    getBancosBeneficiariosByMoneda(cuentasDelCliente[i].cmoneda)
                }
            }
        }
    })

    $("#monedaNuevo").on('change', function(e){
        getBancosBeneficiariosByMoneda($(`#monedaNuevo`).val())
    })

    // carga inicial
    var monedaInicial = '{!! $incoming->ic_moneda !!}';
    getBancosBeneficiariosByMoneda(monedaInicial)

    $("#pais_ordenante").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Seleccione un Pais'
    })
    
    $("#banco_benef").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Seleccione un Banco',
        language: {
            noResults: function() {

                var term = $("#banco_benef").data('select2').$dropdown.find('.select2-search__field').val();
                
                return `<button id="btn-agregar-nuevo"
                            onclick="nuevoBancoBeneficiario('${term}');"
                            class="btn btn-block btn-sm btn-primary">
                                No encontrado. ¿Crear Bco. Beneficiario?
                            </button>`
            }
        },
        escapeMarkup: function(m) {
            return m;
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
            })
        }
    });

    $("#banco_benef").on('select2:select', function (e) {
        $("#newBancoBenefDiv").hide(100)
        $("#banco_benef_otro").val("")
        $("#banco_benef_id_otro").val("")
        $("#banco_benef_otro_moneda").val("")
    })

    $(`#banco_benef_otro,#banco_benef_id_otro,#banco_benef_otro_moneda`).keyup(function () {
        if($(`#banco_benef_otro`).val() != "" || $(`#banco_benef_id_otro`).val() != "" || $(`#banco_benef_otro_moneda`).val() != ""){
            $(`#bancoBenefRequiredIcn`).hide()
        }else{
            $(`#bancoBenefRequiredIcn`).show()
        }
    })
    $(`#banco_benef_otro,#banco_benef_id_otro,#banco_benef_otro_moneda`).change(function () {
        if($(`#banco_benef_otro`).val() != "" || $(`#banco_benef_id_otro`).val() != "" || $(`#banco_benef_otro_moneda`).val() != ""){
            $(`#bancoBenefRequiredIcn`).hide()
        }else{
            $(`#bancoBenefRequiredIcn`).show()
        }
    })

    function nuevoBancoBeneficiario(currentInBancoBenef){
        $("#newBancoBenefDiv").show(100)
        var $searchField = $('#banco_benef')
        $searchField.val('')
        $searchField.trigger('keyup')
        $searchField.select2('close')
        $("#banco_benef_otro").focus()
        $(`#bancoBenefRequiredIcn`).hide()

        $(`#banco_benef_otro_moneda`).prop("disabled", false)

        $(`#banco_benef_otro`).val(currentInBancoBenef)

        if(cuentasDelCliente != null){
            for(var i = 0; i < cuentasDelCliente.length; i++){
                if(cuentasDelCliente[i].ccuenta == $(`#cuentas`).val()){
                    $(`#banco_benef_otro_moneda`).val(cuentasDelCliente[i].cmoneda)
                    $(`#banco_benef_otro_moneda`).prop("disabled", true)
                }
            }
        }
    }

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })
    
    $("#banco_benef_otro_moneda").change(function () {
        $('#monedaNuevo').val($(this).val())
    })
    $("#monedaNuevo").change(function () {
        $('#banco_benef_otro_moneda').val($(this).val())
    })

    $("#cliente").change(function () {

        $('#cuentas').empty();
        $('#banco_benef_otro_moneda').val('');
        $('#banco_benef_otro').val('');
        $('#banco_benef_id_otro').val('');
        $(`#banco_benef_otro_moneda`).prop("disabled", true)
        cuentasDelCliente = null

        var valor = $(this).val()
        $.get('{!! route('incoming.searchInfoEbanking') !!}/' + valor, function (res) {
            if (res.ok) {
                if(res.information != undefined && res.information.cuentas != undefined){
                    cuentasDelCliente = res.information.cuentas
                    var cuentas = res.information.cuentas.length
                    for (var i = 0; i < cuentas; i++) {
                        $('#cuentas').append($("<option>", {
                            value: res.information.cuentas[i].ccuenta,
                            text: res.information.cuentas[i].cmoneda + ' ' + res.information.cuentas[i].ccuenta
                        }));
                        $('#moneda').val(res.information.cuentas[i].cmoneda ?? '')
                    }
                    if(res.information.cuentas[0].cmoneda !== undefined){
                        getBancosBeneficiariosByMoneda(res.information.cuentas[0].cmoneda)
                    }
                    $('#nombre').val(res.information.persona.nombrelegal ?? '')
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

    });

    function searchAba(e) {
        if (e.id == 'abaBtnBeneficiary') {
            var value = $('#abaBeneficiary').val()
            var select = $('#benef_bco1_aba')
        } else {
            var value = $('#abaIntermediary').val()
            var select = $('#abaSelectedIntermediary')
        }
        $.get('{!! route('search.swift') !!}',
            {data: value},
            function (res) {
                select.empty();
                if (res.ok && (res.data.length > 0)) {
                    var options = []
                    for (var i = 0; i < res.data.length; i++) {
                        options.push(res.data[i])
                    }

                    if (options.length > 0) {
                        select.append('<option value=null disabled selected>Seleccione una opción</option>')
                        for (var i = 0; i < options.length; i++) {
                            select.append(`<option value="${options[i].person.nombrelegal}" >${options[i].person.nombrelegal} - ${options[i].codigobanco}</option>`)
                        }
                        select.prop('disabled', false)
                    } else {
                        select.append('<option value=null disabled selected>No hay coincidencias</option>')

                    }
                } else {
                    select.prop('disabled', true)
                    select.append('<option value=null disabled selected>No hay coincidencias</option>')
                }
            }
        )
    }

    function getBancosBeneficiariosByMoneda(moneda){
        var select = $('#banco_benef')

        var currentBancoBenef = '{!! $incoming->ic_bco_benef_id !!}';
        
        select.empty();

        $.get('{!! route('incoming.bancos_beneficiarios_cmoneda') !!}/'+moneda,
            {}, function (res) {
                if (res.ok && (res.data.length > 0)) {
                    $('#moneda').val(moneda)
                    var options = []
                    for (var i = 0; i < res.data.length; i++) {
                        options.push(res.data[i])
                    }

                    if (options.length > 0) {
                        select.append('<option value=null disabled selected>Seleccione un Banco</option>')
                        for (var i = 0; i < options.length; i++) {

                            var markSelected = currentBancoBenef == options[i].ccuenta ? 'selected' : '';

                            select.append(`<option value="${options[i].ccuenta}" ${markSelected} >${options[i].nombrecuenta}</option>`)
                        }
                        select.prop('disabled', false)
                    } else {
                        select.append('<option value="null" disabled selected>No hay coincidencias</option>')

                    }
                } else {
                    select.prop('disabled', true)
                    select.append('<option value=null disabled selected>No hay coincidencias</option>')
                }
            }
        )
    }

    $("#formulario").validate({

        // Rules for form validation
        rules: {},
        // messages:{
        // },
        // Ajax form submition
        submitHandler: function (form) {

            $(".form-invalid-msg").empty();

            $("#cmdSave").prop('disabled', true)

            var datosManuales = {
                _token:                 $('input[name="_token"]').val(),

                id:                     {{ $incoming->id }},
                
                // Datos del Cliente
                cliente:                $('#cliente').val() || '', // El || '' asegura que envíe cadena vacía si es null
                nombre:                 $('#nombre').val() || '',
                cuentas:                $('#cuentas').val() || '',

                // Datos de Nuevo Cliente (Se envían aunque estén ocultos/disabled)
                nombreNuevo:            $('#nombre').val() != "" ? "" : ($('#nombreNuevo').val() || ''),
                monedaNuevo:            $('#monedaNuevo').val() || '',
                cuentaNuevo:            $('#cuentaNuevo').val() || '',
                
                // Banco Beneficiario
                banco_benef:            $('#banco_benef').val() || '',
                
                // Otro Banco Beneficiario (Se envían aunque estén ocultos)
                banco_benef_otro:       $('#banco_benef_otro').val() || '',
                banco_benef_id_otro:    $('#banco_benef_id_otro').val() || '',
                banco_benef_otro_moneda:$('#banco_benef_otro_moneda').val() || '',
                
                // Datos Ordenante
                ordenante:              $('#ordenante').val() || '',
                pais_ordenante:         $('#pais_ordenante').val() || '',
                
                // Banco Origen / Intermediario
                abaIntermediary:        $('#abaIntermediary').val() || '',
                banco_origen:           $('#abaSelectedIntermediary').val() || '',
                
                // Detalles de la transacción
                tipo:                   $('#tipo').val() || '',
                
                // Limpiamos las comas de los montos para que el servidor reciba un float válido (ej: 1000.50)
                monto:                  $('#monto').val().replace(/,/g, '') || 0,
                comision:               $('#comision').val().replace(/,/g, '') || 0,
                moneda:                 $('#moneda').val() || '', // El input hidden al final
                
                concepto:               $('#concepto').val() || '',
                comentarios:            $('#comentarios').val() || ''
            };

            $.ajax({
                url: "{!! route('incoming.edit') !!}",
                type: 'POST',
                data: datosManuales,
                success: function (response) {
                    if (response.ok) {
                        $.smallBox({
                            title: "Registro Editado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Registro editado exitosamente</i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        mod.table.ajax.reload();
                        $(".cerrar").trigger("click");
                        $("#remoteModal").modal("hide");

                    } else {
                        $("#cmdSave").prop('disabled', false)
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $('.modal-footer').attr('hidden', false)
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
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
            error.insertAfter(element);
        }
    });

    function agregarClienteNoExistente(nuevoValor){
        $("#newClientDiv").show()
        $('#nombreNuevo').prop('disabled', false);
        $('#cuentaNuevo').prop('disabled', false);
        $('#monedaNuevo').prop('disabled', false);
        $('#nombreNuevo').prop('required', false);
        $('#cuentaNuevo').prop('required', false);
        $('#monedaNuevo').prop('required', false);
        $('#cuentas').empty();
        $('#cuentas').prop('required', false);
        $('#cuentas').prop('disabled', true);
        $('#cuentasRequiredIcn').hide();
        $('#clienteRequiredIcn').hide();
    }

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

    function formatFormError(message) {
        return `<div class="form-invalid-msg text-danger" style="margin-top: -1em;">${message}</div>`;
    }

    $(document).ready(function() {
        var valorPreseleccionado = "{{ $incoming->ic_cod_cli ?? '' }}";
        
        if(valorPreseleccionado == null || valorPreseleccionado == ''){
            $('#cliente').val("").trigger('change');
            $("#newClientDiv").show()
            $("#clienteRequiredIcn").hide()
            $("#cuentasRequiredIcn").hide()
            $('#nombreNuevo').prop('disabled', false);
            $('#cuentaNuevo').prop('disabled', false);
            $('#monedaNuevo').prop('disabled', false);
            $('#nombreNuevo').prop('required', true);
            $('#cuentaNuevo').prop('required', true);
            $('#monedaNuevo').prop('required', true);
            $('#cuentas').prop('required', false);
            $('#cuentas').prop('disabled', false);
        }
    });

    loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {
        var e = $("#monto");
        e.priceFormat({
            centsSeparator: '.',
            thousandsSeparator: ',',
            limit: parseInt('20'),
            centsLimit: parseInt('2')
        });
    });

    loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {
        var e = $("#comision");
        e.priceFormat({
            centsSeparator: '.',
            thousandsSeparator: ',',
            limit: parseInt('20'),
            centsLimit: parseInt('2')
        });
    });

</script>
