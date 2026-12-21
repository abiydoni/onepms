<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('accounting/journal-approve') ?>" class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-semibold">
        <i class="fa-solid fa-check-to-slot mr-1"></i> <?= pms_t('Persetujuan Jurnal', 'Journal Approval') ?>
    </a>
    <a href="<?= base_url('accounting/journal-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-list mr-1"></i> <?= pms_t('Daftar Jurnal', 'Journal List') ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<form action="<?= base_url('accounting/journal-entry/store') ?>" method="post" id="journalForm" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div>
            <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tanggal Jurnal (Audit Date) *', 'Journal Date (Audit Date) *') ?></label>
            <input type="date" name="audit_date" value="<?= esc($businessDate) ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Memo / Keterangan Transaksi *', 'Memo / Transaction Description *') ?></label>
            <input type="text" name="description" required placeholder="<?= esc(pms_t('Penyesuaian beban penyusutan / reklasifikasi akun...', 'Depreciation adjustment / account reclassification...')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
    </div>

    <div class="overflow-x-auto border border-slate-200 rounded-lg">
        <table class="w-full text-xs text-left" id="journalLinesTable">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2.5 w-1/2"><?= pms_t('Akun COA', 'COA Account') ?></th>
                    <th class="px-3 py-2.5 text-right">Debit (Rp)</th>
                    <th class="px-3 py-2.5 text-right"><?= pms_t('Kredit (Rp)', 'Credit (Rp)') ?></th>
                    <th class="px-3 py-2.5 w-12 text-center"><?= pms_t('Aksi', 'Action') ?></th>
                </tr>
            </thead>
            <tbody id="journalTbody" class="divide-y divide-slate-100">
                <?php for ($i = 0; $i < 2; $i++): ?>
                <tr class="journal-row">
                    <td class="px-3 py-2">
                        <select name="coa_id[]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            <option value=""><?= pms_t('-- Pilih Akun COA --', '-- Select COA Account --') ?></option>
                            <?php foreach ($coas as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name'] . ' (' . $c['category'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="px-3 py-2">
                        <input type="number" name="debit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 dr-input">
                    </td>
                    <td class="px-3 py-2">
                        <input type="number" name="credit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 cr-input">
                    </td>
                    <td class="px-3 py-2 text-center">
                        <button type="button" class="remove-row text-rose-500 hover:text-rose-700" title="<?= esc(pms_t('Hapus baris', 'Remove row')) ?>"><i class="fa-solid fa-trash"></i></button>
                    </td>
                </tr>
                <?php endfor; ?>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-xs">
                <tr>
                    <td class="px-3 py-2.5">
                        <button type="button" id="addRowBtn" class="px-3 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold">
                            <i class="fa-solid fa-plus mr-1"></i> <?= pms_t('Tambah Baris', 'Add Row') ?>
                        </button>
                    </td>
                    <td class="px-3 py-2.5 text-right">Total Dr: <span id="sumDr">0</span></td>
                    <td class="px-3 py-2.5 text-right">Total Cr: <span id="sumCr">0</span></td>
                    <td class="px-3 py-2.5 text-center"><span id="balanceBadge" class="px-2 py-0.5 rounded bg-slate-200 text-slate-600 text-[10px]">0</span></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input type="checkbox" name="post_now" value="1" class="rounded border-slate-300 text-indigo-600">
            <span><?= pms_t('Langsung Posting (POSTED) tanpa menunggu persetujuan DRAFT', 'Post immediately (POSTED) without awaiting DRAFT approval') ?></span>
        </label>
        <button type="submit" id="submitJournalBtn" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
            <i class="fa-solid fa-floppy-disk mr-1"></i> <?= pms_t('Simpan Jurnal', 'Save Journal') ?>
        </button>
    </div>
</form>

<template id="journalRowTpl">
    <tr class="journal-row">
        <td class="px-3 py-2">
            <select name="coa_id[]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                <option value=""><?= pms_t('-- Pilih Akun COA --', '-- Select COA Account --') ?></option>
                <?php foreach ($coas as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name'] . ' (' . $c['category'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="px-3 py-2">
            <input type="number" name="debit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 dr-input">
        </td>
        <td class="px-3 py-2">
            <input type="number" name="credit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 cr-input">
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" class="remove-row text-rose-500 hover:text-rose-700" title="<?= esc(pms_t('Hapus baris', 'Remove row')) ?>"><i class="fa-solid fa-trash"></i></button>
        </td>
    </tr>
</template>

<script>
(function () {
    const tbody = document.getElementById('journalTbody');
    const tpl = document.getElementById('journalRowTpl');
    const sumDrEl = document.getElementById('sumDr');
    const sumCrEl = document.getElementById('sumCr');
    const badge = document.getElementById('balanceBadge');
    const locale = <?= json_encode(pms_is_id() ? 'id-ID' : 'en-US') ?>;
    const lblBalanced = <?= json_encode(pms_t('SEIMBANG', 'BALANCED')) ?>;
    const lblDiff = <?= json_encode(pms_t('SELISIH ', 'DIFF ')) ?>;

    function recalc() {
        let dr = 0, cr = 0;
        tbody.querySelectorAll('.dr-input').forEach(i => dr += parseFloat(i.value || 0));
        tbody.querySelectorAll('.cr-input').forEach(i => cr += parseFloat(i.value || 0));
        sumDrEl.textContent = dr.toLocaleString(locale);
        sumCrEl.textContent = cr.toLocaleString(locale);
        const diff = Math.abs(dr - cr);
        if (dr > 0 && diff < 0.01) {
            badge.textContent = lblBalanced;
            badge.className = 'px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold';
        } else {
            badge.textContent = lblDiff + diff.toLocaleString(locale);
            badge.className = 'px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold';
        }
    }

    document.getElementById('addRowBtn').addEventListener('click', () => {
        tbody.appendChild(tpl.content.cloneNode(true));
    });

    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-row');
        if (btn && tbody.querySelectorAll('.journal-row').length > 2) {
            btn.closest('.journal-row').remove();
            recalc();
        }
    });
})();
</script>
<?= $this->endSection() ?>
