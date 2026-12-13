<?php

namespace App\Models;

class HkMasterOptionModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_master_options';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'option_group', 'code', 'name_id', 'name_en', 'sort_order', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    public function getGroupOptions(string $group): array
    {
        $rows = $this->where('option_group', $group)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $locale = service('request')->getLocale();
        foreach ($rows as &$r) {
            $r['label'] = ($locale === 'id' ? ($r['name_id'] ?: $r['name_en']) : ($r['name_en'] ?: $r['name_id']));
        }
        unset($r);

        return $rows;
    }
}
