<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><?= ld('App.system_management') ?></h1>
            <p class="text-sm text-slate-500"><?= ld('App.system_desc') ?></p>
        </div>
        <div class="flex gap-2">
            <button class="bg-white border border-slate-200 text-slate-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-slate-50 transition-colors flex items-center gap-2">
                <i class="cil-reload"></i> <?= ld('App.reset_cache') ?>
            </button>
            <button class="bg-pms-primary text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-pms-primary-dark transition-all shadow-sm flex items-center gap-2">
                <i class="cil-save"></i> <?= ld('App.save_changes') ?>
            </button>
        </div>
    </div>

    <!-- Tabs Container -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex border-b border-slate-100 bg-slate-50/50 p-1">
            <?php 
                $tabs = [
                    'menu'   => ['label' => ld('App.menu_manager'), 'icon' => 'cil-list'],
                    'lang'   => ['label' => ld('App.localization'), 'icon' => 'cil-language'],
                    'logs'   => ['label' => ld('App.system_logs'),  'icon' => 'cil-notes'],
                    'backup' => ['label' => ld('App.backup'),       'icon' => 'cil-storage'],
                ];
            ?>
            <?php foreach ($tabs as $key => $t): ?>
                <a href="<?= base_url('setup/system?tab=' . $key) ?>" 
                   class="flex items-center gap-2 px-6 py-3 rounded-2xl text-sm font-bold transition-all <?= $tab == $key ? 'bg-white text-pms-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' ?>">
                    <i class="<?= $t['icon'] ?>"></i>
                    <?= $t['label'] ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="p-8">
            <?php if ($tab == 'menu'): ?>
                <!-- Menu Manager UI (Mirrored from /setup/system/menus) -->
                <?php if(session('success')): ?>
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-3 text-sm font-medium">
                    <i class="cil-check-circle mr-1"></i><?= esc(session('success')) ?>
                </div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-sm font-medium">
                    <i class="cil-warning mr-1"></i><?= esc(session('error')) ?>
                </div>
                <?php endif; ?>

                <div class="space-y-3">
                <?php foreach($modules as $mod): ?>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <!-- Module Bar -->
                    <div class="flex items-center gap-3 px-5 py-3 bg-slate-800 text-white">
                        <?= pms_render_icon($mod['icon'], 'w-5 h-5', 'text-lg text-blue-400') ?>
                        <span class="font-black text-sm"><?= esc($mod['name_en']) ?></span>
                        <code class="text-[10px] text-slate-400 ml-1"><?= esc($mod['module_key']) ?></code>
                        <?php if(!$mod['is_active']): ?><span class="bg-rose-500 text-white text-[9px] font-black px-2 py-0.5 rounded-full">OFF</span><?php endif; ?>
                        <div class="ml-auto flex gap-2">
                            <button onclick="window.openAddSub(<?= $mod['id'] ?>, '<?= esc($mod['name_en']) ?>')" class="px-3 py-1 bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold rounded-lg transition-colors">
                                <i class="cil-plus"></i> Sub-menu
                            </button>
                            <button onclick="window.openEditModule(<?= htmlspecialchars(json_encode($mod)) ?>)" class="p-1.5 bg-white/10 hover:bg-amber-400 rounded-lg transition-colors">
                                <i class="cil-pencil text-sm"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/system/menus/module/delete/'.$mod['id']) ?>" class="inline">
                                <?= csrf_field() ?>
                                <button type="button" onclick="window.confirmDelete(this.form, 'Hapus module <?= esc($mod['name_en']) ?>?')" class="p-1.5 bg-white/10 hover:bg-rose-500 rounded-lg transition-colors">
                                    <i class="cil-trash text-sm"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <?php foreach($mod['sub_menus'] as $sub): ?>
                    <div class="border-b border-slate-50">
                        <!-- Sub-menu Row -->
                        <div class="flex items-center gap-3 px-5 py-2.5 bg-slate-50">
                            <div class="w-1 h-4 rounded-full bg-blue-400 ml-3 flex-shrink-0"></div>
                            <div class="w-7 h-7 rounded-lg bg-<?= esc($sub['color']) ?>-100 text-<?= esc($sub['color']) ?>-600 flex items-center justify-center text-sm flex-shrink-0">
                                <?= pms_render_icon($sub['icon'], 'w-5 h-5', '') ?>
                            </div>
                            <span class="text-xs font-black text-slate-700"><?= esc($sub['name_en']) ?></span>
                            <code class="text-[9px] text-slate-400"><?= esc($sub['sub_key']) ?></code>
                            <?php if(!$sub['is_active']): ?><span class="bg-rose-100 text-rose-600 text-[9px] font-black px-1.5 py-0.5 rounded">OFF</span><?php endif; ?>
                            <div class="ml-auto flex gap-2 items-center">
                                <button onclick="window.openAddItem(<?= $sub['id'] ?>, '<?= esc($sub['name_en']) ?>')" class="px-2 py-1 bg-blue-100 text-blue-700 text-[10px] font-bold rounded-lg hover:bg-blue-200">
                                    <i class="cil-plus"></i> Item
                                </button>
                                <button onclick="window.openEditSub(<?= htmlspecialchars(json_encode($sub)) ?>)" class="p-1.5 bg-slate-200 text-slate-600 hover:bg-amber-100 hover:text-amber-700 rounded-lg transition-colors">
                                    <i class="cil-pencil text-xs"></i>
                                </button>
                                <form method="post" action="<?= base_url('setup/system/menus/submenu/delete/'.$sub['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="button" onclick="window.confirmDelete(this.form, 'Hapus sub-menu ini?')" class="p-1.5 bg-slate-200 text-slate-600 hover:bg-rose-100 hover:text-rose-600 rounded-lg transition-colors">
                                        <i class="cil-trash text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <!-- Items -->
                        <?php foreach($sub['items'] as $item): ?>
                        <div class="flex items-center gap-3 px-5 py-2 hover:bg-slate-50 group">
                            <div class="w-px h-4 bg-slate-200 ml-12 flex-shrink-0"></div>
                            <?= pms_render_icon($item['icon'], 'w-4 h-4', 'text-slate-400 text-xs flex-shrink-0') ?>
                            <span class="text-xs text-slate-600 flex-1"><?= esc($item['name_en']) ?></span>
                            <code class="text-[9px] text-slate-300"><?= esc($item['item_key']) ?></code>
                            <?php if($item['route']): ?><code class="text-[9px] text-blue-300"><?= esc($item['route']) ?></code><?php endif; ?>
                            <?php if(!$item['is_active']): ?><span class="bg-rose-100 text-rose-600 text-[9px] font-black px-1.5 py-0.5 rounded">OFF</span><?php endif; ?>
                            <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button onclick="window.openEditItem(<?= htmlspecialchars(json_encode($item)) ?>)" class="p-1 bg-slate-100 text-slate-500 hover:bg-amber-100 hover:text-amber-700 rounded-lg"><i class="cil-pencil text-xs"></i></button>
                                <form method="post" action="<?= base_url('setup/system/menus/item/delete/'.$item['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="button" onclick="window.confirmDelete(this.form, 'Hapus item ini?')" class="p-1 bg-slate-100 text-slate-500 hover:bg-rose-100 hover:text-rose-600 rounded-lg">
                                        <i class="cil-trash text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                </div>

            <?php elseif ($tab == 'lang'): ?>
                <!-- Localization UI -->
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-bold text-slate-800"><?= ld('App.localization_setup') ?></h2>
                    <button class="bg-blue-50 text-blue-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-blue-100 transition-colors flex items-center gap-2">
                        <i class="cil-language"></i> <?= ld('App.add_language') ?>
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php if(!empty($langs)): foreach($langs as $l): ?>
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 hover:shadow-md transition-shadow relative overflow-hidden">
                        <?php if($l['active']): ?>
                            <div class="absolute top-0 right-0 bg-emerald-500 text-white text-[9px] font-black px-3 py-1 rounded-bl-lg uppercase tracking-wider"><?= ld('App.active') ?></div>
                        <?php endif; ?>
                        <div class="flex items-center gap-4 mb-6">
                            <div class="text-4xl"><?= $l['flag'] ?></div>
                            <div>
                                <h3 class="font-bold text-slate-800"><?= esc($l['name']) ?></h3>
                                <code class="text-xs text-slate-400 bg-slate-50 px-2 py-0.5 rounded"><?= esc($l['code']) ?></code>
                            </div>
                        </div>
                        <div class="space-y-2 mb-6">
                            <div class="flex justify-between text-xs font-bold text-slate-600">
                                <span><?= ld('App.translation_progress') ?></span>
                                <span><?= $l['progress'] ?>%</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="bg-<?= $l['progress'] == 100 ? 'emerald' : 'blue' ?>-500 h-2 rounded-full" style="width: <?= $l['progress'] ?>%"></div>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1"><?= $l['files'] ?> <?= ld('App.lang_files_indexed') ?></p>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="alert('Language Editor coming soon!')" class="flex-1 py-2 bg-slate-50 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-100 transition-colors"><?= ld('App.edit_translations') ?></button>
                            <button class="p-2 bg-slate-50 text-slate-600 rounded-xl hover:bg-amber-50 hover:text-amber-600 transition-colors"><i class="cil-settings"></i></button>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>

            <?php elseif ($tab == 'logs'): ?>
                <!-- 1. User Activity Audit Trail (Database) -->
                <div class="mb-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                                <i class="cil-history text-pms-primary"></i>
                                <?= esc(ld('App.audit_trail_title')) ?>
                            </h2>
                            <p class="text-xs text-slate-500"><?= esc(ld('App.audit_trail_subtitle')) ?></p>
                        </div>
                    </div>

                    <!-- Filter Bar -->
                    <form method="get" action="<?= base_url('setup/system') ?>" class="bg-slate-50/80 border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center gap-2.5 text-xs">
                        <input type="hidden" name="tab" value="logs">
                        <input type="text" name="aq" value="<?= esc($activity_filters['aq'] ?? '') ?>"
                               placeholder="<?= esc(ld('App.audit_search_placeholder')) ?>"
                               class="flex-1 min-w-[200px] px-3 py-2 bg-white border border-slate-200 rounded-xl">

                        <select name="user_id" class="px-3 py-2 bg-white border border-slate-200 rounded-xl font-semibold">
                            <option value="0"><?= esc(ld('App.audit_all_users')) ?></option>
                            <?php foreach ($activity_users ?? [] as $au): ?>
                                <option value="<?= (int) $au['id'] ?>" <?= (int) ($activity_filters['user_id'] ?? 0) === (int) $au['id'] ? 'selected' : '' ?>>
                                    <?= esc(($au['full_name'] ?: $au['username']) . ' (' . $au['username'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="action" class="px-3 py-2 bg-white border border-slate-200 rounded-xl font-semibold">
                            <option value=""><?= esc(ld('App.audit_all_actions')) ?></option>
                            <?php foreach (['CREATE', 'UPDATE', 'DELETE', 'PURGE', 'LOGIN', 'LOGOUT'] as $act): ?>
                                <option value="<?= $act ?>" <?= ($activity_filters['action'] ?? '') === $act ? 'selected' : '' ?>><?= $act ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select name="table" class="px-3 py-2 bg-white border border-slate-200 rounded-xl font-semibold">
                            <option value=""><?= esc(ld('App.audit_all_tables')) ?></option>
                            <?php foreach ($activity_tables ?? [] as $at): ?>
                                <option value="<?= esc($at) ?>" <?= ($activity_filters['table'] ?? '') === $at ? 'selected' : '' ?>><?= esc($at) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold hover:bg-slate-900">
                            <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
                        </button>
                        <a href="<?= base_url('setup/system?tab=logs') ?>" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 font-bold hover:bg-slate-100">
                            <?= esc(ld('App.reset')) ?>
                        </a>
                    </form>

                    <!-- Audit Trail Row Table -->
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-500 text-[10px] font-black uppercase tracking-wider border-b border-slate-200">
                                        <th class="px-4 py-3">Timestamp</th>
                                        <th class="px-4 py-3">User / IP</th>
                                        <th class="px-4 py-3 w-24">Action</th>
                                        <th class="px-4 py-3"><?= esc(ld('App.audit_table_col')) ?></th>
                                        <th class="px-4 py-3"><?= esc(ld('App.audit_changes_col')) ?></th>
                                        <th class="px-4 py-3 w-24 text-right"><?= esc(ld('App.actions')) ?></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($activity_logs)): ?>
                                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= ld('App.no_data') ?></td></tr>
                                    <?php else: ?>
                                        <?php foreach ($activity_logs as $al): ?>
                                            <?php
                                            $actBadge = match ($al['action']) {
                                                'CREATE' => 'bg-emerald-100 text-emerald-700',
                                                'UPDATE' => 'bg-amber-100 text-amber-800',
                                                'DELETE', 'PURGE' => 'bg-rose-100 text-rose-700',
                                                'LOGIN', 'LOGOUT' => 'bg-sky-100 text-sky-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                            ?>
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="px-4 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                                    <?= esc($al['created_at']) ?>
                                                </td>
                                                <td class="px-4 py-2.5 whitespace-nowrap">
                                                    <div class="font-bold text-slate-800"><?= esc($al['username'] ?: 'System') ?></div>
                                                    <div class="text-[10px] font-mono text-slate-400">
                                                        <?= ! empty($al['user_id']) ? 'UID #' . (int) $al['user_id'] : '' ?>
                                                        <?= ! empty($al['ip_address']) ? ' • ' . esc($al['ip_address']) : '' ?>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-2.5 whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $actBadge ?>"><?= esc($al['action']) ?></span>
                                                </td>
                                                <td class="px-4 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-700">
                                                    <?= esc($al['table_name']) ?><?= ! empty($al['record_id']) ? ' #' . esc($al['record_id']) : '' ?>
                                                </td>
                                                <td class="px-4 py-2.5 text-slate-700"><?= esc($al['summary']) ?></td>
                                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                    <?php if (! empty($al['old_data']) || ! empty($al['new_data'])): ?>
                                                        <button type="button"
                                                                onclick="openAuditDetailModal(<?= htmlspecialchars(json_encode($al), ENT_QUOTES, 'UTF-8') ?>)"
                                                                class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-pms-primary hover:text-white font-bold text-[11px] transition-colors">
                                                            <i class="cil-zoom-in mr-0.5"></i> <?= esc(ld('App.audit_view_diff')) ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-slate-300">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 2. System Error Logs UI (CI4 writable/logs) -->
                <div class="flex items-center justify-between mb-4 pt-4 border-t border-slate-200">
                    <h3 class="text-sm font-bold text-slate-700"><?= esc(ld('App.audit_system_error_logs')) ?></h3>
                    <div class="flex gap-2">
                        <form method="post" action="<?= base_url('setup/system/logs/clear') ?>"
                              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.clear_logs'), 'js') ?>', text: '<?= esc(ld('App.clear_logs_confirm'), 'js') ?>', danger: true })">
                            <?= csrf_field() ?>
                            <button type="submit" class="bg-rose-50 text-rose-600 px-3.5 py-2 rounded-xl text-xs font-bold hover:bg-rose-100 transition-colors flex items-center gap-2">
                                <i class="cil-trash"></i> <?= ld('App.clear_logs') ?>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-100">
                                <th class="px-6 py-4 font-black">Timestamp</th>
                                <th class="px-6 py-4 font-black">Level</th>
                                <th class="px-6 py-4 font-black">Message</th>
                                <th class="px-6 py-4 font-black">User/IP</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-50 font-mono text-xs">
                            <?php if(!empty($logs)): foreach($logs as $lg): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-3 text-slate-500 whitespace-nowrap"><?= $lg['time'] ?></td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 rounded bg-<?= $lg['color'] ?>-50 text-<?= $lg['color'] ?>-600 font-bold">
                                        <?= esc($lg['level']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-slate-700"><?= $lg['msg'] ?></td>
                                <td class="px-6 py-3 text-slate-400"><?= esc($lg['user']) ?></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500"><?= ld('App.no_data') ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <div class="px-6 py-4 border-t border-slate-50 bg-slate-50/50 flex justify-between items-center text-xs text-slate-500">
                        <span><?= ld('App.showing_latest') ?> <?= count($logs ?? []) ?> <?= ld('App.logs') ?></span>
                        <div class="flex gap-1">
                            <button class="px-2 py-1 bg-white border border-slate-200 rounded hover:bg-slate-50" disabled><?= ld('App.prev') ?></button>
                            <button class="px-2 py-1 bg-white border border-slate-200 rounded hover:bg-slate-50" disabled><?= ld('App.next') ?></button>
                        </div>
                    </div>
                </div>

            <?php elseif ($tab == 'backup'): ?>
                <!-- Backup UI -->
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800"><?= ld('App.db_backups') ?></h2>
                        <p class="text-xs text-slate-500"><?= ld('App.backup_desc') ?></p>
                    </div>
                    <form method="post" action="<?= base_url('setup/system/backup/generate') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="bg-emerald-500 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-emerald-600 transition-colors flex items-center gap-2 shadow-sm shadow-emerald-200">
                            <i class="cil-cloud-download"></i> <?= ld('App.generate_backup') ?>
                        </button>
                    </form>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-blue-50 rounded-2xl p-5 border border-blue-100 flex items-start gap-4">
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                            <i class="cil-history text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-blue-600 uppercase tracking-wide"><?= ld('App.last_backup') ?></p>
                            <h4 class="text-lg font-black text-slate-800 mt-0.5"><?= !empty($backups) ? esc($backups[0]['date']) : 'Never' ?></h4>
                            <p class="text-xs text-slate-500 mt-1"><?= !empty($backups) && $backups[0]['type'] == 'Automated' ? ld('App.automated_daily_backup') : '' ?></p>
                        </div>
                    </div>
                    <div class="bg-purple-50 rounded-2xl p-5 border border-purple-100 flex items-start gap-4">
                        <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center flex-shrink-0">
                            <i class="cil-sdcard text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-purple-600 uppercase tracking-wide"><?= ld('App.storage_used') ?></p>
                            <h4 class="text-lg font-black text-slate-800 mt-0.5">
                                <?= (isset($storage_used) && $storage_used >= 1048576) ? number_format($storage_used / 1048576, 2) . ' MB' : (isset($storage_used) ? number_format($storage_used / 1024, 2) . ' KB' : '0 KB') ?>
                            </h4>
                            <p class="text-xs text-slate-500 mt-1"><?= ld('App.across') ?> <?= count($backups ?? []) ?> <?= ld('App.snapshot_files') ?></p>
                        </div>
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100 flex items-start gap-4">
                        <div class="w-10 h-10 rounded-full bg-white text-slate-600 flex items-center justify-center flex-shrink-0 shadow-sm">
                            <i class="cil-settings text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wide"><?= ld('App.auto_backup') ?></p>
                            <h4 class="text-lg font-black text-slate-800 mt-0.5"><?= ld('App.enabled') ?></h4>
                            <p class="text-xs text-slate-500 mt-1"><?= ld('App.runs_daily_midnight') ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-100">
                                <th class="px-6 py-4 font-black"><?= ld('App.filename') ?></th>
                                <th class="px-6 py-4 font-black"><?= ld('App.type') ?></th>
                                <th class="px-6 py-4 font-black"><?= ld('App.size') ?></th>
                                <th class="px-6 py-4 font-black"><?= ld('App.date_created') ?></th>
                                <th class="px-6 py-4 font-black text-right"><?= ld('App.action') ?></th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-50">
                            <?php if(!empty($backups)): foreach($backups as $bk): ?>
                            <tr class="hover:bg-slate-50 transition-colors group">
                                <td class="px-6 py-4 font-bold text-slate-700 font-mono text-xs">
                                    <i class="cil-file text-slate-400 mr-2"></i><?= esc($bk['file']) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded-md <?= $bk['type'] == 'Automated' ? 'bg-slate-100 text-slate-600' : 'bg-blue-50 text-blue-600' ?> text-[10px] font-black uppercase tracking-wide">
                                        <?= ld('App.' . strtolower($bk['type'])) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-500 text-xs"><?= esc($bk['size']) ?></td>
                                <td class="px-6 py-4 text-slate-500 text-xs"><?= esc($bk['date']) ?></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex gap-2 justify-end opacity-0 group-hover:opacity-100 transition-opacity">
                                        <a href="<?= base_url('setup/system/backup/download?file=' . urlencode($bk['file'])) ?>" class="p-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg inline-flex" title="Download"><i class="cil-cloud-download text-sm"></i></a>
                                        
                                        <form method="post" action="<?= base_url('setup/system/backup/restore') ?>" class="inline"
                                              onsubmit="return pmsConfirmSubmit(this, { title: 'Restore Database', text: '<?= esc(ld('App.restore_confirm'), 'js') ?>', icon: 'warning', confirmColor: '#d97706', confirmText: 'Restore' })">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="file" value="<?= esc($bk['file']) ?>">
                                            <button type="submit" class="p-1.5 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded-lg inline-flex" title="Restore"><i class="cil-action-undo text-sm"></i></button>
                                        </form>
                                        
                                        <form method="post" action="<?= base_url('setup/system/backup/delete') ?>" class="inline"
                                              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.delete'), 'js') ?>', text: '<?= esc(ld('App.delete_backup_confirm'), 'js') ?>', danger: true })">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="file" value="<?= esc($bk['file']) ?>">
                                            <button type="submit" class="p-1.5 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg inline-flex" title="<?= ld('App.delete') ?>"><i class="cil-trash text-sm"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500"><?= ld('App.no_backups_found') ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (! empty($is_superadmin)): ?>
                <?php
                $sbIsId    = service('request')->getLocale() === 'id';
                $sbBizDate = ! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d');
                $migStat   = $migration_status ?? ['total' => 0, 'applied_count' => 0, 'pending_count' => 0, 'pending' => [], 'error' => null];
                $seedPrev  = $seed_reset_summary ?? ['protected_count' => 50, 'clear_count' => 0];
                $hasPendingMig = (int) ($migStat['pending_count'] ?? 0) > 0;
                ?>
                <!-- Database Migration + Sandbox Testing Reset & Backdate Card -->
                <div class="mt-6 rounded-2xl border-2 border-rose-200 bg-rose-50/40 overflow-hidden">
                    <div class="px-5 py-3.5 bg-rose-600 text-white flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-widest text-rose-200">
                                <?= $sbIsId ? 'Utilitas Database & Uji Coba (SuperAdmin)' : 'Database & Testing Utility (SuperAdmin)' ?>
                            </div>
                            <h3 class="text-sm font-black mt-0.5 flex items-center gap-1.5">
                                <i class="cil-reload"></i>
                                <?= $sbIsId ? 'Migrate Database, Reset Tabel & Backdate Tanggal Bisnis' : 'Database Migrate, Table Reset & Backdate Business Date' ?>
                            </h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 font-mono text-[11px] font-bold">
                            Biz Date: <?= date('d M Y', strtotime($sbBizDate)) ?>
                        </span>
                    </div>

                    <!-- Section 1: Database Migration (1-Click php spark migrate) -->
                    <div class="px-5 py-4 bg-white border-b border-rose-200 flex flex-wrap items-center justify-between gap-4 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-black text-slate-800 text-xs flex items-center gap-1.5">
                                    <i class="cil-layers text-indigo-600"></i>
                                    <?= $sbIsId ? 'Migrasi Struktur Database (Migrate)' : 'Database Schema Migration' ?>
                                </span>
                                <?php if ($hasPendingMig): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">
                                        <?= (int) $migStat['pending_count'] ?> <?= $sbIsId ? 'Migrasi Belum Dijalankan' : 'Pending Migration(s)' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black">
                                        Up-to-Date (<?= (int) ($migStat['applied_count'] ?? 0) ?>/<?= (int) ($migStat['total'] ?? 0) ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-[11px] text-slate-500">
                                <?php if ($hasPendingMig): ?>
                                    <?= $sbIsId ? 'File migrasi baru siap dijalankan:' : 'Pending migration files:' ?>
                                    <span class="font-mono text-amber-700 font-semibold">
                                        <?= esc(implode(', ', array_column($migStat['pending'] ?? [], 'name'))) ?>
                                    </span>
                                <?php elseif (! empty($migStat['error'])): ?>
                                    <span class="text-rose-600"><?= esc($migStat['error']) ?></span>
                                <?php else: ?>
                                    <?= $sbIsId
                                        ? 'Semua file migrasi database sudah diterapkan di server ini. Klik tombol di kanan jika Anda baru meng-upload migrasi baru.'
                                        : 'All database migrations are applied. Click the button on the right after uploading new migration files.' ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="post" action="<?= base_url('setup/system/database/migrate') ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= $sbIsId ? 'Jalankan Migrate Database?' : 'Run Database Migrations?' ?>', text: '<?= $sbIsId ? 'Semua file migrasi baru akan dijalankan untuk membuat/memperbarui tabel. Data lama tidak akan terhapus.' : 'All pending migrations will be applied to create/update tables. Existing data will not be deleted.' ?>', icon: 'question', confirmColor: '#4f46e5', confirmText: '<?= $sbIsId ? 'Ya, Migrate Sekarang' : 'Yes, Run Migrate' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl <?= $hasPendingMig ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow' : 'bg-slate-800 hover:bg-slate-900 text-white' ?> font-black text-xs inline-flex items-center gap-1.5 transition-colors">
                                    <i class="cil-data-transfer-up"></i>
                                    <?= $sbIsId ? 'Jalankan Migrate Database' : 'Run Database Migrate' ?>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/system/database/seed') ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= $sbIsId ? 'Jalankan Database Seeds?' : 'Run Database Seeds?' ?>', text: '<?= $sbIsId ? 'Menjalankan OnePmsSeeder (termasuk COA USALI, role, permission & akun default Super Admin, Admin OnePMS, Admin Property). Aman & tidak menimpa data transaksi yang ada.' : 'Runs OnePmsSeeder (including USALI COA, roles, permissions & default Super Admin, Admin OnePMS, Admin Property accounts). Safe & preserves existing data.' ?>', icon: 'question', confirmColor: '#0284c7', confirmText: '<?= $sbIsId ? 'Ya, Jalankan Seeds' : 'Yes, Run Seeds' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
                                    <i class="cil-layers"></i>
                                    <?= $sbIsId ? 'Jalankan Seeds' : 'Run Seeds' ?>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Section 2: Reset Data & Backdate -->
                    <form method="post" action="<?= base_url('accounting/audit/reset-sandbox') ?>"
                          onsubmit="return (function(f){ const c=(f.querySelector('input[name=confirm_text]')?.value||'').trim().toUpperCase(); if(c!=='RESET'){ pmsAlert('<?= $sbIsId ? 'Konfirmasi Gagal' : 'Confirmation Required' ?>','<?= $sbIsId ? 'Harap ketik kata RESET terlebih dahulu pada kotak konfirmasi.' : 'Please type RESET in the confirmation box first.' ?>','warning'); return false; } const m=f.querySelector('input[name=reset_mode]:checked')?.value||'full'; const msg=m==='wipe_non_seeded'?'<?= $sbIsId ? 'SEMUA isi tabel non-seed akan dikosongkan dan tanggal bisnis di-backdate. Tabel Seeds & Perangkat Terdaftar tetap aman. Lanjutkan?' : 'ALL non-seeded tables will be emptied and business date backdated. Seeded tables & Registered Devices stay safe. Continue?' ?>':'<?= $sbIsId ? 'Data transaksi terpilih akan dihapus dan tanggal bisnis di-backdate. Yakin melanjutkan?' : 'Selected transactional data will be cleared and business date backdated. Continue?' ?>'; return pmsConfirmSubmit(f,{title:'<?= $sbIsId ? 'Konfirmasi Reset & Backdate' : 'Confirm Reset & Backdate' ?>',text:msg,danger:true,confirmText:'<?= $sbIsId ? 'Ya, Jalankan Reset' : 'Yes, Execute Reset' ?>'}); })(this)"
                          class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_url" value="setup/system?tab=backup">

                        <div class="space-y-3">
                            <div>
                                <label class="block font-black text-slate-700 mb-1.5">
                                    <?= $sbIsId ? 'Pilih Tanggal Bisnis (Backdate)' : 'Select Business Date (Backdate)' ?> *
                                </label>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="date" name="backdate_date" id="sys-sb-backdate" required value="<?= esc($sbBizDate) ?>"
                                           class="flex-1 min-w-[160px] px-3 py-2 border border-slate-300 bg-white rounded-xl font-mono font-bold text-slate-900">
                                    <button type="button" onclick="document.getElementById('sys-sb-backdate').value='<?= date('Y-m-01') ?>'"
                                            class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-[11px]">
                                        <?= $sbIsId ? 'Awal Bulan' : 'Month Start' ?>
                                    </button>
                                    <button type="button" onclick="document.getElementById('sys-sb-backdate').value='<?= date('Y-m-d', strtotime('-1 day')) ?>'"
                                            class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-[11px]">
                                        <?= $sbIsId ? 'Kemarin' : 'Yesterday' ?>
                                    </button>
                                    <button type="button" onclick="document.getElementById('sys-sb-backdate').value='<?= date('Y-m-d') ?>'"
                                            class="px-2.5 py-2 rounded-lg bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-700 font-bold text-[11px]">
                                        <?= $sbIsId ? 'Hari Ini' : 'Today' ?>
                                    </button>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] leading-relaxed">
                                <i class="cil-shield-alt text-emerald-600 mr-1"></i>
                                <strong><?= $sbIsId ? 'Tabel Seeds 100% Aman (' . (int) $seedPrev['protected_count'] . ' tabel):' : 'Seeded Tables 100% Safe (' . (int) $seedPrev['protected_count'] . ' tables):' ?></strong>
                                <?= $sbIsId
                                    ? 'Menu, Role, Permission, User, Perangkat Terdaftar, Property Settings, COA USALI, Room Types, Rooms, Room Rates, Pajak/Service, F&B Menu/Resep, HK Master, Department, dan Shift tetap utuh.'
                                    : 'Menus, Roles, Permissions, Users, Registered Devices, Property Settings, USALI COA, Room Types, Rooms, Rates, Tax/Service, F&B Menus/Recipes, HK Masters, Departments & Shifts stay untouched.' ?>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <label class="flex items-start gap-2 p-2.5 rounded-xl border border-rose-200 bg-white cursor-pointer">
                                <input type="radio" name="reset_mode" value="full" checked
                                       onchange="document.getElementById('sys-sb-revert').classList.add('hidden')" class="mt-0.5 text-rose-600">
                                <div>
                                    <div class="font-bold text-slate-900"><?= $sbIsId ? 'Hapus SEMUA Transaksi, Jurnal, Audit & Reservasi (Kamar → VR)' : 'Clear ALL Transactions, Journals, Audit & Reservations (Rooms → VR)' ?></div>
                                </div>
                            </label>
                            <label class="flex items-start gap-2 p-2.5 rounded-xl border border-slate-200 bg-white cursor-pointer">
                                <input type="radio" name="reset_mode" value="tx_only"
                                       onchange="document.getElementById('sys-sb-revert').classList.remove('hidden')" class="mt-0.5 text-pms-primary">
                                <div>
                                    <div class="font-bold text-slate-900"><?= $sbIsId ? 'Hanya Hapus Jurnal, Folio, Payment & Audit (Pertahankan Reservasi)' : 'Clear Journals, Folios, Payments & Audit Only (Keep Reservations)' ?></div>
                                </div>
                            </label>
                            <label id="sys-sb-revert" class="hidden flex items-center gap-2 pl-6 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="revert_reservations" value="1" class="rounded border-slate-300">
                                <span><?= $sbIsId ? 'Kembalikan reservasi ke Reserved & kamar ke VR' : 'Revert reservations to Reserved & rooms to VR' ?></span>
                            </label>
                            <label class="flex items-start gap-2 p-2.5 rounded-xl border-2 border-red-300 bg-red-50/50 cursor-pointer">
                                <input type="radio" name="reset_mode" value="wipe_non_seeded"
                                       onchange="document.getElementById('sys-sb-revert').classList.add('hidden')" class="mt-0.5 text-red-700">
                                <div>
                                    <div class="font-black text-red-800">
                                        <?= $sbIsId
                                            ? 'Hapus SEMUA Isi Tabel Kecuali Data Seeds (' . (int) $seedPrev['clear_count'] . ' tabel)'
                                            : 'Wipe ALL Tables Except Seeded Data (' . (int) $seedPrev['clear_count'] . ' tables)' ?>
                                    </div>
                                    <div class="text-[10.5px] text-red-700 mt-0.5">
                                        <?= $sbIsId
                                            ? 'Mengosongkan seluruh tabel transaksi & operasional (FO, F&B, HK, Sales, Engineering, HRD, Accounting, Guest, Logs) — hanya menyisakan tabel bawaan Seeds & Perangkat Terdaftar.'
                                            : 'Empties all transactional & module tables (FO, F&B, HK, Sales, Engineering, HRD, Accounting, Guests, Logs) — keeping only Seeded tables & Registered Devices.' ?>
                                    </div>
                                </div>
                            </label>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <input type="text" name="confirm_text" required autocomplete="off"
                                       placeholder="<?= $sbIsId ? 'Ketik RESET untuk konfirmasi' : 'Type RESET to confirm' ?>"
                                       class="flex-1 min-w-[160px] px-3 py-2 border-2 border-rose-200 bg-white rounded-xl font-mono font-black uppercase text-rose-700 focus:border-rose-500 focus:outline-none">
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow inline-flex items-center gap-1.5">
                                    <i class="cil-trash"></i> <?= $sbIsId ? 'Reset & Backdate' : 'Reset & Backdate' ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="flex flex-col items-center justify-center py-20">
                    <img src="https://illustrations.popsy.co/slate/work-from-home.svg" class="w-64 h-64 mb-8 opacity-50 grayscale" alt="Under Construction">
                    <h3 class="text-xl font-bold text-slate-800 mb-2"><?= sprintf(ld('App.module_under_construction'), ucfirst($tab)) ?></h3>
                    <p class="text-slate-500 max-w-md text-center"><?= ld('App.module_under_construction_desc') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
    <!-- ===== MODALS (Placed in extra_content so backdrop blocks header/sidebar/footer) ===== -->
    <?php if ($tab == 'menu'): ?>
        <?php $colorOptions = ['blue','emerald','orange','purple','rose','slate','amber','cyan','yellow']; ?>
        
        <!-- Add Module -->
        <div id="modal-add-module" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i><?= ld('App.add_module') ?></h3>
                    <button type="button" onclick="window.closeModal('modal-add-module')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form method="post" action="<?= base_url('setup/system/menus/module/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <div><label class="label-xs">Module Key*</label><input type="text" name="module_key" required class="input-sm font-mono"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-speedometer" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="1" class="input-sm"></div>
                    </div>
                    <div>
                        <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                        <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="input-sm text-[11px] bg-white">
                        <p class="text-[10px] text-slate-400 mt-1"><?= ld('App.upload_icon_hint') ?></p>
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-add-module')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Module -->
        <div id="modal-edit-module" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i><?= ld('App.edit_module') ?></h3>
                    <button type="button" onclick="window.closeModal('modal-edit-module')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form id="form-edit-module" method="post" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <div><label class="label-xs">Module Key*</label><input id="em-key" type="text" name="module_key" required class="input-sm font-mono"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input id="em-nid" type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input id="em-nen" type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input id="em-icon" type="text" name="icon" oninput="window.previewIconField('em-icon','em-preview')" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input id="em-sort" type="number" name="sort_order" class="input-sm"></div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div id="em-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 flex-shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="window.previewIconUpload(this,'em-preview')" class="w-full text-[11px]">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                        <input id="em-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> <?= ld('App.active') ?>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-edit-module')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Sub-menu -->
        <div id="modal-add-sub" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i>Tambah Sub-menu ke <span id="as-module-name" class="text-pms-primary"></span></h3>
                    <button type="button" onclick="window.closeModal('modal-add-sub')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form method="post" action="<?= base_url('setup/system/menus/submenu/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="module_id" id="as-module-id">
                    <div><label class="label-xs">Sub Key*</label><input type="text" name="sub_key" required class="input-sm font-mono"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-menu" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.color') ?></label>
                            <select name="color" class="input-sm">
                                <?php foreach($colorOptions as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                        <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="input-sm text-[11px] bg-white">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Route</label><input type="text" name="route" placeholder="/path" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="1" class="input-sm"></div>
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-add-sub')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Sub-menu -->
        <div id="modal-edit-sub" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i><?= ld('App.edit_submenu') ?></h3>
                    <button type="button" onclick="window.closeModal('modal-edit-sub')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form id="form-edit-sub" method="post" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <div><label class="label-xs">Sub Key*</label><input id="es-key" type="text" name="sub_key" required class="input-sm font-mono"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input id="es-nid" type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input id="es-nen" type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input id="es-icon" type="text" name="icon" oninput="window.previewIconField('es-icon','es-preview')" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.color') ?></label>
                            <select id="es-color" name="color" class="input-sm">
                                <?php foreach($colorOptions as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div id="es-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 flex-shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="window.previewIconUpload(this,'es-preview')" class="w-full text-[11px]">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Route</label><input id="es-route" type="text" name="route" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input id="es-sort" type="number" name="sort_order" class="input-sm"></div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                        <input id="es-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> <?= ld('App.active') ?>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-edit-sub')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Item -->
        <div id="modal-add-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i>Tambah Item ke <span id="ai-sub-name" class="text-pms-primary"></span></h3>
                    <button type="button" onclick="window.closeModal('modal-add-item')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form method="post" action="<?= base_url('setup/system/menus/item/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="sub_menu_id" id="ai-sub-id">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Item Key*</label><input type="text" name="item_key" required class="input-sm font-mono"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="1" class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Route (CI4 path)</label><input type="text" name="route" placeholder="setup/users/list" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-circle" class="input-sm"></div>
                    </div>
                    <div>
                        <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                        <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="input-sm text-[11px] bg-white">
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-add-item')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Item -->
        <div id="modal-edit-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i>Edit Menu Item</h3>
                    <button type="button" onclick="window.closeModal('modal-edit-item')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
                </div>
                <form id="form-edit-item" method="post" enctype="multipart/form-data" class="p-5 space-y-3.5">
                    <?= csrf_field() ?>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Item Key*</label><input id="ei-key" type="text" name="item_key" required class="input-sm font-mono"></div>
                        <div><label class="label-xs"><?= ld('App.sort_order') ?></label><input id="ei-sort" type="number" name="sort_order" class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs"><?= ld('App.name_id') ?>*</label><input id="ei-nid" type="text" name="name_id" required class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.name_en') ?>*</label><input id="ei-nen" type="text" name="name_en" required class="input-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label-xs">Route</label><input id="ei-route" type="text" name="route" class="input-sm"></div>
                        <div><label class="label-xs"><?= ld('App.icon_css_or_path') ?></label><input id="ei-icon" type="text" name="icon" oninput="window.previewIconField('ei-icon','ei-preview')" class="input-sm"></div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div id="ei-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 flex-shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <label class="label-xs"><?= ld('App.upload_icon_image') ?></label>
                            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="window.previewIconUpload(this,'ei-preview')" class="w-full text-[11px]">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                        <input id="ei-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> <?= ld('App.active') ?>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="window.closeModal('modal-edit-item')" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-pms-primary text-white shadow-sm"><?= ld('App.save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Audit Detail Modal -->
    <div id="modal-audit-detail" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl mx-4 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-sm text-slate-800 flex items-center gap-2">
                    <i class="cil-history text-pms-primary"></i>
                    <span id="aud-title">Audit Detail</span>
                </h3>
                <button type="button" onclick="window.closeModal('modal-audit-detail')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
            </div>
            <div class="p-5 overflow-y-auto space-y-4 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap gap-4">
                    <div><span class="text-slate-400">User:</span> <strong id="aud-user"></strong></div>
                    <div><span class="text-slate-400">Time:</span> <strong class="font-mono" id="aud-time"></strong></div>
                    <div><span class="text-slate-400">IP:</span> <strong class="font-mono" id="aud-ip"></strong></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="label-xs mb-1 text-rose-600"><?= esc(ld('App.audit_before_label')) ?></div>
                        <pre id="aud-old" class="p-3 rounded-xl bg-rose-50/50 border border-rose-200 text-[11px] font-mono text-slate-700 overflow-x-auto whitespace-pre-wrap max-h-72"></pre>
                    </div>
                    <div>
                        <div class="label-xs mb-1 text-emerald-700"><?= esc(ld('App.audit_after_label')) ?></div>
                        <pre id="aud-new" class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200 text-[11px] font-mono text-slate-700 overflow-x-auto whitespace-pre-wrap max-h-72"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
    .label-xs { display:block; font-size:10px; font-weight:900; color:#475569; margin-bottom:4px; text-transform: uppercase; }
    .input-sm  { width:100%; padding:6px 10px; font-size:12px; border:1px solid #e2e8f0; border-radius:10px; outline:none; }
    .input-sm:focus { border-color:var(--pms-primary); box-shadow:0 0 0 3px rgba(var(--pms-primary),0.1); }
    </style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script>
        window.openModal  = id => typeof pmsOpenModal === 'function' ? pmsOpenModal(id) : document.getElementById(id)?.classList.replace('hidden', 'flex');
        window.closeModal = id => typeof pmsCloseModal === 'function' ? pmsCloseModal(id) : document.getElementById(id)?.classList.replace('flex', 'hidden');

        window.previewIconField = (inputId, previewId) => {
            const val = document.getElementById(inputId)?.value || '';
            const box = document.getElementById(previewId);
            if (!box) return;
            box.innerHTML = typeof pmsRenderIcon === 'function' ? pmsRenderIcon(val, 'w-7 h-7', 'text-xl') : `<i class="${val} text-xl"></i>`;
        };

        window.previewIconUpload = (fileInput, previewId) => {
            const box = document.getElementById(previewId);
            if (!box || !fileInput.files || !fileInput.files[0]) return;
            const url = URL.createObjectURL(fileInput.files[0]);
            box.innerHTML = `<img src="${url}" alt="preview" class="w-7 h-7 object-contain">`;
        };

        window.openEditModule = (mod) => {
            const form = document.getElementById('form-edit-module');
            if(!form) return;
            form.reset();
            form.action = `<?= base_url('setup/system/menus/module/update') ?>/${mod.id}`;
            document.getElementById('em-key').value    = mod.module_key;
            document.getElementById('em-nid').value    = mod.name_id;
            document.getElementById('em-nen').value    = mod.name_en;
            document.getElementById('em-icon').value   = mod.icon || '';
            document.getElementById('em-sort').value   = mod.sort_order || 1;
            document.getElementById('em-active').checked = !!parseInt(mod.is_active);
            window.previewIconField('em-icon', 'em-preview');
            window.openModal('modal-edit-module');
        };

        window.openAddSub = (modId, modName) => {
            document.getElementById('as-module-id').value   = modId;
            document.getElementById('as-module-name').textContent = modName;
            window.openModal('modal-add-sub');
        };

        window.openEditSub = (sub) => {
            const form = document.getElementById('form-edit-sub');
            if(!form) return;
            form.reset();
            form.action = `<?= base_url('setup/system/menus/submenu/update') ?>/${sub.id}`;
            document.getElementById('es-key').value   = sub.sub_key;
            document.getElementById('es-nid').value   = sub.name_id;
            document.getElementById('es-nen').value   = sub.name_en;
            document.getElementById('es-icon').value  = sub.icon || '';
            document.getElementById('es-color').value = sub.color;
            document.getElementById('es-route').value = sub.route || '';
            document.getElementById('es-sort').value  = sub.sort_order || 1;
            document.getElementById('es-active').checked = !!parseInt(sub.is_active);
            window.previewIconField('es-icon', 'es-preview');
            window.openModal('modal-edit-sub');
        };

        window.openAddItem = (subId, subName) => {
            document.getElementById('ai-sub-id').value = subId;
            document.getElementById('ai-sub-name').textContent = subName;
            window.openModal('modal-add-item');
        };

        window.openEditItem = (item) => {
            const form = document.getElementById('form-edit-item');
            if(!form) return;
            form.reset();
            form.action = `<?= base_url('setup/system/menus/item/update') ?>/${item.id}`;
            document.getElementById('ei-key').value   = item.item_key;
            document.getElementById('ei-nid').value   = item.name_id;
            document.getElementById('ei-nen').value   = item.name_en;
            document.getElementById('ei-route').value = item.route || '';
            document.getElementById('ei-icon').value  = item.icon || '';
            document.getElementById('ei-sort').value  = item.sort_order || 1;
            document.getElementById('ei-active').checked = !!parseInt(item.is_active);
            window.previewIconField('ei-icon', 'ei-preview');
            window.openModal('modal-edit-item');
        };

        window.confirmDelete = (form, message) => {
            if (typeof pmsConfirmSubmit === 'function') {
                pmsConfirmSubmit(form, { title: '<?= esc(ld('App.confirm_delete_title'), 'js') ?>', text: message || '<?= esc(ld('App.confirm_delete_text'), 'js') ?>', danger: true });
                return;
            }
            if (confirm(message || '<?= esc(ld('App.confirm_delete_text'), 'js') ?>')) form.submit();
        };

        window.openAuditDetailModal = (al) => {
            var prettyJson = (raw) => {
                if (!raw) return '—';
                try { return JSON.stringify(typeof raw === 'string' ? JSON.parse(raw) : raw, null, 2); }
                catch (e) { return String(raw); }
            };
            document.getElementById('aud-title').textContent = (al.action || '') + ' • ' + (al.table_name || '') + (al.record_id ? ' #' + al.record_id : '');
            document.getElementById('aud-user').textContent  = (al.username || 'System') + (al.user_id ? ' (UID #' + al.user_id + ')' : '');
            document.getElementById('aud-time').textContent  = al.created_at || '-';
            document.getElementById('aud-ip').textContent    = al.ip_address || '-';
            document.getElementById('aud-old').textContent   = prettyJson(al.old_data);
            document.getElementById('aud-new').textContent   = prettyJson(al.new_data);
            window.openModal('modal-audit-detail');
        };

        document.querySelectorAll('[id^="modal-"]').forEach(m => {
            m.onclick = (e) => { if(e.target===m) window.closeModal(m.id); };
        });
    </script>
<?= $this->endSection() ?>
