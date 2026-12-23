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

    foreach (\App\Models\Sysapps::whereIn('id',$aplicaciones)->get() as $item) {
        array_push($areas, $item->areaid);
    }


@endphp

<!-- NAVIGATION : This navigation is also responsive

To make this navigation dynamic please make sure to link the node
(the reference to the nav > ul) after page load. Or the navigation
will not initialize.
-->
<nav>
    <!--
    NOTE: Notice the gaps after each icon usage <i></i>..
    Please note that these links work a bit different than
    traditional href="" links. See documentation for details.
    -->
    <ul>
        <li class="">
            <a href="{!! route('dashboard', [], false) !!}" title="Escritorio">
                <i class="fa fa-lg fa-fw fa-home"></i>
                <span class="menu-item-parent">Escritorio</span>
            </a>
        </li>
        @foreach(\App\Models\sys_areas::whereIn('id', $areas)->get() as $area)
            @php
                $areaNombre = strcasecmp(trim($area->nombre), 'Core') === 0 ? 'Sistema' : $area->nombre;
            @endphp
            <li>
                <a href="#" title="{!! $areaNombre !!}">
                    <i class="fa fa-lg fa-fw {!! $area->icon !!}"></i>
                    <span class="menu-item-parent">{!! $areaNombre !!}</span>
                </a>
                <ul>
                    @foreach(\App\Models\sys_apps::where('areaid', $area->id)->whereIn('id', $aplicaciones)->get() as $app)
                        @if(\Illuminate\Support\Facades\Route::has($app->route))
                            <li class="">
                                <a href="{!! route($app->route, [], false) !!}" title="{!! $app->nombre !!}">
                                    <i class="fa fa-lg fa-fw {!! $area->icon !!}"></i>
                                    <x></x>
                                    <span class="menu-item-parent">{!! $app->nombre !!}</span>
                                </a>
                            </li>
                            @if($app->route === 'categoriasContables.index')
                                <li class="">
                                    <a href="{!! route('core.campana_correo', [], false) !!}" title="Campaña por correo">
                                        <i class="fa fa-lg fa-fw fa-envelope"></i>
                                        <x></x>
                                        <span class="menu-item-parent">Campaña por correo</span>
                                    </a>
                                </li>
                            @endif
                        @endif
                    @endforeach
                </ul>
            </li>
        @endforeach

    </ul>
</nav>
<a href="{!! route('logout') !!}" class="btn btn-primary nav-demo-btn"><i class="fa fa-power-off"></i> Cerrar sesion</a>
