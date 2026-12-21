<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-check-double mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. PO', 'PO No.') ?></th><th class="px-4 py-3">Vendor &amp; Item</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right"><?= pms_t('Aksi Persetujuan', 'Approval Action') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($pos)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada PO untuk disetujui.', 'No POs pending approval.') ?></td></tr>
                <?php else: foreach ($pos as $po): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($po['po_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($po['po_date']) ?></div></td>
                        <td class="px-4 py-3"><strong><?= esc($po['vendor_name']) ?></strong> — <?= esc($po['description']) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $po['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $po['status'] === 'APPROVED' ? 'bg-blue-100 text-blue-700' : ($po['status'] === 'RECEIVED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($po['status']) ?></span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <?php if ($po['status'] === 'PENDING_APPROVAL'): ?>
                                <form method="post" action="<?= base_url('accounting/po-approval/update/' . $po['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="APPROVED"><button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold"><?= pms_t('Setujui', 'Approve') ?></button></form>
                                <form method="post" action="<?= base_url('accounting/po-approval/update/' . $po['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="CANCELLED"><button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 font-semibold"><?= pms_t('Tolak', 'Reject') ?></button></form>
                            <?php elseif ($po['status'] === 'APPROVED'): ?>
                                <a href="<?= base_url('accounting/receiving') ?>" class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 font-semibold"><?= pms_t('Proses Receiving', 'Process Receiving') ?> &rarr;</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
