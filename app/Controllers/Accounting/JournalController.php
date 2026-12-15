<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\JournalEntryModel;

class JournalController extends BaseController
{
    public function index()
    {
        $isId         = service('request')->getLocale() === 'id';
        $businessDate = JournalEntryModel::getActiveBusinessDate();

        $preset   = trim((string) ($this->request->getGet('preset') ?? ''));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));

        if ($preset === 'today') {
            $dateFrom = $businessDate;
            $dateTo   = $businessDate;
        } elseif ($preset === '7d') {
            $dateFrom = date('Y-m-d', strtotime($businessDate . ' -6 days'));
            $dateTo   = $businessDate;
        } elseif ($preset === 'month') {
            $dateFrom = date('Y-m-01', strtotime($businessDate));
            $dateTo   = date('Y-m-t', strtotime($businessDate));
        } elseif ($preset === 'all') {
            $dateFrom = '';
            $dateTo   = '';
        } elseif ($dateFrom === '' && $dateTo === '' && ! $this->request->getGet('submitted')) {
            // Default: exact active Hotel Business Date
            $dateFrom = $businessDate;
            $dateTo   = $businessDate;
            $preset   = 'today';
        }

        $category = strtolower(trim((string) ($this->request->getGet('category') ?? 'all')));
        if (! in_array($category, ['all', 'room', 'fnb', 'other', 'payment'], true)) {
            $category = 'all';
        }

        $statusFilter = strtoupper(trim((string) ($this->request->getGet('status') ?? 'ACTIVE')));
        if (! in_array($statusFilter, ['ACTIVE', 'DRAFT', 'POSTED', 'VOIDED', 'ALL'], true)) {
            $statusFilter = 'ACTIVE';
        }

        $coaId    = (int) ($this->request->getGet('coa_id') ?? 0);
        $search   = trim((string) ($this->request->getGet('q') ?? ''));
        $viewMode = strtolower(trim((string) ($this->request->getGet('view') ?? 'grouped')));
        if (! in_array($viewMode, ['grouped', 'flat'], true)) {
            $viewMode = 'grouped';
        }

        $data = $this->queryJournals([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'category'  => $category,
            'status'    => $statusFilter,
            'coa_id'    => $coaId,
            'search'    => $search,
        ]);

        $coas = \Config\Database::connect()->table('pms_coa')
            ->select('id, code, name, name_id, name_en, category')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        return view('accounting/journal_list', array_merge($this->viewData, [
            'title'         => $isId ? 'Daftar Jurnal Transaksi' : 'Transaction Journal List',
            'business_date' => $businessDate,
            'filters'       => [
                'preset'    => $preset,
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'category'  => $category,
                'status'    => $statusFilter,
                'coa_id'    => $coaId,
                'q'         => $search,
                'view'      => $viewMode,
            ],
            'coas'     => $coas,
            'vouchers' => $data['vouchers'],
            'lines'    => $data['lines'],
            'counts'   => $data['counts'],
            'summary'  => $data['summary'],
        ]));
    }

    /**
     * Backfill any active folios / payments that do not yet have DRAFT journal entries.
     */
    public function syncMissing()
    {
        $isId  = service('request')->getLocale() === 'id';
        $res   = JournalEntryModel::backfillMissingJournals(null);
        $total = (int) ($res['total_journals'] ?? 0);

        $msg = $total > 0
            ? ($isId
                ? "Sinkronisasi selesai: {$total} baris jurnal sementara baru berhasil dibuat."
                : "Sync complete: {$total} new temporary journal line(s) generated.")
            : ($isId
                ? 'Semua transaksi folio & pembayaran sudah memiliki jurnal.'
                : 'All folio and payment transactions already have journal entries.');

        return redirect()->to('accounting/journal-list')->with('success', $msg);
    }

    /**
     * Build enriched journal lines + grouped vouchers with Room / F&B / Other / Payment classification.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function queryJournals(array $filters = []): array
    {
        $db = \Config\Database::connect();

        $qb = $db->table('pms_journal_entries j')
            ->select('j.*,
                c.code AS coa_code, c.name AS coa_name, c.name_id AS coa_name_id, c.name_en AS coa_name_en, c.category AS coa_category,
                f.reservation_id AS folio_res_id, f.room_id AS folio_room_id, f.description AS folio_desc, f.total_amount AS folio_total,
                tt.code AS tx_code, tt.name AS tx_name,
                ec.category AS ec_category, ec.name AS ec_name,
                rf.booking_code AS folio_booking_code, rf.group_name AS folio_group_name, rf.is_group AS folio_is_group,
                rmf.room_number AS folio_room_number,
                p.reservation_id AS pay_res_id, p.ref_number AS pay_ref, pt.name AS pay_method_name,
                rp.booking_code AS pay_booking_code, rp.group_name AS pay_group_name,
                rdep.booking_code AS dep_booking_code, rdep.group_name AS dep_group_name,
                u.username AS created_by_name')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->join('pms_folios f', "f.id = j.reference_id AND j.reference_type IN ('FOLIO', 'FOLIO_VOID')", 'left', false)
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
            ->join('pms_reservations rf', 'rf.id = f.reservation_id', 'left')
            ->join('pms_rooms rmf', 'rmf.id = f.room_id', 'left')
            ->join('pms_payments p', "p.id = j.reference_id AND j.reference_type IN ('PAYMENT', 'PAYMENT_VOID')", 'left', false)
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->join('pms_reservations rp', 'rp.id = p.reservation_id', 'left')
            ->join('pms_reservations rdep', "rdep.id = j.reference_id AND j.reference_type IN ('DEPOSIT_RECLASS', 'DEPOSIT_RECLASS_VOID')", 'left', false)
            ->join('pms_users u', 'u.id = j.created_by', 'left');

        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo   = (string) ($filters['date_to'] ?? '');
        if ($dateFrom !== '') {
            $qb->where('j.audit_date >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $qb->where('j.audit_date <=', $dateTo);
        }

        $status = strtoupper((string) ($filters['status'] ?? 'ACTIVE'));
        if ($status === 'ACTIVE') {
            $qb->where('j.status !=', JournalEntryModel::STATUS_VOIDED);
        } elseif (in_array($status, ['DRAFT', 'POSTED', 'VOIDED'], true)) {
            $qb->where('j.status', $status);
        }

        $coaId = (int) ($filters['coa_id'] ?? 0);
        if ($coaId > 0) {
            $qb->where('j.coa_id', $coaId);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $qb->groupStart()
                ->like('j.description', $search)
                ->orLike('c.code', $search)
                ->orLike('c.name', $search)
                ->orLike('rf.booking_code', $search)
                ->orLike('rf.group_name', $search)
                ->orLike('rmf.room_number', $search)
                ->orLike('rp.booking_code', $search)
                ->orLike('rp.group_name', $search)
                ->orLike('rdep.booking_code', $search)
                ->orLike('tt.code', $search)
                ->orLike('tt.name', $search)
            ->groupEnd();
        }

        $rows = $qb->orderBy('j.audit_date', 'DESC')
            ->orderBy('j.id', 'ASC')
            ->get()
            ->getResultArray();

        // Group into vouchers by (audit_date, reference_type, reference_id) so Debit & Credit pairs stay together
        $voucherMap = [];
        foreach ($rows as $row) {
            $refType = strtoupper((string) ($row['reference_type'] ?? 'MANUAL'));
            $refId   = (int) ($row['reference_id'] ?? 0);
            $vKey    = $row['audit_date'] . '|' . $refType . '|' . ($refId > 0 ? $refId : ('ROW' . $row['id']));

            $resId = (int) ($row['folio_res_id'] ?: ($row['pay_res_id'] ?: ($refType === 'DEPOSIT_RECLASS' ? $refId : 0)));
            $bookingCode = (string) ($row['folio_booking_code'] ?: ($row['pay_booking_code'] ?: ($row['dep_booking_code'] ?? '')));
            $groupName   = (string) ($row['folio_group_name'] ?: ($row['pay_group_name'] ?: ($row['dep_group_name'] ?? '')));
            $roomNum     = (string) ($row['folio_room_number'] ?? '');

            $row['resolved_res_id']       = $resId;
            $row['resolved_booking_code'] = $bookingCode;
            $row['resolved_group_name']   = $groupName;
            $row['resolved_room_number']  = $roomNum;
            $row['line_category']         = self::classifyLineCategory($row);

            if (! isset($voucherMap[$vKey])) {
                $voucherMap[$vKey] = [
                    'key'             => $vKey,
                    'audit_date'      => (string) $row['audit_date'],
                    'created_at'      => (string) ($row['created_at'] ?? ''),
                    'reference_type'  => $refType,
                    'reference_id'    => $refId,
                    'reservation_id'  => $resId,
                    'booking_code'    => $bookingCode,
                    'group_name'      => $groupName,
                    'room_number'     => $roomNum,
                    'tx_code'         => (string) ($row['tx_code'] ?? ''),
                    'tx_name'         => (string) ($row['tx_name'] ?? ($row['pay_method_name'] ?? $refType)),
                    'folio_desc'      => (string) ($row['folio_desc'] ?? $row['description'] ?? ''),
                    'created_by_name' => (string) ($row['created_by_name'] ?? 'System'),
                    'status'          => (string) ($row['status'] ?? 'DRAFT'),
                    'has_breakdown'   => false,
                    'categories'      => [],
                    'primary_category'=> 'other',
                    'total_debit'     => 0.0,
                    'total_credit'    => 0.0,
                    'lines'           => [],
                ];
            }

            $dr = round((float) ($row['debit'] ?? 0), 2);
            $cr = round((float) ($row['credit'] ?? 0), 2);
            $voucherMap[$vKey]['total_debit']  = round($voucherMap[$vKey]['total_debit'] + $dr, 2);
            $voucherMap[$vKey]['total_credit'] = round($voucherMap[$vKey]['total_credit'] + $cr, 2);
            $voucherMap[$vKey]['categories'][$row['line_category']] = true;
            if (str_starts_with((string) ($row['description'] ?? ''), 'Breakdown [')) {
                $voucherMap[$vKey]['has_breakdown'] = true;
            }
            // Prefer latest non-voided status indicator
            if ($row['status'] === JournalEntryModel::STATUS_POSTED) {
                $voucherMap[$vKey]['status'] = JournalEntryModel::STATUS_POSTED;
            }
            $voucherMap[$vKey]['lines'][] = $row;
        }

        // Determine each voucher's primary category and count across tabs (before category filtering)
        $counts = ['all' => 0, 'room' => 0, 'fnb' => 0, 'other' => 0, 'payment' => 0];
        $allVouchers = [];

        foreach ($voucherMap as $v) {
            $v['lines']            = JournalEntryModel::sortVoucherLinesPaired($v['lines']);
            $primary               = self::determineVoucherPrimaryCategory($v);
            $v['primary_category'] = $primary;
            $v['is_balanced']      = abs($v['total_debit'] - $v['total_credit']) < 0.01;
            $allVouchers[]         = $v;

            $counts['all']++;
            if ($primary === 'room') {
                $counts['room']++;
            } elseif ($primary === 'fnb') {
                $counts['fnb']++;
            } elseif ($primary === 'payment') {
                $counts['payment']++;
            } else {
                $counts['other']++;
            }
            // Also count Room Package vouchers that have F&B breakdown lines under the F&B tab so Accounting sees F&B revenue splits too
            if ($primary === 'room' && ! empty($v['categories']['fnb'])) {
                $counts['fnb']++;
            }
        }

        // Sort vouchers newest first
        usort($allVouchers, static function ($a, $b) {
            $cmp = strcmp($b['audit_date'], $a['audit_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            $aId = (int) ($a['lines'][0]['id'] ?? 0);
            $bId = (int) ($b['lines'][0]['id'] ?? 0);
            return $bId <=> $aId;
        });

        // Apply selected category filter
        $targetCat = strtolower((string) ($filters['category'] ?? 'all'));
        $filteredVouchers = [];
        $filteredLines    = [];
        $totDebit         = 0.0;
        $totCredit        = 0.0;
        $draftVouchers    = 0;
        $postedVouchers   = 0;

        $pairIdx = 0;
        foreach ($allVouchers as $v) {
            $match = ($targetCat === 'all')
                || ($v['primary_category'] === $targetCat)
                || ($targetCat === 'fnb' && ! empty($v['categories']['fnb']));

            if (! $match) {
                continue;
            }

            $pairIdx++;
            $filteredVouchers[] = $v;
            $totDebit  = round($totDebit + $v['total_debit'], 2);
            $totCredit = round($totCredit + $v['total_credit'], 2);
            if ($v['status'] === JournalEntryModel::STATUS_DRAFT) {
                $draftVouchers++;
            } elseif ($v['status'] === JournalEntryModel::STATUS_POSTED) {
                $postedVouchers++;
            }

            $lineCnt = count($v['lines']);
            foreach ($v['lines'] as $idx => $ln) {
                $ln['voucher_category'] = $v['primary_category'];
                $ln['_pair_idx']        = $pairIdx;
                $ln['_pair_first']      = ($idx === 0);
                $ln['_pair_last']       = ($idx === $lineCnt - 1);
                $ln['_pair_balanced']   = $v['is_balanced'];
                $filteredLines[]        = $ln;
            }
        }

        return [
            'vouchers' => $filteredVouchers,
            'lines'    => $filteredLines,
            'counts'   => $counts,
            'summary'  => [
                'voucher_count'  => count($filteredVouchers),
                'line_count'     => count($filteredLines),
                'draft_vouchers' => $draftVouchers,
                'posted_vouchers'=> $postedVouchers,
                'total_debit'    => $totDebit,
                'total_credit'   => $totCredit,
                'is_balanced'    => abs($totDebit - $totCredit) < 0.01,
            ],
        ];
    }

    private static function classifyLineCategory(array $row): string
    {
        $refType = strtoupper((string) ($row['reference_type'] ?? ''));
        if (in_array($refType, ['FNB_POS', 'FNB_WASTE'], true)) {
            return 'fnb';
        }
        if (in_array($refType, ['PAYMENT', 'PAYMENT_VOID', 'DEPOSIT_RECLASS', 'DEPOSIT_RECLASS_VOID'], true)) {
            return 'payment';
        }

        $coaCode = (string) ($row['coa_code'] ?? '');
        $txCode  = strtoupper((string) ($row['tx_code'] ?? ''));
        $ecCat   = strtolower((string) ($row['ec_category'] ?? ''));

        // COA-based classification (handles Night Audit split lines accurately: 420* = F&B/Banquet, 4101* = Room, 430*/440* = Other)
        if (str_starts_with($coaCode, '420') || $coaCode === '41020') {
            return 'fnb';
        }
        if (str_starts_with($coaCode, '4101') || $coaCode === '41010') {
            return 'room';
        }
        if (str_starts_with($coaCode, '430') || str_starts_with($coaCode, '440') || $coaCode === '41030') {
            return 'other';
        }

        if ($ecCat === 'fnb' || in_array($txCode, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'RESTAURANT', 'BAR', 'MINIBAR', 'ROOM_SERVICE'], true)) {
            return 'fnb';
        }
        if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'LATE_CHECKOUT'], true)) {
            return 'room';
        }

        return 'other';
    }

    private static function determineVoucherPrimaryCategory(array $v): string
    {
        $refType = strtoupper((string) ($v['reference_type'] ?? ''));
        if (in_array($refType, ['FNB_POS', 'FNB_WASTE'], true)) {
            return 'fnb';
        }
        if (in_array($refType, ['PAYMENT', 'PAYMENT_VOID', 'DEPOSIT_RECLASS', 'DEPOSIT_RECLASS_VOID'], true)) {
            return 'payment';
        }

        $txCode = strtoupper((string) ($v['tx_code'] ?? ''));
        if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'LATE_CHECKOUT'], true)) {
            return 'room';
        }
        if (in_array($txCode, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'RESTAURANT', 'BAR', 'MINIBAR', 'ROOM_SERVICE'], true)) {
            return 'fnb';
        }

        if (! empty($v['categories']['room'])) {
            return 'room';
        }
        if (! empty($v['categories']['fnb'])) {
            return 'fnb';
        }

        return 'other';
    }
}
