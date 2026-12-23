<div class="row">
    @include('components.form.currency', ['label'=>'Valor Nominal', 'name'=>'Txt_Valor_Nominal', 'value' =>(isset($item->Txt_Valor_Nominal) && $item->Txt_Valor_Nominal!="")?$item->Txt_Valor_Nominal:"", 'required'=>'true' , 'col'=>'6' ])
    @include('components.form.currency', ['label'=>'En Circulación', 'name'=>'Txt_En_Circulacion', 'value' =>(isset($item->Txt_En_Circulacion) && $item->Txt_En_Circulacion!="")?$item->Txt_En_Circulacion:"", 'required'=>'true' , 'col'=>'6' ])
</div>

<script>
    pageSetUp();
</script>
