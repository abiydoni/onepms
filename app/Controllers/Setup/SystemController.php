<?php

namespace App\Controllers\Setup;

use App\Controllers\Accounting\AuditController;
use App\Controllers\BaseController;

use App\Models\PmsModuleModel;
use App\Models\PmsSubMenuModel;
use App\Models\PmsMenuItemModel;

class SystemController extends BaseController
{
    public function index()
    {
        if ($resp = $this->guardSystemAccess()) {
            return $resp;
        }

        $tab = $this->request->getGet('tab') ?? 'menu';
        
        $data = array_merge($this->viewData, [
            'title' => 'System Management',
            'tab'   => $tab
        ]);

        if ($tab === 'menu') {
            $moduleModel  = new PmsModuleModel();
            $subMenuModel = new PmsSubMenuModel();
            $itemModel    = new PmsMenuItemModel();

            $modules = $moduleModel->withDeleted(false)->orderBy('sort_order')->findAll();
            foreach ($modules as &$mod) {
                $subs = $subMenuModel->where('module_id', $mod['id'])->orderBy('sort_order')->findAll();
                foreach ($subs as &$sub) {
                    $sub['items'] = $itemModel->where('sub_menu_id', $sub['id'])->orderBy('sort_order')->findAll();
                }
                $mod['sub_menus'] = $subs;
            }
            $data['modules'] = $modules;
        } elseif ($tab === 'role') {
            return redirect()->to('setup/users/permissions');
        } elseif ($tab === 'lang') {
            $data['langs'] = $this->getLanguageStats();
        } elseif ($tab === 'logs') {
            $data['logs'] = $this->getRecentLogs();

            $db           = \Config\Database::connect();
            $actSearch    = trim((string) $this->request->getGet('aq'));
            $actAction    = trim((string) $this->request->getGet('action'));
            $actTable     = trim((string) $this->request->getGet('table'));
            $actUserId    = (int) ($this->request->getGet('user_id') ?: 0);

            $aqb = $db->table('pms_activity_logs')->orderBy('id', 'DESC');
            if ($actAction !== '') {
                $aqb->where('action', $actAction);
            }
            if ($actTable !== '') {
                $aqb->where('table_name', $actTable);
            }
            if ($actUserId > 0) {
                $aqb->where('user_id', $actUserId);
            }
            if ($actSearch !== '') {
                $aqb->groupStart()
                    ->like('username', $actSearch)
                    ->orLike('summary', $actSearch)
                    ->orLike('table_name', $actSearch)
                    ->orLike('record_id', $actSearch)
                    ->orLike('new_data', $actSearch)
                ->groupEnd();
            }

            $data['activity_logs']    = $aqb->limit(100)->get()->getResultArray();
            $data['activity_tables']  = array_column($db->table('pms_activity_logs')->select('table_name')->distinct()->orderBy('table_name', 'ASC')->get()->getResultArray(), 'table_name');
            $data['activity_users']   = $db->table('pms_users')->select('id, username, full_name')->where('deleted_at', null)->orderBy('full_name', 'ASC')->get()->getResultArray();
            $data['activity_filters'] = [
                'aq'      => $actSearch,
                'action'  => $actAction,
                'table'   => $actTable,
                'user_id' => $actUserId,
            ];
        } elseif ($tab === 'backup') {
            $data['backups']            = $this->getBackups();
            $data['storage_used']       = array_reduce($data['backups'], fn($c, $i) => $c + $i['raw_size'], 0);
            $data['migration_status']   = $this->getMigrationStatus();
            $data['seed_reset_summary'] = AuditController::getNonSeededResetPreview();
        }

        return view('setup/system/index', $data);
    }

    /**
     * Parse the language directories to calculate translation progress.
     */
    protected function getLanguageStats(): array
    {
        helper('filesystem');
        $langDir = APPPATH . 'Language';
        
        $baseLang = 'en'; // Assume EN is the base
        $baseFiles = get_filenames($langDir . '/' . $baseLang);
        $baseKeysCount = 0;
        
        if ($baseFiles) {
            foreach ($baseFiles as $file) {
                if (str_ends_with($file, '.php')) {
                    $langArray = require $langDir . '/' . $baseLang . '/' . $file;
                    if (is_array($langArray)) {
                        array_walk_recursive($langArray, function() use (&$baseKeysCount) { $baseKeysCount++; });
                    }
                }
            }
        }
        
        $langs = [
            'id' => ['name' => 'Indonesian (Bahasa Indonesia)', 'flag' => '🇮🇩'],
            'en' => ['name' => 'English (US)', 'flag' => '🇺🇸'],
        ];
        
        $stats = [];
        foreach ($langs as $code => $info) {
            $files = get_filenames($langDir . '/' . $code);
            $keysCount = 0;
            $fileCount = 0;
            
            if ($files) {
                foreach ($files as $file) {
                    if (str_ends_with($file, '.php')) {
                        $fileCount++;
                        $langArray = require $langDir . '/' . $code . '/' . $file;
                        if (is_array($langArray)) {
                            array_walk_recursive($langArray, function() use (&$keysCount) { $keysCount++; });
                        }
                    }
                }
            }
            
            $progress = $baseKeysCount > 0 ? min(100, round(($keysCount / $baseKeysCount) * 100)) : 0;
            if ($code === $baseLang) $progress = 100;
            
            $stats[] = [
                'code' => $code,
                'name' => $info['name'],
                'progress' => $progress,
                'active' => true,
                'flag' => $info['flag'],
                'files' => $fileCount
            ];
        }
        
        return $stats;
    }

    /**
     * Parse CI4 log files from writable/logs
     */
    protected function getRecentLogs(): array
    {
        helper('filesystem');
        $logDir = WRITEPATH . 'logs';
        $files = get_filenames($logDir);
        
        if (!$files) return [];
        
        // Filter and sort log files (newest first)
        $logFiles = array_filter($files, fn($f) => str_starts_with($f, 'log-') && str_ends_with($f, '.log'));
        rsort($logFiles);
        
        $parsedLogs = [];
        $colors = ['ERROR' => 'rose', 'WARNING' => 'amber', 'INFO' => 'blue', 'DEBUG' => 'slate', 'CRITICAL' => 'purple'];
        
        foreach ($logFiles as $file) {
            $content = file_get_contents($logDir . '/' . $file);
            // Example format: ERROR - 2026-04-28 08:15:22 --> Message
            preg_match_all('/^(ERROR|WARNING|INFO|DEBUG|CRITICAL)\s+-\s+([0-9]{4}-[0-9]{2}-[0-9]{2}\s[0-9]{2}:[0-9]{2}:[0-9]{2})\s+-->\s+(.*)$/m', $content, $matches, PREG_SET_ORDER);
            
            // Since matches are from start of file, we reverse to get newest first
            $matches = array_reverse($matches);
            
            foreach ($matches as $match) {
                $parsedLogs[] = [
                    'level' => $match[1],
                    'time'  => $match[2],
                    'msg'   => htmlspecialchars(trim(mb_strimwidth($match[3], 0, 100, '...'))),
                    'user'  => 'System', // Log format doesn't natively include IP unless customized
                    'color' => $colors[$match[1]] ?? 'slate'
                ];
                if (count($parsedLogs) >= 50) break 2;
            }
        }
        
        return $parsedLogs;
    }

    /**
     * Read backup files from writable/backups
     */
    protected function getBackups(): array
    {
        helper('filesystem');
        $backupDir = WRITEPATH . 'backups';
        if (!is_dir($backupDir)) return [];
        
        $files = get_filenames($backupDir);
        if (!$files) return [];
        
        $backups = [];
        foreach ($files as $file) {
            if (str_ends_with($file, '.sql') || str_ends_with($file, '.zip')) {
                $path = $backupDir . '/' . $file;
                $stat = stat($path);
                $size = $stat['size'];
                
                // Format size
                if ($size >= 1048576) {
                    $sizeStr = number_format($size / 1048576, 2) . ' MB';
                } elseif ($size >= 1024) {
                    $sizeStr = number_format($size / 1024, 2) . ' KB';
                } else {
                    $sizeStr = $size . ' bytes';
                }
                
                $type = str_contains($file, 'manual') ? 'Manual' : 'Automated';
                
                $backups[] = [
                    'file' => $file,
                    'type' => $type,
                    'size' => $sizeStr,
                    'raw_size' => $size,
                    'date' => date('Y-m-d H:i:s', $stat['mtime'])
                ];
            }
        }
        
        // Sort by date desc
        usort($backups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
        
        return $backups;
    }

    /**
     * Inspect pending vs applied CodeIgniter 4 migrations.
     */
    protected function getMigrationStatus(): array
    {
        try {
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace('App');
            $all     = $migrate->findMigrations();
            $history = $migrate->getHistory('default');

            $appliedVersions = [];
            $appliedClasses  = [];
            foreach ($history as $h) {
                $ver = is_object($h) ? ($h->version ?? '') : ($h['version'] ?? '');
                $cls = is_object($h) ? ($h->class ?? '') : ($h['class'] ?? '');
                if ($ver !== '') {
                    $appliedVersions[(string) $ver] = true;
                }
                if ($cls !== '') {
                    $appliedClasses[(string) $cls] = true;
                }
            }

            $pending = [];
            foreach ($all as $uid => $mig) {
                $migVersion = (string) ($mig->version ?? '');
                $migClass   = (string) ($mig->class ?? '');
                $isApplied  = ($migVersion !== '' && isset($appliedVersions[$migVersion]))
                    || ($migClass !== '' && isset($appliedClasses[$migClass]));
                if (! $isApplied) {
                    $pending[] = [
                        'version' => $migVersion ?: (string) $uid,
                        'name'    => basename((string) ($mig->path ?? $uid)),
                    ];
                }
            }

            return [
                'total'         => count($all),
                'applied_count' => count($all) - count($pending),
                'pending_count' => count($pending),
                'pending'       => $pending,
                'error'         => null,
            ];
        } catch (\Throwable $e) {
            return [
                'total'         => 0,
                'applied_count' => 0,
                'pending_count' => 0,
                'pending'       => [],
                'error'         => $e->getMessage(),
            ];
        }
    }

    /**
     * POST /setup/system/database/migrate (SuperAdmin only)
     * Execute all pending CodeIgniter 4 migrations from the Settings UI.
     */
    public function runMigrations()
    {
        $isId = service('request')->getLocale() === 'id';

        if (empty($this->viewData['is_superadmin'])) {
            return redirect()->to('setup/system?tab=backup')->with('error', $isId
                ? 'Hanya Super Administrator yang dapat menjalankan Migrate Database.'
                : 'Only Super Administrators can run Database Migrations.');
        }

        try {
            $before  = $this->getMigrationStatus();
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace(null);
            $migrate->latest();
            $after   = $this->getMigrationStatus();

            $ranCount = max(0, (int) $before['pending_count'] - (int) $after['pending_count']);
            if ($ranCount > 0) {
                $names = implode(', ', array_column($before['pending'], 'name'));
                $msg   = $isId
                    ? "Migrate Database berhasil! {$ranCount} migrasi baru dijalankan ({$names})."
                    : "Database Migration succeeded! {$ranCount} new migration(s) applied ({$names}).";
            } else {
                $msg = $isId
                    ? 'Database sudah up-to-date. Tidak ada file migrasi baru yang perlu dijalankan.'
                    : 'Database is already up-to-date. No pending migrations to run.';
            }

            return redirect()->to('setup/system?tab=backup')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->to('setup/system?tab=backup')->with('error', ($isId ? 'Gagal menjalankan Migrate Database: ' : 'Database Migration failed: ') . $e->getMessage());
        }
    }

    /**
     * POST /setup/system/database/seed (SuperAdmin only)
     * Execute idempotent OnePmsSeeder (includes UsaliCoaSeeder) from the Settings UI.
     */
    public function runSeeds()
    {
        $isId = service('request')->getLocale() === 'id';

        if (empty($this->viewData['is_superadmin'])) {
            return redirect()->to('setup/system?tab=backup')->with('error', $isId
                ? 'Hanya Super Administrator yang dapat menjalankan Database Seeds.'
                : 'Only Super Administrators can run Database Seeds.');
        }

        try {
            @set_time_limit(180);
            $seeder = \Config\Database::seeder();
            $seeder->call('OnePmsSeeder');

            \App\Models\ActivityLogModel::record('SEED', 'database', null, 'Menjalankan OnePmsSeeder dari Settings → System Management');

            $msg = $isId
                ? 'Database Seeds (OnePmsSeeder + UsaliCoaSeeder) berhasil dijalankan! Data master, role, permission & akun default (Super Admin, Admin OnePMS, Admin Property) sudah tersinkron tanpa menimpa data lama.'
                : 'Database Seeds (OnePmsSeeder + UsaliCoaSeeder) executed successfully! Master data, roles, permissions & default admin accounts synced safely.';

            return redirect()->to('setup/system?tab=backup')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->to('setup/system?tab=backup')->with('error', ($isId ? 'Gagal menjalankan Database Seeds: ' : 'Database Seeding failed: ') . $e->getMessage());
        }
    }

    /**
     * Block Admin Property (level 50, non-SuperAdmin & non-Admin OnePMS) from accessing Settings > System.
     */
    private function guardSystemAccess()
    {
        if (! empty($this->viewData['is_superadmin']) || $this->getActorRoleLevel() >= \App\Models\PmsRoleModel::LEVEL_ADMIN_ONEPMS) {
            return null;
        }

        if ($this->getActorRoleLevel() === \App\Models\PmsRoleModel::LEVEL_ADMIN_PROPERTY) {
            $msg = pms_t(
                'Akses ditolak: Admin Property tidak diperbolehkan membuka menu Settings → System.',
                'Access denied: Admin Property is not permitted to access Settings → System.'
            );
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => $msg]);
            }
            return redirect()->to('dashboard')->with('error', $msg);
        }

        return null;
    }
}
