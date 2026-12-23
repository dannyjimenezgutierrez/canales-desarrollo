<div class="modal-header">
    <h2 class="modal-title text-center">Reporte De Consolidado de Bancos de Transferencias Incoming </h2>
</div>
<div class="modal-body">
    <div class="smart-form" >
        {{ csrf_field() }}
        <h6 class="text-center">Introduzca un rango de fechas</h6>
        <fieldset>
            <div class="row">
                @include('components.form.datepicker',['col'=> 4,'name'=>'fdesde','label' => 'Fecha Inicio','required'=>false])
                @include('components.form.datepicker',['col'=> 4,'name'=>'fhasta','label' => 'Fecha Final','required'=>false])
                @include('components.form.select',['col'=> 4,'name'=>'tipoDoc','label' => 'Tipo de Documento','required'=>true,'data'=>$data,'selected'=>'PDF'])
            </div>
            <div class="row">
                @include('components.form.select',['col'=> 4,'name'=>'moneda','label' => 'Tipo de Moneda','required'=>true,'data'=>$moneda,'selected'=>'', 'emptyLabel' => 'Seleccione'])
                <div class="col col-md-4">
                    <label class="label" for="">Banco Beneficiario
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="banco" id="banco" required class="form-control form-control-sm select2"
                            style="width: 100%;">
                        @foreach($bancos as $c)
                            <option value="{!! $c->ccuenta !!}">{!! $c->nombrecuenta !!}</option>
                        @endforeach
                    </select>
                </div>

                @include('components.form.select',['col'=> 4,'name'=>'status','label' => 'Estatus','required'=>true,'data'=>$status])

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

        $("#banco").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Seleccione un Banco'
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
            var fhasta = $('#fhasta').val()
            var tipoDoc = $('#tipoDoc').val()
            var status = $('#status').val()
            var moneda = $('#moneda').val()
            var banco = $('#banco').val()

            if(!banco || !status || !moneda){

                var camposFaltante = ""
                if(!moneda){
                    camposFaltante += camposFaltante != "" ? ", Moneda" : " Moneda"
                    $('#moneda').focus()
                }
                if(!banco){
                    camposFaltante += camposFaltante != "" ? ", Banco" : " Banco"
                    $('#banco').focus()
                }
                if(!status){
                    camposFaltante += camposFaltante != "" ? ", Estatus" : " Estatus"
                    $('#status').focus()
                }
                
                $.smallBox({
                    title: "Error",
                    content: `<i class='fa fa-clock-o'></i> <i>Debe seleccionar: ${camposFaltante}</i>`,
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }else{
                if (!fdesde || !fhasta)
                    window.open('{!! route('incoming.repo_conso')!!}/'+ tipoDoc +'/'+ banco+'/'+ moneda +'/'+ status)
                else{
                    window.open('{!! route('incoming.repo_conso')!!}/'+ tipoDoc +'/' +banco+'/'+ moneda +'/'+ status+'/' + fdesde +'/'+ fhasta +'/'+ status)
                }
            }



        })

    }

    $(document).ready(function() {
        pagefunction();
    });

</script>
