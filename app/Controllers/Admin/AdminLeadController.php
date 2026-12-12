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
            'pageTitle' => Translator::translate('admin.leads') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.leads'),
            'activeMenu' => 'leads',
            'leads' => $this->leadRepository->findAll($search),
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin_pages.lead_search'),
        ]);
    }

    public function updateStatus(string $id): void
    {
        $this->verifyCsrf();
        $status = trim((string) ($_POST['status'] ?? 'new'));
        $this->leadRepository->updateStatus((int) $id, $status);
        $this->flash('success', Translator::translate('admin_pages.lead_updated'));
        $this->redirect('/admin/leads');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('leads', [$id]);
        $this->flash('success', Translator::translate('admin_pages.lead_deleted'));
        $this->redirect('/admin/leads');
    }
}
