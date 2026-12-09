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

    // Event hooks untuk audit trail
    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    /**
     * Otomatis isi created_by & updated_by saat insert
     */
    protected function setCreatedBy(array $data)
    {
        $userId = service('session')->get('pms_user_id');
        
        if ($userId) {
            if (isset($data['data']) && !isset($data['data']['created_by'])) {
                $data['data']['created_by'] = $userId;
            }
            if (isset($data['data']) && !isset($data['data']['updated_by'])) {
                $data['data']['updated_by'] = $userId;
            }
        }
        
        return $data;
    }

    /**
     * Otomatis isi updated_by saat update
     */
    protected function setUpdatedBy(array $data)
    {
        $userId = service('session')->get('pms_user_id');
        
        if ($userId && isset($data['data'])) {
            $data['data']['updated_by'] = $userId;
        }
        
        return $data;
    }
}
