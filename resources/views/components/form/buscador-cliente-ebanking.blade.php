@php
    $selectorName = isset($selectorName) ? $selectorName : 'ebankUsers';
    $buscadorName = isset($buscadorName) ? $buscadorName : 'ebankUsers';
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
        <button id="ebankBuscar" class="btn btn-primary" type="button" 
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
                'label' => isset($labelComboUsuarios) ? $labelComboUsuarios : 'Usuario Ebanking',
                'name' => $selectorName, 
                'disabled' => true, 
                'data'=> isset($dataComboUsuarios) ? $dataComboUsuarios : null , 
                'selected'=> isset($selectedUsuario) ? $selectedUsuario:'',
                'required' => (isset($required) && $required) ? true : false
            ]
        )
        @if(isset($enableMsgErrorDiv) && $enableMsgErrorDiv)
            <div class="form-invalid-msg text-danger" id="validation-{!! $selectorName !!}"></div>
        @endif
    </div>
</div>

<script>
    $('#ebankBuscar').on('click', function () {
        var texto = $('#{!! $buscadorName !!}').val();
        if (texto.length == 0) {
            $.smallBox({
                title: "Error",
                content: "Debe ingresar información para la busqueda",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        } else {
            var selector = $("#{!! $selectorName !!}")
            selector.empty()
            $.post('{!! route('utils.searchNameEbanking') !!}', {
                text: texto,
            }, function (res) {
                if (res.ok) {
                    selector.empty()
                    selector.append('<option value="" disabled selected>Seleccione un usuario</option>')
                    for (var i = 0; i < res.users.length; i++) {
                        selector.append(`<option value='${res.users[i].cpersona}'>${res.users[i].nombrelegal} - ${res.users[i].acceso_login}</option>`)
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

    @if(isset($selectedUsuario) && $selectedUsuario != null && $selectedUsuario != '')
        $.post('{!! route('utils.searchCodCliEbanking') !!}', {
            codCli: '{{ $selectedUsuario }}',
        }, function (res) {
            if (res.ok) {
                var selector = $("#{!! $selectorName !!}")
                selector.empty()
                selector.append('<option value="" disabled>Seleccione un usuario</option>')
                for (var i = 0; i < res.users.length; i++) {
                    selector.append('<option value="' + res.users[i].cpersona + '">' + res.users[i].nombrelegal + '</option>')
                }
                selector.val('{{ $selectedUsuario }}')
                selector.prop('disabled', false)

                $("#{!! $selectorName !!}").trigger('change');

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
    @endif

</script>
