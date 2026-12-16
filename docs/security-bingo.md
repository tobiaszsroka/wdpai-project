# Security Bingo (Lab12)

Lista zabezpieczeń z laboratorium z odwołaniami do kodu SerwisBooka. Status: **jest**, **częściowo** (z uzasadnieniem).

| Pole | Zabezpieczenie | Status | Gdzie w kodzie |
|---|---|---|---|
| A1 | Ochrona przed SQL injection | jest | Wszystkie zapytania w `src/repositories/Pdo*Repository.php` używają `prepare()` i parametrów. `ATTR_EMULATE_PREPARES=false` w `src/Database.php`. |
| B1 | Brak informacji, czy e-mail istnieje (logowanie) | jest | `SecurityController`: jeden komunikat „Nieprawidłowy e-mail lub hasło”. `AuthService::authenticate()` wykonuje `password_verify` na pustym hashu, gdy konta nie ma (wyrównany czas). |
| C1 | Walidacja formatu e-mail po stronie serwera | jest | `AuthService::registerClient()` (`filter_var(..., FILTER_VALIDATE_EMAIL)`). |
| D1 | Repozytorium jako singleton / DI | jest | `src/Container.php` tworzy jedną instancję na żądanie i wstrzykuje repozytoria przez interfejsy (`public/index.php`). |
| E1 | Logowanie i rejestracja tylko przez HTTPS | jest | `docker/nginx/nginx.conf`: HTTP przekierowuje na HTTPS (301), certyfikat z `docker/nginx/Dockerfile`. Do pracy lokalnej certyfikat jest samopodpisany. |
| A2 | Login i rejestracja przyjmują dane tylko na POST | jest | Trasy `GET` i `POST` w `public/index.php` są białą listą metod (inne metody dają 404). `SecurityController` renderuje formularz na GET, a dane przetwarza tylko na POST. |
| B2 | CSRF token w formularzu logowania | jest | `partials/csrf-field.html.php` w `login.html.php` i `mobile/login.html.php`. Sprawdza go `Routing::assertValidCsrfToken()` (`hash_equals`). |
| C2 | CSRF token w formularzu rejestracji | jest | `register.html.php`, ta sama weryfikacja w `Routing`. |
| D2 | Ograniczona długość wejścia | jest | Serwer: `AuthService` (imię 120, e-mail 255, hasło 72 bajty), `TicketService` (opis 2000). Przeglądarka: `maxlength` w widokach. `docker/php/Dockerfile`: `post_max_size=8M`, `memory_limit=256M`. |
| E2 | Hasła jako hash | jest | `User::register()`: `password_hash(..., PASSWORD_DEFAULT)` (obecnie bcrypt). |
| A3 | Hasła nigdy w logach | jest | `SecurityLog` zapisuje tylko zdarzenie, e-mail i IP. Pozostałe `error_log` zapisują wyjątki. |
| B3 | Regeneracja ID sesji po zalogowaniu | jest | `Session::login()`: `session_regenerate_id(true)`, plus `session.use_strict_mode`. |
| C3 | Cookie `HttpOnly` | jest | `Session::start()`. |
| D3 | Cookie `Secure` | jest | `Session::start()` ustawia `secure` na HTTPS. Po wdrożeniu E1 aplikacja działa wyłącznie przez HTTPS. |
| E3 | Cookie `SameSite` | jest | `Session::start()`: `Lax` (formularze z własnej strony działają, linki z cudzych stron nie przesyłają POST z ciasteczkiem). |
| A4 | Limit prób logowania | jest | `AuthService::assertNotLocked()`, tabela `login_attempts`. 5 prób na parę (e-mail, IP) i 20 na IP w 15 minut, potem 429 z `Retry-After`. |
| B4 | Walidacja złożoności hasła | jest | `AuthService`: min. 8 znaków, maks. 72 bajty, potwierdzenie hasła. |
| C4 | Sprawdzenie e-maila przy rejestracji bez ujawniania | częściowo | Duplikat wykrywa unikalny indeks w bazie. Komunikat nie mówi, że konto istnieje („Nie można utworzyć konta dla tego adresu e-mail”), ale pełną ochronę da dopiero e-mail potwierdzający (planowany z Mailpit). |
| D4 | Escapowanie w widokach (XSS) | jest | `htmlspecialchars()` w widokach, liczby rzutowane na `(int)`. Skrypty budują DOM przez `textContent`. |
| E4 | Brak stack trace w produkcji | jest | `docker/php/Dockerfile` i `public/index.php`: `display_errors` wyłączone. Strona 500 bez szczegółów, szczegóły w logu. |
| A5 | Poprawne kody HTTP | jest | 400, 401, 403, 404, 422, 429, 500 (`AppController`, `SecurityController`, `public/index.php`). |
| B5 | Hasło nie trafia do widoków | jest | Formularz rejestracji zwraca tylko imię i e-mail. |
| C5 | Minimum danych z bazy | jest | Brak `SELECT *`. Lista użytkowników (`PdoUserRepository::findAll()`) nie pobiera `password_hash`. |
| D5 | Poprawne wylogowanie | jest | `Session::logout()`: czyści `$_SESSION`, usuwa ciasteczko, `session_destroy()`. Wylogowanie przez POST z tokenem CSRF. |
| E5 | Logowanie nieudanych prób | jest | `SecurityLog` (log PHP) i tabela `login_attempts`, bez haseł. E-mail jest kodowany jako JSON, więc nie da się wstrzyknąć fałszywych wpisów (log injection). |
