<?php

declare(strict_types=1);

namespace App\Repository;

interface LoginAttemptRepositoryInterface
{
    public function recordFailure(string $email, string $ipAddress): void;

    public function failuresForEmailAndIp(string $email, string $ipAddress, int $windowSeconds): FailureWindow;

    public function failuresForIp(string $ipAddress, int $windowSeconds): FailureWindow;

    /** Po udanym logowaniu licznik dla tej pary (e-mail, IP) zaczyna się od zera. */
    public function clearFailures(string $email, string $ipAddress): void;
}
