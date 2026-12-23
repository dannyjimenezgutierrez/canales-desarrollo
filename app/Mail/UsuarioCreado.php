<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UsuarioCreado extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var \App\Models\tbl_cb_acceso
     */
    public $acceso;
    public $clave;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\tbl_cb_acceso $acceso
     */
    public function __construct(\App\Models\tbl_cb_acceso $acceso, $clave)
    {
        $this->subject = "COMPASS-BANK New User registration";

        $this->acceso = $acceso;
        $this->clave = $clave;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        $acceso = $this->acceso;
        $clave = $this->clave;

        return $this->view('emails.UsuarioCreado', compact('acceso', 'clave'));
    }
}
