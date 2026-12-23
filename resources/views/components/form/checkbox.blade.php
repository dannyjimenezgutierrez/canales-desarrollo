<section class="col col-{!! isset($col)?$col:'6' !!}">
    <label class="checkbox">
        <input type="checkbox" name="{!! $name !!}" id="{!! $name !!}"
               value="1" {!! isset($checked) && $checked=='true'?"checked":"" !!}/>
        <i></i>
        {!! $label !!}
    </label>
</section>
