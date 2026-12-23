<div class="modal-header">
    <h2 class="modal-title text-center">Reporte de transferencias </h2>
</div>
<div class="modal-body">
    <div class="smart-form" >
        {{ csrf_field() }}
        <h6 class="text-center">Introduzca un rango de fechas (opcional)</h6>
        <fieldset>
            <div class="row">
                @include('components.form.datepicker',['col'=> 3,'name'=>'fdesde','label' => 'Fecha Inicio','required'=>false])
                @include('components.form.datepicker',['col'=> 3,'name'=>'fhasta','label' => 'Fecha Final','required'=>false])
                @include('components.form.select',['col'=> 3,'name'=>'tipoDoc','label' => 'Tipo de Documento','required'=>true,'data'=>$data,'selected'=>'PDF'])
                @include('components.form.select',['col'=> 3,'name'=>'status','label' => 'Estatus de Solicitud','required'=>true,'data'=>$status,'selected'=>'0'])

            </div>
        </fieldset>
        <div class="modal-footer">
            <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
                <i class="fa fa-times"></i>
                Cerrar
            </button>
            <button type="button" class="btn btn-success btn-lg" id="cmdExe">
                <i class="fa fa-save"></i>
                Generar Archivo
            </button>
        </div>
    </div>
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

        $('#cmdExe').on('click',function(e){
            var fdesde = $('#fdesde').val()
            var fhasta = $('#fhasta').val()
            var tipoDoc = $('#tipoDoc').val()
            var status = $('#status').val()


            if (!fdesde || !fhasta)
                window.open('{!! route('transferencias.totalization')!!}/'+ tipoDoc + '/' + status )
            else{
                window.open('{!! route('transferencias.totalization')!!}/'+ tipoDoc +'/' + status + '/' + fdesde +'/'+ fhasta   )
            }
        })

    }
    pagefunction();

</script>
