<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\JournalEntryModel;
use App\Models\COAModel;

class IncomeAuditController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $date = trim((string) ($this->request->getGet('date') ?? '')) ?: $this->getBusinessDate();

        // Fetch Journals aggregated by COA for the selected date
        $journals = $db->table('pms_journal_entries')
            ->select('pms_coa.code, pms_coa.name, pms_coa.category, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->join('pms_coa', 'pms_coa.id = pms_journal_entries.coa_id')
            ->where('audit_date', $date)
            ->groupBy('pms_journal_entries.coa_id')
            ->get()->getResultArray();

        // Organize data into sections as per user's screenshots
        $report = [
            'room_revenue' => [],
            'food_revenue' => [],
            'bev_revenue' => [],
            'other_revenue' => [],
            'liabilities' => [],
            'payments_cash' => [],
            'payments_credit' => [],
        ];

        foreach ($journals as $j) {
            $code = $j['code'];
            
            // Logic based on COA prefixing
            if (strpos($code, '4101') === 0) $report['room_revenue'][] = $j;
            elseif (strpos($code, '4201') === 0) $report['food_revenue'][] = $j;
            elseif (strpos($code, '4202') === 0) $report['bev_revenue'][] = $j;
            elseif (strpos($code, '4301') === 0) $report['other_revenue'][] = $j;
            elseif (strpos($code, '210') === 0 || strpos($code, '211') === 0) $report['liabilities'][] = $j;
            elseif (strpos($code, '1101') === 0) $report['payments_cash'][] = $j;
            elseif (strpos($code, '1103') === 0 || strpos($code, '1104') === 0) $report['payments_credit'][] = $j;
        }

        $data = [
            'title' => pms_t('Laporan Income Audit', 'Income Audit Report'),
            'report' => $report,
            'date' => $date
        ];

        return view('accounting/income_audit/index', array_merge($this->viewData, $data));
    }
}
