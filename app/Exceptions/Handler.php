<?php

namespace App\Exceptions;

use App\Services\Audit\AuditLogger;
use Exception;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Str;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
        'otp',
        'otp_next',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Exception  $exception
     * @return void
     */
    public function report(Exception $exception)
    {
        try {
            if ($this->shouldReport($exception)) {
                app(AuditLogger::class)->log('system.exception', [
                    'outcome'     => AuditLogger::OUTCOME_FAILURE,
                    'description' => Str::limit(class_basename($exception) . ': ' . $exception->getMessage(), 250),
                    'metadata'    => [
                        'class'   => get_class($exception),
                        'message' => Str::limit($exception->getMessage(), 1000),
                        'file'    => str_replace(base_path() . DIRECTORY_SEPARATOR, '', $exception->getFile()),
                        'line'    => $exception->getLine(),
                        'code'    => $exception->getCode(),
                    ],
                ]);
            }
        } catch (\Throwable $e) {
        }

        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Exception  $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, Exception $exception)
    {
        return parent::render($request, $exception);
    }
}
