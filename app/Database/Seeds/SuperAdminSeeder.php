<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Subscription Plans
        $plans = [
            [
                'code'           => 'BASIC',
                'name'           => 'Basic Starter',
                'tier_level'     => 1,
                'tagline'        => 'Cocok untuk guesthouse, vila independen, atau hotel butik kecil.',
                'monthly_price'  => 1490000,
                'yearly_price'   => 14900000,
                'max_properties' => 1,
                'max_rooms'      => 35,
                'max_users'      => 10,
                'features_json'  => json_encode([
                    'Front Office & Reservasi',
                    'Housekeeping & Maintenance',
                    'Laporan Harian (DRR)',
                    'Integrasi 2 Channel OTA',
                    'Email Support (Jam Kerja)',
                ]),
                'badge_color' => 'slate',
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'code'           => 'PRO',
                'name'           => 'Professional Growth',
                'tier_level'     => 2,
                'tagline'        => 'Solusi lengkap untuk hotel bintang 3-4 dan operator multi-cabang.',
                'monthly_price'  => 3950000,
                'yearly_price'   => 39500000,
                'max_properties' => 5,
                'max_rooms'      => 150,
                'max_users'      => 40,
                'features_json'  => json_encode([
                    'Semua fitur Basic',
                    'F&B POS & Kitchen Display (KDS)',
                    'USALI Accounting & Night Audit',
                    'Unlimited Channel Manager OTA',
                    'Smart Lock Integration',
                    'Priority Support 24/7',
                ]),
                'badge_color' => 'blue',
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'code'           => 'ENTERPRISE',
                'name'           => 'Enterprise Group',
                'tier_level'     => 3,
                'tagline'        => 'Skala grup perhotelan nasional dengan SLA 99.95% & API kustom.',
                'monthly_price'  => 8900000,
                'yearly_price'   => 89000000,
                'max_properties' => 99,
                'max_rooms'      => 2000,
                'max_users'      => 500,
                'features_json'  => json_encode([
                    'Semua fitur Professional',
                    'Multi-Properti & Konsolidasi Pusat',
                    'Custom ERP / SAP / Payment Gateway',
                    'Dedicated Cloud & Auto-Backup Per Jam',
                    'RBAC Granular & Audit Compliance',
                    'Dedicated Account Manager',
                ]),
                'badge_color' => 'indigo',
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ];

        foreach ($plans as $plan) {
            $exists = $this->db->table('sa_subscription_plans')->where('code', $plan['code'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('sa_subscription_plans')->insert($plan);
            }
        }

        $planMap = [];
        foreach ($this->db->table('sa_subscription_plans')->get()->getResultArray() as $p) {
            $planMap[$p['code']] = (int) $p['id'];
        }

        // 2. Multi-Property Tenants
        $tenants = [
            [
                'company_id'         => 1,
                'property_code'      => 'HTL-JKT-01',
                'name'               => 'OnePMS Grand Hotel Jakarta',
                'property_type'      => 'HOTEL',
                'star_rating'        => 5,
                'city'               => 'Jakarta Pusat',
                'province'           => 'DKI Jakarta',
                'address'            => 'Jl. Jend. Sudirman Kav. 52-53, Senayan',
                'phone'              => '021-5550199',
                'email'              => 'gm@onepms-jakarta.com',
                'pic_name'           => 'Hendra Wijaya',
                'branch_count'       => 3,
                'total_rooms'        => 120,
                'base_rate'          => 1450000,
                'occupancy_rate'     => 84.50,
                'monthly_revenue'    => 4410900000,
                'revpar'             => 1225250,
                'plan_id'            => $planMap['ENTERPRISE'] ?? 3,
                'billing_cycle'      => 'YEARLY',
                'license_status'     => 'ACTIVE',
                'license_expires_at' => date('Y-m-d', strtotime('+245 days')),
                'is_active'          => 1,
                'notes'              => 'Flagship property & head office tenant.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'company_id'         => null,
                'property_code'      => 'VLA-UBD-02',
                'name'               => 'Saraswati Luxury Villas Ubud',
                'property_type'      => 'VILLA',
                'star_rating'        => 5,
                'city'               => 'Gianyar',
                'province'           => 'Bali',
                'address'            => 'Jl. Raya Sayan No. 88, Ubud',
                'phone'              => '0361-974512',
                'email'              => 'ops@saraswativillas.id',
                'pic_name'           => 'Ni Luh Putu Sari',
                'branch_count'       => 2,
                'total_rooms'        => 32,
                'base_rate'          => 3200000,
                'occupancy_rate'     => 78.20,
                'monthly_revenue'    => 2402304000,
                'revpar'             => 2502400,
                'plan_id'            => $planMap['PRO'] ?? 2,
                'billing_cycle'      => 'MONTHLY',
                'license_status'     => 'ACTIVE',
                'license_expires_at' => date('Y-m-d', strtotime('+28 days')),
                'is_active'          => 1,
                'notes'              => 'Private pool villa cluster dengan integrasi TTLock & Traveloka.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'company_id'         => null,
                'property_code'      => 'APT-SBY-03',
                'name'               => 'Tunjungan Executive Serviced Suites',
                'property_type'      => 'APARTMENT',
                'star_rating'        => 4,
                'city'               => 'Surabaya',
                'province'           => 'Jawa Timur',
                'address'            => 'Jl. Basuki Rahmat No. 105, Genteng',
                'phone'              => '031-5348890',
                'email'              => 'admin@tunjungansuites.co.id',
                'pic_name'           => 'Bambang Prasetyo',
                'branch_count'       => 2,
                'total_rooms'        => 95,
                'base_rate'          => 920000,
                'occupancy_rate'     => 72.40,
                'monthly_revenue'    => 1898328000,
                'revpar'             => 666080,
                'plan_id'            => $planMap['PRO'] ?? 2,
                'billing_cycle'      => 'MONTHLY',
                'license_status'     => 'ACTIVE',
                'license_expires_at' => date('Y-m-d', strtotime('+19 days')),
                'is_active'          => 1,
                'notes'              => 'Long-stay & corporate apartment suites.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'company_id'         => null,
                'property_code'      => 'RST-BDG-04',
                'name'               => 'Lembang Highland Boutique Resort',
                'property_type'      => 'RESORT',
                'star_rating'        => 4,
                'city'               => 'Bandung Barat',
                'province'           => 'Jawa Barat',
                'address'            => 'Jl. Maribaya Timur Km. 6, Lembang',
                'phone'              => '022-2789011',
                'email'              => 'finance@lembanghighland.id',
                'pic_name'           => 'Rina Kusuma',
                'branch_count'       => 1,
                'total_rooms'        => 54,
                'base_rate'          => 1150000,
                'occupancy_rate'     => 66.80,
                'monthly_revenue'    => 1244484000,
                'revpar'             => 768200,
                'plan_id'            => $planMap['PRO'] ?? 2,
                'billing_cycle'      => 'MONTHLY',
                'license_status'     => 'GRACE',
                'license_expires_at' => date('Y-m-d', strtotime('+3 days')),
                'is_active'          => 1,
                'notes'              => 'Menunggu konfirmasi pelunasan invoice bulanan.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'company_id'         => null,
                'property_code'      => 'BTQ-YGY-05',
                'name'               => 'Prawirotaman Heritage Boutique',
                'property_type'      => 'BOUTIQUE',
                'star_rating'        => 3,
                'city'               => 'Yogyakarta',
                'province'           => 'DI Yogyakarta',
                'address'            => 'Jl. Prawirotaman II No. 24, Mergangsan',
                'phone'              => '0274-412098',
                'email'              => 'hello@prawirotamanheritage.com',
                'pic_name'           => 'Dimas Nugroho',
                'branch_count'       => 1,
                'total_rooms'        => 28,
                'base_rate'          => 580000,
                'occupancy_rate'     => 81.00,
                'monthly_revenue'    => 394632000,
                'revpar'             => 469800,
                'plan_id'            => $planMap['BASIC'] ?? 1,
                'billing_cycle'      => 'MONTHLY',
                'license_status'     => 'TRIAL',
                'license_expires_at' => date('Y-m-d', strtotime('+12 days')),
                'is_active'          => 1,
                'notes'              => 'Masa uji coba 14 hari.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ];

        foreach ($tenants as $tenant) {
            $exists = $this->db->table('sa_tenants')->where('property_code', $tenant['property_code'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('sa_tenants')->insert($tenant);
            }
        }

        $tenantMap = [];
        foreach ($this->db->table('sa_tenants')->get()->getResultArray() as $t) {
            $tenantMap[$t['property_code']] = (int) $t['id'];
        }

        // 3. Invoices
        $invoices = [
            [
                'invoice_no'      => 'INV-SA-202612-001',
                'tenant_id'       => $tenantMap['HTL-JKT-01'] ?? 1,
                'plan_id'         => $planMap['ENTERPRISE'] ?? 3,
                'billing_cycle'   => 'YEARLY',
                'period_start'    => date('Y-m-01'),
                'period_end'      => date('Y-m-d', strtotime('+1 year')),
                'amount'          => 89000000,
                'tax_amount'      => 9790000,
                'total_amount'    => 98790000,
                'status'          => 'PAID',
                'payment_gateway' => 'Xendit Virtual Account',
                'payment_ref'     => 'XND-VA-99201841',
                'due_date'        => date('Y-m-d', strtotime('-5 days')),
                'paid_at'         => date('Y-m-d H:i:s', strtotime('-6 days')),
                'notes'           => 'Perpanjangan tahunan Enterprise Group',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'invoice_no'      => 'INV-SA-202612-002',
                'tenant_id'       => $tenantMap['VLA-UBD-02'] ?? 2,
                'plan_id'         => $planMap['PRO'] ?? 2,
                'billing_cycle'   => 'MONTHLY',
                'period_start'    => date('Y-m-01'),
                'period_end'      => date('Y-m-t'),
                'amount'          => 3950000,
                'tax_amount'      => 434500,
                'total_amount'    => 4384500,
                'status'          => 'PAID',
                'payment_gateway' => 'Midtrans Snap',
                'payment_ref'     => 'MID-SNAP-7741209',
                'due_date'        => date('Y-m-d', strtotime('-2 days')),
                'paid_at'         => date('Y-m-d H:i:s', strtotime('-3 days')),
                'notes'           => 'Langganan bulanan Professional Growth',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'invoice_no'      => 'INV-SA-202612-003',
                'tenant_id'       => $tenantMap['APT-SBY-03'] ?? 3,
                'plan_id'         => $planMap['PRO'] ?? 2,
                'billing_cycle'   => 'MONTHLY',
                'period_start'    => date('Y-m-01'),
                'period_end'      => date('Y-m-t'),
                'amount'          => 3950000,
                'tax_amount'      => 434500,
                'total_amount'    => 4384500,
                'status'          => 'PENDING',
                'payment_gateway' => 'Midtrans Snap',
                'payment_ref'     => 'MID-PEND-881203',
                'due_date'        => date('Y-m-d', strtotime('+5 days')),
                'paid_at'         => null,
                'notes'           => 'Menunggu pembayaran transfer VA',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'invoice_no'      => 'INV-SA-202611-004',
                'tenant_id'       => $tenantMap['RST-BDG-04'] ?? 4,
                'plan_id'         => $planMap['PRO'] ?? 2,
                'billing_cycle'   => 'MONTHLY',
                'period_start'    => date('Y-m-01', strtotime('-1 month')),
                'period_end'      => date('Y-m-t', strtotime('-1 month')),
                'amount'          => 3950000,
                'tax_amount'      => 434500,
                'total_amount'    => 4384500,
                'status'          => 'OVERDUE',
                'payment_gateway' => 'Xendit Virtual Account',
                'payment_ref'     => null,
                'due_date'        => date('Y-m-d', strtotime('-7 days')),
                'paid_at'         => null,
                'notes'           => 'Melewati jatuh tempo — pengingat otomatis terkirim',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ];

        foreach ($invoices as $inv) {
            $exists = $this->db->table('sa_invoices')->where('invoice_no', $inv['invoice_no'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('sa_invoices')->insert($inv);
            }
        }

        // 4. Payment Gateways
        $gateways = [
            [
                'code'            => 'midtrans',
                'name'            => 'Midtrans Snap & Core API',
                'mode'            => 'PRODUCTION',
                'merchant_id'     => 'G884920112',
                'api_key'         => 'Mid-server-••••••••••••9xA2',
                'webhook_url'     => 'https://api.onepms.id/webhooks/midtrans',
                'fee_percent'     => 1.50,
                'is_active'       => 1,
                'last_checked_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'xendit',
                'name'            => 'Xendit VA & QRIS',
                'mode'            => 'PRODUCTION',
                'merchant_id'     => 'XND-ONEPMS-01',
                'api_key'         => 'xnd_production_••••••••••kL81',
                'webhook_url'     => 'https://api.onepms.id/webhooks/xendit',
                'fee_percent'     => 1.25,
                'is_active'       => 1,
                'last_checked_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'stripe',
                'name'            => 'Stripe International Cards',
                'mode'            => 'SANDBOX',
                'merchant_id'     => 'acct_1OnePMSIntl',
                'api_key'         => 'sk_test_••••••••••••4pQz',
                'webhook_url'     => 'https://api.onepms.id/webhooks/stripe',
                'fee_percent'     => 2.90,
                'is_active'       => 0,
                'last_checked_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ];

        foreach ($gateways as $gw) {
            $exists = $this->db->table('sa_payment_gateways')->where('code', $gw['code'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('sa_payment_gateways')->insert($gw);
            }
        }

        // 5. Integrations & Channel Manager (OTA, POS, Smart Lock)
        $integrations = [
            [
                'tenant_id'         => $tenantMap['HTL-JKT-01'] ?? 1,
                'category'          => 'OTA',
                'provider_code'     => 'traveloka',
                'provider_name'     => 'Traveloka Tera Channel API',
                'endpoint_url'      => 'https://tera-api.traveloka.com/v2/inventory',
                'api_key_masked'    => 'tvlk_live_••••••••88a1',
                'sync_status'       => 'CONNECTED',
                'sync_interval_min' => 3,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-2 minutes')),
                'last_latency_ms'   => 118,
                'synced_records'    => 1428,
                'error_message'     => null,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['HTL-JKT-01'] ?? 1,
                'category'          => 'OTA',
                'provider_code'     => 'tiketcom',
                'provider_name'     => 'Tiket.com Extranet Sync',
                'endpoint_url'      => 'https://partner-api.tiket.com/v1/hotels/ari',
                'api_key_masked'    => 'tkt_prod_••••••••33f9',
                'sync_status'       => 'CONNECTED',
                'sync_interval_min' => 5,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-4 minutes')),
                'last_latency_ms'   => 164,
                'synced_records'    => 982,
                'error_message'     => null,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['VLA-UBD-02'] ?? 2,
                'category'          => 'OTA',
                'provider_code'     => 'bookingcom',
                'provider_name'     => 'Booking.com Connectivity XML',
                'endpoint_url'      => 'https://supply-xml.booking.com/hotels/xml/availability',
                'api_key_masked'    => 'bcom_xml_••••••••91c4',
                'sync_status'       => 'CONNECTED',
                'sync_interval_min' => 5,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-3 minutes')),
                'last_latency_ms'   => 242,
                'synced_records'    => 2150,
                'error_message'     => null,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['RST-BDG-04'] ?? 4,
                'category'          => 'OTA',
                'provider_code'     => 'agoda',
                'provider_name'     => 'Agoda YCS Rate & Allotment',
                'endpoint_url'      => 'https://ycs.agoda.com/api/v3/ari',
                'api_key_masked'    => 'agd_key_••••••••04b2',
                'sync_status'       => 'WARNING',
                'sync_interval_min' => 10,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-38 minutes')),
                'last_latency_ms'   => 890,
                'synced_records'    => 412,
                'error_message'     => 'Rate limit 429 terdeteksi pada room type Deluxe Mountain; auto-retry aktif.',
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['HTL-JKT-01'] ?? 1,
                'category'          => 'POS',
                'provider_code'     => 'onepms_pos',
                'provider_name'     => 'OnePMS F&B POS & KDS Bridge',
                'endpoint_url'      => 'https://pos-bridge.onepms.local/api/v1/folio-post',
                'api_key_masked'    => 'pos_int_••••••••77e0',
                'sync_status'       => 'CONNECTED',
                'sync_interval_min' => 1,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-1 minute')),
                'last_latency_ms'   => 34,
                'synced_records'    => 5840,
                'error_message'     => null,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['VLA-UBD-02'] ?? 2,
                'category'          => 'SMART_LOCK',
                'provider_code'     => 'ttlock',
                'provider_name'     => 'TTLock Cloud Smart Door Lock',
                'endpoint_url'      => 'https://euapi.ttlock.com/v3/key/send',
                'api_key_masked'    => 'ttl_cloud_••••••••19d5',
                'sync_status'       => 'CONNECTED',
                'sync_interval_min' => 2,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-2 minutes')),
                'last_latency_ms'   => 185,
                'synced_records'    => 318,
                'error_message'     => null,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'tenant_id'         => $tenantMap['APT-SBY-03'] ?? 3,
                'category'          => 'SMART_LOCK',
                'provider_code'     => 'salto_ks',
                'provider_name'     => 'SALTO KS Mobile Key Access',
                'endpoint_url'      => 'https://api.saltoks.com/v1.1/access-groups',
                'api_key_masked'    => 'slt_ks_••••••••62a7',
                'sync_status'       => 'ERROR',
                'sync_interval_min' => 5,
                'last_sync_at'      => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'last_latency_ms'   => 0,
                'synced_records'    => 190,
                'error_message'     => 'OAuth token kedaluwarsa — perbarui kredensial API gateway lantai 8.',
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ];

        $existingIntCount = $this->db->table('sa_integrations')->countAllResults();
        if ($existingIntCount === 0) {
            $this->db->table('sa_integrations')->insertBatch($integrations);
        }

        // 6. Provision Property Admin accounts for any existing tenant missing admin_user_id
        if ($this->db->fieldExists('admin_user_id', 'sa_tenants')) {
            $managerRole = $this->db->table('pms_roles')
                ->where('role_key', 'manager')
                ->where('deleted_at', null)
                ->get()->getRowArray();
            $managerRoleId = (int) ($managerRole['id'] ?? 2);
            $defaultPass   = password_hash('password123', PASSWORD_BCRYPT);

            $allTenants = $this->db->table('sa_tenants')->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($allTenants as $t) {
                if (! empty($t['admin_user_id'])) {
                    continue;
                }

                // Ensure branch exists
                $branchCode = substr((string) $t['property_code'], 0, 28);
                $branch = $this->db->table('pms_branches')->where('code', $branchCode)->get()->getRowArray();
                if (! $branch && (int) ($t['company_id'] ?? 0) === 1) {
                    $branch = $this->db->table('pms_branches')->where('is_main', 1)->get()->getRowArray();
                }
                if ($branch) {
                    $branchId = (int) $branch['id'];
                } else {
                    $bTypeMap = ['HOTEL' => 'HOTEL', 'VILLA' => 'VILLA', 'RESORT' => 'RESORT', 'BOUTIQUE' => 'BOUTIQUE', 'APARTMENT' => 'HOTEL'];
                    $this->db->table('pms_branches')->insert([
                        'company_id'   => 1,
                        'code'         => $branchCode,
                        'name'         => $t['name'],
                        'branch_type'  => $bTypeMap[$t['property_type']] ?? 'HOTEL',
                        'phone'        => $t['phone'],
                        'email'        => $t['email'],
                        'manager_name' => $t['pic_name'],
                        'address'      => $t['address'],
                        'city'         => $t['city'],
                        'province'     => $t['province'],
                        'total_rooms'  => (int) $t['total_rooms'],
                        'is_main'      => 0,
                        'is_active'    => (int) $t['is_active'],
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                    $branchId = (int) $this->db->insertID();
                }

                $slug     = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $t['property_code']));
                $username = 'admin_' . trim($slug, '_');
                $email    = ! empty($t['email']) ? strtolower((string) $t['email']) : ($username . '@onepms.com');
                $fullName = ! empty($t['pic_name']) ? (string) $t['pic_name'] : ('Admin ' . $t['name']);

                $existingUser = $this->db->table('pms_users')
                    ->groupStart()
                        ->where('username', $username)
                        ->orWhere('email', $email)
                    ->groupEnd()
                    ->get()->getRowArray();

                if ($existingUser) {
                    $adminUserId = (int) $existingUser['id'];
                } else {
                    $this->db->table('pms_users')->insert([
                        'username'   => $username,
                        'email'      => $email,
                        'password'   => $defaultPass,
                        'full_name'  => $fullName,
                        'branch_id'  => $branchId,
                        'shift'      => 'morning',
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $adminUserId = (int) $this->db->insertID();

                    $this->db->table('pms_user_roles')->insert([
                        'user_id'     => $adminUserId,
                        'role_id'     => $managerRoleId,
                        'assigned_at' => $now,
                    ]);
                }

                $this->db->table('sa_tenants')->where('id', $t['id'])->update([
                    'admin_user_id' => $adminUserId,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}

