<?php

namespace App\Services\Audit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Traduce un nombre de ruta a la aplicacion del menu (sys_apps) a la que pertenece.
 *
 * sys_apps.route guarda la ruta de entrada del modulo ("incoming.index"); el resto
 * de las rutas del modulo comparten el prefijo ("incoming.records", "incoming.download").
 */
class ModuleResolver
{
    /**
     * @var array|null ['routes' => [ruta => app], 'prefixes' => [prefijo => app]]
     */
    protected $apps;

    /**
     * @param string|null $routeName
     * @return array|null ['app_id' => int, 'module' => 'Incoming', 'area' => 'Transferencias', 'suffix' => 'download'|null]
     */
    public function resolve($routeName)
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        $apps = $this->apps();

        if (isset($apps['routes'][$routeName])) {
            return $apps['routes'][$routeName] + ['suffix' => null];
        }

        $prefix = $routeName;

        while (($pos = strrpos($prefix, '.')) !== false) {
            $prefix = substr($prefix, 0, $pos);

            if (isset($apps['prefixes'][$prefix])) {
                return $apps['prefixes'][$prefix] + ['suffix' => substr($routeName, strlen($prefix) + 1)];
            }
        }

        return null;
    }

    /**
     * "<area> / <aplicacion>[ / <accion>]", o el nombre fijo de audit.navigation.labels.
     *
     * @param string|null $routeName
     * @param string $path usado cuando la ruta no tiene nombre
     * @return string
     */
    public function label($routeName, $path)
    {
        $labels = config('audit.navigation.labels', []);

        if ($routeName !== null && isset($labels[$routeName])) {
            return $labels[$routeName];
        }

        $app = $this->resolve($routeName);

        if ($app !== null) {
            $label = trim($app['area'] . ' / ' . $app['module'], ' /');

            return $app['suffix'] !== null ? $label . ' / ' . $app['suffix'] : $label;
        }

        return $routeName !== null ? $routeName : '/' . ltrim($path, '/');
    }

    /**
     * Descarta el mapa en cache cuando cambia el menu.
     */
    public static function register()
    {
        $flush = function () {
            try {
                Cache::forget('audit.sys_apps');
                app(static::class)->apps = null;
            } catch (\Throwable $e) {
            }
        };

        foreach ([\App\Models\sys_apps::class, \App\Models\Sysapps::class, \App\Models\sys_areas::class, \App\Models\Sysareas::class] as $class) {
            $class::saved($flush);
            $class::deleted($flush);
        }
    }

    protected function apps()
    {
        if ($this->apps === null) {
            try {
                $this->apps = Cache::remember('audit.sys_apps', config('audit.modules_cache_seconds', 600), function () {
                    return $this->load();
                });
            } catch (\Throwable $e) {
                $this->apps = ['routes' => [], 'prefixes' => []];
            }
        }

        return $this->apps;
    }

    protected function load()
    {
        $rows = DB::table('sys_apps as a')
            ->leftJoin('sys_areas as s', 's.id', '=', 'a.areaid')
            ->whereNotNull('a.route')
            ->where('a.route', '<>', '')
            ->orderBy('a.id')
            ->get(['a.id', 'a.nombre', 'a.route', 's.nombre as area']);

        $routes = [];
        $prefixes = [];

        foreach ($rows as $row) {
            $app = ['app_id' => (int)$row->id, 'module' => $row->nombre, 'area' => $row->area];
            $pos = strrpos($row->route, '.');
            $prefix = $pos === false ? $row->route : substr($row->route, 0, $pos);

            if (!isset($routes[$row->route])) {
                $routes[$row->route] = $app;
            }

            if (!isset($prefixes[$prefix])) {
                $prefixes[$prefix] = $app;
            }
        }

        return ['routes' => $routes, 'prefixes' => $prefixes];
    }
}
