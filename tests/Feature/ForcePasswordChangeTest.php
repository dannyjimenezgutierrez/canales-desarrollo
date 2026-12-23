<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\ForcedPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserMfaRecoveryController;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\MfaService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use DatabaseTransactions;

    /** @var \Tests\Feature\RecordingAudit */
    protected $audit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->audit = new RecordingAudit();
        $this->app->instance(AuditLogger::class, $this->audit);
    }

    public function test_edit_form_shows_the_reason_only_after_the_checkbox()
    {
        $this->app['session']->start();

        $withMfa = new User();
        $withMfa->mfa_secret = 'secret';
        $withMfa->mfa_confirmed_at = Carbon::now();

        $edit = view('mods.User.form', [
            'oper' => 'edit',
            'item' => $withMfa,
            'title' => 'Modificacion de registro',
            'route' => '/User/1',
        ])->render();

        $this->assertContains('Reiniciar verificación sin frases', $edit);
        $this->assertContains('id="motivo-reinicio-mfa" style="display:none;"', $edit);
        $this->assertContains('name="motivo"', $edit);
        $this->assertContains('cambio de clave obligatorio', $edit);
        $this->assertContains('antes de activar la verificación', $edit);
        $this->assertContains('syncMotivoReinicio', $edit);
        $this->assertNotContains('name="reiniciar_mfa" id="reiniciar_mfa"' . "\n" . '               value="1" checked', $edit);
        $this->assertNotRegExp('/id="password"[^>]*required/', $edit);

        $withoutMfa = new User();
        $plain = view('mods.User.form', [
            'oper' => 'edit',
            'item' => $withoutMfa,
            'title' => 'Modificacion de registro',
            'route' => '/User/1',
        ])->render();

        $this->assertNotContains('name="reiniciar_mfa"', $plain);
        $this->assertNotContains('id="motivo-reinicio-mfa"', $plain);

        $create = view('mods.User.form', [
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo usuario',
            'route' => '/User',
        ])->render();

        $this->assertNotContains('name="reiniciar_mfa"', $create);
        $this->assertNotContains('id="motivo-reinicio-mfa"', $create);
        $this->assertRegExp('/id="password"[^>]*required/', $create);
    }

    public function test_saving_without_the_checkbox_keeps_mfa_and_the_password_date()
    {
        $user = $this->makeUser(true);
        $expire = $user->password_expire;

        $response = $this->updateUser($user, [
            'motivo' => $this->motivo(40),
            'reiniciar_mfa' => 'on',
        ]);

        $fresh = $user->fresh();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('LUIS', $fresh->nombre);
        $this->assertTrue($fresh->hasConfirmedMfa());
        $this->assertSame((string) $expire, (string) $fresh->password_expire);
        $this->assertSame([], $this->forcedEvents());
    }

    public function test_a_short_or_missing_reason_does_not_change_the_user()
    {
        $user = $this->makeUser(true);

        foreach (['', '   ', $this->motivo(19), $this->motivo(501), '     motivo corto     '] as $motivo) {
            $this->audit->events = [];
            $response = $this->updateUser($user, [
                'reiniciar_mfa' => '1',
                'motivo' => $motivo,
                'nombre' => 'Otro',
            ]);

            $this->assertSame(422, $response->getStatusCode(), $motivo);
            $this->assertSame('ANA', $user->fresh()->nombre);
            $this->assertTrue($user->fresh()->hasConfirmedMfa());
            $this->assertSame([], $this->forcedEvents());
        }
    }

    public function test_checking_the_box_resets_mfa_and_forces_a_password_change()
    {
        $user = $this->makeUser(true);
        $previousPassword = $user->password;
        $motivo = $this->motivo(20);

        $response = $this->updateUser($user, [
            'reiniciar_mfa' => '1',
            'motivo' => '  ' . $motivo . '  ',
        ]);

        $fresh = $user->fresh();
        $today = Carbon::now()->format('Y-m-d');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            'Se reinició la verificación. Al entrar, el cliente cambia la clave y después activa la verificación de nuevo.',
            $response->getData(true)['message']
        );
        $this->assertSame('LUIS', $fresh->nombre);
        $this->assertFalse($fresh->hasConfirmedMfa());
        $this->assertNull($fresh->mfa_secret);
        $this->assertNull($fresh->mfa_recovery_codes);
        $this->assertNull($fresh->mfa_last_ts);
        $this->assertNull($fresh->mfa_confirmed_at);
        $this->assertSame($previousPassword, $fresh->password);
        $this->assertTrue($today > $fresh->password_expire);
        $reset = $this->event('auth.mfa.reset');
        $forced = $this->event('admin.user.password_change_forced');
        $this->assertSame($motivo, $reset['data']['metadata']['motivo']);
        $this->assertNotNull($forced);
        $this->assertSame($motivo, $forced['data']['metadata']['motivo']);
    }

    public function test_the_reset_is_rejected_when_mfa_is_already_off()
    {
        $user = $this->makeUser(false);
        $expire = (string) $user->password_expire;

        $response = $this->updateUser($user, [
            'reiniciar_mfa' => '1',
            'motivo' => $this->motivo(500),
            'nombre' => 'Otro',
        ]);

        $fresh = $user->fresh();

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('ANA', $fresh->nombre);
        $this->assertSame($expire, (string) $fresh->password_expire);
        $this->assertNull($this->event('auth.mfa.reset'));
        $this->assertNull($this->event('admin.user.password_change_forced'));
    }

    public function test_a_new_password_can_be_saved_together_with_the_forced_change()
    {
        $user = $this->makeUser(true);

        $response = $this->updateUser($user, [
            'reiniciar_mfa' => '1',
            'motivo' => $this->motivo(30),
            'password' => 'Temporal99',
        ]);

        $fresh = $user->fresh();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue(Hash::check('Temporal99', $fresh->password));
        $this->assertFalse(Hash::check('ClaveActual1', $fresh->password));
        $this->assertFalse($fresh->hasConfirmedMfa());
        $this->assertTrue(Carbon::now()->format('Y-m-d') > $fresh->password_expire);
    }

    public function test_the_client_changes_the_password_before_enrolling_again()
    {
        $user = $this->makeUser(true);
        $this->updateUser($user, [
            'reiniciar_mfa' => '1',
            'motivo' => $this->motivo(25),
        ]);
        $user = $user->fresh();

        $session = $this->app['session']->driver();
        $session->start();
        $login = Request::create('/login', 'POST', [
            'email' => $user->email,
            'password' => 'ClaveActual1',
        ]);
        $login->setLaravelSession($session);

        $entered = app(LoginController::class)->login($login);

        $this->assertTrue($entered->isRedirection());
        $this->assertSame(route('password.forced'), $entered->getTargetUrl());
        $this->assertSame($user->id, $session->get('mfa.user_id'));

        $show = Request::create('/clave', 'GET');
        $show->setLaravelSession($session);
        $password = app(ForcedPasswordController::class)->show($show);

        $this->assertSame('auth.password_update', $password->getName());
        $this->assertSame(route('password.forced.update'), $password->getData()['action']);
        $this->assertContains('auth.password.change_required', $this->eventTypes());

        $blocked = Request::create('/mfa', 'GET');
        $blocked->setLaravelSession($session);
        $early = app(MfaController::class)->show($blocked, app(MfaService::class));
        $this->assertTrue($early->isRedirection());
        $this->assertSame(route('password.forced'), $early->getTargetUrl());

        $rejected = $this->changePassword($session, 'clave-mala', 'ClaveNueva12', 'ClaveNueva12');
        $this->assertSame('auth.password_update', $rejected->getName());
        $this->assertTrue(Hash::check('ClaveActual1', $user->fresh()->password));

        $mismatch = $this->changePassword($session, 'ClaveActual1', 'ClaveNueva12', 'ClaveNueva13');
        $this->assertSame('auth.password_update', $mismatch->getName());

        $accepted = $this->changePassword($session, 'ClaveActual1', 'ClaveNueva12', 'ClaveNueva12');
        $done = $user->fresh();

        $this->assertTrue($accepted->isRedirection());
        $this->assertSame(route('mfa.challenge'), $accepted->getTargetUrl());
        $this->assertTrue(Hash::check('ClaveNueva12', $done->password));
        $this->assertFalse($done->mustChangePassword());
        $this->assertFalse($done->hasConfirmedMfa());
        $this->assertContains('auth.mfa.required', $this->eventTypes());

        $enrollRequest = Request::create('/mfa', 'GET');
        $enrollRequest->setLaravelSession($session);
        $enroll = app(MfaController::class)->show($enrollRequest, app(MfaService::class));

        $this->assertSame('auth.mfa', $enroll->getName());
        $this->assertSame('enroll', $enroll->getData()['mode']);
    }

    /**
     * @param \Illuminate\Session\Store $session
     * @param string $current
     * @param string $next
     * @param string $again
     * @return \Illuminate\Http\Response
     */
    protected function changePassword($session, $current, $next, $again)
    {
        $request = Request::create('/clave', 'POST', [
            'password' => $current,
            'passwordNew' => $next,
            'passwordNewAgain' => $again,
        ]);
        $request->setLaravelSession($session);

        return app(ForcedPasswordController::class)->update($request);
    }

    public function test_phrase_recovery_still_resets_mfa_without_forcing_the_password()
    {
        $user = $this->makeUser(true);
        $expire = (string) $user->password_expire;
        $controller = app(UserMfaRecoveryController::class);
        $mfa = app(MfaService::class);

        $missing = $controller->store(Request::create('/recuperar', 'POST', [
            'frases' => 'rio mesa norte casa loma puente',
            'motivo' => 'corto',
        ]), $user->id, $mfa);

        $this->assertSame(422, $missing->getStatusCode());
        $this->assertTrue($user->fresh()->hasConfirmedMfa());

        $wrong = $controller->store(Request::create('/recuperar', 'POST', [
            'frases' => 'mesa rio norte casa loma puente',
            'motivo' => $this->motivo(20),
        ]), $user->id, $mfa);

        $this->assertSame(422, $wrong->getStatusCode());
        $this->assertTrue($user->fresh()->hasConfirmedMfa());
        $this->assertContains('auth.mfa.recovery.failed', $this->eventTypes());

        $right = $controller->store(Request::create('/recuperar', 'POST', [
            'frases' => 'RÍO, mesa  norte casa loma puente',
            'motivo' => $this->motivo(20),
        ]), $user->id, $mfa);

        $fresh = $user->fresh();
        $this->assertSame(200, $right->getStatusCode());
        $this->assertFalse($fresh->hasConfirmedMfa());
        $this->assertSame($expire, (string) $fresh->password_expire);
        $this->assertContains('auth.mfa.recovery', $this->eventTypes());
        $this->assertNotContains('admin.user.password_change_forced', $this->eventTypes());
    }

    public function test_unknown_user_is_not_found()
    {
        $response = app(UserController::class)->update(Request::create('/User/0', 'PUT', []), 0);

        $this->assertSame(404, $response->getStatusCode());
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
        $user->email = 'force-' . uniqid('', true) . '@example.test';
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
            'nombre' => 'Luis',
            'apellido' => 'Gomez',
            'email' => $user->email,
            'password' => '',
            'usuario_core' => '',
        ], $extra);

        return app(UserController::class)->update(
            Request::create('/User/' . $user->id, 'PUT', $payload),
            $user->id
        );
    }

    /**
     * @param int $length
     * @return string
     */
    protected function motivo($length)
    {
        return str_repeat('a', $length);
    }

    /**
     * @param string $type
     * @return array|null
     */
    protected function event($type)
    {
        foreach ($this->audit->events as $event) {
            if ($event['type'] === $type) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @return array
     */
    protected function eventTypes()
    {
        $types = [];

        foreach ($this->audit->events as $event) {
            $types[] = $event['type'];
        }

        return $types;
    }

    /**
     * @return array
     */
    protected function forcedEvents()
    {
        $events = [];

        foreach ($this->audit->events as $event) {
            if ($event['type'] === 'auth.mfa.reset' || $event['type'] === 'admin.user.password_change_forced') {
                $events[] = $event;
            }
        }

        return $events;
    }
}

class RecordingAudit extends AuditLogger
{
    public $events = [];

    public function log($eventType, array $data = [])
    {
        $this->events[] = ['type' => $eventType, 'data' => $data];
    }
}
