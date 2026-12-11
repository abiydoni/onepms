<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\CoaGroupModel;
use App\Models\COAModel;

class CoaController extends BaseController
{
    protected COAModel $coaModel;
    protected CoaGroupModel $groupModel;

    public function __construct()
    {
        $this->coaModel   = new COAModel();
        $this->groupModel = new CoaGroupModel();
    }

    // =========================================================================
    // 1. MASTER COA DETAIL (accounting/coa-list)
    // =========================================================================

    public function index(): string
    {
        // Auto-seed USALI groups & detail accounts if pms_coa_groups is still empty
        if ($this->groupModel->countAllResults() === 0) {
            COAModel::seedUsaliStandard((int) (session('pms_user_id') ?? 0) ?: null);
        }

        $filters = [
            'category'        => trim((string) ($this->request->getGet('category') ?? '')),
            'group_id'        => (int) ($this->request->getGet('group_id') ?? 0),
            'report_type'     => trim((string) ($this->request->getGet('report_type') ?? '')),
            'department_code' => trim((string) ($this->request->getGet('department_code') ?? '')),
            'account_kind'    => trim((string) ($this->request->getGet('account_kind') ?? '')),
            'q'               => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $accounts  = $this->coaModel->getDetailedList($filters);
        $groups    = $this->groupModel->getAllWithCounts();
        $counts    = $this->coaModel->getCategoryCounts();
        $parents   = $this->coaModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll();

        // Group accounts by USALI Group for clean visual section dividers
        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        foreach ($accounts as $acc) {
            $totalDebit  += (float) ($acc['gl_debit'] ?? 0);
            $totalCredit += (float) ($acc['gl_credit'] ?? 0);
        }

        return view('accounting/coa_list', array_merge($this->viewData, [
            'title'          => ld('App.coa_master_title'),
            'accounts'       => $accounts,
            'groups'         => $groups,
            'parents'        => $parents,
            'counts'         => $counts,
            'filters'        => $filters,
            'usali_depts'    => COAModel::USALI_DEPARTMENTS,
            'total_gl_debit' => round($totalDebit, 2),
            'total_gl_credit'=> round($totalCredit, 2),
        ]));
    }

    public function store()
    {
        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $nameId = trim((string) $this->request->getPost('name_id'));
        $nameEn = trim((string) $this->request->getPost('name_en'));
        $name   = $nameEn !== '' ? $nameEn : ($nameId !== '' ? $nameId : trim((string) $this->request->getPost('name')));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->coaModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildAccountPayload($code, $name, null, $nameId ?: $name, $nameEn ?: $name);
        $payload['created_by'] = (int) (session('pms_user_id') ?? 0) ?: null;

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->coaModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->coaModel->insert($payload);
        }

        return redirect()->to('accounting/coa-list')->with('success', ld('App.coa_created'));
    }

    public function update(int $id)
    {
        $existing = $this->coaModel->find($id);
        if (! $existing) {
            return redirect()->to('accounting/coa-list')->with('error', ld('App.no_data'));
        }

        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $nameId = trim((string) $this->request->getPost('name_id'));
        $nameEn = trim((string) $this->request->getPost('name_en'));
        $name   = $nameEn !== '' ? $nameEn : ($nameId !== '' ? $nameId : trim((string) $this->request->getPost('name')));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->coaModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildAccountPayload($code, $name, $existing, $nameId ?: $name, $nameEn ?: $name);
        if ((int) ($payload['parent_id'] ?? 0) === $id) {
            $payload['parent_id'] = null;
        }
        $payload['updated_by'] = (int) (session('pms_user_id') ?? 0) ?: null;

        $this->coaModel->update($id, $payload);

        return redirect()->to('accounting/coa-list')->with('success', ld('App.coa_updated'));
    }

    public function toggle(int $id)
    {
        $item = $this->coaModel->find($id);
        if (! $item) {
            return redirect()->to('accounting/coa-list')->with('error', ld('App.no_data'));
        }

        $this->coaModel->update($id, [
            'is_active'  => empty($item['is_active']) ? 1 : 0,
            'updated_by' => (int) (session('pms_user_id') ?? 0) ?: null,
        ]);

        return redirect()->to('accounting/coa-list')->with('success', ld('App.status_updated'));
    }

    public function delete(int $id)
    {
        $item = $this->coaModel->find($id);
        if (! $item) {
            return redirect()->to('accounting/coa-list')->with('error', ld('App.no_data'));
        }

        if (! empty($item['is_system'])) {
            return redirect()->to('accounting/coa-list')->with('error', ld('App.coa_err_system_protected'));
        }

        if ($this->coaModel->getUsageCount($id) > 0) {
            return redirect()->to('accounting/coa-list')->with('error', ld('App.coa_err_in_use'));
        }

        $this->coaModel->update($id, ['deleted_by' => (int) (session('pms_user_id') ?? 0) ?: null]);
        $this->coaModel->delete($id);

        return redirect()->to('accounting/coa-list')->with('success', ld('App.coa_deleted'));
    }

    public function seedUsali()
    {
        $res = COAModel::seedUsaliStandard((int) (session('pms_user_id') ?? 0) ?: null);
        $msg = str_replace(
            ['{groups}', '{accounts}'],
            [(string) $res['groups_total'], (string) $res['accounts_total']],
            ld('App.coa_usali_synced_ok')
        );

        return redirect()->to('accounting/coa-list')->with('success', $msg);
    }

    public function exportCsv()
    {
        $filters  = [
            'category'        => trim((string) ($this->request->getGet('category') ?? '')),
            'group_id'        => (int) ($this->request->getGet('group_id') ?? 0),
            'report_type'     => trim((string) ($this->request->getGet('report_type') ?? '')),
            'department_code' => trim((string) ($this->request->getGet('department_code') ?? '')),
            'q'               => trim((string) ($this->request->getGet('q') ?? '')),
        ];
        $accounts = $this->coaModel->getDetailedList($filters);

        $lines   = [];
        $lines[] = ['Code', 'Name (EN)', 'Name (ID)', 'Category', 'Group Code', 'Group Name', 'USALI Schedule', 'Department', 'Report Type', 'Normal Balance', 'Type', 'Cash Flow', 'GL Debit', 'GL Credit', 'GL Balance', 'Status', 'Description'];

        foreach ($accounts as $a) {
            $lines[] = [
                $a['code'],
                $a['name_en'] ?: $a['name'],
                $a['name_id'] ?: $a['name'],
                $a['category'],
                $a['group_code'] ?? '',
                COAModel::localizedName($a, 'group_'),
                $a['usali_schedule'] ?? ($a['group_schedule'] ?? ''),
                $a['department_code'] ?? '',
                $a['report_type'] ?? '',
                $a['normal_balance'] ?? 'DEBIT',
                ! empty($a['is_header']) ? 'HEADER' : 'POSTING',
                ! empty($a['is_cash_flow']) ? 'YES' : 'NO',
                number_format((float) ($a['gl_debit'] ?? 0), 2, '.', ''),
                number_format((float) ($a['gl_credit'] ?? 0), 2, '.', ''),
                number_format((float) ($a['gl_balance'] ?? 0), 2, '.', ''),
                ! empty($a['is_active']) ? 'ACTIVE' : 'INACTIVE',
                $a['description'] ?? '',
            ];
        }

        $fh = fopen('php://temp', 'r+');
        foreach ($lines as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="master-coa-usali-' . date('Ymd') . '.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    private function buildAccountPayload(string $code, string $name, ?array $existing = null, ?string $nameId = null, ?string $nameEn = null): array
    {
        $groupId = (int) ($this->request->getPost('group_id') ?: 0);
        $group   = $groupId > 0 ? $this->groupModel->find($groupId) : null;

        $category = strtoupper(trim((string) ($this->request->getPost('category') ?: ($group['category'] ?? 'ASSET'))));
        if (! in_array($category, COAModel::CATEGORIES, true)) {
            $category = 'ASSET';
        }

        $defaultNormal = in_array($category, ['ASSET', 'EXPENSE'], true) ? 'DEBIT' : 'CREDIT';
        $normalBal     = strtoupper(trim((string) ($this->request->getPost('normal_balance') ?: ($group['normal_balance'] ?? $defaultNormal))));
        if (! in_array($normalBal, ['DEBIT', 'CREDIT'], true)) {
            $normalBal = $defaultNormal;
        }

        $defaultRpt = in_array($category, ['REVENUE', 'EXPENSE'], true) ? 'INCOME_STATEMENT' : 'BALANCE_SHEET';
        $reportType = strtoupper(trim((string) ($this->request->getPost('report_type') ?: ($group['report_type'] ?? $defaultRpt))));
        if (! in_array($reportType, ['BALANCE_SHEET', 'INCOME_STATEMENT'], true)) {
            $reportType = $defaultRpt;
        }

        $parentId = (int) ($this->request->getPost('parent_id') ?: 0);
        $level    = max(1, min(4, (int) ($this->request->getPost('account_level') ?: ($parentId > 0 ? 3 : 2))));
        $isHeader = $this->request->getPost('is_header') ? 1 : 0;

        $schedule = trim((string) ($this->request->getPost('usali_schedule') ?? ''));
        if ($schedule === '' && ! empty($group['usali_schedule'])) {
            $schedule = (string) $group['usali_schedule'];
        }

        $deptCode = strtoupper(trim((string) ($this->request->getPost('department_code') ?? '')));
        if ($deptCode === '' && ! empty($group['department_code'])) {
            $deptCode = (string) $group['department_code'];
        }

        return [
            'group_id'        => $groupId > 0 ? $groupId : null,
            'parent_id'       => $parentId > 0 ? $parentId : null,
            'code'            => substr($code, 0, 20),
            'name'            => substr($name, 0, 120),
            'name_id'         => substr($nameId ?: $name, 0, 120),
            'name_en'         => substr($nameEn ?: $name, 0, 120),
            'category'        => $category,
            'account_level'   => $level,
            'is_header'       => $isHeader,
            'normal_balance'  => $normalBal,
            'usali_schedule'  => $schedule !== '' ? substr($schedule, 0, 100) : null,
            'department_code' => $deptCode !== '' ? substr($deptCode, 0, 30) : null,
            'report_type'     => $reportType,
            'is_cash_flow'    => $this->request->getPost('is_cash_flow') ? 1 : 0,
            'description'     => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_active'       => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    // =========================================================================
    // 2. USALI COA GROUPS / SCHEDULES (accounting/coa-groups)
    // =========================================================================

    public function groups(): string
    {
        if ($this->groupModel->countAllResults() === 0) {
            COAModel::seedUsaliStandard((int) (session('pms_user_id') ?? 0) ?: null);
        }

        $category = trim((string) ($this->request->getGet('category') ?? ''));

        return view('accounting/coa_groups', array_merge($this->viewData, [
            'title'           => ld('App.coa_groups_title'),
            'groups'          => $this->groupModel->getAllWithCounts($category !== '' ? $category : null),
            'active_category' => strtoupper($category),
            'usali_depts'     => COAModel::USALI_DEPARTMENTS,
        ]));
    }

    public function storeGroup()
    {
        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $nameId = trim((string) $this->request->getPost('name_id'));
        $nameEn = trim((string) $this->request->getPost('name_en'));
        $name   = $nameEn !== '' ? $nameEn : ($nameId !== '' ? $nameId : trim((string) $this->request->getPost('name')));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->groupModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildGroupPayload($code, $name, null, $nameId ?: $name, $nameEn ?: $name);
        $payload['created_by'] = (int) (session('pms_user_id') ?? 0) ?: null;

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->groupModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->groupModel->insert($payload);
        }

        return redirect()->to('accounting/coa-groups')->with('success', ld('App.coa_group_created'));
    }

    public function updateGroup(int $id)
    {
        $existing = $this->groupModel->find($id);
        if (! $existing) {
            return redirect()->to('accounting/coa-groups')->with('error', ld('App.no_data'));
        }

        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $nameId = trim((string) $this->request->getPost('name_id'));
        $nameEn = trim((string) $this->request->getPost('name_en'));
        $name   = $nameEn !== '' ? $nameEn : ($nameId !== '' ? $nameId : trim((string) $this->request->getPost('name')));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->groupModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildGroupPayload($code, $name, $existing, $nameId ?: $name, $nameEn ?: $name);
        $payload['updated_by'] = (int) (session('pms_user_id') ?? 0) ?: null;

        $this->groupModel->update($id, $payload);

        return redirect()->to('accounting/coa-groups')->with('success', ld('App.coa_group_updated'));
    }

    public function toggleGroup(int $id)
    {
        $item = $this->groupModel->find($id);
        if (! $item) {
            return redirect()->to('accounting/coa-groups')->with('error', ld('App.no_data'));
        }

        $this->groupModel->update($id, [
            'is_active'  => empty($item['is_active']) ? 1 : 0,
            'updated_by' => (int) (session('pms_user_id') ?? 0) ?: null,
        ]);

        return redirect()->to('accounting/coa-groups')->with('success', ld('App.status_updated'));
    }

    public function deleteGroup(int $id)
    {
        $item = $this->groupModel->find($id);
        if (! $item) {
            return redirect()->to('accounting/coa-groups')->with('error', ld('App.no_data'));
        }

        $used = $this->coaModel->where('group_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('accounting/coa-groups')->with('error', ld('App.coa_group_err_in_use'));
        }

        $this->groupModel->update($id, ['deleted_by' => (int) (session('pms_user_id') ?? 0) ?: null]);
        $this->groupModel->delete($id);

        return redirect()->to('accounting/coa-groups')->with('success', ld('App.coa_group_deleted'));
    }

    private function buildGroupPayload(string $code, string $name, ?array $existing = null, ?string $nameId = null, ?string $nameEn = null): array
    {
        $category = strtoupper(trim((string) ($this->request->getPost('category') ?: 'ASSET')));
        if (! in_array($category, COAModel::CATEGORIES, true)) {
            $category = 'ASSET';
        }

        $defaultNormal = in_array($category, ['ASSET', 'EXPENSE'], true) ? 'DEBIT' : 'CREDIT';
        $normalBal     = strtoupper(trim((string) ($this->request->getPost('normal_balance') ?: $defaultNormal)));
        if (! in_array($normalBal, ['DEBIT', 'CREDIT'], true)) {
            $normalBal = $defaultNormal;
        }

        $defaultRpt = in_array($category, ['REVENUE', 'EXPENSE'], true) ? 'INCOME_STATEMENT' : 'BALANCE_SHEET';
        $reportType = strtoupper(trim((string) ($this->request->getPost('report_type') ?: $defaultRpt)));
        if (! in_array($reportType, ['BALANCE_SHEET', 'INCOME_STATEMENT'], true)) {
            $reportType = $defaultRpt;
        }

        return [
            'code'            => substr($code, 0, 20),
            'name'            => substr($name, 0, 120),
            'name_id'         => substr($nameId ?: $name, 0, 120),
            'name_en'         => substr($nameEn ?: $name, 0, 120),
            'category'        => $category,
            'normal_balance'  => $normalBal,
            'usali_schedule'  => trim((string) ($this->request->getPost('usali_schedule') ?? '')) ?: null,
            'report_type'     => $reportType,
            'department_code' => strtoupper(trim((string) ($this->request->getPost('department_code') ?? ''))) ?: null,
            'sort_order'      => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 100)),
            'description'     => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_active'       => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }
}
