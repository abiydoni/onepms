<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-history mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <span class="px-3 py-1.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-black">
        <?= esc(pms_t('Versi Saat Ini:', 'Current Version:')) ?> v<?= esc(ltrim($appVersion, 'vV')) ?>
    </span>
    <?php if (! empty($is_superadmin)): ?>
        <button type="button" onclick="openChangelogModal(null)" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-plus mr-1"></i> <?= esc(pms_t('Tambah Catatan Rilis', 'Add Release Note')) ?>
        </button>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $isId = pms_is_id(); ?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 text-xs">
    <!-- Release Timeline -->
    <div class="lg:col-span-8 space-y-4">
        <?php if (empty($releases)): ?>
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-400">
                <?= esc(pms_t('Belum ada catatan rilis di database.', 'No release notes in database yet.')) ?>
            </div>
        <?php else: foreach ($releases as $rel):
            $badge = $isId ? ($rel['badge_id'] ?: $rel['badge_en']) : ($rel['badge_en'] ?: $rel['badge_id']);
            $rawItems = $isId ? ($rel['items_id'] ?: $rel['items_en']) : ($rel['items_en'] ?: $rel['items_id']);
            $items = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $rawItems))));
            $col = preg_replace('/[^a-z]/', '', (string) ($rel['color'] ?: 'indigo')) ?: 'indigo';
        ?>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="px-2.5 py-1 rounded-lg bg-<?= esc($col) ?>-100 text-<?= esc($col) ?>-800 font-mono font-black text-xs"><?= esc($rel['version']) ?></span>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase"><?= esc($badge) ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-slate-400 text-[11px]"><i class="fa-regular fa-calendar mr-1"></i><?= esc($rel['release_date']) ?></span>
                        <?php if (! empty($is_superadmin)): ?>
                            <button type="button" onclick='openChangelogModal(<?= htmlspecialchars(json_encode($rel), ENT_QUOTES, 'UTF-8') ?>)'
                                    class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px]" title="<?= esc(pms_t('Edit', 'Edit')) ?>">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="post" action="<?= base_url('info/changelog/delete/' . (int) $rel['id']) ?>" class="inline"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Catatan Rilis?', 'Delete Release Note?'), 'js') ?>', text: '<?= esc(pms_t('Catatan rilis ini akan dihapus.', 'This release note will be removed.'), 'js') ?>', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px]" title="<?= esc(pms_t('Hapus', 'Delete')) ?>">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <ul class="space-y-2 text-slate-700">
                    <?php foreach ($items as $it): ?>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                            <span class="leading-relaxed"><?= esc($it) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Applied DB Migrations History -->
    <div class="lg:col-span-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800 uppercase"><?= esc(pms_t('Riwayat Migrasi Database Terbaru', 'Recent Applied DB Migrations')) ?></h3>
                <a href="<?= base_url('info/system-status') ?>" class="text-[11px] font-semibold text-indigo-600 hover:underline"><?= esc(pms_t('Detail', 'Details')) ?></a>
            </div>
            <div class="divide-y divide-slate-100">
                <?php if (empty($recentMigrations)): ?>
                    <div class="p-4 text-center text-slate-400"><?= esc(pms_t('Belum ada riwayat migrasi.', 'No migration history.')) ?></div>
                <?php else: foreach ($recentMigrations as $m):
                    $shortCls = basename(str_replace('\\', '/', (string) ($m['class'] ?? '')));
                ?>
                    <div class="px-4 py-2.5">
                        <div class="font-bold text-slate-800 truncate" title="<?= esc($m['class'] ?? '') ?>"><?= esc($shortCls) ?></div>
                        <div class="text-[10px] font-mono text-slate-400 flex justify-between mt-0.5">
                            <span>v<?= esc($m['version'] ?? '-') ?></span>
                            <span>Batch #<?= (int) ($m['batch'] ?? 0) ?></span>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (! empty($is_superadmin)): ?>
<?= $this->section('extra_content') ?>
<div id="modal-info-changelog" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-info-changelog')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 id="clModalTitle" class="text-sm font-bold text-slate-800"></h3>
            <button type="button" onclick="pmsCloseModal('modal-info-changelog')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form id="clForm" method="post" action="<?= base_url('info/changelog/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Versi *', 'Version *')) ?></label>
                    <input type="text" name="version" id="cl-ver" required placeholder="v1.4.1" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Tanggal Rilis', 'Release Date')) ?></label>
                    <input type="date" name="release_date" id="cl-date" value="<?= date('Y-m-d') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Warna', 'Color')) ?></label>
                    <select name="color" id="cl-color" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <?php foreach (['indigo', 'emerald', 'blue', 'amber', 'rose', 'slate'] as $c): ?>
                            <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Label Badge (ID)', 'Badge Label (ID)')) ?></label>
                    <input type="text" name="badge_id" id="cl-bid" value="Terbaru" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Label Badge (EN)', 'Badge Label (EN)')) ?></label>
                    <input type="text" name="badge_en" id="cl-ben" value="Latest" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Poin Perubahan ID (1 baris = 1 poin) *', 'Changes ID (1 line = 1 bullet) *')) ?></label>
                <textarea name="items_id" id="cl-iid" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Poin Perubahan EN (1 baris = 1 poin)', 'Changes EN (1 line = 1 bullet)')) ?></label>
                <textarea name="items_en" id="cl-ien" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-info-changelog')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"><i class="fa-solid fa-save mr-1"></i><?= esc(pms_t('Simpan', 'Save')) ?></button>
            </div>
        </form>
    </div>
</div>
<script>
window.openChangelogModal = function(row) {
    const f = document.getElementById('clForm');
    const t = document.getElementById('clModalTitle');
    if (row && row.id) {
        f.action = '<?= base_url('info/changelog/update') ?>/' + row.id;
        t.textContent = <?= json_encode(pms_t('Edit Catatan Rilis', 'Edit Release Note')) ?>;
        document.getElementById('cl-ver').value = row.version || '';
        document.getElementById('cl-date').value = row.release_date || '';
        document.getElementById('cl-color').value = row.color || 'indigo';
        document.getElementById('cl-bid').value = row.badge_id || '';
        document.getElementById('cl-ben').value = row.badge_en || '';
        document.getElementById('cl-iid').value = row.items_id || '';
        document.getElementById('cl-ien').value = row.items_en || '';
    } else {
        f.action = '<?= base_url('info/changelog/store') ?>';
        t.textContent = <?= json_encode(pms_t('Tambah Catatan Rilis Baru', 'Add New Release Note')) ?>;
        f.reset();
        document.getElementById('cl-date').value = '<?= date('Y-m-d') ?>';
        document.getElementById('cl-bid').value = 'Terbaru';
        document.getElementById('cl-ben').value = 'Latest';
    }
    pmsOpenModal('modal-info-changelog');
};
</script>
<?= $this->endSection() ?>
<?php endif; ?>
