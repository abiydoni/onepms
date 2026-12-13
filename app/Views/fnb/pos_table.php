<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-grid mr-2"></i><?= ld('App.fnb_table_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-fnb-table')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_add_table') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Available</div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['available'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Occupied</div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= (int) ($kpi['occupied'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Reserved</div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['reserved'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Cleaning</div>
        <div class="text-2xl font-black text-sky-600 mt-1"><?= (int) ($kpi['cleaning'] ?? 0) ?></div>
    </div>
</div>

<!-- Outlet Filter -->
<div class="mb-4 flex flex-wrap gap-2 text-xs">
    <a href="<?= base_url('fnb/pos-table') ?>" class="px-3.5 py-1.5 rounded-xl font-bold <?= $outlet_filter === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600' ?>"><?= ld('App.all') ?> Outlets</a>
    <?php foreach ($outlets as $o): ?>
        <a href="<?= base_url('fnb/pos-table?outlet_id=' . (int) $o['id']) ?>" class="px-3.5 py-1.5 rounded-xl font-bold <?= (string) $outlet_filter === (string) $o['id'] ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600' ?>">
            <?= esc($o['name']) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Visual Floor Grid -->
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
    <?php foreach ($tables as $t): ?>
    <?php
        $open = $open_by_table[(int) $t['id']] ?? null;
        $cardCls = match ($t['status']) {
            'Occupied' => 'border-rose-300 bg-rose-50/40',
            'Reserved' => 'border-amber-300 bg-amber-50/40',
            'Cleaning' => 'border-sky-300 bg-sky-50/40',
            default    => 'border-emerald-200 bg-white',
        };
        $badgeCls = match ($t['status']) {
            'Occupied' => 'bg-rose-600 text-white',
            'Reserved' => 'bg-amber-500 text-white',
            'Cleaning' => 'bg-sky-500 text-white',
            default    => 'bg-emerald-600 text-white',
        };
    ?>
    <div class="rounded-2xl border-2 <?= $cardCls ?> p-3.5 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-1">
                <span class="font-black text-slate-800 text-base"><?= esc($t['table_no']) ?></span>
                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black <?= $badgeCls ?>"><?= esc($t['status']) ?></span>
            </div>
            <div class="text-[10.5px] text-slate-500 mt-0.5"><?= esc($t['outlet_name']) ?> • <?= (int) $t['capacity'] ?> pax</div>
            <div class="text-[10px] text-slate-400"><?= esc($t['area'] ?: 'Indoor') ?></div>
            <?php if ($open): ?>
                <div class="mt-2 p-2 rounded-xl bg-white border border-rose-200 text-[10.5px]">
                    <div class="font-bold text-slate-800 truncate"><?= esc($open['customer_name']) ?></div>
                    <div class="font-mono font-black text-rose-600">Rp <?= number_format((float) $open['total_amount'], 0, ',', '.') ?></div>
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-3 pt-2 border-t border-slate-200/70 space-y-1.5">
            <?php if ($open): ?>
                <div class="grid grid-cols-2 gap-1">
                    <a href="<?= base_url('fnb/pos-order?order_id=' . (int) $open['id']) ?>"
                       class="block text-center py-1 rounded-lg bg-blue-600 text-white text-[10px] font-bold hover:bg-blue-700">
                        + <?= ld('App.fnb_add_items_btn') ?>
                    </a>
                    <a href="<?= base_url('fnb/pos-history?q=' . urlencode((string) $open['order_no'])) ?>"
                       class="block text-center py-1 rounded-lg bg-rose-600 text-white text-[10px] font-bold hover:bg-rose-700">
                        Settle &rarr;
                    </a>
                </div>
            <?php else: ?>
                <a href="<?= base_url('fnb/pos-order?outlet_id=' . (int) $t['outlet_id'] . '&table_id=' . (int) $t['id']) ?>"
                   class="block w-full text-center py-1 rounded-lg bg-pms-primary text-white text-[10.5px] font-bold hover:opacity-90">
                    + New Order
                </a>
            <?php endif; ?>
            <div class="flex items-center gap-1">
                <form method="post" action="<?= base_url('fnb/pos-table/status/' . (int) $t['id']) ?>" class="flex-1">
                    <?= csrf_field() ?>
                    <select name="status" onchange="this.form.submit()" class="w-full px-1.5 py-1 rounded-lg border border-slate-200 text-[10px] font-semibold bg-white">
                        <?php foreach (['Available', 'Occupied', 'Reserved', 'Cleaning'] as $st): ?>
                            <option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <form method="post" action="<?= base_url('fnb/pos-table/delete/' . (int) $t['id']) ?>"
                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                    <?= csrf_field() ?>
                    <button type="submit" class="p-1 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 text-[10px]"><i class="cil-trash"></i></button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Table Modal -->
<div id="modal-fnb-table" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_table') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-table')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/pos-table/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Outlet *</label>
                <select name="outlet_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach ($outlets as $o): ?><option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Table No *</label>
                    <input type="text" name="table_no" required placeholder="T-09" class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Capacity (Pax)</label>
                    <input type="number" name="capacity" value="4" min="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Table Name</label>
                    <input type="text" name="table_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Area</label>
                    <input type="text" name="area" value="Indoor Main" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-table')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
