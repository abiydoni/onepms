<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\JournalEntryModel;

class LedgerReportController extends BaseController
{
    /** GET /accounting/journal-entry */
    public function journalEntry()
    {
        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('deleted_at', null)->where('is_active', 1)->where('is_header', 0)
            ->orderBy('code', 'ASC')->get()->getResultArray();

        return view('accounting/journal_entry', array_merge($this->viewData, [
            'title'        => pms_t('Input Jurnal Manual', 'Manual Journal Entry'),
            'coas'         => $coas,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/journal-entry/store */
    public function storeJournal()
    {
        $auditDate = (string) ($this->request->getPost('audit_date') ?: $this->getBusinessDate());
        $memo      = trim((string) $this->request->getPost('description')) ?: pms_t('Jurnal Manual', 'Manual Journal');
        $coaIds    = (array) $this->request->getPost('coa_id');
        $debits    = (array) $this->request->getPost('debit');
        $credits   = (array) $this->request->getPost('credit');
        $status    = $this->request->getPost('post_now') === '1' ? JournalEntryModel::STATUS_POSTED : JournalEntryModel::STATUS_DRAFT;

        $lines    = [];
        $sumDr    = 0.0;
        $sumCr    = 0.0;
        $now      = date('Y-m-d H:i:s');
        $uid      = session('pms_user_id') ?: null;
        $batchRef = (int) date('ymdHis');

        foreach ($coaIds as $idx => $cid) {
            $cid = (int) $cid;
            $dr  = max(0, (float) ($debits[$idx] ?? 0));
            $cr  = max(0, (float) ($credits[$idx] ?? 0));
            if ($cid <= 0 || ($dr <= 0 && $cr <= 0)) {
                continue;
            }
            $sumDr += $dr;
            $sumCr += $cr;
            $lines[] = [
                'audit_date'     => $auditDate,
                'coa_id'         => $cid,
                'reference_id'   => $batchRef,
                'reference_type' => 'MANUAL',
                'description'    => $memo,
                'debit'          => $dr,
                'credit'         => $cr,
                'status'         => $status,
                'posted_at'      => $status === 'POSTED' ? $now : null,
                'posted_by'      => $status === 'POSTED' ? $uid : null,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        if (count($lines) < 2) {
            return redirect()->back()->with('error', pms_t('Minimal 2 baris jurnal (Debit & Kredit) harus diisi.', 'At least 2 journal lines (Debit & Credit) are required.'));
        }
        if (abs($sumDr - $sumCr) > 0.01) {
            return redirect()->back()->with('error', pms_t(
                'Jurnal tidak seimbang! Total Debit (' . number_format($sumDr, 0) . ') != Total Kredit (' . number_format($sumCr, 0) . ').',
                'Journal is not balanced! Total Debit (' . number_format($sumDr, 0) . ') != Total Credit (' . number_format($sumCr, 0) . ').'
            ));
        }

        \Config\Database::connect()->table('pms_journal_entries')->insertBatch($lines);

        return redirect()->to($status === 'POSTED' ? 'accounting/journal-list' : 'accounting/journal-approve')
            ->with('success', pms_t(
                'Jurnal manual (' . count($lines) . ' baris) berhasil disimpan dengan status ' . $status . '.',
                'Manual journal (' . count($lines) . ' lines) saved with status ' . $status . '.'
            ));
    }

    /** GET /accounting/journal-approve */
    public function journalApprove()
    {
        $db     = \Config\Database::connect();
        $drafts = $db->table('pms_journal_entries j')
            ->select('j.*, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->where('j.status', 'DRAFT')
            ->orderBy('j.audit_date', 'DESC')->orderBy('j.id', 'DESC')
            ->limit(120)->get()->getResultArray();

        return view('accounting/journal_approve', array_merge($this->viewData, [
            'title'  => pms_t('Persetujuan Jurnal (Journal Approval)', 'Journal Approval'),
            'drafts' => $drafts,
        ]));
    }

    /** POST /accounting/journal-approve/update/(:num) */
    public function approveJournal(int $id)
    {
        $action = strtoupper((string) ($this->request->getPost('action') ?: 'POST'));
        $status = $action === 'VOID' ? JournalEntryModel::STATUS_VOIDED : JournalEntryModel::STATUS_POSTED;

        \Config\Database::connect()->table('pms_journal_entries')->where('id', $id)->update([
            'status'     => $status,
            'posted_at'  => $status === 'POSTED' ? date('Y-m-d H:i:s') : null,
            'posted_by'  => session('pms_user_id') ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/journal-approve')->with('success', pms_t("Baris jurnal #{$id} diubah ke {$status}.", "Journal line #{$id} updated to {$status}."));
    }

    /** POST /accounting/journal-approve/bulk-update — Approve semua DRAFT sekaligus */
    public function approveAllDrafts()
    {
        \Config\Database::connect()->table('pms_journal_entries')->where('status', 'DRAFT')->update([
            'status'     => JournalEntryModel::STATUS_POSTED,
            'posted_at'  => date('Y-m-d H:i:s'),
            'posted_by'  => session('pms_user_id') ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/journal-approve')->with('success', pms_t('Seluruh jurnal DRAFT berhasil diposting (POSTED).', 'All DRAFT journals have been posted (POSTED).'));
    }

    /** GET /accounting/general-ledger */
    public function generalLedger()
    {
        $db    = \Config\Database::connect();
        $coaId = (int) ($this->request->getGet('coa_id') ?: 0);
        $from  = trim((string) ($this->request->getGet('from') ?: date('Y-m-01', strtotime($this->getBusinessDate()))));
        $to    = trim((string) ($this->request->getGet('to') ?: $this->getBusinessDate()));

        $coas = $db->table('pms_coa')->where('deleted_at', null)->where('is_active', 1)->orderBy('code', 'ASC')->get()->getResultArray();

        $builder = $db->table('pms_journal_entries j')
            ->select('j.*, c.code AS coa_code, c.name AS coa_name, c.normal_balance')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->where('j.status !=', 'VOIDED')
            ->where('j.audit_date >=', $from)
            ->where('j.audit_date <=', $to);

        if ($coaId > 0) {
            $builder->where('j.coa_id', $coaId);
        }

        $entries = $builder->orderBy('j.audit_date', 'ASC')->orderBy('j.id', 'ASC')->limit(300)->get()->getResultArray();

        return view('accounting/general_ledger', array_merge($this->viewData, [
            'title'   => pms_t('Buku Besar Umum (General Ledger)', 'General Ledger'),
            'coas'    => $coas,
            'entries' => $entries,
            'filters' => ['coa_id' => $coaId, 'from' => $from, 'to' => $to],
        ]));
    }

    /** GET /accounting/trial-balance */
    public function trialBalance()
    {
        $db   = \Config\Database::connect();
        $from = trim((string) ($this->request->getGet('from') ?: date('Y-m-01', strtotime($this->getBusinessDate()))));
        $to   = trim((string) ($this->request->getGet('to') ?: $this->getBusinessDate()));

        $rows = $db->query(
            "SELECT c.id, c.code, c.name, c.category, c.normal_balance,
                    COALESCE(SUM(j.debit), 0) AS total_debit,
                    COALESCE(SUM(j.credit), 0) AS total_credit
             FROM pms_coa c
             JOIN pms_journal_entries j ON j.coa_id = c.id AND j.status != 'VOIDED' AND j.audit_date BETWEEN ? AND ?
             WHERE c.deleted_at IS NULL
             GROUP BY c.id, c.code, c.name, c.category, c.normal_balance
             ORDER BY c.code ASC",
            [$from, $to]
        )->getResultArray();

        return view('accounting/trial_balance', array_merge($this->viewData, [
            'title' => pms_t('Neraca Saldo (Trial Balance)', 'Trial Balance'),
            'rows'  => $rows,
            'from'  => $from,
            'to'    => $to,
        ]));
    }

    /** GET /accounting/income-statement */
    public function incomeStatement()
    {
        $db   = \Config\Database::connect();
        $from = trim((string) ($this->request->getGet('from') ?: date('Y-m-01', strtotime($this->getBusinessDate()))));
        $to   = trim((string) ($this->request->getGet('to') ?: $this->getBusinessDate()));

        $rows = $db->query(
            "SELECT c.code, c.name, c.category,
                    COALESCE(SUM(j.debit), 0) AS total_debit,
                    COALESCE(SUM(j.credit), 0) AS total_credit
             FROM pms_coa c
             JOIN pms_journal_entries j ON j.coa_id = c.id AND j.status != 'VOIDED' AND j.audit_date BETWEEN ? AND ?
             WHERE c.deleted_at IS NULL AND c.category IN ('REVENUE', 'EXPENSE')
             GROUP BY c.id, c.code, c.name, c.category
             ORDER BY c.category DESC, c.code ASC",
            [$from, $to]
        )->getResultArray();

        $revenues = [];
        $expenses = [];
        $totRev   = 0.0;
        $totExp   = 0.0;
        foreach ($rows as $r) {
            if ($r['category'] === 'REVENUE') {
                $amt        = (float) $r['total_credit'] - (float) $r['total_debit'];
                $r['amt']   = $amt;
                $revenues[] = $r;
                $totRev    += $amt;
            } else {
                $amt        = (float) $r['total_debit'] - (float) $r['total_credit'];
                $r['amt']   = $amt;
                $expenses[] = $r;
                $totExp    += $amt;
            }
        }

        return view('accounting/income_statement', array_merge($this->viewData, [
            'title'     => pms_t('Laporan Laba Rugi (Income Statement)', 'Income Statement'),
            'revenues'  => $revenues,
            'expenses'  => $expenses,
            'totRev'    => $totRev,
            'totExp'    => $totExp,
            'netIncome' => $totRev - $totExp,
            'from'      => $from,
            'to'        => $to,
        ]));
    }

    /** GET /accounting/balance-sheet */
    public function balanceSheet()
    {
        $db   = \Config\Database::connect();
        $asOf = trim((string) ($this->request->getGet('as_of') ?: $this->getBusinessDate()));

        $rows = $db->query(
            "SELECT c.code, c.name, c.category,
                    COALESCE(SUM(j.debit), 0) AS total_debit,
                    COALESCE(SUM(j.credit), 0) AS total_credit
             FROM pms_coa c
             JOIN pms_journal_entries j ON j.coa_id = c.id AND j.status != 'VOIDED' AND j.audit_date <= ?
             WHERE c.deleted_at IS NULL
             GROUP BY c.id, c.code, c.name, c.category
             ORDER BY c.code ASC",
            [$asOf]
        )->getResultArray();

        $assets = [];
        $liab   = [];
        $equity = [];
        $totA   = 0.0;
        $totL   = 0.0;
        $totE   = 0.0;
        $curInc = 0.0;

        foreach ($rows as $r) {
            $dr = (float) $r['total_debit'];
            $cr = (float) $r['total_credit'];
            if ($r['category'] === 'ASSET') {
                $r['amt'] = $dr - $cr;
                $assets[] = $r;
                $totA    += $r['amt'];
            } elseif ($r['category'] === 'LIABILITY') {
                $r['amt'] = $cr - $dr;
                $liab[]   = $r;
                $totL    += $r['amt'];
            } elseif ($r['category'] === 'EQUITY') {
                $r['amt'] = $cr - $dr;
                $equity[] = $r;
                $totE    += $r['amt'];
            } elseif ($r['category'] === 'REVENUE') {
                $curInc += ($cr - $dr);
            } elseif ($r['category'] === 'EXPENSE') {
                $curInc -= ($dr - $cr);
            }
        }

        return view('accounting/balance_sheet', array_merge($this->viewData, [
            'title'  => pms_t('Neraca (Balance Sheet)', 'Balance Sheet'),
            'asOf'   => $asOf,
            'assets' => $assets,
            'liab'   => $liab,
            'equity' => $equity,
            'totA'   => $totA,
            'totL'   => $totL,
            'totE'   => $totE,
            'curInc' => $curInc,
        ]));
    }

    /** GET /accounting/cash-flow */
    public function cashFlow()
    {
        $db   = \Config\Database::connect();
        $from = trim((string) ($this->request->getGet('from') ?: date('Y-m-01', strtotime($this->getBusinessDate()))));
        $to   = trim((string) ($this->request->getGet('to') ?: $this->getBusinessDate()));

        $rows = $db->query(
            "SELECT j.audit_date, j.reference_type, j.description, j.debit, j.credit, c.code AS coa_code, c.name AS coa_name
             FROM pms_journal_entries j
             JOIN pms_coa c ON c.id = j.coa_id
             WHERE j.status != 'VOIDED' AND j.audit_date BETWEEN ? AND ?
               AND (c.is_cash_flow = 1 OR c.code LIKE '111%' OR c.code LIKE '112%' OR c.name LIKE '%Cash%' OR c.name LIKE '%Kas%' OR c.name LIKE '%Bank%')
             ORDER BY j.audit_date ASC, j.id ASC",
            [$from, $to]
        )->getResultArray();

        $inflow  = array_sum(array_map(fn($r) => (float) $r['debit'], $rows));
        $outflow = array_sum(array_map(fn($r) => (float) $r['credit'], $rows));

        return view('accounting/cash_flow', array_merge($this->viewData, [
            'title'   => pms_t('Laporan Arus Kas (Cash Flow)', 'Cash Flow Statement'),
            'rows'    => $rows,
            'inflow'  => $inflow,
            'outflow' => $outflow,
            'netCash' => $inflow - $outflow,
            'from'    => $from,
            'to'      => $to,
        ]));
    }
}
