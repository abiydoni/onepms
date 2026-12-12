<?= $this->extend('layouts/main') ?>

<?php
$isId = service('request')->getLocale() === 'id';
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-people text-pms-primary"></i>
    <span><?= esc($title) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/group-check-in') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-arrow-left"></i> <?= esc(ld('App.back')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<form id="form-express-group" method="post" action="<?= base_url('front-office/group-booking/store') ?>" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <?= csrf_field() ?>
    <input type="hidden" name="action_mode" id="grp-action-mode" value="reserve">

    <!-- Left 2 Columns -->
    <div class="lg:col-span-2 space-y-4 min-w-0">

        <!-- 1. Identitas Grup, PIC & Tanggal Menginap -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3.5 text-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-1.5">
                <i class="cil-people text-pms-primary"></i>
                1. <?= $isId ? 'Identitas Grup, PIC & Tanggal Menginap' : 'Group Info, PIC & Stay Dates' ?>
            </h3>

            <!-- Row 1: Group Name & Company -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.group_name')) ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="group_name" id="grp-name" value="<?= esc(old('group_name', '')) ?>" required
                           placeholder="<?= $isId ? 'Contoh: Rombongan Raker Kemenkes / Family Gathering' : 'e.g. Corporate Annual Meeting Group' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                </div>
                <div class="min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="font-bold text-slate-600 mb-0 truncate"><?= esc(ld('App.company_name')) ?></label>
                        <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                           class="text-[10px] font-bold text-pms-primary hover:underline shrink-0">
                            <i class="cil-external-link"></i> <?= $isId ? 'Kelola' : 'Manage' ?>
                        </a>
                    </div>
                    <select name="fo_company_id" id="grp-company-id" data-pms-search="1"
                            onchange="window.grpOnCompanySelect(this)"
                            class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <option value="" data-name="" data-contact="" data-phone="" data-email="">— <?= $isId ? 'Pilih Perusahaan / Instansi (Opsional)' : 'Select Company / Organization (Optional)' ?> —</option>
                        <?php $oldCompId = (int) old('fo_company_id', 0); ?>
                        <?php foreach ($fo_companies ?? [] as $fc): ?>
                            <option value="<?= (int) $fc['id'] ?>"
                                    data-name="<?= esc($fc['name']) ?>"
                                    data-contact="<?= esc($fc['contact_person'] ?? '') ?>"
                                    data-phone="<?= esc($fc['phone'] ?? '') ?>"
                                    data-email="<?= esc($fc['email'] ?? '') ?>"
                                    <?= $oldCompId === (int) $fc['id'] ? 'selected' : '' ?>>
                                [<?= esc($fc['code']) ?>] <?= esc($fc['name']) ?><?= ! empty($fc['segment']) ? ' — ' . esc($fc['segment']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="company_name" id="grp-company-name" value="<?= esc(old('company_name', '')) ?>">
                </div>
            </div>

            <!-- Row 2: PIC (Quick inline or pick existing guest) -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-700">
                        <i class="cil-user mr-1 text-pms-primary"></i>
                        <?= $isId ? 'PIC / Penanggung Jawab Grup (ketik langsung atau pilih tamu lama)' : 'Group PIC / Leader (type directly or pick existing guest)' ?>
                    </span>
                    <button type="button" onclick="grpClearPic()" id="grp-pic-clear-btn" class="hidden text-[10px] font-bold text-rose-600 hover:underline">
                        <i class="cil-x"></i> <?= $isId ? 'Reset PIC' : 'Clear PIC' ?>
                    </button>
                </div>
                <input type="hidden" name="guest_id" id="grp-guest-id" value="<?= esc(old('guest_id', '')) ?>">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="relative min-w-0">
                        <input type="text" name="pic_name" id="grp-pic-name" autocomplete="off"
                               value="<?= esc(old('pic_name', '')) ?>"
                               placeholder="<?= $isId ? 'Nama PIC (otomatis jika kosong: anggota 1)' : 'PIC Name (defaults to 1st member)' ?>"
                               oninput="grpSearchGuestDebounced()"
                               onfocus="grpSearchGuestNow()"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-xs">
                        <div id="grp-guest-results"
                             class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-48 overflow-y-auto divide-y divide-slate-100">
                        </div>
                    </div>
                    <div class="min-w-0">
                        <input type="text" name="pic_phone" id="grp-pic-phone" value="<?= esc(old('pic_phone', '')) ?>"
                               placeholder="<?= $isId ? 'No. HP / WhatsApp PIC' : 'PIC Phone / WhatsApp' ?>"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-xs">
                    </div>
                    <div class="min-w-0">
                        <input type="email" name="pic_email" id="grp-pic-email" value="<?= esc(old('pic_email', '')) ?>"
                               placeholder="Email PIC (opsional)"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Row 3: Dates, Source, Branch -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.check_in_date')) ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="check_in_date" id="grp-ci" value="<?= esc(old('check_in_date', $default_ci)) ?>" required
                           onchange="grpOnDatesChange()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.check_out_date')) ?> <span class="text-rose-500">*</span></label>
                    <input type="date" name="check_out_date" id="grp-co" value="<?= esc(old('check_out_date', $default_co)) ?>" required
                           onchange="grpOnDatesChange()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.booking_source')) ?> <span class="text-rose-500">*</span></label>
                    <select name="source" id="grp-source" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php $selSrc = (string) old('source', 'Corporate'); ?>
                        <?php foreach ($booking_sources ?? [] as $src): ?>
                            <option value="<?= esc($src) ?>" <?= $selSrc === $src ? 'selected' : '' ?>><?= esc($src) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.branch')) ?></label>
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

        <!-- 2. Group Member Names Table (Setiap Baris Punya Tombol Select Room -> Modal Room Available) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-1.5">
                        <i class="cil-list text-pms-primary"></i>
                        2. <?= $isId ? 'Daftar Nama Anggota Grup (Group Member Names)' : 'Group Member Names' ?>
                    </h3>
                    <span id="grp-member-count-badge" class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-black text-[10px]">
                        0 <?= $isId ? 'Anggota' : 'Members' ?>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="grpTogglePasteBox()"
                            class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-bold text-[11px] inline-flex items-center gap-1">
                        <i class="cil-clipboard"></i> <?= $isId ? 'Paste Nama' : 'Paste List' ?>
                    </button>
                    <button type="button" onclick="grpAddMemberRows(5)"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[11px]">
                        +5
                    </button>
                    <button type="button" onclick="grpAddMemberRows(1)"
                            class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] inline-flex items-center gap-1">
                        <i class="cil-plus"></i> <?= $isId ? 'Tambah Tamu' : 'Add Guest' ?>
                    </button>
                </div>
            </div>

            <div class="text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-1">
                <span><?= $isId ? 'Klik tombol "Pilih Kamar" pada setiap baris tamu untuk memilih tipe & tarif kamar sesuai kebutuhan. Nomor kamar fisik dipilih nanti saat Check-In.' : 'Click "Select Room" on each guest row to choose room type & rate freely. Physical room numbers are assigned at Check-In.' ?></span>
            </div>

            <!-- Collapsible Quick Paste Helper -->
            <div id="grp-paste-box" class="hidden p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2">
                <div class="text-[11px] font-bold text-indigo-900">
                    <?= $isId ? 'Tempel daftar nama (1 nama per baris atau pisahkan koma) untuk otomatis mengisi tabel:' : 'Paste names (one per line or comma-separated) to auto-fill table rows:' ?>
                </div>
                <textarea id="grp-paste-textarea" rows="3" placeholder="Budi Santoso&#10;Ani Wijaya&#10;Dedi Kurniawan"
                          class="w-full px-3 py-2 border border-indigo-200 rounded-xl bg-white text-xs"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="grpTogglePasteBox()" class="px-3 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">
                        <?= esc(ld('App.cancel')) ?>
                    </button>
                    <button type="button" onclick="grpApplyPasteNames()" class="px-3.5 py-1 rounded-lg bg-indigo-600 text-white font-bold text-[11px] hover:bg-indigo-700">
                        <?= $isId ? 'Masukkan ke Tabel' : 'Fill Table' ?>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                        <tr>
                            <th class="px-2 py-2 w-8 text-center">#</th>
                            <th class="px-2 py-2 min-w-[160px]"><?= $isId ? 'Nama Anggota Grup' : 'Member Name' ?></th>
                            <th class="px-2 py-2 min-w-[190px]"><?= $isId ? 'Tipe & Tarif Kamar' : 'Room Type & Rate' ?></th>
                            <th class="px-1.5 py-2 w-14 text-center"><?= esc(ld('App.adults')) ?></th>
                            <th class="px-1.5 py-2 w-14 text-center"><?= esc(ld('App.children')) ?></th>
                            <th class="px-2 py-2 min-w-[110px]"><?= $isId ? 'Catatan' : 'Notes' ?></th>
                            <th class="px-1.5 py-2 w-9 text-center"></th>
                        </tr>
                    </thead>
                    <tbody id="grp-members-tbody" class="divide-y divide-slate-100">
                        <!-- Initial rows rendered by JS -->
                    </tbody>
                </table>
            </div>

            <!-- Diskon & Catatan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.discount_amount')) ?> (Rp)</label>
                    <input type="number" name="discount_amount" id="grp-discount" min="0" step="10000" value="0" oninput="grpRecalc()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.checkin_remark_label')) ?></label>
                    <input type="text" name="checkin_remark" placeholder="<?= $isId ? 'Welcome drink, kunci bersamaan...' : 'Welcome drink, adjacent rooms...' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.cashier_remark_label')) ?></label>
                    <input type="text" name="cashier_remark" placeholder="<?= $isId ? 'Ditagihkan ke perusahaan / bayar tunai...' : 'Bill to company / pay on CO...' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.special_requests')) ?></label>
                    <input type="text" name="special_requests" placeholder="<?= $isId ? '1 lantai berdekatan, non-smoking...' : 'Same floor, non-smoking...' ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Live Summary & Submit -->
    <div class="lg:col-span-1 min-w-0">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 sticky top-4 space-y-4 text-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-1.5">
                <i class="cil-calculator text-pms-primary"></i>
                <?= $isId ? 'Ringkasan Reservasi Grup' : 'Group Booking Summary' ?>
            </h3>

            <div class="space-y-2 text-slate-600">
                <div class="flex justify-between">
                    <span><?= esc(ld('App.stay_dates')) ?></span>
                    <b id="sum-nights" class="text-slate-800">1 <?= esc(ld('App.nights_unit')) ?></b>
                </div>
                <div class="flex justify-between">
                    <span><?= $isId ? 'Total Kamar Dipesan' : 'Total Rooms Booked' ?></span>
                    <b id="sum-rooms-count" class="text-pms-primary">0 <?= esc(ld('App.rooms_unit')) ?></b>
                </div>
                <div class="flex justify-between">
                    <span><?= $isId ? 'Nama Anggota Terisi' : 'Member Names Entered' ?></span>
                    <b id="sum-members-count" class="text-slate-800">0 <?= $isId ? 'Orang' : 'Pax' ?></b>
                </div>
            </div>

            <div id="sum-breakdown" class="space-y-1.5 py-2.5 border-y border-slate-100 text-[11px] text-slate-600">
                <div class="text-slate-400 italic text-center py-1"><?= $isId ? 'Belum ada kamar dipilih' : 'No rooms selected yet' ?></div>
            </div>

            <div class="space-y-1.5 text-slate-600">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <b id="sum-subtotal" class="font-mono text-slate-800">Rp 0</b>
                </div>
                <div class="flex justify-between">
                    <span><?= $isId ? 'Pajak & Service' : 'Tax & Service' ?></span>
                    <b id="sum-tax" class="font-mono text-slate-800">Rp 0</b>
                </div>
                <div class="flex justify-between">
                    <span><?= esc(ld('App.discount_amount')) ?></span>
                    <b id="sum-discount" class="font-mono text-rose-600">- Rp 0</b>
                </div>
                <div class="flex justify-between items-center pt-2 border-t border-slate-200 text-sm">
                    <span class="font-black text-slate-800">Grand Total</span>
                    <b id="sum-grand" class="font-mono text-base font-black text-pms-primary">Rp 0</b>
                </div>
            </div>

            <!-- Preferred Folio Mode for CO -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                    <?= $isId ? 'Preferensi Folio Saat Check-Out' : 'Default Check-Out Folio Mode' ?>
                </div>
                <label class="flex items-start gap-2 cursor-pointer p-2 rounded-lg bg-white border border-slate-200 has-[:checked]:border-pms-primary has-[:checked]:bg-blue-50/40">
                    <input type="radio" name="preferred_folio_mode" value="group" checked class="mt-0.5 accent-blue-600">
                    <div>
                        <div class="font-bold text-slate-800"><?= $isId ? 'Group Folio (Gabung 1 Tagihan)' : 'Master Group Folio (Combined)' ?></div>
                        <div class="text-[10px] text-slate-500"><?= $isId ? 'Semua kamar jadi 1 tagihan & 1 invoice grup.' : 'All rooms billed under 1 master group invoice.' ?></div>
                    </div>
                </label>
                <label class="flex items-start gap-2 cursor-pointer p-2 rounded-lg bg-white border border-slate-200 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/40">
                    <input type="radio" name="preferred_folio_mode" value="individual" class="mt-0.5 accent-indigo-600">
                    <div>
                        <div class="font-bold text-slate-800"><?= $isId ? 'Folio Sendiri-Sendiri (Per Kamar)' : 'Individual Folio (Per Room)' ?></div>
                        <div class="text-[10px] text-slate-500"><?= $isId ? 'Masing-masing kamar bayar & cetak invoice sendiri.' : 'Each room settles and prints its own invoice.' ?></div>
                    </div>
                </label>
                <div class="text-[10px] text-slate-400 italic">
                    * <?= $isId ? 'Tetap bisa diubah sewaktu-waktu saat proses CO.' : 'Can still be switched anytime during Check-Out.' ?>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="space-y-2 pt-1">
                <button type="button" onclick="grpSubmit('reserve')"
                        class="w-full py-2.5 px-4 rounded-xl pms-gradient text-white font-black text-xs shadow hover:opacity-95 transition-all flex items-center justify-center gap-1.5">
                    <i class="cil-calendar-check text-sm"></i>
                    <?= $isId ? 'Simpan Reservasi Grup' : 'Save Group Reservation' ?>
                </button>
                <button type="button" onclick="grpSubmit('save_and_ci')"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5">
                    <i class="cil-door text-sm"></i>
                    <?= $isId ? 'Simpan & Lanjut Pilih Kamar untuk CI' : 'Save & Pick Rooms to Check-In' ?>
                </button>
            </div>
        </div>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal Room Available (Per Guest Row Picker) -->
<div id="modal-room-available" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-blue-50/70 shrink-0">
            <div>
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-1.5">
                    <i class="cil-bed text-pms-primary"></i>
                    <span id="modal-avail-title"><?= $isId ? 'Pilih Kamar (Room Available)' : 'Select Room (Room Available)' ?></span>
                </h3>
                <div id="modal-avail-dates" class="text-[11px] text-slate-500 mt-0.5"></div>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-room-available')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x text-base"></i>
            </button>
        </div>

        <div class="p-5 overflow-y-auto flex-1 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-600">
                    <?= $isId ? 'Pilih tipe & tarif kamar untuk tamu ini, atau klik "Ke Semua Kosong" untuk menerapkan ke baris tamu lain yang belum memilih kamar.' : 'Pick a room type & rate for this guest, or click "Fill Empty" to apply it to all remaining unassigned rows.' ?>
                </span>
                <span class="text-[10.5px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                    <i class="cil-info mr-1"></i> <?= $isId ? 'Nomor kamar fisik dipilih saat CI' : 'Room numbers picked at CI' ?>
                </span>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                        <tr>
                            <th class="px-2.5 py-2"><?= esc(ld('App.room_type')) ?></th>
                            <th class="px-2.5 py-2"><?= $isId ? 'Tarif Kamar' : 'Room Rate' ?></th>
                            <th class="px-2 py-2 text-center w-12">Total</th>
                            <th class="px-2 py-2 text-center w-12 text-emerald-700">VR</th>
                            <th class="px-2 py-2 text-center w-14 text-sky-700">VC/VD</th>
                            <th class="px-2 py-2 text-center w-14 text-slate-500"><?= $isId ? 'Terisi' : 'Busy' ?></th>
                            <th class="px-2 py-2 text-center w-16 text-pms-primary"><?= $isId ? 'Sisa' : 'Left' ?></th>
                            <th class="px-2.5 py-2 text-right w-40"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody id="grp-avail-tbody" class="divide-y divide-slate-100">
                        <!-- Rendered by JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2 shrink-0 text-xs">
            <button type="button" id="modal-clear-row-btn" onclick="grpClearActiveRowRoom()"
                    class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 font-bold text-[11px] hidden">
                <i class="cil-x mr-1"></i> <?= $isId ? 'Kosongkan Kamar Baris Ini' : 'Clear This Row Room' ?>
            </button>
            <button type="button" onclick="pmsCloseModal('modal-room-available')"
                    class="ml-auto px-4 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-600 font-bold hover:bg-slate-100">
                <?= $isId ? 'Tutup' : 'Close' ?>
            </button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    const isId               = <?= json_encode($isId) ?>;
    const allRates           = <?= json_encode($room_rates ?? []) ?>;
    const roomRateBreakdowns = <?= json_encode($room_rate_breakdowns ?? []) ?>;
    const ratePlanBreakdowns = <?= json_encode($rate_plan_breakdowns ?? []) ?>;
    const taxItems           = <?= json_encode($tax_items ?? []) ?>;
    const globalTaxInclusive = <?= json_encode((bool) ($global_tax_inclusive ?? false)) ?>;
    let availTable           = <?= json_encode($availability_table ?? []) ?>;

    const modalRateByType = {}; // roomTypeId -> rateId currently selected in modal dropdown
    let memberRowIdx      = 0;
    let activeTargetRow   = null; // <tr> element currently picking a room

    // Default first active rate per room type
    availTable.forEach(row => {
        const tid = parseInt(row.room_type_id, 10);
        const matches = allRates.filter(r => parseInt(r.room_type_id, 10) === tid);
        if (matches.length > 0) {
            modalRateByType[tid] = parseInt(matches[0].id, 10);
        }
    });

    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    }

    function getNights() {
        const ci = document.getElementById('grp-ci').value;
        const co = document.getElementById('grp-co').value;
        if (!ci || !co) return 1;
        const diff = Math.round((new Date(co) - new Date(ci)) / 86400000);
        return diff > 0 ? diff : 1;
    }

    function getRateInfo(tid, rateId) {
        const rate = allRates.find(r => parseInt(r.id, 10) === parseInt(rateId, 10) && parseInt(r.room_type_id, 10) === parseInt(tid, 10))
                  || allRates.find(r => parseInt(r.room_type_id, 10) === parseInt(tid, 10));
        if (rate) {
            const rTax = (rate.is_taxable !== undefined && rate.is_taxable !== null) ? parseInt(rate.is_taxable, 10) === 1 : true;
            const rSvc = (rate.is_serviceable !== undefined && rate.is_serviceable !== null) ? parseInt(rate.is_serviceable, 10) === 1 : rTax;
            return {
                id: parseInt(rate.id, 10),
                code: rate.code || '',
                name: rate.name || '',
                ratePlanId: parseInt(rate.rate_plan_id || 0, 10),
                ratePlanCode: rate.rp_code || '',
                ratePlanName: rate.rp_name || '',
                price: parseFloat(rate.weekday_rate || rate.weekend_rate || 0),
                isTaxable: rTax,
                isServiceable: rSvc,
                isInclusive: globalTaxInclusive || parseInt(rate.is_tax_inclusive || 0, 10) === 1
            };
        }
        const info = availTable.find(t => parseInt(t.room_type_id, 10) === parseInt(tid, 10));
        return {
            id: 0,
            code: 'BASE',
            name: info ? info.name : '',
            ratePlanId: 0,
            ratePlanCode: '',
            ratePlanName: '',
            price: info ? parseFloat(info.base_price || 0) : 0,
            isTaxable: true,
            isServiceable: true,
            isInclusive: globalTaxInclusive
        };
    }

    function formatBreakdownPreview(roomRateId, ratePlanId, ratePlanName) {
        const rrItems = roomRateBreakdowns[String(roomRateId)] || [];
        const items   = rrItems.length > 0 ? rrItems : (ratePlanBreakdowns[String(ratePlanId)] || []);
        if (!items || items.length === 0) {
            return ratePlanName
                ? `<div class="mt-1 text-[10px] text-slate-400 truncate">${ratePlanName}</div>`
                : '';
        }
        const parts = items.map(it => {
            const qty   = Math.max(1, parseInt(it.qty || 1, 10));
            const label = (qty > 1 ? qty + '× ' : '') + (it.pkg_name || it.tx_name || it.pkg_code || it.tx_code || 'Pkg');
            const val   = it.is_percentage
                ? (Number(it.amount) * qty + '%')
                : fmtRp(Number(it.amount) * qty);
            return `<span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold">${label} ${val}</span>`;
        }).join(' ');
        return `<div class="mt-1 flex flex-wrap items-center gap-1 text-[9.5px]" title="${isId ? 'Breakdown internal untuk jurnal USALI (sudah termasuk dalam harga kamar)' : 'Internal USALI journal breakdown (included in room rate)'}">${parts}</div>`;
    }

    function calcTaxAmount(taxableSub, applyTax = true, applySvc = true) {
        if (taxableSub <= 0 || (!applyTax && !applySvc) || !taxItems || taxItems.length === 0) return 0;
        let running = taxableSub;
        let totalTax = 0;
        taxItems.forEach(t => {
            const isSvc = String(t.category || 'TAX').toUpperCase() === 'SERVICE';
            if (isSvc && !applySvc) return;
            if (!isSvc && !applyTax) return;
            const pct = parseFloat(t.rate || 0);
            if (pct <= 0) return;
            const base = (parseInt(t.is_compound || 0, 10) === 1 || t.calc_method === 'COMPOUND') ? running : taxableSub;
            const added = (String(t.calculation_type || '').toUpperCase() === 'FIXED') ? pct : (base * (pct / 100));
            totalTax += added;
            running += added;
        });
        return Math.round(totalTax);
    }

    function countPickedByType(excludeRow = null) {
        const map = {};
        document.querySelectorAll('#grp-members-tbody .grp-member-row').forEach(tr => {
            if (excludeRow && tr === excludeRow) return;
            const tid = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
            if (tid > 0) map[tid] = (map[tid] || 0) + 1;
        });
        return map;
    }

    // Open Room Available Modal for a specific Guest Row
    window.openRowRoomModal = function(btn) {
        const tr = btn.closest('tr.grp-member-row');
        if (!tr) return;
        activeTargetRow = tr;

        const rowNum   = tr.querySelector('.grp-row-num')?.textContent || '';
        const guestNm  = (tr.querySelector('.grp-member-name')?.value || '').trim();
        const curTid   = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
        const curRate  = parseInt(tr.querySelector('.grp-row-rate')?.value || '0', 10);

        if (curTid > 0 && curRate > 0) {
            modalRateByType[curTid] = curRate;
        }

        const label = guestNm !== '' ? guestNm : ((isId ? 'Tamu #' : 'Guest #') + rowNum);
        document.getElementById('modal-avail-title').textContent = (isId ? 'Pilih Kamar untuk: ' : 'Select Room for: ') + label;

        const ci = document.getElementById('grp-ci').value;
        const co = document.getElementById('grp-co').value;
        document.getElementById('modal-avail-dates').textContent = `${ci} → ${co} (${getNights()} ${isId ? 'Malam' : 'Nights'})`;

        const clearBtn = document.getElementById('modal-clear-row-btn');
        if (clearBtn) clearBtn.classList.toggle('hidden', curTid <= 0);

        renderAvailabilityModalTable();
        pmsOpenModal('modal-room-available');
    };

    window.grpChangeModalTypeRate = function(tid, rateId) {
        modalRateByType[tid] = parseInt(rateId, 10);
        const previewEl = document.getElementById('modal-rate-breakdown-' + tid);
        if (previewEl) {
            const info = getRateInfo(tid, rateId);
            previewEl.innerHTML = formatBreakdownPreview(info.id, info.ratePlanId, info.ratePlanName);
        }
    };

    function renderAvailabilityModalTable() {
        const tbody = document.getElementById('grp-avail-tbody');
        if (!tbody) return;

        if (!availTable || availTable.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="px-4 py-6 text-center text-slate-400 italic">${isId ? 'Belum ada tipe kamar aktif.' : 'No active room types.'}</td></tr>`;
            return;
        }

        const usedByOthers = countPickedByType(activeTargetRow);
        const curRowTid    = parseInt(activeTargetRow?.querySelector('.grp-row-tid')?.value || '0', 10);

        tbody.innerHTML = availTable.map(row => {
            const tid        = parseInt(row.room_type_id, 10);
            const totalAvail = parseInt(row.available_count || 0, 10);
            const usedOther  = parseInt(usedByOthers[tid] || 0, 10);
            const remaining  = Math.max(0, totalAvail - usedOther);
            const isCurrent  = (curRowTid === tid);

            const typeRates = allRates.filter(r => parseInt(r.room_type_id, 10) === tid);
            let rateHtml = '';
            if (typeRates.length > 0) {
                const selectedRateId = modalRateByType[tid] || parseInt(typeRates[0].id, 10);
                const opts = typeRates.map(r => {
                    const sel = parseInt(selectedRateId, 10) === parseInt(r.id, 10) ? 'selected' : '';
                    const rpTag = r.rp_code ? ` [${r.rp_code}]` : '';
                    return `<option value="${r.id}" ${sel}>${r.code}${rpTag} (${fmtRp(r.weekday_rate)})</option>`;
                }).join('');
                const selInfo = getRateInfo(tid, selectedRateId);
                rateHtml = `<select data-pms-search="1" onchange="window.grpChangeModalTypeRate(${tid}, this.value)"
                                class="w-full min-w-[165px] px-2 py-1 border border-slate-200 rounded-lg bg-white text-[11px] font-semibold text-slate-700">${opts}</select>
                            <div id="modal-rate-breakdown-${tid}">${formatBreakdownPreview(selInfo.id, selInfo.ratePlanId, selInfo.ratePlanName)}</div>`;
            } else {
                rateHtml = `<span class="font-mono text-[11px] text-slate-600">${fmtRp(row.base_price)}</span>`;
            }

            const busyTotal = (parseInt(row.busy_count || 0, 10)) + (parseInt(row.ooo_count || 0, 10));
            const remCls    = remaining > 0 ? 'bg-blue-50 text-pms-primary border-blue-200' : 'bg-rose-50 text-rose-600 border-rose-200';
            const rowCls    = isCurrent ? 'bg-blue-50/45' : 'hover:bg-slate-50/70';

            return `
                <tr class="${rowCls} transition-colors">
                    <td class="px-2.5 py-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white font-mono text-[9.5px] font-black">${row.code}</span>
                            <span class="font-bold text-slate-800">${row.name}</span>
                        </div>
                    </td>
                    <td class="px-2.5 py-2">${rateHtml}</td>
                    <td class="px-2 py-2 text-center font-mono font-bold text-slate-600">${row.total_rooms}</td>
                    <td class="px-2 py-2 text-center"><span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono font-black text-[10px]">${row.vr_count}</span></td>
                    <td class="px-2 py-2 text-center"><span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-mono font-bold text-[10px]">${row.vc_vd_count}</span></td>
                    <td class="px-2 py-2 text-center"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono font-bold text-[10px]">${busyTotal}</span></td>
                    <td class="px-2 py-2 text-center">
                        <span class="px-2 py-0.5 rounded-full border font-mono font-black text-[11px] ${remCls}" title="${isId ? 'Tersedia untuk baris ini' : 'Remaining available'}">${remaining}</span>
                    </td>
                    <td class="px-2.5 py-2 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1">
                            <button type="button" onclick="window.grpPickRoomForActiveRow(${tid})" ${remaining <= 0 ? 'disabled' : ''}
                                    class="px-2.5 py-1 rounded-lg ${isCurrent ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-pms-primary hover:opacity-90'} text-white font-bold text-[11px] disabled:opacity-40 disabled:cursor-not-allowed">
                                ${isCurrent ? '<i class="cil-check mr-0.5"></i>' + (isId ? 'Terpilih' : 'Picked') : (isId ? 'Pilih' : 'Select')}
                            </button>
                            <button type="button" onclick="window.grpFillEmptyRowsWithType(${tid})" ${remaining <= 0 ? 'disabled' : ''}
                                    title="${isId ? 'Terapkan ke baris ini & semua baris yang belum memilih kamar' : 'Apply to this row and all unassigned rows'}"
                                    class="px-2 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-bold text-[10px] disabled:opacity-40 disabled:cursor-not-allowed">
                                ${isId ? 'Ke Semua' : 'Fill All'}
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function applyRoomToRow(tr, tid, rateId) {
        const tidInp  = tr.querySelector('.grp-row-tid');
        const rateInp = tr.querySelector('.grp-row-rate');
        const cell    = tr.querySelector('.grp-room-cell');
        if (!tidInp || !rateInp || !cell) return;

        if (!tid || tid <= 0) {
            tidInp.value  = '';
            rateInp.value = '';
            cell.innerHTML = `
                <button type="button" onclick="window.openRowRoomModal(this)"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 hover:border-pms-primary hover:bg-blue-50/50 text-slate-600 hover:text-pms-primary font-bold text-[11px] inline-flex items-center justify-center gap-1.5 transition-colors">
                    <i class="cil-bed"></i> ${isId ? 'Pilih Kamar' : 'Select Room'}
                </button>
            `;
            return;
        }

        const typeRow = availTable.find(r => parseInt(r.room_type_id, 10) === parseInt(tid, 10));
        const rate    = getRateInfo(tid, rateId);
        tidInp.value  = String(tid);
        rateInp.value = rate.id > 0 ? String(rate.id) : '';

        const typeCode = typeRow ? typeRow.code : '';
        const typeName = typeRow ? typeRow.name : 'Room';

        cell.innerHTML = `
            <button type="button" onclick="window.openRowRoomModal(this)"
                    class="w-full px-2 py-1 rounded-lg border border-blue-200 bg-blue-50/70 hover:bg-blue-100/70 text-left flex items-center justify-between gap-1.5 transition-colors group">
                <div class="min-w-0">
                    <div class="flex items-center gap-1">
                        <span class="px-1 py-0.2 rounded bg-slate-800 text-white font-mono text-[9px] font-black">${typeCode}</span>
                        <span class="font-bold text-slate-800 text-[11px] truncate">${typeName}</span>
                    </div>
                    <div class="text-[10px] font-mono text-pms-primary truncate">${rate.code ? rate.code + ' • ' : ''}${fmtRp(rate.price)}/${isId ? 'mlm' : 'N'}</div>
                </div>
                <i class="cil-pencil text-[10px] text-slate-400 group-hover:text-pms-primary shrink-0"></i>
            </button>
        `;
    }

    window.grpPickRoomForActiveRow = function(tid) {
        if (!activeTargetRow) return;
        const rateId = modalRateByType[tid] || 0;
        applyRoomToRow(activeTargetRow, tid, rateId);
        pmsCloseModal('modal-room-available');
        grpRecalc();
    };

    window.grpFillEmptyRowsWithType = function(tid) {
        const typeRow = availTable.find(r => parseInt(r.room_type_id, 10) === parseInt(tid, 10));
        if (!typeRow) return;

        const rateId     = modalRateByType[tid] || 0;
        const totalAvail = parseInt(typeRow.available_count || 0, 10);

        // Apply to active row first, then any row without a room_type_id up to totalAvail
        const allRows = Array.from(document.querySelectorAll('#grp-members-tbody .grp-member-row'));
        let alreadyUsed = 0;
        allRows.forEach(tr => {
            if (tr === activeTargetRow) return;
            if (parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10) === tid) alreadyUsed++;
        });

        let remaining = Math.max(0, totalAvail - alreadyUsed);
        if (activeTargetRow && remaining > 0) {
            applyRoomToRow(activeTargetRow, tid, rateId);
            remaining--;
        }

        for (const tr of allRows) {
            if (remaining <= 0) break;
            if (tr === activeTargetRow) continue;
            const cur = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
            if (cur <= 0) {
                applyRoomToRow(tr, tid, rateId);
                remaining--;
            }
        }

        pmsCloseModal('modal-room-available');
        grpRecalc();
    };

    window.grpClearActiveRowRoom = function() {
        if (!activeTargetRow) return;
        applyRoomToRow(activeTargetRow, 0, 0);
        pmsCloseModal('modal-room-available');
        grpRecalc();
    };

    // Group Member Names Table Management (NO physical room numbers)
    window.grpAddMemberRows = function(count, prefillNames = []) {
        const tbody = document.getElementById('grp-members-tbody');
        if (!tbody) return;
        for (let i = 0; i < count; i++) {
            const idx  = memberRowIdx++;
            const name = (prefillNames[i] || '').replace(/"/g, '&quot;');
            const tr   = document.createElement('tr');
            tr.className = 'grp-member-row hover:bg-slate-50/70';
            tr.innerHTML = `
                <td class="px-2 py-1.5 text-center text-slate-400 font-bold grp-row-num"></td>
                <td class="px-2 py-1.5">
                    <input type="text" name="members[${idx}][name]" value="${name}" oninput="window.grpUpdateMemberCount()"
                           placeholder="${isId ? 'Nama lengkap tamu...' : 'Guest full name...'}"
                           class="grp-member-name w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white text-xs focus:outline-none focus:border-pms-primary">
                </td>
                <td class="px-2 py-1.5">
                    <input type="hidden" name="members[${idx}][room_type_id]" class="grp-row-tid" value="">
                    <input type="hidden" name="members[${idx}][room_rate_id]" class="grp-row-rate" value="">
                    <div class="grp-room-cell">
                        <button type="button" onclick="window.openRowRoomModal(this)"
                                class="w-full px-2.5 py-1.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 hover:border-pms-primary hover:bg-blue-50/50 text-slate-600 hover:text-pms-primary font-bold text-[11px] inline-flex items-center justify-center gap-1.5 transition-colors">
                            <i class="cil-bed"></i> ${isId ? 'Pilih Kamar' : 'Select Room'}
                        </button>
                    </div>
                </td>
                <td class="px-1.5 py-1.5 text-center">
                    <input type="number" name="members[${idx}][adults]" value="1" min="1" max="10"
                           class="w-12 px-1 py-1.5 text-center border border-slate-200 rounded-lg bg-white text-xs font-bold">
                </td>
                <td class="px-1.5 py-1.5 text-center">
                    <input type="number" name="members[${idx}][children]" value="0" min="0" max="10"
                           class="w-12 px-1 py-1.5 text-center border border-slate-200 rounded-lg bg-white text-xs font-bold">
                </td>
                <td class="px-2 py-1.5">
                    <input type="text" name="members[${idx}][notes]"
                           placeholder="${isId ? 'HP / ket...' : 'Phone / note...'}"
                           class="w-full px-2 py-1.5 border border-slate-200 rounded-lg bg-white text-xs">
                </td>
                <td class="px-1.5 py-1.5 text-center">
                    <button type="button" onclick="window.grpRemoveMemberRow(this)"
                            class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus">
                        <i class="cil-trash text-xs"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        }
        renumberMemberRows();
        window.grpUpdateMemberCount();
    };

    window.grpRemoveMemberRow = function(btn) {
        const tbody = document.getElementById('grp-members-tbody');
        const tr = btn.closest('tr');
        if (tr) tr.remove();
        if (tbody && tbody.querySelectorAll('.grp-member-row').length === 0) {
            window.grpAddMemberRows(1);
        }
        renumberMemberRows();
        window.grpUpdateMemberCount();
        grpRecalc();
    };

    function renumberMemberRows() {
        document.querySelectorAll('#grp-members-tbody .grp-row-num').forEach((cell, i) => {
            cell.textContent = String(i + 1);
        });
    }

    window.grpUpdateMemberCount = function() {
        const inputs = document.querySelectorAll('#grp-members-tbody .grp-member-name');
        let filled = 0;
        inputs.forEach(inp => { if ((inp.value || '').trim() !== '') filled++; });
        const badge = document.getElementById('grp-member-count-badge');
        if (badge) badge.textContent = filled + ' ' + (isId ? 'Anggota' : 'Members');
        const sumEl = document.getElementById('sum-members-count');
        if (sumEl) sumEl.textContent = filled + ' ' + (isId ? 'Orang' : 'Pax');
    };

    window.grpTogglePasteBox = function() {
        document.getElementById('grp-paste-box')?.classList.toggle('hidden');
    };

    window.grpApplyPasteNames = function() {
        const raw = document.getElementById('grp-paste-textarea')?.value || '';
        const names = raw.split(/[\r\n,;]+/).map(s => s.trim()).filter(Boolean);
        if (names.length === 0) return;

        const emptyInputs = Array.from(document.querySelectorAll('#grp-members-tbody .grp-member-name'))
            .filter(inp => (inp.value || '').trim() === '');

        let cursor = 0;
        for (const inp of emptyInputs) {
            if (cursor >= names.length) break;
            inp.value = names[cursor++];
        }
        if (cursor < names.length) {
            const rest = names.slice(cursor);
            window.grpAddMemberRows(rest.length, rest);
        } else {
            window.grpUpdateMemberCount();
        }
        document.getElementById('grp-paste-textarea').value = '';
        document.getElementById('grp-paste-box')?.classList.add('hidden');
    };

    window.grpRecalc = function() {
        const nights   = getNights();
        const discount = Math.max(0, parseFloat(document.getElementById('grp-discount')?.value || 0));

        let totalRooms = 0;
        let taxableSub = 0;
        let nettSub    = 0;
        let taxAmt     = 0;
        const grouped  = {};

        document.querySelectorAll('#grp-members-tbody .grp-member-row').forEach(tr => {
            const tid    = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
            const rateId = parseInt(tr.querySelector('.grp-row-rate')?.value || '0', 10);
            if (tid <= 0) return;

            const typeRow = availTable.find(r => parseInt(r.room_type_id, 10) === tid);
            const eff     = getRateInfo(tid, rateId);
            const lineSub = eff.price * nights;
            totalRooms++;
            if (eff.isInclusive || (!eff.isTaxable && !eff.isServiceable)) {
                nettSub += lineSub;
            } else {
                taxableSub += lineSub;
                taxAmt += calcTaxAmount(lineSub, eff.isTaxable, eff.isServiceable);
            }

            const key = tid + '_' + eff.id;
            if (!grouped[key]) {
                grouped[key] = {
                    name: typeRow ? typeRow.name : 'Room',
                    code: typeRow ? typeRow.code : '',
                    rateCode: eff.code,
                    rate: eff.price,
                    qty: 0,
                    total: 0
                };
            }
            grouped[key].qty++;
            grouped[key].total += lineSub;
        });

        document.getElementById('sum-nights').textContent = nights + ' ' + (isId ? 'Malam' : 'Nights');
        document.getElementById('sum-rooms-count').textContent = totalRooms + ' ' + (isId ? 'Kamar' : 'Rooms');

        const lines = Object.values(grouped);
        const breakdownEl = document.getElementById('sum-breakdown');
        if (lines.length === 0) {
            breakdownEl.innerHTML = `<div class="text-slate-400 italic text-center py-1">${isId ? 'Belum ada kamar dipilih' : 'No rooms selected yet'}</div>`;
        } else {
            breakdownEl.innerHTML = lines.map(l => `
                <div class="flex justify-between items-start gap-2">
                    <div>
                        <div class="font-bold text-slate-700">${l.qty}× ${l.name} <span class="text-[10px] font-mono text-slate-400">(${l.rateCode})</span></div>
                        <div class="text-[10px] text-slate-400">${fmtRp(l.rate)} × ${nights} ${isId ? 'mlm' : 'N'}</div>
                    </div>
                    <span class="font-mono font-bold text-slate-800 whitespace-nowrap">${fmtRp(l.total)}</span>
                </div>
            `).join('');
        }

        const subtotal = taxableSub + nettSub;
        const grand    = Math.max(0, subtotal + taxAmt - discount);

        document.getElementById('sum-subtotal').textContent = fmtRp(subtotal);
        document.getElementById('sum-tax').textContent      = fmtRp(taxAmt);
        document.getElementById('sum-discount').textContent = '- ' + fmtRp(discount);
        document.getElementById('sum-grand').textContent    = fmtRp(grand);
    };

    window.grpOnDatesChange = async function() {
        const ci = document.getElementById('grp-ci').value;
        const co = document.getElementById('grp-co').value;
        if (!ci || !co) return;
        try {
            const resp = await fetch(`<?= base_url('front-office/group-booking/available-rooms') ?>?check_in=${encodeURIComponent(ci)}&check_out=${encodeURIComponent(co)}`);
            const data = await resp.json();
            if (data.status === 'success') {
                availTable = data.availability_table || [];
                // Enforce new availability caps by clearing excess rows if availability shrank
                const runningCount = {};
                document.querySelectorAll('#grp-members-tbody .grp-member-row').forEach(tr => {
                    const tid = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
                    if (tid <= 0) return;
                    const info = availTable.find(r => parseInt(r.room_type_id, 10) === tid);
                    const maxAvail = info ? parseInt(info.available_count || 0, 10) : 0;
                    runningCount[tid] = (runningCount[tid] || 0) + 1;
                    if (runningCount[tid] > maxAvail) {
                        applyRoomToRow(tr, 0, 0);
                    }
                });
                grpRecalc();
            }
        } catch (e) { console.error(e); }
    };

    window.grpSubmit = function(mode) {
        const name = (document.getElementById('grp-name')?.value || '').trim();
        if (!name) {
            pmsAlert(isId ? 'Nama Grup Wajib' : 'Group Name Required', isId ? 'Silakan masukkan nama grup terlebih dahulu.' : 'Please enter a group name first.', 'warning');
            document.getElementById('grp-name')?.focus();
            return;
        }
        let filledRows = 0;
        let pickedCount = 0;
        let unpickedNamedCount = 0;
        document.querySelectorAll('#grp-members-tbody .grp-member-row').forEach(tr => {
            const gName = (tr.querySelector('.grp-member-name')?.value || '').trim();
            const tid   = parseInt(tr.querySelector('.grp-row-tid')?.value || '0', 10);
            if (gName !== '' || tid > 0) filledRows++;
            if (tid > 0) pickedCount++;
            else if (gName !== '') unpickedNamedCount++;
        });

        if (filledRows <= 0) {
            pmsAlert(
                isId ? 'Daftar Anggota Kosong' : 'Member List Empty',
                isId ? 'Isi minimal 1 nama anggota grup atau pilih kamar terlebih dahulu.' : 'Please enter at least 1 group member name or select a room first.',
                'warning'
            );
            return;
        }

        if (mode === 'save_and_ci' && (pickedCount <= 0 || unpickedNamedCount > 0)) {
            pmsAlert(
                isId ? 'Pilih Kamar Dulu untuk Check-In' : 'Select Rooms First for Check-In',
                isId
                    ? 'Untuk langsung Check-In, seluruh anggota grup harus dipilih tipe kamarnya terlebih dahulu. Jika kamar belum ditentukan, gunakan tombol "Simpan Reservasi Grup".'
                    : 'To Check-In directly, all group members must have a room selected first. If rooms are not assigned yet, use "Save Group Reservation".',
                'warning'
            );
            return;
        }

        document.getElementById('grp-action-mode').value = mode;
        document.getElementById('form-express-group').submit();
    };

    // Live Guest Search for PIC
    let guestTimer = null;
    window.grpSearchGuestDebounced = function() {
        document.getElementById('grp-guest-id').value = '';
        clearTimeout(guestTimer);
        guestTimer = setTimeout(window.grpSearchGuestNow, 220);
    };
    window.grpSearchGuestNow = async function() {
        const q = (document.getElementById('grp-pic-name')?.value || '').trim();
        const box = document.getElementById('grp-guest-results');
        if (q.length < 1) { box.classList.add('hidden'); return; }
        try {
            const resp = await fetch(`<?= base_url('front-office/guest/search-ajax') ?>?q=${encodeURIComponent(q)}`);
            const data = await resp.json();
            const rows = Array.isArray(data) ? data : (data.guests || []);
            if (!Array.isArray(rows) || rows.length === 0) { box.classList.add('hidden'); return; }
            box.innerHTML = rows.slice(0, 8).map(g => {
                const full = g.full_name || [g.first_name, g.last_name].filter(Boolean).join(' ');
                const safeFull = full.replace(/'/g, "\\'");
                const safePhone = (g.phone || '').replace(/'/g, "\\'");
                const safeEmail = (g.email || '').replace(/'/g, "\\'");
                return `
                    <button type="button" onclick="window.grpPickGuest(${g.id}, '${safeFull}', '${safePhone}', '${safeEmail}')"
                            class="w-full text-left px-3 py-2 hover:bg-blue-50 text-xs flex justify-between items-center">
                        <div>
                            <div class="font-bold text-slate-800">${full}</div>
                            <div class="text-[10px] text-slate-500">${g.phone || '-'} ${g.email ? '• ' + g.email : ''}</div>
                        </div>
                        <span class="text-[10px] font-bold text-pms-primary">${isId ? 'Pilih' : 'Pick'}</span>
                    </button>
                `;
            }).join('');
            box.classList.remove('hidden');
        } catch (e) {}
    };
    window.grpPickGuest = function(id, name, phone, email) {
        document.getElementById('grp-guest-id').value = id;
        document.getElementById('grp-pic-name').value = name;
        document.getElementById('grp-pic-phone').value = phone;
        document.getElementById('grp-pic-email').value = email;
        document.getElementById('grp-guest-results').classList.add('hidden');
        document.getElementById('grp-pic-clear-btn').classList.remove('hidden');
    };
    window.grpClearPic = function() {
        document.getElementById('grp-guest-id').value = '';
        document.getElementById('grp-pic-name').value = '';
        document.getElementById('grp-pic-phone').value = '';
        document.getElementById('grp-pic-email').value = '';
        document.getElementById('grp-pic-clear-btn').classList.add('hidden');
    };

    // Company Dropdown Sync (auto-fills company_name + optional PIC contact if empty)
    window.grpOnCompanySelect = function(sel) {
        const opt = sel && sel.options[sel.selectedIndex];
        const compName = opt ? (opt.getAttribute('data-name') || '') : '';
        const nameHid = document.getElementById('grp-company-name');
        if (nameHid) nameHid.value = compName;

        // Auto-suggest PIC contact from company if PIC fields are still empty
        if (opt && opt.value) {
            const picName  = document.getElementById('grp-pic-name');
            const picPhone = document.getElementById('grp-pic-phone');
            const picEmail = document.getElementById('grp-pic-email');
            if (picName && !picName.value.trim() && opt.getAttribute('data-contact')) {
                picName.value = opt.getAttribute('data-contact');
            }
            if (picPhone && !picPhone.value.trim() && opt.getAttribute('data-phone')) {
                picPhone.value = opt.getAttribute('data-phone');
            }
            if (picEmail && !picEmail.value.trim() && opt.getAttribute('data-email')) {
                picEmail.value = opt.getAttribute('data-email');
            }
        }
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#grp-pic-name') && !e.target.closest('#grp-guest-results')) {
            document.getElementById('grp-guest-results')?.classList.add('hidden');
        }
    });

    // Initial render: 3 starter Member rows
    window.grpAddMemberRows(3);
    grpRecalc();
})();
</script>
<?= $this->endSection() ?>
