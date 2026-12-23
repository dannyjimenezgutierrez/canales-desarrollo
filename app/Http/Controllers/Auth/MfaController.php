<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\LoginAlertMailer;
use App\Services\Auth\MfaService;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MfaController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\Auth\MfaService $mfa
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, MfaService $mfa)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($response = $this->rejectIfLocked($request, $user)) {
            return $response;
        }

        if ($response = $this->rejectIfPasswordChangeRequired($user)) {
            return $response;
        }

        if ($user->hasConfirmedMfa()) {
            return view('auth.mfa', [
                'mode' => 'challenge',
                'email' => $user->email,
            ]);
        }

        if ($request->session()->has('mfa.recovery_plain')) {
            return view('auth.mfa', [
                'mode' => 'recovery',
                'email' => $user->email,
                'phrases' => $request->session()->get('mfa.recovery_plain'),
            ]);
        }

        $request->session()->forget('mfa.enroll_first_ts');

        $secret = $request->session()->get('mfa.pending_secret');

        if (!$secret) {
            $secret = $mfa->generateSecret();
            $request->session()->put('mfa.pending_secret', $secret);
        }

        return view('auth.mfa', [
            'mode' => 'enroll',
            'email' => $user->email,
            'secret' => $mfa->formatSecret($secret),
            'qr' => $mfa->qrSvg($user, $secret),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\Auth\MfaService $mfa
     * @return \Illuminate\Http\Response
     */
    public function enroll(Request $request, MfaService $mfa)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($response = $this->rejectIfLocked($request, $user)) {
            return $response;
        }

        if ($response = $this->rejectIfPasswordChangeRequired($user)) {
            return $response;
        }

        if ($user->hasConfirmedMfa()) {
            return redirect()->route('mfa.challenge');
        }

        $secret = $request->session()->get('mfa.pending_secret');

        if (!$secret) {
            return redirect()->route('mfa.challenge');
        }

        $request->validate([
            'otp' => 'required|string|max:32',
            'otp_next' => 'required|string|max:32',
        ]);

        $first = $mfa->verify($secret, $request->input('otp'), 0);

        if ($first === false) {
            return $this->failedMfa(
                $request,
                $user,
                'enroll',
                'otp',
                'El código actual no es válido.',
                'Código de activación inválido'
            );
        }

        $second = $mfa->verify($secret, $request->input('otp_next'), $first);

        if ($second === false || $second !== $first + 1) {
            return $this->failedMfa(
                $request,
                $user,
                'enroll',
                'otp_next',
                'El segundo código tiene que ser el que sigue, cuando cambie en la aplicación.',
                'Los códigos de activación no son consecutivos'
            );
        }

        $phrases = $mfa->generateRecoveryPhrases();
        $request->session()->put('mfa.pending_ts', $second);
        $request->session()->put('mfa.recovery_plain', $phrases['words']);
        $request->session()->put('mfa.recovery_hash', $phrases['hash']);
        $user->resetAttemptCounter('intentos_verificacion');

        return redirect()->route('mfa.challenge');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function finish(Request $request)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($response = $this->rejectIfLocked($request, $user)) {
            return $response;
        }

        if ($response = $this->rejectIfPasswordChangeRequired($user)) {
            return $response;
        }

        $secret = $request->session()->get('mfa.pending_secret');
        $hash = $request->session()->get('mfa.recovery_hash');
        $legacyHashes = $request->session()->get('mfa.recovery_hashes');

        if (!$secret || !$request->session()->has('mfa.recovery_plain')) {
            return redirect()->route('mfa.challenge');
        }

        if (is_string($hash) && $hash !== '') {
            $recovery = json_encode(['v' => 2, 'hash' => $hash]);
        } elseif (is_array($legacyHashes)) {
            $recovery = json_encode(array_values($legacyHashes));
        } else {
            return redirect()->route('mfa.challenge');
        }

        if (!$user->hasConfirmedMfa()) {
            $user->mfa_secret = encrypt($secret);
            $user->mfa_recovery_codes = encrypt($recovery);
            $user->mfa_last_ts = $request->session()->get('mfa.pending_ts');
            $user->mfa_confirmed_at = Carbon::now();
            $user->save();

            $this->audit($user, 'auth.mfa.enrolled', AuditLogger::OUTCOME_SUCCESS, 'Verificación en dos pasos activada', [
                'method' => 'totp',
            ]);
        }

        return $this->completeLogin($request, $user);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\Auth\MfaService $mfa
     * @return \Illuminate\Http\Response
     */
    public function verify(Request $request, MfaService $mfa)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($response = $this->rejectIfLocked($request, $user)) {
            return $response;
        }

        if (!$user->hasConfirmedMfa()) {
            return redirect()->route('mfa.challenge');
        }

        $request->validate(['otp' => 'required|string|max:6']);

        $digits = preg_replace('/\s+/', '', (string) $request->input('otp'));
        $timestamp = $mfa->verifyUser($user, $digits);

        if ($timestamp === false) {
            return $this->failedMfa(
                $request,
                $user,
                'verify',
                'otp',
                'El código no es válido.',
                'Código de verificación inválido'
            );
        }

        $user->mfa_last_ts = $timestamp;
        $user->intentos_verificacion = 0;
        $user->save();
        $this->audit($user, 'auth.mfa.verified', AuditLogger::OUTCOME_SUCCESS, 'Segundo factor aceptado', [
            'method' => 'totp',
        ]);

        return $this->completeLogin($request, $user);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function cancel(Request $request)
    {
        $this->clearMfaSession($request);

        return redirect()->route('login');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\User $user
     * @return \Illuminate\Http\Response
     */
    protected function completeLogin(Request $request, User $user)
    {
        if ($response = $this->rejectIfLocked($request, $user)) {
            return $response;
        }

        $user->resetAttemptCounter('intentos_acceso');
        $user->resetAttemptCounter('intentos_verificacion');

        $remember = (bool) $request->session()->pull('mfa.remember');
        $this->clearMfaSession($request);

        Auth::login($user, $remember);
        app(LoginAlertMailer::class)->send($request, $user);

        return redirect()->intended('/home');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \App\User|null
     */
    protected function userFromSession(Request $request)
    {
        $id = $request->session()->get('mfa.user_id');
        $user = $id ? User::find($id) : null;

        if (!$user) {
            $this->clearMfaSession($request);

            return null;
        }

        return $user;
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    protected function clearMfaSession(Request $request)
    {
        $request->session()->forget([
            'mfa.user_id',
            'mfa.remember',
            'mfa.pending_secret',
            'mfa.pending_ts',
            'mfa.enroll_first_ts',
            'mfa.recovery_plain',
            'mfa.recovery_hash',
            'mfa.recovery_hashes',
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\User $user
     * @return \Illuminate\Http\Response|null
     */
    protected function rejectIfLocked(Request $request, User $user)
    {
        if (!$user->isLocked()) {
            return null;
        }

        return $this->blockedLoginRedirect($request, $user, false);
    }

    /**
     * Sin verificación activa, la clave vencida se cambia antes de activarla.
     *
     * @param \App\User $user
     * @return \Illuminate\Http\RedirectResponse|null
     */
    protected function rejectIfPasswordChangeRequired(User $user)
    {
        if ($user->hasConfirmedMfa() || !$user->mustChangePassword()) {
            return null;
        }

        return redirect()->route('password.forced');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\User $user
     * @param string $stage
     * @param string $field
     * @param string $message
     * @param string $description
     * @return \Illuminate\Http\Response
     */
    protected function failedMfa(Request $request, User $user, $stage, $field, $message, $description)
    {
        $locked = $user->registerFailedAttempt('intentos_verificacion', User::LOCK_MFA);

        $this->audit($user, 'auth.mfa.failed', AuditLogger::OUTCOME_FAILURE, $description, [
            'stage' => $stage,
        ]);

        if ($locked) {
            return $this->blockedLoginRedirect($request, $user, true);
        }

        return redirect()->route('mfa.challenge')->withErrors([$field => $message]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\User $user
     * @param bool $applied
     * @return \Illuminate\Http\Response
     */
    protected function blockedLoginRedirect(Request $request, User $user, $applied)
    {
        $this->audit($user, 'auth.user.locked', AuditLogger::OUTCOME_DENIED, $applied
            ? 'Usuario bloqueado por tres códigos de verificación fallidos'
            : 'Ingreso rechazado porque el usuario está bloqueado', [
            'origen' => $user->bloqueo_origen,
            'momento' => $applied ? 'applied' : 'rejected',
        ]);

        $this->clearMfaSession($request);

        return redirect()->route('login')->withErrors([
            'email' => trans('auth.locked'),
        ]);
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
            'user' => $user,
            'outcome' => $outcome,
            'description' => $description,
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => $metadata,
        ]);
    }
}
