<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Registra cada llamada a routes/api.php (integraciones con el core y otros sistemas).
 */
class AuditApiRequests
{
    protected $audit;

    public function __construct(AuditLogger $audit)
    {
        $this->audit = $audit;
    }

    public function handle($request, Closure $next)
    {
        $response = $next($request);

        try {
            $this->record($request, $response);
        } catch (\Throwable $e) {
        }

        return $response;
    }

    protected function record($request, $response)
    {
        $status = $response->getStatusCode();
        $body = $response instanceof JsonResponse ? $response->getData(true) : null;
        $ok = is_array($body) && array_key_exists('ok', $body) ? (bool)$body['ok'] : null;
        $input = $this->input($request);

        $metadata = [
            'path'             => '/' . ltrim($request->path(), '/'),
            'auth_header_sent' => $request->headers->has('x-api-key') || $request->headers->has('Authorization'),
            'input'            => $input,
        ];

        if ($ok !== null) {
            $metadata['ok'] = $ok;
        }

        if (is_array($body) && isset($body['error']) && is_string($body['error'])) {
            $metadata['error'] = Str::limit($body['error'], 500);
        }

        $this->audit->log('api.request', [
            'user'        => null,
            'actor_type'  => 'api',
            'module'      => 'API',
            'outcome'     => $status >= 400 || $ok === false ? AuditLogger::OUTCOME_FAILURE : AuditLogger::OUTCOME_SUCCESS,
            'description' => 'API / ' . $request->path(),
            'cuenta'      => isset($input['cuenta']) ? $input['cuenta'] : (isset($input['origen']) ? $input['origen'] : null),
            'amount'      => is_numeric($request->input('monto')) ? $request->input('monto') : null,
            'http_status' => $status,
            'duration_ms' => defined('LARAVEL_START') ? (int)round((microtime(true) - LARAVEL_START) * 1000) : null,
            'metadata'    => $metadata,
        ]);
    }

    protected function input($request)
    {
        $input = $request->all();
        $mask = config('audit.api.mask', []);

        foreach ($input as $key => $value) {
            if (in_array($key, $mask, true) && is_scalar($value)) {
                $input[$key] = AuditLogger::maskTail($value);
            }
        }

        return $input;
    }
}
