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

---

## Phase 2: Content Modeling

Content modeling is the **most important skill** in Drupal. It's how you define
what kind of data your site stores and how pieces of content relate to each other.

### 2.1 Content Types & Fields

#### What is a Content Type?
A content type is a **blueprint** for a piece of content. Drupal ships with "Article" and
"Basic page". We created a custom **"Event"** content type.

Every content type is made up of **fields** — each field stores a specific piece of data.

#### The Event Content Type We Built

| Field | Machine Name | Type | Required | Purpose |
|-------|-------------|------|----------|---------|
| Title | `title` | String (built-in) | Yes | Every node has a title |
| Description | `body` | Text (formatted, long, summary) | No | Rich text description |
| Event Date | `field_event_date` | Date range | Yes | Start & end date/time |
| Location | `field_location` | Text (plain) | No | Where the event is |
| Event Category | `field_event_category` | Entity reference → Taxonomy | Yes | Links to a taxonomy term |
| Event Image | `field_event_image` | Entity reference → Media | No | Links to a media entity |
| Registration Link | `field_registration_link` | Link | No | External URL |
| Max Attendees | `field_max_attendees` | Integer | No | Number field |
| Featured Event | `field_featured` | Boolean | No | Checkbox true/false |

#### Key Concepts: Field Storage vs Field Instance

Drupal splits fields into two layers:

1. **Field Storage** (`field.storage.node.field_event_date.yml`) — Defines the field at
   the database level: column type, cardinality (how many values), which entity type it
   belongs to. A field storage can be **shared** across multiple content types.

2. **Field Instance** (`field.field.node.event.field_event_date.yml`) — Attaches the
   storage to a specific bundle (content type). Sets the label, required flag, default
   value, and validation settings for that particular usage.

This is why you see two YAML files per field in the config export.

#### Field Types Cheat Sheet

| Type | Use For | Example |
|------|---------|---------|
| `string` | Short plain text (≤255 chars) | Location, subtitle |
| `string_long` | Long plain text | Code snippets, notes |
| `text` / `text_long` | Formatted text (with HTML) | Body, description |
| `integer` / `float` / `decimal` | Numbers | Price, capacity |
| `boolean` | True/false | Featured, published |
| `datetime` / `daterange` | Dates/times | Event date, deadline |
| `link` | URLs | Website, registration link |
| `entity_reference` | Link to another entity | Category (taxonomy), author (user), related content |
| `image` | Image upload (legacy) | Thumbnail — prefer Media reference instead |
| `file` | File upload | PDF, document |
| `list_string` / `list_integer` | Select list with predefined options | Status, priority |
| `email` | Email address | Contact email |
| `telephone` | Phone number | Contact phone |

#### Form Display vs View Display

- **Form Display** (`core.entity_form_display.node.event.default.yml`) — Controls how the
  **edit form** looks. Which widget each field uses (text box, select list, date picker,
  media library), field order, and visibility.

- **View Display** (`core.entity_view_display.node.event.default.yml`) — Controls how the
  **rendered output** looks. Which formatter each field uses (plain text, linked label,
  rendered entity), field order, label visibility (hidden/inline/above).

You can see both at:
- **Form display:** Structure → Content types → Event → Manage form display
- **View display:** Structure → Content types → Event → Manage display

### 2.2 Taxonomy

#### What is Taxonomy?
Taxonomy is Drupal's **classification system**. It uses:
- **Vocabulary** = A group/category type (e.g., "Event Category", "Tags")
- **Term** = An individual item in a vocabulary (e.g., "Conference", "Workshop")

We created the **Event Category** vocabulary with these terms:
- Conference
- Workshop
- Meetup
- Webinar
- Hackathon

#### How Taxonomy Connects to Content
The `field_event_category` field is an **entity reference** that points to taxonomy terms.
This is how content gets categorized. In the form, it renders as a dropdown select.

Drupal already created a "Tags" vocabulary during installation (used by Articles). Tags
use a different widget — an **autocomplete** that lets editors create new terms on the fly.

#### Taxonomy Hierarchy
Terms can have **parent terms**, creating a tree structure:
```
Event Category
├── In-Person
│   ├── Conference
│   ├── Workshop
│   └── Meetup
└── Online
    ├── Webinar
    └── Hackathon
```

You can configure this at: Structure → Taxonomy → Event Category

### 2.3 Media Management

#### Why Media Instead of Image Fields?
Drupal's **Media** module (core since Drupal 8.5) provides:
- **Reusable media** — Upload an image once, use it on many pages
- **Media Library** — A visual browser for selecting existing media
- **Multiple media types** — Image, Document, Video, Remote video (YouTube/Vimeo)

We enabled `media` and `media_library` modules and configured `field_event_image` to
reference Media entities of type "Image".

#### Default Media Types (from Standard install)
| Media Type | Accepts |
|-----------|---------|
| Image | jpg, png, gif, webp, svg |
| Document | pdf, doc, docx, xls, etc. |
| Remote video | YouTube/Vimeo URLs |

#### Using the Media Library
When editing an Event, the image field shows a **"Add media"** button that opens the
Media Library modal — you can upload new images or select existing ones.

### 2.4 Entity References — Connecting Content

The `entity_reference` field type is one of the most powerful concepts in Drupal.
It creates **relationships** between entities:

```
Event ──references──→ Taxonomy Term (Event Category)
Event ──references──→ Media (Event Image)
Article ──references──→ Taxonomy Term (Tags)
Article ──references──→ User (Author)
```

Entity references enable:
- **Categorization** — Tag content with taxonomy terms
- **Media reuse** — Multiple nodes can reference the same media entity
- **Related content** — An "Event" could reference "Speakers" (another content type)
- **Views relationships** — Pull data from referenced entities into listings

### 2.5 Configuration as YAML

Everything you create in the Drupal UI is stored as **configuration** and can be
exported to YAML files. Here's what the Event content type looks like:

**`node.type.event.yml`** — The content type definition:
```yaml
uuid: dbedd3b1-48fe-4ca0-bcfb-7d3b01859944
langcode: en
status: true
name: Event
type: event
description: 'An event with date, location, category, and image.'
new_revision: true
display_submitted: true
```

**`field.storage.node.field_event_date.yml`** — Field storage (database level):
```yaml
field_name: field_event_date
entity_type: node
type: daterange
settings:
  datetime_type: datetime
cardinality: 1          # 1 = single value, -1 = unlimited
```

**`field.field.node.event.field_event_date.yml`** — Field instance (bundle level):
```yaml
field_name: field_event_date
entity_type: node
bundle: event
label: 'Event Date'
required: true
field_type: daterange
```

This YAML-based config system is key for:
- **Version control** — Track changes to site structure in Git
- **Deployment** — Move config from dev → staging → production
- **Code review** — Review structural changes alongside code changes

### 2.6 Exercises

1. **Go to** https://drupal-tutorial.ddev.site/node/1 — see the Event we created
2. **Create a new Event** at Content → Add content → Event — fill in all fields, use the Media Library to upload an image
3. **Add a new taxonomy term** at Structure → Taxonomy → Event Category → Add term
4. **Explore the "Article" content type** at Structure → Content types → Article → Manage fields — compare its fields with Event
5. **Try the config export**: Already done! Look at the YAML files in `web/sites/default/files/sync/`

### 2.7 Useful Drush Commands for Content Modeling

```bash
# List all content types
ddev drush entity:type-list --filter=node

# List fields on Event content type
ddev drush field:info node --bundle=event

# Export config to files
ddev drush config:export -y

# Import config from files
ddev drush config:import -y

# Clear all caches
ddev drush cr
```

---

## What's Next: Phase 3 — Site Building

In Phase 3, you'll learn to:
- Create **Views** (listing pages and blocks)
- Configure the **Block Layout** system
- Set up **User Roles & Permissions**
- Master **Configuration Management** (export/import/deploy)

**Say "Phase 3" when you're ready!**
