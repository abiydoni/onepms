<?php

namespace App\Models;

class COAModel extends PmsBaseModel
{
    protected $table            = 'pms_coa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'group_id',
        'parent_id',
        'code',
        'name',
        'category',
        'account_level',
        'is_header',
        'normal_balance',
        'usali_schedule',
        'department_code',
        'report_type',
        'is_cash_flow',
        'is_system',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public const CATEGORIES = ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'];

    public const USALI_DEPARTMENTS = [
        'BS'    => 'Balance Sheet / General',
        'ROOMS' => 'Schedule 1 — Rooms',
        'FNB'   => 'Schedule 2 — Food & Beverage',
        'OOD'   => 'Schedule 3 — Other Operated Dept',
        'MISC'  => 'Schedule 4 — Miscellaneous Income',
        'AG'    => 'Schedule 5 — Admin & General (A&G)',
        'IT'    => 'Schedule 6 — Information & Telecom (IT)',
        'SM'    => 'Schedule 7 — Sales & Marketing (S&M)',
        'POM'   => 'Schedule 8 — Property Ops & Maint (POM)',
        'UTIL'  => 'Schedule 9 — Utilities',
        'MGMT'  => 'Schedule 10 — Management Fees',
        'FIXED' => 'Schedule 11 — Non-Operating / Fixed Charges',
    ];

    /**
     * Daftar lengkap COA beserta grup USALI, parent akun, dan saldo live dari jurnal umum.
     */
    public function getDetailedList(array $filters = []): array
    {
        $db = \Config\Database::connect();
        $qb = $db->table('pms_coa c')
            ->select('c.*,
                g.code AS group_code, g.name AS group_name, g.usali_schedule AS group_schedule,
                p.code AS parent_code, p.name AS parent_name,
                COALESCE(j.total_debit, 0) AS gl_debit,
                COALESCE(j.total_credit, 0) AS gl_credit,
                COALESCE(j.tx_count, 0) AS gl_tx_count')
            ->join('pms_coa_groups g', 'g.id = c.group_id AND g.deleted_at IS NULL', 'left')
            ->join('pms_coa p', 'p.id = c.parent_id AND p.deleted_at IS NULL', 'left')
            ->join('(SELECT coa_id, SUM(debit) AS total_debit, SUM(credit) AS total_credit, COUNT(*) AS tx_count FROM pms_journal_entries GROUP BY coa_id) j', 'j.coa_id = c.id', 'left')
            ->where('c.deleted_at', null);

        if (! empty($filters['category'])) {
            $qb->where('c.category', strtoupper((string) $filters['category']));
        }
        if (! empty($filters['group_id'])) {
            $qb->where('c.group_id', (int) $filters['group_id']);
        }
        if (! empty($filters['report_type'])) {
            $qb->where('c.report_type', strtoupper((string) $filters['report_type']));
        }
        if (! empty($filters['department_code'])) {
            $qb->where('c.department_code', strtoupper((string) $filters['department_code']));
        }
        if (isset($filters['account_kind']) && $filters['account_kind'] !== '') {
            if ($filters['account_kind'] === 'header') {
                $qb->where('c.is_header', 1);
            } elseif ($filters['account_kind'] === 'posting') {
                $qb->where('c.is_header', 0);
            }
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $qb->groupStart()
                ->like('c.code', $q)
                ->orLike('c.name', $q)
                ->orLike('c.usali_schedule', $q)
                ->orLike('c.department_code', $q)
                ->orLike('g.name', $q)
                ->groupEnd();
        }

        $rows = $qb->orderBy('c.code', 'ASC')->get()->getResultArray();

        foreach ($rows as &$r) {
            $d = (float) ($r['gl_debit'] ?? 0);
            $c = (float) ($r['gl_credit'] ?? 0);
            $r['gl_balance'] = (($r['normal_balance'] ?? 'DEBIT') === 'CREDIT')
                ? round($c - $d, 2)
                : round($d - $c, 2);
        }
        unset($r);

        return $rows;
    }

    /**
     * Ringkasan jumlah akun per kategori untuk kartu KPI & filter pill.
     */
    public function getCategoryCounts(): array
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('pms_coa')
            ->select('category, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->groupBy('category')
            ->get()
            ->getResultArray();

        $out = [
            'ALL'       => 0,
            'ASSET'     => 0,
            'LIABILITY' => 0,
            'EQUITY'    => 0,
            'REVENUE'   => 0,
            'EXPENSE'   => 0,
        ];

        foreach ($rows as $r) {
            $cat       = strtoupper((string) $r['category']);
            $cnt       = (int) $r['cnt'];
            $out[$cat] = $cnt;
            $out['ALL'] += $cnt;
        }

        return $out;
    }

    /**
     * Cek keterkaitan akun COA sebelum dihapus agar integritas jurnal & master tetap terjaga.
     */
    public function getUsageCount(int $coaId): int
    {
        $db    = \Config\Database::connect();
        $total = 0;

        $checks = [
            ['pms_journal_entries', 'coa_id', false],
            ['pms_folios', 'coa_id', true],
            ['pms_transaction_types', 'coa_id', true],
            ['pms_payment_types', 'coa_id', true],
            ['pms_tax_services', 'coa_id', true],
            ['pms_room_rates', 'coa_id', true],
            ['pms_extra_charges', 'coa_id', true],
            ['pms_venues', 'coa_id', true],
            ['pms_banquet_packages', 'coa_id', true],
            ['pms_coa', 'parent_id', true],
        ];

        foreach ($checks as [$table, $col, $hasSoftDelete]) {
            if (! $db->tableExists($table)) {
                continue;
            }
            $qb = $db->table($table)->where($col, $coaId);
            if ($hasSoftDelete && $db->fieldExists('deleted_at', $table)) {
                $qb->where('deleted_at', null);
            }
            $total += $qb->countAllResults();
        }

        return $total;
    }

    /**
     * Seed & sinkronkan Master COA Lengkap standar Hotel USALI (11th/12th Revised Edition)
     * secara non-destruktif (mempertahankan ID akun eksisting agar jurnal & relasi tidak rusak).
     */
    public static function seedUsaliStandard(?int $actorId = null): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // ---------------------------------------------------------------------
        // 1. 18 USALI Standard Account Groups (Balance Sheet + Schedules 1-11)
        // ---------------------------------------------------------------------
        $groups = [
            // Balance Sheet — Assets
            ['11000', 'Cash & Bank Equivalents',                 'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',               'BALANCE_SHEET',    'BS',    10,  'Kas FO, Kas Outlet, Petty Cash, dan Rekening Bank Operasional Hotel.'],
            ['11200', 'Accounts Receivable',                     'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',               'BALANCE_SHEET',    'BS',    20,  'Piutang Tamu (Guest Ledger), City Ledger, EDC/Kartu Kredit, dan OTA.'],
            ['11500', 'Inventories & Prepaid Expenses',          'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',               'BALANCE_SHEET',    'BS',    30,  'Persediaan F&B, Guest Supplies, Linen/HK, Engineering, dan Biaya Dibayar Dimuka.'],
            ['12000', 'Property, Plant & Equipment (Fixed)',     'ASSET',     'DEBIT',  'Balance Sheet — Fixed Assets',                 'BALANCE_SHEET',    'BS',    40,  'Tanah, Bangunan, FF&E, Operating Equipment, IT Hardware, dan Akumulasi Penyusutan.'],
            // Balance Sheet — Liabilities
            ['21000', 'Current Liabilities & Tax/Service',       'LIABILITY', 'CREDIT', 'Balance Sheet — Current Liabilities',          'BALANCE_SHEET',    'BS',    50,  'Hutang Usaha, Hutang Pajak PB1/PPh, Hutang Service Charge, Deposit Tamu, dan Akrual.'],
            ['22000', 'Long-Term Liabilities',                   'LIABILITY', 'CREDIT', 'Balance Sheet — Long-Term Liabilities',        'BALANCE_SHEET',    'BS',    60,  'Pinjaman Bank Jangka Panjang, Cadangan FF&E, dan Kewajiban Imbalan Kerja.'],
            // Balance Sheet — Equity
            ['31000', "Owner's Equity & Retained Earnings",      'EQUITY',    'CREDIT', "Balance Sheet — Owner's Equity",               'BALANCE_SHEET',    'BS',    70,  'Modal Disetor, Laba Ditahan, Laba Tahun Berjalan, dan Prive/Dividen.'],
            // Operating Revenue — USALI Schedules 1-4
            ['41000', 'Rooms Revenue',                           'REVENUE',   'CREDIT', 'Schedule 1 — Rooms',                           'INCOME_STATEMENT', 'ROOMS', 110, 'Pendapatan Kamar Transient, Group, Contract, Extra Bed/Other Room, dan Rebate Kamar.'],
            ['42000', 'Food & Beverage Revenue',                 'REVENUE',   'CREDIT', 'Schedule 2 — Food & Beverage',                 'INCOME_STATEMENT', 'FNB',   120, 'Pendapatan Makanan, Minuman, Banquet/Meeting, Minibar, dan Sewa Ruang Fungsi.'],
            ['43000', 'Other Operated Departments Revenue',      'REVENUE',   'CREDIT', 'Schedule 3 — Other Operated Departments',      'INCOME_STATEMENT', 'OOD',   130, 'Pendapatan Guest Laundry, Spa & Massage, Parkir/Transportasi, dan Telepon/Business Center.'],
            ['44000', 'Miscellaneous Income',                    'REVENUE',   'CREDIT', 'Schedule 4 — Miscellaneous Income',            'INCOME_STATEMENT', 'MISC',  140, 'Pendapatan Lain-lain, Sewa Tenant/Space Rental, Komisi, dan Selisih Kurs.'],
            // Departmental Cost & Expenses — USALI Schedules 1-3
            ['51000', 'Rooms Departmental Expenses',             'EXPENSE',   'DEBIT',  'Schedule 1 — Rooms',                           'INCOME_STATEMENT', 'ROOMS', 210, 'Beban Gaji Rooms/HK/FO, Guest Amenities, Linen, Laundry House, dan Komisi OTA/TA.'],
            ['52000', 'Food & Beverage Cost & Expenses',         'EXPENSE',   'DEBIT',  'Schedule 2 — Food & Beverage',                 'INCOME_STATEMENT', 'FNB',   220, 'HPP Makanan & Minuman (COGS), Gaji F&B, Gas Dapur, China/Glass/Silver, dan Banquet Exp.'],
            ['53000', 'Other Operated Dept Expenses',            'EXPENSE',   'DEBIT',  'Schedule 3 — Other Operated Departments',      'INCOME_STATEMENT', 'OOD',   230, 'Beban Langsung Departemen Laundry, Spa/Massage, dan Transportasi Tamu.'],
            // Undistributed Operating Expenses — USALI Schedules 5-9
            ['61000', 'Administrative & General (A&G)',          'EXPENSE',   'DEBIT',  'Schedule 5 — Administrative & General',        'INCOME_STATEMENT', 'AG',    310, 'Beban Umum & Administrasi: Gaji A&G, Biaya Bank/EDC, Legal/Audit, Keamanan, HRD.'],
            ['62000', 'Information & Telecom Systems (IT)',      'EXPENSE',   'DEBIT',  'Schedule 6 — Information & Telecom Systems',   'INCOME_STATEMENT', 'IT',    320, 'Langganan PMS/POS/Channel Manager, Internet & Wi-Fi, dan Pemeliharaan Perangkat IT.'],
            ['63000', 'Sales & Marketing (S&M)',                 'EXPENSE',   'DEBIT',  'Schedule 7 — Sales & Marketing',               'INCOME_STATEMENT', 'SM',    330, 'Gaji Sales & Marketing, Iklan Digital, Promosi, Collateral, dan Program Loyalitas.'],
            ['64000', 'Property Operation & Maintenance (POM)',  'EXPENSE',   'DEBIT',  'Schedule 8 — Property Ops & Maintenance',      'INCOME_STATEMENT', 'POM',   340, 'Gaji Engineering, Perbaikan Bangunan/HVAC/Lift/Listrik, Taman, Kolam, dan Pest Control.'],
            ['65000', 'Utilities',                               'EXPENSE',   'DEBIT',  'Schedule 9 — Utilities',                       'INCOME_STATEMENT', 'UTIL',  350, 'Listrik (PLN), Air (PDAM), Gas/BBM Genset, dan Pengolahan Limbah/Sampah.'],
            // Management Fees & Non-Operating / Fixed Charges — USALI Schedules 10-11
            ['71000', 'Management & Franchise Fees',             'EXPENSE',   'DEBIT',  'Schedule 10 — Management Fees',                'INCOME_STATEMENT', 'MGMT',  410, 'Base Management Fee, Incentive Fee, dan Royalty / Brand Fee.'],
            ['72000', 'Non-Operating & Fixed Charges',           'EXPENSE',   'DEBIT',  'Schedule 11 — Non-Operating Income & Expenses','INCOME_STATEMENT', 'FIXED', 420, 'PBB, Asuransi Properti, Penyusutan & Amortisasi, Bunga Pinjaman, Pajak Badan, Cadangan FF&E.'],
        ];

        $groupIdByCode = [];
        $groupsCreated = 0;
        foreach ($groups as $g) {
            [$gCode, $gName, $gCat, $gNorm, $gSched, $gRpt, $gDept, $gOrder, $gDesc] = $g;
            $existing = $db->table('pms_coa_groups')->where('code', $gCode)->get()->getRowArray();
            if ($existing) {
                $db->table('pms_coa_groups')->where('id', (int) $existing['id'])->update([
                    'name'            => $gName,
                    'category'        => $gCat,
                    'normal_balance'  => $gNorm,
                    'usali_schedule'  => $gSched,
                    'report_type'     => $gRpt,
                    'department_code' => $gDept,
                    'sort_order'      => $gOrder,
                    'description'     => $gDesc,
                    'deleted_at'      => null,
                    'updated_at'      => $now,
                    'updated_by'      => $actorId,
                ]);
                $groupIdByCode[$gCode] = (int) $existing['id'];
            } else {
                $db->table('pms_coa_groups')->insert([
                    'code'            => $gCode,
                    'name'            => $gName,
                    'category'        => $gCat,
                    'normal_balance'  => $gNorm,
                    'usali_schedule'  => $gSched,
                    'report_type'     => $gRpt,
                    'department_code' => $gDept,
                    'sort_order'      => $gOrder,
                    'description'     => $gDesc,
                    'is_active'       => 1,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                    'created_by'      => $actorId,
                ]);
                $groupIdByCode[$gCode] = (int) $db->insertID();
                $groupsCreated++;
            }
        }

        // ---------------------------------------------------------------------
        // 2. Detailed USALI Hotel Chart of Accounts (~105 Accounts)
        // Format: [code, name, category, group_code, parent_code, level, is_header, normal_bal, schedule, dept, report_type, is_cf, is_sys, desc]
        // ---------------------------------------------------------------------
        $accounts = [
            // --- 11000 Cash & Bank ---
            ['11010', 'Cash on Hand (Front Office)',              'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Kas utama penerimaan tunai Front Office / Kasir FO.'],
            ['11011', 'Cash Outlet (F&B / Resto / Bar)',          'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Kas penerimaan tunai outlet F&B dan layanan tamu.'],
            ['11012', 'Petty Cash — General Cashier',             'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 0, 'Kas kecil operasional harian General Cashier.'],
            ['11013', 'House Bank / Cashier Float',               'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 0, 'Modal kerja kembalian (float) shift kasir FO & outlet.'],
            ['11040', 'Bank - BCA',                               'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Rekening operasional & settlement EDC/QRIS Bank BCA.'],
            ['11041', 'Bank - Mandiri',                           'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Rekening operasional & settlement EDC/QRIS Bank Mandiri.'],
            ['11042', 'Bank - BNI / BRI Operational',             'ASSET', '11000', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 0, 'Rekening operasional & settlement Bank BNI / BRI.'],

            // --- 11200 Receivables ---
            ['11020', 'Accounts Receivable - Guest Ledger',       'ASSET', '11200', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 0, 1, 'Piutang berjalan tamu In-House (saldo folio aktif sebelum settlement).'],
            ['11030', 'Accounts Receivable - City Ledger',        'ASSET', '11200', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 0, 1, 'Piutang perusahaan / corporate / instansi pasca check-out (AR Aging).'],
            ['11031', 'AR - Credit Card / EDC Clearing',          'ASSET', '11200', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 0, 0, 'Piutang sementara transaksi kartu kredit/debit sebelum dana cair ke bank.'],
            ['11032', 'AR - OTA & Travel Agent Clearing',         'ASSET', '11200', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 0, 0, 'Piutang voucher / kolektif dari OTA (Traveloka, Agoda, Booking.com, Tiket.com).'],
            ['11035', 'Allowance for Doubtful Accounts',          'ASSET', '11200', null,    3, 0, 'CREDIT', 'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 0, 0, 'Akun kontra penyisihan piutang tak tertagih (City Ledger).'],

            // --- 11500 Inventories & Prepaids ---
            ['11510', 'Inventory - Food Supplies',                'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FNB',   'BALANCE_SHEET', 0, 0, 'Persediaan bahan makanan di General Store & Kitchen.'],
            ['11520', 'Inventory - Beverage Supplies',            'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FNB',   'BALANCE_SHEET', 0, 0, 'Persediaan minuman, wine, spirits, dan minibar.'],
            ['11530', 'Inventory - Guest Supplies & Amenities',   'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'ROOMS', 'BALANCE_SHEET', 0, 0, 'Persediaan perlengkapan kamar tamu (soap, dental kit, slipper, amenities).'],
            ['11540', 'Inventory - Housekeeping & Cleaning',      'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'ROOMS', 'BALANCE_SHEET', 0, 0, 'Persediaan chemical pembersih dan perlengkapan Housekeeping.'],
            ['11550', 'Inventory - Engineering & Maintenance',    'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'POM',   'BALANCE_SHEET', 0, 0, 'Persediaan suku cadang lampu, AC, plumbing, dan material Engineering.'],
            ['11610', 'Prepaid Insurance',                        'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS',    'BALANCE_SHEET', 0, 0, 'Asuransi properti & liabilitas dibayar dimuka.'],
            ['11620', 'Prepaid Rent & Software Licenses',         'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS',    'BALANCE_SHEET', 0, 0, 'Sewa & lisensi tahunan dibayar dimuka.'],
            ['11630', 'Prepaid Taxes',                            'ASSET', '11500', null,    3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS',    'BALANCE_SHEET', 0, 0, 'Pajak dibayar dimuka / kredit pajak.'],

            // --- 12000 Fixed Assets ---
            ['12110', 'Land',                                     'ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Aset tetap tanah properti hotel.'],
            ['12120', 'Building & Building Improvements',         'ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Bangunan utama hotel, renovasi permanen, dan infrastruktur.'],
            ['12130', 'Furniture, Fixtures & Equipment (FF&E)',   'ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Perabotan kamar, lobi, restoran, mesin kitchen, dan peralatan ruang meeting.'],
            ['12140', 'Operating Equipment (Linen, China, Glass)','ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Par stock linen, handuk, chinaware, glassware, dan silverware.'],
            ['12150', 'IT Hardware, Network & PMS Software',      'ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'IT', 'BALANCE_SHEET', 0, 0, 'Server, komputer FO/POS, CCTV, Wi-Fi Access Point, dan lisensi software.'],
            ['12160', 'Hotel Vehicles & Shuttle',                 'ASSET', '12000', null,    3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Kendaraan operasional hotel dan shuttle antar-jemput bandara.'],
            ['12910', 'Accumulated Depreciation - Building',      'ASSET', '12000', null,    3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan bangunan (contra asset).'],
            ['12920', 'Accumulated Depreciation - FF&E',          'ASSET', '12000', null,    3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan furniture, fixtures & equipment (contra asset).'],
            ['12930', 'Accumulated Depreciation - Equipment/IT',  'ASSET', '12000', null,    3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan kendaraan, IT, dan operating equipment.'],

            // --- 21000 Current Liabilities ---
            ['21010', 'Tax Payable (PB1 / Room Tax)',             'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak Hotel (PB1) dari pendapatan kamar & jasa terkait.'],
            ['21011', 'FB Tax Payable (PB1)',                     'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak Restoran / F&B (PB1).'],
            ['21012', 'Withholding Tax Payable (PPh 21/23/4(2))', 'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Hutang pemotongan pajak karyawan & vendor (PPh 21, PPh 23, PPh Final).'],
            ['21020', 'Service Charge Payable - Room',            'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge karyawan dari pendapatan kamar.'],
            ['21021', 'Service Charge Payable - F&B',             'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge karyawan dari pendapatan F&B.'],
            ['21030', 'Accounts Payable - Trade Vendors',         'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Hutang pembelian bahan makanan, supplies, dan jasa supplier hotel.'],
            ['21040', 'Advance Deposits / Unearned Revenue',      'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Uang muka reservasi kamar, grup, atau banquet sebelum tanggal menginap/acara.'],
            ['21050', 'Accrued Payroll, THR & Benefits',          'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Beban gaji, BPJS, lembur, dan THR yang masih harus dibayar.'],
            ['21060', 'Accrued Utilities & Operating Expenses',   'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Akrual listrik, air, komisi OTA, dan beban operasional akhir bulan.'],

            // --- 22000 Long-Term Liabilities ---
            ['22010', 'Long-Term Bank Loan / Mortgage',           'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Pinjaman investasi / kredit properti jangka panjang.'],
            ['22020', 'FF&E Replacement Reserve Liability',       'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Dana cadangan penggantian FF&E sesuai perjanjian manajemen hotel.'],
            ['22030', 'Employee Post-Employment Benefit',         'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Liabilitas imbalan pascakerja karyawan (PSAK 24).'],

            // --- 31000 Owner's Equity ---
            ['31010', 'Paid-in Capital / Share Capital',          'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Modal disetor pemilik / pemegang saham hotel.'],
            ['31020', 'Retained Earnings',                        'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi saldo laba ditahan dari tahun-tahun sebelumnya.'],
            ['31030', 'Current Year Net Profit / (Loss)',         'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Laba / (Rugi) bersih tahun buku berjalan.'],
            ['31040', 'Owner Draw / Dividends',                   'EQUITY', '31000', null, 3, 0, 'DEBIT',  "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Pengambilan pemilik atau pembagian dividen.'],

            // --- 41000 Schedule 1: Rooms Revenue ---
            ['41010', 'Room Revenue',                             'REVENUE', '41000', null,    2, 1, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan kamar (USALI Schedule 1).'],
            ['41011', 'Transient Room Revenue',                   'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan kamar tamu individu (Walk-in, Retail, OTA, Corporate FIT).'],
            ['41012', 'Group Room Revenue',                       'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan kamar rombongan / grup corporate, government, dan tour series.'],
            ['41013', 'Other Room Revenue',                       'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan Extra Bed, Day-Use, Early Check-In, dan Late Check-Out.'],
            ['41014', 'Contract Room Revenue',                    'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan kamar kontrak jangka panjang (Airline Crew / Long-Stay Contract).'],
            ['41015', 'Cancellation & No-Show Fee Revenue',       'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan denda pembatalan dan No-Show reservasi kamar.'],
            ['41019', 'Room Revenue Allowances & Rebates',        'REVENUE', '41000', '41010', 3, 0, 'DEBIT',  'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Akun kontra potongan / koreksi / rebate harga kamar.'],

            // --- 42000 Schedule 2: Food & Beverage Revenue ---
            ['41020', 'F&B Revenue',                              'REVENUE', '42000', null,    2, 1, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan Food & Beverage (USALI Schedule 2).'],
            ['42011', 'Restaurant Food Revenue',                  'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan di restoran utama, coffee shop, dan sarapan tambahan.'],
            ['42012', 'Room Service Food Revenue',                'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan In-Room Dining / Room Service.'],
            ['42013', 'Banquet & Catering Food Revenue',          'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan paket meeting, wedding, dan banquet catering.'],
            ['42014', 'Minibar Food Revenue',                     'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Pendapatan snack / makanan minibar di kamar.'],
            ['42021', 'Restaurant Beverage Revenue',              'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Pendapatan minuman di restoran, lounge, dan bar.'],
            ['42022', 'Room Service Beverage Revenue',            'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 1, 'Pendapatan minuman In-Room Dining / Room Service.'],
            ['42023', 'Banquet Beverage Revenue',                 'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Pendapatan minuman dan coffee break acara banquet / meeting.'],
            ['42024', 'Minibar Beverage Revenue',                 'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Pendapatan minuman minibar kamar.'],
            ['42031', 'Function Room / Venue Rental Revenue',     'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa ballroom, ruang meeting, dan venue acara.'],
            ['42032', 'Audiovisual & Banquet Misc Revenue',       'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa LCD, sound system, dekorasi, dan cover charge F&B.'],
            ['42099', 'F&B Allowances & Discounts',               'REVENUE', '42000', '41020', 3, 0, 'DEBIT',  'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Akun kontra diskon dan potongan harga F&B.'],

            // --- 43000 Schedule 3: Other Operated Departments Revenue ---
            ['43011', 'Laundry & Dry Cleaning Revenue',           'REVENUE', '43000', null,    3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 1, 'Pendapatan layanan cuci & dry cleaning tamu (In-House / Valet Laundry).'],
            ['43012', 'Spa & Massage Revenue',                    'REVENUE', '43000', null,    3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 1, 'Pendapatan layanan Spa, Massage, Sauna, dan Health Club.'],
            ['43014', 'Guest Transport & Parking Revenue',        'REVENUE', '43000', null,    3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Pendapatan antar-jemput bandara, rental mobil, dan parkir tamu.'],
            ['43015', 'Telephone, Internet & Business Center',    'REVENUE', '43000', null,    3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Pendapatan cetak dokumen, fotokopi, ruang kerja, dan layanan telekomunikasi.'],

            // --- 44000 Schedule 4: Miscellaneous Income ---
            ['41030', 'Other Revenue',                            'REVENUE', '44000', null,    2, 1, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'MISC', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan lain-lain (USALI Schedule 4).'],
            ['43013', 'Miscellaneous Revenue',                    'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'MISC', 'INCOME_STATEMENT', 0, 1, 'Pendapatan lain-lain di luar departemen operasional utama (kerusakan/hilang kunci, dll).'],
            ['44011', 'Space Rental & Tenant Concessions',        'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'MISC', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa kios, ATM, atau konsesi tenant di area hotel.'],
            ['44012', 'Commissions & Foreign Exchange Gain',      'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'MISC', 'INCOME_STATEMENT', 0, 0, 'Komisi pihak ketiga dan keuntungan selisih kurs valuta asing.'],
            ['44013', 'Interest & Bank Income',                   'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'MISC', 'INCOME_STATEMENT', 0, 0, 'Pendapatan jasa giro / bunga bank.'],

            // --- 51000 Schedule 1: Rooms Departmental Expenses ---
            ['51010', 'Rooms - Salaries, Wages & Benefits',       'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Gaji, tunjangan, lembur, dan BPJS staf Front Office, Housekeeping & Concierge.'],
            ['51020', 'Rooms - Guest Supplies & Amenities',       'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Pemakaian sabun, sampo, dental kit, kopi/teh kamar, dan air mineral tamu.'],
            ['51030', 'Rooms - Linen & Uniform Replacement',      'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Penggantian sprei, selimut, handuk, dan seragam staf FO/HK.'],
            ['51040', 'Rooms - House Laundry & Dry Cleaning',     'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Biaya pencucian linen kamar dan seragam karyawan.'],
            ['51050', 'Rooms - OTA & Travel Agent Commissions',   'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Komisi penjualan kamar ke OTA dan biro perjalanan.'],
            ['51060', 'Rooms - Cleaning Supplies & Chemicals',    'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Chemical pembersih kamar, tisu, dan alat kerja Housekeeping.'],
            ['51070', 'Rooms - Complimentary & VIP Amenities',    'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Fruit basket, welcome drink, dan fasilitas komplimen tamu VIP.'],
            ['51080', 'Rooms - Reservation & GDS Fees',           'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Biaya booking engine, GDS, dan channel reservation fee.'],

            // --- 52000 Schedule 2: Food & Beverage Cost & Expenses ---
            ['52010', 'Cost of Food Sales (COGS - Food)',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan bahan makanan restoran, breakfast, room service & banquet.'],
            ['52020', 'Cost of Beverage Sales (COGS - Beverage)', 'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan minuman, kopi, jus, wine, dan minibar.'],
            ['52030', 'F&B - Salaries, Wages & Benefits',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Gaji & tunjangan Kitchen, Stewarding, Restaurant Service & Banquet.'],
            ['52040', 'F&B - Kitchen Fuel & Cooking Gas',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Gas LPG, arang, dan bahan bakar memasak dapur hotel.'],
            ['52050', 'F&B - China, Glassware, Silver & Linen',   'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Penggantian piring, gelas, cutlery, dan taplak meja rusak/pecah.'],
            ['52060', 'F&B - Paper & Operating Supplies',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Kemasan takeaway, tisu makan, sedotan, dan supplies operasional F&B.'],
            ['52070', 'F&B - Banquet & Music Entertainment',      'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Biaya dekorasi banquet, live music, dan perlengkapan event.'],

            // --- 53000 Schedule 3: Other Operated Dept Expenses ---
            ['53010', 'Laundry Dept - Direct Cost & Chemicals',   'EXPENSE', '53000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Beban vendor luar, deterjen, dan perlengkapan departemen Laundry tamu.'],
            ['53020', 'Spa Dept - Therapist Commission & Oil',    'EXPENSE', '53000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Komisi terapis, minyak aromaterapi, dan perlengkapan Spa & Massage.'],
            ['53030', 'Transport & Shuttle Operating Expenses',   'EXPENSE', '53000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'BBM, tol, parkir, dan biaya operasional transportasi tamu.'],

            // --- 61000 Schedule 5: Administrative & General ---
            ['61010', 'A&G - Salaries, Wages & Benefits',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Gaji GM, Executive Office, Accounting, Purchasing, dan HRD.'],
            ['61020', 'A&G - Credit Card & Bank Charges',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'MDR kartu kredit/debit, biaya admin QRIS, dan biaya transfer bank.'],
            ['61030', 'A&G - Audit, Legal & Professional Fees',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya akuntan publik, konsultan pajak, notaris, dan perizinan usaha.'],
            ['61040', 'A&G - Security & Safety Services',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya jasa pengamanan outsourcing, APAR, dan keselamatan kerja (K3).'],
            ['61050', 'A&G - Office Supplies, Printing & Postage','EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'ATK, tinta printer, cetak formulir, materai, dan pengiriman surat.'],
            ['61060', 'A&G - Provision for Doubtful Accounts',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Beban penyisihan piutang tak tertagih.'],
            ['61070', 'A&G - HR Training, Recruitment & Welfare', 'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya pelatihan staf, rekrutmen, medical check-up, dan employee meal.'],

            // --- 62000 Schedule 6: Information & Telecom Systems ---
            ['62010', 'IT - PMS, POS & Software Subscriptions',   'EXPENSE', '62000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Langganan sistem PMS, POS F&B, Channel Manager, dan cloud backup.'],
            ['62020', 'IT - Internet, Wi-Fi & Bandwidth',         'EXPENSE', '62000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Biaya ISP dedicated internet, Wi-Fi tamu, dan line telepon PABX.'],
            ['62030', 'IT - Hardware Maintenance & Support',      'EXPENSE', '62000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Pemeliharaan komputer, server, keycard encoder, dan jaringan CCTV.'],

            // --- 63000 Schedule 7: Sales & Marketing ---
            ['63010', 'S&M - Salaries, Wages & Benefits',         'EXPENSE', '63000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Gaji dan insentif tim Sales, Banquet Sales, dan Marcomm.'],
            ['63020', 'S&M - Digital Advertising & Social Media', 'EXPENSE', '63000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Biaya Google Ads, Meta Ads, OTA sponsored listing, dan SEO/website.'],
            ['63030', 'S&M - Collateral, Signage & Promotions',   'EXPENSE', '63000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Brosur, banner, foto/video produk, dan merchandise promosi.'],
            ['63040', 'S&M - Client Entertainment & Sales Trip',  'EXPENSE', '63000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Biaya sales call, pameran pariwisata, dan jamuan klien korporat.'],

            // --- 64000 Schedule 8: Property Operation & Maintenance ---
            ['64010', 'POM - Salaries, Wages & Benefits',         'EXPENSE', '64000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Gaji & tunjangan staf Engineering dan Teknisi hotel.'],
            ['64020', 'POM - Building, HVAC & Mechanical Repairs','EXPENSE', '64000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Perbaikan AC chiller/split, pengecatan, atap, dan sipil bangunan.'],
            ['64030', 'POM - Electrical, Plumbing & Elevator',    'EXPENSE', '64000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Pemeliharaan lift, genset, panel listrik, pompa air, dan saluran pipa.'],
            ['64040', 'POM - Landscaping, Pool & Pest Control',   'EXPENSE', '64000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Perawatan taman, chemical kolam renang, dan jasa pest control berkala.'],
            ['64050', 'POM - Engineering Tools & Spare Parts',    'EXPENSE', '64000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Pembelian perkakas kerja dan suku cadang pemeliharaan harian.'],

            // --- 65000 Schedule 9: Utilities ---
            ['65010', 'Utilities - Electricity (PLN)',            'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Tagihan pemakaian listrik PLN bulanan seluruh area hotel.'],
            ['65020', 'Utilities - Water (PDAM / Deep Well)',     'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Tagihan air bersih PDAM dan pajak air tanah.'],
            ['65030', 'Utilities - Gas & Generator Fuel (Solar)', 'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'BBM solar genset, boiler pemanas air, dan utilitas gas sentral.'],
            ['65040', 'Utilities - Waste & Sewage Disposal',      'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Biaya pengangkutan sampah, limbah B3, dan pemeliharaan STP/IPAL.'],

            // --- 71000 Schedule 10: Management Fees ---
            ['71010', 'Base Management Fee',                      'EXPENSE', '71000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Imbalan manajemen dasar operator hotel (% dari Total Operating Revenue).'],
            ['71020', 'Incentive Management Fee',                 'EXPENSE', '71000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Imbalan insentif manajemen (% dari Gross Operating Profit / GOP).'],
            ['71030', 'Franchise & Brand Royalty Fee',            'EXPENSE', '71000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Biaya royalti merek / waralaba jaringan hotel.'],

            // --- 72000 Schedule 11: Non-Operating & Fixed Charges ---
            ['72010', 'Property Tax (PBB) & Land/Building Rent',  'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Pajak Bumi dan Bangunan (PBB) serta sewa tanah/gedung.'],
            ['72020', 'Property & Liability Insurance',           'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban asuransi kebakaran, gempa bumi, dan public liability hotel.'],
            ['72030', 'Depreciation & Amortization Expense',      'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban penyusutan bangunan, FF&E, kendaraan, IT, dan amortisasi.'],
            ['72040', 'Interest Expense on Loans',                'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban bunga pinjaman bank / obligasi pembiayaan hotel.'],
            ['72050', 'Corporate Income Tax Expense',             'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban Pajak Penghasilan Badan (PPh Badan).'],
            ['72060', 'Reserve for Replacement (FF&E Reserve)',   'EXPENSE', '72000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Penyisihan cadangan penggantian FF&E (umumnya 3%–5% dari revenue).'],
        ];

        $coaIdByCode     = [];
        $accountsCreated = 0;
        $accountsUpdated = 0;

        // Pass 1: Insert or update accounts (without parent_id first so parents always exist)
        foreach ($accounts as $a) {
            [$code, $name, $cat, $gCode, $pCode, $lvl, $isHdr, $norm, $sched, $dept, $rpt, $isCf, $isSys, $desc] = $a;
            $gid = $groupIdByCode[$gCode] ?? null;

            $existing = $db->table('pms_coa')->where('code', $code)->get()->getRowArray();
            if ($existing) {
                $db->table('pms_coa')->where('id', (int) $existing['id'])->update([
                    'group_id'        => $gid,
                    'category'        => $cat,
                    'account_level'   => $lvl,
                    'is_header'       => $isHdr,
                    'normal_balance'  => $norm,
                    'usali_schedule'  => $sched,
                    'department_code' => $dept,
                    'report_type'     => $rpt,
                    'is_cash_flow'    => $isCf,
                    'is_system'       => $isSys,
                    'description'     => ! empty($existing['description']) ? $existing['description'] : $desc,
                    'deleted_at'      => null,
                    'updated_at'      => $now,
                    'updated_by'      => $actorId,
                ]);
                $coaIdByCode[$code] = (int) $existing['id'];
                $accountsUpdated++;
            } else {
                $db->table('pms_coa')->insert([
                    'group_id'        => $gid,
                    'parent_id'       => null,
                    'code'            => $code,
                    'name'            => $name,
                    'category'        => $cat,
                    'account_level'   => $lvl,
                    'is_header'       => $isHdr,
                    'normal_balance'  => $norm,
                    'usali_schedule'  => $sched,
                    'department_code' => $dept,
                    'report_type'     => $rpt,
                    'is_cash_flow'    => $isCf,
                    'is_system'       => $isSys,
                    'description'     => $desc,
                    'is_active'       => 1,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                    'created_by'      => $actorId,
                ]);
                $coaIdByCode[$code] = (int) $db->insertID();
                $accountsCreated++;
            }
        }

        // Pass 2: Link parent_id hierarchy cleanly
        foreach ($accounts as $a) {
            $code  = $a[0];
            $pCode = $a[4];
            if ($pCode !== null && isset($coaIdByCode[$code], $coaIdByCode[$pCode])) {
                $db->table('pms_coa')
                    ->where('id', $coaIdByCode[$code])
                    ->update(['parent_id' => $coaIdByCode[$pCode]]);
            }
        }

        return [
            'groups_total'     => count($groups),
            'groups_created'   => $groupsCreated,
            'accounts_total'   => count($accounts),
            'accounts_created' => $accountsCreated,
            'accounts_updated' => $accountsUpdated,
        ];
    }
}
