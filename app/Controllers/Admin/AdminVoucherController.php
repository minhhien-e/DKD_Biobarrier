<?php

class AdminVoucherController extends AdminBaseController
{
    /** @var array<string, array<string, mixed>> */
    private array $voucherTypes;

    public function __construct(
        private PromotionRepositoryInterface $promotions
    ) {
        parent::__construct();
        $this->voucherTypes = require CONFIG_PATH . '/promotion_types.php';
    }

    public function index(): void
    {
        $status = (string) ($_GET['status'] ?? '');
        $this->renderAdmin('admin/vouchers/index.php', [
            'pageTitle' => 'Khuyến mãi & Voucher',
            'pageHeading' => 'Quản lý Khuyến mãi',
            'activeMenu' => 'vouchers',
            'vouchers' => $this->promotions->listPromotions($this->searchTerm(), $status),
            'voucherTypes' => $this->voucherTypes,
        ]);
    }

    public function edit(string $id): void
    {
        $details = $id === 'create'
            ? ['promotion' => [], 'coupon' => [], 'voucher' => [], 'conditions' => [], 'history' => []]
            : ($this->promotions->findPromotionDetails((int) $id) ?? throw new NotFoundException('Promotion', (int) $id));

        $this->renderAdmin('admin/vouchers/form.php', $details + [
            'pageTitle' => 'Khuyến mãi',
            'pageHeading' => $id === 'create' ? 'Tạo Khuyến mãi' : 'Sửa Khuyến mãi',
            'activeMenu' => 'vouchers',
            'scopeOptions' => $this->promotions->loadScopeOptions(),
            'voucherTypes' => $this->voucherTypes,
        ]);
    }

    public function save(): void
    {
        $this->verifyCsrf();
        $id = (int) ($_POST['id'] ?? 0) ?: null;

        try {
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            $name = trim((string) ($_POST['name'] ?? ''));
            $voucherType = (string) ($_POST['voucher_type'] ?? '');
            if (!preg_match('/^[A-Z0-9_-]{1,64}$/D', $code) || $name === '' || !isset($this->voucherTypes[$voucherType])) {
                throw new ValidationException('Mã coupon, tên hoặc loại ưu đãi không hợp lệ.');
            }

            $typeSpec = $this->voucherTypes[$voucherType];
            $status = (string) ($_POST['status'] ?? 'active');
            if (!in_array($status, ['draft', 'active', 'paused', 'expired'], true)) {
                $status = 'active';
            }
            $operator = strtoupper((string) ($_POST['condition_operator'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';

            $parseDate = static function (string $raw): ?string {
                $raw = trim($raw);
                if ($raw === '') {
                    return null;
                }
                $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw);
                if (!$d) {
                    throw new ValidationException('Định dạng thời gian không hợp lệ.');
                }
                return $d->format('Y-m-d H:i:s');
            };

            $startsAt = $parseDate((string) ($_POST['starts_at'] ?? ''));
            $endsAt = $parseDate((string) ($_POST['ends_at'] ?? ''));
            if ($startsAt !== null && $endsAt !== null && $startsAt >= $endsAt) {
                throw new ValidationException('Ngày kết thúc phải sau ngày bắt đầu.');
            }

            $maxDiscount = (!empty($typeSpec['supports_max_discount']) && trim((string) ($_POST['max_discount_amount'] ?? '')) !== '')
                ? max(0, (int) $_POST['max_discount_amount'])
                : null;
            $maxUses = trim((string) ($_POST['max_uses'] ?? '')) !== ''
                ? max(1, (int) $_POST['max_uses'])
                : null;

            // Build voucher config dynamically from config/promotion_types.php
            $rawConfig = (array) ($_POST['voucher_config'][$voucherType] ?? []);
            $voucherConfig = [];
            foreach (($typeSpec['fields'] ?? []) as $field) {
                $fieldName = (string) $field['name'];
                $rawVal = $rawConfig[$fieldName] ?? ($field['default'] ?? '');
                $cast = (string) ($field['cast'] ?? 'string');
                $val = match ($cast) {
                    'int' => (int) $rawVal,
                    'float' => (float) $rawVal,
                    default => trim((string) $rawVal),
                };
                if (isset($field['min']) && is_numeric($val) && $val < $field['min']) {
                    throw new ValidationException($field['label'] . ' không hợp lệ.');
                }
                if (isset($field['max']) && is_numeric($val) && $val > $field['max']) {
                    throw new ValidationException($field['label'] . ' vượt quá giới hạn.');
                }
                $voucherConfig[$fieldName] = $val;
            }

            $catIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['scopes']['category'] ?? [])))));
            $pgIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['scopes']['product_group'] ?? [])))));

            if (!empty($typeSpec['uses_scopes'])) {
                $voucherConfig['product_group_ids'] = $pgIds;
                $voucherConfig['category_group_ids'] = $catIds;
            }

            $conditions = [];
            $minOrder = (int) ($_POST['min_order_amount'] ?? 0);
            if ($minOrder > 0) {
                $conditions[] = ['type' => 'min_order_amount', 'config' => ['min_amount' => $minOrder]];
            }
            $minQty = (int) ($_POST['min_quantity'] ?? 0);
            if ($minQty > 0) {
                $conditions[] = ['type' => 'quantity', 'config' => ['min_quantity' => $minQty]];
            }
            $customerLimit = (int) ($_POST['customer_limit'] ?? 0);
            if ($customerLimit > 0 || $maxUses !== null) {
                $conditions[] = ['type' => 'usage_limit', 'config' => [
                    'max_total_uses' => $maxUses,
                    'max_per_customer' => $customerLimit > 0 ? $customerLimit : null,
                ]];
            }
            if ($catIds !== []) {
                $conditions[] = ['type' => 'category', 'config' => ['category_group_ids' => $catIds]];
            }
            if ($pgIds !== []) {
                $conditions[] = ['type' => 'product', 'config' => ['product_group_ids' => $pgIds]];
            }

            $this->promotions->savePromotion(
                $id,
                [
                    'name' => $name,
                    'description' => trim((string) ($_POST['description'] ?? '')),
                    'status' => $status,
                    'condition_operator' => $operator,
                    'priority' => (int) ($_POST['priority'] ?? 0),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'is_public' => isset($_POST['is_public']) ? 1 : 0,
                ],
                [
                    'code' => $code,
                    'max_uses' => $maxUses,
                    'is_active' => $status === 'active' ? 1 : 0,
                ],
                [
                    'type' => $voucherType,
                    'config' => $voucherConfig,
                    'max_discount_amount' => $maxDiscount,
                ],
                $conditions
            );
        } catch (ValidationException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/admin/vouchers/' . ($id ?? 'create'));
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $this->flash('error', 'Mã coupon đã tồn tại.');
                $this->redirect('/admin/vouchers/' . ($id ?? 'create'));
            }
            throw $e;
        }

        $this->flash('success', 'Đã lưu chương trình khuyến mãi.');
        $this->redirect('/admin/vouchers');
    }
}
