<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class corresponsal_log extends Model
{

    protected $table = "corresponsal_log";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = ['tran_cod','user_id','tran_icustodio'];

    public $timestamps = true;

    public function transfer()
    {
        return $this->belongsTo('App\Models\tbl_sol_transf', 'tran_cod', 'tran_cod');
    }

    public function corresponsal(){
        return $this->hasOne('App\Models\tbl_itt_personas','per_icodigo','tran_icustodio');
    }
}
