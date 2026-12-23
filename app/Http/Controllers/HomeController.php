<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\User;
use App\Models\exception_logs;
use App\Services\Audit\AuditLogger;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->mustChangePassword()) {
            app(AuditLogger::class)->log('auth.password.change_required', [
                'description' => 'Se solicita cambio de clave obligatorio',
                'metadata'    => ['vence' => $user->password_expire],
            ]);

            return view('auth.password_update');
        }else{
            return view('home');
        }
    }

    public function password_update(Request $request)
    {
        try {
            
            $user = Auth::user();
            $password = Hash::check($request->password, $user->password);
            $date = Carbon::now()->format('Y-m-d');
            $dateExpired =Carbon::parse($date)->addDays(120)->format('Y-m-d');

            if ($password == true && $request->passwordNew == $request->passwordNewAgain){
                $passwordNew =    Hash::make($request->passwordNew);
                $pass = User::find($user->id);
                $pass->password =$passwordNew;
                $pass->password_date =$date;
                $pass->password_expire =$dateExpired;
                $pass->save();
                $exito =true;

                $this->auditPasswordChange(true, null, ['vence' => $dateExpired]);

                return view('home', compact('exito'));
            }else{

                if($request->passwordNew != $request->passwordNewAgain){
                    $this->auditPasswordChange(false, 'confirmation_mismatch');

                    $pass=true;
                    return view('auth.password_update', compact('pass'));
                }else{
                    $this->auditPasswordChange(false, 'wrong_old_password');

                    $errors= 'password';
                    return view('auth.password_update', compact('errors'));
                }

            }

        } catch (\Exception $e) {
            $this->auditPasswordChange(false, 'error', ['error' => $e->getMessage()]);

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre . ' ' . $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
        }


    }

    protected function auditPasswordChange($success, $reason = null, array $metadata = [])
    {
        $user = Auth::user();

        app(AuditLogger::class)->log($success ? 'auth.password.changed' : 'auth.password.change_failed', [
            'outcome'     => $success ? AuditLogger::OUTCOME_SUCCESS : AuditLogger::OUTCOME_FAILURE,
            'description' => $success ? 'Cambio de clave' : 'Cambio de clave rechazado',
            'entity_type' => 'users',
            'entity_id'   => $user ? $user->id : null,
            'metadata'    => ['via' => 'password_update', 'reason' => $reason] + $metadata,
        ]);
    }
}
