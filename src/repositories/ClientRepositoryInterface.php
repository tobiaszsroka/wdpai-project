<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Client;

interface ClientRepositoryInterface
{
    /** @return list<Client> */
    public function findAll(): array;

    public function find(int $id): ?Client;
}
