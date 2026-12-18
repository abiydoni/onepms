<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSalesAndEngineeringTables extends Migration
{
    public function up()
    {
        // =====================================================================
        // MODULE 1: SALES & MARKETING
        // =====================================================================

        // 1. pms_sales_leads
        if (! $this->db->tableExists('pms_sales_leads')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'lead_code'           => ['type' => 'VARCHAR', 'constraint' => 30],
                'title'               => ['type' => 'VARCHAR', 'constraint' => 180],
                'company_name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'fo_company_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'contact_name'        => ['type' => 'VARCHAR', 'constraint' => 120],
                'contact_phone'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'contact_email'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'segment'             => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Corporate'],
                'source'              => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Inbound'],
                'stage'               => ['type' => 'ENUM', 'constraint' => ['NEW', 'QUALIFIED', 'PROPOSAL', 'NEGOTIATION', 'WON', 'LOST'], 'default' => 'NEW'],
                'estimated_value'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'expected_close_date' => ['type' => 'DATE', 'null' => true],
                'probability'         => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 20],
                'assigned_to'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'lost_reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'notes'               => ['type' => 'TEXT', 'null' => true],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('lead_code');
            $this->forge->addKey('stage');
            $this->forge->addKey('fo_company_id');
            $this->forge->createTable('pms_sales_leads', true);
        }

        // 2. pms_sales_activities
        if (! $this->db->tableExists('pms_sales_activities')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'lead_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'fo_company_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'activity_type'  => ['type' => 'ENUM', 'constraint' => ['CALL', 'EMAIL', 'MEETING', 'SITE_VISIT', 'PROPOSAL', 'FOLLOW_UP'], 'default' => 'CALL'],
                'subject'        => ['type' => 'VARCHAR', 'constraint' => 200],
                'activity_date'  => ['type' => 'DATETIME'],
                'next_follow_up' => ['type' => 'DATE', 'null' => true],
                'status'         => ['type' => 'ENUM', 'constraint' => ['PLANNED', 'DONE', 'CANCELLED'], 'default' => 'PLANNED'],
                'assigned_to'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'outcome'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('lead_id');
            $this->forge->addKey('fo_company_id');
            $this->forge->createTable('pms_sales_activities', true);
        }

        // 3. pms_sales_corporate_rates
        if (! $this->db->tableExists('pms_sales_corporate_rates')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'contract_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'fo_company_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'room_type_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'rate_plan_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'contract_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'discount_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
                'min_nights'       => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 1],
                'valid_from'       => ['type' => 'DATE'],
                'valid_to'         => ['type' => 'DATE'],
                'status'           => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'ACTIVE', 'EXPIRED', 'TERMINATED'], 'default' => 'ACTIVE'],
                'inclusions'       => ['type' => 'TEXT', 'null' => true],
                'terms'            => ['type' => 'TEXT', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('contract_no');
            $this->forge->addKey('fo_company_id');
            $this->forge->createTable('pms_sales_corporate_rates', true);
        }

        // 4. pms_sales_allotments
        if (! $this->db->tableExists('pms_sales_allotments')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fo_company_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'room_type_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'start_date'      => ['type' => 'DATE'],
                'end_date'        => ['type' => 'DATE'],
                'allotted_rooms'  => ['type' => 'INT', 'constraint' => 6, 'unsigned' => true, 'default' => 1],
                'picked_up_rooms' => ['type' => 'INT', 'constraint' => 6, 'unsigned' => true, 'default' => 0],
                'cutoff_days'     => ['type' => 'INT', 'constraint' => 4, 'unsigned' => true, 'default' => 3],
                'release_type'    => ['type' => 'ENUM', 'constraint' => ['COMMITTED', 'FREE_SALE', 'ON_REQUEST'], 'default' => 'COMMITTED'],
                'status'          => ['type' => 'ENUM', 'constraint' => ['ACTIVE', 'RELEASED', 'CLOSED'], 'default' => 'ACTIVE'],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('fo_company_id');
            $this->forge->addKey('room_type_id');
            $this->forge->createTable('pms_sales_allotments', true);
        }

        // 5. pms_sales_banquet_bookings
        if (! $this->db->tableExists('pms_sales_banquet_bookings')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'booking_no'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'event_name'         => ['type' => 'VARCHAR', 'constraint' => 180],
                'event_type'         => ['type' => 'ENUM', 'constraint' => ['MEETING', 'CONFERENCE', 'WEDDING', 'GALA_DINNER', 'SEMINAR', 'EXHIBITION', 'OTHER'], 'default' => 'MEETING'],
                'venue_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'banquet_package_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'fo_company_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'lead_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reservation_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'client_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'client_phone'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'client_email'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'event_date'         => ['type' => 'DATE'],
                'start_time'         => ['type' => 'TIME', 'default' => '08:00:00'],
                'end_time'           => ['type' => 'TIME', 'default' => '17:00:00'],
                'setup_style'        => ['type' => 'ENUM', 'constraint' => ['THEATER', 'CLASSROOM', 'ROUNDTABLE', 'USHAPE', 'COCKTAIL', 'CUSTOM'], 'default' => 'THEATER'],
                'guaranteed_pax'     => ['type' => 'INT', 'constraint' => 6, 'unsigned' => true, 'default' => 20],
                'expected_pax'       => ['type' => 'INT', 'constraint' => 6, 'unsigned' => true, 'default' => 20],
                'total_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'deposit_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'status'             => ['type' => 'ENUM', 'constraint' => ['INQUIRY', 'TENTATIVE', 'CONFIRMED', 'COMPLETED', 'CANCELLED'], 'default' => 'TENTATIVE'],
                'sales_pic_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'notes'              => ['type' => 'TEXT', 'null' => true],
                'created_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('booking_no');
            $this->forge->addKey('venue_id');
            $this->forge->addKey('event_date');
            $this->forge->addKey('fo_company_id');
            $this->forge->createTable('pms_sales_banquet_bookings', true);
        }

        // 6. pms_sales_beos (Banquet Event Orders)
        if (! $this->db->tableExists('pms_sales_beos')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'beo_no'               => ['type' => 'VARCHAR', 'constraint' => 40],
                'banquet_booking_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'status'               => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'ISSUED', 'REVISED', 'COMPLETED', 'CANCELLED'], 'default' => 'DRAFT'],
                'room_setup_notes'     => ['type' => 'TEXT', 'null' => true],
                'fnb_menu_notes'       => ['type' => 'TEXT', 'null' => true],
                'av_engineering_notes' => ['type' => 'TEXT', 'null' => true],
                'front_office_notes'   => ['type' => 'TEXT', 'null' => true],
                'engineering_wo_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'issued_at'            => ['type' => 'DATETIME', 'null' => true],
                'issued_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('beo_no');
            $this->forge->addKey('banquet_booking_id');
            $this->forge->createTable('pms_sales_beos', true);
        }

        // =====================================================================
        // MODULE 2: ENGINEERING
        // =====================================================================

        // 7. pms_eng_assets
        if (! $this->db->tableExists('pms_eng_assets')) {
            $this->forge->addField([
                'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'asset_code'            => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'                  => ['type' => 'VARCHAR', 'constraint' => 180],
                'category'              => ['type' => 'ENUM', 'constraint' => ['HVAC', 'ELECTRICAL', 'PLUMBING', 'ELEVATOR', 'KITCHEN', 'IT_NETWORK', 'BUILDING', 'FIRE_SAFETY', 'OTHER'], 'default' => 'HVAC'],
                'brand'                 => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'model_no'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'serial_no'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'location_type'         => ['type' => 'ENUM', 'constraint' => ['ROOM', 'VENUE', 'PUBLIC_AREA', 'BACK_OF_HOUSE'], 'default' => 'PUBLIC_AREA'],
                'room_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'venue_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'location_detail'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'department_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'purchase_date'         => ['type' => 'DATE', 'null' => true],
                'purchase_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'vendor_name'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'vendor_phone'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'warranty_expiry'       => ['type' => 'DATE', 'null' => true],
                'condition_status'      => ['type' => 'ENUM', 'constraint' => ['GOOD', 'FAIR', 'NEEDS_REPAIR', 'UNDER_MAINTENANCE', 'RETIRED'], 'default' => 'GOOD'],
                'last_maintenance_date' => ['type' => 'DATE', 'null' => true],
                'notes'                 => ['type' => 'TEXT', 'null' => true],
                'created_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('asset_code');
            $this->forge->addKey('room_id');
            $this->forge->addKey('condition_status');
            $this->forge->createTable('pms_eng_assets', true);
        }

        // 8. pms_eng_work_orders
        if (! $this->db->tableExists('pms_eng_work_orders')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'wo_no'            => ['type' => 'VARCHAR', 'constraint' => 40],
                'title'            => ['type' => 'VARCHAR', 'constraint' => 200],
                'category'         => ['type' => 'ENUM', 'constraint' => ['ELECTRICAL', 'PLUMBING', 'HVAC', 'CARPENTRY', 'PAINTING', 'IT_AV', 'APPLIANCE', 'EVENT_SETUP', 'OTHER'], 'default' => 'ELECTRICAL'],
                'priority'         => ['type' => 'ENUM', 'constraint' => ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], 'default' => 'MEDIUM'],
                'source_module'    => ['type' => 'ENUM', 'constraint' => ['ENGINEERING', 'HOUSEKEEPING', 'FRONT_OFFICE', 'SALES_BEO', 'FNB', 'PM_SCHEDULE'], 'default' => 'ENGINEERING'],
                'location_type'    => ['type' => 'ENUM', 'constraint' => ['ROOM', 'VENUE', 'PUBLIC_AREA', 'BACK_OF_HOUSE'], 'default' => 'ROOM'],
                'room_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'venue_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'location_detail'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'asset_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'department_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'room_block_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'beo_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'hk_task_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reported_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'assigned_to'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'           => ['type' => 'ENUM', 'constraint' => ['OPEN', 'IN_PROGRESS', 'WAITING_PART', 'COMPLETED', 'CANCELLED'], 'default' => 'OPEN'],
                'description'      => ['type' => 'TEXT', 'null' => true],
                'resolution_notes' => ['type' => 'TEXT', 'null' => true],
                'estimated_cost'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'actual_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'due_date'         => ['type' => 'DATE', 'null' => true],
                'started_at'       => ['type' => 'DATETIME', 'null' => true],
                'completed_at'     => ['type' => 'DATETIME', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('wo_no');
            $this->forge->addKey('status');
            $this->forge->addKey('room_id');
            $this->forge->addKey('asset_id');
            $this->forge->createTable('pms_eng_work_orders', true);
        }

        // 9. pms_eng_pm_schedules
        if (! $this->db->tableExists('pms_eng_pm_schedules')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'pm_code'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 180],
                'asset_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'room_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'venue_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'location_detail' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'frequency'       => ['type' => 'ENUM', 'constraint' => ['DAILY', 'WEEKLY', 'MONTHLY', 'QUARTERLY', 'SEMI_ANNUAL', 'ANNUAL'], 'default' => 'MONTHLY'],
                'next_due_date'   => ['type' => 'DATE'],
                'last_done_date'  => ['type' => 'DATE', 'null' => true],
                'assigned_to'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'checklist_items' => ['type' => 'TEXT', 'null' => true],
                'status'          => ['type' => 'ENUM', 'constraint' => ['ACTIVE', 'PAUSED', 'COMPLETED'], 'default' => 'ACTIVE'],
                'last_wo_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('pm_code');
            $this->forge->addKey('next_due_date');
            $this->forge->createTable('pms_eng_pm_schedules', true);
        }

        // 10. pms_eng_equipment_checklists
        if (! $this->db->tableExists('pms_eng_equipment_checklists')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'check_date'     => ['type' => 'DATE'],
                'shift'          => ['type' => 'ENUM', 'constraint' => ['morning', 'afternoon', 'night'], 'default' => 'morning'],
                'asset_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'equipment_name' => ['type' => 'VARCHAR', 'constraint' => 160],
                'area'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'status'         => ['type' => 'ENUM', 'constraint' => ['NORMAL', 'WARNING', 'FAULT'], 'default' => 'NORMAL'],
                'reading_value'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'checked_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'wo_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('check_date');
            $this->forge->createTable('pms_eng_equipment_checklists', true);
        }

        // 11. pms_eng_energy_logs
        if (! $this->db->tableExists('pms_eng_energy_logs')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'log_date'     => ['type' => 'DATE'],
                'meter_type'   => ['type' => 'ENUM', 'constraint' => ['ELECTRICITY', 'WATER', 'GAS_FUEL'], 'default' => 'ELECTRICITY'],
                'meter_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
                'prev_reading' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'curr_reading' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'usage_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
                'unit'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'kWh'],
                'unit_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_cost'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'recorded_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'notes'        => ['type' => 'TEXT', 'null' => true],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['meter_type', 'log_date']);
            $this->forge->createTable('pms_eng_energy_logs', true);
        }

        // 12. pms_eng_spareparts
        if (! $this->db->tableExists('pms_eng_spareparts')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'part_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 160],
                'category'      => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pcs'],
                'current_stock' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'min_stock'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 5.00],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'location_rack' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'supplier_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('part_code');
            $this->forge->createTable('pms_eng_spareparts', true);
        }

        // 13. pms_eng_sparepart_movements
        if (! $this->db->tableExists('pms_eng_sparepart_movements')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'sparepart_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'movement_type' => ['type' => 'ENUM', 'constraint' => ['IN', 'OUT', 'ADJUST'], 'default' => 'IN'],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'wo_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reference_no'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('sparepart_id');
            $this->forge->addKey('wo_id');
            $this->forge->createTable('pms_eng_sparepart_movements', true);
        }
    }

    public function down()
    {
        $tables = [
            'pms_eng_sparepart_movements',
            'pms_eng_spareparts',
            'pms_eng_energy_logs',
            'pms_eng_equipment_checklists',
            'pms_eng_pm_schedules',
            'pms_eng_work_orders',
            'pms_eng_assets',
            'pms_sales_beos',
            'pms_sales_banquet_bookings',
            'pms_sales_allotments',
            'pms_sales_corporate_rates',
            'pms_sales_activities',
            'pms_sales_leads',
        ];
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
