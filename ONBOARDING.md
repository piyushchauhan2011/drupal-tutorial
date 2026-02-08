# Developer Onboarding Guide

Welcome to the Event Management Drupal project. This guide gets you from zero to productive.

---

## Step 1: Install Prerequisites (one-time)

### macOS

```bash
# Install Docker Desktop
brew install --cask docker
# Start Docker Desktop from Applications, wait for it to be running

# Install DDEV
brew install ddev/ddev/ddev
```

### Linux (Ubuntu/Debian)

```bash
# Docker
sudo apt-get update && sudo apt-get install -y docker.io docker-compose-plugin
sudo usermod -aG docker $USER && newgrp docker

# DDEV
curl -fsSL https://ddev.com/install.sh | bash
```

### Windows

1. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) (enable WSL2 backend)
2. Install DDEV: `choco install ddev` or see [DDEV docs](https://ddev.readthedocs.io/en/stable/users/install/ddev-installation/)

### Node.js & pnpm (for theme build pipeline)

```bash
# macOS
brew install node
npm install -g pnpm

# Or use fnm (Fast Node Manager)
curl -fsSL https://fnm.vercel.app/install | bash
fnm install 20
npm install -g pnpm
```

### Verify

```bash
docker --version     # Should show Docker 20+
ddev --version       # Should show DDEV 1.23+
node --version       # Should show v18+ or v20+
pnpm --version       # Should show 9+
```

---

## Step 2: Clone & Start

```bash
git clone <repo-url> drupal-tutorial
cd drupal-tutorial
ddev start
```

DDEV will:
- Pull Docker images (first time takes 2-3 min)
- Start web + database containers
- Map `https://drupal-tutorial.ddev.site` to the local site

---

## Step 3: Install Dependencies

```bash
# PHP dependencies (Drupal core, contrib modules, Drush, PHPUnit)
ddev composer install

# Theme frontend dependencies (Sass, TypeScript, lodash, esbuild)
cd web/themes/custom/flavor
pnpm install
cd ../../../..
```

---

## Step 3b: Build Theme Assets

CSS and JS files are **not committed to Git** — they are compiled from SCSS and TypeScript sources. You must build them:

```bash
cd web/themes/custom/flavor
pnpm run build
cd ../../../..
```

This compiles:
- `src/scss/*.scss` → `css/*.css` (via Sass)
- `src/ts/*.ts` → `js/flavor.js` (via esbuild, bundles lodash)

> **Without this step, the site will have no styles or JavaScript.**

---

## Step 4: Set Up the Database

### Option A: From a database dump (recommended)

If someone gave you a `.sql` or `.sql.gz` file:

```bash
ddev import-db --file=path/to/dump.sql.gz
ddev drush deploy
```

### Option B: Fresh install from config

```bash
# Install Drupal
ddev drush site:install standard --account-name=admin --account-pass=admin -y

# Match the site UUID to our config
ddev drush config:set system.site uuid $(grep uuid config/sync/system.site.yml | awk '{print $2}') -y

# Delete shortcut entities that block config import
ddev drush entity:delete shortcut_set

# Import all config
ddev drush cim -y

# Clear cache
ddev drush cr
```

---

## Step 5: Verify Everything Works

```bash
# Check site status
ddev drush status

# You should see:
#   Drupal version: 11.3.3
#   Default theme:  flavor
#   Database:       Connected
#   Drupal bootstrap: Successful

# Get a login link
ddev drush uli

# Open the site
ddev launch
```

### Smoke Test Checklist

- [ ] Homepage loads at `https://drupal-tutorial.ddev.site`
- [ ] `/events` shows the Upcoming Events view
- [ ] `/node/1` shows an event with the Flavor theme card layout
- [ ] `/node/1/register` shows the registration form
- [ ] `/admin/config/event-registration` loads the settings page
- [ ] `/jsonapi/node/event` returns JSON

---

## Step 6: Run Tests

```bash
# Unit tests (fast, ~1 second)
ddev exec bash -c "cd /var/www/html && \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/event_registration/tests/src/Unit/"

# Kernel tests (needs DB, ~8 seconds)
ddev exec bash -c "cd /var/www/html && \
  SIMPLETEST_DB='mysql://db:db@db:3306/db' \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/event_registration/tests/src/Kernel/"
```

All 20 tests should pass. See [`tests/TESTING.md`](web/modules/custom/event_registration/tests/TESTING.md) for details.

---

## Day-to-Day Workflow

### Starting Your Day

```bash
ddev start
ddev drush uli        # Get login link
```

### Making Changes

```bash
# 1. Make changes (UI, code, or both)

# 2. Clear cache (if you changed code/templates)
ddev drush cr

# 3. Export config (if you changed settings in the UI)
ddev drush cex -y

# 4. Commit
git add -A && git commit -m "What you changed"
```

### After Pulling from Git

```bash
git pull
ddev composer install                          # PHP dependencies
cd web/themes/custom/flavor && pnpm install && pnpm run build && cd ../../../..  # Theme assets
ddev drush deploy                              # updatedb + config:import + cache:rebuild
```

### Theme Development (live reload)

```bash
cd web/themes/custom/flavor
pnpm run dev             # Watches SCSS + TS files, rebuilds on save
# In a separate terminal:
ddev drush cr            # Clear Drupal cache once to pick up changes
```

**Available scripts** (in `web/themes/custom/flavor/`):

| Command | What It Does |
|---------|-------------|
| `pnpm run build` | One-time compile of SCSS + TypeScript |
| `pnpm run build:scss` | Compile SCSS only |
| `pnpm run build:ts` | Compile TypeScript only |
| `pnpm run dev` | Watch mode — auto-rebuild on file save |
| `pnpm run typecheck` | Run TypeScript strict type checking |
| `pnpm run clean` | Delete all compiled output |

### End of Day

```bash
ddev stop               # Stops containers, preserves data
# or
ddev poweroff           # Stops ALL DDEV projects
```

---

## Project Architecture

### Where Things Live

| What | Where | When to Edit |
|------|-------|-------------|
| Site config | `config/sync/*.yml` | Never by hand — use UI + `drush cex` |
| Custom module | `web/modules/custom/event_registration/` | PHP, YAML |
| Custom theme | `web/themes/custom/flavor/` | SCSS, TypeScript, Twig (never edit `css/` or `js/` directly) |
| Contrib modules | `web/modules/contrib/` | Never — managed by Composer |
| Drupal core | `web/core/` | Never |
| PHP dependencies | `vendor/` | Never — managed by Composer |
| Learning docs | `LEARNING_GUIDE.md` | Reference only |

### Key Principle: Never Edit Core or Contrib

All customization happens in:
- `web/modules/custom/` — Custom modules
- `web/themes/custom/` — Custom themes
- `config/sync/` — Exported configuration

If you need to change core/contrib behavior:
1. Use **hooks** in your `.module` file
2. Use **event subscribers** in `src/EventSubscriber/`
3. Use **template overrides** in your theme's `templates/` dir
4. As a last resort, use **patches** via `composer-patches`

---

## Custom Module Overview (`event_registration`)

```
event_registration/
├── event_registration.info.yml      ← Module definition
├── event_registration.routing.yml   ← 4 routes (URLs)
├── event_registration.permissions.yml ← 3 permissions
├── event_registration.services.yml  ← 3 services
├── event_registration.module        ← 5 hooks
├── event_registration.install       ← DB schema
├── event_registration.links.task.yml ← Node tabs
├── config/install/                  ← Default settings
├── config/schema/                   ← Config type definitions
├── src/
│   ├── Controller/RegistrationController.php  ← Dashboard + list pages
│   ├── Form/RegistrationForm.php              ← User registration form
│   ├── Form/SettingsForm.php                  ← Admin settings form
│   ├── Service/RegistrationManager.php        ← Core business logic
│   ├── Service/EventQueryHelper.php           ← EntityQuery examples
│   ├── Plugin/Block/EventStatsBlock.php       ← Custom block
│   ├── Event/RegistrationEvent.php            ← Event data class
│   ├── Event/RegistrationEvents.php           ← Event name constants
│   └── EventSubscriber/RegistrationSubscriber.php ← Reacts to registrations
└── tests/
    ├── TESTING.md                             ← Testing guide
    ├── src/Unit/                              ← 5 unit tests
    └── src/Kernel/                            ← 15 kernel tests
```

---

## Custom Theme Overview (`flavor`)

```
flavor/
├── package.json             ← pnpm dependencies + build scripts
├── pnpm-lock.yaml           ← Locked frontend dependency versions
├── tsconfig.json            ← TypeScript configuration (strict mode)
├── flavor.info.yml          ← Theme metadata (base: olivero)
├── flavor.libraries.yml     ← Drupal asset library definitions
├── flavor.theme             ← PHP preprocess functions
├── src/                     ← SOURCE FILES (edit these!)
│   ├── scss/
│   │   ├── _variables.scss  ← Design tokens (colors, spacing, etc.)
│   │   ├── _mixins.scss     ← Reusable style patterns (button, card, breakpoint)
│   │   ├── style.scss       ← Main stylesheet → compiles to css/style.css
│   │   └── components/
│   │       └── event-card.scss  ← Event card → compiles to css/components/event-card.css
│   └── ts/
│       ├── types.ts         ← Drupal global type declarations
│       └── flavor.ts        ← Drupal behaviors with lodash → compiles to js/flavor.js
├── css/                     ← COMPILED OUTPUT (gitignored, don't edit)
├── js/                      ← COMPILED OUTPUT (gitignored, don't edit)
└── templates/
    ├── block/
    │   └── block.html.twig.example      ← Block template reference (not active)
    ├── layout/
    │   └── page.html.twig.example       ← Page template reference (not active)
    └── node/
        └── node--event--full.html.twig  ← Event node template override
```

### Build Pipeline

```
src/scss/*.scss  ──→  Sass  ──→  css/*.css        (compressed + source maps)
src/ts/*.ts      ──→  esbuild ──→  js/flavor.js   (bundled + tree-shaken + source maps)
                      └── lodash is bundled in
```

---

## Common Tasks

### Add a New Drupal Module

```bash
ddev composer require drupal/module_name
ddev drush en module_name -y
# Configure in UI...
ddev drush cex -y
git add composer.json composer.lock config/sync/
git commit -m "Add module_name"
```

### Create a Database Snapshot (before experiments)

```bash
ddev snapshot                    # Create
ddev snapshot --list             # List snapshots
ddev restore-snapshot <name>     # Restore if things break
```

### Debug Something

```bash
ddev drush watchdog:show --count=20     # Recent log messages
ddev drush watchdog:show --severity=error  # Only errors
ddev drush core:requirements            # System status report
ddev logs                               # Web server logs
ddev drush config:status                # Config drift
```

### Access the Database Directly

```bash
ddev drush sql:cli                      # MySQL shell
ddev drush sql:query "SELECT * FROM event_registration LIMIT 5"
```

---

## Accounts & Permissions

| Role | Can Do | Test User |
|------|--------|-----------|
| Administrator | Everything | `admin` |
| Event Manager | Create/edit/delete all events, manage registrations | Create via: `ddev drush user:create mgr --password=test && ddev drush user:role:add event_manager mgr` |
| Event Editor | Create/edit own events | Create via: `ddev drush user:create editor --password=test && ddev drush user:role:add event_editor editor` |
| Authenticated | Register for events | Any logged-in user |
| Anonymous | View events only | Not logged in |

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| Site won't load | `ddev start` → `ddev drush cr` |
| "Site offline" message | `ddev drush state:set system.maintenance_mode 0 -y` |
| White screen of death | `ddev logs` to see PHP errors |
| Config import fails | `ddev drush cst` to see what's different |
| Module won't enable | Check dependencies: `ddev drush pm:list \| grep module_name` |
| CSS changes not showing | `ddev drush cr` (page cache for anonymous users) |
| CSS/JS files missing | Run `cd web/themes/custom/flavor && pnpm install && pnpm run build` |
| SCSS won't compile | Check `pnpm run build:scss` output for syntax errors |
| TypeScript errors | Run `pnpm run typecheck` to see type errors |
| Template changes not showing | Twig debug is on, just clear cache: `ddev drush cr` |
| Permission denied | `ddev drush user:role:add administrator your_username` |
| Can't log in | `ddev drush uli` for a one-time login link |
| Tests fail with "table not found" | Check `$this->installSchema()` in test setUp |
| Port conflict | `ddev stop && ddev start` or `ddev poweroff` |

---

## CI/CD & Releases

This project uses **GitHub Actions** for CI and **trunk-based development** for releases.

- **PRs to main** → CI runs automatically (theme build, PHP tests, config validation)
- **To release** → create a `release/X.Y.Z` branch and push it

```bash
# Example: release version 1.2.0
git checkout main && git pull
git checkout -b release/1.2.0
git push -u origin release/1.2.0
# → GitHub Actions builds artifact + creates release automatically
```

See **[RELEASE_PROCESS.md](RELEASE_PROCESS.md)** for the full guide.

---

## Further Reading

- **[RELEASE_PROCESS.md](RELEASE_PROCESS.md)** — CI/CD pipeline, trunk-based development, release workflow
- **[LEARNING_GUIDE.md](LEARNING_GUIDE.md)** — 2700-line guide covering all 8 learning phases
- **[tests/TESTING.md](web/modules/custom/event_registration/tests/TESTING.md)** — PHPUnit testing guide
- **[Drupal API](https://api.drupal.org)** — Official API reference
- **[Drupal Docs](https://www.drupal.org/docs)** — Official documentation
- **[DDEV Docs](https://ddev.readthedocs.io)** — Local development environment
