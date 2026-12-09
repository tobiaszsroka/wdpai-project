<?php

declare(strict_types=1);

namespace App\Controller;

final class AdminController extends AppController
{
    /** Szkielet panelu; listę użytkowników pobiera public/js/users.js przez /api/users. */
    public function users(): void
    {
        $this->render('admin-users', [
            'pageTitle' => 'Użytkownicy',
            'active' => 'users',
            'scripts' => ['/js/users.js'],
        ]);
    }
}
