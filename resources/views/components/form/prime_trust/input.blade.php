<div class="form-group">
    <label for="{{ $name }}" id="{!! $name !!}-label" class="label">{{ $label }}
        <star 
            class="star text-danger" 
            style="{!! isset($required) && $required  ? '' : 'display: none;' !!}" 
            id="{!! $name !!}-requiredIcon"
        >*</star>
        @if(isset($icon) && $icon)
            <i class="fa {!! $iconClass !!}" {!! isset($iconTitle) ? 'title="'. $iconTitle .'"' : ''!!}/>
        @endif
    </label>
    <input type="text" autocomplete="off" id="{{ $name }}" value="{{ $value ?? '' }}" name="{{ $name }}"
        @if(isset($placeholder))
            placeholder="{!! $placeholder !!}"
        @endif

        @if(isset($date_format))
            data-dateformat="{!! $date_format !!}"
        @endif

        @if(isset($required) && $required)
            required
        @endif

        @if(isset($disabled) && $disabled)
            disabled
        @endif

        @if(isset($readonly) && $readonly)
            readonly
        @endif

        minlength = "{!! isset($minlength) && $minlength ? $minlength : 1!!}"
        maxlength="{!! isset($maxlength) && $maxlength ? $maxlength : 35!!}"
        class="form-control {{ $class ?? '' }}"
        {{-- style="padding-left: 5px !important;" --}}
    >

</div>

<script>
    @if(isset($type) && $type == 'number')
        $('#{!! $name !!}').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    @endif

    @if(isset($soltdc) && $soltdc)
         $('#{!! $name !!}').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
            $(this).attr('type', 'password');
        })
    @endif

    @if(isset($prere) && $prere)
         $('#{!! $name !!}').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        })
    @endif
</script>
