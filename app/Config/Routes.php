<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('login-as-admin', 'Home::loginAsAdmin');
$routes->get('logout', 'Home::logout');
$routes->post('login/auth', 'LoginController::auth');
$routes->get('login/2fa', 'LoginController::twoFaForm');
$routes->post('login/2fa/verify', 'LoginController::verifyTwoFa');
$routes->get('security/device-pending', 'LoginController::devicePending');
$routes->get('home/setLang/(:segment)', 'Home::setLang/$1');
$routes->get('health', 'HealthController::index');
$routes->get('cron/sa-heartbeat', 'Internal\SuperAdminApiController::cronHeartbeat');

// ---------------------------------------------------------------
// Internal API for Standalone Super Admin Deployment
// (Protected by InternalApiFilter via X-Internal-Api-Key)
// ---------------------------------------------------------------
$routes->group('internal/super-admin', ['filter' => 'internal_api'], function ($routes) {
    $routes->post('auth/login', 'Internal\SuperAdminApiController::authLogin');
    $routes->get('counters', 'Internal\SuperAdminApiController::counters');
    $routes->get('dashboard', 'Internal\SuperAdminApiController::dashboard');

    // Multi-Server Fleet Monitoring, License Sync & Remote Maintenance
    $routes->get('telemetry', 'Internal\SuperAdminApiController::telemetry');
    $routes->post('license/sync', 'Internal\SuperAdminApiController::syncLicense');
    $routes->post('remote/migrate', 'Internal\SuperAdminApiController::remoteMigrate');
    $routes->post('remote/backup', 'Internal\SuperAdminApiController::remoteBackup');

    // Properties / Multi-Tenant Management
    $routes->get('properties', 'Internal\SuperAdminApiController::propertiesIndex');
    $routes->post('properties/store', 'Internal\SuperAdminApiController::propertiesStore');
    $routes->post('properties/update/(:num)', 'Internal\SuperAdminApiController::propertiesUpdate/$1');
    $routes->post('properties/toggle/(:num)', 'Internal\SuperAdminApiController::propertiesToggle/$1');
    $routes->post('properties/delete/(:num)', 'Internal\SuperAdminApiController::propertiesDelete/$1');

    // Subscriptions, Plans, Invoices & Payment Gateways
    $routes->get('subscriptions', 'Internal\SuperAdminApiController::subscriptionsIndex');
    $routes->post('subscriptions/plan/update/(:num)', 'Internal\SuperAdminApiController::subscriptionsUpdatePlan/$1');
    $routes->post('subscriptions/invoice/store', 'Internal\SuperAdminApiController::subscriptionsStoreInvoice');
    $routes->post('subscriptions/invoice/pay/(:num)', 'Internal\SuperAdminApiController::subscriptionsMarkPaid/$1');
    $routes->post('subscriptions/gateway/save/(:num)', 'Internal\SuperAdminApiController::subscriptionsSaveGateway/$1');

    // Tenant Feature Access
    $routes->get('access', 'Internal\SuperAdminApiController::accessIndex');
    $routes->post('access/save', 'Internal\SuperAdminApiController::accessSave');

    // Integrations
    $routes->get('integrations', 'Internal\SuperAdminApiController::integrationsIndex');
    $routes->post('integrations/store', 'Internal\SuperAdminApiController::integrationsStore');
    $routes->post('integrations/sync/(:num)', 'Internal\SuperAdminApiController::integrationsSync/$1');
    $routes->post('integrations/toggle/(:num)', 'Internal\SuperAdminApiController::integrationsToggle/$1');

    // Security & Backups
    $routes->get('security', 'Internal\SuperAdminApiController::securityIndex');
    $routes->post('security/backup/generate', 'Internal\SuperAdminApiController::securityGenerateBackup');
    $routes->get('security/backup/download', 'Internal\SuperAdminApiController::securityDownloadBackup');
    $routes->post('security/backup/delete', 'Internal\SuperAdminApiController::securityDeleteBackup');
});


// ---------------------------------------------------------------
// Dashboard
// ---------------------------------------------------------------
$routes->group('dashboard', function ($routes) {
    $routes->get('hotel-news', 'DashboardController::hotelNews');
    $routes->get('global-event', 'DashboardController::globalEvent');
    $routes->get('policy-update', 'DashboardController::policyUpdate');
    $routes->get('room-statistics', 'Reports\ReportController::roomStatistics');
    $routes->get('revenue-stats', 'DashboardController::revenueStats');
    $routes->get('occupancy-rate', 'DashboardController::occupancyRate');
    $routes->get('daily-chart', 'DashboardController::dailyChart');
    $routes->get('monthly-trend', 'DashboardController::monthlyTrend');
    $routes->get('kpi-summary', 'DashboardController::kpiSummary');
    $routes->get('revenue-target', 'DashboardController::revenueTarget');
    $routes->get('department-score', 'DashboardController::departmentScore');
    $routes->get('today-events', 'DashboardController::todayEvents');
    $routes->get('vip-arrivals', 'DashboardController::vipArrivals');
    $routes->get('meeting-schedule', 'DashboardController::meetingSchedule');
});

// ---------------------------------------------------------------
// Accounting
// ---------------------------------------------------------------
$routes->group('accounting', function ($routes) {
    $routes->get('audit', 'Accounting\AuditController::index');
    $routes->post('audit/run', 'Accounting\AuditController::runAudit');
    
    $routes->get('folio',       'Accounting\FolioController::index');
    $routes->get('inventory',   'Accounting\InventoryController::index');
    $routes->get('ar',          'Accounting\ARController::index');
    $routes->get('ap',          'Accounting\APController::index');
    $routes->get('cashier',     'Accounting\CashierController::index');
    $routes->get('income-audit','Accounting\IncomeAuditController::index');
    $routes->get('gl',          'Accounting\GLController::index');

    // Master COA Detail & USALI Account Groups
    $routes->get('coa-list',                     'Accounting\CoaController::index');
    $routes->post('coa-list/store',              'Accounting\CoaController::store');
    $routes->post('coa-list/update/(:num)',      'Accounting\CoaController::update/$1');
    $routes->post('coa-list/toggle/(:num)',      'Accounting\CoaController::toggle/$1');
    $routes->post('coa-list/delete/(:num)',      'Accounting\CoaController::delete/$1');
    $routes->post('coa-list/seed-usali',         'Accounting\CoaController::seedUsali');
    $routes->get('coa-list/export',              'Accounting\CoaController::exportCsv');

    $routes->get('coa-groups',                   'Accounting\CoaController::groups');
    $routes->post('coa-groups/store',            'Accounting\CoaController::storeGroup');
    $routes->post('coa-groups/update/(:num)',    'Accounting\CoaController::updateGroup/$1');
    $routes->post('coa-groups/toggle/(:num)',    'Accounting\CoaController::toggleGroup/$1');
    $routes->post('coa-groups/delete/(:num)',    'Accounting\CoaController::deleteGroup/$1');
});

// ---------------------------------------------------------------
// Setup → Users
// ---------------------------------------------------------------
$routes->group('setup/users', function ($routes) {
    // User List (pms_users)
    $routes->get('list',              'Setup\UserController::index');
    $routes->get('list/create',       'Setup\UserController::create');
    $routes->post('list/store',       'Setup\UserController::store');
    $routes->get('list/edit/(:num)',  'Setup\UserController::edit/$1');
    $routes->post('list/update/(:num)','Setup\UserController::update/$1');
    $routes->post('list/delete/(:num)','Setup\UserController::delete/$1');
    $routes->post('list/toggle/(:num)','Setup\UserController::toggle/$1');

    // User Roles (assign roles to users)
    $routes->get('roles',             'Setup\UserRoleController::index');
    $routes->get('roles/(:num)',      'Setup\UserRoleController::show/$1');
    $routes->post('roles/assign',     'Setup\UserRoleController::assign');
    $routes->post('roles/revoke',     'Setup\UserRoleController::revoke');

    // Permissions & Roles (pms_roles + permission matrix)
    $routes->get('permissions',                     'Setup\PermissionController::index');
    $routes->post('permissions/store-role',         'Setup\PermissionController::storeRole');
    $routes->post('permissions/update-role/(:num)', 'Setup\PermissionController::updateRole/$1');
    $routes->post('permissions/delete-role/(:num)', 'Setup\PermissionController::deleteRole/$1');
    $routes->get('permissions/show',                'Setup\PermissionController::showDefault');
    $routes->get('permissions/show/(:num)',         'Setup\PermissionController::show/$1');
    $routes->post('permissions/apply-default/(:num)', 'Setup\PermissionController::applyDefault/$1');
    $routes->post('permissions/sync',               'Setup\PermissionController::sync');
});

// ---------------------------------------------------------------
// Setup → System
// ---------------------------------------------------------------
$routes->group('setup/system', function ($routes) {

    // Menu Manager (modules, sub-menus, items)
    $routes->get('menus',               'Setup\MenuController::index');
    $routes->post('menus/module/store', 'Setup\MenuController::storeModule');
    $routes->post('menus/module/update/(:num)', 'Setup\MenuController::updateModule/$1');
    $routes->post('menus/module/delete/(:num)', 'Setup\MenuController::deleteModule/$1');
    $routes->post('menus/submenu/store', 'Setup\MenuController::storeSubMenu');
    $routes->post('menus/submenu/update/(:num)', 'Setup\MenuController::updateSubMenu/$1');
    $routes->post('menus/submenu/delete/(:num)', 'Setup\MenuController::deleteSubMenu/$1');
    $routes->post('menus/item/store',   'Setup\MenuController::storeItem');
    $routes->post('menus/item/update/(:num)', 'Setup\MenuController::updateItem/$1');
    $routes->post('menus/item/delete/(:num)', 'Setup\MenuController::deleteItem/$1');

    // Logs
    $routes->post('logs/clear', 'Setup\LogController::clear');

    // Backup & Database Maintenance
    $routes->post('backup/generate',  'Setup\BackupController::generate');
    $routes->get('backup/download',   'Setup\BackupController::download');
    $routes->post('backup/restore',   'Setup\BackupController::restore');
    $routes->post('backup/delete',    'Setup\BackupController::delete');
    $routes->post('database/migrate', 'Setup\SystemController::runMigrations');
    $routes->post('database/seed', 'Setup\SystemController::runSeeds');
});

// Setup → Security, Device Whitelist, IP Whitelist & 2FA
$routes->group('setup/security', function ($routes) {
    $routes->get('/',                       'Setup\SecurityController::index');
    $routes->post('device/approve/(:num)',  'Setup\SecurityController::approveDevice/$1');
    $routes->post('device/block/(:num)',    'Setup\SecurityController::blockDevice/$1');
    $routes->post('device/rename/(:num)',   'Setup\SecurityController::renameDevice/$1');
    $routes->post('device/delete/(:num)',   'Setup\SecurityController::deleteDevice/$1');
    $routes->post('ip/store',               'Setup\SecurityController::storeIp');
    $routes->post('ip/toggle/(:num)',       'Setup\SecurityController::toggleIp/$1');
    $routes->post('ip/delete/(:num)',       'Setup\SecurityController::deleteIp/$1');
    $routes->post('policy/save',            'Setup\SecurityController::savePolicy');
    $routes->post('2fa/enable',             'Setup\SecurityController::enable2fa');
    $routes->post('2fa/disable',            'Setup\SecurityController::disable2fa');
});// ---------------------------------------------------------------
// Front Office
// ---------------------------------------------------------------
$routes->group('front-office', function ($routes) {
    $routes->get('guest',                         'FrontOffice\GuestController::index');
    $routes->post('guest/store',                  'FrontOffice\GuestController::store');
    $routes->post('guest/update/(:num)',          'FrontOffice\GuestController::update/$1');
    $routes->post('guest/toggle-blacklist/(:num)','FrontOffice\GuestController::toggleBlacklist/$1');
    $routes->post('guest/delete/(:num)',          'FrontOffice\GuestController::delete/$1');
    $routes->get('reservation', 'FrontOffice\ReservationController::index');
    $routes->get('room-inventory', 'FrontOffice\ReservationController::roomInventory');
    $routes->get('seven-days-forecast', 'Reports\ReportController::sevenDaysForecast');
    $routes->get('reservation/create', 'FrontOffice\ReservationController::create');
    $routes->get('reservation/(:num)', 'FrontOffice\ReservationController::show/$1');
    $routes->post('reservation/store', 'FrontOffice\ReservationController::store');
    $routes->get('reservation/available-rooms/(:num)', 'FrontOffice\ReservationController::getAvailableRooms/$1');
    $routes->get('reservation/availability-check',     'FrontOffice\ReservationController::availabilityCheck');
    $routes->post('reservation/assign-room', 'FrontOffice\ReservationController::assignRoom');
    $routes->post('reservation/update-room/(:num)', 'FrontOffice\ReservationController::updateRoom/$1');
    $routes->post('reservation/save-daily-rates/(:num)', 'FrontOffice\ReservationController::saveDailyRates/$1');
    $routes->post('reservation/update-remarks/(:num)', 'FrontOffice\ReservationController::updateRemarks/$1');
    $routes->post('reservation/check-in/(:num)', 'FrontOffice\ReservationController::checkIn/$1');
    $routes->post('reservation/check-out/(:num)', 'FrontOffice\ReservationController::checkOut/$1');
    $routes->post('reservation/cancel/(:num)', 'FrontOffice\ReservationController::cancel/$1');
    $routes->post('reservation/no-show/(:num)', 'FrontOffice\ReservationController::markNoShow/$1');
    $routes->post('reservation/restore/(:num)', 'FrontOffice\ReservationController::restore/$1');
    
    $routes->get('folio',                         'FrontOffice\FolioController::index');
    $routes->get('folio/(:num)',                  'FrontOffice\FolioController::show/$1');
    $routes->get('folio/invoice/(:num)',          'FrontOffice\FolioController::invoice/$1');
    $routes->post('folio/post-charge',            'FrontOffice\FolioController::postCharge');
    $routes->post('folio/post-room-charge/(:num)','FrontOffice\FolioController::postRoomCharge/$1');
    $routes->post('folio/add-payment',            'FrontOffice\FolioController::addPayment');
    $routes->post('folio/refund-deposit',         'FrontOffice\FolioController::refundDeposit');
    $routes->post('folio/rebate-item',            'FrontOffice\FolioController::rebateItem');
    $routes->post('folio/transfer-item',          'FrontOffice\FolioController::transferItem');
    $routes->post('folio/void-item/(:num)',       'FrontOffice\FolioController::voidItem/$1');
    $routes->post('folio/save-notes/(:num)',      'FrontOffice\FolioController::saveNotes/$1');

    // 3-Stage Rebate & Allowance Approval Queue + Printable Voucher
    $routes->get('rebate-approval',                        'FrontOffice\RebateController::index');
    $routes->post('rebate-approval/verify-l1/(:num)',      'FrontOffice\RebateController::verifyL1/$1');
    $routes->post('rebate-approval/approve-final/(:num)',  'FrontOffice\RebateController::approveFinal/$1');
    $routes->post('rebate-approval/reject/(:num)',         'FrontOffice\RebateController::reject/$1');
    $routes->get('rebate-approval/voucher/(:num)',         'FrontOffice\RebateController::voucher/$1');
    $routes->post('rebate-approval/reasons/store',         'FrontOffice\RebateController::storeReason');
    $routes->post('rebate-approval/reasons/delete/(:num)', 'FrontOffice\RebateController::deleteReason/$1');

    $routes->get('guest/search-ajax',             'FrontOffice\GuestController::searchAjax');
    $routes->post('guest/store-ajax',             'FrontOffice\GuestController::storeAjax');

    // Data Company (Corporate / Travel Agent / Instansi)
    $routes->get('company',                       'FrontOffice\CompanyController::index');
    $routes->post('company/store',                'FrontOffice\CompanyController::store');
    $routes->post('company/update/(:num)',        'FrontOffice\CompanyController::update/$1');
    $routes->post('company/toggle/(:num)',        'FrontOffice\CompanyController::toggle/$1');
    $routes->post('company/delete/(:num)',        'FrontOffice\CompanyController::delete/$1');
    $routes->get('company/search-ajax',           'FrontOffice\CompanyController::searchAjax');
    $routes->post('company/store-ajax',           'FrontOffice\CompanyController::storeAjax');
    $routes->get('check-in',                      'FrontOffice\CheckInController::index');
    $routes->post('check-in/walk-in-store',       'FrontOffice\CheckInController::walkInStore');
    $routes->get('cashier',                       'FrontOffice\FolioController::index');

    // Group CI (Reservasi Grup Cepat, Kedatangan Grup, Rooming List, Check-In Grup, Check-Out Grup)
    $routes->get('group-booking/create',                   'FrontOffice\GroupCiController::quickCreate');
    $routes->post('group-booking/store',                   'FrontOffice\GroupCiController::quickStore');
    $routes->get('group-booking/available-rooms',          'FrontOffice\GroupCiController::availableRoomsAjax');
    $routes->get('group-arrival',                          'FrontOffice\GroupCiController::arrival');
    $routes->get('group-rooming-list',                     'FrontOffice\GroupCiController::roomingList');
    $routes->post('group-rooming-list/save',               'FrontOffice\GroupCiController::saveRoomingList');
    $routes->post('group-rooming-list/auto-assign/(:num)', 'FrontOffice\GroupCiController::autoAssignVr/$1');
    $routes->get('group-check-in',                         'FrontOffice\GroupCiController::groupCheckIn');
    $routes->get('group-check-in/preview/(:num)',          'FrontOffice\GroupCiController::checkInPreview/$1');
    $routes->post('group-check-in/process/(:num)',         'FrontOffice\GroupCiController::processCheckIn/$1');
    $routes->get('group-check-out',                        'FrontOffice\GroupCiController::groupCheckOut');
    $routes->get('group-check-out/preview/(:num)',         'FrontOffice\GroupCiController::checkOutPreview/$1');
    $routes->post('group-check-out/process/(:num)',        'FrontOffice\GroupCiController::processCheckOut/$1');

    // Night Audit (Posting Room Charge, Checklist, Laporan)
    $routes->get('room-charge-posting',                 'FrontOffice\NightAuditController::roomChargePosting');
    $routes->post('room-charge-posting/post',           'FrontOffice\NightAuditController::postRoomCharges');
    $routes->get('audit-checklist',                     'FrontOffice\NightAuditController::checklist');
    $routes->get('night-audit-report',                  'FrontOffice\NightAuditController::report');
});

// ---------------------------------------------------------------
// Housekeeping
// ---------------------------------------------------------------
$routes->group('housekeeping', function ($routes) {
    // HK Status & OOO/OOI
    $routes->get('status',                  'Housekeeping\StatusController::index');
    $routes->post('status/update-ajax',     'Housekeeping\StatusController::updateAjax');
    $routes->post('status/bulk-update',     'Housekeeping\StatusController::bulkUpdate');
    $routes->get('ooo-ooi',                 'Housekeeping\StatusController::oooOoi');
    $routes->post('ooo-ooi/store',          'Housekeeping\StatusController::storeBlock');
    $routes->post('ooo-ooi/release/(:num)', 'Housekeeping\StatusController::releaseBlock/$1');

    // HK Tasks, Assignment, Room Inspection & Lost & Found
    $routes->get('task-list',                     'Housekeeping\TaskController::taskList');
    $routes->post('task-list/store',              'Housekeeping\TaskController::storeTask');
    $routes->post('task-list/update/(:num)',      'Housekeeping\TaskController::updateTask/$1');
    $routes->post('task-list/start/(:num)',       'Housekeeping\TaskController::startTask/$1');
    $routes->post('task-list/complete/(:num)',    'Housekeeping\TaskController::completeTask/$1');
    $routes->post('task-list/delete/(:num)',      'Housekeeping\TaskController::deleteTask/$1');

    $routes->get('assign-task',                   'Housekeeping\TaskController::assignTask');
    $routes->post('assign-task/bulk',             'Housekeeping\TaskController::bulkAssign');

    $routes->get('room-inspection',                        'Housekeeping\TaskController::roomInspection');
    $routes->post('room-inspection/store',                 'Housekeeping\TaskController::storeInspection');
    $routes->post('room-inspection/criteria/store',        'Housekeeping\TaskController::storeCriteria');
    $routes->post('room-inspection/criteria/delete/(:num)','Housekeeping\TaskController::deleteCriteria/$1');

    $routes->get('lost-and-found',                'Housekeeping\TaskController::lostAndFound');
    $routes->post('lost-and-found/store',         'Housekeeping\TaskController::storeLostFound');
    $routes->post('lost-and-found/claim/(:num)',  'Housekeeping\TaskController::claimLostFound/$1');
    $routes->post('lost-and-found/dispose/(:num)','Housekeeping\TaskController::disposeLostFound/$1');
    $routes->post('lost-and-found/delete/(:num)', 'Housekeeping\TaskController::deleteLostFound/$1');

    // HK Inventory (Amenities, Minibar + Folio Charge, Cleaning Supplies)
    $routes->get('amenities-stock',               'Housekeeping\InventoryController::amenities');
    $routes->get('minibar-stock',                 'Housekeeping\InventoryController::minibar');
    $routes->post('minibar-stock/consume',        'Housekeeping\InventoryController::postMinibarConsumption');
    $routes->get('cleaning-supplies',             'Housekeeping\InventoryController::cleaning');
    $routes->post('inventory/store',              'Housekeeping\InventoryController::store');
    $routes->post('inventory/update/(:num)',      'Housekeeping\InventoryController::update/$1');
    $routes->post('inventory/delete/(:num)',      'Housekeeping\InventoryController::delete/$1');
    $routes->post('inventory/move',               'Housekeeping\InventoryController::moveStock');

    // Linen Stock, Linen Laundry, Par Stock & Guest Laundry (+ Folio Charge)
    $routes->get('linen-stock',                   'Housekeeping\LinenController::linenStock');
    $routes->post('linen-stock/store',            'Housekeeping\LinenController::storeLinen');
    $routes->post('linen-stock/update/(:num)',    'Housekeeping\LinenController::updateLinen/$1');
    $routes->post('linen-stock/adjust/(:num)',    'Housekeeping\LinenController::adjustLinen/$1');
    $routes->post('linen-stock/delete/(:num)',    'Housekeeping\LinenController::deleteLinen/$1');

    $routes->get('linen-laundry',                 'Housekeeping\LinenController::linenLaundry');
    $routes->post('linen-laundry/store',          'Housekeeping\LinenController::storeLaundryBatch');
    $routes->post('linen-laundry/receive/(:num)', 'Housekeeping\LinenController::receiveLaundryBatch/$1');

    $routes->get('linen-par-stock',               'Housekeeping\LinenController::linenParStock');
    $routes->post('linen-par-stock/update/(:num)','Housekeeping\LinenController::updateParTarget/$1');

    $routes->get('guest-laundry',                      'Housekeeping\LinenController::guestLaundry');
    $routes->post('guest-laundry/store',               'Housekeeping\LinenController::storeGuestLaundry');
    $routes->post('guest-laundry/status/(:num)',       'Housekeeping\LinenController::updateGuestLaundryStatus/$1');
    $routes->post('guest-laundry/post-folio/(:num)',   'Housekeeping\LinenController::postGuestLaundryToFolio/$1');
    $routes->post('guest-laundry/delete/(:num)',       'Housekeeping\LinenController::deleteGuestLaundry/$1');
});

// ---------------------------------------------------------------
// Food & Beverage (POS, Menu & Recipe, Kitchen/KDS, F&B Stock)
// ---------------------------------------------------------------
$routes->group('fnb', function ($routes) {
    // POS & Outlet Operations
    $routes->get('pos-order',                      'Fnb\PosController::posOrder');
    $routes->post('pos-order/store',               'Fnb\PosController::storeOrder');
    $routes->post('pos-order/add-items/(:num)',    'Fnb\PosController::addItemsToOrder/$1');

    $routes->get('pos-table',                      'Fnb\PosController::posTable');
    $routes->post('pos-table/store',               'Fnb\PosController::storeTable');
    $routes->post('pos-table/status/(:num)',       'Fnb\PosController::updateTableStatus/$1');
    $routes->post('pos-table/delete/(:num)',       'Fnb\PosController::deleteTable/$1');

    $routes->get('pos-history',                    'Fnb\PosController::posHistory');
    $routes->post('pos-history/settle/(:num)',     'Fnb\PosController::settleOrder/$1');
    $routes->post('pos-history/void/(:num)',       'Fnb\PosController::voidOrder/$1');

    $routes->get('room-service',                   'Fnb\PosController::roomService');

    $routes->get('shift-closing',                  'Fnb\PosController::shiftClosing');
    $routes->post('shift-closing/store',           'Fnb\PosController::storeShiftClosing');

    // Menu, Category, Outlet & Recipe Costing
    $routes->get('outlet-list',                    'Fnb\MenuController::outletList');
    $routes->post('outlet-list/store',             'Fnb\MenuController::storeOutlet');
    $routes->post('outlet-list/update/(:num)',     'Fnb\MenuController::updateOutlet/$1');
    $routes->post('outlet-list/delete/(:num)',     'Fnb\MenuController::deleteOutlet/$1');

    $routes->get('menu-category',                  'Fnb\MenuController::menuCategory');
    $routes->post('menu-category/store',           'Fnb\MenuController::storeCategory');
    $routes->post('menu-category/update/(:num)',   'Fnb\MenuController::updateCategory/$1');
    $routes->post('menu-category/delete/(:num)',   'Fnb\MenuController::deleteCategory/$1');

    $routes->get('menu-list',                      'Fnb\MenuController::menuList');
    $routes->post('menu-list/store',               'Fnb\MenuController::storeMenu');
    $routes->post('menu-list/update/(:num)',       'Fnb\MenuController::updateMenu/$1');
    $routes->post('menu-list/toggle/(:num)',       'Fnb\MenuController::toggleMenuAvailability/$1');
    $routes->post('menu-list/delete/(:num)',       'Fnb\MenuController::deleteMenu/$1');

    $routes->get('recipe-costing',                 'Fnb\MenuController::recipeCosting');
    $routes->post('recipe-costing/store',          'Fnb\MenuController::storeRecipeLine');
    $routes->post('recipe-costing/delete/(:num)',  'Fnb\MenuController::deleteRecipeLine/$1');

    // Kitchen Display (KDS), Queue, Daily Prep & Requisition
    $routes->get('kitchen-display',                      'Fnb\KitchenController::kitchenDisplay');
    $routes->post('kitchen-display/order-status/(:num)', 'Fnb\KitchenController::updateOrderStatus/$1');
    $routes->post('kitchen-display/item-status/(:num)',  'Fnb\KitchenController::updateItemStatus/$1');

    $routes->get('kitchen-queue',                        'Fnb\KitchenController::kitchenQueue');

    $routes->get('prep-list',                            'Fnb\KitchenController::prepList');
    $routes->post('prep-list/store',                     'Fnb\KitchenController::storePrep');
    $routes->post('prep-list/status/(:num)',             'Fnb\KitchenController::updatePrepStatus/$1');
    $routes->post('prep-list/delete/(:num)',             'Fnb\KitchenController::deletePrep/$1');

    $routes->get('kitchen-requisition',                  'Fnb\KitchenController::kitchenRequisition');
    $routes->post('kitchen-requisition/store',           'Fnb\KitchenController::storeRequisition');
    $routes->post('kitchen-requisition/status/(:num)',   'Fnb\KitchenController::updateRequisitionStatus/$1');
    $routes->post('kitchen-requisition/delete/(:num)',   'Fnb\KitchenController::deleteRequisition/$1');

    // F&B Inventory, Stock Movements & Waste Log
    $routes->get('stock-list',                     'Fnb\StockController::stockList');
    $routes->post('stock-list/store',              'Fnb\StockController::storeIngredient');
    $routes->post('stock-list/update/(:num)',      'Fnb\StockController::updateIngredient/$1');
    $routes->post('stock-list/delete/(:num)',      'Fnb\StockController::deleteIngredient/$1');

    $routes->get('stock-movement',                 'Fnb\StockController::stockMovement');
    $routes->post('stock-movement/store',          'Fnb\StockController::storeMovement');

    $routes->get('waste-log',                      'Fnb\StockController::wasteLog');
    $routes->post('waste-log/store',               'Fnb\StockController::storeWaste');
});

// ---------------------------------------------------------------
// Accounting
// ---------------------------------------------------------------
$routes->group('accounting', function ($routes) {
    $routes->get('audit', 'Accounting\AuditController::index');
    $routes->get('audit/check-step', 'Accounting\AuditController::checkStep');
    $routes->post('audit/backup', 'Accounting\AuditController::backupBeforeAudit');
    $routes->get('audit/backup-download', 'Accounting\AuditController::downloadPreAuditBackup');
    $routes->post('audit/run', 'Accounting\AuditController::run');
    $routes->post('audit/reset-sandbox', 'Accounting\AuditController::resetSandbox');
    $routes->get('income-audit', 'Accounting\IncomeAuditController::index');
});

// ---------------------------------------------------------------
// Setup
// ---------------------------------------------------------------
$routes->group('setup', function ($routes) {
    $routes->get('system', 'Setup\SystemController::index');

    // Company Setup (Profil Hotel, Pajak & Service, Template Invoice)
    $routes->get('hotel-profile',                    'Setup\CompanyController::hotelProfile');
    $routes->post('hotel-profile/store',             'Setup\CompanyController::storeCompany');
    $routes->post('hotel-profile/update/(:num)',     'Setup\CompanyController::updateCompany/$1');
    $routes->post('hotel-profile/set-default/(:num)','Setup\CompanyController::setDefaultCompany/$1');
    $routes->post('hotel-profile/delete/(:num)',     'Setup\CompanyController::deleteCompany/$1');

    $routes->get('tax-service',                      'Setup\CompanyController::taxService');
    $routes->post('tax-service/global-mode',         'Setup\CompanyController::saveGlobalTaxMode');
    $routes->post('tax-service/store',               'Setup\CompanyController::storeTaxService');
    $routes->post('tax-service/update/(:num)',       'Setup\CompanyController::updateTaxService/$1');
    $routes->post('tax-service/toggle/(:num)',       'Setup\CompanyController::toggleTaxService/$1');
    $routes->post('tax-service/delete/(:num)',       'Setup\CompanyController::deleteTaxService/$1');

    $routes->get('invoice-template',                     'Setup\CompanyController::invoiceTemplate');
    $routes->post('invoice-template/store',              'Setup\CompanyController::storeInvoiceTemplate');
    $routes->post('invoice-template/update/(:num)',      'Setup\CompanyController::updateInvoiceTemplate/$1');
    $routes->post('invoice-template/set-default/(:num)', 'Setup\CompanyController::setDefaultTemplate/$1');
    $routes->post('invoice-template/delete/(:num)',      'Setup\CompanyController::deleteInvoiceTemplate/$1');

    // Branch Setup (Daftar Cabang & Pengaturan Properti)
    $routes->get('branch-list',                        'Setup\BranchController::index');
    $routes->post('branch-list/store',                 'Setup\BranchController::store');
    $routes->post('branch-list/update/(:num)',         'Setup\BranchController::update/$1');
    $routes->post('branch-list/set-main/(:num)',       'Setup\BranchController::setMain/$1');
    $routes->post('branch-list/toggle/(:num)',         'Setup\BranchController::toggle/$1');
    $routes->post('branch-list/delete/(:num)',         'Setup\BranchController::delete/$1');

    $routes->get('property-settings',                  'Setup\BranchController::propertySettings');
    $routes->post('property-settings/save/(:num)',     'Setup\BranchController::savePropertySetting/$1');
    
    // Finance Setup
    $routes->group('finance', function ($routes) {
        $routes->get('transaction-types', 'Setup\TransactionTypeController::index');
        $routes->post('transaction-types/store', 'Setup\TransactionTypeController::store');
        $routes->post('transaction-types/update/(:num)', 'Setup\TransactionTypeController::update/$1');
        $routes->post('transaction-types/delete/(:num)', 'Setup\TransactionTypeController::delete/$1');

        $routes->get('payment-types',                  'Setup\FinanceSetupController::paymentTypes');
        $routes->post('payment-types/store',           'Setup\FinanceSetupController::storePaymentType');
        $routes->post('payment-types/update/(:num)',   'Setup\FinanceSetupController::updatePaymentType/$1');
        $routes->post('payment-types/toggle/(:num)',   'Setup\FinanceSetupController::togglePaymentType/$1');
        $routes->post('payment-types/delete/(:num)',   'Setup\FinanceSetupController::deletePaymentType/$1');

        $routes->get('bank-accounts',                     'Setup\FinanceSetupController::bankAccounts');
        $routes->post('bank-accounts/store',              'Setup\FinanceSetupController::storeBankAccount');
        $routes->post('bank-accounts/update/(:num)',      'Setup\FinanceSetupController::updateBankAccount/$1');
        $routes->post('bank-accounts/set-default/(:num)', 'Setup\FinanceSetupController::setDefaultBank/$1');
        $routes->post('bank-accounts/toggle/(:num)',      'Setup\FinanceSetupController::toggleBankAccount/$1');
        $routes->post('bank-accounts/delete/(:num)',      'Setup\FinanceSetupController::deleteBankAccount/$1');
    });

    // Room Types Setup (Daftar Tipe, Tipe Kasur, Fitur Kamar)
    $routes->get('type-list',                 'Setup\RoomTypeController::index');
    $routes->post('type-list/store',          'Setup\RoomTypeController::store');
    $routes->post('type-list/update/(:num)',  'Setup\RoomTypeController::update/$1');
    $routes->post('type-list/toggle/(:num)',  'Setup\RoomTypeController::toggle/$1');
    $routes->post('type-list/delete/(:num)',  'Setup\RoomTypeController::delete/$1');

    $routes->get('bed-type',                  'Setup\RoomTypeController::bedTypes');
    $routes->post('bed-type/store',           'Setup\RoomTypeController::storeBedType');
    $routes->post('bed-type/update/(:num)',   'Setup\RoomTypeController::updateBedType/$1');
    $routes->post('bed-type/toggle/(:num)',   'Setup\RoomTypeController::toggleBedType/$1');
    $routes->post('bed-type/delete/(:num)',   'Setup\RoomTypeController::deleteBedType/$1');

    $routes->get('features',                  'Setup\RoomTypeController::features');
    $routes->post('features/store',           'Setup\RoomTypeController::storeFeature');
    $routes->post('features/update/(:num)',   'Setup\RoomTypeController::updateFeature/$1');
    $routes->post('features/toggle/(:num)',   'Setup\RoomTypeController::toggleFeature/$1');
    $routes->post('features/delete/(:num)',   'Setup\RoomTypeController::deleteFeature/$1');

    // Room Info Setup (Daftar Kamar, Lantai & Wing, Master Status Kamar)
    $routes->get('room-master',                     'Setup\RoomInfoController::rooms');
    $routes->post('room-master/store',              'Setup\RoomInfoController::storeRoom');
    $routes->post('room-master/bulk-generate',      'Setup\RoomInfoController::bulkGenerateRooms');
    $routes->post('room-master/update/(:num)',      'Setup\RoomInfoController::updateRoom/$1');
    $routes->post('room-master/toggle/(:num)',      'Setup\RoomInfoController::toggleRoom/$1');
    $routes->post('room-master/delete/(:num)',      'Setup\RoomInfoController::deleteRoom/$1');

    $routes->get('floors-wings',                    'Setup\RoomInfoController::floorsWings');
    $routes->post('floors-wings/store',             'Setup\RoomInfoController::storeFloorWing');
    $routes->post('floors-wings/update/(:num)',     'Setup\RoomInfoController::updateFloorWing/$1');
    $routes->post('floors-wings/toggle/(:num)',     'Setup\RoomInfoController::toggleFloorWing/$1');
    $routes->post('floors-wings/delete/(:num)',     'Setup\RoomInfoController::deleteFloorWing/$1');

    $routes->get('room-statuses',                   'Setup\RoomInfoController::roomStatuses');
    $routes->post('room-statuses/store',            'Setup\RoomInfoController::storeRoomStatus');
    $routes->post('room-statuses/update/(:num)',    'Setup\RoomInfoController::updateRoomStatus/$1');
    $routes->post('room-statuses/toggle/(:num)',    'Setup\RoomInfoController::toggleRoomStatus/$1');
    $routes->post('room-statuses/delete/(:num)',    'Setup\RoomInfoController::deleteRoomStatus/$1');

    // Meeting Room & Banquet Setup (Daftar Ruang Meeting & Paket Banquet)
    $routes->get('venues',                          'Setup\MeetingRoomController::venues');
    $routes->post('venues/store',                   'Setup\MeetingRoomController::storeVenue');
    $routes->post('venues/update/(:num)',           'Setup\MeetingRoomController::updateVenue/$1');
    $routes->post('venues/toggle/(:num)',           'Setup\MeetingRoomController::toggleVenue/$1');
    $routes->post('venues/delete/(:num)',           'Setup\MeetingRoomController::deleteVenue/$1');

    $routes->get('banquet-packages',                'Setup\MeetingRoomController::packages');
    $routes->post('banquet-packages/store',         'Setup\MeetingRoomController::storePackage');
    $routes->post('banquet-packages/update/(:num)', 'Setup\MeetingRoomController::updatePackage/$1');
    $routes->post('banquet-packages/toggle/(:num)', 'Setup\MeetingRoomController::togglePackage/$1');
    $routes->post('banquet-packages/delete/(:num)', 'Setup\MeetingRoomController::deletePackage/$1');

    // Employee Master Setup (Master Departemen & Master Shift Kerja)
    $routes->get('departments',                     'Setup\EmployeeMasterController::departments');
    $routes->post('departments/store',              'Setup\EmployeeMasterController::storeDepartment');
    $routes->post('departments/update/(:num)',      'Setup\EmployeeMasterController::updateDepartment/$1');
    $routes->post('departments/toggle/(:num)',      'Setup\EmployeeMasterController::toggleDepartment/$1');
    $routes->post('departments/delete/(:num)',      'Setup\EmployeeMasterController::deleteDepartment/$1');

    $routes->get('shifts',                          'Setup\EmployeeMasterController::shifts');
    $routes->post('shifts/store',                   'Setup\EmployeeMasterController::storeShift');
    $routes->post('shifts/update/(:num)',           'Setup\EmployeeMasterController::updateShift/$1');
    $routes->post('shifts/toggle/(:num)',           'Setup\EmployeeMasterController::toggleShift/$1');
    $routes->post('shifts/delete/(:num)',           'Setup\EmployeeMasterController::deleteShift/$1');

    // Guest Master Setup (Tipe Tamu & VIP, Daftar Blacklist)
    $routes->get('guest-types',                     'Setup\GuestMasterController::guestTypes');
    $routes->post('guest-types/store',              'Setup\GuestMasterController::storeGuestType');
    $routes->post('guest-types/update/(:num)',      'Setup\GuestMasterController::updateGuestType/$1');
    $routes->post('guest-types/toggle/(:num)',      'Setup\GuestMasterController::toggleGuestType/$1');
    $routes->post('guest-types/delete/(:num)',      'Setup\GuestMasterController::deleteGuestType/$1');

    $routes->get('guest-blacklist',                 'Setup\GuestMasterController::blacklist');
    $routes->post('guest-blacklist/add',            'Setup\GuestMasterController::addToBlacklist');
    $routes->post('guest-blacklist/remove/(:num)',  'Setup\GuestMasterController::removeFromBlacklist/$1');

    // Rate Master Setup (Master Breakdown / Package, Tarif Kamar & Biaya Tambahan)
    $routes->get('package-breakdown',               'Setup\RateMasterController::packageBreakdowns');
    $routes->post('package-breakdown/store',        'Setup\RateMasterController::storePackageBreakdown');
    $routes->post('package-breakdown/update/(:num)','Setup\RateMasterController::updatePackageBreakdown/$1');
    $routes->post('package-breakdown/toggle/(:num)','Setup\RateMasterController::togglePackageBreakdown/$1');
    $routes->post('package-breakdown/delete/(:num)','Setup\RateMasterController::deletePackageBreakdown/$1');

    $routes->get('room-rate',                       'Setup\RateMasterController::roomRates');
    $routes->post('room-rate/store',                'Setup\RateMasterController::storeRoomRate');
    $routes->post('room-rate/update/(:num)',        'Setup\RateMasterController::updateRoomRate/$1');
    $routes->post('room-rate/toggle/(:num)',        'Setup\RateMasterController::toggleRoomRate/$1');
    $routes->post('room-rate/delete/(:num)',        'Setup\RateMasterController::deleteRoomRate/$1');

    $routes->get('extra-charge',                    'Setup\RateMasterController::extraCharges');
    $routes->post('extra-charge/store',             'Setup\RateMasterController::storeExtraCharge');
    $routes->post('extra-charge/update/(:num)',     'Setup\RateMasterController::updateExtraCharge/$1');
    $routes->post('extra-charge/toggle/(:num)',     'Setup\RateMasterController::toggleExtraCharge/$1');
    $routes->post('extra-charge/delete/(:num)',     'Setup\RateMasterController::deleteExtraCharge/$1');

    // Room Types & Pricing
    $routes->group('room', function ($routes) {
        $routes->get('types', 'Setup\RoomTypeController::index');
        $routes->post('types/store', 'Setup\RoomTypeController::store');
        $routes->post('types/update/(:num)', 'Setup\RoomTypeController::update/$1');
        $routes->post('types/toggle/(:num)', 'Setup\RoomTypeController::toggle/$1');
        $routes->post('types/delete/(:num)', 'Setup\RoomTypeController::delete/$1');

        $routes->get('rates', 'Setup\RatePlanController::index');
        $routes->post('rates/store', 'Setup\RatePlanController::store');
        $routes->post('rates/update/(:num)', 'Setup\RatePlanController::update/$1');
        $routes->post('rates/toggle/(:num)', 'Setup\RatePlanController::toggle/$1');
        $routes->post('rates/delete/(:num)', 'Setup\RatePlanController::delete/$1');
        $routes->post('rates/breakdown/store/(:num)', 'Setup\RatePlanController::storeBreakdown/$1');
        $routes->post('rates/breakdown/delete/(:num)', 'Setup\RatePlanController::deleteBreakdown/$1');
    });
});

// ---------------------------------------------------------------
// Reports (DRR / Daily Flash, DRR Formula Builder, Room Statistic, Segment)
// ---------------------------------------------------------------
$routes->group('reports', function ($routes) {
    $routes->get('daily-flash',                        'Reports\ReportController::dailyFlash');
    $routes->get('daily-flash/detail',                 'Reports\ReportController::dailyFlashDetail');
    $routes->get('manager-daily',                      'Reports\ReportController::drrSetup');
    $routes->post('manager-daily/store',               'Reports\ReportController::storeDrrItem');
    $routes->post('manager-daily/update/(:num)',       'Reports\ReportController::updateDrrItem/$1');
    $routes->post('manager-daily/toggle/(:num)',       'Reports\ReportController::toggleDrrItem/$1');
    $routes->post('manager-daily/delete/(:num)',       'Reports\ReportController::deleteDrrItem/$1');
    $routes->post('manager-daily/move/(:num)/(:alpha)','Reports\ReportController::moveDrrItem/$1/$2');
    $routes->post('manager-daily/reset-default',       'Reports\ReportController::resetDrrDefault');
    $routes->post('manager-daily/test-formula',        'Reports\ReportController::testDrrFormulaAjax');
    $routes->get('room-statistics',                    'Reports\ReportController::roomStatistics');
    $routes->get('segment-production',                 'Reports\ReportController::segmentProduction');
    $routes->get('seven-days-forecast',                'Reports\ReportController::sevenDaysForecast');
    $routes->get('competitor-analysis',                'Reports\ReportController::competitorAnalysis');
    $routes->post('competitor-analysis/save-competitor',        'Reports\ReportController::saveCompetitor');
    $routes->post('competitor-analysis/delete-competitor/(:num)', 'Reports\ReportController::deleteCompetitor/$1');
    $routes->post('competitor-analysis/save-rate',              'Reports\ReportController::saveCompetitorRate');
});

// ---------------------------------------------------------------
// HRD (Human Resources)
// ---------------------------------------------------------------
$routes->group('hrd', function ($routes) {
    $routes->get('employee-list', 'Hrd\EmployeeController::index');
    $routes->post('employee-list/store', 'Hrd\EmployeeController::store');
    $routes->post('employee-list/delete/(:num)', 'Hrd\EmployeeController::delete/$1');

    $routes->get('departments', 'Hrd\EmployeeController::departments');
    $routes->post('departments/store', 'Hrd\EmployeeController::storePosition');
    $routes->post('departments/delete/(:num)', 'Hrd\EmployeeController::deletePosition/$1');

    $routes->get('contracts', 'Hrd\EmployeeController::contracts');
    $routes->post('contracts/store', 'Hrd\EmployeeController::storeContract');

    $routes->get('daily-attendance', 'Hrd\AttendanceController::daily');
    $routes->post('daily-attendance/store', 'Hrd\AttendanceController::storeAttendance');

    $routes->get('shift-roster', 'Hrd\AttendanceController::roster');
    $routes->post('shift-roster/store', 'Hrd\AttendanceController::storeRoster');

    $routes->get('overtime', 'Hrd\AttendanceController::overtime');
    $routes->post('overtime/store', 'Hrd\AttendanceController::storeOvertime');
    $routes->post('overtime/update/(:num)', 'Hrd\AttendanceController::updateOvertime/$1');

    $routes->get('salary-structure', 'Hrd\PayrollController::salaryStructure');
    $routes->post('salary-structure/update/(:num)', 'Hrd\PayrollController::updateSalary/$1');

    $routes->get('service-charge', 'Hrd\PayrollController::serviceCharge');
    $routes->post('service-charge/store', 'Hrd\PayrollController::storeServiceCharge');

    $routes->get('payroll-run', 'Hrd\PayrollController::payrollRun');
    $routes->post('payroll-run/store', 'Hrd\PayrollController::generatePayroll');
    $routes->post('payroll-run/update/(:num)', 'Hrd\PayrollController::postPayrollJournal/$1');

    $routes->get('payslips', 'Hrd\PayrollController::payslips');
    $routes->get('payslips/print/(:num)', 'Hrd\PayrollController::printPayslip/$1');

    $routes->get('leave-requests', 'Hrd\LeaveController::requests');
    $routes->post('leave-requests/store', 'Hrd\LeaveController::storeRequest');
    $routes->post('leave-requests/update/(:num)', 'Hrd\LeaveController::updateRequest/$1');

    $routes->get('leave-balances', 'Hrd\LeaveController::balances');

    $routes->get('holidays', 'Hrd\LeaveController::holidays');
    $routes->post('holidays/store', 'Hrd\LeaveController::storeHoliday');
    $routes->post('holidays/delete/(:num)', 'Hrd\LeaveController::deleteHoliday/$1');
});

// ---------------------------------------------------------------
// Accounting (Warehouse, Inventory, Purchasing, AR, AP, Cashier, GL & Financial Reports)
// ---------------------------------------------------------------
$routes->group('accounting', function ($routes) {
    // Warehouse & Inventory
    $routes->get('store-list', 'Accounting\StoreInventoryController::storeList');
    $routes->post('store-list/store', 'Accounting\StoreInventoryController::storeStore');

    $routes->get('item-master', 'Accounting\StoreInventoryController::itemMaster');
    $routes->post('item-master/store', 'Accounting\StoreInventoryController::storeItem');

    $routes->get('requisition', 'Accounting\StoreInventoryController::requisition');
    $routes->post('requisition/store', 'Accounting\StoreInventoryController::storeRequisition');
    $routes->post('requisition/update/(:num)', 'Accounting\StoreInventoryController::issueRequisition/$1');

    $routes->get('stock-opname', 'Accounting\StoreInventoryController::stockOpname');
    $routes->post('stock-opname/store', 'Accounting\StoreInventoryController::storeOpname');

    $routes->get('stock-card', 'Accounting\StoreInventoryController::stockCard');

    $routes->get('stock-transfer', 'Accounting\StoreInventoryController::stockTransfer');
    $routes->post('stock-transfer/store', 'Accounting\StoreInventoryController::storeTransfer');

    $routes->get('receiving', 'Accounting\StoreInventoryController::receiving');
    $routes->post('receiving/store', 'Accounting\StoreInventoryController::storeReceiving');

    // Purchasing
    $routes->get('purchase-request', 'Accounting\PurchasingController::purchaseRequest');
    $routes->post('purchase-request/store', 'Accounting\PurchasingController::storePr');

    $routes->get('purchase-order', 'Accounting\PurchasingController::purchaseOrder');
    $routes->post('purchase-order/store', 'Accounting\PurchasingController::storePo');

    $routes->get('po-approval', 'Accounting\PurchasingController::poApproval');
    $routes->post('po-approval/update/(:num)', 'Accounting\PurchasingController::approvePo/$1');

    // Accounts Receivable (AR)
    $routes->get('invoice-list', 'Accounting\ArController::invoiceList');
    $routes->post('invoice-list/store', 'Accounting\ArController::storeInvoice');
    $routes->get('outstanding', 'Accounting\ArController::outstanding');
    $routes->get('ar-payment', 'Accounting\ArController::arPayment');
    $routes->post('ar-payment/store', 'Accounting\ArController::storePayment');
    $routes->get('ar-aging', 'Accounting\ArController::arAging');

    // Accounts Payable (AP)
    $routes->get('vendor-list', 'Accounting\ApController::vendorList');
    $routes->post('vendor-list/store', 'Accounting\ApController::storeVendor');
    $routes->get('purchase-invoice', 'Accounting\ApController::purchaseInvoice');
    $routes->post('purchase-invoice/store', 'Accounting\ApController::storeBill');
    $routes->get('payment-voucher', 'Accounting\ApController::paymentVoucher');
    $routes->post('payment-voucher/store', 'Accounting\ApController::storeVoucher');
    $routes->get('ap-aging', 'Accounting\ApController::apAging');

    // General Cashier & Income Audit
    $routes->get('daily-remittance', 'Accounting\CashierAuditController::dailyRemittance');
    $routes->post('daily-remittance/store', 'Accounting\CashierAuditController::storeRemittance');
    $routes->get('petty-cash', 'Accounting\CashierAuditController::pettyCash');
    $routes->post('petty-cash/store', 'Accounting\CashierAuditController::storePettyCash');
    $routes->get('bank-reconciliation', 'Accounting\CashierAuditController::bankReconciliation');
    $routes->post('bank-reconciliation/store', 'Accounting\CashierAuditController::storeRecon');
    $routes->get('daily-revenue', 'Accounting\CashierAuditController::dailyRevenue');
    $routes->get('rebate-allowance', 'Accounting\CashierAuditController::rebateAllowance');

    // Journals, General Ledger & Financial Reports
    $routes->get('journal-entry', 'Accounting\LedgerReportController::journalEntry');
    $routes->post('journal-entry/store', 'Accounting\LedgerReportController::storeJournalHeader');
    $routes->post('journal-entry/update/(:num)', 'Accounting\LedgerReportController::updateJournalHeader/$1');
    $routes->post('journal-entry/delete/(:num)', 'Accounting\LedgerReportController::deleteJournalHeader/$1');
    $routes->get('journal-entry/(:num)', 'Accounting\LedgerReportController::showJournal/$1');
    $routes->post('journal-entry/(:num)/save-lines', 'Accounting\LedgerReportController::saveJournalLines/$1');
    $routes->post('journal-entry/(:num)/post', 'Accounting\LedgerReportController::postManualJournal/$1');
    $routes->post('journal-entry/(:num)/void', 'Accounting\LedgerReportController::voidManualJournal/$1');
    $routes->get('journal-list', 'Accounting\JournalController::index');
    $routes->post('journal-list/sync', 'Accounting\JournalController::syncMissing');
    $routes->get('journal-approve', 'Accounting\LedgerReportController::journalApprove');
    $routes->post('journal-approve/update/(:num)', 'Accounting\LedgerReportController::approveJournal/$1');
    $routes->post('journal-approve/bulk-update', 'Accounting\LedgerReportController::approveAllDrafts');

    $routes->get('general-ledger', 'Accounting\LedgerReportController::generalLedger');
    $routes->get('trial-balance', 'Accounting\LedgerReportController::trialBalance');
    $routes->get('income-statement', 'Accounting\LedgerReportController::incomeStatement');
    $routes->get('balance-sheet', 'Accounting\LedgerReportController::balanceSheet');
    $routes->get('cash-flow', 'Accounting\LedgerReportController::cashFlow');
});

// ---------------------------------------------------------------
// Sales & Marketing
// ---------------------------------------------------------------
$routes->group('sales', function ($routes) {
    // Prospek & Pipeline
    $routes->get('lead-list', 'Sales\LeadController::index');
    $routes->post('lead-list/store', 'Sales\LeadController::store');
    $routes->post('lead-list/update/(:num)', 'Sales\LeadController::update/$1');
    $routes->post('lead-list/delete/(:num)', 'Sales\LeadController::delete/$1');
    $routes->post('lead-list/convert/(:num)', 'Sales\LeadController::convertToCompany/$1');

    $routes->get('pipeline', 'Sales\LeadController::pipeline');
    $routes->post('pipeline/update/(:num)', 'Sales\LeadController::moveStage/$1');

    $routes->get('activity', 'Sales\LeadController::activity');
    $routes->post('activity/store', 'Sales\LeadController::storeActivity');
    $routes->post('activity/update/(:num)', 'Sales\LeadController::completeActivity/$1');
    $routes->post('activity/delete/(:num)', 'Sales\LeadController::deleteActivity/$1');

    // Pelanggan (terhubung ke pms_fo_companies & pms_guests)
    $routes->get('corporate-accounts', 'Sales\CustomerController::corporateAccounts');
    $routes->post('corporate-accounts/store', 'Sales\CustomerController::storeAccount');
    $routes->post('corporate-accounts/update/(:num)', 'Sales\CustomerController::updateAccount/$1');

    $routes->get('travel-agents', 'Sales\CustomerController::travelAgents');
    $routes->post('travel-agents/store', 'Sales\CustomerController::storeAccount');
    $routes->post('travel-agents/update/(:num)', 'Sales\CustomerController::updateAccount/$1');

    $routes->get('vip-members', 'Sales\CustomerController::vipMembers');
    $routes->post('vip-members/update/(:num)', 'Sales\CustomerController::updateVip/$1');

    // Kontrak & Promo (terhubung ke pms_fo_companies, pms_room_types, pms_rate_plans, pms_promos)
    $routes->get('corporate-rates', 'Sales\ContractController::corporateRates');
    $routes->post('corporate-rates/store', 'Sales\ContractController::storeRate');
    $routes->post('corporate-rates/update/(:num)', 'Sales\ContractController::updateRate/$1');
    $routes->post('corporate-rates/delete/(:num)', 'Sales\ContractController::deleteRate/$1');

    $routes->get('allotment', 'Sales\ContractController::allotment');
    $routes->post('allotment/store', 'Sales\ContractController::storeAllotment');
    $routes->post('allotment/update/(:num)', 'Sales\ContractController::updateAllotment/$1');
    $routes->post('allotment/delete/(:num)', 'Sales\ContractController::deleteAllotment/$1');

    $routes->get('promos', 'Sales\ContractController::promos');
    $routes->post('promos/store', 'Sales\ContractController::storePromo');
    $routes->post('promos/toggle/(:num)', 'Sales\ContractController::togglePromo/$1');
    $routes->post('promos/delete/(:num)', 'Sales\ContractController::deletePromo/$1');

    // Event, Banquet & BEO (terhubung ke pms_venues, pms_banquet_packages, Dashboard & Engineering)
    $routes->get('banquet-booking', 'Sales\EventController::banquetBooking');
    $routes->post('banquet-booking/store', 'Sales\EventController::storeBooking');
    $routes->post('banquet-booking/update/(:num)', 'Sales\EventController::updateBooking/$1');
    $routes->post('banquet-booking/delete/(:num)', 'Sales\EventController::deleteBooking/$1');

    $routes->get('beo-list', 'Sales\EventController::beoList');
    $routes->post('beo-list/store', 'Sales\EventController::storeBeo');
    $routes->post('beo-list/create-wo/(:num)', 'Sales\EventController::createEngineeringWo/$1');
    $routes->get('beo-list/print/(:num)', 'Sales\EventController::printBeo/$1');

    $routes->get('function-calendar', 'Sales\EventController::functionCalendar');
});

// ---------------------------------------------------------------
// Engineering & Maintenance
// ---------------------------------------------------------------
$routes->group('engineering', function ($routes) {
    // Work Orders (terhubung ke pms_rooms, pms_room_blocks, pms_hk_tasks, pms_sales_beos, pms_eng_assets)
    $routes->get('wo-list', 'Engineering\WorkOrderController::index');
    $routes->post('wo-list/update/(:num)', 'Engineering\WorkOrderController::updateStatus/$1');

    $routes->get('wo-create', 'Engineering\WorkOrderController::create');
    $routes->post('wo-create/store', 'Engineering\WorkOrderController::store');

    $routes->get('wo-history', 'Engineering\WorkOrderController::history');

    // Preventive Maintenance, Room Maintenance (OOO/OOI) & Checklist
    $routes->get('pm-schedule', 'Engineering\MaintenanceController::pmSchedule');
    $routes->post('pm-schedule/store', 'Engineering\MaintenanceController::storePm');
    $routes->post('pm-schedule/generate/(:num)', 'Engineering\MaintenanceController::generateWoFromPm/$1');
    $routes->post('pm-schedule/delete/(:num)', 'Engineering\MaintenanceController::deletePm/$1');

    $routes->get('room-maintenance', 'Engineering\MaintenanceController::roomMaintenance');
    $routes->post('room-maintenance/store', 'Engineering\MaintenanceController::blockRoom');
    $routes->post('room-maintenance/release/(:num)', 'Engineering\MaintenanceController::releaseRoom/$1');

    $routes->get('equipment-checklist', 'Engineering\MaintenanceController::equipmentChecklist');
    $routes->post('equipment-checklist/store', 'Engineering\MaintenanceController::storeChecklist');

    // Energy Logs
    $routes->get('electricity-log', 'Engineering\EnergyController::electricity');
    $routes->post('electricity-log/store', 'Engineering\EnergyController::store');
    $routes->post('electricity-log/delete/(:num)', 'Engineering\EnergyController::delete/$1');

    $routes->get('water-log', 'Engineering\EnergyController::water');
    $routes->post('water-log/store', 'Engineering\EnergyController::store');
    $routes->post('water-log/delete/(:num)', 'Engineering\EnergyController::delete/$1');

    $routes->get('gas-fuel-log', 'Engineering\EnergyController::gasFuel');
    $routes->post('gas-fuel-log/store', 'Engineering\EnergyController::store');
    $routes->post('gas-fuel-log/delete/(:num)', 'Engineering\EnergyController::delete/$1');

    // Utility Price Configurations (Standard City Rates: CT, LWBP, WBP, PDAM, Gas Kitchen, Solar)
    $routes->get('utility-setup', 'Engineering\EnergyController::utilitySetup');
    $routes->post('utility-setup/save', 'Engineering\EnergyController::saveUtilitySetup');
    $routes->post('utility-setup/recalculate', 'Engineering\EnergyController::recalculateCosts');

    // Assets & Spareparts
    $routes->get('asset-register', 'Engineering\AssetController::register');
    $routes->post('asset-register/store', 'Engineering\AssetController::storeAsset');
    $routes->post('asset-register/delete/(:num)', 'Engineering\AssetController::deleteAsset/$1');

    $routes->get('sparepart-stock', 'Engineering\AssetController::spareparts');
    $routes->post('sparepart-stock/store', 'Engineering\AssetController::storeSparepart');
    $routes->post('sparepart-stock/update/(:num)', 'Engineering\AssetController::stockMovement/$1');

    $routes->get('asset-warranty', 'Engineering\AssetController::warranty');
    $routes->post('asset-warranty/update/(:num)', 'Engineering\AssetController::updateCondition/$1');
});

// ---------------------------------------------------------------
// Info, Help, Changelog & License (100% Database-Driven + SuperAdmin CRUD)
// ---------------------------------------------------------------
$routes->group('info', function ($routes) {
    $routes->get('about', 'InfoController::about');
    $routes->get('system-status', 'InfoController::systemStatus');

    $routes->get('user-guide', 'InfoController::userGuide');
    $routes->post('user-guide/store', 'InfoController::storeGuide');
    $routes->post('user-guide/update/(:num)', 'InfoController::updateGuide/$1');
    $routes->post('user-guide/delete/(:num)', 'InfoController::deleteGuide/$1');

    $routes->get('faq', 'InfoController::faq');
    $routes->post('faq/store', 'InfoController::storeFaq');
    $routes->post('faq/update/(:num)', 'InfoController::updateFaq/$1');
    $routes->post('faq/delete/(:num)', 'InfoController::deleteFaq/$1');

    $routes->get('changelog', 'InfoController::changelog');
    $routes->post('changelog/store', 'InfoController::storeChangelog');
    $routes->post('changelog/update/(:num)', 'InfoController::updateChangelog/$1');
    $routes->post('changelog/delete/(:num)', 'InfoController::deleteChangelog/$1');

    $routes->get('license', 'InfoController::license');
    $routes->post('license/save', 'InfoController::saveLicense');

    $routes->get('tickets', 'InfoController::tickets');
    $routes->post('tickets/store', 'InfoController::storeTicket');
    $routes->post('tickets/(:num)/comment', 'InfoController::commentTicket/$1');
    $routes->post('tickets/(:num)/status', 'InfoController::updateTicketStatus/$1');
    $routes->post('tickets/(:num)/delete', 'InfoController::deleteTicket/$1');
});

// ---------------------------------------------------------------
// Team Chat Application (Telegram-Style Internal Messaging)
// ---------------------------------------------------------------
$routes->group('chat', function ($routes) {
    $routes->get('/', 'ChatController::index');
    $routes->get('users', 'ChatController::users');
    $routes->get('conversations', 'ChatController::conversations');
    $routes->post('direct', 'ChatController::startDirect');
    $routes->post('group', 'ChatController::createGroup');
    $routes->post('group/(:num)/members', 'ChatController::updateGroupMembers/$1');
    $routes->get('messages/(:num)', 'ChatController::messages/$1');
    $routes->post('send', 'ChatController::send');
    $routes->post('message/(:num)/edit', 'ChatController::editMessage/$1');
    $routes->post('message/(:num)/delete', 'ChatController::deleteMessage/$1');
    $routes->post('message/(:num)/react', 'ChatController::toggleReaction/$1');
    $routes->post('read/(:num)', 'ChatController::markRead/$1');
    $routes->get('file/(:num)', 'ChatController::downloadAttachment/$1');
    $routes->get('unread-total', 'ChatController::unreadTotal');
});

// --- Dynamic Fallback for Registered Hotel PMS Menu Items ---
foreach (['dashboard', 'front-office', 'housekeeping', 'fnb', 'sales', 'engineering', 'hrd', 'accounting', 'reports', 'setup', 'info'] as $prefix) {
    $routes->get("{$prefix}/(:any)", 'ModulePageController::show');
}
