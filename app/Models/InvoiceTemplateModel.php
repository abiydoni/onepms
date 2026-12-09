<?php

namespace App\Models;

class InvoiceTemplateModel extends PmsBaseModel
{
    protected $table            = 'pms_invoice_templates';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'document_type', 'prefix', 'paper_size',
        'header_title', 'header_subtitle', 'show_logo', 'show_npwp',
        'show_bank_info', 'show_payment_types', 'payment_types_note',
        'bank_info', 'terms_conditions', 'footer_note',
        'signature_label', 'is_default', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Jadikan 1 template sebagai default untuk document_type yang sama.
     */
    public function setDefaultForType(int $id, string $documentType): void
    {
        $this->db->table($this->table)
                 ->where('document_type', $documentType)
                 ->where('id !=', $id)
                 ->update(['is_default' => 0]);

        $this->db->table($this->table)
                 ->where('id', $id)
                 ->update(['is_default' => 1, 'is_active' => 1]);
    }
}
