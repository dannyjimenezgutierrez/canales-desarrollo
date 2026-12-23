<?php

namespace App\Mail;

use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AlertaInicioSesion extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var \App\User
     */
    public $usuario;

    public $ip;

    public $cuando;

    public $agente;

    public function __construct(User $usuario, $ip, $cuando, $agente)
    {
        $this->usuario = $usuario;
        $this->ip = $ip;
        $this->cuando = $cuando;
        $this->agente = $agente;
        $this->subject = 'Alerta de inicio de sesión - ' . $usuario->email;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.alerta_inicio_sesion');
    }
}
