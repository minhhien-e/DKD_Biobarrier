<?php

// Each worker uses its own PDO connection and PHP session.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';
ini_set('session.save_path', sys_get_temp_dir());
$pdo = $container->make(PDO::class);

if (isset($argv[1])) {
    [$script, $database, $action, $start] = $argv;
    if (!preg_match('/^customer_auth_test_[a-f0-9]{16}$/D', $database)) {
        exit(2);
    }
    $pdo->exec("USE `$database`");
    $service = $container->make(CustomerAuthService::class);
    $container->make(CustomerSession::class)->open();
    usleep(max(0, (int)(($start - microtime(true)) * 1000000)));
    try {
        if ($action === 'login') {
            echo $service->login('race@example.com', 'wrong-password', 'test-ip') ? 'success' : 'failed';
        } elseif ($action === 'session-error') {
            echo 'headers sent/';
            // Force the session engine to reject regeneration after the insert.
            set_error_handler(static function (int $level, string $message): never {
                throw new ErrorException($message, 0, $level);
            });
            try {
                $service->register('Rollback', 'rollback@example.com', 'test-password', 'other-ip');
            } catch (ErrorException $error) {
                if (!str_contains($error->getMessage(), 'session_regenerate_id')) {
                    throw $error;
                }
                echo 'rotation failed';
            } finally {
                restore_error_handler();
            }
        } else {
            $service->register('Race', 'race@example.com', 'test-password', 'test-ip');
            echo 'created';
        }
    } catch (DuplicateCustomerEmail) {
        echo 'duplicate';
    } catch (CustomerRateLimited $error) {
        echo $error->retryAfter > 0 ? 'limited' : 'invalid retry';
    }
    exit;
}

function workers(string $database, string $action, int $count): array
{
    $jobs = [];
    $start = microtime(true) + 0.5;
    for ($i = 0; $i < $count; $i++) {
        $process = proc_open([PHP_BINARY, '-d', 'output_buffering=0', __FILE__, $database, $action, (string)$start],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start worker');
        }
        $jobs[] = [$process, $pipes];
    }
    $results = [];
    foreach ($jobs as [$process, $pipes]) {
        $results[] = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0 || $error !== '') {
            throw new RuntimeException($error);
        }
    }
    return array_count_values($results);
}

$database = 'customer_auth_test_' . bin2hex(random_bytes(8));
$pdo->exec("CREATE DATABASE `$database`");
try {
    $pdo->exec("USE `$database`");
    $migration = file_get_contents(ROOT_PATH . '/database/migrations/2026_12_22_create_customers.sql');
    foreach (explode(';', trim($migration, ";\r\n ")) as $statement) {
        $pdo->exec($statement);
    }
    $counts = workers($database, 'register', 2);
    if (($counts['created'] ?? 0) !== 1 || ($counts['duplicate'] ?? 0) !== 1) {
        throw new RuntimeException('Concurrent registrations: ' . json_encode($counts));
    }
    $counts = workers($database, 'login', 12);
    if (($counts['failed'] ?? 0) !== 10 || ($counts['limited'] ?? 0) !== 2) {
        throw new RuntimeException('Concurrent logins: ' . json_encode($counts));
    }
    $counts = workers($database, 'session-error', 1);
    if (!isset($counts['headers sent/rotation failed']) || (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn() !== 1) {
        throw new RuntimeException('Session failure should roll back customer creation.');
    }
    $pdo->exec('ALTER TABLE customers RENAME COLUMN full_name TO missing_name');
    try {
        $container->make(CustomerAuthService::class)->register('Database error', 'db@example.com', 'test-password', 'test-ip');
        throw new RuntimeException('Expected database error');
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S22') {
            throw $error;
        }
    }
} finally {
    $pdo->exec("DROP DATABASE `$database`");
}
echo "Concurrency and failure tests passed.\n";
