<?php

namespace App\Controllers\Housekeeping;

use App\Controllers\BaseController;
use App\Models\FolioModel;
use App\Models\HkGuestLaundryModel;
use App\Models\HkLinenItemModel;
use App\Models\HkLinenLaundryItemModel;
use App\Models\HkLinenLaundryModel;
use App\Models\HkMasterOptionModel;
use App\Models\JournalEntryModel;
use App\Models\TaxServiceModel;

class LinenController extends BaseController
{
    protected HkLinenItemModel $linenModel;
    protected HkLinenLaundryModel $batchModel;
    protected HkLinenLaundryItemModel $batchItemModel;
    protected HkGuestLaundryModel $guestLaundryModel;
    protected HkMasterOptionModel $optionModel;

    public function __construct()
    {
        $this->linenModel        = new HkLinenItemModel();
        $this->batchModel        = new HkLinenLaundryModel();
        $this->batchItemModel    = new HkLinenLaundryItemModel();
        $this->guestLaundryModel = new HkGuestLaundryModel();
        $this->optionModel       = new HkMasterOptionModel();
    }

    /**
     * Load Linen Categories dynamically from pms_hk_master_options (option_group='linen_category').
     *
     * @return array<string, string> code => localized label
     */
    private function getLinenCategoryMap(): array
    {
        $opts = $this->optionModel->getGroupOptions('linen_category');
        $map  = [];
        foreach ($opts as $o) {
            $map[$o['code']] = $o['label'];
        }
        return $map;
    }

    /**
     * Load Guest Laundry Service Types dynamically from pms_hk_master_options (option_group='laundry_service').
     */
    private function getLaundryServiceOptions(): array
    {
        return $this->optionModel->getGroupOptions('laundry_service');
    }

    // =========================================================================
    // 1. LINEN STOCK (housekeeping/linen-stock)
    // =========================================================================
    public function linenStock()
    {
        $categories = $this->getLinenCategoryMap();
        $cat        = trim((string) ($this->request->getGet('category') ?: ''));
        $search     = trim((string) ($this->request->getGet('q') ?: ''));

        $qb = $this->linenModel->builder()->where('deleted_at', null);
        if ($cat !== '' && array_key_exists($cat, $categories)) {
            $qb->where('category', $cat);
        }
        if ($search !== '') {
            $qb->groupStart()
                ->like('code', $search)
                ->orLike('name', $search)
            ->groupEnd();
        }
        $items = $qb->orderBy('category', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();

        $allItems = $this->linenModel->findAll();
        $kpi = ['clean' => 0, 'dirty' => 0, 'in_laundry' => 0, 'damaged' => 0];
        foreach ($allItems as $li) {
            $kpi['clean']      += (int) ($li['qty_clean'] ?? 0);
            $kpi['dirty']      += (int) ($li['qty_dirty'] ?? 0);
            $kpi['in_laundry'] += (int) ($li['qty_in_laundry'] ?? 0);
            $kpi['damaged']    += (int) ($li['qty_damaged'] ?? 0);
        }

        $this->viewData['title']      = ld('App.hk_linen_stock_title');
        $this->viewData['items']      = $items;
        $this->viewData['kpi']        = $kpi;
        $this->viewData['categories'] = $categories;
        $this->viewData['category']   = $cat;
        $this->viewData['search']     = $search;

        return view('housekeeping/linen_stock', $this->viewData);
    }

    public function storeLinen()
    {
        $categories = $this->getLinenCategoryMap();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }
        if ($this->linenModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $cat = trim((string) $this->request->getPost('category')) ?: 'bed_linen';
        if (! empty($categories) && ! array_key_exists($cat, $categories)) {
            $cat = array_key_first($categories);
        }

        $this->linenModel->insert([
            'code'             => $code,
            'name'             => $name,
            'category'         => $cat,
            'unit'             => trim((string) $this->request->getPost('unit')) ?: 'pcs',
            'par_per_room'     => max(0.1, (float) ($this->request->getPost('par_per_room') ?: 1)),
            'target_par_level' => max(1.0, (float) ($this->request->getPost('target_par_level') ?: 3)),
            'qty_clean'        => max(0, (int) $this->request->getPost('qty_clean')),
            'qty_dirty'        => max(0, (int) $this->request->getPost('qty_dirty')),
            'qty_in_laundry'   => 0,
            'qty_damaged'      => max(0, (int) $this->request->getPost('qty_damaged')),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
            'is_active'        => 1,
        ]);

        return redirect()->to(base_url('housekeeping/linen-stock'))->with('success', ld('App.hk_linen_created'));
    }

    public function updateLinen(int $id)
    {
        $row = $this->linenModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }
        $categories = $this->getLinenCategoryMap();
        $cat = trim((string) $this->request->getPost('category')) ?: $row['category'];
        if (! empty($categories) && ! array_key_exists($cat, $categories)) {
            $cat = $row['category'];
        }

        $this->linenModel->update($id, [
            'name'             => $name,
            'category'         => $cat,
            'unit'             => trim((string) $this->request->getPost('unit')) ?: $row['unit'],
            'par_per_room'     => max(0.1, (float) ($this->request->getPost('par_per_room') ?: $row['par_per_room'])),
            'target_par_level' => max(1.0, (float) ($this->request->getPost('target_par_level') ?: $row['target_par_level'])),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to(base_url('housekeeping/linen-stock'))->with('success', ld('App.hk_linen_updated'));
    }

    public function adjustLinen(int $id)
    {
        $row = $this->linenModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $action = trim((string) $this->request->getPost('adjust_action'));
        $qty    = max(1, (int) $this->request->getPost('qty'));

        $clean   = (int) $row['qty_clean'];
        $dirty   = (int) $row['qty_dirty'];
        $damaged = (int) $row['qty_damaged'];

        if ($action === 'collect_dirty') {
            $move   = min($qty, $clean);
            $clean -= $move;
            $dirty += $move;
        } elseif ($action === 'restock_clean') {
            $clean += $qty;
        } elseif ($action === 'mark_damaged_clean') {
            $move     = min($qty, $clean);
            $clean   -= $move;
            $damaged += $move;
        } elseif ($action === 'mark_damaged_dirty') {
            $move     = min($qty, $dirty);
            $dirty   -= $move;
            $damaged += $move;
        } elseif ($action === 'discard_damaged') {
            $damaged = max(0, $damaged - $qty);
        } else {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }

        $this->linenModel->update($id, [
            'qty_clean'   => $clean,
            'qty_dirty'   => $dirty,
            'qty_damaged' => $damaged,
        ]);

        return redirect()->to(base_url('housekeeping/linen-stock'))->with('success', ld('App.hk_linen_adjusted'));
    }

    public function deleteLinen(int $id)
    {
        if (! $this->linenModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->linenModel->delete($id);
        return redirect()->to(base_url('housekeeping/linen-stock'))->with('success', ld('App.hk_linen_deleted'));
    }

    // =========================================================================
    // 2. HOUSE LINEN LAUNDRY (housekeeping/linen-laundry)
    // =========================================================================
    public function linenLaundry()
    {
        $db     = \Config\Database::connect();
        $status = trim((string) ($this->request->getGet('status') ?: ''));

        $qb = $db->table('pms_hk_linen_laundry b')
            ->select('b.*, u.full_name AS created_by_name')
            ->join('pms_users u', 'u.id = b.created_by', 'left')
            ->where('b.deleted_at', null);

        if ($status !== '' && in_array($status, ['Sent', 'Washing', 'Partial', 'Completed'], true)) {
            $qb->where('b.status', $status);
        }

        $batches  = $qb->orderBy('b.id', 'DESC')->limit(150)->get()->getResultArray();
        $batchIds = array_map('intval', array_column($batches, 'id'));

        $itemsByBatch = [];
        if (! empty($batchIds)) {
            $bItems = $db->table('pms_hk_linen_laundry_items li')
                ->select('li.*, l.code AS linen_code, l.name AS linen_name, l.unit')
                ->join('pms_hk_linen_items l', 'l.id = li.linen_item_id', 'left')
                ->whereIn('li.laundry_id', $batchIds)
                ->get()
                ->getResultArray();
            foreach ($bItems as $bi) {
                $itemsByBatch[(int) $bi['laundry_id']][] = $bi;
            }
        }

        $vendorRows = $db->table('pms_hk_linen_laundry')
            ->select('DISTINCT vendor_name', false)
            ->where('deleted_at', null)
            ->where('vendor_name IS NOT NULL', null, false)
            ->where('vendor_name !=', '')
            ->orderBy('vendor_name', 'ASC')
            ->get()
            ->getResultArray();

        $kpi = [
            'active_batches' => (int) $db->table('pms_hk_linen_laundry')->where('deleted_at', null)->whereIn('status', ['Sent', 'Washing', 'Partial'])->countAllResults(),
            'total_in_wash'  => (int) ($db->table('pms_hk_linen_items')->selectSum('qty_in_laundry')->where('deleted_at', null)->get()->getRowArray()['qty_in_laundry'] ?? 0),
            'total_dirty'    => (int) ($db->table('pms_hk_linen_items')->selectSum('qty_dirty')->where('deleted_at', null)->get()->getRowArray()['qty_dirty'] ?? 0),
            'completed_cnt'  => (int) $db->table('pms_hk_linen_laundry')->where('deleted_at', null)->where('status', 'Completed')->countAllResults(),
        ];

        $this->viewData['title']          = ld('App.hk_linen_laundry_title');
        $this->viewData['batches']        = $batches;
        $this->viewData['items_by_batch'] = $itemsByBatch;
        $this->viewData['linen_items']    = $this->linenModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['vendors']        = array_column($vendorRows, 'vendor_name');
        $this->viewData['business_date']  = $this->getBusinessDate();
        $this->viewData['kpi']            = $kpi;
        $this->viewData['status_filter']  = $status;

        return view('housekeeping/linen_laundry', $this->viewData);
    }

    public function storeLaundryBatch()
    {
        $laundryType = trim((string) $this->request->getPost('laundry_type')) === 'vendor' ? 'vendor' : 'in_house';
        $vendorName  = trim((string) $this->request->getPost('vendor_name')) ?: ($laundryType === 'in_house' ? 'In-House Laundry' : null);
        $sentDate    = trim((string) $this->request->getPost('sent_date')) ?: $this->getBusinessDate();
        $expReturn   = trim((string) $this->request->getPost('expected_return_date')) ?: date('Y-m-d', strtotime($sentDate . ' +1 day'));
        $cost        = max(0, (float) $this->request->getPost('laundry_cost'));
        $notes       = trim((string) $this->request->getPost('notes')) ?: null;

        $qtyMap    = (array) $this->request->getPost('qty_send');
        $lines     = [];
        $totalSent = 0;

        foreach ($qtyMap as $linenId => $qtyVal) {
            $lid = (int) $linenId;
            $q   = (int) $qtyVal;
            if ($lid > 0 && $q > 0) {
                $linen = $this->linenModel->find($lid);
                if ($linen) {
                    $lines[]    = ['linen' => $linen, 'qty' => $q];
                    $totalSent += $q;
                }
            }
        }

        if (empty($lines)) {
            return redirect()->back()->with('error', ld('App.hk_err_select_linen_qty'));
        }

        $db      = \Config\Database::connect();
        $prefix  = 'LND-' . date('Ymd') . '-';
        $seq     = (int) $db->table('pms_hk_linen_laundry')->like('batch_no', $prefix, 'after')->countAllResults() + 1;
        $batchNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        $db->transStart();

        $batchId = (int) $this->batchModel->insert([
            'batch_no'             => $batchNo,
            'laundry_type'         => $laundryType,
            'vendor_name'          => $vendorName,
            'sent_date'            => $sentDate,
            'expected_return_date' => $expReturn,
            'status'               => 'Sent',
            'total_qty_sent'       => $totalSent,
            'total_qty_returned'   => 0,
            'total_qty_damaged'    => 0,
            'laundry_cost'         => $cost,
            'notes'                => $notes,
        ]);

        foreach ($lines as $ln) {
            $linen = $ln['linen'];
            $q     = $ln['qty'];
            $this->batchItemModel->insert([
                'laundry_id'    => $batchId,
                'linen_item_id' => (int) $linen['id'],
                'qty_sent'      => $q,
                'qty_returned'  => 0,
                'qty_damaged'   => 0,
            ]);
            $dirty  = (int) $linen['qty_dirty'];
            $clean  = (int) $linen['qty_clean'];
            $inWash = (int) $linen['qty_in_laundry'];
            if ($dirty >= $q) {
                $dirty -= $q;
            } else {
                $rem   = $q - $dirty;
                $dirty = 0;
                $clean = max(0, $clean - $rem);
            }
            $this->linenModel->update((int) $linen['id'], [
                'qty_clean'      => $clean,
                'qty_dirty'      => $dirty,
                'qty_in_laundry' => $inWash + $q,
            ]);
        }

        // Optional Auto-Journal Vendor Laundry Expense to USALI HK Expense COA vs AP Vendor
        if ($cost > 0 && $laundryType === 'vendor' && $batchId > 0) {
            $expCoa = JournalEntryModel::resolveCoaId(['61202', '61201', '61200', '51090']);
            $apCoa  = JournalEntryModel::resolveCoaId(['21030', '11012']);
            if ($expCoa && $apCoa) {
                $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
                $now = $this->getBusinessTimestamp();
                $jDesc = 'House Linen Laundry [' . $batchNo . '] ' . ($vendorName ?: 'Vendor');
                $db->table('pms_journal_entries')->insertBatch([
                    [
                        'audit_date'     => $sentDate,
                        'coa_id'         => $expCoa,
                        'reference_id'   => $batchId,
                        'reference_type' => 'HK_LINEN_LAUNDRY',
                        'description'    => $jDesc,
                        'debit'          => $cost,
                        'credit'         => 0.00,
                        'status'         => JournalEntryModel::STATUS_DRAFT,
                        'created_by'     => $uid,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                    [
                        'audit_date'     => $sentDate,
                        'coa_id'         => $apCoa,
                        'reference_id'   => $batchId,
                        'reference_type' => 'HK_LINEN_LAUNDRY',
                        'description'    => $jDesc,
                        'debit'          => 0.00,
                        'credit'         => $cost,
                        'status'         => JournalEntryModel::STATUS_DRAFT,
                        'created_by'     => $uid,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                ]);
            }
        }

        $db->transComplete();

        return redirect()->to(base_url('housekeeping/linen-laundry'))->with('success', ld('App.hk_batch_created'));
    }

    public function receiveLaundryBatch(int $id)
    {
        $batch = $this->batchModel->find($id);
        if (! $batch) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $retMap = (array) $this->request->getPost('qty_returned');
        $dmgMap = (array) $this->request->getPost('qty_damaged');

        $batchItems = $this->batchItemModel->where('laundry_id', $id)->findAll();
        $db = \Config\Database::connect();
        $db->transStart();

        $sumRet  = 0;
        $sumDmg  = 0;
        $allDone = true;

        foreach ($batchItems as $bi) {
            $biId    = (int) $bi['id'];
            $sent    = (int) $bi['qty_sent'];
            $prevRet = (int) $bi['qty_returned'];
            $prevDmg = (int) $bi['qty_damaged'];
            $remain  = max(0, $sent - $prevRet - $prevDmg);

            $addRet = max(0, (int) ($retMap[$biId] ?? 0));
            $addDmg = max(0, (int) ($dmgMap[$biId] ?? 0));
            if ($addRet + $addDmg > $remain) {
                $addRet = min($addRet, $remain);
                $addDmg = min($addDmg, max(0, $remain - $addRet));
            }

            $newRet = $prevRet + $addRet;
            $newDmg = $prevDmg + $addDmg;

            if ($addRet > 0 || $addDmg > 0) {
                $this->batchItemModel->update($biId, [
                    'qty_returned' => $newRet,
                    'qty_damaged'  => $newDmg,
                ]);

                $linen = $this->linenModel->find((int) $bi['linen_item_id']);
                if ($linen) {
                    $this->linenModel->update((int) $linen['id'], [
                        'qty_in_laundry' => max(0, (int) $linen['qty_in_laundry'] - ($addRet + $addDmg)),
                        'qty_clean'      => (int) $linen['qty_clean'] + $addRet,
                        'qty_damaged'    => (int) $linen['qty_damaged'] + $addDmg,
                    ]);
                }
            }

            $sumRet += $newRet;
            $sumDmg += $newDmg;
            if ($newRet + $newDmg < $sent) {
                $allDone = false;
            }
        }

        $newStatus = $allDone ? 'Completed' : (($sumRet + $sumDmg) > 0 ? 'Partial' : $batch['status']);
        $this->batchModel->update($id, [
            'status'             => $newStatus,
            'total_qty_returned' => $sumRet,
            'total_qty_damaged'  => $sumDmg,
            'returned_date'      => $allDone ? $this->getBusinessDate() : $batch['returned_date'],
        ]);

        $db->transComplete();

        return redirect()->to(base_url('housekeeping/linen-laundry'))->with('success', ld('App.hk_batch_received'));
    }

    // =========================================================================
    // 3. LINEN PAR STOCK (housekeeping/linen-par-stock)
    // =========================================================================
    public function linenParStock()
    {
        $db = \Config\Database::connect();
        $totalRooms = (int) $db->table('pms_rooms')->where('deleted_at', null)->where('is_active', 1)->countAllResults();
        if ($totalRooms <= 0) {
            $totalRooms = 1;
        }

        $items   = $this->linenModel->where('is_active', 1)->orderBy('category', 'ASC')->orderBy('name', 'ASC')->findAll();
        $rows    = [];
        $summary = ['total_required' => 0, 'total_active' => 0, 'total_shortage' => 0, 'est_cost' => 0.0, 'below_par_items' => 0];

        foreach ($items as $li) {
            $parPerRoom = (float) ($li['par_per_room'] ?? 1);
            $targetPar  = (float) ($li['target_par_level'] ?? 3);
            $oneParQty  = (int) ceil($totalRooms * $parPerRoom);
            $reqQty     = (int) ceil($totalRooms * $parPerRoom * $targetPar);
            $activeQty  = (int) $li['qty_clean'] + (int) $li['qty_dirty'] + (int) $li['qty_in_laundry'];
            $actualPar  = $oneParQty > 0 ? round($activeQty / $oneParQty, 2) : 0.0;
            $shortage   = max(0, $reqQty - $activeQty);
            $coverage   = $reqQty > 0 ? min(100, round(($activeQty / $reqQty) * 100, 1)) : 100.0;
            $estCost    = $shortage * (float) ($li['unit_cost'] ?? 0);

            $li['one_par_qty'] = $oneParQty;
            $li['req_qty']     = $reqQty;
            $li['active_qty']  = $activeQty;
            $li['actual_par']  = $actualPar;
            $li['shortage']    = $shortage;
            $li['coverage']    = $coverage;
            $li['est_cost']    = $estCost;
            $rows[] = $li;

            $summary['total_required'] += $reqQty;
            $summary['total_active']   += $activeQty;
            $summary['total_shortage'] += $shortage;
            $summary['est_cost']       += $estCost;
            if ($shortage > 0) {
                $summary['below_par_items']++;
            }
        }

        $this->viewData['title']       = ld('App.hk_par_stock_title');
        $this->viewData['total_rooms'] = $totalRooms;
        $this->viewData['rows']        = $rows;
        $this->viewData['summary']     = $summary;
        $this->viewData['categories']  = $this->getLinenCategoryMap();

        return view('housekeeping/linen_par_stock', $this->viewData);
    }

    public function updateParTarget(int $id)
    {
        if (! $this->linenModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->linenModel->update($id, [
            'par_per_room'     => max(0.1, (float) $this->request->getPost('par_per_room')),
            'target_par_level' => max(1.0, (float) $this->request->getPost('target_par_level')),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
        ]);
        return redirect()->to(base_url('housekeeping/linen-par-stock'))->with('success', ld('App.hk_par_updated'));
    }

    // =========================================================================
    // 4. GUEST LAUNDRY (housekeeping/guest-laundry) — 100% DB Tariffs from pms_extra_charges + Folio & GL
    // =========================================================================
    public function guestLaundry()
    {
        $db     = \Config\Database::connect();
        $status = trim((string) ($this->request->getGet('status') ?: ''));
        $search = trim((string) ($this->request->getGet('q') ?: ''));

        $qb = $db->table('pms_hk_guest_laundry gl')
            ->select('gl.*, rm.room_number, r.booking_code, u.full_name AS created_by_name')
            ->join('pms_rooms rm', 'rm.id = gl.room_id', 'left')
            ->join('pms_reservations r', 'r.id = gl.reservation_id', 'left')
            ->join('pms_users u', 'u.id = gl.created_by', 'left')
            ->where('gl.deleted_at', null);

        if ($status !== '') {
            $qb->where('gl.status', $status);
        }
        if ($search !== '') {
            $qb->groupStart()
                ->like('gl.order_no', $search)
                ->orLike('gl.guest_name', $search)
                ->orLike('rm.room_number', $search)
                ->orLike('r.booking_code', $search)
            ->groupEnd();
        }

        $orders = $qb->orderBy('gl.id', 'DESC')->limit(200)->get()->getResultArray();

        $inHouseRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.reservation_id, rr.room_id, r.guest_id, rm.room_number, r.booking_code, rr.guest_names, g.first_name, g.last_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_rooms rm', 'rm.id = rr.room_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->orderBy('rm.room_number', 'ASC')
            ->get()
            ->getResultArray();

        // Pull Guest Laundry garment tariffs 100% live from Master Extra Charges (pms_extra_charges -> category='laundry')
        $laundryTariffs = $db->table('pms_extra_charges ec')
            ->select('ec.id, ec.code, ec.name, ec.price, ec.coa_id, ec.is_taxable, ec.is_serviceable, ec.is_tax_inclusive, c.code AS coa_code')
            ->join('pms_coa c', 'c.id = ec.coa_id', 'left')
            ->where('ec.deleted_at', null)
            ->where('ec.is_active', 1)
            ->where('ec.category', 'laundry')
            ->orderBy('ec.sort_order', 'ASC')
            ->orderBy('ec.name', 'ASC')
            ->get()
            ->getResultArray();

        $today = $this->getBusinessDate();
        $kpi = [
            'active_orders' => (int) $db->table('pms_hk_guest_laundry')->where('deleted_at', null)->whereIn('status', ['Received', 'Washing', 'Ironing', 'Ready'])->countAllResults(),
            'delivered'     => (int) $db->table('pms_hk_guest_laundry')->where('deleted_at', null)->where('status', 'Delivered')->countAllResults(),
            'unposted'      => (int) $db->table('pms_hk_guest_laundry')->where('deleted_at', null)->where('status !=', 'Cancelled')->where('reservation_id IS NOT NULL', null, false)->where('folio_id IS NULL', null, false)->countAllResults(),
            'revenue_today' => (float) ($db->table('pms_hk_guest_laundry')->selectSum('total_amount')->where('deleted_at', null)->where('status !=', 'Cancelled')->where('order_date', $today)->get()->getRowArray()['total_amount'] ?? 0),
        ];

        $this->viewData['title']                = ld('App.hk_guest_laundry_title');
        $this->viewData['orders']               = $orders;
        $this->viewData['in_house_rooms']       = $inHouseRooms;
        $this->viewData['service_options']      = $this->getLaundryServiceOptions();
        $this->viewData['laundry_tariffs']      = $laundryTariffs;
        $this->viewData['global_tax_inclusive'] = (new TaxServiceModel())->isGlobalTaxInclusive();
        $this->viewData['business_date']        = $today;
        $this->viewData['kpi']                  = $kpi;
        $this->viewData['status_filter']        = $status;
        $this->viewData['search']               = $search;

        return view('housekeeping/guest_laundry', $this->viewData);
    }

    public function storeGuestLaundry()
    {
        $roomPair    = trim((string) $this->request->getPost('in_house_room'));
        $guestName   = trim((string) $this->request->getPost('guest_name'));
        $serviceType = trim((string) $this->request->getPost('service_type')) ?: 'Regular';
        $orderDate   = trim((string) $this->request->getPost('order_date')) ?: $this->getBusinessDate();
        $delivery    = trim((string) $this->request->getPost('delivery_date')) ?: $orderDate;
        $notes       = trim((string) $this->request->getPost('notes')) ?: null;

        $reservationId = null;
        $roomId        = null;
        $guestId       = null;
        if ($roomPair !== '') {
            $parts         = explode('|', $roomPair);
            $reservationId = ((int) ($parts[0] ?? 0)) ?: null;
            $roomId        = ((int) ($parts[1] ?? 0)) ?: null;
            $guestId       = ((int) ($parts[2] ?? 0)) ?: null;
            if ($guestName === '' && ! empty($parts[3])) {
                $guestName = trim($parts[3]);
            }
        }

        if ($guestName === '') {
            return redirect()->back()->with('error', ld('App.hk_err_guest_name_required'));
        }

        $itemNames  = (array) $this->request->getPost('item_name');
        $itemQtys   = (array) $this->request->getPost('item_qty');
        $itemPrices = (array) $this->request->getPost('item_price');

        $items    = [];
        $totalPcs = 0;
        $subtotal = 0.0;
        foreach ($itemNames as $idx => $nm) {
            $nm = trim((string) $nm);
            $q  = max(0, (int) ($itemQtys[$idx] ?? 0));
            $pr = max(0, (float) ($itemPrices[$idx] ?? 0));
            if ($nm !== '' && $q > 0) {
                $lineTotal = round($q * $pr, 2);
                $items[]   = ['name' => $nm, 'qty' => $q, 'price' => $pr, 'total' => $lineTotal];
                $totalPcs += $q;
                $subtotal += $lineTotal;
            }
        }

        if (empty($items)) {
            return redirect()->back()->with('error', ld('App.hk_err_laundry_items_required'));
        }

        $allowedServices = array_column($this->getLaundryServiceOptions(), 'code');
        if (! empty($allowedServices) && ! in_array($serviceType, $allowedServices, true)) {
            $serviceType = $allowedServices[0];
        }

        $isTax   = (int) ($this->request->getPost('is_taxable') ? 1 : 0);
        $isSvc   = (int) ($this->request->getPost('is_serviceable') ? 1 : 0);
        $isNett  = (int) ($this->request->getPost('is_tax_inclusive') ? 1 : 0);
        $postNow = (int) ($this->request->getPost('post_to_folio_now') ? 1 : 0);

        $taxModel = new TaxServiceModel();
        $taxRes   = $taxModel->calculateChargeTax($subtotal, 'LAUNDRY', (bool) $isTax, (bool) $isNett, null, (bool) $isSvc);

        $db      = \Config\Database::connect();
        $prefix  = 'GLD-' . date('Ymd') . '-';
        $seq     = (int) $db->table('pms_hk_guest_laundry')->like('order_no', $prefix, 'after')->countAllResults() + 1;
        $orderNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        $db->transStart();

        $orderId = (int) $this->guestLaundryModel->insert([
            'order_no'         => $orderNo,
            'reservation_id'   => $reservationId,
            'room_id'          => $roomId,
            'guest_id'         => $guestId,
            'guest_name'       => $guestName,
            'service_type'     => $serviceType,
            'order_date'       => $orderDate,
            'delivery_date'    => $delivery,
            'items_json'       => json_encode($items),
            'total_pcs'        => $totalPcs,
            'subtotal'         => round($subtotal, 2),
            'tax_amount'       => round((float) ($taxRes['tax_amount'] ?? 0), 2),
            'service_amount'   => round((float) ($taxRes['service_amount'] ?? 0), 2),
            'total_amount'     => round((float) $taxRes['grand_total'], 2),
            'is_taxable'       => $isTax,
            'is_serviceable'   => $isSvc,
            'is_tax_inclusive' => $isNett,
            'charge_to_folio'  => $reservationId ? 1 : 0,
            'folio_id'         => null,
            'status'           => 'Received',
            'notes'            => $notes,
        ]);

        if ($postNow && $reservationId && $orderId > 0) {
            $this->postOrderToFolioInternal($orderId);
        }

        $db->transComplete();

        return redirect()->to(base_url('housekeeping/guest-laundry'))->with('success', ld('App.hk_gl_created'));
    }

    public function updateGuestLaundryStatus(int $id)
    {
        $row = $this->guestLaundryModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $status = trim((string) $this->request->getPost('status'));
        if (! in_array($status, ['Received', 'Washing', 'Ironing', 'Ready', 'Delivered', 'Cancelled'], true)) {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }
        $this->guestLaundryModel->update($id, ['status' => $status]);
        return redirect()->to(base_url('housekeeping/guest-laundry'))->with('success', ld('App.hk_gl_status_updated'));
    }

    public function postGuestLaundryToFolio(int $id)
    {
        $row = $this->guestLaundryModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        if (! empty($row['folio_id'])) {
            return redirect()->back()->with('error', ld('App.hk_gl_already_posted'));
        }
        if (empty($row['reservation_id'])) {
            return redirect()->back()->with('error', ld('App.hk_gl_no_reservation'));
        }

        $folioId = $this->postOrderToFolioInternal($id);
        if (! $folioId) {
            return redirect()->back()->with('error', ld('App.hk_gl_post_failed'));
        }

        return redirect()->to(base_url('housekeeping/guest-laundry'))->with('success', ld('App.hk_gl_posted_folio_ok'));
    }

    public function deleteGuestLaundry(int $id)
    {
        if (! $this->guestLaundryModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->guestLaundryModel->delete($id);
        return redirect()->to(base_url('housekeeping/guest-laundry'))->with('success', ld('App.hk_gl_deleted'));
    }

    private function postOrderToFolioInternal(int $orderId): ?int
    {
        $row = $this->guestLaundryModel->find($orderId);
        if (! $row || ! empty($row['folio_id']) || empty($row['reservation_id'])) {
            return null;
        }

        $db    = \Config\Database::connect();
        $uid   = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $txRow = $db->table('pms_transaction_types')
            ->whereIn('code', ['LAUNDRY', 'MISC_OTHER'])
            ->where('deleted_at', null)
            ->orderBy("FIELD(code, 'LAUNDRY', 'MISC_OTHER')", '', false)
            ->get(1)
            ->getRowArray();

        $coaId    = JournalEntryModel::resolveCoaId(['43011', '41030']);
        $taxModel = new TaxServiceModel();
        $taxRes   = $taxModel->calculateChargeTax(
            (float) $row['subtotal'],
            'LAUNDRY',
            (bool) ($row['is_taxable'] ?? 1),
            (bool) ($row['is_tax_inclusive'] ?? 0),
            null,
            (bool) ($row['is_serviceable'] ?? 1)
        );

        $desc = 'Guest Laundry [' . $row['order_no'] . '] ' . $row['service_type'] . ' (' . (int) $row['total_pcs'] . ' pcs)';

        $folioModel = new FolioModel();
        $folioId = (int) $folioModel->insert([
            'reservation_id'      => (int) $row['reservation_id'],
            'room_id'             => ! empty($row['room_id']) ? (int) $row['room_id'] : null,
            'transaction_type_id' => $txRow ? (int) $txRow['id'] : null,
            'coa_id'              => $coaId,
            'description'         => $desc,
            'qty'                 => 1,
            'amount'              => round((float) $row['subtotal'], 2),
            'tax_rate'            => (float) $taxRes['tax_rate_pct'],
            'tax_amount'          => round((float) $taxRes['total_added'], 2),
            'total_amount'        => round((float) $taxRes['grand_total'], 2),
            'created_by'          => $uid,
            'updated_by'          => $uid,
        ]);

        if ($folioId > 0) {
            $this->guestLaundryModel->update($orderId, ['folio_id' => $folioId]);
            JournalEntryModel::postForFolio($folioId, $coaId, $this->getBusinessDate());
            return $folioId;
        }

        return null;
    }
}
