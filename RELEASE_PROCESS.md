# Release Process & Trunk-Based Development

This project follows **trunk-based development** with GitHub Actions CI/CD.

---

## How It Works — The Big Picture

```
  Feature branches (short-lived)
  ──────────────────────────────
      ┌── feat/add-speakers ──┐
      │                       ▼
  ────●───●───●───●───●───●───●───●───●──── main (always deployable)
                                  │
                                  └── release/1.2.0 ──→ 🏷️ v1.2.0
                                                          📦 artifact
                                                          📝 release notes
```

### The Three Rules

1. **main is always deployable** — every commit on main has passed CI
2. **Feature branches are short-lived** — merge within 1-2 days
3. **Releases are explicit** — create a `release/X.Y.Z` branch to ship

---

## Developer Workflow

### 1. Start a Feature

```bash
git checkout main
git pull
git checkout -b feat/my-feature      # or fix/, chore/, docs/
```

### 2. Work on It

```bash
# Make changes...
cd web/themes/custom/flavor && pnpm run dev   # If touching theme
# In another terminal:
ddev drush cr                                  # Clear Drupal cache
ddev drush cex -y                              # Export config if needed

git add -A && git commit -m "Add speaker field to events"
git push -u origin feat/my-feature
```

### 3. Open a Pull Request

Push your branch and open a PR to `main`. GitHub Actions automatically runs:

| Check | What It Does | Blocks Merge? |
|-------|-------------|--------------|
| **Theme Build** | `pnpm install` → `build:scss` → `build:ts` → `typecheck` | ✅ Yes |
| **PHP Tests** | Unit tests + Kernel tests (with MariaDB) | ✅ Yes |
| **Config Validation** | YAML syntax check + merge conflict detection | ✅ Yes |

### 4. Get Review & Merge

- All CI checks must pass (green ✅)
- Get code review from a teammate
- Squash-merge to main (keeps history clean)
- Delete the feature branch

---

## Release Workflow

### When to Release

Create a release when:
- A set of features is ready to ship
- A critical bugfix needs to go out
- A scheduled release date arrives

### How to Release

#### Step 1: Decide the Version

Follow **Semantic Versioning** (semver.org):

| Change Type | Version Bump | Example |
|------------|-------------|---------|
| Breaking changes (API, config schema) | **Major** | 1.0.0 → **2.0.0** |
| New features (backwards-compatible) | **Minor** | 1.0.0 → **1.1.0** |
| Bug fixes, tweaks | **Patch** | 1.0.0 → **1.0.1** |
| Pre-release / testing | **Pre-release** | 1.1.0 → **1.1.0-beta.1** |

#### Step 2: Create the Release Branch

```bash
git checkout main
git pull
git checkout -b release/1.2.0
git push -u origin release/1.2.0
```

That's it. **The push triggers the release workflow automatically.**

#### Step 3: What Happens Automatically

The `release.yml` workflow:

```
1. Extracts version from branch name (release/1.2.0 → v1.2.0)
2. Validates semantic version format
3. Checks tag doesn't already exist
4. Installs production PHP dependencies (no dev)
5. Builds theme assets (pnpm install → build)
6. Runs unit tests as a safety net
7. Creates deployable artifact (.tar.gz):
     - vendor/ (production only)
     - web/ (core + custom module + theme with compiled CSS/JS)
     - config/sync/
     - No: .git, node_modules, src/scss, src/ts, tests, .ddev, *.map
8. Generates release notes from git log
9. Creates a GitHub Release with:
     - Git tag: v1.2.0
     - Release notes
     - Downloadable artifact
```

#### Step 4: Deploy

Download the artifact from the GitHub Release page and deploy:

```bash
# On the server:
tar -xzf drupal-tutorial-1.2.0.tar.gz -C /var/www/drupal
cd /var/www/drupal
drush deploy    # updatedb + config:import + cache:rebuild
```

---

## What's in the Artifact

The `.tar.gz` artifact is a **complete, deployable Drupal site**:

```
drupal-tutorial-1.2.0.tar.gz
├── web/
│   ├── core/                    ✅ Drupal core
│   ├── modules/contrib/         ✅ Contributed modules
│   ├── modules/custom/
│   │   └── event_registration/  ✅ Custom module (no tests dir)
│   └── themes/custom/
│       └── flavor/              ✅ Theme with compiled CSS/JS
│           ├── css/             ✅ Compiled (included in artifact)
│           ├── js/              ✅ Compiled (included in artifact)
│           └── templates/       ✅ Twig templates
├── vendor/                      ✅ Production PHP dependencies
├── config/                      ✅ Exported Drupal config
├── composer.json                ✅ For reference
└── composer.lock                ✅ For reference
```

**Excluded from artifact:**
- `.git/` — version control history
- `.github/` — CI workflows
- `.ddev/` — local dev environment
- `node_modules/` — frontend dev dependencies
- `src/scss/`, `src/ts/` — source files (already compiled)
- `*.map` — source maps (not needed in production)
- `tests/` — test files
- `LEARNING_GUIDE.md`, `ONBOARDING.md` — dev docs

---

## CI Pipeline Details

### `ci.yml` — Runs on PRs and pushes to main

```yaml
trigger: pull_request → main, push → main
concurrency: cancels previous runs on same branch

jobs:
  theme-build:     # Node 20 + pnpm 9
    - pnpm install --frozen-lockfile
    - pnpm run build:scss
    - pnpm run build:ts
    - pnpm run typecheck
    - Verify compiled files exist
    - Upload artifacts (for other jobs)

  php-tests:       # PHP 8.3 + MariaDB 11
    - composer install
    - phpunit Unit tests
    - phpunit Kernel tests (with real DB)

  config-check:    # No dependencies needed
    - Validate all YAML in config/sync/
    - Check for merge conflict markers
```

### `release.yml` — Runs on push to release/* branches

```yaml
trigger: push → release/**

jobs:
  release:
    - Extract version from branch name
    - Validate semver format
    - composer install --no-dev
    - pnpm install + build theme
    - Run unit tests (safety net)
    - Build .tar.gz artifact
    - Generate release notes from git log
    - Create GitHub Release + tag
```

---

## Branch Naming Conventions

| Branch Pattern | Purpose | CI Runs? |
|---------------|---------|----------|
| `main` | Production-ready trunk | ✅ ci.yml |
| `feat/*` | New features | ✅ ci.yml (on PR) |
| `fix/*` | Bug fixes | ✅ ci.yml (on PR) |
| `chore/*` | Tooling, deps, cleanup | ✅ ci.yml (on PR) |
| `docs/*` | Documentation only | ✅ ci.yml (on PR) |
| `release/X.Y.Z` | Triggers a release | ✅ release.yml |

---

## Commit Message Convention

Use clear, descriptive commit messages:

```
feat: Add speaker field to event content type
fix: Prevent duplicate registration for same email
chore: Update Drupal core to 11.4.0
docs: Add API usage examples to README
test: Add kernel test for registration isolation
style: Fix SCSS nesting in event-card component
```

The prefix is optional but helps with auto-generated release notes.

---

## Protecting main (Recommended GitHub Settings)

Go to **Settings → Branches → Add rule** for `main`:

| Setting | Value |
|---------|-------|
| Require pull request before merging | ✅ |
| Require status checks to pass | ✅ (select: theme-build, php-tests, config-check) |
| Require branches to be up to date | ✅ |
| Require conversation resolution | ✅ |
| Do not allow bypassing | ✅ (optional, for strict teams) |

---

## Quick Reference

```bash
# Start a feature
git checkout main && git pull
git checkout -b feat/my-feature

# Open PR → CI runs → merge to main

# Create a release
git checkout main && git pull
git checkout -b release/1.2.0
git push -u origin release/1.2.0
# → GitHub Actions builds artifact + creates release automatically

# Hotfix (same process, just version bump)
git checkout main && git pull
git checkout -b fix/critical-bug
# ... fix + PR + merge ...
git checkout main && git pull
git checkout -b release/1.2.1
git push -u origin release/1.2.1
```
