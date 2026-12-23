<?php

namespace App\Http\Controllers;

use App\Services\Audit\AuditLogger;
use App\Services\Auth\MfaService;
use App\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;

class UserMfaRecoveryController extends Controller
{
    const MAX_ATTEMPTS = 3;

    const DECAY_SECONDS = 900;

    /**
     * @param int|string $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $user = User::find($id);

        if (!$user) {
            abort(404);
        }

        return view('mods.User.mfa_recovery', [
            'item' => $user,
            'locked' => $user->hasConfirmedMfa() && $this->tooManyAttempts($user),
            'route' => route('User.mfa.recover', ['id' => $user->id]),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param int|string $id
     * @param \App\Services\Auth\MfaService $mfa
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request, $id, MfaService $mfa)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }

        if (!$user->hasConfirmedMfa()) {
            return response()->json(['message' => 'Este usuario no tiene la verificación activa.'], 422);
        }

        if ($this->tooManyAttempts($user)) {
            $this->audit($user, 'auth.mfa.recovery.locked', AuditLogger::OUTCOME_DENIED, 'Recuperación bloqueada por exceso de intentos');

            return response()->json([
                'message' => 'Demasiados intentos. La recuperación de este usuario está bloqueada unos minutos.',
            ], 429);
        }

        $motivo = trim((string) $request->input('motivo'));
        $motivoLength = mb_strlen($motivo);

        if ($motivoLength < 20 || $motivoLength > 500) {
            return response()->json([
                'message' => 'El motivo es obligatorio, entre 20 y 500 caracteres.',
            ], 422);
        }

        $frases = trim((string) $request->input('frases'));

        if (mb_strlen($frases) > 200) {
            return response()->json(['message' => 'Escriba solo las seis palabras, en orden.'], 422);
        }

        if ($mfa->recoveryMatches($user, $frases)) {
            $mfa->clearConfirmedMfa($user);
            $this->clearAttempts($user);
            $this->audit($user, 'auth.mfa.recovery', AuditLogger::OUTCOME_SUCCESS, 'Verificación reiniciada con las frases del cliente', [
                'motivo' => $motivo,
            ]);

            return response()->json([
                'message' => 'Se reinició la verificación. El cliente debe entrar con su clave y activarla de nuevo.',
            ]);
        }

        $this->hit($user);
        $this->audit($user, 'auth.mfa.recovery.failed', AuditLogger::OUTCOME_FAILURE, 'Las frases de recuperación no coinciden');

        if ($this->tooManyAttempts($user)) {
            $this->audit($user, 'auth.mfa.recovery.locked', AuditLogger::OUTCOME_DENIED, 'Recuperación bloqueada por exceso de intentos');

            return response()->json([
                'message' => 'Demasiados intentos. La recuperación de este usuario está bloqueada unos minutos.',
            ], 429);
        }

        $left = $this->limiter()->retriesLeft($this->throttleKey($user), self::MAX_ATTEMPTS);

        return response()->json([
            'message' => 'Las frases no coinciden. Quedan ' . $left . ' intentos.',
        ], 422);
    }

    /**
     * @param \App\User $user
     * @param string $event
     * @param string $outcome
     * @param string $description
     * @param array $metadata
     * @return void
     */
    protected function audit(User $user, $event, $outcome, $description, array $metadata = [])
    {
        app(AuditLogger::class)->log($event, [
            'outcome' => $outcome,
            'description' => $description,
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => $metadata + ['target_user_id' => $user->id],
        ]);
    }

    /**
     * @param \App\User $user
     * @return string
     */
    protected function throttleKey(User $user)
    {
        return 'mfa-recovery|' . $user->id;
    }

    /**
     * @param \App\User $user
     * @return bool
     */
    protected function tooManyAttempts(User $user)
    {
        return $this->limiter()->tooManyAttempts($this->throttleKey($user), self::MAX_ATTEMPTS);
    }

    /**
     * @param \App\User $user
     * @return void
     */
    protected function hit(User $user)
    {
        $this->limiter()->hit($this->throttleKey($user), self::DECAY_SECONDS);
    }

    /**
     * @param \App\User $user
     * @return void
     */
    protected function clearAttempts(User $user)
    {
        $this->limiter()->clear($this->throttleKey($user));
    }

    /**
     * @return \Illuminate\Cache\RateLimiter
     */
    protected function limiter()
    {
        return app(RateLimiter::class);
    }
}
