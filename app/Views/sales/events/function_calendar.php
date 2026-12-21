<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-days mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$daysInMonth = (int) date('t', strtotime($startDate));
$firstDow    = (int) date('N', strtotime($startDate)); // 1=Mon .. 7=Sun
?>
<div class="space-y-4">
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('sales/function-calendar') ?>" class="flex items-center gap-2 text-xs">
            <input type="month" name="month" value="<?= esc($month) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold">
            <span class="text-slate-500"><?= esc(pms_t('Total Event Bulan Ini:', 'Total Events This Month:')) ?> <strong><?= count($bookings) ?></strong></span>
        </form>
        <a href="<?= base_url('sales/banquet-booking') ?>" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Booking Event Baru', 'New Event Booking')) ?></a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200 text-center text-[11px] font-bold text-slate-600 uppercase">
            <?php foreach (pms_is_id() ? ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?>
                <div class="py-2.5 border-r border-slate-200 last:border-r-0"><?= $d ?></div>
            <?php endforeach; ?>
        </div>
        <div class="grid grid-cols-7 text-xs">
            <?php for ($i = 1; $i < $firstDow; $i++): ?>
                <div class="min-h-[96px] bg-slate-50/50 border-r border-b border-slate-200 p-2"></div>
            <?php endfor; ?>

            <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $dateStr = $month . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                $dayEvts = $byDate[$dateStr] ?? [];
            ?>
                <div class="min-h-[96px] border-r border-b border-slate-200 p-2">
                    <div class="font-bold text-slate-700 mb-1"><?= $day ?></div>
                    <div class="space-y-1">
                        <?php foreach ($dayEvts as $ev): ?>
                            <div class="px-1.5 py-1 rounded text-[10px] leading-tight <?= $ev['status'] === 'CONFIRMED' ? 'bg-blue-600 text-white' : 'bg-amber-100 text-amber-900' ?>" title="<?= esc($ev['event_name'] . ' @ ' . $ev['venue_name']) ?>">
                                <div class="font-bold truncate"><?= esc($ev['event_name']) ?></div>
                                <div class="opacity-85 truncate"><?= esc($ev['venue_name']) ?> · <?= esc(substr((string) $ev['start_time'], 0, 5)) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
