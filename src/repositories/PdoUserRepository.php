<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use App\Model\UserRole;
use PDO;
use PDOException;

final class PdoUserRepository implements UserRepositoryInterface
{
    private const UNIQUE_VIOLATION = '23505';

    public function __construct(private readonly PDO $database)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, client_id, name, email, password_hash, role, is_blocked
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1',
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    public function findAll(): array
    {
        // Lista dla administratora: bez password_hash, bo do wyświetlenia nie jest potrzebny.
        $statement = $this->database->query(
            'SELECT id, client_id, name, email, role, is_blocked
             FROM users
             ORDER BY id ASC',
        );

        return array_map(
            static fn (array $row): User => User::withoutCredentials(
                (int) $row['id'],
                (string) $row['name'],
                (string) $row['email'],
                UserRole::from((string) $row['role']),
                $row['client_id'] === null ? null : (int) $row['client_id'],
                $row['is_blocked'] === true || $row['is_blocked'] === 't' || $row['is_blocked'] === '1',
            ),
            $statement->fetchAll(),
        );
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function setBlocked(int $id, bool $isBlocked): bool
    {
        $statement = $this->database->prepare('UPDATE users SET is_blocked = :is_blocked WHERE id = :id');
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->bindValue('is_blocked', $isBlocked, PDO::PARAM_BOOL);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function saveClientAccount(User $user, string $clientName): void
    {
        $this->database->beginTransaction();

        try {
            $client = $this->database->prepare(
                'INSERT INTO clients (name, email) VALUES (:name, :email) RETURNING id',
            );
            $client->execute(['name' => $clientName, 'email' => $user->getEmail()]);
            $clientId = (int) $client->fetchColumn();

            $account = $this->database->prepare(
                'INSERT INTO users (client_id, name, email, password_hash, role)
                 VALUES (:client_id, :name, :email, :password_hash, :role)
                 RETURNING id',
            );
            $account->execute([
                'client_id' => $clientId,
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'password_hash' => $user->getPasswordHash(),
                'role' => UserRole::Client->value,
            ]);

            $userId = (int) $account->fetchColumn();
            $this->database->commit();
            $user->setId($userId);
        } catch (PDOException $exception) {
            $this->database->rollBack();

            if ($exception->getCode() === self::UNIQUE_VIOLATION) {
                throw new EmailAlreadyUsedException('E-mail already registered.', 0, $exception);
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $row */
    private function mapRowToUser(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            role: UserRole::from((string) $row['role']),
            clientId: $row['client_id'] === null ? null : (int) $row['client_id'],
            passwordHash: (string) $row['password_hash'],
            isBlocked: $row['is_blocked'] === true || $row['is_blocked'] === 't' || $row['is_blocked'] === '1',
        );
    }
}
