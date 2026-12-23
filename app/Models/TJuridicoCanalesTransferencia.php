<?php

namespace App\Models;

use App\Extentions\Utils;
use Illuminate\Database\Eloquent\Model;

class TJuridicoCanalesTransferencia extends Model
{
    protected $table = "TJURIDICOCANALESTRANSFERENCIA";

    protected $fillable = ['CPERSONA', 'CCANALTRANSFERENCIA','CODIGOBANCO','FHASTA','FDESDE','OBSERVACIONES','VERSIONCONTROL'];

    protected $connection = 'oracle';


    public function person(){
        return $this->hasOne('App\Models\Persona','cpersona','cpersona')->where('FHASTA',Utils::FNCFHASTA());
    }
}

