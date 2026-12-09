<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.invoice_template') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-print mr-2"></i> <?= ld('App.invoice_template') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/hotel-profile') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.hotel_profile') ?>
        </a>
        <a href="<?= base_url('setup/tax-service') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.tax_service_short') ?>
        </a>
        <button type="button" onclick="openTplModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_template') ?>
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
                    <th class="py-2.5 px-3"><?= ld('App.code_and_template') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.document_type') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.prefix_and_paper') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.letterhead_display') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($templates)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.no_invoice_template') ?></td>
                </tr>
                <?php else: ?>
                <?php
                    $no        = 1;
                    $docLabels = [
                        'FOLIO'       => ['Guest Folio', 'bg-blue-50 text-blue-700'],
                        'RESERVATION' => ['Reservation', 'bg-purple-50 text-purple-700'],
                        'POS_RECEIPT' => ['POS Receipt', 'bg-orange-50 text-orange-700'],
                        'AR_INVOICE'  => ['AR Invoice', 'bg-emerald-50 text-emerald-700'],
                    ];
                ?>
                <?php foreach ($templates as $tpl): ?>
                <?php [$docLabel, $docColor] = $docLabels[$tpl['document_type']] ?? [$tpl['document_type'], 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <?= esc($tpl['name']) ?>
                            <?php if (! empty($tpl['is_default'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold">DEFAULT</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400">
                            <code><?= esc($tpl['code']) ?></code>
                            <?php if (! empty($tpl['header_title'])): ?> · <?= esc($tpl['header_title']) ?><?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $docColor ?>"><?= $docLabel ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        <code class="px-1.5 py-0.5 rounded bg-slate-100 font-bold"><?= esc($tpl['prefix']) ?></code>
                        <span class="ml-1 text-slate-500"><?= esc($tpl['paper_size']) ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-[10px]">
                        <div class="flex flex-wrap gap-1">
                            <?php if (! empty($tpl['show_logo'])): ?><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">Logo</span><?php endif; ?>
                            <?php if (! empty($tpl['show_npwp'])): ?><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">NPWP</span><?php endif; ?>
                            <?php if (! empty($tpl['show_bank_info'])): ?><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold"><?= ld('App.bank_info_badge') ?></span><?php endif; ?>
                            <?php if (! empty($tpl['show_payment_types'])): ?><span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold"><?= ld('App.payment_types_badge') ?></span><?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= ! empty($tpl['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= ! empty($tpl['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= ! empty($tpl['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='previewTemplate(<?= htmlspecialchars(json_encode($tpl), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100" title="Preview Kop &amp; Invoice">
                                <i class="cil-find-in-page"></i>
                            </button>
                            <?php if (empty($tpl['is_default'])): ?>
                            <form method="post" action="<?= base_url('setup/invoice-template/set-default/' . $tpl['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Jadikan Template Default?', html: 'Template <b><?= esc($tpl['name'], 'js') ?></b> akan dijadikan default untuk tipe dokumen ini.', icon: 'question', confirmText: 'Ya, Jadikan Default' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700" title="Jadikan Default">
                                    <i class="cil-star"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" onclick='openTplModal(<?= htmlspecialchars(json_encode($tpl), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Edit">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/invoice-template/delete/' . $tpl['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Template Invoice?', html: 'Template <b><?= esc($tpl['name'], 'js') ?></b><?= ! empty($tpl['is_default']) ? ' (Default)' : '' ?> akan dihapus.', confirmText: 'Ya, Hapus', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700" title="Hapus">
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
<!-- Modal Create / Edit Template -->
<div id="tpl-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="tpl-modal-title" class="font-bold text-slate-800 text-sm">Tambah Template Invoice</h3>
            <button type="button" onclick="closeModal('tpl-modal')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="tpl-form" method="post" class="p-5 space-y-3.5 overflow-y-auto text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="i-code" required placeholder="INV-FOLIO"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.template_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="i-name" required placeholder="Standard Guest Folio Invoice"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.document_type') ?></label>
                    <select name="document_type" id="i-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="FOLIO">Guest Folio</option>
                        <option value="RESERVATION">Reservation Confirmation</option>
                        <option value="POS_RECEIPT">POS Receipt</option>
                        <option value="AR_INVOICE">AR / Corporate Invoice</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.prefix_number') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="prefix" id="i-prefix" value="INV/" required placeholder="INV/"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.paper_size') ?></label>
                    <select name="paper_size" id="i-paper" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="A4">A4</option>
                        <option value="A5">A5</option>
                        <option value="LETTER">Letter</option>
                        <option value="THERMAL_80MM">Thermal 80mm</option>
                        <option value="THERMAL_58MM">Thermal 58mm</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.header_title') ?></label>
                    <input type="text" name="header_title" id="i-title" placeholder="GUEST FOLIO / OFFICIAL RECEIPT"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.signature_label') ?></label>
                    <input type="text" name="signature_label" id="i-sig" placeholder="Front Office Cashier"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.header_subtitle') ?></label>
                    <input type="text" name="header_subtitle" id="i-subtitle"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bank_info_label') ?></label>
                    <textarea name="bank_info" id="i-bank" rows="2" placeholder="Bank BCA - 1234567890 a.n. PT ..."
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1">
                        <?= ld('App.payment_types_note_label') ?> <span class="font-normal text-slate-400"><?= ld('App.payment_types_note_hint') ?></span>
                    </label>
                    <input type="text" name="payment_types_note" id="i-pay-note"
                           placeholder="Cash, Credit Card (Visa/Master), Bank Transfer, QRIS"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.terms_conditions') ?></label>
                    <textarea name="terms_conditions" id="i-terms" rows="2"
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.footer_note') ?></label>
                    <textarea name="footer_note" id="i-footer" rows="2"
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-1">
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="show_logo" value="1" id="i-logo" checked class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.show_logo') ?></span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="show_npwp" value="1" id="i-npwp" checked class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.show_npwp') ?></span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="show_bank_info" value="1" id="i-show-bank" checked class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.show_bank_info') ?></span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="show_payment_types" value="1" id="i-show-pay" class="w-4 h-4 rounded accent-emerald-600">
                    <span class="font-semibold text-slate-700"><?= ld('App.show_payment_types') ?></span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" id="i-default" class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-bold text-blue-700"><?= ld('App.default_badge') ?></span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer" id="i-wrap-active">
                    <input type="checkbox" name="is_active" value="1" id="i-active" checked class="w-4 h-4 rounded accent-emerald-600">
                    <span class="font-bold text-emerald-700"><?= ld('App.active') ?></span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('tpl-modal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Kop & Invoice -->
<div id="preview-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-find-in-page mr-1"></i><?= ld('App.preview_template') ?></h3>
            <button type="button" onclick="closeModal('preview-modal')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <div id="preview-body" class="p-6 overflow-y-auto bg-slate-100 text-xs"></div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.pmsDefaultCompany = <?= json_encode($company ?? []) ?>;
window.pmsPaymentTypes   = <?= json_encode($paymentTypes ?? []) ?>;
window.pmsBasePublicUrl  = '<?= rtrim(base_url(), '/') ?>/';

function openTplModal(data = null) {
    const modal = document.getElementById('tpl-modal');
    const form  = document.getElementById('tpl-form');
    const title = document.getElementById('tpl-modal-title');
    form.reset();

    if (data) {
        title.textContent = '<?= esc(ld('App.edit_template'), 'js') ?>';
        form.action = `<?= base_url('setup/invoice-template/update') ?>/${data.id}`;
        document.getElementById('i-code').value        = data.code || '';
        document.getElementById('i-name').value        = data.name || '';
        document.getElementById('i-type').value        = data.document_type || 'FOLIO';
        document.getElementById('i-prefix').value      = data.prefix || 'INV/';
        document.getElementById('i-paper').value       = data.paper_size || 'A4';
        document.getElementById('i-title').value       = data.header_title || '';
        document.getElementById('i-subtitle').value    = data.header_subtitle || '';
        document.getElementById('i-sig').value         = data.signature_label || '';
        document.getElementById('i-bank').value        = data.bank_info || '';
        document.getElementById('i-pay-note').value    = data.payment_types_note || '';
        document.getElementById('i-terms').value       = data.terms_conditions || '';
        document.getElementById('i-footer').value      = data.footer_note || '';
        document.getElementById('i-logo').checked      = parseInt(data.show_logo) === 1;
        document.getElementById('i-npwp').checked      = parseInt(data.show_npwp) === 1;
        document.getElementById('i-show-bank').checked = parseInt(data.show_bank_info) === 1;
        document.getElementById('i-show-pay').checked  = parseInt(data.show_payment_types) === 1;
        document.getElementById('i-default').checked   = parseInt(data.is_default) === 1;
        document.getElementById('i-active').checked    = parseInt(data.is_active) === 1;
        document.getElementById('i-wrap-active').classList.remove('hidden');
    } else {
        title.textContent = '<?= esc(ld('App.add_invoice_template'), 'js') ?>';
        form.action = `<?= base_url('setup/invoice-template/store') ?>`;
        document.getElementById('i-prefix').value      = 'INV/';
        document.getElementById('i-logo').checked      = true;
        document.getElementById('i-npwp').checked      = true;
        document.getElementById('i-show-bank').checked = true;
        document.getElementById('i-show-pay').checked  = false;
        document.getElementById('i-active').checked    = true;
        document.getElementById('i-wrap-active').classList.add('hidden');
    }

    pmsOpenModal(modal);
}

function previewTemplate(tpl) {
    const c    = window.pmsDefaultCompany || {};
    const escH = s => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    const logo = parseInt(tpl.show_logo) === 1
        ? (c.logo_path ? `<img src="${window.pmsBasePublicUrl + c.logo_path}" class="w-12 h-12 object-contain border rounded p-1">` : `<div class="w-12 h-12 rounded-lg bg-slate-800 text-white flex items-center justify-center text-lg"><i class="cil-building"></i></div>`)
        : '';

    const html = `
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex items-start justify-between border-b border-slate-200 pb-4">
                <div class="flex items-start gap-3">
                    ${logo}
                    <div>
                        <div class="font-black text-base text-slate-800">${escH(c.name || 'OnePMS Hotel')}</div>
                        <div class="text-[11px] text-slate-500">${escH(c.address || '')}${c.city ? ', ' + escH(c.city) : ''}</div>
                        <div class="text-[11px] text-slate-500">${escH(c.phone || '')}${c.email ? ' · ' + escH(c.email) : ''}</div>
                        ${parseInt(tpl.show_npwp) === 1 && c.npwp ? `<div class="text-[10px] text-slate-400 font-mono">NPWP: ${escH(c.npwp)}</div>` : ''}
                    </div>
                </div>
                <div class="text-right">
                    <div class="font-black text-sm text-pms-primary uppercase">${escH(tpl.header_title || tpl.name)}</div>
                    ${tpl.header_subtitle ? `<div class="text-[10px] text-slate-400">${escH(tpl.header_subtitle)}</div>` : ''}
                    <div class="mt-1 text-[11px] font-mono text-slate-600">No: ${escH(tpl.prefix)}2026/0001</div>
                </div>
            </div>
            <table class="w-full text-left border-collapse text-[11px]">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="py-1.5">Deskripsi</th>
                        <th class="py-1.5 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="py-1.5">Deluxe Room (1 Malam)</td><td class="py-1.5 text-right">Rp 750.000</td></tr>
                    <tr><td class="py-1.5 text-slate-500">Service &amp; Pajak Hotel</td><td class="py-1.5 text-right">Rp 165.750</td></tr>
                    <tr class="font-bold text-slate-800"><td class="py-2">TOTAL</td><td class="py-2 text-right">Rp 915.750</td></tr>
                </tbody>
            </table>
            ${parseInt(tpl.show_bank_info) === 1 && tpl.bank_info ? `<div class="bg-slate-50 rounded-lg p-3 text-[11px]"><div class="font-bold text-slate-600 mb-1"><?= esc(ld('App.bank_transfer_payment'), 'js') ?></div><div class="whitespace-pre-line text-slate-500">${escH(tpl.bank_info)}</div></div>` : ''}
            ${parseInt(tpl.show_payment_types) === 1 ? (() => {
                const customNote = (tpl.payment_types_note || '').trim();
                const badges = (window.pmsPaymentTypes || []).map(pt => `<span class="inline-block px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-semibold text-slate-600">${escH(pt.name)}</span>`).join(' ');
                return `<div class="bg-emerald-50/50 border border-emerald-100 rounded-lg p-3 text-[11px]"><div class="font-bold text-emerald-800 mb-1.5"><?= esc(ld('App.accepted_payment_types'), 'js') ?></div>${customNote ? `<div class="text-slate-600">${escH(customNote)}</div>` : `<div class="flex flex-wrap gap-1">${badges || '<span class="text-slate-400">Cash, Transfer, Credit Card</span>'}</div>`}</div>`;
            })() : ''}
            ${tpl.terms_conditions ? `<div class="text-[10px] text-slate-500 whitespace-pre-line"><b class="text-slate-600">Syarat &amp; Ketentuan:</b>\n${escH(tpl.terms_conditions)}</div>` : ''}
            <div class="flex items-end justify-between pt-4 border-t border-slate-100">
                <div class="text-[10px] text-slate-400 italic max-w-xs">${escH(tpl.footer_note || '')}</div>
                <div class="text-center">
                    <div class="h-10"></div>
                    <div class="border-t border-slate-300 pt-1 text-[10px] font-bold text-slate-600 px-4">${escH(tpl.signature_label || 'Authorized Signature')}</div>
                </div>
            </div>
        </div>
    `;

    document.getElementById('preview-body').innerHTML = html;
    pmsOpenModal('preview-modal');
}

function closeModal(id) {
    pmsCloseModal(id);
}

['tpl-modal', 'preview-modal'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', e => {
        if (e.target.id === id) closeModal(id);
    });
});
</script>
<?= $this->endSection() ?>
