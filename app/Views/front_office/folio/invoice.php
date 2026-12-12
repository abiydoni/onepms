<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .invoice-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased py-6 px-4">
    <!-- Print Toolbar -->
    <div class="no-print max-w-4xl mx-auto mb-4 flex justify-between items-center">
        <a href="<?= base_url('front-office/folio/' . $reservation['id']) ?>"
           class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-sm">
            &larr; <?= esc(ld('App.folio_back_to_folio')) ?>
        </a>
        <button type="button" onclick="window.print()"
                class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 shadow">
            <?= esc(ld('App.folio_print_now')) ?>
        </button>
    </div>

    <!-- Invoice Sheet -->
    <div class="invoice-sheet max-w-4xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 p-8 space-y-6">
        <!-- Kop / Header -->
        <div class="flex justify-between items-start border-b-2 border-slate-800 pb-5 gap-6">
            <div class="flex items-start gap-4">
                <?php if (! empty($company['logo_path']) && (int) ($template['show_logo'] ?? 1) === 1): ?>
                    <img src="<?= base_url($company['logo_path']) ?>" alt="Logo" class="h-16 w-auto object-contain">
                <?php endif; ?>
                <div>
                    <h1 class="text-xl font-black text-slate-900"><?= esc($company['name'] ?? 'OnePMS Hotel') ?></h1>
                    <?php if (! empty($company['legal_name'])): ?>
                        <div class="text-xs font-semibold text-slate-500"><?= esc($company['legal_name']) ?></div>
                    <?php endif; ?>
                    <div class="text-xs text-slate-600 mt-1">
                        <?= esc($company['address'] ?? '') ?><?= ! empty($company['city']) ? ', ' . esc($company['city']) : '' ?>
                    </div>
                    <div class="text-xs text-slate-500">
                        <?= ! empty($company['phone']) ? 'Tel: ' . esc($company['phone']) : '' ?>
                        <?= ! empty($company['email']) ? ' • ' . esc($company['email']) : '' ?>
                    </div>
                    <?php if ((int) ($template['show_npwp'] ?? 1) === 1 && ! empty($company['npwp'])): ?>
                        <div class="text-[11px] text-slate-500 mt-0.5 font-mono">NPWP: <?= esc($company['npwp']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-right">
                <div class="text-base font-black text-slate-900 uppercase tracking-wide">
                    <?= esc($template['header_title'] ?? 'GUEST FOLIO / OFFICIAL RECEIPT') ?>
                </div>
                <?php if (! empty($template['header_subtitle'])): ?>
                    <div class="text-[11px] text-slate-500"><?= esc($template['header_subtitle']) ?></div>
                <?php endif; ?>
                <div class="mt-2 text-xs space-y-0.5">
                    <div><span class="text-slate-400"><?= esc(ld('App.folio_invoice_no')) ?>:</span> <strong class="font-mono"><?= esc($invoice_number) ?></strong></div>
                    <div><span class="text-slate-400"><?= esc(ld('App.booking_code')) ?>:</span> <strong class="font-mono"><?= esc($reservation['booking_code']) ?></strong></div>
                    <div><span class="text-slate-400"><?= esc(ld('App.folio_invoice_date')) ?>:</span> <strong><?= date('d M Y H:i') ?></strong></div>
                </div>
            </div>
        </div>

        <!-- Guest & Stay Info -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">
                    <?= esc(ld('App.folio_bill_to')) ?>
                    <?php if (! empty($invoice_room['room_number'])): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 font-bold">INDIVIDUAL — RM <?= esc($invoice_room['room_number']) ?></span>
                    <?php elseif (! empty($reservation['is_group'])): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-bold">GROUP MASTER FOLIO</span>
                    <?php endif; ?>
                </div>
                <?php
                $billToName = ! empty($invoice_room['guest_names'])
                    ? (string) $invoice_room['guest_names']
                    : trim(($guest['first_name'] ?? '') . ' ' . ($guest['last_name'] ?? ''));
                ?>
                <div class="text-sm font-black text-slate-900"><?= esc($billToName) ?></div>
                <?php if (! empty($reservation['company_name'])): ?>
                    <div class="font-semibold text-slate-700"><?= esc($reservation['company_name']) ?></div>
                <?php endif; ?>
                <?php if (! empty($reservation['group_name'])): ?>
                    <div class="font-semibold text-indigo-700">
                        <?= esc($reservation['group_name']) ?>
                        <?php if (! empty($invoice_room['guest_names'])): ?>
                            <span class="text-slate-500 font-normal">(PIC: <?= esc(trim(($guest['first_name'] ?? '') . ' ' . ($guest['last_name'] ?? ''))) ?>)</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="text-slate-600"><?= esc($guest['phone'] ?? '-') ?><?= ! empty($guest['email']) ? ' • ' . esc($guest['email']) : '' ?></div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider"><?= esc(ld('App.folio_stay_details')) ?></div>
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(ld('App.check_in_date')) ?>:</span>
                    <strong><?= date('d M Y', strtotime($reservation['check_in_date'])) ?></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(ld('App.check_out_date')) ?>:</span>
                    <strong><?= date('d M Y', strtotime($reservation['check_out_date'])) ?> (<?= (int) $nights ?> <?= esc(ld('App.nights_unit')) ?>)</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(ld('App.assigned_room')) ?>:</span>
                    <strong>
                        <?php
                        $rmList = array_filter(array_map(static fn ($x) => ! empty($x['room_number']) ? $x['room_number'] . ' (' . ($x['room_type_code'] ?? '') . ')' : ($x['room_type_name'] ?? ''), $rooms));
                        echo esc(! empty($rmList) ? implode(', ', $rmList) : '-');
                        ?>
                    </strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500"><?= esc(ld('App.status')) ?>:</span>
                    <strong><?= esc($reservation['status']) ?></strong>
                </div>
            </div>
        </div>

        <!-- Folio Transactions Table -->
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-y-2 border-slate-800 bg-slate-50 text-[10px] font-black uppercase text-slate-600">
                    <th class="py-2.5 px-3"><?= esc(ld('App.date')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(ld('App.room_short')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(ld('App.folio_description')) ?></th>
                    <th class="py-2.5 px-3 text-center"><?= esc(ld('App.folio_qty')) ?></th>
                    <th class="py-2.5 px-3 text-right"><?= esc(ld('App.folio_debit')) ?></th>
                    <th class="py-2.5 px-3 text-right"><?= esc(ld('App.folio_credit')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-400"><?= esc(ld('App.folio_no_transactions')) ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): ?>
                        <?php $isCredit = ($t['debit_credit'] ?? 'DEBIT') === 'CREDIT'; ?>
                        <tr>
                            <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                            <td class="py-2 px-3 whitespace-nowrap font-semibold"><?= ! empty($t['room_number']) ? esc($t['room_number']) : 'Master' ?></td>
                            <td class="py-2 px-3">
                                <span class="font-semibold text-slate-800"><?= esc($t['description']) ?></span>
                                <span class="text-[10px] text-slate-400 ml-1">(<?= esc($t['type_name'] ?? '') ?>)</span>
                            </td>
                            <td class="py-2 px-3 text-center font-mono"><?= (int) ($t['qty'] ?? 1) ?></td>
                            <td class="py-2 px-3 text-right font-mono"><?= ! $isCredit ? 'Rp ' . number_format((float) $t['total_amount'], 0, ',', '.') : '' ?></td>
                            <td class="py-2 px-3 text-right font-mono text-emerald-700"><?= $isCredit ? 'Rp ' . number_format((float) $t['total_amount'], 0, ',', '.') : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-800 font-bold">
                    <td colspan="4" class="py-2.5 px-3 text-right uppercase text-[11px] text-slate-500"><?= esc(ld('App.cashier_total_debit')) ?> / <?= esc(ld('App.cashier_total_credit')) ?></td>
                    <td class="py-2.5 px-3 text-right font-mono">Rp <?= number_format((float) $total_debits, 0, ',', '.') ?></td>
                    <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp <?= number_format((float) $total_credits, 0, ',', '.') ?></td>
                </tr>
                <tr class="bg-slate-900 text-white font-black text-sm">
                    <td colspan="4" class="py-3 px-3 text-right uppercase"><?= esc(ld('App.folio_current_balance')) ?></td>
                    <td colspan="2" class="py-3 px-3 text-right font-mono">Rp <?= number_format((float) $balance, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Bank Info & Accepted Payment Types (from Invoice Template settings) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[11px]">
            <?php if ((int) ($template['show_bank_info'] ?? 1) === 1): ?>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="font-black text-slate-700 uppercase tracking-wider mb-1"><?= esc(ld('App.folio_bank_transfer_info')) ?></div>
                    <?php if (! empty($bank_accounts)): ?>
                        <?php foreach ($bank_accounts as $ba): ?>
                            <div class="text-slate-600">
                                <strong><?= esc($ba['bank_name']) ?></strong> — <?= esc($ba['account_number']) ?> (a.n. <?= esc($ba['account_holder']) ?>)
                            </div>
                        <?php endforeach; ?>
                    <?php elseif (! empty($template['bank_info'])): ?>
                        <div class="text-slate-600 whitespace-pre-line"><?= esc($template['bank_info']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ((int) ($template['show_payment_types'] ?? 0) === 1): ?>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="font-black text-slate-700 uppercase tracking-wider mb-1"><?= esc(ld('App.folio_accepted_payments')) ?></div>
                    <?php if (! empty($template['payment_types_note'])): ?>
                        <div class="text-slate-600 whitespace-pre-line"><?= esc($template['payment_types_note']) ?></div>
                    <?php else: ?>
                        <div class="flex flex-wrap gap-1.5 mt-1">
                            <?php foreach ($payment_types as $pt): ?>
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700 font-semibold"><?= esc($pt['name']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Terms & Signatures -->
        <?php if (! empty($template['terms_conditions'])): ?>
            <div class="text-[11px] text-slate-500 whitespace-pre-line border-t border-slate-200 pt-3">
                <?= esc($template['terms_conditions']) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 gap-12 pt-8 text-center text-xs">
            <div>
                <div class="h-16 border-b border-slate-300"></div>
                <div class="mt-2 font-bold text-slate-700"><?= esc(ld('App.folio_guest_signature')) ?></div>
            </div>
            <div>
                <div class="h-16 border-b border-slate-300"></div>
                <div class="mt-2 font-bold text-slate-700"><?= esc($template['signature_label'] ?? 'Front Office Cashier') ?></div>
            </div>
        </div>

        <?php if (! empty($template['footer_note'])): ?>
            <div class="text-center text-[11px] text-slate-400 italic pt-3 border-t border-slate-100">
                <?= esc($template['footer_note']) ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
