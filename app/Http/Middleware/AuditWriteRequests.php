<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Audit\ModuleResolver;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Registra los POST/PUT/PATCH/DELETE de la web como action.request cuando
 * fallan, o cuando terminan bien sin haber escrito ningun otro evento de
 * auditoria (acciones que todavia no tienen un evento propio).
 *
 * En las rutas de config('audit.writes.always') (dinero y aprobaciones) se
 * registra siempre, con la primera entidad que modifico la peticion. Tambien
 * cuando la peticion escribio modelos masivos, con el total por tabla.
 */
class AuditWriteRequests
{
    protected $audit;

    protected $modules;

    public function __construct(AuditLogger $audit, ModuleResolver $modules)
    {
        $this->audit = $audit;
        $this->modules = $modules;
    }

    public function handle($request, Closure $next)
    {
        $candidate = false;

        try {
            $candidate = $this->isCandidate($request);
        } catch (\Throwable $e) {
        }

        if (!$candidate) {
            return $next($request);
        }

        $eventsBefore = $this->audit->eventCount();

        $response = $next($request);

        try {
            $this->record($request, $response, $this->audit->eventCount() > $eventsBefore);
        } catch (\Throwable $e) {
        }

        return $response;
    }

    protected function isCandidate($request)
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true) || !Auth::check()) {
            return false;
        }

        $route = $request->route();
        $name = $route ? $route->getName() : null;

        return $name === null
            || in_array($name, config('audit.writes.include', []), true)
            || !Str::is(config('audit.writes.except', []), $name);
    }

    protected function record($request, $response, $hadEvents)
    {
        $status = $response->getStatusCode();
        $body = $response instanceof JsonResponse ? $response->getData(true) : null;
        $error = $this->errorMessage($status, $body);
        $route = $request->route();
        $name = $route ? $route->getName() : null;
        $always = $name !== null && Str::is(config('audit.writes.always', []), $name);
        $bulk = $this->audit->bulkCounts();
        $summary = $always || !empty($bulk);

        if ($status === 401 || $status === 403) {
            $outcome = AuditLogger::OUTCOME_DENIED;
        } elseif ($error !== null) {
            $outcome = AuditLogger::OUTCOME_FAILURE;
        } elseif ($hadEvents && !$summary) {
            return;
        } else {
            $outcome = AuditLogger::OUTCOME_SUCCESS;
        }

        $metadata = [
            'path'   => '/' . ltrim($request->path(), '/'),
            'fields' => array_keys($request->except(['_token', '_method'])),
        ];

        if ($route && $route->originalParameters()) {
            $metadata['params'] = $route->originalParameters();
        }

        if ($summary) {
            $input = $this->inputs($request);

            if (!empty($input)) {
                $metadata['input'] = $input;
            }

            $result = $this->outputs($body);

            if (!empty($result)) {
                $metadata['result'] = $result;
            }
        }

        if (!empty($bulk)) {
            $metadata['registros'] = $bulk;
        }

        if ($error !== null && $error !== '') {
            $metadata['error'] = Str::limit($error, 500);
        }

        if (is_array($body) && isset($body['validationErrors']) && is_array($body['validationErrors'])) {
            $metadata['validation'] = array_keys($body['validationErrors']);
        }

        $labels = config('audit.writes.labels', []);

        $this->audit->log('action.request', ($always ? $this->audit->entityContext() : []) + [
            'outcome'     => $outcome,
            'description' => isset($labels[$name]) ? $labels[$name] : $this->modules->label($name, $request->path()),
            'http_status' => $status,
            'duration_ms' => defined('LARAVEL_START') ? (int)round((microtime(true) - LARAVEL_START) * 1000) : null,
            'metadata'    => $metadata,
        ]);
    }

    /**
     * Valores de config('audit.writes.inputs') que vinieron en el formulario;
     * los de config('audit.api.mask') y audit.writes.input_mask van enmascarados.
     *
     * @return array
     */
    protected function inputs($request)
    {
        $route = $request->route();
        $name = $route ? $route->getName() : null;
        $routeMasks = config('audit.writes.input_mask', []);
        $mask = array_merge(config('audit.api.mask', []), $name !== null && isset($routeMasks[$name]) ? $routeMasks[$name] : []);
        $values = [];

        foreach (config('audit.writes.inputs', []) as $key) {
            $value = $request->input($key);

            if ($value === null || $value === '' || !is_scalar($value)) {
                continue;
            }

            $values[$key] = in_array($key, $mask, true) ? AuditLogger::maskTail($value) : Str::limit((string)$value, 300);
        }

        return $values;
    }

    /**
     * Valores simples de config('audit.writes.outputs') que vinieron en la respuesta JSON.
     *
     * @param mixed $body
     * @return array
     */
    protected function outputs($body)
    {
        if (!is_array($body)) {
            return [];
        }

        $values = [];

        foreach (config('audit.writes.outputs', []) as $key) {
            if (isset($body[$key]) && is_scalar($body[$key])) {
                $values[$key] = $body[$key];
            }
        }

        return $values;
    }

    /**
     * Mensaje de error de la respuesta, '' si fallo sin mensaje, o null si no fallo.
     * Muchos controladores responden 200 con {"ok": false}, {"result": false}, {"error": true}
     * o solo el texto del error ("Error en el servidor").
     *
     * @param int $status
     * @param mixed $body
     * @return string|null
     */
    protected function errorMessage($status, $body)
    {
        $failed = $status >= 400
            || is_string($body)
            || (is_array($body) && ((isset($body['ok']) && $body['ok'] === false)
                || (isset($body['result']) && $body['result'] === false)
                || (isset($body['error']) && $body['error'] === true)));

        if (!$failed) {
            return null;
        }

        if (is_string($body)) {
            return $body;
        }

        if (is_array($body)) {
            foreach (['message', 'msg', 'error', 0] as $key) {
                if (isset($body[$key]) && is_scalar($body[$key])) {
                    return (string)$body[$key];
                }
            }
        }

        return '';
    }
}
