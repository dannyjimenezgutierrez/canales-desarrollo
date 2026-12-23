<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">
    <form id="reporte" action="" method="POST">
        <div class="row">

            <div class="col-md-4" style="display: flex; flex-direction: column;">
                <label for="">Cliente Compass Bank</label>
                <select name="cliente" id="cliente" required style="width:100%"  class="form-control form-control-sm select2">
                    <option value="" selected disabled>Seleccione un cliente</option>
                    @foreach($cliente as $c)
                        <option value="{!! $c->acceso_cod_cli !!}">{!! $c->acceso_nombres !!}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Desde', 'name' => 'desde', 'required' => true])
            </div>
            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Hasta', 'name' => 'hasta', 'required' => true])
            </div>


        </div>

        <div class="row">

            <div class="col-md-4">
                <label for="">Tipo de Transaccion</label>
                <select name="tipo_trx" id="tipo_trx" required  class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione</option>
                    <option value="TODAS">TODAS</option>
                    <option value="ci">Compra Interna</option>
                    <option value="vi">Venta Interna</option>
                    <option value="ce">Compra</option>
                    <option value="ve">Venta</option>
                    <option value="d">Deposito</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="">Moneda del Movimiento</label>
                <select name="moneda" id="moneda" required  class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione una opcion</option>
                    <option value="TODAS">TODAS</option>
                    <option value="USDT">USDT</option>
                    <option value="BTC" >BTC</option>
                    <option value="ETH" >ETH</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="">Tipo de reporte</label>
                <select name="repo" id="repo" required  class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione una opcion</option>
                    <option value="xls">EXCEL</option>
                    <option value="pdf" >PDF</option>
                </select>
            </div>



        </div>

    </form>

    <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            Generar
        </button>
    </div>
</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){

        var cliente = $('#cliente').val();
        var desde = $('#desde').val();
        var hasta = $('#hasta').val();
        var tipo_trx = $('#tipo_trx').val();
        var moneda = $('#moneda').val();
        var repo = $('#repo').val();
        if (desde && hasta && tipo_trx && moneda && repo && cliente) {
            window.open("{!! route('posicionesUsdt.estado_save') !!}/"  + cliente + "/" + desde + "/" + hasta + "/"+ tipo_trx +"/"+ moneda +"/" + repo);
            // mod.modal.modal('hide')

        }else{
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>Complete los campos requeridos.</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }
    })

    $("#desde").datepicker({
        dateFormat : "dd-mm-yy",
        prevText : '<i class="fa fa-chevron-left"></i>',
        nextText : '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });

    $("#hasta").datepicker({
        dateFormat : "dd-mm-yy",
        prevText : '<i class="fa fa-chevron-left"></i>',
        nextText : '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });

    $("#cliente").select2({
        dropdownParent: $('#remoteModal'),
        placeholder: 'Buscar un banco custodio'
    });

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    // pagefunction();

</script>
