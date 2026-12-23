<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class sendMasiveMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $email;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($email)
    {
        $this->email = $email;
        $this->subject('Update Requirements - Requerimientos de Actualización');
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.masive', ['email' => $this->email, 'subject' => 'Update Requirements - Requerimientos de Actualización'])
            ->attach(public_path('ACTUALIZACION PERSONA NATURAL.pdf'))
            ->attach(public_path('ACTUALIZACION PERSONA JURIDICA.pdf'));
    }
}
