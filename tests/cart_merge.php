<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';
ini_set('session.save_path', sys_get_temp_dir());
$pdo = $container->make(PDO::class);
$session = $container->make(CustomerSession::class);
$items = $container->make(CartItemRepository::class);
$merge = $container->make(CartMergeService::class);
$service = $container->make(CartService::class);
$workflow = $container->make(CustomerAuthenticationWorkflow::class);
$session->open();

function checkCart(bool $test, string $message): void
{
    if (!$test) {
        throw new RuntimeException($message);
    }
}

if (isset($argv[1])) {
    [, $db, $op, $token, $start] = $argv;
    checkCart((bool)preg_match('/^cart_merge_test_[a-f0-9]{16}$/D', $db), 'database');
    $pdo->exec("USE `$db`");
    $_COOKIE['dkd_cart_token'] = $token;
    usleep(max(0, (int)(($start - microtime(true)) * 1000000)));
    if ($op === 'merge') {
        $customer = $container->make(CustomerRepository::class)->find(1);
        $result = $merge->merge($customer);
        echo $result->merged ? 'merged' : 'already merged';
    } else {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        try {
            $service->withCurrentCart(function (int $id) use ($items) {
                $items->upsertItem($id, 1, 2, 1);
                return [];
            });
            echo 'added';
        } catch (DomainException) {
            echo 'closed';
        }
    }
    exit;
}

function parallelCart(string $db, array $tasks): array
{
    $jobs = [];
    $start = microtime(true) + 0.4;
    foreach ($tasks as [$op, $token]) {
        $proc = proc_open([PHP_BINARY, __FILE__, $db, $op, $token, (string)$start],
            [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        $jobs[] = [$proc, $pipes];
    }
    $results = [];
    foreach ($jobs as [$proc, $pipes]) {
        $results[] = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        checkCart(proc_close($proc) === 0 && !$err, $err);
    }
    return $results;
}

$db = 'cart_merge_test_' . bin2hex(random_bytes(8));
$pdo->exec("CREATE DATABASE `$db`");
try {
    $pdo->exec("USE `$db`");
    $pdo->exec('CREATE TABLE product_groups (id INT UNSIGNED PRIMARY KEY,is_active INT);
        CREATE TABLE product_variant_groups (id INT UNSIGNED PRIMARY KEY,product_group_id INT UNSIGNED,stock_quantity INT,is_active INT);
        INSERT INTO product_groups VALUES (1,1);
        INSERT INTO product_variant_groups VALUES (1,1,20,1),(2,1,20,1)');
    foreach (['2026_12_22_create_customers','2026_12_15_create_cart_items','2026_12_15_add_variant_group_to_cart_items'] as $migration) {
        $pdo->exec(file_get_contents(ROOT_PATH . "/database/migrations/$migration.sql"));
    }
    $seed = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO cart_items(cart_token, product_group_id, quantity) VALUES (?,1,2),(?,1,3)')->execute([$seed,$seed]);
    $pdo->exec(file_get_contents(ROOT_PATH . '/database/migrations/2026_12_23_create_owned_carts.sql'));
    $_COOKIE['dkd_cart_token'] = $seed;
    $workflow->register('A', 'a@example.com', 'password-123', 'dev');
    $a = $session->currentCustomer();
    $cart = $service->withCurrentCart(fn(int $id) => ['id' => $id])['id'];
    checkCart($a->id === 1 && $items->lineQuantity($cart, 1, null) === 5 && !GuestCartCookie::readCartToken(), 'registration + migrated NULL lines');
    $pdo->exec("ALTER TABLE product_groups ADD image VARCHAR(30) DEFAULT '', ADD sort_order INT DEFAULT 0;
        ALTER TABLE product_variant_groups ADD price INT, ADD sku VARCHAR(30), ADD image VARCHAR(30),
            ADD sort_order INT, ADD discount_percent INT, ADD attribute_ids JSON;
        CREATE TABLE products (id INT,group_id INT,language_code VARCHAR(5), name VARCHAR(30),slug VARCHAR(30));
        CREATE TABLE product_variants (id INT,variant_group_id INT,language_code VARCHAR(5),attributes JSON);
        INSERT INTO products VALUES (1,1,'vi','A','a')");
    checkCart($service->getSummaryByCartId($cart)['totalQuantity'] === 5, 'customer summary');
    checkCart($service->getGuestSummaryByToken((string)$cart)['totalQuantity'] === 0, 'numeric guest credential cannot select cart ID');

    $guest = function (array $lines) use ($session, $items, $service): string {
        $session->invalidate();
        unset($_COOKIE['dkd_cart_token']);
        $service->withCurrentCart(function (int $id) use ($items, $lines) {
            foreach ($lines as [$group,$variant,$qty]) {
                $items->upsertItem($id, $group, $variant, $qty);
            }
            return [];
        });
        return GuestCartCookie::readCartToken();
    };
    $token = $guest([[1,null,2],[1,1,2],[1,2,3],[999,null,1]]);
    checkCart($workflow->login('a@example.com','password-123','dev'), 'login');
    $response = $service->withCurrentCart(fn(int $id) => ['id' => $id]);
    checkCart($response['id'] === $cart && count($response['warnings']) === 1, 'unavailable item warning');
    checkCart($items->lineQuantity($cart, 1, null) === 7 && $items->lineQuantity($cart,999,null) === 1, 'NULL merge and invalid line preserved');
    $_COOKIE['dkd_cart_token'] = $token;
    checkCart(!$merge->merge($a)->merged && $items->lineQuantity($cart,1,1) === 2, 'idempotent replay');

    $guest([]);
    checkCart($merge->merge($a)->merged, 'empty guest');
    $expired = $guest([[1,1,4]]);
    $pdo->prepare('UPDATE carts SET expires_at=NOW()-INTERVAL 1 DAY WHERE guest_token_hash=UNHEX(?)')->execute([hash('sha256',$expired)]);
    $result = $merge->merge($a);
    checkCart(!$result->merged && $result->warnings && $items->lineQuantity($cart,1,1) === 2, 'expired guest');

    $first = $guest([[1,1,2]]);
    $second = $guest([[1,1,3]]);
    $results = parallelCart($db, [['merge',$first],['merge',$second],['merge',$first]]);
    checkCart(count(array_keys($results,'merged',true)) === 2 && $items->lineQuantity($cart,1,1) === 7, 'concurrent devices and replay');
    $third = $guest([[1,2,2]]);
    [$add,$merged] = parallelCart($db, [['add',$third],['merge',$third]]);
    checkCart($merged === 'merged' && $items->lineQuantity($cart,1,2) === ($add === 'added' ? 6 : 5), 'add racing merge');

    $retry = $guest([[1,1,2]]);
    $pdo->exec("CREATE TRIGGER reject_merge BEFORE UPDATE ON carts FOR EACH ROW
        BEGIN IF NEW.status='merged' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test rollback'; END IF; END");
    checkCart($workflow->login('a@example.com','password-123','dev') && $session->currentCustomer()->id === $a->id, 'auth survives merge failure');
    checkCart(GuestCartCookie::readCartToken() === $retry && $items->lineQuantity($cart,1,1) === 7, 'rollback retains token and target');
    $pdo->exec('DROP TRIGGER reject_merge');
    $service->withCurrentCart(fn(int $id) => []);
    checkCart(!GuestCartCookie::readCartToken() && $items->lineQuantity($cart,1,1) === 9, 'retry commits exactly once');
    $session->invalidate();
    $_COOKIE['dkd_cart_token'] = $retry;
    $workflow->register('B','b@example.com','password-123','dev');
    $bCart = $service->withCurrentCart(fn(int $id) => ['id'=>$id])['id'];
    checkCart($bCart !== $cart && !$items->linesForMerge($bCart), 'account B cannot access A cart by replaying a spent token');
    checkCart((int)$pdo->query('SELECT SUM(stock_quantity) FROM product_variant_groups')->fetchColumn() === 40, 'unchanged inventory');
} finally {
    $pdo->exec("DROP DATABASE `$db`");
}
echo "Cart migration, workflows, concurrency, rollback and isolation passed.\n";
