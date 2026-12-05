<?php

declare(strict_types=1);

namespace App\Model;

/** Klient firmy serwisowej (osoba lub firma). */
final class Client
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly ?string $email = null,
        private readonly ?string $phone = null,
    ) {
        if ($id <= 0) {
            throw new \InvalidArgumentException('Client id must be positive.');
        }

        if (trim($name) === '') {
            throw new \InvalidArgumentException('Client name must not be empty.');
        }
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    /** Dane kontaktowe w jednej linii albo null, gdy nie podano żadnych. */
    public function getContact(): ?string
    {
        $parts = array_filter([$this->email, $this->phone], static fn (?string $part): bool => $part !== null);

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
