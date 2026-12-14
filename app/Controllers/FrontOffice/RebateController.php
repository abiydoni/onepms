<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\FolioModel;
use App\Models\FolioRebateRequestModel;
use App\Models\JournalEntryModel;
use App\Models\RebateReasonModel;
use App\Models\TransactionTypeModel;

class RebateController extends BaseController
{
    protected FolioRebateRequestModel $reqModel;
    protected RebateReasonModel $reasonModel;
    protected FolioModel $folioModel;
    protected TransactionTypeModel $txTypeModel;

    public function __construct()
    {
        $this->reqModel    = new FolioRebateRequestModel();
        $this->reasonModel = new RebateReasonModel();
        $this->folioModel  = new FolioModel();
        $this->txTypeModel = new TransactionTypeModel();
    }

    /**
     * Resolve current logged-in user's role keys and superadmin flag from DB.
     */
    private function getApprovalCapabilities(): array
    {
        $userId = (int) (session('pms_user_id') ?? session('user_id') ?? 0);
        if ($userId <= 0) {
            return ['is_super' => false, 'can_l1' => false, 'can_final' => false, 'role_keys' => []];
        }

        $db   = \Config\Database::connect();
        $rows = $db->table('pms_user_roles ur')
            ->select('r.role_key, r.is_superadmin')
            ->join('pms_roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $userId)
            ->where('r.deleted_at', null)
            ->where('r.is_active', 1)
            ->get()->getResultArray();

        $roleKeys = [];
        $isSuper  = false;
        foreach ($rows as $r) {
            $roleKeys[] = (string) $r['role_key'];
            if ((int) ($r['is_superadmin'] ?? 0) === 1 || $r['role_key'] === 'superadmin') {
                $isSuper = true;
            }
        }

        // Stage 2 (Dept Head / Operational Verification): FOM, OM, FBM, EHK, GM, Superadmin
        $l1Roles = ['superadmin', 'fom', 'om', 'fbm', 'ehk', 'manager'];
        // Stage 3 (Finance / Executive Final Approval & Posting): Income Auditor, Chief Accountant, GM, Superadmin
        $finalRoles = ['superadmin', 'auditor', 'ca', 'manager'];

        return [
            'is_super'  => $isSuper,
            'can_l1'    => $isSuper || ! empty(array_intersect($roleKeys, $l1Roles)),
            'can_final' => $isSuper || ! empty(array_intersect($roleKeys, $finalRoles)),
            'role_keys' => $roleKeys,
        ];
    }

    // =========================================================================
    // 1. REBATE & ALLOWANCE APPROVAL QUEUE (front-office/rebate-approval)
    // =========================================================================
    public function index()
    {
        $db           = \Config\Database::connect();
        $statusFilter = trim((string) ($this->request->getGet('status') ?: ''));
        $search       = trim((string) ($this->request->getGet('q') ?: ''));

        $qb = $db->table('pms_folio_rebate_requests rr')
            ->select('rr.*,
                res.booking_code, res.status AS res_status,
                g.first_name, g.last_name,
                rm.room_number,
                coa.code AS coa_code, coa.name AS coa_name,
                u1.full_name AS requester_name,
                u2.full_name AS l1_name,
                u3.full_name AS final_name,
                u4.full_name AS rejecter_name')
            ->join('pms_reservations res', 'res.id = rr.reservation_id', 'left')
            ->join('pms_guests g', 'g.id = res.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_coa coa', 'coa.id = rr.contra_coa_id', 'left')
            ->join('pms_users u1', 'u1.id = rr.requested_by', 'left')
            ->join('pms_users u2', 'u2.id = rr.verified_l1_by', 'left')
            ->join('pms_users u3', 'u3.id = rr.approved_final_by', 'left')
            ->join('pms_users u4', 'u4.id = rr.rejected_by', 'left')
            ->where('rr.deleted_at', null);

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $qb->where('rr.status', $statusFilter);
        }
        if ($search !== '') {
            $qb->groupStart()
                ->like('rr.voucher_no', $search)
                ->orLike('res.booking_code', $search)
                ->orLike('g.first_name', $search)
                ->orLike('g.last_name', $search)
                ->orLike('rr.reason_category', $search)
                ->orLike('rr.original_description', $search)
            ->groupEnd();
        }

        $requests = $qb->orderBy("FIELD(rr.status, 'Pending L1', 'Pending Final', 'Approved', 'Rejected')", '', false)
            ->orderBy('rr.id', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        // KPI counts across all non-deleted requests
        $kpiRows = $db->table('pms_folio_rebate_requests')
            ->select('status, COUNT(*) AS cnt, SUM(rebate_amount) AS sum_amt')
            ->where('deleted_at', null)
            ->groupBy('status')
            ->get()->getResultArray();

        $kpi = [
            'pending_l1'    => 0,
            'pending_final' => 0,
            'approved'      => 0,
            'rejected'      => 0,
            'approved_amt'  => 0.0,
        ];
        foreach ($kpiRows as $kr) {
            if ($kr['status'] === FolioRebateRequestModel::STATUS_PENDING_L1) {
                $kpi['pending_l1'] = (int) $kr['cnt'];
            } elseif ($kr['status'] === FolioRebateRequestModel::STATUS_PENDING_FINAL) {
                $kpi['pending_final'] = (int) $kr['cnt'];
            } elseif ($kr['status'] === FolioRebateRequestModel::STATUS_APPROVED) {
                $kpi['approved']     = (int) $kr['cnt'];
                $kpi['approved_amt'] = (float) ($kr['sum_amt'] ?? 0);
            } elseif ($kr['status'] === FolioRebateRequestModel::STATUS_REJECTED) {
                $kpi['rejected'] = (int) $kr['cnt'];
            }
        }

        $caps = $this->getApprovalCapabilities();

        $this->viewData['title']         = ld('App.rebate_approval_title');
        $this->viewData['requests']      = $requests;
        $this->viewData['kpi']           = $kpi;
        $this->viewData['reasons']       = $this->reasonModel->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $this->viewData['caps']          = $caps;
        $this->viewData['status_filter'] = $statusFilter;
        $this->viewData['search']        = $search;

        return view('front_office/folio/rebate_approval', $this->viewData);
    }

    // =========================================================================
    // 2. STAGE 2 — VERIFIKASI DEPT HEAD (FOM / OM / Dept Head)
    // =========================================================================
    public function verifyL1(int $id)
    {
        $caps = $this->getApprovalCapabilities();
        if (! $caps['can_l1']) {
            return redirect()->back()->with('error', ld('App.rebate_err_no_l1_perm'));
        }

        $req = $this->reqModel->find($id);
        if (! $req || $req['status'] !== FolioRebateRequestModel::STATUS_PENDING_L1) {
            return redirect()->back()->with('error', ld('App.rebate_err_invalid_stage'));
        }

        $userId = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $notes  = trim((string) $this->request->getPost('notes'));

        $this->reqModel->update($id, [
            'status'            => FolioRebateRequestModel::STATUS_PENDING_FINAL,
            'verified_l1_by'    => $userId,
            'verified_l1_at'    => $this->getBusinessTimestamp(),
            'verified_l1_notes' => $notes !== '' ? $notes : null,
        ]);

        return redirect()->back()->with('success', str_replace('{no}', (string) $req['voucher_no'], ld('App.rebate_msg_verified_l1')));
    }

    // =========================================================================
    // 3. STAGE 3 — FINAL APPROVAL (Income Audit / CA / GM) -> POST TO FOLIO & GL
    // =========================================================================
    public function approveFinal(int $id)
    {
        $caps = $this->getApprovalCapabilities();
        if (! $caps['can_final']) {
            return redirect()->back()->with('error', ld('App.rebate_err_no_final_perm'));
        }

        $req = $this->reqModel->find($id);
        if (! $req || $req['status'] !== FolioRebateRequestModel::STATUS_PENDING_FINAL) {
            return redirect()->back()->with('error', ld('App.rebate_err_need_l1_first'));
        }

        $reservationId = (int) $req['reservation_id'];
        $amount        = round((float) $req['rebate_amount'], 2);
        $contraCoaId   = ! empty($req['contra_coa_id'])
            ? (int) $req['contra_coa_id']
            : JournalEntryModel::resolveCoaId(['41019', '41010']);
        $userId        = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $notes         = trim((string) $this->request->getPost('notes'));

        // Ensure REBATE transaction type exists (CREDIT, DR 41019 / CR 11020)
        $rebateTx = $this->txTypeModel->where('code', 'REBATE')->first()
            ?: $this->txTypeModel->where('code', 'DISCOUNT')->first();
        if (! $rebateTx) {
            $arCoaId    = JournalEntryModel::resolveCoaId(['11020', '11010']);
            $allowCoaId = JournalEntryModel::resolveCoaId(['41019', '41010']);
            $newTxId    = (int) $this->txTypeModel->insert([
                'code'          => 'REBATE',
                'name'          => 'Rebate / Allowance',
                'type'          => 'CREDIT',
                'coa_id'        => $allowCoaId,
                'debit_coa_id'  => $allowCoaId,
                'credit_coa_id' => $arCoaId,
            ], true);
            $rebateTx = $this->txTypeModel->find($newTxId);
        }

        $desc = '[' . $req['voucher_no'] . '] Rebate (' . $req['reason_category'] . ') — '
            . $req['original_description'] . ': ' . $req['reason_detail'];

        $db = \Config\Database::connect();
        $db->transStart();

        // 1. Post official CREDIT REBATE row to Guest Folio
        $postedFolioId = (int) $this->folioModel->insert([
            'reservation_id'      => $reservationId,
            'room_id'             => ! empty($req['room_id']) ? (int) $req['room_id'] : null,
            'transaction_type_id' => (int) $rebateTx['id'],
            'coa_id'              => $contraCoaId,
            'description'         => $desc,
            'qty'                 => 1,
            'amount'              => $amount,
            'subtotal'            => $amount,
            'discount_amount'     => 0,
            'tax_rate'            => 0,
            'tax_amount'          => 0,
            'total_amount'        => $amount,
            'is_paid'             => 1,
            'created_by'          => $userId,
        ], true);

        // 2. Post balanced USALI DRAFT Journal (DR 41019/42099 Allowances / CR 11020 AR Guest Ledger)
        JournalEntryModel::postForFolio($postedFolioId, $contraCoaId);

        // 3. Recalculate Reservation Folio Balance
        $this->folioModel->recalculateReservationFinancials($reservationId);

        // 4. Mark Rebate Request Approved & link posted_folio_id
        $this->reqModel->update($id, [
            'status'               => FolioRebateRequestModel::STATUS_APPROVED,
            'approved_final_by'    => $userId,
            'approved_final_at'    => $this->getBusinessTimestamp(),
            'approved_final_notes' => $notes !== '' ? $notes : null,
            'posted_folio_id'      => $postedFolioId,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.save_error'));
        }

        return redirect()->back()->with('success', str_replace('{no}', (string) $req['voucher_no'], ld('App.rebate_msg_approved_posted')));
    }

    // =========================================================================
    // 4. REJECT REQUEST (at Stage 2 or Stage 3)
    // =========================================================================
    public function reject(int $id)
    {
        $req = $this->reqModel->find($id);
        if (! $req || ! in_array($req['status'], [FolioRebateRequestModel::STATUS_PENDING_L1, FolioRebateRequestModel::STATUS_PENDING_FINAL], true)) {
            return redirect()->back()->with('error', ld('App.rebate_err_invalid_stage'));
        }

        $caps = $this->getApprovalCapabilities();
        $allowed = ($req['status'] === FolioRebateRequestModel::STATUS_PENDING_L1 && $caps['can_l1'])
            || ($req['status'] === FolioRebateRequestModel::STATUS_PENDING_FINAL && $caps['can_final']);

        if (! $allowed) {
            return redirect()->back()->with('error', ld('App.rebate_err_no_final_perm'));
        }

        $reason = trim((string) $this->request->getPost('rejection_reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', ld('App.rebate_err_reject_reason_req'));
        }

        $userId = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $this->reqModel->update($id, [
            'status'           => FolioRebateRequestModel::STATUS_REJECTED,
            'rejected_by'      => $userId,
            'rejected_at'      => $this->getBusinessTimestamp(),
            'rejection_reason' => $reason,
        ]);

        return redirect()->back()->with('success', str_replace('{no}', (string) $req['voucher_no'], ld('App.rebate_msg_rejected')));
    }

    // =========================================================================
    // 5. PRINTABLE OFFICIAL REBATE / ALLOWANCE VOUCHER
    // =========================================================================
    public function voucher(int $id)
    {
        $db  = \Config\Database::connect();
        $req = $db->table('pms_folio_rebate_requests rr')
            ->select('rr.*,
                res.booking_code, res.check_in_date, res.check_out_date, res.company_name, res.group_name,
                g.first_name, g.last_name, g.phone AS guest_phone,
                rm.room_number,
                coa.code AS coa_code, coa.name AS coa_name,
                u1.full_name AS requester_name,
                u2.full_name AS l1_name,
                u3.full_name AS final_name,
                u4.full_name AS rejecter_name')
            ->join('pms_reservations res', 'res.id = rr.reservation_id', 'left')
            ->join('pms_guests g', 'g.id = res.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_coa coa', 'coa.id = rr.contra_coa_id', 'left')
            ->join('pms_users u1', 'u1.id = rr.requested_by', 'left')
            ->join('pms_users u2', 'u2.id = rr.verified_l1_by', 'left')
            ->join('pms_users u3', 'u3.id = rr.approved_final_by', 'left')
            ->join('pms_users u4', 'u4.id = rr.rejected_by', 'left')
            ->where('rr.id', $id)
            ->where('rr.deleted_at', null)
            ->get()->getRowArray();

        if (! $req) {
            return redirect()->to('front-office/rebate-approval')->with('error', ld('App.no_data'));
        }

        $property = $db->table('pms_property_settings')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray() ?? [];

        return view('front_office/folio/rebate_voucher', [
            'req'      => $req,
            'property' => $property,
        ]);
    }

    // =========================================================================
    // 6. MASTER REBATE REASON CATEGORIES (DB-Driven)
    // =========================================================================
    public function storeReason()
    {
        $code   = strtoupper(preg_replace('/[^A-Z0-9_]/', '', strtoupper(trim((string) $this->request->getPost('code')))));
        $nameId = trim((string) $this->request->getPost('name_id'));
        $nameEn = trim((string) $this->request->getPost('name_en')) ?: $nameId;

        if ($code === '' || $nameId === '') {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }
        if ($this->reasonModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $this->reasonModel->insert([
            'code'       => $code,
            'name_id'    => $nameId,
            'name_en'    => $nameEn,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 10),
            'is_active'  => 1,
        ]);

        return redirect()->back()->with('success', ld('App.rebate_reason_saved'));
    }

    public function deleteReason(int $id)
    {
        if (! $this->reasonModel->find($id)) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $this->reasonModel->delete($id);
        return redirect()->back()->with('success', ld('App.msg_deleted'));
    }
}
