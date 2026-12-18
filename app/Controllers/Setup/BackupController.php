<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;

class BackupController extends BaseController
{
    /**
     * Reusable helper: Generate a full database dump in raw SQL inside WRITEPATH/backups/.
     *
     * @return array{ok:bool,filename?:string,path?:string,size?:int,size_kb?:float,tables?:int,created_at?:string,error?:string}
     */
    public static function createSqlBackup(string $prefix = 'backup_manual'): array
    {
        @ini_set('memory_limit', '256M');
        @set_time_limit(300); // 5 minutes max

        try {
            $db     = \Config\Database::connect();
            $tables = $db->listTables();
            $sql    = "-- OnePMS Database Backup\n";
            $sql   .= "-- Prefix: {$prefix}\n";
            $sql   .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            $sql   .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            $tableCount = 0;
            foreach ($tables as $table) {
                $query = $db->query("SHOW CREATE TABLE " . $db->escapeIdentifiers($table));
                $row   = $query->getRowArray();
                if (! $row || ! isset($row['Create Table'])) {
                    continue;
                }

                $tableCount++;
                $sql .= "DROP TABLE IF EXISTS " . $db->escapeIdentifiers($table) . ";\n";
                $sql .= $row['Create Table'] . ";\n\n";

                $rows = $db->table($table)->get()->getResultArray();
                if (count($rows) > 0) {
                    $sql .= "INSERT INTO " . $db->escapeIdentifiers($table) . " VALUES \n";
                    $values = [];
                    foreach ($rows as $r) {
                        $vals = array_map(static function ($val) use ($db) {
                            return $val === null ? 'NULL' : $db->escape($val);
                        }, array_values($r));
                        $values[] = "(" . implode(', ', $vals) . ")";
                    }
                    $sql .= implode(",\n", $values) . ";\n\n";
                }
            }

            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            $backupDir = WRITEPATH . 'backups';
            if (! is_dir($backupDir)) {
                mkdir($backupDir, 0775, true);
            }

            $safePrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $prefix) ?: 'backup';
            $filename   = $safePrefix . '_' . date('Ymd_His') . '.sql';
            $fullPath   = $backupDir . DIRECTORY_SEPARATOR . $filename;

            $written = file_put_contents($fullPath, $sql);
            if ($written === false || $written <= 0 || ! is_file($fullPath)) {
                return ['ok' => false, 'error' => 'Gagal menulis file backup ke disk.'];
            }

            $size = (int) filesize($fullPath);
            return [
                'ok'         => true,
                'filename'   => $filename,
                'path'       => $fullPath,
                'size'       => $size,
                'size_kb'    => round($size / 1024, 1),
                'tables'     => $tableCount,
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($fullPath)),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Find the latest valid pre-audit backup file for the given hotel business date (YYYY-MM-DD).
     */
    public static function findPreAuditBackup(string $businessDate): ?array
    {
        $safeDate  = preg_replace('/[^0-9\-]/', '', $businessDate);
        $backupDir = WRITEPATH . 'backups';
        if ($safeDate === '' || ! is_dir($backupDir)) {
            return null;
        }

        $pattern = $backupDir . DIRECTORY_SEPARATOR . 'backup_pre_audit_' . $safeDate . '_*.sql';
        $files   = glob($pattern) ?: [];
        if (empty($files)) {
            return null;
        }

        usort($files, static fn (string $a, string $b) => filemtime($b) <=> filemtime($a));
        foreach ($files as $path) {
            if (is_file($path) && filesize($path) > 0) {
                $size = (int) filesize($path);
                return [
                    'filename'   => basename($path),
                    'path'       => $path,
                    'size'       => $size,
                    'size_kb'    => round($size / 1024, 1),
                    'created_at' => date('Y-m-d H:i:s', (int) filemtime($path)),
                ];
            }
        }

        return null;
    }

    /**
     * Generate a full database dump in raw SQL.
     */
    public function generate()
    {
        $result = self::createSqlBackup('backup_manual');
        if (empty($result['ok'])) {
            return redirect()->to('setup/system?tab=backup')->with('error', 'Gagal membuat backup: ' . ($result['error'] ?? 'Unknown error'));
        }

        return redirect()->to('setup/system?tab=backup')->with('success', 'Database backup berhasil dibuat (' . $result['filename'] . ').');
    }

    /**
     * Download a specific backup file.
     */
    public function download()
    {
        $file = $this->request->getGet('file');
        // Simple directory traversal prevention
        if (str_contains($file, '/') || str_contains($file, '\\')) {
            return redirect()->to('setup/system?tab=backup')->with('error', 'Invalid file name.');
        }

        $path = WRITEPATH . 'backups/' . $file;
        if (is_file($path)) {
            return $this->response->download($path, null)->setFileName($file);
        }
        
        return redirect()->to('setup/system?tab=backup')->with('error', 'File backup tidak ditemukan.');
    }

    /**
     * Delete a specific backup file.
     */
    public function delete()
    {
        $file = $this->request->getPost('file');
        if (str_contains($file, '/') || str_contains($file, '\\')) {
            return redirect()->to('setup/system?tab=backup')->with('error', 'Invalid file name.');
        }
        
        $path = WRITEPATH . 'backups/' . $file;
        if (is_file($path)) {
            unlink($path);
        }
        
        return redirect()->to('setup/system?tab=backup')->with('success', 'File backup berhasil dihapus.');
    }

    /**
     * Restore database from a dump.
     */
    public function restore()
    {
        ini_set('memory_limit', '256M');
        set_time_limit(300);
        
        $file = $this->request->getPost('file');
        if (str_contains($file, '/') || str_contains($file, '\\')) {
            return redirect()->to('setup/system?tab=backup')->with('error', 'Invalid file name.');
        }
        
        $path = WRITEPATH . 'backups/' . $file;
        if (is_file($path)) {
            $sql = file_get_contents($path);
            $db = \Config\Database::connect();
            
            // Execute multiple queries at once to handle semicolons inside data
            if ($db->DBDriver === 'MySQLi') {
                $mysqli = $db->connID;
                if ($mysqli->multi_query($sql)) {
                    do {
                        // Store first result set
                        if ($result = $mysqli->store_result()) {
                            $result->free();
                        }
                    } while ($mysqli->more_results() && $mysqli->next_result());
                } else {
                    return redirect()->to('setup/system?tab=backup')->with('error', 'Gagal memulihkan database: ' . $mysqli->error);
                }
            } else {
                // Fallback for non-mysqli drivers
                $queries = explode(";\n", $sql);
                foreach ($queries as $query) {
                    $q = trim($query);
                    if (!empty($q)) {
                        $db->query($q);
                    }
                }
            }
            
            return redirect()->to('setup/system?tab=backup')->with('success', 'Database berhasil di-restore.');
        }
        
        return redirect()->to('setup/system?tab=backup')->with('error', 'File backup tidak ditemukan.');
    }
}
