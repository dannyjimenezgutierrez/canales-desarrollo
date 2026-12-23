<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_val_atributos
 *
 *
 * ind_cod   int not null
 * constraint PK_cmu_indices
 * primary key,
 * ind_name  nvarchar(50),
 * ind_isin  nvarchar(20),
 * ind_value nvarchar(50),
 * ind_tipo  nvarchar(2)
 *
 * @package App\Models
 */
class tbl_indices extends Model
{
    protected $table = "cmu_indices";

    protected $primaryKey = "ind_cod";

    protected $connection = 'FMBus_Generico_ITT';

}
