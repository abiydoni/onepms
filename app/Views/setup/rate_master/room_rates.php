<?= $this->extend('layouts/main') ?>

<?php
    $isId = service('request')->getLocale() === 'id';
    $seasonMeta = [
        'regular'     => ['label' => ld('App.season_regular'),     'badge' => 'bg-slate-100 text-slate-700'],
        'weekend'     => ['label' => ld('App.season_weekend'),     'badge' => 'bg-sky-50 text-sky-700'],
        'high_season' => ['label' => ld('App.season_high_season'), 'badge' => 'bg-amber-50 text-amber-700'],
        'peak_season' => ['label' => ld('App.season_peak_season'), 'badge' => 'bg-rose-50 text-rose-700'],
        'corporate'   => ['label' => ld('App.season_corporate'),   'badge' => 'bg-blue-50 text-blue-700'],
        'promo'       => ['label' => ld('App.season_promo'),       'badge' => 'bg-emerald-50 text-emerald-700'],
    ];
?>

<?= $this->section('title') ?><?= ld('App.room_rate_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-money mr-2"></i> <?= ld('App.room_rate_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('setup/package-breakdown') ?>"
           class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-2 rounded-xl font-bold text-xs hover:bg-amber-100 flex items-center gap-1.5">
            <i class="cil-gift"></i> <?= $isId ? 'Master Breakdown' : 'Package Breakdowns' ?>
        </a>
        <a href="<?= base_url('setup/extra-charge') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.extra_charge_short') ?>
        </a>
        <a href="<?= base_url('setup/room/rates') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-layers"></i> <?= ld('App.rate_plan_col') ?>
        </a>
        <button type="button" onclick="openRoomRateModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_room_rate') ?>
        </button>
    </div>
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

<?php if (! empty($global_tax_inclusive)): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
    <span class="flex items-center gap-2"><i class="cil-check-circle text-base"></i> <?= ld('App.global_tax_banner_active') ?></span>
    <a href="<?= base_url('setup/tax-service') ?>" class="underline font-bold hover:text-emerald-950"><?= ld('App.tax_service_setup') ?> &rarr;</a>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('setup/room-rate') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <select name="room_type_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_room_types') ?></option>
        <?php foreach ($room_types ?? [] as $rt): ?>
            <option value="<?= (int) $rt['id'] ?>" <?= (int) ($filters['room_type_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                <?= esc($rt['code'] . ' — ' . $rt['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="rate_plan_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_rate_plans') ?></option>
        <?php foreach ($rate_plans ?? [] as $rp): ?>
            <option value="<?= (int) $rp['id'] ?>" <?= (int) ($filters['rate_plan_id'] ?? 0) === (int) $rp['id'] ? 'selected' : '' ?>>
                <?= esc($rp['code'] . ' — ' . $rp['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="season_type" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_seasons') ?></option>
        <?php foreach ($seasonMeta as $sk => $sm): ?>
            <option value="<?= $sk ?>" <?= ($filters['season_type'] ?? '') === $sk ? 'selected' : '' ?>><?= $sm['label'] ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('setup/room-rate') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>
</form>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= $isId ? 'Tipe Kamar & Harga (WD / WE)' : 'Room Types & Prices (WD / WE)' ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.season_type') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.validity_period') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($rates)): ?>
                <tr>
                    <td colspan="6" class="text-center py-10 text-slate-400">
                        <i class="cil-money text-3xl block mb-1"></i>
                        <?= ld('App.no_room_rates') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($rates as $r): ?>
                <?php
                    $sm = $seasonMeta[$r['season_type']] ?? ['label' => ucfirst($r['season_type']), 'badge' => 'bg-slate-100 text-slate-600'];
                    $rtPrices = $r['room_type_prices'] ?? [];
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($r['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($r['name']) ?></span>
                        </div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                            <?php if (! empty($r['rp_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold"><?= esc($r['rp_code']) ?> — <?= esc($r['rp_name']) ?></span>
                            <?php endif; ?>
                            <?php $rrBadge = \App\Models\TaxServiceModel::formatTaxBadge($r, ! empty($global_tax_inclusive)); ?>
                            <span class="px-1.5 py-0.5 rounded <?= esc($rrBadge['class']) ?> font-bold">
                                <?= esc($rrBadge['label']) ?>
                            </span>
                            <?php if (! empty($r['coa_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold" title="<?= esc($r['coa_name'] ?? '') ?>">COA <?= esc($r['coa_code']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (! empty($r['packages'])): ?>
                        <div class="mt-1 flex flex-wrap items-center gap-1 text-[10px]">
                            <?php foreach ($r['packages'] as $pk): ?>
                                <?php
                                    $pQty   = max(1, (int) ($pk['qty'] ?? 1));
                                    $pLabel = ($pQty > 1 ? $pQty . '× ' : '') . ($pk['pkg_name'] ?? $pk['pkg_code'] ?? 'Package');
                                    $pVal   = ! empty($pk['is_percentage'])
                                        ? rtrim(rtrim(number_format((float) $pk['amount'] * $pQty, 2), '0'), '.') . '%'
                                        : 'Rp ' . number_format((float) $pk['amount'] * $pQty, 0, ',', '.');
                                ?>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold"
                                      title="<?= esc(($pk['coa_code'] ?? '') . ' ' . ($pk['coa_name'] ?? '')) ?>">
                                    <i class="cil-gift text-[9px]"></i> <?= esc($pLabel) ?> <b class="font-mono"><?= esc($pVal) ?></b>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($rtPrices)): ?>
                            <div class="space-y-1">
                                <?php foreach ($rtPrices as $tp): ?>
                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5 text-[11px] bg-slate-50/80 border border-slate-200/70 rounded-lg px-2 py-1">
                                    <span class="font-bold text-slate-700">
                                        <span class="font-mono text-[10px] text-slate-500 mr-1">[<?= esc($tp['rt_code'] ?? '') ?>]</span><?= esc($tp['rt_name'] ?? '—') ?>
                                    </span>
                                    <span class="font-mono whitespace-nowrap">
                                        <b class="text-slate-800">Rp <?= number_format((float) ($tp['weekday_rate'] ?? 0), 0, ',', '.') ?></b>
                                        <?php if ((float) ($tp['weekend_rate'] ?? 0) !== (float) ($tp['weekday_rate'] ?? 0)): ?>
                                            <span class="text-slate-400 mx-0.5">/</span>
                                            <b class="text-pms-primary" title="Weekend">WE Rp <?= number_format((float) ($tp['weekend_rate'] ?? 0), 0, ',', '.') ?></b>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span class="font-bold text-slate-700"><?= esc($r['rt_name'] ?? '—') ?></span>
                            <div class="font-mono text-slate-800 font-bold">Rp <?= number_format((float) $r['weekday_rate'], 0, ',', '.') ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $sm['badge'] ?>"><?= $sm['label'] ?></span>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap text-[11px] text-slate-500">
                        <?php if (! empty($r['valid_from']) || ! empty($r['valid_to'])): ?>
                            <?= $r['valid_from'] ? date('d/m/y', strtotime($r['valid_from'])) : '…' ?>
                            —
                            <?= $r['valid_to'] ? date('d/m/y', strtotime($r['valid_to'])) : '…' ?>
                        <?php else: ?>
                            <span class="text-slate-400"><?= ld('App.always_valid') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $r['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $r['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $r['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openRoomRateModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/room-rate/toggle/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_room_rate'), 'js') ?>', html: '<b><?= esc($r['name'], 'js') ?></b> &rarr; <b><?= esc($r['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $r['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $r['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($r['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $r['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/room-rate/delete/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_room_rate'), 'js') ?>', html: '<b><?= esc($r['code'] . ' — ' . $r['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                        title="<?= esc(ld('App.delete')) ?>">
                                    <i class="cil-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Add / Edit Room Rate -->
<div id="modal-room-rate" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="rr-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-money mr-1.5"></i><?= ld('App.add_room_rate') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-room-rate')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="rr-form" method="post" action="<?= base_url('setup/room-rate/store') ?>" onsubmit="return rrValidateForm()" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="rr-code" required maxlength="30" placeholder="CORP-ABC"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="rr-name" required placeholder="<?= $isId ? 'Contoh: Kontrak Corporate PT ABC / Publish Rate' : 'e.g. Corporate Rate PT ABC / Publish Rate' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate_plan_col') ?></label>
                    <select name="rate_plan_id" id="rr-rp" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_rate_plan') ?></option>
                        <?php foreach ($rate_plans ?? [] as $rp): ?>
                            <option value="<?= (int) $rp['id'] ?>"><?= esc($rp['code'] . ' — ' . $rp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.season_type') ?></label>
                    <select name="season_type" id="rr-season" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($seasonMeta as $sk => $sm): ?>
                            <option value="<?= $sk ?>"><?= $sm['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Multi Room-Type Pricing Section (Seperti Breakdown: Bisa Tambah 1, Beberapa, atau Semua Tipe Kamar + Isi Harga Manual) -->
            <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200/90 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-black text-slate-800 text-xs flex items-center gap-1.5">
                            <i class="cil-bed text-pms-primary"></i>
                            <?= $isId ? 'Tipe Kamar & Harga (Bisa > 1 atau Semua Tipe Kamar)' : 'Room Types & Manual Prices (1 or All Room Types)' ?> <span class="text-rose-500">*</span>
                        </div>
                        <div class="text-[10.5px] text-slate-600">
                            <?= $isId ? 'Tambahkan tipe kamar yang berlaku untuk Rate Code ini, lalu isi harga Weekday, Weekend, dan Extra Bed masing-masing.' : 'Add room types covered by this Rate Code, then fill each Weekday, Weekend, and Extra Bed price manually.' ?>
                        </div>
                    </div>
                    <button type="button" onclick="rrAddAllRoomTypes()"
                            class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] inline-flex items-center gap-1 shrink-0">
                        <i class="cil-layers"></i> <?= $isId ? '+ Semua Tipe Kamar' : '+ All Room Types' ?>
                    </button>
                </div>

                <!-- Picker Row -->
                <div class="flex flex-wrap items-center gap-2">
                    <select id="rr-rt-picker" data-pms-search="1" class="flex-1 min-w-[200px] px-3 py-1.5 border border-blue-300/80 rounded-xl bg-white text-xs font-semibold text-slate-700">
                        <option value=""><?= $isId ? '— Pilih Tipe Kamar untuk Ditambahkan —' : '— Pick Room Type to Add —' ?></option>
                        <?php foreach ($room_types ?? [] as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>">[<?= esc($rt['code']) ?>] <?= esc($rt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" onclick="rrAddSelectedRoomType()"
                            class="px-3 py-1.5 rounded-xl bg-pms-primary hover:opacity-90 text-white font-bold text-xs inline-flex items-center gap-1 shrink-0">
                        <i class="cil-plus"></i> <?= $isId ? 'Tambah Tipe' : 'Add Type' ?>
                    </button>
                </div>

                <!-- Selected Room Types Price Table -->
                <div class="overflow-x-auto bg-white border border-blue-200/80 rounded-xl">
                    <table class="w-full text-left border-collapse text-[11px]">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                            <tr>
                                <th class="px-2.5 py-1.5"><?= ld('App.room_type_short') ?></th>
                                <th class="px-2 py-1.5 w-32 text-right">Weekday (Rp) *</th>
                                <th class="px-2 py-1.5 w-32 text-right">Weekend (Rp) *</th>
                                <th class="px-2 py-1.5 w-28 text-right">Extra Bed (Rp)</th>
                                <th class="px-2.5 py-1.5 w-28 text-right"><?= $isId ? 'Room Net' : 'Room Net' ?></th>
                                <th class="px-1.5 py-1.5 w-8"></th>
                            </tr>
                        </thead>
                        <tbody id="rr-rt-tbody" class="divide-y divide-slate-100">
                            <tr id="rr-rt-empty"><td colspan="6" class="px-3 py-3 text-center text-slate-400 italic"><?= $isId ? 'Belum ada tipe kamar ditambahkan. Pilih di atas atau klik "+ Semua Tipe Kamar".' : 'No room types added yet. Pick above or click "+ All Room Types".' ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Multi-Package Breakdown Section (Inklusif di dalam harga kamar untuk Jurnal USALI) -->
            <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/90 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-black text-amber-900 text-xs flex items-center gap-1.5">
                            <i class="cil-gift"></i>
                            <?= $isId ? 'Package Breakdown di Dalam Tarif Kamar (Bisa > 1 Package)' : 'Included Package Breakdowns (Multi-Package)' ?>
                        </div>
                        <div class="text-[10.5px] text-amber-800/80">
                            <?= $isId ? 'Harga di Folio tamu tetap sesuai harga kamar di atas. Breakdown ini hanya memecah alokasi di Jurnal USALI.' : 'Guest Folio remains 1 line at the room rate above. Breakdowns split internal USALI journal revenue.' ?>
                        </div>
                    </div>
                    <a href="<?= base_url('setup/package-breakdown') ?>" target="_blank" class="text-[10.5px] font-bold text-pms-primary hover:underline shrink-0">
                        <i class="cil-external-link"></i> <?= $isId ? 'Kelola Master Breakdown' : 'Manage Master' ?>
                    </a>
                </div>

                <!-- Picker Row -->
                <div class="flex flex-wrap items-center gap-2">
                    <select id="rr-pkg-picker" data-pms-search="1" class="flex-1 min-w-[200px] px-3 py-1.5 border border-amber-300/80 rounded-xl bg-white text-xs font-semibold text-slate-700">
                        <option value=""><?= $isId ? '— Pilih Package dari Master Breakdown —' : '— Pick Package from Master Breakdown —' ?></option>
                        <?php foreach ($package_breakdowns ?? [] as $pb): ?>
                            <?php
                                $pbVal = ! empty($pb['is_percentage'])
                                    ? rtrim(rtrim(number_format((float) $pb['default_amount'], 2), '0'), '.') . '%'
                                    : 'Rp ' . number_format((float) $pb['default_amount'], 0, ',', '.');
                            ?>
                            <option value="<?= (int) $pb['id'] ?>">
                                [<?= esc($pb['code']) ?>] <?= esc($pb['name']) ?> — <?= esc($pbVal) ?><?= ! empty($pb['coa_code']) ? ' (COA ' . esc($pb['coa_code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" onclick="rrAddSelectedPackage()"
                            class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs inline-flex items-center gap-1 shrink-0">
                        <i class="cil-plus"></i> <?= $isId ? 'Tambah Package' : 'Add Package' ?>
                    </button>
                </div>

                <!-- Selected Packages Table -->
                <div class="overflow-x-auto bg-white border border-amber-200/80 rounded-xl">
                    <table class="w-full text-left border-collapse text-[11px]">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                            <tr>
                                <th class="px-2.5 py-1.5">Package & COA</th>
                                <th class="px-2 py-1.5 w-16 text-center">Qty</th>
                                <th class="px-2 py-1.5 w-32"><?= $isId ? 'Nilai / Unit' : 'Unit Value' ?></th>
                                <th class="px-2 py-1.5 w-20 text-center"><?= $isId ? 'Tipe' : 'Type' ?></th>
                                <th class="px-2.5 py-1.5 w-28 text-right">Subtotal/Mlm</th>
                                <th class="px-1.5 py-1.5 w-8"></th>
                            </tr>
                        </thead>
                        <tbody id="rr-pkg-tbody" class="divide-y divide-slate-100">
                            <tr id="rr-pkg-empty"><td colspan="6" class="px-3 py-3 text-center text-slate-400 italic"><?= $isId ? 'Belum ada package ditambahkan (100% masuk Room Revenue).' : 'No packages attached (100% goes to Room Revenue).' ?></td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- Live USALI Split Summary -->
                <div id="rr-pkg-summary" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px] bg-white border border-amber-200/80 rounded-xl p-2.5">
                    <div>
                        <div class="text-[10px] text-slate-400 font-bold uppercase"><?= $isId ? 'Tipe Kamar Terendah' : 'Lowest Room Rate' ?></div>
                        <div id="rr-sum-rate" class="font-mono font-black text-slate-800">Rp 0</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-amber-600 font-bold uppercase"><?= $isId ? 'Total Breakdown Package' : 'Total Package Breakdown' ?></div>
                        <div id="rr-sum-pkg" class="font-mono font-black text-amber-700">Rp 0</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-600 font-bold uppercase"><?= $isId ? 'Sisa Room Net Terendah' : 'Min Remaining Room Net' ?></div>
                        <div id="rr-sum-net" class="font-mono font-black text-emerald-700">Rp 0</div>
                    </div>
                </div>
                <div id="rr-pkg-warn" class="hidden text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
                    <i class="cil-warning mr-1"></i> <?= $isId ? 'Total breakdown melebihi harga salah satu tipe kamar di atas! Sesuaikan harga kamar atau package.' : 'Total breakdown exceeds one of the room type prices above! Please adjust.' ?>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.valid_from') ?></label>
                    <input type="date" name="valid_from" id="rr-from" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.valid_to') ?></label>
                    <input type="date" name="valid_to" id="rr-to" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="rr-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_taxable" id="rr-taxable" value="1" onchange="syncRoomRateTaxBoxes()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= $isId ? 'Tax (Pajak)' : 'Tax (PB1)' ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_serviceable" id="rr-serviceable" value="1" onchange="syncRoomRateTaxBoxes()" class="w-4 h-4 rounded accent-indigo-600">
                    <span>Service Charge</span>
                </label>
                <label id="rr-nett-wrap" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_tax_inclusive" id="rr-nett" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span>Inclusive (Nett)</span>
                </label>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_revenue_account') ?></label>
                <select name="coa_id" id="rr-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.coa_default_auto') ?></option>
                    <?php foreach ($coas ?? [] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="rr-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-room-rate')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var pmsGlobalTaxIncl = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
var rrIsId           = <?= json_encode($isId) ?>;
var rrMasterTypes    = <?= json_encode($room_types ?? []) ?>;
var rrMasterPackages = <?= json_encode($package_breakdowns ?? []) ?>;
var rrRtRowIdx       = 0;
var rrPkgRowIdx      = 0;

function rrFmtRp(n) {
    return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
}

function rrClearRoomTypeRows() {
    var tbody = document.getElementById('rr-rt-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr id="rr-rt-empty"><td colspan="6" class="px-3 py-3 text-center text-slate-400 italic">'
        + (rrIsId ? 'Belum ada tipe kamar ditambahkan. Pilih di atas atau klik "+ Semua Tipe Kamar".' : 'No room types added yet. Pick above or click "+ All Room Types".')
        + '</td></tr>';
    rrRtRowIdx = 0;
}

function rrHasRoomTypeRow(rtId) {
    var found = false;
    document.querySelectorAll('#rr-rt-tbody .rr-rt-id-inp').forEach(function(inp) {
        if (parseInt(inp.value, 10) === parseInt(rtId, 10)) found = true;
    });
    return found;
}

function rrAppendRoomTypeRow(rtId, wd, we, eb) {
    var master = rrMasterTypes.find(function(t) { return parseInt(t.id, 10) === parseInt(rtId, 10); });
    if (!master) return;
    if (rrHasRoomTypeRow(master.id)) return;

    var tbody = document.getElementById('rr-rt-tbody');
    var emptyRow = document.getElementById('rr-rt-empty');
    if (emptyRow) emptyRow.remove();

    var idx   = rrRtRowIdx++;
    var effWd = (wd !== undefined && wd !== null && wd !== '') ? parseFloat(wd) : parseFloat(master.base_price || 0);
    var effWe = (we !== undefined && we !== null && we !== '') ? parseFloat(we) : effWd;
    var effEb = (eb !== undefined && eb !== null && eb !== '') ? parseFloat(eb) : 0;

    var tr = document.createElement('tr');
    tr.className = 'rr-rt-row hover:bg-slate-50/70';
    tr.innerHTML = ''
        + '<td class="px-2.5 py-1.5">'
        +   '<input type="hidden" name="room_type_prices[' + idx + '][room_type_id]" class="rr-rt-id-inp" value="' + master.id + '">'
        +   '<div class="font-bold text-slate-800"><span class="font-mono text-[10px] text-pms-primary mr-1">[' + master.code + ']</span>' + master.name + '</div>'
        + '</td>'
        + '<td class="px-2 py-1.5">'
        +   '<input type="number" name="room_type_prices[' + idx + '][weekday_rate]" value="' + effWd + '" min="0" step="5000" required oninput="rrOnRowWdChange(this)" '
        +          'class="rr-rt-wd w-full px-2 py-1 border border-slate-200 rounded-lg bg-white font-mono font-bold text-right text-slate-800">'
        + '</td>'
        + '<td class="px-2 py-1.5">'
        +   '<input type="number" name="room_type_prices[' + idx + '][weekend_rate]" value="' + effWe + '" min="0" step="5000" required '
        +          'class="rr-rt-we w-full px-2 py-1 border border-slate-200 rounded-lg bg-white font-mono font-bold text-right text-pms-primary">'
        + '</td>'
        + '<td class="px-2 py-1.5">'
        +   '<input type="number" name="room_type_prices[' + idx + '][extra_bed_rate]" value="' + effEb + '" min="0" step="5000" '
        +          'class="rr-rt-eb w-full px-2 py-1 border border-slate-200 rounded-lg bg-white font-mono text-right text-slate-600">'
        + '</td>'
        + '<td class="px-2.5 py-1.5 text-right font-mono font-bold text-emerald-700 rr-rt-net whitespace-nowrap">Rp 0</td>'
        + '<td class="px-1.5 py-1.5 text-center">'
        +   '<button type="button" onclick="rrRemoveRoomTypeRow(this)" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50"><i class="cil-trash text-xs"></i></button>'
        + '</td>';

    tbody.appendChild(tr);
    rrRecalcPackages();
}

function rrOnRowWdChange(inp) {
    var tr = inp.closest('tr.rr-rt-row');
    if (tr) {
        var weInp = tr.querySelector('.rr-rt-we');
        if (weInp && (weInp.dataset.touched !== '1')) {
            weInp.value = inp.value;
        }
    }
    rrRecalcPackages();
}

function rrAddSelectedRoomType() {
    var picker = document.getElementById('rr-rt-picker');
    if (!picker || !picker.value) return;
    if (rrHasRoomTypeRow(picker.value)) {
        pmsAlert(rrIsId ? 'Sudah Ada' : 'Already Added', rrIsId ? 'Tipe kamar tersebut sudah masuk di daftar.' : 'That room type is already in the list.', 'info');
        picker.value = '';
        return;
    }
    rrAppendRoomTypeRow(picker.value, null, null, 0);
    picker.value = '';
}

function rrAddAllRoomTypes() {
    rrMasterTypes.forEach(function(t) {
        if (!rrHasRoomTypeRow(t.id)) {
            rrAppendRoomTypeRow(t.id, null, null, 0);
        }
    });
}

function rrRemoveRoomTypeRow(btn) {
    var tr = btn.closest('tr.rr-rt-row');
    if (tr) tr.remove();
    var tbody = document.getElementById('rr-rt-tbody');
    if (tbody && tbody.querySelectorAll('.rr-rt-row').length === 0) {
        rrClearRoomTypeRows();
    }
    rrRecalcPackages();
}

function rrValidateForm() {
    var count = document.querySelectorAll('#rr-rt-tbody .rr-rt-row').length;
    if (count <= 0) {
        pmsAlert(
            rrIsId ? 'Tipe Kamar Wajib' : 'Room Type Required',
            rrIsId ? 'Tambahkan minimal 1 Tipe Kamar beserta harganya terlebih dahulu.' : 'Please add at least 1 Room Type with its price first.',
            'warning'
        );
        return false;
    }
    return true;
}

function rrClearPackageRows() {
    var tbody = document.getElementById('rr-pkg-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr id="rr-pkg-empty"><td colspan="6" class="px-3 py-3 text-center text-slate-400 italic">'
        + (rrIsId ? 'Belum ada package ditambahkan (100% masuk Room Revenue).' : 'No packages attached (100% goes to Room Revenue).')
        + '</td></tr>';
    rrPkgRowIdx = 0;
}

function rrAppendPackageRow(pkgId, qty, amount, isPct) {
    var master = rrMasterPackages.find(function(p) { return parseInt(p.id, 10) === parseInt(pkgId, 10); });
    if (!master) return;

    var tbody = document.getElementById('rr-pkg-tbody');
    var emptyRow = document.getElementById('rr-pkg-empty');
    if (emptyRow) emptyRow.remove();

    var idx = rrPkgRowIdx++;
    var effQty = Math.max(1, parseInt(qty || 1, 10));
    // Always lock unit price & type to Master Breakdown (non-editable in Room Rate create/edit)
    var effAmt = parseFloat(master.default_amount || 0);
    var effPct = parseInt(master.is_percentage || 0, 10) === 1 ? 1 : 0;
    var dispAmt = effPct === 1 ? (effAmt + '%') : rrFmtRp(effAmt);

    var tr = document.createElement('tr');
    tr.className = 'rr-pkg-row hover:bg-slate-50/70';
    tr.innerHTML = ''
        + '<td class="px-2.5 py-1.5">'
        +   '<input type="hidden" name="packages[' + idx + '][package_breakdown_id]" value="' + master.id + '">'
        +   '<div class="font-bold text-slate-800"><span class="font-mono text-[10px] text-blue-700 mr-1">[' + master.code + ']</span>' + master.name + '</div>'
        +   '<div class="text-[9.5px] text-slate-400">' + (master.coa_code ? ('COA ' + master.coa_code + ' — ' + (master.coa_name || '')) : 'Auto USALI COA') + '</div>'
        + '</td>'
        + '<td class="px-2 py-1.5 text-center">'
        +   '<input type="number" name="packages[' + idx + '][qty]" value="' + effQty + '" min="1" max="50" oninput="rrRecalcPackages()" '
        +          'class="rr-pkg-qty w-14 px-1.5 py-1 text-center border border-slate-200 rounded-lg bg-white font-bold">'
        + '</td>'
        + '<td class="px-2 py-1.5 text-right">'
        +   '<input type="hidden" name="packages[' + idx + '][amount]" class="rr-pkg-amt" value="' + effAmt + '">'
        +   '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 border border-slate-200/80 font-mono font-bold text-slate-600 cursor-not-allowed select-none" title="' + (rrIsId ? 'Harga dikunci mengikuti Master Breakdown' : 'Price locked to Master Breakdown') + '">'
        +     '<i class="cil-lock-locked text-[9px] text-slate-400"></i>' + dispAmt
        +   '</span>'
        + '</td>'
        + '<td class="px-2 py-1.5 text-center">'
        +   '<input type="hidden" name="packages[' + idx + '][is_percentage]" class="rr-pkg-pct" value="' + effPct + '">'
        +   '<span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-500 font-bold text-[10px]">' + (effPct === 1 ? '%' : 'Rp') + '</span>'
        + '</td>'
        + '<td class="px-2.5 py-1.5 text-right font-mono font-bold text-amber-800 rr-pkg-sub">Rp 0</td>'
        + '<td class="px-1.5 py-1.5 text-center">'
        +   '<button type="button" onclick="rrRemovePackageRow(this)" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50"><i class="cil-trash text-xs"></i></button>'
        + '</td>';

    tbody.appendChild(tr);
    rrRecalcPackages();
}

function rrAddSelectedPackage() {
    var picker = document.getElementById('rr-pkg-picker');
    if (!picker || !picker.value) return;
    rrAppendPackageRow(picker.value, 1, null, null);
    picker.value = '';
}

function rrRemovePackageRow(btn) {
    var tr = btn.closest('tr.rr-pkg-row');
    if (tr) tr.remove();
    var tbody = document.getElementById('rr-pkg-tbody');
    if (tbody && tbody.querySelectorAll('.rr-pkg-row').length === 0) {
        rrClearPackageRows();
    }
    rrRecalcPackages();
}

function rrCalcPkgTotalForRate(baseRate) {
    var total = 0;
    document.querySelectorAll('#rr-pkg-tbody .rr-pkg-row').forEach(function(tr) {
        var qty   = Math.max(1, parseInt(tr.querySelector('.rr-pkg-qty')?.value || 1, 10));
        var amt   = Math.max(0, parseFloat(tr.querySelector('.rr-pkg-amt')?.value || 0));
        var isPct = parseInt(tr.querySelector('.rr-pkg-pct')?.value || 0, 10) === 1;
        total += isPct ? (baseRate * (amt / 100) * qty) : (amt * qty);
    });
    return total;
}

function rrRecalcPackages() {
    var rtRows = Array.from(document.querySelectorAll('#rr-rt-tbody .rr-rt-row'));
    var minRate = null;
    var hasOverflow = false;

    rtRows.forEach(function(tr) {
        var wd = Math.max(0, parseFloat(tr.querySelector('.rr-rt-wd')?.value || 0));
        if (minRate === null || wd < minRate) minRate = wd;
        var pkgForRow = rrCalcPkgTotalForRate(wd);
        var net = wd - pkgForRow;
        if (wd > 0 && pkgForRow > wd) hasOverflow = true;
        var netEl = tr.querySelector('.rr-rt-net');
        if (netEl) {
            netEl.textContent = rrFmtRp(Math.max(0, net));
            netEl.className = 'px-2.5 py-1.5 text-right font-mono font-bold whitespace-nowrap rr-rt-net ' + (net < 0 ? 'text-rose-600' : 'text-emerald-700');
        }
    });

    var refRate = minRate !== null ? minRate : 0;
    var totalPkg = 0;
    document.querySelectorAll('#rr-pkg-tbody .rr-pkg-row').forEach(function(tr) {
        var qty   = Math.max(1, parseInt(tr.querySelector('.rr-pkg-qty')?.value || 1, 10));
        var amt   = Math.max(0, parseFloat(tr.querySelector('.rr-pkg-amt')?.value || 0));
        var isPct = parseInt(tr.querySelector('.rr-pkg-pct')?.value || 0, 10) === 1;
        var lineAmt = isPct ? (refRate * (amt / 100) * qty) : (amt * qty);
        totalPkg += lineAmt;
        var subEl = tr.querySelector('.rr-pkg-sub');
        if (subEl) subEl.textContent = isPct ? (amt * qty + '% (' + rrFmtRp(lineAmt) + ')') : rrFmtRp(lineAmt);
    });

    var netRoom = refRate - totalPkg;
    document.getElementById('rr-sum-rate').textContent = rrFmtRp(refRate);
    document.getElementById('rr-sum-pkg').textContent  = rrFmtRp(totalPkg);
    var netEl = document.getElementById('rr-sum-net');
    netEl.textContent = rrFmtRp(Math.max(0, netRoom));
    netEl.className = 'font-mono font-black ' + (netRoom < 0 ? 'text-rose-600' : 'text-emerald-700');

    var warnEl = document.getElementById('rr-pkg-warn');
    if (warnEl) warnEl.classList.toggle('hidden', !hasOverflow);
}

// Track manual weekend edit so weekday auto-copy doesn't overwrite user's custom weekend rate
document.addEventListener('input', function(e) {
    if (e.target && e.target.classList && e.target.classList.contains('rr-rt-we')) {
        e.target.dataset.touched = '1';
    }
});

function syncRoomRateTaxBoxes() {
    var tax  = document.getElementById('rr-taxable');
    var svc  = document.getElementById('rr-serviceable');
    var incl = document.getElementById('rr-nett');
    var wrap = document.getElementById('rr-nett-wrap');
    if (!tax || !svc || !incl || !wrap) return;
    var hasAny = tax.checked || svc.checked;
    incl.disabled = !hasAny;
    wrap.classList.toggle('opacity-50', !hasAny);
}

function openRoomRateModal(r) {
    var form = document.getElementById('rr-form');
    if (!form) return;
    form.reset();
    rrClearRoomTypeRows();
    rrClearPackageRows();

    if (r && r.id) {
        form.action = '<?= base_url('setup/room-rate/update') ?>/' + r.id;
        document.getElementById('rr-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_room_rate'), 'js') ?>';
        document.getElementById('rr-code').value           = r.code || '';
        document.getElementById('rr-name').value           = r.name || '';
        document.getElementById('rr-rp').value             = r.rate_plan_id || '';
        document.getElementById('rr-season').value         = r.season_type || 'regular';
        document.getElementById('rr-from').value           = r.valid_from || '';
        document.getElementById('rr-to').value             = r.valid_to || '';
        document.getElementById('rr-active').value         = parseInt(r.is_active) === 1 ? '1' : '0';
        var rTax = (r.is_taxable !== undefined && r.is_taxable !== null) ? parseInt(r.is_taxable, 10) === 1 : true;
        var rSvc = (r.is_serviceable !== undefined && r.is_serviceable !== null) ? parseInt(r.is_serviceable, 10) === 1 : rTax;
        document.getElementById('rr-taxable').checked      = rTax;
        document.getElementById('rr-serviceable').checked  = rSvc;
        document.getElementById('rr-nett').checked         = parseInt(r.is_tax_inclusive || 0) === 1;
        document.getElementById('rr-coa').value            = r.coa_id || '';
        document.getElementById('rr-notes').value          = r.notes || '';

        if (Array.isArray(r.room_type_prices) && r.room_type_prices.length > 0) {
            r.room_type_prices.forEach(function(tp) {
                rrAppendRoomTypeRow(tp.room_type_id, tp.weekday_rate, tp.weekend_rate, tp.extra_bed_rate);
            });
            document.querySelectorAll('#rr-rt-tbody .rr-rt-we').forEach(function(el) { el.dataset.touched = '1'; });
        } else if (r.room_type_id) {
            rrAppendRoomTypeRow(r.room_type_id, r.weekday_rate, r.weekend_rate, r.extra_bed_rate);
            document.querySelectorAll('#rr-rt-tbody .rr-rt-we').forEach(function(el) { el.dataset.touched = '1'; });
        }

        if (Array.isArray(r.packages) && r.packages.length > 0) {
            r.packages.forEach(function(pk) {
                rrAppendPackageRow(pk.package_breakdown_id, pk.qty || 1, pk.amount, pk.is_percentage);
            });
        }
    } else {
        form.action = '<?= base_url('setup/room-rate/store') ?>';
        document.getElementById('rr-modal-title').innerHTML = '<i class="cil-money mr-1.5"></i><?= esc(ld('App.add_room_rate'), 'js') ?>';
        document.getElementById('rr-season').value         = 'regular';
        document.getElementById('rr-active').value         = '1';
        document.getElementById('rr-taxable').checked      = true;
        document.getElementById('rr-serviceable').checked  = true;
        document.getElementById('rr-nett').checked         = pmsGlobalTaxIncl;
        document.getElementById('rr-coa').value            = '';
    }

    syncRoomRateTaxBoxes();
    rrRecalcPackages();
    pmsOpenModal('modal-room-rate');
}

(function() {
    var m = document.getElementById('modal-room-rate');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-room-rate'); };
})();
</script>
<?= $this->endSection() ?>
