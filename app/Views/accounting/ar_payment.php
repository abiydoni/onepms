<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-money-bill-transfer mr-2 text-emerald-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Terima Pembayaran Piutang (Auto-Posting Jurnal)</h3>
        <form method="post" action="<?= base_url('accounting/ar-payment/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="ar_invoice_id" required class="lg:col-span-2 px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Invoice AR Belum Lunas * --</option>
                <?php foreach ($openInvoices as $inv): ?>
                    <option value="<?= (int) $inv['id'] ?>">[<?= esc($inv['invoice_no']) ?>] <?= esc($inv['company_name']) ?> (Sisa: Rp <?= number_format((float) $inv['total_amount'] - (float) $inv['paid_amount'], 0, ',', '.') ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="amount" min="1" required placeholder="Nominal Bayar *" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="bank_account_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kas / Bank --</option>
                <?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)</option><?php endforeach; ?>
            </select>
            <input type="text" name="reference_no" placeholder="No. Bukti Transfer" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-semibold"><i class="fa-solid fa-check mr-1"></i>Terima</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. Kuitansi</th><th class="px-4 py-3">Invoice / Perusahaan</th><th class="px-4 py-3">Bank / Ref</th><th class="px-4 py-3 text-right">Nominal</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($payments)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada pembayaran AR.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-emerald-700"><?= esc($p['receipt_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($p['payment_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($p['invoice_no']) ?> · <?= esc($p['company_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($p['bank_name'] ?: 'Cash') ?> <?= $p['reference_no'] ? '· ' . esc($p['reference_no']) : '' ?></td>
                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700">Rp <?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
