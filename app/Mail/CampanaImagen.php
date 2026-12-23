<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CampanaImagen extends Mailable
{
    use Queueable, SerializesModels;

    public $asunto;
    public $imagenData;
    public $imagenNombre;
    public $imagenMime;
    public $anchoVisual;

    public function __construct($asunto, $imagenData, $imagenNombre, $imagenMime, $anchoVisual)
    {
        $this->asunto = $asunto;
        $this->imagenData = $imagenData;
        $this->imagenNombre = $imagenNombre;
        $this->imagenMime = $imagenMime;
        $this->anchoVisual = $anchoVisual;
    }

    public function build()
    {
        return $this->subject($this->asunto)
            ->view('emails.campana_imagen')
            ->text('emails.campana_imagen_texto');
    }
}
