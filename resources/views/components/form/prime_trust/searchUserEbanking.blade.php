<div class="row">
    <div class="col-md-5">
        @include('components.form.prime_trust.input', [ 'label' => 'Nombre', 'name' => 'nombreBusqueda', 'required' => true,'value'=>isset($value)?$value:''])
    </div>
    <div class="col-md-1" style="margin-top: 2.3rem">
        <button id="ebankBuscar" class="btn btn-primary" type="button">
            Buscar
        </button>
    </div>
    <div class="col-md-6">
        @include('components.form.prime_trust.select', [ 'label' => 'Usuario Ebanking', 'name' => 'ebankUsers', 'required' => true, 'disabled'=>true, 'data'=>isset($selectData)? $selectData : null , 'selected'=>isset($selectSelected) ? $selectSelected:''])
    </div>
</div>

<script>
    $('#ebankBuscar').on('click',function (){
        var texto = $('#nombreBusqueda').val();

        if(texto.length == 0){
            $.smallBox({
                title: "Error",
                content: "Debe ingresar información para la busqueda",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }else{
            $.post('{!! route('Prime_trust.searchNameEbanking') !!}',{
                text: texto,
            }, function (res) {
                if(res.ok){
                    var selector = $("#ebankUsers")
                    selector.empty()
                    selector.append('<option value="" disabled selected>Seleccione un usuario</option>')
                    for (var i = 0 ; i < res.users.length ; i++){
                        selector.append('<option value="' + res.users[i].acceso_cod_cli + '">' +res.users[i].acceso_nombres + '</option>')
                    }
                    selector.prop('disabled',false)
                }else{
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
