<div class="row" style="margin-bottom: 15px">
    <div class="col-md-5">
        <label for="{{ $name }}">{!! $label !!} <star class="star">*</star> </label>
        <input type="text" name="{{ $name }}" id="{{ $name }}" class="form-control">
    </div>
    <div class="col-md-1" style="margin-top: 23px; padding-left: 0px">
        <button class="btn-primary btn" id="buscar_{{ $name }}" type="button">Buscar</button>
    </div>
    <div class="col-md-6" style="margin-top: 5px">
        <lable for="{{ $name }}_resultado">Seleccione un Contacto<star class="star">*</star></lable>
        <select id="{{ $name }}_resultado" name="{{ $name }}_resultado" class="form-control" disabled>
            <option disabled selected>Seleccione un Contacto</option>
        </select>
    </div>
</div>

<script>
    $('#buscar_{{ $name }}').on('click',function (e){
        e.preventDefault()
        var usuario = $('#{{ $name }}').val()
        $.post('{!! route('Prime_trust.buscar_contactos') !!}',{
            token: "{!! csrf_token() !!}",
            usuario: usuario
        }, function (resp){

            var select = $("#{{ $name }}_resultado")
            select.empty()

            if (resp.ok && resp.contactos.length > 0){
                select.attr('disabled',false)
                select.append('<option selected disabled value="">Seleccione un Contacto</option>')
                for(var i=0; i < resp.contactos.length; i++){
                    select.append('<option value='+ resp.contactos[i].id +' >' + resp.contactos[i].name +'</option>')
                }
            }
            else {
                select.attr('disabled',true)
                select.append('<option selected disabled value="">No se encontró coincidencia</option>')
            }

        })
    })
</script>
