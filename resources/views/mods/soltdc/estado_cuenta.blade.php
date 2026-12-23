<div class="modal-header">
    <h2 class="modal-title text-center">{!! $title !!} </h2>
</div>
<div class="modal-body">
    <div class="smart-form" >
        {{ csrf_field() }}
        <h6 class="text-center">Introduzca un rango de fechas</h6>
        <fieldset>
            <div class="row">
                @include('components.form.datepicker',['col'=> 6,'name'=>'fdesde','label' => 'Escoja el mes y año','required'=>false])

                <div class="col col-md-6">
                    <label class="form-label" for="">Clientes Compass Bank
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cliente" id="cliente" class="form-control select2"
                            style="width: 100%;">
                        <option value="" selected disabled>Seleccione un cliente</option>
                        @foreach($users as $c)
                            <option value="{!! $c->id !!}">{!! $c->nombre_usuario !!}</option>
                        @endforeach
                    </select>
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

        $("#cliente").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $('.datepicker').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $('#cmdExe').on('click',function(e){
            var fdesde = $('#fdesde').val()
            var cliente = $('#cliente').val()


            if(!fdesde || !cliente){
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Complete los campos requeridos</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }else{
                window.open('{!! route('soltdc.estado_cuenta')!!}/'+ fdesde +'/' + cliente)
            }



        })

    }

    $(document).ready(function() {
        pagefunction();
    });

</script>
