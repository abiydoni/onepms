<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-book-bookmark mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/journal-approve') ?>" class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-semibold">
        <i class="fa-solid fa-check-to-slot mr-1"></i> <?= esc(pms_t('Persetujuan Jurnal', 'Journal Approval')) ?>
    </a>
    <a href="<?= base_url('accounting/journal-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-list mr-1"></i> <?= esc(pms_t('Semua Jurnal GL', 'All GL Journals')) ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-create-journal')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
        <i class="fa-solid fa-plus mr-1"></i> <?= esc(pms_t('Buat Jurnal Baru', 'New Manual Journal')) ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <!-- KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500 font-semibold"><?= esc(pms_t('Total Jurnal Manual', 'Total Manual Journals')) ?></p>
            <p class="text-xl font-black text-slate-800 mt-1"><?= (int) ($kpi['total'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-amber-200 p-4 shadow-sm">
            <p class="text-[11px] text-amber-700 font-semibold"><?= esc(pms_t('Masih DRAFT', 'In DRAFT')) ?></p>
            <p class="text-xl font-black text-amber-700 mt-1"><?= (int) ($kpi['draft'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-emerald-200 p-4 shadow-sm">
            <p class="text-[11px] text-emerald-700 font-semibold"><?= esc(pms_t('Sudah POSTED', 'POSTED')) ?></p>
            <p class="text-xl font-black text-emerald-700 mt-1"><?= (int) ($kpi['posted'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-indigo-200 p-4 shadow-sm">
            <p class="text-[11px] text-indigo-700 font-semibold"><?= esc(pms_t('Total Nominal Posted', 'Total Posted Amount')) ?></p>
            <p class="text-xl font-black text-indigo-700 mt-1 font-mono">Rp <?= number_format((float) ($kpi['posted_amount'] ?? 0), 0, ',', '.') ?></p>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="get" action="<?= base_url('accounting/journal-entry') ?>" class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm flex flex-wrap items-center gap-2.5 text-xs">
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(pms_t('Cari nomor atau nama jurnal...', 'Search journal no. or name...')) ?>"
               class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
            <option value=""><?= esc(pms_t('Semua Status', 'All Statuses')) ?></option>
            <option value="DRAFT" <?= ($filters['status'] ?? '') === 'DRAFT' ? 'selected' : '' ?>>DRAFT</option>
            <option value="POSTED" <?= ($filters['status'] ?? '') === 'POSTED' ? 'selected' : '' ?>>POSTED</option>
            <option value="VOIDED" <?= ($filters['status'] ?? '') === 'VOIDED' ? 'selected' : '' ?>>VOIDED</option>
        </select>
        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold">
            <i class="fa-solid fa-magnifying-glass mr-1"></i> <?= esc(pms_t('Filter', 'Filter')) ?>
        </button>
        <?php if (! empty($filters['q']) || ! empty($filters['status'])): ?>
            <a href="<?= base_url('accounting/journal-entry') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                <?= esc(pms_t('Reset', 'Reset')) ?>
            </a>
        <?php endif; ?>
    </form>

    <!-- List Jurnal Manual -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 text-[11px]">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('No. Jurnal', 'Journal No.')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Nama Jurnal & Keterangan', 'Journal Name & Notes')) ?></th>
                        <th class="px-4 py-3 whitespace-nowrap"><?= esc(pms_t('Tanggal', 'Date')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Baris', 'Lines')) ?></th>
                        <th class="px-4 py-3 text-right">Debit (Rp)</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Kredit (Rp)', 'Credit (Rp)')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Status', 'Status')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Action')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($journals)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                <i class="fa-solid fa-book-open text-2xl mb-2 block text-slate-300"></i>
                                <?= esc(pms_t('Belum ada jurnal manual. Klik "+ Buat Jurnal Baru" untuk membuat nama jurnal terlebih dahulu.', 'No manual journals yet. Click "+ New Manual Journal" to create a journal header first.')) ?>
                            </td>
                        </tr>
                    <?php else: foreach ($journals as $j):
                        $st = (string) ($j['status'] ?? 'DRAFT');
                        $badgeCls = match ($st) {
                            'POSTED' => 'bg-emerald-100 text-emerald-700',
                            'VOIDED' => 'bg-rose-100 text-rose-700',
                            default  => 'bg-amber-100 text-amber-800',
                        };
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-indigo-700 whitespace-nowrap">
                                <a href="<?= base_url('accounting/journal-entry/' . (int) $j['id']) ?>" class="hover:underline">
                                    <?= esc($j['journal_no']) ?>
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <a href="<?= base_url('accounting/journal-entry/' . (int) $j['id']) ?>" class="font-bold text-slate-800 hover:text-indigo-700">
                                    <?= esc($j['name']) ?>
                                </a>
                                <?php if (! empty($j['notes'])): ?>
                                    <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1"><?= esc($j['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-slate-600"><?= esc($j['journal_date']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold"><?= (int) $j['line_count'] ?></span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800">
                                <?= number_format((float) $j['total_debit'], 0, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800">
                                <?= number_format((float) $j['total_credit'], 0, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $badgeCls ?>"><?= esc($st) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= base_url('accounting/journal-entry/' . (int) $j['id']) ?>"
                                       class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px]">
                                        <i class="fa-solid fa-folder-open mr-1"></i>
                                        <?= esc($st === 'DRAFT' ? pms_t('Isi Jurnal', 'Edit Lines') : pms_t('Detail', 'View')) ?>
                                    </a>
                                    <?php if ($st === 'DRAFT'): ?>
                                        <button type="button"
                                                onclick="openEditJournalModal(<?= (int) $j['id'] ?>, '<?= esc($j['name'], 'js') ?>', '<?= esc($j['journal_date'], 'js') ?>', '<?= esc($j['notes'] ?? '', 'js') ?>')"
                                                class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px]"
                                                title="<?= esc(pms_t('Edit Nama Jurnal', 'Edit Journal Header')) ?>">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form method="post" action="<?= base_url('accounting/journal-entry/delete/' . (int) $j['id']) ?>" class="inline"
                                              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Jurnal?', 'Delete Journal?'), 'js') ?>', text: '<?= esc(pms_t('Jurnal DRAFT beserta seluruh barisnya akan dihapus.', 'This DRAFT journal and all its lines will be deleted.'), 'js') ?>', danger: true })">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px]"
                                                    title="<?= esc(pms_t('Hapus', 'Delete')) ?>">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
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
<!-- Modal Buat Jurnal Manual Baru -->
<div id="modal-create-journal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-create-journal')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-book-medical text-indigo-600"></i>
                <?= esc(pms_t('Buat Jurnal Manual Baru', 'Create New Manual Journal')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-create-journal')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form action="<?= base_url('accounting/journal-entry/store') ?>" method="post" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Nama Jurnal *', 'Journal Name *')) ?></label>
                <input type="text" name="name" required
                       placeholder="<?= esc(pms_t('Contoh: Penyusutan Aset Desember / Koreksi Kas Kecil', 'e.g. Monthly Depreciation / Petty Cash Adjustment')) ?>"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Tanggal Jurnal (Audit Date) *', 'Journal Date (Audit Date) *')) ?></label>
                <input type="date" name="journal_date" value="<?= esc($businessDate) ?>" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Catatan / Keterangan (Opsional)', 'Notes / Memo (Optional)')) ?></label>
                <textarea name="notes" rows="2"
                          placeholder="<?= esc(pms_t('Penjelasan singkat tujuan jurnal ini...', 'Brief explanation of this journal voucher...')) ?>"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-create-journal')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                    <?= esc(pms_t('Batal', 'Cancel')) ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                    <i class="fa-solid fa-arrow-right mr-1"></i> <?= esc(pms_t('Buat & Isi Baris Jurnal', 'Create & Add Lines')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Header Jurnal -->
<div id="modal-edit-journal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-edit-journal')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-pen text-indigo-600"></i>
                <?= esc(pms_t('Edit Info Jurnal', 'Edit Journal Header')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-edit-journal')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form id="form-edit-journal" action="" method="post" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Nama Jurnal *', 'Journal Name *')) ?></label>
                <input type="text" name="name" id="ej-name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Tanggal Jurnal *', 'Journal Date *')) ?></label>
                <input type="date" name="journal_date" id="ej-date" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Catatan / Keterangan', 'Notes / Memo')) ?></label>
                <textarea name="notes" id="ej-notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-edit-journal')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                    <?= esc(pms_t('Batal', 'Cancel')) ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                    <i class="fa-solid fa-save mr-1"></i> <?= esc(pms_t('Simpan Perubahan', 'Save Changes')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
window.openEditJournalModal = function(id, name, date, notes) {
    const f = document.getElementById('form-edit-journal');
    if (f) f.action = '<?= base_url('accounting/journal-entry/update') ?>/' + id;
    document.getElementById('ej-name').value = name || '';
    document.getElementById('ej-date').value = date || '';
    document.getElementById('ej-notes').value = notes || '';
    pmsOpenModal('modal-edit-journal');
};
</script>
<?= $this->endSection() ?>
