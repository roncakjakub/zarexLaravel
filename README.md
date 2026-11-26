# Zarex Devices API

Jednoduché REST API v Laraveli pre správu zariadení a ich pingov (stav batérie).
Ide o čisto API projekt – bez frontendu a bez autentifikácie, podľa zadania na pohovor.

## Technológie

| Časť | Voľba |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) |
| Databáza | MySQL 8.4 (v Dockeri) |
| Testy | PHPUnit, SQLite in-memory |
| Architektúra | Eloquent modely, migrácie, FormRequest, API Resources |

## Požiadavky

- **Docker verzia:** Docker Desktop (Linux containers).
- **Lokálna verzia:** PHP 8.2+ s rozšíreniami `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip` a Composer 2. MySQL netreba inštalovať – použije sa kontajner.

Porty: `8000` (API) a `3307` (MySQL na hostiteľovi).

---

## 1. Spustenie cez Docker (odporúčané)

```bash
docker compose up -d --build
```

Čo sa stane: postaví sa image s PHP 8.4 a Composerom, naštartuje sa MySQL `8.4`
a entrypoint počká na databázu, spustí `php artisan migrate --force` a aplikáciu
na `php artisan serve`.

Kontajner má vlastnú konfiguráciu v `.env.docker` (pri buildi sa skopíruje ako
`.env`), takže `docker compose up` funguje bez ďalšieho nastavovania. Hodnoty
`DB_*`, `APP_KEY` a pod. preto nie je potrebné zadávať v `docker-compose.yml`.

- API: <http://localhost:8000/api/devices>
- MySQL: `127.0.0.1:3307`, databáza `zarex`, používateľ `zarex`, heslo `secret`

Testy v kontajneri:

```bash
docker compose exec app php artisan test
```

Zastavenie a vyčistenie:

```bash
docker compose down        # zastaví kontajnery, dáta v MySQL zostanú
docker compose down -v     # zastaví a zmaže aj volume s databázou
```

## 2. Spustenie lokálne (PHP + Composer)

```bash
# 1. Závislosti
composer install

# 2. Konfigurácia
cp .env.example .env          # PowerShell: Copy-Item .env.example .env
php artisan key:generate

# 3. Databáza – stačí naštartovať MySQL z docker-compose
docker compose up -d mysql
php artisan migrate

# 4. Aplikácia
php artisan serve             # http://127.0.0.1:8000
```

Testy nepotrebujú MySQL ani bežiacu aplikáciu – `phpunit.xml` ich prepína na
SQLite `:memory:`:

```bash
php artisan test
```

> Ak nemáte Docker, nastavte v `.env` `DB_CONNECTION=sqlite` a
> `DB_DATABASE=/absolútna/cesta/database/database.sqlite`, vytvorte súbor
> (`New-Item database/database.sqlite`) a spustite `php artisan migrate`.

---

## API

Základ URL: `http://localhost:8000/api`

| Metóda | Endpoint | Popis | Úspech |
|---|---|---|---|
| `POST` | `/api/devices` | vytvorenie zariadenia | `201 Created` |
| `POST` | `/api/devices/{uuid}/ping` | uloženie pingu | `200 OK` |
| `GET` | `/api/devices/{uuid}` | detail zariadenia s posledným pingom | `200 OK` |
| `GET` | `/api/devices` | zoznam zariadení | `200 OK` |

Chybové stavy: `422 Unprocessable Content` pri validačných chybách
(telo obsahuje `message` a `errors`), `404 Not Found` pri neznámom UUID.
Všetky odpovede sú JSON, a to aj bez hlavičky `Accept`.

### Vytvorenie zariadenia

```bash
curl -i -X POST http://localhost:8000/api/devices \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"uuid":"550e8400-e29b-41d4-a716-446655440000","name":"Sensor 01"}'
```

```json
HTTP/1.1 201 Created

{
  "id": 1,
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "name": "Sensor 01"
}
```

Validácia: `uuid` je povinné, musí byť platné UUID a musí byť unikátne
(duplikát vráti `422`); `name` je povinné, max. 255 znakov.

### Uloženie pingu

```bash
curl -i -X POST http://localhost:8000/api/devices/550e8400-e29b-41d4-a716-446655440000/ping \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"battery_percent":85}'
```

```json
HTTP/1.1 200 OK

{ "status": "ok" }
```

`battery_percent` je povinné celé číslo v rozsahu `0`–`100`.

### Detail zariadenia

```bash
curl http://localhost:8000/api/devices/550e8400-e29b-41d4-a716-446655440000
```

```json
{
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "name": "Sensor 01",
  "last_ping": "2026-05-26T10:00:00Z",
  "last_battery_percent": 85
}
```

`last_ping` je čas posledného pingu v UTC (ISO 8601 so suffixom `Z`).
Ak zariadenie ešte nemá ping, obe hodnoty sú `null`.

### Zoznam zariadení

```bash
curl http://localhost:8000/api/devices
```

```json
[
  {
    "uuid": "550e8400-e29b-41d4-a716-446655440000",
    "name": "Sensor 01",
    "last_battery_percent": 85
  }
]
```

Zoznam je bez stránkovania (holé pole), zoradený podľa `id` vzostupne.


---

## Testy

```bash
php artisan test
```

Sada pokrýva:

- vytvorenie zariadenia (`201`, presné JSON telo, uloženie v DB),
- validačné chyby zariadenia (chýbajúce polia, neplatné UUID, duplikát, dlhý názov),
- uloženie pingu (`200`, `{"status":"ok"}`, správne `device_id`, `created_at` bez `updated_at`),
- validačné chyby pingu (chýbajúca hodnota, `-1`, `101`, `"abc"`, desatinné číslo) a hranice `0`/`100`,
- detail zariadenia (formát `last_ping`, najnovší ping, `null` bez pingov, `404` pre neznáme UUID),
- zoznam zariadení (posledná batéria, `null` bez pingov, prázdne pole, poradie),
- JSON odpovede aj bez hlavičky `Accept` (validácia `422` a neznáma `/api/*` route).

---

## Štruktúra projektu

```
app/
  Http/
    Controllers/Api/       DeviceController, PingController
    Middleware/            ForceJsonResponse
    Requests/              StoreDeviceRequest, StorePingRequest
    Resources/             DeviceResource, DeviceIndexResource, DeviceDetailResource
  Models/                  Device, Ping
database/
  factories/               DeviceFactory, PingFactory
  migrations/              devices, pings (+ štandardné Laravel tabuľky)
routes/api.php             API endpointy
docker/entrypoint.sh       čakanie na DB, migrácie, štart servera
tests/Feature/             DeviceTest, PingTest, JsonNegotiationTest
```
