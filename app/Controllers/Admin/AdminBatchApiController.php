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
        $payload = $this->readJson();
        $entity = trim((string) ($payload['entity'] ?? ''));
        $ids = is_array($payload['ids'] ?? null) ? $payload['ids'] : [];

        $deleted = $this->batchDeleteService->delete($entity, $ids);
        if ($deleted === 0) {
            $this->respondJson(['ok' => false, 'message' => Translator::translate('feedback.no_items_to_delete')], 422);
            return;
        }

        $this->respondJson([
            'ok' => true,
            'deleted' => $deleted,
            'message' => Translator::translate('feedback.items_deleted', ['count' => $deleted]),
        ]);
    }
}
