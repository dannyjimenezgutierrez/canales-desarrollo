<span class="onoffswitch">
    <input type="checkbox" id="{!! $name !!}" name="{!! $name !!}"
           class="onoffswitch-checkbox" {!! isset($attr)?$attr:"" !!} {!! isset($checked) && $checked =='true'?' checked':'' !!}>
    <label class="onoffswitch-label" for="{!! $name !!}">
        <span class="onoffswitch-inner" data-swchon-text="SI" data-swchoff-text="NO"></span>
        <span class="onoffswitch-switch"></span>
    </label>
</span>
