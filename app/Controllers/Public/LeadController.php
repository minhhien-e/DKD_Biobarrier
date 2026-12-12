<?php

class LeadController
{
    public function __construct(private LeadSubmissionService $submissions)
    {
    }

    public function storeNewsletter(): void
    {
        $this->submissions->submitNewsletter($_POST);
        $this->redirectBack(public_url());
    }

    public function storeConsultation(): void
    {
        $this->submissions->submitConsultation($_POST);
        $this->redirectBack(public_url('/san-pham'));
    }

    private function redirectBack(string $fallback): never
    {
        $referer = local_referer_url($_SERVER['HTTP_REFERER'] ?? '');
        header('Location: ' . ($referer ?? $fallback));
        exit;
    }
}
