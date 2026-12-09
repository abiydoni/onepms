<?php
// Load CodeIgniter
require_once 'app/Config/Paths.php';
$paths = new Config\Paths();
require_once $paths->systemDirectory . '/bootstrap.php';

$db = \Config\Database::connect();

// 1. Find Setup Module
$setupModule = $db->table('pms_modules')->where('module_key', 'setup')->get()->getRowArray();
if (!$setupModule) {
    die("Setup module not found.\n");
}

// 2. Find or Create "System Configuration" Sub Menu
$subKey = 'room_setup';
$subMenu = $db->table('pms_sub_menus')
    ->where('module_id', $setupModule['id'])
    ->where('sub_key', $subKey)
    ->get()->getRowArray();

if (!$subMenu) {
    $db->table('pms_sub_menus')->insert([
        'module_id' => $setupModule['id'],
        'sub_key' => $subKey,
        'name_id' => 'Pengaturan Kamar',
        'name_en' => 'Room Setup',
        'icon' => 'cil-bed',
        'color' => 'blue',
        'sort_order' => 50,
        'is_active' => 1
    ]);
    $subMenuId = $db->insertID();
} else {
    $subMenuId = $subMenu['id'];
}

// 3. Add "Room Types & Pricing" Menu Item
$itemKey = 'room_types_pricing';
$item = $db->table('pms_menu_items')
    ->where('sub_menu_id', $subMenuId)
    ->where('item_key', $itemKey)
    ->get()->getRowArray();

if (!$item) {
    $db->table('pms_menu_items')->insert([
        'sub_menu_id' => $subMenuId,
        'item_key' => $itemKey,
        'name_id' => 'Tipe & Harga Kamar',
        'name_en' => 'Room Types & Pricing',
        'icon' => 'cil-money',
        'route' => 'setup/room/types',
        'sort_order' => 1,
        'is_active' => 1
    ]);
    echo "Menu item 'Room Types & Pricing' added successfully.\n";
} else {
    echo "Menu item 'Room Types & Pricing' already exists.\n";
}
