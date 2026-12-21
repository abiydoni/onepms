<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-crown mr-2 text-amber-500"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-2.5 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
        <span><i class="fa-solid fa-link mr-1.5"></i><?= pms_t('Terhubung langsung ke <strong>Guest Master Front Office</strong> (`pms_guests`) dan <strong>Dashboard Kedatangan VIP</strong>.', 'Directly linked to <strong>Front Office Guest Master</strong> (`pms_guests`) and <strong>VIP Arrivals Dashboard</strong>.') ?></span>
        <a href="<?= base_url('dashboard/vip-arrivals') ?>" class="font-bold underline"><?= esc(pms_t('Lihat Kedatangan VIP', 'View VIP Arrivals')) ?> &rarr;</a>
    </div>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('sales/vip-members') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(pms_t('Cari nama tamu, kode member, HP...', 'Search guest name, member code, phone...')) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[220px]">
            <select name="only" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value="vip" <?= $only === 'vip' ? 'selected' : '' ?>><?= esc(pms_t('Hanya Member / VIP', 'Members / VIP Only')) ?></option>
                <option value="all" <?= $only === 'all' ? 'selected' : '' ?>><?= esc(pms_t('Semua Tamu (Upgrade ke VIP)', 'All Guests (Upgrade to VIP)')) ?></option>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold"><?= esc(pms_t('Tampilkan', 'Show')) ?></button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Tamu', 'Guest')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Level Member', 'Member Code & Tier')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Jumlah Menginap', 'Total Stays')) ?></th>
                        <th class="px-4 py-3 text-right">Total Spend</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Atur Tier VIP / Member', 'Set VIP / Member Tier')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($members)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada member VIP. Pilih filter "Semua Tamu" untuk menaikkan status tamu ke VIP/Member.', 'No VIP members yet. Select the "All Guests" filter to upgrade guests to VIP/Member.')) ?></td></tr>
                    <?php else: foreach ($members as $m): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc(trim(($m['title'] ?? '') . ' ' . ($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? ''))) ?></div>
                                <div class="text-[11px] text-slate-500"><?= esc($m['phone'] ?: '-') ?> &bull; <?= esc($m['company_name'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <?php if (! empty($m['is_member'])): ?>
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]"><?= esc($m['membership_level'] ?: 'MEMBER') ?></span>
                                    <span class="font-mono text-[11px] text-slate-600 ml-1"><?= esc($m['member_code'] ?: '-') ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400"><?= esc(pms_t('Reguler', 'Regular')) ?> (<?= esc($m['guest_type'] ?: 'FIT') ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center font-bold"><?= (int) $m['stay_count'] ?>x</td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $m['total_spend'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('sales/vip-members/update/' . $m['id']) ?>" class="inline-flex items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="is_member" value="1">
                                    <input type="hidden" name="guest_type" value="VIP">
                                    <select name="membership_level" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <?php foreach (['Silver', 'Gold', 'Platinum', 'VVIP'] as $lvl): ?>
                                            <option value="<?= esc($lvl) ?>" <?= ($m['membership_level'] ?? '') === $lvl ? 'selected' : '' ?>><?= esc($lvl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold"><?= esc(pms_t('Simpan', 'Save')) ?></button>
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
