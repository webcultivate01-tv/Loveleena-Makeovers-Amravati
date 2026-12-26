<?php
namespace App\Core;

/**
 * Base controller — shared helpers for every controller.
 */
abstract class Controller
{
    /** Render a view (through the layout by default). */
    protected function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        (new View())->render($view, $data, $layout);
    }

    /** Redirect to a path relative to the panel base (e.g. '/login'). */
    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_PATH . $path);
        exit;
    }

    /** Redirect to the Referer only when it is a page of this panel; otherwise to $fallback. */
    protected function redirectBackOr(string $fallback): void
    {
        $p = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        $host = ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
        $path = $p['path'] ?? '';
        if ($host !== '' && $host === ($_SERVER['HTTP_HOST'] ?? '') && str_starts_with($path, BASE_PATH . '/')) {
            header('Location: ' . $path . (isset($p['query']) ? '?' . $p['query'] : ''));
            exit;
        }
        $this->redirect($fallback);
    }

    /** Read a trimmed POST field. */
    protected function input(string $key, string $default = ''): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : $default;
    }

    /** Read a POST field as an integer. */
    protected function intInput(string $key, int $default = 0): int
    {
        return isset($_POST[$key]) ? (int) $_POST[$key] : $default;
    }

    /** Stop here unless the user is logged in. */
    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }
    }

    // ---- Flash messages (one-shot notices shown after a redirect) ----

    /** Queue a message to show on the next page load. */
    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    // ---- CSRF protection ----

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    protected function verifyCsrf(): void
    {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
            http_response_code(419);
            exit('Invalid or expired form token. Please go back and try again.');
        }
    }
}
