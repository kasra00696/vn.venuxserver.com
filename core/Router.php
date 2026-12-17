<?php
/**
 * vnserver - Fast & Lightweight MVC Router
 * مدیریت درخواست‌های وب و API، استخراج پارامترهای آدرس و ارسال به کنترلرها
 */

namespace VnServer\Core;

class Router
{
    private array $routes = [];
    private $notFoundHandler = null;

    public function get(string $path, $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    public function head(string $path, $handler): self
    {
        return $this->addRoute('HEAD', $path, $handler);
    }

    public function post(string $path, $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    public function any(string $path, $handler): self
    {
        $this->addRoute('GET', $path, $handler);
        $this->addRoute('POST', $path, $handler);
        return $this;
    }

    public function setNotFound($handler): self
    {
        $this->notFoundHandler = $handler;
        return $this;
    }

    private function addRoute(string $method, string $path, $handler): self
    {
        // تبدیل مسیر به الگوی regex با متغیرهای {param} و پشتیبانی از وایلدکارت *
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', trim($path, '/'));
        $pattern = str_replace('*', '.*', $pattern);
        $regex = '#^' . ($pattern === '' ? '' : $pattern) . '$#';

        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $regex,
            'handler' => $handler,
            'rawPath' => $path
        ];
        return $this;
    }

    public static function requestPath(): string
    {
        $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        // حذف زیرپوشه‌های پروژه در صورت نصب در ساب‌دایرکتوری
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== '/' && $scriptName !== '\\' && strpos($uri, $scriptName) === 0) {
            $uri = substr($uri, strlen($scriptName));
        }

        return '/' . trim($uri, '/');
    }

    /**
     * اجرای مسیریابی بر اساس آدرس فعلی درخواست
     */
    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $trimmedUri = ltrim(self::requestPath(), '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            if (preg_match($route['pattern'], $trimmedUri, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }

                $this->executeHandler($route['handler'], $params);
                return;
            }
        }

        // اگر هیچ مسیری یافت نشد
        if ($this->notFoundHandler) {
            $this->executeHandler($this->notFoundHandler, []);
        } else {
            http_response_code(404);
            if ($this->isJsonRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'مسیر درخواستی یافت نشد (404 Not Found).'], JSON_UNESCAPED_UNICODE);
            } else {
                require dirname(__DIR__) . '/views/errors/404.php';
            }
        }
    }

    private function executeHandler($handler, array $params = []): void
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, [$params]);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            if (is_string($class)) {
                $controller = new $class();
            } else {
                $controller = $class;
            }
            call_user_func_array([$controller, $method], [$params]);
            return;
        }

        if (is_string($handler) && strpos($handler, '@') !== false) {
            [$className, $methodName] = explode('@', $handler, 2);
            $fullClass = '\\VnServer\\Controllers\\' . $className;
            if (class_exists($fullClass)) {
                $controller = new $fullClass();
                call_user_func_array([$controller, $methodName], [$params]);
                return;
            }
        }

        throw new \RuntimeException("Handler cannot be executed: " . print_r($handler, true));
    }

    public static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return (strpos($accept, 'application/json') !== false || strpos($contentType, 'application/json') !== false || (isset($_GET['format']) && $_GET['format'] === 'json'));
    }

    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
