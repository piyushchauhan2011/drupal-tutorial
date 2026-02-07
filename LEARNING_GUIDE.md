# Drupal 11 Learning Guide

Your local site: **https://drupal-tutorial.ddev.site**
Admin login: **admin / admin**

---

## Phase 1: Setup & Orientation

### 1.1 What Just Happened

We ran these commands to set up your Drupal site:

```bash
# 1. Configured DDEV for a Drupal project
ddev config --project-type=drupal --docroot=web --php-version=8.3 --project-name=drupal-tutorial

# 2. Started DDEV (spins up web server + database containers)
ddev start

# 3. Downloaded Drupal 11 via Composer
ddev composer create drupal/recommended-project:^11 --no-install
ddev composer install

# 4. Installed Drush (Drupal's CLI tool)
ddev composer require drush/drush

# 5. Ran the Drupal installer (creates DB tables, admin account)
ddev drush site:install standard --account-name=admin --account-pass=admin --site-name="Drupal Tutorial" -y
```

### 1.2 Project Structure Explained

```
drupal-tutorial/
├── .ddev/                  # DDEV configuration (Docker setup)
│   └── config.yaml         # Project config: PHP version, DB type, webserver
├── composer.json           # PHP dependencies (like package.json for Node)
├── composer.lock           # Locked dependency versions
├── vendor/                 # Installed PHP packages (never edit)
├── recipes/                # Drupal recipes (new in D11 - reusable config)
└── web/                    # Document root (web server serves from here)
    ├── index.php           # Entry point for all requests
    ├── core/               # Drupal core code (never edit directly)
    ├── modules/            # Where modules live
    │   ├── contrib/        # Downloaded community modules (via Composer)
    │   └── custom/         # YOUR custom modules (Phase 6+)
    ├── themes/             # Where themes live
    │   ├── contrib/        # Downloaded community themes
    │   └── custom/         # YOUR custom themes (Phase 4)
    ├── profiles/           # Installation profiles
    └── sites/
        └── default/
            ├── settings.php      # Main Drupal config
            ├── settings.ddev.php # DDEV auto-generated DB config
            └── files/            # User-uploaded files (images, docs, etc.)
```

**Key insight:** You never edit files in `core/` or `vendor/`. All customization goes into `modules/custom/`, `themes/custom/`, or config files.

### 1.3 Key Concepts

#### What is Drupal?
Drupal is a **content management framework** built in PHP. Unlike WordPress (which is blog-first), Drupal is designed for **structured content** — think government sites, universities, media companies, enterprise apps.

#### Architecture Layers
1. **Symfony** — Drupal 11 is built on top of Symfony components (routing, HTTP, DI container, events)
2. **Drupal Core** — Provides the CMS framework (entity system, plugin system, render API, caching)
3. **Modules** — Extend functionality (core ships with ~70 modules, thousands more on drupal.org)
4. **Themes** — Control presentation using Twig templates

#### Core Concepts Glossary
| Concept | What it is |
|---------|------------|
| **Node** | A piece of content (article, page, event, etc.) |
| **Content Type** | A template/blueprint for nodes (defines what fields it has) |
| **Entity** | The base abstraction — nodes, users, taxonomy terms, blocks are all entities |
| **Field** | A data component attached to an entity (text, image, date, etc.) |
| **Taxonomy** | A classification system — vocabularies contain terms (like categories/tags) |
| **View** | A configurable query + display (listing pages, blocks, feeds) |
| **Block** | A chunk of content/output placed in a page region |
| **Region** | A named area in a theme's layout (header, sidebar, footer, content) |
| **Module** | A plugin that adds functionality |
| **Theme** | Controls how the site looks (Twig templates + CSS/JS) |
| **Drush** | Command-line tool for Drupal (clear cache, export config, etc.) |
| **Hook** | A function naming convention that lets modules react to events |
| **Plugin** | An OOP pattern for swappable, discoverable components |
| **Render Array** | Drupal's way of describing output as structured data before rendering to HTML |
| **Configuration** | Exportable site settings stored as YAML (content types, views, permissions) |

### 1.4 DDEV Cheat Sheet

```bash
ddev start            # Start the project containers
ddev stop             # Stop the project containers
ddev restart          # Restart containers
ddev ssh              # SSH into the web container
ddev drush <command>  # Run a Drush command
ddev composer <cmd>   # Run Composer inside the container
ddev describe         # Show project info and URLs
ddev launch           # Open the site in your browser
ddev poweroff         # Stop all DDEV projects
ddev mysql            # Open MySQL CLI
```

### 1.5 Admin UI Tour

Log in at **https://drupal-tutorial.ddev.site/user/login** with admin/admin.

The **admin toolbar** at the top has these sections:

| Menu Item | What's Inside |
|-----------|--------------|
| **Content** | Create, find, and manage all content (nodes) |
| **Structure** | Content types, block layout, menus, taxonomy, views |
| **Appearance** | Install and configure themes |
| **Extend** | Enable/disable modules |
| **Configuration** | Site settings (name, email, performance, file system, etc.) |
| **People** | User accounts, roles, and permissions |
| **Reports** | Status report, recent logs, available updates |

#### Exercise: Explore the Admin UI
1. Go to **Structure > Content types** — you'll see "Article" and "Basic page" (created by the Standard install profile)
2. Go to **Structure > Block layout** — see how the page is divided into regions
3. Go to **Extend** — browse the list of core modules (some enabled ✓, some not)
4. Go to **Reports > Status report** — check that everything is green
5. Go to **Content > Add content > Article** — create your first article with a title, body, image, and tags

---

## What's Next: Phase 2 — Content Modeling

In Phase 2, you'll learn to:
- Create custom content types with various field types
- Build taxonomy vocabularies for classification
- Configure the Media system for managing images and documents
- Understand entity references (linking content together)

**When you're ready, just say "Phase 2" and we'll continue!**
