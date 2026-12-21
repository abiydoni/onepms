<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('accounting/journal-entry') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-plus mr-1"></i> <?= pms_t('Jurnal Manual', 'Manual Journal') ?>
    </a>
    <?php if (!empty($drafts)): ?>
    <form action="<?= base_url('accounting/journal-approve/bulk-update') ?>" method="post" onsubmit="return confirm(<?= esc(json_encode(pms_t('Posting semua ' . count($drafts) . ' baris jurnal DRAFT?', 'Post all ' . count($drafts) . ' DRAFT journal lines?'))) ?>)">
        <?= csrf_field() ?>
        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
            <i class="fa-solid fa-check-double mr-1"></i> <?= pms_t('Approve Semua DRAFT', 'Approve All DRAFT') ?> (<?= count($drafts) ?>)
        </button>
    </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Antrean Jurnal DRAFT Menunggu Persetujuan', 'DRAFT Journals Awaiting Approval') ?></h3>
        <a href="<?= base_url('accounting/journal-list') ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Lihat Jurnal Terposting', 'View Posted Journals') ?> &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Ref / Tipe', 'Ref / Type') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Akun COA', 'COA Account') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Keterangan', 'Description') ?></th>
                    <th class="px-4 py-2.5 text-right">Debit</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Kredit', 'Credit') ?></th>
                    <th class="px-4 py-2.5 text-center"><?= pms_t('Aksi', 'Action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($drafts)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400"><?= pms_t('Tidak ada jurnal DRAFT yang menunggu persetujuan.', 'No DRAFT journals awaiting approval.') ?></td></tr>
                <?php else: foreach ($drafts as $d): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5"><?= esc($d['audit_date']) ?></td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px]"><?= esc($d['reference_type'] ?: 'MANUAL') ?></span>
                        </td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800"><?= esc(($d['coa_code'] ?? '-') . ' - ' . ($d['coa_name'] ?? '-')) ?></td>
                        <td class="px-4 py-2.5 text-slate-600"><?= esc($d['description']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold"><?= number_format((float) $d['debit'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold"><?= number_format((float) $d['credit'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="inline-flex items-center gap-1">
                                <form action="<?= base_url('accounting/journal-approve/update/' . (int) $d['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="POST">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">Post</button>
                                </form>
                                <form action="<?= base_url('accounting/journal-approve/update/' . (int) $d['id']) ?>" method="post" onsubmit="return confirm(<?= esc(json_encode(pms_t('Void baris jurnal ini?', 'Void this journal line?'))) ?>)">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="VOID">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-100 hover:bg-rose-200 text-rose-700 text-[10px] font-bold">Void</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
