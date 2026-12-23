@php
    $selectorName = isset($selectorName) ? $selectorName : 'concepto_externa_core';
@endphp
@include(
    'components.form.prime_trust.select', 
    [ 
        'label' => isset($labelCombo) ? $labelCombo : 'Concepto',
        'name' => $selectorName, 
        'disabled' => true, 
        'data'=> isset($dataComboConcepto) ? $dataComboConcepto : null , 
        'selected'=> isset($selectedConcepto) ? $selectedConcepto:'',
        'required' => (isset($required) && $required) ? true : false
    ]
)
@if(isset($enableMsgErrorDiv) && $enableMsgErrorDiv)
    <div class="form-invalid-msg text-danger" id="validation-{!! $selectorName !!}"></div>
@endif
<script>
    $(document).ready(function() {
        var selector = $("#{!! $selectorName !!}")
        selector.empty()
        $.post('{!! route('utils.conceptos-trxexternas-core') !!}', {}, function (res) {
            if (res.ok) {
                selector.empty()
                selector.append('<option value="" disabled selected>Seleccione...</option>')
                for (var i = 0; i < res.conceptos.length; i++) {
                    selector.append(`<option value='${res.conceptos[i].cconcepto}'>
                        ${res.conceptos[i].cconcepto} - ${res.conceptos[i].descripcion_concepto}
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
    })
</script>
