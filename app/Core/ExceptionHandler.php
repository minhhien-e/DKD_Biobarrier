<?php

class ExceptionHandler
{
    public function __construct(private Container $container)
    {
    }

    public function handle(Throwable $exception): void
    {
        if ($exception instanceof NotFoundException) {
            $this->container->make(BaseController::class)->renderNotFound($exception->detail());
            return;
        }

        if ($exception instanceof AppException) {
            $this->renderProblem($exception);
            return;
        }

        error_log((string) $exception);
        http_response_code(500);
        header('Content-Type: application/problem+json; charset=UTF-8');
        echo json_encode([
            'type' => 'https://dkdbiobarrier.com/problems/internal-error',
            'title' => 'Lỗi hệ thống',
            'status' => 500,
            'detail' => 'Đã xảy ra lỗi khi xử lý yêu cầu.',
            'instance' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function renderProblem(AppException $exception): void
    {
        http_response_code($exception->status());
        header('Content-Type: application/problem+json; charset=UTF-8');
        echo json_encode(
            $exception->toProblemDetails(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}
