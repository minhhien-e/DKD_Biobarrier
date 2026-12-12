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
}
