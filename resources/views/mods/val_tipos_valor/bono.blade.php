<div class="row">
    @include('components.form.datepicker', ['label'=>'Fecha de Emisión', 'name'=>'Txt_Fch_Emision', 'value' =>(isset($item->vrf_femision) && $item->vrf_femision!="")?$item->vrf_femision->format('d/m/Y'):"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.datepicker', ['label'=>'Fecha de Vencimiento', 'name'=>'Txt_Fch_Venc', 'value' =>(isset($item->vrf_fvencimiento) && $item->vrf_fvencimiento!="")?$item->vrf_fvencimiento->format('d/m/Y'):"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.datepicker', ['label'=>'Amortización Inicial', 'name'=>'Txt_Fch_Amort_Ini', 'value' =>(isset($item->vrf_famort1) && $item->vrf_famort1!="")?$item->vrf_famort1->format('d/m/Y'):"", 'required'=>'true' , 'col'=>'4' ])
</div>
<div class="row">
    @include('components.form.select', ['inverse'=> true, 'label'=>'Pago de Capital', 'name'=>'Cbo_PagoCapital', 'data' => $pagoCapital,  'selected' =>(isset($item->vrf_ctpamortizac) && $item->vrf_ctpamortizac!="")?$item->vrf_ctpamortizac:"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.select', ['inverse'=> true,'label'=>'Pagos de Interés', 'name'=>'Cbo_PagoInteres', 'data' => $pagoInteres,  'selected' =>(isset($item->vrf_cfrecuencia) && $item->vrf_cfrecuencia!="")?$item->vrf_cfrecuencia:"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.datepicker', ['label'=>'Cupón Inicial:', 'name'=>'Txt_Fch_Cupon_Ini', 'value' =>(isset($item->vrf_fcupon1) && $item->vrf_fcupon1!="")?$item->vrf_fcupon1->format('d/m/Y'):"", 'required'=>'true' , 'col'=>'4' ])
</div>
<div class="row">
    @include('components.form.select', ['inverse'=> true,'label'=>'Tasa de Interés', 'name'=>'Cbo_TasaInteres', 'data' => $tasaInteres,  'selected' =>(isset($item->vrf_cinteres) && $item->vrf_cinteres!="")?$item->vrf_cinteres:"", 'col'=>'4' ])
    @include('components.form.currency', ['centsLimit'=> 6,'label'=>'Tasa de Interés Fija', 'name'=>'Txt_Tasa_Inter_Fija', 'value' =>(isset($item->vrf_dtasa) && $item->vrf_dtasa!="")?$item->vrf_dtasa:0, 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.select', ['inverse'=> true,'label'=>'Primer Cupón:', 'name'=>'Cbo_Primer_Cupon', 'data' => $Cbo_Primer_Cupon,  'selected' =>(isset($item->vrf_cupon1_fcol) && $item->vrf_cupon1_fcol!="")?$item->vrf_cupon1_fcol:"", 'required'=>'true' , 'col'=>'4' ])
</div>
<div class="row">
    @include('components.form.select', ['inverse'=> true,'label'=>'Base del cálculo', 'name'=>'Cbo_BaseCalculo', 'data' => $baseCalculo,  'selected' =>(isset($item->vrf_cbasecalculo) && $item->vrf_cbasecalculo!="")?$item->vrf_cbasecalculo:"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.select', ['inverse'=> true,'label'=>'Método de Redención:', 'name'=>'Cbo_Metodo_Red', 'data' => $Cbo_Metodo_Red,  'selected' =>(isset($item->vrv_dval_nom) && $item->vrv_dval_nom!="")?$item->vrv_dval_nom:"", 'required'=>'true' , 'col'=>'4' ])
    @include('components.form.currency', ['centsLimit'=> 6, 'label'=>'Factor', 'name'=>'Txt_Factor', 'value' =>(isset($item->val_factor) && $item->val_factor!="")?$item->val_factor:"000", 'required'=>'true' , 'col'=>'4' ])
</div>

<script>
    var pagefunction = function () {
        $('.datepicker').datepicker({
            dateFormat: 'dd/mm/yy',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $("#Txt_Fch_Venc").on("change", function () {
            $("#Txt_Fch_Amort_Ini").val($(this).val());
        });

    }
    pagefunction();

</script>
