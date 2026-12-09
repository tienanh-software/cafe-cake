<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AdminAuthController.php';

$page = trim((string)($_GET['page'] ?? 'home'));

// ============================================================
// ROUTES
// ============================================================

$routes = [

    // ================= CLIENT =================

'home' => [
    'controller' => 'ProductController',
    'action' => 'index',
    'public' => true,
],
'scan_qr' => [
    'controller' => 'AdminTableController',
    'action' => 'scanQr',
    'public' => true,
],

// 'add_to_cart' => [
//     'controller' => 'OrderController',
//     'action' => 'addToCart',
//     'public' => true,
// ],
'api_admin_tables_stream' => [
    'controller' => 'AdminTableController',
    'action' => 'apiAdminTablesStream',
],
'order' => [
    'controller' => 'OrderController',
    'action' => 'index',
    'public' => true,
],
'cart' => [
    'controller' => 'OrderController',
    'action' => 'cart',
    'public' => true,
],

'updateCart' => [
    'controller' => 'OrderController',
    'action' => 'updateCart',
    'public' => true,
],
'detail' => [
    'controller' => 'ProductController',
    'action' => 'detail',
    'public' => true,
],
'filter' => [
    'controller' => 'ProductController',
    'action' => 'filterByCategory',
    'public' => true,
],
'updateCart' => [
    'controller' => 'OrderController',
    'action' => 'updateCart',
    'public' => true,
],
'search' => [
    'controller' => 'ProductController',
    'action' => 'search',
    'public' => true,
],
    'tracking' => [
        'controller' => 'OrderController',
        'action' => 'tracking',
    ],
    
'checkout' => [
    'controller' => 'OrderController',
    'action' => 'checkout',
    'public' => true,
],

'placeOrder' => [
    'controller' => 'OrderController',
    'action' => 'placeOrder',
    'public' => true,
],

    // ================= TABLE API =================

    'api_table_heartbeat' => [
        'controller' => 'AdminTableController',
        'action' => 'apiHeartbeat',
    ],

    'api_table_leave' => [
        'controller' => 'AdminTableController',
        'action' => 'apiLeave',
    ],

    // ================= ADMIN AUTH =================

    'admin' => [
        'redirect' => 'index.php?page=admin_tables',
        'auth' => true,
    ],

    'admin_login' => [
        'controller' => 'AdminAuthController',
        'action' => 'showLogin',
        'public' => true,
    ],

    'admin_login_post' => [
        'controller' => 'AdminAuthController',
        'action' => 'login',
        'public' => true,
    ],

    'admin_register' => [
        'controller' => 'AdminAuthController',
        'action' => 'showRegister',
        'public' => true,
    ],

    'admin_register_post' => [
        'controller' => 'AdminAuthController',
        'action' => 'register',
        'public' => true,
    ],

    'admin_logout' => [
        'controller' => 'AdminAuthController',
        'action' => 'logout',
        'auth' => true,
    ],

    // ================= ADMIN STAFF =================

    'admin_staff' => [
        'controller' => 'AdminAuthController',
        'action' => 'listStaff',
        'auth' => true,
        'admin' => true,
    ],

    'admin_staff_status' => [
        'controller' => 'AdminAuthController',
        'action' => 'toggleStaffStatus',
        'auth' => true,
        'admin' => true,
    ],

    // ================= ADMIN TABLES =================

    'admin_tables' => [
        'controller' => 'AdminTableController',
        'action' => 'index',
        'auth' => true,
    ],

    'admin_table_store' => [
        'controller' => 'AdminTableController',
        'action' => 'store',
        'auth' => true,
    ],

    'admin_table_regen' => [
        'controller' => 'AdminTableController',
        'action' => 'regenerateQr',
        'auth' => true,
    ],

    'admin_table_status' => [
        'controller' => 'AdminTableController',
        'action' => 'changeStatus',
        'auth' => true,
    ],

    'admin_table_delete' => [
        'controller' => 'AdminTableController',
        'action' => 'delete',
        'auth' => true,
    ],

    'admin_tables_stream' => [
        'controller' => 'AdminTableController',
        'action' => 'apiAdminTablesStream',
        'auth' => true,
    ],
];

// ============================================================
// 1. CHECK ROUTE
// ============================================================

if (!isset($routes[$page])) {
    http_response_code(404);
    exit('404 - Không tìm thấy route: ' . htmlspecialchars($page));
}

$route = $routes[$page];

// ============================================================
// 2. AUTHENTICATION
// ============================================================

if (!empty($route['auth'])) {
    AdminAuthController::requireAuth();
}

// ============================================================
// 3. AUTHORIZATION
// ============================================================

if (!empty($route['admin'])) {
    AdminAuthController::requireAdminRole();
}

// ============================================================
// 4. REDIRECT
// ============================================================

if (!empty($route['redirect'])) {
    header('Location: ' . $route['redirect']);
    exit;
}

// ============================================================
// 5. CONTROLLER DISPATCHER
// ============================================================

if (isset($route['controller'], $route['action'])) {

    $controllerName = $route['controller'];
    $actionName = $route['action'];

    $controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';

    if (!file_exists($controllerFile)) {
        http_response_code(500);
        exit('Không tìm thấy controller: ' . $controllerName);
    }

    require_once $controllerFile;

    if (!class_exists($controllerName)) {
        http_response_code(500);
        exit('Controller class không tồn tại.');
    }

    $controller = new $controllerName();

    if (!method_exists($controller, $actionName)) {
        http_response_code(500);
        exit('Action không tồn tại: ' . $actionName);
    }

    $controller->$actionName();
    exit;
}

http_response_code(500);
exit('Lỗi cấu hình Router.');