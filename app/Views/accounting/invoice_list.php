<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-invoice mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Terbitkan Invoice Piutang / City Ledger (AR)</h3>
        <form method="post" action="<?= base_url('accounting/invoice-list/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="fo_company_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Perusahaan / TA (FO) * --</option>
                <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
            </select>
            <select name="banquet_booking_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kaitkan Banquet (Opsional) --</option>
                <?php foreach ($banquets as $b): ?><option value="<?= (int) $b['id'] ?>">[<?= esc($b['booking_no']) ?>] <?= esc($b['event_name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="description" required placeholder="Keterangan Tagihan *" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="total_amount" min="1" required placeholder="Nominal (Rp) *" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime($businessDate . ' +30 days')) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Terbitkan</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. Invoice</th><th class="px-4 py-3">Perusahaan / Ref</th><th class="px-4 py-3">Jatuh Tempo</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right">Terbayar</th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada Invoice AR.</td></tr>
                <?php else: foreach ($invoices as $inv): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($inv['invoice_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($inv['invoice_date']) ?></div></td>
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($inv['company_name'] ?: '-') ?></div><div class="text-[11px] text-slate-500"><?= esc($inv['description']) ?> <?= $inv['banquet_no'] ? '· ' . esc($inv['banquet_no']) : '' ?></div></td>
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($inv['due_date']) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $inv['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right text-emerald-700 font-semibold">Rp <?= number_format((float) $inv['paid_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $inv['status'] === 'PAID' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($inv['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
