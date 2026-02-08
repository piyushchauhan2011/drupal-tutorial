# Drupal Tutorial — Event Management Site

A learning project built with **Drupal 11**, demonstrating content modeling, theming, custom module development, and modern Drupal best practices.

## Tech Stack

| Component | Version |
|-----------|---------|
| Drupal | 11.3.3 |
| PHP | 8.3 |
| MariaDB | 11.8 |
| Drush | 13.7 |
| Local Dev | DDEV |
| Node.js | 20.x |
| pnpm | 9.x |
| Sass | 1.97 |
| TypeScript | 5.9 |
| esbuild | 0.27 |

## What's In This Project

### Content

- **Event** content type with 9 fields (date, location, category, featured, max attendees, etc.)
- **Event Category** taxonomy vocabulary
- **Upcoming Events** view at `/events`
- 3 user roles: Administrator, Event Editor, Event Manager

### Custom Theme — `flavor`

Sub-theme of Olivero with **SCSS**, **TypeScript**, lodash, and Twig template overrides.
Uses **pnpm** + **esbuild** + **Sass** build pipeline.

```
web/themes/custom/flavor/
```

### Custom Module — `event_registration`

Full-featured event registration system demonstrating routes, forms, hooks, services, plugins, events, and tests.

```
web/modules/custom/event_registration/
```

**Features:**
- Registration form at `/node/{id}/register`
- Registration list at `/node/{id}/registrations`
- Admin settings at `/admin/config/event-registration`
- Dashboard at `/admin/event-registrations`
- Custom block plugin (Registration Stats)
- Event dispatch + subscriber for notifications
- 20 automated tests (Unit + Kernel)

### JSON:API

All content is available via REST at `/jsonapi/node/event`.

---

## Quick Start

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (running)
- [DDEV](https://ddev.readthedocs.io/en/stable/) (`brew install ddev/ddev/ddev` on macOS)
- [Node.js](https://nodejs.org/) 18+ and [pnpm](https://pnpm.io/) (`npm install -g pnpm`)

### Setup

```bash
# 1. Clone the repo
git clone <repo-url> drupal-tutorial
cd drupal-tutorial

# 2. Start DDEV
ddev start

# 3. Install PHP dependencies
ddev composer install

# 4. Import the database (if a dump is provided)
ddev import-db --file=db-dump.sql.gz

# OR — Install Drupal from scratch + import config:
ddev drush site:install standard --account-name=admin --account-pass=admin -y
ddev drush config:set system.site uuid $(grep uuid config/sync/system.site.yml | awk '{print $2}') -y
ddev drush cim -y

# 5. Build theme assets (CSS/JS are not in Git — you must build them)
cd web/themes/custom/flavor && pnpm install && pnpm run build && cd ../../../..

# 6. Run database updates & clear cache
ddev drush deploy

# 7. Open the site
ddev launch
```

### Get a Login Link

```bash
ddev drush uli          # Admin login
ddev drush uli --name=editor   # Login as editor
```

---

## Daily Development

```bash
ddev start                       # Start containers
ddev drush uli                   # Login link
# ... make changes ...
ddev drush cr                    # Clear cache
ddev drush cex -y                # Export config
git add -A && git commit -m "description"
```

### Theme Development (SCSS / TypeScript)

```bash
cd web/themes/custom/flavor
pnpm run dev                     # Watch mode — auto-rebuilds on save
pnpm run build                   # One-time build
pnpm run typecheck               # TypeScript type checking
```

### After Pulling Changes

```bash
git pull
ddev composer install            # Install new PHP dependencies
cd web/themes/custom/flavor && pnpm install && pnpm run build && cd ../../../..
ddev drush deploy                # updatedb + config:import + cache:rebuild
```

---

## Running Tests

```bash
# All tests (unit + kernel)
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/event_registration/tests/"

# Unit tests only (fast, no DB)
ddev exec bash -c "cd /var/www/html && \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/event_registration/tests/src/Unit/"

# Kernel tests only
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/event_registration/tests/src/Kernel/"
```

See [`tests/TESTING.md`](web/modules/custom/event_registration/tests/TESTING.md) for the full testing guide.

---

## Project Structure

```
drupal-tutorial/
├── .ddev/                          # DDEV config (Docker-based local dev)
├── config/sync/                    # Exported Drupal config (YAML)
├── web/
│   ├── modules/custom/
│   │   └── event_registration/     # Custom module
│   │       ├── src/Controller/     # Route handlers
│   │       ├── src/Form/           # Form classes
│   │       ├── src/Service/        # Business logic services
│   │       ├── src/Plugin/Block/   # Block plugins
│   │       ├── src/Event/          # Custom event classes
│   │       ├── src/EventSubscriber/# Event subscribers
│   │       ├── tests/              # PHPUnit tests + TESTING.md
│   │       └── config/             # Default config + schema
│   └── themes/custom/
│       └── flavor/                 # Custom sub-theme (Olivero child)
│           ├── src/scss/           # SCSS source (variables, mixins, styles)
│           ├── src/ts/             # TypeScript source (Drupal behaviors)
│           ├── css/                # Compiled CSS (gitignored, built by Sass)
│           ├── js/                 # Compiled JS (gitignored, built by esbuild)
│           ├── templates/          # Twig template overrides
│           ├── package.json        # pnpm dependencies + build scripts
│           └── tsconfig.json       # TypeScript configuration
├── composer.json                   # PHP dependencies
├── composer.lock                   # Locked dependency versions
├── LEARNING_GUIDE.md               # Comprehensive 2700-line learning guide
└── README.md                       # This file
```

---

## Key URLs

| URL | Description |
|-----|-------------|
| `/` | Homepage |
| `/events` | Upcoming events listing |
| `/node/{id}` | Event detail page |
| `/node/{id}/register` | Registration form |
| `/node/{id}/registrations` | View registrations (admin) |
| `/admin/config/event-registration` | Module settings |
| `/admin/event-registrations` | Registration dashboard |
| `/jsonapi/node/event` | JSON:API endpoint |
| `/admin/structure/types` | Content types |
| `/admin/structure/views` | Views |
| `/admin/appearance` | Theme settings |

---

## Configuration Management

All configuration is exported to `config/sync/` and committed to Git.

```bash
ddev drush cex -y    # Export: DB → YAML files
ddev drush cim -y    # Import: YAML files → DB
ddev drush cst       # Show differences between DB and files
```

**Never edit config YAML files by hand** — make changes in the UI, then export.

---

## Useful Drush Commands

```bash
ddev drush cr                    # Clear all caches
ddev drush cex -y                # Export config
ddev drush cim -y                # Import config
ddev drush uli                   # One-time login link
ddev drush deploy                # Post-deployment (updb + cim + cr)
ddev drush watchdog:show         # View recent logs
ddev drush pm:list --status=enabled  # List enabled modules
ddev drush sql:cli               # MySQL shell
ddev drush generate              # Code scaffolding
```

---

## CI/CD

### Pull Requests

Every PR to `main` runs three checks automatically:

| Check | What It Does |
|-------|-------------|
| **Theme Build** | pnpm install → SCSS compile → TypeScript compile → type check |
| **PHP Tests** | Unit + Kernel tests with MariaDB |
| **Config Validation** | YAML syntax + merge conflict detection |

### Creating a Release

```bash
git checkout main && git pull
git checkout -b release/1.2.0
git push -u origin release/1.2.0
# → GitHub Actions builds artifact + creates release automatically
```

This creates a GitHub Release with:
- **Semantic version tag** (v1.2.0)
- **Deployable artifact** (.tar.gz with compiled assets, no dev deps)
- **Auto-generated release notes** from git commits

See [`RELEASE_PROCESS.md`](RELEASE_PROCESS.md) for the full trunk-based development guide.

---

## Learning Guide

This project includes a comprehensive **2700-line learning guide** covering 8 phases:

1. Setup & Orientation
2. Content Modeling
3. Site Building
4. Theming
5. Drush & CLI Tools
6. Custom Module Development (Basics)
7. Custom Module Development (Intermediate)
8. Advanced Topics (Caching, API, Testing, Security)

Read it: [`LEARNING_GUIDE.md`](LEARNING_GUIDE.md)
