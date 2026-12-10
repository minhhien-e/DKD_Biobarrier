<?php

class AdminLeadController extends AdminBaseController
{
    private AdminLeadRepositoryInterface $leadRepository;

    public function __construct(
        AdminLeadRepositoryInterface $leadRepository,
        private AdminBatchDeleteService $deleteService
    ) {
        parent::__construct();
        $this->leadRepository = $leadRepository;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $this->renderAdmin('admin/leads/index.php', [
            'pageTitle' => 'Khách liên hệ - ' . APP_NAME,
            'pageHeading' => 'Danh sách Khách đăng ký & Tư vấn',
            'activeMenu' => 'leads',
            'leads' => $this->leadRepository->findAll($search),
            'searchTerm' => $search,
            'searchLabel' => 'Tên khách liên hệ',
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
        $this->deleteService->delete('leads', [$id]);
        $this->flash('success', 'Đã xóa liên hệ.');
        $this->redirect('/admin/leads');
    }
}
