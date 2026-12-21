<!DOCTYPE html>
<html lang="<?= pms_is_id() ? 'id' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <title><?= esc(pms_t('Voucher Rebate', 'Rebate Voucher')) ?> — <?= esc($req['voucher_no']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 p-6 font-sans text-xs">
    <div class="max-w-2xl mx-auto bg-white border border-slate-300 rounded-xl shadow-sm p-6">
        <div class="no-print flex justify-end gap-2 mb-4 pb-3 border-b border-slate-200">
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white font-bold text-xs"><?= esc(pms_t('Cetak Voucher', 'Print Voucher')) ?></button>
            <button onclick="window.close()" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs"><?= esc(pms_t('Tutup', 'Close')) ?></button>
        </div>

        <!-- Header -->
        <div class="flex items-start justify-between border-b-2 border-slate-800 pb-3 mb-4">
            <div>
                <h1 class="text-lg font-black uppercase tracking-wide"><?= esc($property['property_name'] ?? get_master_setting('app_name')) ?></h1>
                <div class="text-[11px] text-slate-500"><?= esc($property['address'] ?? '') ?></div>
            </div>
            <div class="text-right">
                <div class="text-sm font-black uppercase text-indigo-800"><?= esc(pms_t('VOUCHER REBATE / POTONGAN', 'REBATE / ALLOWANCE VOUCHER')) ?></div>
                <div class="font-mono font-bold text-xs mt-0.5"><?= esc($req['voucher_no']) ?></div>
                <div class="text-[10px] font-bold uppercase mt-1 inline-block px-2 py-0.5 rounded bg-slate-100">
                    <?= esc(pms_t('Status:', 'Status:')) ?> <?= esc($req['status']) ?>
                </div>
            </div>
        </div>

        <!-- Guest & Folio Details -->
        <div class="grid grid-cols-2 gap-3 mb-4 bg-slate-50 border border-slate-200 rounded-lg p-3">
            <div class="space-y-1">
                <div><span class="text-slate-500"><?= esc(pms_t('Nama Tamu:', 'Guest Name:')) ?></span> <strong><?= esc(trim(($req['first_name'] ?? '') . ' ' . ($req['last_name'] ?? ''))) ?></strong></div>
                <div><span class="text-slate-500"><?= esc(pms_t('Booking / Folio:', 'Booking / Folio:')) ?></span> <strong class="font-mono"><?= esc($req['booking_code'] ?: ('RES#' . $req['reservation_id'])) ?></strong></div>
                <div><span class="text-slate-500"><?= esc(pms_t('Nomor Kamar:', 'Room Number:')) ?></span> <strong><?= esc($req['room_number'] ?: '-') ?></strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-500"><?= esc(pms_t('Tanggal Bisnis:', 'Business Date:')) ?></span> <strong class="font-mono"><?= date('d M Y', strtotime($req['business_date'])) ?></strong></div>
                <div><span class="text-slate-500"><?= esc(pms_t('Periode Menginap:', 'Stay Period:')) ?></span> <strong><?= ! empty($req['check_in_date']) ? date('d/m/Y', strtotime($req['check_in_date'])) . ' - ' . date('d/m/Y', strtotime($req['check_out_date'])) : '-' ?></strong></div>
                <div><span class="text-slate-500"><?= esc(pms_t('COA Kontra USALI:', 'USALI Contra COA:')) ?></span> <strong class="font-mono"><?= esc(($req['coa_code'] ?? '41019') . ' ' . ($req['coa_name'] ?? '')) ?></strong></div>
            </div>
        </div>

        <!-- Rebate Breakdown Table -->
        <table class="w-full border-collapse border border-slate-300 mb-4">
            <thead>
                <tr class="bg-slate-100 text-[10.5px] uppercase font-bold">
                    <th class="border border-slate-300 px-3 py-2 text-left"><?= esc(pms_t('Biaya Asli & Kategori', 'Original Charge & Category')) ?></th>
                    <th class="border border-slate-300 px-3 py-2 text-right w-32"><?= esc(pms_t('Nominal Asli', 'Original Amt')) ?></th>
                    <th class="border border-slate-300 px-3 py-2 text-right w-36"><?= esc(pms_t('Nominal Rebate', 'Rebate Amount')) ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="border border-slate-300 px-3 py-2.5">
                        <div class="font-bold text-slate-900"><?= esc($req['original_description']) ?></div>
                        <div class="text-[11px] text-indigo-700 font-semibold mt-0.5"><?= esc(pms_t('Kategori:', 'Category:')) ?> <?= esc($req['reason_category']) ?></div>
                        <div class="text-[11px] text-slate-600 mt-1"><?= esc(pms_t('Alasan:', 'Reason:')) ?> <?= esc($req['reason_detail']) ?></div>
                        <?php if (! empty($req['supporting_ref'])): ?>
                            <div class="text-[10.5px] text-slate-500 mt-0.5"><?= esc(pms_t('Ref. Pendukung:', 'Supporting Ref:')) ?> <?= esc($req['supporting_ref']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="border border-slate-300 px-3 py-2.5 text-right font-mono align-top">
                        Rp <?= number_format((float) $req['original_amount'], 0, ',', '.') ?>
                    </td>
                    <td class="border border-slate-300 px-3 py-2.5 text-right font-mono font-black text-sm text-indigo-800 align-top">
                        Rp <?= number_format((float) $req['rebate_amount'], 0, ',', '.') ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Approval Notes -->
        <?php if (! empty($req['verified_l1_notes']) || ! empty($req['approved_final_notes']) || ! empty($req['rejection_reason'])): ?>
        <div class="mb-5 p-3 rounded-lg border border-slate-200 bg-slate-50 text-[11px] space-y-1">
            <?php if (! empty($req['verified_l1_notes'])): ?>
                <div><strong><?= esc(pms_t('Catatan Dept Head:', 'Dept Head Note:')) ?></strong> <?= esc($req['verified_l1_notes']) ?></div>
            <?php endif; ?>
            <?php if (! empty($req['approved_final_notes'])): ?>
                <div><strong><?= esc(pms_t('Catatan Persetujuan Akhir:', 'Final Approval Note:')) ?></strong> <?= esc($req['approved_final_notes']) ?></div>
            <?php endif; ?>
            <?php if (! empty($req['rejection_reason'])): ?>
                <div class="text-rose-700"><strong><?= esc(pms_t('Alasan Penolakan:', 'Rejection Reason:')) ?></strong> <?= esc($req['rejection_reason']) ?></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- 4 Official Hotel Audit Signature Blocks -->
        <div class="grid grid-cols-4 gap-3 pt-4 text-center text-[10.5px]">
            <div class="border border-slate-200 rounded-lg p-2.5">
                <div class="font-bold text-slate-500 uppercase text-[9.5px]"><?= esc(pms_t('1. Disiapkan Oleh', '1. Prepared By')) ?></div>
                <div class="text-[9.5px] text-slate-400"><?= esc(pms_t('Kasir FO / Staf', 'FO Cashier / Staff')) ?></div>
                <div class="h-12 flex items-center justify-center text-[10px] font-mono text-slate-400">
                    <?= ! empty($req['requested_at']) ? date('d/m/Y H:i', strtotime($req['requested_at'])) : '' ?>
                </div>
                <div class="border-t border-slate-300 pt-1 font-bold"><?= esc($req['requester_name'] ?: '____________') ?></div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5">
                <div class="font-bold text-slate-500 uppercase text-[9.5px]"><?= esc(pms_t('2. Diperiksa Oleh', '2. Checked By')) ?></div>
                <div class="text-[9.5px] text-slate-400"><?= esc(pms_t('Dept Head / FOM / OM', 'Dept Head / FOM / OM')) ?></div>
                <div class="h-12 flex items-center justify-center text-[10px] font-mono text-blue-600">
                    <?= ! empty($req['verified_l1_at']) ? esc(pms_t('TERVERIFIKASI ', 'VERIFIED ')) . date('d/m H:i', strtotime($req['verified_l1_at'])) : '' ?>
                </div>
                <div class="border-t border-slate-300 pt-1 font-bold"><?= esc($req['l1_name'] ?: '____________') ?></div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5">
                <div class="font-bold text-slate-500 uppercase text-[9.5px]"><?= esc(pms_t('3. Diverifikasi Oleh', '3. Verified By')) ?></div>
                <div class="text-[9.5px] text-slate-400"><?= esc(pms_t('Income Audit', 'Income Audit')) ?></div>
                <div class="h-12 flex items-center justify-center text-[10px] font-mono text-emerald-600">
                    <?= ! empty($req['approved_final_at']) ? esc(pms_t('DISETUJUI ', 'APPROVED ')) . date('d/m H:i', strtotime($req['approved_final_at'])) : '' ?>
                </div>
                <div class="border-t border-slate-300 pt-1 font-bold"><?= esc($req['final_name'] ?: '____________') ?></div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5">
                <div class="font-bold text-slate-500 uppercase text-[9.5px]"><?= esc(pms_t('4. Disetujui Oleh', '4. Approved By')) ?></div>
                <div class="text-[9.5px] text-slate-400"><?= esc(pms_t('Chief Accountant / GM', 'Chief Accountant / GM')) ?></div>
                <div class="h-12 flex items-center justify-center text-[10px] font-mono text-slate-400">
                    <?= ! empty($req['approved_final_at']) ? date('d/m/Y', strtotime($req['approved_final_at'])) : '' ?>
                </div>
                <div class="border-t border-slate-300 pt-1 font-bold"><?= esc($req['final_name'] ?: '____________') ?></div>
            </div>
        </div>
    </div>
</body>
</html>
