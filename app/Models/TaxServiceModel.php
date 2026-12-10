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
     * Cek apakah pengaturan umum hotel mengaktifkan General Include Tax & Service (Nett).
     * Jika aktif, semua transaksi (Room, F&B, Laundry, Venue, dll) otomatis dianggap sudah termasuk pajak & service.
     */
    public function isGlobalTaxInclusive(?int $branchId = null): bool
    {
        $bid = $branchId ?: (int) (session('pms_branch_id') ?? 0);
        if ($bid > 0) {
            $row = $this->db->table('pms_property_settings')
                ->select('global_tax_inclusive')
                ->where('branch_id', $bid)
                ->get()
                ->getRowArray();
            if ($row) {
                return (int) ($row['global_tax_inclusive'] ?? 0) === 1;
            }
        }

        $row = $this->db->table('pms_property_settings ps')
            ->select('ps.global_tax_inclusive')
            ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
            ->orderBy('b.is_main', 'DESC')
            ->orderBy('ps.id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ? ((int) ($row['global_tax_inclusive'] ?? 0) === 1) : false;
    }

    /**
     * Petakan kategori item/biaya ke scope aturan Pajak & Service.
     */
    public static function mapCategoryToScope(string $category): string
    {
        return match (strtoupper(trim($category))) {
            'ROOM'    => 'ROOM',
            'FNB'     => 'FNB',
            'LAUNDRY' => 'LAUNDRY',
            'ALL'     => 'ALL',
            default   => 'OTHER',
        };
    }

    /**
     * Cek apakah item berlaku sebagai harga Nett (sudah termasuk pajak & service).
     */
    public function isEffectiveTaxInclusive(bool $itemTaxInclusive = false, ?int $branchId = null): bool
    {
        return $itemTaxInclusive || $this->isGlobalTaxInclusive($branchId);
    }

    /**
     * Ambil daftar aturan pajak/service aktif untuk perhitungan frontend (kosong jika General Include aktif).
     */
    public function getActiveRulesForScope(string $scope = 'ROOM', ?int $branchId = null): array
    {
        if ($this->isGlobalTaxInclusive($branchId)) {
            return [];
        }

        $scope = self::mapCategoryToScope($scope);

        return $this->where('is_active', 1)
                    ->whereIn('applies_to', ['ALL', $scope])
                    ->orderBy('is_compound', 'ASC')
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    /**
     * Hitung pajak/service transaksi secara terpadu dengan menghormati General Include,
     * status kena pajak item (is_taxable), dan status inklusif per item (is_tax_inclusive).
     */
    public function calculateChargeTax(
        float $baseAmount,
        string $scope = 'ROOM',
        bool $isTaxable = true,
        bool $itemTaxInclusive = false,
        ?int $branchId = null
    ): array {
        $baseAmount = round(max(0.0, $baseAmount), 2);
        $scope      = self::mapCategoryToScope($scope);
        $isNett     = $this->isEffectiveTaxInclusive($itemTaxInclusive, $branchId);

        if (! $isTaxable || $isNett || $baseAmount <= 0) {
            return [
                'base'         => $baseAmount,
                'breakdown'    => [],
                'total_added'  => 0.0,
                'grand_total'  => $baseAmount,
                'tax_rate_pct' => 0.0,
                'is_inclusive' => $isNett,
                'is_taxable'   => $isTaxable,
            ];
        }

        $sim        = $this->simulateAmount($baseAmount, $scope);
        $added      = round((float) ($sim['total_added'] ?? 0.0), 2);
        $taxRatePct = $baseAmount > 0 ? round(($added / $baseAmount) * 100, 2) : 0.0;

        return [
            'base'         => $baseAmount,
            'breakdown'    => $sim['breakdown'] ?? [],
            'total_added'  => $added,
            'grand_total'  => round($baseAmount + $added, 2),
            'tax_rate_pct' => $taxRatePct,
            'is_inclusive' => false,
            'is_taxable'   => true,
        ];
    }

    /**
     * Simulasi perhitungan harga dengan pajak & service aktif untuk kategori tertentu (mis. ROOM).
     */
    public function simulateAmount(float $baseAmount, string $scope = 'ROOM'): array
    {
        $scope = self::mapCategoryToScope($scope);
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
