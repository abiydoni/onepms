<?php

namespace App\Controllers\Reports;

use App\Controllers\BaseController;
use App\Models\DrrItemModel;

class ReportController extends BaseController
{
    private function resolveBusinessDate(?string $inputDate = null): string
    {
        if ($inputDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $inputDate)) {
            return $inputDate;
        }

        $db = \Config\Database::connect();
        $ps = $db->table('pms_property_settings ps')
            ->select('ps.business_date')
            ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
            ->orderBy('b.is_main', 'DESC')
            ->orderBy('ps.id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return ! empty($ps['business_date']) ? (string) $ps['business_date'] : date('Y-m-d');
    }

    // =========================================================================
    // 1. DAILY FLASH REPORT / DRR (reports/daily-flash) — Dynamic Engine
    // =========================================================================

    public function dailyFlash(): string
    {
        $rawDate   = trim((string) ($this->request->getGet('date') ?? ''));
        $todayDate = $this->resolveBusinessDate(null);

        $mode = strtolower(trim((string) ($this->request->getGet('mode') ?? 'posted')));
        if (! in_array($mode, ['posted', 'live'], true)) {
            $mode = 'posted';
        }
        $includeDraft = ($mode === 'live');

        $db = \Config\Database::connect();

        // Official DRR strictly shows closed dates ONLY (<= business_date - 1; cannot view active business_date in Official mode).
        // Live mode allows viewing up to active business_date (current operational day).
        $yesterdayBizDate = date('Y-m-d', strtotime($todayDate . ' -1 day'));
        $maxAllowedDate   = ($mode === 'live') ? $todayDate : $yesterdayBizDate;
        $reportTodayDate  = $maxAllowedDate;

        $lastPostedRow = $db->table('pms_journal_entries')
            ->selectMax('audit_date', 'last_date')
            ->where('status', 'POSTED')
            ->where('audit_date <=', $yesterdayBizDate)
            ->get()
            ->getRowArray();
        $lastAuditedDate = ! empty($lastPostedRow['last_date']) ? (string) $lastPostedRow['last_date'] : null;

        $dateWasClamped = false;
        if ($rawDate !== '') {
            $date = $this->resolveBusinessDate($rawDate);
            if ($date > $maxAllowedDate) {
                $date           = $maxAllowedDate;
                $dateWasClamped = true;
            }
        } else {
            $date = $reportTodayDate;
        }

        $prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
        $nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
        $canNext  = ($nextDate <= $maxAllowedDate);

        $draftJournalCount = $db->table('pms_journal_entries')
            ->where('status', 'DRAFT')
            ->where('audit_date <=', $todayDate)
            ->countAllResults();

        $postedOnDateCount = $db->table('pms_journal_entries')
            ->where('status', 'POSTED')
            ->where('audit_date', $date)
            ->countAllResults();

        $drrModel = new DrrItemModel();
        $drrModel->ensureDefaultTemplate((int) (session('pms_user_id') ?? 0) ?: null);

        $evaluatedRows = $this->evaluateDrrRows($date, true, $includeDraft);

        return view('reports/daily_flash', array_merge($this->viewData, [
            'title'                    => ld('App.rpt_drr_title'),
            'date'                     => $date,
            'today_date'               => $todayDate,
            'report_today_date'        => $reportTodayDate,
            'max_allowed_date'         => $maxAllowedDate,
            'date_was_clamped'         => $dateWasClamped,
            'can_next'                 => $canNext,
            'prev_date'                => $prevDate,
            'next_date'                => $nextDate,
            'last_audited_date'        => $lastAuditedDate,
            'auto_switched_last_audit' => false,
            'posted_on_date_count'     => (int) $postedOnDateCount,
            'drr_rows'                 => $evaluatedRows,
            'drr_mode'                 => $mode,
            'draft_journal_count'      => $draftJournalCount,
        ]));
    }

    /**
     * AJAX: Drill-down transaction details when user double-clicks a DRR row (supports LINE, SUBTOTAL, and FORMULA rows).
     */
    public function dailyFlashDetail()
    {
        $code  = strtoupper(trim((string) ($this->request->getGet('code') ?? '')));
        $date  = $this->resolveBusinessDate($this->request->getGet('date'));
        $scope = strtolower(trim((string) ($this->request->getGet('scope') ?? 'today')));
        $mode  = strtolower(trim((string) ($this->request->getGet('mode') ?? 'posted')));

        if (! in_array($scope, ['today', 'mtd', 'ytd'], true)) {
            $scope = 'today';
        }
        if (! in_array($mode, ['posted', 'live'], true)) {
            $mode = 'posted';
        }
        $includeDraft = ($mode === 'live');

        $startDate = match ($scope) {
            'mtd'   => date('Y-m-01', strtotime($date)),
            'ytd'   => date('Y-01-01', strtotime($date)),
            default => $date,
        };
        $endDate = $date;

        $drrModel = new DrrItemModel();
        $allItems = $drrModel->getOrderedItems(false);
        $byCode   = [];
        $ordered  = [];
        foreach ($allItems as $it) {
            $c = strtoupper((string) $it['code']);
            $byCode[$c] = $it;
            $ordered[]  = $c;
        }

        if ($code === '' || ! isset($byCode[$code])) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'DRR item not found.',
            ]);
        }

        $targetItem = $byCode[$code];
        $leafItems  = $this->resolveDrrLeafItems($code, $byCode, $ordered);

        $db           = \Config\Database::connect();
        $transactions = [];
        $seenKeys     = [];

        // Active Tax vs Service ratio for SERVICE_DEPT / TAX_DEPT fallback items
        $taxRules   = $db->table('pms_tax_services')->where('deleted_at', null)->where('is_active', 1)->get()->getResultArray();
        $svcRateSum = 0.0;
        $taxRateSum = 0.0;
        foreach ($taxRules as $tr) {
            if (($tr['calculation_type'] ?? 'PERCENTAGE') !== 'PERCENTAGE') {
                continue;
            }
            if (($tr['category'] ?? '') === 'SERVICE') {
                $svcRateSum += (float) $tr['rate'];
            } else {
                $taxRateSum += (float) $tr['rate'];
            }
        }
        $totalPctRatio = $svcRateSum + $taxRateSum;
        $svcShare      = $totalPctRatio > 0 ? ($svcRateSum / $totalPctRatio) : 0.0;

        $pushTx = static function (array $tx) use (&$transactions, &$seenKeys): void {
            $k = ($tx['dedup_key'] ?? '');
            if ($k !== '' && isset($seenKeys[$k])) {
                return;
            }
            if ($k !== '') {
                $seenKeys[$k] = true;
            }
            unset($tx['dedup_key']);
            $transactions[] = $tx;
        };

        foreach ($leafItems as $leaf) {
            $srcType  = strtoupper((string) ($leaf['source_type'] ?? 'NONE'));
            $rawCodes = array_values(array_filter(array_map(
                static fn ($c) => strtoupper(trim($c)),
                explode(',', (string) ($leaf['source_codes'] ?? ''))
            )));

            if ($srcType === 'COA_ACCOUNT' && ! empty($rawCodes)) {
                $qb = $db->table('pms_journal_entries j')
                    ->select('j.id, j.audit_date, j.reference_type, j.reference_id, j.description, j.debit, j.credit, j.status,
                        c.code AS coa_code, c.name AS coa_name,
                        COALESCE(f.reservation_id, p.reservation_id) AS reservation_id,
                        r.booking_code, r.group_name,
                        rm.room_number,
                        g.first_name, g.last_name,
                        u.username AS posted_by')
                    ->join('pms_coa c', 'c.id = j.coa_id', 'inner')
                    ->join('pms_folios f', "f.id = j.reference_id AND j.reference_type = 'FOLIO'", 'left')
                    ->join('pms_payments p', "p.id = j.reference_id AND j.reference_type = 'PAYMENT'", 'left')
                    ->join('pms_reservations r', 'r.id = COALESCE(f.reservation_id, p.reservation_id)', 'left')
                    ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                    ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                    ->join('pms_users u', 'u.id = j.created_by', 'left')
                    ->whereIn('c.code', $rawCodes)
                    ->where('j.audit_date >=', $startDate)
                    ->where('j.audit_date <=', $endDate);
                if ($includeDraft) {
                    $qb->whereIn('j.status', ['POSTED', 'DRAFT']);
                } else {
                    $qb->where('j.status', 'POSTED');
                }
                $rows = $qb->orderBy('j.audit_date', 'DESC')->orderBy('j.id', 'DESC')->get()->getResultArray();

                foreach ($rows as $r) {
                    $amt = round((float) $r['credit'] - (float) $r['debit'], 2);
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    if (! empty($r['group_name'])) {
                        $guestName = $r['group_name'] . ($guestName !== '' ? ' (' . $guestName . ')' : '');
                    }
                    $pushTx([
                        'dedup_key'      => 'JE:' . $r['id'],
                        'tx_date'        => (string) $r['audit_date'],
                        'booking_code'   => (string) ($r['booking_code'] ?? ''),
                        'reservation_id' => ! empty($r['reservation_id']) ? (int) $r['reservation_id'] : null,
                        'room_number'    => (string) ($r['room_number'] ?? ''),
                        'guest_name'     => $guestName,
                        'coa_code'       => (string) ($r['coa_code'] ?? ''),
                        'coa_name'       => (string) ($r['coa_name'] ?? ''),
                        'ref_label'      => ($r['reference_type'] ?? 'JE') . ' #' . ($r['reference_id'] ?? $r['id']),
                        'description'    => (string) ($r['description'] ?? ''),
                        'status'         => (string) ($r['status'] ?? 'POSTED'),
                        'amount'         => $amt,
                        'posted_by'      => (string) ($r['posted_by'] ?? ''),
                    ]);
                }
            } elseif ($srcType === 'PRIOR_BALANCE') {
                $beforeDate = $scope === 'today' ? $date : ($scope === 'mtd' ? date('Y-m-01', strtotime($date)) : date('Y-01-01', strtotime($date)));
                $qb = $db->table('pms_journal_entries j')
                    ->select('j.id, j.audit_date, j.reference_type, j.reference_id, j.description, j.debit, j.credit, j.status,
                        c.code AS coa_code, c.name AS coa_name,
                        COALESCE(f.reservation_id, p.reservation_id) AS reservation_id,
                        r.booking_code, r.group_name,
                        rm.room_number,
                        g.first_name, g.last_name,
                        u.username AS posted_by')
                    ->join('pms_coa c', 'c.id = j.coa_id', 'inner')
                    ->join('pms_folios f', "f.id = j.reference_id AND j.reference_type = 'FOLIO'", 'left')
                    ->join('pms_payments p', "p.id = j.reference_id AND j.reference_type = 'PAYMENT'", 'left')
                    ->join('pms_reservations r', 'r.id = COALESCE(f.reservation_id, p.reservation_id)', 'left')
                    ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                    ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                    ->join('pms_users u', 'u.id = j.created_by', 'left')
                    ->where('c.code', '11020')
                    ->where('j.audit_date <', $beforeDate);
                if ($includeDraft) {
                    $qb->whereIn('j.status', ['POSTED', 'DRAFT']);
                } else {
                    $qb->where('j.status', 'POSTED');
                }
                $rows = $qb->orderBy('j.audit_date', 'DESC')->orderBy('j.id', 'DESC')->limit(200)->get()->getResultArray();

                foreach ($rows as $r) {
                    $amt = round((float) $r['debit'] - (float) $r['credit'], 2);
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    if (! empty($r['group_name'])) {
                        $guestName = $r['group_name'] . ($guestName !== '' ? ' (' . $guestName . ')' : '');
                    }
                    $pushTx([
                        'dedup_key'      => 'PRIOR:' . $r['id'],
                        'tx_date'        => (string) $r['audit_date'],
                        'booking_code'   => (string) ($r['booking_code'] ?? ''),
                        'reservation_id' => ! empty($r['reservation_id']) ? (int) $r['reservation_id'] : null,
                        'room_number'    => (string) ($r['room_number'] ?? ''),
                        'guest_name'     => $guestName,
                        'coa_code'       => (string) ($r['coa_code'] ?? '11020'),
                        'coa_name'       => (string) ($r['coa_name'] ?? 'AR Guest Ledger'),
                        'ref_label'      => ($r['reference_type'] ?? 'JE') . ' #' . ($r['reference_id'] ?? $r['id']),
                        'description'    => (string) ($r['description'] ?? ''),
                        'status'         => (string) ($r['status'] ?? 'POSTED'),
                        'amount'         => $amt,
                        'posted_by'      => (string) ($r['posted_by'] ?? ''),
                    ]);
                }
            } elseif (in_array($srcType, ['FOLIO_DEBIT', 'FOLIO_CREDIT', 'EXTRA_CHARGE'], true) && ! empty($rawCodes)) {
                $qb = $db->table('pms_folios f')
                    ->select('f.id, f.reservation_id, f.description, f.total_amount, f.tax_amount, DATE(f.created_at) AS tx_date,
                        tt.code AS tx_code, tt.name AS tx_name, tt.type AS tx_type,
                        ec.code AS ec_code,
                        r.booking_code, r.group_name, r.is_group,
                        rm.room_number,
                        g.first_name, g.last_name,
                        u.username AS posted_by')
                    ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                    ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
                    ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
                    ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                    ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                    ->join('pms_users u', 'u.id = f.created_by', 'left')
                    ->where('f.deleted_at', null)
                    ->where('DATE(f.created_at) >=', $startDate)
                    ->where('DATE(f.created_at) <=', $endDate);

                if ($srcType === 'EXTRA_CHARGE') {
                    $qb->whereIn('ec.code', $rawCodes);
                } elseif ($srcType === 'FOLIO_CREDIT') {
                    $qb->where('tt.type', 'CREDIT')->whereIn('tt.code', $rawCodes);
                } else {
                    $qb->where('tt.type', 'DEBIT')->whereIn('tt.code', $rawCodes);
                }

                $rows = $qb->orderBy('f.created_at', 'DESC')->orderBy('f.id', 'DESC')->get()->getResultArray();
                foreach ($rows as $r) {
                    $total  = (float) ($r['total_amount'] ?? 0);
                    $taxAmt = (float) ($r['tax_amount'] ?? 0);
                    $amt    = $srcType === 'FOLIO_CREDIT' ? -$total : round($total - $taxAmt, 2);
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    if (! empty($r['group_name'])) {
                        $guestName = $r['group_name'] . ($guestName !== '' ? ' (' . $guestName . ')' : '');
                    }
                    $pushTx([
                        'dedup_key'      => 'FOLIO:' . $r['id'],
                        'tx_date'        => (string) $r['tx_date'],
                        'booking_code'   => (string) ($r['booking_code'] ?? ''),
                        'reservation_id' => ! empty($r['reservation_id']) ? (int) $r['reservation_id'] : null,
                        'room_number'    => (string) ($r['room_number'] ?? ''),
                        'guest_name'     => $guestName,
                        'coa_code'       => (string) ($r['tx_code'] ?: ($r['ec_code'] ?? '')),
                        'coa_name'       => (string) ($r['tx_name'] ?? ''),
                        'ref_label'      => 'FOLIO #' . $r['id'],
                        'description'    => (string) ($r['description'] ?? ''),
                        'status'         => 'FOLIO',
                        'amount'         => $amt,
                        'posted_by'      => (string) ($r['posted_by'] ?? ''),
                    ]);
                }
            } elseif (in_array($srcType, ['PAYMENT_TYPE', 'PAID_OUT'], true)) {
                $qb = $db->table('pms_payments p')
                    ->select('p.id, p.reservation_id, p.amount, p.ref_number, p.remarks, DATE(COALESCE(p.payment_date, p.created_at)) AS pay_date,
                        pt.code AS pt_code, pt.name AS pt_name,
                        r.booking_code, r.group_name,
                        g.first_name, g.last_name,
                        u.username AS posted_by')
                    ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
                    ->join('pms_reservations r', 'r.id = p.reservation_id', 'left')
                    ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                    ->join('pms_users u', 'u.id = p.created_by', 'left')
                    ->where('p.deleted_at', null)
                    ->where('DATE(COALESCE(p.payment_date, p.created_at)) >=', $startDate)
                    ->where('DATE(COALESCE(p.payment_date, p.created_at)) <=', $endDate);

                if ($srcType === 'PAID_OUT') {
                    $qb->where('p.amount <', 0);
                } elseif (! empty($rawCodes)) {
                    $qb->where('p.amount >=', 0)->whereIn('pt.code', $rawCodes);
                }

                $rows = $qb->orderBy('pay_date', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray();
                foreach ($rows as $r) {
                    $rawAmt = (float) ($r['amount'] ?? 0);
                    $amt    = $srcType === 'PAID_OUT' ? abs($rawAmt) : -$rawAmt;
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    if (! empty($r['group_name'])) {
                        $guestName = $r['group_name'] . ($guestName !== '' ? ' (' . $guestName . ')' : '');
                    }
                    $descParts = array_filter([
                        (string) ($r['pt_name'] ?? 'Payment'),
                        ! empty($r['ref_number']) ? 'Ref: ' . $r['ref_number'] : '',
                        (string) ($r['remarks'] ?? ''),
                    ]);
                    $pushTx([
                        'dedup_key'      => 'PAY:' . $r['id'],
                        'tx_date'        => (string) $r['pay_date'],
                        'booking_code'   => (string) ($r['booking_code'] ?? ''),
                        'reservation_id' => ! empty($r['reservation_id']) ? (int) $r['reservation_id'] : null,
                        'room_number'    => '',
                        'guest_name'     => $guestName,
                        'coa_code'       => (string) ($r['pt_code'] ?? 'PAYMENT'),
                        'coa_name'       => (string) ($r['pt_name'] ?? 'Payment'),
                        'ref_label'      => 'PAY #' . $r['id'],
                        'description'    => implode(' • ', $descParts),
                        'status'         => 'PAID',
                        'amount'         => round($amt, 2),
                        'posted_by'      => (string) ($r['posted_by'] ?? ''),
                    ]);
                }
            } elseif (in_array($srcType, ['SERVICE_DEPT', 'TAX_DEPT'], true) && ! empty($rawCodes)) {
                $rows = $db->table('pms_folios f')
                    ->select('f.id, f.reservation_id, f.description, f.tax_amount, DATE(f.created_at) AS tx_date,
                        tt.code AS tx_code, tt.name AS tx_name,
                        r.booking_code, r.group_name,
                        rm.room_number,
                        g.first_name, g.last_name,
                        u.username AS posted_by')
                    ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                    ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
                    ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                    ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                    ->join('pms_users u', 'u.id = f.created_by', 'left')
                    ->where('f.deleted_at', null)
                    ->where('tt.type', 'DEBIT')
                    ->where('f.tax_amount !=', 0)
                    ->where('DATE(f.created_at) >=', $startDate)
                    ->where('DATE(f.created_at) <=', $endDate)
                    ->orderBy('f.created_at', 'DESC')
                    ->get()->getResultArray();

                foreach ($rows as $r) {
                    $txCode = strtoupper(trim((string) ($r['tx_code'] ?? '')));
                    $dept   = 'MISC';
                    if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'ROOM_CONTRACT', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER', 'ROOM_SHARE'], true)) {
                        $dept = 'ROOM';
                    } elseif (str_starts_with($txCode, 'FNB') || str_starts_with($txCode, 'BEV_') || str_starts_with($txCode, 'FB_') || str_starts_with($txCode, 'MINIBAR') || in_array($txCode, ['RESTAURANT', 'ROOM_SERVICE', 'BANQUET'], true)) {
                        $dept = 'FB';
                    } elseif (str_starts_with($txCode, 'LAUNDRY') || in_array($txCode, ['TOBACCO', 'DRUGSTORE'], true)) {
                        $dept = 'OOD';
                    }
                    if (! in_array($dept, $rawCodes, true)) {
                        continue;
                    }
                    $taxAmt  = (float) ($r['tax_amount'] ?? 0);
                    $svcPart = round($taxAmt * $svcShare, 2);
                    $taxPart = round($taxAmt - $svcPart, 2);
                    $amt     = ($srcType === 'SERVICE_DEPT') ? $svcPart : $taxPart;
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    $pushTx([
                        'dedup_key'      => $srcType . ':' . $r['id'],
                        'tx_date'        => (string) $r['tx_date'],
                        'booking_code'   => (string) ($r['booking_code'] ?? ''),
                        'reservation_id' => ! empty($r['reservation_id']) ? (int) $r['reservation_id'] : null,
                        'room_number'    => (string) ($r['room_number'] ?? ''),
                        'guest_name'     => $guestName,
                        'coa_code'       => $dept,
                        'coa_name'       => $srcType === 'SERVICE_DEPT' ? 'Service Charge' : 'Tax (PB1)',
                        'ref_label'      => 'FOLIO #' . $r['id'],
                        'description'    => (string) ($r['description'] ?? ''),
                        'status'         => 'FOLIO',
                        'amount'         => $amt,
                        'posted_by'      => (string) ($r['posted_by'] ?? ''),
                    ]);
                }
            }
        }

        // Sort transactions newest date first, then ref_label descending
        usort($transactions, static function ($a, $b) {
            $cmp = strcmp((string) $b['tx_date'], (string) $a['tx_date']);
            return $cmp !== 0 ? $cmp : strcmp((string) $b['ref_label'], (string) $a['ref_label']);
        });

        $totalAmt = 0.0;
        $byGroup  = [];
        foreach ($transactions as $t) {
            $totalAmt += (float) $t['amount'];
            $gk = trim((string) ($t['coa_code'] ?: 'OTHER'));
            if (! isset($byGroup[$gk])) {
                $byGroup[$gk] = ['code' => $gk, 'name' => (string) ($t['coa_name'] ?: $gk), 'amount' => 0.0, 'count' => 0];
            }
            $byGroup[$gk]['amount'] += (float) $t['amount'];
            $byGroup[$gk]['count']++;
        }
        foreach ($byGroup as &$bg) {
            $bg['amount'] = round($bg['amount'], 2);
        }
        unset($bg);

        $periodLabel = match ($scope) {
            'mtd'   => 'MTD (' . date('d M', strtotime($startDate)) . ' – ' . date('d M Y', strtotime($endDate)) . ')',
            'ytd'   => 'YTD (' . date('d M', strtotime($startDate)) . ' – ' . date('d M Y', strtotime($endDate)) . ')',
            default => date('D, d M Y', strtotime($date)),
        };

        return $this->response->setJSON([
            'status'         => 'success',
            'item'           => [
                'code'         => (string) $targetItem['code'],
                'name'         => (string) $targetItem['name'],
                'section'      => (string) $targetItem['section'],
                'row_type'     => (string) $targetItem['row_type'],
                'source_type'  => (string) ($targetItem['source_type'] ?? 'NONE'),
                'source_codes' => (string) ($targetItem['source_codes'] ?? ''),
                'formula'      => (string) ($targetItem['formula'] ?? ''),
            ],
            'scope'          => $scope,
            'mode'           => $mode,
            'date'           => $date,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'period_label'   => $periodLabel,
            'tx_count'       => count($transactions),
            'total_amount'   => round($totalAmt, 2),
            'summary_groups' => array_values($byGroup),
            'transactions'   => $transactions,
        ]);
    }

    /**
     * Recursively expand any DRR row (LINE, SUBTOTAL, or FORMULA) into its constituent LINE items.
     */
    private function resolveDrrLeafItems(string $code, array $byCode, array $orderedCodes, array &$visited = []): array
    {
        $code = strtoupper($code);
        if (isset($visited[$code]) || ! isset($byCode[$code])) {
            return [];
        }
        $visited[$code] = true;
        $item = $byCode[$code];

        if (($item['row_type'] ?? '') === 'LINE') {
            return [$item];
        }

        $formula = strtoupper(trim((string) ($item['formula'] ?? '')));
        if ($formula === '') {
            return [];
        }

        $referencedCodes = [];

        // 1. Expand SUM(START:END) ranges
        if (preg_match_all('/SUM\(\s*([A-Z0-9_]+)\s*:\s*([A-Z0-9_]+)\s*\)/', $formula, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $iStart = array_search($m[1], $orderedCodes, true);
                $iEnd   = array_search($m[2], $orderedCodes, true);
                if ($iStart !== false && $iEnd !== false) {
                    $lo = min($iStart, $iEnd);
                    $hi = max($iStart, $iEnd);
                    for ($i = $lo; $i <= $hi; $i++) {
                        $c = $orderedCodes[$i];
                        if (($byCode[$c]['row_type'] ?? '') === 'LINE') {
                            $referencedCodes[$c] = true;
                        }
                    }
                }
            }
            $formula = preg_replace('/SUM\(\s*[A-Z0-9_]+\s*:\s*[A-Z0-9_]+\s*\)/', '', $formula);
        }

        // 2. Match any remaining item code tokens in the formula
        if (preg_match_all('/\b([A-Z][A-Z0-9_]{2,})\b/', (string) $formula, $tokMatches)) {
            foreach ($tokMatches[1] as $tok) {
                if (isset($byCode[$tok])) {
                    $referencedCodes[$tok] = true;
                }
            }
        }

        $leaves = [];
        foreach (array_keys($referencedCodes) as $refCode) {
            foreach ($this->resolveDrrLeafItems($refCode, $byCode, $orderedCodes, $visited) as $leaf) {
                $leaves[$leaf['code']] = $leaf;
            }
        }

        return array_values($leaves);
    }

    /**
     * Evaluasi seluruh baris konfigurasi DRR (pms_drr_items) terhadap data live DB
     * termasuk formula bertingkat (SUM, +, -, *, /) untuk Actual, Budget, dan Forecast.
     *
     * @param bool $includeDraft false = hanya jurnal POSTED resmi (setelah Running Sistem), true = termasuk DRAFT Jurnal Sementara
     */
    private function evaluateDrrRows(string $date, bool $activeOnly = true, bool $includeDraft = false): array
    {
        $mtdStart = date('Y-m-01', strtotime($date));
        $ytdStart = date('Y-01-01', strtotime($date));

        $db       = \Config\Database::connect();
        $drrModel = new DrrItemModel();
        $items    = $drrModel->getOrderedItems($activeOnly);

        // Active Tax vs Service ratio from pms_tax_services
        $taxRules = $db->table('pms_tax_services')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $svcRateSum = 0.0;
        $taxRateSum = 0.0;
        foreach ($taxRules as $tr) {
            if (($tr['calculation_type'] ?? 'PERCENTAGE') !== 'PERCENTAGE') {
                continue;
            }
            if (($tr['category'] ?? '') === 'SERVICE') {
                $svcRateSum += (float) $tr['rate'];
            } else {
                $taxRateSum += (float) $tr['rate'];
            }
        }
        $totalPctRatio = $svcRateSum + $taxRateSum;
        $svcShare      = $totalPctRatio > 0 ? ($svcRateSum / $totalPctRatio) : 0.0;

        // Load YTD folio rows up to $date (including linked Extra Charge item code)
        $folioRows = $db->table('pms_folios f')
            ->select('f.subtotal, f.discount_amount, f.tax_amount, f.total_amount, DATE(f.created_at) AS tx_date,
                tt.code AS tx_code, tt.type AS tx_type, ec.code AS ec_code, r.is_group')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
            ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
            ->where('f.deleted_at', null)
            ->where('DATE(f.created_at) >=', $ytdStart)
            ->where('DATE(f.created_at) <=', $date)
            ->get()
            ->getResultArray();

        // Load YTD Auto-Journal GL entries grouped by COA code (credit - debit works uniformly for Revenue, Liabilities & Credit Settlements)
        // Strict hotel accounting: POSTED only after Running Sistem, unless $includeDraft=true (Live Flash Preview)
        $jeQb = $db->table('pms_journal_entries j')
            ->select('j.audit_date, c.code AS coa_code, SUM(j.credit - j.debit) AS net_val')
            ->join('pms_coa c', 'c.id = j.coa_id', 'inner')
            ->where('j.audit_date >=', $ytdStart)
            ->where('j.audit_date <=', $date);
        if ($includeDraft) {
            $jeQb->whereIn('j.status', ['POSTED', 'DRAFT']);
        } else {
            $jeQb->where('j.status', 'POSTED');
        }
        $journalRows = $jeQb->groupBy('j.audit_date, c.code')
            ->get()
            ->getResultArray();

        // Load YTD payments up to $date
        $paymentRows = $db->table('pms_payments p')
            ->select('p.amount, DATE(COALESCE(p.payment_date, p.created_at)) AS pay_date, pt.code AS pt_code')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->where('p.deleted_at', null)
            ->where('DATE(COALESCE(p.payment_date, p.created_at)) >=', $ytdStart)
            ->where('DATE(COALESCE(p.payment_date, p.created_at)) <=', $date)
            ->get()
            ->getResultArray();

        $add3 = static function (array &$map, string $key, string $txDate, float $val) use ($date, $mtdStart): void {
            if (! isset($map[$key])) {
                $map[$key] = ['today' => 0.0, 'mtd' => 0.0, 'ytd' => 0.0];
            }
            $map[$key]['ytd'] += $val;
            if ($txDate >= $mtdStart) {
                $map[$key]['mtd'] += $val;
            }
            if ($txDate === $date) {
                $map[$key]['today'] += $val;
            }
        };

        $debitByCode       = [];
        $creditByCode      = [];
        $extraChargeByCode = [];
        $coaByCode         = [];
        $svcByDept         = [];
        $taxByDept         = [];

        foreach ($journalRows as $jr) {
            $jDate   = (string) ($jr['audit_date'] ?? '');
            $coaCode = strtoupper(trim((string) ($jr['coa_code'] ?? '')));
            $netVal  = round((float) ($jr['net_val'] ?? 0), 2);
            if ($coaCode !== '' && abs($netVal) > 0.0001) {
                $add3($coaByCode, $coaCode, $jDate, $netVal);
            }
        }

        foreach ($folioRows as $f) {
            $txDate = (string) ($f['tx_date'] ?? '');
            $txCode = strtoupper(trim((string) ($f['tx_code'] ?? '')));
            $ecCode = strtoupper(trim((string) ($f['ec_code'] ?? '')));
            $txType = strtoupper(trim((string) ($f['tx_type'] ?? 'DEBIT')));
            $total  = (float) ($f['total_amount'] ?? 0);
            $taxAmt = (float) ($f['tax_amount'] ?? 0);
            $netRev = round($total - $taxAmt, 2);

            if ($txType === 'CREDIT') {
                $add3($creditByCode, $txCode, $txDate, -$total);
                continue;
            }

            if ($ecCode !== '') {
                $add3($extraChargeByCode, $ecCode, $txDate, $netRev);
            }

            // Virtual split for ROOM_CHARGE so Transient vs Group lines separate cleanly
            if ($txCode === 'ROOM_CHARGE') {
                $vCode = ! empty($f['is_group']) ? 'ROOM_CHARGE_GROUP' : 'ROOM_CHARGE_TRANSIENT';
                $add3($debitByCode, $vCode, $txDate, $netRev);
            }
            $add3($debitByCode, $txCode, $txDate, $netRev);

            if ($taxAmt != 0.0) {
                $dept = 'MISC';
                if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'ROOM_CONTRACT', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER', 'ROOM_SHARE'], true)) {
                    $dept = 'ROOM';
                } elseif (str_starts_with($txCode, 'FNB') || str_starts_with($txCode, 'BEV_') || str_starts_with($txCode, 'FB_') || str_starts_with($txCode, 'MINIBAR') || in_array($txCode, ['RESTAURANT', 'ROOM_SERVICE', 'BANQUET'], true)) {
                    $dept = 'FB';
                } elseif (str_starts_with($txCode, 'LAUNDRY') || in_array($txCode, ['TOBACCO', 'DRUGSTORE'], true)) {
                    $dept = 'OOD';
                }

                $svcPart = round($taxAmt * $svcShare, 2);
                $taxPart = round($taxAmt - $svcPart, 2);
                $add3($svcByDept, $dept, $txDate, $svcPart);
                $add3($taxByDept, $dept, $txDate, $taxPart);
            }
        }

        $payByCode = [];
        $paidOut   = ['today' => 0.0, 'mtd' => 0.0, 'ytd' => 0.0];
        foreach ($paymentRows as $p) {
            $pDate  = (string) ($p['pay_date'] ?? '');
            $amt    = (float) ($p['amount'] ?? 0);
            $ptCode = strtoupper(trim((string) ($p['pt_code'] ?? 'CASH')));

            if ($amt < 0) {
                $paidOut['ytd'] += abs($amt);
                if ($pDate >= $mtdStart) {
                    $paidOut['mtd'] += abs($amt);
                }
                if ($pDate === $date) {
                    $paidOut['today'] += abs($amt);
                }
                continue;
            }
            $add3($payByCode, $ptCode, $pDate, -$amt);
        }

        // Prior Guest Ledger Balance helper — computed from AR Guest Ledger (11020) journal entries by audit_date
        // so Yesterday Balance always reconciles 100% with prior day's Today Balance even when Night Audit runs past midnight.
        $calcPriorBalance = function (string $beforeDate) use ($db, $includeDraft): float {
            $qb = $db->table('pms_journal_entries j')
                ->select('COALESCE(SUM(j.debit - j.credit), 0) AS bal')
                ->join('pms_coa c', 'c.id = j.coa_id', 'inner')
                ->where('c.code', '11020')
                ->where('j.audit_date <', $beforeDate);
            if ($includeDraft) {
                $qb->whereIn('j.status', ['POSTED', 'DRAFT']);
            } else {
                $qb->where('j.status', 'POSTED');
            }
            $row = $qb->get()->getRowArray();

            return round((float) ($row['bal'] ?? 0), 2);
        };

        $priorBal = null;

        // Pass 1: Populate raw LINE values + stored budgets/forecasts
        $valMap = [
            'today'        => [],
            'mtd'          => [],
            'ytd'          => [],
            'budget_mtd'   => [],
            'budget_ytd'   => [],
            'forecast_mtd' => [],
            'forecast_ytd' => [],
        ];
        $orderedCodes = [];

        foreach ($items as &$it) {
            $code = strtoupper((string) $it['code']);
            $orderedCodes[] = $code;

            $t = 0.0;
            $m = 0.0;
            $y = 0.0;

            if ($it['row_type'] === 'LINE') {
                $srcType  = strtoupper((string) ($it['source_type'] ?? 'NONE'));
                $rawCodes = array_values(array_filter(array_map(
                    static fn ($c) => strtoupper(trim($c)),
                    explode(',', (string) ($it['source_codes'] ?? ''))
                )));

                if ($srcType === 'COA_ACCOUNT') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($coaByCode[$sc]['today'] ?? 0);
                        $m += (float) ($coaByCode[$sc]['mtd'] ?? 0);
                        $y += (float) ($coaByCode[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'EXTRA_CHARGE') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($extraChargeByCode[$sc]['today'] ?? 0);
                        $m += (float) ($extraChargeByCode[$sc]['mtd'] ?? 0);
                        $y += (float) ($extraChargeByCode[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'FOLIO_DEBIT') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($debitByCode[$sc]['today'] ?? 0);
                        $m += (float) ($debitByCode[$sc]['mtd'] ?? 0);
                        $y += (float) ($debitByCode[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'FOLIO_CREDIT') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($creditByCode[$sc]['today'] ?? 0);
                        $m += (float) ($creditByCode[$sc]['mtd'] ?? 0);
                        $y += (float) ($creditByCode[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'SERVICE_DEPT') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($svcByDept[$sc]['today'] ?? 0);
                        $m += (float) ($svcByDept[$sc]['mtd'] ?? 0);
                        $y += (float) ($svcByDept[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'TAX_DEPT') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($taxByDept[$sc]['today'] ?? 0);
                        $m += (float) ($taxByDept[$sc]['mtd'] ?? 0);
                        $y += (float) ($taxByDept[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'PAYMENT_TYPE') {
                    foreach ($rawCodes as $sc) {
                        $t += (float) ($payByCode[$sc]['today'] ?? 0);
                        $m += (float) ($payByCode[$sc]['mtd'] ?? 0);
                        $y += (float) ($payByCode[$sc]['ytd'] ?? 0);
                    }
                } elseif ($srcType === 'PAID_OUT') {
                    $t = $paidOut['today'];
                    $m = $paidOut['mtd'];
                    $y = $paidOut['ytd'];
                } elseif ($srcType === 'PRIOR_BALANCE') {
                    if ($priorBal === null) {
                        $priorBal = [
                            'today' => $calcPriorBalance($date),
                            'mtd'   => $calcPriorBalance($mtdStart),
                            'ytd'   => $calcPriorBalance($ytdStart),
                        ];
                    }
                    $t = $priorBal['today'];
                    $m = $priorBal['mtd'];
                    $y = $priorBal['ytd'];
                }
            }

            $valMap['today'][$code]        = round($t, 2);
            $valMap['mtd'][$code]          = round($m, 2);
            $valMap['ytd'][$code]          = round($y, 2);
            $valMap['budget_mtd'][$code]   = round((float) ($it['budget_mtd'] ?? 0), 2);
            $valMap['budget_ytd'][$code]   = round((float) ($it['budget_ytd'] ?? 0), 2);
            $valMap['forecast_mtd'][$code] = round((float) ($it['forecast_mtd'] ?? 0), 2);
            $valMap['forecast_ytd'][$code] = round((float) ($it['forecast_ytd'] ?? 0), 2);
        }
        unset($it);

        // Pass 2..7: Multi-pass formula evaluation for chained SUBTOTAL / FORMULA rows
        for ($pass = 0; $pass < 6; $pass++) {
            $changed = false;
            foreach ($items as $it) {
                if (! in_array($it['row_type'], ['SUBTOTAL', 'FORMULA'], true)) {
                    continue;
                }
                $expr = trim((string) ($it['formula'] ?? ''));
                if ($expr === '') {
                    continue;
                }
                $code = strtoupper((string) $it['code']);

                foreach (['today', 'mtd', 'ytd', 'budget_mtd', 'budget_ytd', 'forecast_mtd', 'forecast_ytd'] as $col) {
                    // For budget/forecast: if user explicitly entered a manual override > 0 on a formula row, keep manual; otherwise calculate via formula
                    if (in_array($col, ['budget_mtd', 'budget_ytd', 'forecast_mtd', 'forecast_ytd'], true) && abs((float) ($it[$col] ?? 0)) > 0.001) {
                        continue;
                    }
                    $newVal = DrrItemModel::evaluateFormula($expr, $valMap[$col], $orderedCodes);
                    if (abs($newVal - ($valMap[$col][$code] ?? 0.0)) > 0.001) {
                        $valMap[$col][$code] = $newVal;
                        $changed = true;
                    }
                }
            }
            if (! $changed) {
                break;
            }
        }

        // Attach computed numbers onto each row
        foreach ($items as &$it) {
            $code = strtoupper((string) $it['code']);
            $it['calc'] = [
                'today'        => $valMap['today'][$code] ?? 0.0,
                'mtd'          => $valMap['mtd'][$code] ?? 0.0,
                'ytd'          => $valMap['ytd'][$code] ?? 0.0,
                'budget_mtd'   => $valMap['budget_mtd'][$code] ?? 0.0,
                'budget_ytd'   => $valMap['budget_ytd'][$code] ?? 0.0,
                'forecast_mtd' => $valMap['forecast_mtd'][$code] ?? 0.0,
                'forecast_ytd' => $valMap['forecast_ytd'][$code] ?? 0.0,
            ];
        }
        unset($it);

        return $items;
    }

    // =========================================================================
    // 1B. DRR SETUP & FORMULA BUILDER (reports/manager-daily)
    // =========================================================================

    public function drrSetup(): string
    {
        $drrModel = new DrrItemModel();
        $drrModel->ensureDefaultTemplate((int) (session('pms_user_id') ?? 0) ?: null);

        $todayDate = $this->resolveBusinessDate(null);
        $items     = $this->evaluateDrrRows($todayDate, false, true);

        $db      = \Config\Database::connect();
        $txTypes = $db->table('pms_transaction_types')
            ->where('deleted_at', null)
            ->orderBy('type', 'ASC')
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $payTypes = $db->table('pms_payment_types')
            ->where('deleted_at', null)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $coas = $db->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $extraCharges = $db->table('pms_extra_charges ec')
            ->select('ec.id, ec.code, ec.name, ec.category, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_coa c', 'c.id = ec.coa_id', 'left')
            ->where('ec.deleted_at', null)
            ->where('ec.is_active', 1)
            ->orderBy('ec.category', 'ASC')
            ->orderBy('ec.code', 'ASC')
            ->get()
            ->getResultArray();

        $sectionFilter = strtoupper(trim((string) ($this->request->getGet('section') ?: '')));
        $filteredItems = $sectionFilter !== ''
            ? array_values(array_filter($items, static fn ($r) => strtoupper((string) $r['section']) === $sectionFilter))
            : $items;

        return view('reports/drr_setup', array_merge($this->viewData, [
            'title'          => ld('App.drr_setup_title'),
            'items'          => $filteredItems,
            'all_items'      => $items,
            'active_section' => $sectionFilter,
            'tx_types'       => $txTypes,
            'pay_types'      => $payTypes,
            'coas'           => $coas,
            'extra_charges'  => $extraCharges,
            'source_types'   => DrrItemModel::SOURCE_TYPES,
            'business_date'  => $todayDate,
        ]));
    }

    public function storeDrrItem()
    {
        $drrModel = new DrrItemModel();
        $code     = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) $this->request->getPost('code'))));
        $name     = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $drrModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildDrrPayload($code, $name);
        $payload['created_by'] = (int) (session('pms_user_id') ?? 0) ?: null;

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $drrModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $drrModel->insert($payload);
        }

        return redirect()->to('reports/manager-daily')->with('success', ld('App.drr_item_created'));
    }

    public function updateDrrItem(int $id)
    {
        $drrModel = new DrrItemModel();
        $existing = $drrModel->find($id);
        if (! $existing) {
            return redirect()->to('reports/manager-daily')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) $this->request->getPost('code'))));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $drrModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $drrModel->update($id, $this->buildDrrPayload($code, $name, $existing));

        return redirect()->to('reports/manager-daily')->with('success', ld('App.drr_item_updated'));
    }

    public function toggleDrrItem(int $id)
    {
        $drrModel = new DrrItemModel();
        $item     = $drrModel->find($id);
        if (! $item) {
            return redirect()->to('reports/manager-daily')->with('error', ld('App.no_data'));
        }

        $drrModel->update($id, [
            'is_active'  => empty($item['is_active']) ? 1 : 0,
            'updated_by' => (int) (session('pms_user_id') ?? 0) ?: null,
        ]);

        return redirect()->to('reports/manager-daily')->with('success', ld('App.status_updated'));
    }

    public function deleteDrrItem(int $id)
    {
        $drrModel = new DrrItemModel();
        if (! $drrModel->find($id)) {
            return redirect()->to('reports/manager-daily')->with('error', ld('App.no_data'));
        }

        $drrModel->update($id, ['deleted_by' => (int) (session('pms_user_id') ?? 0) ?: null]);
        $drrModel->delete($id);

        return redirect()->to('reports/manager-daily')->with('success', ld('App.drr_item_deleted'));
    }

    public function moveDrrItem(int $id, string $dir)
    {
        $drrModel = new DrrItemModel();
        $all      = $drrModel->getOrderedItems(false);
        $idx      = null;

        foreach ($all as $i => $row) {
            if ((int) $row['id'] === $id) {
                $idx = $i;
                break;
            }
        }

        if ($idx !== null) {
            $swapIdx = ($dir === 'up') ? ($idx - 1) : ($idx + 1);
            if (isset($all[$swapIdx])) {
                $a = $all[$idx];
                $b = $all[$swapIdx];
                $drrModel->update((int) $a['id'], ['sort_order' => (int) $b['sort_order']]);
                $drrModel->update((int) $b['id'], ['sort_order' => (int) $a['sort_order']]);
            }
        }

        return redirect()->to('reports/manager-daily');
    }

    public function resetDrrDefault()
    {
        $drrModel = new DrrItemModel();
        $cnt      = $drrModel->resetToDefaultTemplate((int) (session('pms_user_id') ?? 0) ?: null);

        return redirect()->to('reports/manager-daily')
            ->with('success', str_replace('{count}', (string) $cnt, ld('App.drr_reset_ok')));
    }

    public function testDrrFormulaAjax()
    {
        $expr      = trim((string) ($this->request->getPost('formula') ?? ''));
        $todayDate = $this->resolveBusinessDate(null);
        $rows      = $this->evaluateDrrRows($todayDate, false, true);

        $todayMap = [];
        $mtdMap   = [];
        $ytdMap   = [];
        $codes    = [];
        foreach ($rows as $r) {
            $c            = strtoupper((string) $r['code']);
            $codes[]      = $c;
            $todayMap[$c] = (float) ($r['calc']['today'] ?? 0);
            $mtdMap[$c]   = (float) ($r['calc']['mtd'] ?? 0);
            $ytdMap[$c]   = (float) ($r['calc']['ytd'] ?? 0);
        }

        $resToday = DrrItemModel::evaluateFormula($expr, $todayMap, $codes);
        $resMtd   = DrrItemModel::evaluateFormula($expr, $mtdMap, $codes);
        $resYtd   = DrrItemModel::evaluateFormula($expr, $ytdMap, $codes);

        return $this->response->setJSON([
            'status' => 'success',
            'today'  => $resToday,
            'mtd'    => $resMtd,
            'ytd'    => $resYtd,
        ]);
    }

    private function buildDrrPayload(string $code, string $name, ?array $existing = null): array
    {
        $section = strtoupper(trim((string) ($this->request->getPost('section') ?: 'REVENUE')));
        if (! in_array($section, ['REVENUE', 'LIABILITIES', 'CREDIT', 'BALANCE'], true)) {
            $section = 'REVENUE';
        }

        $rowType = strtoupper(trim((string) ($this->request->getPost('row_type') ?: 'LINE')));
        if (! in_array($rowType, ['HEADER', 'LINE', 'SUBTOTAL', 'FORMULA'], true)) {
            $rowType = 'LINE';
        }

        $sourceType = strtoupper(trim((string) ($this->request->getPost('source_type') ?: 'NONE')));
        if (! array_key_exists($sourceType, DrrItemModel::SOURCE_TYPES)) {
            $sourceType = 'NONE';
        }
        if ($rowType !== 'LINE') {
            $sourceType = 'NONE';
        }

        $sourceCodes = $rowType === 'LINE'
            ? strtoupper(trim((string) ($this->request->getPost('source_codes') ?? '')))
            : '';

        $formula = in_array($rowType, ['SUBTOTAL', 'FORMULA'], true)
            ? trim((string) ($this->request->getPost('formula') ?? ''))
            : '';

        $hl = strtolower(trim((string) ($this->request->getPost('highlight_color') ?? '')));
        if (! in_array($hl, ['slate', 'blue', 'indigo', 'yellow'], true)) {
            $hl = '';
        }

        $parseMoney = static function ($v): float {
            $c = preg_replace('/[^0-9\.\-]/', '', str_replace(',', '', (string) ($v ?? '0')));
            return is_numeric($c) ? round((float) $c, 2) : 0.0;
        };

        return [
            'code'            => substr($code, 0, 40),
            'name'            => $name,
            'section'         => $section,
            'row_type'        => $rowType,
            'source_type'     => $sourceType,
            'source_codes'    => $sourceCodes !== '' ? $sourceCodes : null,
            'formula'         => $formula !== '' ? $formula : null,
            'indent_level'    => max(0, min(2, (int) ($this->request->getPost('indent_level') ?? 0))),
            'is_bold'         => $this->request->getPost('is_bold') ? 1 : 0,
            'highlight_color' => $hl !== '' ? $hl : null,
            'budget_mtd'      => $parseMoney($this->request->getPost('budget_mtd')),
            'budget_ytd'      => $parseMoney($this->request->getPost('budget_ytd')),
            'forecast_mtd'    => $parseMoney($this->request->getPost('forecast_mtd')),
            'forecast_ytd'    => $parseMoney($this->request->getPost('forecast_ytd')),
            'sort_order'      => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 990)),
            'is_active'       => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
            'updated_by'      => (int) (session('pms_user_id') ?? 0) ?: null,
        ];
    }

    // =========================================================================
    // 2. ROOM STATISTIC REPORT (reports/manager-daily & dashboard/room-statistics)
    // =========================================================================

    public function roomStatistics(): string
    {
        $rawDate   = trim((string) ($this->request->getGet('date') ?? ''));
        $todayDate = $this->resolveBusinessDate(null);

        $mode = strtolower(trim((string) ($this->request->getGet('mode') ?? 'posted')));
        if (! in_array($mode, ['posted', 'live'], true)) {
            $mode = 'posted';
        }
        $includeDraft = ($mode === 'live');

        $db = \Config\Database::connect();
        // Same strict rule as DRR: Official Room Statistic Report ONLY shows closed dates (<= business_date - 1).
        // Active business_date is ONLY viewable in Live mode!
        $yesterdayBizDate = date('Y-m-d', strtotime($todayDate . ' -1 day'));
        $maxAllowedDate   = ($mode === 'live') ? $todayDate : $yesterdayBizDate;
        $reportTodayDate  = $maxAllowedDate;

        $lastPostedRow = $db->table('pms_journal_entries')
            ->selectMax('audit_date', 'last_date')
            ->where('status', 'POSTED')
            ->where('audit_date <=', $yesterdayBizDate)
            ->get()
            ->getRowArray();
        $lastAuditedDate = ! empty($lastPostedRow['last_date']) ? (string) $lastPostedRow['last_date'] : null;

        $dateWasClamped = false;
        if ($rawDate !== '') {
            $date = $this->resolveBusinessDate($rawDate);
            if ($date > $maxAllowedDate) {
                $date           = $maxAllowedDate;
                $dateWasClamped = true;
            }
        } else {
            $date = $reportTodayDate;
        }

        $mtdStart = date('Y-m-01', strtotime($date));
        $ytdStart = date('Y-01-01', strtotime($date));
        $prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
        $nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
        $canNext  = ($nextDate <= $maxAllowedDate);

        // Last Month same day MTD (e.g., 01–10 Nov 2026) & Last Year same date YTD (e.g., 01 Jan–10 Dec 2025)
        $lmEnd   = date('Y-m-d', strtotime($date . ' -1 month'));
        $lmStart = date('Y-m-01', strtotime($lmEnd));
        $lyEnd   = date('Y-m-d', strtotime($date . ' -1 year'));
        $lyStart = date('Y-01-01', strtotime($lyEnd));

        $todayStats = $this->computeRoomPeriodStats($date, $date, $includeDraft, $todayDate);
        $mtdStats   = $this->computeRoomPeriodStats($mtdStart, $date, $includeDraft, $todayDate);
        $ytdStats   = $this->computeRoomPeriodStats($ytdStart, $date, $includeDraft, $todayDate);
        $lmStats    = $this->computeRoomPeriodStats($lmStart, $lmEnd, $includeDraft, $todayDate);
        $lyStats    = $this->computeRoomPeriodStats($lyStart, $lyEnd, $includeDraft, $todayDate);

        return view('reports/room_statistics', array_merge($this->viewData, [
            'title'                    => ld('App.rpt_room_stat_title'),
            'date'                     => $date,
            'today_date'               => $todayDate,
            'report_today_date'        => $reportTodayDate,
            'max_allowed_date'         => $maxAllowedDate,
            'date_was_clamped'         => $dateWasClamped,
            'can_next'                 => $canNext,
            'prev_date'                => $prevDate,
            'next_date'                => $nextDate,
            'last_audited_date'        => $lastAuditedDate,
            'auto_switched_last_audit' => false,
            'stat_mode'                => $mode,
            'lm_label'                 => 'MTD ' . date('d M y', strtotime($lmEnd)),
            'ly_label'                 => 'YTD ' . date('d M y', strtotime($lyEnd)),
            'today_stats'              => $todayStats,
            'mtd_stats'                => $mtdStats,
            'ytd_stats'                => $ytdStats,
            'lm_stats'                 => $lmStats,
            'ly_stats'                 => $lyStats,
        ]));
    }

    private function computeRoomPeriodStats(string $startDate, string $endDate, bool $includeDraft = false, ?string $activeBizDate = null): array
    {
        $db       = \Config\Database::connect();
        $todayStr = $activeBizDate ?: $this->resolveBusinessDate(null);

        // Build exact operational dates to include:
        // - Official (POSTED) mode: ONLY dates that have completed Night Audit (pms_night_audit_logs) inside [startDate, endDate]
        // - Live mode: audited dates + active business_date (if inside [startDate, endDate])
        // This guarantees zero phantom inventory/vacant numbers on unaudited days, Last Month, or Last Year!
        $auditRows = $db->table('pms_night_audit_logs')
            ->select('DISTINCT business_date', false)
            ->where('business_date >=', $startDate)
            ->where('business_date <=', $endDate)
            ->orderBy('business_date', 'ASC')
            ->get()
            ->getResultArray();

        $countedSet = [];
        foreach ($auditRows as $ar) {
            if (! empty($ar['business_date'])) {
                $countedSet[(string) $ar['business_date']] = true;
            }
        }
        if ($includeDraft && $todayStr >= $startDate && $todayStr <= $endDate) {
            $countedSet[$todayStr] = true;
        }

        $countedDates = array_keys($countedSet);
        sort($countedDates);
        $countedDays = count($countedDates);

        // If no audited/operational days exist in this period, return clean zeros (consistent with DRR)
        if ($countedDays === 0) {
            return [
                'counted_days'     => 0,
                'total_inventory'  => 0,
                'not_available'    => 0,
                'ooi'              => 0,
                'house_use'        => 0,
                'room_available'   => 0,
                'room_sold'        => 0,
                'occupancy_pct'    => 0.0,
                'comp_occupied'    => 0,
                'room_occupied'    => 0,
                'vacant_room'      => 0,
                'ooo'              => 0,
                'unoccupied'       => 0,
                'total_guest'      => 0,
                'cancellation_tot' => 0,
                'no_show'          => 0,
                'cancelled_res'    => 0,
                'cancelled_nights' => 0,
                'arrival_tot'      => 0,
                'arrival_res'      => 0,
                'arrival_walkin'   => 0,
                'departure_tot'    => 0,
                'early_co'         => 0,
                'departure'        => 0,
                'day_use'          => 0,
                'alos'             => 0.0,
                'room_revenue'     => 0.0,
                'revpar'           => 0.0,
                'adr'              => 0.0,
            ];
        }

        $minDate = $countedDates[0];
        $maxDate = $countedDates[$countedDays - 1];

        $activeRooms = (int) $db->table('pms_rooms')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->countAllResults();

        $totalInventory = $activeRooms * $countedDays;

        // OOO and OOI room-nights overlapping $countedDates ONLY
        $blocks = $db->table('pms_room_blocks')
            ->select('block_type, start_date, end_date')
            ->where('deleted_at', null)
            ->where('status !=', 'Cancelled')
            ->where('start_date <=', $maxDate)
            ->where('end_date >=', $minDate)
            ->get()
            ->getResultArray();

        $ooiNights = 0;
        $oooNights = 0;
        foreach ($blocks as $b) {
            $bStart = (string) $b['start_date'];
            $bEnd   = (string) $b['end_date'];
            $n      = 0;
            foreach ($countedDates as $cd) {
                if ($cd >= $bStart && $cd <= $bEnd) {
                    $n++;
                }
            }
            if ($n > 0) {
                if ($b['block_type'] === 'OOI') {
                    $ooiNights += $n;
                } else {
                    $oooNights += $n;
                }
            }
        }

        // Live fallback: if rooms are currently OOO/OOI without a block record and active business_date is being counted in Live mode
        if ($includeDraft && $ooiNights === 0 && $oooNights === 0 && isset($countedSet[$todayStr])) {
            $stCounts = $db->table('pms_rooms r')
                ->select('rs.code, COUNT(*) AS cnt')
                ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_active', 1)
                ->whereIn('rs.code', ['OOO', 'OOI'])
                ->groupBy('rs.code')
                ->get()->getResultArray();
            foreach ($stCounts as $sc) {
                if ($sc['code'] === 'OOI') {
                    $ooiNights += (int) $sc['cnt'];
                }
                if ($sc['code'] === 'OOO') {
                    $oooNights += (int) $sc['cnt'];
                }
            }
        }

        // Query reservation rooms overlapping [$minDate, $maxDate]
        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, rr.reservation_id, rr.adults, rr.children, rr.price_per_night,
                r.booking_code, r.status, r.source, r.check_in_date, r.check_out_date, r.actual_check_out,
                rp.code AS rate_plan_code')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.check_in_date <=', $maxDate)
            ->where('r.check_out_date >=', $minDate)
            ->get()
            ->getResultArray();

        $roomSold       = 0;
        $compOccupied   = 0;
        $houseUseNights = 0;
        $totalGuest     = 0;
        $noShowCnt      = 0;
        $cancelResIds   = [];
        $cancelNights   = 0;
        $arrivalRes     = 0;
        $arrivalWalkin  = 0;
        $earlyCo        = 0;
        $departureCnt   = 0;
        $dayUse         = 0;
        $losTotalNights = 0;
        $losStayCount   = 0;

        $seenNoShowRes  = [];

        foreach ($resRooms as $rr) {
            $status    = (string) ($rr['status'] ?? '');
            $ci        = (string) ($rr['check_in_date'] ?? '');
            $co        = (string) ($rr['check_out_date'] ?? '');
            $actCoDate = ! empty($rr['actual_check_out']) ? date('Y-m-d', strtotime($rr['actual_check_out'])) : '';
            $resId     = (int) $rr['reservation_id'];
            $rpCode    = strtoupper((string) ($rr['rate_plan_code'] ?? ''));
            $isComp    = str_contains($rpCode, 'COMP');
            $isHu      = str_contains($rpCode, 'HU') || str_contains($rpCode, 'HOUSE');

            // Effective checkout date: for Early Check-Out, rooms stop being occupied after actual_check_out date
            $effCo = ($status === 'Checked-Out' && $actCoDate !== '' && $actCoDate >= $ci && $actCoDate < $co)
                ? $actCoDate
                : $co;

            $stayNights = max(1, (int) round((strtotime($effCo) - strtotime($ci)) / 86400));

            // Count exact nights overlapping $countedDates (checkout date is departure day, not occupied night)
            $overlapNights = 0;
            foreach ($countedDates as $cd) {
                if ($cd >= $ci && $cd < $effCo) {
                    $overlapNights++;
                }
            }

            if ($status === 'No-Show') {
                if (isset($countedSet[$ci]) && ! isset($seenNoShowRes[$resId])) {
                    $seenNoShowRes[$resId] = true;
                    $noShowCnt++;
                }
                continue;
            }

            if ($status === 'Cancelled') {
                if (isset($countedSet[$ci])) {
                    $cancelResIds[$resId] = true;
                    $cancelNights += max(1, (int) round((strtotime($co) - strtotime($ci)) / 86400));
                }
                continue;
            }

            $isActualStay = in_array($status, ['Checked-In', 'Checked-Out'], true);

            if ($isActualStay && $overlapNights > 0) {
                if ($isHu) {
                    $houseUseNights += $overlapNights;
                } elseif ($isComp) {
                    $compOccupied += $overlapNights;
                } else {
                    $roomSold += $overlapNights;
                }
                $totalGuest += $overlapNights * ((int) ($rr['adults'] ?? 1) + (int) ($rr['children'] ?? 0));
            }

            // Arrivals on counted dates
            if (isset($countedSet[$ci]) && $isActualStay) {
                $isWalkin = (strcasecmp((string) ($rr['source'] ?? ''), 'Walk-In') === 0)
                    || str_starts_with(strtoupper((string) ($rr['booking_code'] ?? '')), 'WLK-');
                if ($isWalkin) {
                    $arrivalWalkin++;
                } else {
                    $arrivalRes++;
                }
                $losTotalNights += $stayNights;
                $losStayCount++;

                if ($ci === $effCo) {
                    $dayUse++;
                }
            }

            // Departures on counted dates
            if ($isActualStay) {
                if ($status === 'Checked-Out' && $actCoDate !== '' && $actCoDate < $co) {
                    if (isset($countedSet[$actCoDate])) {
                        $earlyCo++;
                    }
                } elseif (isset($countedSet[$co])) {
                    $departureCnt++;
                }
            }
        }

        // Actual Net Room Revenue from Auto-Journal GL (COA 41010, 41011, 41012, 41013) on $countedDates
        // Guarantees 100% reconciliation with DRR Total Room Revenue and strict Today <= MTD <= YTD consistency.
        $revQb = $db->table('pms_journal_entries j')
            ->select('COALESCE(SUM(j.credit - j.debit), 0) AS net_rev')
            ->join('pms_coa c', 'c.id = j.coa_id', 'inner')
            ->whereIn('c.code', ['41010', '41011', '41012', '41013'])
            ->whereIn('j.audit_date', $countedDates);
        if ($includeDraft) {
            $revQb->whereIn('j.status', ['POSTED', 'DRAFT']);
        } else {
            $revQb->where('j.status', 'POSTED');
        }
        $revRow      = $revQb->get()->getRowArray();
        $roomRevenue = round((float) ($revRow['net_rev'] ?? 0.0), 2);

        $notAvailForSale = $ooiNights + $houseUseNights;
        $roomAvailable   = max(0, $totalInventory - $notAvailForSale);
        $roomOccupied    = $roomSold + $compOccupied;
        $vacantRoom      = max(0, $roomAvailable - $roomOccupied);
        $unoccupiedRooms = max(0, $vacantRoom - $oooNights);
        $occPct          = $roomAvailable > 0 ? round(($roomSold / $roomAvailable) * 100, 2) : 0.0;
        $alos            = $losStayCount > 0 ? round($losTotalNights / $losStayCount, 2) : 0.0;
        $revPar          = $roomAvailable > 0 ? round($roomRevenue / $roomAvailable, 2) : 0.0;
        $adr             = $roomSold > 0 ? round($roomRevenue / $roomSold, 2) : 0.0;

        return [
            'counted_days'     => $countedDays,
            'total_inventory'  => $totalInventory,
            'not_available'    => $notAvailForSale,
            'ooi'              => $ooiNights,
            'house_use'        => $houseUseNights,
            'room_available'   => $roomAvailable,
            'room_sold'        => $roomSold,
            'occupancy_pct'    => $occPct,
            'comp_occupied'    => $compOccupied,
            'room_occupied'    => $roomOccupied,
            'vacant_room'      => $vacantRoom,
            'ooo'              => $oooNights,
            'unoccupied'       => $unoccupiedRooms,
            'total_guest'      => $totalGuest,
            'cancellation_tot' => $noShowCnt + count($cancelResIds),
            'no_show'          => $noShowCnt,
            'cancelled_res'    => count($cancelResIds),
            'cancelled_nights' => $cancelNights,
            'arrival_tot'      => $arrivalRes + $arrivalWalkin,
            'arrival_res'      => $arrivalRes,
            'arrival_walkin'   => $arrivalWalkin,
            'departure_tot'    => $earlyCo + $departureCnt,
            'early_co'         => $earlyCo,
            'departure'        => $departureCnt,
            'day_use'          => $dayUse,
            'alos'             => $alos,
            'room_revenue'     => $roomRevenue,
            'revpar'           => $revPar,
            'adr'              => $adr,
        ];
    }

    // =========================================================================
    // 3. STATISTIC BY SEGMENT & MULTI-DIMENSION (reports/segment-production)
    // =========================================================================

    public function segmentProduction(): string
    {
        $bizDate = $this->resolveBusinessDate(null);
        $dim     = strtolower(trim((string) ($this->request->getGet('dim') ?: 'segment')));
        $allowedDims = ['segment', 'company', 'nationality', 'source', 'room_type', 'room', 'rate'];
        if (! in_array($dim, $allowedDims, true)) {
            $dim = 'segment';
        }

        $month = (int) ($this->request->getGet('month') ?: date('n', strtotime($bizDate)));
        $year  = (int) ($this->request->getGet('year') ?: date('Y', strtotime($bizDate)));
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $mtdStart = sprintf('%04d-%02d-01', $year, $month);
        $mtdEnd   = date('Y-m-t', strtotime($mtdStart));
        $ytdStart = sprintf('%04d-01-01', $year);
        $ytdEnd   = $mtdEnd;

        $prevTs   = strtotime($mtdStart . ' -1 month');
        $nextTs   = strtotime($mtdStart . ' +1 month');

        $db = \Config\Database::connect();

        // Pull all YTD reservation room lines (excluding Cancelled / No-Show)
        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, rr.reservation_id, rr.room_id, rr.room_type_id, rr.room_rate_id, rr.adults, rr.children, rr.price_per_night,
                r.booking_code, r.is_group, r.group_name, r.company_name, r.fo_company_id, r.source, r.status,
                r.check_in_date, r.check_out_date, r.discount_amount,
                g.nationality, g.company_name AS guest_company,
                fc.code AS fo_co_code, fc.name AS fo_co_name, fc.segment AS fo_co_segment,
                rt.code AS rt_code, rt.name AS rt_name,
                rm.room_number,
                rate.code AS rate_code, rate.name AS rate_name,
                rp.code AS rp_code, rp.name AS rp_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_fo_companies fc', 'fc.id = r.fo_company_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereNotIn('r.status', ['Cancelled', 'No-Show'])
            ->where('r.check_in_date <=', $ytdEnd)
            ->where('r.check_out_date >=', $ytdStart)
            ->get()
            ->getResultArray();

        // Pull YTD Folio transactions by reservation_id to compute actual Room, Food, Beverage, Laundry, Tax, Debit, Credit
        $folioRows = $db->table('pms_folios f')
            ->select('f.reservation_id, f.total_amount, f.tax_amount, f.discount_amount, DATE(f.created_at) AS tx_date,
                tt.code AS tx_code, tt.type AS tx_type')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('DATE(f.created_at) >=', $ytdStart)
            ->where('DATE(f.created_at) <=', $ytdEnd)
            ->get()
            ->getResultArray();

        $folioByRes = [];
        foreach ($folioRows as $f) {
            $rid    = (int) $f['reservation_id'];
            $txDate = (string) ($f['tx_date'] ?? '');
            $isMtd  = ($txDate >= $mtdStart && $txDate <= $mtdEnd);
            $txCode = strtoupper((string) ($f['tx_code'] ?? ''));
            $txType = strtoupper((string) ($f['tx_type'] ?? 'DEBIT'));
            $tot    = (float) ($f['total_amount'] ?? 0);
            $tax    = (float) ($f['tax_amount'] ?? 0);
            $net    = round($tot - $tax, 2);

            if (! isset($folioByRes[$rid])) {
                $folioByRes[$rid] = [
                    'mtd' => ['room' => 0.0, 'food' => 0.0, 'bev' => 0.0, 'laundry' => 0.0, 'tax' => 0.0, 'debit' => 0.0, 'credit' => 0.0],
                    'ytd' => ['room' => 0.0, 'food' => 0.0, 'bev' => 0.0, 'laundry' => 0.0, 'tax' => 0.0, 'debit' => 0.0, 'credit' => 0.0],
                ];
            }

            $scopes = $isMtd ? ['mtd', 'ytd'] : ['ytd'];
            foreach ($scopes as $sc) {
                if ($txType === 'CREDIT') {
                    $folioByRes[$rid][$sc]['credit'] += $tot;
                } else {
                    $folioByRes[$rid][$sc]['debit'] += $tot;
                    $folioByRes[$rid][$sc]['tax']   += $tax;
                    if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'ROOM_CONTRACT', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER'], true)) {
                        $folioByRes[$rid][$sc]['room'] += $net;
                    } elseif (str_starts_with($txCode, 'BEV_') || $txCode === 'MINIBAR_BEV') {
                        $folioByRes[$rid][$sc]['bev'] += $net;
                    } elseif (in_array($txCode, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'FNB_LOUNGE', 'FNB_BANQUET', 'MINIBAR', 'MINIBAR_FOOD'], true)) {
                        $folioByRes[$rid][$sc]['food'] += $net;
                    } elseif (str_starts_with($txCode, 'LAUNDRY')) {
                        $folioByRes[$rid][$sc]['laundry'] += $net;
                    }
                }
            }
        }

        // Seed standard Segment catalog when dim === 'segment' (just like Screenshot 5)
        $rows = [];
        $makeBlankRow = static fn (string $code, string $name, string $group): array => [
            'code'       => $code,
            'name'       => $name,
            'group_name' => $group,
            'mtd'        => [
                'room_nights' => 0, 'room_count' => 0, 'pax' => 0, 'child' => 0, 'stays' => 0,
                'room_rev' => 0.0, 'total_rev' => 0.0, 'discount' => 0.0, 'tax_service' => 0.0,
                'debit' => 0.0, 'credit' => 0.0, 'food' => 0.0, 'beverage' => 0.0, 'laundry' => 0.0,
            ],
            'ytd'        => [
                'room_nights' => 0, 'room_count' => 0, 'pax' => 0, 'child' => 0, 'stays' => 0,
                'room_rev' => 0.0, 'total_rev' => 0.0, 'discount' => 0.0, 'tax_service' => 0.0,
                'debit' => 0.0, 'credit' => 0.0, 'food' => 0.0, 'beverage' => 0.0, 'laundry' => 0.0,
            ],
        ];

        if ($dim === 'segment') {
            $stdSegments = [
                'COM'  => ['Compliment', 'Compliment'],
                'FCOR' => ['TRA - Corporate', 'TRANSIENT'],
                'FGOV' => ['TRA - Government', 'TRANSIENT'],
                'FOTA' => ['TRA - Online Travel Agent', 'TRANSIENT'],
                'FOTH' => ['TRA - Others Transient', 'TRANSIENT'],
                'FRET' => ['TRA - Retail / Walk-In', 'TRANSIENT'],
                'FTAG' => ['TRA - Travel Agent', 'TRANSIENT'],
                'GCOR' => ['GRP - Corporate Segment', 'GROUP'],
                'GGOV' => ['GRP - Government Segment', 'GROUP'],
                'GOTH' => ['GRP - Others', 'GROUP'],
                'GTAG' => ['GRP - Travel Agent', 'GROUP'],
                'HU'   => ['HOUSE USE', 'HOUSE USE'],
                'IWEB' => ['TRA - Direct Website', 'TRANSIENT'],
            ];
            foreach ($stdSegments as $sCode => [$sName, $sGrp]) {
                $rows[$sCode] = $makeBlankRow($sCode, $sName, $sGrp);
            }
        }

        // Count rooms per reservation to allocate reservation-level folio totals cleanly
        $roomCountByRes = [];
        foreach ($resRooms as $rr) {
            $rid = (int) $rr['reservation_id'];
            $roomCountByRes[$rid] = ($roomCountByRes[$rid] ?? 0) + 1;
        }

        $nextAfterMtd = date('Y-m-d', strtotime($mtdEnd . ' +1 day'));
        $nextAfterYtd = date('Y-m-d', strtotime($ytdEnd . ' +1 day'));
        $resAllocatedMtd = [];
        $resAllocatedYtd = [];

        foreach ($resRooms as $rr) {
            [$dCode, $dName, $dGroup] = $this->resolveDimensionKey($dim, $rr);
            if (! isset($rows[$dCode])) {
                $rows[$dCode] = $makeBlankRow($dCode, $dName, $dGroup);
            }

            $ci  = (string) ($rr['check_in_date'] ?? '');
            $co  = (string) ($rr['check_out_date'] ?? '');
            $rid = (int) $rr['reservation_id'];
            $rDiv = max(1, (int) ($roomCountByRes[$rid] ?? 1));
            $ppn  = (float) ($rr['price_per_night'] ?? 0);
            $discShare = round(((float) ($rr['discount_amount'] ?? 0)) / $rDiv, 2);

            // Overlap nights for MTD and YTD
            $mtdOStart = max(strtotime($mtdStart), strtotime($ci));
            $mtdOEnd   = min(strtotime($nextAfterMtd), strtotime($co));
            $mtdNights = ($mtdOEnd > $mtdOStart) ? (int) round(($mtdOEnd - $mtdOStart) / 86400) : 0;

            $ytdOStart = max(strtotime($ytdStart), strtotime($ci));
            $ytdOEnd   = min(strtotime($nextAfterYtd), strtotime($co));
            $ytdNights = ($ytdOEnd > $ytdOStart) ? (int) round(($ytdOEnd - $ytdOStart) / 86400) : 0;

            $fMtd = $folioByRes[$rid]['mtd'] ?? null;
            $fYtd = $folioByRes[$rid]['ytd'] ?? null;

            if ($mtdNights > 0) {
                $rows[$dCode]['mtd']['room_nights'] += $mtdNights;
                $rows[$dCode]['mtd']['room_count']  += 1;
                $rows[$dCode]['mtd']['stays']       += 1;
                $rows[$dCode]['mtd']['pax']         += (int) ($rr['adults'] ?? 1);
                $rows[$dCode]['mtd']['child']       += (int) ($rr['children'] ?? 0);
                $rows[$dCode]['mtd']['discount']    += $discShare;

                if ($fMtd && $fMtd['room'] > 0) {
                    $rows[$dCode]['mtd']['room_rev']    += round($fMtd['room'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['food']        += round($fMtd['food'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['beverage']    += round($fMtd['bev'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['laundry']     += round($fMtd['laundry'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['tax_service'] += round($fMtd['tax'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['debit']       += round($fMtd['debit'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['credit']      += round($fMtd['credit'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['total_rev']   += round(($fMtd['debit'] - $fMtd['tax']) / $rDiv, 2);
                } else {
                    $estRev = round($mtdNights * $ppn, 2);
                    $rows[$dCode]['mtd']['room_rev']  += $estRev;
                    $rows[$dCode]['mtd']['total_rev'] += $estRev;
                }
            }

            if ($ytdNights > 0) {
                $rows[$dCode]['ytd']['room_nights'] += $ytdNights;
                $rows[$dCode]['ytd']['room_count']  += 1;
                $rows[$dCode]['ytd']['stays']       += 1;
                $rows[$dCode]['ytd']['pax']         += (int) ($rr['adults'] ?? 1);
                $rows[$dCode]['ytd']['child']       += (int) ($rr['children'] ?? 0);
                $rows[$dCode]['ytd']['discount']    += $discShare;

                if ($fYtd && $fYtd['room'] > 0) {
                    $rows[$dCode]['ytd']['room_rev']    += round($fYtd['room'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['food']        += round($fYtd['food'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['beverage']    += round($fYtd['bev'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['laundry']     += round($fYtd['laundry'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['tax_service'] += round($fYtd['tax'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['debit']       += round($fYtd['debit'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['credit']      += round($fYtd['credit'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['total_rev']   += round(($fYtd['debit'] - $fYtd['tax']) / $rDiv, 2);
                } else {
                    $estRev = round($ytdNights * $ppn, 2);
                    $rows[$dCode]['ytd']['room_rev']  += $estRev;
                    $rows[$dCode]['ytd']['total_rev'] += $estRev;
                }
            }
        }

        // Compute derived averages & Grand Total
        $grand = $makeBlankRow('TOTAL', 'Grand Total', '');
        ksort($rows);

        foreach ($rows as &$r) {
            foreach (['mtd', 'ytd'] as $p) {
                $rn = max(0, (int) $r[$p]['room_nights']);
                $st = max(0, (int) $r[$p]['stays']);
                $r[$p]['avg_room_rev']  = $rn > 0 ? round($r[$p]['room_rev'] / $rn, 2) : 0.0;
                $r[$p]['avg_room_rate'] = $rn > 0 ? round(($r[$p]['room_rev'] + $r[$p]['discount']) / $rn, 2) : 0.0;
                $r[$p]['los']           = $st > 0 ? round($rn / $st, 2) : 0.0;

                foreach (['room_nights', 'room_count', 'pax', 'child', 'stays', 'room_rev', 'total_rev', 'discount', 'tax_service', 'debit', 'credit', 'food', 'beverage', 'laundry'] as $k) {
                    $grand[$p][$k] += $r[$p][$k];
                }
            }
        }
        unset($r);

        foreach (['mtd', 'ytd'] as $p) {
            $rn = max(0, (int) $grand[$p]['room_nights']);
            $st = max(0, (int) $grand[$p]['stays']);
            $grand[$p]['avg_room_rev']  = $rn > 0 ? round($grand[$p]['room_rev'] / $rn, 2) : 0.0;
            $grand[$p]['avg_room_rate'] = $rn > 0 ? round(($grand[$p]['room_rev'] + $grand[$p]['discount']) / $rn, 2) : 0.0;
            $grand[$p]['los']           = $st > 0 ? round($rn / $st, 2) : 0.0;
        }

        return view('reports/segment_production', array_merge($this->viewData, [
            'title'      => ld('App.rpt_segment_title'),
            'dim'        => $dim,
            'month'      => $month,
            'year'       => $year,
            'prev_month' => (int) date('n', $prevTs),
            'prev_year'  => (int) date('Y', $prevTs),
            'next_month' => (int) date('n', $nextTs),
            'next_year'  => (int) date('Y', $nextTs),
            'cur_month'  => (int) date('n', strtotime($bizDate)),
            'cur_year'   => (int) date('Y', strtotime($bizDate)),
            'rows'       => array_values($rows),
            'grand'      => $grand,
        ]));
    }

    private function resolveDimensionKey(string $dim, array $rr): array
    {
        if ($dim === 'company') {
            $code = trim((string) ($rr['fo_co_code'] ?? ''));
            $name = trim((string) ($rr['fo_co_name'] ?: ($rr['company_name'] ?: ($rr['guest_company'] ?: 'Individual / Walk-In'))));
            $grp  = ! empty($rr['fo_co_segment']) ? strtoupper((string) $rr['fo_co_segment']) : (! empty($rr['is_group']) ? 'GROUP' : 'INDIVIDUAL');
            return [$code !== '' ? $code : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8) ?: 'INDV'), $name, $grp];
        }

        if ($dim === 'nationality') {
            $nat = trim((string) ($rr['nationality'] ?: 'Indonesia'));
            return [strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nat), 0, 3) ?: 'UNK'), $nat, 'NATIONALITY'];
        }

        if ($dim === 'source') {
            $src = trim((string) ($rr['source'] ?: 'Direct'));
            return [strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $src), 0, 6) ?: 'SRC'), $src, ! empty($rr['is_group']) ? 'GROUP' : 'TRANSIENT'];
        }

        if ($dim === 'room_type') {
            $code = trim((string) ($rr['rt_code'] ?: 'RT'));
            $name = trim((string) ($rr['rt_name'] ?: 'Unknown Type'));
            return [$code, $name, 'ROOM TYPE'];
        }

        if ($dim === 'room') {
            $num  = trim((string) ($rr['room_number'] ?: 'UNASSIGNED'));
            $name = $num === 'UNASSIGNED' ? 'Unassigned Room' : ('Room ' . $num);
            return [$num, $name, (string) ($rr['rt_code'] ?: 'ROOM')];
        }

        if ($dim === 'rate') {
            $code = trim((string) ($rr['rate_code'] ?: ($rr['rp_code'] ?: 'CUSTOM')));
            $name = trim((string) ($rr['rate_name'] ?: ($rr['rp_name'] ?: 'Custom Rate')));
            return [$code, $name, (string) ($rr['rp_code'] ?: 'RATE')];
        }

        // Default: Market Segment (VHP Standard Codes)
        $rpCode  = strtoupper((string) ($rr['rp_code'] ?? ''));
        $isGroup = ! empty($rr['is_group']);
        $src     = strtolower((string) ($rr['source'] ?? ''));
        $coSeg   = strtolower((string) ($rr['fo_co_segment'] ?? ''));

        if (str_contains($rpCode, 'COMP')) {
            return ['COM', 'Compliment', 'Compliment'];
        }
        if (str_contains($rpCode, 'HU') || str_contains($rpCode, 'HOUSE')) {
            return ['HU', 'HOUSE USE', 'HOUSE USE'];
        }

        if ($isGroup) {
            if (str_contains($coSeg, 'gov') || str_contains($src, 'gov')) {
                return ['GGOV', 'GRP - Government Segment', 'GROUP'];
            }
            if (str_contains($coSeg, 'travel') || str_contains($coSeg, 'agent') || str_contains($src, 'agent')) {
                return ['GTAG', 'GRP - Travel Agent', 'GROUP'];
            }
            if (str_contains($coSeg, 'corp') || str_contains($src, 'corp') || ! empty($rr['company_name']) || ! empty($rr['fo_company_id'])) {
                return ['GCOR', 'GRP - Corporate Segment', 'GROUP'];
            }
            return ['GOTH', 'GRP - Others', 'GROUP'];
        }

        if (str_contains($src, 'ota') || str_contains($src, 'traveloka') || str_contains($src, 'agoda') || str_contains($src, 'booking') || str_contains($src, 'tiket') || str_contains($src, 'trip')) {
            return ['FOTA', 'TRA - Online Travel Agent', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'gov') || str_contains($src, 'gov')) {
            return ['FGOV', 'TRA - Government', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'travel') || str_contains($coSeg, 'agent') || str_contains($src, 'agent')) {
            return ['FTAG', 'TRA - Travel Agent', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'corp') || str_contains($src, 'corp') || ! empty($rr['company_name']) || ! empty($rr['fo_company_id'])) {
            return ['FCOR', 'TRA - Corporate', 'TRANSIENT'];
        }
        if (str_contains($src, 'web')) {
            return ['IWEB', 'TRA - Direct Website', 'TRANSIENT'];
        }
        if (str_contains($src, 'walk') || str_contains($src, 'phone') || str_contains($src, 'direct') || str_contains($src, 'whatsapp')) {
            return ['FRET', 'TRA - Retail / Walk-In', 'TRANSIENT'];
        }

        return ['FOTH', 'TRA - Others Transient', 'TRANSIENT'];
    }

    // =========================================================================
    // 5. 7 DAYS FORECAST (reports/seven-days-forecast)
    // =========================================================================

    public function sevenDaysForecast(): string
    {
        $todayDate = $this->resolveBusinessDate(null);
        $rawStart  = trim((string) ($this->request->getGet('start_date') ?? ''));
        $startDate = $rawStart !== '' ? $this->resolveBusinessDate($rawStart) : $todayDate;

        $days = (int) ($this->request->getGet('days') ?? 7);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 7;
        }
        $endDate = date('Y-m-d', strtotime($startDate . ' +' . ($days - 1) . ' days'));

        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $dates[] = date('Y-m-d', strtotime($startDate . ' +' . $i . ' days'));
        }

        $db = \Config\Database::connect();

        $roomTypes = $db->table('pms_room_types')
            ->select('id, code, name, base_price')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $rooms = $db->table('pms_rooms')
            ->select('id, room_type_id')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $totalRooms = count($rooms);
        $roomTypeById = [];
        $roomsByType  = [];
        foreach ($roomTypes as $rt) {
            $rtId = (int) $rt['id'];
            $roomsByType[$rtId] = 0;
        }
        foreach ($rooms as $rm) {
            $rmId = (int) $rm['id'];
            $rtId = (int) $rm['room_type_id'];
            $roomTypeById[$rmId] = $rtId;
            $roomsByType[$rtId]  = ($roomsByType[$rtId] ?? 0) + 1;
        }

        // Active OOO / OOI blocks overlapping window
        $blocks = $db->table('pms_room_blocks')
            ->select('room_id, block_type, start_date, end_date')
            ->where('deleted_at', null)
            ->where('status !=', 'Cancelled')
            ->where('start_date <=', $endDate)
            ->where('end_date >=', $startDate)
            ->get()
            ->getResultArray();

        // Active Reservations / In-House / Expected Arrivals & Departures overlapping window
        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id AS rr_id, rr.reservation_id, rr.room_id, rr.room_type_id, rr.adults, rr.children, rr.price_per_night, rr.status AS rr_status, r.check_in_date, r.check_out_date, r.status AS res_status, r.is_group')
            ->join('pms_reservations r', 'r.id = rr.reservation_id', 'inner')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->whereIn('rr.status', ['Reserved', 'Checked-In', 'Occupied'])
            ->where('r.check_in_date <=', $endDate)
            ->where('r.check_out_date >=', $startDate)
            ->get()
            ->getResultArray();

        // Daily rate overrides if present
        $dailyRateMap = [];
        if (! empty($resRooms)) {
            $rrIds = array_map(static fn($x) => (int) $x['rr_id'], $resRooms);
            $drRows = $db->table('pms_reservation_daily_rates')
                ->select('reservation_room_id, stay_date, price_per_night')
                ->whereIn('reservation_room_id', $rrIds)
                ->where('stay_date >=', $startDate)
                ->where('stay_date <=', $endDate)
                ->get()
                ->getResultArray();
            foreach ($drRows as $dr) {
                $dailyRateMap[(int) $dr['reservation_room_id'] . '|' . (string) $dr['stay_date']] = (float) $dr['price_per_night'];
            }
        }

        $forecastRows = [];
        $summary = [
            'total_room_nights_avail' => 0,
            'total_salable_nights'    => 0,
            'total_sold_nights'       => 0,
            'total_arrivals'          => 0,
            'total_departures'        => 0,
            'total_revenue'           => 0.0,
            'total_ooo'               => 0,
            'total_ooi'               => 0,
        ];

        foreach ($dates as $d) {
            $oooTotal = 0;
            $ooiTotal = 0;
            $oooByType = [];
            $ooiByType = [];

            foreach ($blocks as $b) {
                if ((string) $b['start_date'] <= $d && (string) $b['end_date'] >= $d) {
                    $rtId = $roomTypeById[(int) $b['room_id']] ?? 0;
                    if ($b['block_type'] === 'OOO') {
                        $oooTotal++;
                        if ($rtId > 0) {
                            $oooByType[$rtId] = ($oooByType[$rtId] ?? 0) + 1;
                        }
                    } else {
                        $ooiTotal++;
                        if ($rtId > 0) {
                            $ooiByType[$rtId] = ($ooiByType[$rtId] ?? 0) + 1;
                        }
                    }
                }
            }

            $salable = max(0, $totalRooms - $oooTotal - $ooiTotal);

            $stayover   = 0;
            $arrivals   = 0;
            $arrPax     = 0;
            $departures = 0;
            $depPax     = 0;
            $sold       = 0;
            $checkedIn  = 0;
            $reserved   = 0;
            $fit        = 0;
            $group      = 0;
            $pax        = 0;
            $revenue    = 0.0;
            $soldByType = [];

            foreach ($resRooms as $rr) {
                $ci = (string) $rr['check_in_date'];
                $co = (string) $rr['check_out_date'];
                $rtId = (int) ($rr['room_type_id'] ?: ($roomTypeById[(int) ($rr['room_id'] ?? 0)] ?? 0));
                $rowPax = max(1, (int) ($rr['adults'] ?? 1)) + max(0, (int) ($rr['children'] ?? 0));

                if ($ci === $d) {
                    $arrivals++;
                    $arrPax += $rowPax;
                }
                if ($co === $d) {
                    $departures++;
                    $depPax += $rowPax;
                }

                // Occupied night: check_in_date <= d < check_out_date
                if ($ci <= $d && $co > $d) {
                    $sold++;
                    $pax += $rowPax;
                    if ($ci < $d) {
                        $stayover++;
                    }
                    if ($rr['res_status'] === 'Checked-In' || in_array($rr['rr_status'], ['Checked-In', 'Occupied'], true)) {
                        $checkedIn++;
                    } else {
                        $reserved++;
                    }
                    if (! empty($rr['is_group'])) {
                        $group++;
                    } else {
                        $fit++;
                    }

                    $rateKey = (int) $rr['rr_id'] . '|' . $d;
                    $nightly = $dailyRateMap[$rateKey] ?? (float) ($rr['price_per_night'] ?? 0);
                    $revenue += $nightly;

                    if ($rtId > 0) {
                        $soldByType[$rtId] = ($soldByType[$rtId] ?? 0) + 1;
                    }
                }
            }

            $available = max(0, $salable - $sold);
            $occPct    = $salable > 0 ? round(($sold / $salable) * 100, 1) : 0.0;
            $adr       = $sold > 0 ? ($revenue / $sold) : 0.0;
            $revpar    = $salable > 0 ? ($revenue / $salable) : 0.0;

            $byType = [];
            foreach ($roomTypes as $rt) {
                $rtId   = (int) $rt['id'];
                $rtTot  = $roomsByType[$rtId] ?? 0;
                $rtSal  = max(0, $rtTot - ($oooByType[$rtId] ?? 0) - ($ooiByType[$rtId] ?? 0));
                $rtSold = $soldByType[$rtId] ?? 0;
                $byType[$rtId] = [
                    'total'     => $rtTot,
                    'salable'   => $rtSal,
                    'sold'      => $rtSold,
                    'available' => max(0, $rtSal - $rtSold),
                ];
            }

            $forecastRows[] = [
                'date'              => $d,
                'day_name'          => date('D', strtotime($d)),
                'is_weekend'        => in_array((int) date('N', strtotime($d)), [6, 7], true),
                'is_today'          => ($d === $todayDate),
                'total_rooms'       => $totalRooms,
                'ooo_rooms'         => $oooTotal,
                'ooi_rooms'         => $ooiTotal,
                'salable_rooms'     => $salable,
                'stayover_rooms'    => $stayover,
                'arrivals_rooms'    => $arrivals,
                'arrivals_pax'      => $arrPax,
                'departures_rooms'  => $departures,
                'departures_pax'    => $depPax,
                'sold_rooms'        => $sold,
                'checked_in_rooms'  => $checkedIn,
                'reserved_rooms'    => $reserved,
                'fit_rooms'         => $fit,
                'group_rooms'       => $group,
                'available_rooms'   => $available,
                'occ_pct'           => $occPct,
                'projected_revenue' => $revenue,
                'adr'               => $adr,
                'revpar'            => $revpar,
                'inhouse_pax'       => $pax,
                'by_type'           => $byType,
            ];

            $summary['total_room_nights_avail'] += $available;
            $summary['total_salable_nights']    += $salable;
            $summary['total_sold_nights']       += $sold;
            $summary['total_arrivals']          += $arrivals;
            $summary['total_departures']        += $departures;
            $summary['total_revenue']           += $revenue;
            $summary['total_ooo']               += $oooTotal;
            $summary['total_ooi']               += $ooiTotal;
        }

        $summary['avg_occ_pct'] = $summary['total_salable_nights'] > 0
            ? round(($summary['total_sold_nights'] / $summary['total_salable_nights']) * 100, 1)
            : 0.0;
        $summary['avg_adr'] = $summary['total_sold_nights'] > 0
            ? ($summary['total_revenue'] / $summary['total_sold_nights'])
            : 0.0;
        $summary['avg_revpar'] = $summary['total_salable_nights'] > 0
            ? ($summary['total_revenue'] / $summary['total_salable_nights'])
            : 0.0;

        return view('reports/seven_days_forecast', array_merge($this->viewData, [
            'title'         => $days . ' Days Forecast',
            'today_date'    => $todayDate,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'days'          => $days,
            'prev_start'    => date('Y-m-d', strtotime($startDate . ' -' . $days . ' days')),
            'next_start'    => date('Y-m-d', strtotime($startDate . ' +' . $days . ' days')),
            'room_types'    => $roomTypes,
            'rooms_by_type' => $roomsByType,
            'forecast_rows' => $forecastRows,
            'summary'       => $summary,
        ]));
    }

    // =========================================================================
    // 6. COMPETITOR ANALYSIS / COMPSET (reports/competitor-analysis)
    // =========================================================================

    public function competitorAnalysis(): string
    {
        $todayDate  = $this->resolveBusinessDate(null);
        $rawDate    = trim((string) ($this->request->getGet('date') ?? ''));
        $surveyDate = $rawDate !== '' ? $this->resolveBusinessDate($rawDate) : $todayDate;

        $db = \Config\Database::connect();

        // 1. Our Hotel Name & Live Metrics on $surveyDate
        $hotelRow = $db->table('pms_property_settings')
            ->select('hotel_name')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();
        $hotelName = ! empty($hotelRow['hotel_name']) ? (string) $hotelRow['hotel_name'] : 'Our Hotel (OnePMS)';

        $ourTotalRooms = $db->table('pms_rooms')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->countAllResults();

        $blockedToday = $db->table('pms_room_blocks')
            ->where('deleted_at', null)
            ->where('status !=', 'Cancelled')
            ->where('start_date <=', $surveyDate)
            ->where('end_date >=', $surveyDate)
            ->countAllResults();

        $ourSalable = max(0, $ourTotalRooms - $blockedToday);

        $ourResRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id AS rr_id, rr.price_per_night')
            ->join('pms_reservations r', 'r.id = rr.reservation_id', 'inner')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In', 'Checked-Out'])
            ->whereIn('rr.status', ['Reserved', 'Checked-In', 'Occupied', 'Checked-Out'])
            ->where('r.check_in_date <=', $surveyDate)
            ->where('r.check_out_date >', $surveyDate)
            ->get()
            ->getResultArray();

        $ourSold = count($ourResRooms);
        $ourRevenue = 0.0;
        if ($ourSold > 0) {
            $rrIds = array_map(static fn($x) => (int) $x['rr_id'], $ourResRooms);
            $drMap = [];
            foreach ($db->table('pms_reservation_daily_rates')
                ->select('reservation_room_id, price_per_night')
                ->whereIn('reservation_room_id', $rrIds)
                ->where('stay_date', $surveyDate)
                ->get()->getResultArray() as $dr) {
                $drMap[(int) $dr['reservation_room_id']] = (float) $dr['price_per_night'];
            }
            foreach ($ourResRooms as $rr) {
                $ourRevenue += $drMap[(int) $rr['rr_id']] ?? (float) ($rr['price_per_night'] ?? 0);
            }
        }

        // Our average published BAR rate from active room types
        $avgBaseRow = $db->table('pms_room_types')
            ->selectAvg('base_price', 'avg_base')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();
        $ourBarRate = (float) ($avgBaseRow['avg_base'] ?? 0);

        $ourOccPct = $ourSalable > 0 ? round(($ourSold / $ourSalable) * 100, 1) : 0.0;
        $ourAdr    = $ourSold > 0 ? ($ourRevenue / $ourSold) : $ourBarRate;
        $ourRevpar = $ourSalable > 0 ? ($ourRevenue / $ourSalable) : 0.0;

        // 2. Competitor Master List
        $competitors = $db->table('pms_competitors')
            ->where('deleted_at', null)
            ->orderBy('is_active', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // 3. Competitor Rates on $surveyDate
        $ratesToday = [];
        foreach ($db->table('pms_competitor_rates')
            ->where('survey_date', $surveyDate)
            ->get()->getResultArray() as $r) {
            $ratesToday[(int) $r['competitor_id']] = $r;
        }

        // 4. 7-Day Trend starting from $surveyDate
        $trendDates = [];
        for ($i = 0; $i < 7; $i++) {
            $trendDates[] = date('Y-m-d', strtotime($surveyDate . ' +' . $i . ' days'));
        }
        $trendEnd = end($trendDates);

        $trendRates = [];
        foreach ($db->table('pms_competitor_rates')
            ->where('survey_date >=', $surveyDate)
            ->where('survey_date <=', $trendEnd)
            ->get()->getResultArray() as $tr) {
            $trendRates[(int) $tr['competitor_id']][(string) $tr['survey_date']] = $tr;
        }

        // Build CompSet rows & compute CompSet Averages + MPI / ARI / RGI
        $compRows = [];
        $sumOcc = 0.0;
        $cntOcc = 0;
        $sumBar = 0.0;
        $cntBar = 0;
        $sumAdr = 0.0;
        $cntAdr = 0;
        $sumRevpar = 0.0;
        $cntRevpar = 0;

        foreach ($competitors as $c) {
            $cId = (int) $c['id'];
            $rt  = $ratesToday[$cId] ?? null;

            $occ    = $rt ? (float) $rt['occ_pct'] : 0.0;
            $bar    = $rt ? (float) $rt['published_rate'] : 0.0;
            $ota    = $rt ? (float) $rt['ota_rate'] : 0.0;
            $corp   = $rt ? (float) $rt['corp_rate'] : 0.0;
            $adr    = $rt ? ((float) $rt['adr'] > 0 ? (float) $rt['adr'] : $bar) : 0.0;
            $revpar = $rt ? ((float) $rt['revpar'] > 0 ? (float) $rt['revpar'] : ($adr * ($occ / 100))) : 0.0;

            if (! empty($c['is_active']) && $rt) {
                if ($occ > 0) {
                    $sumOcc += $occ;
                    $cntOcc++;
                }
                if ($bar > 0) {
                    $sumBar += $bar;
                    $cntBar++;
                }
                if ($adr > 0) {
                    $sumAdr += $adr;
                    $cntAdr++;
                }
                if ($revpar > 0) {
                    $sumRevpar += $revpar;
                    $cntRevpar++;
                }
            }

            $compRows[] = [
                'competitor'     => $c,
                'has_rate'       => $rt !== null,
                'occ_pct'        => $occ,
                'rooms_sold'     => $rt ? (int) $rt['rooms_sold'] : (int) round(((int) $c['total_rooms']) * ($occ / 100)),
                'published_rate' => $bar,
                'ota_rate'       => $ota,
                'corp_rate'      => $corp,
                'adr'            => $adr,
                'revpar'         => $revpar,
                'source'         => $rt['source'] ?? '-',
                'notes'          => $rt['notes'] ?? '',
                'rate_gap'       => $bar > 0 ? ($ourBarRate - $bar) : 0.0,
            ];
        }

        $csOcc    = $cntOcc > 0 ? round($sumOcc / $cntOcc, 1) : 0.0;
        $csBar    = $cntBar > 0 ? ($sumBar / $cntBar) : 0.0;
        $csAdr    = $cntAdr > 0 ? ($sumAdr / $cntAdr) : 0.0;
        $csRevpar = $cntRevpar > 0 ? ($sumRevpar / $cntRevpar) : 0.0;

        $mpi = $csOcc > 0 ? round(($ourOccPct / $csOcc) * 100, 1) : 0.0;
        $ari = $csAdr > 0 ? round(($ourAdr / $csAdr) * 100, 1) : 0.0;
        $rgi = $csRevpar > 0 ? round(($ourRevpar / $csRevpar) * 100, 1) : 0.0;

        return view('reports/competitor_analysis', array_merge($this->viewData, [
            'title'        => 'Competitor Analysis',
            'today_date'   => $todayDate,
            'survey_date'  => $surveyDate,
            'prev_date'    => date('Y-m-d', strtotime($surveyDate . ' -1 day')),
            'next_date'    => date('Y-m-d', strtotime($surveyDate . ' +1 day')),
            'hotel_name'   => $hotelName,
            'our_metrics'  => [
                'total_rooms' => $ourTotalRooms,
                'salable'     => $ourSalable,
                'sold'        => $ourSold,
                'occ_pct'     => $ourOccPct,
                'bar_rate'    => $ourBarRate,
                'adr'         => $ourAdr,
                'revpar'      => $ourRevpar,
            ],
            'compset_avg'  => [
                'occ_pct'  => $csOcc,
                'bar_rate' => $csBar,
                'adr'      => $csAdr,
                'revpar'   => $csRevpar,
                'mpi'      => $mpi,
                'ari'      => $ari,
                'rgi'      => $rgi,
            ],
            'comp_rows'    => $compRows,
            'competitors'  => $competitors,
            'trend_dates'  => $trendDates,
            'trend_rates'  => $trendRates,
        ]));
    }

    public function saveCompetitor()
    {
        $db   = \Config\Database::connect();
        $now  = date('Y-m-d H:i:s');
        $id   = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) ($this->request->getPost('name') ?? ''));

        if ($name === '') {
            return redirect()->back()->with('error', 'Nama hotel kompetitor wajib diisi.');
        }

        $data = [
            'name'        => $name,
            'star_rating' => max(1, min(5, (int) ($this->request->getPost('star_rating') ?? 3))),
            'total_rooms' => max(1, (int) ($this->request->getPost('total_rooms') ?? 50)),
            'distance_km' => max(0, (float) ($this->request->getPost('distance_km') ?? 1.0)),
            'location'    => trim((string) ($this->request->getPost('location') ?? '')),
            'category'    => trim((string) ($this->request->getPost('category') ?? 'Direct')) ?: 'Direct',
            'notes'       => trim((string) ($this->request->getPost('notes') ?? '')),
            'is_active'   => $this->request->getPost('is_active') !== null ? (int) $this->request->getPost('is_active') : 1,
            'updated_at'  => $now,
        ];

        if ($id > 0) {
            $db->table('pms_competitors')->where('id', $id)->update($data);
            $msg = 'Data kompetitor berhasil diperbarui.';
        } else {
            $data['created_at'] = $now;
            $db->table('pms_competitors')->insert($data);
            $msg = 'Kompetitor baru berhasil ditambahkan.';
        }

        $surveyDate = trim((string) ($this->request->getPost('survey_date') ?? ''));
        $redir = 'reports/competitor-analysis' . ($surveyDate !== '' ? '?date=' . urlencode($surveyDate) : '');

        return redirect()->to(base_url($redir))->with('success', $msg);
    }

    public function deleteCompetitor(int $id)
    {
        $db = \Config\Database::connect();
        $db->table('pms_competitors')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Kompetitor dihapus.');
    }

    public function saveCompetitorRate()
    {
        $db           = \Config\Database::connect();
        $now          = date('Y-m-d H:i:s');
        $competitorId = (int) ($this->request->getPost('competitor_id') ?? 0);
        $surveyDate   = trim((string) ($this->request->getPost('survey_date') ?? ''));
        $surveyDate   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $surveyDate) ? $surveyDate : $this->resolveBusinessDate(null);

        $comp = $db->table('pms_competitors')
            ->where('id', $competitorId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $comp) {
            return redirect()->back()->with('error', 'Kompetitor tidak ditemukan.');
        }

        $occPct   = max(0, min(100, (float) ($this->request->getPost('occ_pct') ?? 0)));
        $pubRate  = max(0, (float) ($this->request->getPost('published_rate') ?? 0));
        $otaRate  = max(0, (float) ($this->request->getPost('ota_rate') ?? 0));
        $corpRate = max(0, (float) ($this->request->getPost('corp_rate') ?? 0));
        $adr      = max(0, (float) ($this->request->getPost('adr') ?? 0));
        if ($adr <= 0 && $pubRate > 0) {
            $adr = $pubRate;
        }
        $roomsSold = (int) round(((int) ($comp['total_rooms'] ?? 0)) * ($occPct / 100));
        $revpar    = round($adr * ($occPct / 100), 2);

        $payload = [
            'competitor_id'  => $competitorId,
            'survey_date'    => $surveyDate,
            'occ_pct'        => $occPct,
            'rooms_sold'     => $roomsSold,
            'published_rate' => $pubRate,
            'ota_rate'       => $otaRate,
            'corp_rate'      => $corpRate,
            'adr'            => $adr,
            'revpar'         => $revpar,
            'source'         => trim((string) ($this->request->getPost('source') ?? 'OTA Check')) ?: 'OTA Check',
            'notes'          => trim((string) ($this->request->getPost('notes') ?? '')),
            'created_by'     => (int) (session('pms_user_id') ?? 0) ?: null,
            'updated_at'     => $now,
        ];

        $existing = $db->table('pms_competitor_rates')
            ->where('competitor_id', $competitorId)
            ->where('survey_date', $surveyDate)
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('pms_competitor_rates')->where('id', (int) $existing['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $db->table('pms_competitor_rates')->insert($payload);
        }

        return redirect()->to(base_url('reports/competitor-analysis?date=' . urlencode($surveyDate)))
            ->with('success', 'Data rate & okupansi ' . $comp['name'] . ' berhasil disimpan.');
    }
}
