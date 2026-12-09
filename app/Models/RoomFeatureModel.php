<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomFeatureModel extends Model
{
    protected $table            = 'pms_room_features';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'category',
        'icon',
        'description',
        'sort_order',
        'is_active',
    ];

    /**
     * All room features ordered by category/sort_order, with room type usage count.
     */
    public function getAllWithUsage(?string $category = null): array
    {
        $builder = $this->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC');
        if ($category && in_array($category, ['amenity', 'facility', 'view', 'policy'], true)) {
            $builder->where('category', $category);
        }

        $rows = $builder->findAll();
        if (empty($rows)) {
            return [];
        }

        $counts = $this->db->table('pms_room_type_features rtf')
            ->select('rtf.feature_id, COUNT(*) AS cnt')
            ->join('pms_room_types rt', 'rt.id = rtf.room_type_id AND rt.deleted_at IS NULL', 'inner')
            ->groupBy('rtf.feature_id')
            ->get()
            ->getResultArray();

        $countMap = [];
        foreach ($counts as $c) {
            $countMap[(int) $c['feature_id']] = (int) $c['cnt'];
        }

        foreach ($rows as &$r) {
            $r['usage_count'] = $countMap[(int) $r['id']] ?? 0;
        }
        unset($r);

        return $rows;
    }

    public function getActiveList(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
