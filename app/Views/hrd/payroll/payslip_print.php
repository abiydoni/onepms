<!DOCTYPE html>
<html lang="<?= pms_is_id() ? 'id' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <title><?= esc(pms_t('Slip Gaji', 'Payslip')) ?> — <?= esc($item['full_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@media print { .no-print { display: none !important; } }</style>
</head>
<body class="bg-slate-100 p-6 text-xs text-slate-800">
    <div class="max-w-xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200 space-y-5">
        <div class="flex justify-between border-b-2 border-slate-900 pb-3">
            <div><h1 class="text-lg font-extrabold"><?= pms_t('SLIP GAJI KARYAWAN', 'EMPLOYEE PAYSLIP') ?></h1><p class="text-slate-500"><?= esc($company['name'] ?? 'OnePMS Hotel') ?></p></div>
            <div class="text-right"><div class="font-mono font-bold"><?= esc($item['payroll_no']) ?></div><div class="text-slate-500"><?= pms_t('Periode:', 'Period:') ?> <?= esc($item['period_ym']) ?></div></div>
        </div>
        <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-lg">
            <div><?= pms_t('Nama:', 'Name:') ?> <strong><?= esc($item['full_name']) ?></strong></div>
            <div><?= pms_t('NIP:', 'Employee ID:') ?> <strong class="font-mono"><?= esc($item['employee_no']) ?></strong></div>
            <div><?= pms_t('Departemen:', 'Department:') ?> <strong><?= esc($item['dept_name'] ?: '-') ?></strong></div>
            <div><?= pms_t('Jabatan:', 'Position:') ?> <strong><?= esc($item['position_title'] ?: '-') ?></strong></div>
        </div>
        <div class="space-y-2 border-t border-b border-slate-200 py-3">
            <div class="flex justify-between"><span><?= pms_t('Gaji Pokok', 'Basic Salary') ?></span><span>Rp <?= number_format((float) $item['basic_salary'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span><?= pms_t('Tunjangan Tetap', 'Fixed Allowance') ?></span><span>Rp <?= number_format((float) $item['allowances'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span><?= pms_t('Upah Lembur', 'Overtime Pay') ?></span><span>Rp <?= number_format((float) $item['overtime_pay'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span><?= pms_t('Service Charge', 'Service Charge') ?></span><span>Rp <?= number_format((float) $item['service_charge'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between text-rose-600"><span><?= pms_t('Potongan BPJS', 'BPJS Deduction') ?></span><span>-Rp <?= number_format((float) $item['bpjs_deduction'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between text-rose-600"><span><?= pms_t('Potongan PPh 21', 'Income Tax (PPh 21)') ?></span><span>-Rp <?= number_format((float) $item['tax_deduction'], 0, ',', '.') ?></span></div>
        </div>
        <div class="flex justify-between text-base font-extrabold text-emerald-700">
            <span><?= pms_t('TAKE HOME PAY (NET)', 'TAKE HOME PAY (NET)') ?></span>
            <span>Rp <?= number_format((float) $item['net_pay'], 0, ',', '.') ?></span>
        </div>
        <div class="no-print flex justify-end pt-3">
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-semibold"><?= pms_t('Cetak / PDF', 'Print / PDF') ?></button>
        </div>
    </div>
</body>
</html>
