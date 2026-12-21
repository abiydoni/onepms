<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-4">
    <i class="cil-chart text-pms-primary"></i>
    <?= esc($title) ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    
    <!-- Filter Bar -->
    <form method="get" class="bg-[#e7eff9] border border-[#cbd5e1] rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-white px-3 py-1 rounded border border-[#cbd5e1] flex items-center gap-2">
                <span class="text-[10px] font-bold text-slate-500 uppercase"><?= pms_t('Tanggal', 'Date') ?></span>
                <input type="date" name="date" value="<?= esc($date) ?>" class="text-sm font-black text-slate-800 bg-transparent border-none p-0 focus:ring-0">
            </div>
            <button type="submit" class="bg-[#3b82f6] text-white px-4 py-1.5 rounded font-bold text-xs hover:bg-blue-600 shadow-sm transition-colors">
                <?= pms_t('Muat Ulang', 'Refresh') ?>
            </button>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" title="<?= esc(pms_t('Cetak', 'Print')) ?>" class="bg-white border border-[#cbd5e1] p-1.5 rounded hover:bg-slate-50"><i class="cil-print text-sm text-slate-600"></i></button>
            <button type="button" title="<?= esc(pms_t('Simpan', 'Save')) ?>" class="bg-white border border-[#cbd5e1] p-1.5 rounded hover:bg-slate-50"><i class="cil-save text-sm text-slate-600"></i></button>
        </div>
    </form>

    <div class="bg-white border border-[#cbd5e1] rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[11px]">
            <thead>
                <tr class="bg-[#3b82f6] text-white">
                    <th class="px-4 py-2 border-r border-blue-400 font-bold uppercase tracking-wider"><?= pms_t('Deskripsi Transaksi', 'Transaction Description') ?></th>
                    <th class="px-4 py-2 border-r border-blue-400 font-bold uppercase tracking-wider text-right w-40"><?= pms_t('Aktual Hari Ini', 'Today Actual') ?></th>
                    <th class="px-4 py-2 border-r border-blue-400 font-bold uppercase tracking-wider text-right w-40"><?= pms_t('Aktual MTD', 'MTD Actual') ?></th>
                    <th class="px-4 py-2 font-bold uppercase tracking-wider text-right w-40"><?= pms_t('Aktual YTD', 'YTD Actual') ?></th>
                </tr>
            </thead>
            <tbody class="font-bold text-slate-700">
                
                <!-- Room Revenue Section -->
                <tr class="bg-[#f1f5f9] text-blue-800 font-black">
                    <td colspan="4" class="px-4 py-2 uppercase italic"><?= pms_t('Pendapatan (Revenue)', 'Revenue') ?></td>
                </tr>
                <tr class="bg-[#f8fafc] text-blue-900 font-black border-b border-slate-200">
                    <td colspan="4" class="px-4 py-1.5 italic pl-6"><?= pms_t('Pendapatan Kamar', 'Room Revenue') ?></td>
                </tr>
                <?php $totalRoom = 0; foreach($report['room_revenue'] as $j): $totalRoom += $j['total_credit']; ?>
                <tr class="border-b border-slate-100 hover:bg-blue-50/30">
                    <td class="px-8 py-1.5 border-r border-slate-100"><?= esc($j['name']) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono"><?= number_format($j['total_credit'], 2) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-1.5 text-right font-mono">0.00</td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-[#f8fafc] text-slate-900 font-black border-b border-slate-200">
                    <td class="px-4 py-2 pl-6"><?= pms_t('Total Pendapatan Kamar', 'Total Room Revenue') ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono underline decoration-double decoration-slate-400"><?= number_format($totalRoom, 2) ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-2 text-right font-mono">0.00</td>
                </tr>

                <!-- Food Revenue Section -->
                <tr class="bg-[#f8fafc] text-blue-900 font-black border-b border-slate-200">
                    <td colspan="4" class="px-4 py-1.5 italic pl-6"><?= pms_t('Pendapatan Makanan', 'Food Revenue') ?></td>
                </tr>
                <?php $totalFood = 0; foreach($report['food_revenue'] as $j): $totalFood += $j['total_credit']; ?>
                <tr class="border-b border-slate-100 hover:bg-blue-50/30">
                    <td class="px-8 py-1.5 border-r border-slate-100"><?= esc($j['name']) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono"><?= number_format($j['total_credit'], 2) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-1.5 text-right font-mono">0.00</td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-[#f8fafc] text-slate-900 font-black border-b border-slate-200">
                    <td class="px-4 py-2 pl-6"><?= pms_t('Total Pendapatan Makanan', 'Total Food Revenue') ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono underline decoration-double decoration-slate-400"><?= number_format($totalFood, 2) ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-2 text-right font-mono">0.00</td>
                </tr>

                <!-- Liabilities Section -->
                <tr class="bg-[#f8fafc] text-blue-900 font-black border-b border-slate-200 mt-4">
                    <td colspan="4" class="px-4 py-1.5 italic pl-6"><?= pms_t('Kewajiban & Pajak / Layanan', 'Liabilities & Payable Share') ?></td>
                </tr>
                <?php $totalLiability = 0; foreach($report['liabilities'] as $j): $totalLiability += $j['total_credit']; ?>
                <tr class="border-b border-slate-100 hover:bg-blue-50/30">
                    <td class="px-8 py-1.5 border-r border-slate-100"><?= esc($j['name']) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono"><?= number_format($j['total_credit'], 2) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-1.5 text-right font-mono">0.00</td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-[#f8fafc] text-slate-900 font-black border-b border-slate-200">
                    <td class="px-4 py-2 pl-6 font-black uppercase"><?= pms_t('Total Pendapatan & Kewajiban', 'Total Revenue & Liabilities') ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono text-blue-600 underline decoration-double decoration-blue-600"><?= number_format($totalRoom + $totalFood + $totalLiability, 2) ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-2 text-right font-mono">0.00</td>
                </tr>

                <!-- Credit/Payment Section -->
                <tr class="bg-[#f1f5f9] text-rose-800 font-black">
                    <td colspan="4" class="px-4 py-2 uppercase italic"><?= pms_t('Kredit / Pembayaran', 'Credit / Payments') ?></td>
                </tr>
                <tr class="bg-[#f8fafc] text-rose-900 font-black border-b border-slate-200">
                    <td colspan="4" class="px-4 py-1.5 italic pl-6"><?= pms_t('Pembayaran Tunai', 'Cash Payment') ?></td>
                </tr>
                <?php $totalCash = 0; foreach($report['payments_cash'] as $j): $totalCash += $j['total_debit']; ?>
                <tr class="border-b border-slate-100 hover:bg-rose-50/30">
                    <td class="px-8 py-1.5 border-r border-slate-100 text-rose-700"><?= esc($j['name']) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono text-rose-600">(<?= number_format($j['total_debit'], 2) ?>)</td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-1.5 text-right font-mono">0.00</td>
                </tr>
                <?php endforeach; ?>

                <tr class="bg-[#f8fafc] text-rose-900 font-black border-b border-slate-200">
                    <td colspan="4" class="px-4 py-1.5 italic pl-6"><?= pms_t('Kartu Kredit / City Ledger', 'Credit Card / City Ledger') ?></td>
                </tr>
                <?php $totalCC = 0; foreach($report['payments_credit'] as $j): $totalCC += $j['total_debit']; ?>
                <tr class="border-b border-slate-100 hover:bg-rose-50/30">
                    <td class="px-8 py-1.5 border-r border-slate-100 text-rose-700"><?= esc($j['name']) ?></td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono text-rose-600">(<?= number_format($j['total_debit'], 2) ?>)</td>
                    <td class="px-4 py-1.5 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-1.5 text-right font-mono">0.00</td>
                </tr>
                <?php endforeach; ?>

                <tr class="bg-[#f8fafc] text-slate-900 font-black border-b-2 border-slate-400">
                    <td class="px-4 py-2 pl-6 font-black uppercase italic"><?= pms_t('Total Tunai & Kartu Kredit', 'Total Cash & Credit Card') ?></td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono text-rose-700 underline decoration-double decoration-rose-700">(<?= number_format($totalCash + $totalCC, 2) ?>)</td>
                    <td class="px-4 py-2 border-r border-slate-100 text-right font-mono">0.00</td>
                    <td class="px-4 py-2 text-right font-mono">0.00</td>
                </tr>

                <!-- Summary Footer -->
                <tr class="bg-blue-50 text-slate-900 font-black">
                    <td class="px-4 py-3 text-sm"><?= pms_t('Saldo Hari Ini (Perubahan Bersih)', 'Today Balance (Net Change)') ?></td>
                    <td class="px-4 py-3 text-right text-sm font-mono bg-yellow-100 border border-yellow-300"><?= number_format(($totalRoom + $totalFood + $totalLiability) - ($totalCash + $totalCC), 2) ?></td>
                    <td class="px-4 py-3 text-right text-sm font-mono border-r border-slate-200">0.00</td>
                    <td class="px-4 py-3 text-right text-sm font-mono">0.00</td>
                </tr>

            </tbody>
        </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
