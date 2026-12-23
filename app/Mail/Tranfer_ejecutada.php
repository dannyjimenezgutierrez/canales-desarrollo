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

class Tranfer_ejecutada extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var \App\Models\tbl_sol_transf
     */
    public $usuario;
    public $tran_code;
    public $monto;
    public $refer;


    public function __construct( $usuario, $tran_code, $monto, $refer)
    {
        $this->subject = "Compass Bank & Trust Corporation - Online Banking";

        $this->usuario = $usuario;
        $this->tran_code = $tran_code;
        $this->monto = $monto;
        $this->refer = $refer;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        $usuario = $this->usuario;
        $tran_code = $this->tran_code;
        $monto = $this->monto;
        $refer = $this->refer;
        $item = tbl_sol_transf::select(DB::raw('*'))
            ->join('per_personas', 'per_personas.per_icodigo', 'cmu_sol_transf.tran_cod_cli')
            ->join('adm_carteras', 'adm_carteras.car_icliente', 'cmu_sol_transf.tran_cod_cli')
            ->where('tran_cod', $tran_code)->first();


        $telefonos = tbl_cb_telefonos::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $direccion_perosna = PersonaDirecciones::where('cpersona', $item->car_cb_cliente)
            ->where('fhasta', Utils::FNCFHASTA())
            ->get();

        $correo = "";
        foreach ($direccion_perosna as $dir) {
            switch ($dir->ctipodireccion) {
                case 'CE' :
                    $correo = $dir->direccion;
                    break;
                default:
                    break;

            }
        }


        return $this->view('emails.transfer_ejecutada', compact('usuario', 'tran_code', 'monto', 'refer','item', 'correo', 'direccion_perosna', 'telefonos'));
    }
}
