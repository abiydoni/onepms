<?php

namespace App\Controllers;

class ModulePageController extends BaseController
{
    /**
     * Render halaman standar untuk menu item yang belum memiliki controller khusus.
     * Mencari metadata menu berdasarkan route aktif dari pms_menu_items.
     */
    public function show()
    {
        $uri      = $this->request->getUri()->getPath();
        $cleanUri = trim(str_replace('index.php', '', $uri), '/');
        $locale   = $this->request->getLocale();
        $nameCol  = $locale === 'id' ? 'name_id' : 'name_en';

        $db   = \Config\Database::connect();
        $item = $db->table('pms_menu_items mi')
                   ->select("
                       mi.item_key, mi.name_id, mi.name_en, mi.icon, mi.route,
                       sm.name_id as sub_name_id, sm.name_en as sub_name_en, sm.icon as sub_icon,
                       m.name_id as mod_name_id, m.name_en as mod_name_en, m.icon as mod_icon
                   ")
                   ->join('pms_sub_menus sm', 'sm.id = mi.sub_menu_id')
                   ->join('pms_modules m', 'm.id = sm.module_id')
                   ->where('mi.deleted_at', null)
                   ->groupStart()
                       ->where('mi.route', $cleanUri)
                       ->orLike('mi.route', $cleanUri . '?', 'after')
                   ->groupEnd()
                   ->get()->getRowArray();

        if (! $item) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Halaman '{$cleanUri}' tidak ditemukan.");
        }

        $title   = $item[$nameCol] ?: $item['name_en'];
        $subName = $item['sub_' . $nameCol] ?: $item['sub_name_en'];
        $modName = $item['mod_' . $nameCol] ?: $item['mod_name_en'];

        return view('common/module_placeholder', array_merge($this->viewData, [
            'pageTitle'  => $title,
            'moduleName' => $modName,
            'subName'    => $subName,
            'icon'       => $item['icon'] ?: 'cil-puzzle',
            'route'      => $cleanUri,
        ]));
    }
}
