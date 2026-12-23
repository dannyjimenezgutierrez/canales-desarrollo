<?php

namespace App\Mail;

use App\Extentions\Utils;
use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\tbl_sol_transf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class AlertaCumplimiento extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var \App\Models\tbl_sol_transf
     */
    public $total;


    public function __construct( $total)
    {
        $this->subject = "Compass Bank & Trust Corporation - Online Banking";

        $this->total = $total;

    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        $total = $this->total;

        return $this->view('emails.alertasCmplimiento', compact('total'));
    }
}
