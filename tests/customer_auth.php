<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';
$pdo = $container->make(PDO::class);
$sql = file_get_contents(ROOT_PATH . '/database/migrations/2026_12_22_create_customers.sql');
foreach (explode(';', trim($sql, ";\r\n ")) as $statement) {
    $pdo->exec(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $statement));
}
ini_set('session.save_path', sys_get_temp_dir());
$auth = $container->make(CustomerSession::class);
$controller = $container->make(AuthController::class);
function checkAuth(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
}
function submit(AuthController $controller, string $action, array $fields): string
{
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = $action === 'register' ? '/vi/dang-ky' : '/vi/dang-nhap';
    $_POST = $fields + ['_csrf' => $_SESSION['customer_csrf'] ??= bin2hex(random_bytes(32))];
    http_response_code(200);
    ob_start();
    $controller->$action();
    return ob_get_clean();
}
$auth->open();
$auth->rememberDestination('/vi/san-pham?q=abc');
$auth->rememberDestination('https://example.org');
$auth->rememberDestination('//example.org');
$auth->rememberDestination('/vi/dang-ky');
checkAuth($auth->takeDestination() === APP_URL . '/vi/san-pham?q=abc', 'internal destination survives invalid alternatives');
$fields = ['full_name' => 'Customer Test', 'email' => ' TEST@EXAMPLE.COM ', 'password' => 'test-password',
    'password_confirmation' => 'test-password', 'customer_id' => 999999];
foreach (['email' => 'invalid', 'password' => 'short', 'password_confirmation' => 'mismatch', 'full_name' => ''] as $key => $invalid) {
    $html = submit($controller, 'register', [$key => $invalid] + $fields);
    checkAuth(http_response_code() === 422 && str_contains($html, 'id="error-' . $key . '"') && !str_contains($html, 'value="test-password"'), $key);
}
submit($controller, 'register', ['_csrf' => 'wrong'] + $fields);
checkAuth(http_response_code() === 403 && !$auth->currentCustomer(), 'CSRF');
foreach (['full_name' => "\xff", 'email' => "test@example.com\0", 'password' => ['array'], 'password_confirmation' => []] as $key => $value) {
    checkAuth(str_contains(submit($controller, 'register', [$key => $value] + $fields), 'id="error-' . $key . '"'), 'malformed ' . $key);
}
$old = session_id();
$guestToken = $auth->csrf();
submit($controller, 'register', $fields);
$customer = $auth->currentCustomer();
checkAuth(http_response_code() === 303 && $customer?->id === 1 && $old !== session_id(), 'registration and fixation');
foreach (['register', 'login'] as $action) {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $controller->$action();
    checkAuth(http_response_code() === 303, 'signed in GET');
    submit($controller, $action, ['_csrf' => $guestToken] + $fields);
    checkAuth(http_response_code() === 403, 'old guest CSRF');
    submit($controller, $action, $fields);
    checkAuth(http_response_code() === 303, 'signed in POST');
}
$row = $pdo->query('SELECT * FROM customers')->fetch();
checkAuth($row['email'] === 'test@example.com' && password_verify($fields['password'], $row['password_hash']), 'stored credentials');
unset($_SESSION['customer_auth']);
checkAuth(str_contains(submit($controller, 'register', $fields), 'id="error-email"'), 'duplicate');
$fail = 'Email hoặc mật khẩu không hợp lệ.';
foreach (['email' => 'absent@example.com', 'password' => 'wrong-password'] as $key => $value) {
    checkAuth(str_contains(submit($controller, 'login', [$key => $value] + $fields), $fail), 'generic error');
}
foreach (['locked', 'deactivated'] as $status) {
    $pdo->prepare('UPDATE customers SET status = ?')->execute([$status]);
    checkAuth(str_contains(submit($controller, 'login', $fields), $fail) && !$auth->currentCustomer(), $status);
}
$pdo->exec("UPDATE customers SET status = 'active'");
$old = session_id();
submit($controller, 'login', $fields);
checkAuth($old !== session_id() && $auth->currentCustomer()?->id === 1, 'login ignores request identity');
$snapshot = $_SESSION['customer_auth'];
$_SESSION['customer_auth']['expires'] = time() - 1;
checkAuth(!$auth->currentCustomer(), 'expiry');
$_SESSION['customer_auth'] = $snapshot;
$pdo->exec('UPDATE customers SET session_version = session_version + 1');
checkAuth(!$auth->currentCustomer(), 'session version');
submit($controller, 'login', $fields);
$pdo->exec("UPDATE customers SET status = 'locked'");
checkAuth(!$auth->currentCustomer(), 'active session revoked');
for ($i = 0; $i < 11; $i++) {
    submit($controller, 'login', $fields);
}
checkAuth(http_response_code() === 429 && !$auth->currentCustomer(), 'rate limit');
$_SERVER['REMOTE_ADDR'] = 'second-ip';
submit($controller, 'login', ['email' => 'Test@Example.Com'] + $fields);
checkAuth(http_response_code() === 429, 'email quota across IPs');
$pdo->exec('UPDATE customer_login_limits SET expires_at = NOW() - INTERVAL 1 SECOND');
submit($controller, 'login', $fields);
checkAuth(http_response_code() === 422, 'quota expires');
for ($i = 0; $i < 6; $i++) {
    submit($controller, 'register', $fields);
}
checkAuth(http_response_code() === 429, 'registration limit');
session_destroy();
echo "Customer authentication tests passed.\n";
