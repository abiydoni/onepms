<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<!-- Summary Bar -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.total_tenants')) ?></div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $summary['total'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.active_properties')) ?></div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= (int) $summary['active'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.total_branches')) ?></div>
        <div class="text-2xl font-extrabold text-indigo-600 mt-1"><?= (int) $summary['branches'] ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] font-bold uppercase text-slate-400"><?= esc(lang('SuperAdmin.room_capacity')) ?></div>
        <div class="text-2xl font-extrabold text-blue-600 mt-1"><?= number_format((int) $summary['total_rooms']) ?></div>
    </div>
</div>

<!-- Toolbar & Filter -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
    <form method="get" action="<?= base_url('properties') ?>" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(lang('SuperAdmin.search_property_ph')) ?>"
               class="px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56">
        <select name="type" class="px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value=""><?= esc(lang('SuperAdmin.all_property_types')) ?></option>
            <?php foreach (['HOTEL', 'VILLA', 'APARTMENT', 'RESORT', 'BOUTIQUE'] as $tp): ?>
                <option value="<?= $tp ?>" <?= $filters['type'] === $tp ? 'selected' : '' ?>><?= $tp ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value=""><?= esc(lang('SuperAdmin.all_statuses')) ?></option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>><?= esc(lang('SuperAdmin.active')) ?></option>
            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>><?= esc(lang('SuperAdmin.inactive')) ?></option>
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
            <i class="fa-solid fa-filter mr-1"></i> <?= esc(lang('SuperAdmin.filter')) ?>
        </button>
    </form>

    <button type="button" onclick="openPropertyModal()"
            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm flex items-center gap-2">
        <i class="fa-solid fa-plus"></i>
        <span><?= esc(lang('SuperAdmin.add_property_btn')) ?></span>
    </button>
</div>

<!-- Properties Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold tracking-wider text-slate-500">
                    <th class="px-5 py-3.5"><?= esc(lang('SuperAdmin.col_property_profile')) ?></th>
                    <th class="px-4 py-3.5"><?= esc(lang('SuperAdmin.col_type_branch')) ?></th>
                    <th class="px-4 py-3.5 text-right"><?= esc(lang('SuperAdmin.col_base_rate')) ?></th>
                    <th class="px-4 py-3.5 text-right"><?= esc(lang('SuperAdmin.col_rooms')) ?></th>
                    <th class="px-4 py-3.5"><?= esc(lang('SuperAdmin.col_plan_license')) ?></th>
                    <th class="px-4 py-3.5 text-center"><?= esc(lang('SuperAdmin.col_status')) ?></th>
                    <th class="px-5 py-3.5 text-right"><?= esc(lang('SuperAdmin.col_action')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($tenants)): ?>
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400"><?= esc(lang('SuperAdmin.no_property_match')) ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tenants as $t): ?>
                        <?php
                            $licColors = [
                                'ACTIVE'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'TRIAL'     => 'bg-sky-50 text-sky-700 border-sky-200',
                                'GRACE'     => 'bg-amber-50 text-amber-700 border-amber-200',
                                'SUSPENDED' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'EXPIRED'   => 'bg-slate-100 text-slate-600 border-slate-300',
                            ];
                            $licCls = $licColors[$t['license_status']] ?? 'bg-slate-100 text-slate-600';
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-slate-900"><?= esc($t['name']) ?></span>
                                    <span class="text-amber-400 text-[10px]"><?= str_repeat('★', (int) $t['star_rating']) ?></span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    <span class="font-mono font-semibold text-indigo-600"><?= esc($t['property_code']) ?></span>
                                    · <?= esc($t['city']) ?>, <?= esc($t['province']) ?>
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span>PIC: <?= esc($t['pic_name'] ?: '-') ?></span>
                                    <?php if (! empty($t['admin_username'])): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono font-bold">
                                            <i class="fa-solid fa-user-tie mr-0.5 text-[9px]"></i>@<?= esc($t['admin_username']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700"><?= esc($t['property_type']) ?></span>
                                <div class="text-[11px] text-slate-500 mt-1"><?= (int) $t['branch_count'] ?> <?= esc(lang('SuperAdmin.branches_registered')) ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $t['base_rate'], 0, ',', '.') ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="font-bold text-slate-800"><?= (int) $t['total_rooms'] ?> <?= esc(lang('SuperAdmin.rooms')) ?></div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-800"><?= esc($t['plan_name'] ?? 'Pro') ?> <span class="text-[10px] text-slate-400">(<?= esc($t['billing_cycle']) ?>)</span></div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded border text-[9.5px] font-bold <?= $licCls ?>"><?= esc($t['license_status']) ?></span>
                                    <span class="text-[10px] text-slate-400"><?= esc(lang('SuperAdmin.valid_until')) ?> <?= esc($t['license_expires_at'] ?: '-') ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <?php if (! empty($t['is_active'])): ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <?= esc(lang('SuperAdmin.active')) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> <?= esc(lang('SuperAdmin.inactive')) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= base_url('access?tenant_id=' . $t['id']) ?>"
                                       class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white font-semibold transition-colors"
                                       title="<?= esc(lang('SuperAdmin.configure_features')) ?>">
                                        <i class="fa-solid fa-sliders"></i>
                                    </a>
                                    <button type="button"
                                            onclick='editProperty(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 font-semibold"
                                            title="<?= esc(lang('SuperAdmin.modal_edit_property')) ?>">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form method="post" action="<?= base_url('properties/toggle/' . $t['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg <?= ! empty($t['is_active']) ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?> font-semibold"
                                                title="<?= ! empty($t['is_active']) ? esc(lang('SuperAdmin.inactive')) : esc(lang('SuperAdmin.active')) ?>">
                                            <i class="fa-solid <?= ! empty($t['is_active']) ? 'fa-power-off' : 'fa-play' ?>"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create / Edit Property Modal -->
<div id="propertyModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
            <h3 id="propModalTitle" class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.modal_add_property')) ?></h3>
            <button type="button" onclick="closePropertyModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-base"></i></button>
        </div>
        <form id="propertyForm" method="post" action="<?= base_url('properties/store') ?>" class="p-6 space-y-4 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.property_code')) ?> *</label>
                    <input type="text" name="property_code" id="f_property_code" required placeholder="HTL-BAL-06"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 uppercase font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.property_name')) ?> *</label>
                    <input type="text" name="name" id="f_name" required placeholder="Hotel / Villa / Apartment"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.property_type')) ?></label>
                    <select name="property_type" id="f_property_type" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="HOTEL">HOTEL</option>
                        <option value="VILLA">VILLA</option>
                        <option value="APARTMENT">APARTMENT</option>
                        <option value="RESORT">RESORT</option>
                        <option value="BOUTIQUE">BOUTIQUE</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.star_rating')) ?></label>
                    <select name="star_rating" id="f_star_rating" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="5">★★★★★ (5)</option>
                        <option value="4" selected>★★★★ (4)</option>
                        <option value="3">★★★ (3)</option>
                        <option value="2">★★ (2)</option>
                        <option value="1">★ (1)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.branch_count')) ?></label>
                    <input type="number" name="branch_count" id="f_branch_count" value="1" min="1" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.total_rooms')) ?> *</label>
                    <input type="number" name="total_rooms" id="f_total_rooms" value="40" min="1" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.base_rate_label')) ?> *</label>
                    <input type="number" name="base_rate" id="f_base_rate" value="850000" min="0" step="10000" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.city')) ?></label>
                    <input type="text" name="city" id="f_city" placeholder="Denpasar / Jakarta" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.province')) ?></label>
                    <input type="text" name="province" id="f_province" placeholder="Bali / DKI Jakarta" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.pic_name')) ?></label>
                    <input type="text" name="pic_name" id="f_pic_name" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.email')) ?></label>
                    <input type="email" name="email" id="f_email" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.phone')) ?></label>
                    <input type="text" name="phone" id="f_phone" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.subscription_plan')) ?></label>
                    <select name="plan_id" id="f_plan_id" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?> (<?= esc($p['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.billing_cycle')) ?></label>
                    <select name="billing_cycle" id="f_billing_cycle" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="MONTHLY"><?= esc(lang('SuperAdmin.monthly')) ?></option>
                        <option value="YEARLY"><?= esc(lang('SuperAdmin.yearly')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.license_expiry')) ?></label>
                    <input type="date" name="license_expires_at" id="f_license_expires_at" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <!-- Property Admin Account Section (Create & Edit) -->
            <div id="adminAccountSection" class="rounded-xl bg-indigo-50/70 border border-indigo-200 p-4 space-y-3">
                <div class="flex items-start gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fa-solid fa-user-shield text-xs"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-indigo-950"><?= esc(lang('SuperAdmin.admin_account_sec')) ?></div>
                        <div id="adminAccountHint" class="text-[11px] text-indigo-800/80"><?= esc(lang('SuperAdmin.admin_account_hint')) ?></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-indigo-950 mb-1"><?= esc(lang('SuperAdmin.admin_full_name')) ?> *</label>
                        <input type="text" name="admin_full_name" id="f_admin_full_name" required placeholder="Budi Santoso"
                               class="w-full px-3 py-2 rounded-lg border border-indigo-200 bg-white">
                    </div>
                    <div>
                        <label class="block font-bold text-indigo-950 mb-1"><?= esc(lang('SuperAdmin.admin_role')) ?></label>
                        <select name="admin_role_id" id="f_admin_role_id" class="w-full px-3 py-2 rounded-lg border border-indigo-200 bg-white">
                            <?php foreach ($property_roles as $pr): ?>
                                <option value="<?= (int) $pr['id'] ?>" <?= ($pr['role_key'] ?? '') === 'manager' ? 'selected' : '' ?>>
                                    <?= esc($pr['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-indigo-950 mb-1"><?= esc(lang('SuperAdmin.admin_username')) ?> *</label>
                        <input type="text" name="admin_username" id="f_admin_username" required placeholder="admin_bali06"
                               class="w-full px-3 py-2 rounded-lg border border-indigo-200 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-indigo-950 mb-1"><?= esc(lang('SuperAdmin.admin_email')) ?> *</label>
                        <input type="email" name="admin_email" id="f_admin_email" required placeholder="admin@hotel.com"
                               class="w-full px-3 py-2 rounded-lg border border-indigo-200 bg-white">
                    </div>
                    <div>
                        <label class="block font-bold text-indigo-950 mb-1"><?= esc(lang('SuperAdmin.admin_password')) ?> <span id="adminPwdReqStar">*</span></label>
                        <input type="password" name="admin_password" id="f_admin_password" required minlength="6" placeholder="Min. 6 char"
                               class="w-full px-3 py-2 rounded-lg border border-indigo-200 bg-white">
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(lang('SuperAdmin.address_notes')) ?></label>
                <input type="text" name="address" id="f_address" placeholder="Address" class="w-full px-3 py-2 rounded-lg border border-slate-200 mb-2">
                <input type="text" name="notes" id="f_notes" placeholder="Notes (optional)" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closePropertyModal()" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50"><?= esc(lang('SuperAdmin.cancel')) ?></button>
                <button type="submit" id="propSubmitBtn" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold"><?= esc(lang('SuperAdmin.save_property')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const modal = document.getElementById('propertyModal');
    const form  = document.getElementById('propertyForm');
    const adminSection = document.getElementById('adminAccountSection');
    const adminInputs  = ['f_admin_full_name', 'f_admin_username', 'f_admin_email', 'f_admin_password'];

    function openPropertyModal() {
        document.getElementById('propModalTitle').textContent = <?= json_encode(lang('SuperAdmin.modal_add_property')) ?>;
        document.getElementById('propSubmitBtn').textContent  = <?= json_encode(lang('SuperAdmin.save_property')) ?>;
        document.getElementById('adminAccountHint').textContent = <?= json_encode(lang('SuperAdmin.admin_account_hint')) ?>;
        document.getElementById('adminPwdReqStar').classList.remove('hidden');
        form.action = '<?= base_url('properties/store') ?>';
        form.reset();
        document.getElementById('f_property_code').readOnly = false;
        adminSection.classList.remove('hidden');
        adminInputs.forEach(id => { document.getElementById(id).required = true; });
        document.getElementById('f_admin_password').placeholder = 'Min. 6 char';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function editProperty(t) {
        document.getElementById('propModalTitle').textContent = <?= json_encode(lang('SuperAdmin.modal_edit_property')) ?> + ': ' + t.name;
        document.getElementById('propSubmitBtn').textContent  = <?= json_encode(lang('SuperAdmin.save_changes')) ?>;
        document.getElementById('adminAccountHint').textContent = <?= json_encode(lang('SuperAdmin.admin_account_edit_hint')) ?>;
        form.action = '<?= base_url('properties/update/') ?>' + t.id;
        document.getElementById('f_property_code').value = t.property_code || '';
        document.getElementById('f_property_code').readOnly = true;
        document.getElementById('f_name').value = t.name || '';
        document.getElementById('f_property_type').value = t.property_type || 'HOTEL';
        document.getElementById('f_star_rating').value = t.star_rating || 4;
        document.getElementById('f_branch_count').value = t.branch_count || 1;
        document.getElementById('f_total_rooms').value = t.total_rooms || 1;
        document.getElementById('f_base_rate').value = t.base_rate || 0;
        document.getElementById('f_city').value = t.city || '';
        document.getElementById('f_province').value = t.province || '';
        document.getElementById('f_pic_name').value = t.pic_name || '';
        document.getElementById('f_email').value = t.email || '';
        document.getElementById('f_phone').value = t.phone || '';
        document.getElementById('f_plan_id').value = t.plan_id || 2;
        document.getElementById('f_billing_cycle').value = t.billing_cycle || 'MONTHLY';
        document.getElementById('f_license_expires_at').value = t.license_expires_at || '';
        document.getElementById('f_address').value = t.address || '';
        document.getElementById('f_notes').value = t.notes || '';

        // Populate Property Admin account fields (editable on Edit!)
        adminSection.classList.remove('hidden');
        document.getElementById('f_admin_full_name').value = t.admin_full_name || t.pic_name || '';
        document.getElementById('f_admin_username').value  = t.admin_username || '';
        document.getElementById('f_admin_email').value     = t.admin_email || t.email || '';
        document.getElementById('f_admin_role_id').value   = t.admin_role_id || 2;
        document.getElementById('f_admin_password').value  = '';

        const hasExistingAdmin = !!(t.admin_user_id && t.admin_username);
        document.getElementById('f_admin_full_name').required = true;
        document.getElementById('f_admin_username').required  = true;
        document.getElementById('f_admin_email').required     = true;
        document.getElementById('f_admin_password').required  = !hasExistingAdmin;
        document.getElementById('f_admin_password').placeholder = hasExistingAdmin
            ? <?= json_encode(lang('SuperAdmin.admin_pwd_keep_ph')) ?>
            : 'Min. 6 char';
        document.getElementById('adminPwdReqStar').classList.toggle('hidden', hasExistingAdmin);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closePropertyModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
<?= $this->endSection() ?>
