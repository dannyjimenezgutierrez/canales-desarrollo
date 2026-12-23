<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class incoming extends Model
{
    use SoftDeletes;

    protected $table = "incoming";

    protected $appends = ['created_at_formatted'];


    protected $connection = 'Quadrahosting_sqlserver';

    /**
     * Accesor para created_at_formatted
     */
    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y h:i a') : null;
    }


}
