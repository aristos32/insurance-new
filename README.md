# Insurance CRM (Laravel)

Laravel rewrite of the legacy PHP insurance office CRM. Development uses an exact replica of the production MySQL schema in a single database: `onlinfi7_officekaterina`.

## Quick start (Docker)

```bash
cp .env.example .env
# put docker/mysql/dbdump.db in place if it is not already there

docker compose down -v &&
docker compose up -d --build &&
docker compose exec app composer install &&
docker compose exec app php artisan key:generate &&
docker compose exec -u root app chown -R www-data:www-data storage bootstrap/cache
```

Open http://localhost:8081 and sign in with an existing office account (`kat`, `aristos33`, …) and the production password.

Local Database(dbeaver):# DB_HOST=localhost / DB_DATABASE=onlinfi7_officekaterina / DB_USERNAME / DB_PASSWORD

## Staging on a server (Docker)

AWS steps, including `APP_KEY` and copy-paste notes, are in [DEPLOY.md](DEPLOY.md).

Staging uses the same two containers as local development: the Laravel app and MySQL 8.4. The difference is the image. `compose.staging.yaml` builds the `production` Dockerfile stage, which copies the code into the image and runs `composer install --no-dev`. The source tree is not bind-mounted. MySQL stays on the same host for now; `DB_HOST` can later point at a separate database.

On the server you need Docker, Compose, this repository, and the dump file. The dump is gitignored, so copy it separately.

```bash
git clone git@github.com:aristos32/insurance-new.git
cd insurance-new
# copy docker/mysql/dbdump.db onto the server

cp .env.staging.example .env
# set APP_URL, DB_PASSWORD, MYSQL_ROOT_PASSWORD
# keep DB_USERNAME=insurance (the init SQL grants that user)
# keep DB_HOST=database while MySQL is in this Compose stack

# Compose reads `.env` on the host. Generate APP_KEY before the first start.
docker compose -f compose.staging.yaml build
docker compose -f compose.staging.yaml run --rm --no-deps --entrypoint php app artisan key:generate --show
# paste the printed base64:... value into APP_KEY= in .env

docker compose -f compose.staging.yaml up -d
```

The staging entrypoint caches config on boot and refuses to start without `APP_KEY`.

Open `http://SERVER_IP` (or the host in `APP_URL`) and sign in with an office account. Put HTTPS in front of port 80 before real office testing, then set `APP_URL=https://...` and `SESSION_SECURE_COOKIE=true`.

MySQL is not published on a public port. Init scripts run only when `staging_mysql_data` is empty, same as local. To reload the dump:

```bash
docker compose -f compose.staging.yaml down -v
docker compose -f compose.staging.yaml up -d --build
```

Later deploys:

```bash
git pull
docker compose -f compose.staging.yaml up -d --build
```

If you change `.env`, recreate the app container so Compose reloads it:

```bash
docker compose -f compose.staging.yaml up -d --force-recreate app
```

To move MySQL off this machine later, set `DB_HOST` (and RDS SSL variables if needed) in `.env`, then start only the app:

```bash
docker compose -f compose.staging.yaml up -d --build --no-deps app
```

## Local development (without Docker)

Requirements: PHP 8.2+, Composer, MySQL 8.x, extensions `pdo_mysql`, `mbstring`, `intl`, `zip`.

Import the dump into MySQL yourself, then run `docker/mysql/01-unify-systemuser.sql` and `docker/mysql/02-add-owner-id.sql`, then:

```bash
cp .env.example .env
composer install
php artisan key:generate
# DB_HOST / DB_DATABASE=onlinfi7_officekaterina / DB_USERNAME / DB_PASSWORD
php artisan serve
```


## Stack

- Laravel 13
- MySQL 8.4 (compatible with RDS MySQL 8.0 / 8.4)
- Blade + Bootstrap 5
- Docker Compose (PHP Apache + MySQL)
- PHPUnit 12

## Testing

The running app uses MySQL. Tests do **not**. `phpunit.xml` forces SQLite `:memory:` so a test run cannot read or change `onlinfi7_officekaterina`.

That matters in Docker: `compose.yaml` injects `DB_CONNECTION=mysql` into the app container. PHPUnit must override both process env and `$_SERVER`, because Laravel reads `$_SERVER` first. The `<env force="true">` and `<server>` entries in `phpunit.xml` do that.

### Run

With Docker:

```bash
docker compose exec app php artisan test
docker compose exec app php artisan test --testsuite=Unit
docker compose exec app php artisan test --testsuite=Feature
docker compose exec app php artisan test --filter=LoginTest
```

Without Docker (needs `pdo_sqlite`):

```bash
php artisan test
# or
composer test
```

### Quality checks

Run the same PHP checks that CI runs:

```bash
composer quality
```

That command runs `pint --test` (code style, no files changed) and then `composer test`. To auto-fix style locally:

```bash
composer pint
```

GitHub Actions runs this on every pull request and on pushes to `main`. The PHP job uses SQLite in memory, same as local tests. A second job installs npm packages from `package-lock.json` and runs `npm run build`.

### What is covered today

- `LegacyCompatibleHasherTest`: MD5 hashes still verify and are marked for rehash; bcrypt hashes verify and are left alone
- `CreatesLegacySchemaTest`: the SQLite helper creates the tables and the post-dump columns (`password`, `role`, `owner.id`, …)
- `LoginTest`: guests visiting `/` are redirected to `/login`; `GET /login` returns 200; valid legacy MD5 credentials authenticate an office user, reset failed attempts, and upgrade the password to bcrypt
- `LogoutTest`: guests cannot open protected pages; a logged-in user can log out and loses access afterwards
- `AuthorizationTest`: an employee can open `/owners` and `/sales`; an employee cannot open `/users`; a suspended or non-office user cannot log in or stay in
- `OwnerTest`: create/view a client with address, unique `stateId`, search, update, delete, and the history log entry
- `SaleTest`: create/view a motor contract with vehicle and opening debit; reject unknown owner
- `TransactionTest` / `TransactionServiceTest`: running remainder = previous + debit - credit
- `ClaimAndNoteTest`: record and delete a claim and a note
- `DashboardTest`: live totals, charts, unpaid remainder, and contracts due soon
- `ReportTest`: expiring contracts, unpaid balances, production totals
- `UserManagementTest`: administrator can create a user and cannot delete their own account
- `LocaleTest`: Greek default, English cookie switch, unknown locale rejected, English/Greek lang files share the same keys

Feature tests call the app in-process (`$this->get('/login')`). They do not open a browser or hit http://localhost:8081.

Office CRUD tests extend `OfficeTestCase`. That class rebuilds the SQLite schema, creates one employee, and uses `actingAs()` so tests skip password hashing. Login hashing stays in `LoginTest` only.

## How the database is set up

Production originally used **two** MySQL 5.5 databases:

| Database | Role |
|---|---|
| `onlinfi7_globalonlineinsa` | Login: `systemuser` with `password`, `role`, `status`, `clientName`, `productType` |
| `onlinfi7_officekaterina` | CRM data (`owner`, `sale`, `transaction`, …) plus a profile-only `systemuser` (name, email, `stateId`) |

This project keeps **only** `onlinfi7_officekaterina`. There are **no Laravel schema migrations**. The dump is the schema; you can change it later when you are ready.

### Dump file

Place a production dump at `docker/mysql/dbdump.db` (gitignored). Create it the same way as in the old project:

```bash
mysqldump --routines -u root -p --databases onlinfi7_globalonlineinsa onlinfi7_officekaterina > dbdump.db
```

### What Docker does on first start

MySQL 8.4 only runs files in `docker-entrypoint-initdb.d` when the data volume is **empty**. `compose.yaml` mounts:

1. `docker/mysql/dbdump.db` → `00-dbdump.sql` — imports both production databases as they were dumped.
2. `docker/mysql/01-unify-systemuser.sql` — then:
   - Adds auth columns onto `onlinfi7_officekaterina.systemuser` (`password`, `role`, `status`, `clientName`, `productType`, `consecutiveFailLoginAttempts`).
   - Copies `cyprus-insurances` users from the global table into that office table (updates `kat` / `aristos33`, inserts users that existed only in global).
   - Drops `onlinfi7_globalonlineinsa`.
   - Grants the `insurance` app user on `onlinfi7_officekaterina`.
3. `docker/mysql/02-add-owner-id.sql` — adds `id` (`INT AUTO_INCREMENT` primary key) on `owner`. `stateId` stays unique so child-table foreign keys are unchanged. Owner show/edit URLs use `id` because many production `stateId` values contain a slash (e.g. `5/28288`).

After that, the container has one database. The Laravel app always connects to it (`DB_DATABASE=onlinfi7_officekaterina`). Sessions, cache, and the queue use files / sync, so Laravel does not need `sessions` / `cache` / `jobs` tables.

Changing the dump does nothing until you wipe the volume:

```bash
docker compose down -v
docker compose up -d
```

### Passwords

Existing users still have production **MD5** hashes. Login accepts MD5 or bcrypt. MD5 cannot be reversed, so hashes are upgraded to bcrypt on the next successful login (plaintext is available only at that moment). New or edited passwords are stored as bcrypt (`varchar(60)`). Office access requires role ≥ employee and `productType` `OFFICE` or `ALL` (same rule as the old office login).

### App connection

Local Docker: host `database` inside Compose, `127.0.0.1:3306` from the host. SQL mode is relaxed (`NO_ENGINE_SUBSTITUTION,NO_AUTO_VALUE_ON_ZERO`, Laravel `DB_STRICT=false`) so the MySQL 5.5 dump loads on 8.4.

RDS later uses the same `mysql` connection. Set `MYSQL_ATTR_SSL_CA` to the AWS `global-bundle.pem`; SSL options are applied only when a CA is set (PHP 8.4 `Pdo\Mysql`).


## RDS MySQL 8

Same connection name (`mysql`), with SSL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=insurance.xxxx.us-west-2.rds.amazonaws.com
DB_PORT=3306
DB_DATABASE=onlinfi7_officekaterina
DB_USERNAME=...
DB_PASSWORD=...
MYSQL_ATTR_SSL_CA=/path/to/global-bundle.pem
MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true
```

## Schema

Table and column names match production (`owner`, `sale`, `systemuser`, camelCase columns, natural keys `stateId` / `saleId` / `username`). `owner` also has a post-dump `id` auto-increment primary key for routing. Reference DDL from the old project is under `database/legacy/`.
