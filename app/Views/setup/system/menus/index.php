<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= ld('App.menu_manager') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-sitemap mr-2"></i> <?= ld('App.menu_manager') ?><?= $this->endSection() ?>
<?= $this->section('header_actions') ?>
<button type="button" onclick="openModal('modal-add-module')" class="bg-pms-primary px-4 py-2 rounded-xl text-xs font-bold text-white hover:opacity-90 flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.add_module') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if(session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold">
    <i class="cil-check-circle mr-1"></i><?= esc(session('success')) ?>
</div>
<?php endif; ?>
<?php if(session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold">
    <i class="cil-warning mr-1"></i><?= esc(session('error')) ?>
</div>
<?php endif; ?>

<div class="space-y-3">
<?php foreach($modules as $mod): ?>
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="flex items-center gap-3 px-5 py-3 bg-slate-800 text-white">
        <?= pms_render_icon($mod['icon'], 'w-5 h-5', 'text-lg') ?>
        <span class="font-bold text-sm"><?= esc($mod['name_id'] ?: $mod['name_en']) ?></span>
        <code class="text-[10px] text-slate-400"><?= esc($mod['module_key']) ?></code>
        <?php if(!$mod['is_active']): ?><span class="bg-rose-500 text-white text-[9px] font-bold px-2 py-0.5 rounded-full">OFF</span><?php endif; ?>
        <div class="ml-auto flex gap-1.5">
            <button type="button" onclick="openAddSub(<?= (int)$mod['id'] ?>, '<?= esc($mod['name_en'], 'js') ?>')" class="px-2.5 py-1 bg-white/15 hover:bg-white/25 text-white text-[10px] font-bold rounded-lg">
                <i class="cil-plus"></i> Sub-menu
            </button>
            <button type="button" onclick='openEditModule(<?= htmlspecialchars(json_encode($mod), ENT_QUOTES, "UTF-8") ?>)' class="p-1.5 bg-white/15 hover:bg-amber-400 rounded-lg">
                <i class="cil-pencil text-xs"></i>
            </button>
            <form method="post" action="<?= base_url('setup/system/menus/module/delete/'.$mod['id']) ?>"
                  onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Module?', html: 'Module <b><?= esc($mod['name_en'], 'js') ?></b> beserta sub-menu di dalamnya akan dihapus.', danger: true })">
                <?= csrf_field() ?>
                <button type="submit" class="p-1.5 bg-white/15 hover:bg-rose-500 rounded-lg"><i class="cil-trash text-xs"></i></button>
            </form>
        </div>
    </div>

    <?php foreach($mod['sub_menus'] as $sub): ?>
    <div class="border-b border-slate-100 last:border-0">
        <div class="flex items-center gap-3 px-5 py-2.5 bg-slate-50">
            <div class="w-1 h-4 rounded-full bg-blue-400 ml-3 flex-shrink-0"></div>
            <div class="w-7 h-7 rounded-lg bg-<?= esc($sub['color']) ?>-100 text-<?= esc($sub['color']) ?>-600 flex items-center justify-center text-sm flex-shrink-0">
                <?= pms_render_icon($sub['icon'], 'w-5 h-5', '') ?>
            </div>
            <span class="text-xs font-bold text-slate-700"><?= esc($sub['name_id'] ?: $sub['name_en']) ?></span>
            <code class="text-[10px] text-slate-400"><?= esc($sub['sub_key']) ?></code>
            <?php if(!$sub['is_active']): ?><span class="bg-rose-100 text-rose-600 text-[9px] font-bold px-1.5 py-0.5 rounded">OFF</span><?php endif; ?>
            <div class="ml-auto flex gap-1.5 items-center">
                <button type="button" onclick="openAddItem(<?= (int)$sub['id'] ?>, '<?= esc($sub['name_en'], 'js') ?>')" class="px-2 py-1 bg-blue-100 text-blue-700 text-[10px] font-bold rounded-lg hover:bg-blue-200">
                    <i class="cil-plus"></i> Item
                </button>
                <button type="button" onclick='openEditSub(<?= htmlspecialchars(json_encode($sub), ENT_QUOTES, "UTF-8") ?>)' class="p-1.5 bg-slate-200 text-slate-600 hover:bg-amber-100 hover:text-amber-700 rounded-lg">
                    <i class="cil-pencil text-xs"></i>
                </button>
                <form method="post" action="<?= base_url('setup/system/menus/submenu/delete/'.$sub['id']) ?>"
                      onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Sub-menu?', html: 'Sub-menu <b><?= esc($sub['name_en'], 'js') ?></b> akan dihapus.', danger: true })">
                    <?= csrf_field() ?>
                    <button type="submit" class="p-1.5 bg-slate-200 text-slate-600 hover:bg-rose-100 hover:text-rose-600 rounded-lg"><i class="cil-trash text-xs"></i></button>
                </form>
            </div>
        </div>
        <?php foreach($sub['items'] as $item): ?>
        <div class="flex items-center gap-3 px-5 py-2 hover:bg-slate-50">
            <div class="w-px h-4 bg-slate-200 ml-12 flex-shrink-0"></div>
            <?= pms_render_icon($item['icon'], 'w-4 h-4', 'text-slate-400 text-xs flex-shrink-0') ?>
            <span class="text-xs text-slate-700 flex-1"><?= esc($item['name_id'] ?: $item['name_en']) ?></span>
            <code class="text-[10px] text-slate-400"><?= esc($item['item_key']) ?></code>
            <?php if($item['route']): ?><code class="text-[10px] text-blue-500"><?= esc($item['route']) ?></code><?php endif; ?>
            <?php if(!$item['is_active']): ?><span class="bg-rose-100 text-rose-600 text-[9px] font-bold px-1.5 py-0.5 rounded">OFF</span><?php endif; ?>
            <div class="flex gap-1">
                <button type="button" onclick='openEditItem(<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)' class="p-1 bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700 rounded-lg"><i class="cil-pencil text-xs"></i></button>
                <form method="post" action="<?= base_url('setup/system/menus/item/delete/'.$item['id']) ?>"
                      onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Menu Item?', html: 'Menu <b><?= esc($item['name_en'], 'js') ?></b> akan dihapus.', danger: true })">
                    <?= csrf_field() ?>
                    <button type="submit" class="p-1 bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-600 rounded-lg"><i class="cil-trash text-xs"></i></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<?php $colorOptions = ['blue','emerald','orange','purple','rose','slate','amber','cyan','yellow']; ?>

<!-- Add Module -->
<div id="modal-add-module" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i>Tambah Module</h3>
        <button type="button" onclick="closeModal('modal-add-module')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form method="post" action="<?= base_url('setup/system/menus/module/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <div><label class="block font-bold text-slate-600 mb-1">Module Key*</label><input type="text" name="module_key" required placeholder="my_module" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-menu" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="99" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="w-full px-2 py-1.5 border border-slate-200 rounded-xl bg-white text-[11px]">
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-add-module')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>

<!-- Edit Module -->
<div id="modal-edit-module" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i>Edit Module</h3>
        <button type="button" onclick="closeModal('modal-edit-module')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form id="form-edit-module" method="post" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <div><label class="block font-bold text-slate-600 mb-1">Module Key*</label><input id="em-key" type="text" name="module_key" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input id="em-nid" type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input id="em-nen" type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input id="em-icon" type="text" name="icon" oninput="previewMenuIcon('em-icon','em-preview')" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input id="em-sort" type="number" name="sort_order" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
            <div id="em-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center flex-shrink-0"></div>
            <div class="flex-1 min-w-0">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
                <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="previewMenuUpload(this,'em-preview')" class="w-full text-[11px]">
            </div>
        </div>
        <label class="flex items-center gap-2 font-bold text-slate-600 cursor-pointer">
            <input id="em-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> Aktif
        </label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-edit-module')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>

<!-- Add Sub-menu -->
<div id="modal-add-sub" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i>Tambah Sub-menu ke <span id="as-module-name" class="text-pms-primary"></span></h3>
        <button type="button" onclick="closeModal('modal-add-sub')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form method="post" action="<?= base_url('setup/system/menus/submenu/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="module_id" id="as-module-id">
        <div><label class="block font-bold text-slate-600 mb-1">Sub Key*</label><input type="text" name="sub_key" required placeholder="my_submenu" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-menu" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.color') ?></label>
                <select name="color" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach($colorOptions as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="w-full px-2 py-1.5 border border-slate-200 rounded-xl bg-white text-[11px]">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1">Route</label><input type="text" name="route" placeholder="/path" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="99" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-add-sub')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>

<!-- Edit Sub-menu -->
<div id="modal-edit-sub" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i>Edit Sub-menu</h3>
        <button type="button" onclick="closeModal('modal-edit-sub')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form id="form-edit-sub" method="post" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <div><label class="block font-bold text-slate-600 mb-1">Sub Key*</label><input id="es-key" type="text" name="sub_key" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input id="es-nid" type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input id="es-nen" type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input id="es-icon" type="text" name="icon" oninput="previewMenuIcon('es-icon','es-preview')" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.color') ?></label>
                <select id="es-color" name="color" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach($colorOptions as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
            <div id="es-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center flex-shrink-0"></div>
            <div class="flex-1 min-w-0">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
                <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="previewMenuUpload(this,'es-preview')" class="w-full text-[11px]">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1">Route</label><input id="es-route" type="text" name="route" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input id="es-sort" type="number" name="sort_order" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <label class="flex items-center gap-2 font-bold text-slate-600 cursor-pointer">
            <input id="es-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> Aktif
        </label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-edit-sub')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>

<!-- Add Item -->
<div id="modal-add-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-plus mr-1"></i>Tambah Item ke <span id="ai-sub-name" class="text-pms-primary"></span></h3>
        <button type="button" onclick="closeModal('modal-add-item')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form method="post" action="<?= base_url('setup/system/menus/item/store') ?>" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="sub_menu_id" id="ai-sub-id">
        <div><label class="block font-bold text-slate-600 mb-1">Item Key*</label><input type="text" name="item_key" required placeholder="my_item" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input type="text" name="icon" placeholder="cil-circle" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input type="number" name="sort_order" value="99" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
            <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" class="w-full px-2 py-1.5 border border-slate-200 rounded-xl bg-white text-[11px]">
        </div>
        <div><label class="block font-bold text-slate-600 mb-1">Route (CI4 path)</label><input type="text" name="route" placeholder="setup/users/list" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-add-item')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>

<!-- Edit Item -->
<div id="modal-edit-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <h3 class="font-bold text-sm text-slate-800"><i class="cil-pencil mr-1"></i>Edit Menu Item</h3>
        <button type="button" onclick="closeModal('modal-edit-item')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
    </div>
    <form id="form-edit-item" method="post" enctype="multipart/form-data" class="p-5 space-y-3 text-xs">
        <?= csrf_field() ?>
        <div><label class="block font-bold text-slate-600 mb-1">Item Key*</label><input id="ei-key" type="text" name="item_key" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_id') ?>*</label><input id="ei-nid" type="text" name="name_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.name_en') ?>*</label><input id="ei-nen" type="text" name="name_en" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.icon_css_or_path') ?></label><input id="ei-icon" type="text" name="icon" oninput="previewMenuIcon('ei-icon','ei-preview')" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
            <div><label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label><input id="ei-sort" type="number" name="sort_order" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        </div>
        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
            <div id="ei-preview" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center flex-shrink-0"></div>
            <div class="flex-1 min-w-0">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.upload_icon_image') ?></label>
                <input type="file" name="icon_file" accept=".png,.svg,.webp,.jpg,.jpeg,.gif,.ico" onchange="previewMenuUpload(this,'ei-preview')" class="w-full text-[11px]">
            </div>
        </div>
        <div><label class="block font-bold text-slate-600 mb-1">Route</label><input id="ei-route" type="text" name="route" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></div>
        <label class="flex items-center gap-2 font-bold text-slate-600 cursor-pointer">
            <input id="ei-active" type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-500"> Aktif
        </label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeModal('modal-edit-item')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600"><?= ld('App.cancel') ?></button>
            <button type="submit" class="px-5 py-2 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.save') ?></button>
        </div>
    </form>
</div></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openModal(id)  { pmsOpenModal(id); }
function closeModal(id) { pmsCloseModal(id); }

function previewMenuIcon(inputId, previewId) {
    const val = document.getElementById(inputId)?.value || '';
    const box = document.getElementById(previewId);
    if (!box) return;
    box.innerHTML = typeof pmsRenderIcon === 'function' ? pmsRenderIcon(val, 'w-7 h-7', 'text-xl text-slate-600') : `<i class="${val} text-xl"></i>`;
}
function previewMenuUpload(fileInput, previewId) {
    const box = document.getElementById(previewId);
    if (!box || !fileInput.files || !fileInput.files[0]) return;
    const url = URL.createObjectURL(fileInput.files[0]);
    box.innerHTML = `<img src="${url}" alt="preview" class="w-7 h-7 object-contain">`;
}

function openEditModule(mod) {
    const form = document.getElementById('form-edit-module');
    form.reset();
    form.action = `<?= base_url('setup/system/menus/module/update') ?>/${mod.id}`;
    document.getElementById('em-key').value      = mod.module_key;
    document.getElementById('em-nid').value      = mod.name_id;
    document.getElementById('em-nen').value      = mod.name_en;
    document.getElementById('em-icon').value     = mod.icon || '';
    document.getElementById('em-sort').value     = mod.sort_order || 1;
    document.getElementById('em-active').checked = parseInt(mod.is_active) === 1;
    previewMenuIcon('em-icon', 'em-preview');
    openModal('modal-edit-module');
}
function openAddSub(modId, modName) {
    document.getElementById('as-module-id').value         = modId;
    document.getElementById('as-module-name').textContent = modName;
    openModal('modal-add-sub');
}
function openEditSub(sub) {
    const form = document.getElementById('form-edit-sub');
    form.reset();
    form.action = `<?= base_url('setup/system/menus/submenu/update') ?>/${sub.id}`;
    document.getElementById('es-key').value      = sub.sub_key;
    document.getElementById('es-nid').value      = sub.name_id;
    document.getElementById('es-nen').value      = sub.name_en;
    document.getElementById('es-icon').value     = sub.icon || '';
    document.getElementById('es-color').value    = sub.color;
    document.getElementById('es-route').value    = sub.route ?? '';
    document.getElementById('es-sort').value     = sub.sort_order || 1;
    document.getElementById('es-active').checked = parseInt(sub.is_active) === 1;
    previewMenuIcon('es-icon', 'es-preview');
    openModal('modal-edit-sub');
}
function openAddItem(subId, subName) {
    document.getElementById('ai-sub-id').value          = subId;
    document.getElementById('ai-sub-name').textContent  = subName;
    openModal('modal-add-item');
}
function openEditItem(item) {
    const form = document.getElementById('form-edit-item');
    form.reset();
    form.action = `<?= base_url('setup/system/menus/item/update') ?>/${item.id}`;
    document.getElementById('ei-key').value      = item.item_key;
    document.getElementById('ei-nid').value      = item.name_id;
    document.getElementById('ei-nen').value      = item.name_en;
    document.getElementById('ei-icon').value     = item.icon || '';
    document.getElementById('ei-route').value    = item.route ?? '';
    document.getElementById('ei-sort').value     = item.sort_order || 1;
    document.getElementById('ei-active').checked = parseInt(item.is_active) === 1;
    previewMenuIcon('ei-icon', 'ei-preview');
    openModal('modal-edit-item');
}
document.querySelectorAll('[id^="modal-"]').forEach(m => {
    m.addEventListener('click', e => { if(e.target===m) closeModal(m.id); });
});
</script>
<?= $this->endSection() ?>
