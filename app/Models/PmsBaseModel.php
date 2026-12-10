<?php

namespace App\Models;

use CodeIgniter\Model;

class PmsBaseModel extends Model
{
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Automatic audit trail hooks (merged safely in initialize() so child hooks stay intact)
    protected $beforeInsert = ['setCreatedBy'];
    protected $afterInsert  = ['logAuditInsert'];
    protected $beforeUpdate = ['captureAuditBeforeUpdate', 'setUpdatedBy'];
    protected $afterUpdate  = ['logAuditUpdate'];
    protected $beforeDelete = ['captureAuditBeforeDelete'];
    protected $afterDelete  = ['setDeletedByAndLogAudit'];

    /**
     * In-memory cache of table column existence per request.
     *
     * @var array<string, array<string, bool>>
     */
    protected static array $columnCache = [];

    /**
     * Temporary snapshots keyed by table + record id for before/after diff logging.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $auditBeforeSnapshots = [];

    /**
     * Ensure audit hooks are present even if a child model overrides $beforeInsert/$beforeUpdate.
     */
    protected function initialize()
    {
        parent::initialize();

        $this->ensureHook($this->beforeInsert, 'setCreatedBy');
        $this->ensureHook($this->afterInsert, 'logAuditInsert');
        $this->ensureHook($this->beforeUpdate, 'captureAuditBeforeUpdate');
        $this->ensureHook($this->beforeUpdate, 'setUpdatedBy');
        $this->ensureHook($this->afterUpdate, 'logAuditUpdate');
        $this->ensureHook($this->beforeDelete, 'captureAuditBeforeDelete');
        $this->ensureHook($this->afterDelete, 'setDeletedByAndLogAudit');
    }

    private function ensureHook(array &$list, string $method): void
    {
        if (! in_array($method, $list, true)) {
            $list[] = $method;
        }
    }

    protected function resolveCurrentUserId(): ?int
    {
        try {
            $session = service('session');
            if ($session) {
                $uid = $session->get('pms_user_id');
                if (! empty($uid)) {
                    return (int) $uid;
                }
            }
        } catch (\Throwable $e) {
            // CLI / Seeder
        }

        return null;
    }

    protected function tableHasColumn(string $column): bool
    {
        if ($this->table === '') {
            return false;
        }

        if (! isset(self::$columnCache[$this->table])) {
            self::$columnCache[$this->table] = [];
            try {
                foreach ($this->db->getFieldNames($this->table) as $col) {
                    self::$columnCache[$this->table][$col] = true;
                }
            } catch (\Throwable $e) {
                return false;
            }
        }

        return isset(self::$columnCache[$this->table][$column]);
    }

    /**
     * Automatically set created_by and updated_by on insert.
     */
    protected function setCreatedBy(array $data): array
    {
        $userId = $this->resolveCurrentUserId();

        if ($userId && isset($data['data']) && is_array($data['data'])) {
            if ($this->tableHasColumn('created_by') && ! isset($data['data']['created_by'])) {
                $data['data']['created_by'] = $userId;
            }
            if ($this->tableHasColumn('updated_by') && ! isset($data['data']['updated_by'])) {
                $data['data']['updated_by'] = $userId;
            }
        }

        return $data;
    }

    /**
     * Automatically set updated_by on update.
     */
    protected function setUpdatedBy(array $data): array
    {
        $userId = $this->resolveCurrentUserId();

        if ($userId && isset($data['data']) && is_array($data['data']) && $this->tableHasColumn('updated_by')) {
            $data['data']['updated_by'] = $userId;
        }

        return $data;
    }

    /**
     * Snapshot existing row(s) right before update for audit diffing.
     */
    protected function captureAuditBeforeUpdate(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        if (! empty($ids) && $this->table !== '' && $this->table !== 'pms_activity_logs') {
            try {
                $rows = $this->db->table($this->table)
                    ->whereIn($this->primaryKey, $ids)
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $pk = (string) ($row[$this->primaryKey] ?? '');
                    if ($pk !== '') {
                        $this->auditBeforeSnapshots['upd_' . $pk] = $row;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        return $data;
    }

    /**
     * Snapshot existing row(s) right before delete for audit logging.
     */
    protected function captureAuditBeforeDelete(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        if (! empty($ids) && $this->table !== '' && $this->table !== 'pms_activity_logs') {
            try {
                $rows = $this->db->table($this->table)
                    ->whereIn($this->primaryKey, $ids)
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $pk = (string) ($row[$this->primaryKey] ?? '');
                    if ($pk !== '') {
                        $this->auditBeforeSnapshots['del_' . $pk] = $row;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        return $data;
    }

    /**
     * Write CREATE audit log after insert.
     */
    protected function logAuditInsert(array $data): array
    {
        if (empty($data['result']) || $this->table === 'pms_activity_logs') {
            return $data;
        }

        $id      = $data['id'] ?? null;
        $payload = isset($data['data']) && is_array($data['data']) ? $data['data'] : [];
        ActivityLogModel::record('CREATE', $this->table, $id, $this->buildAuditSummary('CREATE', $id, $payload), null, $payload);

        return $data;
    }

    /**
     * Write UPDATE audit log after update with changed fields only.
     */
    protected function logAuditUpdate(array $data): array
    {
        if (empty($data['result']) || $this->table === 'pms_activity_logs') {
            return $data;
        }

        $ids     = (array) ($data['id'] ?? []);
        $newVals = isset($data['data']) && is_array($data['data']) ? $data['data'] : [];

        if (empty($ids)) {
            ActivityLogModel::record('UPDATE', $this->table, null, $this->buildAuditSummary('UPDATE', null, $newVals), null, $newVals);
            return $data;
        }

        foreach ($ids as $id) {
            $snapKey = 'upd_' . $id;
            $oldFull = $this->auditBeforeSnapshots[$snapKey] ?? null;
            unset($this->auditBeforeSnapshots[$snapKey]);

            $oldDiff = null;
            if (is_array($oldFull)) {
                $oldDiff = [];
                foreach (array_keys($newVals) as $k) {
                    if (array_key_exists($k, $oldFull)) {
                        $oldDiff[$k] = $oldFull[$k];
                    }
                }
            }

            ActivityLogModel::record(
                'UPDATE',
                $this->table,
                $id,
                $this->buildAuditSummary('UPDATE', $id, $newVals, $oldFull),
                $oldDiff,
                $newVals
            );
        }

        return $data;
    }

    /**
     * Populate deleted_by on soft delete and write DELETE / PURGE audit log.
     */
    protected function setDeletedByAndLogAudit(array $data): array
    {
        if (empty($data['result']) || $this->table === 'pms_activity_logs') {
            return $data;
        }

        $ids    = (array) ($data['id'] ?? []);
        $purge  = ! empty($data['purge']);
        $userId = $this->resolveCurrentUserId();

        if (! $purge && $this->useSoftDeletes && ! empty($ids) && $userId && $this->tableHasColumn('deleted_by')) {
            try {
                $this->db->table($this->table)
                    ->whereIn($this->primaryKey, $ids)
                    ->update(['deleted_by' => $userId]);
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        $action = $purge ? 'PURGE' : 'DELETE';
        if (empty($ids)) {
            ActivityLogModel::record($action, $this->table, null, $this->buildAuditSummary($action, null, []));
            return $data;
        }

        foreach ($ids as $id) {
            $snapKey = 'del_' . $id;
            $oldRow  = $this->auditBeforeSnapshots[$snapKey] ?? null;
            unset($this->auditBeforeSnapshots[$snapKey]);

            ActivityLogModel::record(
                $action,
                $this->table,
                $id,
                $this->buildAuditSummary($action, $id, [], $oldRow),
                $oldRow,
                null
            );
        }

        return $data;
    }

    private function buildAuditSummary(string $action, $id, array $payload, ?array $fallbackRow = null): string
    {
        $src   = ! empty($payload) ? $payload : ($fallbackRow ?? []);
        $label = '';
        foreach (['booking_code', 'code', 'username', 'room_number', 'name', 'first_name', 'description', 'business_date'] as $key) {
            if (! empty($src[$key])) {
                $label = (string) $src[$key];
                break;
            }
        }
        if ($label === '' && is_array($fallbackRow)) {
            foreach (['booking_code', 'code', 'username', 'room_number', 'name', 'first_name', 'description', 'business_date'] as $key) {
                if (! empty($fallbackRow[$key])) {
                    $label = (string) $fallbackRow[$key];
                    break;
                }
            }
        }

        $base = $action . ' ' . $this->table . ($id !== null ? ' #' . $id : '');
        return $label !== '' ? $base . ' (' . mb_substr($label, 0, 80) . ')' : $base;
    }
}
