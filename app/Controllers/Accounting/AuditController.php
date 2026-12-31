<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Controllers\FrontOffice\NightAuditController;
use App\Controllers\Setup\BackupController;
use App\Models\COAModel;
use App\Models\FolioModel;
use App\Models\JournalEntryModel;
use App\Models\NightAuditLogModel;
use App\Models\PropertySettingModel;
use App\Models\RoomModel;
use App\Models\RoomStatusModel;
use App\Models\TransactionTypeModel;

class AuditController extends BaseController
{
    private function getPropertySetting(): ?array
    {
        return (new PropertySettingModel())->orderBy('id', 'ASC')->first();
    }

    public function index()
    {
        $setting      = $this->getPropertySetting();
        $auditDate    = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $naHelper     = new NightAuditController();
        $postingItems = $naHelper->buildDailyRoomPostingItems($auditDate);
        $preAudit     = $naHelper->getPreAuditSummary($auditDate);
        $existingLog  = (new NightAuditLogModel())->where('business_date', $auditDate)->orderBy('id', 'DESC')->first();

        $unpostedCount = 0;
        $estRevenue    = 0.0;
        foreach ($postingItems as $it) {
            if (! $it['is_posted']) {
                $unpostedCount++;
                $estRevenue += $it['line_total'];
            }
        }

        $db            = \Config\Database::connect();
        $draftJournals = $db->table('pms_journal_entries j')
            ->select('j.*, c.code AS coa_code, c.name AS coa_name, c.name_id AS coa_name_id, c.name_en AS coa_name_en')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->where('j.status', JournalEntryModel::STATUS_DRAFT)
            ->where('j.audit_date <=', $auditDate)
            ->orderBy('j.audit_date', 'ASC')
            ->orderBy('j.id', 'ASC')
            ->get()
            ->getResultArray();
        $draftJournals = JournalEntryModel::orderLinesAsPairedVouchers($draftJournals, false);

        $draftDebit  = 0.0;
        $draftCredit = 0.0;
        foreach ($draftJournals as $dj) {
            $draftDebit  += (float) ($dj['debit'] ?? 0);
            $draftCredit += (float) ($dj['credit'] ?? 0);
        }

        $hardBlockers = [];
        $isId         = service('request')->getLocale() === 'id';
        if ($existingLog) {
            $hardBlockers[] = $isId
                ? "Night Audit untuk tanggal bisnis {$auditDate} sudah pernah dijalankan."
                : "Night Audit for business date {$auditDate} has already been executed.";
        }
        if (! empty($preAudit['unassigned_in_house'])) {
            $cnt = count($preAudit['unassigned_in_house']);
            $hardBlockers[] = $isId
                ? "Masih ada {$cnt} kamar In-House yang belum memiliki nomor kamar fisik."
                : "{$cnt} In-House room(s) still have no assigned room number.";
        }
        if (empty($preAudit['draft_balance']['balanced'])) {
            $diffFmt = number_format(abs((float) ($preAudit['draft_balance']['diff'] ?? 0)), 0, ',', '.');
            $hardBlockers[] = $isId
                ? "Jurnal Sementara (DRAFT) tidak seimbang (selisih Rp {$diffFmt}). Harap perbaiki sebelum tutup buku."
                : "Pending DRAFT journals are unbalanced (diff Rp {$diffFmt}). Fix before closing the day.";
        }

        $softWarnings = [];
        if (! empty($preAudit['due_outs'])) {
            $cnt = count($preAudit['due_outs']);
            $softWarnings[] = $isId
                ? "Ada {$cnt} tamu Due-Out / Overdue (check-out ≤ {$auditDate}) yang masih berstatus Checked-In."
                : "{$cnt} Due-Out / Overdue guest(s) (check-out ≤ {$auditDate}) are still Checked-In.";
        }
        if (! empty($preAudit['pending_arrivals'])) {
            $cnt = count($preAudit['pending_arrivals']);
            $softWarnings[] = $isId
                ? "Ada {$cnt} reservasi Pending Arrival (check-in ≤ {$auditDate}) yang belum Check-In / No-Show."
                : "{$cnt} Pending Arrival(s) (check-in ≤ {$auditDate}) have not Checked-In or been marked No-Show.";
        }

        $preAuditBackup = BackupController::findPreAuditBackup($auditDate);

        return view('accounting/audit/index', array_merge($this->viewData, [
            'title'          => ld('App.na_run_title'),
            'auditDate'      => $auditDate,
            'nextDate'       => date('Y-m-d', strtotime($auditDate . ' +1 day')),
            'postingItems'   => $postingItems,
            'unpostedCount'  => $unpostedCount,
            'estRevenue'     => round($estRevenue, 2),
            'existingLog'    => $existingLog,
            'draftJournals'  => $draftJournals,
            'draftCount'     => count($draftJournals),
            'draftDebit'     => round($draftDebit, 2),
            'draftCredit'    => round($draftCredit, 2),
            'preAudit'       => $preAudit,
            'hardBlockers'   => $hardBlockers,
            'softWarnings'   => $softWarnings,
            'preAuditBackup' => $preAuditBackup,
        ]));
    }

    /**
     * POST /accounting/audit/backup — Wajib dijalankan sebelum Running System (Night Audit).
     */
    public function backupBeforeAudit()
    {
        $setting   = $this->getPropertySetting();
        $auditDate = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $isId      = service('request')->getLocale() === 'id';

        $result = BackupController::createSqlBackup('backup_pre_audit_' . $auditDate);
        if (empty($result['ok'])) {
            $errMsg = ($isId ? 'Gagal membuat backup database pra-audit: ' : 'Failed to create pre-audit database backup: ') . ($result['error'] ?? 'Unknown error');
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'    => 'error',
                    'message'   => $errMsg,
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }

        $msg = $isId
            ? "Backup data pra-Running System berhasil dibuat: {$result['filename']} ({$result['size_kb']} KB, {$result['tables']} tabel)."
            : "Pre-audit database backup created: {$result['filename']} ({$result['size_kb']} KB, {$result['tables']} tables).";

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'    => 'success',
                'message'   => $msg,
                'csrf_hash' => csrf_hash(),
                'backup'    => [
                    'filename'     => $result['filename'],
                    'size'         => $result['size'],
                    'size_kb'      => $result['size_kb'],
                    'tables'       => $result['tables'],
                    'created_at'   => $result['created_at'],
                    'download_url' => base_url('accounting/audit/backup-download?file=' . urlencode($result['filename'])),
                ],
            ]);
        }

        return redirect()->to('accounting/audit')->with('success', $msg);
    }

    /**
     * GET /accounting/audit/backup-download?file=... — Unduh file backup pra-audit.
     */
    public function downloadPreAuditBackup()
    {
        $file = basename((string) ($this->request->getGet('file') ?? ''));
        if ($file === '' || ! str_starts_with($file, 'backup_pre_audit_') || ! str_ends_with($file, '.sql')) {
            return redirect()->to('accounting/audit')->with('error', 'Nama file backup tidak valid.');
        }

        $path = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $file;
        if (! is_file($path)) {
            return redirect()->to('accounting/audit')->with('error', 'File backup tidak ditemukan.');
        }

        return $this->response->download($path, null)->setFileName($file);
    }

    /**
     * AJAX: Execute a single live pre-audit verification step (steps 1..5) for the automated Night Audit runner.
     */
    public function checkStep()
    {
        $step            = (int) ($this->request->getGet('step') ?? 0);
        $confirmWarnings = (string) ($this->request->getGet('confirm_warnings') ?? '') === '1';
        $isId            = service('request')->getLocale() === 'id';

        $setting      = $this->getPropertySetting();
        $auditDate    = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $nextDate     = date('Y-m-d', strtotime($auditDate . ' +1 day'));
        $naHelper     = new NightAuditController();
        $logModel     = new NightAuditLogModel();

        switch ($step) {
            case 1:
                // Step 1: Business Date & Anti Double-Run Check
                $existing = $logModel->where('business_date', $auditDate)->first();
                if ($existing) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'step'    => 1,
                        'badge'   => $isId ? 'Sudah Diaudit' : 'Already Audited',
                        'detail'  => $isId
                            ? "Tanggal bisnis {$auditDate} sudah pernah ditutup Night Audit sebelumnya."
                            : "Business date {$auditDate} has already been closed by Night Audit.",
                    ]);
                }
                return $this->response->setJSON([
                    'status'  => 'pass',
                    'step'    => 1,
                    'badge'   => date('d M Y', strtotime($auditDate)) . ' → ' . date('d M Y', strtotime($nextDate)),
                    'detail'  => $isId
                        ? "Tanggal bisnis aktif {$auditDate} valid dan siap ditutup menuju {$nextDate}."
                        : "Active business date {$auditDate} is valid and ready to roll to {$nextDate}.",
                ]);

            case 2:
                // Step 2: Pending Arrivals (Check-In <= auditDate) & Overdue/Due-Outs (Check-Out <= auditDate)
                $pre    = $naHelper->getPreAuditSummary($auditDate);
                $arrs   = $pre['pending_arrivals'] ?? [];
                $dues   = $pre['due_outs'] ?? [];
                $arrCnt = count($arrs);
                $dueCnt = count($dues);

                $snippets = [];
                foreach (array_slice($arrs, 0, 3) as $pa) {
                    $ciLbl = date('d M', strtotime((string) $pa['check_in_date']));
                    $coLbl = date('d M', strtotime((string) $pa['check_out_date']));
                    $snippets[] = ($isId ? 'Belum CI: ' : 'Pending CI: ') . $pa['booking_code'] . " (CI {$ciLbl} / CO {$coLbl})";
                }
                foreach (array_slice($dues, 0, 3) as $do) {
                    $ciLbl = date('d M', strtotime((string) $do['check_in_date']));
                    $coLbl = date('d M', strtotime((string) $do['check_out_date']));
                    $rmLbl = ! empty($do['room_numbers']) ? 'RM ' . $do['room_numbers'] . ', ' : '';
                    $snippets[] = 'Due-Out: ' . $do['booking_code'] . " ({$rmLbl}CI {$ciLbl} → CO {$coLbl})";
                }
                $snippetText = ! empty($snippets) ? ' [' . implode('; ', $snippets) . ']' : '';

                if (($arrCnt > 0 || $dueCnt > 0) && ! $confirmWarnings) {
                    return $this->response->setJSON([
                        'status'     => 'warning',
                        'step'       => 2,
                        'badge'      => "{$arrCnt} Arrival • {$dueCnt} Due-Out",
                        'detail'     => ($isId
                            ? "Ditemukan {$arrCnt} belum Check-In & {$dueCnt} jatuh tempo Check-Out (≤ {$auditDate}).{$snippetText}"
                            : "Found {$arrCnt} Pending Check-In & {$dueCnt} Due Check-Out (≤ {$auditDate}).{$snippetText}"),
                        'can_bypass' => true,
                    ]);
                }
                return $this->response->setJSON([
                    'status'  => 'pass',
                    'step'    => 2,
                    'badge'   => ($arrCnt + $dueCnt) === 0
                        ? ($isId ? 'CI/CO Bersih (0)' : 'CI/CO Clear (0)')
                        : ($isId ? "Dikonfirmasi ({$arrCnt} CI / {$dueCnt} CO)" : "Confirmed ({$arrCnt} CI / {$dueCnt} CO)"),
                    'detail'  => ($arrCnt + $dueCnt) === 0
                        ? ($isId ? "Seluruh jadwal Check-In & Check-Out hingga {$auditDate} sudah bersih." : "All Check-In & Check-Out dates up to {$auditDate} are clear.")
                        : ($isId ? "Peringatan tanggal Check-In ({$arrCnt}) & Check-Out ({$dueCnt}) telah dikonfirmasi auditor.{$snippetText}" : "Check-In ({$arrCnt}) & Check-Out ({$dueCnt}) warnings confirmed by auditor.{$snippetText}"),
                ]);

            case 3:
                // Step 3: In-House Room Assignment & Eligible Room Charge Check
                $pre          = $naHelper->getPreAuditSummary($auditDate);
                $unassigned   = count($pre['unassigned_in_house'] ?? []);
                $futureCi     = count($pre['future_checked_in'] ?? []);
                $postingItems = $naHelper->buildDailyRoomPostingItems($auditDate);
                $unposted     = 0;
                $estRev       = 0.0;
                foreach ($postingItems as $it) {
                    if (! $it['is_posted']) {
                        $unposted++;
                        $estRev += (float) $it['line_total'];
                    }
                }
                if ($unassigned > 0) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'step'    => 3,
                        'badge'   => $isId ? "{$unassigned} Kamar Kosong" : "{$unassigned} Unassigned",
                        'detail'  => $isId
                            ? "Masih ada {$unassigned} kamar In-House yang belum memiliki nomor kamar fisik."
                            : "{$unassigned} In-House room(s) still have no assigned physical room number.",
                    ]);
                }
                $estFmt = 'Rp ' . number_format($estRev, 0, ',', '.');
                return $this->response->setJSON([
                    'status'  => 'pass',
                    'step'    => 3,
                    'badge'   => count($postingItems) . ' ' . ($isId ? 'Kamar' : 'Rooms') . ($unposted > 0 ? ' (' . $unposted . ' ' . ($isId ? 'baru' : 'to post') . ')' : ''),
                    'detail'  => $isId
                        ? count($postingItems) . " kamar In-House tervalidasi ({$unposted} belum post • {$estFmt})" . ($futureCi > 0 ? ", {$futureCi} reservasi tanggal depan dilewati." : '.')
                        : count($postingItems) . " In-House room(s) validated ({$unposted} to post • {$estFmt})" . ($futureCi > 0 ? ", {$futureCi} future-dated skipped." : '.'),
                ]);

            case 4:
                // Step 4: Daily Transactions Audit (Room, F&B, Other, Payment & Unjournalized Sweep Check)
                $pre     = $naHelper->getPreAuditSummary($auditDate);
                $tx      = $pre['tx_summary'] ?? [];
                $missing = $pre['missing_journals'] ?? ['total' => 0, 'missing_folios' => 0, 'missing_payments' => 0];
                $totTx   = (int) (($tx['room']['count'] ?? 0) + ($tx['fnb']['count'] ?? 0) + ($tx['other']['count'] ?? 0) + ($tx['payment']['count'] ?? 0));
                $missTot = (int) ($missing['total'] ?? 0);

                return $this->response->setJSON([
                    'status'  => 'pass',
                    'step'    => 4,
                    'badge'   => $totTx . ' ' . ($isId ? 'Transaksi' : 'Tx') . ($missTot > 0 ? " • {$missTot} sweep" : ''),
                    'detail'  => $isId
                        ? sprintf(
                            'Room: %d, F&B: %d, Lainnya: %d, Payment: %d. %s',
                            (int) ($tx['room']['count'] ?? 0),
                            (int) ($tx['fnb']['count'] ?? 0),
                            (int) ($tx['other']['count'] ?? 0),
                            (int) ($tx['payment']['count'] ?? 0),
                            $missTot > 0 ? "{$missTot} transaksi akan di-auto-sweep ke jurnal." : 'Seluruh folio & payment sudah terjurnal.'
                        )
                        : sprintf(
                            'Room: %d, F&B: %d, Other: %d, Payment: %d. %s',
                            (int) ($tx['room']['count'] ?? 0),
                            (int) ($tx['fnb']['count'] ?? 0),
                            (int) ($tx['other']['count'] ?? 0),
                            (int) ($tx['payment']['count'] ?? 0),
                            $missTot > 0 ? "{$missTot} item(s) queued for auto-journal sweep." : 'All folios & payments journalized.'
                        ),
                ]);

            case 5:
                // Step 5: Trial Balance Check on DRAFT Journals
                $bal = JournalEntryModel::checkDraftBalance($auditDate);
                if (empty($bal['balanced'])) {
                    $diffFmt = number_format(abs((float) ($bal['diff'] ?? 0)), 0, ',', '.');
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'step'    => 5,
                        'badge'   => $isId ? "Selisih Rp {$diffFmt}" : "Diff Rp {$diffFmt}",
                        'detail'  => $isId
                            ? "Jurnal Sementara (DRAFT) tidak seimbang (DR Rp " . number_format((float) $bal['total_debit'], 0, ',', '.') . " vs CR Rp " . number_format((float) $bal['total_credit'], 0, ',', '.') . ")."
                            : "Pending DRAFT journals are unbalanced (DR Rp " . number_format((float) $bal['total_debit'], 0, ',', '.') . " vs CR Rp " . number_format((float) $bal['total_credit'], 0, ',', '.') . ").",
                    ]);
                }
                $drFmt = number_format((float) ($bal['total_debit'] ?? 0), 0, ',', '.');
                return $this->response->setJSON([
                    'status'  => 'pass',
                    'step'    => 5,
                    'badge'   => 'BALANCE (OK)',
                    'detail'  => $isId
                        ? "Seluruh Jurnal Sementara seimbang (DR = CR = Rp {$drFmt}). Siap finalisasi GL."
                        : "All pending DRAFT journals are balanced (DR = CR = Rp {$drFmt}). Ready for GL posting.",
                ]);

            case 6:
                // Step 6: Mandatory Pre-Audit Database Backup Verification
                $preBackup = BackupController::findPreAuditBackup($auditDate);
                if (! $preBackup) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'step'   => 6,
                        'badge'  => $isId ? 'Belum Backup' : 'No Backup',
                        'detail' => $isId
                            ? "Belum ada file Backup Database untuk tanggal bisnis {$auditDate}. Wajib klik 'Backup Data Sekarang' sebelum Running System."
                            : "No pre-audit Database Backup found for business date {$auditDate}. Click 'Backup Data Now' before running system.",
                    ]);
                }
                return $this->response->setJSON([
                    'status' => 'pass',
                    'step'   => 6,
                    'badge'  => "Backup OK ({$preBackup['size_kb']} KB)",
                    'detail' => $isId
                        ? "File backup terverifikasi: {$preBackup['filename']} ({$preBackup['size_kb']} KB • {$preBackup['created_at']})."
                        : "Backup verified: {$preBackup['filename']} ({$preBackup['size_kb']} KB • {$preBackup['created_at']}).",
                ]);

            default:
                return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Invalid step']);
        }
    }

    public function run()
    {
        return $this->runAudit();
    }

    public function runAudit()
    {
        $db           = \Config\Database::connect();
        $settingModel = new PropertySettingModel();
        $setting      = $this->getPropertySetting();
        $auditDate    = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $nextDate     = date('Y-m-d', strtotime($auditDate . ' +1 day'));
        $now          = date('Y-m-d H:i:s');
        $userId       = (int) (session('pms_user_id') ?? 0) ?: null;
        $isId         = service('request')->getLocale() === 'id';

        $logModel     = new NightAuditLogModel();
        $naHelper     = new NightAuditController();

        // Guard 1: Anti double-run for the same business_date
        if ($logModel->where('business_date', $auditDate)->first()) {
            $errMsg = $isId
                ? "Night Audit untuk tanggal bisnis {$auditDate} sudah pernah dijalankan."
                : "Night Audit for business date {$auditDate} has already been run.";
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $errMsg]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }

        // Guard 2: Pre-Audit Verification (unassigned rooms, soft warnings confirmation)
        $preAudit = $naHelper->getPreAuditSummary($auditDate);
        if (! empty($preAudit['unassigned_in_house'])) {
            $cnt    = count($preAudit['unassigned_in_house']);
            $errMsg = $isId
                ? "Night Audit dibatalkan: masih ada {$cnt} kamar In-House yang belum memiliki nomor kamar."
                : "Night Audit blocked: {$cnt} In-House room(s) still have no assigned room number.";
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $errMsg]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }

        $hasSoftWarnings = ! empty($preAudit['due_outs']) || ! empty($preAudit['pending_arrivals']);
        $confirmWarnings = (string) ($this->request->getPost('confirm_warnings') ?? '') === '1';
        if ($hasSoftWarnings && ! $confirmWarnings) {
            $errMsg = $isId
                ? 'Masih ada Pending Arrival / Due-Out. Harap periksa terlebih dahulu atau centang konfirmasi untuk tetap melanjutkan Night Audit.'
                : 'There are still Pending Arrivals / Due-Outs. Please resolve them or check the confirmation box to proceed.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $errMsg]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }

        // Guard 3: Mandatory Pre-Audit Database Backup before Running System
        $preAuditBackup = BackupController::findPreAuditBackup($auditDate);
        if (! $preAuditBackup) {
            $errMsg = $isId
                ? "Running System (Night Audit) dibatalkan: Anda wajib melakukan Backup Data terlebih dahulu untuk tanggal bisnis {$auditDate}."
                : "Running System (Night Audit) blocked: You must create a Database Backup first for business date {$auditDate}.";
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $errMsg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }

        $postingItems = $naHelper->buildDailyRoomPostingItems($auditDate);

        $folioModel   = new FolioModel();
        $txTypeModel  = new TransactionTypeModel();
        $coaModel     = new COAModel();
        $journalModel = new JournalEntryModel();

        $rcSingle       = $txTypeModel->where('code', 'ROOM_CHARGE')->first() ?: $txTypeModel->where('type', 'DEBIT')->first();
        $rcGroup        = $txTypeModel->where('code', 'ROOM_GROUP')->first() ?: $rcSingle;
        $guestLedgerCoa = $coaModel->where('code', '11020')->first() ?: $coaModel->first();
        $roomRevCoa     = $coaModel->where('code', '41010')->first() ?: $guestLedgerCoa;
        $taxCoa         = $coaModel->where('code', '21010')->first() ?: $guestLedgerCoa;

        $db->transBegin();

        $roomsCharged    = 0;
        $roomRevenue     = 0.0;
        $taxPosted       = 0.0;
        $journalsCreated = 0;
        $touchedRes      = [];

        // 1. Post unposted Room Charges & Auto-Journalize via COA
        foreach ($postingItems as $it) {
            if ($it['is_posted'] || ! $rcSingle) {
                continue;
            }

            $txType         = ((int) $it['is_group'] === 1 && $rcGroup) ? $rcGroup : $rcSingle;
            $lineCoaId      = ! empty($it['room_rate_coa_id']) ? (int) $it['room_rate_coa_id'] : (! empty($txType['coa_id']) ? (int) $txType['coa_id'] : null);
            $lineRatePlanId = ! empty($it['rate_plan_id']) ? (int) $it['rate_plan_id'] : null;
            $lineRoomRateId = ! empty($it['room_rate_id']) ? (int) $it['room_rate_id'] : null;
            $folioId        = (int) $folioModel->insert([
                'reservation_id'      => (int) $it['reservation_id'],
                'room_id'             => $it['room_id'] ? (int) $it['room_id'] : null,
                'transaction_type_id' => (int) $txType['id'],
                'rate_plan_id'        => $lineRatePlanId,
                'room_rate_id'        => $lineRoomRateId,
                'coa_id'              => $lineCoaId,
                'description'         => $it['post_description'],
                'qty'                 => 1,
                'amount'              => $it['line_total'],
                'subtotal'            => $it['nightly_gross'] ?? $it['nightly_base'],
                'discount_amount'     => $it['discount_amount'] ?? 0,
                'tax_rate'            => $it['tax_rate_pct'],
                'tax_amount'          => $it['tax_amount'],
                'total_amount'        => $it['line_total'],
                'is_paid'             => 0,
                'created_by'          => $userId,
            ], true);

            $roomsCharged++;
            $roomRevenue += (float) $it['nightly_base'];
            $taxPosted   += (float) $it['tax_amount'];
            $touchedRes[(int) $it['reservation_id']] = true;

            $journalsCreated += JournalEntryModel::postForFolio($folioId, $lineCoaId, $auditDate, JournalEntryModel::STATUS_DRAFT, $lineRatePlanId, $lineRoomRateId);
        }

        foreach (array_keys($touchedRes) as $resId) {
            $folioModel->recalculateReservationFinancials((int) $resId);
        }

        // 2. Safety sweep: reclass any Checked-In advance deposits (21040 -> 11020) & backfill ALL missing journals (Room, F&B, Other, Payment) stamped with $auditDate
        $journalsCreated += JournalEntryModel::reclassAllCheckedInDeposits($auditDate);
        $sweep = JournalEntryModel::backfillMissingJournals($auditDate, true);
        $journalsCreated += (int) ($sweep['total_journals'] ?? 0);

        // 2b. Official Revenue Recognition (Running Sistem): extract Inclusive Tax/Service, split Package Breakdowns, verify Trial Balance, and promote DRAFT <= $auditDate into POSTED GL
        $finalized = JournalEntryModel::finalizeDraftJournals($auditDate, $userId);
        if (empty($finalized['balanced'])) {
            $db->transRollback();
            $diffFmt = number_format(abs((float) ($finalized['diff'] ?? 0)), 0, ',', '.');
            $errMsg  = $isId
                ? "Night Audit dibatalkan: Jurnal Sementara tidak seimbang (DR/CR selisih Rp {$diffFmt}). Tidak ada data yang diubah."
                : "Night Audit aborted: DRAFT journals are unbalanced (DR/CR diff Rp {$diffFmt}). All changes were rolled back.";
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $errMsg]);
            }
            return redirect()->to('accounting/audit')->with('error', $errMsg);
        }
        $journalsPostedTotal = max($journalsCreated, (int) ($finalized['posted_count'] ?? 0));

        // 2c. Sum all POSTED payment journals for this audit_date (accurate even if system clock date != business_date)
        $paySumRow = $db->table('pms_journal_entries')
            ->selectSum('debit')
            ->where('reference_type', 'PAYMENT')
            ->where('status', JournalEntryModel::STATUS_POSTED)
            ->where('audit_date', $auditDate)
            ->get()->getRowArray();
        $paymentsJournalized = (float) ($paySumRow['debit'] ?? 0);

        // 3. Overnight Housekeeping Transition: OC / OR -> OD (Occupied Dirty)
        $roomStatusModel = new RoomStatusModel();
        $odStatus        = $roomStatusModel->where('code', 'OD')->first();
        $ocOrStatuses    = $roomStatusModel->whereIn('code', ['OC', 'OR'])->findAll();
        $hkUpdatedRooms  = 0;
        if ($odStatus && ! empty($ocOrStatuses)) {
            $ocOrIds        = array_map('intval', array_column($ocOrStatuses, 'id'));
            $hkUpdatedRooms = $db->table('pms_rooms')
                ->where('deleted_at', null)
                ->whereIn('status_id', $ocOrIds)
                ->countAllResults();
            if ($hkUpdatedRooms > 0) {
                $db->table('pms_rooms')
                    ->where('deleted_at', null)
                    ->whereIn('status_id', $ocOrIds)
                    ->update(['status_id' => (int) $odStatus['id']]);
            }
        }

        // 4. Calculate Occupancy Snapshot & Write Night Audit Log
        $totalActiveRooms = $db->table('pms_rooms rm')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->whereNotIn('rs.code', ['OOO', 'OOI'])
            ->countAllResults();

        $occupiedCount = count($postingItems);
        $occRate       = $totalActiveRooms > 0 ? round(($occupiedCount / $totalActiveRooms) * 100, 2) : 0.0;

        $logModel->insert([
            'branch_id'            => ! empty($setting['branch_id']) ? (int) $setting['branch_id'] : 1,
            'business_date'        => $auditDate,
            'next_business_date'   => $nextDate,
            'occupied_rooms'       => $occupiedCount,
            'total_rooms'          => $totalActiveRooms,
            'occupancy_rate'       => $occRate,
            'rooms_charged'        => $roomsCharged,
            'room_revenue'         => round($roomRevenue, 2),
            'tax_posted'           => round($taxPosted, 2),
            'payments_journalized' => round($paymentsJournalized, 2),
            'journals_created'     => $journalsPostedTotal,
            'notes'                => trim((string) $this->request->getPost('notes')) ?: null,
            'run_by'               => $userId,
            'created_at'           => $now,
        ]);

        // 5. Roll Business Date forward (+1 day)
        if ($setting) {
            $db->table('pms_property_settings')
                ->where('id', (int) $setting['id'])
                ->update([
                    'business_date' => $nextDate,
                    'updated_by'    => $userId,
                    'updated_at'    => $now,
                ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => ld('App.save_error')]);
            }
            return redirect()->to('accounting/audit')->with('error', ld('App.save_error'));
        }
        $db->transCommit();

        // Push fresh post-Night-Audit telemetry to SuperAdmin HQ (non-blocking, max 3s)
        try {
            (new \App\Libraries\SaHubClient())->sendHeartbeat('night_audit', 3.0);
        } catch (\Throwable $e) {
            // Never interrupt Night Audit completion if HQ is unreachable
        }

        $msg = str_replace(['{date}', '{next}'], [$auditDate, $nextDate], ld('App.na_completed_ok'));
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'    => 'success',
                'message'   => $msg,
                'csrf_hash' => csrf_hash(),
                'summary'   => [
                    'audit_date'           => $auditDate,
                    'audit_date_label'     => date('d M Y', strtotime($auditDate)),
                    'next_date'            => $nextDate,
                    'next_date_label'      => date('d M Y', strtotime($nextDate)),
                    'next_date_footer'     => date('d-M-Y (D)', strtotime($nextDate)),
                    'rooms_charged'        => $roomsCharged,
                    'room_revenue'         => round($roomRevenue, 2),
                    'tax_posted'           => round($taxPosted, 2),
                    'payments_journalized' => round($paymentsJournalized, 2),
                    'swept_journals'       => (int) ($sweep['total_journals'] ?? 0),
                    'tax_extracted_count'  => (int) ($finalized['tax_extracted_count'] ?? 0),
                    'split_count'          => (int) ($finalized['split_count'] ?? 0),
                    'posted_count'         => (int) ($finalized['posted_count'] ?? 0),
                    'total_debit'          => (float) ($finalized['total_debit'] ?? 0),
                    'total_credit'         => (float) ($finalized['total_credit'] ?? 0),
                    'hk_updated_rooms'     => $hkUpdatedRooms,
                    'occupied_rooms'       => $occupiedCount,
                    'total_rooms'          => $totalActiveRooms,
                    'occupancy_rate'       => $occRate,
                    'report_url'           => base_url('front-office/night-audit-report?audit_date=' . $auditDate),
                    'drr_url'              => base_url('reports/daily-flash?date=' . $auditDate . '&mode=posted'),
                    'room_stat_url'        => base_url('reports/room-statistics?date=' . $auditDate . '&mode=posted'),
                    'backup_file'          => $preAuditBackup['filename'],
                    'backup_size_kb'       => $preAuditBackup['size_kb'],
                    'backup_download_url'  => base_url('accounting/audit/backup-download?file=' . urlencode($preAuditBackup['filename'])),
                ],
            ]);
        }

        return redirect()->to('front-office/night-audit-report?audit_date=' . $auditDate)->with('success', $msg);
    }

    /**
     * Tables seeded by app/Database/Seeds/*.php + CI4 core/device tables that MUST NOT be cleared
     * when running the "Wipe All Except Seeds" reset mode.
     */
    public static function getSeededProtectedTables(): array
    {
        $protected = [
            // CodeIgniter & Zero-Trust active session device protection
            'migrations',
            'pms_registered_devices',
            // Info module master/config tables (License, Guides, FAQs, Changelogs)
            'pms_info_licenses',
            'pms_info_guides',
            'pms_info_faqs',
            'pms_info_changelogs',
            // Engineering Utility Standard Price Config
            'pms_eng_utility_configs',
            // Seeded Master & Configuration tables (OnePmsSeeder & UsaliCoaSeeder)
            'pms_bank_accounts',
            'pms_banquet_packages',
            'pms_bed_types',
            'pms_branches',
            'pms_coa',
            'pms_coa_groups',
            'pms_companies',
            'pms_departments',
            'pms_extra_charges',
            'pms_floors_wings',
            'pms_fnb_categories',
            'pms_fnb_ingredients',
            'pms_fnb_menus',
            'pms_fnb_outlets',
            'pms_fnb_recipes',
            'pms_fnb_tables',
            'pms_guest_types',
            'pms_hk_inspection_criteria',
            'pms_hk_inventory_items',
            'pms_hk_linen_items',
            'pms_hk_master_options',
            'pms_invoice_templates',
            'pms_ip_whitelist',
            'pms_menu_items',
            'pms_modules',
            'pms_package_breakdowns',
            'pms_payment_types',
            'pms_permissions',
            'pms_property_settings',
            'pms_rate_plans',
            'pms_rebate_reasons',
            'pms_role_permissions',
            'pms_roles',
            'pms_room_features',
            'pms_room_rate_room_types',
            'pms_room_rates',
            'pms_room_statuses',
            'pms_room_type_features',
            'pms_room_types',
            'pms_rooms',
            'pms_security_settings',
            'pms_sub_menus',
            'pms_tax_services',
            'pms_transaction_types',
            'pms_user_roles',
            'pms_users',
            'pms_venues',
            'pms_work_shifts',
        ];

        // Dynamically include any newly added Seeder target tables in app/Database/Seeds/*.php
        $nonSeedReadOnlyChecks = ['pms_journal_entries', 'pms_folios'];
        $seedFiles = glob(APPPATH . 'Database/Seeds/*.php') ?: [];
        foreach ($seedFiles as $sf) {
            $code = @file_get_contents($sf);
            if ($code && preg_match_all("/->table\(\s*'([^']+)'\s*\)/", $code, $m)) {
                foreach ($m[1] as $tbl) {
                    if (! in_array($tbl, $nonSeedReadOnlyChecks, true)) {
                        $protected[] = $tbl;
                    }
                }
            }
        }

        $protected = array_values(array_unique($protected));
        sort($protected);
        return $protected;
    }

    /**
     * Preview how many tables are protected (Seeds) vs cleared in wipe_non_seeded mode.
     */
    public static function getNonSeededResetPreview(): array
    {
        $db        = \Config\Database::connect();
        $allTables = $db->listTables();
        $protected = self::getSeededProtectedTables();
        $toClear   = array_values(array_diff($allTables, $protected));
        sort($toClear);

        return [
            'total_tables'    => count($allTables),
            'protected_count' => count(array_intersect($allTables, $protected)),
            'clear_count'     => count($toClear),
            'clear_tables'    => $toClear,
        ];
    }

    /**
     * Sandbox / Testing Utility (SuperAdmin only):
     * Clears transactional & journal tables (preserving all master/seed data) and backdates hotel business_date.
     */
    public function resetSandbox()
    {
        $isId      = service('request')->getLocale() === 'id';
        $returnUrl = trim((string) ($this->request->getPost('return_url') ?? 'accounting/audit'));
        if ($returnUrl === '' || str_starts_with($returnUrl, 'http://') || str_starts_with($returnUrl, 'https://')) {
            $returnUrl = 'accounting/audit';
        }

        if (empty($this->viewData['is_superadmin'])) {
            return redirect()->to($returnUrl)->with('error', $isId
                ? 'Hanya Super Administrator yang dapat menjalankan Reset Uji Coba.'
                : 'Only Super Administrators can run the Testing Reset utility.');
        }

        $confirmText = strtoupper(trim((string) ($this->request->getPost('confirm_text') ?? '')));
        if ($confirmText !== 'RESET') {
            return redirect()->to($returnUrl)->with('error', $isId
                ? 'Konfirmasi gagal: harap ketik kata RESET untuk melanjutkan pembersihan data uji coba.'
                : 'Confirmation failed: please type RESET to confirm clearing testing data.');
        }

        $backdate = trim((string) ($this->request->getPost('backdate_date') ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $backdate) || strtotime($backdate) === false) {
            return redirect()->to($returnUrl)->with('error', $isId
                ? 'Tanggal backdate tidak valid. Gunakan format YYYY-MM-DD.'
                : 'Invalid backdate date. Please provide a valid YYYY-MM-DD date.');
        }

        $resetMode          = (string) ($this->request->getPost('reset_mode') ?? 'full');
        $revertReservations = (string) ($this->request->getPost('revert_reservations') ?? '') === '1';
        $userId             = (int) (session('pms_user_id') ?? 0) ?: null;
        $now                = date('Y-m-d H:i:s');

        $db = \Config\Database::connect();

        // Determine target tables to clear based on reset_mode
        if ($resetMode === 'wipe_non_seeded') {
            $allTables     = $db->listTables();
            $protected     = self::getSeededProtectedTables();
            $tablesToClear = array_values(array_diff($allTables, $protected));
        } else {
            // Always cleared: journals, payments, folios, night audit logs
            $tablesToClear = [
                'pms_journal_entries',
                'pms_payments',
                'pms_folios',
                'pms_night_audit_logs',
            ];

            if ($resetMode === 'full') {
                $tablesToClear = array_merge($tablesToClear, [
                    'pms_reservation_daily_rates',
                    'pms_reservation_addons',
                    'pms_reservation_rooms',
                    'pms_reservations',
                    'pms_room_blocks',
                    'pms_room_status_logs',
                    'pms_hk_tasks',
                ]);
            }
        }

        $deletedCounts = [];
        $roomsReset    = 0;

        $db->transBegin();
        try {
            $db->query('SET FOREIGN_KEY_CHECKS = 0');

            foreach ($tablesToClear as $tbl) {
                if (! $db->tableExists($tbl)) {
                    continue;
                }
                $cnt = (int) $db->table($tbl)->countAllResults();
                $db->query("DELETE FROM `{$tbl}`");
                $deletedCounts[$tbl] = $cnt;
            }

            $vrRow = $db->table('pms_room_statuses')->where('code', 'VR')->get()->getRowArray();
            $vrId  = $vrRow ? (int) $vrRow['id'] : null;

            if ($resetMode === 'full' || $resetMode === 'wipe_non_seeded') {
                if ($vrId) {
                    $roomsReset = (int) $db->table('pms_rooms')->where('deleted_at', null)->countAllResults();
                    $db->table('pms_rooms')->where('deleted_at', null)->update(['status_id' => $vrId]);
                }
            } else {
                // Keep existing reservations, reset their financial paid/balance amounts
                $db->query('UPDATE `pms_reservations` SET `paid_amount` = 0, `balance_amount` = COALESCE(`total_amount`, 0)');

                if ($revertReservations) {
                    $db->table('pms_reservations')
                        ->whereIn('status', ['Checked-In', 'Checked-Out'])
                        ->update([
                            'status'           => 'Reserved',
                            'actual_check_in'  => null,
                            'actual_check_out' => null,
                            'updated_at'       => $now,
                        ]);
                    $db->table('pms_reservation_rooms')
                        ->whereIn('status', ['Checked-In', 'Checked-Out'])
                        ->update([
                            'status'     => 'Reserved',
                            'updated_at' => $now,
                        ]);
                    if ($vrId) {
                        $roomsReset = (int) $db->table('pms_rooms')->where('deleted_at', null)->countAllResults();
                        $db->table('pms_rooms')->where('deleted_at', null)->update(['status_id' => $vrId]);
                    }
                }
            }

            // Backdate hotel business_date across property settings
            $db->table('pms_property_settings')
                ->where('id >', 0)
                ->update([
                    'business_date' => $backdate,
                    'updated_by'    => $userId,
                    'updated_at'    => $now,
                ]);

            $db->query('SET FOREIGN_KEY_CHECKS = 1');

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', ld('App.save_error'));
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            try {
                $db->query('SET FOREIGN_KEY_CHECKS = 1');
            } catch (\Throwable $ignored) {
            }
            $db->transRollback();
            return redirect()->to($returnUrl)->with('error', ($isId ? 'Gagal reset data uji coba: ' : 'Testing reset failed: ') . $e->getMessage());
        }

        $dateLbl = date('d M Y', strtotime($backdate));

        if ($resetMode === 'wipe_non_seeded') {
            $clearedTableCount = count($deletedCounts);
            $totalRowsDeleted  = array_sum($deletedCounts);
            $protectedCount    = count(self::getSeededProtectedTables());
            $msg = $isId
                ? "Reset Semua Tabel Non-Seed selesai! {$clearedTableCount} tabel dibersihkan ({$totalRowsDeleted} baris dihapus), {$roomsReset} kamar → VR, {$protectedCount} tabel Seeds/Sistem tetap aman. Tanggal Bisnis di-backdate ke {$dateLbl}."
                : "Wipe Non-Seeded Tables completed! Cleared {$clearedTableCount} tables ({$totalRowsDeleted} rows deleted), {$roomsReset} rooms → VR, {$protectedCount} Seed/System tables preserved. Business Date backdated to {$dateLbl}.";
        } else {
            $jeDel   = (int) ($deletedCounts['pms_journal_entries'] ?? 0);
            $folDel  = (int) ($deletedCounts['pms_folios'] ?? 0);
            $payDel  = (int) ($deletedCounts['pms_payments'] ?? 0);
            $naDel   = (int) ($deletedCounts['pms_night_audit_logs'] ?? 0);
            $resDel  = (int) ($deletedCounts['pms_reservations'] ?? 0);

            $msg = $isId
                ? "Reset Uji Coba selesai! Dibersihkan: {$jeDel} jurnal, {$folDel} folio, {$payDel} payment, {$naDel} log audit"
                    . ($resetMode === 'full' ? ", {$resDel} reservasi, & {$roomsReset} kamar → VR" : ($revertReservations ? " & reservasi dikembalikan ke Reserved" : ''))
                    . ". Tanggal Bisnis di-backdate ke {$dateLbl}."
                : "Testing Reset completed! Cleared: {$jeDel} journals, {$folDel} folios, {$payDel} payments, {$naDel} audit logs"
                    . ($resetMode === 'full' ? ", {$resDel} reservations, & {$roomsReset} rooms → VR" : ($revertReservations ? " & reservations reverted to Reserved" : ''))
                    . ". Business Date backdated to {$dateLbl}.";
        }

        return redirect()->to($returnUrl)->with('success', $msg);
    }
}
