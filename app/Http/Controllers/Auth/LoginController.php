<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * @var int
     */
    protected $maxAttempts = 3;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        $user = $this->userByEmail($request);

        if ($user && $user->isLocked()) {
            $this->auditLocked($user, false);

            throw ValidationException::withMessages([
                $this->username() => [trans('auth.locked')],
            ])->status(423);
        }

        if (!$user && $this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        if ($this->attemptLogin($request)) {
            return $this->sendLoginResponse($request);
        }

        if (!$user) {
            $this->incrementLoginAttempts($request);
        }

        return $this->sendFailedLoginResponse($request);
    }

    /**
     * La clave se valida sin abrir sesión. El ingreso queda pendiente
     * hasta que el segundo factor sea aceptado.
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    protected function attemptLogin(Request $request)
    {
        $credentials = $this->credentials($request);

        if ($this->guard()->validate($credentials)) {
            return true;
        }

        event(new Failed(
            $this->guard()->getName(),
            $this->guard()->getLastAttempted(),
            $credentials
        ));

        return false;
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();
        $this->clearLoginAttempts($request);

        $user = $this->guard()->getLastAttempted();
        $user->resetAttemptCounter('intentos_acceso');
        $request->session()->put('mfa.user_id', $user->getAuthIdentifier());
        $request->session()->put('mfa.remember', $request->filled('remember'));

        if ($user->mustChangePassword() && !$user->hasConfirmedMfa()) {
            return redirect()->route('password.forced');
        }

        app(AuditLogger::class)->log('auth.mfa.required', [
            'user' => $user,
            'description' => 'Clave válida, se solicita el segundo factor',
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->getAuthIdentifier(),
            'metadata' => ['enrolled' => $user->hasConfirmedMfa()],
        ]);

        return redirect()->route('mfa.challenge');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        $user = $this->guard()->getLastAttempted();

        if ($user instanceof User && $user->exists) {
            $locked = $user->registerFailedAttempt('intentos_acceso', User::LOCK_PASSWORD);

            if ($locked) {
                $this->clearLoginAttempts($request);
                $this->auditLocked($user, true);

                throw ValidationException::withMessages([
                    $this->username() => [trans('auth.locked')],
                ])->status(423);
            }
        }

        throw ValidationException::withMessages([
            $this->username() => [trans('auth.failed')],
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \App\User|null
     */
    protected function userByEmail(Request $request)
    {
        $user = $this->guard()->getProvider()->retrieveByCredentials([
            $this->username() => $request->input($this->username()),
        ]);

        return $user instanceof User ? $user : null;
    }

    /**
     * @param \App\User $user
     * @param bool $applied
     * @return void
     */
    protected function auditLocked(User $user, $applied)
    {
        app(AuditLogger::class)->log('auth.user.locked', [
            'user' => $user,
            'outcome' => AuditLogger::OUTCOME_DENIED,
            'description' => $applied
                ? 'Usuario bloqueado por tres claves fallidas'
                : 'Ingreso rechazado porque el usuario está bloqueado',
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => [
                'origen' => $user->bloqueo_origen,
                'momento' => $applied ? 'applied' : 'rejected',
            ],
        ]);
    }
}
