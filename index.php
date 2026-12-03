<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (strpos($user_agent, 'ELB-HealthChecker') !== false) {
    http_response_code(200);
    echo "OK";
    exit();
}

// Clean routing based on request URI path
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($request_uri, PHP_URL_PATH);
$route = trim(strtolower($path ?? ''), '/');

// Clean URLs for Privacy Policies
// 1. Direct Index Cloud Privacy Policy
if (in_array($route, ['privacy_policy_index_cloud', 'privacy-cloud', 'index-cloud-privacy'])) {
    require_once __DIR__ . '/privacy_policy_index_cloud.php';
    exit();
}

// 2. Direct Index Care Privacy Policy
if (in_array($route, ['privacy-care', 'privacy_policy_index_care', 'index-care-privacy', 'privacy-policy-care'])) {
    require_once __DIR__ . '/privacy_policy_index_care.php';
    exit();
}

// 3. Privacy Policy Hub (Shows both Index Cloud & Index Care)
if (in_array($route, ['privacy', 'privacy-policy', 'privacy_policy', 'privacy-policies', 'all-policies'])) {
    require_once __DIR__ . '/privacy_policy.php';
    exit();
}

// Clean URLs for Terms and Conditions
if (in_array($route, ['terms', 'terms-and-conditions', 'terms_and_conditions'])) {
    require_once __DIR__ . '/terms_and_conditions.php';
    exit();
}

// Clean URLs for Account Deletion
if (in_array($route, ['delete-account', 'account-deletion', 'account_deletion']) || 
    (isset($_GET['page']) && $_GET['page'] === 'delete-account')) {
    require_once __DIR__ . '/account_deletion.php';
    exit();
}

// Clean URLs for Login
if ($route === 'login') {
    require_once __DIR__ . '/login.php';
    exit();
}
if (in_array($route, ['login_new', 'login_new.php'], true)) {
    header("Location: /login", true, 301);
    exit();
}

header("Location: /login");
exit();
