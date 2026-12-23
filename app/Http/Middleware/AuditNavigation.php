<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Audit\ModuleResolver;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditNavigation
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
        $pending = false;

        try {
            $pending = $this->isCandidate($request);
        } catch (\Throwable $e) {
        }

        if ($pending) {
            // Varios controladores terminan con die() o exit; en ese caso la respuesta
            // nunca vuelve a este middleware y la vista se registra al cerrar.
            $self = $this;
            register_shutdown_function(function () use ($self, $request, &$pending) {
                if ($pending) {
                    $self->record($request, null);
                }
            });
        }

        $response = $next($request);

        try {
            if ($pending && Auth::check()) {
                $this->record($request, $response);
            }
        } catch (\Throwable $e) {
        }

        $pending = false;

        return $response;
    }

    protected function isCandidate($request)
    {
        if (!$request->isMethod('GET') || $request->wantsJson()) {
            return false;
        }

        if (!Auth::check()) {
            return false;
        }

        $route = $request->route();
        $name = $route ? $route->getName() : null;

        if ($name !== null && Str::is(config('audit.navigation.except', []), $name)) {
            return false;
        }

        return true;
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \Symfony\Component\HttpFoundation\Response|null $response null si la peticion termino con die() o un error fatal
     */
    public function record($request, $response)
    {
        $contentType = $this->contentType($response);

        if (stripos($contentType, 'json') !== false) {
            return;
        }

        $route = $request->route();
        $name = $route ? $route->getName() : null;
        $isDocument = $contentType !== '' && stripos($contentType, 'text/html') === false;
        $status = $response !== null ? $response->getStatusCode() : http_response_code();

        $metadata = ['path' => '/' . ltrim($request->path(), '/')];

        if ($route && $route->originalParameters()) {
            $metadata['params'] = $route->originalParameters();
        }

        if ($request->query()) {
            $metadata['query'] = $request->query();
        }

        if ($isDocument) {
            $metadata['content_type'] = $contentType;
        }

        if ($response === null) {
            $metadata['aborted'] = true;
        }

        if ($status === 401 || $status === 403) {
            $outcome = AuditLogger::OUTCOME_DENIED;
        } elseif ($status >= 400 || ($response === null && !$isDocument)) {
            $outcome = AuditLogger::OUTCOME_FAILURE;
        } else {
            $outcome = AuditLogger::OUTCOME_SUCCESS;
        }

        $this->audit->log($isDocument ? 'document.download' : 'nav.view', [
            'outcome'     => $outcome,
            'description' => $this->modules->label($name, $request->path()),
            'http_status' => $status ?: null,
            'duration_ms' => defined('LARAVEL_START') ? (int)round((microtime(true) - LARAVEL_START) * 1000) : null,
            'metadata'    => $metadata,
        ]);
    }

    /**
     * Algunos controladores (FPDF, exportaciones) envian el archivo con header()
     * y echo; ese Content-Type es el que recibe el navegador, no el de la
     * respuesta de Laravel (que queda en text/html por defecto).
     */
    protected function contentType($response)
    {
        $type = '';

        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Type:') === 0) {
                $type = trim(substr($header, 13));
            }
        }

        if ($type === '' && $response !== null) {
            $type = (string)$response->headers->get('Content-Type');
        }

        return $type;
    }
}
