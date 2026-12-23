<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_val_eventos
 *
 * eve_id               int identity
 * constraint PK_val_eventos
 * primary key,
 * eve_svalor           varchar(10) not null,
 * eve_atipo            char(1)     not null,
 * eve_fcalculo         datetime    not null,
 * eve_fpago            datetime    not null,
 * eve_aestado          char(1),
 * eve_fdecreto         datetime,
 * eve_svalor_div       varchar(10),
 * eve_dval_rec         float,
 * eve_dval_ten         float,
 * eve_dprecio_compra   float,
 * eve_dtasa_interes    float,
 * eve_dporcent_rescate float,
 * eve_dprecio          float,
 * eve_snotas           text,
 * eve_fprorroga        datetime
 *
 * @package App\Models
 */
class tbl_val_eventos extends Model
{
    protected $table = "val_eventos";

    protected $primaryKey = "eve_id";

    protected $fillable = ['eve_svalor', 'eve_atipo', 'eve_fcalculo', 'eve_fpago', 'eve_aestado', 'eve_fdecreto', 'eve_svalor_div', 'eve_dval_rec', 'eve_dval_ten', 'eve_dprecio_compra', 'eve_dtasa_interes', 'eve_dporcent_rescate', 'eve_dprecio', 'eve_snotas', 'eve_fprorroga'];

    protected $dates = ['eve_fpago', 'eve_fcalculo'];

    protected $connection = 'Quadrahosting_sqlserver';

}
