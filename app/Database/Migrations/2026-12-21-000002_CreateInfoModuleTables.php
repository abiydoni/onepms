<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInfoModuleTables extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. App Info & License Configuration (pms_info_licenses)
        if (! $this->db->tableExists('pms_info_licenses')) {
            $this->forge->addField([
                'id'                 => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'app_name'           => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => 'OnePMS — One Property Management System'],
                'app_version'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => '1.4.0'],
                'release_date'       => ['type' => 'DATE', 'null' => true],
                'app_description_id' => ['type' => 'TEXT', 'null' => true],
                'app_description_en' => ['type' => 'TEXT', 'null' => true],
                'license_key'        => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'ONEPMS-ENT-ACTIVE'],
                'license_edition'    => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Enterprise All-Modules'],
                'license_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ACTIVE'],
                'licensed_to'        => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'max_rooms'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'max_users'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'max_branches'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'issued_date'        => ['type' => 'DATE', 'null' => true],
                'expiry_date'        => ['type' => 'DATE', 'null' => true],
                'support_email'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'support_phone'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'support_notes_id'   => ['type' => 'TEXT', 'null' => true],
                'support_notes_en'   => ['type' => 'TEXT', 'null' => true],
                'updated_by'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_info_licenses', true);

            $company = $this->db->tableExists('pms_companies')
                ? ($this->db->table('pms_companies')->orderBy('id', 'ASC')->get()->getRowArray() ?: [])
                : [];
            $propCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) ($company['code'] ?? 'ONEPMS'))) ?: 'ONEPMS';
            $genKey   = 'ONEPMS-' . substr($propCode, 0, 6) . '-' . strtoupper(substr(md5($propCode . ($company['legal_name'] ?? 'HOTEL')), 0, 8)) . '-ENT';

            $this->db->table('pms_info_licenses')->insert([
                'app_name'           => 'OnePMS — One Property Management System',
                'app_version'        => '1.4.0',
                'release_date'       => '2026-12-21',
                'app_description_id' => 'Sistem Manajemen Properti Hotel terintegrasi berbasis standar akuntansi perhotelan USALI — mencakup Front Office, Housekeeping, F&B POS & Kitchen, Sales & Banquet, Engineering, HRD & Payroll, hingga General Ledger & Night Audit.',
                'app_description_en' => 'Integrated Hotel Property Management System built on USALI hospitality accounting standards — covering Front Office, Housekeeping, F&B POS & Kitchen, Sales & Banquet, Engineering, HRD & Payroll, through General Ledger & Night Audit.',
                'license_key'        => $genKey,
                'license_edition'    => 'Enterprise All-Modules',
                'license_status'     => 'ACTIVE',
                'licensed_to'        => $company['name'] ?? 'OnePMS Property',
                'max_rooms'          => 0,
                'max_users'          => 0,
                'max_branches'       => 0,
                'issued_date'        => '2026-12-09',
                'expiry_date'        => null,
                'support_email'      => $company['email'] ?? 'support@appsbee.my.id',
                'support_phone'      => $company['phone'] ?? '-',
                'support_notes_id'   => 'Mengalami kendala operasional, hak akses role, atau error sistem? Hubungi IT Manager properti atau tim support OnePMS dengan menyertakan tangkapan layar dan waktu kejadian.',
                'support_notes_en'   => 'Experiencing operational issues, role permission blocks, or system errors? Contact your property IT Manager or OnePMS support team with a screenshot and timestamp.',
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        }

        // 2. User Guides (pms_info_guides)
        if (! $this->db->tableExists('pms_info_guides')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'module_key'   => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'general'],
                'icon'         => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'fa-solid fa-book'],
                'color'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'indigo'],
                'title_id'     => ['type' => 'VARCHAR', 'constraint' => 180],
                'title_en'     => ['type' => 'VARCHAR', 'constraint' => 180],
                'target_route' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'steps_id'     => ['type' => 'TEXT'],
                'steps_en'     => ['type' => 'TEXT'],
                'sort_order'   => ['type' => 'INT', 'default' => 1],
                'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('sort_order');
            $this->forge->createTable('pms_info_guides', true);

            $seedGuides = [
                ['front-office', 'fa-solid fa-bell-concierge', 'blue', 'Front Office & Reservasi', 'Front Office & Reservations', 'front-office/reservation',
                    "Buat reservasi baru di menu Reservasi (pilih tamu, tanggal Check-In/Out, tipe kamar, dan Room Rate).\nSaat tamu tiba, buka Check-In & Assignment untuk memasang nomor kamar fisik berstatus VR (Vacant Ready).\nKelola tagihan kamar, extra charge, deposit, pembayaran, dan pengajuan Rebate di menu Folio & Billing.\nPastikan saldo Folio = Rp 0 (atau City Ledger AR) sebelum Check-Out agar kamar otomatis berubah ke VD.",
                    "Create a new reservation under Reservations (select guest, Check-In/Out dates, room type, and Room Rate).\nOn arrival, open Check-In & Assignment to assign a physical room with VR (Vacant Ready) status.\nManage room charges, extra charges, deposits, payments, and Rebate requests under Folio & Billing.\nEnsure Folio balance = Rp 0 (or City Ledger AR) before Check-Out so the room automatically changes to VD.", 1],
                ['housekeeping', 'fa-solid fa-broom', 'emerald', 'Housekeeping & Status Kamar', 'Housekeeping & Room Status', 'housekeeping/status',
                    "Pantau papan status kamar secara live (VR, VC, VD, OC, OD, OOO, OOI) di menu Room Status.\nTugaskan room attendant di Assign Task, lalu lakukan inspeksi kebersihan untuk mengubah VC/VD menjadi VR.\nJika ditemukan kerusakan di kamar, klik tombol Lapor Engineering (WO) langsung dari papan Room Status.\nCatat cucian tamu, sirkulasi linen hotel, serta barang temuan di Guest Laundry, Linen, dan Lost & Found.",
                    "Monitor the live room status board (VR, VC, VD, OC, OD, OOO, OOI) under Room Status.\nAssign room attendants in Assign Task, then run quality inspection to promote VC/VD to VR.\nIf a defect is found in a room, click Report to Engineering (WO) directly from Room Status.\nRecord guest laundry, hotel linen circulation, and found items under Guest Laundry, Linen, and Lost & Found.", 2],
                ['fnb', 'fa-solid fa-utensils', 'amber', 'F&B POS, Kitchen & Stok', 'F&B POS, Kitchen & Stock', 'fnb/pos/orders',
                    "Input pesanan restoran, lounge, atau room service di F&B POS Order (bayar langsung atau Post to Room Folio).\nDapur memantau pesanan masuk real-time di Kitchen Display (KDS) dan memperbarui status Pending → Preparing → Ready → Served.\nDi akhir shift, kasir F&B wajib menjalankan Shift Closing agar penerimaan tunai tersinkron ke Setoran Kasir Accounting.",
                    "Enter restaurant, lounge, or room service orders in F&B POS Order (pay directly or Post to Room Folio).\nKitchen staff monitor incoming tickets in Kitchen Display (KDS) and update Pending → Preparing → Ready → Served.\nAt shift end, F&B cashiers perform Shift Closing so cash receipts sync to Accounting Daily Remittance.", 3],
                ['sales', 'fa-solid fa-handshake', 'indigo', 'Sales, Corporate & Banquet (BEO)', 'Sales, Corporate & Banquet (BEO)', 'sales/lead-list',
                    "Kelola prospek klien di Lead List & Pipeline; prospek WON bisa langsung dikonversi menjadi Corporate Account di Front Office.\nAtur kontrak harga korporat (Corporate Rates), alokasi kamar OTA (Allotment), dan Promo/Voucher.\nBuat jadwal acara di Banquet Booking lalu terbitkan BEO (otomatis membuat Work Order Engineering & ditagih lewat Invoice AR).",
                    "Manage prospects in Lead List & Pipeline; WON leads convert directly into Front Office Corporate Accounts.\nConfigure Corporate Rates, OTA room Allotments, and Promos/Vouchers.\nSchedule events in Banquet Booking and issue BEOs (auto-creates Engineering Work Orders & bills via AR Invoice).", 4],
                ['engineering', 'fa-solid fa-screwdriver-wrench', 'rose', 'Engineering & Maintenance', 'Engineering & Maintenance', 'engineering/wo-list',
                    "Terima tiket perbaikan dari Housekeeping/BEO atau buat Work Order baru; progres otomatis tersinkron ke riwayat & biaya perbaikan.\nKelola blokir kamar OOO/OOI di Room Maintenance agar terhubung langsung dengan ketersediaan kamar Front Office & Housekeeping.\nPantau jadwal Preventive Maintenance (PM), pemakaian Sparepart (terhubung ke Purchase Request), dan log Energi.",
                    "Receive repair tickets from Housekeeping/BEO or create new Work Orders; progress syncs to history & repair costs.\nManage OOO/OOI room blocks in Room Maintenance synced with Front Office & Housekeeping availability.\nTrack Preventive Maintenance (PM), Sparepart Stock (linked to Purchase Request), and Energy logs.", 5],
                ['hrd', 'fa-solid fa-users', 'teal', 'HRD, Absensi & Payroll', 'HRD, Attendance & Payroll', 'hrd/employee-list',
                    "Daftarkan karyawan beserta departemen, jabatan, shift kerja, akun PMS, dan kontrak kerja.\nCatat absensi harian, jadwal shift roster 7 hari, lembur (overtime), dan pengajuan cuti.\nHitung Service Charge bulanan, jalankan Payroll Run, cetak Slip Gaji, dan posting beban gaji otomatis ke Jurnal Accounting.",
                    "Register employees with department, position, work shift, PMS user account, and employment contract.\nRecord daily attendance, 7-day shift rosters, overtime requests, and leave approvals.\nCalculate monthly Service Charge, execute Payroll Run, print Payslips, and auto-post payroll journals to Accounting.", 6],
                ['accounting', 'fa-solid fa-calculator', 'purple', 'Accounting, Night Audit & Laporan Keuangan', 'Accounting, Night Audit & Financial Reports', 'accounting/audit',
                    "Setiap malam sebelum tutup hari, cek Pre-Audit Checklist lalu klik 1. Backup Data Sekarang (Wajib) di halaman Night Audit.\nJalankan Running System (Night Audit) untuk posting room charge, ekstrak pajak/service USALI, update HK ke OD, dan memajukan Tanggal Bisnis (+1 hari).\nUntuk penyesuaian manual, buka Manual Journal Entry → Buat Nama Jurnal baru → Isi baris Debit & Kredit hingga SEIMBANG → Simpan DRAFT atau POSTED.\nPantau Purchasing, AR/AP Aging, General Ledger, Trial Balance, Laba Rugi, Neraca, dan Arus Kas secara real-time.",
                    "Every night before end-of-day, review Pre-Audit Checklist then click 1. Backup Database Now (Required) on Night Audit.\nRun Night Audit to post room charges, extract USALI tax/service, flip HK to OD, and roll Business Date (+1 day).\nFor manual adjustments, open Manual Journal Entry → Create Journal Header → Fill Debit & Credit lines until BALANCED → Save DRAFT or POSTED.\nMonitor Purchasing, AR/AP Aging, General Ledger, Trial Balance, Income Statement, Balance Sheet, and Cash Flow in real time.", 7],
            ];
            $batch = [];
            foreach ($seedGuides as $g) {
                $batch[] = [
                    'module_key'   => $g[0],
                    'icon'         => $g[1],
                    'color'        => $g[2],
                    'title_id'     => $g[3],
                    'title_en'     => $g[4],
                    'target_route' => $g[5],
                    'steps_id'     => $g[6],
                    'steps_en'     => $g[7],
                    'sort_order'   => $g[8],
                    'is_active'    => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
            $this->db->table('pms_info_guides')->insertBatch($batch);
        }

        // 3. FAQs (pms_info_faqs)
        if (! $this->db->tableExists('pms_info_faqs')) {
            $this->forge->addField([
                'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'category'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'question_id' => ['type' => 'VARCHAR', 'constraint' => 255],
                'question_en' => ['type' => 'VARCHAR', 'constraint' => 255],
                'answer_id'   => ['type' => 'TEXT'],
                'answer_en'   => ['type' => 'TEXT'],
                'sort_order'  => ['type' => 'INT', 'default' => 1],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('sort_order');
            $this->forge->createTable('pms_info_faqs', true);

            $seedFaqs = [
                ['Night Audit', 'Kenapa tombol "Jalankan Night Audit" terkunci / tidak bisa diklik?', 'Why is the "Run Night Audit" button locked / disabled?',
                    'Untuk keamanan data hotel, OnePMS mewajibkan Backup Database terlebih dahulu sebelum Running System. Klik tombol hijau "1. Backup Data Sekarang (Wajib)" di panel kiri halaman Night Audit — begitu selesai, tombol Running System otomatis terbuka.',
                    'For hotel data safety, OnePMS requires a Database Backup before Running System. Click "1. Backup Database Now (Required)" on the left panel of Night Audit — once finished, the Run Night Audit button automatically unlocks.', 1],
                ['Night Audit', 'Bagaimana jika masih ada tamu Due-Out atau Pending Arrival saat Night Audit?', 'What if there are still Due-Out or Pending Arrival guests during Night Audit?',
                    'Selesaikan Check-Out (atau perpanjang/Extend tanggal check-out) dan Check-In/No-Show terlebih dahulu melalui link cepat di kotak peringatan Pre-Audit. Jika memang disengaja, centang kotak konfirmasi sebelum menjalankan Night Audit.',
                    'Resolve Check-Out (or extend stay) and Check-In/No-Show first via the quick links in the Pre-Audit warning table. If intentional, check the confirmation box before running Night Audit.', 2],
                ['Front Office', 'Kenapa nomor kamar tidak muncul saat proses Check-In / Assignment?', 'Why is a room number not showing during Check-In / Assignment?',
                    'Kamar hanya muncul untuk Check-In jika berstatus VR (Vacant Ready) dan tidak sedang diblokir OOO/OOI. Periksa status kamar di Housekeeping → Room Status atau Engineering → Room Maintenance.',
                    'Rooms only appear for Check-In when their status is VR (Vacant Ready) and not blocked as OOO/OOI. Check room status under Housekeeping → Room Status or Engineering → Room Maintenance.', 3],
                ['Accounting', 'Bagaimana cara membuat Jurnal Manual agar tidak tercampur dengan jurnal lain?', 'How do I create a Manual Journal without mixing lines with other journals?',
                    'Buka Accounting → Manual Journal Entry, klik "+ Buat Jurnal Baru" untuk membuat Nama Jurnal & Tanggal terlebih dahulu. Setelah itu masuk ke dalam jurnal tersebut untuk mengisi baris-baris Debit & Kredit khusus voucher itu saja hingga status SEIMBANG.',
                    'Open Accounting → Manual Journal Entry, click "+ New Manual Journal" to create the Journal Name & Date first. Then open that journal to enter Debit & Credit lines exclusively for that voucher until BALANCED.', 4],
                ['Security', 'Muncul halaman "Device Pending Approval" saat login dari perangkat baru, apa yang harus dilakukan?', 'A "Device Pending Approval" screen appears when logging in from a new device. What should I do?',
                    'Catat Kode Device (mis. DEV-XXXXXX) yang tampil di layar, lalu minta SuperAdmin atau IT Manager menyetujuinya di menu Settings → Security & Devices agar perangkat tersebut dipercaya.',
                    'Note the Device Code (e.g. DEV-XXXXXX) shown on screen, then ask a SuperAdmin or IT Manager to approve it under Settings → Security & Devices.', 5],
                ['System', 'Bagaimana cara memperbarui struktur tabel database (Migrate) setelah update aplikasi di server?', 'How do I apply database migrations after deploying an update to the server?',
                    'Login sebagai SuperAdmin, buka Settings → System → tab Backup, lalu klik tombol "Jalankan Migrate Database" di kartu Utilitas Database & Uji Coba. Data lama 100% aman.',
                    'Sign in as SuperAdmin, open Settings → System → Backup tab, then click "Run Database Migrate" inside the Database & Testing Utility card. Existing data remains 100% safe.', 6],
                ['Language', 'Bagaimana cara mengganti bahasa tampilan antara Indonesia dan English?', 'How do I switch the interface language between Indonesian and English?',
                    'Klik tombol toggle "ID | EN" di pojok kanan atas header. Sistem akan langsung mengganti bahasa dan tetap mempertahankan halaman yang sedang Anda buka.',
                    'Click the "ID | EN" toggle button in the top-right header. The interface switches immediately while staying on your current page.', 7],
            ];
            $batch = [];
            foreach ($seedFaqs as $f) {
                $batch[] = [
                    'category'    => $f[0],
                    'question_id' => $f[1],
                    'question_en' => $f[2],
                    'answer_id'   => $f[3],
                    'answer_en'   => $f[4],
                    'sort_order'  => $f[5],
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
            $this->db->table('pms_info_faqs')->insertBatch($batch);
        }

        // 4. Release Notes / Changelogs (pms_info_changelogs)
        if (! $this->db->tableExists('pms_info_changelogs')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'version'      => ['type' => 'VARCHAR', 'constraint' => 30],
                'release_date' => ['type' => 'DATE'],
                'badge_id'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Rilis'],
                'badge_en'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Release'],
                'color'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'indigo'],
                'items_id'     => ['type' => 'TEXT'],
                'items_en'     => ['type' => 'TEXT'],
                'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('release_date');
            $this->forge->createTable('pms_info_changelogs', true);

            $seedLogs = [
                ['v1.4.0', '2026-12-21', 'Terbaru', 'Latest', 'indigo',
                    "Manual Journal Entry terstruktur: Daftar Header Jurnal (No. MJ & Nama Jurnal) terpisah dengan halaman detail baris Debit/Kredit dan cetak voucher.\nHalaman lengkap menu Info berbasis database dinamis (Tentang OnePMS, Status Sistem live, Panduan Pengguna, FAQ & Bantuan, Catatan Rilis, dan Detail Lisensi).\nSinkronisasi bahasa 100% Indonesia / English di seluruh 178+ halaman & perbaikan redirect SPA agar notifikasi SweetAlert2 selalu muncul di halaman yang sama.\nStandarisasi 31 form input ringkas ke Modal dialog full-width serta favicon kustom OnePMS multi-resolusi.",
                    "Structured Manual Journal Entry: Separate Journal Header List (MJ No. & Name) with per-journal Debit/Credit editor and voucher printing.\nComplete database-driven Info module pages (About OnePMS, live System Status, User Guide, FAQ & Support, Release Notes, and License Details).\n100% Indonesian / English localization across 178+ pages & SPA redirect fix keeping SweetAlert2 notifications on the current page.\nStandardized 31 compact Add/Create forms into clean modals with full-width tables plus custom multi-resolution OnePMS favicon."],
                ['v1.3.0', '2026-12-18', 'Stabil', 'Stable', 'emerald',
                    "Wajib Backup Database sebelum Running System (Night Audit) baik di UI (pipeline 9 langkah) maupun guard server.\nTombol 1-Klik Migrate Database dan mode Reset Hapus Semua Tabel Kecuali Data Seeds di Settings → System → Backup.\nModul HRD lengkap (14 halaman, 11 tabel) & Accounting lengkap (30 halaman baru, 15 tabel) terintegrasi ke Jurnal GL & Dashboard.",
                    "Mandatory Database Backup before Running System (Night Audit) enforced in both 9-step UI pipeline and server guard.\n1-Click Database Migrate button and Wipe All Tables Except Seeded Data reset mode in Settings → System → Backup.\nFull HRD module (14 pages, 11 tables) & Accounting module (30 new pages, 15 tables) integrated with GL Journals & Dashboard."],
                ['v1.2.0', '2026-12-17', 'Fitur Besar', 'Major', 'blue',
                    "Modul Sales & Marketing lengkap (Lead, Pipeline, Corporate Rates, Allotment, Promo, Banquet Booking, Function Calendar & BEO).\nModul Engineering lengkap (Work Order, PM Schedule, Room OOO/OOI Sync, Equipment Checklist, Asset Register, Sparepart & Energy Log).\n14 halaman Dashboard Eksekutif (KPI, Charts, Monthly Trend, Occupancy, Revenue Stats, Department Score, Agenda & VIP Arrivals).",
                    "Full Sales & Marketing module (Leads, Pipeline, Corporate Rates, Allotments, Promos, Banquet Booking, Function Calendar & BEO).\nFull Engineering module (Work Orders, PM Schedules, Room OOO/OOI Sync, Equipment Checklist, Asset Register, Spareparts & Energy Logs).\n14 Executive Dashboard pages (KPI, Charts, Monthly Trend, Occupancy, Revenue Stats, Department Score, Agenda & VIP Arrivals)."],
                ['v1.1.0', '2026-12-15', 'Keamanan', 'Security', 'amber',
                    "Zero-Trust Security: Device Approval, IP/CIDR Whitelist, Brute-Force Lockout, Single Active Session, dan 2FA TOTP.\nAlur persetujuan Folio Rebate & cetak Voucher Rebate terhubung ke Audit Accounting.",
                    "Zero-Trust Security: Device Approval, IP/CIDR Whitelist, Brute-Force Lockout, Single Active Session, and 2FA TOTP.\nFolio Rebate approval workflow & printable Rebate Vouchers integrated with Accounting Audit."],
                ['v1.0.0', '2026-12-09', 'Rilis Awal', 'Initial', 'slate',
                    "Core OnePMS: Front Office (Reservasi, Check-In/Out, Folio, Billing), Housekeeping, F&B POS & KDS, COA USALI, Night Audit, Reports & RBAC.",
                    "Core OnePMS: Front Office (Reservations, Check-In/Out, Folio, Billing), Housekeeping, F&B POS & KDS, USALI COA, Night Audit, Reports & RBAC."],
            ];
            $batch = [];
            foreach ($seedLogs as $l) {
                $batch[] = [
                    'version'      => $l[0],
                    'release_date' => $l[1],
                    'badge_id'     => $l[2],
                    'badge_en'     => $l[3],
                    'color'        => $l[4],
                    'items_id'     => $l[5],
                    'items_en'     => $l[6],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
            $this->db->table('pms_info_changelogs')->insertBatch($batch);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_info_changelogs', true);
        $this->forge->dropTable('pms_info_faqs', true);
        $this->forge->dropTable('pms_info_guides', true);
        $this->forge->dropTable('pms_info_licenses', true);
    }
}
