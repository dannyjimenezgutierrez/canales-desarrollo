@if(isset($col) && $col == "")
    <section>
@else
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endif

    <label for="{!! $name !!}" class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-calendar"></i>
        <input type="text" class="datepicker" autocomplete="off" name="{!! $name !!}" id="{!! $name !!}" data-dateformat="{!! (isset($dateformat))?$dateformat:"dd/mm/yy" !!}"
               {!! (isset($required) && $required == true)?'required':'' !!}
               value="{!! isset($value)?$value:"" !!}"/>
    </label>
</section>
