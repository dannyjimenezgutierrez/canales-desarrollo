<?php

namespace App\Mail;

use app\Extentions\Utils;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;

class TransfersInternal extends Mailable
{
    use Queueable, SerializesModels;

    private $tran_cod;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($_tran_cod, $type = 'I')
    {
        $this->tran_cod = $_tran_cod;
        if ($type == 'I') {
            $this->subject = sprintf("CBPSD%04s :: Internal transfer request", $this->tran_cod);

        } elseif ($type == 'E') {
            $this->subject = sprintf("CBPSD%04s :: External transfer request", $this->tran_cod);
        }
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        $user = Auth::user();
        $record = Utils::FMBus_Sol_Transf($this->tran_cod);
        return $this->view('mail.transfersInternal')->with(['record' => $record, 'user' => $user]);
    }
}
