<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Standard Hotel Chart of Accounts (COA) — USALI 11th/12th Revised Edition (Dual Language ID / EN).
 *
 * 15 USALI Account Groups with Expenses structured into 4 standard hotel groups:
 *   1. Cost (51000)           — F&B Cost of Sales + unified Other Cost (Non-F&B)
 *   2. PTEB (52000)           — Labour Costs & Related Expenses across 9 departments
 *                               (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC) × 7 USALI lines
 *   3. Other Expenses (61000) — Other Operating Expenses across 9 departments
 *                               (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC) + Fixed Charges
 *   4. Utilities (65000)      — Schedule 9 Utilities (Electricity, Water, Gas/Fuel, Waste)
 *
 * Idempotent & non-destructive: preserves existing COA IDs so journals & foreign
 * keys are never broken. Run standalone via:
 *   php spark db:seed UsaliCoaSeeder
 */
class UsaliCoaSeeder extends Seeder
{
    public function run()
    {
        self::seedInto($this->db, null);
    }

    /**
     * 9 Standard Hotel Operating & Support Departments for PTEB & Other Expenses.
     */
    public static function getExpenseDepartments(): array
    {
        return [
            'FO'    => ['prefix_pteb' => '521', 'prefix_oth' => '611', 'name_en' => 'Front Office',               'name_id' => 'Front Office (Kantor Depan)',      'schedule' => 'Schedule 1 — Rooms (FO)'],
            'HK'    => ['prefix_pteb' => '522', 'prefix_oth' => '612', 'name_en' => 'Housekeeping',               'name_id' => 'Housekeeping (Tata Graha)',        'schedule' => 'Schedule 1 — Rooms (HK)'],
            'FBS'   => ['prefix_pteb' => '523', 'prefix_oth' => '613', 'name_en' => 'F&B Service',                'name_id' => 'F&B Service (Pelayanan F&B)',      'schedule' => 'Schedule 2 — Food & Beverage (FBS)'],
            'FBP'   => ['prefix_pteb' => '524', 'prefix_oth' => '614', 'name_en' => 'F&B Product',                'name_id' => 'F&B Product (Kitchen / Dapur)',    'schedule' => 'Schedule 2 — Food & Beverage (FBP)'],
            'OOD'   => ['prefix_pteb' => '525', 'prefix_oth' => '615', 'name_en' => 'Other Operated Dept (OOD)',  'name_id' => 'Departemen Operasional Lain (OOD)','schedule' => 'Schedule 3 — Other Operated Dept'],
            'AG'    => ['prefix_pteb' => '526', 'prefix_oth' => '616', 'name_en' => 'Admin & General (A&G)',      'name_id' => 'Administrasi & Umum (A&G)',        'schedule' => 'Schedule 5 — Administrative & General'],
            'IT'    => ['prefix_pteb' => '527', 'prefix_oth' => '617', 'name_en' => 'Information & Telecom (IT)', 'name_id' => 'Sistem Informasi & IT (IT)',       'schedule' => 'Schedule 6 — Information & Telecom'],
            'SM'    => ['prefix_pteb' => '528', 'prefix_oth' => '618', 'name_en' => 'Sales & Marketing (S&M)',    'name_id' => 'Penjualan & Pemasaran (S&M)',      'schedule' => 'Schedule 7 — Sales & Marketing'],
            'POMEC' => ['prefix_pteb' => '529', 'prefix_oth' => '619', 'name_en' => 'POMEC / Engineering',        'name_id' => 'POMEC / Teknik & Pemeliharaan',    'schedule' => 'Schedule 8 — Property Ops & Maintenance'],
        ];
    }

    /**
     * 15 USALI Standard Account Groups (Dual Language ID / EN).
     * Format: [code, name_en, name_id, category, normal_balance, usali_schedule, report_type, department_code, sort_order, description]
     */
    public static function getGroups(): array
    {
        return [
            // Balance Sheet — Assets
            ['11000', 'Cash & Bank Equivalents',            'Kas & Setara Bank',                          'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                  'BALANCE_SHEET',    'BS',    10,  'Kas FO, Kas Outlet, Petty Cash, dan Rekening Bank Operasional Hotel.'],
            ['11200', 'Accounts Receivable',                'Piutang Usaha & Tamu',                       'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                  'BALANCE_SHEET',    'BS',    20,  'Piutang Tamu (Guest Ledger), City Ledger, EDC/Kartu Kredit, dan OTA.'],
            ['11500', 'Inventories & Prepaid Expenses',     'Persediaan & Biaya Dibayar Dimuka',          'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                  'BALANCE_SHEET',    'BS',    30,  'Persediaan F&B, Guest Supplies, Linen/HK, Engineering, dan Biaya Dibayar Dimuka.'],
            ['12000', 'Property, Plant & Equipment (Fixed)','Aset Tetap (Properti & Peralatan)',          'ASSET',     'DEBIT',  'Balance Sheet — Fixed Assets',                    'BALANCE_SHEET',    'BS',    40,  'Tanah, Bangunan, FF&E, Operating Equipment, IT Hardware, dan Akumulasi Penyusutan.'],

            // Balance Sheet — Liabilities
            ['21000', 'Current Liabilities & Tax/Service',  'Liabilitas Jangka Pendek & Pajak/Service',   'LIABILITY', 'CREDIT', 'Balance Sheet — Current Liabilities',             'BALANCE_SHEET',    'BS',    50,  'Hutang Usaha, Hutang Pajak PB1/PPh, Hutang Service Charge, Deposit Tamu, dan Akrual.'],
            ['22000', 'Long-Term Liabilities',              'Liabilitas Jangka Panjang',                  'LIABILITY', 'CREDIT', 'Balance Sheet — Long-Term Liabilities',           'BALANCE_SHEET',    'BS',    60,  'Pinjaman Bank Jangka Panjang, Cadangan FF&E, dan Kewajiban Imbalan Kerja.'],

            // Balance Sheet — Equity
            ['31000', "Owner's Equity & Retained Earnings", 'Ekuitas Pemilik & Laba Ditahan',             'EQUITY',    'CREDIT', "Balance Sheet — Owner's Equity",                  'BALANCE_SHEET',    'BS',    70,  'Modal Disetor, Laba Ditahan, Laba Tahun Berjalan, dan Prive/Dividen.'],

            // Operating Revenue — USALI Schedules 1-4
            ['41000', 'Rooms Revenue',                      'Pendapatan Kamar',                           'REVENUE',   'CREDIT', 'Schedule 1 — Rooms',                              'INCOME_STATEMENT', 'FO',    110, 'Pendapatan Kamar Transient, Group, Contract, Extra Bed/Other Room, dan Rebate Kamar.'],
            ['42000', 'Food & Beverage Revenue',            'Pendapatan Makanan & Minuman (F&B)',         'REVENUE',   'CREDIT', 'Schedule 2 — Food & Beverage',                    'INCOME_STATEMENT', 'FBS',   120, 'Pendapatan Makanan, Minuman, Banquet/Meeting, Minibar, dan Sewa Ruang Fungsi.'],
            ['43000', 'Other Operated Departments Revenue', 'Pendapatan Departemen Operasional Lain',     'REVENUE',   'CREDIT', 'Schedule 3 — Other Operated Departments',         'INCOME_STATEMENT', 'OOD',   130, 'Pendapatan Guest Laundry, Spa & Massage, Parkir/Transportasi, dan Telepon/Business Center.'],
            ['44000', 'Miscellaneous Income',               'Pendapatan Lain-lain',                       'REVENUE',   'CREDIT', 'Schedule 4 — Miscellaneous Income',               'INCOME_STATEMENT', 'AG',    140, 'Pendapatan Lain-lain, Sewa Tenant/Space Rental, Komisi, dan Selisih Kurs.'],

            // Expenses — 4 Standard Hotel USALI Groups (1. Cost, 2. PTEB, 3. Other Expenses, 4. Utilities)
            ['51000', 'Cost',                               'Harga Pokok Penjualan (Cost)',               'EXPENSE',   'DEBIT',  'Expense Group 1 — Cost (F&B Cost & Other Cost)',  'INCOME_STATEMENT', 'FBP',   210, 'Beban Pokok Penjualan F&B (Makanan, Minuman, Minibar, Banquet) dan Other Cost (Non-F&B).'],
            ['52000', 'PTEB',                               'Biaya Tenaga Kerja & Tunjangan (PTEB)',      'EXPENSE',   'DEBIT',  'Expense Group 2 — PTEB (9 Departments)',          'INCOME_STATEMENT', 'AG',    220, 'Payroll, Training & Employee Benefits dikelompokkan per departemen (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC).'],
            ['61000', 'Other Expenses',                     'Beban Operasional Lainnya (Other Expenses)', 'EXPENSE',   'DEBIT',  'Expense Group 3 — Other Expenses (9 Departments)','INCOME_STATEMENT', 'AG',    230, 'Beban Operasional Lainnya per departemen (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC) & Fixed Charges.'],
            ['65000', 'Utilities',                          'Utilitas & Energi (Utilities)',              'EXPENSE',   'DEBIT',  'Expense Group 4 — Utilities (Schedule 9)',        'INCOME_STATEMENT', 'POMEC', 240, 'Listrik (PLN), Air (PDAM / Deep Well), Gas & BBM Genset (Solar), serta Pengolahan Limbah & Sampah.'],
        ];
    }

    /**
     * Detailed Bilingual USALI Hotel Chart of Accounts.
     * Format: [code, name_en, name_id, category, group_code, parent_code, level, is_header, normal_bal, schedule, dept, report_type, is_cf, is_sys, desc]
     */
    public static function getAccounts(): array
    {
        $accounts = [
            // =================================================================
            // 11000 CASH & BANK
            // =================================================================
            ['11010', 'Cash on Hand (Front Office)',              'Kas Tunai Front Office',                      'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FO', 'BALANCE_SHEET', 1, 1, 'Kas utama penerimaan tunai Front Office / Kasir FO.'],
            ['11011', 'Cash Outlet (F&B / Resto / Bar)',          'Kas Tunai Outlet (F&B / Resto / Bar)',        'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FBS','BALANCE_SHEET', 1, 1, 'Kas penerimaan tunai outlet F&B dan layanan tamu.'],
            ['11012', 'Petty Cash — General Cashier',             'Kas Kecil — General Cashier',                 'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG', 'BALANCE_SHEET', 1, 0, 'Kas kecil operasional harian General Cashier.'],
            ['11013', 'House Bank / Cashier Float',               'Modal Kasir (House Bank / Float)',            'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FO', 'BALANCE_SHEET', 1, 0, 'Modal kerja kembalian (float) shift kasir FO & outlet.'],
            ['11040', 'Bank - BCA',                               'Bank - BCA',                                  'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Rekening operasional & settlement EDC/QRIS Bank BCA.'],
            ['11041', 'Bank - Mandiri',                           'Bank - Mandiri',                              'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 1, 'Rekening operasional & settlement EDC/QRIS Bank Mandiri.'],
            ['11042', 'Bank - BNI / BRI Operational',             'Bank - BNI / BRI Operasional',                'ASSET', '11000', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'BS', 'BALANCE_SHEET', 1, 0, 'Rekening operasional & settlement Bank BNI / BRI.'],

            // =================================================================
            // 11200 ACCOUNTS RECEIVABLE
            // =================================================================
            ['11020', 'Accounts Receivable - Guest Ledger',       'Piutang Tamu In-House (Guest Ledger)',        'ASSET', '11200', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FO', 'BALANCE_SHEET', 0, 1, 'Piutang berjalan tamu In-House (saldo folio aktif sebelum settlement).'],
            ['11030', 'Accounts Receivable - City Ledger',        'Piutang Corporate / Instansi (City Ledger)',  'ASSET', '11200', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG', 'BALANCE_SHEET', 0, 1, 'Piutang perusahaan / corporate / instansi pasca check-out (AR Aging).'],
            ['11031', 'AR - Credit Card / EDC Clearing',          'Piutang Kliring Kartu Kredit / EDC',          'ASSET', '11200', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG', 'BALANCE_SHEET', 0, 0, 'Piutang sementara transaksi kartu kredit/debit sebelum dana cair ke bank.'],
            ['11032', 'AR - OTA & Travel Agent Clearing',         'Piutang OTA & Biro Perjalanan',               'ASSET', '11200', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG', 'BALANCE_SHEET', 0, 0, 'Piutang voucher / kolektif dari OTA (Traveloka, Agoda, Booking.com, Tiket.com).'],
            ['11035', 'Allowance for Doubtful Accounts',          'Penyisihan Piutang Tak Tertagih',             'ASSET', '11200', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Assets', 'AG', 'BALANCE_SHEET', 0, 0, 'Akun kontra penyisihan piutang tak tertagih (City Ledger).'],

            // =================================================================
            // 11500 INVENTORIES & PREPAIDS
            // =================================================================
            ['11510', 'Inventory - Food Supplies',                'Persediaan Bahan Makanan',                    'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FBP',  'BALANCE_SHEET', 0, 0, 'Persediaan bahan makanan di General Store & Kitchen.'],
            ['11520', 'Inventory - Beverage Supplies',            'Persediaan Minuman & Bar',                    'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'FBS',  'BALANCE_SHEET', 0, 0, 'Persediaan minuman, wine, spirits, dan minibar.'],
            ['11530', 'Inventory - Guest Supplies & Amenities',   'Persediaan Amenities & Perlengkapan Tamu',    'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'HK',   'BALANCE_SHEET', 0, 0, 'Persediaan perlengkapan kamar tamu (soap, dental kit, slipper, amenities).'],
            ['11540', 'Inventory - Housekeeping & Cleaning',      'Persediaan Chemical & Kebersihan HK',         'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'HK',   'BALANCE_SHEET', 0, 0, 'Persediaan chemical pembersih dan perlengkapan Housekeeping.'],
            ['11550', 'Inventory - Engineering & Maintenance',    'Persediaan Material Teknik (POMEC)',          'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'POMEC','BALANCE_SHEET', 0, 0, 'Persediaan suku cadang lampu, AC, plumbing, dan material Engineering.'],
            ['11610', 'Prepaid Insurance',                        'Asuransi Dibayar Dimuka',                     'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG',   'BALANCE_SHEET', 0, 0, 'Asuransi properti & liabilitas dibayar dimuka.'],
            ['11620', 'Prepaid Rent & Software Licenses',         'Sewa & Lisensi Dibayar Dimuka',               'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'IT',   'BALANCE_SHEET', 0, 0, 'Sewa & lisensi software tahunan dibayar dimuka.'],
            ['11630', 'Prepaid Taxes',                            'Pajak Dibayar Dimuka',                        'ASSET', '11500', null, 3, 0, 'DEBIT',  'Balance Sheet — Current Assets', 'AG',   'BALANCE_SHEET', 0, 0, 'Pajak dibayar dimuka / kredit pajak.'],

            // =================================================================
            // 12000 FIXED ASSETS
            // =================================================================
            ['12110', 'Land',                                     'Tanah',                                       'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Aset tetap tanah properti hotel.'],
            ['12120', 'Building & Building Improvements',         'Bangunan & Renovasi Permanen',                'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Bangunan utama hotel, renovasi permanen, dan infrastruktur.'],
            ['12130', 'Furniture, Fixtures & Equipment (FF&E)',   'Perabotan & Peralatan Hotel (FF&E)',          'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Perabotan kamar, lobi, restoran, mesin kitchen, dan peralatan ruang meeting.'],
            ['12140', 'Operating Equipment (Linen, China, Glass)','Peralatan Operasional (Linen/China/Glass)',   'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Par stock linen, handuk, chinaware, glassware, dan silverware.'],
            ['12150', 'IT Hardware, Network & PMS Software',      'Perangkat Keras IT, Jaringan & Software PMS', 'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'IT', 'BALANCE_SHEET', 0, 0, 'Server, komputer FO/POS, CCTV, Wi-Fi Access Point, dan lisensi software.'],
            ['12160', 'Hotel Vehicles & Shuttle',                 'Kendaraan Operasional & Shuttle Hotel',       'ASSET', '12000', null, 3, 0, 'DEBIT',  'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Kendaraan operasional hotel dan shuttle antar-jemput bandara.'],
            ['12910', 'Accumulated Depreciation - Building',      'Akumulasi Penyusutan Bangunan',               'ASSET', '12000', null, 3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan bangunan (contra asset).'],
            ['12920', 'Accumulated Depreciation - FF&E',          'Akumulasi Penyusutan FF&E',                   'ASSET', '12000', null, 3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan furniture, fixtures & equipment (contra asset).'],
            ['12930', 'Accumulated Depreciation - Equipment/IT',  'Akumulasi Penyusutan Peralatan & IT',         'ASSET', '12000', null, 3, 0, 'CREDIT', 'Balance Sheet — Fixed Assets',   'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi penyusutan kendaraan, IT, dan operating equipment.'],

            // =================================================================
            // 21000 CURRENT LIABILITIES
            // =================================================================
            ['21010', 'Tax Payable (PB1 / Room Tax)',             'Hutang Pajak Hotel (PB1 Kamar)',              'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak Hotel (PB1) dari pendapatan kamar & jasa terkait.'],
            ['21011', 'FB Tax Payable (PB1)',                     'Hutang Pajak Restoran (PB1 F&B)',             'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak Restoran / F&B (PB1).'],
            ['21012', 'Withholding Tax Payable (PPh 21/23/4(2))', 'Hutang Pajak Pemotongan (PPh 21/23/4(2))',    'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'AG', 'BALANCE_SHEET', 0, 0, 'Hutang pemotongan pajak karyawan & vendor (PPh 21, PPh 23, PPh Final).'],
            ['21013', 'Tax Payable (PB1) - OOD / MOD',            'Hutang Pajak (PB1) — OOD / MOD',              'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak (PB1) dari departemen operasi lainnya (Laundry / OOD / MOD).'],
            ['21014', 'Tax Payable (PB1) - Miscellaneous',        'Hutang Pajak (PB1) — Lain-lain',              'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang Pajak (PB1) dari pendapatan lain-lain (Spa, Business Center, Misc).'],
            ['21020', 'Service Charge Payable - Room',            'Hutang Service Charge — Kamar',               'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge karyawan dari pendapatan kamar.'],
            ['21021', 'Service Charge Payable - F&B',             'Hutang Service Charge — F&B',                 'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge karyawan dari pendapatan F&B.'],
            ['21022', 'Service Charge Payable - OOD / MOD',       'Hutang Service Charge — OOD / MOD',           'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge dari departemen operasi lainnya (Laundry / OOD / MOD).'],
            ['21023', 'Service Charge Payable - Miscellaneous',   'Hutang Service Charge — Lain-lain',           'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'BS', 'BALANCE_SHEET', 0, 1, 'Hutang pembagian Service Charge dari pendapatan lain-lain (Spa, Business Center, Misc).'],
            ['21030', 'Accounts Payable - Trade Vendors',         'Hutang Usaha Supplier / Vendor',              'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'AG', 'BALANCE_SHEET', 0, 0, 'Hutang pembelian bahan makanan, supplies, dan jasa supplier hotel.'],
            ['21040', 'Advance Deposits / Unearned Revenue',      'Uang Muka Tamu / Pendapatan Diterima Dimuka', 'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'FO', 'BALANCE_SHEET', 0, 0, 'Uang muka reservasi kamar, grup, atau banquet sebelum tanggal menginap/acara.'],
            ['21050', 'Accrued Payroll, THR & Benefits',          'Beban Gaji, THR & Tunjangan Masih Harus Dibayar','LIABILITY','21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'AG', 'BALANCE_SHEET', 0, 0, 'Beban gaji, BPJS, lembur, dan THR yang masih harus dibayar.'],
            ['21060', 'Accrued Utilities & Operating Expenses',   'Akrual Utilitas & Beban Operasional',         'LIABILITY', '21000', null, 3, 0, 'CREDIT', 'Balance Sheet — Current Liabilities', 'AG', 'BALANCE_SHEET', 0, 0, 'Akrual listrik, air, komisi OTA, dan beban operasional akhir bulan.'],

            // =================================================================
            // 22000 LONG-TERM LIABILITIES
            // =================================================================
            ['22010', 'Long-Term Bank Loan / Mortgage',           'Pinjaman Bank Jangka Panjang',                'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Pinjaman investasi / kredit properti jangka panjang.'],
            ['22020', 'FF&E Replacement Reserve Liability',       'Cadangan Penggantian FF&E',                   'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'BS', 'BALANCE_SHEET', 0, 0, 'Dana cadangan penggantian FF&E sesuai perjanjian manajemen hotel.'],
            ['22030', 'Employee Post-Employment Benefit',         'Liabilitas Imbalan Pascakerja (PSAK 24)',     'LIABILITY', '22000', null, 3, 0, 'CREDIT', 'Balance Sheet — Long-Term Liabilities', 'AG', 'BALANCE_SHEET', 0, 0, 'Liabilitas imbalan pascakerja karyawan (PSAK 24).'],

            // =================================================================
            // 31000 OWNER'S EQUITY
            // =================================================================
            ['31010', 'Paid-in Capital / Share Capital',          'Modal Disetor / Saham',                       'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Modal disetor pemilik / pemegang saham hotel.'],
            ['31020', 'Retained Earnings',                        'Laba Ditahan',                                'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Akumulasi saldo laba ditahan dari tahun-tahun sebelumnya.'],
            ['31030', 'Current Year Net Profit / (Loss)',         'Laba / (Rugi) Tahun Berjalan',                'EQUITY', '31000', null, 3, 0, 'CREDIT', "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Laba / (Rugi) bersih tahun buku berjalan.'],
            ['31040', 'Owner Draw / Dividends',                   'Prive Pemilik / Dividen',                     'EQUITY', '31000', null, 3, 0, 'DEBIT',  "Balance Sheet — Owner's Equity", 'BS', 'BALANCE_SHEET', 0, 0, 'Pengambilan pemilik atau pembagian dividen.'],

            // =================================================================
            // 41000 SCHEDULE 1 — ROOMS REVENUE
            // =================================================================
            ['41010', 'Room Revenue',                             'Pendapatan Kamar (Induk)',                    'REVENUE', '41000', null,    2, 1, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan kamar (USALI Schedule 1).'],
            ['41011', 'Transient Room Revenue',                   'Pendapatan Kamar Transient (Individu)',       'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 1, 'Pendapatan kamar tamu individu (Walk-in, Retail, OTA, Corporate FIT).'],
            ['41012', 'Group Room Revenue',                       'Pendapatan Kamar Grup / Rombongan',           'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 1, 'Pendapatan kamar rombongan / grup corporate, government, dan tour series.'],
            ['41013', 'Other Room Revenue',                       'Pendapatan Kamar Lainnya (EXB/LCO/ECI)',      'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 1, 'Pendapatan Extra Bed, Day-Use, Early Check-In, dan Late Check-Out.'],
            ['41014', 'Contract Room Revenue',                    'Pendapatan Kamar Kontrak',                    'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 0, 'Pendapatan kamar kontrak jangka panjang (Airline Crew / Long-Stay Contract).'],
            ['41015', 'Cancellation & No-Show Fee Revenue',       'Pendapatan Denda Pembatalan & No-Show',       'REVENUE', '41000', '41010', 3, 0, 'CREDIT', 'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 0, 'Pendapatan denda pembatalan dan No-Show reservasi kamar.'],
            ['41019', 'Room Revenue Allowances & Rebates',        'Potongan & Koreksi Pendapatan Kamar',         'REVENUE', '41000', '41010', 3, 0, 'DEBIT',  'Schedule 1 — Rooms', 'FO', 'INCOME_STATEMENT', 0, 0, 'Akun kontra potongan / koreksi / rebate harga kamar.'],

            // =================================================================
            // 42000 SCHEDULE 2 — FOOD & BEVERAGE REVENUE
            // =================================================================
            ['41020', 'F&B Revenue',                              'Pendapatan F&B (Induk)',                      'REVENUE', '42000', null,    2, 1, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan Food & Beverage (USALI Schedule 2).'],
            ['42011', 'Restaurant Food Revenue',                  'Pendapatan Makanan Restoran',                 'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan di restoran utama, coffee shop, dan sarapan tambahan.'],
            ['42012', 'Room Service Food Revenue',                'Pendapatan Makanan Room Service',             'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan In-Room Dining / Room Service.'],
            ['42013', 'Banquet & Catering Food Revenue',          'Pendapatan Makanan Banquet & Meeting',        'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan makanan paket meeting, wedding, dan banquet catering.'],
            ['42014', 'Minibar Food Revenue',                     'Pendapatan Makanan Minibar',                  'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan snack / makanan minibar di kamar.'],
            ['42021', 'Restaurant Beverage Revenue',              'Pendapatan Minuman Restoran & Bar',           'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan minuman di restoran, lounge, dan bar.'],
            ['42022', 'Room Service Beverage Revenue',            'Pendapatan Minuman Room Service',             'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 1, 'Pendapatan minuman In-Room Dining / Room Service.'],
            ['42023', 'Banquet Beverage Revenue',                 'Pendapatan Minuman Banquet & Coffee Break',   'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan minuman dan coffee break acara banquet / meeting.'],
            ['42024', 'Minibar Beverage Revenue',                 'Pendapatan Minuman Minibar',                  'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan minuman minibar kamar.'],
            ['42031', 'Function Room / Venue Rental Revenue',     'Pendapatan Sewa Ruang Meeting / Ballroom',    'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa ballroom, ruang meeting, dan venue acara.'],
            ['42032', 'Audiovisual & Banquet Misc Revenue',       'Pendapatan Audiovisual & Lainnya Banquet',    'REVENUE', '42000', '41020', 3, 0, 'CREDIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa LCD, sound system, dekorasi, dan cover charge F&B.'],
            ['42099', 'F&B Allowances & Discounts',               'Diskon & Potongan Pendapatan F&B',            'REVENUE', '42000', '41020', 3, 0, 'DEBIT',  'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Akun kontra diskon dan potongan harga F&B.'],

            // =================================================================
            // 43000 SCHEDULE 3 — OTHER OPERATED DEPARTMENTS REVENUE
            // =================================================================
            ['43011', 'Laundry & Dry Cleaning Revenue',           'Pendapatan Guest Laundry & Dry Cleaning',     'REVENUE', '43000', null, 3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 1, 'Pendapatan layanan cuci & dry cleaning tamu (In-House / Valet Laundry).'],
            ['43012', 'Spa & Massage Revenue',                    'Pendapatan Spa & Massage',                    'REVENUE', '43000', null, 3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 1, 'Pendapatan layanan Spa, Massage, Sauna, dan Health Club.'],
            ['43014', 'Guest Transport & Parking Revenue',        'Pendapatan Transportasi & Parkir Tamu',       'REVENUE', '43000', null, 3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Pendapatan antar-jemput bandara, rental mobil, dan parkir tamu.'],
            ['43015', 'Telephone, Internet & Business Center',    'Pendapatan Telepon, Internet & Business Ctr', 'REVENUE', '43000', null, 3, 0, 'CREDIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Pendapatan cetak dokumen, fotokopi, ruang kerja, dan layanan telekomunikasi.'],

            // =================================================================
            // 44000 SCHEDULE 4 — MISCELLANEOUS INCOME
            // =================================================================
            ['41030', 'Other Revenue',                            'Pendapatan Lain-lain (Induk)',                'REVENUE', '44000', null,    2, 1, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'AG', 'INCOME_STATEMENT', 0, 1, 'Induk pendapatan lain-lain (USALI Schedule 4).'],
            ['43013', 'Miscellaneous Revenue',                    'Pendapatan Rupa-rupa / Lainnya',              'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'AG', 'INCOME_STATEMENT', 0, 1, 'Pendapatan lain-lain di luar departemen operasional utama (hilang kunci, dll).'],
            ['44011', 'Space Rental & Tenant Concessions',        'Pendapatan Sewa Ruang / Konsesi Tenant',      'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'AG', 'INCOME_STATEMENT', 0, 0, 'Pendapatan sewa kios, ATM, atau konsesi tenant di area hotel.'],
            ['44012', 'Commissions & Foreign Exchange Gain',      'Pendapatan Komisi & Selisih Kurs',            'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'AG', 'INCOME_STATEMENT', 0, 0, 'Komisi pihak ketiga dan keuntungan selisih kurs valuta asing.'],
            ['44013', 'Interest & Bank Income',                   'Pendapatan Bunga Bank / Jasa Giro',           'REVENUE', '44000', '41030', 3, 0, 'CREDIT', 'Schedule 4 — Miscellaneous Income', 'AG', 'INCOME_STATEMENT', 0, 0, 'Pendapatan jasa giro / bunga bank.'],

            // =================================================================
            // EXPENSE GROUP 1: 51000 COST (F&B Cost + Unified Other Cost)
            // =================================================================
            ['51100', 'Cost of Food & Beverage Sales',            'Harga Pokok Penjualan F&B (F&B Cost)',        'EXPENSE', '51000', null,    2, 1, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FBP', 'INCOME_STATEMENT', 0, 0, 'Induk Harga Pokok Penjualan (COGS) Departemen Food & Beverage.'],
            ['51110', 'Cost of Food Sales',                       'HPP Makanan (Cost of Food)',                  'EXPENSE', '51000', '51100', 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FBP', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan bahan makanan restoran, breakfast, room service & banquet.'],
            ['51120', 'Cost of Beverage Sales',                   'HPP Minuman (Cost of Beverage)',              'EXPENSE', '51000', '51100', 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan minuman restoran, bar, lounge, room service & banquet.'],
            ['51130', 'Cost of Minibar Sales',                    'HPP Minibar (Cost of Minibar)',               'EXPENSE', '51000', '51100', 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FBS', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan makanan & minuman minibar kamar.'],
            ['51140', 'Cost of Banquet & Catering',               'HPP Banquet & Catering',                      'EXPENSE', '51000', '51100', 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FBP', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan paket makanan & coffee break banquet/meeting.'],
            ['51200', 'Other Cost',                               'Beban Pokok Lainnya (Other Cost Non-F&B)',    'EXPENSE', '51000', null,    2, 1, 'DEBIT', 'Schedule 3 — Other Cost (Non-F&B)', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Induk seluruh beban pokok penjualan selain F&B (Laundry, Spa, Transport, dll).'],
            ['51210', 'Other Cost of Sales (Non-F&B)',            'HPP / Beban Pokok Lainnya (Non-F&B)',         'EXPENSE', '51000', '51200', 3, 0, 'DEBIT', 'Schedule 3 — Other Cost (Non-F&B)', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Gabungan beban pokok langsung selain F&B: Guest Laundry, Spa/Terapis, Transportasi & OOD lainnya.'],
        ];

        // =====================================================================
        // EXPENSE GROUP 2: 52000 PTEB — 9 Departments × 7 Exact USALI Lines
        // (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC)
        // =====================================================================
        $ptebLines = [
            '01' => ['Salaries & Wages',               'Gaji & Upah',                             'Gaji pokok dan upah tetap karyawan departemen.'],
            '02' => ['Service Charge Distribution',    'Distribusi Service Charge',               'Pembagian uang service charge bulanan kepada karyawan departemen.'],
            '03' => ['Bonuses & Incentives',           'Bonus & Insentif',                        'Bonus kinerja, upselling incentive, dan komisi karyawan departemen.'],
            '04' => ['Casual Worker',                  'Tenaga Harian Lepas (Casual Worker)',     'Upah tenaga kerja harian lepas (Daily Worker / Casual) departemen.'],
            '05' => ['Supplemental Pay',               'Tunjangan Tambahan / Lembur & THR',       'Uang lembur, THR, cuti diuangkan, dan tunjangan tambahan (Supplemental Pay).'],
            '06' => ['Employee Benefits Non-Taxable',  'Tunjangan Karyawan Non-Pajak',            'Manfaat karyawan bebas pajak (makan karyawan, seragam, BPJS tertentu, fasilitas).'],
            '07' => ['Employee Benefits Taxable',      'Tunjangan Karyawan Kena Pajak',           'Manfaat karyawan kena pajak (tunjangan jabatan/transport/kesehatan taxable, BPJS taxable).'],
        ];

        foreach (self::getExpenseDepartments() as $deptCode => $d) {
            $hdrCode = $d['prefix_pteb'] . '00';
            $accounts[] = [
                $hdrCode,
                strtoupper($deptCode) . ' — Labour Costs & Related Expenses',
                strtoupper($deptCode) . ' — Biaya Tenaga Kerja & Beban Terkait (' . $d['name_id'] . ')',
                'EXPENSE',
                '52000',
                null,
                2,
                1,
                'DEBIT',
                $d['schedule'],
                $deptCode,
                'INCOME_STATEMENT',
                0,
                0,
                'Induk biaya tenaga kerja (PTEB) departemen ' . $d['name_en'] . '.',
            ];

            foreach ($ptebLines as $suffix => [$enLabel, $idLabel, $desc]) {
                $accounts[] = [
                    $d['prefix_pteb'] . $suffix,
                    $deptCode . ' - ' . $enLabel,
                    $deptCode . ' - ' . $idLabel,
                    'EXPENSE',
                    '52000',
                    $hdrCode,
                    3,
                    0,
                    'DEBIT',
                    $d['schedule'],
                    $deptCode,
                    'INCOME_STATEMENT',
                    0,
                    0,
                    $d['name_en'] . ': ' . $desc,
                ];
            }
        }

        // =====================================================================
        // EXPENSE GROUP 3: 61000 OTHER EXPENSES — Grouped by 9 Departments
        // (FO, HK, FBS, FBP, OOD, AG, IT, SM, POMEC) + Fixed Charges
        // =====================================================================
        $otherExpByDept = [
            'FO' => [
                ['01', 'Commissions (OTA & Travel Agent)',        'Komisi OTA & Biro Perjalanan',                  'Komisi penjualan kamar ke OTA dan travel agent.'],
                ['02', 'Reservation, GDS & Channel Fees',         'Biaya Reservasi, GDS & Channel Manager',        'Biaya transaksi booking engine, GDS, dan channel reservation.'],
                ['03', 'Guest Transportation & Airport Shuttle',  'Transportasi Tamu & Shuttle Bandara',           'Biaya antar-jemput tamu, bellboy/concierge transport.'],
                ['04', 'Complimentary Services & VIP Amenities',  'Fasilitas Komplimen & Welcome Drink Tamu',      'Welcome drink, fruit basket, dan fasilitas komplimen tamu VIP.'],
                ['05', 'Printing, Stationery & Keycards',         'Cetak Formulir, ATK & Keycard Kamar',           'Keycard RFID, registration card, amplop kunci, dan ATK FO.'],
                ['06', 'Uniforms & Miscellaneous FO Expenses',    'Seragam & Beban Operasional Lainnya FO',        'Perawatan seragam dan beban operasional kecil Front Office.'],
            ],
            'HK' => [
                ['01', 'Guest Supplies & Room Amenities',         'Perlengkapan & Amenities Kamar Tamu',           'Sabun, sampo, dental kit, slipper, kopi/teh, dan air mineral kamar.'],
                ['02', 'Cleaning Supplies & Chemicals',           'Bahan Pembersih & Chemical Housekeeping',       'Chemical pembersih kamar, toilet, kaca, tisu, dan alat kebersihan.'],
                ['03', 'Linen, Towel & Bedding Replacement',      'Penggantian Linen, Handuk & Sprei',             'Penggantian sprei, duvet, sarung bantal, dan handuk kamar.'],
                ['04', 'House Laundry & Dry Cleaning',            'Biaya Laundry Linen & Seragam (House)',         'Biaya pencucian linen kamar, tirai, dan seragam karyawan.'],
                ['05', 'Flower, Decoration & Room Pest Control',  'Dekorasi Bunga & Pest Control Kamar',           'Bunga lobi/kamar, pengharum ruangan, dan pest control kamar.'],
                ['06', 'Uniforms & Miscellaneous HK Expenses',    'Seragam & Beban Operasional Lainnya HK',        'Seragam staf dan beban operasional kecil Housekeeping.'],
            ],
            'FBS' => [
                ['01', 'China, Glassware & Silverware',           'Penggantian Piring, Gelas & Peralatan Makan',   'Penggantian chinaware, glassware, dan cutlery pecah/rusak.'],
                ['02', 'Restaurant Linen, Tablecloth & Napkins',  'Linen Restoran, Taplak Meja & Napkin',          'Penggantian dan pencucian taplak meja, skirting banquet, dan napkin.'],
                ['03', 'Paper, Takeaway & Service Supplies',      'Kemasan Takeaway, Tisu & Perlengkapan Service', 'Kemasan takeaway, tisu makan, sedotan, tusuk gigi, dan disposables.'],
                ['04', 'Banquet Decoration, Music & Entertainment','Dekorasi Banquet, Musik & Hiburan',            'Dekorasi event, live music, sound, dan perlengkapan banquet.'],
                ['05', 'Menu Printing, Uniforms & Misc FBS',      'Cetak Menu, Seragam & Beban Lainnya FBS',       'Cetak buku menu, seragam waiter/bartender, dan beban kecil F&B Service.'],
            ],
            'FBP' => [
                ['01', 'Kitchen Fuel & Cooking Gas (LPG)',        'Gas LPG & Bahan Bakar Dapur',                   'Pemakaian gas LPG, arang, dan bahan bakar memasak kitchen.'],
                ['02', 'Kitchen Utensils & Smallwares',           'Peralatan Masak & Kitchen Utensils',            'Penggantian panci, wajan, pisau, talenan, dan peralatan dapur kecil.'],
                ['03', 'Stewarding Cleaning & Dishwashing Chem',  'Chemical Cuci Piring & Stewarding',             'Sabun dishwashing machine, sanitizer dapur, dan perlengkapan steward.'],
                ['04', 'Kitchen Supplies, Foil & Wrapping',       'Perlengkapan Dapur, Alumunium Foil & Wrapping', 'Plastik wrap, alumunium foil, baking paper, dan sarung tangan dapur.'],
                ['05', 'Chef Uniforms & Misc Kitchen Expenses',   'Seragam Chef & Beban Lainnya F&B Product',      'Seragam chef/cook dan beban operasional kecil Kitchen.'],
            ],
            'OOD' => [
                ['01', 'Guest Laundry Operating Supplies',        'Perlengkapan Operasional Guest Laundry',        'Hanger, plastik laundry, tag nomor, dan supplies operasional laundry tamu.'],
                ['02', 'Spa & Health Club Operating Supplies',    'Perlengkapan Operasional Spa & Health Club',    'Handuk spa, linen massage, aromaterapi, dan supplies operasional spa.'],
                ['03', 'Business Center, Parking & Misc OOD',     'Beban Operasional Business Center, Parkir & OOD','Beban operasional ruang kerja, karcis parkir, dan OOD lainnya.'],
            ],
            'AG' => [
                ['01', 'Credit Card Merchant Fees & Bank Charges','Biaya MDR Kartu Kredit, QRIS & Admin Bank',     'Biaya MDR EDC/Kartu Kredit, QRIS, dan biaya administrasi transfer bank.'],
                ['02', 'Audit, Legal, Tax & Professional Fees',   'Biaya Audit, Legal, Konsultan & Perizinan',     'Jasa akuntan publik, konsultan pajak, notaris, dan perizinan usaha.'],
                ['03', 'Security & Safety Services',              'Jasa Keamanan Outsourcing & Keselamatan (K3)',  'Jasa satpam outsourcing, isi ulang APAR, dan keselamatan kerja.'],
                ['04', 'Office Supplies, Printing & Postage',     'ATK Kantor, Cetak, Materai & Pengiriman',       'ATK, tinta printer, cetak formulir back-office, materai, dan kurir.'],
                ['05', 'HR Training, Recruitment & Doubtful Debt','Pelatihan SDM, Rekrutmen & Penyisihan Piutang', 'Biaya training karyawan, rekrutmen, dan penyisihan piutang tak tertagih.'],
                ['06', 'Management & Franchise Royalty Fees',     'Management Fee & Royalty Merek (Schedule 10)',  'Base Management Fee, Incentive Fee, dan Franchise/Brand Royalty Fee.'],
                ['07', 'Property Tax (PBB) & Building Insurance', 'PBB, Sewa Properti & Asuransi (Schedule 11)',   'Pajak Bumi & Bangunan (PBB), sewa lahan/gedung, dan asuransi properti.'],
                ['08', 'Depreciation, Interest & Fixed Charges',  'Penyusutan, Bunga Pinjaman & Cadangan FF&E',    'Beban penyusutan aset tetap, bunga pinjaman bank, PPh Badan & FF&E Reserve.'],
            ],
            'IT' => [
                ['01', 'PMS, POS & Cloud Software Subscriptions', 'Langganan Software PMS, POS & Cloud',           'Langganan bulanan/tahunan sistem PMS, POS F&B, akuntansi & cloud backup.'],
                ['02', 'Internet, Dedicated Wi-Fi & Bandwidth',   'Internet Dedicated, Wi-Fi Tamu & Bandwidth',    'Tagihan ISP internet fiber, Wi-Fi tamu/kantor, dan domain/hosting.'],
                ['03', 'Telecom, PABX & Telephone Line Charges',  'Telekomunikasi, PABX & Tagihan Telepon',        'Tagihan telepon kantor, SIP trunk, dan pemeliharaan PABX kamar.'],
                ['04', 'IT Hardware, Network & CCTV Maintenance', 'Perawatan Komputer, Server, Jaringan & CCTV',   'Service PC/printer, router/AP, CCTV, keycard encoder, dan aksesoris IT.'],
            ],
            'SM' => [
                ['01', 'Digital Advertising & Social Media Ads',  'Iklan Digital, Google/Meta Ads & Promosi OTA',  'Biaya Google Ads, Instagram/Meta Ads, OTA sponsored listing, dan SEO.'],
                ['02', 'Collateral, Signage & Branding Material', 'Brosur, Banner, Foto/Video & Materi Branding',  'Cetak brosur, standing banner, signage, dan produksi konten foto/video.'],
                ['03', 'Client Entertainment, Sales Trip & Expo', 'Jamuan Klien, Perjalanan Dinas & Pameran',      'Sales call, pameran pariwisata/wedding expo, dan jamuan klien corporate.'],
                ['04', 'Loyalty Program, Website & Public Rel.',  'Program Loyalitas, Website & Public Relations', 'Biaya program member, pemeliharaan website booking, dan media/PR.'],
            ],
            'POMEC' => [
                ['01', 'Building, Painting & Civil Repairs',      'Perbaikan Bangunan, Pengecatan & Sipil',        'Perbaikan dinding, plafon, cat, keramik, atap, dan perbaikan sipil.'],
                ['02', 'HVAC, Air Conditioning & Chiller Maint.', 'Perawatan AC, Chiller & Mekanikal',             'Cuci/service AC kamar & publik, freon, chiller, dan exhaust fan.'],
                ['03', 'Electrical, Plumbing & Elevator Maint.',  'Perawatan Listrik, Plumbing & Lift',            'Service lift berkala, genset, panel listrik, lampu, dan perbaikan pipa air.'],
                ['04', 'Landscaping, Swimming Pool & Pest Ctrl',  'Perawatan Taman, Kolam Renang & Pest Control',  'Chemical kolam renang, perawatan taman, dan jasa pest control area umum.'],
                ['05', 'Engineering Tools, Spare Parts & Safety', 'Perkakas Teknik, Suku Cadang & Keselamatan',    'Pembelian perkakas kerja, suku cadang, dan perlengkapan kerja teknisi.'],
            ],
        ];

        $depts = self::getExpenseDepartments();
        foreach ($otherExpByDept as $deptCode => $lines) {
            $d       = $depts[$deptCode];
            $hdrCode = $d['prefix_oth'] . '00';
            $accounts[] = [
                $hdrCode,
                strtoupper($deptCode) . ' — Other Operating Expenses',
                strtoupper($deptCode) . ' — Beban Operasional Lainnya (' . $d['name_id'] . ')',
                'EXPENSE',
                '61000',
                null,
                2,
                1,
                'DEBIT',
                $d['schedule'],
                $deptCode,
                'INCOME_STATEMENT',
                0,
                0,
                'Induk beban operasional lainnya (Other Expenses) departemen ' . $d['name_en'] . '.',
            ];

            foreach ($lines as [$suffix, $enLabel, $idLabel, $desc]) {
                $accounts[] = [
                    $d['prefix_oth'] . $suffix,
                    $deptCode . ' - ' . $enLabel,
                    $deptCode . ' - ' . $idLabel,
                    'EXPENSE',
                    '61000',
                    $hdrCode,
                    3,
                    0,
                    'DEBIT',
                    $d['schedule'],
                    $deptCode,
                    'INCOME_STATEMENT',
                    0,
                    0,
                    $desc,
                ];
            }
        }

        // =====================================================================
        // EXPENSE GROUP 4: 65000 UTILITIES (Schedule 9 — Energy & Waste)
        // =====================================================================
        $utilities = [
            ['65010', 'Utilities - Electricity (PLN)',            'Utilitas - Listrik (PLN)',                    'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'POMEC', 'INCOME_STATEMENT', 0, 0, 'Tagihan pemakaian listrik PLN bulanan seluruh area hotel.'],
            ['65020', 'Utilities - Water (PDAM / Deep Well)',     'Utilitas - Air (PDAM / Sumur Dalam)',         'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'POMEC', 'INCOME_STATEMENT', 0, 0, 'Tagihan air bersih PDAM dan pajak air tanah.'],
            ['65030', 'Utilities - Gas & Generator Fuel (Solar)', 'Utilitas - Gas & BBM Genset (Solar)',         'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'POMEC', 'INCOME_STATEMENT', 0, 0, 'BBM solar genset, boiler pemanas air, dan utilitas gas sentral.'],
            ['65040', 'Utilities - Waste & Sewage Disposal',      'Utilitas - Pengolahan Limbah & Sampah',       'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'POMEC', 'INCOME_STATEMENT', 0, 0, 'Biaya pengangkutan sampah, limbah B3, dan pemeliharaan STP/IPAL.'],
        ];

        return array_merge($accounts, $utilities);
    }

    /**
     * Upsert USALI Groups & Detail COA cleanly without breaking existing IDs/FKs.
     */
    public static function seedInto($db, ?int $actorId = null): array
    {
        $now    = date('Y-m-d H:i:s');
        $groups = self::getGroups();

        $groupIdByCode = [];
        $groupsCreated = 0;

        foreach ($groups as $g) {
            [$gCode, $gNameEn, $gNameId, $gCat, $gNorm, $gSched, $gRpt, $gDept, $gOrder, $gDesc] = $g;
            $existing = $db->table('pms_coa_groups')->where('code', $gCode)->get()->getRowArray();
            if ($existing) {
                $db->table('pms_coa_groups')->where('id', (int) $existing['id'])->update([
                    'name'            => $gNameEn,
                    'name_en'         => $gNameEn,
                    'name_id'         => $gNameId,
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
                    'name'            => $gNameEn,
                    'name_en'         => $gNameEn,
                    'name_id'         => $gNameId,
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

        $accounts        = self::getAccounts();
        $validCodes      = [];
        $coaIdByCode     = [];
        $accountsCreated = 0;
        $accountsUpdated = 0;

        foreach ($accounts as $a) {
            [$code, $nameEn, $nameId, $cat, $gCode, $pCode, $lvl, $isHdr, $norm, $sched, $dept, $rpt, $isCf, $isSys, $desc] = $a;
            $validCodes[$code] = true;
            $gid = $groupIdByCode[$gCode] ?? null;

            $existing = $db->table('pms_coa')->where('code', $code)->get()->getRowArray();
            if ($existing) {
                $db->table('pms_coa')->where('id', (int) $existing['id'])->update([
                    'group_id'        => $gid,
                    'name'            => $nameEn,
                    'name_en'         => $nameEn,
                    'name_id'         => $nameId,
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
                    'name'            => $nameEn,
                    'name_en'         => $nameEn,
                    'name_id'         => $nameId,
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

        // Pass 2: Link parent_id hierarchy
        foreach ($accounts as $a) {
            $code  = $a[0];
            $pCode = $a[5];
            if ($pCode !== null && isset($coaIdByCode[$code], $coaIdByCode[$pCode])) {
                $db->table('pms_coa')
                    ->where('id', $coaIdByCode[$code])
                    ->update(['parent_id' => $coaIdByCode[$pCode]]);
            } elseif ($pCode === null && isset($coaIdByCode[$code])) {
                $db->table('pms_coa')
                    ->where('id', $coaIdByCode[$code])
                    ->update(['parent_id' => null]);
            }
        }

        // Pass 3: Remove superseded unreferenced legacy expense codes from earlier seed iterations
        $legacyExpenseCodes = [
            '51010', '51020', '51030', '51040', '51050', '51060', '51070', '51080',
            '52010', '52020', '52025', '52030', '52040', '52050', '52060', '52070',
            '52110', '52120', '52130', '52140',
            '53010', '53020', '53030',
            '61010', '61020', '61030', '61040', '61050', '61060', '61070',
            '62010', '62020', '62030',
            '63010', '63020', '63030', '63040',
            '64010', '64020', '64030', '64040', '64050',
            '71010', '71020', '71030',
            '72010', '72020', '72030', '72040', '72050', '72060',
        ];
        foreach ($legacyExpenseCodes as $oldCode) {
            if (isset($validCodes[$oldCode])) {
                continue;
            }
            $row = $db->table('pms_coa')->select('id')->where('code', $oldCode)->get()->getRowArray();
            if (! $row) {
                continue;
            }
            $oid = (int) $row['id'];
            $usedInJournal = $db->table('pms_journal_entries')->where('coa_id', $oid)->countAllResults();
            $usedInFolio   = $db->table('pms_folios')->where('coa_id', $oid)->countAllResults();
            if ($usedInJournal === 0 && $usedInFolio === 0) {
                $db->table('pms_coa')->where('id', $oid)->delete();
            }
        }

        // Pass 4: Clean up superseded default expense groups so Expense stays cleanly in 4 groups
        foreach (['53000', '62000', '63000', '64000', '71000', '72000'] as $obsCode) {
            $obs = $db->table('pms_coa_groups')->where('code', $obsCode)->get()->getRowArray();
            if ($obs) {
                $stillUsed = $db->table('pms_coa')->where('group_id', (int) $obs['id'])->where('deleted_at', null)->countAllResults();
                if ($stillUsed === 0) {
                    $db->table('pms_coa_groups')->where('id', (int) $obs['id'])->delete();
                }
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
