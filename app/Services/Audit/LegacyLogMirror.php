<?php

namespace App\Services\Audit;

use App\Models\exception_logs;
use App\Models\UserLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Copia en audit_events cada fila nueva de users_logs (Utils::MakeLog) y de
 * exception_logs, con el request_id de la peticion. Las tablas viejas se
 * siguen escribiendo igual.
 */
class LegacyLogMirror
{
    public static function register()
    {
        if (!config('audit.mirror_legacy', true)) {
            return;
        }

        UserLog::created(function ($log) {
            self::userLog($log);
        });

        exception_logs::created(function ($log) {
            self::exceptionLog($log);
        });
    }

    public static function userLog($log)
    {
        try {
            $modulo = trim((string)$log->modulo);
            $accion = trim((string)$log->accion);
            $descripcion = (string)$log->descripcion;

            $data = [
                'outcome'     => self::isError($accion, $descripcion) ? AuditLogger::OUTCOME_FAILURE : AuditLogger::OUTCOME_SUCCESS,
                'description' => Str::limit(trim($modulo . ' / ' . $accion, ' /'), 250),
                'entity_type' => 'users_logs',
                'entity_id'   => $log->getKey(),
                'metadata'    => [
                    'modulo'           => $modulo,
                    'accion'           => $accion,
                    'descripcion'      => $descripcion,
                    'user_id'          => $log->user_id,
                    'usuario_afectado' => $log->usuario_afectado,
                ],
            ];

            if ($modulo !== '' && !self::routeHasApp()) {
                $data['module'] = $modulo;
            }

            if (!Auth::check() && is_numeric($log->user_id)) {
                $data['user_id'] = (int)$log->user_id;
            }

            app(AuditLogger::class)->log('legacy.user_log', $data);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Excepciones capturadas por los controladores (las no capturadas ya
     * llegan como system.exception desde Handler).
     */
    public static function exceptionLog($log)
    {
        try {
            $mensaje = (string)$log->mensaje;

            app(AuditLogger::class)->log('system.exception_logged', [
                'outcome'     => AuditLogger::OUTCOME_FAILURE,
                'description' => Str::limit($mensaje, 250),
                'entity_type' => 'exception_logs',
                'entity_id'   => $log->getKey(),
                'metadata'    => [
                    'message'   => Str::limit($mensaje, 1000),
                    'file'      => str_replace(base_path() . DIRECTORY_SEPARATOR, '', (string)$log->archivo),
                    'line'      => $log->linea,
                    'user_id'   => $log->user_id,
                    'user_name' => $log->user_name,
                ],
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Si la ruta actual pertenece a una aplicacion de sys_apps, AuditLogger ya
     * llena module con su nombre y el modulo de MakeLog queda solo en metadata.
     */
    protected static function routeHasApp()
    {
        if (app()->runningInConsole() || !app()->bound('request')) {
            return false;
        }

        $route = app('request')->route();

        return $route !== null && app(ModuleResolver::class)->resolve($route->getName()) !== null;
    }

    protected static function isError($accion, $descripcion)
    {
        return Str::startsWith(Str::lower($accion), 'error')
            || Str::startsWith(Str::lower(trim($descripcion)), 'error');
    }
}
