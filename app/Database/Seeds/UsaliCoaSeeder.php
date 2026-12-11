<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Standard Hotel Chart of Accounts (COA) — USALI 11th/12th Revised Edition.
 *
 * Includes 15 USALI Account Groups & Schedules (with Expenses organized into
 * 4 standard hospitality groups: 1. Cost, 2. PTEB, 3. Other Expenses, 4. Utilities)
 * and 128 detailed hotel accounts across Assets (10000), Liabilities (20000),
 * Equity (30000), Operating Revenues (40000 — Schedules 1-4), and Expenses
 * (50000–79999 — Schedules 1-11).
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
     * 21 USALI Standard Account Groups (Balance Sheet + Schedules 1-11).
     * Format: [code, name, category, normal_balance, usali_schedule, report_type, department_code, sort_order, description]
     */
    public static function getGroups(): array
    {
        return [
            // Balance Sheet — Assets
            ['11000', 'Cash & Bank Equivalents',                 'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                'BALANCE_SHEET',    'BS',    10,  'Kas FO, Kas Outlet, Petty Cash, dan Rekening Bank Operasional Hotel.'],
            ['11200', 'Accounts Receivable',                     'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                'BALANCE_SHEET',    'BS',    20,  'Piutang Tamu (Guest Ledger), City Ledger, EDC/Kartu Kredit, dan OTA.'],
            ['11500', 'Inventories & Prepaid Expenses',          'ASSET',     'DEBIT',  'Balance Sheet — Current Assets',                'BALANCE_SHEET',    'BS',    30,  'Persediaan F&B, Guest Supplies, Linen/HK, Engineering, dan Biaya Dibayar Dimuka.'],
            ['12000', 'Property, Plant & Equipment (Fixed)',     'ASSET',     'DEBIT',  'Balance Sheet — Fixed Assets',                  'BALANCE_SHEET',    'BS',    40,  'Tanah, Bangunan, FF&E, Operating Equipment, IT Hardware, dan Akumulasi Penyusutan.'],

            // Balance Sheet — Liabilities
            ['21000', 'Current Liabilities & Tax/Service',       'LIABILITY', 'CREDIT', 'Balance Sheet — Current Liabilities',           'BALANCE_SHEET',    'BS',    50,  'Hutang Usaha, Hutang Pajak PB1/PPh, Hutang Service Charge, Deposit Tamu, dan Akrual.'],
            ['22000', 'Long-Term Liabilities',                   'LIABILITY', 'CREDIT', 'Balance Sheet — Long-Term Liabilities',         'BALANCE_SHEET',    'BS',    60,  'Pinjaman Bank Jangka Panjang, Cadangan FF&E, dan Kewajiban Imbalan Kerja.'],

            // Balance Sheet — Equity
            ['31000', "Owner's Equity & Retained Earnings",      'EQUITY',    'CREDIT', "Balance Sheet — Owner's Equity",                'BALANCE_SHEET',    'BS',    70,  'Modal Disetor, Laba Ditahan, Laba Tahun Berjalan, dan Prive/Dividen.'],

            // Operating Revenue — USALI Schedules 1-4
            ['41000', 'Rooms Revenue',                           'REVENUE',   'CREDIT', 'Schedule 1 — Rooms',                            'INCOME_STATEMENT', 'ROOMS', 110, 'Pendapatan Kamar Transient, Group, Contract, Extra Bed/Other Room, dan Rebate Kamar.'],
            ['42000', 'Food & Beverage Revenue',                 'REVENUE',   'CREDIT', 'Schedule 2 — Food & Beverage',                  'INCOME_STATEMENT', 'FNB',   120, 'Pendapatan Makanan, Minuman, Banquet/Meeting, Minibar, dan Sewa Ruang Fungsi.'],
            ['43000', 'Other Operated Departments Revenue',      'REVENUE',   'CREDIT', 'Schedule 3 — Other Operated Departments',       'INCOME_STATEMENT', 'OOD',   130, 'Pendapatan Guest Laundry, Spa & Massage, Parkir/Transportasi, dan Telepon/Business Center.'],
            ['44000', 'Miscellaneous Income',                    'REVENUE',   'CREDIT', 'Schedule 4 — Miscellaneous Income',             'INCOME_STATEMENT', 'MISC',  140, 'Pendapatan Lain-lain, Sewa Tenant/Space Rental, Komisi, dan Selisih Kurs.'],

            // Expenses — 4 Standard Hotel USALI Groups (1. Cost, 2. PTEB, 3. Other Expenses, 4. Utilities)
            ['51000', 'Cost',                                    'EXPENSE',   'DEBIT',  'Cost of Sales (COGS — USALI Schedules 2–3)',    'INCOME_STATEMENT', 'FNB',   210, 'Beban Pokok Penjualan / Cost of Sales (COGS): Makanan, Minuman, Minibar, Laundry, Spa, dan Transportasi.'],
            ['52000', 'PTEB',                                    'EXPENSE',   'DEBIT',  'Payroll, Training & Employee Benefits (All Dept)','INCOME_STATEMENT', 'AG',    220, 'Gaji, Upah, Lembur, BPJS, THR, Casual Worker, Employee Meal, dan Pelatihan Karyawan seluruh departemen.'],
            ['61000', 'Other Expenses',                          'EXPENSE',   'DEBIT',  'Other Operating, Undistributed & Fixed Expenses','INCOME_STATEMENT', 'AG',    230, 'Beban Operasional Lainnya (Rooms, F&B, A&G, IT, Sales & Marketing, POM/Engineering, Management Fee & Fixed Charges).'],
            ['65000', 'Utilities',                               'EXPENSE',   'DEBIT',  'Schedule 9 — Utilities (Energy & Waste)',       'INCOME_STATEMENT', 'UTIL',  240, 'Listrik (PLN), Air (PDAM / Deep Well), Gas & BBM Genset (Solar), serta Pengolahan Limbah & Sampah.'],
        ];
    }

    /**
     * 123 Detailed USALI Hotel Chart of Accounts.
     * Format: [code, name, category, group_code, parent_code, level, is_header, normal_bal, schedule, dept, report_type, is_cf, is_sys, desc]
     */
    public static function getAccounts(): array
    {
        return [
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

            // --- GROUP 1: 51000 COST (Cost of Sales / COGS) ---
            ['52010', 'Cost of Food Sales (COGS - Food)',         'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan bahan makanan restoran, breakfast, room service & banquet.'],
            ['52020', 'Cost of Beverage Sales (COGS - Beverage)', 'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan minuman, kopi, jus, wine, dan minibar.'],
            ['52025', 'Cost of Minibar & Banquet Supplies',       'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Harga Pokok Penjualan snack/minuman minibar kamar dan bahan banquet.'],
            ['53010', 'Laundry Dept - Direct Cost & Chemicals',   'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Beban langsung vendor luar, deterjen, dan bahan departemen Laundry tamu.'],
            ['53020', 'Spa Dept - Therapist Commission & Oil',    'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Beban langsung komisi terapis, minyak aromaterapi, dan bahan Spa & Massage.'],
            ['53030', 'Transport & Shuttle Direct Cost',          'EXPENSE', '51000', null, 3, 0, 'DEBIT', 'Schedule 3 — Other Operated Departments', 'OOD', 'INCOME_STATEMENT', 0, 0, 'Beban langsung BBM, tol, parkir, dan sewa vendor transportasi tamu.'],

            // --- GROUP 2: 52000 PTEB (Payroll, Training & Employee Benefits) ---
            ['51010', 'Rooms - Salaries, Wages & Benefits',       'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Gaji, tunjangan, lembur, dan benefit staf Front Office, Housekeeping & Concierge.'],
            ['52030', 'F&B - Salaries, Wages & Benefits',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Gaji & tunjangan Kitchen, Stewarding, Restaurant Service & Banquet.'],
            ['61010', 'A&G - Salaries, Wages & Benefits',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Gaji GM, Executive Office, Accounting, Purchasing, dan HRD.'],
            ['63010', 'S&M - Salaries, Wages & Benefits',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Gaji dan insentif tim Sales, Banquet Sales, dan Marcomm.'],
            ['64010', 'POM - Salaries, Wages & Benefits',         'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Gaji & tunjangan staf Engineering dan Teknisi hotel.'],
            ['52110', 'PTEB - BPJS Kesehatan & Ketenagakerjaan',  'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Iuran BPJS Kesehatan, JHT, JKK, JKM, dan JP tanggungan perusahaan.'],
            ['52120', 'PTEB - THR & Annual Employee Bonus',       'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Tunjangan Hari Raya (THR) dan bonus tahunan karyawan.'],
            ['52130', 'PTEB - Employee Meals & Staff Canteen',    'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya makan karyawan (staff canteen) dan konsumsi shift.'],
            ['52140', 'PTEB - Casual / Daily Worker Wages',       'EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Upah tenaga harian lepas (DW / Casual) untuk Housekeeping, Banquet & F&B.'],
            ['61070', 'PTEB - HR Training, Recruitment & Welfare','EXPENSE', '52000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya pelatihan staf, rekrutmen, medical check-up, dan kesejahteraan karyawan.'],

            // --- GROUP 3: 61000 OTHER EXPENSES (Other Operating, Undistributed & Fixed) ---
            ['51020', 'Rooms - Guest Supplies & Amenities',       'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Pemakaian sabun, sampo, dental kit, kopi/teh kamar, dan air mineral tamu.'],
            ['51030', 'Rooms - Linen & Uniform Replacement',      'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Penggantian sprei, selimut, handuk, dan seragam staf FO/HK.'],
            ['51040', 'Rooms - House Laundry & Dry Cleaning',     'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Biaya pencucian linen kamar dan seragam karyawan.'],
            ['51050', 'Rooms - OTA & Travel Agent Commissions',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Komisi penjualan kamar ke OTA dan biro perjalanan.'],
            ['51060', 'Rooms - Cleaning Supplies & Chemicals',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Chemical pembersih kamar, tisu, dan alat kerja Housekeeping.'],
            ['51070', 'Rooms - Complimentary & VIP Amenities',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Fruit basket, welcome drink, dan fasilitas komplimen tamu VIP.'],
            ['51080', 'Rooms - Reservation & GDS Fees',           'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 1 — Rooms', 'ROOMS', 'INCOME_STATEMENT', 0, 0, 'Biaya booking engine, GDS, dan channel reservation fee.'],
            ['52040', 'F&B - Kitchen Fuel & Cooking Gas',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Gas LPG, arang, dan bahan bakar memasak dapur hotel.'],
            ['52050', 'F&B - China, Glassware, Silver & Linen',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Penggantian piring, gelas, cutlery, dan taplak meja rusak/pecah.'],
            ['52060', 'F&B - Paper & Operating Supplies',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Kemasan takeaway, tisu makan, sedotan, dan supplies operasional F&B.'],
            ['52070', 'F&B - Banquet & Music Entertainment',      'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 2 — Food & Beverage', 'FNB', 'INCOME_STATEMENT', 0, 0, 'Biaya dekorasi banquet, live music, dan perlengkapan event.'],
            ['61020', 'A&G - Credit Card & Bank Charges',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'MDR kartu kredit/debit, biaya admin QRIS, dan biaya transfer bank.'],
            ['61030', 'A&G - Audit, Legal & Professional Fees',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya akuntan publik, konsultan pajak, notaris, dan perizinan usaha.'],
            ['61040', 'A&G - Security & Safety Services',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Biaya jasa pengamanan outsourcing, APAR, dan keselamatan kerja (K3).'],
            ['61050', 'A&G - Office Supplies, Printing & Postage','EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'ATK, tinta printer, cetak formulir, materai, dan pengiriman surat.'],
            ['61060', 'A&G - Provision for Doubtful Accounts',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 5 — Administrative & General', 'AG', 'INCOME_STATEMENT', 0, 0, 'Beban penyisihan piutang tak tertagih.'],
            ['62010', 'IT - PMS, POS & Software Subscriptions',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Langganan sistem PMS, POS F&B, Channel Manager, dan cloud backup.'],
            ['62020', 'IT - Internet, Wi-Fi & Bandwidth',         'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Biaya ISP dedicated internet, Wi-Fi tamu, dan line telepon PABX.'],
            ['62030', 'IT - Hardware Maintenance & Support',      'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 6 — Information & Telecom Systems', 'IT', 'INCOME_STATEMENT', 0, 0, 'Pemeliharaan komputer, server, keycard encoder, dan jaringan CCTV.'],
            ['63020', 'S&M - Digital Advertising & Social Media', 'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Biaya Google Ads, Meta Ads, OTA sponsored listing, dan SEO/website.'],
            ['63030', 'S&M - Collateral, Signage & Promotions',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Brosur, banner, foto/video produk, dan merchandise promosi.'],
            ['63040', 'S&M - Client Entertainment & Sales Trip',  'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 7 — Sales & Marketing', 'SM', 'INCOME_STATEMENT', 0, 0, 'Biaya sales call, pameran pariwisata, dan jamuan klien korporat.'],
            ['64020', 'POM - Building, HVAC & Mechanical Repairs','EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Perbaikan AC chiller/split, pengecatan, atap, dan sipil bangunan.'],
            ['64030', 'POM - Electrical, Plumbing & Elevator',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Pemeliharaan lift, genset, panel listrik, pompa air, dan saluran pipa.'],
            ['64040', 'POM - Landscaping, Pool & Pest Control',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Perawatan taman, chemical kolam renang, dan jasa pest control berkala.'],
            ['64050', 'POM - Engineering Tools & Spare Parts',    'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 8 — Property Ops & Maintenance', 'POM', 'INCOME_STATEMENT', 0, 0, 'Pembelian perkakas kerja dan suku cadang pemeliharaan harian.'],
            ['71010', 'Base Management Fee',                      'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Imbalan manajemen dasar operator hotel (% dari Total Operating Revenue).'],
            ['71020', 'Incentive Management Fee',                 'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Imbalan insentif manajemen (% dari Gross Operating Profit / GOP).'],
            ['71030', 'Franchise & Brand Royalty Fee',            'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 10 — Management Fees', 'MGMT', 'INCOME_STATEMENT', 0, 0, 'Biaya royalti merek / waralaba jaringan hotel.'],
            ['72010', 'Property Tax (PBB) & Land/Building Rent',  'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Pajak Bumi dan Bangunan (PBB) serta sewa tanah/gedung.'],
            ['72020', 'Property & Liability Insurance',           'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban asuransi kebakaran, gempa bumi, dan public liability hotel.'],
            ['72030', 'Depreciation & Amortization Expense',      'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban penyusutan bangunan, FF&E, kendaraan, IT, dan amortisasi.'],
            ['72040', 'Interest Expense on Loans',                'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban bunga pinjaman bank / obligasi pembiayaan hotel.'],
            ['72050', 'Corporate Income Tax Expense',             'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Beban Pajak Penghasilan Badan (PPh Badan).'],
            ['72060', 'Reserve for Replacement (FF&E Reserve)',   'EXPENSE', '61000', null, 3, 0, 'DEBIT', 'Schedule 11 — Non-Operating Income & Expenses', 'FIXED', 'INCOME_STATEMENT', 0, 0, 'Penyisihan cadangan penggantian FF&E (umumnya 3%–5% dari revenue).'],

            // --- GROUP 4: 65000 UTILITIES (Schedule 9 — Utilities) ---
            ['65010', 'Utilities - Electricity (PLN)',            'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Tagihan pemakaian listrik PLN bulanan seluruh area hotel.'],
            ['65020', 'Utilities - Water (PDAM / Deep Well)',     'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Tagihan air bersih PDAM dan pajak air tanah.'],
            ['65030', 'Utilities - Gas & Generator Fuel (Solar)', 'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'BBM solar genset, boiler pemanas air, dan utilitas gas sentral.'],
            ['65040', 'Utilities - Waste & Sewage Disposal',      'EXPENSE', '65000', null, 3, 0, 'DEBIT', 'Schedule 9 — Utilities', 'UTIL', 'INCOME_STATEMENT', 0, 0, 'Biaya pengangkutan sampah, limbah B3, dan pemeliharaan STP/IPAL.'],
        ];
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

        $accounts        = self::getAccounts();
        $coaIdByCode     = [];
        $accountsCreated = 0;
        $accountsUpdated = 0;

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

        // Link parent_id hierarchy
        foreach ($accounts as $a) {
            $code  = $a[0];
            $pCode = $a[4];
            if ($pCode !== null && isset($coaIdByCode[$code], $coaIdByCode[$pCode])) {
                $db->table('pms_coa')
                    ->where('id', $coaIdByCode[$code])
                    ->update(['parent_id' => $coaIdByCode[$pCode]]);
            }
        }

        // Clean up superseded default expense groups so Expense stays cleanly in 4 groups (Cost, PTEB, Other Expenses, Utilities)
        $obsoleteExpenseGroupCodes = ['53000', '62000', '63000', '64000', '71000', '72000'];
        foreach ($obsoleteExpenseGroupCodes as $obsCode) {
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
