<?php
/**
 * Application routes.
 *
 * Note: deliberately uses non-obvious URL slugs:
 *   /portal   = login page (instead of /login)
 *   /console  = main dashboard (instead of /admin)
 *   /ledger   = transactions / customers
 *   /vault    = user management
 *   /intake   = imports
 *   /payload  = exports
 */

/** @var \App\Core\Router $router */

// Public landing -> redirect based on session
$router->get('/', function () {
    if (\App\Core\Auth::check()) redirect('/console');
    if (!empty($_SESSION['customer_id'])) redirect('/my');
    redirect('/portal');
});

// Language switcher (available to everyone, even guests)
$router->get('/lang/{locale}', 'LocaleController@set');

// Customer-facing public auth (no middleware needed)
$router->get('/signup',  'CustomerAuthController@showSignup');
$router->post('/signup', 'CustomerAuthController@signup');
$router->get('/login',   'CustomerAuthController@showLogin');
$router->post('/login',  'CustomerAuthController@login');
$router->get('/logout',  'CustomerAuthController@logout');

// Customer dashboard (session-gated inline in controller)
$router->get('/my',           'CustomerDashboardController@index');
$router->get('/my/profile',   'CustomerDashboardController@profile');
$router->post('/my/profile',  'CustomerDashboardController@updateProfile');
$router->get('/my/redeem',    'RedemptionController@customerCreate');
$router->post('/my/redeem',   'RedemptionController@store');

// Auth (guests only)
$router->group(['middleware' => ['GuestMiddleware']], function ($r) {
    $r->get('/portal',  'AuthController@showLogin');
    $r->post('/portal', 'AuthController@login');
});

// Logout (any authed user)
$router->group(['middleware' => ['AuthMiddleware']], function ($r) {
    $r->post('/portal/exit', 'AuthController@logout');

    // Dashboard
    $r->get('/console', 'DashboardController@index');

    // Customers (everyone authed can view; create/edit gated by permission)
    $r->get('/ledger/customers',           'CustomerController@index');
    $r->get('/ledger/customers/new',       'CustomerController@create');
    $r->get('/ledger/customers/create',    'CustomerController@create');
    $r->post('/ledger/customers',          'CustomerController@store');
    $r->get('/ledger/customers/{id}',      'CustomerController@show');
    $r->get('/ledger/customers/{id}/edit', 'CustomerController@edit');
    $r->post('/ledger/customers/{id}',     'CustomerController@update');
    $r->post('/ledger/customers/{id}/destroy', 'CustomerController@destroy');

    // Manual transaction add/delete
    $r->post('/ledger/transactions',           'TransactionController@store');
    $r->post('/ledger/transactions/{id}/destroy', 'TransactionController@destroy');

    // Profile (own account)
    $r->get('/profile',  'ProfileController@show');
    $r->post('/profile', 'ProfileController@update');
});

// Manager-only (superadmin/admin/staff)
$router->group(['middleware' => ['ManagerMiddleware']], function ($r) {
    // Imports
    $r->get('/intake',                'ImportController@index');
    $r->get('/intake/new',            'ImportController@create');
    $r->post('/intake',               'ImportController@preview');
    $r->post('/intake/confirm',       'ImportController@store');
    $r->get('/intake/{id}',           'ImportController@show');
    $r->post('/intake/{id}/destroy',  'ImportController@destroy');

    // Exports
    $r->get('/payload/customers',     'ExportController@customers');
    $r->get('/payload/transactions',  'ExportController@transactions');
    $r->get('/payload/redemptions',   'ExportController@redemptions');
    $r->get('/payload/template',      'ExportController@template');

    // HEAT Events catalog
    $r->get('/catalog',                  'HeatEventController@index');
    $r->get('/catalog/pricing',          'HeatEventController@pricing');
    $r->post('/catalog/pricing',         'HeatEventController@pricingUpdate');
    $r->get('/catalog/new',              'HeatEventController@create');
    $r->post('/catalog',                 'HeatEventController@store');
    $r->get('/catalog/{id}',             'HeatEventController@show');
    $r->get('/catalog/{id}/edit',        'HeatEventController@edit');
    $r->post('/catalog/{id}',            'HeatEventController@update');
    $r->post('/catalog/{id}/clone',      'HeatEventController@cloneEvent');
    $r->post('/catalog/{id}/destroy',    'HeatEventController@destroy');

    // Redemptions
    $r->get('/redemptions',                  'RedemptionController@index');
    $r->get('/redeem',                       'RedemptionController@create');
    $r->post('/redemptions',                 'RedemptionController@store');
    $r->get('/redemptions/{id}',             'RedemptionController@show');
    $r->post('/redemptions/{id}/approve',    'RedemptionController@approve');
    $r->post('/redemptions/{id}/cancel',     'RedemptionController@cancel');

    // Customer approvals (registered customers awaiting admin OK)
    $r->get('/approvals',                    'CustomerApprovalController@index');
    $r->post('/approvals/{id}/approve',      'CustomerApprovalController@approve');
    $r->post('/approvals/{id}/reject',       'CustomerApprovalController@reject');
});

// Superadmin-only
$router->group(['middleware' => ['SuperAdminMiddleware']], function ($r) {
    $r->get('/vault',                 'UserController@index');
    $r->get('/vault/new',             'UserController@create');
    $r->get('/vault/create',          'UserController@create');
    $r->post('/vault',                'UserController@store');
    $r->get('/vault/{id}/edit',       'UserController@edit');
    $r->post('/vault/{id}',           'UserController@update');
    $r->post('/vault/{id}/destroy',   'UserController@destroy');
    $r->post('/vault/{id}/remove',    'UserController@destroy');

    // Settings
    $r->get('/settings',        'SettingController@index');
    $r->post('/settings',       'SettingController@update');
    $r->post('/settings/wipe',  'SettingController@wipe');

    // Activity log
    $r->get('/logs', 'ActivityLogController@index');
});
