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
     * Cek apakah suatu rule pms_tax_services cocok dengan flag Tax & Service item.
     * - category = SERVICE -> mengikuti $applyService
     * - category = TAX/FEE -> mengikuti $applyTax
     */
    public static function ruleMatchesFlags(array $rule, bool $applyTax = true, bool $applyService = true): bool
    {
        $cat = strtoupper((string) ($rule['category'] ?? 'TAX'));
        if ($cat === 'SERVICE') {
            return $applyService;
        }
        return $applyTax;
    }

    /**
     * Format a concise badge label & Tailwind class for any master item row
     * supporting independent is_taxable (Tax) and is_serviceable (Service) flags.
     */
    public static function formatTaxBadge(array $row, bool $globalNett = false): array
    {
        $hasTax = array_key_exists('is_taxable', $row) ? ((int) $row['is_taxable'] === 1) : true;
        $hasSvc = array_key_exists('is_serviceable', $row) ? ((int) $row['is_serviceable'] === 1) : $hasTax;
        $isIncl = ! empty($row['is_tax_inclusive']) || $globalNett;

        if (! $hasTax && ! $hasSvc) {
            return ['label' => 'Non-Tax', 'class' => 'bg-slate-100 text-slate-500'];
        }

        $mode = $isIncl ? 'Nett' : '++';
        $cls  = $isIncl ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700';

        if ($hasTax && $hasSvc) {
            $label = ! empty($row['is_tax_inclusive'])
                ? 'Nett (Tax+Svc)'
                : ($globalNett ? 'Global Nett (Tax+Svc)' : '++ (Tax+Svc)');
        } elseif ($hasTax) {
            $label = "Tax Only ({$mode})";
        } else {
            $label = "Service Only ({$mode})";
        }

        return ['label' => $label, 'class' => $cls];
    }

    /**
     * Hitung pajak/service transaksi secara terpadu dengan menghormati General Include,
     * status kena Pajak (is_taxable), status kena Service (is_serviceable), dan inklusif (is_tax_inclusive).
     * Jika $isServiceable === null, otomatis mengikuti $isTaxable (backward-compatible).
     */
    public function calculateChargeTax(
        float $baseAmount,
        string $scope = 'ROOM',
        bool $isTaxable = true,
        bool $itemTaxInclusive = false,
        ?int $branchId = null,
        ?bool $isServiceable = null
    ): array {
        $baseAmount    = round(max(0.0, $baseAmount), 2);
        $scope         = self::mapCategoryToScope($scope);
        $applyService  = $isServiceable ?? $isTaxable;
        $hasAnyTaxRule = $isTaxable || $applyService;
        $isNett        = $this->isEffectiveTaxInclusive($itemTaxInclusive, $branchId);

        if (! $hasAnyTaxRule || $isNett || $baseAmount <= 0) {
            return [
                'base'           => $baseAmount,
                'breakdown'      => [],
                'total_added'    => 0.0,
                'grand_total'    => $baseAmount,
                'tax_rate_pct'   => 0.0,
                'is_inclusive'   => $hasAnyTaxRule && $isNett,
                'is_taxable'     => $isTaxable,
                'is_serviceable' => $applyService,
            ];
        }

        $sim        = $this->simulateAmount($baseAmount, $scope, true, $isTaxable, $applyService);
        $added      = round((float) ($sim['total_added'] ?? 0.0), 2);
        $taxRatePct = $baseAmount > 0 ? round(($added / $baseAmount) * 100, 2) : 0.0;

        return [
            'base'           => $baseAmount,
            'breakdown'      => $sim['breakdown'] ?? [],
            'total_added'    => $added,
            'grand_total'    => round($baseAmount + $added, 2),
            'tax_rate_pct'   => $taxRatePct,
            'is_inclusive'   => false,
            'is_taxable'     => $isTaxable,
            'is_serviceable' => $applyService,
        ];
    }

    /**
     * Simulasi perhitungan harga dengan pajak & service aktif untuk kategori tertentu (mis. ROOM).
     * When $forceExclusive is true (used for explicit ++ items when neither item-level nor global Nett is active),
     * computes all matching active rules on top of $baseAmount regardless of the rule's default is_inclusive flag.
     */
    public function simulateAmount(
        float $baseAmount,
        string $scope = 'ROOM',
        bool $forceExclusive = false,
        bool $applyTax = true,
        bool $applyService = true
    ): array {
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
            if (! self::ruleMatchesFlags($item, $applyTax, $applyService)) {
                continue;
            }
            if (! $forceExclusive && ! empty($item['is_inclusive'])) {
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

    /**
     * Back-calculate (extract) DPP Net Revenue and Tax/Service Payable from a Nett (Tax-Inclusive) gross amount.
     * Supports separate Tax (PB1/PPN) and Service Charge flags, plus non-compound & compound active rules.
     * Guarantees: dpp_base + total_tax === grossAmount to the exact cent.
     */
    public function extractInclusiveTax(
        float $grossAmount,
        string $scope = 'ROOM',
        bool $applyTax = true,
        bool $applyService = true
    ): array {
        $grossAmount = round(max(0.0, $grossAmount), 2);
        $scope       = self::mapCategoryToScope($scope);

        if ($grossAmount <= 0 || (! $applyTax && ! $applyService)) {
            return [
                'gross'             => $grossAmount,
                'dpp_base'          => $grossAmount,
                'total_tax'         => 0.0,
                'has_inclusive_rule'=> false,
                'rules_count'       => 0,
            ];
        }

        $rules = $this->db->table($this->table)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->whereIn('applies_to', ['ALL', $scope])
            ->orderBy('is_compound', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $matchedRules = array_values(array_filter($rules, static fn ($r) => self::ruleMatchesFlags($r, $applyTax, $applyService)));

        if (empty($matchedRules)) {
            return [
                'gross'             => $grossAmount,
                'dpp_base'          => $grossAmount,
                'total_tax'         => 0.0,
                'has_inclusive_rule'=> false,
                'rules_count'       => 0,
            ];
        }

        $nonCompoundPct   = 0.0;
        $compoundMulti    = 1.0;
        $fixedSum         = 0.0;
        $hasInclusiveRule = false;

        foreach ($matchedRules as $rule) {
            if (! empty($rule['is_inclusive'])) {
                $hasInclusiveRule = true;
            }
            $rate = max(0.0, (float) ($rule['rate'] ?? 0));
            if ($rate <= 0) {
                continue;
            }
            if (($rule['calculation_type'] ?? 'PERCENTAGE') === 'FIXED') {
                $fixedSum += $rate;
            } elseif (! empty($rule['is_compound'])) {
                $compoundMulti *= (1.0 + ($rate / 100.0));
            } else {
                $nonCompoundPct += ($rate / 100.0);
            }
        }

        $totalMultiplier = (1.0 + $nonCompoundPct) * $compoundMulti;
        if ($totalMultiplier <= 1.0 && $fixedSum <= 0.0) {
            return [
                'gross'             => $grossAmount,
                'dpp_base'          => $grossAmount,
                'total_tax'         => 0.0,
                'has_inclusive_rule'=> $hasInclusiveRule,
                'rules_count'       => count($matchedRules),
            ];
        }

        $afterFixed = max(0.0, $grossAmount - $fixedSum);
        $dppBase    = round($afterFixed / $totalMultiplier, 2);
        $totalTax   = round($grossAmount - $dppBase, 2);

        return [
            'gross'             => $grossAmount,
            'dpp_base'          => $dppBase,
            'total_tax'         => max(0.0, $totalTax),
            'has_inclusive_rule'=> $hasInclusiveRule,
            'rules_count'       => count($matchedRules),
        ];
    }
}
