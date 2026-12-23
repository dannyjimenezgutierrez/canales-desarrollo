@if(!isset($noCool))
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endIf
        <label for="{!! $name !!}" class="label">{!! $label !!}
            @if(isset($required) && $required || isset($onlyShowRequiredIco) && $onlyShowRequiredIco)
                <star class="star text-danger">*</star>
            @endif
        </label>
        <label for="" class="input">
            @if(!isset($withoutIcon))
                <i class="icon-append fa fa-comment"></i>
            @endif
            <input type="text" name="{!! $name !!}" id="{!! $name !!}"
                {!! (isset($maxlength) && $maxlength != '')?' maxlength="'.$maxlength.'" ':'' !!}
                {!! (isset($required) && $required == true)?'required':'' !!}
                value="{!! isset($value)?$value:"" !!}" 
                placeholder="{!! isset($placeholder)?$placeholder:"" !!}" 
                class="{{ $class ?? '' }}"
                {!! (isset($readonly) && $readonly) ? 'readonly="true"':'' !!}
                {!! (isset($disabled) && $disabled) ? 'disabled':'' !!}
            />
        </label>
@if(!isset($noCool))
    </section>
@endIf
