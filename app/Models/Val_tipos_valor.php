<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Val_tipos_valor extends Model
{
    protected $table = "val_tipos_valor";
    protected $primaryKey = 'tva_scodigo';
    protected $keyType = "string";

    protected $fillable = [
        'tva_sdesc',
        'tva_ctipo',
        'tva_idecprecio',
        'tva_ideccantidad',
        'tva_saux_cont',
        'tva_stp_emisor',
        'tva_dmonto_pr',
        'tva_iplazo_pr',
        'tva_ctpop_pr',
    ];

    protected $connection = 'Quadrahosting_sqlserver';

}
