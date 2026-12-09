<?php

namespace App\Models;

class TaxServiceModel extends PmsBaseModel
{
    protected $table            = 'pms_tax_services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'category', 'rate', 'calculation_type',
        'applies_to', 'is_inclusive', 'is_compound', 'coa_id',
        'sort_order', 'is_active', 'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Ambil seluruh pajak & service beserta nama COA-nya.
     */
    public function getAllWithCoa(): array
    {
        return $this->select('pms_tax_services.*, pms_coa.code as coa_code, pms_coa.name as coa_name')
                    ->join('pms_coa', 'pms_coa.id = pms_tax_services.coa_id', 'left')
                    ->orderBy('pms_tax_services.sort_order', 'ASC')
                    ->orderBy('pms_tax_services.id', 'ASC')
                    ->findAll();
    }

    /**
     * Simulasi perhitungan harga dengan pajak & service aktif untuk kategori tertentu (mis. ROOM).
     */
    public function simulateAmount(float $baseAmount, string $scope = 'ROOM'): array
    {
        $items = $this->where('is_active', 1)
                      ->whereIn('applies_to', ['ALL', $scope])
                      ->orderBy('is_compound', 'ASC')
                      ->orderBy('sort_order', 'ASC')
                      ->findAll();

        $breakdown  = [];
        $running    = $baseAmount;
        $totalAdded = 0.0;

        foreach ($items as $item) {
            if (! empty($item['is_inclusive'])) {
                $breakdown[] = [
                    'name'      => $item['name'],
                    'category'  => $item['category'],
                    'rate'      => (float) $item['rate'],
                    'amount'    => 0.0,
                    'inclusive' => true,
                ];
                continue;
            }

            $basis = ! empty($item['is_compound']) ? $running : $baseAmount;
            $amt   = $item['calculation_type'] === 'FIXED'
                ? (float) $item['rate']
                : round($basis * ((float) $item['rate'] / 100), 2);

            $running    += $amt;
            $totalAdded += $amt;

            $breakdown[] = [
                'name'      => $item['name'],
                'category'  => $item['category'],
                'rate'      => (float) $item['rate'],
                'amount'    => $amt,
                'inclusive' => false,
                'compound'  => ! empty($item['is_compound']),
            ];
        }

        return [
            'base'        => $baseAmount,
            'breakdown'   => $breakdown,
            'total_added' => $totalAdded,
            'grand_total' => $baseAmount + $totalAdded,
        ];
    }
}
