<?php

declare(strict_types=1);

namespace App\Service;

/** Za dużo nieudanych prób logowania: formularz jest chwilowo zablokowany. */
final class TooManyLoginAttemptsException extends \RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many failed login attempts.');
    }
}
