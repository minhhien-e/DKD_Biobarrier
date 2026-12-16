<?php
if (PHP_SAPI !== 'cli') { exit; }
require dirname(__DIR__).'/config/config.php';
$container = require APP_PATH.'/DI/bindings.php';
$db = $container->make(PDO::class);
$schema = 'variant_test_'.bin2hex(random_bytes(6));
$db->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4");
function checkVariant(bool $ok, string $case): void {
    if (!$ok) { throw new RuntimeException($case); }
}
try {
    $db->exec("USE $schema");
    $db->exec("CREATE TABLE languages (code VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, name VARCHAR(80), locale VARCHAR(35));
        INSERT INTO languages VALUES ('vi','Tiếng Việt','vi_VN'),('en','English','en_US');
        CREATE TABLE product_variant_groups (id INT UNSIGNED PRIMARY KEY, product_group_id INT, sku VARCHAR(64), price INT, stock_quantity INT, discount_percent INT, is_active INT, sort_order INT);
        INSERT INTO product_variant_groups VALUES (1,1,'SKU',100000,5,10,1,0),(2,1,'SKU2',100000,5,10,1,1);
        CREATE TABLE cart_items (id INT,cart_token VARCHAR(20),product_group_id INT,variant_group_id INT,quantity INT);
        INSERT INTO cart_items VALUES (1,'sample',1,1,2);
        CREATE TABLE product_groups (id INT,image VARCHAR(80),is_active INT,sort_order INT);
        INSERT INTO product_groups VALUES (1,'cover.jpg',1,0);
        CREATE TABLE products (id INT PRIMARY KEY AUTO_INCREMENT, group_id INT, language_code VARCHAR(35),name VARCHAR(80) DEFAULT 'Product',slug VARCHAR(80) DEFAULT 'product');
        INSERT INTO products (group_id,language_code) VALUES (1,'en'),(1,'vi'),(1,'fr');
        CREATE TABLE product_variants (id INT PRIMARY KEY AUTO_INCREMENT,variant_group_id INT,language_code VARCHAR(35),price INT,attributes JSON, UNIQUE(variant_group_id,language_code));
        INSERT INTO product_variants (variant_group_id,language_code,price,attributes) VALUES
        (1,'vi',100000,JSON_OBJECT('Màu','Đỏ')), (1,'en',100000,JSON_OBJECT('Color','Red')),
        (2,'vi',100000,JSON_OBJECT('Tông','Ấm')), (2,'en',100000,JSON_OBJECT('Tone','Warm'))");
    $db->exec(file_get_contents(dirname(__DIR__).'/database/migrations/2026_12_22_variant_attribute_catalog.sql'));
    $attributes = new AttributeRepository($db);
    $admin = $container->make(AdminProductService::class);
    $admin->saveAttribute(['group_id'=>'0', 'names'=>['vi'=>'Màu', 'en'=>'Color']]);
    $gid = array_key_first($admin->attributeCatalog());
    $admin->saveAttribute(['group_id'=>$gid, 'attribute_id'=>'0', 'names'=>['vi'=>'Đỏ']]);
    $id = array_key_first($admin->attributeCatalog()[$gid]['attributes']);
    $admin->saveAttribute(['group_id'=>$gid, 'attribute_id'=>$id, 'names'=>['en'=>'Red']]);
    checkVariant((int)$db->query('SELECT COUNT(DISTINCT attribute_id) FROM attribute')->fetchColumn() === 1, 'translation identity');
    $repo = new ProductVariantRepository($db);
    $repo->saveSelection(1, [$id], '', 'vi');
    $vi = $repo->findByVariantGroupAndLanguage(1,'vi');
    $en = $repo->findByVariantGroupAndLanguage(1,'en');
    checkVariant($vi->getDisplayLabel()==='Đỏ' && $en->getDisplayLabel()==='Red', 'localized labels');
    checkVariant($vi->group->attributeIds === $en->group->attributeIds && $vi->group->sku==='SKU' && $vi->group->stockQuantity===5, 'preserved group');
    checkVariant($repo->findByVariantGroupAndLanguage(2,'en')->getDisplayLabel()==='Warm','legacy fallback');
    $catalog = $attributes->catalog();
    $attributeCatalog = $catalog;
    $product = null;
    $selectedLang = 'en';
    $vg = $en->group;
    $v = $en;
    $rowIndex = 0;
    $t = Translator::translate(...);
    ob_start();
    require VIEWS_PATH.'/admin/products/variant_attributes.php';
    $picker = ob_get_clean();
    checkVariant(str_contains($picker, "variants[0][attribute_ids][$gid]") && str_contains($picker, "value=\"$id\" selected"), 'product editor renders selected attribute');
    checkVariant(AttributeRepository::selectedIds([$gid=>(string)$id],$catalog)===[$id], 'valid selection');
    try {
        AttributeRepository::selectedIds([$gid+100=>$id],$catalog);
        throw new RuntimeException('accepted wrong group');
    } catch (ValidationException) {}
    $other = (new AttributeRepository($db))->save($gid, 0, ['vi'=>'Xanh']);
    try {
        $repo->saveSelection(1, [$id, $other], '', 'vi');
        throw new RuntimeException('accepted two values in the same group');
    } catch (ValidationException) {}
    $repo->saveSelection(1, [$id], 'assets/uploads/red.jpg', 'vi');
    $fr = $repo->findByVariantGroupAndLanguage(1,'fr');
    checkVariant($fr->getDisplayLabel()==='Red' && $fr->group->image==='assets/uploads/red.jpg', 'new locale, fallback label and shared image');
    $cart = (new CartRepository($db))->findByCartToken('sample','en');
    checkVariant(count($cart) === 1 && $cart[0]->variant->getDisplayLabel()==='Red'
        && $cart[0]->variant->group->attributeIds===[$id] && $cart[0]->getLineTotal()===180000.0
        && str_ends_with($cart[0]->product->image,'/assets/uploads/red.jpg'), 'cart labels, image and original discount');
    $repo->saveSelection(1, [], '', 'vi');
    checkVariant($repo->findByVariantGroupAndLanguage(1,'en')->attributes===[], 'cleared selection');
    echo "Variant attributes OK\n";
} finally {
    $db->exec("DROP DATABASE $schema");
}

