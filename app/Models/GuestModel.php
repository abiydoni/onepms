<?php

namespace App\Models;


class GuestModel extends PmsBaseModel
{
    protected $table            = 'pms_guests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'title',
        'first_name',
        'last_name',
        'id_type',
        'id_number',
        'nationality',
        'gender',
        'dob',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'company_name',
        'guest_type_id',
        'guest_type',
        'is_member',
        'member_code',
        'membership_level',
        'is_blacklisted',
        'blacklist_reason',
        'blacklisted_at',
        'notes',
    ];

    public function getFilteredGuests(array $filters = []): array
    {
        $builder = $this->db->table('pms_guests g')
            ->select('g.*, gt.code AS gt_code, gt.name AS gt_name, gt.vip_level, gt.badge_color AS gt_color')
            ->join('pms_guest_types gt', 'gt.id = g.guest_type_id AND gt.deleted_at IS NULL', 'left')
            ->where('g.deleted_at', null);

        if (! empty($filters['guest_type_id'])) {
            $builder->where('g.guest_type_id', (int) $filters['guest_type_id']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            if ($filters['status'] === 'blacklisted') {
                $builder->where('g.is_blacklisted', 1);
            } elseif ($filters['status'] === 'normal') {
                $builder->where('g.is_blacklisted', 0);
            } elseif ($filters['status'] === 'vip') {
                $builder->groupStart()
                    ->where('gt.vip_level >', 0)
                    ->orLike('g.guest_type', 'VIP')
                    ->groupEnd();
            } elseif ($filters['status'] === 'member') {
                $builder->where('g.is_member', 1);
            }
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('g.first_name', $q)
                ->orLike('g.last_name', $q)
                ->orLike('g.phone', $q)
                ->orLike('g.email', $q)
                ->orLike('g.id_number', $q)
                ->orLike('g.member_code', $q)
                ->groupEnd();
        }

        return $builder->orderBy('g.id', 'DESC')->get()->getResultArray();
    }

    public function getBlacklistedGuests(?string $q = null): array
    {
        $builder = $this->db->table('pms_guests g')
            ->select('g.*, gt.code AS gt_code, gt.name AS gt_name, gt.vip_level, gt.badge_color AS gt_color')
            ->join('pms_guest_types gt', 'gt.id = g.guest_type_id AND gt.deleted_at IS NULL', 'left')
            ->where('g.deleted_at', null)
            ->where('g.is_blacklisted', 1);

        if ($q) {
            $q = trim($q);
            $builder->groupStart()
                ->like('g.first_name', $q)
                ->orLike('g.last_name', $q)
                ->orLike('g.phone', $q)
                ->orLike('g.id_number', $q)
                ->orLike('g.blacklist_reason', $q)
                ->groupEnd();
        }

        return $builder->orderBy('g.blacklisted_at', 'DESC')
            ->orderBy('g.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
