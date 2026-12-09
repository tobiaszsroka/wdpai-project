<?php

declare(strict_types=1);

namespace App\Service;

/** Dane logowania są poprawne, ale administrator zablokował to konto. */
final class AccountBlockedException extends \RuntimeException
{
}
