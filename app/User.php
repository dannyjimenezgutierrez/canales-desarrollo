<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    const MAX_AUTH_ATTEMPTS = 3;

    const LOCK_PASSWORD = 'acceso';

    const LOCK_MFA = 'verificacion';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tipo_usuario_id', 'nombre', 'apellido', 'direccion_1', 'direccion_2', 'telefono_1', 'telefono_2', 'pais', 'estado', 'postal', 'cedula', 'cedula_vencimiento', 'rif', 'rif_vencimiento', 'pasaporte', 'pasaporte_vencimiento', 'foto', 'nacionalidad', 'genero', 'ofertas', 'terminos', 'activado_el', 'email', 'email_verified_at', 'password', 'usuario_core', 'alerta_login',
    ];


    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'mfa_last_ts', 'mfa_confirmed_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'alerta_login' => 'boolean',
        'mfa_confirmed_at' => 'datetime',
        'bloqueado_at' => 'datetime',
    ];

    /**
     * @return bool
     */
    public function hasConfirmedMfa()
    {
        return !empty($this->mfa_secret) && $this->mfa_confirmed_at !== null;
    }

    /**
     * @return bool
     */
    public function mustChangePassword()
    {
        $today = Carbon::now()->format('Y-m-d');

        return $this->password_expire === null || $today > $this->password_expire;
    }

    /**
     * @return bool
     */
    public function isLocked()
    {
        return $this->bloqueado_at !== null;
    }

    /**
     * Suma un fallo de clave o de verificación. Al tercero, el usuario queda bloqueado.
     *
     * @param string $counter
     * @param string $origin
     * @return bool
     */
    public function registerFailedAttempt($counter, $origin)
    {
        if ($counter !== 'intentos_acceso' && $counter !== 'intentos_verificacion') {
            return $this->isLocked();
        }

        if ($this->isLocked()) {
            return true;
        }

        $this->{$counter} = (int) $this->{$counter} + 1;

        $locked = (int) $this->{$counter} >= self::MAX_AUTH_ATTEMPTS;

        if ($locked) {
            $this->bloqueado_at = Carbon::now();
            $this->bloqueo_origen = $origin;
        }

        $this->save();

        return $locked;
    }

    /**
     * @param string $counter
     * @return void
     */
    public function resetAttemptCounter($counter)
    {
        if ($counter !== 'intentos_acceso' && $counter !== 'intentos_verificacion') {
            return;
        }

        if ((int) $this->{$counter} === 0) {
            return;
        }

        $this->{$counter} = 0;
        $this->save();
    }

    /**
     * @return void
     */
    public function unlock()
    {
        $this->bloqueado_at = null;
        $this->bloqueo_origen = null;
        $this->intentos_acceso = 0;
        $this->intentos_verificacion = 0;
    }
}
