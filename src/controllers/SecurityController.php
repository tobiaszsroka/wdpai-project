<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\RegisterData;
use App\Request;
use App\Service\AccountBlockedException;
use App\Service\AuthService;
use App\Service\MailService;
use App\Service\TooManyLoginAttemptsException;
use App\Service\ValidationException;
use App\Session;
use RuntimeException;

final class SecurityController extends AppController
{
    private const AREA_MOBILE = 'mobile';

    public function __construct(
        Session $session,
        private readonly AuthService $auth,
        private readonly Request $request,
        private readonly MailService $mailer,
    ) {
        parent::__construct($session);
    }

    public function login(): void
    {
        $this->handleLogin('login');
    }

    public function mobileLogin(): void
    {
        $this->handleLogin('mobile/login');
    }

    public function register(): void
    {
        $this->redirectIfLoggedIn();

        if ($this->request->getMethod() !== 'POST') {
            $this->renderRegisterForm();

            return;
        }

        $data = new RegisterData(
            (string) $this->request->post('name'),
            (string) $this->request->post('email'),
            (string) $this->request->post('password'),
            (string) $this->request->post('passwordConfirmation'),
        );

        try {
            $user = $this->auth->registerClient($data);
        } catch (ValidationException $exception) {
            http_response_code(422);
            // Hasła nie wracają do formularza, tylko imię i e-mail.
            $this->renderRegisterForm($exception->getErrors(), $data);

            return;
        }

        // Konto jest już zapisane, więc błąd poczty go nie cofa. Szczegóły SMTP trafiają tylko do logu.
        try {
            $this->mailer->sendWelcomeEmail($user->getEmail(), $user->getName());
            $mailStatus = 'sent';
        } catch (RuntimeException $exception) {
            error_log('[mail] Nie wysłano wiadomości powitalnej: ' . $exception->getMessage());
            $mailStatus = 'failed';
        }

        $this->redirect('/login?registered=1&mail=' . $mailStatus);
    }

    public function logout(): void
    {
        $area = $this->request->post('area');
        $this->session->logout();
        $this->redirect($area === self::AREA_MOBILE ? '/m/login' : '/login');
    }

    private function handleLogin(string $view): void
    {
        $this->redirectIfLoggedIn();

        if ($this->request->getMethod() !== 'POST') {
            $this->renderLoginForm($view, [
                'registered' => $this->request->query('registered') === '1',
                'mailFailed' => $this->request->query('mail') === 'failed',
            ]);

            return;
        }

        $email = (string) $this->request->post('email');

        try {
            $user = $this->auth->authenticate(
                $email,
                (string) $this->request->post('password'),
                $this->request->ip(),
            );
        } catch (TooManyLoginAttemptsException $exception) {
            http_response_code(429);
            header('Retry-After: ' . $exception->retryAfterSeconds);
            $this->renderLoginForm($view, [
                'errors' => ['Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za ' . (int) ceil($exception->retryAfterSeconds / 60) . ' min.'],
                'email' => $email,
            ]);

            return;
        } catch (AccountBlockedException) {
            http_response_code(403);
            $this->renderLoginForm($view, [
                'errors' => ['Konto jest zablokowane. Skontaktuj się z administratorem.'],
                'email' => $email,
            ]);

            return;
        }

        if ($user === null) {
            http_response_code(401);
            $this->renderLoginForm($view, ['errors' => ['Nieprawidłowy e-mail lub hasło.'], 'email' => $email]);

            return;
        }

        $this->session->login($user);
        $this->redirect($user->getRole()->homePath());
    }

    /** @param array<string, mixed> $data */
    private function renderLoginForm(string $view, array $data = []): void
    {
        $this->render($view, $data + [
            'pageTitle' => 'Logowanie',
            'registered' => false,
            'mailFailed' => false,
            'errors' => [],
            'email' => '',
            'emailMax' => AuthService::EMAIL_MAX_LENGTH,
            'passwordMax' => AuthService::PASSWORD_MAX_BYTES,
        ]);
    }

    /** Zalogowanego użytkownika odsyła do jego strony głównej i kończy żądanie. */
    private function redirectIfLoggedIn(): void
    {
        $role = $this->session->role();

        if ($role !== null) {
            $this->redirect($role->homePath());
        }
    }

    /** @param array<string, string> $errors */
    private function renderRegisterForm(array $errors = [], ?RegisterData $data = null): void
    {
        $this->render('register', [
            'pageTitle' => 'Rejestracja',
            'passwordMinLength' => AuthService::PASSWORD_MIN_LENGTH,
            'passwordMax' => AuthService::PASSWORD_MAX_BYTES,
            'nameMax' => AuthService::NAME_MAX_LENGTH,
            'emailMax' => AuthService::EMAIL_MAX_LENGTH,
            'errors' => $errors,
            'name' => $data?->name ?? '',
            'email' => $data?->email ?? '',
        ]);
    }
}
