<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-bullseye mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Total Prospek</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1"><?= (int) $kpi['total'] ?></div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Potensi Open Pipeline</div>
            <div class="text-xl font-extrabold text-blue-600 mt-1">Rp <?= number_format($kpi['open_value'], 0, ',', '.') ?></div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Prospek Won</div>
            <div class="text-xl font-extrabold text-emerald-600 mt-1"><?= (int) $kpi['won_count'] ?></div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Nilai Won</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-1">Rp <?= number_format($kpi['won_value'], 0, ',', '.') ?></div>
        </div>
    </div>

    <!-- Filter & Add Bar -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('sales/lead-list') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari kode, judul, perusahaan, kontak..." class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[220px]">
            <select name="stage" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value="">Semua Stage</option>
                <?php foreach (\App\Models\SalesLeadModel::STAGES as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $filters['stage'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Filter</button>
        </form>
        <div class="flex items-center gap-2">
            <a href="<?= base_url('sales/pipeline') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold"><i class="fa-solid fa-columns mr-1"></i>Lihat Pipeline</a>
            <button type="button" onclick="document.getElementById('modalAddLead').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i>Tambah Prospek</button>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Prospek</th>
                        <th class="px-4 py-3">Perusahaan / Kontak</th>
                        <th class="px-4 py-3">Segmen / Sumber</th>
                        <th class="px-4 py-3 text-right">Estimasi Nilai</th>
                        <th class="px-4 py-3 text-center">Stage</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($leads)): ?>
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data prospek.</td></tr>
                    <?php else: foreach ($leads as $l): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($l['title']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($l['lead_code']) ?> &bull; Close: <?= esc($l['expected_close_date'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= esc($l['linked_company_name'] ?: ($l['company_name'] ?: '-')) ?></div>
                                <div class="text-[11px] text-slate-500"><?= esc($l['contact_name']) ?> <?= $l['contact_phone'] ? '· ' . esc($l['contact_phone']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]"><?= esc($l['segment']) ?></span>
                                <div class="text-[11px] text-slate-400 mt-0.5"><?= esc($l['source']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                Rp <?= number_format((float) $l['estimated_value'], 0, ',', '.') ?>
                                <div class="text-[10px] font-normal text-slate-400">Prob: <?= (int) $l['probability'] ?>%</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php
                                $badge = match ($l['stage']) {
                                    'WON'  => 'bg-emerald-100 text-emerald-700',
                                    'LOST' => 'bg-rose-100 text-rose-700',
                                    'NEGOTIATION' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-blue-50 text-blue-700',
                                };
                                ?>
                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $badge ?>"><?= esc($l['stage']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($l['assigned_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <?php if (empty($l['fo_company_id']) && $l['stage'] !== 'LOST'): ?>
                                    <form method="post" action="<?= base_url('sales/lead-list/convert/' . $l['id']) ?>" class="inline" onsubmit="return confirm('Konversi prospek ini menjadi Akun Corporate/TA di Front Office?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" title="Konversi ke Akun Perusahaan" class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold"><i class="fa-solid fa-building-circle-check"></i></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('sales/lead-list/delete/' . $l['id']) ?>" class="inline" onsubmit="return confirm('Hapus prospek ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Lead -->
<div id="modalAddLead" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Tambah Prospek Penjualan</h3>
            <button type="button" onclick="document.getElementById('modalAddLead').classList.add('hidden')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('sales/lead-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Judul Prospek *</label>
                    <input type="text" name="title" required placeholder="Contoh: Annual Meeting PT Maju Jaya (80 Pax)" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Perusahaan (Baru)</label>
                    <input type="text" name="company_name" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Atau Kaitkan Akun FO</label>
                    <select name="fo_company_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="">-- Tidak Dikaitkan --</option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kontak *</label>
                    <input type="text" name="contact_name" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Telepon / WhatsApp</label>
                    <input type="text" name="contact_phone" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="contact_email" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Segmen</label>
                    <select name="segment" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Corporate">Corporate</option>
                        <option value="Government">Government</option>
                        <option value="Travel Agent">Travel Agent</option>
                        <option value="OTA">OTA</option>
                        <option value="Wedding">Wedding</option>
                        <option value="MICE">MICE</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Estimasi Nilai (Rp)</label>
                    <input type="number" name="estimated_value" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Target Closing</label>
                    <input type="date" name="expected_close_date" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sales PIC</label>
                    <select name="assigned_to" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === (int) session('pms_user_id') ? 'selected' : '' ?>><?= esc($u['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sumber</label>
                    <select name="source" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Inbound">Inbound</option>
                        <option value="Cold Call">Cold Call</option>
                        <option value="Referral">Referral</option>
                        <option value="Website">Website</option>
                        <option value="Walk-In">Walk-In</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddLead').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold">Simpan Prospek</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
