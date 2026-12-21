<?php

namespace App\Controllers;

use App\Controllers\Setup\BackupController;
use CodeIgniter\CodeIgniter;

class InfoController extends BaseController
{
    private function getCompanyAndProperty(): array
    {
        $db      = \Config\Database::connect();
        $company = $db->tableExists('pms_companies')
            ? ($db->table('pms_companies')->orderBy('id', 'ASC')->get()->getRowArray() ?: [])
            : [];
        $setting = $db->tableExists('pms_property_settings')
            ? ($db->table('pms_property_settings')->orderBy('id', 'ASC')->get()->getRowArray() ?: [])
            : [];

        return [$company, $setting];
    }

    /**
     * Load dynamic App Info & License row from pms_info_licenses (synced with latest changelog version if newer).
     */
    private function getLicenseRecord(): array
    {
        $db  = \Config\Database::connect();
        $row = $db->tableExists('pms_info_licenses')
            ? ($db->table('pms_info_licenses')->orderBy('id', 'ASC')->get()->getRowArray() ?: [])
            : [];

        if ($db->tableExists('pms_info_changelogs')) {
            $latestLog = $db->table('pms_info_changelogs')
                ->where('deleted_at', null)
                ->orderBy('release_date', 'DESC')->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if ($latestLog) {
                $row['latest_changelog_version'] = ltrim((string) $latestLog['version'], 'vV');
                $row['latest_changelog_date']    = $latestLog['release_date'];
                if (empty($row['app_version'])) {
                    $row['app_version'] = $row['latest_changelog_version'];
                }
                if (empty($row['release_date'])) {
                    $row['release_date'] = $row['latest_changelog_date'];
                }
            }
        }

        return $row;
    }

    private function requireSuperAdmin()
    {
        if (empty($this->viewData['is_superadmin'])) {
            return redirect()->back()->with('error', pms_t(
                'Hanya Super Administrator yang dapat mengubah data Info sistem.',
                'Only Super Administrators can modify system Info records.'
            ));
        }
        return null;
    }

    /** GET /info/about */
    public function about()
    {
        $db = \Config\Database::connect();
        [$company, $setting] = $this->getCompanyAndProperty();
        $license = $this->getLicenseRecord();

        $modules = $db->table('pms_modules m')
            ->select('m.module_key, m.name_id, m.name_en, m.icon, COUNT(mi.id) AS page_count')
            ->join('pms_sub_menus sm', 'sm.module_id = m.id AND sm.deleted_at IS NULL', 'left')
            ->join('pms_menu_items mi', 'mi.sub_menu_id = sm.id AND mi.deleted_at IS NULL AND mi.is_active = 1', 'left')
            ->where('m.deleted_at', null)
            ->where('m.is_active', 1)
            ->groupBy('m.id, m.module_key, m.name_id, m.name_en, m.icon')
            ->orderBy('m.sort_order', 'ASC')
            ->get()->getResultArray();

        $stats = [
            'tables'   => count($db->listTables()),
            'modules'  => count($modules),
            'pages'    => array_sum(array_map(fn($r) => (int) ($r['page_count'] ?? 0), $modules)),
            'users'    => (int) $db->table('pms_users')->where('deleted_at', null)->where('is_active', 1)->countAllResults(),
            'rooms'    => (int) $db->table('pms_rooms')->where('deleted_at', null)->where('is_active', 1)->countAllResults(),
            'branches' => $db->tableExists('pms_branches') ? (int) $db->table('pms_branches')->where('deleted_at', null)->where('is_active', 1)->countAllResults() : 1,
        ];

        return view('info/about', array_merge($this->viewData, [
            'title'        => pms_t('Tentang OnePMS', 'About OnePMS'),
            'license'      => $license,
            'ciVersion'    => CodeIgniter::CI_VERSION,
            'phpVersion'   => PHP_VERSION,
            'dbVersion'    => $db->getVersion(),
            'company'      => $company,
            'setting'      => $setting,
            'modules'      => $modules,
            'stats'        => $stats,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** GET /info/system-status */
    public function systemStatus()
    {
        $db      = \Config\Database::connect();
        $license = $this->getLicenseRecord();

        $t0 = microtime(true);
        $db->query('SELECT 1');
        $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);

        $dbName   = $db->getDatabase();
        $tables   = $db->listTables();
        $sizeRow  = $db->query(
            'SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.TABLES WHERE table_schema = ?',
            [$dbName]
        )->getRowArray();
        $dbSizeMb = (float) ($sizeRow['size_mb'] ?? 0);

        $migTotal   = 0;
        $migApplied = 0;
        $migPending = [];
        try {
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace('App');
            $allMig     = $migrate->findMigrations();
            $history    = $migrate->getHistory('default');
            $appliedVer = [];
            $appliedCls = [];
            foreach ($history as $h) {
                $v = is_object($h) ? ($h->version ?? '') : ($h['version'] ?? '');
                $c = is_object($h) ? ($h->class ?? '') : ($h['class'] ?? '');
                if ($v !== '') $appliedVer[(string) $v] = true;
                if ($c !== '') $appliedCls[(string) $c] = true;
            }
            $migTotal = count($allMig);
            foreach ($allMig as $uid => $m) {
                $mv = (string) ($m->version ?? '');
                $mc = (string) ($m->class ?? '');
                if (($mv !== '' && isset($appliedVer[$mv])) || ($mc !== '' && isset($appliedCls[$mc]))) {
                    $migApplied++;
                } else {
                    $migPending[] = basename((string) ($m->path ?? $uid));
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $lastAudit = $db->tableExists('pms_night_audit_logs')
            ? $db->table('pms_night_audit_logs')->orderBy('business_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray()
            : null;

        $backupDir    = WRITEPATH . 'backups';
        $backupFiles  = is_dir($backupDir) ? (glob($backupDir . DIRECTORY_SEPARATOR . '*.sql') ?: []) : [];
        usort($backupFiles, static fn(string $a, string $b) => filemtime($b) <=> filemtime($a));
        $latestBackup = null;
        if (! empty($backupFiles)) {
            $p = $backupFiles[0];
            $latestBackup = [
                'filename'   => basename($p),
                'size_kb'    => round(((int) filesize($p)) / 1024, 1),
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($p)),
            ];
        }
        $preAuditBackup = BackupController::findPreAuditBackup($this->getBusinessDate());

        $dirChecks = [];
        foreach (['cache', 'logs', 'session', 'uploads', 'backups'] as $d) {
            $full = WRITEPATH . $d;
            $dirChecks[] = [
                'name'     => 'writable/' . $d,
                'exists'   => is_dir($full),
                'writable' => is_dir($full) && is_writable($full),
            ];
        }

        $extChecks = [];
        foreach (['mysqli', 'intl', 'mbstring', 'json', 'openssl', 'curl', 'fileinfo'] as $ext) {
            $extChecks[] = ['name' => $ext, 'loaded' => extension_loaded($ext)];
        }

        $security = $db->tableExists('pms_security_settings')
            ? ($db->table('pms_security_settings')->orderBy('id', 'ASC')->get()->getRowArray() ?: [])
            : [];

        return view('info/system_status', array_merge($this->viewData, [
            'title'          => pms_t('Status Sistem', 'System Status'),
            'appVersion'     => (string) ($license['app_version'] ?? '1.0.0'),
            'ciVersion'      => CodeIgniter::CI_VERSION,
            'phpVersion'     => PHP_VERSION,
            'envName'        => ENVIRONMENT,
            'dbName'         => $dbName,
            'dbVersion'      => $db->getVersion(),
            'dbLatencyMs'    => $dbLatencyMs,
            'tableCount'     => count($tables),
            'dbSizeMb'       => $dbSizeMb,
            'businessDate'   => $this->getBusinessDate(),
            'serverDate'     => date('Y-m-d H:i:s'),
            'migTotal'       => $migTotal,
            'migApplied'     => $migApplied,
            'migPending'     => $migPending,
            'lastAudit'      => $lastAudit,
            'backupCount'    => count($backupFiles),
            'latestBackup'   => $latestBackup,
            'preAuditBackup' => $preAuditBackup,
            'dirChecks'      => $dirChecks,
            'extChecks'      => $extChecks,
            'security'       => $security,
            'phpLimits'      => [
                'memory_limit'        => ini_get('memory_limit'),
                'max_execution_time'  => ini_get('max_execution_time') . 's',
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size'       => ini_get('post_max_size'),
                'timezone'            => date_default_timezone_get(),
            ],
        ]));
    }

    // =========================================================================
    // USER GUIDE (100% Dynamic from pms_info_guides + SuperAdmin CRUD)
    // =========================================================================
    public function userGuide()
    {
        $db      = \Config\Database::connect();
        $license = $this->getLicenseRecord();
        $guides  = $db->tableExists('pms_info_guides')
            ? $db->table('pms_info_guides')->where('deleted_at', null)->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];

        return view('info/user_guide', array_merge($this->viewData, [
            'title'      => pms_t('Panduan Pengguna', 'User Guide'),
            'appVersion' => (string) ($license['app_version'] ?? '1.0.0'),
            'guides'     => $guides,
        ]));
    }

    public function storeGuide()
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $titleId = trim((string) $this->request->getPost('title_id'));
        $titleEn = trim((string) $this->request->getPost('title_en')) ?: $titleId;
        $stepsId = trim((string) $this->request->getPost('steps_id'));
        $stepsEn = trim((string) $this->request->getPost('steps_en')) ?: $stepsId;
        if ($titleId === '' || $stepsId === '') {
            return redirect()->back()->with('error', pms_t('Judul dan langkah panduan wajib diisi.', 'Guide title and steps are required.'));
        }

        $now = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('pms_info_guides')->insert([
            'module_key'   => trim((string) $this->request->getPost('module_key')) ?: 'general',
            'icon'         => trim((string) $this->request->getPost('icon')) ?: 'fa-solid fa-book',
            'color'        => trim((string) $this->request->getPost('color')) ?: 'indigo',
            'title_id'     => $titleId,
            'title_en'     => $titleEn,
            'target_route' => trim((string) $this->request->getPost('target_route')) ?: null,
            'steps_id'     => $stepsId,
            'steps_en'     => $stepsEn,
            'sort_order'   => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'    => 1,
            'created_by'   => session('pms_user_id') ?: null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        return redirect()->to('info/user-guide')->with('success', pms_t('Panduan pengguna berhasil ditambahkan.', 'User guide added successfully.'));
    }

    public function updateGuide(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $titleId = trim((string) $this->request->getPost('title_id'));
        $titleEn = trim((string) $this->request->getPost('title_en')) ?: $titleId;
        $stepsId = trim((string) $this->request->getPost('steps_id'));
        $stepsEn = trim((string) $this->request->getPost('steps_en')) ?: $stepsId;
        if ($titleId === '' || $stepsId === '') {
            return redirect()->back()->with('error', pms_t('Judul dan langkah panduan wajib diisi.', 'Guide title and steps are required.'));
        }

        \Config\Database::connect()->table('pms_info_guides')->where('id', $id)->update([
            'module_key'   => trim((string) $this->request->getPost('module_key')) ?: 'general',
            'icon'         => trim((string) $this->request->getPost('icon')) ?: 'fa-solid fa-book',
            'color'        => trim((string) $this->request->getPost('color')) ?: 'indigo',
            'title_id'     => $titleId,
            'title_en'     => $titleEn,
            'target_route' => trim((string) $this->request->getPost('target_route')) ?: null,
            'steps_id'     => $stepsId,
            'steps_en'     => $stepsEn,
            'sort_order'   => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/user-guide')->with('success', pms_t('Panduan pengguna berhasil diperbarui.', 'User guide updated successfully.'));
    }

    public function deleteGuide(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        \Config\Database::connect()->table('pms_info_guides')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/user-guide')->with('success', pms_t('Panduan pengguna berhasil dihapus.', 'User guide deleted.'));
    }

    // =========================================================================
    // FAQ & SUPPORT (100% Dynamic from pms_info_faqs + pms_info_licenses)
    // =========================================================================
    public function faq()
    {
        $db = \Config\Database::connect();
        [$company, $setting] = $this->getCompanyAndProperty();
        $license = $this->getLicenseRecord();
        $faqs    = $db->tableExists('pms_info_faqs')
            ? $db->table('pms_info_faqs')->where('deleted_at', null)->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];

        return view('info/faq', array_merge($this->viewData, [
            'title'   => pms_t('FAQ & Bantuan', 'FAQ & Support'),
            'company' => $company,
            'setting' => $setting,
            'license' => $license,
            'faqs'    => $faqs,
        ]));
    }

    public function storeFaq()
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $qId = trim((string) $this->request->getPost('question_id'));
        $qEn = trim((string) $this->request->getPost('question_en')) ?: $qId;
        $aId = trim((string) $this->request->getPost('answer_id'));
        $aEn = trim((string) $this->request->getPost('answer_en')) ?: $aId;
        if ($qId === '' || $aId === '') {
            return redirect()->back()->with('error', pms_t('Pertanyaan dan jawaban wajib diisi.', 'Question and answer are required.'));
        }

        $now = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('pms_info_faqs')->insert([
            'category'    => trim((string) $this->request->getPost('category')) ?: 'General',
            'question_id' => $qId,
            'question_en' => $qEn,
            'answer_id'   => $aId,
            'answer_en'   => $aEn,
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'   => 1,
            'created_by'  => session('pms_user_id') ?: null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return redirect()->to('info/faq')->with('success', pms_t('FAQ berhasil ditambahkan.', 'FAQ added successfully.'));
    }

    public function updateFaq(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $qId = trim((string) $this->request->getPost('question_id'));
        $qEn = trim((string) $this->request->getPost('question_en')) ?: $qId;
        $aId = trim((string) $this->request->getPost('answer_id'));
        $aEn = trim((string) $this->request->getPost('answer_en')) ?: $aId;
        if ($qId === '' || $aId === '') {
            return redirect()->back()->with('error', pms_t('Pertanyaan dan jawaban wajib diisi.', 'Question and answer are required.'));
        }

        \Config\Database::connect()->table('pms_info_faqs')->where('id', $id)->update([
            'category'    => trim((string) $this->request->getPost('category')) ?: 'General',
            'question_id' => $qId,
            'question_en' => $qEn,
            'answer_id'   => $aId,
            'answer_en'   => $aEn,
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/faq')->with('success', pms_t('FAQ berhasil diperbarui.', 'FAQ updated successfully.'));
    }

    public function deleteFaq(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        \Config\Database::connect()->table('pms_info_faqs')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/faq')->with('success', pms_t('FAQ berhasil dihapus.', 'FAQ deleted.'));
    }

    // =========================================================================
    // RELEASE NOTES / CHANGELOG (100% Dynamic from pms_info_changelogs)
    // =========================================================================
    public function changelog()
    {
        $db       = \Config\Database::connect();
        $license  = $this->getLicenseRecord();
        $releases = $db->tableExists('pms_info_changelogs')
            ? $db->table('pms_info_changelogs')->where('deleted_at', null)
                ->orderBy('release_date', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray()
            : [];

        $recentMigrations = $db->tableExists('migrations')
            ? $db->table('migrations')->orderBy('id', 'DESC')->limit(12)->get()->getResultArray()
            : [];

        return view('info/changelog', array_merge($this->viewData, [
            'title'            => pms_t('Catatan Rilis', 'Release Notes'),
            'appVersion'       => (string) ($license['app_version'] ?? ($releases[0]['version'] ?? '1.0.0')),
            'releases'         => $releases,
            'recentMigrations' => $recentMigrations,
        ]));
    }

    public function storeChangelog()
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $version = trim((string) $this->request->getPost('version'));
        $itemsId = trim((string) $this->request->getPost('items_id'));
        $itemsEn = trim((string) $this->request->getPost('items_en')) ?: $itemsId;
        if ($version === '' || $itemsId === '') {
            return redirect()->back()->with('error', pms_t('Versi dan daftar perubahan wajib diisi.', 'Version and change items are required.'));
        }

        $relDate = trim((string) ($this->request->getPost('release_date') ?: date('Y-m-d')));
        $now     = date('Y-m-d H:i:s');
        $db      = \Config\Database::connect();

        $db->table('pms_info_changelogs')->insert([
            'version'      => $version,
            'release_date' => $relDate,
            'badge_id'     => trim((string) $this->request->getPost('badge_id')) ?: 'Rilis',
            'badge_en'     => trim((string) $this->request->getPost('badge_en')) ?: 'Release',
            'color'        => trim((string) $this->request->getPost('color')) ?: 'indigo',
            'items_id'     => $itemsId,
            'items_en'     => $itemsEn,
            'created_by'   => session('pms_user_id') ?: null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        // Auto-sync current version & release date on pms_info_licenses
        if ($db->tableExists('pms_info_licenses')) {
            $db->table('pms_info_licenses')->where('id >', 0)->update([
                'app_version'  => ltrim($version, 'vV'),
                'release_date' => $relDate,
                'updated_at'   => $now,
            ]);
        }

        return redirect()->to('info/changelog')->with('success', pms_t("Catatan rilis {$version} berhasil ditambahkan.", "Release note {$version} added successfully."));
    }

    public function updateChangelog(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $version = trim((string) $this->request->getPost('version'));
        $itemsId = trim((string) $this->request->getPost('items_id'));
        $itemsEn = trim((string) $this->request->getPost('items_en')) ?: $itemsId;
        if ($version === '' || $itemsId === '') {
            return redirect()->back()->with('error', pms_t('Versi dan daftar perubahan wajib diisi.', 'Version and change items are required.'));
        }

        \Config\Database::connect()->table('pms_info_changelogs')->where('id', $id)->update([
            'version'      => $version,
            'release_date' => trim((string) ($this->request->getPost('release_date') ?: date('Y-m-d'))),
            'badge_id'     => trim((string) $this->request->getPost('badge_id')) ?: 'Rilis',
            'badge_en'     => trim((string) $this->request->getPost('badge_en')) ?: 'Release',
            'color'        => trim((string) $this->request->getPost('color')) ?: 'indigo',
            'items_id'     => $itemsId,
            'items_en'     => $itemsEn,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/changelog')->with('success', pms_t("Catatan rilis {$version} berhasil diperbarui.", "Release note {$version} updated successfully."));
    }

    public function deleteChangelog(int $id)
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        \Config\Database::connect()->table('pms_info_changelogs')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('info/changelog')->with('success', pms_t('Catatan rilis berhasil dihapus.', 'Release note deleted.'));
    }

    // =========================================================================
    // LICENSE & APP PROFILE (100% Dynamic from pms_info_licenses)
    // =========================================================================
    public function license()
    {
        $db = \Config\Database::connect();
        [$company, $setting] = $this->getCompanyAndProperty();
        $license = $this->getLicenseRecord();

        $activeModules = $db->table('pms_modules')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $usage = [
            'rooms_total'  => (int) $db->table('pms_rooms')->where('deleted_at', null)->countAllResults(),
            'rooms_active' => (int) $db->table('pms_rooms')->where('deleted_at', null)->where('is_active', 1)->countAllResults(),
            'users_active' => (int) $db->table('pms_users')->where('deleted_at', null)->where('is_active', 1)->countAllResults(),
            'branches'     => $db->tableExists('pms_branches') ? (int) $db->table('pms_branches')->where('deleted_at', null)->where('is_active', 1)->countAllResults() : 1,
        ];

        return view('info/license', array_merge($this->viewData, [
            'title'         => pms_t('Detail Lisensi', 'License Details'),
            'company'       => $company,
            'setting'       => $setting,
            'license'       => $license,
            'activeModules' => $activeModules,
            'usage'         => $usage,
        ]));
    }

    public function saveLicense()
    {
        if ($deny = $this->requireSuperAdmin()) return $deny;

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $exp = trim((string) $this->request->getPost('expiry_date'));

        $payload = [
            'app_name'           => trim((string) $this->request->getPost('app_name')) ?: 'OnePMS — One Property Management System',
            'app_version'        => ltrim(trim((string) $this->request->getPost('app_version')) ?: '1.4.0', 'vV'),
            'release_date'       => trim((string) ($this->request->getPost('release_date') ?: date('Y-m-d'))),
            'app_description_id' => trim((string) $this->request->getPost('app_description_id')) ?: null,
            'app_description_en' => trim((string) $this->request->getPost('app_description_en')) ?: null,
            'license_key'        => strtoupper(trim((string) $this->request->getPost('license_key'))) ?: 'ONEPMS-ENT-ACTIVE',
            'license_edition'    => trim((string) $this->request->getPost('license_edition')) ?: 'Enterprise All-Modules',
            'license_status'     => strtoupper(trim((string) ($this->request->getPost('license_status') ?: 'ACTIVE'))),
            'licensed_to'        => trim((string) $this->request->getPost('licensed_to')) ?: null,
            'max_rooms'          => max(0, (int) $this->request->getPost('max_rooms')),
            'max_users'          => max(0, (int) $this->request->getPost('max_users')),
            'max_branches'       => max(0, (int) $this->request->getPost('max_branches')),
            'issued_date'        => trim((string) ($this->request->getPost('issued_date') ?: date('Y-m-d'))),
            'expiry_date'        => $exp !== '' ? $exp : null,
            'support_email'      => trim((string) $this->request->getPost('support_email')) ?: null,
            'support_phone'      => trim((string) $this->request->getPost('support_phone')) ?: null,
            'support_notes_id'   => trim((string) $this->request->getPost('support_notes_id')) ?: null,
            'support_notes_en'   => trim((string) $this->request->getPost('support_notes_en')) ?: null,
            'updated_by'         => session('pms_user_id') ?: null,
            'updated_at'         => $now,
        ];

        $existing = $db->table('pms_info_licenses')->orderBy('id', 'ASC')->get()->getRowArray();
        if ($existing) {
            $db->table('pms_info_licenses')->where('id', (int) $existing['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $db->table('pms_info_licenses')->insert($payload);
        }

        return redirect()->back()->with('success', pms_t('Informasi aplikasi & lisensi berhasil diperbarui.', 'Application & license info updated successfully.'));
    }
}
