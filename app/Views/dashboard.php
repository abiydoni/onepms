<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.dashboard') ?><?= $this->endSection() ?>

<?= $this->section('header') ?><?= ld('App.dashboard') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <?php if (! empty($is_superadmin) || ! empty($authorized_routes['front-office/reservation?tab=new'])): ?>
    <a href="<?= base_url('front-office/reservation?tab=new') ?>" class="bg-pms-primary px-4 py-2 rounded-xl shadow-lg font-bold text-xs text-white hover:opacity-90 flex items-center gap-2">
        <i class="cil-plus"></i> <?= ld('App.new_booking') ?>
    </a>
    <?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <!-- Stats Cards - More Modern -->
    <div class="bg-white p-4 xl:p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-3">
            <div class="w-10 h-10 xl:w-12 xl:h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg xl:text-xl">
                <i class="cil-bed"></i>
            </div>
            <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-2 py-1 rounded-full capitalize"><?= ld('App.today') ?></span>
        </div>
        <div class="text-slate-400 text-xs font-bold capitalize tracking-wider mb-1"><?= ld('App.available_rooms') ?></div>
        <div class="text-2xl xl:text-3xl font-black text-slate-800">45 <span class="text-xs xl:text-sm font-normal text-slate-400">/ 120</span></div>
    </div>
    <div class="bg-white p-4 xl:p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-3">
            <div class="w-10 h-10 xl:w-12 xl:h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg xl:text-xl">
                <i class="cil-money"></i>
            </div>
            <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-2 py-1 rounded-full capitalize">+12%</span>
        </div>
        <div class="text-slate-400 text-xs font-bold capitalize tracking-wider mb-1"><?= ld('App.revenue') ?> <?= ld('App.today') ?></div>
        <div class="text-2xl xl:text-3xl font-black text-slate-800">Rp 12.4M</div>
    </div>
    <div class="bg-white p-4 xl:p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-3">
            <div class="w-10 h-10 xl:w-12 xl:h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg xl:text-xl">
                <i class="cil-user-follow"></i>
            </div>
            <span class="text-[10px] font-black text-orange-600 bg-orange-50 px-2 py-1 rounded-full capitalize">Active</span>
        </div>
        <div class="text-slate-400 text-xs font-bold capitalize tracking-wider mb-1"><?= ld('App.check_in') ?></div>
        <div class="text-2xl xl:text-3xl font-black text-slate-800">12 <span class="text-xs xl:text-sm font-normal text-slate-400">Guests</span></div>
    </div>
    <div class="bg-white p-4 xl:p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-3">
            <div class="w-10 h-10 xl:w-12 xl:h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-lg xl:text-xl">
                <i class="cil-room"></i>
            </div>
            <span class="text-[10px] font-black text-red-600 bg-red-50 px-2 py-1 rounded-full capitalize">Urgent</span>
        </div>
        <div class="text-slate-400 text-xs font-bold capitalize tracking-wider mb-1"><?= ld('App.housekeeping') ?></div>
        <div class="text-2xl xl:text-3xl font-black text-slate-800">8 <span class="text-xs xl:text-sm font-normal text-slate-400">Rooms</span></div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="p-4 xl:p-5 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
        <h2 class="text-base xl:text-lg font-black text-slate-800 tracking-tight"><?= ld('App.transactions') ?></h2>
        <div class="flex items-center gap-2">
            <span class="text-[10px] font-bold text-slate-400 capitalize"><?= ld('App.view_all') ?></span>
            <button class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-400 hover:text-pms-primary">
                <i class="cil-arrow-right"></i>
            </button>
        </div>
    </div>
    <div class="p-4 xl:p-5 overflow-x-auto">
        <table class="table-pms">
            <thead>
                <tr>
                    <th class="text-[10px] font-black capitalize text-slate-400">Invoice</th>
                    <th class="text-[10px] font-black capitalize text-slate-400"><?= ld('App.guest_name') ?></th>
                    <th class="text-[10px] font-black capitalize text-slate-400"><?= ld('App.room_info') ?></th>
                    <th class="text-[10px] font-black capitalize text-slate-400"><?= ld('App.amount') ?></th>
                    <th class="text-[10px] font-black capitalize text-slate-400"><?= ld('App.status') ?></th>
                    <th class="text-[10px] font-black capitalize text-slate-400"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-bold pms-primary-text">#INV-2023001</td>
                    <td class="font-bold">Budi Santoso</td>
                    <td class="text-slate-500">Deluxe - Room 302</td>
                    <td class="font-black">Rp 1.500.000</td>
                    <td>
                        <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-[10px] font-black capitalize">Paid</span>
                    </td>
                    <td>
                        <button class="bg-slate-100 p-2 rounded-lg text-slate-600 hover:pms-primary-bg hover:text-white transition-all" onclick="showReceipt()">
                            <i class="cil-print"></i>
                        </button>
                    </td>
                </tr>
                <tr>
                    <td class="font-bold pms-primary-text">#INV-2023002</td>
                    <td class="font-bold">Jane Doe</td>
                    <td class="text-slate-500">Standard - Room 105</td>
                    <td class="font-black">Rp 750.000</td>
                    <td>
                        <span class="bg-amber-100 text-amber-700 px-3 py-1 rounded-lg text-[10px] font-black capitalize">Pending</span>
                    </td>
                    <td>
                        <button class="bg-slate-100 p-2 rounded-lg text-slate-600 hover:bg-pms-primary hover:text-white transition-all">
                            <i class="cil-pencil"></i>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function showReceipt() {
        pmsAlert('<?= ld("App.success") ?>!', 'Printing receipt for #INV-2023001...', 'success', 'Print');
    }
</script>
<?= $this->endSection() ?>
