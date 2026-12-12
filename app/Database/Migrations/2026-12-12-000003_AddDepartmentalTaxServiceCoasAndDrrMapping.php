<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDepartmentalTaxServiceCoasAndDrrMapping extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // Resolve Current Liabilities group_id dynamically from existing 21010 or 21020 row
        $refRow  = $this->db->table('pms_coa')->whereIn('code', ['21010', '21020'])->get()->getRowArray();
        $groupId = ! empty($refRow['group_id']) ? (int) $refRow['group_id'] : null;

        $newCoas = [
            [
                'code'        => '21013',
                'name'        => 'Tax Payable (PB1) - OOD / MOD',
                'name_id'     => 'Hutang Pajak (PB1) — OOD / MOD',
                'name_en'     => 'Tax Payable (PB1) - OOD / MOD',
                'description' => 'Hutang Pajak (PB1) dari departemen operasi lainnya (Laundry / OOD / MOD).',
            ],
            [
                'code'        => '21014',
                'name'        => 'Tax Payable (PB1) - Miscellaneous',
                'name_id'     => 'Hutang Pajak (PB1) — Lain-lain',
                'name_en'     => 'Tax Payable (PB1) - Miscellaneous',
                'description' => 'Hutang Pajak (PB1) dari pendapatan lain-lain (Spa, Business Center, Misc).',
            ],
            [
                'code'        => '21022',
                'name'        => 'Service Charge Payable - OOD / MOD',
                'name_id'     => 'Hutang Service Charge — OOD / MOD',
                'name_en'     => 'Service Charge Payable - OOD / MOD',
                'description' => 'Hutang pembagian Service Charge dari departemen operasi lainnya (Laundry / OOD / MOD).',
            ],
            [
                'code'        => '21023',
                'name'        => 'Service Charge Payable - Miscellaneous',
                'name_id'     => 'Hutang Service Charge — Lain-lain',
                'name_en'     => 'Service Charge Payable - Miscellaneous',
                'description' => 'Hutang pembagian Service Charge dari pendapatan lain-lain (Spa, Business Center, Misc).',
            ],
        ];

        foreach ($newCoas as $coa) {
            $exists = $this->db->table('pms_coa')->where('code', $coa['code'])->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $this->db->table('pms_coa')->insert([
                'group_id'       => $groupId,
                'parent_id'      => null,
                'code'           => $coa['code'],
                'name'           => $coa['name'],
                'name_id'        => $coa['name_id'],
                'name_en'        => $coa['name_en'],
                'category'       => 'LIABILITY',
                'account_level'  => 3,
                'is_header'      => 0,
                'normal_balance' => 'CREDIT',
                'usali_schedule' => 'Balance Sheet — Current Liabilities',
                'department_code'=> 'BS',
                'report_type'    => 'BALANCE_SHEET',
                'is_cash_flow'   => 0,
                'is_system'      => 1,
                'description'    => $coa['description'],
                'is_active'      => 1,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }

        // Update DRR Liabilities mapping so OOD & MISC Service/Tax read directly from GL COA accounts (same as Room & F&B)
        $drrUpdates = [
            'SVC_OOD'  => ['source_type' => 'COA_ACCOUNT', 'source_codes' => '21022'],
            'SVC_MISC' => ['source_type' => 'COA_ACCOUNT', 'source_codes' => '21023'],
            'TAX_OOD'  => ['source_type' => 'COA_ACCOUNT', 'source_codes' => '21013'],
            'TAX_MISC' => ['source_type' => 'COA_ACCOUNT', 'source_codes' => '21014'],
        ];
        foreach ($drrUpdates as $drrCode => $upd) {
            $this->db->table('pms_drr_items')
                ->where('code', $drrCode)
                ->update(array_merge($upd, ['updated_at' => $now]));
        }
    }

    public function down()
    {
        $this->db->table('pms_drr_items')->where('code', 'SVC_OOD')->update(['source_type' => 'SERVICE_DEPT', 'source_codes' => 'OOD']);
        $this->db->table('pms_drr_items')->where('code', 'SVC_MISC')->update(['source_type' => 'SERVICE_DEPT', 'source_codes' => 'MISC']);
        $this->db->table('pms_drr_items')->where('code', 'TAX_OOD')->update(['source_type' => 'TAX_DEPT', 'source_codes' => 'OOD']);
        $this->db->table('pms_drr_items')->where('code', 'TAX_MISC')->update(['source_type' => 'TAX_DEPT', 'source_codes' => 'MISC']);
        $this->db->table('pms_coa')->whereIn('code', ['21013', '21014', '21022', '21023'])->delete();
    }
}
