<?= $this->extend('layouts/main') ?>

<?php
$isId = service('request')->getLocale() === 'id';
$catBadge = [
    'fnb'     => 'bg-emerald-50 text-emerald-700',
    'banquet' => 'bg-amber-50 text-amber-700',
    'meeting' => 'bg-indigo-50 text-indigo-700',
    'laundry' => 'bg-sky-50 text-sky-700',
    'spa'     => 'bg-pink-50 text-pink-700',
    'other'   => 'bg-slate-100 text-slate-600',
];
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-gift text-pms-primary"></i>
    <span><?= esc($title) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('setup/room-rate') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-money"></i> <?= ld('App.room_rate_short') ?>
    </a>
    <a href="<?= base_url('setup/room/rates') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-layers"></i> <?= ld('App.rate_plan_col') ?>
    </a>
    <button type="button" onclick="openPkgModal()"
            class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 inline-flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= $isId ? 'Tambah Master Breakdown' : 'Add Package Breakdown' ?>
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

<?php if (! empty($global_tax_inclusive)): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <i class="cil-check-circle text-base text-emerald-600"></i>
        <span><?= ld('App.global_nett_active_banner') ?></span>
    </div>
    <a href="<?= base_url('setup/tax-service') ?>" class="text-[11px] underline font-bold text-emerald-700 whitespace-nowrap"><?= ld('App.manage_tax_service') ?></a>
</div>
<?php endif; ?>

<div class="mb-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl px-4 py-2.5 text-xs flex items-start gap-2">
    <i class="cil-info text-base text-blue-600 shrink-0 mt-0.5"></i>
    <span>
        <?= $isId
            ? 'Master Breakdown digunakan sebagai komponen paket (Breakfast, Lunch, Dinner, Coffee Break, Meeting Room, dll.) yang dapat dipasang <b>lebih dari 1 package</b> pada setiap <b>Tarif Kamar (Room Rate)</b>. Harga Folio tamu tetap 1 baris sesuai tarif kamar, sedangkan Jurnal USALI otomatis membagi ke masing-masing COA breakdown dan sisanya ke Room Revenue.'
            : 'Package Breakdown items (Breakfast, Lunch, Dinner, Coffee Break, Meeting Room, etc.) can be attached in <b>multiples</b> to any <b>Room Rate</b>. Guest Folio stays 1 single package line while USALI journals automatically split each breakdown to its Revenue COA and credit the remainder to Room Revenue.' ?>
    </span>
</div>

<!-- Category Filter Pills -->
<div class="mb-4 flex flex-wrap items-center gap-1.5 text-xs">
    <a href="<?= base_url('setup/package-breakdown') ?>"
       class="px-3 py-1.5 rounded-xl font-bold transition-colors <?= $active_category === '' ? 'bg-pms-primary text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= $isId ? 'Semua' : 'All' ?>
    </a>
    <?php foreach ($categories as $ck => $clabel): ?>
        <a href="<?= base_url('setup/package-breakdown?category=' . urlencode($ck)) ?>"
           class="px-3 py-1.5 rounded-xl font-bold transition-colors <?= $active_category === $ck ? 'bg-pms-primary text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            <?= esc($clabel) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= $isId ? 'Kategori' : 'Category' ?></th>
                    <th class="py-2.5 px-3 text-right"><?= $isId ? 'Harga Default / Nilai' : 'Default Price / Value' ?></th>
                    <th class="py-2.5 px-3"><?= $isId ? 'COA Pendapatan (USALI)' : 'Revenue COA (USALI)' ?></th>
                    <th class="py-2.5 px-3 text-center"><?= $isId ? 'Dipakai' : 'Used In' ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-gift text-3xl block mb-1"></i>
                        <?= $isId ? 'Belum ada Master Breakdown.' : 'No Package Breakdowns yet.' ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($items as $it): ?>
                <?php
                    $cCls   = $catBadge[$it['category'] ?? 'other'] ?? 'bg-slate-100 text-slate-600';
                    $cLabel = $categories[$it['category'] ?? 'other'] ?? ucfirst((string) ($it['category'] ?? 'other'));
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($it['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($it['name']) ?></span>
                        </div>
                        <?php if (! empty($it['notes'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($it['notes']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $cCls ?>"><?= esc($cLabel) ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                        <div>
                            <?php if (! empty($it['is_percentage'])): ?>
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700"><?= rtrim(rtrim(number_format((float) $it['default_amount'], 2), '0'), '.') ?>%</span>
                            <?php else: ?>
                                Rp <?= number_format((float) $it['default_amount'], 0, ',', '.') ?>
                            <?php endif; ?>
                        </div>
                        <div class="mt-0.5 font-sans">
                            <?php $pbBadge = \App\Models\TaxServiceModel::formatTaxBadge($it, ! empty($global_tax_inclusive)); ?>
                            <span class="px-1.5 py-0.5 rounded <?= esc($pbBadge['class']) ?> text-[9px] font-bold"><?= esc($pbBadge['label']) ?></span>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-[11px]">
                        <?php if (! empty($it['coa_code'])): ?>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold"><?= esc($it['coa_code']) ?></span>
                            <span class="text-slate-600 ml-1"><?= esc($it['coa_name'] ?? '') ?></span>
                        <?php elseif (! empty($it['tx_code'])): ?>
                            <span class="text-slate-500">Tx: <b><?= esc($it['tx_code']) ?></b></span>
                        <?php else: ?>
                            <span class="text-slate-400 italic"><?= $isId ? 'Auto USALI' : 'Auto USALI' ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">
                            <?= (int) ($it['used_in_rates'] ?? 0) ?> <?= $isId ? 'Tarif' : 'Rate(s)' ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= $it['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $it['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $it['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openPkgModal(<?= htmlspecialchars(json_encode($it), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/package-breakdown/toggle/' . $it['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= $isId ? 'Ubah Status Breakdown?' : 'Change Breakdown Status?' ?>', html: '<b><?= esc($it['name'], 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 <?= $it['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($it['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $it['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/package-breakdown/delete/' . $it['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= $isId ? 'Hapus Master Breakdown?' : 'Delete Package Breakdown?' ?>', html: '<b><?= esc($it['code'] . ' — ' . $it['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                        title="<?= esc(ld('App.delete')) ?>">
                                    <i class="cil-trash"></i>
                                </button>
                            </form>
                        </div>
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
<!-- Modal: Add / Edit Master Breakdown -->
<div id="modal-pkg-breakdown" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <h3 id="pkg-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-gift mr-1.5 text-pms-primary"></i><?= $isId ? 'Tambah Master Breakdown' : 'Add Package Breakdown' ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-pkg-breakdown')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>

        <form id="pkg-form" method="post" action="<?= base_url('setup/package-breakdown/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="pkg-code" required maxlength="30" placeholder="PKG-CB"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'Nama Package / Breakdown' : 'Package / Breakdown Name' ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="pkg-name" required placeholder="<?= $isId ? 'Contoh: Coffee Break / Dinner / Breakfast' : 'e.g. Coffee Break / Dinner / Breakfast' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'Kategori' : 'Category' ?></label>
                    <select name="category" id="pkg-cat" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($categories as $ck => $cl): ?>
                            <option value="<?= esc($ck) ?>"><?= esc($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'Tipe Nilai' : 'Value Type' ?></label>
                    <select name="is_percentage" id="pkg-ispct" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0"><?= $isId ? 'Nominal Tetap (Rp)' : 'Fixed Amount (Rp)' ?></option>
                        <option value="1"><?= $isId ? 'Persentase (%)' : 'Percentage (%)' ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'Harga Default / Nilai' : 'Default Amount' ?> <span class="text-rose-500">*</span></label>
                    <input type="number" name="default_amount" id="pkg-amount" required min="0" step="1000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-slate-800">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'Pos Transaksi (Opsional)' : 'Transaction Type (Optional)' ?></label>
                    <select name="transaction_type_id" id="pkg-tx" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= $isId ? '— Pilih Pos Transaksi —' : '— Select Transaction Type —' ?></option>
                        <?php foreach ($tx_types ?? [] as $t): ?>
                            <option value="<?= (int) $t['id'] ?>">[<?= esc($t['code']) ?>] <?= esc($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= $isId ? 'COA Pendapatan (USALI)' : 'Revenue COA (USALI)' ?></label>
                    <select name="coa_id" id="pkg-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= $isId ? '— Ikuti COA Pos Transaksi / Auto —' : '— Follow Tx Type COA / Auto —' ?></option>
                        <?php foreach ($coas ?? [] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_taxable" id="pkg-taxable" value="1" onchange="syncPkgBreakdownTaxBoxes()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= $isId ? 'Tax (Pajak)' : 'Tax (PB1)' ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_serviceable" id="pkg-serviceable" value="1" onchange="syncPkgBreakdownTaxBoxes()" class="w-4 h-4 rounded accent-indigo-600">
                    <span>Service Charge</span>
                </label>
                <label id="pkg-inclusive-wrap" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_tax_inclusive" id="pkg-inclusive" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span>Inclusive (Nett)</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                    <input type="text" name="notes" id="pkg-notes" placeholder="<?= $isId ? 'Keterangan singkat komponen paket...' : 'Short notes...' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="pkg-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-pkg-breakdown')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 inline-flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var pkgIsId          = <?= json_encode($isId) ?>;
var pmsGlobalTaxIncl = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;

function syncPkgBreakdownTaxBoxes() {
    var taxable = document.getElementById('pkg-taxable');
    var service = document.getElementById('pkg-serviceable');
    var incl    = document.getElementById('pkg-inclusive');
    var wrap    = document.getElementById('pkg-inclusive-wrap');
    if (!taxable || !service || !incl || !wrap) return;
    var hasAny = taxable.checked || service.checked;
    incl.disabled = !hasAny;
    wrap.classList.toggle('opacity-50', !hasAny);
}

function openPkgModal(item) {
    var form = document.getElementById('pkg-form');
    if (!form) return;
    form.reset();

    if (item && item.id) {
        form.action = '<?= base_url('setup/package-breakdown/update') ?>/' + item.id;
        document.getElementById('pkg-modal-title').innerHTML = '<i class="cil-pencil mr-1.5 text-pms-primary"></i>' + (pkgIsId ? 'Edit Master Breakdown' : 'Edit Package Breakdown');
        document.getElementById('pkg-code').value        = item.code || '';
        document.getElementById('pkg-name').value        = item.name || '';
        document.getElementById('pkg-cat').value         = item.category || 'fnb';
        document.getElementById('pkg-ispct').value       = parseInt(item.is_percentage || 0, 10) === 1 ? '1' : '0';
        document.getElementById('pkg-amount').value      = parseFloat(item.default_amount || 0);
        var pbTax = parseInt(item.is_taxable !== undefined && item.is_taxable !== null ? item.is_taxable : 1, 10) === 1;
        var pbSvc = (item.is_serviceable !== undefined && item.is_serviceable !== null) ? parseInt(item.is_serviceable, 10) === 1 : pbTax;
        document.getElementById('pkg-taxable').checked     = pbTax;
        document.getElementById('pkg-serviceable').checked = pbSvc;
        document.getElementById('pkg-inclusive').checked   = parseInt(item.is_tax_inclusive || 0, 10) === 1;
        document.getElementById('pkg-tx').value          = item.transaction_type_id || '';
        document.getElementById('pkg-coa').value         = item.coa_id || '';
        document.getElementById('pkg-notes').value       = item.notes || '';
        document.getElementById('pkg-active').value      = parseInt(item.is_active ?? 1, 10) === 1 ? '1' : '0';
    } else {
        form.action = '<?= base_url('setup/package-breakdown/store') ?>';
        document.getElementById('pkg-modal-title').innerHTML = '<i class="cil-gift mr-1.5 text-pms-primary"></i>' + (pkgIsId ? 'Tambah Master Breakdown' : 'Add Package Breakdown');
        document.getElementById('pkg-cat').value         = 'fnb';
        document.getElementById('pkg-ispct').value       = '0';
        document.getElementById('pkg-taxable').checked     = true;
        document.getElementById('pkg-serviceable').checked = true;
        document.getElementById('pkg-inclusive').checked   = pmsGlobalTaxIncl;
        document.getElementById('pkg-active').value      = '1';
    }

    syncPkgBreakdownTaxBoxes();
    pmsOpenModal('modal-pkg-breakdown');
}

(function() {
    const m = document.getElementById('modal-pkg-breakdown');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-pkg-breakdown'); };
})();
</script>
<?= $this->endSection() ?>
