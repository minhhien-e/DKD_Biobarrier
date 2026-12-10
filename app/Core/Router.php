<?php

class Router
{
    private Container $container;
    private ExceptionHandler $exceptionHandler;

    /** @var array<string, array<string, array{0: string, 1: string}>> */
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function __construct(Container $container, ExceptionHandler $exceptionHandler)
    {
        $this->container = $container;
        $this->exceptionHandler = $exceptionHandler;
    }

    /**
     * @param array{0: string, 1: string} $handler
     */
    public function get(string $pattern, array $handler): void
    {
        $this->routes['GET'][$pattern] = $handler;
    }

    /**
     * @param array{0: string, 1: string} $handler
     */
    public function post(string $pattern, array $handler): void
    {
        $this->routes['POST'][$pattern] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $cleanPath = $this->normalizePath($uri);
        $methodRoutes = $this->routes[$method] ?? [];

        if (isset($methodRoutes[$cleanPath])) {
            [$controllerClass, $action] = $methodRoutes[$cleanPath];
            $controller = $this->container->make($controllerClass);
            try {
                $controller->$action();
            } catch (Throwable $exception) {
                $this->exceptionHandler->handle($exception);
            }
            return;
        }

        foreach ($methodRoutes as $pattern => [$controllerClass, $action]) {
            if (!str_contains($pattern, '{')) {
                continue;
            }

            $regex = '#^' . preg_replace('#\{[a-zA-Z_][a-zA-Z0-9_]*\}#', '([^/]+)', $pattern) . '$#';
            if (preg_match($regex, $cleanPath, $matches)) {
                array_shift($matches);
                $controller = $this->container->make($controllerClass);
                try {
                    $controller->$action(...$matches);
                } catch (Throwable $exception) {
                    $this->exceptionHandler->handle($exception);
                }
                return;
            }
        }

        $this->container->make(BaseController::class)->renderNotFound();
    }

    private function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $cleanPath = rtrim(preg_replace('#^/index\.php#', '', $path), '/') ?: '/';

        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($cleanPath, $scriptDir)) {
            $cleanPath = rtrim(substr($cleanPath, strlen($scriptDir)), '/') ?: '/';
        }

        return $cleanPath;
    }
}
