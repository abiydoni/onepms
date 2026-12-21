<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
<span class="font-mono text-indigo-600 mr-1.5"><?= esc($journal['journal_no']) ?></span> <?= esc($journal['name']) ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/journal-entry') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-arrow-left mr-1"></i> <?= esc(pms_t('Daftar Jurnal Manual', 'Manual Journals')) ?>
    </a>
    <?php if ($journal['status'] === 'DRAFT'): ?>
        <button type="button" onclick="pmsOpenModal('modal-edit-header')" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold">
            <i class="fa-solid fa-pen mr-1"></i> <?= esc(pms_t('Edit Nama / Tanggal', 'Edit Header')) ?>
        </button>
    <?php else: ?>
        <button type="button" onclick="window.print()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
            <i class="fa-solid fa-print mr-1"></i> <?= esc(pms_t('Cetak Voucher', 'Print Voucher')) ?>
        </button>
    <?php endif; ?>
    <?php if ($journal['status'] === 'POSTED'): ?>
        <form method="post" action="<?= base_url('accounting/journal-entry/' . (int) $journal['id'] . '/void') ?>" class="inline"
              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Void Jurnal Ini?', 'Void This Journal?'), 'js') ?>', text: '<?= esc(pms_t('Seluruh baris jurnal ini akan di-VOID dan dikeluarkan dari Buku Besar.', 'All lines of this journal will be VOIDED and excluded from the General Ledger.'), 'js') ?>', danger: true, confirmText: '<?= esc(pms_t('Ya, Void Jurnal', 'Yes, Void'), 'js') ?>' })">
            <?= csrf_field() ?>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                <i class="fa-solid fa-ban mr-1"></i> <?= esc(pms_t('Void Jurnal', 'Void Journal')) ?>
            </button>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isDraft = ($journal['status'] === 'DRAFT');
$badgeCls = match ($journal['status']) {
    'POSTED' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
    'VOIDED' => 'bg-rose-100 text-rose-700 border-rose-200',
    default  => 'bg-amber-100 text-amber-800 border-amber-200',
};
?>
<div class="space-y-4">
    <!-- Header Summary Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
        <div>
            <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(pms_t('Nomor & Status', 'No. & Status')) ?></div>
            <div class="mt-1 flex items-center gap-2">
                <span class="font-mono font-black text-indigo-700 text-sm"><?= esc($journal['journal_no']) ?></span>
                <span class="px-2 py-0.5 rounded-full border text-[10px] font-black <?= $badgeCls ?>"><?= esc($journal['status']) ?></span>
            </div>
        </div>
        <div>
            <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(pms_t('Tanggal Jurnal', 'Journal Date')) ?></div>
            <div class="mt-1 font-mono font-bold text-slate-800 text-sm"><?= esc($journal['journal_date']) ?></div>
        </div>
        <div class="md:col-span-2">
            <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(pms_t('Nama Jurnal & Catatan', 'Journal Name & Notes')) ?></div>
            <div class="mt-1 font-bold text-slate-900"><?= esc($journal['name']) ?></div>
            <?php if (! empty($journal['notes'])): ?>
                <div class="text-[11px] text-slate-500 mt-0.5"><?= esc($journal['notes']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isDraft): ?>
    <!-- Editable Multi-Row Journal Lines (DRAFT) -->
    <form action="<?= base_url('accounting/journal-entry/' . (int) $journal['id'] . '/save-lines') ?>" method="post" id="journalDetailForm"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="submit_action" id="submitActionInput" value="draft">

        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-table-list text-indigo-600"></i>
                <?= esc(pms_t('Rincian Baris Debit & Kredit', 'Debit & Credit Journal Lines')) ?>
            </h3>
            <span class="text-[11px] text-slate-500">
                <?= esc(pms_t('Semua baris di sini otomatis terkelompok khusus ke jurnal', 'All lines here belong exclusively to journal')) ?>
                <strong class="font-mono text-indigo-700"><?= esc($journal['journal_no']) ?></strong>.
            </span>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-xs text-left" id="journalLinesTable">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 text-[11px]">
                    <tr>
                        <th class="px-3 py-2.5 w-[38%]"><?= esc(pms_t('Akun COA *', 'COA Account *')) ?></th>
                        <th class="px-3 py-2.5 w-[26%]"><?= esc(pms_t('Keterangan Baris (Opsional)', 'Line Memo (Optional)')) ?></th>
                        <th class="px-3 py-2.5 text-right w-[15%]">Debit (Rp)</th>
                        <th class="px-3 py-2.5 text-right w-[15%]"><?= esc(pms_t('Kredit (Rp)', 'Credit (Rp)')) ?></th>
                        <th class="px-3 py-2.5 w-10 text-center"><?= esc(pms_t('Aksi', 'Act')) ?></th>
                    </tr>
                </thead>
                <tbody id="journalTbody" class="divide-y divide-slate-100">
                    <?php
                    $seedRows = ! empty($lines) ? $lines : [
                        ['coa_id' => 0, 'line_memo' => '', 'debit' => 0, 'credit' => 0],
                        ['coa_id' => 0, 'line_memo' => '', 'debit' => 0, 'credit' => 0],
                    ];
                    foreach ($seedRows as $row):
                    ?>
                    <tr class="journal-row">
                        <td class="px-3 py-2">
                            <select name="coa_id[]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <option value=""><?= esc(pms_t('-- Pilih Akun COA --', '-- Select COA Account --')) ?></option>
                                <?php foreach ($coas as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($row['coa_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                        <?= esc($c['code'] . ' - ' . $c['name'] . ' (' . $c['category'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" name="line_memo[]" value="<?= esc($row['line_memo'] ?? '') ?>"
                                   placeholder="<?= esc(pms_t('Catatan baris...', 'Line memo...')) ?>"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" name="debit[]" step="0.01" min="0" value="<?= (float) ($row['debit'] ?? 0) ?>"
                                   class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono dr-input">
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" name="credit[]" step="0.01" min="0" value="<?= (float) ($row['credit'] ?? 0) ?>"
                                   class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono cr-input">
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button type="button" class="remove-row text-rose-500 hover:text-rose-700" title="<?= esc(pms_t('Hapus baris', 'Remove row')) ?>">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-xs">
                    <tr>
                        <td colspan="2" class="px-3 py-2.5">
                            <button type="button" id="addRowBtn" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold">
                                <i class="fa-solid fa-plus mr-1"></i> <?= esc(pms_t('Tambah Baris', 'Add Row')) ?>
                            </button>
                        </td>
                        <td class="px-3 py-2.5 text-right font-mono">Dr: <span id="sumDr">0</span></td>
                        <td class="px-3 py-2.5 text-right font-mono">Cr: <span id="sumCr">0</span></td>
                        <td class="px-3 py-2.5 text-center">
                            <span id="balanceBadge" class="px-2 py-0.5 rounded bg-slate-200 text-slate-600 text-[10px] whitespace-nowrap">0</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
            <button type="button" onclick="submitManualLines('draft')"
                    class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                <i class="fa-solid fa-floppy-disk mr-1"></i> <?= esc(pms_t('Simpan sebagai DRAFT', 'Save as DRAFT')) ?>
            </button>
            <button type="button" onclick="submitManualLines('post')"
                    class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                <i class="fa-solid fa-check-double mr-1"></i> <?= esc(pms_t('Simpan & Posting (POSTED)', 'Save & Post (POSTED)')) ?>
            </button>
        </div>
    </form>

    <template id="journalRowTpl">
        <tr class="journal-row">
            <td class="px-3 py-2">
                <select name="coa_id[]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <option value=""><?= esc(pms_t('-- Pilih Akun COA --', '-- Select COA Account --')) ?></option>
                    <?php foreach ($coas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name'] . ' (' . $c['category'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td class="px-3 py-2">
                <input type="text" name="line_memo[]" placeholder="<?= esc(pms_t('Catatan baris...', 'Line memo...')) ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
            </td>
            <td class="px-3 py-2">
                <input type="number" name="debit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono dr-input">
            </td>
            <td class="px-3 py-2">
                <input type="number" name="credit[]" step="0.01" min="0" value="0" class="w-full text-right rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono cr-input">
            </td>
            <td class="px-3 py-2 text-center">
                <button type="button" class="remove-row text-rose-500 hover:text-rose-700" title="<?= esc(pms_t('Hapus baris', 'Remove row')) ?>">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        </tr>
    </template>

    <script>
    (function () {
        const form = document.getElementById('journalDetailForm');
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
                badge.className = 'px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold whitespace-nowrap';
            } else {
                badge.textContent = lblDiff + diff.toLocaleString(locale);
                badge.className = 'px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold whitespace-nowrap';
            }
            return { dr, cr, diff };
        }

        document.getElementById('addRowBtn')?.addEventListener('click', () => {
            const frag = tpl.content.cloneNode(true);
            tbody.appendChild(frag);
            const lastRow = tbody.lastElementChild;
            if (lastRow && typeof window.pmsInitSearchSelects === 'function') {
                window.pmsInitSearchSelects(lastRow);
            }
        });

        tbody.addEventListener('input', recalc);
        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('.remove-row');
            if (btn && tbody.querySelectorAll('.journal-row').length > 2) {
                btn.closest('.journal-row').remove();
                recalc();
            }
        });

        window.submitManualLines = function (mode) {
            const { dr, cr, diff } = recalc();
            if (dr <= 0 || diff > 0.01) {
                pmsAlert(
                    <?= json_encode(pms_t('Jurnal Belum Seimbang', 'Unbalanced Journal')) ?>,
                    <?= json_encode(pms_t('Total Debit dan Total Kredit harus sama (> 0) sebelum disimpan.', 'Total Debit and Total Credit must be equal (> 0) before saving.')) ?>,
                    'warning'
                );
                return;
            }
            document.getElementById('submitActionInput').value = mode;
            if (mode === 'post') {
                pmsConfirmSubmit(form, {
                    title: <?= json_encode(pms_t('Posting Jurnal ke Buku Besar?', 'Post Journal to General Ledger?')) ?>,
                    text: <?= json_encode(pms_t('Setelah diposting (POSTED), baris jurnal tidak dapat diubah lagi dan langsung masuk laporan keuangan.', 'Once POSTED, journal lines are locked and reflected immediately in financial reports.')) ?>,
                    icon: 'question',
                    confirmColor: '#059669',
                    confirmText: <?= json_encode(pms_t('Ya, Posting Sekarang', 'Yes, Post Now')) ?>
                });
            } else {
                form.submit();
            }
        };

        recalc();
    })();
    </script>

    <?php else: ?>
    <!-- Read-Only Voucher View (POSTED / VOIDED) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Rincian Baris Jurnal', 'Journal Voucher Lines')) ?></h3>
            <?php if (! empty($journal['posted_at'])): ?>
                <span class="text-[11px] text-slate-500">
                    <?= esc(pms_t('Diposting:', 'Posted:')) ?> <?= esc($journal['posted_at']) ?>
                    <?= ! empty($journal['poster_name']) ? ' (' . esc($journal['poster_name']) . ')' : '' ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Akun COA', 'COA Account')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Keterangan', 'Description')) ?></th>
                        <th class="px-4 py-2.5 text-right">Debit (Rp)</th>
                        <th class="px-4 py-2.5 text-right"><?= esc(pms_t('Kredit (Rp)', 'Credit (Rp)')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $totDr = 0; $totCr = 0; foreach ($lines as $ln): $totDr += (float) $ln['debit']; $totCr += (float) $ln['credit']; ?>
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-slate-800">
                                <span class="font-mono text-indigo-700 mr-1.5"><?= esc($ln['coa_code'] ?? '-') ?></span>
                                <?= esc($ln['coa_name'] ?? '-') ?>
                            </td>
                            <td class="px-4 py-2.5 text-slate-600"><?= esc($ln['line_memo'] ?: $journal['name']) ?></td>
                            <td class="px-4 py-2.5 text-right font-mono font-semibold"><?= (float) $ln['debit'] > 0 ? number_format((float) $ln['debit'], 0, ',', '.') : '-' ?></td>
                            <td class="px-4 py-2.5 text-right font-mono font-semibold"><?= (float) $ln['credit'] > 0 ? number_format((float) $ln['credit'], 0, ',', '.') : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-900 text-white font-bold">
                    <tr>
                        <td colspan="2" class="px-4 py-2.5 text-right"><?= esc(pms_t('TOTAL', 'TOTAL')) ?></td>
                        <td class="px-4 py-2.5 text-right font-mono">Rp <?= number_format($totDr, 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-mono">Rp <?= number_format($totCr, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?php if ($isDraft): ?>
<?= $this->section('extra_content') ?>
<!-- Modal Edit Header Jurnal -->
<div id="modal-edit-header" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4"
     onclick="if(event.target === this) pmsCloseModal('modal-edit-header')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-pen text-indigo-600"></i>
                <?= esc(pms_t('Edit Nama & Tanggal Jurnal', 'Edit Journal Header')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-edit-header')" class="w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700 flex items-center justify-center"><i class="cil-x"></i></button>
        </div>
        <form action="<?= base_url('accounting/journal-entry/update/' . (int) $journal['id']) ?>" method="post" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Nama Jurnal *', 'Journal Name *')) ?></label>
                <input type="text" name="name" value="<?= esc($journal['name']) ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Tanggal Jurnal *', 'Journal Date *')) ?></label>
                <input type="date" name="journal_date" value="<?= esc($journal['journal_date']) ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(pms_t('Catatan / Keterangan', 'Notes / Memo')) ?></label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"><?= esc($journal['notes'] ?? '') ?></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-edit-header')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                    <?= esc(pms_t('Batal', 'Cancel')) ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                    <i class="fa-solid fa-save mr-1"></i> <?= esc(pms_t('Simpan Perubahan', 'Save Changes')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
<?php endif; ?>
