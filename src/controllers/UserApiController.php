<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Request;
use App\Session;

/**
 * Endpointy JSON panelu administratora. Rolę administratora i token CSRF
 * sprawdza Routing, zanim to się wykona.
 */
final class UserApiController extends AppController
{
    public function __construct(
        Session $session,
        private readonly UserRepositoryInterface $users,
        private readonly Request $request,
    ) {
        parent::__construct($session);
    }

    public function index(): never
    {
        $currentId = $this->session->userId();

        $this->json(['data' => array_map(
            fn (User $user): array => $this->toArray($user, $currentId),
            $this->users->findAll(),
        )]);
    }

    public function block(int $id): never
    {
        if ($id === $this->session->userId()) {
            $this->json(['error' => 'Nie możesz zablokować własnego konta.'], 422);
        }

        try {
            $payload = json_decode($this->request->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->json(['error' => 'Niepoprawny JSON.'], 400);
        }

        if (!is_array($payload) || !isset($payload['isBlocked']) || !is_bool($payload['isBlocked'])) {
            $this->json(['error' => 'Pole isBlocked musi być typu boolean.'], 422);
        }

        if (!$this->users->setBlocked($id, $payload['isBlocked'])) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->json(['data' => ['id' => $id, 'isBlocked' => $payload['isBlocked']]]);
    }

    public function delete(int $id): never
    {
        if ($id === $this->session->userId()) {
            $this->json(['error' => 'Nie możesz usunąć własnego konta.'], 422);
        }

        if (!$this->users->delete($id)) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->noContent();
    }

    /**
     * Kontrakt JSON: jawna lista pól, więc hash hasła nigdy nie trafia do odpowiedzi.
     *
     * @return array<string, int|string|bool|null>
     */
    private function toArray(User $user, ?int $currentId): array
    {
        return [
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()->value,
            'roleLabel' => $user->getRole()->label(),
            'isBlocked' => $user->isBlocked(),
            'isCurrent' => $user->getId() === $currentId,
        ];
    }
}
