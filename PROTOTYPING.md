# From a prototype to an app

A template for Claude, in a project on the web or in Claude Code: how to turn an idea or a prototype into a small app that is tested. It is a recommendation. Take another way where the idea needs it, and say in one sentence why.

Only the part [What stays](#what-stays) is fixed.

## 1. Ask first

Read what is there: the prototype, notes, sketches. Then ask at most five questions, only about what changes the app, each with the answer you would recommend. For example:

- Who uses it, and does anyone need to sign in?
- Who may see and change which data?
- What are the two or three things it must do in the first version?
- What happens when something is deleted?

## 2. Take a kit

| Kit | When |
|---|---|
| `react-starter-kit` | People sign in. It brings registration, two-factor authentication, passkeys, a dashboard and settings. |
| `react-starter-kit-blank` | Nobody signs in. It brings a welcome page. |

Both are Laravel with React, Inertia, TypeScript, Tailwind CSS and shadcn/ui. They need PHP 8.4 or newer, Composer, Node 24 or newer and PostgreSQL. Look at what your environment has, and install what is missing if you may.

```sh
KIT=react-starter-kit
KITS=https://github.com/agentic-software-engineers/mosaic-laravel-php-kits.git
# the newest release
KIT_VERSION=$(git ls-remote --tags --refs --sort=-v:refname "$KITS" 'v*' | head -1 | cut -d/ -f3)

git clone --depth 1 --branch "$KIT_VERSION" "$KITS" /tmp/kits
mkdir my-app && cp -a "/tmp/kits/$KIT/." my-app/ && cd my-app
cp .env.example .env
```

Create two databases in PostgreSQL, `laravel` for the app and `laravel_testing` for the tests, and set `DB_CONNECTION=pgsql` and the other `DB_` values in `.env`. Then:

```sh
composer install
php artisan key:generate
npm install
composer remove laravel/chisel   # only react-starter-kit: it was needed for the installation
php artisan migrate --seed
npm run build

# the browser tests
npm install --save-dev playwright
npx playwright install --with-deps chromium

composer ci:check                # green before you change anything
```

Take the lines `/CLAUDE.md` and `/AGENTS.md` out of `.gitignore`, and write a short `CLAUDE.md`: what the app does, how it is started and checked, and the part [What stays](#what-stays). Commit everything, with `composer.lock` and `package-lock.json`.

## 3. Build

One feature after another, each with its tests, and a commit when it is green. The tests of the kit show how they are written.

| Need | Recommended |
|---|---|
| Database | PostgreSQL |
| Mails | Laravel notifications, sent through the queue. Mailpit catches them during development. |
| Files | Laravel's `Storage` on the local disk |
| Files in an object store | The same code with the `s3` disk, and RustFS during development. It needs `league/flysystem-aws-s3-v3`. MinIO is no longer maintained. |
| Slow work | Laravel's queue in the database. Redis or Valkey only when that is not enough. |

While you try things out, `composer ci:check` is enough. It runs the formatter, the type checks, the static analysis and all tests.

## 4. Containers for development

Every app gets a `compose.yaml` (Docker Compose), also when there is no Docker where you work. It starts the app, PostgreSQL, Mailpit and whatever else the app needs, and nothing it does not need. Do not write it by hand: Laravel Sail is part of both kits and creates it.

```sh
cp .env .env.backup
php artisan sail:install --php=8.5 --with=pgsql,mailpit    # and rustfs, redis, … when needed
git checkout phpunit.xml                                   # Sail takes out a line the tests need
```

Sail changes `.env` for the containers. With Docker, start them and create the second database:

```sh
vendor/bin/sail up -d
vendor/bin/sail exec pgsql createdb -U sail laravel_testing
```

Without Docker, copy `.env.backup` back to `.env` and go on without containers. The `compose.yaml` stays in the repository for later.

These containers are only for development. Do not build anything for production yet: no production image, no deployment and no hosting. That comes later as a step of its own, once the app is what it should be.

## What stays

- **Every feature has tests:** what it does, what happens with wrong input, and that someone who may not see the data does not get it. One browser test goes through its main path.
- **The test comes first** and fails once before the code is written. Otherwise nobody knows whether it checks anything.
- **Input is checked** in form requests, access in policies, and only the fields of a resource leave the server.
- **The database is in third normal form:** every fact is stored in one place. A value that belongs to a moment, such as the price on an invoice, is a fact of its own. Any other copy needs a reason.
- **Relations are real foreign keys,** and each says what happens when its parent is deleted.
- **Every table of the app has example data,** through a factory and a seeder that can run more than once, so the app is not empty at the first start.
- **Every app is international:** each text people see is in a language file, `lang/` for PHP and `resources/js/locales/` for the pages, never in the code.
- **A test is never weakened** to become green. No check is switched off or skipped.
- **No secrets and no real data of customers** in the code, the tests or the repository.
- **You say what you did not check,** for example because Docker or a browser was missing. Nothing counts as tested that did not run.

## Done

1. `composer ci:check` is green, with the browser tests.
2. The mutation tests ran for the classes you added or changed. They change the code on purpose and look whether a test notices. PHP needs `pcov` or Xdebug for them, and each test file names its classes with `mutates()`:

   ```sh
   vendor/bin/pest --mutate --exclude-testsuite=Browser --class='App\Models\Note,App\Policies\NotePolicy'
   ```

   Catch every surviving change with a test of what people would notice, or say why it does not matter. Some survive in the fresh kit already, those are not yours.
3. The `compose.yaml` is in the repository, with every service the app uses.
4. The `README.md` says what the app does and what the first version leaves out, how to start it, which version of the kit it comes from, what you decided yourself and why, and what nobody has checked yet, such as containers that were never started.
