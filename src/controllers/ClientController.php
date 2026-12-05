<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Installation;
use App\Repository\ClientRepositoryInterface;
use App\Repository\InstallationRepositoryInterface;
use App\Request;
use App\Session;

final class ClientController extends AppController
{
    public function __construct(
        Session $session,
        private readonly ClientRepositoryInterface $clients,
        private readonly InstallationRepositoryInterface $installations,
        private readonly Request $request,
    ) {
        parent::__construct($session);
    }

    public function index(): void
    {
        $clients = $this->clients->findAll();
        $selected = $this->selectedClient($clients);

        if ($selected === false) {
            $this->renderNotFound();

            return;
        }

        $byClient = [];
        foreach ($this->installations->findAll() as $installation) {
            $byClient[$installation->getClientId()][] = $installation;
        }

        $summaries = [];
        foreach ($clients as $client) {
            $summaries[$client->getId()] = $this->summarize($byClient[$client->getId()] ?? []);
        }

        // Karta instalacji z urządzeniami jest pobierana tylko dla wybranego klienta.
        $cards = $selected === null ? [] : array_map(
            fn (Installation $installation): Installation => $this->installations->find($installation->getId()) ?? $installation,
            $byClient[$selected->getId()] ?? [],
        );

        $this->render('clients', [
            'pageTitle' => 'Klienci i instalacje',
            'active' => 'clients',
            'clients' => $clients,
            'summaries' => $summaries,
            'selected' => $selected,
            'installations' => $cards,
            'today' => new \DateTimeImmutable('today'),
        ]);
    }

    /**
     * Klient wskazany parametrem ?id=, a bez niego pierwszy z listy.
     *
     * @param list<Client> $clients
     * @return Client|null|false null gdy nie ma żadnych klientów, false gdy wskazany nie istnieje
     */
    private function selectedClient(array $clients): Client|null|false
    {
        $id = $this->request->query('id');

        if ($id === null) {
            return $clients[0] ?? null;
        }

        return ctype_digit($id) ? ($this->clients->find((int) $id) ?? false) : false;
    }

    /** @param list<Installation> $installations */
    private function summarize(array $installations): string
    {
        $count = count($installations);

        if ($count === 0) {
            return 'brak instalacji';
        }

        $city = trim((string) strrchr($installations[0]->getAddress(), ',') ?: $installations[0]->getAddress(), ', ');

        return $count . ' ' . $this->pluralizeInstallations($count) . ' · ' . $city;
    }

    private function pluralizeInstallations(int $count): string
    {
        $lastDigit = $count % 10;
        $lastTwo = $count % 100;

        return match (true) {
            $count === 1 => 'instalacja',
            $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwo < 12 || $lastTwo > 14) => 'instalacje',
            default => 'instalacji',
        };
    }
}
