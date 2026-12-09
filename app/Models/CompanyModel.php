<?php

namespace App\Models;

class CompanyModel extends PmsBaseModel
{
    protected $table            = 'pms_companies';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'legal_name', 'star_rating', 'npwp',
        'phone', 'email', 'website', 'address', 'city', 'province',
        'postal_code', 'country', 'currency_code', 'currency_symbol',
        'timezone', 'check_in_time', 'check_out_time', 'logo_path',
        'is_default', 'is_active', 'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Ambil profil hotel utama (default).
     */
    public function getDefaultCompany(): ?array
    {
        $row = $this->where('is_default', 1)->where('is_active', 1)->first();
        return $row ?: $this->where('is_active', 1)->orderBy('id', 'ASC')->first();
    }

    /**
     * Jadikan 1 company sebagai default (reset yang lain ke 0).
     */
    public function setAsDefault(int $id): void
    {
        $this->db->table($this->table)->where('id !=', $id)->update(['is_default' => 0]);
        $this->db->table($this->table)->where('id', $id)->update(['is_default' => 1, 'is_active' => 1]);
    }
}
