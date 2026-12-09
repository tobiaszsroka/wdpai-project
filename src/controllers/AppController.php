<?php

declare(strict_types=1);

namespace App\Controller;

use App\Session;

abstract class AppController
{
    public function __construct(protected readonly Session $session)
    {
    }

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $variables += [
            'csrfToken' => $this->session->csrfToken(),
            'currentUser' => $this->session->isLoggedIn()
                ? ['name' => (string) $this->session->userName(), 'role' => $this->session->role()]
                : null,
        ];

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    /**
     * Odpowiedź JSON dla endpointów API. Kończy żądanie.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Odpowiedź 204 bez treści (np. po udanym DELETE). Kończy żądanie. */
    protected function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    protected function renderNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
        ]);
    }

    protected function renderForbidden(): void
    {
        http_response_code(403);
        $this->render('forbidden', [
            'pageTitle' => 'Brak dostępu',
        ]);
    }

    protected function renderBadRequest(): void
    {
        http_response_code(400);
        $this->render('bad-request', [
            'pageTitle' => 'Nieprawidłowe żądanie',
        ]);
    }

    /**
     * Przekierowanie po udanym POST (wzorzec Post/Redirect/Get). Kończy żądanie,
     * więc kod po wywołaniu nigdy się nie wykona.
     */
    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
