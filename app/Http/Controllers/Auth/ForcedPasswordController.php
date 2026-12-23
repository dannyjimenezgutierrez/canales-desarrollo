<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\exception_logs;
use App\Services\Audit\AuditLogger;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForcedPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isLocked()) {
            return $this->lockedResponse($request);
        }

        if ($user->hasConfirmedMfa() || !$user->mustChangePassword()) {
            return redirect()->route('mfa.challenge');
        }

        app(AuditLogger::class)->log('auth.password.change_required', [
            'user' => $user,
            'description' => 'Se solicita cambio de clave obligatorio',
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => ['vence' => $user->password_expire],
        ]);

        return view('auth.password_update', [
            'action' => route('password.forced.update'),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        $user = $this->userFromSession($request);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isLocked()) {
            return $this->lockedResponse($request);
        }

        if ($user->hasConfirmedMfa() || !$user->mustChangePassword()) {
            return redirect()->route('mfa.challenge');
        }

        try {
            $matches = Hash::check($request->password, $user->password);
            $date = Carbon::now()->format('Y-m-d');
            $dateExpired = Carbon::parse($date)->addDays(120)->format('Y-m-d');

            if ($matches == true && $request->passwordNew == $request->passwordNewAgain) {
                $user->password = Hash::make($request->passwordNew);
                $user->password_date = $date;
                $user->password_expire = $dateExpired;
                $user->save();

                $this->auditPasswordChange($user, true, null, ['vence' => $dateExpired]);

                app(AuditLogger::class)->log('auth.mfa.required', [
                    'user' => $user,
                    'description' => 'Clave actualizada, se solicita el segundo factor',
                    'module' => 'Autenticación',
                    'entity_type' => 'users',
                    'entity_id' => $user->id,
                    'metadata' => ['enrolled' => false],
                ]);

                return redirect()->route('mfa.challenge');
            }

            if ($request->passwordNew != $request->passwordNewAgain) {
                $this->auditPasswordChange($user, false, 'confirmation_mismatch');

                return view('auth.password_update', [
                    'pass' => true,
                    'action' => route('password.forced.update'),
                ]);
            }

            $this->auditPasswordChange($user, false, 'wrong_old_password');

            return view('auth.password_update', [
                'errors' => 'password',
                'action' => route('password.forced.update'),
            ]);
        } catch (\Exception $e) {
            $this->auditPasswordChange($user, false, 'error', ['error' => $e->getMessage()]);

            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return view('auth.password_update', [
                'action' => route('password.forced.update'),
            ]);
        }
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
            $request->session()->forget('mfa.user_id');

            return null;
        }

        return $user;
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function lockedResponse(Request $request)
    {
        $request->session()->forget([
            'mfa.user_id',
            'mfa.remember',
        ]);

        return redirect()->route('login')->withErrors([
            'email' => trans('auth.locked'),
        ]);
    }

    /**
     * @param \App\User $user
     * @param bool $success
     * @param string|null $reason
     * @param array $metadata
     * @return void
     */
    protected function auditPasswordChange(User $user, $success, $reason = null, array $metadata = [])
    {
        app(AuditLogger::class)->log($success ? 'auth.password.changed' : 'auth.password.change_failed', [
            'user' => $user,
            'outcome' => $success ? AuditLogger::OUTCOME_SUCCESS : AuditLogger::OUTCOME_FAILURE,
            'description' => $success ? 'Cambio de clave' : 'Cambio de clave rechazado',
            'module' => 'Autenticación',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => ['via' => 'password_forced', 'reason' => $reason] + $metadata,
        ]);
    }
}
