<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\JournalEntryModel;

class CashierAuditController extends BaseController
{
    /** GET /accounting/daily-remittance */
    public function dailyRemittance()
    {
        $db   = \Config\Database::connect();
        $date = trim((string) ($this->request->getGet('date') ?: $this->getBusinessDate()));

        $foCollected = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL AND DATE(payment_date) = ?",
            [$date]
        )->getRowArray()['total'] ?? 0);

        $fnbCollected = (float) ($db->query(
            "SELECT COALESCE(SUM(cash_actual), 0) AS total FROM pms_fnb_shift_closings WHERE deleted_at IS NULL AND business_date = ?",
            [$date]
        )->getRowArray()['total'] ?? 0);

        $remittances = $db->table('pms_acct_remittances')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();

        return view('accounting/cashier/daily_remittance', array_merge($this->viewData, [
            'title'        => pms_t('Setoran Kasir Harian (Daily Remittance)', 'Daily Cashier Remittance'),
            'date'         => $date,
            'foCollected'  => $foCollected,
            'fnbCollected' => $fnbCollected,
            'remittances'  => $remittances,
        ]));
    }

    /** POST /accounting/daily-remittance/store */
    public function storeRemittance()
    {
        $db       = \Config\Database::connect();
        $expected = max(0, (float) $this->request->getPost('expected_amount'));
        $actual   = max(0, (float) $this->request->getPost('actual_amount'));
        $remitNo  = 'REM-' . date('Ymd') . '-' . str_pad((string) ($db->table('pms_acct_remittances')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);

        $db->table('pms_acct_remittances')->insert([
            'remit_no'        => $remitNo,
            'remit_date'      => (string) ($this->request->getPost('remit_date') ?: $this->getBusinessDate()),
            'source_desk'     => (string) ($this->request->getPost('source_desk') ?: 'FRONT_OFFICE'),
            'cashier_name'    => trim((string) $this->request->getPost('cashier_name')) ?: (session('pms_user_name') ?: 'Cashier'),
            'expected_amount' => $expected,
            'actual_amount'   => $actual,
            'variance'        => round($actual - $expected, 2),
            'status'          => 'VERIFIED',
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'      => session('pms_user_id') ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/daily-remittance')->with('success', pms_t("Setoran kasir {$remitNo} berhasil diverifikasi.", "Cashier remittance {$remitNo} verified successfully."));
    }

    /** GET /accounting/petty-cash */
    public function pettyCash()
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('pms_acct_petty_cash pc')
            ->select('pc.*, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_coa c', 'c.id = pc.coa_id', 'left')
            ->orderBy('pc.id', 'DESC')->limit(80)->get()->getResultArray();

        $balance = 0.0;
        foreach ($rows as $r) {
            $balance += ($r['trx_type'] === 'TOPUP') ? (float) $r['amount'] : -(float) $r['amount'];
        }

        $coas = $db->table('pms_coa')->where('deleted_at', null)->where('is_active', 1)->where('category', 'EXPENSE')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('accounting/cashier/petty_cash', array_merge($this->viewData, [
            'title'        => pms_t('Kas Kecil (Petty Cash)', 'Petty Cash'),
            'rows'         => $rows,
            'balance'      => $balance,
            'coas'         => $coas,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/petty-cash/store */
    public function storePettyCash()
    {
        $db   = \Config\Database::connect();
        $desc = trim((string) $this->request->getPost('description'));
        $amt  = max(0, (float) $this->request->getPost('amount'));
        if ($desc === '' || $amt <= 0) {
            return redirect()->back()->with('error', pms_t('Keterangan dan nominal wajib diisi.', 'Description and amount are required.'));
        }

        $type  = (string) ($this->request->getPost('trx_type') ?: 'EXPENSE');
        $date  = (string) ($this->request->getPost('trx_date') ?: $this->getBusinessDate());
        $coaId = trim((string) $this->request->getPost('coa_id'));
        $vNo   = 'PC-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_petty_cash')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);

        $db->table('pms_acct_petty_cash')->insert([
            'voucher_no'  => $vNo,
            'trx_date'    => $date,
            'trx_type'    => $type,
            'coa_id'      => $coaId !== '' ? (int) $coaId : null,
            'description' => $desc,
            'amount'      => $amt,
            'recipient'   => trim((string) $this->request->getPost('recipient')) ?: null,
            'created_by'  => session('pms_user_id') ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $pcId = (int) $db->insertID();

        if ($type === 'EXPENSE') {
            $expCoa  = ($coaId !== '' ? (int) $coaId : null) ?: JournalEntryModel::resolveCoaId(['6100', '5100', '6000']);
            $cashCoa = JournalEntryModel::resolveCoaId(['1110', '1100']);
            if ($expCoa && $cashCoa) {
                $now = date('Y-m-d H:i:s');
                $uid = session('pms_user_id') ?: null;
                $db->table('pms_journal_entries')->insertBatch([
                    ['audit_date' => $date, 'coa_id' => $expCoa, 'reference_id' => $pcId, 'reference_type' => 'PETTY_CASH', 'description' => "Petty Cash {$vNo}: {$desc}", 'debit' => $amt, 'credit' => 0, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
                    ['audit_date' => $date, 'coa_id' => $cashCoa, 'reference_id' => $pcId, 'reference_type' => 'PETTY_CASH', 'description' => "Kas Kecil {$vNo}", 'debit' => 0, 'credit' => $amt, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
                ]);
            }
        }

        return redirect()->to('accounting/petty-cash')->with('success', pms_t("Transaksi kas kecil {$vNo} dicatat.", "Petty cash transaction {$vNo} recorded."));
    }

    /** GET /accounting/bank-reconciliation */
    public function bankReconciliation()
    {
        $db    = \Config\Database::connect();
        $banks = (new BankAccountModel())->where('is_active', 1)->findAll();

        $recons = $db->table('pms_acct_bank_recons r')
            ->select('r.*, b.bank_name, b.account_number')
            ->join('pms_bank_accounts b', 'b.id = r.bank_account_id', 'left')
            ->orderBy('r.statement_date', 'DESC')->limit(40)->get()->getResultArray();

        return view('accounting/cashier/bank_reconciliation', array_merge($this->viewData, [
            'title'        => pms_t('Rekonsiliasi Bank', 'Bank Reconciliation'),
            'banks'        => $banks,
            'recons'       => $recons,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/bank-reconciliation/store */
    public function storeRecon()
    {
        $bankId = (int) $this->request->getPost('bank_account_id');
        if ($bankId <= 0) {
            return redirect()->back()->with('error', pms_t('Rekening bank wajib dipilih.', 'Please select a bank account.'));
        }

        $book = (float) $this->request->getPost('book_balance');
        $stmt = (float) $this->request->getPost('statement_balance');
        $diff = round($stmt - $book, 2);

        \Config\Database::connect()->table('pms_acct_bank_recons')->insert([
            'bank_account_id'   => $bankId,
            'statement_date'    => (string) ($this->request->getPost('statement_date') ?: $this->getBusinessDate()),
            'book_balance'      => $book,
            'statement_balance' => $stmt,
            'difference'        => $diff,
            'status'            => abs($diff) < 0.01 ? 'MATCHED' : 'UNMATCHED',
            'notes'             => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'        => session('pms_user_id') ?: null,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/bank-reconciliation')->with('success', pms_t('Rekonsiliasi bank berhasil disimpan.', 'Bank reconciliation saved successfully.'));
    }

    /** GET /accounting/daily-revenue */
    public function dailyRevenue()
    {
        $db   = \Config\Database::connect();
        $date = trim((string) ($this->request->getGet('date') ?: $this->getBusinessDate()));

        $folioTotal = (float) ($db->query("SELECT COALESCE(SUM(total_amount), 0) AS t FROM pms_folios WHERE deleted_at IS NULL AND DATE(created_at) = ?", [$date])->getRowArray()['t'] ?? 0);
        $fnbTotal   = (float) ($db->query("SELECT COALESCE(SUM(total_amount), 0) AS t FROM pms_fnb_orders WHERE deleted_at IS NULL AND payment_status = 'PAID' AND DATE(order_date) = ?", [$date])->getRowArray()['t'] ?? 0);
        $payTotal   = (float) ($db->query("SELECT COALESCE(SUM(amount), 0) AS t FROM pms_payments WHERE deleted_at IS NULL AND DATE(payment_date) = ?", [$date])->getRowArray()['t'] ?? 0);
        $bnqTotal   = $db->tableExists('pms_sales_banquet_bookings')
            ? (float) ($db->query("SELECT COALESCE(SUM(total_amount), 0) AS t FROM pms_sales_banquet_bookings WHERE deleted_at IS NULL AND status IN ('CONFIRMED','COMPLETED') AND event_date = ?", [$date])->getRowArray()['t'] ?? 0)
            : 0.0;

        $byCoa = $db->query(
            "SELECT c.code, c.name, COALESCE(SUM(j.credit - j.debit), 0) AS net_rev
             FROM pms_journal_entries j
             JOIN pms_coa c ON c.id = j.coa_id
             WHERE j.status != 'VOIDED' AND j.audit_date = ? AND c.category = 'REVENUE'
             GROUP BY c.id, c.code, c.name
             ORDER BY c.code ASC",
            [$date]
        )->getResultArray();

        return view('accounting/income_audit/daily_revenue', array_merge($this->viewData, [
            'title'      => pms_t('Ringkasan Revenue Harian', 'Daily Revenue Summary'),
            'date'       => $date,
            'folioTotal' => $folioTotal,
            'fnbTotal'   => $fnbTotal,
            'payTotal'   => $payTotal,
            'bnqTotal'   => $bnqTotal,
            'byCoa'      => $byCoa,
        ]));
    }

    /** GET /accounting/rebate-allowance — Terhubung langsung ke Front Office Rebates (pms_folio_rebate_requests) */
    public function rebateAllowance()
    {
        $db      = \Config\Database::connect();
        $rebates = $db->table('pms_folio_rebate_requests rr')
            ->select('rr.*, r.booking_code, rm.room_number, u.full_name AS requester_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_users u', 'u.id = rr.requested_by', 'left')
            ->where('rr.deleted_at', null)
            ->orderBy('rr.id', 'DESC')->limit(80)->get()->getResultArray();

        $totalRebate = array_sum(array_map(fn($x) => (float) $x['rebate_amount'], $rebates));

        return view('accounting/income_audit/rebate_allowance', array_merge($this->viewData, [
            'title'       => pms_t('Audit Rebate & Allowance', 'Rebate & Allowance Audit'),
            'rebates'     => $rebates,
            'totalRebate' => $totalRebate,
        ]));
    }
}
