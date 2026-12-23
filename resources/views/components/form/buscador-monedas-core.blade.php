@php
    $selectorName = isset($selectorName) ? $selectorName : 'monedas';
@endphp
@include(
    'components.form.prime_trust.select',
    [
        'label' => isset($labelCombo) ? $labelCombo : 'Monedas',
        'name' => $selectorName,
        'disabled' => true,
        'data'=> isset($dataComboMonedas) ? $dataComboMonedas : null ,
        'selected'=> isset($selected) ? $selected:'',
        'required' => (isset($required) && $required) ? true : false
    ]
)
@if(isset($enableMsgErrorDiv) && $enableMsgErrorDiv)
    <div class="form-invalid-msg text-danger" id="validation-{!! $selectorName !!}"></div>
@endif
<script>

    function getMonedasCore(){
        
        var selector = $("#{!! $selectorName !!}")
        selector.empty()

        var preselected = '{{ isset($selected) ? $selected: "" }}'

        $.post('{!! route('utils.monedas-core') !!}', {}, function (res) {
            if (res.ok) {
                selector.empty()
                selector.append('<option value="" disabled selected>Seleccione...</option>')
                for (var i = 0; i < res.monedas.length; i++) {
                    var selected = ''
                    if(preselected == res.monedas[i].cmoneda){
                        selected = 'selected'
                    }
                    selector.append(`<option value='${res.monedas[i].cmoneda}' ${selected}>
                        ${res.monedas[i].cmoneda} - ${res.monedas[i].descripcion}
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
        getMonedasCore()
    })
</script>
