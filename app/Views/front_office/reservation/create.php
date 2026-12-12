<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-calendar-check mr-2"></i> <?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <a href="<?= base_url('front-office/reservation?tab=list') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-arrow-left"></i> <?= ld('App.back') ?>
    </a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<form id="form-reservation" method="post" action="<?= base_url('front-office/reservation/store') ?>" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <?= csrf_field() ?>

    <!-- Left 2 Columns -->
    <div class="lg:col-span-2 space-y-4">
        <!-- 1. Guest & Group Info -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3.5 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="font-bold text-slate-800 text-sm"><i class="cil-user mr-1.5 text-pms-primary"></i>1. <?= ld('App.guest_name') ?></h3>
                <button type="button" onclick="pmsOpenModal('modal-quick-guest')"
                        class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] flex items-center gap-1">
                    <i class="cil-user-plus"></i> <?= ld('App.quick_register_guest') ?>
                </button>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_name') ?> <span class="text-rose-500">*</span></label>
                <input type="hidden" name="guest_id" id="res-guest-id" value="">

                <!-- Selected Guest Chip -->
                <div id="res-guest-selected" class="hidden items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-blue-50/70 border border-blue-200">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-pms-primary text-white flex items-center justify-center font-black text-xs shrink-0" id="res-guest-avatar">G</div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 truncate flex items-center gap-1.5" id="res-guest-sel-name"></div>
                            <div class="text-[11px] text-slate-500 truncate" id="res-guest-sel-meta"></div>
                        </div>
                    </div>
                    <button type="button" onclick="clearResGuest()"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 text-[11px] font-bold shrink-0">
                        <i class="cil-x mr-0.5"></i> <?= ld('App.guest_selected_change') ?>
                    </button>
                </div>

                <!-- Live Search Input + Results Dropdown -->
                <div id="res-guest-search-wrap" class="relative">
                    <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="res-guest-search-input" autocomplete="off"
                           placeholder="<?= esc(ld('App.guest_search_placeholder')) ?>"
                           onfocus="resGuestSearchNow()"
                           oninput="resGuestSearchDebounced()"
                           class="w-full pl-9 pr-3 py-2.5 border border-slate-200 rounded-xl bg-white text-xs focus:outline-none focus:border-pms-primary focus:ring-2 focus:ring-pms-primary/15">
                    <div id="res-guest-results"
                         class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-64 overflow-y-auto divide-y divide-slate-100">
                    </div>
                </div>
            </div>

            <!-- Blacklist Warning Box -->
            <div id="guest-blacklist-warning" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs flex items-start gap-2">
                <i class="cil-ban text-base text-rose-600 mt-0.5"></i>
                <div>
                    <div class="font-bold"><?= ld('App.guest_blacklist_alert') ?></div>
                    <div id="guest-blacklist-reason" class="text-[11px] text-rose-700 mt-0.5"></div>
                </div>
            </div>

            <!-- Group Booking Toggle -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                    <input type="checkbox" name="is_group" id="res-is-group" value="1" <?= ! empty($is_group) ? 'checked' : '' ?> onchange="toggleGroupFields()"
                           class="w-4 h-4 rounded accent-indigo-600">
                    <span><?= ld('App.group_booking_toggle') ?></span>
                </label>
                <div id="res-group-fields" class="<?= ! empty($is_group) ? 'grid' : 'hidden' ?> grid-cols-1 gap-3 pt-1">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1"><?= ld('App.group_name') ?></label>
                        <input type="text" name="group_name" placeholder="Rombongan Raker Kemenkes"
                               class="w-full px-3 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Stay Dates, Source & Company -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3.5 text-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5">
                <i class="cil-calendar mr-1.5 text-pms-primary"></i>2. <?= ld('App.stay_dates') ?> &amp; <?= ld('App.booking_source') ?>
            </h3>

            <?php
            $resDefaultCi = ! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d');
            $resDefaultCo = date('Y-m-d', strtotime($resDefaultCi . ' +1 day'));
            ?>
            <!-- Row 1: Check-In, Check-Out, Booking Source -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_in_date') ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="check_in_date" id="res-ci" value="<?= esc($resDefaultCi) ?>" required onchange="onResDatesChange()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_out_date') ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="check_out_date" id="res-co" value="<?= esc($resDefaultCo) ?>" required onchange="onResDatesChange()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.booking_source') ?> <span class="text-rose-500">*</span></label>
                    <select name="source" id="res-source" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= esc(ld('App.select_booking_source')) ?></option>
                        <?php $oldSrc = (string) old('source', ''); ?>
                        <?php foreach ($booking_sources ?? [] as $src): ?>
                            <option value="<?= esc($src) ?>" <?= $oldSrc === $src ? 'selected' : '' ?>><?= esc($src) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Row 2: Company Name & Branch -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="font-bold text-slate-600 mb-0 truncate"><?= ld('App.company_name') ?></label>
                        <div class="inline-flex items-center gap-2 shrink-0">
                            <button type="button" onclick="openQuickCompanyModal()"
                                    class="text-[11px] font-bold text-pms-primary hover:underline whitespace-nowrap">
                                + <?= ld('App.fo_add_company') ?>
                            </button>
                            <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                               title="<?= esc(ld('App.fo_company_manage_link')) ?>"
                               class="text-[10px] font-bold text-slate-400 hover:text-pms-primary">
                                <i class="cil-external-link"></i>
                            </a>
                        </div>
                    </div>
                    <input type="hidden" name="fo_company_id" id="res-company-id" value="">
                    <input type="hidden" name="company_name" id="res-company-name" value="">

                    <div id="res-company-selected" class="hidden items-center justify-between gap-2 px-3 py-1.5 border border-sky-200 bg-sky-50/70 rounded-xl">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 truncate" id="res-company-sel-name"></div>
                            <div class="text-[10px] text-slate-500 truncate" id="res-company-sel-meta"></div>
                        </div>
                        <button type="button" onclick="clearResCompany()"
                                class="text-[10px] font-bold text-rose-600 hover:underline shrink-0">
                            <i class="cil-x"></i>
                        </button>
                    </div>

                    <div id="res-company-search-wrap" class="relative">
                        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="res-company-search-input" autocomplete="off"
                               placeholder="<?= esc(ld('App.fo_company_search_placeholder')) ?>"
                               onfocus="resCompanySearchNow()"
                               oninput="resCompanySearchDebounced()"
                               class="w-full pl-8 pr-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <div id="res-company-results"
                             class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-64 overflow-y-auto divide-y divide-slate-100">
                        </div>
                    </div>
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= ! empty($b['is_main']) ? 'selected' : '' ?>>
                                <?= esc($b['code'] . ' — ' . $b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- 3. Rooms & Rates (From Master Tarif -> Tarif Kamar) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3.5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <h3 class="font-bold text-slate-800 text-sm">
                    <i class="cil-bed mr-1.5 text-pms-primary"></i>3. <?= ld('App.rooms_booked') ?>
                </h3>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="openRoomPickerModal()"
                            class="px-3 py-1.5 rounded-lg pms-gradient text-white shadow-sm hover:opacity-95 font-bold text-[11px] flex items-center gap-1.5">
                        <i class="cil-grid"></i> <?= ld('App.res_open_room_picker') ?>
                    </button>
                    <button type="button" onclick="addResRoomRow()"
                            class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] flex items-center gap-1">
                        <i class="cil-plus"></i> <?= ld('App.add_room_row') ?>
                    </button>
                </div>
            </div>

            <div id="res-rooms-container" class="space-y-3"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.discount_amount') ?></label>
                    <input type="number" name="discount_amount" id="res-discount" min="0" step="5000" value="0" oninput="recalcReservation()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.checkin_remark_label') ?></label>
                    <input type="text" name="checkin_remark" placeholder="Early CI, Extra Pillow, VIP handling..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.cashier_remark_label') ?></label>
                    <input type="text" name="cashier_remark" placeholder="Pay by Company, Deposit transfer..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.special_requests') ?></label>
                    <input type="text" name="special_requests" placeholder="Non-smoking, High floor, Late arrival..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Live Summary -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 sticky top-4 space-y-4 text-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-1.5">
                <i class="cil-calculator text-pms-primary"></i> <?= ld('App.res_summary') ?>
            </h3>

            <div class="space-y-2.5 text-slate-600">
                <div class="flex justify-between">
                    <span><?= ld('App.stay_dates') ?></span>
                    <b id="sum-nights" class="text-slate-800">1 <?= ld('App.nights_unit') ?></b>
                </div>
                <div class="flex justify-between">
                    <span><?= ld('App.rooms_booked') ?></span>
                    <b id="sum-rooms" class="text-slate-800">1 <?= ld('App.rooms_unit') ?></b>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-100">
                    <span><?= ld('App.room_subtotal') ?></span>
                    <b id="sum-subtotal" class="text-slate-800">Rp 0</b>
                </div>
                <div id="sum-tax-row" class="hidden justify-between">
                    <span><?= ld('App.tax_and_service') ?></span>
                    <b id="sum-tax" class="text-slate-800">Rp 0</b>
                </div>
                <div id="sum-nett-note" class="hidden text-[11px] text-emerald-700 font-semibold text-right">
                    <i class="cil-check-circle mr-0.5"></i><?= ld('App.tax_included_badge') ?>
                </div>
                <div class="flex justify-between text-rose-600">
                    <span><?= ld('App.discount_amount') ?></span>
                    <b id="sum-discount">- Rp 0</b>
                </div>
                <div class="flex justify-between pt-3 border-t border-slate-200 text-sm font-bold text-slate-900">
                    <span><?= ld('App.grand_total') ?></span>
                    <span id="sum-total" class="text-pms-primary">Rp 0</span>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-pms-primary text-white font-bold text-xs hover:opacity-90 flex items-center justify-center gap-1.5 shadow-sm">
                <i class="cil-check"></i> <?= ld('App.save_reservation') ?>
            </button>
        </div>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Quick Register Guest -->
<div id="modal-quick-guest" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-user-plus mr-1.5"></i><?= ld('App.quick_register_guest') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-quick-guest')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="form-quick-guest" onsubmit="submitQuickGuest(event)" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_title') ?></label>
                    <select name="title" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Mr">Mr.</option>
                        <option value="Mrs">Mrs.</option>
                        <option value="Ms">Ms.</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.first_name') ?>*</label>
                    <input type="text" name="first_name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.last_name') ?></label>
                    <input type="text" name="last_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.phone') ?>*</label>
                    <input type="text" name="phone" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.email') ?></label>
                    <input type="email" name="email" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_type_short') ?></label>
                    <select name="guest_type_id" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($guest_types ?? [] as $gt): ?>
                            <option value="<?= (int) $gt['id'] ?>"><?= esc($gt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.id_type') ?></label>
                    <select name="id_type" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="KTP">KTP</option>
                        <option value="Passport">Passport</option>
                        <option value="SIM">SIM</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.id_number') ?></label>
                    <input type="text" name="id_number" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>
            <div id="qg-error" class="hidden p-2 rounded-lg bg-rose-50 text-rose-700 text-[11px] font-bold"></div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-quick-guest')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" id="btn-qg-save" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Quick Register Company -->
<div id="modal-quick-company" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-building mr-1.5 text-pms-primary"></i><?= esc(ld('App.fo_add_company')) ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-quick-company')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="form-quick-company" onsubmit="submitQuickCompany(event)" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.company_name')) ?> *</label>
                    <input type="text" name="name" id="qc-name" required placeholder="PT / Instansi / Travel..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_segment')) ?></label>
                    <select name="segment" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach (\App\Models\FoCompanyModel::SEGMENTS as $seg): ?>
                            <option value="<?= esc($seg) ?>"><?= esc($seg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_pic')) ?></label>
                    <input type="text" name="contact_person" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.phone')) ?></label>
                    <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.city')) ?></label>
                    <input type="text" name="city" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div id="qc-error" class="hidden p-2 rounded-lg bg-rose-50 text-rose-700 text-[11px] font-bold"></div>
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                   class="text-[11px] font-bold text-slate-500 hover:text-pms-primary inline-flex items-center gap-1">
                    <i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link')) ?>
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pmsCloseModal('modal-quick-company')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                    <button type="submit" id="btn-qc-save" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.save') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Room Types Availability & Physical Room Picker -->
<div id="modal-room-picker" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl mx-2 overflow-hidden flex flex-col max-h-[88vh]">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <div>
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                    <i class="cil-grid text-pms-primary"></i>
                    <span><?= ld('App.res_room_picker_title') ?></span>
                    <span id="rp-dates-badge" class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-mono font-bold"></span>
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5"><?= ld('App.res_room_picker_subtitle') ?></p>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-room-picker')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x text-base"></i>
            </button>
        </div>

        <!-- Legend Bar -->
        <div class="px-5 py-2 bg-slate-50/60 border-b border-slate-100 flex flex-wrap items-center gap-3 text-[10px] font-bold text-slate-600">
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> <?= ld('App.res_legend_vr') ?></span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-400"></span> <?= ld('App.res_legend_hk') ?></span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span> <?= ld('App.res_legend_booked') ?></span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> <?= ld('App.res_legend_ooo') ?></span>
        </div>

        <!-- Table Body -->
        <div class="overflow-auto flex-1">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 z-10">
                    <tr class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                        <th class="px-4 py-2.5 w-48"><?= ld('App.room_type') ?></th>
                        <th class="px-4 py-2.5 w-36"><?= ld('App.res_col_availability') ?></th>
                        <th class="px-4 py-2.5"><?= ld('App.res_col_room_list_status') ?></th>
                        <th class="px-4 py-2.5 w-28 text-right"><?= ld('App.actions') ?></th>
                    </tr>
                </thead>
                <tbody id="rp-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        <!-- Footer Bar -->
        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs font-bold text-slate-600">
                <span id="rp-selected-count" class="px-2 py-0.5 rounded-full bg-pms-primary/10 text-pms-primary font-black">0</span>
                <span class="ml-1"><?= ld('App.res_picker_selected_count') ?></span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="pmsCloseModal('modal-room-picker')"
                        class="px-4 py-2 rounded-xl bg-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-300">
                    <?= ld('App.cancel') ?>
                </button>
                <button type="button" id="btn-rp-apply" onclick="applyPickedRooms()"
                        class="px-5 py-2 rounded-xl pms-gradient text-white font-bold text-xs shadow hover:opacity-95 disabled:opacity-50">
                    <i class="cil-check-circle mr-1"></i> <?= ld('App.res_picker_add_selected') ?>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.pmsRoomTypes = <?= json_encode($room_types ?? []) ?>;
window.pmsRoomRates = <?= json_encode($room_rates ?? []) ?>;
window.pmsTaxItems  = <?= json_encode($tax_items ?? []) ?>;
window.pmsAvailMap  = <?= json_encode($availability_map ?? []) ?>;
window.pmsTodayStr  = <?= json_encode(! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d')) ?>;
window.pmsResRowIdx = 0;
window.pmsHasOverbook = false;
window.pmsOverbookBypass = false;

window.pmsAvailI18n = {
    soldOut: <?= json_encode(ld('App.avail_sold_out')) ?>,
    noPhysical: <?= json_encode(ld('App.avail_no_physical_room')) ?>,
    soldOutMsg: <?= json_encode(ld('App.avail_sold_out_msg')) ?>,
    exceedsMsg: <?= json_encode(ld('App.avail_exceeds_msg')) ?>,
    okMsg: <?= json_encode(ld('App.avail_ok_msg')) ?>,
    noVrToday: <?= json_encode(ld('App.avail_no_vr_today_msg')) ?>,
    vrTag: <?= json_encode(ld('App.avail_vr_ready_tag')) ?>,
    leftTag: <?= json_encode(ld('App.avail_left_tag')) ?>,
    overbookTitle: <?= json_encode(ld('App.avail_overbook_confirm_title')) ?>,
    overbookText: <?= json_encode(ld('App.avail_overbook_confirm_text')) ?>,
    overbookYes: <?= json_encode(ld('App.avail_yes_overbook')) ?>
};

function fmtTpl(tpl, vars) {
    var s = String(tpl || '');
    Object.keys(vars || {}).forEach(function(k) {
        s = s.replace(new RegExp('\\{' + k + '\\}', 'g'), vars[k]);
    });
    return s;
}

function buildRoomTypeOptionsHtml(selectedVal) {
    var ci = document.getElementById('res-ci')?.value || window.pmsTodayStr;
    var isToday = (ci <= window.pmsTodayStr);
    var opts = '<option value=""><?= esc(ld('App.select_room_type'), 'js') ?></option>';
    (window.pmsRoomTypes || []).forEach(function(rt) {
        var av = (window.pmsAvailMap || {})[rt.id];
        var suffix = '';
        if (av) {
            if (parseInt(av.total_rooms || 0, 10) <= 0) {
                suffix = ' — [' + window.pmsAvailI18n.soldOut + ' / 0]';
            } else if (parseInt(av.available || 0, 10) <= 0) {
                suffix = ' — [' + window.pmsAvailI18n.soldOut + ' 0/' + av.total_rooms + ']';
            } else {
                suffix = ' (' + fmtTpl(window.pmsAvailI18n.leftTag, { avail: av.available, total: av.total_rooms });
                if (isToday) {
                    suffix += ' • ' + fmtTpl(window.pmsAvailI18n.vrTag, { vr: av.vr_ready || 0 });
                }
                suffix += ')';
            }
        }
        var sel = (String(rt.id) === String(selectedVal || '')) ? ' selected' : '';
        opts += '<option value="' + rt.id + '"' + sel + '>' + escHtml(rt.code + ' — ' + rt.name + suffix) + '</option>';
    });
    return opts;
}

function refreshAllRoomTypeDropdowns() {
    document.querySelectorAll('#res-rooms-container .rr-type').forEach(function(sel) {
        var cur = sel.value;
        sel.innerHTML = buildRoomTypeOptionsHtml(cur);
    });
    updateAvailabilityBanners();
}

function updateAvailabilityBanners() {
    var ci = document.getElementById('res-ci')?.value || window.pmsTodayStr;
    var isToday = (ci <= window.pmsTodayStr);

    // Sum requested qty per room_type_id across all rows
    var reqByType = {};
    document.querySelectorAll('#res-rooms-container .res-room-row').forEach(function(row) {
        var tid = row.querySelector('.rr-type')?.value || '';
        var qty = Math.max(1, parseInt(row.querySelector('.rr-qty')?.value || '1', 10));
        if (tid) reqByType[tid] = (reqByType[tid] || 0) + qty;
    });

    var anyOverbook = false;
    document.querySelectorAll('#res-rooms-container .res-room-row').forEach(function(row) {
        var tid = row.querySelector('.rr-type')?.value || '';
        var banner = row.querySelector('.rr-avail-banner');
        if (!banner) return;
        if (!tid) {
            banner.className = 'rr-avail-banner hidden';
            banner.innerHTML = '';
            return;
        }
        var av = (window.pmsAvailMap || {})[tid];
        if (!av) {
            banner.className = 'rr-avail-banner hidden';
            return;
        }
        var total = parseInt(av.total_rooms || 0, 10);
        var avail = parseInt(av.available || 0, 10);
        var vr    = parseInt(av.vr_ready || 0, 10);
        var vcvd  = parseInt(av.vc_vd_rooms || 0, 10);
        var req   = reqByType[tid] || 1;

        if (total <= 0) {
            anyOverbook = true;
            banner.className = 'rr-avail-banner flex items-center gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold';
            banner.innerHTML = '<i class="cil-ban text-sm"></i><span>' + escHtml(window.pmsAvailI18n.noPhysical) + '</span>';
        } else if (avail <= 0) {
            anyOverbook = true;
            banner.className = 'rr-avail-banner flex items-center gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold';
            banner.innerHTML = '<i class="cil-warning text-sm"></i><span>' + escHtml(fmtTpl(window.pmsAvailI18n.soldOutMsg, { total: total })) + '</span>';
        } else if (req > avail) {
            anyOverbook = true;
            banner.className = 'rr-avail-banner flex items-center gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold';
            banner.innerHTML = '<i class="cil-warning text-sm"></i><span>' + escHtml(fmtTpl(window.pmsAvailI18n.exceedsMsg, { req: req, avail: avail, total: total })) + '</span>';
        } else if (isToday && vr < req) {
            var okLine = fmtTpl(window.pmsAvailI18n.okMsg, { avail: avail, total: total });
            var vrLine = fmtTpl(window.pmsAvailI18n.noVrToday, { vcvd: vcvd });
            banner.className = 'rr-avail-banner flex items-start gap-2 px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold';
            banner.innerHTML = '<i class="cil-warning text-sm text-amber-600 mt-0.5"></i><div><div class="font-bold">' + escHtml(okLine) + '</div><div>' + escHtml(vrLine) + '</div></div>';
        } else {
            var msg = fmtTpl(window.pmsAvailI18n.okMsg, { avail: avail, total: total });
            if (isToday) msg += ' (' + fmtTpl(window.pmsAvailI18n.vrTag, { vr: vr }) + ')';
            banner.className = 'rr-avail-banner flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold';
            banner.innerHTML = '<i class="cil-check-circle text-sm"></i><span>' + escHtml(msg) + '</span>';
        }
    });
    window.pmsHasOverbook = anyOverbook;
}

async function onResDatesChange() {
    recalcReservation();
    var ci = document.getElementById('res-ci')?.value || '';
    var co = document.getElementById('res-co')?.value || '';
    if (!ci || !co) return;
    try {
        var resp = await fetch('<?= base_url('front-office/reservation/availability-check') ?>?check_in=' + encodeURIComponent(ci) + '&check_out=' + encodeURIComponent(co), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await resp.json();
        if (data && data.status === 'success' && data.availability) {
            window.pmsAvailMap = data.availability;
            refreshAllRoomTypeDropdowns();
        }
    } catch (e) {}
}

function formatRp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

window.pmsGuestSearchTimer = null;

function escHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function selectResGuest(g) {
    document.getElementById('res-guest-id').value = g.id;
    var nameEl = document.getElementById('res-guest-sel-name');
    var metaEl = document.getElementById('res-guest-sel-meta');
    var avEl   = document.getElementById('res-guest-avatar');

    var badges = '';
    if (parseInt(g.is_vip || 0, 10) === 1) badges += ' <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-black">VIP</span>';
    if (parseInt(g.is_blacklisted || 0, 10) === 1) badges += ' <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black">BLACKLIST</span>';

    nameEl.innerHTML = escHtml(g.full_name) + badges;
    var parts = [g.phone, g.id_number, g.email].filter(Boolean);
    metaEl.textContent = parts.join(' • ') || '-';
    avEl.textContent = (g.full_name || 'G').charAt(0).toUpperCase();

    document.getElementById('res-guest-selected').classList.remove('hidden');
    document.getElementById('res-guest-selected').classList.add('flex');
    document.getElementById('res-guest-search-wrap').classList.add('hidden');
    document.getElementById('res-guest-results').classList.add('hidden');

    var compInp = document.getElementById('res-company-name');
    if (compInp && !compInp.value.trim() && g.company_name) {
        selectResCompany({ id: '', name: g.company_name, segment: '', code: '', contact_person: '', phone: '', city: '' });
    }

    var box = document.getElementById('guest-blacklist-warning');
    var rsn = document.getElementById('guest-blacklist-reason');
    if (box) {
        if (parseInt(g.is_blacklisted || 0, 10) === 1) {
            box.classList.remove('hidden');
            if (rsn) rsn.textContent = g.blacklist_reason || '';
        } else {
            box.classList.add('hidden');
        }
    }
}

function clearResGuest() {
    document.getElementById('res-guest-id').value = '';
    document.getElementById('res-guest-selected').classList.add('hidden');
    document.getElementById('res-guest-selected').classList.remove('flex');
    document.getElementById('res-guest-search-wrap').classList.remove('hidden');
    var box = document.getElementById('guest-blacklist-warning');
    if (box) box.classList.add('hidden');
    var inp = document.getElementById('res-guest-search-input');
    if (inp) { inp.value = ''; inp.focus(); resGuestSearchNow(); }
}

function resGuestSearchDebounced() {
    clearTimeout(window.pmsGuestSearchTimer);
    window.pmsGuestSearchTimer = setTimeout(resGuestSearchNow, 220);
}

async function resGuestSearchNow() {
    var inp = document.getElementById('res-guest-search-input');
    var box = document.getElementById('res-guest-results');
    if (!inp || !box) return;

    var q = inp.value.trim();
    box.classList.remove('hidden');
    box.innerHTML = '<div class="px-3.5 py-2.5 text-[11px] text-slate-400"><?= esc(ld('App.guest_search_loading'), 'js') ?></div>';

    try {
        var resp = await fetch('<?= base_url('front-office/guest/search-ajax') ?>?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await resp.json();
        var list = (data && data.guests) ? data.guests : [];
        if (!list.length) {
            box.innerHTML = '<div class="px-3.5 py-3 text-center text-[11px] text-slate-400"><?= esc(ld('App.guest_search_empty'), 'js') ?></div>';
            return;
        }
        window.pmsLastGuestResults = list;
        box.innerHTML = list.map(function(g, idx) {
            var meta = [g.phone, g.id_number, g.email].filter(Boolean).join(' • ');
            var bVip = parseInt(g.is_vip || 0, 10) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-black ml-1">VIP</span>' : '';
            var bBlk = parseInt(g.is_blacklisted || 0, 10) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black ml-1">BLACKLIST</span>' : '';
            return '<button type="button" onclick="selectResGuest(window.pmsLastGuestResults[' + idx + '])" class="w-full text-left px-3.5 py-2 hover:bg-blue-50/70 transition-colors flex items-center justify-between gap-2">'
                + '<div class="min-w-0"><div class="font-bold text-slate-800 truncate">' + escHtml(g.full_name) + bVip + bBlk + '</div>'
                + '<div class="text-[11px] text-slate-400 truncate">' + escHtml(meta || '-') + '</div></div>'
                + (g.guest_type ? '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold shrink-0">' + escHtml(g.guest_type) + '</span>' : '')
                + '</button>';
        }).join('');
    } catch (e) {
        box.innerHTML = '<div class="px-3.5 py-2.5 text-[11px] text-rose-500"><?= esc(ld('App.server_connect_error'), 'js') ?></div>';
    }
}

document.addEventListener('click', function(ev) {
    var wrap = document.getElementById('res-guest-search-wrap');
    var box  = document.getElementById('res-guest-results');
    if (wrap && box && !wrap.contains(ev.target)) {
        box.classList.add('hidden');
    }
    var cWrap = document.getElementById('res-company-search-wrap');
    var cBox  = document.getElementById('res-company-results');
    if (cWrap && cBox && !cWrap.contains(ev.target)) {
        cBox.classList.add('hidden');
    }
});

var resCompanyTimer = null;
window.pmsLastCompanyResults = [];

function selectResCompany(c) {
    document.getElementById('res-company-id').value   = c.id || '';
    document.getElementById('res-company-name').value = c.name || '';
    var lbl = (c.name || '') + (c.segment ? ' (' + c.segment + ')' : '');
    document.getElementById('res-company-sel-name').textContent = lbl;
    var meta = [c.code, c.contact_person, c.phone, c.city].filter(Boolean).join(' • ');
    document.getElementById('res-company-sel-meta').textContent = meta || '-';
    document.getElementById('res-company-selected').classList.remove('hidden');
    document.getElementById('res-company-selected').classList.add('flex');
    document.getElementById('res-company-search-wrap').classList.add('hidden');
    document.getElementById('res-company-results').classList.add('hidden');
}

function clearResCompany() {
    document.getElementById('res-company-id').value   = '';
    document.getElementById('res-company-name').value = '';
    document.getElementById('res-company-selected').classList.add('hidden');
    document.getElementById('res-company-selected').classList.remove('flex');
    document.getElementById('res-company-search-wrap').classList.remove('hidden');
    var inp = document.getElementById('res-company-search-input');
    if (inp) { inp.value = ''; inp.focus(); resCompanySearchNow(); }
}

function resCompanySearchDebounced() {
    clearTimeout(resCompanyTimer);
    resCompanyTimer = setTimeout(resCompanySearchNow, 220);
}

async function resCompanySearchNow() {
    var inp = document.getElementById('res-company-search-input');
    var box = document.getElementById('res-company-results');
    if (!inp || !box) return;
    var q = inp.value.trim();
    box.classList.remove('hidden');
    box.innerHTML = '<div class="px-3.5 py-2 text-[11px] text-slate-400"><?= esc(ld('App.guest_search_loading'), 'js') ?></div>';
    try {
        var resp = await fetch('<?= base_url('front-office/company/search-ajax') ?>?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await resp.json();
        var list = (data && data.companies) ? data.companies : [];
        window.pmsLastCompanyResults = list;
        if (!list.length) {
            box.innerHTML = '<div class="p-3 text-center space-y-2">'
                + '<div class="text-[11px] text-slate-500"><?= esc(ld('App.fo_company_search_empty'), 'js') ?></div>'
                + '<div class="flex flex-wrap items-center justify-center gap-1.5">'
                + '<button type="button" onclick="openQuickCompanyModal()" class="px-2.5 py-1 rounded-lg bg-pms-primary text-white text-[11px] font-bold">+ <?= esc(ld('App.fo_company_register_new_btn'), 'js') ?></button>'
                + '<a href="<?= base_url('front-office/company?new=1') ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold inline-flex items-center gap-1"><i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link'), 'js') ?></a>'
                + '</div></div>';
            return;
        }
        box.innerHTML = list.map(function(c, idx) {
            var meta = [c.code, c.contact_person, c.phone, c.city].filter(Boolean).join(' • ');
            return '<button type="button" onclick="selectResCompany(window.pmsLastCompanyResults[' + idx + '])" class="w-full text-left px-3 py-2 hover:bg-sky-50/70 transition-colors flex items-center justify-between gap-2">'
                + '<div class="min-w-0"><div class="font-bold text-slate-800 truncate">' + escHtml(c.name) + '</div>'
                + '<div class="text-[10px] text-slate-400 truncate">' + escHtml(meta || '-') + '</div></div>'
                + '<span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold shrink-0">' + escHtml(c.segment || 'Corporate') + '</span>'
                + '</button>';
        }).join('')
        + '<div class="px-3 py-1.5 bg-slate-50 flex items-center justify-between text-[10px]">'
        + '<button type="button" onclick="openQuickCompanyModal()" class="font-bold text-pms-primary hover:underline">+ <?= esc(ld('App.fo_company_register_new_btn'), 'js') ?></button>'
        + '<a href="<?= base_url('front-office/company') ?>" target="_blank" class="font-bold text-slate-500 hover:text-pms-primary inline-flex items-center gap-0.5"><i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link'), 'js') ?></a>'
        + '</div>';
    } catch (e) {
        box.innerHTML = '<div class="px-3 py-2 text-[11px] text-rose-500"><?= esc(ld('App.server_connect_error'), 'js') ?></div>';
    }
}

function openQuickCompanyModal() {
    var searchVal = (document.getElementById('res-company-search-input')?.value || '').trim();
    var nameInp   = document.getElementById('qc-name');
    var err       = document.getElementById('qc-error');
    if (err) err.classList.add('hidden');
    if (nameInp && searchVal) nameInp.value = searchVal;
    pmsOpenModal('modal-quick-company');
}

async function submitQuickCompany(e) {
    e.preventDefault();
    var form = document.getElementById('form-quick-company');
    var err  = document.getElementById('qc-error');
    var btn  = document.getElementById('btn-qc-save');
    if (err) err.classList.add('hidden');
    if (btn) btn.disabled = true;
    try {
        var res = await fetch('<?= base_url('front-office/company/store-ajax') ?>', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await res.json();
        if (data.status === 'success' && data.company) {
            selectResCompany(data.company);
            form.reset();
            pmsCloseModal('modal-quick-company');
        } else if (err) {
            err.textContent = data.message || '<?= esc(ld('App.save_error'), 'js') ?>';
            err.classList.remove('hidden');
        }
    } catch (ex) {
        if (err) {
            err.textContent = '<?= esc(ld('App.server_connect_error'), 'js') ?>';
            err.classList.remove('hidden');
        }
    } finally {
        if (btn) btn.disabled = false;
    }
}

(function() {
    var resForm = document.getElementById('form-reservation');
    if (resForm && !resForm.dataset.guestGuardBound) {
        resForm.dataset.guestGuardBound = '1';
        resForm.addEventListener('submit', function(ev) {
            if (!document.getElementById('res-guest-id').value) {
                ev.preventDefault();
                Swal.fire({ icon: 'warning', title: '<?= esc(ld('App.guest_name'), 'js') ?>', text: '<?= esc(ld('App.guest_search_required_alert'), 'js') ?>' });
                var inp = document.getElementById('res-guest-search-input');
                if (inp) inp.focus();
                return;
            }
            if (window.pmsHasOverbook && !window.pmsOverbookBypass) {
                ev.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: window.pmsAvailI18n.overbookTitle,
                    text: window.pmsAvailI18n.overbookText,
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: window.pmsAvailI18n.overbookYes,
                    cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>'
                }).then(function(res) {
                    if (res.isConfirmed) {
                        window.pmsOverbookBypass = true;
                        resForm.submit();
                    }
                });
            }
        });
    }
})();

function toggleGroupFields() {
    var cb = document.getElementById('res-is-group');
    var box = document.getElementById('res-group-fields');
    if (!cb || !box) return;
    box.classList.toggle('hidden', !cb.checked);
    box.classList.toggle('grid', !!cb.checked);
}

function buildRateOptions(rtId) {
    var globalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
    var rates = (window.pmsRoomRates || []).filter(function(r) {
        return Number(r.room_type_id) === Number(rtId);
    });
    if (!rates.length) {
        return '<option value="">-- <?= esc(ld('App.rate_not_set'), 'js') ?> --</option>';
    }
    return rates.map(function(r) {
        var rTax = (r.is_taxable !== undefined && r.is_taxable !== null) ? parseInt(r.is_taxable, 10) === 1 : true;
        var rSvc = (r.is_serviceable !== undefined && r.is_serviceable !== null) ? parseInt(r.is_serviceable, 10) === 1 : rTax;
        var isNett = (parseInt(r.is_tax_inclusive || 0, 10) === 1 || globalNett);
        var mode = isNett ? 'Nett' : '++';
        var tag = (!rTax && !rSvc) ? 'Non-Tax' : ((rTax && rSvc) ? mode : (rTax ? ('Tax ' + mode) : ('Svc ' + mode)));
        return '<option value="' + r.id + '" data-rp="' + (r.rate_plan_id || '') + '" data-wd="' + r.weekday_rate + '" data-we="' + r.weekend_rate + '" data-tax="' + (rTax ? 1 : 0) + '" data-svc="' + (rSvc ? 1 : 0) + '" data-nett="' + (isNett ? 1 : 0) + '">'
            + r.code + ' — ' + r.name + ' (WD ' + formatRp(r.weekday_rate) + ' / WE ' + formatRp(r.weekend_rate) + ' ' + tag + ')</option>';
    }).join('');
}

function addResRoomRow(preset) {
    var container = document.getElementById('res-rooms-container');
    if (!container) return;
    var idx = window.pmsResRowIdx++;
    var preTypeId   = (preset && preset.room_type_id) ? String(preset.room_type_id) : '';
    var preRoomId   = (preset && preset.room_id) ? String(preset.room_id) : '';
    var preRoomNum  = (preset && preset.room_number) ? String(preset.room_number) : '';

    var rtOptions = buildRoomTypeOptionsHtml(preTypeId);
    var rateOpts  = preTypeId ? buildRateOptions(preTypeId) : '<option value="">-- <?= esc(ld('App.select_room_type'), 'js') ?> --</option>';

    var roomPillHtml = preRoomId
        ? '<div class="rr-picked-pill flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 text-[11px] font-bold">'
          + '<span><i class="cil-bed mr-1"></i><?= esc(ld('App.res_preassigned_room'), 'js') ?>: <strong class="font-mono">#' + escHtml(preRoomNum) + '</strong></span>'
          + '<button type="button" onclick="clearPickedRoomOnRow(this)" class="text-indigo-500 hover:text-rose-600"><i class="cil-x"></i></button>'
          + '</div>'
        : '<div class="rr-picked-pill hidden"></div>';

    var rowHtml = `
    <div class="res-room-row p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5" data-idx="${idx}">
        <input type="hidden" name="rooms[${idx}][room_id]" class="rr-room-id" value="${escHtml(preRoomId)}">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
            <div class="sm:col-span-4">
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.room_type_short')) ?>*</label>
                <select name="rooms[${idx}][room_type_id]" required onchange="onResRoomTypeChange(this)"
                        class="rr-type w-full px-2.5 py-2 border border-slate-200 rounded-lg bg-white">${rtOptions}</select>
            </div>
            <div class="sm:col-span-6">
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.select_room_rate')) ?>*</label>
                <select name="rooms[${idx}][room_rate_id]" onchange="onResRateChange(this)"
                        class="rr-rate w-full px-2.5 py-2 border border-slate-200 rounded-lg bg-white">${rateOpts}</select>
                <input type="hidden" name="rooms[${idx}][rate_plan_id]" class="rr-rp" value="">
            </div>
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <div class="flex-1">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.room_qty')) ?></label>
                    <input type="number" name="rooms[${idx}][qty]" value="1" min="1" max="${preRoomId ? 1 : 50}" ${preRoomId ? 'readonly' : ''} onchange="recalcReservation(); updateAvailabilityBanners();"
                           class="rr-qty w-full px-2 py-2 border border-slate-200 rounded-lg bg-white text-center font-bold">
                </div>
                <button type="button" onclick="removeResRoomRow(this)" class="mt-5 px-2 py-2 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100" title="<?= esc(ld('App.delete')) ?>">
                    <i class="cil-trash"></i>
                </button>
            </div>
        </div>
        ${roomPillHtml}
        <div class="rr-avail-banner hidden"></div>
        <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= esc(ld('App.adults')) ?></label>
                <input type="number" name="rooms[${idx}][adults]" value="2" min="1" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white text-center">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= esc(ld('App.children')) ?></label>
                <input type="number" name="rooms[${idx}][children]" value="0" min="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white text-center">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= esc(ld('App.custom_rate_opt')) ?></label>
                <input type="number" name="rooms[${idx}][custom_price]" min="0" step="5000" placeholder="Otomatis dari Master Tarif" oninput="recalcReservation()"
                       class="rr-custom w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= esc(ld('App.guest_occupant_opt')) ?></label>
                <input type="text" name="rooms[${idx}][guest_names]" placeholder="Nama penghuni..."
                       class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
            </div>
        </div>
    </div>`;

    container.insertAdjacentHTML('beforeend', rowHtml);
    var newRow = container.lastElementChild;
    if (preTypeId && newRow) {
        var rSel = newRow.querySelector('.rr-rate');
        if (rSel) onResRateChange(rSel);
    }
    recalcReservation();
    updateAvailabilityBanners();
}

function clearPickedRoomOnRow(btn) {
    var row = btn.closest('.res-room-row');
    if (!row) return;
    var hid = row.querySelector('.rr-room-id');
    if (hid) hid.value = '';
    var qty = row.querySelector('.rr-qty');
    if (qty) { qty.readOnly = false; qty.max = 50; }
    var pill = row.querySelector('.rr-picked-pill');
    if (pill) { pill.className = 'rr-picked-pill hidden'; pill.innerHTML = ''; }
}

window.pmsPickedRoomsMap = {};

async function openRoomPickerModal() {
    window.pmsPickedRoomsMap = {};
    var ci = document.getElementById('res-ci')?.value || window.pmsTodayStr;
    var co = document.getElementById('res-co')?.value || '';
    var badge = document.getElementById('rp-dates-badge');
    if (badge) badge.textContent = ci + ' → ' + co;

    pmsOpenModal('modal-room-picker');
    renderRoomPickerTable();

    // Refresh live from server so status is guaranteed up-to-the-second
    try {
        var resp = await fetch('<?= base_url('front-office/reservation/availability-check') ?>?check_in=' + encodeURIComponent(ci) + '&check_out=' + encodeURIComponent(co), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await resp.json();
        if (data && data.status === 'success' && data.availability) {
            window.pmsAvailMap = data.availability;
            refreshAllRoomTypeDropdowns();
            renderRoomPickerTable();
        }
    } catch (e) {}
}

function renderRoomPickerTable() {
    var tbody = document.getElementById('rp-table-body');
    if (!tbody) return;
    var ci = document.getElementById('res-ci')?.value || window.pmsTodayStr;
    var isToday = (ci <= window.pmsTodayStr);

    // Track already-picked room_ids inside current form rows
    var alreadyInForm = {};
    document.querySelectorAll('#res-rooms-container .rr-room-id').forEach(function(inp) {
        if (inp.value) alreadyInForm[inp.value] = true;
    });

    var rowsHtml = (window.pmsRoomTypes || []).map(function(rt) {
        var av = (window.pmsAvailMap || {})[rt.id] || { total_rooms: 0, available: 0, vr_ready: 0, booked_rooms: 0, physical_rooms: [] };
        var total = parseInt(av.total_rooms || 0, 10);
        var avail = parseInt(av.available || 0, 10);
        var soldOut = (total <= 0 || avail <= 0);

        var statusBadge = soldOut
            ? '<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black"><?= esc(ld('App.avail_sold_out'), 'js') ?></span>'
            : '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black"><?= esc(ld('App.res_available_badge'), 'js') ?></span>';

        var roomsArr = av.physical_rooms || [];
        var roomsHtml = '';
        if (!roomsArr.length) {
            roomsHtml = '<span class="text-[11px] text-slate-400 italic"><?= esc(ld('App.avail_no_physical_room'), 'js') ?></span>';
        } else {
            roomsHtml = '<div class="flex flex-wrap gap-1.5">' + roomsArr.map(function(rm) {
                var isSelected = !!window.pmsPickedRoomsMap[rm.id];
                var inForm = !!alreadyInForm[String(rm.id)];
                var canClick = !!rm.can_select && !inForm && !soldOut;

                var cls = '';
                var subTag = rm.status_code;
                if (rm.is_ooo) {
                    cls = 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed line-through';
                } else if (rm.is_booked || inForm) {
                    cls = 'bg-rose-50 border-rose-200 text-rose-600 cursor-not-allowed';
                    subTag = '<?= esc(ld('App.res_booked_tag'), 'js') ?>' + (rm.booked_code ? ' (' + rm.booked_code + ')' : '');
                } else if (isSelected) {
                    cls = 'bg-pms-primary border-pms-primary text-white shadow-sm cursor-pointer';
                } else if (canClick) {
                    cls = 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100 cursor-pointer';
                } else {
                    cls = 'bg-sky-50 border-sky-200 text-sky-700 cursor-not-allowed opacity-80';
                }

                var clickAttr = canClick
                    ? 'onclick="togglePickRoom(' + rm.id + ',' + rt.id + ',\'' + escHtml(rm.room_number) + '\')"'
                    : 'disabled';

                return '<button type="button" ' + clickAttr + ' class="px-2.5 py-1.5 rounded-lg border text-[11px] font-bold inline-flex items-center gap-1.5 transition-all ' + cls + '">'
                    + (isSelected ? '<i class="cil-check-alt"></i>' : '<i class="cil-bed opacity-70"></i>')
                    + '<span class="font-mono">#' + escHtml(rm.room_number) + '</span>'
                    + '<span class="px-1 py-0.2 rounded text-[9px] font-black ' + (isSelected ? 'bg-white/20 text-white' : 'bg-white/80 text-slate-700') + '">' + escHtml(subTag) + '</span>'
                    + '</button>';
            }).join('') + '</div>';
        }

        var pickTypeBtn = !soldOut
            ? '<button type="button" onclick="pickRoomTypeOnly(' + rt.id + ')" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 font-bold text-[11px] whitespace-nowrap"><?= esc(ld('App.res_pick_type_btn'), 'js') ?></button>'
            : '<span class="text-[10px] font-bold text-rose-400">—</span>';

        return '<tr class="hover:bg-slate-50/70">'
            + '<td class="px-4 py-3 align-top"><div class="font-bold text-slate-800">' + escHtml(rt.code + ' — ' + rt.name) + '</div></td>'
            + '<td class="px-4 py-3 align-top whitespace-nowrap">' + statusBadge
            + '<div class="text-[11px] text-slate-600 font-bold mt-1">' + fmtTpl(window.pmsAvailI18n.leftTag, { avail: avail, total: total }) + '</div>'
            + (isToday ? '<div class="text-[10px] text-slate-400">' + fmtTpl(window.pmsAvailI18n.vrTag, { vr: av.vr_ready || 0 }) + '</div>' : '')
            + '</td>'
            + '<td class="px-4 py-3 align-top">' + roomsHtml + '</td>'
            + '<td class="px-4 py-3 align-top text-right">' + pickTypeBtn + '</td>'
            + '</tr>';
    }).join('');

    tbody.innerHTML = rowsHtml;
    updatePickedCountUI();
}

function togglePickRoom(roomId, roomTypeId, roomNumber) {
    if (window.pmsPickedRoomsMap[roomId]) {
        delete window.pmsPickedRoomsMap[roomId];
    } else {
        window.pmsPickedRoomsMap[roomId] = { room_id: roomId, room_type_id: roomTypeId, room_number: roomNumber };
    }
    renderRoomPickerTable();
}

function updatePickedCountUI() {
    var cnt = Object.keys(window.pmsPickedRoomsMap || {}).length;
    var el = document.getElementById('rp-selected-count');
    if (el) el.textContent = cnt;
    var btn = document.getElementById('btn-rp-apply');
    if (btn) btn.disabled = (cnt === 0);
}

function removeInitialEmptyRowIfOnlyOne() {
    var rows = document.querySelectorAll('#res-rooms-container .res-room-row');
    if (rows.length === 1) {
        var firstSel = rows[0].querySelector('.rr-type');
        if (firstSel && !firstSel.value) {
            rows[0].remove();
        }
    }
}

function applyPickedRooms() {
    var picked = Object.values(window.pmsPickedRoomsMap || {});
    if (!picked.length) return;
    removeInitialEmptyRowIfOnlyOne();
    picked.forEach(function(item) {
        addResRoomRow({
            room_type_id: item.room_type_id,
            room_id: item.room_id,
            room_number: item.room_number
        });
    });
    window.pmsPickedRoomsMap = {};
    pmsCloseModal('modal-room-picker');
}

function pickRoomTypeOnly(roomTypeId) {
    removeInitialEmptyRowIfOnlyOne();
    addResRoomRow({ room_type_id: roomTypeId });
    pmsCloseModal('modal-room-picker');
}

function removeResRoomRow(btn) {
    var rows = document.querySelectorAll('#res-rooms-container .res-room-row');
    if (rows.length <= 1) return;
    btn.closest('.res-room-row').remove();
    recalcReservation();
    updateAvailabilityBanners();
}

function onResRoomTypeChange(sel) {
    var row = sel.closest('.res-room-row');
    var rateSel = row.querySelector('.rr-rate');
    rateSel.innerHTML = buildRateOptions(sel.value);
    onResRateChange(rateSel);
    // Clear pre-assigned room if user manually changes room type
    var hid = row.querySelector('.rr-room-id');
    if (hid && hid.value) {
        var pillBtn = row.querySelector('.rr-picked-pill button');
        if (pillBtn) clearPickedRoomOnRow(pillBtn);
    }
    updateAvailabilityBanners();
}

function onResRateChange(rateSel) {
    var row = rateSel.closest('.res-room-row');
    var opt = rateSel.options[rateSel.selectedIndex];
    var rpInp = row.querySelector('.rr-rp');
    if (rpInp) rpInp.value = (opt && opt.dataset.rp) ? opt.dataset.rp : '';
    recalcReservation();
}

function computeNightsBreakdown(ciStr, coStr) {
    var start = new Date(ciStr + 'T00:00:00');
    var end   = new Date(coStr + 'T00:00:00');
    var diff  = Math.round((end - start) / 86400000);
    var nights = diff > 0 ? diff : 1;
    var wd = 0, we = 0;
    for (var i = 0; i < nights; i++) {
        var d = new Date(start.getTime() + i * 86400000);
        var dow = d.getDay(); // 0=Sun, 5=Fri, 6=Sat
        if (dow === 5 || dow === 6) we++; else wd++;
    }
    return { nights: nights, wd: wd, we: we };
}

function simulateTax(baseAmount, applyTax, applySvc) {
    if (applyTax === undefined) applyTax = true;
    if (applySvc === undefined) applySvc = applyTax;
    if (baseAmount <= 0 || (!applyTax && !applySvc)) return 0;
    var running = baseAmount, added = 0;
    (window.pmsTaxItems || []).forEach(function(item) {
        var isSvc = String(item.category || 'TAX').toUpperCase() === 'SERVICE';
        if (isSvc && !applySvc) return;
        if (!isSvc && !applyTax) return;
        var basis = parseInt(item.is_compound || 0) === 1 ? running : baseAmount;
        var amt = item.calculation_type === 'FIXED' ? parseFloat(item.rate) : Math.round(basis * (parseFloat(item.rate) / 100));
        running += amt;
        added   += amt;
    });
    return added;
}

function recalcReservation() {
    var ci = document.getElementById('res-ci')?.value || '';
    var co = document.getElementById('res-co')?.value || '';
    var nb = computeNightsBreakdown(ci, co);

    var totalRooms = 0;
    var taxableSub = 0;
    var nettSub    = 0;
    var tax        = 0;

    document.querySelectorAll('#res-rooms-container .res-room-row').forEach(function(row) {
        var qty = Math.max(1, parseInt(row.querySelector('.rr-qty')?.value || '1', 10));
        var rateSel = row.querySelector('.rr-rate');
        var opt = rateSel ? rateSel.options[rateSel.selectedIndex] : null;
        var customVal = row.querySelector('.rr-custom')?.value;

        totalRooms += qty;

        var roomSub = 0;
        var globalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
        var isTax   = opt && opt.dataset.tax !== undefined ? (opt.dataset.tax === '1') : true;
        var isSvc   = opt && opt.dataset.svc !== undefined ? (opt.dataset.svc === '1') : isTax;
        var isNett  = globalNett || (opt && opt.dataset.nett === '1');

        if (customVal !== '' && !isNaN(parseFloat(customVal))) {
            roomSub = parseFloat(customVal) * nb.nights;
        } else if (opt && opt.dataset.wd) {
            var wdRate = parseFloat(opt.dataset.wd || 0);
            var weRate = parseFloat(opt.dataset.we || wdRate) || wdRate;
            roomSub = (nb.wd * wdRate) + (nb.we * weRate);
        }

        var lineTotalSub = roomSub * qty;
        if (isNett || (!isTax && !isSvc)) {
            nettSub += lineTotalSub;
        } else {
            taxableSub += lineTotalSub;
            tax += simulateTax(lineTotalSub, isTax, isSvc);
        }
    });

    var subtotal = taxableSub + nettSub;
    var discount = Math.max(0, parseFloat(document.getElementById('res-discount')?.value || '0') || 0);
    var total    = Math.max(0, subtotal + tax - discount);

    var elNights = document.getElementById('sum-nights');
    if (elNights) elNights.textContent = nb.nights + ' <?= esc(ld('App.nights_unit'), 'js') ?> (WD:' + nb.wd + ' / WE:' + nb.we + ')';
    var elRooms = document.getElementById('sum-rooms');
    if (elRooms) elRooms.textContent = totalRooms + ' <?= esc(ld('App.rooms_unit'), 'js') ?>';
    var elSub = document.getElementById('sum-subtotal');
    if (elSub) elSub.textContent = formatRp(subtotal);
    var elTaxRow  = document.getElementById('sum-tax-row');
    var elNettRow = document.getElementById('sum-nett-note');
    var elTax     = document.getElementById('sum-tax');
    if (elTax) elTax.textContent = formatRp(tax);
    if (elTaxRow) {
        if (tax > 0) {
            elTaxRow.classList.remove('hidden');
            elTaxRow.classList.add('flex');
        } else {
            elTaxRow.classList.add('hidden');
            elTaxRow.classList.remove('flex');
        }
    }
    if (elNettRow) {
        if (subtotal > 0 && tax <= 0) {
            elNettRow.classList.remove('hidden');
        } else {
            elNettRow.classList.add('hidden');
        }
    }
    var elDisc = document.getElementById('sum-discount');
    if (elDisc) elDisc.textContent = '- ' + formatRp(discount);
    var elTot = document.getElementById('sum-total');
    if (elTot) elTot.textContent = formatRp(total);
}

async function submitQuickGuest(e) {
    e.preventDefault();
    var form = e.target;
    var btn  = document.getElementById('btn-qg-save');
    var err  = document.getElementById('qg-error');
    if (err) err.classList.add('hidden');
    if (btn) btn.disabled = true;

    try {
        var res  = await fetch('<?= base_url('front-office/guest/store-ajax') ?>', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await res.json();
        if (data.status === 'success' && data.guest) {
            selectResGuest({
                id: data.guest.id,
                full_name: ((data.guest.first_name || '') + ' ' + (data.guest.last_name || '')).trim(),
                phone: data.guest.phone || '',
                email: data.guest.email || '',
                id_number: data.guest.id_number || '',
                is_vip: 0,
                is_blacklisted: 0,
                blacklist_reason: ''
            });
            form.reset();
            pmsCloseModal('modal-quick-guest');
        } else if (err) {
            err.textContent = data.message || '<?= esc(ld('App.save_error'), 'js') ?>';
            err.classList.remove('hidden');
        }
    } catch (ex) {
        if (err) {
            err.textContent = '<?= esc(ld('App.server_connect_error'), 'js') ?>';
            err.classList.remove('hidden');
        }
    } finally {
        if (btn) btn.disabled = false;
    }
}

(function() {
    var cont = document.getElementById('res-rooms-container');
    if (cont && cont.children.length === 0) {
        addResRoomRow();
    }
    var m = document.getElementById('modal-quick-guest');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-quick-guest'); };
})();
</script>
<?= $this->endSection() ?>
