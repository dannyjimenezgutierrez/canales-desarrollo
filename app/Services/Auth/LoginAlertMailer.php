<?php

namespace App\Services\Auth;

use App\Mail\AlertaInicioSesion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class LoginAlertMailer
{
    /**
     * Avisa por correo cuando el usuario tiene marcada la alerta.
     * Un fallo de correo no impide el ingreso.
     *
     * @param \Illuminate\Http\Request $request
     * @param mixed $user
     * @return void
     */
    public function send(Request $request, $user)
    {
        if (!$user->alerta_login) {
            return;
        }

        try {
            $mailer = Mail::getFacadeRoot();
            if (is_object($mailer) && method_exists($mailer, 'getSwiftMailer')) {
                $transport = $mailer->getSwiftMailer()->getTransport();
                if (is_object($transport) && method_exists($transport, 'setTimeout')) {
                    $transport->setTimeout(5);
                }
            }

            $this->deliver(new AlertaInicioSesion(
                $user,
                $request->ip(),
                Carbon::now()->format('d/m/Y H:i:s'),
                substr((string) $request->userAgent(), 0, 500)
            ));
        } catch (\Throwable $e) {
            Log::error('No se pudo enviar la alerta de inicio de sesión.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * egulias/email-validator 2.1.7 emite un notice en PHP 7.4 al revisar el
     * Message-ID y Laravel lo convierte en excepción. Se ignora solo ese caso.
     *
     * @param \App\Mail\AlertaInicioSesion $mail
     * @return void
     */
    private function deliver(AlertaInicioSesion $mail)
    {
        $previous = set_error_handler(function ($severity, $message, $file, $line) use (&$previous) {
            if (strpos((string) $file, 'egulias/email-validator') !== false
                && strpos((string) $message, 'array offset') !== false
            ) {
                return true;
            }

            if (is_callable($previous)) {
                return $previous($severity, $message, $file, $line);
            }

            return false;
        });

        try {
            Mail::to(config('mail.alerta_login_to'))->send($mail);
        } finally {
            restore_error_handler();
        }
    }
}
