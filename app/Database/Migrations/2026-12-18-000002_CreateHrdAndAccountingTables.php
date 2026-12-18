<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHrdAndAccountingTables extends Migration
{
    public function up()
    {
        // =====================================================================
        // MODULE 1: HRD (HUMAN RESOURCES)
        // =====================================================================

        // 1. pms_hr_positions
        if (! $this->db->tableExists('pms_hr_positions')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'department_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'code'          => ['type' => 'VARCHAR', 'constraint' => 30],
                'title'         => ['type' => 'VARCHAR', 'constraint' => 120],
                'grade_level'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'base_salary'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'sc_point'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 1.00],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('pms_hr_positions', true);
        }

        // 2. pms_hr_employees
        if (! $this->db->tableExists('pms_hr_employees')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_no'        => ['type' => 'VARCHAR', 'constraint' => 30],
                'user_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'branch_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'department_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'position_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'position_title'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'work_shift_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'full_name'          => ['type' => 'VARCHAR', 'constraint' => 150],
                'nik'                => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'npwp'               => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'gender'             => ['type' => 'ENUM', 'constraint' => ['M', 'F'], 'default' => 'M'],
                'phone'              => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'email'              => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'address'            => ['type' => 'TEXT', 'null' => true],
                'join_date'          => ['type' => 'DATE', 'null' => true],
                'employment_type'    => ['type' => 'ENUM', 'constraint' => ['PERMANENT', 'CONTRACT', 'PROBATION', 'DAILY_WORKER'], 'default' => 'PERMANENT'],
                'employment_status'  => ['type' => 'ENUM', 'constraint' => ['ACTIVE', 'RESIGNED', 'TERMINATED', 'SUSPENDED'], 'default' => 'ACTIVE'],
                'basic_salary'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'allowance_fixed'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'bpjs_deduction'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'tax_deduction'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'sc_point'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 1.00],
                'annual_leave_quota' => ['type' => 'INT', 'constraint' => 4, 'default' => 12],
                'bank_name'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'bank_account_no'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'created_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('employee_no');
            $this->forge->addKey('department_id');
            $this->forge->createTable('pms_hr_employees', true);
        }

        // 3. pms_hr_contracts
        if (! $this->db->tableExists('pms_hr_contracts')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'contract_no'   => ['type' => 'VARCHAR', 'constraint' => 40],
                'employee_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'contract_type' => ['type' => 'ENUM', 'constraint' => ['PKWT', 'PKWTT', 'PROBATION', 'INTERNSHIP', 'DAILY_WORKER'], 'default' => 'PKWT'],
                'start_date'    => ['type' => 'DATE'],
                'end_date'      => ['type' => 'DATE', 'null' => true],
                'salary_agreed' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'        => ['type' => 'ENUM', 'constraint' => ['ACTIVE', 'EXPIRED', 'RENEWED', 'TERMINATED'], 'default' => 'ACTIVE'],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('contract_no');
            $this->forge->createTable('pms_hr_contracts', true);
        }

        // 4. pms_hr_attendances
        if (! $this->db->tableExists('pms_hr_attendances')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'attendance_date' => ['type' => 'DATE'],
                'work_shift_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'check_in'        => ['type' => 'TIME', 'null' => true],
                'check_out'       => ['type' => 'TIME', 'null' => true],
                'status'          => ['type' => 'ENUM', 'constraint' => ['PRESENT', 'LATE', 'ABSENT', 'LEAVE', 'SICK', 'OFF'], 'default' => 'PRESENT'],
                'late_minutes'    => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['employee_id', 'attendance_date']);
            $this->forge->createTable('pms_hr_attendances', true);
        }

        // 5. pms_hr_shift_rosters
        if (! $this->db->tableExists('pms_hr_shift_rosters')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'roster_date'   => ['type' => 'DATE'],
                'work_shift_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'is_off'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'notes'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['employee_id', 'roster_date']);
            $this->forge->createTable('pms_hr_shift_rosters', true);
        }

        // 6. pms_hr_overtimes
        if (! $this->db->tableExists('pms_hr_overtimes')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'overtime_date' => ['type' => 'DATE'],
                'hours'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 1.00],
                'rate_per_hour' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 25000.00],
                'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'        => ['type' => 'ENUM', 'constraint' => ['PENDING', 'APPROVED', 'REJECTED'], 'default' => 'PENDING'],
                'approved_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('overtime_date');
            $this->forge->createTable('pms_hr_overtimes', true);
        }

        // 7. pms_hr_service_charges
        if (! $this->db->tableExists('pms_hr_service_charges')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'period_ym'      => ['type' => 'VARCHAR', 'constraint' => 7],
                'total_pool'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'breakage_pct'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 5.00],
                'distributable'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_points'   => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'amount_per_pt'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'         => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'FINALIZED'], 'default' => 'FINALIZED'],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('period_ym');
            $this->forge->createTable('pms_hr_service_charges', true);
        }

        // 8. pms_hr_payroll_runs & pms_hr_payroll_items
        if (! $this->db->tableExists('pms_hr_payroll_runs')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'payroll_no'       => ['type' => 'VARCHAR', 'constraint' => 40],
                'period_ym'        => ['type' => 'VARCHAR', 'constraint' => 7],
                'employee_count'   => ['type' => 'INT', 'constraint' => 6, 'default' => 0],
                'total_gross'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_deductions' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_net'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'           => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'APPROVED', 'PAID'], 'default' => 'DRAFT'],
                'journal_posted'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('payroll_no');
            $this->forge->createTable('pms_hr_payroll_runs', true);
        }

        if (! $this->db->tableExists('pms_hr_payroll_items')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'payroll_run_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'employee_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'basic_salary'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'allowances'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'overtime_pay'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'service_charge'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'bpjs_deduction'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'tax_deduction'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'other_deductions' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'gross_pay'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'net_pay'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('payroll_run_id');
            $this->forge->createTable('pms_hr_payroll_items', true);
        }

        // 9. pms_hr_leave_requests & pms_hr_holidays
        if (! $this->db->tableExists('pms_hr_leave_requests')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'leave_type'  => ['type' => 'ENUM', 'constraint' => ['ANNUAL', 'SICK', 'MATERNITY', 'UNPAID', 'SPECIAL'], 'default' => 'ANNUAL'],
                'start_date'  => ['type' => 'DATE'],
                'end_date'    => ['type' => 'DATE'],
                'total_days'  => ['type' => 'INT', 'constraint' => 4, 'default' => 1],
                'reason'      => ['type' => 'TEXT', 'null' => true],
                'status'      => ['type' => 'ENUM', 'constraint' => ['PENDING', 'APPROVED', 'REJECTED'], 'default' => 'PENDING'],
                'approved_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('employee_id');
            $this->forge->createTable('pms_hr_leave_requests', true);
        }

        if (! $this->db->tableExists('pms_hr_holidays')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'holiday_date' => ['type' => 'DATE'],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'holiday_type' => ['type' => 'ENUM', 'constraint' => ['NATIONAL', 'JOINT_LEAVE', 'HOTEL_EVENT'], 'default' => 'NATIONAL'],
                'is_paid'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('holiday_date');
            $this->forge->createTable('pms_hr_holidays', true);
        }

        // =====================================================================
        // MODULE 2: ACCOUNTING (WAREHOUSE, INVENTORY, PURCHASING, AR, AP, CASHIER)
        // =====================================================================

        // 10. pms_acct_stores
        if (! $this->db->tableExists('pms_acct_stores')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'        => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
                'store_type'  => ['type' => 'ENUM', 'constraint' => ['GENERAL', 'FNB', 'HOUSEKEEPING', 'ENGINEERING', 'OFFICE'], 'default' => 'GENERAL'],
                'location'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'pic_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('pms_acct_stores', true);
        }

        // 11. pms_acct_items
        if (! $this->db->tableExists('pms_acct_items')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'item_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 160],
                'category'      => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'store_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'coa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pcs'],
                'current_stock' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'min_stock'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 5.00],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('item_code');
            $this->forge->createTable('pms_acct_items', true);
        }

        // 12. pms_acct_stock_movements (Stock Card, Transfer, Opname, Receiving, Requisition)
        if (! $this->db->tableExists('pms_acct_stock_movements')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'store_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'to_store_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'movement_date' => ['type' => 'DATE'],
                'movement_type' => ['type' => 'ENUM', 'constraint' => ['IN', 'OUT', 'TRANSFER', 'OPNAME'], 'default' => 'IN'],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'stock_before'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'stock_after'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'reference_no'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('item_id');
            $this->forge->createTable('pms_acct_stock_movements', true);
        }

        // 13. pms_acct_requisitions (Warehouse Requisition)
        if (! $this->db->tableExists('pms_acct_requisitions')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'req_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'req_date'      => ['type' => 'DATE'],
                'department_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'store_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 1.00],
                'status'        => ['type' => 'ENUM', 'constraint' => ['PENDING', 'ISSUED', 'REJECTED'], 'default' => 'PENDING'],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('req_no');
            $this->forge->createTable('pms_acct_requisitions', true);
        }

        // 14. pms_acct_vendors
        if (! $this->db->tableExists('pms_acct_vendors')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'vendor_code'    => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'contact_person' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'phone'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'email'          => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'npwp'           => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'payment_terms'  => ['type' => 'INT', 'constraint' => 4, 'default' => 30],
                'bank_info'      => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'address'        => ['type' => 'TEXT', 'null' => true],
                'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('vendor_code');
            $this->forge->createTable('pms_acct_vendors', true);
        }

        // 15. pms_acct_prs (Purchase Request)
        if (! $this->db->tableExists('pms_acct_prs')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'pr_no'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'pr_date'       => ['type' => 'DATE'],
                'department_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_name'     => ['type' => 'VARCHAR', 'constraint' => 180],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 1.00],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pcs'],
                'est_unit_cost' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'est_total'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'        => ['type' => 'ENUM', 'constraint' => ['OPEN', 'CONVERTED_PO', 'REJECTED'], 'default' => 'OPEN'],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('pr_no');
            $this->forge->createTable('pms_acct_prs', true);
        }

        // 16. pms_acct_pos (Purchase Order)
        if (! $this->db->tableExists('pms_acct_pos')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'po_no'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'po_date'       => ['type' => 'DATE'],
                'pr_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'vendor_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'description'   => ['type' => 'VARCHAR', 'constraint' => 200],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 1.00],
                'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'        => ['type' => 'ENUM', 'constraint' => ['PENDING_APPROVAL', 'APPROVED', 'RECEIVED', 'CANCELLED'], 'default' => 'PENDING_APPROVAL'],
                'approved_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_at'   => ['type' => 'DATETIME', 'null' => true],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('po_no');
            $this->forge->createTable('pms_acct_pos', true);
        }

        // 17. pms_acct_receivings
        if (! $this->db->tableExists('pms_acct_receivings')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'rcv_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'rcv_date'      => ['type' => 'DATE'],
                'po_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'vendor_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'store_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'qty_received'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'delivery_note' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('rcv_no');
            $this->forge->createTable('pms_acct_receivings', true);
        }

        // 18. pms_acct_ar_invoices & pms_acct_ar_payments
        if (! $this->db->tableExists('pms_acct_ar_invoices')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'invoice_no'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'fo_company_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'reservation_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'banquet_booking_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'invoice_date'       => ['type' => 'DATE'],
                'due_date'           => ['type' => 'DATE'],
                'description'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'total_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'paid_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'             => ['type' => 'ENUM', 'constraint' => ['UNPAID', 'PARTIAL', 'PAID', 'VOID'], 'default' => 'UNPAID'],
                'created_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('invoice_no');
            $this->forge->addKey('fo_company_id');
            $this->forge->createTable('pms_acct_ar_invoices', true);
        }

        if (! $this->db->tableExists('pms_acct_ar_payments')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'receipt_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'ar_invoice_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'payment_date'    => ['type' => 'DATE'],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'bank_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reference_no'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ar_invoice_id');
            $this->forge->createTable('pms_acct_ar_payments', true);
        }

        // 19. pms_acct_ap_invoices & pms_acct_ap_payments
        if (! $this->db->tableExists('pms_acct_ap_invoices')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'bill_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'vendor_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'po_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'expense_coa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'bill_date'    => ['type' => 'DATE'],
                'due_date'     => ['type' => 'DATE'],
                'description'  => ['type' => 'VARCHAR', 'constraint' => 255],
                'total_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'paid_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'       => ['type' => 'ENUM', 'constraint' => ['UNPAID', 'PARTIAL', 'PAID', 'VOID'], 'default' => 'UNPAID'],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('bill_no');
            $this->forge->addKey('vendor_id');
            $this->forge->createTable('pms_acct_ap_invoices', true);
        }

        if (! $this->db->tableExists('pms_acct_ap_payments')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'voucher_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'ap_invoice_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'payment_date'    => ['type' => 'DATE'],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'bank_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reference_no'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ap_invoice_id');
            $this->forge->createTable('pms_acct_ap_payments', true);
        }

        // 20. pms_acct_remittances, pms_acct_petty_cash, pms_acct_bank_recons
        if (! $this->db->tableExists('pms_acct_remittances')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'remit_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'remit_date'      => ['type' => 'DATE'],
                'source_desk'     => ['type' => 'ENUM', 'constraint' => ['FRONT_OFFICE', 'FNB_POS', 'BANQUET', 'OTHER'], 'default' => 'FRONT_OFFICE'],
                'cashier_name'    => ['type' => 'VARCHAR', 'constraint' => 120],
                'expected_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'actual_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'variance'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'          => ['type' => 'ENUM', 'constraint' => ['VERIFIED', 'PENDING'], 'default' => 'VERIFIED'],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_acct_remittances', true);
        }

        if (! $this->db->tableExists('pms_acct_petty_cash')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'voucher_no'  => ['type' => 'VARCHAR', 'constraint' => 40],
                'trx_date'    => ['type' => 'DATE'],
                'trx_type'    => ['type' => 'ENUM', 'constraint' => ['TOPUP', 'EXPENSE'], 'default' => 'EXPENSE'],
                'coa_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'description' => ['type' => 'VARCHAR', 'constraint' => 255],
                'amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'recipient'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_acct_petty_cash', true);
        }

        if (! $this->db->tableExists('pms_acct_bank_recons')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'bank_account_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'statement_date'    => ['type' => 'DATE'],
                'book_balance'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'statement_balance' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'difference'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'            => ['type' => 'ENUM', 'constraint' => ['MATCHED', 'UNMATCHED'], 'default' => 'MATCHED'],
                'notes'             => ['type' => 'TEXT', 'null' => true],
                'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_acct_bank_recons', true);
        }
    }

    public function down()
    {
        $tables = [
            'pms_acct_bank_recons', 'pms_acct_petty_cash', 'pms_acct_remittances',
            'pms_acct_ap_payments', 'pms_acct_ap_invoices',
            'pms_acct_ar_payments', 'pms_acct_ar_invoices',
            'pms_acct_receivings', 'pms_acct_pos', 'pms_acct_prs', 'pms_acct_vendors',
            'pms_acct_requisitions', 'pms_acct_stock_movements', 'pms_acct_items', 'pms_acct_stores',
            'pms_hr_holidays', 'pms_hr_leave_requests', 'pms_hr_payroll_items', 'pms_hr_payroll_runs',
            'pms_hr_service_charges', 'pms_hr_overtimes', 'pms_hr_shift_rosters',
            'pms_hr_attendances', 'pms_hr_contracts', 'pms_hr_employees', 'pms_hr_positions',
        ];
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
