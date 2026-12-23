@php
    $selectorName = isset($selectorName) ? $selectorName : 'clienteCtaCore';
    $buscadorName = isset($buscadorName) ? $buscadorName : 'clienteCtaCore';
    $idBuscarBtn = isset($idBuscarBtn) ? $idBuscarBtn : 'clienteCtaBuscar';
@endphp
<div class="{!! isset($rowClass) ? $rowClass : 'row' !!}">
    <div class="col col-5" style="padding-right: 0;
        @if(isset($marginTop) && $marginTop)
            margin-top: {!! $marginTop !!};
        @endif
    ">
        @include(
            'components.form.prime_trust.input',
            [ 
                'label' => isset($labelBuscador) ? $labelBuscador : '',
                'name' => $buscadorName,
                'value' => isset($valueBuscador) ? $valueBuscador : '',
                'required' => false
            ]
        )
    </div>
    <div class="col col-1" style="padding-left: 0; padding-right: 0;
        @if(isset($marginTop) && $marginTop)
            margin-top: {!! $marginTop !!};
        @endif
    ">
        <button id="{{ $idBuscarBtn }}" class="btn btn-primary" type="button"
        style="margin-top: 2.5rem; padding: 0.5em;">
            Buscar
        </button>
    </div>
    <div class="col col-6" style="
        @if(isset($marginTop) && $marginTop)
            margin-top: {!! $marginTop !!};
        @endif
    ">
        @include(
            'components.form.prime_trust.select',
            [ 
                'label' => isset($labelComboClientes) ? $labelComboClientes : 'Cliente Core Bancario',
                'name' => $selectorName,
                'disabled' => true,
                'data'=> isset($dataComboClientes) ? $dataComboClientes : null ,
                'selected'=> isset($selectedCliente) ? $selectedCliente:'',
                'required' => (isset($required) && $required) ? true : false,
                'maxHeightPx' => (isset($selectMaxHeight) && $selectMaxHeight > 0) ? $selectMaxHeight : null
            ]
        )
        @if(isset($enableMsgErrorDiv) && $enableMsgErrorDiv)
            <div class="form-invalid-msg text-danger" id="validation-{!! $selectorName !!}"></div>
        @endif
    </div>
</div>

<script>
    $('#{!! $idBuscarBtn !!}').on('click', function () {
        var texto = $('#{!! $buscadorName !!}').val();

        if($(`#monedaBuscadorCuentaCliente`).val() != undefined && $(`#monedaBuscadorCuentaCliente`).val() != ""){
            var moneda = $(`#monedaBuscadorCuentaCliente`).val()
        } else {
            var moneda = null
        }

        if (texto.length == 0) {
            $.smallBox({
                title: "Error",
                content: "Debe ingresar información para la busqueda CORECUENTA CLIENTE",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        } else {
            var selector = $("#{!! $selectorName !!}")
            selector.empty()
            $.post('{!! route('utils.searchNameCuentaCore') !!}', {
                text: texto,
                moneda: moneda
            }, function (res) {
                if (res.ok) {
                    selector.empty()
                    selector.append('<option value="" disabled selected>Seleccione un cliente</option>')
                    for (var i = 0; i < res.clientes.length; i++) {
                        selector.append(`<option value='${res.clientes[i].ccuenta}'>
                            ${res.clientes[i].nombrelegal} - (${res.clientes[i].cmoneda} ${res.clientes[i].ccuenta})
                        </option>`)
                    }
                    selector.prop('disabled', false)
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
        }
    })

</script>
