<?php

declare(strict_types=1);

namespace App;

/**
 * Dane bieżącego żądania HTTP. Wartości tablicowe (np. ?status[]=1) są ignorowane.
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     */
    public function __construct(
        private readonly string $method,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly string $csrfHeader = '',
        private readonly string $body = '',
        private readonly string $ip = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        // PHP wypełnia $_POST tylko dla formularzy; JSON z PATCH trzeba odczytać z treści żądania.
        $body = in_array($method, ['PATCH', 'PUT', 'DELETE'], true)
            ? (string) file_get_contents('php://input')
            : '';

        return new self($method, $_GET, $_POST, (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''), $body, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    /** Adres IP klienta widziany przez serwer (nagłówków typu X-Forwarded-For nie ufamy, bo da się je podrobić). */
    public function ip(): string
    {
        return $this->ip !== '' ? $this->ip : '0.0.0.0';
    }

    /** Token CSRF z nagłówka X-CSRF-Token (żądania wysyłane przez fetch). */
    public function csrfHeader(): string
    {
        return $this->csrfHeader;
    }

    /** Surowa treść żądania (np. JSON z metody PATCH). */
    public function body(): string
    {
        return $this->body;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function query(string $key): ?string
    {
        return is_string($this->query[$key] ?? null) ? $this->query[$key] : null;
    }

    public function post(string $key): ?string
    {
        return is_string($this->post[$key] ?? null) ? $this->post[$key] : null;
    }
}
