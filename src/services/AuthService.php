<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\RegisterData;
use App\Model\User;
use App\Repository\EmailAlreadyUsedException;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Repository\UserRepositoryInterface;

final class AuthService
{
    public const PASSWORD_MIN_LENGTH = 8;
    /** bcrypt uwzględnia tylko pierwsze 72 bajty hasła, a dłuższe wejście to zbędne obciążenie serwera. */
    public const PASSWORD_MAX_BYTES = 72;
    public const NAME_MAX_LENGTH = 120;
    public const EMAIL_MAX_LENGTH = 255;

    /** Limit prób: po tylu nieudanych logowaniach w oknie formularz jest blokowany na czas okna. */
    private const MAX_FAILURES_PER_EMAIL_AND_IP = 5;
    private const MAX_FAILURES_PER_IP = 20;
    private const LOCK_WINDOW_SECONDS = 900;

    /** Hash do „pustej” weryfikacji, aby czas odpowiedzi nie zdradzał, czy e-mail istnieje. */
    private const DUMMY_HASH = '$2y$10$esvFriDWZb5lpYIAL7Yjge/mhLTrXpa7hfuUN8ri/4MID82qotPki';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly LoginAttemptRepositoryInterface $attempts,
        private readonly SecurityLog $securityLog,
    ) {
    }

    /**
     * Tworzy konto klienta (rola jest zawsze „klient”, użytkownik jej nie wybiera).
     *
     * @throws ValidationException gdy dane są niepoprawne
     */
    public function registerClient(RegisterData $data): User
    {
        $name = trim($data->name);
        $email = mb_strtolower(trim($data->email));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Podaj imię i nazwisko.';
        } elseif (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            $errors['name'] = 'Imię i nazwisko może mieć najwyżej ' . self::NAME_MAX_LENGTH . ' znaków.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > self::EMAIL_MAX_LENGTH) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }

        if (mb_strlen($data->password) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = 'Hasło musi mieć co najmniej ' . self::PASSWORD_MIN_LENGTH . ' znaków.';
        } elseif (strlen($data->password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Hasło może mieć najwyżej ' . self::PASSWORD_MAX_BYTES . ' bajtów.';
        } elseif ($data->password !== $data->passwordConfirmation) {
            $errors['passwordConfirmation'] = 'Hasła nie są takie same.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $user = User::register($name, $email, $data->password);

        try {
            $this->users->saveClientAccount($user, $name);
        } catch (EmailAlreadyUsedException) {
            // Ten sam komunikat co przy innych błędach pola e-mail, bez ujawniania szczegółów konta.
            throw new ValidationException(['email' => 'Nie można utworzyć konta dla tego adresu e-mail.']);
        }

        return $user;
    }

    /**
     * Zwraca użytkownika po poprawnym logowaniu albo null (bez wskazywania, co było błędne).
     *
     * @throws TooManyLoginAttemptsException gdy z tego adresu było zbyt wiele nieudanych prób
     * @throws AccountBlockedException gdy hasło jest poprawne, ale konto jest zablokowane
     */
    public function authenticate(string $email, string $password, string $ipAddress): ?User
    {
        $email = mb_strtolower(trim($email));

        $this->assertNotLocked($email, $ipAddress);

        // Zbyt długie dane odrzucamy od razu, żeby nie kosztowały hashowania ani zapytania do bazy.
        $user = mb_strlen($email) > self::EMAIL_MAX_LENGTH || strlen($password) > self::PASSWORD_MAX_BYTES
            ? null
            : $this->users->findByEmail($email);

        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);
            $this->registerFailure($email, $ipAddress);

            return null;
        }

        if (!$user->verifyPassword($password)) {
            $this->registerFailure($email, $ipAddress);

            return null;
        }

        $this->attempts->clearFailures($email, $ipAddress);

        // Blokadę zdradzamy dopiero po poprawnym haśle, więc nie ujawnia ona, że konto istnieje.
        if ($user->isBlocked()) {
            $this->securityLog->loginBlockedAccount($email, $ipAddress);

            throw new AccountBlockedException('Account is blocked.');
        }

        return $user;
    }

    private function assertNotLocked(string $email, string $ipAddress): void
    {
        $byEmail = $this->attempts->failuresForEmailAndIp($email, $ipAddress, self::LOCK_WINDOW_SECONDS);
        $byIp = $this->attempts->failuresForIp($ipAddress, self::LOCK_WINDOW_SECONDS);

        if ($byEmail->count < self::MAX_FAILURES_PER_EMAIL_AND_IP && $byIp->count < self::MAX_FAILURES_PER_IP) {
            return;
        }

        $this->securityLog->loginLocked($email, $ipAddress);

        $window = $byEmail->count >= self::MAX_FAILURES_PER_EMAIL_AND_IP ? $byEmail : $byIp;
        $retryAfter = self::LOCK_WINDOW_SECONDS - ($window->secondsSinceLast ?? 0);

        throw new TooManyLoginAttemptsException(max(1, $retryAfter));
    }

    private function registerFailure(string $email, string $ipAddress): void
    {
        $this->attempts->recordFailure($email, $ipAddress);
        $this->securityLog->loginFailed($email, $ipAddress);
    }
}
