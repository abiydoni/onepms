<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;

class LogController extends BaseController
{
    /**
     * Clear all system log files in writable/logs.
     */
    public function clear()
    {
        helper('filesystem');
        $logDir = WRITEPATH . 'logs';
        
        $files = get_filenames($logDir);
        if ($files) {
            foreach ($files as $file) {
                if (str_starts_with($file, 'log-') && str_ends_with($file, '.log')) {
                    unlink($logDir . '/' . $file);
                }
            }
        }
        
        return redirect()->to('setup/system?tab=logs')->with('success', 'Semua system log berhasil dihapus.');
    }
}
