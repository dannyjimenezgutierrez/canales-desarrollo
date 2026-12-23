<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Valtiposvalor extends Model
{
    protected $table = "val_tipos_valor";

    protected $primaryKey = 'tva_scodigo';

    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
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

    public $timestamps = false;

    protected $connection = 'Quadrahosting_sqlserver';


    public function tipo()
    {
        return $this->belongsTo('App\Models\tb_tipo_valores', 'tva_ctipo', 'codigo');
    }
}
