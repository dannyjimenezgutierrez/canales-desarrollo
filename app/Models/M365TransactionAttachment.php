<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class M365TransactionAttachment extends Model
{
    use SoftDeletes;

    const MODULE_TRANSFERENCIAS = 'transferencias';
    const MODULE_INCOMING       = 'incoming';

    const DOCUMENT_TYPE_SOPORTE_ADICIONAL = 'SAD';
    const DOCUMENT_TYPE_DEBIDA_DILIGENCIA = 'DDI';

    const SHAREPOINT_FOLDER_DEBIDA_DILIGENCIA = 'DD';

    protected $table = 'm365_transaction_attachments';
    protected $connection = 'ebanking';

    protected $fillable = [
        'module',
        'transaction_id',
        'client_code',
        'document_type',
        'category',
        'file_name',
        'file_type',
        'file_size',
        'graph_drive_id',
        'graph_item_id',
        'graph_path',
        'graph_web_url',
        'user_id',
        'user_name',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'user_id'   => 'integer',
    ];

    public static function sharepointFolderForDocumentType($documentType)
    {
        return $documentType === self::DOCUMENT_TYPE_DEBIDA_DILIGENCIA
            ? self::SHAREPOINT_FOLDER_DEBIDA_DILIGENCIA
            : '';
    }

    public function getDescriptionAttribute()
    {
        return $this->category ?: '';
    }

    public function getFileAttribute()
    {
        return $this->file_name;
    }

    public function scopeForTransaction(Builder $query, $module, $transactionId, $documentType)
    {
        return $query->where('module', $module)
            ->where('transaction_id', $transactionId)
            ->where('document_type', $documentType)
            ->orderBy('id', 'asc');
    }
}
