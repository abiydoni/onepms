<?php

namespace App\Models;

class EngUtilityConfigModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_utility_configs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $skipValidation = true;

    protected $allowedFields = [
        'branch_id', 'city_name', 'ct_multiplier', 'lwbp_price', 'wbp_price',
        'pdam_water_price', 'gas_kitchen_price', 'gas_kitchen_unit',
        'solar_fuel_price', 'notes', 'created_by', 'updated_by',
    ];

    public const DEFAULTS = [
        'city_name'         => 'Jakarta',
        'ct_multiplier'     => 800.00,
        'lwbp_price'        => 1035.78,
        'wbp_price'         => 1553.67,
        'pdam_water_price'  => 12500.00,
        'gas_kitchen_price' => 14000.00,
        'gas_kitchen_unit'  => 'unit',
        'solar_fuel_price'  => 20400.00,
        'notes'             => '',
    ];

    /**
     * Get the active utility price configuration for a given branch (falling back to global/first row or defaults).
     */
    public function getEffectiveConfig(?int $branchId = null): array
    {
        if (! $this->db->tableExists($this->table)) {
            return array_merge(['id' => null, 'branch_id' => $branchId], self::DEFAULTS);
        }

        $row = null;
        if ($branchId !== null && $branchId > 0) {
            $row = $this->where('branch_id', $branchId)->first();
        }
        if (! $row) {
            $row = $this->where('branch_id', null)->first();
        }
        if (! $row) {
            $row = $this->orderBy('id', 'ASC')->first();
        }

        if (! $row) {
            return array_merge(['id' => null, 'branch_id' => $branchId], self::DEFAULTS);
        }

        return [
            'id'                => (int) $row['id'],
            'branch_id'         => $row['branch_id'] !== null ? (int) $row['branch_id'] : null,
            'city_name'         => (string) ($row['city_name'] ?? self::DEFAULTS['city_name']),
            'ct_multiplier'     => (float) ($row['ct_multiplier'] ?? self::DEFAULTS['ct_multiplier']),
            'lwbp_price'        => (float) ($row['lwbp_price'] ?? self::DEFAULTS['lwbp_price']),
            'wbp_price'         => (float) ($row['wbp_price'] ?? self::DEFAULTS['wbp_price']),
            'pdam_water_price'  => (float) ($row['pdam_water_price'] ?? self::DEFAULTS['pdam_water_price']),
            'gas_kitchen_price' => (float) ($row['gas_kitchen_price'] ?? self::DEFAULTS['gas_kitchen_price']),
            'gas_kitchen_unit'  => (string) ($row['gas_kitchen_unit'] ?: self::DEFAULTS['gas_kitchen_unit']),
            'solar_fuel_price'  => (float) ($row['solar_fuel_price'] ?? self::DEFAULTS['solar_fuel_price']),
            'notes'             => (string) ($row['notes'] ?? ''),
            'updated_at'        => $row['updated_at'] ?? null,
        ];
    }
}
