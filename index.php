<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AdminAuthController.php';

$page = trim((string)($_GET['page'] ?? $_GET['action'] ?? 'home'));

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

'add_to_cart' => [
    'controller' => 'OrderController',
    'action' => 'addToCart',
    'public' => true,
],
'order' => [
    'controller' => 'ProductController',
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
'search' => [
    'controller' => 'ProductController',
    'action' => 'search',
    'public' => true,
],
    'tracking' => [
        'controller' => 'OrderController',
        'action' => 'tracking',
        'public' => true,
    ],
    'apiTrackingStatus' => [
        'controller' => 'OrderController',
        'action' => 'apiTrackingStatus',
        'public' => true,
    ],
    'api_check_voucher' => [
        'controller' => 'OrderController',
        'action' => 'apiCheckVoucher',
        'public' => true,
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

    // ================= BARISTA / KDS & CASHIER =================

    'kds' => [
        'controller' => 'OrderController',
        'action' => 'kds',
        'auth' => true,
    ],
    'markReady' => [
        'controller' => 'OrderController',
        'action' => 'markReady',
        'auth' => true,
    ],
    'floorMap' => [
        'controller' => 'OrderController',
        'action' => 'floorMap',
        'auth' => true,
    ],
    'confirmTakeawayPayment' => [
        'controller' => 'OrderController',
        'action' => 'confirmTakeawayPayment',
        'auth' => true,
    ],
    'clearTable' => [
        'controller' => 'OrderController',
        'action' => 'clearTable',
        'auth' => true,
    ],

    // ================= ADMIN PRODUCTS & CATEGORIES =================

    'admin_categories' => [
        'controller' => 'AdminProductController',
        'action' => 'categories',
        'auth' => true,
        'admin' => true,
    ],
    'admin_variants' => [
        'controller' => 'AdminProductController',
        'action' => 'variants',
        'auth' => true,
        'admin' => true,
    ],
    'admin_products' => [
        'controller' => 'AdminProductController',
        'action' => 'index',
        'auth' => true,
        'admin' => true,
    ],
    'admin_product_store' => [
        'controller' => 'AdminProductController',
        'action' => 'storeProduct',
        'auth' => true,
        'admin' => true,
    ],
    'admin_product_update' => [
        'controller' => 'AdminProductController',
        'action' => 'updateProduct',
        'auth' => true,
        'admin' => true,
    ],
    'admin_product_delete' => [
        'controller' => 'AdminProductController',
        'action' => 'deleteProduct',
        'auth' => true,
        'admin' => true,
    ],
    'admin_category_store' => [
        'controller' => 'AdminProductController',
        'action' => 'storeCategory',
        'auth' => true,
        'admin' => true,
    ],
    'admin_category_update' => [
        'controller' => 'AdminProductController',
        'action' => 'updateCategory',
        'auth' => true,
        'admin' => true,
    ],
    'admin_category_delete' => [
        'controller' => 'AdminProductController',
        'action' => 'deleteCategory',
        'auth' => true,
        'admin' => true,
    ],
    'admin_variant_store' => [
        'controller' => 'AdminProductController',
        'action' => 'storeVariant',
        'auth' => true,
        'admin' => true,
    ],
    'admin_variant_update' => [
        'controller' => 'AdminProductController',
        'action' => 'updateVariant',
        'auth' => true,
        'admin' => true,
    ],
    'admin_variant_delete' => [
        'controller' => 'AdminProductController',
        'action' => 'deleteVariant',
        'auth' => true,
        'admin' => true,
    ],

    // ================= ADMIN ORDERS & REVENUE =================

    'admin_dashboard' => [
        'controller' => 'AdminOrderController',
        'action' => 'dashboard',
        'auth' => true,
    ],
    'admin_orders' => [
        'controller' => 'AdminOrderController',
        'action' => 'index',
        'auth' => true,
    ],
    'admin_order_status' => [
        'controller' => 'AdminOrderController',
        'action' => 'updateStatus',
        'auth' => true,
    ],
    'admin_order_payment' => [
        'controller' => 'AdminOrderController',
        'action' => 'updatePaymentStatus',
        'auth' => true,
    ],
    'admin_order_cancel' => [
        'controller' => 'AdminOrderController',
        'action' => 'cancel',
        'auth' => true,
    ],

    // ================= ADMIN VOUCHERS & PROMOTIONS =================

    'admin_promos' => [
        'controller' => 'AdminPromoController',
        'action' => 'index',
        'auth' => true,
        'admin' => true,
    ],
    'admin_voucher_store' => [
        'controller' => 'AdminPromoController',
        'action' => 'storeVoucher',
        'auth' => true,
        'admin' => true,
    ],
    'admin_voucher_status' => [
        'controller' => 'AdminPromoController',
        'action' => 'toggleVoucherStatus',
        'auth' => true,
        'admin' => true,
    ],
    'admin_voucher_delete' => [
        'controller' => 'AdminPromoController',
        'action' => 'deleteVoucher',
        'auth' => true,
        'admin' => true,
    ],
    'admin_combo_store' => [
        'controller' => 'AdminPromoController',
        'action' => 'storeCombo',
        'auth' => true,
        'admin' => true,
    ],
    'admin_combo_delete' => [
        'controller' => 'AdminPromoController',
        'action' => 'deleteCombo',
        'auth' => true,
        'admin' => true,
    ],
    'admin_promo_store' => [
        'controller' => 'AdminPromoController',
        'action' => 'storePromo',
        'auth' => true,
        'admin' => true,
    ],
    'admin_promo_delete' => [
        'controller' => 'AdminPromoController',
        'action' => 'deletePromo',
        'auth' => true,
        'admin' => true,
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