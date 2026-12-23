<section class=" col col-{!! isset($col)?$col:'6' !!}">
    <label for="{!! $name !!}" class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-envelope-o"></i>
        <input class="form-control" type="email" name="{!! $name !!}" id="{!! $name !!}"
               {!! (isset($required) && $required == true)?'required':'' !!}
               value="{!! $value !!}"/>

    </label>
</section>
