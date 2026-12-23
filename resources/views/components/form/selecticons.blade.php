<section class="col col-{!! isset($col)?$col:'6' !!}">
    <label for="{!! $name !!}" class="label">{!! $label !!}</label>
    <label for="" class="input">
        <i class="icon-append fa fa-comment"></i>
        <input data-placement="bottomRight" class="icp icp-auto"  type="text" name="{!! $name !!}" id="{!! $name !!}"
               {!! (isset($required) && $required == true)?'required':'' !!}
               value="{!! isset($value)?$value:"" !!}"/>
        <span class="input-group-addon"></span>
    </label>
</section>
