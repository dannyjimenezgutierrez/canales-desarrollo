
@if(!isset($noCol))
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endif
        <label for="{!! $name !!}"
            class="label">{!! $label !!} {!! (isset($required) && $required == true)?' <span class="txt-color-red">*</span>':'' !!}</label>
        <label for="" class="input">
            <i class="icon-append fa fa-comment"></i>
            <input type="file" name="{!! $name !!}" id="{!! $name !!}"
                {!! (isset($maxlength) && $maxlength != '')?' maxlength="'.$maxlength.'" ':'' !!}
                {!! (isset($required) && $required == true)?'required':'' !!}
                value="{!! isset($value)?$value:"" !!}"
                @if(isset($accept))
                    accept="{{$accept}}"
                    title="Permitidos: {{$accept}}"
                @endif
                />
        </label>
@if(!isset($noCol))
    </section>
@endif
