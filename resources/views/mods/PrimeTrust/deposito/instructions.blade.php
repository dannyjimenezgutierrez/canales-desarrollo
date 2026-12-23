<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">
            <h5 class="card-title text-info">
                Información para realizar la transferencia
            </h5>
            <p>Se debe realizar una transferencia a la siguiente cuenta con los datos proporcionados para depositar exitosamente los fondos.</p>
            <div class="row" style="margin-bottom: 10px">
                <div class="col-md-3">
                    <label for="">Nombre Titular</label>
                    <input type="text"  id="titular" class="form-control" disabled>
                </div>
                <div class="col-md-3" style="margin-top: 5px">
                    <lable for="">Número de Cuenta</lable>
                    <input type="text" id="cuenta" class="form-control" disabled>
                </div>
                <div class="col-md-3" style="margin-top: 5px">
                    <lable for="" >Número de Teléfono</lable>
                    <input type="text" id="telefono" class="form-control" disabled>
                </div>
                <div class="col-md-3" style="margin-top: 5px">
                    <lable for="" >Referencia (Importante)</lable>
                    <input type="text" id="referencia" class="form-control" disabled>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <label for="">ABA</label>
                    <input type="text"  id="aba" class="form-control" disabled>
                </div>
                <div class="col-md-6" style="margin-top: 5px">
                    <lable for="">Dirección</lable>
                    <input type="text" id="direccion" class="form-control" disabled>
                </div>
            </div>
        </div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" id="cerrar">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>

<script>

    var mod2 = {
        modal_content: $("#remoteModal .modal-content"),
    };

    pageSetUp();
    var instrucciones = {!! $model->wire_instruction!!}
    $('#titular').val(instrucciones['credit-to'])
    $('#cuenta').val(instrucciones['account-number'])
    $('#telefono').val(instrucciones['bank-phone'])
    $('#referencia').val(instrucciones['reference'])
    $('#aba').val(instrucciones['account-number'])
    $('#direccion').val(instrucciones['bank-address'])

    $('#cerrar').on('click',function (){
        loadURL("{!! route('Prime_trust.tranfer.references_view') !!}", mod.modal_content);
    })

</script>
