<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-building mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5 text-xs text-blue-800 flex flex-wrap items-center justify-between gap-2">
        <span><i class="fa-solid fa-link mr-1.5"></i><?= pms_t('Terintegrasi langsung dengan <strong>Front Office Company Directory</strong> (`pms_fo_companies`), Reservasi, Kontrak Tarif, &amp; Allotment.', 'Directly integrated with <strong>Front Office Company Directory</strong> (`pms_fo_companies`), Reservations, Rate Contracts, &amp; Allotments.') ?></span>
        <a href="<?= base_url('front-office/company') ?>" class="font-bold underline"><?= esc(pms_t('Buka Direktori FO', 'Open FO Directory')) ?> &rarr;</a>
    </div>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url($routeBase) ?>" class="flex items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(pms_t('Cari kode, nama, PIC, kota...', 'Search code, name, PIC, city...')) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[220px]">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold"><?= esc(pms_t('Cari', 'Search')) ?></button>
        </form>
        <button type="button" onclick="document.getElementById('modalAddAcc').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Tambah Akun', 'Add Account')) ?></button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Nama', 'Code & Name')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Segmen & PIC', 'Segment & PIC')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Limit Kredit', 'Credit Limit')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Reservasi FO', 'FO Reservations')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Total Produksi', 'Total Production')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Kontrak / Allotment', 'Contracts / Allotments')) ?></th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($accounts)): ?>
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400"><?= esc(pms_t('Belum ada akun pada segmen ini.', 'No accounts in this segment yet.')) ?></td></tr>
                    <?php else: foreach ($accounts as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($a['name']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($a['code']) ?> &bull; <?= esc($a['city'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[10px]"><?= esc($a['segment']) ?></span>
                                <div class="text-[11px] text-slate-500 mt-0.5"><?= esc($a['contact_person'] ?: '-') ?> <?= $a['phone'] ? '· ' . esc($a['phone']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">Rp <?= number_format((float) $a['credit_limit'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center font-bold text-blue-600"><?= (int) $a['res_count'] ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $a['res_revenue'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center">
                                <a href="<?= base_url('sales/corporate-rates') ?>" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold hover:bg-blue-50"><?= (int) $a['active_contracts'] ?> <?= esc(pms_t('Kontrak', 'Contracts')) ?></a>
                                <a href="<?= base_url('sales/allotment') ?>" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold hover:bg-blue-50 ml-1"><?= (int) $a['active_allotments'] ?> <?= esc(pms_t('Allot', 'Allot')) ?></a>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ! empty($a['is_active']) ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= ! empty($a['is_active']) ? esc(pms_t('Aktif', 'Active')) : esc(pms_t('Nonaktif', 'Inactive')) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalAddAcc" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900"><?= esc(pms_t('Tambah', 'Add')) ?> <?= esc($title) ?></h3>
            <button type="button" onclick="document.getElementById('modalAddAcc').classList.add('hidden')" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url($routeBase . '/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="<?= esc($routeBase) ?>">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Kode (Opsional)', 'Code (Optional)')) ?></label><input type="text" name="code" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Segmen', 'Segment')) ?></label>
                    <select name="segment" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach ($segments as $s): ?><option value="<?= esc($s) ?>" <?= $s === $defaultSegment ? 'selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-span-2"><label class="block font-semibold mb-1"><?= esc(pms_t('Nama Perusahaan / Agen *', 'Company / Agent Name *')) ?></label><input type="text" name="name" required class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Contact Person</label><input type="text" name="contact_person" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Telepon', 'Phone')) ?></label><input type="text" name="phone" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Kota', 'City')) ?></label><input type="text" name="city" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div class="col-span-2"><label class="block font-semibold mb-1"><?= esc(pms_t('Limit Kredit (Rp)', 'Credit Limit (Rp)')) ?></label><input type="number" name="credit_limit" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddAcc').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><?= esc(pms_t('Simpan', 'Save')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
