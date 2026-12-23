<div class="modal-header">
    <h4 class="m-0">{!! $titulo !!}</h4>
</div>


<div class="modal-body">


    <form id="form" class="smart-form"
          novalidate="novalidate">

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Nombre Usuario:', 'value'=>$td->nombre_usuario])
                @include('components.form.span', ['label'=>'Tarjeta:', 'value'=> sprintf("%s-****-****-%s", substr($td->tdc_num, 0, 4), substr($td->tdc_num, -4))])
            </div>

            <div class="row">
                @include('components.form.span', ['label'=>'Saldo:', 'value'=>$saldoTdp])
            </div>

        </fieldset>


    </form>
</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>

<script>


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#form").submit()
    })



</script>
