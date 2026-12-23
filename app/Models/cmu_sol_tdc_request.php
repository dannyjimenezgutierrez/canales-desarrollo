<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Encryption\Encrypter;

class cmu_sol_tdc_request extends Model
{
    use SoftDeletes;
    protected $table = "cmu_sol_tdc_request";
    protected $connection = 'Quadrahosting_sqlserver';

    public function getTdcNumAttribute()
    {
        if ($this->attributes['encrypted'] == 1) {
            $encrypter = new Encrypter(base64_decode(env('TDC_CRYPT_KEY')), 'AES-256-CBC');
            $value = $encrypter->decrypt($this->attributes['tdc_num']);
        } else {
            $value = $this->attributes['tdc_num'];
        }
        return $value;
    }

    public function setTdcNumAttribute($value)
    {
        $encrypter = new Encrypter(base64_decode(env('TDC_CRYPT_KEY')), 'AES-256-CBC');
        $this->attributes['tdc_num'] = $encrypter->encrypt($value);
    }

}
