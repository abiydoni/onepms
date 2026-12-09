<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.hotel_profile') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-building mr-2"></i> <?= ld('App.hotel_profile') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/tax-service') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.tax_service_short') ?>
        </a>
        <a href="<?= base_url('setup/invoice-template') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.invoice_template_short') ?>
        </a>
        <button type="button" onclick="openCompanyModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_profile') ?>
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

<?php if (session('errors')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs">
    <ul class="list-disc list-inside space-y-0.5">
        <?php foreach (session('errors') as $err): ?>
            <li><?= esc($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_hotel') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.contact_and_npwp') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.address') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.operational') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($companies)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.no_hotel_profile') ?></td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($companies as $c): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-2.5">
                            <?php if (! empty($c['logo_path'])): ?>
                                <img src="<?= base_url($c['logo_path']) ?>" alt="Logo" class="w-9 h-9 rounded-lg object-contain border border-slate-200 bg-white p-0.5 flex-shrink-0">
                            <?php else: ?>
                                <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                    <i class="cil-building"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <?= esc($c['name']) ?>
                                    <?php if (! empty($c['is_default'])): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold"><?= ld('App.main_badge') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    <code><?= esc($c['code']) ?></code>
                                    <?php if (! empty($c['legal_name'])): ?> · <?= esc($c['legal_name']) ?><?php endif; ?>
                                </div>
                                <div class="text-[10px] text-amber-500">
                                    <?= str_repeat('★', max(1, min(5, (int) ($c['star_rating'] ?? 3)))) ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600">
                        <div><?= esc($c['phone'] ?: '—') ?></div>
                        <div class="text-[11px] text-slate-400"><?= esc($c['email'] ?: '—') ?></div>
                        <?php if (! empty($c['npwp'])): ?>
                            <div class="text-[10px] text-slate-400 font-mono">NPWP: <?= esc($c['npwp']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600 max-w-xs">
                        <div><?= esc($c['address'] ?: '—') ?></div>
                        <div class="text-[11px] text-slate-400">
                            <?= esc(implode(', ', array_filter([$c['city'] ?? '', $c['province'] ?? '', $c['country'] ?? '']))) ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        <div><b><?= esc($c['currency_code']) ?></b> (<?= esc($c['currency_symbol']) ?>) · <?= esc($c['timezone']) ?></div>
                        <div class="text-slate-400">CI <?= substr((string) $c['check_in_time'], 0, 5) ?> · CO <?= substr((string) $c['check_out_time'], 0, 5) ?></div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= ! empty($c['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= ! empty($c['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= ! empty($c['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <?php if (empty($c['is_default'])): ?>
                            <form method="post" action="<?= base_url('setup/hotel-profile/set-default/' . $c['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Jadikan Profil Utama?', html: 'Profil <b><?= esc($c['name'], 'js') ?></b> akan dijadikan profil hotel utama (default).', icon: 'question', confirmText: 'Ya, Jadikan Utama' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700" title="Jadikan Profil Utama">
                                    <i class="cil-star"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" onclick='openCompanyModal(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Edit">
                                <i class="cil-pencil"></i>
                            </button>
                            <?php if (empty($c['is_default'])): ?>
                            <form method="post" action="<?= base_url('setup/hotel-profile/delete/' . $c['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Profil Hotel?', html: 'Profil hotel <b><?= esc($c['name'], 'js') ?></b> akan dihapus.', confirmText: 'Ya, Hapus', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700" title="Hapus">
                                    <i class="cil-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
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
<!-- Modal Create / Edit Company -->
<div id="company-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="company-modal-title" class="font-bold text-slate-800 text-sm">Tambah Profil Hotel</h3>
            <button type="button" onclick="closeCompanyModal()" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="company-form" method="post" enctype="multipart/form-data" class="p-5 space-y-4 overflow-y-auto text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="f-code" required placeholder="HTL-01"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hotel_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="f-name" required placeholder="OnePMS Grand Hotel"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.legal_name') ?></label>
                    <input type="text" name="legal_name" id="f-legal" placeholder="PT OnePMS Hospitality Indonesia"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.star_rating') ?></label>
                    <select name="star_rating" id="f-star" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?> <?= ld('App.stars') ?> (<?= str_repeat('★', $i) ?>)</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">NPWP</label>
                    <input type="text" name="npwp" id="f-npwp" placeholder="01.234.567.8-012.000"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.phone') ?></label>
                    <input type="text" name="phone" id="f-phone" placeholder="(021) 555-0199"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.email') ?></label>
                    <input type="email" name="email" id="f-email" placeholder="info@hotel.com"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.website') ?></label>
                    <input type="text" name="website" id="f-website" placeholder="https://hotel.com"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hotel_logo') ?></label>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp"
                           class="w-full px-2 py-1.5 border border-slate-200 rounded-xl text-[11px] bg-white">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.full_address') ?></label>
                    <textarea name="address" id="f-address" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.city') ?></label>
                    <input type="text" name="city" id="f-city" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.province') ?></label>
                    <input type="text" name="province" id="f-province" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.postal_code') ?></label>
                        <input type="text" name="postal_code" id="f-postal" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.country') ?></label>
                        <input type="text" name="country" id="f-country" value="Indonesia" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.currency') ?> *</label>
                        <input type="text" name="currency_code" id="f-curr-code" value="IDR" required class="w-full px-2.5 py-2 border border-slate-200 rounded-xl uppercase">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.symbol') ?> *</label>
                        <input type="text" name="currency_symbol" id="f-curr-sym" value="Rp" required class="w-full px-2.5 py-2 border border-slate-200 rounded-xl">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.timezone') ?></label>
                    <select name="timezone" id="f-tz" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                        <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                        <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_in_time') ?></label>
                        <input type="time" name="check_in_time" id="f-ci" value="14:00" class="w-full px-2 py-2 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_out_time') ?></label>
                        <input type="time" name="check_out_time" id="f-co" value="12:00" class="w-full px-2 py-2 border border-slate-200 rounded-xl">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-5 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" id="f-default" class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-bold text-blue-700"><?= ld('App.set_default_profile') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer" id="wrap-active">
                    <input type="checkbox" name="is_active" value="1" id="f-active" checked class="w-4 h-4 rounded accent-emerald-600">
                    <span class="font-bold text-emerald-700"><?= ld('App.active') ?></span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeCompanyModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openCompanyModal(data = null) {
    const modal = document.getElementById('company-modal');
    const form  = document.getElementById('company-form');
    const title = document.getElementById('company-modal-title');
    form.reset();

    if (data) {
        title.textContent = '<?= esc(ld('App.edit_profile'), 'js') ?>';
        form.action = `<?= base_url('setup/hotel-profile/update') ?>/${data.id}`;
        document.getElementById('f-code').value      = data.code || '';
        document.getElementById('f-name').value      = data.name || '';
        document.getElementById('f-legal').value     = data.legal_name || '';
        document.getElementById('f-star').value      = data.star_rating || 3;
        document.getElementById('f-npwp').value      = data.npwp || '';
        document.getElementById('f-phone').value     = data.phone || '';
        document.getElementById('f-email').value     = data.email || '';
        document.getElementById('f-website').value   = data.website || '';
        document.getElementById('f-address').value   = data.address || '';
        document.getElementById('f-city').value      = data.city || '';
        document.getElementById('f-province').value  = data.province || '';
        document.getElementById('f-postal').value    = data.postal_code || '';
        document.getElementById('f-country').value   = data.country || 'Indonesia';
        document.getElementById('f-curr-code').value = data.currency_code || 'IDR';
        document.getElementById('f-curr-sym').value  = data.currency_symbol || 'Rp';
        document.getElementById('f-tz').value        = data.timezone || 'Asia/Jakarta';
        document.getElementById('f-ci').value        = (data.check_in_time || '14:00').substring(0, 5);
        document.getElementById('f-co').value        = (data.check_out_time || '12:00').substring(0, 5);
        document.getElementById('f-default').checked = parseInt(data.is_default) === 1;
        document.getElementById('f-active').checked  = parseInt(data.is_active) === 1;
        document.getElementById('wrap-active').classList.remove('hidden');
    } else {
        title.textContent = '<?= esc(ld('App.add_hotel_profile'), 'js') ?>';
        form.action = `<?= base_url('setup/hotel-profile/store') ?>`;
        document.getElementById('f-star').value      = 3;
        document.getElementById('f-country').value   = 'Indonesia';
        document.getElementById('f-curr-code').value = 'IDR';
        document.getElementById('f-curr-sym').value  = 'Rp';
        document.getElementById('f-ci').value        = '14:00';
        document.getElementById('f-co').value        = '12:00';
        document.getElementById('f-active').checked  = true;
        document.getElementById('wrap-active').classList.add('hidden');
    }

    pmsOpenModal(modal);
}

function closeCompanyModal() {
    pmsCloseModal('company-modal');
}

document.getElementById('company-modal')?.addEventListener('click', e => {
    if (e.target.id === 'company-modal') closeCompanyModal();
});
</script>
<?= $this->endSection() ?>
