<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<?php
    $isUp = ($uptime_stats['current_status'] ?? 'UP') === 'UP';
    $slaDisplay = $uptime_stats['sla_pct'] !== null ? number_format((float) $uptime_stats['sla_pct'], 2) . '%' : '100%';
?>

<!-- Row 1: Top Telemetry Strip (Server/OS, Database/Buffer, Disk/Backup Age, Sessions/Platform) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <!-- 1. Server, Host CPU/RAM & Measured Availability -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= esc(lang('SuperAdmin.measured_availability')) ?></p>
                <div class="flex items-center gap-2 mt-1.5">
                    <span class="w-2.5 h-2.5 rounded-full <?= $isUp ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' ?>"></span>
                    <span class="text-xl font-extrabold text-slate-900"><?= esc($slaDisplay) ?></span>
                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold <?= $isUp ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                        <?= esc($uptime_stats['current_status'] ?? 'UP') ?>
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">
                    <?= esc(lang('SuperAdmin.health_checks_count', ['count' => (int) ($uptime_stats['total_checks'] ?? 1)])) ?>
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fa-solid fa-server text-lg"></i>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span>
                <?= esc(lang('SuperAdmin.cpu_load')) ?>:
                <strong class="<?= ((float) ($os_posture['cpu_pct'] ?? 0)) > 85 ? 'text-rose-600' : 'text-slate-800' ?>">
                    <?= $os_posture['cpu_pct'] !== null ? esc($os_posture['cpu_pct']) . '%' : 'N/A' ?>
                </strong>
            </span>
            <span>
                <?= esc(lang('SuperAdmin.physical_ram')) ?>:
                <strong class="text-slate-800">
                    <?= $os_posture['ram_total_gb'] !== null ? esc($os_posture['ram_used_gb']) . '/' . esc($os_posture['ram_total_gb']) . ' GB' : esc($server['memory_peak_mb']) . ' MB' ?>
                </strong>
            </span>
        </div>
    </div>

    <!-- 2. Database, Buffer Pool & Connection Pool -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= esc(lang('SuperAdmin.database_server')) ?></p>
                <p class="text-xl font-extrabold text-slate-900 mt-1.5">
                    <?= esc($database['latency_ms']) ?> <span class="text-xs font-semibold text-emerald-600">ms</span>
                    <span class="text-xs font-bold text-indigo-600 ml-1">· Hit <?= esc($database['buffer_hit_rate']) ?>%</span>
                </p>
                <p class="text-[11px] text-slate-500 mt-1 truncate max-w-[200px]" title="<?= esc($database['version']) ?>">
                    <?= esc($database['version']) ?> · Up <?= esc($database['uptime']) ?>
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class="fa-solid fa-database text-lg"></i>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span><?= esc(lang('SuperAdmin.conn_pool_usage', ['used' => $database['connections'], 'max' => $database['max_connections']])) ?></span>
            <span><strong class="text-indigo-700"><?= number_format((float) $database['total_mb'], 2) ?> MB</strong> · <?= (int) $database['table_count'] ?> tbl</span>
        </div>
    </div>

    <!-- 3. Disk & Backup Staleness (>24h alert) -->
    <div class="bg-white rounded-2xl border <?= ! empty($backup_health['is_stale']) ? 'border-rose-300 ring-1 ring-rose-100' : 'border-slate-200/80' ?> p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= esc(lang('SuperAdmin.disk_backup')) ?></p>
                <p class="text-xl font-extrabold text-slate-900 mt-1.5"><?= esc($server['disk_used_pct']) ?>% <span class="text-xs font-semibold text-slate-400"><?= esc(lang('SuperAdmin.used')) ?></span></p>
                <p class="text-[11px] text-slate-500 mt-1"><?= esc(lang('SuperAdmin.available_of', ['free' => $server['disk_free_gb'], 'total' => $server['disk_total_gb']])) ?></p>
            </div>
            <div class="w-11 h-11 rounded-xl <?= ! empty($backup_health['is_stale']) ? 'bg-rose-50 text-rose-600' : 'bg-blue-50 text-blue-600' ?> flex items-center justify-center">
                <i class="fa-solid fa-hard-drive text-lg"></i>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-500"><?= esc(lang('SuperAdmin.backup_snapshot')) ?></span>
            <a href="<?= base_url('security') ?>" class="font-bold <?= ! empty($backup_health['is_stale']) ? 'text-rose-600' : 'text-emerald-600' ?> hover:underline">
                <?php if (! empty($backup_health['is_stale'])): ?>
                    <i class="fa-solid fa-triangle-exclamation mr-0.5"></i><?= esc(lang('SuperAdmin.backup_age_warn')) ?>
                <?php else: ?>
                    <?= esc(lang('SuperAdmin.backup_fresh', ['hours' => $backup_health['age_hours'], 'mb' => $backup_health['total_mb']])) ?>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- 4. Active Sessions, Tenants & API Health -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= esc(lang('SuperAdmin.active_sessions_title')) ?></p>
                <p class="text-xl font-extrabold text-slate-900 mt-1.5">
                    <?= (int) $sessions['unique_users'] ?> <span class="text-xs font-semibold text-slate-400">user (<?= (int) $sessions['active_sessions'] ?> sess)</span>
                </p>
                <p class="text-[11px] text-slate-500 mt-1">
                    <?= (int) $active_tenants ?>/<?= (int) $total_tenants ?> <?= esc(lang('SuperAdmin.active_properties')) ?> ·
                    API <strong class="<?= count($int_alerts) > 0 ? 'text-amber-600' : 'text-emerald-600' ?>"><?= (int) $int_connected ?>/<?= (int) $int_total ?></strong>
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class="fa-solid fa-users-viewfinder text-lg"></i>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span><?= esc(lang('SuperAdmin.paid_billing')) ?></span>
            <span class="font-bold text-slate-800">Rp <?= number_format((float) $subscription_paid, 0, ',', '.') ?></span>
        </div>
    </div>
</div>

<!-- Row 2: Urgent Operational Monitoring (Night Audit, Active Sessions + Failed Logins, App Error Logs) -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
    <!-- Panel 1: Night Audit & Business Date Status per Property -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.night_audit_title')) ?></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-600">
                    <?= esc(lang('SuperAdmin.system_calendar')) ?>: <?= esc($night_audit['system_date']) ?>
                </span>
            </div>
            <p class="text-[11px] text-slate-500 mb-3"><?= esc(lang('SuperAdmin.night_audit_sub')) ?></p>

            <div class="space-y-2 max-h-56 overflow-y-auto sa-scrollbar pr-1">
                <?php foreach ($night_audit['items'] as $na): ?>
                    <?php
                        $isLag = $na['status'] === 'LAGGING';
                        $isOk  = $na['status'] === 'ON_TIME';
                        $badgeCls = $isLag
                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                            : ($isOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200');
                    ?>
                    <div class="p-2.5 rounded-xl border <?= $isLag ? 'border-rose-200 bg-rose-50/40' : 'border-slate-100 bg-slate-50/60' ?> flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate"><?= esc($na['branch_name']) ?></div>
                            <div class="text-[10.5px] text-slate-500 font-mono">
                                BizDate: <strong><?= esc($na['business_date'] ?: '-') ?></strong> ·
                                <?= esc(lang('SuperAdmin.last_night_audit')) ?>: <?= $na['last_audit_at'] ? esc(date('d/m H:i', strtotime($na['last_audit_at']))) : esc(lang('SuperAdmin.never_run')) ?>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md border text-[10px] font-extrabold whitespace-nowrap <?= $badgeCls ?>">
                            <?php if ($isLag): ?>
                                <?= esc(lang('SuperAdmin.lagging_days', ['days' => $na['days_behind']])) ?>
                            <?php elseif ($isOk): ?>
                                <?= esc(lang('SuperAdmin.on_time')) ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Panel 2: Active Online Sessions by Property & Failed Logins / Suspicious IPs (24h) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between space-y-4">
        <!-- Online Users by Property -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.active_sessions_title')) ?></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">
                    <?= (int) $sessions['unique_users'] ?> online
                </span>
            </div>
            <p class="text-[11px] text-slate-500 mb-2.5"><?= esc(lang('SuperAdmin.active_sessions_sub', ['users' => $sessions['unique_users'], 'sessions' => $sessions['active_sessions']])) ?></p>

            <?php if (empty($sessions['by_property'])): ?>
                <div class="p-2.5 rounded-xl bg-slate-50 text-[11px] text-slate-400 text-center"><?= esc(lang('SuperAdmin.no_active_sessions')) ?></div>
            <?php else: ?>
                <div class="space-y-1.5">
                    <?php foreach ($sessions['by_property'] as $propName => $uCount): ?>
                        <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-100 text-xs">
                            <span class="font-semibold text-slate-700 truncate"><?= esc($propName) ?></span>
                            <span class="font-extrabold text-indigo-700"><?= (int) $uCount ?> user</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Failed Logins & Suspicious IPs (24h) -->
        <div class="pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between mb-1.5">
                <h3 class="text-xs font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.failed_logins_title')) ?></h3>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $failed_logins['failed_24h'] > 0 ? ($failed_logins['brute_force'] ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') : 'bg-emerald-50 text-emerald-700' ?>">
                    <?= esc(lang('SuperAdmin.failed_24h_badge', ['count' => $failed_logins['failed_24h']])) ?>
                </span>
            </div>

            <?php if (empty($failed_logins['suspicious_ips'])): ?>
                <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100 text-[11px] text-emerald-700 font-medium">
                    <i class="fa-solid fa-shield-check mr-1"></i><?= esc(lang('SuperAdmin.no_failed_logins')) ?>
                </div>
            <?php else: ?>
                <div class="space-y-1.5">
                    <?php foreach ($failed_logins['suspicious_ips'] as $sip): ?>
                        <div class="flex items-center justify-between px-3 py-1.5 rounded-lg border text-[11px] <?= $sip['is_brute'] ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50/60 border-amber-200/70 text-amber-900' ?>">
                            <span class="font-mono font-bold"><?= esc($sip['ip_address']) ?></span>
                            <span class="font-bold">
                                <?= (int) $sip['attempts'] ?> <?= esc(lang('SuperAdmin.attempts')) ?>
                                <?php if ($sip['is_brute']): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] uppercase">Brute Force</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel 3: Application Error Logs (writable/logs) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.app_error_logs_title')) ?></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $app_errors['today_errors'] > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700' ?>">
                    <?= (int) $app_errors['today_errors'] ?> error
                </span>
            </div>
            <p class="text-[11px] text-slate-500 mb-3">
                <?= esc(lang('SuperAdmin.app_error_logs_sub', ['count' => $app_errors['today_errors'], 'kb' => $app_errors['total_size_kb'], 'files' => $app_errors['file_count']])) ?>
            </p>

            <?php if (empty($app_errors['recent_errors'])): ?>
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700 text-center">
                    <i class="fa-solid fa-circle-check mr-1"></i> <?= esc(lang('SuperAdmin.no_recent_errors')) ?>
                </div>
            <?php else: ?>
                <div class="space-y-2 max-h-56 overflow-y-auto sa-scrollbar pr-1">
                    <?php foreach ($app_errors['recent_errors'] as $err): ?>
                        <div class="p-2.5 rounded-xl bg-rose-50/60 border border-rose-200/70 text-[11px]">
                            <div class="flex items-center justify-between text-[10px] font-bold text-rose-700">
                                <span><?= esc($err['level']) ?></span>
                                <span class="font-mono text-rose-500"><?= esc($err['time']) ?></span>
                            </div>
                            <p class="text-slate-700 font-mono text-[10.5px] mt-1 break-words line-clamp-2" title="<?= esc($err['message']) ?>">
                                <?= esc($err['message']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Row 3: Deep Database Diagnostics & Config/Security Posture -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
    <!-- Deep Infrastructure & Database Diagnostics -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.infra_diagnostics')) ?> (<?= esc($database['name']) ?>)</h2>
                <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.infra_subtitle')) ?></p>
            </div>
            <?php $pendingMigCount = count($deep_db['pending_migrations'] ?? []); ?>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border <?= $pendingMigCount > 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                <i class="fa-solid fa-code-branch mr-1"></i>
                <?= $pendingMigCount > 0
                    ? esc(lang('SuperAdmin.migrations_pending', ['count' => $pendingMigCount]))
                    : esc(lang('SuperAdmin.migrations_up_to_date', ['applied' => $deep_db['migrations_applied'], 'total' => $deep_db['migrations_total']])) ?>
            </span>
        </div>

        <!-- DB Deep Counters Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.buffer_pool_hit')) ?></div>
                <div class="text-lg font-extrabold <?= $database['buffer_hit_rate'] >= 95 ? 'text-emerald-600' : 'text-amber-600' ?> mt-0.5">
                    <?= esc($database['buffer_hit_rate']) ?>%
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.active_connections')) ?></div>
                <div class="text-lg font-extrabold text-slate-900 mt-0.5">
                    <?= (int) $database['connections'] ?><span class="text-xs text-slate-400">/<?= (int) $database['max_connections'] ?></span>
                    <span class="text-[10px] font-semibold text-indigo-600">(Peak <?= (int) $database['max_used_conn'] ?>)</span>
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.slow_queries')) ?></div>
                <div class="text-lg font-extrabold <?= $database['slow_queries'] > 0 ? 'text-amber-600' : 'text-emerald-600' ?> mt-0.5">
                    <?= (int) $database['slow_queries'] ?>
                    <span class="text-[10px] font-normal text-slate-400">/ <?= number_format((int) $database['questions']) ?> q</span>
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.long_running_queries')) ?></div>
                <div class="text-lg font-extrabold <?= ! empty($deep_db['long_queries']) ? 'text-rose-600' : 'text-emerald-600' ?> mt-0.5">
                    <?= count($deep_db['long_queries'] ?? []) ?>
                </div>
            </div>
        </div>

        <?php if (! empty($deep_db['long_queries'])): ?>
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs">
                <div class="font-extrabold text-rose-800 mb-1"><i class="fa-solid fa-stopwatch mr-1"></i> <?= esc(lang('SuperAdmin.long_running_queries')) ?></div>
                <?php foreach ($deep_db['long_queries'] as $lq): ?>
                    <div class="font-mono text-[11px] text-rose-700">#<?= esc($lq['id']) ?> (<?= (int) $lq['time'] ?>s) — <?= esc($lq['query']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Largest DB Tables & Fragmentation / PHP Env -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-700">
                    <?= esc(lang('SuperAdmin.largest_tables')) ?>
                </div>
                <table class="w-full text-left text-[11.5px]">
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($top_tables as $tb): ?>
                            <tr>
                                <td class="px-3.5 py-2 font-mono font-semibold text-slate-700"><?= esc($tb['table_name']) ?></td>
                                <td class="px-3 py-2 text-right text-slate-500"><?= number_format((int) $tb['table_rows']) ?> rows</td>
                                <td class="px-3.5 py-2 text-right font-bold text-indigo-700"><?= number_format((float) $tb['size_kb'], 1) ?> KB</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="space-y-3">
                <!-- Fragmentation & Audit Log Size -->
                <div class="rounded-xl border border-slate-200/80 p-3.5">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-700 mb-2">
                        <span><?= esc(lang('SuperAdmin.table_fragmentation')) ?></span>
                        <span class="font-mono text-[10px] text-indigo-600">pms_activity_logs: <?= number_format($deep_db['activity_log_kb'], 1) ?> KB</span>
                    </div>
                    <?php if (empty($deep_db['fragmented_tables'])): ?>
                        <p class="text-[11px] text-emerald-600 font-medium"><i class="fa-solid fa-check mr-1"></i><?= esc(lang('SuperAdmin.no_fragmentation')) ?></p>
                    <?php else: ?>
                        <div class="space-y-1 text-[11px]">
                            <?php foreach (array_slice($deep_db['fragmented_tables'], 0, 3) as $ft): ?>
                                <div class="flex justify-between font-mono">
                                    <span class="text-slate-700"><?= esc($ft['table_name']) ?></span>
                                    <span class="text-amber-600 font-bold">free <?= number_format((float) $ft['free_kb'], 1) ?> KB</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- PHP Extensions & Writable -->
                <div class="rounded-xl border border-slate-200/80 p-3.5">
                    <div class="text-[11px] font-bold text-slate-700 mb-2"><?= esc(lang('SuperAdmin.php_ext_env')) ?> (PHP <?= esc($server['php_version']) ?>)</div>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <?php foreach ($ext_checks as $ext => $ok): ?>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold border <?= $ok ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                                <i class="fa-solid <?= $ok ? 'fa-check' : 'fa-xmark' ?> mr-0.5"></i><?= esc($ext) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500 pt-1.5 border-t border-slate-100">
                        <span><?= esc(lang('SuperAdmin.writable_folder')) ?></span>
                        <strong class="<?= $server['writable_ok'] ? 'text-emerald-600' : 'text-rose-600' ?>">
                            <?= $server['writable_ok'] ? 'OK (Writable)' : 'Permission Error' ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Config/Security Posture Audit + Owner Operational Alerts -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between">
        <div class="space-y-4">
            <!-- Config, SSL & PHP Lifecycle Audit -->
            <div>
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.config_security_audit')) ?></h2>
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    <?php if (empty($os_posture['warnings'])): ?>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                            <i class="fa-solid fa-shield-halved mr-1"></i><?= esc(lang('SuperAdmin.production_ready')) ?>
                        </span>
                    <?php else: ?>
                        <?php foreach ($os_posture['warnings'] as $w): ?>
                            <span class="px-2.5 py-1 rounded-lg border text-[10.5px] font-bold <?= $w['severity'] === 'rose' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i><?= esc($w['label']) ?>
                            </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actionable Operational Alerts -->
            <div class="pt-3 border-t border-slate-100">
                <h3 class="text-xs font-extrabold text-slate-900 mb-2"><?= esc(lang('SuperAdmin.owner_alerts')) ?></h3>
                <div class="space-y-2 max-h-56 overflow-y-auto sa-scrollbar pr-1">
                    <?php if (! empty($int_alerts)): ?>
                        <?php foreach ($int_alerts as $al): ?>
                            <a href="<?= base_url('integrations') ?>" class="block p-2.5 rounded-xl bg-rose-50 border border-rose-200/80 hover:bg-rose-100/70 transition-colors">
                                <div class="flex items-center justify-between text-xs font-bold text-rose-800">
                                    <span><i class="fa-solid fa-plug-circle-exclamation mr-1.5"></i><?= esc($al['provider_name']) ?></span>
                                    <span class="text-[10px] uppercase"><?= esc($al['sync_status']) ?></span>
                                </div>
                                <p class="text-[11px] text-rose-700 mt-0.5 line-clamp-2"><?= esc($al['error_message'] ?: 'API sync error.') ?></p>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (! empty($overdue_invoices)): ?>
                        <?php foreach ($overdue_invoices as $ov): ?>
                            <a href="<?= base_url('subscriptions') ?>" class="block p-2.5 rounded-xl bg-amber-50 border border-amber-200/80 hover:bg-amber-100/70 transition-colors">
                                <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                                    <span><i class="fa-solid fa-file-invoice-dollar mr-1.5"></i><?= esc($ov['invoice_no']) ?></span>
                                    <span class="text-[10px]">OVERDUE</span>
                                </div>
                                <p class="text-[11px] text-amber-700 mt-0.5"><?= esc($ov['tenant_name']) ?> · Rp <?= number_format((float) $ov['total_amount'], 0, ',', '.') ?></p>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (empty($int_alerts) && empty($overdue_invoices)): ?>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700 text-center">
                            <i class="fa-solid fa-circle-check mr-1"></i> <?= esc(lang('SuperAdmin.all_services_ok')) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 gap-2">
            <a href="<?= base_url('access') ?>" class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold text-center">
                <i class="fa-solid fa-sliders mr-1"></i> <?= esc(lang('SuperAdmin.property_access_btn')) ?>
            </a>
            <a href="<?= base_url('security') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold text-center">
                <i class="fa-solid fa-cloud-arrow-down mr-1"></i> <?= esc(lang('SuperAdmin.backup_db_btn')) ?>
            </a>
        </div>
    </div>
</div>

<!-- Row 4: Tenant License & Feature Entitlements + Recent System Logs -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <!-- Tenant License & Feature Access Overview -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.tenant_license_title')) ?></h2>
                <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.tenant_license_sub')) ?></p>
            </div>
            <a href="<?= base_url('properties') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                <?= esc(lang('SuperAdmin.manage_properties')) ?>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                        <th class="px-5 py-3"><?= esc(lang('SuperAdmin.col_property_tenant')) ?></th>
                        <th class="px-4 py-3"><?= esc(lang('SuperAdmin.col_plan_license')) ?></th>
                        <th class="px-4 py-3"><?= esc(lang('SuperAdmin.col_feature_access')) ?></th>
                        <th class="px-5 py-3 text-right"><?= esc(lang('SuperAdmin.col_action')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($tenants as $t): ?>
                        <?php $isCustom = ($t['feature_access_mode'] ?? 'ALL') === 'CUSTOM'; ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900"><?= esc($t['name']) ?></div>
                                <div class="text-[10.5px] text-slate-400 font-mono"><?= esc($t['property_code']) ?> · <?= esc($t['property_type']) ?> · <?= esc($t['city']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-800"><?= esc($t['plan_code'] ?? 'PRO') ?> · <span class="<?= $t['license_status'] === 'ACTIVE' ? 'text-emerald-600' : 'text-amber-600' ?>"><?= esc($t['license_status']) ?></span></div>
                                <div class="text-[10px] text-slate-400"><?= esc(lang('SuperAdmin.valid_until')) ?> <?= esc($t['license_expires_at'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <?php if ($isCustom): ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <?= esc(lang('SuperAdmin.restricted_badge')) ?> (<?= (int) $t['enabled_features'] ?>/<?= (int) $total_menu_items ?> <?= esc(lang('SuperAdmin.features')) ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <?= esc(lang('SuperAdmin.all_features_badge')) ?> (<?= (int) $total_menu_items ?>)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="<?= base_url('access?tenant_id=' . $t['id']) ?>"
                                   class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white text-[11px] font-bold transition-colors">
                                    <?= esc(lang('SuperAdmin.configure_features')) ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent System Audit Feed -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.system_activity_log')) ?></h2>
                <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.audit_events_sub')) ?></p>
            </div>
            <a href="<?= base_url('security') ?>" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"><?= esc(lang('SuperAdmin.view_all')) ?></a>
        </div>
        <div class="divide-y divide-slate-100 flex-1 overflow-y-auto max-h-80">
            <?php if (empty($recent_logs)): ?>
                <div class="p-6 text-center text-xs text-slate-400"><?= esc(lang('SuperAdmin.no_activity_yet')) ?></div>
            <?php else: ?>
                <?php foreach ($recent_logs as $log): ?>
                    <div class="px-5 py-3 hover:bg-slate-50/70">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-slate-100 text-slate-700"><?= esc($log['action']) ?></span>
                            <span class="text-[10px] text-slate-400"><?= esc($log['created_at']) ?></span>
                        </div>
                        <p class="text-xs font-semibold text-slate-800 mt-1 line-clamp-2"><?= esc($log['summary']) ?></p>
                        <p class="text-[10px] text-slate-400 mt-0.5"><?= esc($log['username'] ?: 'System') ?> · <?= esc($log['ip_address'] ?: '-') ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
