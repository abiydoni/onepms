<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<!-- Billing KPI Strip -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.paid_revenue')) ?></div>
        <div class="text-xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format((float) $billing_stats['paid_total'], 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.pending_payment')) ?></div>
        <div class="text-xl font-extrabold text-blue-600 mt-1">Rp <?= number_format((float) $billing_stats['pending_total'], 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.overdue_invoices')) ?></div>
        <div class="text-xl font-extrabold text-rose-600 mt-1">Rp <?= number_format((float) $billing_stats['overdue_total'], 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.expiring_licenses')) ?></div>
        <div class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $billing_stats['expiring_soon'] ?></div>
    </div>
</div>

<!-- 1. Tier Paket Langganan (Basic, Pro, Enterprise) -->
<div class="mb-6">
    <div class="flex items-center justify-between mb-3">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.subscription_tiers')) ?></h2>
            <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.tiers_subtitle')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <?php foreach ($plans as $p): ?>
            <?php
                $isPro = $p['code'] === 'PRO';
                $isEnt = $p['code'] === 'ENTERPRISE';
                $ring  = $isEnt ? 'border-indigo-300 ring-1 ring-indigo-100' : ($isPro ? 'border-blue-300' : 'border-slate-200');
            ?>
            <div class="bg-white rounded-2xl border <?= $ring ?> p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider <?= $isEnt ? 'bg-indigo-100 text-indigo-700' : ($isPro ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700') ?>">
                            <?= esc($p['code']) ?>
                        </span>
                        <span class="text-[11px] font-bold text-slate-500"><?= (int) $p['subscriber_count'] ?> <?= esc(lang('SuperAdmin.active_tenants_lbl')) ?></span>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900 mt-2.5"><?= esc($p['name']) ?></h3>
                    <p class="text-[11px] text-slate-500 mt-1 min-h-[32px]"><?= esc($p['tagline']) ?></p>

                    <div class="mt-4 pb-4 border-b border-slate-100">
                        <div class="flex items-baseline gap-1">
                            <span class="text-2xl font-extrabold text-slate-900">Rp <?= number_format((float) $p['monthly_price'], 0, ',', '.') ?></span>
                            <span class="text-[11px] text-slate-400"><?= esc(lang('SuperAdmin.per_month')) ?></span>
                        </div>
                        <div class="text-[11px] text-indigo-600 font-semibold mt-0.5">
                            <?= esc(lang('SuperAdmin.yearly_price_lbl')) ?>: Rp <?= number_format((float) $p['yearly_price'], 0, ',', '.') ?> / yr
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 my-3 text-center">
                        <div class="bg-slate-50 rounded-lg p-2">
                            <div class="text-xs font-extrabold text-slate-800"><?= (int) $p['max_properties'] ?></div>
                            <div class="text-[10px] text-slate-400">Properti</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-2">
                            <div class="text-xs font-extrabold text-slate-800"><?= (int) $p['max_rooms'] ?></div>
                            <div class="text-[10px] text-slate-400">Kamar</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-2">
                            <div class="text-xs font-extrabold text-slate-800"><?= (int) $p['max_users'] ?></div>
                            <div class="text-[10px] text-slate-400">User</div>
                        </div>
                    </div>

                    <ul class="space-y-1.5 mt-3 text-[11.5px] text-slate-600">
                        <?php foreach ($p['features'] as $feat): ?>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[10px]"></i>
                                <span><?= esc($feat) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <button type="button"
                        onclick='openPlanModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        class="mt-5 w-full py-2 rounded-xl border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-bold text-slate-700 transition-colors">
                    <i class="fa-solid fa-sliders mr-1.5"></i> <?= esc(lang('SuperAdmin.edit_plan_btn')) ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- 2. Invoice & Status Pembayaran Klien -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.client_invoices')) ?></h2>
            <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.invoices_subtitle')) ?></p>
        </div>
        <button type="button" onclick="openInvoiceModal()"
                class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-file-circle-plus"></i> <?= esc(lang('SuperAdmin.create_invoice_btn')) ?>
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold tracking-wider text-slate-500">
                    <th class="px-5 py-3">No. Invoice</th>
                    <th class="px-4 py-3">Properti / Tenant</th>
                    <th class="px-4 py-3">Paket &amp; Periode</th>
                    <th class="px-4 py-3 text-right">Total (+PPN 11%)</th>
                    <th class="px-4 py-3">Gateway &amp; Jatuh Tempo</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($invoices as $inv): ?>
                    <?php
                        $stMap = [
                            'PAID'      => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'PENDING'   => 'bg-amber-50 text-amber-700 border-amber-200',
                            'OVERDUE'   => 'bg-rose-50 text-rose-700 border-rose-200',
                            'CANCELLED' => 'bg-slate-100 text-slate-500 border-slate-200',
                        ];
                        $stCls = $stMap[$inv['status']] ?? 'bg-slate-100 text-slate-600';
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3 font-mono font-bold text-indigo-700"><?= esc($inv['invoice_no']) ?></td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900"><?= esc($inv['tenant_name']) ?></div>
                            <div class="text-[10px] text-slate-400">Lisensi aktif s/d <?= esc($inv['license_expires_at'] ?: '-') ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800"><?= esc($inv['plan_name']) ?> (<?= esc($inv['billing_cycle']) ?>)</div>
                            <div class="text-[10px] text-slate-400"><?= esc($inv['period_start']) ?> s/d <?= esc($inv['period_end']) ?></div>
                        </td>
                        <td class="px-4 py-3 text-right font-extrabold text-slate-900">
                            Rp <?= number_format((float) $inv['total_amount'], 0, ',', '.') ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-700"><?= esc($inv['payment_gateway'] ?: '-') ?></div>
                            <div class="text-[10px] text-slate-400">Jatuh tempo: <?= esc($inv['due_date'] ?: '-') ?></div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $stCls ?>"><?= esc($inv['status']) ?></span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <?php if ($inv['status'] !== 'PAID'): ?>
                                <form method="post" action="<?= base_url('subscriptions/invoice/pay/' . $inv['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">
                                        <i class="fa-solid fa-check mr-1"></i> <?= esc(lang('SuperAdmin.mark_paid')) ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400"><i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> <?= esc(lang('SuperAdmin.paid_label')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. Integrasi Payment Gateway -->
<div>
    <h2 class="text-sm font-extrabold text-slate-900 mb-3"><?= esc(lang('SuperAdmin.payment_gateways')) ?></h2>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <?php foreach ($gateways as $gw): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900"><?= esc($gw['name']) ?></h3>
                        <p class="text-[11px] font-mono text-slate-400 mt-0.5">Merchant: <?= esc($gw['merchant_id'] ?: '-') ?></p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ! empty($gw['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                        <?= ! empty($gw['is_active']) ? 'AKTIF' : 'NONAKTIF' ?>
                    </span>
                </div>

                <div class="mt-3 space-y-1.5 text-[11px] text-slate-600 bg-slate-50 rounded-xl p-3 border border-slate-100">
                    <div class="flex justify-between"><span>Mode</span><strong class="<?= $gw['mode'] === 'PRODUCTION' ? 'text-indigo-700' : 'text-amber-600' ?>"><?= esc($gw['mode']) ?></strong></div>
                    <div class="flex justify-between"><span>API Key</span><span class="font-mono"><?= esc($gw['api_key']) ?></span></div>
                    <div class="flex justify-between"><span>Biaya Admin</span><strong><?= number_format((float) $gw['fee_percent'], 2) ?>%</strong></div>
                </div>

                <button type="button"
                        onclick='openGatewayModal(<?= json_encode($gw, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        class="mt-3.5 w-full py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                    <i class="fa-solid fa-gear mr-1.5"></i> <?= esc(lang('SuperAdmin.configure_gateway')) ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Edit Plan -->
<div id="planModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="planModalTitle" class="text-sm font-extrabold text-slate-900">Edit Paket Langganan</h3>
            <button type="button" onclick="closeModal('planModal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="planForm" method="post" action="" class="p-6 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Paket</label>
                <input type="text" name="name" id="p_name" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tagline</label>
                <input type="text" name="tagline" id="p_tagline" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Harga Bulanan (Rp)</label>
                    <input type="number" name="monthly_price" id="p_monthly" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Harga Tahunan (Rp)</label>
                    <input type="number" name="yearly_price" id="p_yearly" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Maks Properti</label>
                    <input type="number" name="max_properties" id="p_props" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Maks Kamar</label>
                    <input type="number" name="max_rooms" id="p_rooms" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Maks User</label>
                    <input type="number" name="max_users" id="p_users" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Daftar Fitur (1 baris per fitur)</label>
                <textarea name="features_text" id="p_features" rows="4" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeModal('planModal')" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Create Invoice -->
<div id="invoiceModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">Terbitkan Invoice Langganan</h3>
            <button type="button" onclick="closeModal('invoiceModal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('subscriptions/invoice/store') ?>" class="p-6 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Properti / Tenant</label>
                <select name="tenant_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    <?php foreach ($tenants as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?> (<?= esc($t['property_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Paket</label>
                    <select name="plan_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Siklus</label>
                    <select name="billing_cycle" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="MONTHLY">Bulanan</option>
                        <option value="YEARLY">Tahunan</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Payment Gateway</label>
                    <select name="payment_gateway" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <?php foreach ($gateways as $gw): ?>
                            <option value="<?= esc($gw['name']) ?>"><?= esc($gw['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jatuh Tempo</label>
                    <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Tagihan perpanjangan lisensi..." class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeModal('invoiceModal')" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-bold">Terbitkan Invoice</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Gateway Config -->
<div id="gatewayModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="gwModalTitle" class="text-sm font-extrabold text-slate-900">Konfigurasi Payment Gateway</h3>
            <button type="button" onclick="closeModal('gatewayModal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="gwForm" method="post" action="" class="p-6 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Environment Mode</label>
                    <select name="mode" id="gw_mode" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="SANDBOX">SANDBOX</option>
                        <option value="PRODUCTION">PRODUCTION</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Fee (%)</label>
                    <input type="number" step="0.01" name="fee_percent" id="gw_fee" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Merchant ID</label>
                <input type="text" name="merchant_id" id="gw_merchant" class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">API / Server Key</label>
                <input type="text" name="api_key" id="gw_apikey" class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Webhook Callback URL</label>
                <input type="url" name="webhook_url" id="gw_webhook" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <label class="flex items-center gap-2 pt-1 font-bold text-slate-700">
                <input type="checkbox" name="is_active" id="gw_active" value="1" class="rounded border-slate-300 text-indigo-600">
                <span>Aktifkan Payment Gateway ini</span>
            </label>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeModal('gatewayModal')" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-bold">Simpan Konfigurasi</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function openModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
    function openInvoiceModal() { openModal('invoiceModal'); }

    function openPlanModal(p) {
        document.getElementById('planModalTitle').textContent = 'Edit Paket: ' + p.name;
        document.getElementById('planForm').action = '<?= base_url('subscriptions/plan/update/') ?>' + p.id;
        document.getElementById('p_name').value = p.name || '';
        document.getElementById('p_tagline').value = p.tagline || '';
        document.getElementById('p_monthly').value = p.monthly_price || 0;
        document.getElementById('p_yearly').value = p.yearly_price || 0;
        document.getElementById('p_props').value = p.max_properties || 1;
        document.getElementById('p_rooms').value = p.max_rooms || 10;
        document.getElementById('p_users').value = p.max_users || 5;
        document.getElementById('p_features').value = (p.features || []).join('\n');
        openModal('planModal');
    }

    function openGatewayModal(gw) {
        document.getElementById('gwModalTitle').textContent = 'Konfigurasi: ' + gw.name;
        document.getElementById('gwForm').action = '<?= base_url('subscriptions/gateway/save/') ?>' + gw.id;
        document.getElementById('gw_mode').value = gw.mode || 'SANDBOX';
        document.getElementById('gw_fee').value = gw.fee_percent || 0;
        document.getElementById('gw_merchant').value = gw.merchant_id || '';
        document.getElementById('gw_apikey').value = gw.api_key || '';
        document.getElementById('gw_webhook').value = gw.webhook_url || '';
        document.getElementById('gw_active').checked = parseInt(gw.is_active) === 1;
        openModal('gatewayModal');
    }
</script>
<?= $this->endSection() ?>

