<?php

namespace App\Controllers;

class SecurityController extends BaseController
{
    public function index()
    {
        $query = [
            'action' => (string) ($this->request->getGet('action') ?? ''),
            'q'      => (string) ($this->request->getGet('q') ?? ''),
        ];

        $res = $this->api->get('security', $query);
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat data keamanan & backup.');
        }

        $d = $res['data'];

        return view('super_admin/security', array_merge($this->viewData, [
            'sa_nav_active'    => 'security',
            'page_title'       => lang('SuperAdmin.title_security'),
            'logs'             => $d['logs'] ?? [],
            'distinct_actions' => $d['distinct_actions'] ?? [],
            'health'           => $d['health'] ?? [
                'status' => 'DOWN', 'php_version' => '-', 'ci_version' => '-', 'db_version' => '-',
                'db_latency_ms' => 0, 'db_uptime_human' => '-', 'db_connections' => 0, 'db_tables' => 0,
                'memory_usage_mb' => 0, 'memory_limit' => '-', 'disk_used_pct' => 0,
                'disk_free_gb' => 0, 'disk_total_gb' => 0, 'uptime_sla' => '0%',
                'total_checks' => 0, 'external_pings' => 0, 'env' => '-',
            ],
            'os_posture'       => $d['os_posture'] ?? ['warnings' => []],
            'backup_health'    => $d['backup_health'] ?? ['count' => 0, 'total_mb' => 0, 'total_kb' => 0, 'last' => null, 'age_hours' => null, 'is_stale' => true, 'backups' => []],
            'failed_logins'    => $d['failed_logins'] ?? ['failed_24h' => 0, 'suspicious_ips' => [], 'brute_force' => false],
            'backups'          => $d['backups'] ?? [],
            'filters'          => $d['filters'] ?? $query,
        ]));
    }

    public function generateBackup()
    {
        $res = $this->api->post('security/backup/generate');
        if (! $res['ok']) {
            return redirect()->to('/security')->with('error', $res['message'] ?? 'Gagal membuat backup.');
        }
        return redirect()->to('/security')->with('success', $res['message'] ?? 'Backup berhasil dibuat.');
    }

    public function downloadBackup()
    {
        $file = (string) $this->request->getGet('file');
        if ($file === '' || str_contains($file, '/') || str_contains($file, '\\')) {
            return redirect()->to('/security')->with('error', 'Nama file backup tidak valid.');
        }

        $res = $this->api->download('security/backup/download', ['file' => $file]);
        if (! $res['ok']) {
            return redirect()->to('/security')->with('error', $res['message'] ?? 'Gagal mengunduh backup.');
        }

        return $this->response
            ->setHeader('Content-Type', $res['content_type'])
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($file) . '"')
            ->setBody($res['body']);
    }

    public function deleteBackup()
    {
        $file = (string) $this->request->getPost('file');
        $res  = $this->api->post('security/backup/delete', ['file' => $file]);
        if (! $res['ok']) {
            return redirect()->to('/security')->with('error', $res['message'] ?? 'Gagal menghapus backup.');
        }
        return redirect()->to('/security')->with('success', $res['message'] ?? 'File backup berhasil dihapus.');
    }
}

