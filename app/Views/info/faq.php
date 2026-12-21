<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-life-ring mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('info/user-guide') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-book mr-1"></i> <?= esc(pms_t('Panduan Pengguna', 'User Guide')) ?>
    </a>
    <a href="<?= base_url('info/system-status') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold">
        <i class="cil-check-circle mr-1"></i> <?= esc(pms_t('Status Sistem', 'System Status')) ?>
    </a>
    <?php if (! empty($is_superadmin)): ?>
        <button type="button" onclick="openFaqModal(null)" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-plus mr-1"></i> <?= esc(pms_t('Tambah FAQ', 'Add FAQ')) ?>
        </button>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isId         = pms_is_id();
$supportNotes = $isId ? ($license['support_notes_id'] ?? '') : ($license['support_notes_en'] ?? ($license['support_notes_id'] ?? ''));
$supportEmail = ($license['support_email'] ?? '') ?: ($company['email'] ?? '-');
$supportPhone = ($license['support_phone'] ?? '') ?: ($company['phone'] ?? '-');
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 text-xs">
    <!-- FAQ List -->
    <div class="lg:col-span-8 space-y-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm flex items-center gap-2.5">
            <i class="fa-solid fa-magnifying-glass text-slate-400"></i>
            <input type="text" id="faqSearch"
                   placeholder="<?= esc(pms_t('Cari pertanyaan (mis. Night Audit, Backup, Device, Jurnal)...', 'Search questions (e.g. Night Audit, Backup, Device, Journal)...')) ?>"
                   class="flex-1 outline-none text-slate-800 placeholder:text-slate-400">
            <span class="text-[11px] text-slate-400"><?= count($faqs) ?> FAQ</span>
        </div>

        <div class="space-y-2.5" id="faqList">
            <?php if (empty($faqs)): ?>
                <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-400">
                    <?= esc(pms_t('Belum ada data FAQ di database.', 'No FAQ records found in database.')) ?>
                </div>
            <?php else: foreach ($faqs as $idx => $f):
                $qText = $isId ? ($f['question_id'] ?: $f['question_en']) : ($f['question_en'] ?: $f['question_id']);
                $aText = $isId ? ($f['answer_id'] ?: $f['answer_en']) : ($f['answer_en'] ?: $f['answer_id']);
            ?>
                <details class="faq-item group bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" <?= $idx === 0 ? 'open' : '' ?>
                         data-search="<?= esc(strtolower($f['category'] . ' ' . $qText . ' ' . $aText)) ?>">
                    <summary class="px-5 py-3.5 cursor-pointer list-none flex items-center justify-between gap-3 font-bold text-slate-800 hover:bg-slate-50">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-black uppercase shrink-0"><?= esc($f['category']) ?></span>
                            <span><?= esc($qText) ?></span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] transition-transform group-open:rotate-180 shrink-0"></i>
                    </summary>
                    <div class="px-5 pb-4 pt-2 text-slate-600 leading-relaxed border-t border-slate-100">
                        <p><?= nl2br(esc($aText)) ?></p>
                        <?php if (! empty($is_superadmin)): ?>
                            <div class="mt-3 pt-2 border-t border-slate-100 flex justify-end gap-1.5">
                                <button type="button" onclick='openFaqModal(<?= htmlspecialchars(json_encode($f), ENT_QUOTES, 'UTF-8') ?>)'
                                        class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold">
                                    <i class="fa-solid fa-pen mr-1"></i><?= esc(pms_t('Edit', 'Edit')) ?>
                                </button>
                                <form method="post" action="<?= base_url('info/faq/delete/' . (int) $f['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus FAQ?', 'Delete FAQ?'), 'js') ?>', text: '<?= esc(pms_t('Item FAQ ini akan dihapus.', 'This FAQ item will be removed.'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold">
                                        <i class="fa-solid fa-trash mr-1"></i><?= esc(pms_t('Hapus', 'Delete')) ?>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Support Contact Card -->
    <div class="lg:col-span-4 space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-headset text-indigo-600"></i>
                <?= esc(pms_t('Dukungan & IT Support', 'Technical & IT Support')) ?>
            </h3>
            <?php if ($supportNotes !== ''): ?>
                <p class="text-slate-600 leading-relaxed"><?= esc($supportNotes) ?></p>
            <?php endif; ?>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(pms_t('Properti', 'Property')) ?></span>
                    <span class="font-bold text-slate-800"><?= esc($company['name'] ?? ($license['licensed_to'] ?? '-')) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Email</span>
                    <span class="font-mono text-slate-700"><?= esc($supportEmail) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(pms_t('Telepon', 'Phone')) ?></span>
                    <span class="font-mono text-slate-700"><?= esc($supportPhone) ?></span>
                </div>
            </div>
            <div class="pt-2 space-y-2">
                <a href="<?= base_url('info/tickets') ?>" class="w-full py-2 px-3 rounded-lg bg-pms-primary text-white hover:opacity-90 font-bold flex items-center justify-between">
                    <span><i class="cil-comment-square mr-1.5"></i><?= esc(pms_t('Kirim Komplain / Usulan Tiket', 'Submit Feedback / Ticket')) ?></span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
                <a href="<?= base_url('info/system-status') ?>" class="w-full py-2 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold flex items-center justify-between">
                    <span><i class="cil-check-circle mr-1.5"></i><?= esc(pms_t('Cek Kesehatan Sistem', 'Check System Health')) ?></span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
                <a href="<?= base_url('setup/system?tab=logs') ?>" class="w-full py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold flex items-center justify-between">
                    <span><i class="cil-bug mr-1.5"></i><?= esc(pms_t('Buka Log Error Aplikasi', 'Open Application Error Logs')) ?></span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const input = document.getElementById('faqSearch');
    if (!input) return;
    input.addEventListener('input', function() {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.faq-item').forEach(el => {
            const hay = el.getAttribute('data-search') || '';
            el.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    });
})();
</script>
<?= $this->endSection() ?>

<?php if (! empty($is_superadmin)): ?>
<?= $this->section('extra_content') ?>
<div id="modal-info-faq" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-info-faq')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 id="faqModalTitle" class="text-sm font-bold text-slate-800"></h3>
            <button type="button" onclick="pmsCloseModal('modal-info-faq')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form id="faqForm" method="post" action="<?= base_url('info/faq/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Kategori', 'Category')) ?></label>
                    <input type="text" name="category" id="fq-cat" value="General" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Urutan', 'Sort Order')) ?></label>
                    <input type="number" name="sort_order" id="fq-sort" value="1" min="1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Pertanyaan (Indonesia) *', 'Question (Indonesian) *')) ?></label>
                <input type="text" name="question_id" id="fq-qid" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Pertanyaan (English)', 'Question (English)')) ?></label>
                <input type="text" name="question_en" id="fq-qen" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Jawaban (Indonesia) *', 'Answer (Indonesian) *')) ?></label>
                <textarea name="answer_id" id="fq-aid" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Jawaban (English)', 'Answer (English)')) ?></label>
                <textarea name="answer_en" id="fq-aen" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-info-faq')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"><i class="fa-solid fa-save mr-1"></i><?= esc(pms_t('Simpan', 'Save')) ?></button>
            </div>
        </form>
    </div>
</div>
<script>
window.openFaqModal = function(row) {
    const f = document.getElementById('faqForm');
    const t = document.getElementById('faqModalTitle');
    if (row && row.id) {
        f.action = '<?= base_url('info/faq/update') ?>/' + row.id;
        t.textContent = <?= json_encode(pms_t('Edit FAQ', 'Edit FAQ')) ?>;
        document.getElementById('fq-cat').value = row.category || 'General';
        document.getElementById('fq-sort').value = row.sort_order || 1;
        document.getElementById('fq-qid').value = row.question_id || '';
        document.getElementById('fq-qen').value = row.question_en || '';
        document.getElementById('fq-aid').value = row.answer_id || '';
        document.getElementById('fq-aen').value = row.answer_en || '';
    } else {
        f.action = '<?= base_url('info/faq/store') ?>';
        t.textContent = <?= json_encode(pms_t('Tambah FAQ Baru', 'Add New FAQ')) ?>;
        f.reset();
        document.getElementById('fq-cat').value = 'General';
        document.getElementById('fq-sort').value = <?= count($faqs) + 1 ?>;
    }
    pmsOpenModal('modal-info-faq');
};
</script>
<?= $this->endSection() ?>
<?php endif; ?>
