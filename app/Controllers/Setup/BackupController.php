<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;

class BackupController extends BaseController
{
    /**
     * Generate a full database dump in raw SQL.
     */
    public function generate()
    {
        ini_set('memory_limit', '256M');
        set_time_limit(300); // 5 minutes max
        
        $db = \Config\Database::connect();
        $tables = $db->listTables();
        $sql = "-- OnePMS Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        // Disable foreign key checks for restore
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
        
        foreach ($tables as $table) {
            $query = $db->query("SHOW CREATE TABLE " . $db->escapeIdentifiers($table));
            $row = $query->getRowArray();
            
            $sql .= "DROP TABLE IF EXISTS " . $db->escapeIdentifiers($table) . ";\n";
            $sql .= $row['Create Table'] . ";\n\n";
            
            $rows = $db->table($table)->get()->getResultArray();
            if (count($rows) > 0) {
                // Batch inserts for better performance and smaller size
                $sql .= "INSERT INTO " . $db->escapeIdentifiers($table) . " VALUES \n";
                $values = [];
                foreach ($rows as $r) {
                    $vals = array_map(function($val) use ($db) {
                        return $val === null ? 'NULL' : $db->escape($val);
                    }, array_values($r));
                    $values[] = "(" . implode(', ', $vals) . ")";
                }
                $sql .= implode(",\n", $values) . ";\n\n";
            }
        }
        
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        
        $backupDir = WRITEPATH . 'backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }
        
        $filename = 'backup_manual_' . date('Ymd_His') . '.sql';
        file_put_contents($backupDir . '/' . $filename, $sql);
        
        return redirect()->to('setup/system?tab=backup')->with('success', 'Database backup berhasil dibuat.');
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
