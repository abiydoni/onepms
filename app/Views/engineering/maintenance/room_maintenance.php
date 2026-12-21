<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-door-closed mr-2 text-rose-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-block-room')" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
    <i class="fa-solid fa-plus"></i><?= esc(pms_t('Blokir Kamar OOO/OOI', 'Block Room OOO/OOI')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$woStatusLabels = [
    'OPEN'         => pms_t('Terbuka', 'Open'),
    'IN_PROGRESS'  => pms_t('Dikerjakan', 'In Progress'),
    'WAITING_PART' => pms_t('Tunggu Sparepart', 'Waiting Part'),
];
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-xs text-rose-900 flex flex-wrap items-center justify-between gap-2">
        <span><i class="fa-solid fa-link mr-1.5"></i><?= pms_t(
            'Terintegrasi penuh dengan <strong>Front Office &amp; Housekeeping Room Status</strong> (`pms_rooms`, `pms_room_blocks`, &amp; `pms_hk_tasks`). Saat kamar dirilis, otomatis jadi <strong>Vacant Dirty (VD)</strong> &amp; masuk antrian Housekeeping.',
            'Fully integrated with <strong>Front Office &amp; Housekeeping Room Status</strong> (`pms_rooms`, `pms_room_blocks`, &amp; `pms_hk_tasks`). When released, the room automatically becomes <strong>Vacant Dirty (VD)</strong> &amp; enters the Housekeeping queue.'
        ) ?></span>
        <a href="<?= base_url('housekeeping/status') ?>" class="font-bold underline"><?= esc(pms_t('Buka Status Kamar HK', 'Open HK Room Status')) ?> &rarr;</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Blocked Rooms -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= esc(pms_t('Kamar Sedang OOO / OOI', 'Rooms Currently OOO / OOI')) ?> (<?= count($blockedRooms) ?>)</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Kamar', 'Room')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Tipe & Alasan', 'Type & Reason')) ?></th>
                        <th class="px-4 py-2.5">WO</th>
                        <th class="px-4 py-2.5 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($blockedRooms)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Tidak ada kamar yang sedang diblokir OOO/OOI.', 'No rooms are currently blocked OOO/OOI.')) ?></td></tr>
                    <?php else: foreach ($blockedRooms as $b): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($b['room_number']) ?><div class="text-[10px] font-normal text-slate-400"><?= esc($b['room_type_name']) ?></div></td>
                            <td class="px-4 py-3"><span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px] mr-1"><?= esc($b['block_type']) ?></span><?= esc($b['reason']) ?></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-blue-600"><?= esc($b['wo_no'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/room-maintenance/release/' . $b['id']) ?>" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Rilis Kamar ke Housekeeping?', 'Release Room to Housekeeping?'), 'js') ?>', text: '<?= esc(pms_t('Rilis kamar ini ke Vacant Dirty (VD) dan kirim ke Housekeeping?', 'Release this room to Vacant Dirty (VD) and send to Housekeeping?'), 'js') ?>', confirmText: '<?= esc(pms_t('Ya, Rilis Kamar', 'Yes, Release Room'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"><?= esc(pms_t('Rilis', 'Release')) ?> &rarr; HK</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Room WOs -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= esc(pms_t('Work Order Kamar Aktif', 'Active Room Work Orders')) ?> (<?= count($roomWos) ?>)</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Kamar', 'Room')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('No. WO & Keluhan', 'WO No. & Issue')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Status', 'Status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($roomWos)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Tidak ada WO kamar yang terbuka.', 'No open room work orders.')) ?></td></tr>
                    <?php else: foreach ($roomWos as $rw): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($rw['room_number']) ?> <span class="text-[10px] text-slate-400">(<?= esc($rw['room_status']) ?>)</span></td>
                            <td class="px-4 py-3"><span class="font-mono text-blue-600 font-bold"><?= esc($rw['wo_no']) ?></span> — <?= esc($rw['title']) ?></td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]"><?= esc($woStatusLabels[$rw['status']] ?? $rw['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-block-room" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-block-room')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-door-closed text-rose-600"></i><?= esc(pms_t('Blokir Kamar untuk Perawatan (OOO / OOI)', 'Block Room for Maintenance (OOO / OOI)')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-block-room')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 inline-flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('engineering/room-maintenance/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Kamar', 'Room')) ?> *</label>
                <select name="room_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Pilih Kamar * --', '-- Select Room * --')) ?></option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($r['room_number']) ?> (<?= esc($r['status_code']) ?> · <?= esc($r['room_type_name']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Blokir', 'Block Type')) ?></label>
                    <select name="block_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="OOO">OOO (Out of Order)</option>
                        <option value="OOI">OOI (Out of Inventory)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Estimasi Selesai', 'Estimated End Date')) ?></label>
                    <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime($businessDate . ' +2 days')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Alasan Perbaikan', 'Maintenance Reason')) ?> *</label>
                <input type="text" name="reason" required placeholder="<?= esc(pms_t('Alasan perbaikan (mis. Pipa bocor)...', 'Maintenance reason (e.g., Leaking pipe)...')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-1">
                <input type="checkbox" name="create_wo" value="1" checked class="rounded border-slate-300 text-rose-600">
                <?= esc(pms_t('Buat Work Order otomatis (+ WO)', 'Auto-create Work Order (+ WO)')) ?>
            </label>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-block-room')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold"><i class="fa-solid fa-door-closed mr-1"></i><?= esc(pms_t('Set OOO/OOI', 'Set OOO/OOI')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
