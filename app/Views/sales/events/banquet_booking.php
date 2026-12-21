<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-champagne-glasses mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="<?= base_url('sales/function-calendar') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><i class="fa-solid fa-calendar-days mr-1"></i><?= esc(pms_t('Kalender Function', 'Function Calendar')) ?></a>
            <a href="<?= base_url('sales/beo-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><i class="fa-solid fa-file-lines mr-1"></i><?= esc(pms_t('Daftar BEO', 'BEO List')) ?></a>
            <a href="<?= base_url('dashboard/meeting-schedule') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><i class="fa-solid fa-chart-line mr-1"></i><?= esc(pms_t('Dashboard Agenda', 'Agenda Dashboard')) ?></a>
            <a href="<?= base_url('accounting/invoice-list') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold"><i class="fa-solid fa-file-invoice-dollar mr-1"></i><?= esc(pms_t('Buat Invoice AR', 'Create AR Invoice')) ?></a>
        </div>
        <button type="button" onclick="document.getElementById('modalAddBnq').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Booking Event Baru', 'New Event Booking')) ?></button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Event', 'Code & Event')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Venue & Jadwal', 'Venue & Schedule')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Klien / Paket', 'Client / Package')) ?></th>
                        <th class="px-4 py-3 text-center">Pax / Setup</th>
                        <th class="px-4 py-3 text-right">Total / Deposit</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi & BEO', 'Actions & BEO')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($bookings)): ?>
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400"><?= esc(pms_t('Belum ada booking banquet / meeting.', 'No banquet / meeting bookings yet.')) ?></td></tr>
                    <?php else: foreach ($bookings as $b): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($b['event_name']) ?></div>
                                <div class="text-[11px] font-mono text-blue-600"><?= esc($b['booking_no']) ?> &bull; <?= esc($b['event_type']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= esc($b['venue_name'] ?: '-') ?></div>
                                <div class="text-[11px] font-mono text-slate-500"><?= esc($b['event_date']) ?> (<?= esc(substr((string) $b['start_time'], 0, 5)) ?>-<?= esc(substr((string) $b['end_time'], 0, 5)) ?>)</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= esc($b['company_name'] ?: $b['client_name']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= esc($b['package_name'] ?: 'Custom') ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="font-bold"><?= (int) $b['guaranteed_pax'] ?> pax</div>
                                <div class="text-[10px] text-slate-400"><?= esc($b['setup_style']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="font-bold text-slate-900">Rp <?= number_format((float) $b['total_amount'], 0, ',', '.') ?></div>
                                <div class="text-[11px] text-emerald-600"><?= esc(pms_t('DP:', 'Deposit:')) ?> Rp <?= number_format((float) $b['deposit_amount'], 0, ',', '.') ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $b['status'] === 'CONFIRMED' ? 'bg-emerald-100 text-emerald-700' : ($b['status'] === 'CANCELLED' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') ?>"><?= esc($b['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <?php if (! empty($b['beo_id'])): ?>
                                    <a href="<?= base_url('sales/beo-list/print/' . $b['beo_id']) ?>" target="_blank" class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 font-semibold hover:bg-indigo-100"><i class="fa-solid fa-print mr-1"></i>BEO</a>
                                <?php else: ?>
                                    <a href="<?= base_url('sales/beo-list?booking_id=' . $b['id']) ?>" class="px-2 py-1 rounded bg-blue-50 text-blue-700 font-semibold hover:bg-blue-100">+ BEO</a>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('sales/banquet-booking/delete/' . $b['id']) ?>" class="inline" onsubmit="return confirm('<?= esc(pms_t('Hapus booking ini?', 'Delete this booking?'), 'js') ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" title="<?= esc(pms_t('Hapus', 'Delete')) ?>" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Booking -->
<div id="modalAddBnq" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900"><?= esc(pms_t('Buat Booking Banquet & Meeting', 'Create Banquet & Meeting Booking')) ?></h3>
            <button type="button" onclick="document.getElementById('modalAddBnq').classList.add('hidden')" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('sales/banquet-booking/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2"><label class="block font-semibold mb-1"><?= esc(pms_t('Nama Event *', 'Event Name *')) ?></label><input type="text" name="event_name" required class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Ruang Function (Venue) *', 'Function Room (Venue) *')) ?></label>
                    <select name="venue_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Pilih Venue --', '-- Select Venue --')) ?></option>
                        <?php foreach ($venues as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?> (<?= esc(pms_t('kap.', 'cap.')) ?> <?= (int) $v['cap_theater'] ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Paket Banquet (Opsional)', 'Banquet Package (Optional)')) ?></label>
                    <select name="banquet_package_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Custom / Tanpa Paket --', '-- Custom / No Package --')) ?></option>
                        <?php foreach ($packages as $pkg): ?><option value="<?= (int) $pkg['id'] ?>"><?= esc($pkg['name']) ?> (Rp <?= number_format((float) ($pkg['flat_price'] ?: $pkg['price_per_pax']), 0, ',', '.') ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Tanggal Event *', 'Event Date *')) ?></label><input type="date" name="event_date" required value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="block font-semibold mb-1"><?= esc(pms_t('Mulai', 'Start')) ?></label><input type="time" name="start_time" value="08:00" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                    <div><label class="block font-semibold mb-1"><?= esc(pms_t('Selesai', 'End')) ?></label><input type="time" name="end_time" value="17:00" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                </div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Nama Klien / PIC *', 'Client Name / PIC *')) ?></label><input type="text" name="client_name" required class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Perusahaan (FO Company)', 'Company (FO Company)')) ?></label>
                    <select name="fo_company_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="">-- Individual --</option>
                        <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Tipe Event', 'Event Type')) ?></label>
                    <select name="event_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['MEETING', 'CONFERENCE', 'WEDDING', 'GALA_DINNER', 'SEMINAR', 'EXHIBITION', 'OTHER'] as $et): ?><option value="<?= esc($et) ?>"><?= esc($et) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Layout Setup', 'Setup Layout')) ?></label>
                    <select name="setup_style" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['THEATER', 'CLASSROOM', 'ROUNDTABLE', 'USHAPE', 'COCKTAIL', 'CUSTOM'] as $ss): ?><option value="<?= esc($ss) ?>"><?= esc($ss) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1">Guaranteed Pax</label><input type="number" name="guaranteed_pax" min="1" value="30" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Total Nilai (0 = hitung paket)', 'Total Amount (0 = auto from package)')) ?></label><input type="number" name="total_amount" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Deposit (Rp)</label><input type="number" name="deposit_amount" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="CONFIRMED">CONFIRMED</option>
                        <option value="TENTATIVE">TENTATIVE</option>
                        <option value="INQUIRY">INQUIRY</option>
                    </select>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddBnq').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><?= esc(pms_t('Simpan Booking', 'Save Booking')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
