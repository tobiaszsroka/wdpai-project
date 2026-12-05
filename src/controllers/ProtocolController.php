<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\InstallationRepositoryInterface;
use App\Repository\TicketRepositoryInterface;
use App\Request;
use App\Session;

final class ProtocolController extends AppController
{
    public function __construct(
        Session $session,
        private readonly InstallationRepositoryInterface $installations,
        private readonly TicketRepositoryInterface $tickets,
        private readonly Request $request,
    ) {
        parent::__construct($session);
    }

    public function index(): void
    {
        $all = $this->installations->findAll();
        $id = $this->request->query('installation');

        if ($id === null) {
            $id = isset($all[0]) ? (string) $all[0]->getId() : null;
        }

        $installation = $id !== null && ctype_digit($id) ? $this->installations->find((int) $id) : null;

        if ($installation === null) {
            $this->renderNotFound();

            return;
        }

        $latestTicket = $this->tickets->findByInstallationId($installation->getId())[0] ?? null;
        $today = new \DateTimeImmutable('today');

        $this->render('protocols', [
            'pageTitle' => 'Protokół prac',
            'active' => 'protocols',
            'installations' => $all,
            'protocol' => [
                'installationId' => $installation->getId(),
                // Wersja robocza: numer wynika z instalacji, bo protokoły nie są jeszcze zapisywane w bazie.
                'number' => sprintf('P/%s/%03d', $today->format('Y'), $installation->getId()),
                'date' => $today->format('d.m.Y'),
                'type' => $installation->getType(),
                'client' => $installation->getClientName(),
                'address' => $installation->getAddress(),
                'technician' => $latestTicket?->getTechnician() ?? (string) $this->session->userName(),
                'devices' => array_map(
                    static fn ($device): array => [$device->getName(), '1 szt.'],
                    $installation->getDevices(),
                ),
                'description' => $latestTicket === null
                    ? ''
                    : $latestTicket->getTitle() . '. ' . $latestTicket->getDescription(),
            ],
        ]);
    }
}
