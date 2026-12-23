<?php
$mult = 1;
if (isset($centsLimit)) {
    if ($centsLimit > 0) {
        $mult = pow(10, $centsLimit);
    }
}
try {
    $value *= $mult;
} catch (Exception $e) {

} ?>

<section class="col col-{!! isset($col)?$col:'6' !!}">
    <label for="{!! $name !!}"
           class="label">{!! $label !!} {!! (isset($required) && $required == true)?' <span class="txt-color-red">*</span>':'' !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-calculator"></i>
        <input class="text-right {!! (isset($class) && $class != "")?$class:'' !!}" autocomplete="off" type="text"
            name="{!! $name !!}" id="{!! $name !!}"
            {!! (isset($required) && $required == true)?' required':'' !!}
               {!! (isset($disabled) && $disabled == true)?' disabled':'' !!}
            value="{!! isset($value)?$value:0 !!}"
        />
    </label>
</section>

<script>
    loadScript('js/plugin/jquery-price_format/jquery.price_format.2.0.js', function () {

        var e = $("#{!! $name !!}");
        e.priceFormat({
            centsSeparator: '.',
            thousandsSeparator: ',',
            limit: parseInt('{!! (isset($limit) && $limit != '')?$limit:'20' !!}'),
            centsLimit: parseInt('{!! (isset($centsLimit) && $centsLimit != '')?$centsLimit:'2' !!}')
        });
    });

    $("#porce").change(function(){
        let porce = parseFloat($("#porce").val().replace(/,/g, ""));
        if(porce > 100){
            $("#porce").val("")
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>Porcentaje no puede ser mayor a 100</i>",
                color: "#920a09",
                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                timeout: 4000
            });
            $("#porce").focus();
        }
    })
</script>
