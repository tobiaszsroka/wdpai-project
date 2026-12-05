<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Client;
use PDO;

final class PdoClientRepository implements ClientRepositoryInterface
{
    private const SELECT = 'SELECT id, name, email, phone FROM clients';

    public function __construct(private readonly PDO $database)
    {
    }

    public function findAll(): array
    {
        $statement = $this->database->query(self::SELECT . ' ORDER BY id');

        return array_map($this->mapRowToClient(...), $statement->fetchAll());
    }

    public function find(int $id): ?Client
    {
        $statement = $this->database->prepare(self::SELECT . ' WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToClient($row);
    }

    /** @param array<string, mixed> $row */
    private function mapRowToClient(array $row): Client
    {
        return new Client(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: $row['email'] === null ? null : (string) $row['email'],
            phone: $row['phone'] === null ? null : (string) $row['phone'],
        );
    }
}
