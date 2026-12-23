<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>

<div class="modal-body">
    <div class="smart-form">
        {{ csrf_field() }}
        <h6 class="text-center">Seleccione los campos para generer el reporte de transferencia </h6>
        <fieldset>
            <div class="row">

                <div class="col col-md-4 ">
                    <div class="form-group">
                        <label for="" class="label">Numero de Lote</label>
                        <select name="lote" id="lote" class="form-control form-control-sm">
                            <option disabled selected>Seleccione...</option>
                            @foreach($lotes as $l)
                                <option value="{!! $l->id !!}">
                                    000{!! $l->id !!}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col col-md-4 ">
                    <div class="form-group">
                        <label for="" class="label">Estatus de Transferencias</label>
                        <select name="tipoTran" id="tipoTran" class="form-control form-control-sm">
                                <option value="2">Procesadas</option>
                                <option value="3">No Procesada</option>
                                <option value="T">TODAS</option>
                        </select>
                    </div>
                </div>

                <div class="col col-md-4 ">
                    <div class="form-group">
                        <label for="" class="label">Tipo de documento</label>
                        <select name="tipoDoc" id="tipoDoc" class="form-control form-control-sm">
                            <option value="PDF">PDF</option>
                            <option value="XLS">XLS</option>
                        </select>
                    </div>

                </div>


            </div>
        </fieldset>

    </div>

</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success btn-lg" id="cmdExe">
        <i class="fa fa-save"></i>
        Generar Reporte
    </button>
</div>
<script>

    var pagefunction = function () {

        $('#cmdExe').on('click', function (e) {
            var lote = $('#lote').val()
            var tipoTran = $('#tipoTran').val()
            var tipoDoc = $('#tipoDoc').val()


            if (!lote || !tipoTran || !tipoDoc)
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe Completar los campos requeridos</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            else {
                window.open('{!! route('pagosMasivos.transfer.reporte') !!}/'+ lote +'/'+ tipoTran  +'/'+ tipoDoc )
            }
        })

    }
    pagefunction();

</script>
