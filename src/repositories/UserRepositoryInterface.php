<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

interface UserRepositoryInterface
{
    /** Wyszukiwanie bez rozróżniania wielkości liter. */
    public function findByEmail(string $email): ?User;

    /** @return list<User> */
    public function findAll(): array;

    /** @return bool false, gdy użytkownik o tym id nie istnieje */
    public function delete(int $id): bool;

    /** @return bool false, gdy użytkownik o tym id nie istnieje */
    public function setBlocked(int $id, bool $isBlocked): bool;

    /**
     * Tworzy klienta i jego konto w jednej transakcji. Ustawia id użytkownika.
     *
     * @throws EmailAlreadyUsedException gdy adres jest już zajęty
     */
    public function saveClientAccount(User $user, string $clientName): void;
}
