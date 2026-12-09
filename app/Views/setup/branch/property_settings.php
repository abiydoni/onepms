<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.property_settings') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-settings mr-2"></i> <?= ld('App.property_settings_per_branch') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <a href="<?= base_url('setup/branch-list') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-building"></i> <?= ld('App.branch_list_short') ?>
    </a>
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

<!-- Clean Row Table: 1 Row per Branch -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.branch_property') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.business_date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.ci_co_grace') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.night_audit') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.operational_policies') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.prefix_and_currency') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($settings)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">Belum ada cabang. Tambahkan cabang terlebih dahulu di Daftar Cabang.</td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($settings as $s): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <?= esc($s['branch_name']) ?>
                            <?php if (! empty($s['is_main'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold"><?= ld('App.main_badge') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400">
                            <code><?= esc($s['branch_code']) ?></code>
                            <?php if (! empty($s['city'])): ?> · <?= esc($s['city']) ?><?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 font-mono text-slate-700 whitespace-nowrap">
                        <?= ! empty($s['business_date']) ? date('d/m/Y', strtotime($s['business_date'])) : date('d/m/Y') ?>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        <div>CI <b><?= substr((string) ($s['check_in_time'] ?? '14:00'), 0, 5) ?></b> · CO <b><?= substr((string) ($s['check_out_time'] ?? '12:00'), 0, 5) ?></b></div>
                        <div class="text-slate-400">Grace Late CO: <?= (int) ($s['late_checkout_grace_mins'] ?? 60) ?> menit</div>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        <div>Jam <?= substr((string) ($s['night_audit_time'] ?? '23:59'), 0, 5) ?></div>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= ! empty($s['auto_night_audit']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <?= ! empty($s['auto_night_audit']) ? ld('App.automated') : ld('App.manual') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-[10px]">
                        <div class="flex flex-wrap gap-1">
                            <span class="px-1.5 py-0.5 rounded font-semibold <?= ! empty($s['require_deposit']) ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= ! empty($s['require_deposit']) ? 'Deposit Min ' . (float) $s['min_deposit_percent'] . '%' : ld('App.no_deposit_required') ?>
                            </span>
                            <span class="px-1.5 py-0.5 rounded font-semibold <?= ! empty($s['auto_dirty_on_checkout']) ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= ! empty($s['auto_dirty_on_checkout']) ? ld('App.auto_vd_on_co') : ld('App.manual_hk_status') ?>
                            </span>
                            <?php if (! empty($s['allow_overbooking'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">Overbooking ON</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        <code class="px-1.5 py-0.5 rounded bg-slate-100 font-bold"><?= esc($s['invoice_prefix'] ?: 'INV/') ?></code>
                        <span class="ml-1 font-bold"><?= esc($s['currency_code'] ?: 'IDR') ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right">
                        <button type="button" onclick='openPropSettingModal(<?= htmlspecialchars(json_encode($s), ENT_QUOTES, "UTF-8") ?>)'
                                class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] inline-flex items-center gap-1">
                            <i class="cil-pencil"></i> <?= ld('App.configure') ?>
                        </button>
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
<!-- Modal Edit Property Settings -->
<div id="prop-setting-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><?= ld('App.property_settings') ?>: <span id="ps-branch-label" class="text-pms-primary"></span></h3>
            <button type="button" onclick="pmsCloseModal('prop-setting-modal')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="prop-setting-form" method="post" class="p-5 space-y-3.5 overflow-y-auto text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.business_date_hotel') ?> *</label>
                    <input type="date" name="business_date" id="ps-bdate" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.night_audit_time') ?></label>
                    <input type="time" name="night_audit_time" id="ps-natime" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_in_time') ?></label>
                    <input type="time" name="check_in_time" id="ps-ci" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.check_out_time') ?></label>
                    <input type="time" name="check_out_time" id="ps-co" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.late_co_grace_mins') ?></label>
                    <input type="number" min="0" name="late_checkout_grace_mins" id="ps-grace" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.min_deposit_pct') ?></label>
                    <input type="number" step="0.01" min="0" max="100" name="min_deposit_percent" id="ps-dep-pct" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch_invoice_prefix') ?> *</label>
                    <input type="text" name="invoice_prefix" id="ps-prefix" required placeholder="INV-JKT/" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.currency') ?> *</label>
                    <input type="text" name="currency_code" id="ps-curr" required value="IDR" class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase">
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="require_deposit" value="1" id="ps-req-dep" class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.require_deposit_desc') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="auto_dirty_on_checkout" value="1" id="ps-auto-vd" class="w-4 h-4 rounded accent-amber-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.auto_dirty_co_desc') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="auto_night_audit" value="1" id="ps-auto-na" class="w-4 h-4 rounded accent-emerald-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.auto_night_audit_desc') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="allow_overbooking" value="1" id="ps-overbook" class="w-4 h-4 rounded accent-rose-600">
                    <span class="font-semibold text-rose-700"><?= ld('App.allow_overbooking_desc') ?></span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('prop-setting-modal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90"><?= ld('App.save_settings') ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openPropSettingModal(data) {
    const form = document.getElementById('prop-setting-form');
    form.action = `<?= base_url('setup/property-settings/save') ?>/${data.branch_id}`;
    document.getElementById('ps-branch-label').textContent = `${data.branch_code} — ${data.branch_name}`;
    document.getElementById('ps-bdate').value     = data.business_date || '<?= date('Y-m-d') ?>';
    document.getElementById('ps-ci').value        = (data.check_in_time || '14:00').substring(0, 5);
    document.getElementById('ps-co').value        = (data.check_out_time || '12:00').substring(0, 5);
    document.getElementById('ps-grace').value     = data.late_checkout_grace_mins ?? 60;
    document.getElementById('ps-natime').value    = (data.night_audit_time || '23:59').substring(0, 5);
    document.getElementById('ps-dep-pct').value   = data.min_deposit_percent ?? 0;
    document.getElementById('ps-prefix').value    = data.invoice_prefix || 'INV/';
    document.getElementById('ps-curr').value      = data.currency_code || 'IDR';
    document.getElementById('ps-req-dep').checked = parseInt(data.require_deposit ?? 0) === 1;
    document.getElementById('ps-auto-vd').checked = parseInt(data.auto_dirty_on_checkout ?? 1) === 1;
    document.getElementById('ps-auto-na').checked = parseInt(data.auto_night_audit ?? 0) === 1;
    document.getElementById('ps-overbook').checked = parseInt(data.allow_overbooking ?? 0) === 1;
    pmsOpenModal('prop-setting-modal');
}

document.getElementById('prop-setting-modal')?.addEventListener('click', e => {
    if (e.target.id === 'prop-setting-modal') pmsCloseModal('prop-setting-modal');
});
</script>
<?= $this->endSection() ?>
