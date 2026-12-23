@php
    $selectorName = isset($selectorName) ? $selectorName : 'cuenta_nostro';
@endphp
@include(
    'components.form.prime_trust.select',
    [
        'label' => isset($labelCombo) ? $labelCombo : 'Cuenta Nostro',
        'name' => $selectorName,
        'disabled' => true,
        'data'=> isset($dataComboCtaNostro) ? $dataComboCtaNostro : null ,
        'selected'=> isset($selectedCtaNostro) ? $selectedCtaNostro:'',
        'required' => (isset($required) && $required) ? true : false
    ]
)
@if(isset($enableMsgErrorDiv) && $enableMsgErrorDiv)
    <div class="form-invalid-msg text-danger" id="validation-{!! $selectorName !!}"></div>
@endif
<script>

    function getCuentasNostro(){
        if($(`#monedaBuscadorCuentaCliente`).val() != undefined && $(`#monedaBuscadorCuentaCliente`).val() != ""){
            var moneda = $(`#monedaBuscadorCuentaCliente`).val()
        } else {
            var moneda = null
        }
        var selector = $("#{!! $selectorName !!}")
        selector.empty()
        $.post('{!! route('utils.cuentasnostro-core') !!}', {
            moneda: moneda
        }, function (res) {
            if (res.ok) {
                selector.empty()
                selector.append('<option value="" disabled selected>Seleccione...</option>')
                for (var i = 0; i < res.cuentasNostro.length; i++) {
                    selector.append(`<option value='${res.cuentasNostro[i].ccuenta}'>
                        ${res.cuentasNostro[i].ccuenta} - ${res.cuentasNostro[i].nombrecuenta}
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
    $(document).ready(function() {
        getCuentasNostro()
    })
</script>
