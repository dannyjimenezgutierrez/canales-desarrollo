<?php

namespace App\Listeners;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Str;

class AuditEventSubscriber
{
    protected $audit;

    public function __construct(AuditLogger $audit)
    {
        $this->audit = $audit;
    }

    public function subscribe($events)
    {
        $events->listen(Login::class, self::class . '@onLogin');
        $events->listen(Failed::class, self::class . '@onFailed');
        $events->listen(Lockout::class, self::class . '@onLockout');
        $events->listen(Logout::class, self::class . '@onLogout');
        $events->listen(PasswordReset::class, self::class . '@onPasswordReset');
        $events->listen(MessageSent::class, self::class . '@onMessageSent');
        $events->listen(CommandFinished::class, self::class . '@onCommandFinished');
    }

    /**
     * Se registra al terminar la peticion porque el login regenera la sesion
     * despues de Auth::login, y session_hash debe ser el de la sesion nueva
     * para enlazar el login con la navegacion posterior.
     */
    public function onLogin(Login $event)
    {
        $user = $event->user;
        $remember = $event->remember;
        $audit = $this->audit;

        app()->terminating(function () use ($audit, $user, $remember) {
            $audit->log('auth.login.success', [
                'user'        => $user,
                'description' => 'Inicio de sesión',
                'metadata'    => ['remember' => (bool)$remember],
            ]);
        });
    }

    public function onFailed(Failed $event)
    {
        $login = isset($event->credentials['email']) ? $event->credentials['email'] : null;

        $this->audit->log('auth.login.failed', [
            'user'        => $event->user,
            'outcome'     => AuditLogger::OUTCOME_FAILURE,
            'description' => $event->user !== null ? 'Clave incorrecta' : 'Usuario inexistente',
            'metadata'    => [
                'login'  => $login,
                'reason' => $event->user !== null ? 'wrong_password' : 'unknown_user',
            ],
        ]);
    }

    public function onLockout(Lockout $event)
    {
        $this->audit->log('auth.login.locked', [
            'user'        => null,
            'outcome'     => AuditLogger::OUTCOME_DENIED,
            'description' => 'Login bloqueado por exceso de intentos',
            'metadata'    => ['login' => $event->request->input('email')],
        ]);
    }

    public function onLogout(Logout $event)
    {
        if ($event->user === null) {
            return;
        }

        $this->audit->log('auth.logout', [
            'user'        => $event->user,
            'description' => 'Cierre de sesión',
        ]);
    }

    public function onPasswordReset(PasswordReset $event)
    {
        $this->audit->log('auth.password.changed', [
            'user'        => $event->user,
            'description' => 'Clave restablecida con enlace de correo',
            'entity_type' => 'users',
            'entity_id'   => $event->user->id,
            'metadata'    => ['via' => 'reset_link'],
        ]);
    }

    public function onMessageSent(MessageSent $event)
    {
        try {
            $message = $event->message;
            $to = array_keys((array)$message->getTo());

            $this->audit->log('email.sent', [
                'description' => $message->getSubject(),
                'metadata'    => [
                    'to'        => array_map([AuditLogger::class, 'maskEmail'], $to),
                    'cc_count'  => count((array)$message->getCc()),
                    'bcc_count' => count((array)$message->getBcc()),
                ],
            ]);
        } catch (\Throwable $e) {
        }
    }

    public function onCommandFinished(CommandFinished $event)
    {
        try {
            $command = $event->command;

            if ($command === null || Str::is(config('audit.commands.except', []), $command)) {
                return;
            }

            $events = $this->audit->eventCount();
            $bulk = $this->audit->bulkCounts();

            if ($event->exitCode === 0 && $events === 0 && empty($bulk) && in_array($command, config('audit.commands.quiet', []), true)) {
                return;
            }

            $this->audit->log('job.command.finished', [
                'outcome'     => $event->exitCode === 0 ? AuditLogger::OUTCOME_SUCCESS : AuditLogger::OUTCOME_FAILURE,
                'description' => 'Comando ' . $command,
                'duration_ms' => defined('LARAVEL_START') ? (int)round((microtime(true) - LARAVEL_START) * 1000) : null,
                'metadata'    => array_filter([
                    'command'   => $command,
                    'exit_code' => $event->exitCode,
                    'events'    => $events,
                    'registros' => $bulk,
                ], function ($value) {
                    return $value !== [];
                }),
            ]);
        } catch (\Throwable $e) {
        }
    }
}
