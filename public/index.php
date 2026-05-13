<?php
declare(strict_types=1);

// Autoloader
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Load settings from DB (after autoload)
if (file_exists(dirname(__DIR__) . '/.env')) {
    $lines = file(dirname(__DIR__) . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v);
        putenv(trim($k) . '=' . trim($v));
    }
}

function env(string $key, mixed $default = null): mixed {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// Session setup
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_start();

// Helpers
function h(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals(csrf_token(), $token)) { http_response_code(419); die('CSRF mismatch.'); }
    }
}

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// CSRF for POST (except webhooks)
if ($method === 'POST' && !in_array($uri, ['/payment/webhook', '/payment/paypal-ipn'])) {
    csrf_verify();
}

// Route map
try {
    match(true) {
        // ── Public ──────────────────────────────────────────────────
        $uri === '/' => fn() => header('Location: /dashboard'),

        // Auth
        $uri === '/auth/login'            && $method === 'GET'  => fn() => (new \KYC\Controllers\AuthController())->showLogin(),
        $uri === '/auth/login'            && $method === 'POST' => fn() => (new \KYC\Controllers\AuthController())->login(),
        $uri === '/auth/register'         && $method === 'GET'  => fn() => (new \KYC\Controllers\AuthController())->showRegister(),
        $uri === '/auth/register'         && $method === 'POST' => fn() => (new \KYC\Controllers\AuthController())->register(),
        $uri === '/auth/verify-email'                           => fn() => (new \KYC\Controllers\AuthController())->verifyEmail(),
        $uri === '/auth/forgot-password'  && $method === 'GET'  => fn() => (new \KYC\Controllers\AuthController())->showForgotPassword(),
        $uri === '/auth/forgot-password'  && $method === 'POST' => fn() => (new \KYC\Controllers\AuthController())->forgotPassword(),
        $uri === '/auth/reset-password'   && $method === 'GET'  => fn() => (new \KYC\Controllers\AuthController())->showResetPassword(),
        $uri === '/auth/reset-password'   && $method === 'POST' => fn() => (new \KYC\Controllers\AuthController())->resetPassword(),
        $uri === '/auth/logout'                                  => fn() => (new \KYC\Controllers\AuthController())->logout(),

        // User
        $uri === '/dashboard'                                    => fn() => (new \KYC\Controllers\KycController())->dashboard(),
        $uri === '/kyc/start'                                    => fn() => (new \KYC\Controllers\KycController())->startApplication(),
        (bool)preg_match('#^/kyc/step/(\d)$#', $uri, $m) && $method === 'GET'  => fn() => (new \KYC\Controllers\KycController())->step((int)$m[1]),
        (bool)preg_match('#^/kyc/step/(\d)$#', $uri, $m) && $method === 'POST' => fn() => (new \KYC\Controllers\KycController())->saveStep((int)$m[1]),
        $uri === '/kyc/submit'            && $method === 'POST'  => fn() => (new \KYC\Controllers\KycController())->submit(),
        $uri === '/kyc/status'                                   => fn() => (new \KYC\Controllers\KycController())->status(),

        // Payment
        $uri === '/payment/plans'                                => fn() => (new \KYC\Controllers\PaymentController())->plans(),
        (bool)preg_match('#^/payment/checkout/(\d+)$#', $uri, $m) => fn() => (new \KYC\Controllers\PaymentController())->checkout((int)$m[1]),
        $uri === '/payment/create-intent' && $method === 'POST'  => fn() => (new \KYC\Controllers\PaymentController())->createIntent(),
        $uri === '/payment/success'                              => fn() => (new \KYC\Controllers\PaymentController())->success(),
        $uri === '/payment/paypal-create' && $method === 'POST'  => fn() => (new \KYC\Controllers\PaymentController())->createPaypalOrder(),
        $uri === '/payment/paypal-success'                       => fn() => (new \KYC\Controllers\PaymentController())->paypalSuccess(),
        $uri === '/payment/paypal-cancel'                        => fn() => (new \KYC\Controllers\PaymentController())->paypalCancel(),
        $uri === '/payment/webhook'       && $method === 'POST'  => fn() => (new \KYC\Controllers\PaymentController())->webhook(),

        // ── Admin ───────────────────────────────────────────────────
        $uri === '/admin' || $uri === '/admin/'                  => fn() => (new \KYC\Controllers\Admin\DashboardController())->index(),
        $uri === '/admin/applications'                           => fn() => (new \KYC\Controllers\Admin\DashboardController())->applications(),
        (bool)preg_match('#^/admin/applications/(\d+)$#', $uri, $m) && $method === 'GET' => fn() => (new \KYC\Controllers\Admin\DashboardController())->viewApplication((int)$m[1]),
        $uri === '/admin/review'          && $method === 'POST'  => fn() => (new \KYC\Controllers\Admin\DashboardController())->review(),
        $uri === '/admin/users'                                  => fn() => (new \KYC\Controllers\Admin\DashboardController())->users(),
        $uri === '/admin/payments'                               => fn() => (new \KYC\Controllers\Admin\DashboardController())->payments(),
        $uri === '/admin/audit-log'                              => fn() => (new \KYC\Controllers\Admin\DashboardController())->auditLog(),
        $uri === '/admin/audit-log/export'                       => fn() => (new \KYC\Controllers\Admin\DashboardController())->exportAuditLog(),

        // Settings
        $uri === '/admin/settings'                               => fn() => (new \KYC\Controllers\Admin\SettingsController())->index(),
        $uri === '/admin/settings/save'   && $method === 'POST'  => fn() => (new \KYC\Controllers\Admin\SettingsController())->save(),
        $uri === '/admin/settings/plans'                         => fn() => (new \KYC\Controllers\Admin\SettingsController())->plans(),
        $uri === '/admin/settings/plans/save' && $method === 'POST' => fn() => (new \KYC\Controllers\Admin\SettingsController())->savePlan(),
        $uri === '/admin/settings/plans/delete' && $method === 'POST' => fn() => (new \KYC\Controllers\Admin\SettingsController())->deletePlan(),
        $uri === '/admin/settings/compliance'                    => fn() => (new \KYC\Controllers\Admin\SettingsController())->compliance(),
        $uri === '/admin/settings/compliance/save' && $method === 'POST' => fn() => (new \KYC\Controllers\Admin\SettingsController())->saveCountry(),

        // 404
        default => function() {
            http_response_code(404);
            echo '<!DOCTYPE html><html><body style="font-family:sans-serif;text-align:center;padding:60px"><h1 style="font-size:48px">404</h1><p>Page not found</p><a href="/">Home</a></body></html>';
        },
    })();
} catch (\Throwable $e) {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;text-align:center;padding:60px">
        <h1>500 — Server Error</h1>
        <p>' . (env('APP_DEBUG') ? h($e->getMessage()) : 'Something went wrong.') . '</p>
    </body></html>';
}
