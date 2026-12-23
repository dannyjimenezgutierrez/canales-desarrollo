<div class="form-group">
    <label for="{{ $name }}" id="{!! $name !!}-label">{{ $label }}
        @if(isset($required) && $required)
            <star class="star">*</star>
        @endif
        @if(isset($icon) && $icon)
            <i class="nc-icon {!! $iconClass !!}" {!! isset($iconTitle) ? 'title="'. $iconTitle .'"' : ''!!}/>
        @endif
    </label>
    <input type="text" autocomplete="off" id="{{ $name }}" value="{{ $value ?? '' }}" name="{{ $name }}"
           @if(isset($required) && $required)
               required
           @endif
           @if(isset($readonly) && $readonly)
               disabled
           @endif
           placeholder="{!! $placeholder ?? '' !!}"
           class="form-control {{ $class ?? '' }} inputmask" data-inputmask="{{$inputmask ?? ''}}" minlength="2"
           maxlength="35">

</div>
