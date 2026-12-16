<?php

declare(strict_types=1);

namespace App\Repository;

/** Wynik zliczenia nieudanych logowań w oknie czasu: ile ich było i ile sekund temu była ostatnia. */
final class FailureWindow
{
    public function __construct(
        public readonly int $count,
        public readonly ?int $secondsSinceLast,
    ) {
    }
}
