<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_coord_msg
 *
 * VecUpload(0) = "cmu_doc_upload"
 * VecUpload(1) = "upf_cod"
 * VecUpload(2) = "upf_cli_cod"
 * VecUpload(3) = "upf_transf_cod"
 * VecUpload(4) = "upf_file_name"
 * VecUpload(5) = "upf_file_root"
 * VecUpload(6) = "upf_file_size"
 * VecUpload(7) = "upf_file_type"
 * VecUpload(8) = "upf_reg_fch"
 * VecUpload(9) = "upf_reg_user"
 * VecUpload(10)= "upf_status"
 * VecUpload(11)= "upf_elim_stat"
 * VecUpload(12)= "upf_elim_fch"
 * VecUpload(13)= "upf_elim_motivo"
 * VecUpload(14)= "upf_elim_user"
 * VecUpload(15)= "upf_dino_view"
 * VecUpload(16)= "upf_dino_fch"
 * VecUpload(17)= "upf_cod_chat"
 *
 * @package App\Models
 */
class tbl_doc_upload extends Model
{
    protected $table = "cmu_doc_upload";

    protected $connection = 'FMBus_Generico_ITT';

}
