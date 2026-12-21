<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-day mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <button type="button" onclick="pmsOpenModal('modal-hrd-holiday')"
            class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Tambah Hari Libur', 'Add Holiday') ?>
    </button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-3"><?= pms_t('Tanggal', 'Date') ?></th><th class="px-4 py-3"><?= pms_t('Hari Libur', 'Holiday') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Kategori', 'Category') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Aksi', 'Action') ?></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($holidays)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada hari libur terdaftar.', 'No holidays registered yet.') ?></td></tr>
                    <?php else: foreach ($holidays as $h): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($h['holiday_date']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($h['name']) ?></td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold text-[10px]"><?= esc($h['holiday_type']) ?></span></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('hrd/holidays/delete/' . $h['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus hari libur ini?', 'Delete this holiday?'), 'js') ?>', text: '<?= esc($h['name'] . ' (' . $h['holiday_date'] . ')', 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 transition cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-hrd-holiday" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-hrd-holiday')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-calendar-day text-blue-600"></i>
                <?= pms_t('Tambah Hari Libur', 'Add Holiday') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-hrd-holiday')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('hrd/holidays/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Tanggal', 'Date') ?> <span class="text-rose-500">*</span></label>
                <input type="date" name="holiday_date" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Hari Libur', 'Holiday') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="<?= esc(pms_t('Nama Hari Libur (mis. Hari Kemerdekaan RI)', 'Holiday Name (e.g. Independence Day)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Kategori', 'Category') ?></label>
                <select name="holiday_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:border-blue-500 focus:outline-none">
                    <option value="NATIONAL"><?= pms_t('Libur Nasional', 'National Holiday') ?></option>
                    <option value="JOINT_LEAVE"><?= pms_t('Cuti Bersama', 'Joint Leave') ?></option>
                    <option value="HOTEL_EVENT"><?= pms_t('Event Hotel', 'Hotel Event') ?></option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-hrd-holiday')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition cursor-pointer">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Tambah', 'Add') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
