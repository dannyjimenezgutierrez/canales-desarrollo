<div class="modal-header">
    <h2 class="modal-title text-center">Reporte Historico de Préstamo </h2>
</div>
<div class="modal-body">
    <div class="smart-form">
        {{ csrf_field() }}
        <h6 class="text-center">Introduzca un rango de fechas </h6>
       <fieldset>
           <div class="row">
               <div class="col col-md-3">
                   <div class="form-group">
                       <label for="" class="label">Desde</label>
                       <input type="date" id="fdesde" class="form-control form-control-sm ">
                   </div>
               </div>

               <div class="col col-md-3">
                   <div class="form-group">
                       <label for="" class="label">Hasta</label>
                       <input type="date" id="fhasta" class="form-control form-control-sm">
                   </div>

               </div>
               <div class="col col-md-3 ">
                   <div class="form-group">
                       <label for="" class="label">Producto</label>
                       <select name="producto" id="producto" class="form-control form-control-sm">
                           @foreach($producto as $product => $key)
                               <option value={!! $key->cproducto.'-'.$key->csubsistema !!}>{!! $key->descripcion !!}</option>
                           @endforeach
                       </select>
                   </div>
               </div>

               <div class="col col-md-3 ">
                   <div class="form-group">
                       <label for="" class="label">Estatus</label>
                       <select name="status" id="status" class="form-control form-control-sm">
                           @foreach($status as $sta => $keys)
                               <option value={!! $sta !!}>{!! $keys !!}</option>
                           @endforeach
                       </select>
                   </div>
               </div>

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
        $('#fdesde').on('change', function () {
            var fdesde = $('#fdesde').val()
            $('#fhasta').attr("min", fdesde);
        });

        $('#cmdExe').on('click', function (e) {
            var fdesde = $('#fdesde').val()
            var fhasta = $('#fhasta').val()
            var product = $('#producto').val()
            var status = $('#status').val()


            if (!fdesde || !fhasta)
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe Completar los campos requeridos</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            else {
                window.open('{!! route('prestamos.informe_view_print') !!}/'+ fdesde +'/'+ fhasta  +'/'+ product +'/'+ status)
            }
        })

    }
    pagefunction();

</script>
