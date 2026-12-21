<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-book mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('info/faq') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-life-ring mr-1"></i> <?= esc(pms_t('FAQ & Bantuan', 'FAQ & Support')) ?>
    </a>
    <?php if (! empty($is_superadmin)): ?>
        <button type="button" onclick="openGuideModal(null)" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-plus mr-1"></i> <?= esc(pms_t('Tambah Panduan', 'Add Guide')) ?>
        </button>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $isId = pms_is_id(); ?>
<div class="space-y-4">
    <!-- Search Guide -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center gap-3 text-xs">
        <i class="fa-solid fa-magnifying-glass text-slate-400"></i>
        <input type="text" id="guideSearchInput"
               placeholder="<?= esc(pms_t('Cari panduan modul atau kata kunci (mis. Night Audit, BEO, Payroll, Rebate)...', 'Search module guide or keyword (e.g. Night Audit, BEO, Payroll, Rebate)...')) ?>"
               class="flex-1 outline-none text-slate-800 placeholder:text-slate-400">
        <span class="text-[11px] text-slate-400">OnePMS v<?= esc($appVersion) ?> &bull; <?= count($guides) ?> <?= esc(pms_t('panduan', 'guides')) ?></span>
    </div>

    <?php if (empty($guides)): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-xs text-slate-400">
            <?= esc(pms_t('Belum ada panduan pengguna di database.', 'No user guides found in database.')) ?>
        </div>
    <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4" id="guideGrid">
        <?php foreach ($guides as $g):
            $gTitle = $isId ? ($g['title_id'] ?: $g['title_en']) : ($g['title_en'] ?: $g['title_id']);
            $rawSteps = $isId ? ($g['steps_id'] ?: $g['steps_en']) : ($g['steps_en'] ?: $g['steps_id']);
            $steps = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $rawSteps))));
            $col = preg_replace('/[^a-z]/', '', (string) ($g['color'] ?: 'indigo')) ?: 'indigo';
        ?>
            <div class="guide-card bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between" data-search="<?= esc(strtolower($gTitle . ' ' . implode(' ', $steps))) ?>">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-<?= esc($col) ?>-100 text-<?= esc($col) ?>-700 flex items-center justify-center shrink-0">
                                <i class="<?= esc($g['icon'] ?: 'fa-solid fa-book') ?>"></i>
                            </span>
                            <span class="truncate"><?= esc($gTitle) ?></span>
                        </h3>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <?php if (! empty($g['target_route'])): ?>
                                <a href="<?= base_url($g['target_route']) ?>" class="text-[11px] font-semibold text-indigo-600 hover:underline whitespace-nowrap mr-1">
                                    <?= esc(pms_t('Buka →', 'Open →')) ?>
                                </a>
                            <?php endif; ?>
                            <?php if (! empty($is_superadmin)): ?>
                                <button type="button" onclick='openGuideModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8') ?>)'
                                        class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px]" title="<?= esc(pms_t('Edit', 'Edit')) ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="post" action="<?= base_url('info/user-guide/delete/' . (int) $g['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Panduan?', 'Delete Guide?'), 'js') ?>', text: '<?= esc(pms_t('Panduan ini akan dihapus dari daftar.', 'This guide will be removed.'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px]" title="<?= esc(pms_t('Hapus', 'Delete')) ?>">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <ol class="space-y-2 text-xs text-slate-600 list-decimal pl-5">
                        <?php foreach ($steps as $st): ?>
                            <li class="leading-relaxed"><?= esc($st) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
(function() {
    const input = document.getElementById('guideSearchInput');
    if (!input) return;
    input.addEventListener('input', function() {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.guide-card').forEach(card => {
            const hay = card.getAttribute('data-search') || '';
            card.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    });
})();
</script>
<?= $this->endSection() ?>

<?php if (! empty($is_superadmin)): ?>
<?= $this->section('extra_content') ?>
<div id="modal-info-guide" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-info-guide')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 id="guideModalTitle" class="text-sm font-bold text-slate-800"></h3>
            <button type="button" onclick="pmsCloseModal('modal-info-guide')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form id="guideForm" method="post" action="<?= base_url('info/user-guide/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Judul (Indonesia) *', 'Title (Indonesian) *')) ?></label>
                    <input type="text" name="title_id" id="gm-title-id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Judul (English)', 'Title (English)')) ?></label>
                    <input type="text" name="title_en" id="gm-title-en" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Route Tujuan', 'Target Route')) ?></label>
                    <input type="text" name="target_route" id="gm-route" placeholder="front-office/reservation" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Warna', 'Color')) ?></label>
                    <select name="color" id="gm-color" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <?php foreach (['blue', 'emerald', 'amber', 'indigo', 'rose', 'teal', 'purple', 'slate'] as $c): ?>
                            <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Urutan', 'Sort Order')) ?></label>
                    <input type="number" name="sort_order" id="gm-sort" value="1" min="1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Ikon FontAwesome', 'FontAwesome Icon')) ?></label>
                <input type="text" name="icon" id="gm-icon" value="fa-solid fa-book" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Langkah Panduan ID (1 baris = 1 langkah) *', 'Steps ID (1 line = 1 step) *')) ?></label>
                <textarea name="steps_id" id="gm-steps-id" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Langkah Panduan EN (1 baris = 1 langkah)', 'Steps EN (1 line = 1 step)')) ?></label>
                <textarea name="steps_en" id="gm-steps-en" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-info-guide')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"><i class="fa-solid fa-save mr-1"></i><?= esc(pms_t('Simpan', 'Save')) ?></button>
            </div>
        </form>
    </div>
</div>
<script>
window.openGuideModal = function(row) {
    const f = document.getElementById('guideForm');
    const t = document.getElementById('guideModalTitle');
    if (row && row.id) {
        f.action = '<?= base_url('info/user-guide/update') ?>/' + row.id;
        t.textContent = <?= json_encode(pms_t('Edit Panduan Pengguna', 'Edit User Guide')) ?>;
        document.getElementById('gm-title-id').value = row.title_id || '';
        document.getElementById('gm-title-en').value = row.title_en || '';
        document.getElementById('gm-route').value = row.target_route || '';
        document.getElementById('gm-color').value = row.color || 'indigo';
        document.getElementById('gm-sort').value = row.sort_order || 1;
        document.getElementById('gm-icon').value = row.icon || 'fa-solid fa-book';
        document.getElementById('gm-steps-id').value = row.steps_id || '';
        document.getElementById('gm-steps-en').value = row.steps_en || '';
    } else {
        f.action = '<?= base_url('info/user-guide/store') ?>';
        t.textContent = <?= json_encode(pms_t('Tambah Panduan Pengguna', 'Add User Guide')) ?>;
        f.reset();
        document.getElementById('gm-icon').value = 'fa-solid fa-book';
        document.getElementById('gm-sort').value = <?= count($guides) + 1 ?>;
    }
    pmsOpenModal('modal-info-guide');
};
</script>
<?= $this->endSection() ?>
<?php endif; ?>
