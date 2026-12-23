@if(isset($col) && $col == "")
    <section>
@else
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endif

    <label class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-info-circle"></i>
        <strong><span class="txt-color-blue">{!! isset($value)?$value:"" !!}</span></strong>
    </label>
</section>
