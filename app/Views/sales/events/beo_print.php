<!DOCTYPE html>
<html lang="<?= pms_is_id() ? 'id' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <title>BEO <?= esc($beo['beo_no']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@media print { .no-print { display: none !important; } }</style>
</head>
<body class="bg-slate-100 p-6 text-xs text-slate-800">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200 space-y-5">
        <div class="flex items-start justify-between border-b-2 border-slate-800 pb-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">BANQUET EVENT ORDER (BEO)</h1>
                <p class="text-slate-500"><?= esc($company['name'] ?? 'OnePMS Hotel') ?></p>
            </div>
            <div class="text-right">
                <div class="font-mono text-base font-black text-indigo-700"><?= esc($beo['beo_no']) ?></div>
                <div class="text-slate-500">Booking: <?= esc($beo['booking_no']) ?></div>
                <?php if (! empty($beo['wo_no'])): ?><div class="text-emerald-700 font-semibold">Eng WO: <?= esc($beo['wo_no']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-lg border border-slate-200">
            <div><span class="text-slate-500">Event:</span> <strong class="block text-sm"><?= esc($beo['event_name']) ?> (<?= esc($beo['event_type']) ?>)</strong></div>
            <div><span class="text-slate-500">Venue:</span> <strong class="block text-sm"><?= esc($beo['venue_name']) ?> (<?= esc($beo['floor_location'] ?: '-') ?>)</strong></div>
            <div><span class="text-slate-500"><?= esc(pms_t('Tanggal & Jam:', 'Date & Time:')) ?></span> <strong class="block"><?= esc($beo['event_date']) ?> | <?= esc(substr((string) $beo['start_time'], 0, 5)) ?> - <?= esc(substr((string) $beo['end_time'], 0, 5)) ?></strong></div>
            <div><span class="text-slate-500"><?= esc(pms_t('Klien / Perusahaan:', 'Client / Company:')) ?></span> <strong class="block"><?= esc($beo['company_name'] ?: $beo['client_name']) ?> (<?= esc($beo['client_phone'] ?: '-') ?>)</strong></div>
            <div><span class="text-slate-500">Setup &amp; Pax:</span> <strong class="block"><?= esc($beo['setup_style']) ?> &bull; Guaranteed <?= (int) $beo['guaranteed_pax'] ?> pax</strong></div>
            <div><span class="text-slate-500"><?= esc(pms_t('Paket & Nilai:', 'Package & Value:')) ?></span> <strong class="block"><?= esc($beo['package_name'] ?: 'Custom') ?> — Rp <?= number_format((float) $beo['total_amount'], 0, ',', '.') ?></strong></div>
        </div>

        <div class="grid grid-cols-1 gap-3">
            <div class="p-3.5 rounded-lg border border-slate-200"><h3 class="font-bold uppercase text-slate-700 mb-1"><?= esc(pms_t('1. Setup Ruang (Banquet & Housekeeping)', '1. Room Setup (Banquet & Housekeeping)')) ?></h3><p class="whitespace-pre-line"><?= esc($beo['room_setup_notes'] ?: '-') ?></p></div>
            <div class="p-3.5 rounded-lg border border-slate-200"><h3 class="font-bold uppercase text-slate-700 mb-1">2. Food &amp; Beverage / Kitchen</h3><p class="whitespace-pre-line"><?= esc($beo['fnb_menu_notes'] ?: '-') ?></p></div>
            <div class="p-3.5 rounded-lg border border-slate-200"><h3 class="font-bold uppercase text-slate-700 mb-1">3. Engineering (AV, Sound, Lighting, AC)</h3><p class="whitespace-pre-line"><?= esc($beo['av_engineering_notes'] ?: '-') ?></p></div>
            <div class="p-3.5 rounded-lg border border-slate-200"><h3 class="font-bold uppercase text-slate-700 mb-1">4. Front Office (Signage &amp; VIP)</h3><p class="whitespace-pre-line"><?= esc($beo['front_office_notes'] ?: '-') ?></p></div>
        </div>

        <div class="pt-6 grid grid-cols-3 gap-6 text-center text-[11px]">
            <div><div class="h-12 border-b border-slate-400"></div><div class="mt-1 font-semibold">Sales &amp; Banquet</div></div>
            <div><div class="h-12 border-b border-slate-400"></div><div class="mt-1 font-semibold">F&amp;B / Kitchen</div></div>
            <div><div class="h-12 border-b border-slate-400"></div><div class="mt-1 font-semibold">Engineering / FO</div></div>
        </div>

        <div class="no-print pt-4 flex justify-end gap-2">
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-semibold"><?= esc(pms_t('Cetak / PDF', 'Print / PDF')) ?></button>
        </div>
    </div>
</body>
</html>
