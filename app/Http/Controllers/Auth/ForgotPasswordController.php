<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function sendResetLinkResponse(Request $request, $response)
    {
        $this->auditResetRequest($request, true, $response);

        return back()->with('status', trans($response));
    }

    protected function sendResetLinkFailedResponse(Request $request, $response)
    {
        $this->auditResetRequest($request, false, $response);

        return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => trans($response)]);
    }

    protected function auditResetRequest(Request $request, $sent, $response)
    {
        app(AuditLogger::class)->log('auth.password.reset_requested', [
            'user'        => null,
            'outcome'     => $sent ? AuditLogger::OUTCOME_SUCCESS : AuditLogger::OUTCOME_FAILURE,
            'description' => $sent ? 'Solicitud de enlace para restablecer clave' : 'Solicitud de enlace rechazada',
            'metadata'    => [
                'login'  => $request->input('email'),
                'result' => $response,
            ],
        ]);
    }
}
