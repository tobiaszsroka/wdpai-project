<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Installation;
use App\Model\TicketStatus;
use App\Repository\InstallationRepositoryInterface;
use App\Repository\TicketRepositoryInterface;
use App\Session;

final class DashboardController extends AppController
{
    private const LATEST_TICKETS = 4;
    private const UPCOMING_INSPECTIONS = 4;
    private const INSPECTION_WINDOW_DAYS = 30;

    private const WEEKDAYS = ['niedziela', 'poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota'];
    private const MONTHS = [
        1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca',
        'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia',
    ];

    public function __construct(
        Session $session,
        private readonly TicketRepositoryInterface $tickets,
        private readonly InstallationRepositoryInterface $installations,
    ) {
        parent::__construct($session);
    }

    public function index(): void
    {
        $today = new \DateTimeImmutable('today');
        $tickets = $this->tickets->findAll();
        $installations = $this->installations->findAll();

        usort(
            $installations,
            static fn (Installation $a, Installation $b): int => $a->getNextInspection() <=> $b->getNextInspection(),
        );

        $daysLeft = array_map(
            static fn (Installation $installation): int => $installation->daysUntilInspection($today),
            $installations,
        );

        $this->render('dashboard', [
            'pageTitle' => 'Panel główny',
            'active' => 'dashboard',
            'today' => $this->formatLongDate($today),
            'stats' => [
                'Otwarte zgłoszenia' => count(array_filter(
                    $tickets,
                    static fn ($ticket): bool => $ticket->getStatus() !== TicketStatus::Done,
                )),
                'Pilne' => count(array_filter($tickets, static fn ($ticket): bool => $ticket->isUrgent())),
                'Przeglądy w 30 dni' => count(array_filter(
                    $daysLeft,
                    static fn (int $days): bool => $days >= 0 && $days <= self::INSPECTION_WINDOW_DAYS,
                )),
                'Przeglądy po terminie' => count(array_filter($daysLeft, static fn (int $days): bool => $days < 0)),
            ],
            'tickets' => array_slice($tickets, 0, self::LATEST_TICKETS),
            'inspections' => array_slice($installations, 0, self::UPCOMING_INSPECTIONS),
            'todayDate' => $today,
        ]);
    }

    private function formatLongDate(\DateTimeImmutable $date): string
    {
        return ucfirst(self::WEEKDAYS[(int) $date->format('w')]) . ', ' . $date->format('j') . ' '
            . self::MONTHS[(int) $date->format('n')] . ' ' . $date->format('Y');
    }
}
