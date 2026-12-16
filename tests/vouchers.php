<?php
// Run with a local test MySQL account allowed to create disposable schemas.
if (PHP_SAPI !== 'cli') { exit; }
putenv('SHIPPING_FEE_VND='.(($argv[1] ?? '') === 'shipping' ? 30000 : 0));
require dirname(__DIR__).'/config/config.php';
$container = require APP_PATH.'/DI/bindings.php';
$db = $container->make(PDO::class);
$orders = $container->make(OrderServiceInterface::class);
$input = ['customer_name'=>'Test','customer_phone'=>'0901234567','shipping_admin_address'=>'Test',
    'shipping_address'=>'Test','voucher_code'=>'TEST','total_amount'=>1,'voucher_discount_amount'=>999999];
function expect(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
}
function denied(callable $fn): void {
    try { $fn(); } catch (ValidationException) { return; }
    throw new RuntimeException('Expected validation error');
}
if (in_array($argv[1] ?? '', ['worker','shipping'], true)) {
    if (!preg_match('/^voucher_test_[a-f0-9]{12}$/D', $argv[2])) { exit(2); }
    $db->exec('USE '.$argv[2]);
    if ($argv[1] === 'shipping') {
        $service = $container->make(VoucherService::class);
        $settings = ['code'=>'SHIP','name'=>'Ship','type'=>'fixed','value'=>'50000','active'=>'on','is_public'=>'on','discount_target'=>'shipping'];
        $service->save(null,$settings);
        $id = $service->listing('SHIP','1')[0]['id'];
        $service->remember('wallet', $id);
        $input['voucher_code'] = 'SHIP';
        $input['shipping_fee'] = 1;
        $buy = fn() => $orders->createDirectOrder((int)$argv[3], (int)$argv[4], 1, $input, walletToken: 'wallet');
        $order = $buy();
        expect($order->shippingFee === 30000.0 && (int)$order->voucher['voucher_shipping_discount_amount'] === 30000
            && $order->items[0]->voucherDiscountAmount === 0.0 && $order->totalAmount === $order->subtotal, 'Free shipping only');
        expect((float)$orders->payment($order->id)['amount'] === $order->totalAmount, 'Shipping payment snapshot');
        $itemConfig = ['code'=>'ITEM','name'=>'Item','type'=>'fixed','value'=>'15000','active'=>'on','is_public'=>'on'];
        $service->save(null,$itemConfig);
        $pair = array_merge($input,['voucher_code'=>'ITEM','shipping_voucher_code'=>'SHIP']);
        $submit = fn($form) => $orders->createDirectOrder((int)$argv[3], (int)$argv[4], 1, $form, walletToken: 'wallet');
        denied(fn() => $submit($pair));
        $service->remember('wallet', $service->listing('ITEM','1')[0]['id']);
        $paired = $submit($pair);
        expect(count($paired->voucherSnapshots) === 2 && $paired->totalAmount === 85000.0
            && $paired->items[0]->voucherDiscountAmount === 15000.0
            && (float)$orders->payment($paired->id)['amount'] === 85000.0, 'Two independent vouchers and one payment');
        expect((int)$db->query("SELECT COUNT(*) FROM voucher_usages WHERE order_id=".$paired->id)->fetchColumn() === 2, 'Both vouchers reserved');
        denied(fn()=>$submit(array_merge($pair,['shipping_voucher_code'=>'ITEM'])));
        denied(fn()=>$submit(array_merge($pair,['voucher_code'=>'SHIP'])));
        $orders->transitionStatus($paired->id,'cancelled');
        expect((int)$db->query("SELECT COUNT(*) FROM voucher_usages WHERE status='released' AND order_id=".$paired->id)->fetchColumn() === 2, 'Both reservations released');
        $settings['type']='percent';
        $settings['value']='50';
        $settings['max_discount_amount']='13000';
        $service->save($id,$settings);
        expect($buy()->totalAmount === 117000.0, 'Saved shipping voucher respects percentage cap');
        exit(0);
    }
    try {
        $orders->createDirectOrder((int)$argv[3], (int)$argv[4], 1, $input, walletToken: 'wallet');
        exit(0);
    } catch (ValidationException $e) {
        exit($e->getMessage() === 'Voucher đã hết lượt.' ? 3 : 4);
    }
}
$schema = 'voucher_test_'.bin2hex(random_bytes(6));
$source = '`'.str_replace('`','``',DB_NAME).'`';
$db->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4");
try {
    $db->exec("USE $schema");
    foreach (['languages','category_groups','categories','product_categories','product_group_categories','product_groups',
              'products','product_variant_groups','product_variants','cart_items','orders','order_items','order_status_histories'] as $table) {
        $db->exec("CREATE TABLE $table LIKE $source.$table");
        if (!in_array($table,['cart_items','orders','order_items','order_status_histories'],true)) {
            $db->exec("INSERT INTO $table SELECT * FROM $source.$table");
        }
    }
    // Rebuild the pre-voucher shape on the empty test copies, regardless of the source schema version.
    foreach (['orders'=>['subtotal','shipping_fee','voucher_id','voucher_code','voucher_name','voucher_type','voucher_value',
              'voucher_snapshots','voucher_discount_target','voucher_shipping_discount_amount','voucher_discount_amount','voucher_min_order_amount','voucher_max_discount_amount'], 'order_items'=>['voucher_discount_amount']] as $table=>$columns) {
        $existing = $db->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
        foreach (array_intersect($columns, $existing) as $column) {
            $db->exec("ALTER TABLE $table DROP COLUMN $column");
        }
    }
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_16_vouchers.sql'));
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_17_voucher_wallet.sql'));
    $db->exec("INSERT INTO vouchers(code,name,type,value,product_group_id)
        SELECT 'OLD','Old scope','fixed',1,id FROM product_groups ORDER BY id LIMIT 1");
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_18_voucher_scopes.sql'));
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_19_voucher_scope_groups.sql'));
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_20_voucher_shipping.sql'));
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_21_order_voucher_pair.sql'));
    expect((int)$db->query("SELECT COUNT(*) FROM vouchers v JOIN voucher_product_groups s ON s.voucher_id=v.id WHERE v.code='OLD' AND v.scope_mode='selected'")->fetchColumn() === 1, 'Migrates existing group scope');
    $db->exec("DELETE FROM vouchers WHERE code='OLD'");
    [$variant,$group] = $db->query('SELECT v.id,v.product_group_id FROM product_variant_groups v JOIN product_groups g ON g.id=v.product_group_id WHERE v.is_active AND g.is_active LIMIT 1')->fetch(PDO::FETCH_NUM);
    $db->exec("UPDATE product_variant_groups SET price=100000,discount_percent=0,stock_quantity=100 WHERE id=".(int)$variant);
    $db->exec("INSERT INTO vouchers(code,name,type,value,min_order_amount,max_discount_amount,customer_limit,is_public) VALUES('TEST','Original','percent',25,100000,15000,1,1)");
    $buy = fn() => $orders->createDirectOrder($group,$variant,1,$input,walletToken: 'wallet');
    denied($buy);
    $container->make(VoucherService::class)->remember('wallet', (int)$db->query("SELECT id FROM vouchers WHERE code='TEST'")->fetchColumn());
    denied(fn() => $orders->createDirectOrder($group,$variant,1,$input + ['walletToken'=>'wallet'],walletToken: 'different-wallet'));
    $order = $buy();
    expect($order->getTotalAmount() === 85000.0 && $order->subtotal === 100000.0,'Capped percentage discount');
    expect((float)$orders->payment($order->id)['amount'] === $order->totalAmount,'Payment amount');
    denied($buy);
    $orders->changePayment($order->id,'failed',null);
    $orders->changePayment($order->id,'pending',null);
    denied($buy);
    $orders->changePayment($order->id,'expired',null);
    expect($orders->getOrder($order->id)->status === OrderStatus::Cancelled,'Expired order');
    foreach (["ends_at='2000-01-01'",'active=0','min_order_amount=100001',"scope_mode='selected'"] as $setting) {
        $db->exec("UPDATE vouchers SET $setting");
        denied($buy);
        $db->exec("UPDATE vouchers SET active=1,ends_at=NULL,min_order_amount=0,scope_mode='all'");
    }
    $db->exec("UPDATE vouchers SET type='fixed', value=150000,max_discount_amount=NULL,usage_limit=1,customer_limit=NULL");
    $other = $db->query('SELECT v.id,v.product_group_id FROM product_variant_groups v JOIN product_groups g ON g.id=v.product_group_id WHERE v.is_active AND g.is_active AND v.id<>'.(int)$variant.' LIMIT 1')->fetch(PDO::FETCH_NUM);
    expect((bool)$other, 'Two active variants required for independent stock locks');
    $db->exec('UPDATE product_variant_groups SET price=100000,discount_percent=0,stock_quantity=100 WHERE id='.(int)$other[0]);
    $workers = [];
    for ($i=0;$i<2;$i++) {
        $workers[] = proc_open([PHP_BINARY,__FILE__,'worker',$schema,(string)($i ? $other[1] : $group),(string)($i ? $other[0] : $variant)],[], $pipes);
    }
    $codes = array_map('proc_close',$workers);
    sort($codes);
    expect($codes === [0,3], 'Concurrent checkout results '.json_encode($codes));
    $id = (int)$db->query('SELECT MAX(id) FROM orders')->fetchColumn();
    expect($orders->getOrder($id)->getTotalAmount() === 0.0,'Zero total');
    $orders->transitionStatus($id,'cancelled');
    $paid = $buy();
    foreach (['confirmed','shipping','completed'] as $status) { $orders->transitionStatus($paid->id,$status); }
    $orders->changePayment($paid->id,'refunded','TEST-REFUND');
    denied($buy);
    $db->exec('DELETE FROM vouchers');
    $original = $orders->getOrder($order->id);
    expect($original->voucher['voucher_type'] === 'percent' && $original->voucher['voucher_name'] === 'Original'
        && (int)$original->voucher['voucher_discount_amount'] === 15000,'Historical snapshot');
    $service = $container->make(VoucherService::class);
    $config = ['code'=>'CART','name'=>'Cart voucher','type'=>'fixed','value'=>'10000','active'=>'on'];
    $service->save(null, $config);
    $voucher = $service->listing('CART','1')[0];
    expect($service->catalog('guest-a') === [], 'Private vouchers stay outside catalog');
    $config['is_public'] = 'on';
    $service->save($voucher['id'], $config);
    $service->remember('guest-a', $voucher['id']);
    $service->remember('guest-a', $voucher['id']);
    $wallet = $service->catalog('guest-a');
    expect(count($wallet) === 1 && (bool)$wallet[0]['saved'], 'Save once per wallet');
    expect(!(bool)$service->catalog('guest-b')[0]['saved'], 'Wallet isolation');
    expect($service->catalog('guest-b', savedOnly: true) === [], 'Checkout hides unsaved vouchers');
    $options = $wallet;
    $savedOnly = true;
    $notice = '';
    $csrf = 'test';
    ob_start();
    require VIEWS_PATH.'/pages/vouchers.php';
    $walletHtml = ob_get_clean();
    expect(str_contains($walletHtml, '✓ Đã lưu') && str_contains($walletHtml, 'Cart voucher'), 'Saved wallet view');
    $voucherOptions = $wallet;
    $oldInput = ['voucher_code'=>'CART'];
    $lang = 'vi';
    $summary = ['items'=>[]];
    ob_start();
    require VIEWS_PATH.'/components/ui/voucher_picker.php';
    $pickerHtml = ob_get_clean();
    expect(str_contains($pickerHtml, 'value="CART" checked') && str_contains($pickerHtml, 'Trong ví'), 'Saved choice restored in checkout');
    expect($service->details($voucher['id'])['history'] === [], 'Saving does not reserve quota');
    $db->prepare("INSERT INTO cart_items(cart_token,product_group_id,variant_group_id,quantity) VALUES('test-cart',?,?,2)")
        ->execute([$group,$variant]);
    $cartInput = array_merge($input,['voucher_code'=>'CART']);
    denied(fn() => $orders->createFromCart('test-cart',$cartInput));
    $service->remember('test-cart',$voucher['id']);
    $cartOrder = $orders->createFromCart('test-cart',$cartInput,'vi','cart-test');
    expect($cartOrder->getTotalAmount() === 190000.0, 'Cart pricing');
    expect($orders->createFromCart('test-cart',$cartInput,'vi','cart-test')->id === $cartOrder->id, 'Cart retry');
    unset($config['active']);
    $service->save($voucher['id'],$config);
    expect($service->catalog('guest-b') === [] && $service->catalog('guest-a')[0]['unavailable'] !== '', 'Archived saved vouchers');
    expect(count($service->listing('CART','0')) === 1 && count($service->details($voucher['id'])['history']) === 1,'Admin filters and history');
    $plain = $orders->createDirectOrder($group,$variant,1,array_merge($input,['voucher_code'=>'']));
    expect($plain->totalAmount === 100000.0 && $plain->voucher['voucher_code'] === null,'Checkout without voucher');
    $config = ['code'=>'SCOPE','name'=>'Phạm vi','active'=>'on','type'=>'fixed','value'=>'10001','is_public'=>'on','scope_mode'=>'selected'];
    $translated = $db->query("SELECT vi.group_id,vi.id AS vi,en.id AS en FROM products vi JOIN products en ON vi.group_id=en.group_id
        WHERE vi.language_code='vi' AND en.language_code='en' ORDER BY vi.group_id LIMIT 1")->fetch();
    expect((bool)$translated, 'Fixture has translated products');
    $groupId = (int)$translated['group_id'];
    $variantId = (int)$db->query("SELECT id FROM product_variant_groups WHERE product_group_id=$groupId AND is_active LIMIT 1")->fetchColumn();
    $db->exec("UPDATE product_variant_groups SET price=100000,discount_percent=0,stock_quantity=100 WHERE id=$variantId");
    $config['scopes'] = ['product_group'=>[$groupId]];
    $service->save(null, $config);
    $scopeId = (int)$service->listing('SCOPE','1')[0]['id'];
    foreach (['wallet','mixed-or','mixed-one'] as $token) { $service->remember($token,$scopeId); }
    $input['voucher_code'] = 'SCOPE';
    $checkout = fn($lang) => $orders->createDirectOrder($groupId,$variantId,1,$input,$lang,walletToken: 'wallet');
    expect($checkout('en')->totalAmount === $checkout('vi')->totalAmount, 'Group covers both translations');
    $cat = $db->query("SELECT c.group_id FROM categories c JOIN product_group_categories pgc ON pgc.category_group_id=c.group_id
        WHERE pgc.product_group_id=$groupId LIMIT 1")->fetchColumn();
    expect((bool)$cat, 'Fixture has category group mapping');
    $config['scopes'] = ['category'=>[$cat]];
    $service->save($scopeId,$config);
    expect($checkout('vi')->totalAmount === 89999.0, 'Category match');
    $config['scopes'] = ['category'=>[$cat], 'product_group'=>[$groupId]];
    $service->save($scopeId,$config);
    $lines = [
        ['product_id'=>(int)$translated['vi'],'product_group_id'=>$groupId,'line_total'=>20000],
        ['product_id'=>(int)$translated['en'],'product_group_id'=>$groupId,'line_total'=>30000],
        ['product_id'=>0,'product_group_id'=>0,'line_total'=>50000],
    ];
    $quote = function () use ($service,$db,&$lines) {
        return PdoTransaction::run($db,function () use ($service,&$lines) {
            return $service->quote('SCOPE','+84901234567',$lines,100000,'wallet');
        });
    };
    $config['min_order_amount']='70000';
    $service->save($scopeId,$config);
    expect($quote()['voucher_discount_amount'] === 10001 && $lines[0]['voucher_discount_amount'] === 4000
        && $lines[1]['voucher_discount_amount'] === 6001 && $lines[2]['voucher_discount_amount'] === 0, 'OR counts each line once and allocates exact VND');
    // Distinct product and group targets must match independently in one real cart.
    $otherGroup = $db->query("SELECT p.id,p.group_id,v.id AS variant FROM products p JOIN product_variant_groups v ON v.product_group_id=p.group_id
        JOIN product_groups g ON g.id=p.group_id WHERE p.language_code='vi' AND v.is_active AND g.is_active AND p.group_id<>$groupId LIMIT 1")->fetch();
    expect((bool)$otherGroup, 'Second group for mixed checkout');
    $db->exec("UPDATE product_variant_groups SET price=50000,discount_percent=0,stock_quantity=100 WHERE id=".(int)$otherGroup['variant']);
    $add = $db->prepare("INSERT INTO cart_items(cart_token,product_group_id,variant_group_id,quantity) VALUES(?,?,?,1)");
    $config['scopes'] = ['category'=>[$cat], 'product_group'=>[$otherGroup['group_id']]];
    $service->save($scopeId,$config);
    $add->execute(['mixed-or',$groupId,$variantId]);
    $add->execute(['mixed-or',$otherGroup['group_id'],$otherGroup['variant']]);
    $mixed = $orders->createFromCart('mixed-or',$input,'vi');
    $shares = array_column($mixed->items,'voucherDiscountAmount','productGroupId');
    expect($shares[$groupId] === 6667.0 && $shares[$otherGroup['group_id']] === 3334.0
        && $mixed->totalAmount === 139999.0, 'Two different scopes match independently, allocations persist');
    $config['scopes'] = ['product_group'=>[$groupId]];
    $service->save($scopeId,$config);
    $add->execute(['mixed-one',$groupId,$variantId]);
    $add->execute(['mixed-one',$otherGroup['group_id'],$otherGroup['variant']]);
    $mixed = $orders->createFromCart('mixed-one',$input,'vi');
    $shares = array_column($mixed->items,'voucherDiscountAmount','productGroupId');
    expect($shares[$groupId] === 10001.0 && $shares[$otherGroup['group_id']] === 0.0, 'Out-of-scope line stays at full price');
    $config['minimum_basis']='eligible';
    $service->save($scopeId,$config);
    denied($quote);
    $config['min_order_amount']='0';
    $config['type']='percent';
    $config['value']='20';
    $service->save($scopeId,$config);
    expect($quote()['voucher_discount_amount'] === 10000, 'Percentage only on eligible items');
    $config['scopes']=['product_group'=>[4294967295]];
    denied(fn()=>$service->save($scopeId,$config));
    expect($quote()['voucher_discount_amount'] === 10000, 'Invalid target rolls back previous scope');
    $worker = proc_open([PHP_BINARY,__FILE__,'shipping',$schema,(string)$groupId,(string)$variantId],[], $pipes);
    expect(proc_close($worker) === 0, 'Shipping checkout');
    $shippingInput = array_merge($input,['voucher_code'=>'SHIP']);
    $ship = $service->listing('SHIP','1')[0];
    $service->save($ship['id'], ['code'=>'SHIP','name'=>'Ship','type'=>'percent','value'=>'100','active'=>'on','is_public'=>'on','discount_target'=>'shipping']);
    denied(fn() => $orders->createDirectOrder($groupId,$variantId,1,$shippingInput,walletToken: 'wallet'));
    echo "Voucher integration checks passed.\n";
} finally {
    $db->exec("DROP DATABASE $schema");
}
