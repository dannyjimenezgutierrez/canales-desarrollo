<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Services\Audit\AuditLogger;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class UserLockoutTest extends TestCase
{
    use DatabaseTransactions;

    /** @var \Tests\Feature\LockoutAudit */
    protected $audit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->audit = new LockoutAudit();
        $this->app->instance(AuditLogger::class, $this->audit);
    }

    public function test_three_wrong_passwords_lock_the_user()
    {
        $user = $this->makeUser(true);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrecta']);
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrecta']);

        $this->assertFalse($user->fresh()->isLocked());
        $this->assertSame(2, (int) $user->fresh()->intentos_acceso);

        $third = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'incorrecta',
        ]);

        $third->assertRedirect('/login');
        $this->assertSame(trans('auth.locked'), session('errors')->first('email'));

        $locked = $user->fresh();
        $this->assertTrue($locked->isLocked());
        $this->assertSame(User::LOCK_PASSWORD, $locked->bloqueo_origen);
        $this->assertSame(3, (int) $locked->intentos_acceso);
        $this->assertContains('auth.user.locked', $this->audit->types());

        $again = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'ClaveActual1',
        ]);

        $again->assertRedirect('/login');
        $this->assertSame(trans('auth.locked'), session('errors')->first('email'));
        $this->assertGuest();
        $this->assertNull(session('mfa.user_id'));
        $this->assertSame(3, (int) $user->fresh()->intentos_acceso);
    }

    public function test_a_valid_password_clears_only_the_password_counter()
    {
        $user = $this->makeUser(true);
        $user->intentos_acceso = 2;
        $user->intentos_verificacion = 2;
        $user->save();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'ClaveActual1',
        ]);

        $response->assertRedirect(route('mfa.challenge'));
        $fresh = $user->fresh();
        $this->assertFalse($fresh->isLocked());
        $this->assertSame(0, (int) $fresh->intentos_acceso);
        $this->assertSame(2, (int) $fresh->intentos_verificacion);
        $this->assertGuest();
    }

    public function test_three_wrong_verification_codes_lock_the_user()
    {
        $user = $this->makeUser(true);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'ClaveActual1',
        ])->assertRedirect(route('mfa.challenge'));

        $first = $this->post('/mfa', ['otp' => '000000']);
        $second = $this->post('/mfa', ['otp' => '000000']);

        $first->assertRedirect(route('mfa.challenge'));
        $second->assertRedirect(route('mfa.challenge'));
        $this->assertSame('El código no es válido.', session('errors')->first('otp'));
        $this->assertFalse($user->fresh()->isLocked());
        $this->assertSame(2, (int) $user->fresh()->intentos_verificacion);

        $third = $this->post('/mfa', ['otp' => '000000']);

        $third->assertRedirect(route('login'));
        $this->assertSame(trans('auth.locked'), session('errors')->first('email'));

        $locked = $user->fresh();
        $this->assertTrue($locked->isLocked());
        $this->assertSame(User::LOCK_MFA, $locked->bloqueo_origen);
        $this->assertNull(session('mfa.user_id'));
        $this->assertGuest();
    }

    public function test_a_valid_code_after_two_failures_clears_both_counters()
    {
        $user = $this->makeUser(true);
        $user->intentos_acceso = 2;
        $user->intentos_verificacion = 2;
        $user->save();

        $this->withSession(['mfa.user_id' => $user->id])->post('/mfa', [
            'otp' => (new Google2FA())->getCurrentOtp('JBSWY3DPEHPK3PXP'),
        ]);

        $fresh = $user->fresh();
        $this->assertFalse($fresh->isLocked());
        $this->assertSame(0, (int) $fresh->intentos_acceso);
        $this->assertSame(0, (int) $fresh->intentos_verificacion);
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_three_wrong_enrollment_codes_lock_the_user()
    {
        $user = $this->makeUser(false);

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $this->withSession([
                'mfa.user_id' => $user->id,
                'mfa.pending_secret' => 'JBSWY3DPEHPK3PXP',
            ])->post('/mfa/enroll', [
                'otp' => '000000',
                'otp_next' => '000000',
            ])->assertRedirect(route('mfa.challenge'));
        }

        $this->assertFalse($user->fresh()->isLocked());

        $this->withSession([
            'mfa.user_id' => $user->id,
            'mfa.pending_secret' => 'JBSWY3DPEHPK3PXP',
        ])->post('/mfa/enroll', [
            'otp' => '000000',
            'otp_next' => '000000',
        ])->assertRedirect(route('login'));

        $locked = $user->fresh();
        $this->assertTrue($locked->isLocked());
        $this->assertSame(User::LOCK_MFA, $locked->bloqueo_origen);
    }

    public function test_an_admin_can_unlock_the_user_with_a_reason()
    {
        $user = $this->makeUser(true);
        $user->registerFailedAttempt('intentos_acceso', User::LOCK_PASSWORD);
        $user->registerFailedAttempt('intentos_acceso', User::LOCK_PASSWORD);
        $user->registerFailedAttempt('intentos_acceso', User::LOCK_PASSWORD);
        $this->assertTrue($user->fresh()->isLocked());

        $short = $this->updateUser($user, [
            'desbloquear' => '1',
            'motivo_desbloqueo' => 'corto',
        ]);
        $this->assertSame(422, $short->getStatusCode());
        $this->assertTrue($user->fresh()->isLocked());

        $kept = $this->updateUser($user, []);
        $this->assertSame(200, $kept->getStatusCode());
        $this->assertTrue($user->fresh()->isLocked());

        $response = $this->updateUser($user, [
            'desbloquear' => '1',
            'motivo_desbloqueo' => str_repeat('a', 20),
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $fresh = $user->fresh();
        $this->assertFalse($fresh->isLocked());
        $this->assertNull($fresh->bloqueo_origen);
        $this->assertSame(0, (int) $fresh->intentos_acceso);
        $this->assertSame(0, (int) $fresh->intentos_verificacion);
        $this->assertContains('admin.user.unlocked', $this->audit->types());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'ClaveActual1',
        ])->assertRedirect(route('mfa.challenge'));
    }

    public function test_the_edit_form_asks_for_a_reason_only_when_the_user_is_locked()
    {
        $open = new User();
        $open->mfa_secret = 'secret';
        $open->mfa_confirmed_at = Carbon::now();

        $plain = view('mods.User.form', [
            'oper' => 'edit',
            'item' => $open,
            'title' => 'Modificacion de registro',
            'route' => '/User/1',
        ])->render();

        $this->assertNotContains('name="desbloquear"', $plain);

        $locked = new User();
        $locked->bloqueado_at = Carbon::now();
        $locked->bloqueo_origen = User::LOCK_MFA;

        $form = view('mods.User.form', [
            'oper' => 'edit',
            'item' => $locked,
            'title' => 'Modificacion de registro',
            'route' => '/User/1',
        ])->render();

        $this->assertContains('name="desbloquear"', $form);
        $this->assertContains('id="motivo-desbloqueo" style="display:none;"', $form);
        $this->assertContains('por intentos fallidos de verificación', $form);
        $this->assertContains('syncMotivoDesbloqueo', $form);
    }

    /**
     * @param bool $withMfa
     * @return \App\User
     */
    protected function makeUser($withMfa)
    {
        $user = new User();
        $user->tipo_usuario_id = 1;
        $user->nombre = 'ANA';
        $user->apellido = 'PEREZ';
        $user->email = 'lock-' . uniqid('', true) . '@example.test';
        $user->password = Hash::make('ClaveActual1');
        $user->password_expire = Carbon::now()->addDays(120)->format('Y-m-d');
        $user->alerta_login = false;

        if ($withMfa) {
            $user->mfa_secret = encrypt('JBSWY3DPEHPK3PXP');
            $user->mfa_recovery_codes = encrypt(json_encode([
                'v' => 2,
                'hash' => Hash::make('rio mesa norte casa loma puente'),
            ]));
            $user->mfa_last_ts = 1;
            $user->mfa_confirmed_at = Carbon::now();
        }

        $user->save();

        return $user->fresh();
    }

    /**
     * @param \App\User $user
     * @param array $extra
     * @return \Illuminate\Http\JsonResponse
     */
    protected function updateUser(User $user, array $extra = [])
    {
        $payload = array_merge([
            'nombre' => 'Ana',
            'apellido' => 'Perez',
            'email' => $user->email,
            'password' => '',
            'usuario_core' => '',
        ], $extra);

        return app(UserController::class)->update(
            Request::create('/User/' . $user->id, 'PUT', $payload),
            $user->id
        );
    }
}

class LockoutAudit extends AuditLogger
{
    public $events = [];

    public function log($eventType, array $data = [])
    {
        $this->events[] = $eventType;
    }

    /**
     * @return array
     */
    public function types()
    {
        return $this->events;
    }
}
