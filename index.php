<?php
// TakaStrategist — Single Entry Point Router

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

// Helpers

function sendJson(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function serveHtml(string $file): void
{
    $path = __DIR__ . '/html/' . $file;
    if (!file_exists($path)) {
        http_response_code(404);
        echo '<h1>404 — Page not found</h1>';
        exit;
    }
    readfile($path);
    exit;
}

function isAjax(): bool
{
    return (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
        (isset($_SERVER['HTTP_ACCEPT']) &&
            str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
    );
}

// Parse request

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri = str_replace('\\', '/', $requestUri);
$requestUri = rawurldecode($requestUri);

$scriptName = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$path       = '/' . ltrim(substr($requestUri, strlen($scriptName)), '/');

$segments = array_values(array_filter(explode('/', $path), fn($s) => $s !== ''));

$route  = $segments[0] ?? '';
$sub    = $segments[1] ?? '';
$subsub = $segments[2] ?? '';

// Public routes (no auth required)
$publicRoutes = [
    '',
    'login',
    'register',
    'get-started',
    'about',
    'contact',
    'privacy',
    'terms',
    'forgot',
    'verify-email'
];

// API route to controller file mapping
$apiRoutes = [
    'api/check-auth'           => 'controller/check_auth.php',
    'api/login'                => 'controller/handle_login.php',
    'api/logout'               => 'controller/handle_logout.php',
    'api/register'             => 'controller/handle_register.php',
    'api/transaction'          => 'controller/handle_transaction.php',
    'api/budget'               => 'controller/handle_budget.php',
    'api/budget-overview'      => 'controller/get_budget_overview.php',
    'api/dashboard'            => 'controller/get_dashboard_data.php',
    'api/analytics'            => 'controller/get_analytics.php',
    'api/categories'           => 'controller/get_categories.php',
    'api/profile'              => 'controller/handle_profile.php',
    'api/contact'              => 'controller/handle_contact.php',
    'api/forgot'               => 'controller/handle_forgot.php',
    'api/verify-email'         => 'controller/handle_verify_email.php',
    'api/resend-verification'  => 'controller/handle_verify_email.php',
    'api/admin/login'          => 'controller/admin_login.php',
    'api/admin/logout'         => 'controller/admin_logout.php',
    'api/admin/users'          => 'controller/get_all_users.php',
    'api/admin/messages'       => 'controller/get_all_messages.php',
    'api/admin/delete-user'    => 'controller/delete_user.php',
    'api/admin/delete-message' => 'controller/delete_message.php',
];

// Page route to HTML file mapping
$pageRoutes = [
    ''             => 'get-started.html',
    'dashboard'    => 'index.html',
    'login'        => 'login.html',
    'register'     => 'register.html',
    'get-started'  => 'get-started.html',
    'forgot'       => 'forgot.html',
    'analytics'    => 'analytics.html',
    'profile'      => 'profile.html',
    'budget-goals' => 'budget-goals.html',
    'about'        => 'about.html',
    'contact'      => 'contact.html',
    'privacy'      => 'privacy.html',
    'terms'        => 'terms.html',
    'admin'        => 'admin-dashboard.html',
    'admin/login'  => 'admin-login.html',
];

// Resolve full route key (supports up to 3 segments: api/admin/action)
if ($route === 'api' && $sub && $subsub) {
    $fullRoute = "$route/$sub/$subsub";
} else {
    $fullRoute = $route . ($sub ? "/$sub" : '');
}

// Handle API requests
if ($route === 'api') {
    if (isset($apiRoutes[$fullRoute])) {
        $controllerFile = __DIR__ . '/' . $apiRoutes[$fullRoute];
        if (file_exists($controllerFile)) {
            require $controllerFile;
            exit;
        }
    }
    sendJson(['success' => false, 'message' => 'API endpoint not found'], 404);
}

// Auth guard for protected pages
$isPublic = in_array($route, $publicRoutes);

if (!$isPublic && $route !== 'admin') {
    if (!SessionManager::isLoggedIn()) {
        if (isAjax()) {
            sendJson(['authenticated' => false, 'message' => 'Please log in'], 401);
        }
        header('Location: ' . $scriptName . '/login');
        exit;
    }
}

if ($route === 'admin' && $sub !== 'login') {
    if (!SessionManager::isAdminLoggedIn()) {
        header('Location: ' . $scriptName . '/admin/login');
        exit;
    }
}

// verify-email is handled by a controller on GET (redirects after verifying)
if ($route === 'verify-email') {
    $controllerFile = __DIR__ . '/controller/handle_verify_email.php';
    if (file_exists($controllerFile)) {
        require $controllerFile;
        exit;
    }
}

// Serve HTML page
if (isset($pageRoutes[$fullRoute])) {
    serveHtml($pageRoutes[$fullRoute]);
}
if (isset($pageRoutes[$route])) {
    serveHtml($pageRoutes[$route]);
}

// 404 fallback
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>404 — TakaStrategist</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }

        .box {
            text-align: center;
        }

        h1 {
            font-size: 5rem;
            font-weight: 800;
            color: #6366f1;
            margin: 0;
        }

        p {
            color: #94a3b8;
            font-size: 1.1rem;
            margin: 12px 0 24px;
        }

        a {
            background: #6366f1;
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        a:hover {
            background: #4f46e5;
        }
    </style>
</head>

<body>
    <div class="box">
        <h1>404</h1>
        <p>Page not found</p>
        <a href="/">Go Home</a>
    </div>
</body>

</html>