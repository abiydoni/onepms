<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('accounting/purchase-order') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-file-invoice mr-1"></i> Purchase Order
    </a>
    <a href="<?= base_url('accounting/purchase-invoice') ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
        <i class="fa-solid fa-receipt mr-1"></i> Invoice AP
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$totalAp = array_sum(array_map(fn($v) => (float) ($v['ap_balance'] ?? 0), $vendors));
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Form Tambah Vendor -->
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-truck-field text-indigo-600"></i> Tambah Vendor / Supplier
        </h3>
        <form action="<?= base_url('accounting/vendor-list/store') ?>" method="post" class="space-y-3 text-sm">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Vendor (Opsional)</label>
                    <input type="text" name="vendor_code" placeholder="Auto: VND-0001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori</label>
                    <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        <option value="F&B Supplier">F&B Supplier</option>
                        <option value="Amenities & HK">Amenities & HK</option>
                        <option value="Engineering & Parts">Engineering & Parts</option>
                        <option value="IT & Utility">IT & Utility</option>
                        <option value="General">General</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Vendor *</label>
                <input type="text" name="name" required placeholder="PT Sumber Makmur Abadi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">PIC / Kontak</label>
                    <input type="text" name="contact_person" placeholder="Nama PIC" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Telepon</label>
                    <input type="text" name="phone" placeholder="08xx..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input type="email" name="email" placeholder="sales@vendor.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">TOP (Hari)</label>
                    <input type="number" name="payment_terms" value="30" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Info Rekening Bank</label>
                <input type="text" name="bank_info" placeholder="BCA 1234567890 a/n PT ..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs">
                <i class="fa-solid fa-plus mr-1"></i> Simpan Vendor
            </button>
        </form>
    </div>

    <!-- Daftar Vendor -->
    <div class="lg:col-span-8 space-y-4">
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500 font-medium">Total Vendor Terdaftar</p>
                <p class="text-2xl font-bold text-slate-800 mt-1"><?= count($vendors) ?></p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500 font-medium">Total Saldo Hutang (AP)</p>
                <p class="text-2xl font-bold text-rose-600 mt-1">Rp <?= number_format($totalAp, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800">Master Vendor / Supplier</h3>
                <a href="<?= base_url('accounting/ap-aging') ?>" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat AP Aging &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Kode</th>
                            <th class="px-4 py-2.5">Nama Vendor</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5">Kontak</th>
                            <th class="px-4 py-2.5">TOP</th>
                            <th class="px-4 py-2.5 text-right">Saldo AP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($vendors)): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada vendor terdaftar.</td></tr>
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
                                <td class="px-4 py-2.5"><?= (int) $v['payment_terms'] ?> hr</td>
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
</div>
<?= $this->endSection() ?>
