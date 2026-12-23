<section class="col col-{!! isset($col)?$col:'6' !!}">
    <label for="{!! $name !!}" class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-key"></i>
        <input type="password" name="{!! $name !!}" id="{!! $name !!}"
               {!! (isset($required) && $required == true)?'required':'' !!}
               value="{!! isset($value)?$value:"" !!}"/>
    </label>
</section>
