<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cmu_sol_prime_trust extends Model
{
    protected $table = "cmu_sol_transf_Prime";

    protected $primaryKey = 'tran_cod';

    protected $fillable = ['tran_cod_cli',
                            'tran_monto',
                            'tran_refer',
                            'tran_fch_reg',
                            'tran_fch_sol',
                            'tran_benef_nomb',
                            'tran_benef_cta',
                            'tran_benef_dir',
                            'tran_benef_dpago',
                            'tran_benef_country',
                            'tran_status',
                            'tran_moneda'];

    protected $connection = 'Quadrahosting_sqlserver';

    public $timestamps = true;
}
