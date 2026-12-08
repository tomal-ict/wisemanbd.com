<?php
/**
 * Wiseman BD - Unified Root Gateway (index.php)
 *
 * Root layout:
 *   backend/   -> Laravel 8 Core, Admin Panel, Payment Gateways & Encrypted Storefront API
 *   frontend/  -> React (Vite) Client Storefront SPA
 *   index.php  -> Single-Domain Gateway & Cryptographic Boot Issuer
 */

declare(strict_types=1);

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath  = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\') ? '' : rtrim($scriptDir, '/');

$reqUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$routePath  = $reqUriPath;
if ($basePath !== '' && strpos($reqUriPath, $basePath) === 0) {
    $routePath = substr($reqUriPath, strlen($basePath));
}
$routePath = '/' . ltrim((string) $routePath, '/');
$method    = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/**
 * Helper to serve static asset cleanly when Apache mod_rewrite is bypassed (e.g. PHP CLI/built-in server).
 */
$serveStaticIfExists = static function (string $filePath): bool {
    $real = realpath($filePath);
    if ($real === false || !is_file($real)) {
        return false;
    }
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    $mimeMap = [
        'css'   => 'text/css; charset=utf-8',
        'js'    => 'application/javascript; charset=utf-8',
        'mjs'   => 'application/javascript; charset=utf-8',
        'json'  => 'application/json; charset=utf-8',
        'svg'   => 'image/svg+xml',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'webp'  => 'image/webp',
        'gif'   => 'image/gif',
        'ico'   => 'image/x-icon',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'otf'   => 'font/otf',
        'map'   => 'application/json',
        'txt'   => 'text/plain; charset=utf-8',
    ];
    header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=604800');
    readfile($real);
    return true;
};

if (preg_match('#^/public/(.+)$#', $routePath, $m)) {
    $candidate = __DIR__ . '/backend/public/' . str_replace('..', '', $m[1]);
    if ($serveStaticIfExists($candidate)) {
        exit;
    }
}
if (preg_match('#^/sp-assets/(.+)$#', $routePath, $m)) {
    $candidate = __DIR__ . '/frontend/dist/sp-assets/' . str_replace('..', '', $m[1]);
    if ($serveStaticIfExists($candidate)) {
        exit;
    }
}
if ($routePath === '/favicon.ico' && $serveStaticIfExists(__DIR__ . '/backend/public/favicon.ico')) {
    exit;
}

/**
 * Determine if request belongs to Laravel Backend (API, Admin, Seller, POS, Uploader, Payment Gateways).
 */
$backendPrefixes = '#^/(' . implode('|', [
    'api',
    'admin',
    'aiz-uploader',
    'seller',
    'pos',
    'delivery-boy',
    'affiliate',
    'refund-request',
    'club-point',
    'auction',
    'wholesale',
    'update',
    'demo',
    'convert_assets',
    'convert_category',
    'convert_tax',
    'insert_product_variant_forcefully',
    'update_seller_id_in_orders',
    'migrate_attribute_values',
    'refresh-csrf',
    'logout',
    'email',
    'verification-confirmation',
    'email_change',
    'password',
    'language',
    'currency',
    'social-login',
    'payment-redirect',
    'paypal',
    'stripe',
    'sslcommerz',
    'paytm',
    'bkash',
    'nagad',
    'aamarpay',
    'razorpay',
    'rozer',
    'instamojo',
    'paystack',
    'payhere',
    'ngenius',
    'iyzico',
    'payku',
    'mercadopago',
    'vogue-pay',
    'toyyibpay',
    'authorizenet',
    'dopay',
    'flutterwave',
    'payfast',
    'mpesa',
    'offline-payment',
    'pay-with-wallet',
    'sanctum',
    'broadcasting',
    'products',
    'orders',
    'invoice',
    'reviews',
    'withdraw_requests',
    'withdraw_requests_all',
    'withdraw_request',
    'conversations',
    'messages',
    'product-bulk-upload',
    'bulk-product-upload',
    'product-csv-download',
    'vendor-product-csv-download',
    'bulk-upload',
    'product-bulk-export',
    'digitalproducts',
    'commission-log',
    'coupon/get_form',
    'coupon/get_form_edit',
    'mobile-page',
    'sitemap\.xml',
    'clear-cache',
]) . ')(/|$)#i';

$isBackendRequest = preg_match($backendPrefixes, $routePath) === 1
    || ($method !== 'GET' && $method !== 'HEAD');

if ($isBackendRequest) {
    chdir(__DIR__ . '/backend');
    require __DIR__ . '/backend/index.php';
    exit;
}

/**
 * Client-Side Storefront: Serve Built React SPA (frontend/dist/index.html)
 * with pre-signed AES-256-GCM transport boot credentials (zero extra handshake latency).
 */
$distHtmlPath = __DIR__ . '/frontend/dist/index.html';
if (!is_file($distHtmlPath)) {
    // Graceful fallback to Laravel if frontend build does not exist yet
    chdir(__DIR__ . '/backend');
    require __DIR__ . '/backend/index.php';
    exit;
}

/**
 * Extract raw APP_KEY bytes from backend/.env without booting Laravel kernel.
 */
$resolveRawAppKey = static function (): string {
    $envPath = __DIR__ . '/backend/.env';
    if (!is_file($envPath)) {
        return 'wiseman-fallback-dev-key-32bytes!!';
    }
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || $trimmed[0] === '#') {
            continue;
        }
        if (stripos($trimmed, 'APP_KEY=') === 0) {
            $val = trim(substr($trimmed, 8));
            $val = trim($val, "\"'");
            if (stripos($val, 'base64:') === 0) {
                $decoded = base64_decode(substr($val, 7), true);
                if ($decoded !== false && $decoded !== '') {
                    return $decoded;
                }
            }
            return $val !== '' ? $val : 'wiseman-fallback-dev-key-32bytes!!';
        }
    }
    return 'wiseman-fallback-dev-key-32bytes!!';
};

$rawKey = $resolveRawAppKey();
$ts     = (string) time();
$nonce  = bin2hex(random_bytes(16));
$seed   = hash_hmac('sha256', 'wm-transport-v1', $rawKey);
$sig    = hash_hmac('sha256', $ts . '.' . $nonce, $rawKey);
$token  = $ts . '.' . $nonce . '.' . $sig;

$bootPayload = [
    'base'    => $basePath,
    'apiBase' => $basePath . '/api/v3',
    'pubBase' => $basePath . '/public',
    'token'   => $token,
    'seed'    => $seed,
    'ts'      => (int) $ts,
    'nonce'   => $nonce,
];

$html = file_get_contents($distHtmlPath);
if ($html === false) {
    http_response_code(500);
    echo 'Unable to load storefront.';
    exit;
}

// Rewrite relative ./sp-assets/ links cleanly when served from nested URLs (e.g. /product/slug or /1_Asystem/wisemanbd.com/landing/1)
$assetPrefix = $basePath . '/sp-assets/';
$html = str_replace(['"./sp-assets/', "'./sp-assets/", '"/sp-assets/', "'/sp-assets/"], ['"' . $assetPrefix, "'" . $assetPrefix, '"' . $assetPrefix, "'" . $assetPrefix], $html);

$faviconUrl = htmlspecialchars($basePath . '/public/uploads/all/favicon.png', ENT_QUOTES, 'UTF-8');
$appleIconUrl = htmlspecialchars($basePath . '/public/uploads/all/apple-touch-icon.png', ENT_QUOTES, 'UTF-8');
$icoUrl = htmlspecialchars($basePath . '/favicon.ico', ENT_QUOTES, 'UTF-8');

$bootJson = json_encode($bootPayload, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$headInjection = <<<HTML
<link rel="icon" type="image/png" href="{$faviconUrl}">
<link rel="shortcut icon" href="{$icoUrl}">
<link rel="apple-touch-icon" href="{$appleIconUrl}">
<script>window.__WM_BOOT__={$bootJson};</script>
HTML;

$html = str_replace('</head>', $headInjection . "\n</head>", $html);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

echo $html;
