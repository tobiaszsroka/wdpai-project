# SerwisBook

Książka serwisowa instalacji alarmowych i monitoringu wizyjnego ze zgłoszeniami serwisowymi i generatorem protokołów prac. Aplikacja jest dla małych firm instalacyjnych i ich klientów: zastępuje papierowe dokumenty, telefony i zeszyty jednym miejscem z historią instalacji, zgłoszeń i przeglądów.

## Problem i rozwiązanie

Firma instalacyjna prowadzi dokumentację w różnych miejscach: protokoły na papierze, zgłoszenia przez telefon, terminy przeglądów w pamięci. Klient nie wie, co dokładnie zamontowano u niego i kiedy jest następny przegląd. SerwisBook gromadzi karty instalacji z listą urządzeń, przyjmuje zgłoszenia usterek, pozwala technikowi wystawić protokół do wydruku lub PDF i przypomina o zbliżających się przeglądach.

Aplikacja **nie przechowuje kodów alarmowych ani haseł do urządzeń**.

## Dokumentacja

Dokumentacja jest w katalogu `docs/`. Lista zabezpieczeń (Security Bingo) z odwołaniami do kodu: [docs/security-bingo.md](docs/security-bingo.md). Prototyp ekranów jest w Figmie: https://www.figma.com/design/zVOJyYLt1UPsxbUO6L5s1k

## Funkcje

| Obszar | Co robi | Stan |
|---|---|---|
| Logowanie i role | Konta klienta, technika i administratora | szablon widoku |
| Klienci i instalacje | Karta klienta, instalacje, lista urządzeń i ich stan | szablon widoku |
| Zgłoszenia serwisowe | Zgłoszenie usterki przez klienta, przypisanie technika, statusy | szablon widoku |
| Protokół prac | Formularz i podgląd do wydruku lub zapisu jako PDF | szablon widoku |
| Przypomnienia o przeglądach | E-mail do klienta przed terminem (CRON + Mailpit) | planowane |
| Kalkulator wycen | Import cennika z CSV | rozszerzenie |
| Diagnoza usterek | Podpowiedzi z modelu językowego (Ollama) | rozszerzenie |

Widoki są przygotowane w wersji webowej i mobilnej. Dane na stronach są na razie przykładowe, bez bazy danych.

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3, własny framework MVC (routing, kontrolery, widoki) |
| Autoloading | Composer, PSR-4 |
| Serwer HTTP | Nginx + PHP-FPM |
| Baza danych | PostgreSQL 16 (pgAdmin do podglądu) |
| Frontend | HTML5, CSS (bez frameworka), czcionka IBM Plex Sans |
| Poczta deweloperska | Mailpit |
| Model językowy | Ollama |
| Konteneryzacja | Docker Compose |
| Projekt interfejsu | Figma |

## Wymagania i szybki start

Wymagane: Git i Docker Desktop (z Docker Compose).

```bash
git clone https://github.com/tobiaszsroka/wdpai-project.git
cd wdpai-project
cp .env.example .env
docker compose up --build -d
docker compose exec php composer dump-autoload
```

Polecenie `composer dump-autoload` jest potrzebne, bo katalog `vendor/` nie jest w repozytorium. Zatrzymanie: `docker compose down`.

Przy pierwszym starcie pustego wolumenu baza sama wykonuje skrypty z katalogu `database/` (schemat i dane demo).

## Konfiguracja

Ustawienia są w pliku `.env`, który powstaje z kopii `.env.example`. Plik `.env` nie trafia do repozytorium. W `.env.example` są tylko wartości przykładowe, nigdy prawdziwe sekrety.

| Zmienna | Znaczenie |
|---|---|
| `APP_PORT` | Port HTTP na komputerze (domyślnie 8080), przekierowuje na HTTPS |
| `APP_HTTPS_PORT` | Port HTTPS na komputerze (domyślnie 8443) |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | Nazwa bazy oraz dane dostępowe do PostgreSQL |
| `POSTGRES_PORT` | Port bazy na komputerze |
| `DB_HOST`, `DB_PORT` | Host i port bazy widziane z kontenera PHP (w `docker-compose.yaml`: `db` i `5432`) |
| `MAILPIT_PORT` | Port interfejsu Mailpit |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Adres i nazwa nadawcy e-maili (domyślnie `noreply@serwisbook.local`, `SerwisBook`). Host i port SMTP (`mailpit:1025`) ustawia `docker-compose.yaml` |
| `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` | Konto logowania do pgAdmin |
| `PGADMIN_PORT` | Port pgAdmin |

## Adresy usług

| Usługa | Adres |
|---|---|
| Aplikacja | https://localhost:8443 (http://localhost:8080 przekierowuje na HTTPS) |
| Mailpit (podgląd e-maili) | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL | localhost:5432 (wg `POSTGRES_PORT`) |
| Ollama | http://localhost:11434 |

Porty zależą od wartości w `.env`. Certyfikat HTTPS jest samopodpisany i powstaje podczas budowania obrazu nginx (`docker/nginx/Dockerfile`), więc przeglądarka przy pierwszym wejściu pokaże ostrzeżenie. Wybierz „Zaawansowane” i przejdź do `localhost`. Po zmianie konfiguracji nginx wykonaj `docker compose up --build -d`.

## Zasady developmentu

- Każda zmiana powstaje na osobnym branchu i trafia do `main` przez pull request.
- Pull request łączymy opcją **Create a merge commit** (bez squash), bez force push.
- Małe, logiczne commity z prefiksem:

| Prefiks | Zastosowanie | Przykład |
|---|---|---|
| `feat` | Nowa funkcja | `feat: add registration form` |
| `fix` | Naprawa błędu | `fix: validate empty email` |
| `docs` | Dokumentacja | `docs: explain docker setup` |
| `refactor` | Zmiana struktury | `refactor: extract user repository` |
| `test` | Testy | `test: cover login validation` |
| `chore` | Konfiguracja | `chore: configure nginx` |

- Sekrety tylko w `.env`, nigdy w repozytorium.
- Kod PHP: `declare(strict_types=1)`, przestrzenie nazw zgodne z PSR-4, dane wypisywane w widokach przez `htmlspecialchars`.

## Architektura i katalogi

Aplikacja działa w układzie MVC. Wszystkie żądania trafiają do `public/index.php` (front controller), a klasa `Routing` dopasowuje adres do akcji kontrolera. Kontroler przygotowuje dane i przekazuje je do widoku przez `AppController::render()`.

```
.
├── database/               # schemat i dane demo PostgreSQL (*.sql)
├── docker/                 # Dockerfile'e: nginx, php, db
├── docker-compose.yaml     # definicja usług
├── public/                 # jedyny katalog dostępny z internetu
│   ├── index.php           # front controller i lista tras
│   ├── css/                # style
│   └── views/              # widoki (*.html.php)
│       ├── partials/       # wspólny nagłówek, stopka, menu
│       └── mobile/         # widoki mobilne
├── src/
│   ├── Routing.php         # dopasowanie tras do kontrolerów
│   ├── Container.php       # składanie zależności (kontrolery, repozytoria, PDO)
│   ├── Database.php        # połączenie PDO z PostgreSQL (konfiguracja z .env)
│   ├── controllers/        # kontrolery (przestrzeń App\Controller)
│   ├── models/             # encje i enumy (App\Model)
│   └── repositories/       # SQL i mapowanie wierszy na modele (rola DAO, App\Repository)
├── composer.json           # autoloading PSR-4
└── .env.example            # wzór konfiguracji
```

## Baza danych i ERD

Dane są w PostgreSQL 16. Połączenie tworzy `App\Database` na podstawie zmiennych środowiskowych, a cały SQL jest w `src/repositories/` (zapytania parametryzowane przez PDO). Kontrolery dostają repozytoria przez interfejsy, a widoki dostają obiekty z `src/models/`. Repozytoria (`Pdo*Repository`) pełnią rolę DAO: hermetyzują dostęp do tabel i mapują wiersze na obiekty (`Client`, `Installation`, `Device`, `Ticket`, `User`).

Panel (`/dashboard`), klienci (`/clients`, wybór klienta przez `?id=`) i generator protokołu (`/protocols`, wybór instalacji przez `?installation=`) pokazują dane z bazy. Numer protokołu jest na razie roboczy (`P/rok/nr instalacji`), bo zapisywanie protokołów nie jest jeszcze zaimplementowane.

```mermaid
erDiagram
    CLIENTS ||--o{ INSTALLATIONS : "ma"
    CLIENTS ||--o{ USERS : "konta klientów"
    INSTALLATIONS ||--o{ DEVICES : "zawiera"
    INSTALLATIONS ||--o{ TICKETS : "dotyczy"
    TICKETS ||--o{ TICKET_HISTORY : "ma wpisy"

    CLIENTS {
        bigint id PK
        varchar name "NOT NULL"
        varchar email
        varchar phone
        timestamptz created_at
    }
    USERS {
        bigint id PK
        bigint client_id FK "tylko rola client, ON DELETE CASCADE"
        varchar name "NOT NULL"
        varchar email "UNIQUE (LOWER)"
        varchar password_hash "bcrypt"
        varchar role "CHECK: client, technician, admin"
        boolean is_blocked "domyślnie false, blokada logowania"
        timestamptz created_at
    }
    LOGIN_ATTEMPTS {
        bigint id PK
        varchar email "adres z formularza, bez hasła"
        varchar ip_address
        timestamptz attempted_at
    }
    INSTALLATIONS {
        bigint id PK
        bigint client_id FK "ON DELETE RESTRICT"
        varchar site_name
        varchar address "NOT NULL"
        varchar type "NOT NULL"
        date installed_at
        date next_inspection
        varchar inspection_note
    }
    DEVICES {
        bigint id PK
        bigint installation_id FK "ON DELETE CASCADE"
        varchar name "NOT NULL"
        varchar place
        varchar state "CHECK: ok, battery_low, failure"
    }
    TICKETS {
        bigint id PK
        bigint installation_id FK "ON DELETE RESTRICT"
        varchar category
        varchar title
        text description
        varchar status "CHECK: new, scheduled, assigned, in_progress, waiting_for_part, done"
        boolean urgent
        varchar technician
        time visit_time
        timestamptz created_at
        timestamptz updated_at
    }
    TICKET_HISTORY {
        bigint id PK
        bigint ticket_id FK "ON DELETE CASCADE"
        timestamptz occurred_at
        varchar description
    }
```

Usunięcie klienta lub instalacji z istniejącymi zgłoszeniami jest blokowane (`RESTRICT`), a urządzenia i historia znikają razem z rodzicem (`CASCADE`). Pole `technician` jest na razie tekstem. Zamieni je klucz obcy do tabeli użytkowników, gdy dojdą konta i role.

### Import bazy i dane demo

Nowy wolumen dostaje schemat i dane automatycznie. Po aktualizacji repozytorium, która zmienia schemat (np. tabela `users`), wykonaj `docker compose down -v`, żeby baza utworzyła się od nowa. Dla istniejącej bazy (lub po `docker compose down -v`) skrypty można wykonać ręcznie:

```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/01-schema.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/02-seed.sql
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "\d tickets"'
```

Dane demo nie zawierają haseł do urządzeń ani kodów alarmowych.

## Konta demo, role i uprawnienia

Dane demo mają trzy role. Wszystkie konta demo mają to samo hasło: `Demo!2026pass` (w bazie jest tylko hash bcrypt). To hasło jest wyłącznie do danych demonstracyjnych.

| Rola | E-mail | Po zalogowaniu |
|---|---|---|
| Administrator | `marta.zielinska@serwisbook.example` | `/dashboard` |
| Technik | `piotr.wisniewski@serwisbook.example` (drugi: `tomasz.lis@serwisbook.example`) | `/m/tasks` |
| Klient | `anna.nowak@example.com` (drugi: `jan.kowalski@example.com`) | `/m/report` |

Uprawnienia są zapisane w jednym miejscu, na liście tras w `public/index.php` (biała lista ról na trasę). Sprawdza je `AccessControl` w `Routing`, zanim zadziała kontroler.

| Zasób | Administrator | Technik | Klient |
|---|---|---|---|
| `/dashboard`, `/clients`, `/tickets` | tak | 403 | 403 |
| `/protocols` | tak | tak | 403 |
| `/admin/users`, `/api/users` (panel i API użytkowników) | tak | 403 | 403 |
| `/m/tasks` (lista zadań) | 403 | tak | 403 |
| `/m/tasks/{id}` (podgląd, zmiana statusu) | wszystkie | tylko własne | 403 |
| `/m/report` (zgłoszenie usterki) | 403 | 403 | tak, tylko do własnych instalacji |
| `/installations`, `/m/installation` | wszystkie | wszystkie | tylko własne |

Brak sesji daje przekierowanie na stronę logowania (dla żądań z `Accept: application/json` kod 401), a brak uprawnień kod 403. Zablokowane konto (`is_blocked`) nie może się zalogować: po poprawnym haśle dostaje komunikat „Konto jest zablokowane” (403), a przy złym haśle zwykły błąd logowania.

Zabezpieczenia: hasła tylko jako `password_hash()`/`password_verify()`, jeden ogólny komunikat błędu logowania (kod 401) i wyrównany czas odpowiedzi dla nieistniejącego konta, nowy identyfikator sesji po zalogowaniu (`session_regenerate_id`), ciasteczko sesyjne `HttpOnly`, `SameSite=Lax` i `Secure` na HTTPS, token CSRF we wszystkich żądaniach zmieniających dane, czyli POST, PATCH i DELETE (pole formularza `csrfToken` albo nagłówek `X-CSRF-Token`, sprawdzany centralnie w `Routing`), wylogowanie przez POST niszczy sesję i ciasteczko, zapytania parametryzowane, dane w HTML przez `htmlspecialchars()`. Rola konta nigdy nie pochodzi z formularza: rejestracja zawsze tworzy klienta (klient i konto powstają w jednej transakcji).

Limit prób logowania: po 5 nieudanych próbach dla tej samej pary (e-mail, adres IP) w ciągu 15 minut formularz jest blokowany (kod 429 i nagłówek `Retry-After`). Dodatkowo obowiązuje limit 20 nieudanych prób z jednego adresu IP. Nieudane próby trafiają do tabeli `login_attempts` i do logu PHP (`docker compose logs php`), bez haseł. Adres IP pochodzi z `REMOTE_ADDR`, bo nagłówkom typu `X-Forwarded-For` nie ufamy.

E-mail powitalny: po poprawnej rejestracji `SecurityController` zleca `App\Service\MailService` wysłanie wiadomości przez SMTP do Mailpit (`mailpit:1025`, podgląd na http://localhost:8025). Konto jest zapisywane przed wysyłką, więc awaria poczty go nie cofa: użytkownik widzi ostrzeżenie na stronie logowania (`mail=failed`), a szczegóły błędu trafiają tylko do logu PHP (`docker compose logs php`, wpisy `[mail]`). Imię jest oczyszczone ze znaków nowej linii, a nagłówki z polskimi znakami są kodowane (UTF-8, base64).

Nie ma jeszcze: resetu hasła ani limitu bezczynności sesji.

## JavaScript po stronie przeglądarki

- `public/js/theme.js`: przełącznik motywu jasny/ciemny.
- `public/js/form-validation.js`: walidacja formularzy z atrybutem `data-validate` (logowanie, rejestracja, zgłoszenie usterki). Pokazuje komunikaty przy polach (`aria-invalid`, `aria-describedby`), sprawdza pola przy opuszczeniu i w trakcie poprawiania, ustawia fokus na pierwszym błędzie, liczy znaki opisu usterki i blokuje przycisk po wysłaniu.
- `public/js/users.js`: panel `/admin/users`. Pobiera użytkowników przez `fetch()` z `GET /api/users`, buduje listę przez DOM API (`textContent`, bez `innerHTML`), blokuje konta przez `PATCH` i usuwa przez `DELETE`. Wiersz zmienia się dopiero po odpowiedzi API (`response.ok`). Obsługuje stan ładowania, pustą listę, błąd API (komunikat z pola `error`) i błąd sieci. Ikony blokady i kosza to wbudowane SVG, bez dodatkowych bibliotek. Skrypt ładuje się tylko na stronie panelu (tablica `scripts` przekazywana do widoku).
- Skrypty są ładowane z `defer`, bez `onclick` w HTML. Walidacja w przeglądarce jest tylko wygodą: serwer sprawdza te same reguły, więc bez JavaScriptu formularze nadal działają.

## API JSON (panel użytkowników)

Tylko dla administratora. Odpowiedzi mają `Content-Type: application/json`, a pole `password_hash` nigdy nie trafia do JSON (kontroler zwraca jawną listę pól).

| Metoda i adres | Działanie | Odpowiedź |
|---|---|---|
| `GET /api/users` | lista użytkowników | 200, `{"data": [{id, name, email, role, roleLabel, isBlocked, isCurrent}]}` |
| `PATCH /api/users/{id}/block` | ciało `{"isBlocked": true}` | 200, `{"data": {id, isBlocked}}` |
| `DELETE /api/users/{id}` | usuwa konto | 204 bez treści |

Błędy mają postać `{"error": "..."}`: 400 (niepoprawny JSON), 401 (brak sesji), 403 (brak roli administratora lub zły token CSRF), 404 (użytkownik nie istnieje), 422 (pole `isBlocked` nie jest boolean albo próba zablokowania lub usunięcia własnego konta), 500 (ogólny komunikat, szczegóły tylko w logu). PATCH i DELETE wymagają nagłówka `X-CSRF-Token`; token jest w atrybucie `data-csrf-token` panelu. Zablokowanie konta nie kończy już otwartej sesji tego użytkownika, blokuje dopiero kolejne logowanie.

## Trasy i testy

Parametr `{id}` przyjmuje tylko cyfry, a nieznany adres daje stronę 404. Niepoprawna wartość w żądaniu (np. nieznany status) daje stronę 400, a błędy walidacji formularza kod 422 z komunikatami przy polach.

| Widok | Adres |
|---|---|
| Strona główna | `/` |
| Instalacje (lista, szczegóły) | `/installations`, `/installations/{id}` |
| Logowanie (web, mobile): GET formularz, POST logowanie | `/login`, `/m/login` |
| Rejestracja klienta (GET, POST) | `/register` |
| Wylogowanie (POST z tokenem CSRF) | `/logout` |
| Panel główny | `/dashboard` |
| Klienci i instalacje | `/clients` |
| Zgłoszenia serwisowe (filtr: `?status=new\|scheduled\|assigned\|in_progress\|waiting_for_part\|done`) | `/tickets` |
| Protokół prac | `/protocols` |
| Panel użytkowników (admin) | `/admin/users` |
| Moje zadania, szczegóły zgłoszenia (mobile) | `/m/tasks`, `/m/tasks/{id}` |
| Zgłoś usterkę (mobile): formularz GET, zapis POST, potwierdzenie `?created={id}` | `/m/report` |
| Zmiana statusu zgłoszenia (POST, `status=...`) | `/m/tasks/{id}` |
| Karta instalacji (mobile) | `/m/installation` |

Po udanym POST aplikacja przekierowuje (303) na stronę GET, więc odświeżenie nie wysyła formularza drugi raz. Automatyczne testy zostaną dodane w kolejnych etapach.

### Rodzaje obiektów w kodzie

| Rodzaj | Klasa | Rola |
|---|---|---|
| Entity | `Ticket`, `Installation`, `Device` | rekord z tożsamością (id), prywatne pola i gettery |
| DTO | `ReportTicketData` | przenosi dane formularza do serwisu, bez logiki |
| Value Object | `VisitTime` | godzina wizyty: niemutowalna, walidowana w konstruktorze |

Wiersze z bazy mapują ręcznie metody `mapRowTo...` w repozytoriach (`FETCH_ASSOC`). Nie używamy `FETCH_CLASS`, bo wymaga publicznych pól i omija konstruktor, czyli walidację i hermetyzację.

## Autorzy

- Tobiasz Sroka: cały projekt (koncepcja, prototyp w Figmie, backend i widoki).
