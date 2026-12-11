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
        'name_id',
        'name_en',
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
        'FO'    => 'FO — Front Office',
        'HK'    => 'HK — Housekeeping',
        'FBS'   => 'FBS — F&B Service',
        'FBP'   => 'FBP — F&B Product (Kitchen)',
        'OOD'   => 'OOD — Other Operated Dept',
        'AG'    => 'AG — Admin & General (A&G)',
        'IT'    => 'IT — Information & Telecom',
        'SM'    => 'SM — Sales & Marketing',
        'POMEC' => 'POMEC — Property Ops, Maint & Energy',
    ];

    /**
     * Resolve localized account/group name based on active session language (id / en).
     */
    public static function localizedName(array $row, string $prefix = ''): string
    {
        $lang   = (string) (session('pms_lang') ?: service('request')->getLocale() ?: 'id');
        $keyId  = $prefix . 'name_id';
        $keyEn  = $prefix . 'name_en';
        $keyDef = $prefix . 'name';

        if (str_starts_with(strtolower($lang), 'en')) {
            return (string) ($row[$keyEn] ?: ($row[$keyDef] ?: ($row[$keyId] ?? '')));
        }

        return (string) ($row[$keyId] ?: ($row[$keyDef] ?: ($row[$keyEn] ?? '')));
    }

    /**
     * Daftar lengkap COA beserta grup USALI, parent akun, dan saldo live dari jurnal umum.
     */
    public function getDetailedList(array $filters = []): array
    {
        $db = \Config\Database::connect();
        $qb = $db->table('pms_coa c')
            ->select('c.*,
                g.code AS group_code, g.name AS group_name, g.name_id AS group_name_id, g.name_en AS group_name_en, g.usali_schedule AS group_schedule,
                p.code AS parent_code, p.name AS parent_name, p.name_id AS parent_name_id, p.name_en AS parent_name_en,
                COALESCE(jp.total_debit, 0) AS gl_debit,
                COALESCE(jp.total_credit, 0) AS gl_credit,
                COALESCE(jp.tx_count, 0) AS gl_tx_count,
                COALESCE(jd.total_debit, 0) AS draft_debit,
                COALESCE(jd.total_credit, 0) AS draft_credit,
                COALESCE(jd.tx_count, 0) AS draft_tx_count')
            ->join('pms_coa_groups g', 'g.id = c.group_id AND g.deleted_at IS NULL', 'left')
            ->join('pms_coa p', 'p.id = c.parent_id AND p.deleted_at IS NULL', 'left')
            ->join("(SELECT coa_id, SUM(debit) AS total_debit, SUM(credit) AS total_credit, COUNT(*) AS tx_count FROM pms_journal_entries WHERE status = 'POSTED' GROUP BY coa_id) jp", 'jp.coa_id = c.id', 'left')
            ->join("(SELECT coa_id, SUM(debit) AS total_debit, SUM(credit) AS total_credit, COUNT(*) AS tx_count FROM pms_journal_entries WHERE status = 'DRAFT' GROUP BY coa_id) jd", 'jd.coa_id = c.id', 'left')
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
                ->orLike('c.name_id', $q)
                ->orLike('c.name_en', $q)
                ->orLike('c.usali_schedule', $q)
                ->orLike('c.department_code', $q)
                ->orLike('g.name', $q)
                ->orLike('g.name_id', $q)
                ->orLike('g.name_en', $q)
                ->groupEnd();
        }

        $rows = $qb->orderBy('COALESCE(g.sort_order, 9999)', 'ASC', false)
            ->orderBy('g.code', 'ASC')
            ->orderBy('c.code', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$r) {
            $d  = (float) ($r['gl_debit'] ?? 0);
            $c  = (float) ($r['gl_credit'] ?? 0);
            $dd = (float) ($r['draft_debit'] ?? 0);
            $dc = (float) ($r['draft_credit'] ?? 0);
            $isCredit = (($r['normal_balance'] ?? 'DEBIT') === 'CREDIT');
            $r['gl_balance']    = $isCredit ? round($c - $d, 2) : round($d - $c, 2);
            $r['draft_balance'] = $isCredit ? round($dc - $dd, 2) : round($dd - $dc, 2);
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
     * secara non-destruktif menggunakan sumber tunggal UsaliCoaSeeder.
     */
    public static function seedUsaliStandard(?int $actorId = null): array
    {
        return \App\Database\Seeds\UsaliCoaSeeder::seedInto(\Config\Database::connect(), $actorId);
    }
}
