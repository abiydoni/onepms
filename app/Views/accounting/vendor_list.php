<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/purchase-order') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-file-invoice mr-1"></i> <?= pms_t('Purchase Order', 'Purchase Order') ?>
    </a>
    <a href="<?= base_url('accounting/purchase-invoice') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-receipt mr-1"></i> <?= pms_t('Invoice AP', 'AP Invoices') ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-add-vendor')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Tambah Vendor', 'Add Vendor') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$totalAp = array_sum(array_map(fn($v) => (float) ($v['ap_balance'] ?? 0), $vendors));
?>
<div class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500 font-medium"><?= pms_t('Total Vendor Terdaftar', 'Total Registered Vendors') ?></p>
            <p class="text-2xl font-bold text-slate-800 mt-1"><?= count($vendors) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500 font-medium"><?= pms_t('Total Saldo Hutang (AP)', 'Total Payable Balance (AP)') ?></p>
            <p class="text-2xl font-bold text-rose-600 mt-1">Rp <?= number_format($totalAp, 0, ',', '.') ?></p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Master Vendor / Supplier', 'Vendor / Supplier Master') ?></h3>
            <a href="<?= base_url('accounting/ap-aging') ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Lihat AP Aging', 'View AP Aging') ?> &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5"><?= pms_t('Kode', 'Code') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('Nama Vendor', 'Vendor Name') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('Kategori', 'Category') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('Kontak', 'Contact') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('TOP', 'Terms') ?></th>
                        <th class="px-4 py-2.5 text-right"><?= pms_t('Saldo AP', 'AP Balance') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($vendors)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada vendor terdaftar.', 'No vendors registered yet.') ?></td></tr>
                    <?php else: foreach ($vendors as $v): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-semibold text-indigo-700"><?= esc($v['vendor_code']) ?></td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800"><?= esc($v['name']) ?></div>
                                <?php if (!empty($v['bank_info'])): ?>
                                    <div class="text-[11px] text-slate-400"><?= esc($v['bank_info']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600"><?= esc($v['category']) ?></span></td>
                            <td class="px-4 py-2.5">
                                <div><?= esc($v['contact_person'] ?: '-') ?></div>
                                <div class="text-[11px] text-slate-400"><?= esc($v['phone'] ?: $v['email'] ?: '') ?></div>
                            </td>
                            <td class="px-4 py-2.5"><?= (int) $v['payment_terms'] ?> <?= pms_t('hr', 'days') ?></td>
                            <td class="px-4 py-2.5 text-right font-bold <?= (float) $v['ap_balance'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                Rp <?= number_format((float) $v['ap_balance'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-vendor" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-vendor')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-truck-field text-indigo-600"></i> <?= pms_t('Tambah Vendor / Supplier', 'Add Vendor / Supplier') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-vendor')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/vendor-list/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('Kode Vendor (Opsional)', 'Vendor Code (Optional)') ?></label>
                    <input type="text" name="vendor_code" placeholder="Auto: VND-0001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('Kategori', 'Category') ?></label>
                    <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                        <option value="F&B Supplier">F&B Supplier</option>
                        <option value="Amenities & HK">Amenities & HK</option>
                        <option value="Engineering & Parts">Engineering & Parts</option>
                        <option value="IT & Utility">IT & Utility</option>
                        <option value="General">General</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('Nama Vendor *', 'Vendor Name *') ?></label>
                <input type="text" name="name" required placeholder="<?= esc(pms_t('PT Sumber Makmur Abadi', 'e.g. Global Hospitality Supply Co.')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('PIC / Kontak', 'PIC / Contact') ?></label>
                    <input type="text" name="contact_person" placeholder="<?= esc(pms_t('Nama PIC', 'Contact Name')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('Telepon', 'Phone') ?></label>
                    <input type="text" name="phone" placeholder="08xx..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input type="email" name="email" placeholder="sales@vendor.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('TOP (Hari)', 'Payment Terms (Days)') ?></label>
                    <input type="number" name="payment_terms" value="30" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1"><?= pms_t('Info Rekening Bank', 'Bank Account Info') ?></label>
                <input type="text" name="bank_info" placeholder="<?= esc(pms_t('BCA 1234567890 a/n PT ...', 'Bank Name & Account No.')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-vendor')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i> <?= pms_t('Simpan Vendor', 'Save Vendor') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
