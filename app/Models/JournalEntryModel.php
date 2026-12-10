<?php

namespace App\Models;


class JournalEntryModel extends PmsBaseModel
{
    protected $table            = 'pms_journal_entries';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'audit_date',
        'coa_id',
        'reference_id',
        'reference_type',
        'description',
        'debit',
        'credit',
        'created_at',
    ];
}
