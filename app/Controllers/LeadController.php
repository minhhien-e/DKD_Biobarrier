<?php

class LeadController
{
    private LeadSubmissionRepositoryInterface $leadRepository;

    public function __construct(LeadSubmissionRepositoryInterface $leadRepository)
    {
        $this->leadRepository = $leadRepository;
    }

    public function storeNewsletter(): void
    {
        InputValidator::required($_POST, ['fullname' => 'Họ và tên', 'phone' => 'Số điện thoại']);
        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if ($fullname !== '' && $phone !== '') {
            $this->leadRepository->create([
                'type' => 'newsletter',
                'fullname' => $fullname,
                'phone' => $phone,
                'email' => trim((string) ($_POST['email'] ?? '')) ?: null,
                'description' => trim((string) ($_POST['description'] ?? '')) ?: null,
            ]);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? (APP_URL . '/');
        header('Location: ' . $referer);
        exit;
    }

    public function storeConsultation(): void
    {
        InputValidator::required($_POST, ['fullname' => 'Họ và tên', 'phone' => 'Số điện thoại']);
        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $productId = (int) ($_POST['product_id'] ?? 0);

        if ($fullname !== '' && $phone !== '') {
            $this->leadRepository->create([
                'type' => 'product_consultation',
                'fullname' => $fullname,
                'phone' => $phone,
                'product_id' => $productId > 0 ? $productId : null,
            ]);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? (APP_URL . '/san-pham');
        header('Location: ' . $referer);
        exit;
    }
}
