<div class="modal-header">
    <h3 class="modal-title">Transferencias Externas Pendientes </h3>
</div>
<div class="modal-body">
    <div class="smart-form">
        {{ csrf_field() }}
        <h6>Introduzca un rango de fechas (opcional)</h6>
        <div class="row">
            @include('components.form.datepicker',['col'=> 4,'name'=>'fdesde','label' => 'Fecha Inicio','required'=>false])
            @include('components.form.datepicker',['col'=> 4,'name'=>'fhasta','label' => 'Fecha Final','required'=>false])
            @include('components.form.select',['col'=> 4,'name'=>'tipoDoc','label' => 'Tipo de Documento','required'=>true,'data'=>$data,'selected'=>'PDF'])
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdExe">
        <i class="fa fa-save"></i>
        Generar Archivo
    </button>
</div>
<script>
    var pagefunction = function () {
        $('.datepicker').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $('#cmdExe').on('click', function (e) {
            var fdesde = $('#fdesde').val()
            var fhasta = $('#fhasta').val()
            var tipoDoc = $('#tipoDoc').val()

            if (!fdesde || !fhasta)
                window.open('{!! route('AutorizacionExterna.totalization')!!}/' + tipoDoc)
            else {
                window.open('{!! route('AutorizacionExterna.totalization')!!}/' + tipoDoc + '/' + fdesde + '/' + fhasta)
            }
        })

    }
    pagefunction();

</script>
