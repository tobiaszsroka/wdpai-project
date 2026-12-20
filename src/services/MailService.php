<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Wysyła e-maile przez SMTP (w środowisku deweloperskim do Mailpit).
 *
 * Klasa zna protokół SMTP, dzięki czemu kontroler nie otwiera gniazd i nie zna poleceń serwera.
 * Błędy zgłasza jako RuntimeException z komunikatem technicznym, który trafia tylko do logu.
 */
final class MailService
{
    private const CONNECT_TIMEOUT_SECONDS = 3;
    private const IO_TIMEOUT_SECONDS = 5;
    private const HELO_DOMAIN = 'serwisbook.local';

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $fromAddress,
        private readonly string $fromName,
    ) {
    }

    /** @throws RuntimeException gdy adres jest błędny albo serwer SMTP odrzuci wiadomość lub nie odpowie */
    public function sendWelcomeEmail(string $to, string $fullName): void
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy.');
        }

        // Znaki nowej linii w imieniu mogłyby dopisać własne nagłówki lub polecenia SMTP.
        $safeName = trim(str_replace(["\r", "\n"], ' ', $fullName));

        $subject = 'Witaj w SerwisBook';
        $body = "Cześć {$safeName},\r\n\r\n"
            . "Twoje konto w SerwisBook zostało utworzone.\r\n"
            . "Możesz się zalogować i zgłaszać usterki swoich instalacji alarmowych i monitoringu.\r\n\r\n"
            . "To jest testowy e-mail wysłany lokalnie do Mailpit.\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . 'Zespół SerwisBook';

        $this->send($to, $subject, $body);
    }

    private function send(string $to, string $subject, string $body): void
    {
        $socket = @fsockopen($this->host, $this->port, $errorCode, $errorMessage, self::CONNECT_TIMEOUT_SECONDS);

        if ($socket === false) {
            throw new RuntimeException("Połączenie SMTP nie powiodło się: {$errorMessage} ({$errorCode}).");
        }

        stream_set_timeout($socket, self::IO_TIMEOUT_SECONDS);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . self::HELO_DOMAIN . "\r\n", [250]);
            $this->command($socket, 'MAIL FROM:<' . $this->fromAddress . ">\r\n", [250]);
            $this->command($socket, "RCPT TO:<{$to}>\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);

            $encodedFromName = $this->encodeHeader($this->fromName);
            $encodedSubject = $this->encodeHeader($subject);
            // Linia zaczynająca się od kropki musi być podwojona (dot-stuffing), bo sama kropka kończy DATA.
            $safeBody = preg_replace('/^\./m', '..', $body) ?? $body;

            $message = "From: {$encodedFromName} <{$this->fromAddress}>\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . "Date: " . date(DATE_RFC2822) . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n"
                . "\r\n"
                . $safeBody
                . "\r\n.\r\n";

            $this->command($socket, $message, [250]);
            $this->command($socket, "QUIT\r\n", [221]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource  $socket
     * @param list<int> $expectedCodes
     */
    private function command($socket, string $command, array $expectedCodes): void
    {
        if (fwrite($socket, $command) === false) {
            throw new RuntimeException('Nie udało się wysłać polecenia SMTP.');
        }

        $this->expect($socket, $expectedCodes);
    }

    /**
     * Czyta odpowiedź serwera (także wieloliniową, np. po EHLO) i sprawdza kod.
     *
     * @param resource  $socket
     * @param list<int> $expectedCodes
     */
    private function expect($socket, array $expectedCodes): void
    {
        $response = '';

        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;

            // Kolejne linie odpowiedzi mają myślnik po kodzie ("250-"), ostatnia ma spację ("250 ").
            if (!isset($line[3]) || $line[3] !== '-') {
                break;
            }
        }

        if ($response === '') {
            throw new RuntimeException('Serwer SMTP przerwał połączenie lub nie odpowiedział w czasie.');
        }

        $code = (int) substr($response, 0, 3);

        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('Serwer SMTP odrzucił polecenie: ' . trim($response));
        }
    }

    /** Koduje nagłówek (UTF-8, base64), żeby polskie znaki były poprawnie wyświetlane. */
    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
