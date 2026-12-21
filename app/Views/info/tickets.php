<?= $this->extend('layouts/main') ?>

<?php
$isId = pms_is_id();
$currentUserId = (int) (session('pms_user_id') ?? 0);

$typeMeta = [
    'COMPLAINT'  => ['label' => $isId ? 'Komplain' : 'Complaint',      'badge' => 'bg-rose-50 text-rose-700 border-rose-200',       'icon' => 'fa-solid fa-triangle-exclamation'],
    'BUG'        => ['label' => $isId ? 'Bug / Error' : 'Bug / Error', 'badge' => 'bg-orange-50 text-orange-700 border-orange-200', 'icon' => 'fa-solid fa-bug'],
    'SUGGESTION' => ['label' => $isId ? 'Usulan' : 'Suggestion',       'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'icon' => 'fa-solid fa-lightbulb'],
    'FEATURE'    => ['label' => $isId ? 'Fitur Baru' : 'New Feature',  'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200','icon' => 'fa-solid fa-wand-magic-sparkles'],
];

$priorityMeta = [
    'LOW'    => ['label' => $isId ? 'Rendah' : 'Low',     'badge' => 'bg-slate-100 text-slate-600'],
    'MEDIUM' => ['label' => $isId ? 'Sedang' : 'Medium',  'badge' => 'bg-sky-50 text-sky-700'],
    'HIGH'   => ['label' => $isId ? 'Tinggi' : 'High',    'badge' => 'bg-amber-50 text-amber-700'],
    'URGENT' => ['label' => $isId ? 'Mendesak' : 'Urgent','badge' => 'bg-rose-100 text-rose-700 font-black'],
];

$statusMeta = [
    'OPEN'        => ['label' => $isId ? 'Terbuka' : 'Open',           'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
    'IN_REVIEW'   => ['label' => $isId ? 'Ditinjau' : 'In Review',     'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
    'IN_PROGRESS' => ['label' => $isId ? 'Dikerjakan' : 'In Progress', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
    'RESOLVED'    => ['label' => $isId ? 'Selesai' : 'Resolved',       'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'CLOSED'      => ['label' => $isId ? 'Ditutup' : 'Closed',         'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
    'REJECTED'    => ['label' => $isId ? 'Ditolak' : 'Rejected',       'badge' => 'bg-rose-50 text-rose-600 border-rose-200'],
];

$categories = [
    'Front Office', 'Housekeeping', 'F&B POS & Kitchen', 'Sales & Banquet',
    'Engineering', 'HRD & Payroll', 'Accounting & Night Audit', 'Reports & DRR',
    'Setup & Permissions', 'UI / UX & Tampilan', 'Performa / Kecepatan', 'Lainnya / General',
];
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-comment-square mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('info/faq') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-life-ring mr-1"></i> <?= esc(pms_t('FAQ & Bantuan', 'FAQ & Support')) ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-new-ticket')"
            class="px-3.5 py-1.5 rounded-lg bg-pms-primary hover:opacity-90 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
        <i class="fa-solid fa-paper-plane"></i>
        <?= esc(pms_t('Kirim Komplain / Usulan', 'Submit Complaint / Suggestion')) ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- KPI Summary Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4 text-xs">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(pms_t('Total Tiket', 'Total Tickets')) ?></div>
            <div class="text-xl font-black text-slate-800 mt-0.5"><?= (int) ($kpi['total'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-500 mt-0.5">
                <?= (int) ($kpi['complaints'] ?? 0) ?> <?= esc(pms_t('Komplain/Bug', 'Complaints/Bugs')) ?> • <?= (int) ($kpi['suggestions'] ?? 0) ?> <?= esc(pms_t('Usulan', 'Suggestions')) ?>
            </div>
        </div>
        <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-base"><i class="cil-layers"></i></span>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200/70 p-3.5 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold text-blue-500 uppercase"><?= esc(pms_t('Menunggu (Open)', 'Open / Waiting')) ?></div>
            <div class="text-xl font-black text-blue-700 mt-0.5"><?= (int) ($kpi['open'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc(pms_t('Belum ditinjau', 'Awaiting review')) ?></div>
        </div>
        <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base"><i class="fa-regular fa-envelope-open"></i></span>
    </div>
    <div class="bg-white rounded-2xl border border-indigo-200/70 p-3.5 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold text-indigo-500 uppercase"><?= esc(pms_t('Diproses', 'In Progress')) ?></div>
            <div class="text-xl font-black text-indigo-700 mt-0.5"><?= (int) ($kpi['in_progress'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc(pms_t('Ditinjau / dikerjakan', 'Review & dev')) ?></div>
        </div>
        <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base"><i class="fa-solid fa-gears"></i></span>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200/70 p-3.5 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold text-emerald-600 uppercase"><?= esc(pms_t('Selesai / Diterapkan', 'Resolved / Shipped')) ?></div>
            <div class="text-xl font-black text-emerald-700 mt-0.5"><?= (int) ($kpi['resolved'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc(pms_t('Sudah ditindaklanjuti', 'Completed')) ?></div>
        </div>
        <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base"><i class="cil-check-circle"></i></span>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('info/tickets') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 shadow-sm flex flex-wrap items-center gap-2.5 text-xs">
    <div class="flex flex-wrap items-center gap-1 bg-slate-100 p-1 rounded-xl">
        <?php
        $tabOpts = [
            'ALL'              => pms_t('Semua', 'All'),
            'COMPLAINT_GROUP'  => pms_t('Komplain & Bug', 'Complaints & Bugs'),
            'SUGGESTION_GROUP' => pms_t('Usulan & Fitur', 'Suggestions & Features'),
        ];
        foreach ($tabOpts as $tKey => $tLbl):
            $active = ($filters['type'] ?? 'ALL') === $tKey;
        ?>
            <button type="submit" name="type" value="<?= esc($tKey) ?>"
                    class="px-3 py-1.5 rounded-lg font-bold transition-colors <?= $active ? 'bg-white text-pms-primary shadow-sm' : 'text-slate-600 hover:text-slate-800' ?>">
                <?= esc($tLbl) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="relative flex-1 min-w-[180px]">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(pms_t('Cari nomor tiket, judul, modul, atau pelapor...', 'Search ticket #, subject, module, or reporter...')) ?>"
               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
    </div>

    <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
        <option value="ALL"><?= esc(pms_t('Semua Status', 'All Statuses')) ?></option>
        <?php foreach ($statusMeta as $sk => $sm): ?>
            <option value="<?= esc($sk) ?>" <?= ($filters['status'] ?? 'ALL') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="priority" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
        <option value="ALL"><?= esc(pms_t('Semua Prioritas', 'All Priorities')) ?></option>
        <?php foreach ($priorityMeta as $pk => $pm): ?>
            <option value="<?= esc($pk) ?>" <?= ($filters['priority'] ?? 'ALL') === $pk ? 'selected' : '' ?>><?= esc($pm['label']) ?></option>
        <?php endforeach; ?>
    </select>

    <label class="!mb-0 !normal-case !tracking-normal inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer text-xs font-semibold text-slate-700">
        <input type="checkbox" name="mine" value="1" <?= ! empty($filters['mine']) ? 'checked' : '' ?> onchange="this.form.submit()" class="w-3.5 h-3.5 rounded accent-pms-primary">
        <span><?= esc(pms_t('Tiket Saya', 'My Tickets')) ?></span>
    </label>

    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs">
        <i class="cil-filter mr-1"></i><?= esc(pms_t('Filter', 'Filter')) ?>
    </button>
</form>

<!-- Tickets Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 whitespace-nowrap"><?= esc(pms_t('No. Tiket', 'Ticket #')) ?></th>
                    <th class="py-2.5 px-3 whitespace-nowrap"><?= esc(pms_t('Jenis & Prioritas', 'Type & Priority')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(pms_t('Subjek & Modul', 'Subject & Module')) ?></th>
                    <th class="py-2.5 px-3 whitespace-nowrap"><?= esc(pms_t('Pelapor', 'Submitted By')) ?></th>
                    <th class="py-2.5 px-3 whitespace-nowrap"><?= esc(pms_t('Status', 'Status')) ?></th>
                    <th class="py-2.5 px-3 text-right whitespace-nowrap"><?= esc(pms_t('Aksi', 'Action')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($tickets)): ?>
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <i class="cil-comment-square text-3xl block mb-1.5"></i>
                            <div class="font-semibold text-slate-500"><?= esc(pms_t('Belum ada tiket komplain atau usulan.', 'No complaint or suggestion tickets yet.')) ?></div>
                            <button type="button" onclick="pmsOpenModal('modal-new-ticket')" class="mt-3 px-4 py-1.5 rounded-xl bg-pms-primary text-white font-bold text-xs">
                                + <?= esc(pms_t('Buat Tiket Pertama', 'Create First Ticket')) ?>
                            </button>
                        </td>
                    </tr>
                <?php else: foreach ($tickets as $tk):
                    $tInfo = $typeMeta[$tk['type']] ?? $typeMeta['SUGGESTION'];
                    $pInfo = $priorityMeta[$tk['priority']] ?? $priorityMeta['MEDIUM'];
                    $sInfo = $statusMeta[$tk['status']] ?? $statusMeta['OPEN'];
                    $cmtCount = count($tk['comments'] ?? []);
                    $canDel = ! empty($is_superadmin) || ((int) ($tk['submitted_by'] ?? 0) === $currentUserId && $tk['status'] === 'OPEN');
                ?>
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-3 whitespace-nowrap align-top">
                            <div class="font-mono font-black text-pms-primary"><?= esc($tk['ticket_number']) ?></div>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= date('d/m/y H:i', strtotime((string) $tk['created_at'])) ?></div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap align-top">
                            <div class="flex flex-col items-start gap-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold <?= esc($tInfo['badge']) ?>">
                                    <i class="<?= esc($tInfo['icon']) ?>"></i> <?= esc($tInfo['label']) ?>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold <?= esc($pInfo['badge']) ?>">
                                    <?= esc($pInfo['label']) ?>
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-3 align-top max-w-md">
                            <button type="button" onclick='openTicketDetail(<?= htmlspecialchars(json_encode($tk), ENT_QUOTES, "UTF-8") ?>)'
                                    class="text-left font-bold text-slate-800 hover:text-pms-primary transition-colors">
                                <?= esc($tk['subject']) ?>
                            </button>
                            <div class="text-[11px] text-slate-500 line-clamp-1 mt-0.5"><?= esc($tk['description']) ?></div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold"><?= esc($tk['category']) ?></span>
                                <?php if (! empty($tk['affected_page'])): ?>
                                    <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500"><?= esc($tk['affected_page']) ?></code>
                                <?php endif; ?>
                                <?php if (! empty($tk['admin_response'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">
                                        <i class="cil-check mr-0.5"></i><?= esc(pms_t('Ada Tanggapan Admin', 'Admin Responded')) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap align-top">
                            <div class="font-semibold text-slate-700"><?= esc($tk['submitted_by_name']) ?></div>
                            <?php if (! empty($tk['submitted_by_role'])): ?>
                                <div class="text-[10px] text-slate-400"><?= esc($tk['submitted_by_role']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap align-top">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[10px] font-bold <?= esc($sInfo['badge']) ?>">
                                <?= esc($sInfo['label']) ?>
                            </span>
                            <?php if ($cmtCount > 0): ?>
                                <div class="text-[10px] text-slate-400 mt-1">
                                    <i class="fa-regular fa-comments mr-0.5"></i><?= $cmtCount ?> <?= esc(pms_t('balasan', 'replies')) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap text-right align-top">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick='openTicketDetail(<?= htmlspecialchars(json_encode($tk), ENT_QUOTES, "UTF-8") ?>)'
                                        class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] inline-flex items-center gap-1">
                                    <i class="fa-regular fa-eye"></i> <?= esc(pms_t('Detail', 'Detail')) ?>
                                </button>
                                <?php if ($canDel): ?>
                                    <form method="post" action="<?= base_url('info/tickets/' . (int) $tk['id'] . '/delete') ?>" class="inline"
                                          onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Tiket?', 'Delete Ticket?'), 'js') ?>', html: '<b><?= esc($tk['ticket_number'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-700" title="<?= esc(pms_t('Hapus', 'Delete')) ?>">
                                            <i class="cil-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Buat Tiket Komplain / Usulan -->
<div id="modal-new-ticket" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-paper-plane text-pms-primary"></i>
                <?= esc(pms_t('Kirim Komplain / Usulan Pengembangan', 'Submit Feedback / Feature Ticket')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-new-ticket')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>

        <form method="post" action="<?= base_url('info/tickets/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Jenis Tiket', 'Ticket Type')) ?> *</label>
                    <select name="type" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                        <option value="COMPLAINT"><?= esc(pms_t('Komplain Kendala', 'Complaint')) ?></option>
                        <option value="BUG"><?= esc(pms_t('Laporan Bug / Error', 'Bug / Error Report')) ?></option>
                        <option value="SUGGESTION" selected><?= esc(pms_t('Usulan Perbaikan', 'Improvement Suggestion')) ?></option>
                        <option value="FEATURE"><?= esc(pms_t('Permintaan Fitur Baru', 'New Feature Request')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Modul / Bagian', 'Module / Area')) ?></label>
                    <select name="category" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Prioritas', 'Priority')) ?></label>
                    <select name="priority" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="LOW"><?= esc(pms_t('Rendah', 'Low')) ?></option>
                        <option value="MEDIUM" selected><?= esc(pms_t('Sedang', 'Medium')) ?></option>
                        <option value="HIGH"><?= esc(pms_t('Tinggi', 'High')) ?></option>
                        <option value="URGENT"><?= esc(pms_t('Mendesak (Urgent)', 'Urgent')) ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Judul Komplain / Usulan', 'Subject / Summary')) ?> *</label>
                <input type="text" name="subject" required maxlength="200"
                       placeholder="<?= esc(pms_t('Contoh: Tambahkan tombol export Excel di laporan DRR', 'e.g. Add Excel export button on DRR report')) ?>"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Halaman / Menu Terkait (Opsional)', 'Affected Page / Menu (Optional)')) ?></label>
                <input type="text" name="affected_page" maxlength="150"
                       placeholder="<?= esc(pms_t('Contoh: Front Office > Folio / reports/daily-flash', 'e.g. Front Office > Folio / reports/daily-flash')) ?>"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Deskripsi Lengkap', 'Detailed Description')) ?> *</label>
                <textarea name="description" rows="4" required
                          placeholder="<?= esc(pms_t('Jelaskan kronologi kendala yang dialami atau detail fitur yang diharapkan...', 'Describe the issue steps or expected feature details...')) ?>"
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-y"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-new-ticket')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= esc(ld('App.cancel')) ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-paper-plane"></i> <?= esc(pms_t('Kirim Tiket', 'Submit Ticket')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Detail Tiket & Diskusi -->
<div id="modal-ticket-detail" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span id="td-number" class="font-mono font-black text-pms-primary text-xs"></span>
                    <span id="td-status-badge" class="px-2 py-0.5 rounded-full border text-[10px] font-bold"></span>
                    <span id="td-type-badge" class="px-2 py-0.5 rounded-md border text-[10px] font-bold"></span>
                </div>
                <h3 id="td-subject" class="font-bold text-slate-800 text-sm mt-0.5 truncate"></h3>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-ticket-detail')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>

        <div class="p-5 overflow-y-auto space-y-4 text-xs flex-1">
            <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2">
                <span><i class="fa-regular fa-user mr-1"></i><b id="td-author" class="text-slate-700"></b></span>
                <span><i class="fa-regular fa-folder mr-1"></i><b id="td-category" class="text-slate-700"></b></span>
                <span id="td-page-wrap" class="hidden"><i class="fa-solid fa-link mr-1"></i><code id="td-page" class="text-slate-700"></code></span>
                <span class="ml-auto" id="td-date"></span>
            </div>

            <div class="p-3.5 rounded-xl bg-white border border-slate-200 text-slate-700 leading-relaxed whitespace-pre-line" id="td-desc"></div>

            <div id="td-admin-box" class="hidden p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
                <div class="font-bold text-[11px] flex items-center gap-1.5 text-emerald-700">
                    <i class="cil-check-circle"></i> <?= esc(pms_t('Tanggapan Resmi Tim Developer / Admin', 'Official Developer / Admin Response')) ?>
                </div>
                <div id="td-admin-resp" class="whitespace-pre-line leading-relaxed"></div>
            </div>

            <?php if (! empty($is_superadmin)): ?>
            <form id="td-status-form" method="post" action="" class="p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-2.5">
                <?= csrf_field() ?>
                <div class="font-bold text-indigo-900 text-[11px] flex items-center gap-1.5">
                    <i class="cil-settings"></i> <?= esc(pms_t('Update Status & Tanggapan (SuperAdmin)', 'Update Status & Response (SuperAdmin)')) ?>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <select name="status" id="td-status-sel" class="px-3 py-1.5 border border-indigo-200 rounded-xl bg-white font-semibold">
                        <?php foreach ($statusMeta as $sk => $sm): ?>
                            <option value="<?= esc($sk) ?>"><?= esc($sm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="admin_response" id="td-admin-input"
                           placeholder="<?= esc(pms_t('Catatan resmi tindak lanjut...', 'Official follow-up note...')) ?>"
                           class="sm:col-span-2 px-3 py-1.5 border border-indigo-200 rounded-xl bg-white">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px]">
                        <?= esc(pms_t('Simpan Status', 'Save Status')) ?>
                    </button>
                </div>
            </form>
            <?php endif; ?>

            <!-- Discussion Thread -->
            <div class="space-y-2.5 pt-2 border-t border-slate-100">
                <div class="font-bold text-slate-700 flex items-center gap-1.5">
                    <i class="fa-regular fa-comments text-indigo-600"></i>
                    <?= esc(pms_t('Riwayat Diskusi & Tindak Lanjut', 'Discussion & Follow-Up')) ?>
                </div>
                <div id="td-comments" class="space-y-2"></div>

                <form id="td-comment-form" method="post" action="" class="flex gap-2 pt-1">
                    <?= csrf_field() ?>
                    <input type="text" name="message" required
                           placeholder="<?= esc(pms_t('Tulis balasan atau informasi tambahan...', 'Write a reply or additional info...')) ?>"
                           class="flex-1 px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold whitespace-nowrap">
                        <i class="fa-solid fa-reply mr-1"></i><?= esc(pms_t('Kirim', 'Send')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var tTypeMeta   = <?= json_encode($typeMeta) ?>;
    var tStatusMeta = <?= json_encode($statusMeta) ?>;
    var tTickets    = <?= json_encode($tickets ?? []) ?>;
    var tIsId       = <?= json_encode($isId) ?>;

    function escHtml(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.openTicketDetail = function(tk) {
        if (!tk || !tk.id) return;
        var tm = tTypeMeta[tk.type] || tTypeMeta.SUGGESTION;
        var sm = tStatusMeta[tk.status] || tStatusMeta.OPEN;

        document.getElementById('td-number').textContent = tk.ticket_number || '';
        document.getElementById('td-subject').textContent = tk.subject || '';
        document.getElementById('td-author').textContent = tk.submitted_by_name + (tk.submitted_by_role ? ' (' + tk.submitted_by_role + ')' : '');
        document.getElementById('td-category').textContent = tk.category || 'General';
        document.getElementById('td-date').textContent = tk.created_at || '';
        document.getElementById('td-desc').textContent = tk.description || '';

        var tBadge = document.getElementById('td-type-badge');
        tBadge.className = 'px-2 py-0.5 rounded-md border text-[10px] font-bold ' + tm.badge;
        tBadge.textContent = tm.label;

        var sBadge = document.getElementById('td-status-badge');
        sBadge.className = 'px-2 py-0.5 rounded-full border text-[10px] font-bold ' + sm.badge;
        sBadge.textContent = sm.label;

        var pageWrap = document.getElementById('td-page-wrap');
        if (tk.affected_page) {
            document.getElementById('td-page').textContent = tk.affected_page;
            pageWrap.classList.remove('hidden');
        } else {
            pageWrap.classList.add('hidden');
        }

        var adminBox = document.getElementById('td-admin-box');
        if (tk.admin_response) {
            document.getElementById('td-admin-resp').textContent = tk.admin_response;
            adminBox.classList.remove('hidden');
        } else {
            adminBox.classList.add('hidden');
        }

        var stForm = document.getElementById('td-status-form');
        if (stForm) {
            stForm.action = '<?= base_url('info/tickets') ?>/' + tk.id + '/status';
            document.getElementById('td-status-sel').value = tk.status || 'OPEN';
            document.getElementById('td-admin-input').value = tk.admin_response || '';
        }

        var cmtForm = document.getElementById('td-comment-form');
        if (cmtForm) {
            cmtForm.action = '<?= base_url('info/tickets') ?>/' + tk.id + '/comment';
        }

        var cmtList = document.getElementById('td-comments');
        var cmts = Array.isArray(tk.comments) ? tk.comments : [];
        if (cmts.length === 0) {
            cmtList.innerHTML = '<div class="text-slate-400 italic py-2">' + (tIsId ? 'Belum ada komentar balasan.' : 'No replies yet.') + '</div>';
        } else {
            cmtList.innerHTML = cmts.map(function(c) {
                var isAdmin = parseInt(c.is_admin_reply || 0, 10) === 1;
                return '<div class="p-3 rounded-xl border ' + (isAdmin ? 'bg-indigo-50/50 border-indigo-200' : 'bg-slate-50 border-slate-200') + '">'
                    + '<div class="flex items-center justify-between text-[10.5px] mb-1">'
                    + '<span class="font-bold ' + (isAdmin ? 'text-indigo-700' : 'text-slate-700') + '">' + escHtml(c.author_name) + (isAdmin ? ' • Admin/Dev' : '') + '</span>'
                    + '<span class="text-slate-400">' + escHtml(c.created_at) + '</span>'
                    + '</div>'
                    + '<div class="text-slate-700 whitespace-pre-line">' + escHtml(c.message) + '</div>'
                    + '</div>';
            }).join('');
        }

        pmsOpenModal('modal-ticket-detail');
    };

    var mNew = document.getElementById('modal-new-ticket');
    if (mNew) mNew.onclick = function(e) { if (e.target === mNew) pmsCloseModal('modal-new-ticket'); };
    var mDet = document.getElementById('modal-ticket-detail');
    if (mDet) mDet.onclick = function(e) { if (e.target === mDet) pmsCloseModal('modal-ticket-detail'); };

    // Auto-open ticket modal if ?open=ID is present after posting a comment/status
    var params = new URLSearchParams(window.location.search);
    var openId = parseInt(params.get('open') || '0', 10);
    if (openId > 0) {
        var found = tTickets.find(function(x) { return parseInt(x.id, 10) === openId; });
        if (found) openTicketDetail(found);
    }
})();
</script>
<?= $this->endSection() ?>
