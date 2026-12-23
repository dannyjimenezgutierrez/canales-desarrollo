<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class envioInformacion extends Mailable
{
    use Queueable, SerializesModels;

//    public $subject;
    public $acceso;
    public $clave;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(\App\Models\tbl_cb_acceso $acceso, $clave)
    {
        $this->subject = "COMPASS-BANK Notify";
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

        return $this->view('emails.informacion_usuario', compact('acceso', 'clave'));
    }
}
