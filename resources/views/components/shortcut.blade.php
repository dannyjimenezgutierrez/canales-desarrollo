@php

    //Por cada grup. buscar las areas que tiene cada grupo
    $grupos = [];
    $aplicaciones = [];
    $areas = [];

    $items = \App\Models\UsersGroup::where('user_id',Auth::user()->id)->get();
    foreach ($items as $item) {
        array_push($grupos, $item->group_id);
    }

    $items = \App\Models\GroupApp::whereIn('group_id', $grupos)->get();
    foreach ($items as $item) {
        array_push($aplicaciones, $item->app_id);
    }


@endphp
<!-- #SHORTCUT AREA : With large tiles (activated via clicking user name tag)
     Note: These tiles are completely responsive, you can add as many as you like -->
<div id="shortcut">
    <ul>
        @foreach(\App\Models\sys_apps::whereIn('id', $aplicaciones)->get() as $app)

            <li>
                <a href="#{!! route($app->route, [], false) !!}" class="jarvismetro-tile big-cubes bg-color-blue"> <span class="iconbox"> <i
                            class="fa {!! $app->icon !!} fa-4x"></i> <span>{!! $app->nombre !!}</span> </span>
                </a>
            </li>

        @endforeach


    </ul>
</div>
<!-- END SHORTCUT AREA -->
