@if(!isset($noCool))
    <section class="col col-{!! isset($col)?$col:'6' !!}">
        @endif

        <div class="form-group">
            @if(isset($label))
                <label for="{!! $name !!}" class="label">{!! $label !!}
                    @if(isset($required) && $required)
                        <star class="star text-danger">*</star>
                    @endif
                </label>
            @endif
            <select name="{!! $name !!}" id="{!! $name !!}" style="width:100%" class="form-control {{ $class ?? '' }}">
                <option value="" disabled>Seleccione una opcion</option>
                @if(isset($data))


                    @if($data instanceof \Illuminate\Database\Eloquent\Collection)

                        @foreach($data as $row)
                            <option
                                value="{!! $row->value!!}" 
                                {!! (isset($selected) && $selected == $row->value)?"selected":"" !!}
                            >
                                {!! $row->label !!}
                            </option>
                        @endforeach

                    @elseif(is_array($data) && count($data)>0)

                        @foreach($data as $label=> $value)
                            <option
                                value="{!! $value !!}" {!! (isset($selected) && $selected == $value)?"selected":"" !!}>{!! $label !!}
                            </option>
                        @endforeach

                    @endif

                @endif

            </select>
        </div>

        @if(!isset($noCool))
    </section>
@endif

