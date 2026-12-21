<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\JournalEntryModel;

class LedgerReportController extends BaseController
{
    /** GET /accounting/journal-entry — Daftar / List Jurnal Manual (Header) */
    public function journalEntry()
    {
        $db     = \Config\Database::connect();
        $status = strtoupper(trim((string) ($this->request->getGet('status') ?: '')));
        $q      = trim((string) ($this->request->getGet('q') ?: ''));

        $journals = [];
        $kpi      = ['total' => 0, 'draft' => 0, 'posted' => 0, 'posted_amount' => 0.0];

        if ($db->tableExists('pms_acct_manual_journals')) {
            $all = $db->table('pms_acct_manual_journals')
                ->where('deleted_at', null)
                ->get()->getResultArray();
            foreach ($all as $row) {
                $kpi['total']++;
                if ($row['status'] === 'DRAFT') {
                    $kpi['draft']++;
                } elseif ($row['status'] === 'POSTED') {
                    $kpi['posted']++;
                    $kpi['posted_amount'] += (float) ($row['total_debit'] ?? 0);
                }
            }

            $qb = $db->table('pms_acct_manual_journals mj')
                ->select('mj.*, u.full_name AS creator_name')
                ->join('pms_users u', 'u.id = mj.created_by', 'left')
                ->where('mj.deleted_at', null);

            if (in_array($status, ['DRAFT', 'POSTED', 'VOIDED'], true)) {
                $qb->where('mj.status', $status);
            }
            if ($q !== '') {
                $qb->groupStart()
                    ->like('mj.journal_no', $q)
                    ->orLike('mj.name', $q)
                    ->orLike('mj.notes', $q)
                    ->groupEnd();
            }

            $journals = $qb->orderBy('mj.journal_date', 'DESC')->orderBy('mj.id', 'DESC')
                ->limit(150)->get()->getResultArray();
        }

        return view('accounting/journal_entry', array_merge($this->viewData, [
            'title'        => pms_t('Daftar Jurnal Manual', 'Manual Journal Entries'),
            'journals'     => $journals,
            'kpi'          => $kpi,
            'filters'      => ['status' => $status, 'q' => $q],
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/journal-entry/store — Buat Header / Nama Jurnal Manual baru */
    public function storeJournalHeader()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama jurnal wajib diisi.', 'Journal name is required.'));
        }

        $date  = trim((string) ($this->request->getPost('journal_date') ?: $this->getBusinessDate()));
        $notes = trim((string) $this->request->getPost('notes')) ?: null;
        $db    = \Config\Database::connect();
        $now   = date('Y-m-d H:i:s');
        $uid   = session('pms_user_id') ?: null;

        $prefix = 'MJ-' . date('Ym', strtotime($date)) . '-';
        $count  = (int) $db->table('pms_acct_manual_journals')->like('journal_no', $prefix, 'after')->countAllResults() + 1;
        $jNo    = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        while ($db->table('pms_acct_manual_journals')->where('journal_no', $jNo)->countAllResults() > 0) {
            $count++;
            $jNo = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        }

        $db->table('pms_acct_manual_journals')->insert([
            'journal_no'   => $jNo,
            'name'         => $name,
            'journal_date' => $date,
            'notes'        => $notes,
            'total_debit'  => 0,
            'total_credit' => 0,
            'line_count'   => 0,
            'status'       => JournalEntryModel::STATUS_DRAFT,
            'created_by'   => $uid,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $newId = (int) $db->insertID();

        return redirect()->to('accounting/journal-entry/' . $newId)->with('success', pms_t(
            "Jurnal '{$name}' ({$jNo}) berhasil dibuat. Silakan isi baris akun Debit & Kredit di bawah.",
            "Journal '{$name}' ({$jNo}) created. Please add Debit & Credit lines below."
        ));
    }

    /** POST /accounting/journal-entry/update/(:num) — Edit Nama/Tanggal/Catatan Header Jurnal (hanya DRAFT) */
    public function updateJournalHeader(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $journal) {
            return redirect()->to('accounting/journal-entry')->with('error', pms_t('Jurnal tidak ditemukan.', 'Journal not found.'));
        }
        if ($journal['status'] !== 'DRAFT') {
            return redirect()->back()->with('error', pms_t('Hanya jurnal berstatus DRAFT yang dapat diubah.', 'Only DRAFT journals can be edited.'));
        }

        $name  = trim((string) $this->request->getPost('name'));
        $date  = trim((string) ($this->request->getPost('journal_date') ?: $journal['journal_date']));
        $notes = trim((string) $this->request->getPost('notes')) ?: null;
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama jurnal wajib diisi.', 'Journal name is required.'));
        }

        $now = date('Y-m-d H:i:s');
        $db->table('pms_acct_manual_journals')->where('id', $id)->update([
            'name'         => $name,
            'journal_date' => $date,
            'notes'        => $notes,
            'updated_at'   => $now,
        ]);

        // Keep existing DRAFT line audit_date in sync with header journal_date
        $db->table('pms_journal_entries')
            ->where('reference_type', 'MANUAL')
            ->where('reference_id', $id)
            ->where('status', 'DRAFT')
            ->update(['audit_date' => $date, 'updated_at' => $now]);

        return redirect()->back()->with('success', pms_t("Header jurnal '{$name}' diperbarui.", "Journal header '{$name}' updated."));
    }

    /** POST /accounting/journal-entry/delete/(:num) — Hapus Jurnal DRAFT beserta baris-barisnya */
    public function deleteJournalHeader(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $journal) {
            return redirect()->to('accounting/journal-entry')->with('error', pms_t('Jurnal tidak ditemukan.', 'Journal not found.'));
        }
        if ($journal['status'] !== 'DRAFT') {
            return redirect()->back()->with('error', pms_t('Jurnal yang sudah POSTED tidak dapat dihapus (gunakan Void).', 'POSTED journals cannot be deleted (use Void instead).'));
        }

        $db->transStart();
        $db->table('pms_journal_entries')
            ->where('reference_type', 'MANUAL')
            ->where('reference_id', $id)
            ->where('status', 'DRAFT')
            ->delete();
        $db->table('pms_acct_manual_journals')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        return redirect()->to('accounting/journal-entry')->with('success', pms_t(
            "Jurnal '{$journal['name']}' berhasil dihapus.",
            "Journal '{$journal['name']}' deleted."
        ));
    }

    /** GET /accounting/journal-entry/(:num) — Halaman Detail Isi Baris Jurnal Manual */
    public function showJournal(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals mj')
            ->select('mj.*, u.full_name AS creator_name, p.full_name AS poster_name')
            ->join('pms_users u', 'u.id = mj.created_by', 'left')
            ->join('pms_users p', 'p.id = mj.posted_by', 'left')
            ->where('mj.id', $id)
            ->where('mj.deleted_at', null)
            ->get()->getRowArray();

        if (! $journal) {
            return redirect()->to('accounting/journal-entry')->with('error', pms_t('Jurnal tidak ditemukan.', 'Journal not found.'));
        }

        $lines = $db->table('pms_journal_entries j')
            ->select('j.*, c.code AS coa_code, c.name AS coa_name, c.category AS coa_category')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->where('j.reference_type', 'MANUAL')
            ->where('j.reference_id', $id)
            ->orderBy('j.id', 'ASC')
            ->get()->getResultArray();

        // Extract per-line memo suffix cleanly if prefixed with "[MJ-...] Name — "
        $basePrefix = '[' . $journal['journal_no'] . '] ' . $journal['name'];
        foreach ($lines as &$ln) {
            $desc = (string) ($ln['description'] ?? '');
            if (str_starts_with($desc, $basePrefix . ' — ')) {
                $ln['line_memo'] = substr($desc, strlen($basePrefix . ' — '));
            } elseif ($desc === $basePrefix) {
                $ln['line_memo'] = '';
            } else {
                $ln['line_memo'] = $desc;
            }
        }
        unset($ln);

        $coas = $db->table('pms_coa')
            ->where('deleted_at', null)->where('is_active', 1)->where('is_header', 0)
            ->orderBy('code', 'ASC')->get()->getResultArray();

        return view('accounting/journal_entry_show', array_merge($this->viewData, [
            'title'   => $journal['journal_no'] . ' — ' . $journal['name'],
            'journal' => $journal,
            'lines'   => $lines,
            'coas'    => $coas,
        ]));
    }

    /** POST /accounting/journal-entry/(:num)/save-lines — Simpan baris Debit/Kredit untuk Jurnal #id */
    public function saveJournalLines(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $journal) {
            return redirect()->to('accounting/journal-entry')->with('error', pms_t('Jurnal tidak ditemukan.', 'Journal not found.'));
        }
        if ($journal['status'] !== 'DRAFT') {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t('Jurnal sudah dikunci (bukan DRAFT).', 'Journal is locked (not DRAFT).'));
        }

        $coaIds   = (array) $this->request->getPost('coa_id');
        $memos    = (array) $this->request->getPost('line_memo');
        $debits   = (array) $this->request->getPost('debit');
        $credits  = (array) $this->request->getPost('credit');
        $postNow  = (string) $this->request->getPost('submit_action') === 'post';
        $status   = $postNow ? JournalEntryModel::STATUS_POSTED : JournalEntryModel::STATUS_DRAFT;

        $lines      = [];
        $sumDr      = 0.0;
        $sumCr      = 0.0;
        $now        = date('Y-m-d H:i:s');
        $uid        = session('pms_user_id') ?: null;
        $basePrefix = '[' . $journal['journal_no'] . '] ' . $journal['name'];

        foreach ($coaIds as $idx => $cid) {
            $cid = (int) $cid;
            $dr  = max(0, (float) ($debits[$idx] ?? 0));
            $cr  = max(0, (float) ($credits[$idx] ?? 0));
            $lm  = trim((string) ($memos[$idx] ?? ''));
            if ($cid <= 0 || ($dr <= 0 && $cr <= 0)) {
                continue;
            }
            $sumDr += $dr;
            $sumCr += $cr;
            $lines[] = [
                'audit_date'     => $journal['journal_date'],
                'coa_id'         => $cid,
                'reference_id'   => $id,
                'reference_type' => 'MANUAL',
                'description'    => $lm !== '' ? ($basePrefix . ' — ' . $lm) : $basePrefix,
                'debit'          => round($dr, 2),
                'credit'         => round($cr, 2),
                'status'         => $status,
                'posted_at'      => $postNow ? $now : null,
                'posted_by'      => $postNow ? $uid : null,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        if (count($lines) < 2) {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t(
                'Minimal 2 baris jurnal (Debit & Kredit) harus diisi.',
                'At least 2 journal lines (Debit & Credit) are required.'
            ));
        }
        if (abs($sumDr - $sumCr) > 0.01) {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t(
                'Jurnal tidak seimbang! Total Debit (' . number_format($sumDr, 0) . ') != Total Kredit (' . number_format($sumCr, 0) . ').',
                'Journal is not balanced! Total Debit (' . number_format($sumDr, 0) . ') != Total Credit (' . number_format($sumCr, 0) . ').'
            ));
        }

        $db->transStart();
        // Replace existing DRAFT lines for this specific manual journal only
        $db->table('pms_journal_entries')
            ->where('reference_type', 'MANUAL')
            ->where('reference_id', $id)
            ->delete();
        $db->table('pms_journal_entries')->insertBatch($lines);

        $headerUpdate = [
            'total_debit'  => round($sumDr, 2),
            'total_credit' => round($sumCr, 2),
            'line_count'   => count($lines),
            'status'       => $status,
            'updated_at'   => $now,
        ];
        if ($postNow) {
            $headerUpdate['posted_at'] = $now;
            $headerUpdate['posted_by'] = $uid;
        }
        $db->table('pms_acct_manual_journals')->where('id', $id)->update($headerUpdate);
        $db->transComplete();

        return redirect()->to('accounting/journal-entry/' . $id)->with('success', $postNow
            ? pms_t("Jurnal '{$journal['name']}' (" . count($lines) . ' baris) berhasil disimpan & diposting (POSTED).', "Journal '{$journal['name']}' (" . count($lines) . ' lines) saved & posted (POSTED).')
            : pms_t("Baris jurnal '{$journal['name']}' (" . count($lines) . ' baris) berhasil disimpan sebagai DRAFT.', "Journal lines for '{$journal['name']}' (" . count($lines) . ' lines) saved as DRAFT.')
        );
    }

    /** POST /accounting/journal-entry/(:num)/post — Posting jurnal DRAFT yang sudah tersimpan */
    public function postManualJournal(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $journal || $journal['status'] !== 'DRAFT') {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t('Jurnal tidak dapat diposting.', 'Journal cannot be posted.'));
        }
        if ((int) $journal['line_count'] < 2 || abs((float) $journal['total_debit'] - (float) $journal['total_credit']) > 0.01 || (float) $journal['total_debit'] <= 0) {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t('Isi minimal 2 baris yang seimbang terlebih dahulu.', 'Add at least 2 balanced lines first.'));
        }

        $now = date('Y-m-d H:i:s');
        $uid = session('pms_user_id') ?: null;
        $db->transStart();
        $db->table('pms_journal_entries')
            ->where('reference_type', 'MANUAL')->where('reference_id', $id)->where('status', 'DRAFT')
            ->update(['status' => JournalEntryModel::STATUS_POSTED, 'posted_at' => $now, 'posted_by' => $uid, 'updated_at' => $now]);
        $db->table('pms_acct_manual_journals')->where('id', $id)
            ->update(['status' => JournalEntryModel::STATUS_POSTED, 'posted_at' => $now, 'posted_by' => $uid, 'updated_at' => $now]);
        $db->transComplete();

        return redirect()->to('accounting/journal-entry/' . $id)->with('success', pms_t("Jurnal '{$journal['name']}' berhasil diposting ke Buku Besar.", "Journal '{$journal['name']}' posted to General Ledger."));
    }

    /** POST /accounting/journal-entry/(:num)/void — Void Jurnal Manual beserta semua barisnya */
    public function voidManualJournal(int $id)
    {
        $db      = \Config\Database::connect();
        $journal = $db->table('pms_acct_manual_journals')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $journal || $journal['status'] === 'VOIDED') {
            return redirect()->to('accounting/journal-entry/' . $id)->with('error', pms_t('Jurnal tidak valid untuk di-void.', 'Journal cannot be voided.'));
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('pms_journal_entries')
            ->where('reference_type', 'MANUAL')->where('reference_id', $id)
            ->update(['status' => JournalEntryModel::STATUS_VOIDED, 'updated_at' => $now]);
        $db->table('pms_acct_manual_journals')->where('id', $id)
            ->update(['status' => JournalEntryModel::STATUS_VOIDED, 'updated_at' => $now]);
        $db->transComplete();

        return redirect()->to('accounting/journal-entry/' . $id)->with('success', pms_t("Jurnal '{$journal['name']}' telah di-VOID.", "Journal '{$journal['name']}' has been VOIDED."));
    }

    /** Sync manual journal header status when lines are approved/voided from Journal Approval screen */
    private function syncManualJournalHeaderStatus(int $manualJournalId): void
    {
        $db = \Config\Database::connect();
        if ($manualJournalId <= 0 || ! $db->tableExists('pms_acct_manual_journals')) {
            return;
        }
        $rows = $db->table('pms_journal_entries')
            ->select('status')
            ->where('reference_type', 'MANUAL')
            ->where('reference_id', $manualJournalId)
            ->get()->getResultArray();
        if (empty($rows)) {
            return;
        }
        $statuses = array_unique(array_column($rows, 'status'));
        $now      = date('Y-m-d H:i:s');
        if ($statuses === ['POSTED']) {
            $db->table('pms_acct_manual_journals')->where('id', $manualJournalId)->update([
                'status'     => JournalEntryModel::STATUS_POSTED,
                'posted_at'  => $now,
                'posted_by'  => session('pms_user_id') ?: null,
                'updated_at' => $now,
            ]);
        } elseif ($statuses === ['VOIDED']) {
            $db->table('pms_acct_manual_journals')->where('id', $manualJournalId)->update([
                'status'     => JournalEntryModel::STATUS_VOIDED,
                'updated_at' => $now,
            ]);
        }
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
        $db     = \Config\Database::connect();
        $action = strtoupper((string) ($this->request->getPost('action') ?: 'POST'));
        $status = $action === 'VOID' ? JournalEntryModel::STATUS_VOIDED : JournalEntryModel::STATUS_POSTED;
        $line   = $db->table('pms_journal_entries')->where('id', $id)->get()->getRowArray();

        $db->table('pms_journal_entries')->where('id', $id)->update([
            'status'     => $status,
            'posted_at'  => $status === 'POSTED' ? date('Y-m-d H:i:s') : null,
            'posted_by'  => session('pms_user_id') ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($line && ($line['reference_type'] ?? '') === 'MANUAL' && ! empty($line['reference_id'])) {
            $this->syncManualJournalHeaderStatus((int) $line['reference_id']);
        }

        return redirect()->to('accounting/journal-approve')->with('success', pms_t("Baris jurnal #{$id} diubah ke {$status}.", "Journal line #{$id} updated to {$status}."));
    }

    /** POST /accounting/journal-approve/bulk-update — Approve semua DRAFT sekaligus */
    public function approveAllDrafts()
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $uid = session('pms_user_id') ?: null;

        $db->table('pms_journal_entries')->where('status', 'DRAFT')->update([
            'status'     => JournalEntryModel::STATUS_POSTED,
            'posted_at'  => $now,
            'posted_by'  => $uid,
            'updated_at' => $now,
        ]);

        if ($db->tableExists('pms_acct_manual_journals')) {
            $db->table('pms_acct_manual_journals')->where('status', 'DRAFT')->where('line_count >=', 2)->update([
                'status'     => JournalEntryModel::STATUS_POSTED,
                'posted_at'  => $now,
                'posted_by'  => $uid,
                'updated_at' => $now,
            ]);
        }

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
