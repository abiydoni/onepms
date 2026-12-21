<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<!-- 1. Server Uptime & Health Telemetry -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.measured_availability')) ?></span>
            <a href="<?= base_url('health') ?>" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-extrabold hover:underline">
                <?= esc($health['status'] ?? 'UP') ?> · /health
            </a>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1.5"><?= esc($health['uptime_sla']) ?></div>
        <div class="text-[11px] text-slate-500 mt-1">
            <?= (int) ($health['total_checks'] ?? 1) ?> checks · DB Up: <strong><?= esc($health['db_uptime_human']) ?></strong>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.db_engine')) ?></span>
            <i class="fa-solid fa-database text-indigo-500"></i>
        </div>
        <div class="text-lg font-extrabold text-slate-900 mt-1.5 truncate"><?= esc($health['db_version']) ?></div>
        <div class="text-[11px] text-slate-500 mt-1">
            Latensi: <strong class="text-emerald-600"><?= esc($health['db_latency_ms']) ?> ms</strong> · <?= (int) $health['db_tables'] ?> tabel
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.runtime_memory')) ?></span>
            <i class="fa-solid fa-microchip text-blue-500"></i>
        </div>
        <div class="text-lg font-extrabold text-slate-900 mt-1.5">PHP <?= esc($health['php_version']) ?></div>
        <div class="text-[11px] text-slate-500 mt-1">
            RAM: <strong><?= esc($health['memory_usage_mb']) ?> MB</strong> / <?= esc($health['memory_limit']) ?> · CI <?= esc($health['ci_version']) ?>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.disk_storage')) ?></span>
            <i class="fa-solid fa-hard-drive text-amber-500"></i>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1.5"><?= esc($health['disk_used_pct']) ?>%</div>
        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1.5">
            <div class="h-full <?= $health['disk_used_pct'] > 85 ? 'bg-rose-500' : 'bg-indigo-600' ?>" style="width: <?= min(100, (float) $health['disk_used_pct']) ?>%"></div>
        </div>
        <div class="text-[10px] text-slate-400 mt-1">Tersedia <?= esc($health['disk_free_gb']) ?> GB dari <?= esc($health['disk_total_gb']) ?> GB</div>
    </div>
</div>

<!-- 2. Manajemen Pencadangan (Backup) Data -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.db_backup_title')) ?></h2>
                <?php if (! empty($backup_health['is_stale'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-extrabold">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i><?= esc(lang('SuperAdmin.backup_age_warn')) ?>
                    </span>
                <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-extrabold">
                        <?= esc(lang('SuperAdmin.backup_fresh', ['hours' => $backup_health['age_hours'], 'mb' => $backup_health['total_mb']])) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.db_backup_sub')) ?></p>
        </div>
        <form method="post" action="<?= base_url('security/backup/generate') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-cloud-arrow-down"></i> <?= esc(lang('SuperAdmin.create_backup_btn')) ?>
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold tracking-wider text-slate-500">
                    <th class="px-5 py-3">Nama File Backup</th>
                    <th class="px-4 py-3">Waktu Dibuat</th>
                    <th class="px-4 py-3 text-right">Ukuran</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($backups)): ?>
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                            Belum ada file backup tersimpan. Klik <strong>Buat Backup SQL Sekarang</strong> untuk membuat cadangan pertama.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($backups as $bk): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono font-bold text-slate-800">
                                <i class="fa-solid fa-file-code text-indigo-500 mr-2"></i><?= esc($bk['name']) ?>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($bk['created_at']) ?></td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700"><?= number_format((float) $bk['size_kb'], 1) ?> KB</td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= base_url('security/backup/download?file=' . urlencode($bk['name'])) ?>"
                                       class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white text-[11px] font-bold transition-colors">
                                        <i class="fa-solid fa-download mr-1"></i> <?= esc(lang('SuperAdmin.download')) ?>
                                    </a>
                                    <form method="post" action="<?= base_url('security/backup/delete') ?>" class="inline" onsubmit="return confirm('Hapus file backup ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="file" value="<?= esc($bk['name']) ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white text-[11px] font-bold transition-colors">
                                            <i class="fa-solid fa-trash"></i>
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

<!-- 3. Log Audit Aktivitas Sensitif Pengguna -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.audit_log_title')) ?></h2>
            <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.audit_log_sub')) ?></p>
        </div>
        <form method="get" action="<?= base_url('security') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="Search user, summary, IP..."
                   class="px-3 py-1.5 rounded-lg border border-slate-200 w-48">
            <select name="action" class="px-3 py-1.5 rounded-lg border border-slate-200">
                <option value=""><?= esc(lang('SuperAdmin.all_actions')) ?></option>
                <?php foreach ($distinct_actions as $act): ?>
                    <option value="<?= esc($act) ?>" <?= $filters['action'] === $act ? 'selected' : '' ?>><?= esc($act) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold tracking-wider text-slate-500">
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Target Tabel</th>
                    <th class="px-4 py-3">Ringkasan Aktivitas</th>
                    <th class="px-5 py-3 text-right">Alamat IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada log aktivitas yang cocok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                            $actColor = match (strtoupper((string) $log['action'])) {
                                'DELETE'      => 'bg-rose-50 text-rose-700 border-rose-200',
                                'IMPERSONATE' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'BACKUP', 'SYNC' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'LOGIN'       => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default       => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-2.5 text-[11px] font-mono text-slate-500 whitespace-nowrap"><?= esc($log['created_at']) ?></td>
                            <td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap"><?= esc($log['username'] ?: 'System') ?></td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-extrabold <?= $actColor ?>"><?= esc($log['action']) ?></span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500"><?= esc($log['table_name']) ?></td>
                            <td class="px-4 py-2.5 text-slate-700"><?= esc($log['summary']) ?></td>
                            <td class="px-5 py-2.5 text-right font-mono text-[11px] text-slate-500"><?= esc($log['ip_address'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

