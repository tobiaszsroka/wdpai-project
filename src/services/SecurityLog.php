<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Dziennik zdarzeń bezpieczeństwa (trafia do logu PHP, w Dockerze: docker compose logs php).
 * Nigdy nie zapisuje haseł. E-mail jest kodowany jako JSON, więc znaki nowej linii
 * w danych od użytkownika nie pozwolą podrobić kolejnego wpisu w logu.
 */
final class SecurityLog
{
    public function loginFailed(string $email, string $ipAddress): void
    {
        $this->write('login_failed', $email, $ipAddress);
    }

    public function loginLocked(string $email, string $ipAddress): void
    {
        $this->write('login_locked', $email, $ipAddress);
    }

    public function loginBlockedAccount(string $email, string $ipAddress): void
    {
        $this->write('login_blocked_account', $email, $ipAddress);
    }

    private function write(string $event, string $email, string $ipAddress): void
    {
        error_log(sprintf(
            '[security] %s email=%s ip=%s',
            $event,
            json_encode(mb_substr($email, 0, 100), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            $ipAddress,
        ));
    }
}
