<?php

class AdminLeadController extends AdminBaseController
{
    private LeadRepository $leadRepository;

    public function __construct(
        LayoutServiceInterface $layoutService,
        LeadRepository $leadRepository
    ) {
        parent::__construct($layoutService);
        $this->leadRepository = $leadRepository;
    }

    public function index(): void
    {
        $this->renderAdmin('admin/leads/index.php', [
            'pageTitle' => 'Khách liên hệ - ' . APP_NAME,
            'pageHeading' => 'Danh sách Khách đăng ký & Tư vấn',
            'activeMenu' => 'leads',
            'leads' => $this->leadRepository->findAll(),
        ]);
    }

    public function updateStatus(string $id): void
    {
        $this->verifyCsrf();
        $status = trim((string) ($_POST['status'] ?? 'new'));
        $this->leadRepository->updateStatus((int) $id, $status);
        $this->flash('success', 'Đã cập nhật trạng thái liên hệ.');
        $this->redirect('/admin/leads');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->leadRepository->delete((int) $id);
        $this->flash('success', 'Đã xóa liên hệ.');
        $this->redirect('/admin/leads');
    }
}
