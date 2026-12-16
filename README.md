# Injester

## Initial thoughts

- Backend service, no front end?
- Import/export so upload/download.
- Flexible/scaleable - Requires more test data to check my solution.
- Mentions validation
- Document assumptions in readme.
- Public github repo
- Send to careers@wovenadvice.com

## Task breakdown

### Data Import

__Create an API endpointthat accepts a CSV file upload.__

- Mentions 10,000+ entries with no upper limit, need to ensure upload limits are raised.

__Parse and store the CSV data provided in a MySQL database.__

- Specifies MySql, that means setting up Docker/Sail for the DB rather than flat file SQLite.
- ID: fine.
- Name: specifies full name, better to store in db as first/middle/last.
- Age: Would be better to store DOB, could store YOB but would have to ask for an "as of" date.
- Investment Amount: Store in pennies.
- Investment Date: No format specified.

__Consider the dataset could contain 10k+ records.__

- No upper limit. Chunk writes to the database, look at running in parallel.
- No upper limit also raises questions about Laravel's in built validation. It's slow, Should be fine for 10k, will start showing at 1M plus.
- Avoid any actions that require reading the full file.

__Consider the dataset could contain 10k+ records.__

- One per investor means no pivot.

### Aggregate endpoints

__Create three API endpoints that return the following data in JSON format:__

- Average age: Can do this all in a query
- Averate Investment Amount: Same.
- Total Investments: Same.

### API & Data Access

__Provide an endpoint that returns all unique investors, with their age and investment
amountin JSON format(CSV nice to have).__

__Ensure itis efficient and scalable, consider the dataset could contain 10k+ records__

- Hammering this in :) 
- Chunking DB writes
- Temporary tables for resume
- Avoid Laravel validation it doesn't scale well.
- No front-end asked for but could also chunk large files on the front end so that we are processing the first chunk whilst the rest are uploading.

## Assumptions

- I'm assuming that 1 million records is in the relm of possibility (at ~50 bytes per row: 50MB)
- Also assuming I don't have do deal with a billion rows (50GB).
- No data correction is mentioned so splitting out the name and storing YOB are out of spec.
- No front end so no streamed/async upload/process.

# Running the project

There are two ways to run it:

- **[devenv](https://devenv.sh)**: a reproducible Nix-based local environment, best for development.
- **[Laravel Sail](https://laravel.com/docs/sail)**: Docker-based, no local PHP or Node needed.

---

## Option 1: Local development with devenv

### Prerequisites

- [Nix](https://nixos.org/download/)
- [devenv](https://devenv.sh/getting-started/) (1.11 or later)
- Optional: [direnv](https://direnv.net/) to load the environment automatically when you `cd` into the project

### What the environment provides

Defined in `devenv.nix`:

| Tool     | Version                                        |
| -------- | ---------------------------------------------- |
| PHP      | 8.4 (with `pdo_mysql`, `pdo_sqlite`, `intl`, `zip`, `bcmath`) |
| Composer | 2.x                                            |
| Node.js  | 22 with npm                                    |
| MySQL    | 8.4 server (started by `devenv up`) and client  |

### First-time setup

```sh
# Enter the shell (the first run downloads and builds packages, so it takes a while)
devenv shell

# Install dependencies, create .env and generate APP_KEY
setup
```

If you use direnv, run `direnv allow` once instead of `devenv shell`. The environment then
loads automatically.

### Running the app

```sh
devenv up
```

This starts these processes together:

| Process | Command                     | Purpose                                |
| ------- | --------------------------- | -------------------------------------- |
| `mysql` | MySQL 8.4 on port 3306      | Database `laravel`, user `sail` / `password` |
| `serve` | `php artisan serve`         | App at <http://127.0.0.1:8000>         |
| `vite`  | `npm run dev`               | Hot-reloading frontend assets          |
| `queue` | `php artisan queue:listen`  | Processes queued jobs                  |

Press `Ctrl+C` to stop them all.

Then, in another `devenv shell`, create the tables:

```sh
php artisan migrate
```

> **First run on devenv 1.x:** devenv 1.x creates the MySQL user before the server is ready, so
> `migrate` fails with "Access denied for user 'sail'" (and the `testing` database is missing).
> Run this once, while `devenv up` is running, then migrate again (devenv 2.x doesn't need it):
>
> ```sh
> devenv tasks run devenv:mysql:configure
> ```

### Everyday commands (inside `devenv shell`)

```sh
php artisan test          # run the test suite against MySQL `testing` (needs `devenv up` running)
php artisan migrate       # run new migrations
php artisan tinker        # REPL
npm run build             # production asset build
mysql -h127.0.0.1 -usail -ppassword laravel   # inspect the database
```

---

## Option 2: Running in Docker with Laravel Sail

[Laravel Sail](https://laravel.com/docs/sail) is Laravel's official Docker development
environment. It runs the app in a PHP 8.4 container and mounts the project directory, so
code changes show up immediately.

### Prerequisites

- Docker Engine with Docker Compose v2
- Your user must be able to talk to the Docker daemon (on Linux, be in the `docker` group, or use rootless Docker)

### First-time setup

Sail lives in `vendor/`, so Composer dependencies need installing before it can run. If you
don't have PHP locally, install them with a throwaway container:

```sh
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs
```

(Or run `composer install` inside `devenv shell`.)

Then:

```sh
cp .env.example .env
./vendor/bin/sail up -d                 # build and start the app and MySQL containers
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
```

The app is served at <http://localhost>. To use a different port, set `APP_PORT` in `.env`
(e.g. `APP_PORT=8080`).

> Tip: add `alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'` to your
> shell config to type `sail` instead of `./vendor/bin/sail`.

### Everyday commands

```sh
sail up -d               # start in the background
sail npm run dev         # Vite dev server with hot reload (port 5173)
sail artisan test        # run the test suite
sail artisan tinker      # REPL
sail composer require …  # add a PHP package
sail shell               # bash inside the container
sail down                # stop
```

### Database

Sail runs MySQL 8.4 alongside the app (`mysql` service, data kept in the `sail-mysql`
volume). `.env` points at `127.0.0.1` for devenv; `compose.yaml` overrides `DB_HOST=mysql`
inside the container, so the same `.env` works for both. Both use port 3306 on the host, so
run one environment at a time.

Tests use a separate `testing` database on the same MySQL server (set in `phpunit.xml`), so
running them never touches your development data. Sail creates it when the MySQL volume is
first initialised; devenv creates it alongside `laravel`. MySQL must be running to run tests.

### Adding services

To add Redis, Mailpit, etc.:

```sh
sail artisan sail:add            # interactive
sail artisan sail:add redis
```


---

## Upload limit

Uploads of up to 5 GB are allowed. The PHP limits live in one file,
`docker/php/uploads.ini`, which both environments use:

- Sail mounts it into PHP's config directory (see `compose.yaml`), so changes apply on the
  next `sail up` without rebuilding the image.
- devenv reads it into PHP's settings in `devenv.nix`, so changes apply on the next shell.

---

## Project layout

```
app/                 Application code (models, controllers, ...)
database/            Migrations, factories, seeders
resources/           Blade views, CSS and JS sources
routes/              Route definitions
tests/               Feature and unit tests
devenv.nix           devenv environment (PHP, Composer, Node, processes, setup script)
compose.yaml         Laravel Sail Docker Compose definition
docker/php/uploads.ini  PHP upload limits shared by Sail and devenv
```
