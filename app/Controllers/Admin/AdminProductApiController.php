<?php

class AdminProductApiController extends AdminBaseController
{
    public function __construct(
        private AdminProductService $productService
    ) {
        parent::__construct();
    }

    public function batchUpdateFlags(): void
    {
        $this->verifyCsrf();
        $payload = $this->readJson();
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        $updated = $this->productService->batchUpdate($items);
        if ($updated === 0) {
            $this->respondJson(['ok' => false, 'message' => Translator::translate('feedback.no_products_to_update')], 422);
            return;
        }

        $this->respondJson([
            'ok' => true,
            'updated' => $updated,
            'message' => Translator::translate('feedback.products_updated', ['count' => $updated]),
        ]);
    }

    public function toggleGroupActive(): void
    {
        $this->verifyCsrf();
        $payload = $this->readJson();
        $groupId = (int) ($payload['group_id'] ?? 0);
        $isActive = !empty($payload['is_active']);

        if (!$this->productService->setGroupActive($groupId, $isActive)) {
            $this->respondJson(['ok' => false, 'message' => 'Không cập nhật được trạng thái nhóm sản phẩm.'], 422);
            return;
        }

        $this->respondJson([
            'ok' => true,
            'group_id' => $groupId,
            'is_active' => $isActive ? 1 : 0,
            'message' => $isActive ? 'Đã bật hiển thị nhóm sản phẩm.' : 'Đã ẩn nhóm sản phẩm khỏi website.',
        ]);
    }

    public function reorderGroups(): void
    {
        $this->verifyCsrf();
        $payload = $this->readJson();
        $orders = is_array($payload['orders'] ?? null) ? $payload['orders'] : [];

        $updated = $this->productService->reorderGroups($orders);
        if ($updated === 0) {
            $this->respondJson(['ok' => false, 'message' => 'Không có dữ liệu vị trí hợp lệ.'], 422);
            return;
        }

        $this->respondJson([
            'ok' => true,
            'updated' => $updated,
            'message' => "Đã cập nhật vị trí cho {$updated} sản phẩm.",
        ]);
    }
}
