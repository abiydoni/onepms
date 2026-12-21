<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-lock-locked mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('info/about') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-info mr-1"></i> <?= esc(pms_t('Tentang OnePMS', 'About OnePMS')) ?>
    </a>
    <?php if (! empty($is_superadmin)): ?>
        <button type="button" onclick="pmsOpenModal('modal-edit-license')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-pen mr-1"></i> <?= esc(pms_t('Edit Info Aplikasi & Lisensi', 'Edit App & License')) ?>
        </button>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$nameCol    = pms_is_id() ? 'name_id' : 'name_en';
$licStatus  = strtoupper((string) ($license['license_status'] ?? 'ACTIVE'));
$statusCls  = match ($licStatus) {
    'EXPIRED' => 'bg-rose-500/20 border-rose-400/40 text-rose-300',
    'TRIAL'   => 'bg-amber-500/20 border-amber-400/40 text-amber-300',
    default   => 'bg-emerald-500/20 border-emerald-400/40 text-emerald-300',
};
$maxRooms    = (int) ($license['max_rooms'] ?? 0);
$maxUsers    = (int) ($license['max_users'] ?? 0);
$maxBranches = (int) ($license['max_branches'] ?? 0);
?>
<div class="space-y-5 text-xs">
    <!-- License Certificate Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-900 text-white p-6 shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[10px] font-black uppercase tracking-wider mb-2 <?= $statusCls ?>">
                    <i class="fa-solid fa-circle-check"></i> <?= esc($licStatus . ' • ' . ($license['license_edition'] ?? 'Enterprise')) ?>
                </div>
                <h3 class="text-xl font-black"><?= esc(($license['licensed_to'] ?? '') ?: ($company['name'] ?? 'OnePMS Property')) ?></h3>
                <p class="text-blue-200 text-xs mt-0.5"><?= esc($company['legal_name'] ?? ($license['app_name'] ?? '')) ?></p>
            </div>
            <div class="bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-right">
                <div class="text-[10px] uppercase tracking-widest text-blue-200"><?= esc(pms_t('Kode Lisensi Properti', 'Property License Key')) ?></div>
                <div class="font-mono font-black text-sm text-amber-300 tracking-wider mt-0.5"><?= esc($license['license_key'] ?? '-') ?></div>
                <div class="text-[10px] text-blue-200 mt-0.5">
                    v<?= esc($license['app_version'] ?? '1.0.0') ?> &bull;
                    <?= ! empty($license['expiry_date'])
                        ? esc(pms_t('Berlaku s/d ', 'Valid until ') . $license['expiry_date'])
                        : esc(pms_t('Lisensi Selamanya (Lifetime)', 'Lifetime License')) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Usage & Entitlements -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-indigo-600"></i>
                <?= esc(pms_t('Kapasitas & Pemakaian Properti', 'Property Capacity & Usage')) ?>
            </h3>
            <dl class="divide-y divide-slate-100">
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500"><?= esc(pms_t('Edisi Lisensi', 'License Edition')) ?></dt>
                    <dd class="font-bold text-indigo-700"><?= esc($license['license_edition'] ?? '-') ?></dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500"><?= esc(pms_t('Tanggal Terbit / Kedaluwarsa', 'Issued / Expiry Date')) ?></dt>
                    <dd class="font-mono font-semibold text-slate-800">
                        <?= esc($license['issued_date'] ?: '-') ?> / <?= esc($license['expiry_date'] ?: pms_t('Selamanya', 'Lifetime')) ?>
                    </dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500"><?= esc(pms_t('Kamar Aktif / Kuota', 'Active Rooms / Quota')) ?></dt>
                    <dd class="font-mono font-bold text-slate-800">
                        <?= (int) $usage['rooms_active'] ?> / <?= $maxRooms > 0 ? $maxRooms : 'Unlimited' ?>
                    </dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500"><?= esc(pms_t('Pengguna Aktif / Kuota', 'Active Users / Quota')) ?></dt>
                    <dd class="font-mono font-bold text-slate-800">
                        <?= (int) $usage['users_active'] ?> / <?= $maxUsers > 0 ? $maxUsers : 'Unlimited' ?>
                    </dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500"><?= esc(pms_t('Cabang Aktif / Kuota', 'Active Branches / Quota')) ?></dt>
                    <dd class="font-mono font-bold text-slate-800">
                        <?= (int) $usage['branches'] ?> / <?= $maxBranches > 0 ? $maxBranches : 'Unlimited' ?>
                    </dd>
                </div>
            </dl>
        </div>

        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-cubes text-emerald-600"></i>
                <?= esc(pms_t('Modul Berlisensi yang Aktif', 'Licensed Active Modules')) ?> (<?= count($activeModules) ?>)
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                <?php foreach ($activeModules as $m): ?>
                    <div class="px-3 py-2 rounded-lg bg-emerald-50/70 border border-emerald-200 flex items-center gap-2 text-emerald-900 font-semibold">
                        <i class="fa-solid fa-check text-emerald-600 text-[11px]"></i>
                        <span class="truncate"><?= esc($m[$nameCol] ?? $m['name_en']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 leading-relaxed">
                <div class="font-bold text-slate-800 mb-1"><?= esc(pms_t('Hak Cipta & Ketentuan Penggunaan', 'Copyright & Terms of Use')) ?></div>
                <?= esc(pms_t(
                    'Perangkat lunak OnePMS (One Property Management System) dilisensikan khusus untuk penggunaan operasional properti terdaftar. Dilarang menggandakan, mendistribusikan ulang, atau memodifikasi lisensi tanpa izin tertulis dari pemilik lisensi.',
                    'OnePMS (One Property Management System) software is licensed exclusively for operational use by the registered property. Unauthorized duplication, redistribution, or license modification without written permission is prohibited.'
                )) ?>
                <div class="mt-2 font-mono text-[10px] text-slate-400">&copy; <?= date('Y') ?> OnePMS Hospitality Suite. All rights reserved.</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (! empty($is_superadmin)): ?>
<?= $this->section('extra_content') ?>
<div id="modal-edit-license" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-edit-license')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-key text-indigo-600"></i>
                <?= esc(pms_t('Pengaturan Info Aplikasi, Support & Lisensi', 'Application, Support & License Settings')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-edit-license')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('info/license/save') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Nama Aplikasi', 'Application Name')) ?></label>
                    <input type="text" name="app_name" value="<?= esc($license['app_name'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Versi Aplikasi', 'App Version')) ?></label>
                    <input type="text" name="app_version" value="<?= esc($license['app_version'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Kode Lisensi', 'License Key')) ?></label>
                    <input type="text" name="license_key" value="<?= esc($license['license_key'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Edisi', 'Edition')) ?></label>
                    <input type="text" name="license_edition" value="<?= esc($license['license_edition'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status</label>
                    <select name="license_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <?php foreach (['ACTIVE', 'TRIAL', 'EXPIRED'] as $st): ?>
                            <option value="<?= $st ?>" <?= strtoupper((string) ($license['license_status'] ?? 'ACTIVE')) === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Dilisensikan Kepada', 'Licensed To')) ?></label>
                    <input type="text" name="licensed_to" value="<?= esc($license['licensed_to'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Tgl Terbit / Rilis', 'Issued / Release Date')) ?></label>
                    <input type="date" name="issued_date" value="<?= esc($license['issued_date'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    <input type="hidden" name="release_date" value="<?= esc($license['release_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Kedaluwarsa (Kosong = Lifetime)', 'Expiry (Blank = Lifetime)')) ?></label>
                    <input type="date" name="expiry_date" value="<?= esc($license['expiry_date'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Maks Kamar (0=Unlim)', 'Max Rooms (0=Unlim)')) ?></label>
                    <input type="number" name="max_rooms" min="0" value="<?= (int) ($license['max_rooms'] ?? 0) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Maks User (0=Unlim)', 'Max Users (0=Unlim)')) ?></label>
                    <input type="number" name="max_users" min="0" value="<?= (int) ($license['max_users'] ?? 0) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Maks Cabang (0=Unlim)', 'Max Branches (0=Unlim)')) ?></label>
                    <input type="number" name="max_branches" min="0" value="<?= (int) ($license['max_branches'] ?? 0) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Email Support', 'Support Email')) ?></label>
                    <input type="email" name="support_email" value="<?= esc($license['support_email'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Telepon Support', 'Support Phone')) ?></label>
                    <input type="text" name="support_phone" value="<?= esc($license['support_phone'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Deskripsi Aplikasi (ID)', 'App Description (ID)')) ?></label>
                    <textarea name="app_description_id" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"><?= esc($license['app_description_id'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Deskripsi Aplikasi (EN)', 'App Description (EN)')) ?></label>
                    <textarea name="app_description_en" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"><?= esc($license['app_description_en'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Catatan Support (ID)', 'Support Notes (ID)')) ?></label>
                    <textarea name="support_notes_id" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"><?= esc($license['support_notes_id'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Catatan Support (EN)', 'Support Notes (EN)')) ?></label>
                    <textarea name="support_notes_en" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"><?= esc($license['support_notes_en'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-edit-license')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"><i class="fa-solid fa-save mr-1"></i><?= esc(pms_t('Simpan Pengaturan', 'Save Settings')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
<?php endif; ?>
