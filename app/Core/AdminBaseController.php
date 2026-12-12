<?php

abstract class AdminBaseController extends ViewController
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    protected function verifyCsrf(): void
    {
        $token = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($token === '' || !hash_equals($this->csrfToken(), $token)) {
            http_response_code(403);
            exit(Translator::translate('feedback.csrf'));
        }
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string}|null */
    protected function pullFlash(): ?array
    {
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $flash;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
        exit;
    }

    /** @param array{slug: string, error: ?string} $result */
    protected function respondToSlugCheck(array $result): void
    {
        http_response_code($result['error'] === null ? 200 : 409);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    protected function readJson(): array
    {
        $payload = json_decode((string) file_get_contents('php://input'), true);

        return is_array($payload) ? $payload : [];
    }

    protected function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    protected function searchTerm(): string
    {
        $query = $_GET['q'] ?? '';

        return is_string($query) ? trim($query) : '';
    }

    protected function queryId(string $name): ?int
    {
        $id = filter_var($_GET[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    protected function selectedLanguageCode(): ?string
    {
        $code = $_GET['language_code'] ?? null;
        return is_string($code) && $code !== '' ? $code : null;
    }

    protected function renderAdmin(string $view, array $data = [], ?string $layout = 'layouts/admin/main.php'): void
    {
        $data = array_merge([
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
            'activeMenu' => $data['activeMenu'] ?? 'dashboard',
        ], $data);

        $this->renderView($view, $data, $layout);
    }
}
