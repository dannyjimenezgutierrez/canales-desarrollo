<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Support\Facades\Log;

class AssignRequestId
{
    protected $audit;

    public function __construct(AuditLogger $audit)
    {
        $this->audit = $audit;
    }

    public function handle($request, Closure $next)
    {
        $requestId = $this->audit->requestId();

        try {
            Log::getLogger()->pushProcessor(function ($record) use ($requestId) {
                $record['extra']['request_id'] = $requestId;
                return $record;
            });
        } catch (\Throwable $e) {
        }

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
