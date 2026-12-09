<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\PmsModuleModel;
use App\Models\PmsSubMenuModel;
use App\Models\PmsMenuItemModel;

class MenuController extends BaseController
{
    protected PmsModuleModel   $moduleModel;
    protected PmsSubMenuModel  $subMenuModel;
    protected PmsMenuItemModel $itemModel;

    public function __construct()
    {
        $this->moduleModel  = new PmsModuleModel();
        $this->subMenuModel = new PmsSubMenuModel();
        $this->itemModel    = new PmsMenuItemModel();
    }

    /** GET /setup/system/menus — Tree view semua menu */
    public function index(): string
    {
        $modules = $this->moduleModel->withDeleted(false)->orderBy('sort_order')->findAll();
        foreach ($modules as &$mod) {
            $subs = $this->subMenuModel->where('module_id', $mod['id'])->orderBy('sort_order')->findAll();
            foreach ($subs as &$sub) {
                $sub['items'] = $this->itemModel->where('sub_menu_id', $sub['id'])->orderBy('sort_order')->findAll();
            }
            $mod['sub_menus'] = $subs;
        }

        return view('setup/system/menus/index', array_merge($this->viewData, ['modules' => $modules]));
    }

    // ----------------------------- MODULE ----------------------------

    public function storeModule()
    {
        if (! $this->validate(['module_key' => 'required', 'name_id' => 'required', 'name_en' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $icon = $this->resolveIconInput('cil-menu');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->moduleModel->insert([
            'module_key' => trim((string) $this->request->getPost('module_key')),
            'name_id'    => trim((string) $this->request->getPost('name_id')),
            'name_en'    => trim((string) $this->request->getPost('name_en')),
            'icon'       => $icon,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => 1,
            'created_by' => session('pms_user_id'),
            'updated_by' => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Module ditambahkan.');
    }

    public function updateModule(int $id)
    {
        $existing = $this->moduleModel->find($id);
        $icon     = $this->resolveIconInput($existing['icon'] ?? 'cil-menu');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->moduleModel->update($id, [
            'module_key' => trim((string) $this->request->getPost('module_key')),
            'name_id'    => trim((string) $this->request->getPost('name_id')),
            'name_en'    => trim((string) $this->request->getPost('name_en')),
            'icon'       => $icon,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => (int) $this->request->getPost('is_active'),
            'updated_by' => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Module diperbarui.');
    }

    public function deleteModule(int $id)
    {
        $this->moduleModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->moduleModel->delete($id);
        return $this->backToMenuManager('Module dihapus.');
    }

    // ---------------------------- SUB MENU --------------------------

    public function storeSubMenu()
    {
        if (! $this->validate(['module_id' => 'required', 'sub_key' => 'required', 'name_id' => 'required', 'name_en' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $icon = $this->resolveIconInput('cil-menu');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->subMenuModel->insert([
            'module_id'  => (int) $this->request->getPost('module_id'),
            'sub_key'    => trim((string) $this->request->getPost('sub_key')),
            'name_id'    => trim((string) $this->request->getPost('name_id')),
            'name_en'    => trim((string) $this->request->getPost('name_en')),
            'icon'       => $icon,
            'color'      => $this->request->getPost('color') ?: 'blue',
            'route'      => trim((string) $this->request->getPost('route')) ?: null,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => 1,
            'created_by' => session('pms_user_id'),
            'updated_by' => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Sub-menu ditambahkan.');
    }

    public function updateSubMenu(int $id)
    {
        $existing = $this->subMenuModel->find($id);
        $icon     = $this->resolveIconInput($existing['icon'] ?? 'cil-menu');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->subMenuModel->update($id, [
            'sub_key'    => trim((string) $this->request->getPost('sub_key')),
            'name_id'    => trim((string) $this->request->getPost('name_id')),
            'name_en'    => trim((string) $this->request->getPost('name_en')),
            'icon'       => $icon,
            'color'      => $this->request->getPost('color') ?: 'blue',
            'route'      => trim((string) $this->request->getPost('route')) ?: null,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => (int) $this->request->getPost('is_active'),
            'updated_by' => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Sub-menu diperbarui.');
    }

    public function deleteSubMenu(int $id)
    {
        $this->subMenuModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->subMenuModel->delete($id);
        return $this->backToMenuManager('Sub-menu dihapus.');
    }

    // ---------------------------- MENU ITEM -------------------------

    public function storeItem()
    {
        if (! $this->validate(['sub_menu_id' => 'required', 'item_key' => 'required', 'name_id' => 'required', 'name_en' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $icon = $this->resolveIconInput('cil-circle');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->itemModel->insert([
            'sub_menu_id' => (int) $this->request->getPost('sub_menu_id'),
            'item_key'    => trim((string) $this->request->getPost('item_key')),
            'name_id'     => trim((string) $this->request->getPost('name_id')),
            'name_en'     => trim((string) $this->request->getPost('name_en')),
            'icon'        => $icon,
            'route'       => trim((string) $this->request->getPost('route')) ?: null,
            'sort_order'  => (int) $this->request->getPost('sort_order'),
            'is_active'   => 1,
            'created_by'  => session('pms_user_id'),
            'updated_by'  => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Menu item ditambahkan.');
    }

    public function updateItem(int $id)
    {
        $existing = $this->itemModel->find($id);
        $icon     = $this->resolveIconInput($existing['icon'] ?? 'cil-circle');
        if ($icon === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar ikon harus PNG, SVG, WebP, JPG, GIF, atau ICO (maks. 1MB).');
        }

        $this->itemModel->update($id, [
            'item_key'   => trim((string) $this->request->getPost('item_key')),
            'name_id'    => trim((string) $this->request->getPost('name_id')),
            'name_en'    => trim((string) $this->request->getPost('name_en')),
            'icon'       => $icon,
            'route'      => trim((string) $this->request->getPost('route')) ?: null,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => (int) $this->request->getPost('is_active'),
            'updated_by' => session('pms_user_id'),
        ]);

        return $this->backToMenuManager('Menu item diperbarui.');
    }

    public function deleteItem(int $id)
    {
        $this->itemModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->itemModel->delete($id);
        return $this->backToMenuManager('Menu item dihapus.');
    }

    // ----------------------------- HELPERS --------------------------

    /**
     * Ambil nilai icon: prioritaskan file upload (icon_file) jika ada,
     * jika tidak ada gunakan teks icon (kelas cil-*, fa-*, atau path gambar).
     *
     * @return string|false
     */
    private function resolveIconInput(string $fallback)
    {
        $file = $this->request->getFile('icon_file');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->hasMoved()) {
                return false;
            }

            if ($file->getSizeByUnit('mb') > 1) {
                return false;
            }

            $ext         = strtolower($file->getClientExtension());
            $allowedExts = ['png', 'svg', 'webp', 'jpg', 'jpeg', 'gif', 'ico'];
            if (! in_array($ext, $allowedExts, true)) {
                return false;
            }

            $mime         = strtolower((string) $file->getMimeType());
            $allowedMimes = [
                'image/png', 'image/svg+xml', 'text/plain', 'text/xml', 'application/xml',
                'image/webp', 'image/jpeg', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon',
            ];
            if (! in_array($mime, $allowedMimes, true)) {
                return false;
            }

            // Basic safety check for SVG uploads
            if ($ext === 'svg') {
                $svgContent = file_get_contents($file->getTempName());
                if ($svgContent === false || stripos($svgContent, '<script') !== false || preg_match('/\bon\w+\s*=/i', $svgContent)) {
                    return false;
                }
            }

            $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'menu-icons';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newName = 'icon_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $file->move($uploadDir, $newName);

            return 'uploads/menu-icons/' . $newName;
        }

        $textIcon = trim((string) $this->request->getPost('icon'));
        return $textIcon !== '' ? $textIcon : $fallback;
    }

    private function backToMenuManager(string $message)
    {
        $referer = (string) $this->request->getServer('HTTP_REFERER');
        if (str_contains($referer, 'setup/system/menus')) {
            return redirect()->to('setup/system/menus')->with('success', $message);
        }

        return redirect()->to('setup/system?tab=menu')->with('success', $message);
    }
}
