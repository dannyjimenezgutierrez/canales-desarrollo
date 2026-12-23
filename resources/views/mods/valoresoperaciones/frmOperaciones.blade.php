<style>
    .currency {
        text-align: right;
    }
</style>
<div class="row">
    <section class="col col-2">
        <label class="label">Divisa</label>
        <label class="select">
            <select name="Cbo_Divisas" id="Cbo_Divisas">
                <option value="BRL">BRL - Brazilian Real</option>
                <option value="COP">COP - Colombian Peso</option>
                <option value="CRC">CRC - Colón Costarricense</option>
                <option value="AUD">AUD - Dolar Australiano</option>
                <option value="CAD">CAD - Dolar Canadiense</option>
                <option value="KYD">KYD - Dólar de las Islas Caimán</option>
                <option value="EUR">EUR - Euro €</option>
                <option value="JPY">JPY - Japanese Yen</option>
                <option value="GBP">GBP - Libra Esterlina</option>
                <option value="PAB">PAB - Panamanian Balboa</option>
                <option value="ARS">ARS - Peso Argentino</option>
                <option value="DOP">DOP - Peso Dominicano</option>
                <option value="UYU">UYU - Peso Uruguayo</option>
                <option value="CHF">CHF - Swiss Franc</option>
                <option value="USD" selected="">USD - US Dollar</option>
                <option value="BS">BS - Venezuelan Bolivar</option>
            </select>
            <i></i>
        </label>

    </section>

    <section class="col col-6">
        <label class="label">Operaci&oacute;n</label>
        <label class="select">
            <select class="calculoIntereses" name="Cbo_Operacion" id="Cbo_Operacion">
                <option value="RFI$">COMPRA-VENTA</option>
                <option value="TRF$">TRASPASO</option>
            </select>
            <i></i>
        </label>
    </section>
    <section class="col col-2">
        <label for="" class="label">Fecha Operación</label>
        <label class="input">
            <input type="text" class="datepicker" data-dateformat="dd-mm-yy" name="Txt_Fch_Oper"
                   id="Txt_Fch_Oper"
                   value="{!! \Carbon\Carbon::now()->format('d-m-Y') !!}">
        </label>
    </section>
    <section class="col col-2">
        <label for="" class="label">Fecha Valor</label>
        <label class="input">
            <input type="text" class="datepicker calculoIntereses" data-dateformat="dd-mm-yy" name="Txt_Fch_Valor"
                   id="Txt_Fch_Valor"
                   value="{!! \Carbon\Carbon::now()->format('d-m-Y') !!}">
        </label>
    </section>

</div>

<div class="row">
    <section class="col col-6">

        <div class="form-group">
            <label for="Txt_CodTitulo" class="label">Valor / Instrumento:</label>

            <select class="select2 calculoIntereses" , name="Txt_CodTitulo" id="Txt_CodTitulo" required
                    style="width: 100%;">
                <option value="">SELECCIONE UN INSTRUMENTO</option>
                @foreach($valores as $valor)
                    <option value="{!! $valor->val_scodigo !!}">
                        {!! $valor->val_scodigo !!} {!! $valor->val_sdescripcion !!} ({!! $valor->val_isin !!})
                    </option>
                @endforeach
            </select>
        </div>

    </section>
    <section class="col col-6">
        <div class="form-group">
            <label for="Txt_CodCustodio" class="label">Banco custodio:</label>
            <select class="select2" name="Txt_CodCustodio" id="Txt_CodCustodio" required
                    style="width: 100%;">
                <option value="">SELECCIONE UN BANCO CUSTODIO</option>
                @foreach($bancos as $banco)
                    <option value="{!! $banco->id !!}">
                        {!! $banco->id !!} - {!! $banco->per_sncorto !!}
                    </option>
                @endforeach
            </select>
        </div>
    </section>
</div>

<div class="row">
    <section class="col col-6">
        <div class="form-group">
            <label for="Txt_CodComprador" class="label">Comprador:</label>
            <select class="select2" name="Txt_CodComprador" id="Txt_CodComprador" required
                    style="width: 100%;">
                <option value="">SELECCIONE UN COMPRADOR</option>
                @foreach($carteras as $cartera)
                    <option value="{!! $cartera->id !!}">
                        {!! $cartera->id !!} {!! $cartera->per_sncorto !!} {!! $cartera->car_sdiv_base !!}
                    </option>
                @endforeach
            </select>
        </div>
    </section>
    <section class="col col-6">
        <div class="form-group">
            <label for="Txt_CodVendedor" class="label">Vendedor:</label>
            <select class="select2" name="Txt_CodVendedor" id="Txt_CodVendedor" required
                    style="width: 100%;">
                <option value="">SELECCIONE UN VENDEDOR</option>
                @foreach($carteras as $cartera)
                    <option value="{!! $cartera->id !!}">
                        {!! $cartera->id !!} {!! $cartera->per_sncorto !!} {!! $cartera->car_sdiv_base !!}
                    </option>
                @endforeach
            </select>
        </div>
    </section>
</div>
<div class="row">
    @include('components.form.currency',["centsLimit"=> 2, "class"=>"calculoIntereses", 'label'=>'Cantidad', 'name'=>'Txt_Cantidad', 'required'=>'true', 'col'=>'4', 'value'=>0])
</div>
<div class="info_full">
    <div class="row">
        @include('components.form.currency',["centsLimit"=> 8, "class"=>"calculoIntereses", 'label'=>'Precio Comprador', 'name'=>'Txt_PrecioC',  'col'=>'4', 'value'=>0.00000000])
        @include('components.form.currency',["centsLimit"=> 8, "class"=>"calculoIntereses", 'label'=>'Precio Vendedor', 'name'=>'Txt_PrecioV',  'col'=>'4', 'value'=>0.00000000])
    </div>
    <div class="row">
        @include('components.form.currency',["centsLimit"=> 2, "class"=>"calculoIntereses", 'label'=>'Comision', 'name'=>'Txt_Comision', 'col'=>'4', 'value'=>0.00000000])
        @include('components.form.currency',["centsLimit"=> 2, "class"=>"calculoIntereses", 'label'=>'Intereses', 'name'=>'Txt_Intereses',  'col'=>'4', 'value'=>0.00000000])
    </div>
    <div class="row">
        <section class="col col-3">
            <label for="" class="label">Monto Bruto:</label>
            <label class="input">
                <input type="text" class="currency" name="lbl_mto_bruto" id="lbl_mto_bruto" value="0.00000000">
            </label>
        </section>

        <section class="col col-3">
            <label for="" class="label">Monto a Cobrar:</label>
            <label class="input">
                <input type="text" class="currency" name="lbl_mto_cobrar" id="lbl_mto_cobrar" value="0.00000000">
            </label>
        </section>

        <section class="col col-3">
            <label for="" class="label">Monto a Pagar:</label>
            <label class="input">
                <input type="text" class="currency" name="lbl_mto_pagar" id="lbl_mto_pagar" value="0.00000000">
            </label>
        </section>

        <section class="col col-3">
            <label for="" class="label">Utilidad:</label>
            <label class="input">
                <input type="text" class="currency" name="lbl_utilidad" id="lbl_utilidad" value="0.00000000">
            </label>
        </section>
    </div>
    <div class="row">
        <section class="col col-3">
            <label for="" class="label">Ultimo pago de Cupon:</label>
            <label class="input">
                <input type="text" class="no-border" name="ultimo_pago_cupon" id="ultimo_pago_cupon" value="" readonly>
            </label>
        </section>

        <section class="col col-3">
            <label for="" class="label">Cantidad de dias:</label>
            <label class="input">
                <input type="text" class="no-border" name="cantidad_dias" id="cantidad_dias" value="" readonly>
            </label>
        </section>

        <section class="col col-3">
            <label for="" class="label">Tasa de interes:</label>
            <label class="input">
                <input type="text" class="no-border" class="" name="tasa_int" id="tasa_int" value="0.00000000" readonly>
            </label>
        </section>

    </div>

</div>

<script>
    $(function () {

        runAllForms();

        $("#Cbo_Operacion").on("change", function (e) {
            e.preventDefault();
            var valor = $(this).val();

            switch (valor) {
                case 'TRF$': //TRASPASO
                    $(".info_full").hide();
                    break;
                case 'RFI$': //COMPRA-VENTA
                    $(".info_full").show();
                    break;
            }

        });


        $("#Txt_CodCustodio").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un banco custodio'
        });

        $("#Txt_CodComprador").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar una cartera compradora'
        });

        $("#Txt_CodVendedor").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar una carteda vendedora'
        });

        $("#Txt_CodTitulo").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar una titulo'
        });


        $("#Txt_Fch_Oper").on('change', function () {
            $("#Txt_Fch_Valor").val($(this).val());
        });


        $(".currency").priceFormat({centsSeparator: '.', thousandsSeparator: ',', limit: 20, centsLimit: 8});

        $(".calculoIntereses").on('change', function () {

            var qC = $("#Txt_Cantidad").val();
            var qF = $("#Txt_Fch_Valor").val();
            var qCT = $("#Txt_CodTitulo").val();
            var qPC = $("#Txt_PrecioC").val();
            var qPV = $("#Txt_PrecioV").val();
            var qCo = $("#Txt_Comision").val();

            $.post("{!! route('valoresoperaciones.calculoIntereses') !!}", {
                qC: qC,
                qF: qF,
                qCT: qCT,
                qPC: qPC,
                qPV: qPV,
                qCo: qCo,
            }, function (respuesta) {
                if (respuesta.ok === true) {


                    $("#Txt_Intereses").val(respuesta.intereses);
                    $("#lbl_mto_bruto").val(respuesta.mto_bruto);
                    $("#lbl_mto_cobrar").val(respuesta.mto_cobrar);
                    $("#lbl_mto_pagar").val(respuesta.mto_pagar);
                    $("#lbl_utilidad").val(respuesta.mto_utilidad);

                    $("#ultimo_pago_cupon").val(respuesta.ultimo_pago_cupon);
                    $("#tasa_int").val(respuesta.tasa_int);
                    $("#cantidad_dias").val(respuesta.cantidad_dias);

                    $(".currency").priceFormat({
                        centsSeparator: ',',
                        thousandsSeparator: '.',
                        limit: 20,
                        centsLimit: 2
                    });


                }

            });
        });
    });
</script>
