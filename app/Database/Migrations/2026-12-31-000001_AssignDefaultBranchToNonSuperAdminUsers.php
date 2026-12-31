<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AssignDefaultBranchToNonSuperAdminUsers extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pms_users') || ! $this->db->tableExists('pms_branches')) {
            return;
        }
        if (! $this->db->fieldExists('branch_id', 'pms_users')) {
            return;
        }

        $mainBranch = $this->db->table('pms_branches')
            ->select('id')
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->orderBy('is_main', 'DESC')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()->getRowArray();

        if (! $mainBranch) {
            return;
        }

        $mainBranchId = (int) $mainBranch['id'];

        // Assign main property branch to all non-SuperAdmin users that currently have branch_id IS NULL
        $this->db->query(
            "UPDATE pms_users
             SET branch_id = ?
             WHERE branch_id IS NULL
               AND deleted_at IS NULL
               AND id NOT IN (
                   SELECT ur.user_id
                   FROM pms_user_roles ur
                   JOIN pms_roles r ON r.id = ur.role_id
                   WHERE ur.revoked_at IS NULL AND r.is_superadmin = 1
               )",
            [$mainBranchId]
        );
    }

    public function down()
    {
        // No destructive rollback needed
    }
}
