<?php

namespace App\Models;

class PropertySettingModel extends PmsBaseModel
{
    protected $table            = 'pms_property_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id', 'business_date', 'check_in_time', 'check_out_time',
        'late_checkout_grace_mins', 'night_audit_time', 'auto_night_audit',
        'require_deposit', 'min_deposit_percent', 'allow_overbooking',
        'auto_dirty_on_checkout', 'currency_code', 'invoice_prefix', 'global_tax_inclusive',
        'created_by', 'updated_by',
    ];

    /**
     * Ambil semua cabang beserta pengaturan propertinya (LEFT JOIN agar cabang baru tetap tampil).
     */
    public function getAllBranchSettings(): array
    {
        return $this->db->table('pms_branches b')
                        ->select('
                            b.id as branch_id, b.code as branch_code, b.name as branch_name,
                            b.city, b.timezone, b.is_main, b.is_active as branch_active,
                            ps.id as setting_id, ps.business_date, ps.check_in_time, ps.check_out_time,
                            ps.late_checkout_grace_mins, ps.night_audit_time, ps.auto_night_audit,
                            ps.require_deposit, ps.min_deposit_percent, ps.allow_overbooking,
                            ps.auto_dirty_on_checkout, ps.currency_code, ps.invoice_prefix, ps.global_tax_inclusive
                        ')
                        ->join('pms_property_settings ps', 'ps.branch_id = b.id', 'left')
                        ->where('b.deleted_at', null)
                        ->orderBy('b.is_main', 'DESC')
                        ->orderBy('b.name', 'ASC')
                        ->get()->getResultArray();
    }

    /**
     * Cek apakah pengaturan `auto_dirty_on_checkout` aktif untuk cabang tertentu.
     * Fallback ke cabang utama (is_main=1) lalu baris pertama; default true jika belum ada setting.
     */
    public function isAutoDirtyOnCheckout(?int $branchId = null): bool
    {
        $row = null;

        if ($branchId !== null && $branchId > 0) {
            $row = $this->db->table('pms_property_settings')
                ->select('auto_dirty_on_checkout')
                ->where('branch_id', $branchId)
                ->get()
                ->getRowArray();
        }

        if (! $row) {
            $row = $this->db->table('pms_property_settings ps')
                ->select('ps.auto_dirty_on_checkout')
                ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
                ->where('b.deleted_at', null)
                ->orderBy('b.is_main', 'DESC')
                ->orderBy('ps.id', 'ASC')
                ->limit(1)
                ->get()
                ->getRowArray();
        }

        if (! $row || ! array_key_exists('auto_dirty_on_checkout', $row)) {
            return true;
        }

        return (int) $row['auto_dirty_on_checkout'] === 1;
    }

    /**
     * Pastikan 1 cabang memiliki row default di pms_property_settings.
     */
    public function ensureForBranch(int $branchId, string $branchCode = ''): void
    {
        if ($this->where('branch_id', $branchId)->countAllResults() === 0) {
            $prefix = $branchCode !== '' ? 'INV-' . strtoupper(preg_replace('/[^A-Z0-9]/', '', $branchCode)) . '/' : 'INV/';
            $this->insert([
                'branch_id'                => $branchId,
                'business_date'            => date('Y-m-d'),
                'check_in_time'            => '14:00:00',
                'check_out_time'           => '12:00:00',
                'late_checkout_grace_mins' => 60,
                'night_audit_time'         => '23:59:00',
                'auto_night_audit'         => 0,
                'require_deposit'          => 0,
                'min_deposit_percent'      => 0.00,
                'allow_overbooking'        => 0,
                'auto_dirty_on_checkout'   => 1,
                'currency_code'            => 'IDR',
                'invoice_prefix'           => substr($prefix, 0, 20),
                'global_tax_inclusive'     => 0,
            ]);
        }
    }
}
