<?php

namespace App\Models;

class RoomRateBreakdownModel extends PmsBaseModel
{
    protected $table            = 'pms_room_rate_breakdowns';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_rate_id',
        'package_breakdown_id',
        'qty',
        'amount',
        'is_percentage',
    ];

    /**
     * Fetch package breakdowns for one or more room_rate_ids, grouped by room_rate_id.
     */
    public function getGroupedByRoomRateIds(array $roomRateIds = []): array
    {
        $qb = $this->db->table('pms_room_rate_breakdowns rrb')
            ->select('rrb.*, pb.code AS pkg_code, pb.name AS pkg_name, pb.category AS pkg_category,
                pb.coa_id AS pb_coa_id, pb.transaction_type_id,
                tt.code AS tx_code, tt.name AS tx_name, tt.coa_id AS tt_coa_id, tt.credit_coa_id AS tt_credit_coa_id,
                c.code AS coa_code, c.name AS coa_name')
            ->join('pms_package_breakdowns pb', 'pb.id = rrb.package_breakdown_id', 'left')
            ->join('pms_transaction_types tt', 'tt.id = pb.transaction_type_id', 'left')
            ->join('pms_coa c', 'c.id = COALESCE(pb.coa_id, tt.credit_coa_id, tt.coa_id)', 'left', false)
            ->orderBy('rrb.id', 'ASC');

        if (! empty($roomRateIds)) {
            $qb->whereIn('rrb.room_rate_id', array_map('intval', $roomRateIds));
        }

        $rows = $qb->get()->getResultArray();
        $out  = [];
        foreach ($rows as $row) {
            $rrId = (int) ($row['room_rate_id'] ?? 0);
            if ($rrId > 0) {
                $out[$rrId][] = $row;
            }
        }

        return $out;
    }

    /**
     * Replace all package breakdown rows attached to a given room_rate_id.
     *
     * @param array<int, array<string, mixed>> $items
     */
    public function syncForRoomRate(int $roomRateId, array $items): void
    {
        if ($roomRateId <= 0) {
            return;
        }

        $this->db->table($this->table)->where('room_rate_id', $roomRateId)->delete();

        if (empty($items)) {
            return;
        }

        $masterRows = $this->db->table('pms_package_breakdowns')
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();
        $masterById = [];
        foreach ($masterRows as $m) {
            $masterById[(int) $m['id']] = $m;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $pbId = (int) ($item['package_breakdown_id'] ?? 0);
            if ($pbId <= 0 || ! isset($masterById[$pbId])) {
                continue;
            }
            $master = $masterById[$pbId];
            $qty    = max(1, (int) ($item['qty'] ?? 1));
            // Always lock amount & is_percentage strictly to Master Breakdown (non-editable from Room Rate form)
            $amount = max(0.0, round((float) ($master['default_amount'] ?? 0), 2));
            $isPct  = (int) ($master['is_percentage'] ?? 0) === 1 ? 1 : 0;

            if ($amount <= 0) {
                continue;
            }

            $this->db->table($this->table)->insert([
                'room_rate_id'         => $roomRateId,
                'package_breakdown_id' => $pbId,
                'qty'                  => $qty,
                'amount'               => $amount,
                'is_percentage'        => $isPct,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
        }
    }
}
