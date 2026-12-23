@if(isset($col) && $col == "")
    <section>
@else
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endif
        <label for="{!! $name !!}" class="label">{!! $label !!}</label>
        <label for="" class="textarea">
            <i class="icon-append fa fa-comment"></i>
            <textarea class="form-control" type="text" name="{!! $name !!}"
                      id="{!! $name !!}" {!! (isset($required) && $required == true)?'required':'' !!}>{!! isset($value)?$value:"" !!}</textarea>
        </label>
    </section>
