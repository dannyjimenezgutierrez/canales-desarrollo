<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CambioTasaRegistrada extends Mailable
{
    use Queueable, SerializesModels;

    public $rates;

    public $coreMessage;

    public $messageNumber;

    public $imageData;

    public $imageName;

    public $imageMime;

    public function __construct(array $rates, array $coreResult, array $image)
    {
        $this->rates = $rates;
        $this->coreMessage = $coreResult['message'] ?? '';
        $this->messageNumber = $coreResult['numero_mensaje'] ?? '';
        $this->imageData = $image['data'];
        $this->imageName = $image['name'];
        $this->imageMime = $image['mime'];
        $this->subject = 'TASA ' . \Carbon\Carbon::now()->format('d/m/Y');
    }

    public function build()
    {
        return $this
            ->from(
                config('cambio_tasa.mail_from_address'),
                config('cambio_tasa.mail_from_name')
            )
            ->view('emails.cambio_tasa');
    }
}
