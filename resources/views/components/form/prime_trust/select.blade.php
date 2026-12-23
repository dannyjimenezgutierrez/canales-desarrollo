@php
    $enableSelect2 = isset($enableSelect2) && $enableSelect2 == true ? true: false;
@endphp
<div class="form-group" id="{{ $name }}-form-group">
    <label for="{{ $name }}" class="label">{{ $label }}
        <star 
            class="star text-danger" 
            style="{!! isset($required) && $required  ? '' : 'display: none;' !!}" 
            id="{!! $name !!}-requiredIcon"
        >*</star>
    </label>
    <select type="text" name="{{ $name }}" id="{{ $name }}" 
        class="form-control {{ $class ?? '' }} {{ $enableSelect2 === true ? 'select2' : ''}}"
        @if(isset($required) && $required)
            required
        @endif
        @if(isset($disabled) && $disabled)
            disabled
        @endif
        style="
            @if(isset($maxHeightPx) && $maxHeightPx > 0)
                appearance: none;
                -webkit-appearance: none;
                max-height: {{$maxHeightPx}}px;
            @endif
            @if($enableSelect2 == true)
                width: 100%;
            @endif
        "
    >
        @if(isset($placeholder))
            <option {!! (isset($placeDisable)) ? ($placeDisable ?'disabled': '' ) : 'disabled' !!} selected value="">{!! $placeholder !!}</option>
        @endif
        @if(isset($data))
            @foreach($data as $label => $value)
                <option value="{!! $value !!}" {!! (isset($selected) && $selected == $value)?"selected":"" !!}>{!! $label !!}</option>
            @endforeach
        @endif
    </select>
</div>
<script>
    @if($enableSelect2 === true)
        $(document).ready(function() {
            $('#{!! $name  !!}').select2({
                dropdownParent: $('#{!! $name !!}-form-group'),
                placeholder: '{!! isset($placeholder) ? $placeholder : "" !!}',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    }
                }
            })
        })
    @endif
</script>
