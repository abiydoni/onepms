<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-shield-alt mr-2 text-pms-primary"></i><?= ld('App.sec_page_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2 text-xs">
    <span class="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 font-mono font-bold text-slate-700">
        IP: <?= esc($current_ip) ?>
    </span>
    <?php if (! empty($current_device)): ?>
        <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 font-mono font-bold text-emerald-700">
            <i class="cil-laptop mr-1"></i><?= esc($current_device['device_code']) ?>
        </span>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- Security KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-amber-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-amber-600"><?= ld('App.sec_kpi_pending_dev') ?></div>
        <div class="text-2xl font-black text-amber-700 mt-0.5"><?= (int) ($kpi['pending_dev'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-emerald-600"><?= ld('App.sec_kpi_approved_dev') ?></div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) ($kpi['approved_dev'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-rose-600"><?= ld('App.sec_kpi_blocked_dev') ?></div>
        <div class="text-2xl font-black text-rose-700 mt-0.5"><?= (int) ($kpi['blocked_dev'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-blue-600"><?= ld('App.sec_kpi_ip_rules') ?></div>
        <div class="text-2xl font-black text-blue-700 mt-0.5"><?= (int) ($kpi['ip_rules'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm col-span-2 lg:col-span-1">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.sec_kpi_alerts_24h') ?></div>
        <div class="text-2xl font-black <?= ($kpi['alerts_24h'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-800' ?> mt-0.5"><?= (int) ($kpi['alerts_24h'] ?? 0) ?></div>
    </div>
</div>

<!-- Navigation Tabs -->
<div class="flex flex-wrap gap-2 mb-4 text-xs">
    <a href="<?= base_url('setup/security?tab=devices') ?>" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'devices' ? 'pms-gradient text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-laptop mr-1"></i> <?= ld('App.sec_tab_devices') ?>
    </a>
    <a href="<?= base_url('setup/security?tab=ip') ?>" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'ip' ? 'pms-gradient text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-globe-alt mr-1"></i> <?= ld('App.sec_tab_ip') ?>
    </a>
    <a href="<?= base_url('setup/security?tab=policy') ?>" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'policy' ? 'pms-gradient text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-lock-locked mr-1"></i> <?= ld('App.sec_tab_policy') ?>
    </a>
    <a href="<?= base_url('setup/security?tab=logs') ?>" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'logs' ? 'pms-gradient text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-list mr-1"></i> <?= ld('App.sec_tab_logs') ?>
    </a>
</div>

<?php if ($tab === 'devices'): ?>
<!-- TAB 1: REGISTERED DEVICES -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="font-bold text-slate-700"><?= ld('App.sec_devices_hint') ?></div>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= ! empty($policy['enforce_device_approval']) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
            Device Gate: <?= ! empty($policy['enforce_device_approval']) ? 'ACTIVE' : 'OFF' ?>
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Code</th>
                    <th class="py-2.5 px-3">Device / Browser</th>
                    <th class="py-2.5 px-3">User</th>
                    <th class="py-2.5 px-3">Last IP / Seen</th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.actions') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($devices)): ?>
                    <tr><td colspan="6" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($devices as $d): ?>
                        <?php
                            $stCls = match ($d['status']) {
                                'Approved' => 'bg-emerald-100 text-emerald-700',
                                'Blocked'  => 'bg-rose-100 text-rose-700',
                                default    => 'bg-amber-100 text-amber-800',
                            };
                            $isMine = ! empty($current_device) && (int) $current_device['id'] === (int) $d['id'];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono font-black text-slate-800 whitespace-nowrap">
                                <?= esc($d['device_code']) ?>
                                <?php if ($isMine): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 text-[9px] font-black">THIS PC</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800"><?= esc($d['device_name']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= esc($d['browser_os']) ?><?= ! empty($d['notes']) ? ' · ' . esc($d['notes']) : '' ?></div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-semibold text-slate-700"><?= esc($d['user_full_name'] ?: ($d['user_username'] ?: '-')) ?></div>
                                <?php if (! empty($d['approver_name'])): ?>
                                    <div class="text-[10px] text-slate-400">Approved by <?= esc($d['approver_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-mono text-slate-700"><?= esc($d['last_ip'] ?: '-') ?></div>
                                <div class="text-[10px] text-slate-400"><?= ! empty($d['last_seen_at']) ? date('d/m/Y H:i', strtotime($d['last_seen_at'])) : '-' ?></div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $stCls ?>"><?= esc($d['status']) ?></span>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <?php if ($d['status'] !== 'Approved'): ?>
                                        <form method="post" action="<?= base_url('setup/security/device/approve/' . (int) $d['id']) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10.5px]">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($d['status'] !== 'Blocked' && ! $isMine): ?>
                                        <form method="post" action="<?= base_url('setup/security/device/block/' . (int) $d['id']) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-[10.5px]">Block</button>
                                        </form>
                                    <?php endif; ?>
                                    <button type="button" onclick="openRenameDevice(<?= (int) $d['id'] ?>, '<?= esc($d['device_name'], 'js') ?>', '<?= esc($d['notes'] ?? '', 'js') ?>')"
                                            class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200"><i class="cil-pencil"></i></button>
                                    <?php if (! $isMine): ?>
                                    <form method="post" action="<?= base_url('setup/security/device/delete/' . (int) $d['id']) ?>" onsubmit="return confirm('<?= esc(ld('App.confirm_delete'), 'js') ?>')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"><i class="cil-trash"></i></button>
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

<!-- Rename Device Modal -->
<div id="modal-sec-rename" class="pms-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.edit') ?> Device</h3>
            <button type="button" onclick="pmsCloseModal('modal-sec-rename')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-sec-rename" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Device Name *</label>
                <input type="text" name="device_name" id="sec-dev-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" id="sec-dev-notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="pmsCloseModal('modal-sec-rename')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>
<script>
window.openRenameDevice = function(id, name, notes) {
    document.getElementById('sec-dev-name').value = name || '';
    document.getElementById('sec-dev-notes').value = notes || '';
    document.getElementById('form-sec-rename').action = '<?= base_url('setup/security/device/rename') ?>/' + id;
    pmsOpenModal('modal-sec-rename');
};
</script>

<?php elseif ($tab === 'ip'): ?>
<!-- TAB 2: IP WHITELIST -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 text-xs">
        <h3 class="font-black text-slate-800 text-sm mb-3"><?= ld('App.sec_add_ip_title') ?></h3>
        <form method="post" action="<?= base_url('setup/security/ip/store') ?>" class="space-y-3">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Label *</label>
                <input type="text" name="label" required placeholder="e.g. Wi-Fi ISP Hotel / VPN Office" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-bold text-slate-600">IP / CIDR *</label>
                    <button type="button" onclick="document.getElementById('sec-ip-input').value='<?= esc($current_ip, 'js') ?>'" class="text-[10px] font-bold text-pms-primary hover:underline">Use My IP (<?= esc($current_ip) ?>)</button>
                </div>
                <input type="text" name="ip_or_cidr" id="sec-ip-input" required placeholder="103.10.20.5 or 192.168.1.0/24" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <button type="submit" class="w-full pms-gradient py-2.5 rounded-xl font-bold"><?= ld('App.save') ?></button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-2.5 px-3">Label</th>
                        <th class="py-2.5 px-3">IP / CIDR</th>
                        <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                        <th class="py-2.5 px-3 text-right"><?= ld('App.actions') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php foreach ($ip_rules as $ir): ?>
                        <tr>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800"><?= esc($ir['label']) ?></div>
                                <?php if (! empty($ir['notes'])): ?><div class="text-[10px] text-slate-400"><?= esc($ir['notes']) ?></div><?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-700"><?= esc($ir['ip_or_cidr']) ?></td>
                            <td class="py-2.5 px-3">
                                <form method="post" action="<?= base_url('setup/security/ip/toggle/' . (int) $ir['id']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= ! empty($ir['is_active']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                        <?= ! empty($ir['is_active']) ? 'Active' : 'Disabled' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <form method="post" action="<?= base_url('setup/security/ip/delete/' . (int) $ir['id']) ?>" onsubmit="return confirm('<?= esc(ld('App.confirm_delete'), 'js') ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"><i class="cil-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($tab === 'policy'): ?>
<!-- TAB 3: SECURITY POLICY & 2FA -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <form method="post" action="<?= base_url('setup/security/policy/save') ?>" class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4 text-xs">
        <?= csrf_field() ?>
        <h3 class="font-black text-slate-800 text-sm"><?= ld('App.sec_policy_title') ?></h3>

        <div class="space-y-2.5">
            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                <input type="checkbox" name="enforce_device_approval" value="1" <?= ! empty($policy['enforce_device_approval']) ? 'checked' : '' ?> class="mt-0.5 rounded">
                <div>
                    <div class="font-bold text-slate-800"><?= ld('App.sec_pol_device') ?></div>
                    <div class="text-[11px] text-slate-500"><?= ld('App.sec_pol_device_desc') ?></div>
                </div>
            </label>
            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                <input type="checkbox" name="enforce_ip_whitelist" value="1" <?= ! empty($policy['enforce_ip_whitelist']) ? 'checked' : '' ?> class="mt-0.5 rounded">
                <div>
                    <div class="font-bold text-slate-800"><?= ld('App.sec_pol_ip') ?></div>
                    <div class="text-[11px] text-slate-500"><?= ld('App.sec_pol_ip_desc') ?></div>
                </div>
            </label>
            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                <input type="checkbox" name="allow_localhost" value="1" <?= ! empty($policy['allow_localhost']) ? 'checked' : '' ?> class="mt-0.5 rounded">
                <div>
                    <div class="font-bold text-slate-800"><?= ld('App.sec_pol_localhost') ?></div>
                    <div class="text-[11px] text-slate-500"><?= ld('App.sec_pol_localhost_desc') ?></div>
                </div>
            </label>
            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                <input type="checkbox" name="single_session_per_user" value="1" <?= ! empty($policy['single_session_per_user']) ? 'checked' : '' ?> class="mt-0.5 rounded">
                <div>
                    <div class="font-bold text-slate-800"><?= ld('App.sec_pol_single_sess') ?></div>
                    <div class="text-[11px] text-slate-500"><?= ld('App.sec_pol_single_sess_desc') ?></div>
                </div>
            </label>
        </div>

        <div class="grid grid-cols-3 gap-3 pt-2">
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sec_max_attempts') ?></label>
                <input type="number" name="max_login_attempts" min="3" max="20" value="<?= (int) ($policy['max_login_attempts'] ?? 5) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sec_lockout_mins') ?></label>
                <input type="number" name="lockout_minutes" min="1" max="1440" value="<?= (int) ($policy['lockout_minutes'] ?? 15) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sec_idle_mins') ?></label>
                <input type="number" name="session_idle_minutes" min="0" max="1440" value="<?= (int) ($policy['session_idle_minutes'] ?? 30) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="pms-gradient px-5 py-2.5 rounded-xl font-bold"><?= ld('App.save') ?></button>
        </div>
    </form>

    <!-- Personal 2FA (TOTP Authenticator) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3 text-xs">
        <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
            <i class="cil-lock-locked text-indigo-600"></i> <?= ld('App.sec_2fa_personal_title') ?>
        </h3>
        <p class="text-slate-500 leading-relaxed"><?= ld('App.sec_2fa_personal_desc') ?></p>

        <?php if (! empty($current_user['twofa_enabled']) && ! empty($current_user['twofa_secret'])): ?>
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                <div class="font-black text-emerald-800"><i class="cil-check-circle mr-1"></i>2FA Active</div>
                <div class="text-[11px] text-slate-600">Secret Key (Google Authenticator / Authy):</div>
                <div class="font-mono font-black text-sm text-indigo-800 bg-white px-3 py-2 rounded-lg border border-emerald-200 select-all">
                    <?= esc($current_user['twofa_secret']) ?>
                </div>
                <div class="text-[10px] text-slate-400 break-all font-mono"><?= esc($totp_uri) ?></div>
            </div>
            <form method="post" action="<?= base_url('setup/security/2fa/disable') ?>" onsubmit="return confirm('Disable 2FA?')">
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold"><?= ld('App.sec_2fa_disable_btn') ?></button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= base_url('setup/security/2fa/enable') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-sm">
                    <i class="cil-shield-alt mr-1"></i> <?= ld('App.sec_2fa_enable_btn') ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- TAB 4: SECURITY EVENTS LOG -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Time</th>
                    <th class="py-2.5 px-3">Event</th>
                    <th class="py-2.5 px-3">User</th>
                    <th class="py-2.5 px-3">IP Address</th>
                    <th class="py-2.5 px-3">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($events)): ?>
                    <tr><td colspan="5" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <?php
                            $sevCls = match ($ev['severity']) {
                                'CRITICAL' => 'bg-rose-100 text-rose-700',
                                'WARN'     => 'bg-amber-100 text-amber-800',
                                default    => 'bg-slate-100 text-slate-700',
                            };
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap"><?= esc($ev['created_at']) ?></td>
                            <td class="py-2 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $sevCls ?>"><?= esc($ev['event_type']) ?></span>
                            </td>
                            <td class="py-2 px-3 font-bold text-slate-700 whitespace-nowrap"><?= esc($ev['username'] ?: '-') ?></td>
                            <td class="py-2 px-3 font-mono text-slate-600 whitespace-nowrap"><?= esc($ev['ip_address'] ?: '-') ?></td>
                            <td class="py-2 px-3 text-slate-600"><?= esc($ev['details'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
