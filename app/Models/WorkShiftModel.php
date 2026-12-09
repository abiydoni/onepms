<?php

namespace App\Models;

use CodeIgniter\Model;

class WorkShiftModel extends Model
{
    protected $table            = 'pms_work_shifts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'start_time',
        'end_time',
        'break_minutes',
        'is_overnight',
        'color',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getAllOrdered(): array
    {
        $rows = $this->orderBy('sort_order', 'ASC')
            ->orderBy('start_time', 'ASC')
            ->findAll();

        foreach ($rows as &$r) {
            $start = strtotime('2000-01-01 ' . $r['start_time']);
            $end   = strtotime('2000-01-01 ' . $r['end_time']);
            if (! empty($r['is_overnight']) || $end <= $start) {
                $end += 86400;
            }
            $totalMins = max(0, (int) round(($end - $start) / 60) - (int) ($r['break_minutes'] ?? 0));
            $r['net_hours'] = round($totalMins / 60, 1);
        }
        unset($r);

        return $rows;
    }

    public function getActiveList(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('start_time', 'ASC')
            ->findAll();
    }
}
