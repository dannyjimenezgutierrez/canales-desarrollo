<section class="col col-{!! isset($col)?$col:'6' !!}">
    <label for="{!! $name !!}" class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-comment"></i>
        <input class="form-control" type="number" name="{!! $name !!}" id="{!! $name !!}"
               {!! (isset($required) && $required == true)?'required':'' !!}
               value="{!! $value !!}"/>
    </label>
</section>
