<?php

class AdminBatchApiController extends AdminBaseController
{
    public function __construct(
        private AdminBatchDeleteService $batchDeleteService
    ) {
        parent::__construct();
    }

    public function delete(): void
    {
        $this->verifyCsrf();
        header('Content-Type: application/json; charset=UTF-8');

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $entity = trim((string) ($payload['entity'] ?? ''));
        $ids = is_array($payload['ids'] ?? null) ? $payload['ids'] : [];

        $deleted = $this->batchDeleteService->delete($entity, $ids);
        if ($deleted === 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Không có mục hợp lệ để xóa.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'ok' => true,
            'deleted' => $deleted,
            'message' => "Đã xóa {$deleted} mục.",
        ], JSON_UNESCAPED_UNICODE);
    }
}
