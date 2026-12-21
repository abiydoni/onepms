<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Auth & Locale
$routes->get('login', 'AuthController::loginForm');
$routes->post('login/auth', 'AuthController::authenticate');
$routes->get('logout', 'AuthController::logout');
$routes->get('lang/(:segment)', 'AuthController::setLang/$1');

// Dashboard
$routes->get('/', 'DashboardController::index');

// Properties / Multi-Tenant Management
$routes->get('properties', 'PropertyController::index');
$routes->post('properties/store', 'PropertyController::store');
$routes->post('properties/update/(:num)', 'PropertyController::update/$1');
$routes->post('properties/toggle/(:num)', 'PropertyController::toggle/$1');
$routes->post('properties/delete/(:num)', 'PropertyController::delete/$1');

// Subscriptions, Plans, Invoices & Payment Gateways
$routes->get('subscriptions', 'SubscriptionController::index');
$routes->post('subscriptions/plan/update/(:num)', 'SubscriptionController::updatePlan/$1');
$routes->post('subscriptions/invoice/store', 'SubscriptionController::storeInvoice');
$routes->post('subscriptions/invoice/pay/(:num)', 'SubscriptionController::markPaid/$1');
$routes->post('subscriptions/gateway/save/(:num)', 'SubscriptionController::saveGateway/$1');

// Tenant Feature Access
$routes->get('access', 'AccessController::index');
$routes->post('access/save', 'AccessController::savePropertyAccess');

// Integrations
$routes->get('integrations', 'IntegrationController::index');
$routes->post('integrations/store', 'IntegrationController::store');
$routes->post('integrations/sync/(:num)', 'IntegrationController::sync/$1');
$routes->post('integrations/toggle/(:num)', 'IntegrationController::toggle/$1');

// Security & Backups
$routes->get('security', 'SecurityController::index');
$routes->post('security/backup/generate', 'SecurityController::generateBackup');
$routes->get('security/backup/download', 'SecurityController::downloadBackup');
$routes->post('security/backup/delete', 'SecurityController::deleteBackup');
