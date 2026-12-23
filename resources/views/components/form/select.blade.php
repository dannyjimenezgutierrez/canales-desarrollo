@if(isset($col) && $col == "")
    <section>
@else
    <section class="col col-{!! isset($col)?$col:'6' !!}">
@endif
        <label for="{!! $name !!}" class="label">{!! $label !!}
            @if(isset($required) && $required || isset($onlyShowRequiredIco) && $onlyShowRequiredIco)
                <star class="star text-danger">*</star>
            @endif
        </label>
        <label for="" class="select">
            <select name="{!! $name !!}" id="{!! $name !!}" class="form-control form-control-sm {!! isset($elementClass) ? $elementClass : '' !!}">
                @if(!isset($notEmptyAvailable))
                    <option value="">{!! isset($emptyLabel) ? $emptyLabel : 'Seleccione una opción' !!}</option>
                @endif
                @if($data instanceof \Illuminate\Database\Eloquent\Collection)
                    @foreach($data as $row)
                        <option class="{!! isset($optionClass) ? $optionClass : '' !!}"
                            value="{!! $row->value!!}" {!! (isset($selected) && $selected == $row->value)?"selected":"" !!}>{!! $row->label !!}
                        </option>
                    @endforeach
                @elseif(is_array($data) && count($data)>0)
                    @if(isset($inverse) && $inverse == true)
                        @foreach($data as $value => $label)
                            <option class="{!! isset($optionClass) ? $optionClass : '' !!}"
                                value="{!! $value !!}" data-selected="{!! $selected !!}"
                                data-value="{!! $value !!}" {!! (isset($selected) && (trim($selected) === trim($value)))?" selected ":"" !!}>{!! $label !!}
                            </option>
                        @endforeach
                    @else
                        @foreach($data as $label => $value)
                            <option class="{!! isset($optionClass) ? $optionClass : '' !!}"
                                value="{!! $value !!}" {!! (isset($selected) && (trim($selected) === trim($value)))?"selected":"" !!}>{!! $label !!}
                            </option>
                        @endforeach
                    @endif
                @endif
            </select>
            <i></i>
        </label>
    </section>
