<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class PdoLoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip_address)',
        );
        $statement->execute(['email' => mb_substr($email, 0, 255), 'ip_address' => $ipAddress]);

        // Porządkowanie: wpisy starsze niż doba nie są potrzebne do limitu prób.
        $this->database->exec("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL '1 day'");
    }

    public function failuresForEmailAndIp(string $email, string $ipAddress, int $windowSeconds): FailureWindow
    {
        return $this->summarize(
            'email = :email AND ip_address = :ip_address',
            ['email' => mb_substr($email, 0, 255), 'ip_address' => $ipAddress],
            $windowSeconds,
        );
    }

    public function failuresForIp(string $ipAddress, int $windowSeconds): FailureWindow
    {
        return $this->summarize('ip_address = :ip_address', ['ip_address' => $ipAddress], $windowSeconds);
    }

    public function clearFailures(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip_address',
        );
        $statement->execute(['email' => mb_substr($email, 0, 255), 'ip_address' => $ipAddress]);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function summarize(string $condition, array $parameters, int $windowSeconds): FailureWindow
    {
        // $condition pochodzi wyłącznie z tej klasy, a wartości idą jako parametry.
        $statement = $this->database->prepare(
            'SELECT COUNT(*) AS failures,
                    EXTRACT(EPOCH FROM (NOW() - MAX(attempted_at)))::int AS seconds_since_last
             FROM login_attempts
             WHERE ' . $condition . ' AND attempted_at > NOW() - make_interval(secs => :window)',
        );
        $statement->bindValue('window', $windowSeconds, PDO::PARAM_INT);
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->execute();
        $row = $statement->fetch();

        return new FailureWindow(
            (int) $row['failures'],
            $row['seconds_since_last'] === null ? null : (int) $row['seconds_since_last'],
        );
    }
}
