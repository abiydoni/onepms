<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-ban mr-2"></i><?= ld('App.hk_ooo_ooi_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('housekeeping/status?tab=map') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-house mr-1"></i> <?= ld('App.hk_tab_map') ?>
        </a>
        <button type="button" onclick="pmsOpenModal('modal-ooo-block')"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.hk_add_block') ?>
        </button>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- Filter Pills -->
<div class="mb-4 flex flex-wrap items-center gap-2">
    <?php foreach (['' => ld('App.all'), 'Active' => ld('App.active'), 'Released' => ld('App.hk_block_released_lbl')] as $sk => $lbl): ?>
        <a href="<?= base_url('housekeeping/ooo-ooi' . ($sk !== '' ? '?status=' . $sk : '')) ?>"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_status ?? '') === $sk ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            <?= esc($lbl) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3"><?= ld('App.room_short') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.period') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.reason') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.user_actor') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($blocks)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-400">
                            <i class="cil-ban text-3xl block mb-1"></i>
                            <?= ld('App.hk_no_blocks') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($blocks as $b): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="font-black text-slate-800">#<?= esc($b['room_number'] ?: '—') ?></span>
                            <div class="text-[10px] text-slate-400"><?= esc($b['room_type_name'] ?: ($b['room_type_code'] ?: '')) ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded font-black text-[10px] <?= $b['block_type'] === 'OOO' ? 'bg-rose-600 text-white' : 'bg-slate-600 text-white' ?>">
                                <?= esc($b['block_type']) ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap font-mono text-[11px] text-slate-700">
                            <?= date('d/m/Y', strtotime($b['start_date'])) ?> &rarr; <?= date('d/m/Y', strtotime($b['end_date'])) ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($b['reason']) ?></div>
                            <?php if (! empty($b['notes'])): ?>
                                <div class="text-[11px] text-slate-400 mt-0.5"><?= esc($b['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <?php if ($b['status'] === 'Active'): ?>
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-bold">Active (<?= esc($b['current_room_status']) ?>)</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold"><?= esc($b['status']) ?></span>
                                <?php if (! empty($b['released_at'])): ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5"><?= date('d/m H:i', strtotime($b['released_at'])) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                            <div><?= esc($b['created_by_name'] ?: 'System') ?></div>
                            <?php if (! empty($b['released_by_name'])): ?>
                                <div class="text-[10px] text-emerald-600">Release: <?= esc($b['released_by_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <?php if ($b['status'] === 'Active'): ?>
                                <form method="post" action="<?= base_url('housekeeping/ooo-ooi/release/' . (int) $b['id']) ?>" class="inline-flex items-center gap-1"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.hk_confirm_release_block'), 'js') ?>', html: '<b>#<?= esc($b['room_number'], 'js') ?></b> (<?= esc($b['block_type'], 'js') ?>)', icon: 'question', confirmText: '<?= esc(ld('App.yes_proceed'), 'js') ?>' })">
                                    <?= csrf_field() ?>
                                    <select name="restore_code" class="px-2 py-1 border border-slate-200 rounded-lg text-[10px] font-bold bg-white">
                                        <?php foreach ($restore_statuses ?? [] as $rst): ?>
                                            <option value="<?= esc($rst['code']) ?>"><?= esc($rst['code']) ?> (<?= esc($rst['name']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">
                                        Release
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Block Room OOO / OOI -->
<div id="modal-ooo-block" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">
                <i class="cil-ban mr-1.5 text-rose-600"></i><?= ld('App.hk_add_block') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-ooo-block')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/ooo-ooi/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_short') ?> <span class="text-rose-500">*</span></label>
                    <select name="room_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">-- <?= ld('App.select_room') ?> --</option>
                        <?php foreach ($eligible_rooms as $er): ?>
                            <option value="<?= (int) $er['id'] ?>">
                                #<?= esc($er['room_number']) ?> — <?= esc($er['type_name'] ?? '') ?> (<?= esc($er['status_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?> <span class="text-rose-500">*</span></label>
                    <select name="block_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                        <option value="OOO">OOO — Out of Order (Rusak)</option>
                        <option value="OOI">OOI — Out of Inventory (Blokir Internal)</option>
                    </select>
                </div>
            </div>

            <?php
            $hkBizStart = ! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d');
            $hkBizEnd   = date('Y-m-d', strtotime($hkBizStart . ' +1 day'));
            ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.start_date') ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="start_date" required value="<?= esc($hkBizStart) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.end_date') ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="end_date" required value="<?= esc($hkBizEnd) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.reason') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="reason" required placeholder="Contoh: Kebocoran AC / Renovasi Cat / House Use"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-ooo-block')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700 flex items-center gap-1.5">
                    <i class="cil-ban"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
