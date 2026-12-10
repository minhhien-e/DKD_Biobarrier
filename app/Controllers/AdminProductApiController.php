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
        header('Content-Type: application/json; charset=UTF-8');

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        $updated = $this->productService->batchUpdate($items);
        if ($updated === 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Không có dữ liệu hợp lệ để cập nhật.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'ok' => true,
            'updated' => $updated,
            'message' => "Đã cập nhật {$updated} sản phẩm.",
        ], JSON_UNESCAPED_UNICODE);
    }
}
