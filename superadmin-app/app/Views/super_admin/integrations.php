<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<!-- Integration KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.total_connectors')) ?></div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $summary['total'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.synced_healthy')) ?></div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= (int) $summary['connected'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.alert_error')) ?></div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1"><?= (int) $summary['warning'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.ota_channels')) ?></div>
        <div class="text-2xl font-extrabold text-indigo-600 mt-1"><?= (int) $summary['ota_count'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.pos_smart_lock')) ?></div>
        <div class="text-2xl font-extrabold text-blue-600 mt-1"><?= (int) ($summary['pos_count'] + $summary['lock_count']) ?></div>
    </div>
</div>

<!-- Category Filter & Add Button -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <?php
            $tabs = [
                ''           => ['label' => lang('SuperAdmin.all_integrations'), 'icon' => 'fa-layer-group'],
                'OTA'        => ['label' => lang('SuperAdmin.ota_channel_mgr'), 'icon' => 'fa-globe'],
                'POS'        => ['label' => lang('SuperAdmin.pos_system'), 'icon' => 'fa-cash-register'],
                'SMART_LOCK' => ['label' => lang('SuperAdmin.smart_lock'), 'icon' => 'fa-key'],
            ];
        ?>
        <?php foreach ($tabs as $key => $meta): ?>
            <a href="<?= base_url('integrations' . ($key !== '' ? '?category=' . $key : '')) ?>"
               class="px-3.5 py-2 rounded-xl font-bold transition-colors flex items-center gap-1.5 <?= $category === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                <i class="fa-solid <?= $meta['icon'] ?> text-[11px]"></i>
                <span><?= $meta['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <button type="button" onclick="openIntModal()"
            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold flex items-center gap-2">
        <i class="fa-solid fa-plus"></i> <?= esc(lang('SuperAdmin.add_api_btn')) ?>
    </button>
</div>

<!-- Integration Cards Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <?php foreach ($integrations as $int): ?>
        <?php
            $statusMeta = [
                'CONNECTED'    => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'label' => 'CONNECTED'],
                'WARNING'      => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500', 'label' => 'WARNING'],
                'ERROR'        => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500', 'label' => 'ERROR'],
                'DISCONNECTED' => ['bg' => 'bg-slate-100 text-slate-500 border-slate-200', 'dot' => 'bg-slate-400', 'label' => 'OFFLINE'],
            ];
            $sm = $statusMeta[$int['sync_status']] ?? $statusMeta['DISCONNECTED'];
            $catIcon = match ($int['category']) {
                'OTA'        => 'fa-earth-asia text-indigo-600 bg-indigo-50',
                'POS'        => 'fa-utensils text-emerald-600 bg-emerald-50',
                'SMART_LOCK' => 'fa-door-open text-amber-600 bg-amber-50',
                default      => 'fa-plug text-blue-600 bg-blue-50',
            };
        ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 <?= $catIcon ?>">
                            <i class="fa-solid <?= explode(' ', $catIcon)[0] ?> text-base"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-900"><?= esc($int['provider_name']) ?></h3>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px] font-bold"><?= esc($int['category']) ?></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Properti: <strong class="text-slate-700"><?= esc($int['tenant_name'] ?: 'Global Multi-Property') ?></strong>
                            </p>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[10px] font-extrabold <?= $sm['bg'] ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $sm['dot'] ?>"></span>
                        <?= $sm['label'] ?>
                    </span>
                </div>

                <div class="mt-4 bg-slate-50 rounded-xl p-3 border border-slate-100 text-[11px] space-y-1.5">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Endpoint</span>
                        <span class="font-mono text-slate-700 truncate max-w-[280px]"><?= esc($int['endpoint_url'] ?: '-') ?></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">API Key</span>
                        <span class="font-mono text-slate-600"><?= esc($int['api_key_masked']) ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/70 text-center">
                        <div>
                            <div class="text-[10px] text-slate-400"><?= esc(lang('SuperAdmin.last_sync')) ?></div>
                            <div class="font-bold text-slate-800"><?= $int['last_sync_at'] ? date('H:i:s', strtotime($int['last_sync_at'])) : '-' ?></div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400"><?= esc(lang('SuperAdmin.api_latency')) ?></div>
                            <div class="font-bold <?= (int) $int['last_latency_ms'] > 500 ? 'text-amber-600' : 'text-emerald-600' ?>"><?= (int) $int['last_latency_ms'] ?> ms</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400"><?= esc(lang('SuperAdmin.synced_records')) ?></div>
                            <div class="font-bold text-indigo-700"><?= number_format((int) $int['synced_records']) ?></div>
                        </div>
                    </div>
                </div>

                <?php if (! empty($int['error_message'])): ?>
                    <div class="mt-3 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-700 font-medium flex items-start gap-2">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span><?= esc($int['error_message']) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                <span class="text-[11px] text-slate-400">Interval: setiap <?= (int) $int['sync_interval_min'] ?> menit</span>
                <div class="flex items-center gap-2">
                    <form method="post" action="<?= base_url('integrations/sync/' . $int['id']) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                            <i class="fa-solid fa-rotate mr-1"></i> <?= esc(lang('SuperAdmin.sync_now')) ?>
                        </button>
                    </form>
                    <form method="post" action="<?= base_url('integrations/toggle/' . $int['id']) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold">
                            <?= ! empty($int['is_active']) ? esc(lang('SuperAdmin.disconnect')) : esc(lang('SuperAdmin.activate')) ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal Tambah Integrasi -->
<div id="intModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">Tambah Koneksi API / Channel</h3>
            <button type="button" onclick="closeIntModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('integrations/store') ?>" class="p-6 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="OTA">OTA Channel</option>
                        <option value="POS">Sistem POS</option>
                        <option value="SMART_LOCK">Smart Lock</option>
                        <option value="ACCOUNTING">Accounting / ERP</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Interval Sync (Menit)</label>
                    <input type="number" name="sync_interval_min" value="5" min="1" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Provider *</label>
                <input type="text" name="provider_name" required placeholder="Contoh: Expedia Partner Central / Assa Abloy" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Properti / Tenant</label>
                <select name="tenant_id" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    <option value="">Global (Semua Properti)</option>
                    <?php foreach ($tenants as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">API Endpoint URL</label>
                <input type="url" name="endpoint_url" placeholder="https://api.provider.com/v2/sync" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">API Key / Secret Token</label>
                <input type="text" name="api_key" placeholder="Masukkan token API..." class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono">
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeIntModal()" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-bold">Hubungkan API</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function openIntModal() {
        const el = document.getElementById('intModal');
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeIntModal() {
        const el = document.getElementById('intModal');
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
</script>
<?= $this->endSection() ?>

