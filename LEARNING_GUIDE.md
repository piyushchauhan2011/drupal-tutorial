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

---

## Phase 3: Site Building

Site building is where you assemble the pieces from content modeling into a
functional, navigable website — without writing code.

### 3.1 Views

Views is Drupal's **query builder UI**. It creates listings, tables, blocks, feeds —
any display of content based on criteria. It's arguably the most important module in Drupal.

#### What We Built

**1. "Upcoming Events" Page** (`/events`)
- A **table view** showing all Event nodes
- Columns: Title (linked), Date, Location, Category
- Sorted by event date ascending
- Added to the main menu as "Events"
- Accessible at: https://drupal-tutorial.ddev.site/events

**2. "Featured Events" Block**
- A **block display** showing only events where Featured = true
- Shows only 3 items (title, date, location)
- Placed in the sidebar

#### Views Anatomy

Every View has these components:

| Component | Purpose |
|-----------|---------|
| **Display** | How the view is output: Page, Block, Feed (RSS), Attachment, REST export |
| **Format** | Layout style: Table, Unformatted list, Grid, HTML list |
| **Fields** | Which data columns to show |
| **Filter criteria** | WHERE clause — which content to include (e.g., type=event, status=published) |
| **Sort criteria** | ORDER BY — how to order results |
| **Pager** | LIMIT — how many items per page |
| **Contextual filters** | Dynamic filters from the URL (e.g., `/events/conference` filters by category) |
| **Relationships** | JOINs — pull data from related entities |
| **Exposed filters** | Filters the visitor can control (search box, category dropdown) |

#### How Views Maps to SQL

When you build a View, you're visually constructing a database query:

```sql
-- The "Upcoming Events" page View generates something like:
SELECT n.title, d.field_event_date_value, l.field_location_value, c.field_event_category_target_id
FROM node_field_data n
JOIN node__field_event_date d ON n.nid = d.entity_id
JOIN node__field_location l ON n.nid = l.entity_id
JOIN node__field_event_category c ON n.nid = c.entity_id
WHERE n.type = 'event' AND n.status = 1
ORDER BY d.field_event_date_value ASC
LIMIT 10
```

#### Editing Views in the UI

Go to: **Structure → Views → Upcoming Events → Edit**

The Views UI is divided into sections:
- **Left column** — Displays list (Default, Events Page, Featured Events Block)
- **Center** — Field/filter/sort configuration for the selected display
- **Live preview** — Shows results at the bottom

**Pro tip:** Click "Show SQL query" in the preview to see the generated SQL.

### 3.2 Block Layout & Navigation

#### The Block System

Drupal's page layout is divided into **regions** defined by the active theme.
The Olivero theme has these regions:

| Region | Where |
|--------|-------|
| `header` | Top bar with site name |
| `primary_menu` | Main navigation |
| `secondary_menu` | Secondary navigation |
| `highlighted` | Banner area below header |
| `breadcrumb` | Breadcrumb trail |
| `content` | Main page content |
| `sidebar_first` | Left/right sidebar |
| `footer_top` | Footer top row |
| `footer_bottom` | Footer bottom row |

See the full layout at: **Structure → Block layout**

#### What We Placed

| Block | Region | Visibility |
|-------|--------|------------|
| Featured Events (View block) | Sidebar | All pages |
| Welcome Block (custom) | Highlighted | Front page only |

#### Block Types

| Type | Description |
|------|-------------|
| **Content blocks** | Custom HTML blocks you create (like our Welcome block) |
| **Views blocks** | Block displays from Views |
| **System blocks** | Provided by core — page title, breadcrumbs, tabs, messages |
| **Menu blocks** | Renders a navigation menu |
| **Plugin blocks** | Provided by modules (we'll build one in Phase 6) |

#### Block Visibility

Blocks can be shown/hidden based on:
- **Pages** — specific paths or patterns (`<front>`, `/events/*`)
- **Content types** — only on Event pages
- **Roles** — only for authenticated users
- **Negate** — show everywhere *except* matching conditions

#### Navigation & Menus

Drupal has built-in menu management. Default menus:
- **Main navigation** — Primary site menu (we added "Events" here)
- **Footer** — Footer links
- **Administration** — Admin toolbar
- **Tools** — Utility links

Manage at: **Structure → Menus**

### 3.3 User Roles & Permissions

#### The Permission Model

Drupal uses **Role-Based Access Control (RBAC)**:
- **Users** are assigned one or more **roles**
- **Roles** are granted **permissions**
- A user can do something if *any* of their roles has the permission

#### Default Roles
| Role | Purpose |
|------|---------|
| Anonymous | Not logged in — can only view published content |
| Authenticated | Logged in — base role for all users |
| Administrator | Full access to everything (user 1 always has this) |

#### Custom Roles We Created

**Event Editor** (login: `editor` / `editor`)
- Can create, edit own, and delete own Events
- Has toolbar access to manage content
- *Cannot* edit other people's events

**Event Manager** (login: `manager` / `manager`)
- Can create, edit ANY, and delete ANY Events
- Can manage Event Category taxonomy terms
- Full control over all event content

#### Permission Granularity

Drupal's permissions are very granular per content type:
```
create event content         # Can create new events
edit own event content       # Can edit events they authored
edit any event content       # Can edit anyone's events
delete own event content     # Can delete events they authored
delete any event content     # Can delete anyone's events
```

View all permissions at: **People → Permissions**

#### Exercise: Test Roles
1. Open an **incognito/private window**
2. Go to https://drupal-tutorial.ddev.site/user/login
3. Log in as `editor` / `editor`
4. Try creating an Event — it works!
5. Try editing the "DrupalCon Barcelona" event (created by admin) — **Access Denied**
6. Log out, log in as `manager` / `manager`
7. Try editing "DrupalCon Barcelona" — it works! (edit *any* permission)

### 3.4 Configuration Management

This is a **critical concept** for professional Drupal development.

#### The Problem Config Management Solves

Without config management:
1. Developer builds features on local (creates content types, views, etc.)
2. Has to manually recreate everything on staging/production by clicking through the UI
3. Mistakes, missed steps, no audit trail

With config management:
1. Developer builds features on local
2. Exports config to YAML files → commits to Git
3. On staging/production: `drush config:import` → all changes applied automatically

#### How It Works

```
┌─────────────┐    drush cex    ┌──────────────┐    git push    ┌──────────┐
│  Database    │ ──────────────→ │  YAML Files  │ ─────────────→ │   Git    │
│  (active)    │                 │  config/sync │                │   Repo   │
└─────────────┘                 └──────────────┘                └──────────┘
                                                                     │
       ┌─────────────┐    drush cim    ┌──────────────┐   git pull   │
       │  Database    │ ←───────────── │  YAML Files  │ ←────────────┘
       │  (staging)   │                │  config/sync │
       └─────────────┘                └──────────────┘
```

- **`drush cex`** (config:export) — Dumps active config from DB → YAML files
- **`drush cim`** (config:import) — Reads YAML files → applies to DB
- **Active config** = What's currently in the database (what the site uses)
- **Staged config** = YAML files on disk (what's in Git)

#### Config Sync Directory

We moved the config directory outside the webroot for security:

```
drupal-tutorial/
├── config/
│   └── sync/          ← 253 YAML config files live here
├── web/               ← webroot
└── composer.json
```

Set in `settings.php`:
```php
$settings['config_sync_directory'] = '../config/sync';
```

#### What's Config vs What's Content?

| Config (exportable YAML) | Content (stays in DB) |
|--------------------------|----------------------|
| Content types | Nodes (articles, events) |
| Field definitions | User accounts |
| Views | Taxonomy terms |
| Roles & permissions | Files/media |
| Block placement | Comments |
| Menu structure | Form submissions |
| Module settings | Search index |
| Theme settings | Cache data |

**Rule of thumb:** Config defines *structure*. Content is *data created by users*.

#### Key Config Files

| File pattern | What it configures |
|-------------|-------------------|
| `node.type.*.yml` | Content types |
| `field.storage.*.yml` | Field storage definitions |
| `field.field.*.yml` | Field instances on bundles |
| `views.view.*.yml` | Views |
| `user.role.*.yml` | Roles and permissions |
| `block.block.*.yml` | Block placements |
| `system.site.yml` | Site name, email, front page |
| `core.entity_form_display.*.yml` | Form widget configuration |
| `core.entity_view_display.*.yml` | Display formatter configuration |
| `taxonomy.vocabulary.*.yml` | Taxonomy vocabularies |

#### Config Workflow for Teams

```bash
# Developer A adds a new content type locally
ddev drush cex -y              # Export config
git add config/sync/
git commit -m "Add Event content type"
git push

# Developer B pulls and imports
git pull
ddev drush cim -y              # Import config
ddev drush cr                  # Clear cache
```

#### Detecting Config Changes

```bash
# See what's changed between DB and files
ddev drush config:status

# See the diff for a specific config
ddev drush config:diff system.site
```

### 3.5 Exercises

1. **Visit** https://drupal-tutorial.ddev.site/events — see the Events table view
2. **Edit the View**: Structure → Views → Upcoming Events → Edit
   - Try adding an **exposed filter** for Event Category (so visitors can filter by category)
   - Click "Add" next to Filter Criteria → find "Event Category" → check "Expose this filter"
3. **Test the block layout**: Structure → Block layout — see where blocks are placed
4. **Test roles** in an incognito window with `editor`/`editor` and `manager`/`manager`
5. **Try config round-trip**:
   ```bash
   # Make a change in the UI (e.g., rename site: Configuration → Basic site settings)
   ddev drush config:status    # See the change detected
   ddev drush cex -y           # Export it
   git diff config/sync/       # See the YAML diff
   ```

### 3.6 Drush Commands for Site Building

```bash
# Views
ddev drush views:list                    # List all views
ddev drush views:execute upcoming_events # Preview view output

# Blocks
ddev drush block:list olivero            # List blocks in olivero theme

# Users & Roles
ddev drush user:list                     # List all users
ddev drush user:role:add event_editor editor  # Add role to user
ddev drush role:list                     # List all roles

# Config Management
ddev drush cex -y                        # Export config
ddev drush cim -y                        # Import config
ddev drush config:status                 # Check for changes
ddev drush config:get system.site        # View a config object
ddev drush config:set system.site name "New Name"  # Change config via CLI
```

---

## Phase 4: Theming

Theming controls how your Drupal site looks. Drupal uses **Twig** (a PHP
template engine from Symfony) for HTML markup, **asset libraries** for CSS/JS,
and **preprocess functions** for passing data to templates.

### 4.1 Theme Architecture

#### Base Theme vs Sub-Theme

| Concept | Description |
|---------|-------------|
| **Base theme** | Provides the foundation: layout, regions, default templates, CSS |
| **Sub-theme** | Inherits everything from the base and overrides what you want to change |

We created **Flavor**, a sub-theme of **Olivero** (Drupal 11's default frontend theme).

```
Olivero (base theme — in core, never edit)
  └── Flavor (our sub-theme — in web/themes/custom/flavor/)
```

**Why sub-theme?** You inherit all of Olivero's templates, CSS, and JS. You only
override what you need to change. When Olivero gets security updates, your
overrides stay intact.

#### Theme File Structure

```
web/themes/custom/flavor/
├── flavor.info.yml           ← Theme metadata (name, base theme, regions, libraries)
├── flavor.libraries.yml      ← CSS/JS asset library definitions
├── flavor.theme              ← PHP preprocess functions
├── css/
│   ├── style.css             ← Global custom styles
│   └── components/
│       └── event-card.css    ← Component-specific styles
├── js/
│   └── flavor.js             ← Custom JavaScript (Drupal behaviors)
└── templates/
    ├── node/
    │   └── node--event--full.html.twig  ← Event full view template
    ├── page/                 ← (page template overrides go here)
    └── block/                ← (block template overrides go here)
```

### 4.2 The info.yml File

`flavor.info.yml` is the **identity card** of a theme:

```yaml
name: Flavor                           # Human-readable name
type: theme                            # This is a theme (not a module)
description: A custom sub-theme of Olivero
base theme: olivero                    # Inherits from Olivero
core_version_requirement: ^10.3 || ^11 # Compatible Drupal versions

libraries:
  - flavor/global-styling              # Attach this library to every page

regions:                               # Must re-declare all regions from parent
  header: Header
  content: Content
  sidebar: Sidebar
  # ... (all regions listed)
```

**Important:** When you define `regions:` in a sub-theme, you must list ALL
regions — it completely replaces the parent's region list.

### 4.3 Asset Libraries

Drupal doesn't just dump CSS/JS files on every page. Instead, it uses an
**asset library system** where you declare libraries and attach them where needed.

#### Defining Libraries (`flavor.libraries.yml`)

```yaml
# Library 1: Loaded on EVERY page (declared in info.yml)
global-styling:
  version: 1.0
  css:
    theme:                    # CSS weight group: base < layout < component < state < theme
      css/style.css: {}
  js:
    js/flavor.js: {}
  dependencies:
    - core/drupal             # Depends on Drupal.behaviors

# Library 2: Loaded only when attached in a specific template
event-card:
  version: 1.0
  css:
    component:
      css/components/event-card.css: {}
```

#### CSS Weight Groups (SMACSS)

Drupal loads CSS in a specific order using SMACSS categories:

| Group | Weight | Use For |
|-------|--------|---------|
| `base` | Lightest | Reset, fonts, variables |
| `layout` | ↓ | Grid, page structure |
| `component` | ↓ | Reusable UI components |
| `state` | ↓ | States (hidden, active, error) |
| `theme` | Heaviest | Visual overrides, colors |

#### Attaching Libraries in Templates

In Twig, use `attach_library()` to load a library only where needed:

```twig
{# Load event-card CSS only on event node pages #}
{{ attach_library('flavor/event-card') }}
```

This is much better than loading all CSS on every page!

### 4.4 Twig Templating

#### Twig Basics

Twig is Drupal's template engine. Key syntax:

| Syntax | Purpose | Example |
|--------|---------|---------|
| `{{ }}` | Print a variable | `{{ label }}` |
| `{% %}` | Logic (if, for, set) | `{% if is_featured %}` |
| `{# #}` | Comments | `{# This is a comment #}` |

#### Common Twig Operations

```twig
{# Variables #}
{{ node.label }}                        {# Node title #}
{{ content.field_location }}            {# Render a field #}
{{ content|without('comment') }}        {# Render all fields except comments #}

{# Filters #}
{{ label|upper }}                       {# UPPERCASE #}
{{ body|striptags }}                    {# Remove HTML tags #}
{{ date|date('F j, Y') }}              {# Format date #}
{{ 'Hello @name'|t({'@name': user}) }} {# Translation with placeholder #}
{{ name|clean_class }}                  {# CSS-safe class name #}

{# Conditionals #}
{% if is_featured %}
  <span class="badge">Featured</span>
{% endif %}

{% if content.field_image|render|trim %}
  {# Field has a value #}
{% endif %}

{# Loops #}
{% for item in items %}
  <li>{{ item.content }}</li>
{% endfor %}

{# Set variables #}
{% set classes = ['node', 'node--type-' ~ node.bundle|clean_class] %}
<article{{ attributes.addClass(classes) }}>

{# Attach a library #}
{{ attach_library('flavor/event-card') }}
```

#### Twig Debug Mode

We enabled Twig debugging in `web/sites/default/services.yml`:

```yaml
parameters:
  twig.config:
    debug: true       # Shows template suggestions in HTML comments
    auto_reload: true  # Recompiles templates when source changes
    cache: false       # Disables Twig cache (dev only!)
```

With debug enabled, **view the page source** and you'll see HTML comments like:

```html
<!-- THEME DEBUG -->
<!-- THEME HOOK: 'node' -->
<!-- FILE NAME SUGGESTIONS:
   * node--event--full.html.twig  ✅ (ACTIVE)
   * node--event.html.twig
   * node--1.html.twig
   * node.html.twig
-->
<!-- BEGIN OUTPUT from 'themes/custom/flavor/templates/node/node--event--full.html.twig' -->
```

This tells you exactly which template is being used and what alternatives exist!

**WARNING:** Always disable Twig debug in production (it's slow and exposes info).

### 4.5 Template Suggestions & Overrides

#### How Drupal Picks Templates

Drupal looks for templates from **most specific to least specific**:

```
node--1--full.html.twig          ← Node #1 in full view mode (most specific)
node--event--full.html.twig      ← Event content type in full view mode ✅ (we made this)
node--event.html.twig            ← Event content type (any view mode)
node--1.html.twig                ← Node #1 (any view mode)
node--full.html.twig             ← Any node in full view mode
node.html.twig                   ← Any node (least specific, from Olivero)
```

It checks in this order:
1. **Your sub-theme** (`web/themes/custom/flavor/templates/`)
2. **Base theme** (`web/core/themes/olivero/templates/`)
3. **Module that defines the hook** (`web/core/modules/node/templates/`)

#### Creating Template Overrides

To override a template:
1. Enable Twig debug → view page source → find the template suggestions
2. Copy the original template to your theme's `templates/` directory
3. Rename it to match a suggestion
4. Modify the copy

We created `node--event--full.html.twig` which only applies to Event nodes
in full view mode. All other nodes still use Olivero's default `node.html.twig`.

#### Custom Theme Suggestions

In `flavor.theme`, we added a custom suggestion:

```php
function flavor_theme_suggestions_node_alter(array &$suggestions, array $variables): void {
  $node = $variables['elements']['#node'];
  if ($node->bundle() === 'event' && $node->get('field_featured')->value) {
    $suggestions[] = 'node__event__featured';
    // Now you can create: node--event--featured.html.twig
  }
}
```

### 4.6 Preprocess Functions

Preprocess functions run **before** a template renders, letting you prepare
variables in PHP rather than doing complex logic in Twig.

#### Location: `flavor.theme`

```php
/**
 * Naming convention: THEMENAME_preprocess_HOOK()
 *
 * Common hooks: html, page, node, block, field, views_view, region
 */
function flavor_preprocess_node(array &$variables): void {
  $node = $variables['node'];

  if ($node->bundle() === 'event') {
    // Pass simple values to the template (instead of complex render arrays)
    $variables['is_featured'] = (bool) $node->get('field_featured')->value;
    $variables['event_location'] = $node->get('field_location')->value ?? '';

    // Add dynamic CSS classes
    $term = $node->get('field_event_category')->entity;
    if ($term) {
      $variables['attributes']['class'][] = 'event-category--' . strtolower($term->getName());
    }
  }
}
```

Then in Twig, you use these clean variables:

```twig
{% if is_featured %}
  <span class="badge">Featured</span>
{% endif %}
<p>📍 {{ event_location }}</p>
```

**Rule of thumb:** Keep Twig templates for **presentation logic** only.
Data extraction and business logic belong in preprocess functions.

### 4.7 JavaScript: Drupal Behaviors

Drupal uses a **Behaviors** pattern instead of `$(document).ready()`:

```javascript
(function (Drupal) {
  'use strict';

  Drupal.behaviors.flavorEventCards = {
    // attach() runs on page load AND after every AJAX response
    attach: function (context, settings) {
      var cards = context.querySelectorAll('.event-card:not([data-processed])');
      cards.forEach(function (card) {
        card.setAttribute('data-processed', 'true');
        // Your initialization code here
      });
    },
    // detach() runs when content is removed (cleanup)
    detach: function (context, settings, trigger) {
      // Cleanup event listeners, intervals, etc.
    }
  };
})(Drupal);
```

**Why behaviors?** BigPipe, AJAX forms, and Views infinite scroll all insert
new HTML after page load. Behaviors re-run on new content automatically.

### 4.8 Our Event Card Template

See `web/themes/custom/flavor/templates/node/node--event--full.html.twig`:

Key techniques demonstrated:
- **`{{ attach_library('flavor/event-card') }}`** — Conditional library loading
- **`{% set classes = [...] %}`** — Dynamic CSS classes
- **`{{ attributes.addClass(classes) }}`** — Drupal's attribute system
- **`{{ content.field_event_date }}`** — Rendering individual fields
- **`{{ content|without('comment') }}`** — Excluding fields
- **`{% if is_featured %}`** — Using preprocess variables
- **`{{ 'Featured'|t }}`** — Translatable strings

### 4.9 Exercises

1. **View the Event card**: Visit https://drupal-tutorial.ddev.site/node/1 — see the new styled Event card
2. **Inspect Twig debug**: Right-click → View Page Source → search for `THEME DEBUG` to see template suggestions
3. **Modify the template**: Edit `node--event--full.html.twig` — change something, refresh (no cache clear needed with debug on!)
4. **Override another template**: Copy a block template from Olivero to `templates/block/` and customize it
5. **Explore CSS variables**: Change `--flavor-primary` in `css/style.css` and refresh
6. **Read the .theme file**: Study the preprocess functions in `flavor.theme`

### 4.10 Drush Commands for Theming

```bash
# List all themes
ddev drush theme:list

# Enable a theme
ddev drush theme:enable flavor

# Set default theme
ddev drush config:set system.theme default flavor -y

# Clear cache (needed after template changes if debug is off)
ddev drush cr

# Check active theme
ddev drush config:get system.theme
```

---

## Phase 5: Drush & CLI Tools

Drush (Drupal Shell) is the **command-line interface for Drupal**. Professional
Drupal developers use Drush and Composer constantly — often more than the admin UI.

### 5.1 Drush Overview

```
ddev drush status    ← Run Drush inside the DDEV container
```

Our environment:
- **Drush 13.7.1** (installed via Composer)
- **Drupal 11.3.3** / PHP 8.3 / MariaDB 11.8
- Config sync: `../config/sync`

#### How DDEV + Drush Work Together

`ddev drush` runs Drush **inside the web container** where PHP and the database
are available. You can also `ddev ssh` and run `drush` directly.

### 5.2 Essential Drush Commands

#### Cache Operations

```bash
ddev drush cr                    # Cache rebuild — THE most used command
                                  # Clears all caches (render, discovery, config, etc.)
                                  # Run after: module enable/disable, config import,
                                  # template changes (if Twig debug is off)

ddev drush cc                    # Interactive: choose which cache to clear
                                  # Options: render, discovery, page, dynamic_page_cache, etc.

ddev drush cache:tags node:1     # Invalidate specific cache tags
                                  # Drupal uses cache tags for targeted invalidation
```

#### Configuration Management

```bash
# Export / Import
ddev drush cex -y                # Export active config → YAML files (config/sync/)
ddev drush cim -y                # Import YAML files → active config (database)

# Inspect
ddev drush config:status         # Show differences between DB and files
ddev drush config:get system.site            # View a whole config object
ddev drush config:get system.site name       # View a single value

# Modify
ddev drush config:set system.site name "My Site" -y   # Change a value
ddev drush config:delete system.site page.front -y     # Delete a key

# Advanced
ddev drush config:edit system.site           # Open in $EDITOR for editing
```

#### Content & Entity Operations

```bash
# Node operations
ddev drush entity:create node --bundle=event  # Interactive node creation
ddev drush entity:delete node --bundle=event  # Delete all events (careful!)
ddev drush entity:delete node 1,2,3           # Delete specific nodes
ddev drush entity:save node --bundle=event    # Re-save all events (triggers hooks)

# Entity info
ddev drush entity:updates                     # Show pending entity schema updates
```

#### User Management

```bash
# List users
ddev drush user:list                          # Show all users with roles

# Create / modify users
ddev drush user:create bob --password=secret --mail=bob@example.com
ddev drush user:role:add event_editor bob     # Add role
ddev drush user:role:remove event_editor bob  # Remove role
ddev drush user:password bob newpassword      # Change password
ddev drush user:block bob                     # Block (disable) account
ddev drush user:unblock bob                   # Unblock account
ddev drush user:cancel bob                    # Delete account

# Login
ddev drush uli                                # Generate one-time admin login URL
ddev drush uli --name=editor                  # Login link for specific user
ddev drush uli --uid=2                        # Login link by user ID
```

**`drush uli`** is incredibly useful — generates a one-time login link without
needing to know the password. Essential for production debugging.

#### Module Management

```bash
ddev drush pm:list                            # List all modules with status
ddev drush pm:list --status=enabled           # Only enabled modules
ddev drush pm:list --type=theme               # Only themes

ddev drush en media_library -y                # Enable a module
ddev drush pmu media_library -y               # Uninstall a module (removes config!)

ddev drush pm:security                        # Check for security updates
```

#### Database Operations

```bash
# Database CLI
ddev drush sql:cli                            # Open MySQL/MariaDB shell
ddev drush sql:query "SELECT nid, title FROM node_field_data"  # Run SQL

# Database dump/restore
ddev drush sql:dump > backup.sql              # Export database to file
ddev drush sql:cli < backup.sql               # Import database from file

# DDEV-specific (better for snapshots)
ddev snapshot                                 # Create named DB snapshot
ddev restore-snapshot <name>                  # Restore a snapshot

# Sanitize (for sharing/staging)
ddev drush sql:sanitize -y                    # Scramble user emails/passwords
                                              # Essential before sharing a DB dump!
```

#### Update & Maintenance

```bash
ddev drush updatedb                           # Run pending database updates (updb)
                                              # Run after: Drupal core updates, module updates

ddev drush updatedb:status                    # Check for pending updates without running

ddev drush deploy                             # Run: updatedb + config:import + cache:rebuild
                                              # The standard post-deployment command

ddev drush cron                               # Run cron manually
ddev drush core:requirements                  # Check system requirements (status report)
```

#### Code Generation

Drush includes a **code generator** for scaffolding:

```bash
ddev drush generate                           # Interactive: list all generators
ddev drush generate module                    # Generate a new module skeleton
ddev drush generate controller                # Generate a controller class
ddev drush generate form                      # Generate a form class
ddev drush generate plugin:block              # Generate a block plugin
ddev drush generate theme                     # Generate a theme
ddev drush generate service                   # Generate a service
```

This is extremely useful for Phase 6 (custom module development)!

#### Drush Aliases & Shortcuts

| Full Command | Alias | What It Does |
|-------------|-------|-------------|
| `cache:rebuild` | `cr` | Clear all caches |
| `config:export` | `cex` | Export config |
| `config:import` | `cim` | Import config |
| `config:get` | `cget` | View config |
| `config:set` | `cset` | Change config |
| `config:status` | `cst` | Config diff status |
| `pm:list` | `pml` | List modules |
| `pm:install` | `en` | Enable module |
| `pm:uninstall` | `pmu` | Uninstall module |
| `user:login` | `uli` | One-time login |
| `updatedb` | `updb` | Run DB updates |
| `sql:cli` | `sqlc` | MySQL shell |
| `core:status` | `st` | Site status |

### 5.3 Composer Workflows

Composer is **PHP's package manager** (like npm for Node.js). In Drupal, it
manages core, contributed modules, themes, and all PHP dependencies.

#### Key Composer Commands

```bash
# Adding packages
ddev composer require drupal/pathauto         # Add a Drupal module
ddev composer require drupal/admin_toolbar    # Add another module
ddev composer require --dev drupal/devel      # Add dev-only dependency

# Updating
ddev composer update drupal/core-* -W         # Update Drupal core
ddev composer update drupal/pathauto          # Update specific module
ddev composer update                          # Update everything (careful!)

# Removing
ddev composer remove drupal/pathauto          # Remove a package

# Info
ddev composer show                            # List all installed packages
ddev composer show drupal/core                # Details about a package
ddev composer outdated                        # Show available updates
ddev composer audit                           # Security vulnerability check

# Maintenance
ddev composer install                         # Install from lock file (exact versions)
ddev composer validate                        # Check composer.json is valid
```

#### composer.json vs composer.lock

| File | Purpose | Git? |
|------|---------|------|
| `composer.json` | Declares dependencies with version constraints (e.g., `^11.3`) | ✅ Yes |
| `composer.lock` | Records exact installed versions (e.g., `11.3.3`) | ✅ Yes |

**`composer install`** reads the lock file → installs exact versions (reproducible).
**`composer update`** reads composer.json → resolves latest compatible versions → updates lock.

#### The Drupal Module Workflow

```bash
# 1. Require the module via Composer (downloads to web/modules/contrib/)
ddev composer require drupal/pathauto

# 2. Enable the module via Drush (runs install hooks, creates DB tables)
ddev drush en pathauto -y

# 3. Configure the module in the UI
# Go to: Configuration → URL aliases → Patterns

# 4. Export config
ddev drush cex -y

# 5. Commit everything
git add composer.json composer.lock config/sync/
git commit -m "Add and configure Pathauto module"
```

**Important:** Never download modules manually to `web/modules/contrib/`.
Always use Composer — it handles dependencies and version management.

#### Managing Patches

Sometimes you need to patch a contrib module or core. Use `cweagans/composer-patches`:

```bash
ddev composer require cweagans/composer-patches
```

Then in `composer.json`:
```json
{
  "extra": {
    "patches": {
      "drupal/some_module": {
        "Fix for issue #12345": "https://www.drupal.org/files/issues/fix-12345.patch"
      }
    }
  }
}
```

### 5.4 DDEV-Specific Commands

```bash
# Project management
ddev start                       # Start containers
ddev stop                        # Stop containers
ddev restart                     # Restart (applies .ddev/ config changes)
ddev describe                    # Show URLs, DB credentials, services
ddev poweroff                    # Stop ALL DDEV projects

# SSH & Shell
ddev ssh                         # SSH into web container
ddev ssh -s db                   # SSH into database container

# Database
ddev mysql                       # Open MySQL CLI directly
ddev import-db --file=dump.sql   # Import a database dump
ddev export-db --file=dump.sql   # Export database
ddev snapshot                    # Create DB snapshot
ddev restore-snapshot <name>     # Restore snapshot
ddev snapshot --list             # List snapshots

# Logs
ddev logs                        # Tail web server logs
ddev logs -s db                  # Tail database logs
ddev logs -f                     # Follow logs in real time

# Services
ddev launch                      # Open site in browser
ddev launch /admin               # Open specific path
ddev xdebug on                   # Enable Xdebug for debugging
ddev xdebug off                  # Disable Xdebug

# Sharing
ddev share                       # Create public URL (via ngrok)
```

### 5.5 Common Workflows

#### Daily Development Workflow

```bash
ddev start                       # Start the project
ddev drush uli                   # Get login link
# ... make changes in UI or code ...
ddev drush cr                    # Clear cache after changes
ddev drush cex -y                # Export config
git add -A && git commit -m "description"
ddev stop                        # End of day
```

#### After Pulling Code from Git

```bash
git pull
ddev start
ddev composer install            # Install any new dependencies
ddev drush deploy                # updatedb + config:import + cache:rebuild
```

#### Debugging a Problem

```bash
ddev drush core:requirements     # Check status report
ddev drush watchdog:show         # View recent log entries (dblog)
ddev drush watchdog:show --severity=error  # Only errors
ddev drush php:eval "phpinfo();" # Check PHP config
ddev logs                        # Check web server logs
ddev drush config:status         # Check for config drift
```

#### Updating Drupal Core

```bash
ddev composer update drupal/core-* -W        # Update core packages
ddev drush updatedb -y                       # Run DB updates
ddev drush cr                                # Clear cache
ddev drush cex -y                            # Export any config changes
# Test the site!
git add -A && git commit -m "Update Drupal core to X.Y.Z"
```

### 5.6 Exercises

1. **Generate a login link**: `ddev drush uli` — click the link to log in
2. **Explore config**: `ddev drush config:get system.site` — see your site config
3. **Change site name via CLI**: `ddev drush config:set system.site name "My Events Site" -y`
4. **Check config status**: `ddev drush config:status` — see the change detected
5. **Export + diff**: `ddev drush cex -y && git diff config/sync/system.site.yml`
6. **View recent logs**: `ddev drush watchdog:show --count=10`
7. **Try code generation**: `ddev drush generate module` — follow the prompts (you'll use this in Phase 6!)
8. **Create a DB snapshot**: `ddev snapshot` — safety net before experiments
9. **Check for security issues**: `ddev composer audit`

---

## Phase 6: Custom Module Development (Basics)

This is where you transition from **site builder** to **Drupal developer**. We built
a fully functional `event_registration` module that adds registration functionality.

### 6.1 Module Anatomy

```
web/modules/custom/event_registration/
├── event_registration.info.yml          ← Module identity card
├── event_registration.routing.yml       ← URL → Controller/Form mapping
├── event_registration.permissions.yml   ← Permission definitions
├── event_registration.services.yml      ← Service (DI) definitions
├── event_registration.module            ← Hooks (procedural PHP)
├── event_registration.install           ← Schema + update hooks
├── event_registration.links.task.yml    ← Local task tabs on node pages
├── config/
│   ├── install/
│   │   └── event_registration.settings.yml  ← Default config values
│   └── schema/
│       └── event_registration.schema.yml    ← Config schema definition
└── src/
    ├── Controller/
    │   └── RegistrationController.php   ← Page controllers
    ├── Form/
    │   ├── RegistrationForm.php         ← Custom form (FormBase)
    │   └── SettingsForm.php             ← Config form (ConfigFormBase)
    └── Service/
        └── RegistrationManager.php      ← Business logic service
```

#### The info.yml File

```yaml
name: Event Registration
type: module
description: Allows users to register for events.
package: Custom
core_version_requirement: ^10.3 || ^11
dependencies:
  - drupal:node
  - drupal:user
configure: event_registration.settings    # Links to settings form route
```

- **`dependencies`** — Module won't install unless these are present
- **`configure`** — Adds a "Configure" link on the Extend page

### 6.2 Routing

Routes map **URL paths** to **controllers or forms**. Defined in `*.routing.yml`.

```yaml
event_registration.register:
  path: '/node/{node}/register'          # URL pattern with parameter
  defaults:
    _form: '\Drupal\event_registration\Form\RegistrationForm'  # Form class
    _title: 'Register for Event'
  requirements:
    _permission: 'register for events'   # Access check
    node: \d+                            # Parameter must be numeric
  options:
    parameters:
      node:
        type: entity:node                # Auto-load Node entity from ID
```

**Key concepts:**
- **`{node}`** — A URL parameter. With `type: entity:node`, Drupal automatically
  loads the full Node object (called "parameter upcasting")
- **`_form`** — Points to a Form class (vs `_controller` for a controller)
- **`_permission`** — Access check: user must have this permission
- **`_role`** — Alternative: access by role
- **`_access: 'TRUE'`** — No access restriction (public page)

### 6.3 Controllers

Controllers handle requests and return **render arrays** (not raw HTML).

```php
class RegistrationController extends ControllerBase {
  // Dependencies injected via create() + __construct()
  public function __construct(
    protected readonly RegistrationManager $registrationManager,
    protected readonly DateFormatterInterface $dateFormatter,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.manager'),
      $container->get('date.formatter'),
    );
  }

  public function listRegistrations(NodeInterface $node): array {
    // Return a render array — NOT a string
    return [
      'table' => [
        '#type' => 'table',
        '#header' => ['Name', 'Email', 'Registered'],
        '#rows' => $rows,
        '#cache' => ['tags' => ['event_registration:' . $node->id()]],
      ],
    ];
  }
}
```

**Why render arrays?** They allow:
- **Caching** — Drupal caches render arrays with cache tags/contexts
- **Alter hooks** — Other modules can modify the output
- **Access control** — Each element can have `#access` restrictions
- **Lazy rendering** — HTML is generated only when needed

### 6.4 Forms API

Drupal provides two base classes for forms:

| Base Class | Use For |
|-----------|---------|
| `FormBase` | General forms (registration, contact, search) |
| `ConfigFormBase` | Settings forms that save to config |

#### FormBase Pattern (RegistrationForm)

```php
class RegistrationForm extends FormBase {
  public function getFormId(): string {
    return 'event_registration_form';     // Unique form ID
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL): array {
    $form['name'] = [
      '#type' => 'textfield',            // Input type
      '#title' => $this->t('Name'),      // Label
      '#required' => TRUE,               // Validation
      '#maxlength' => 255,               // Constraint
      '#default_value' => '',            // Pre-fill
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
    ];
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    // Custom validation — set errors with setErrorByName()
    if ($this->manager->isAlreadyRegistered($event, $email)) {
      $form_state->setErrorByName('email', $this->t('Already registered.'));
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Process data + redirect
    $this->manager->register($event, $form_state->getValue('name'), ...);
    $this->messenger()->addStatus($this->t('Registered!'));
    $form_state->setRedirectUrl($event->toUrl());
  }
}
```

#### Common Form Element Types

| #type | Renders As |
|-------|-----------|
| `textfield` | Single-line text input |
| `textarea` | Multi-line text area |
| `email` | Email input with validation |
| `tel` | Phone number input |
| `number` | Numeric input with min/max |
| `password` | Password field |
| `select` | Dropdown (`#options` required) |
| `radios` | Radio button group |
| `checkboxes` | Checkbox group |
| `checkbox` | Single checkbox |
| `date` | Date picker |
| `file` / `managed_file` | File upload |
| `hidden` | Hidden field |
| `details` | Collapsible fieldset |
| `submit` | Submit button |
| `link` | A link element |

#### ConfigFormBase Pattern (SettingsForm)

```php
class SettingsForm extends ConfigFormBase {
  protected function getEditableConfigNames(): array {
    return ['event_registration.settings']; // Config objects this form edits
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('event_registration.settings');
    $form['registration_open'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Registration is open'),
      '#default_value' => $config->get('registration_open'),
    ];
    return parent::buildForm($form, $form_state); // Adds Save button
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('event_registration.settings')
      ->set('registration_open', $form_state->getValue('registration_open'))
      ->save();
    parent::submitForm($form, $form_state); // Shows "saved" message
  }
}
```

### 6.5 Hooks

Hooks let your module **react to events** in other parts of Drupal.

#### Hooks We Implemented

| Hook | File | Purpose |
|------|------|---------|
| `hook_schema()` | `.install` | Define database table |
| `hook_form_FORM_ID_alter()` | `.module` | Add registration count to event edit form |
| `hook_node_delete()` | `.module` | Clean up registrations when event is deleted |
| `hook_entity_extra_field_info()` | `.module` | Register a pseudo-field for display management |
| `hook_node_view()` | `.module` | Add "Register" button to event display |

#### hook_form_alter Example

```php
// Runs for EVERY form — use $form_id to target
function event_registration_form_alter(&$form, $form_state, $form_id) {}

// Runs only for the event edit form — more efficient
function event_registration_form_node_event_edit_form_alter(&$form, $form_state) {
  $node = $form_state->getFormObject()->getEntity();
  $count = \Drupal::service('event_registration.manager')->getRegistrationCount($node);
  $form['registration_info'] = [
    '#markup' => t('Current registrations: @count', ['@count' => $count]),
    '#weight' => -10,
  ];
}
```

#### hook_node_delete Example

```php
// Clean up when an event is deleted
function event_registration_node_delete(NodeInterface $node) {
  if ($node->bundle() === 'event') {
    \Drupal::database()->delete('event_registration')
      ->condition('event_id', $node->id())
      ->execute();
  }
}
```

### 6.6 Services & Dependency Injection

Services are the backbone of Drupal's **OOP architecture**.

#### Defining a Service (`*.services.yml`)

```yaml
services:
  event_registration.manager:                          # Service ID
    class: Drupal\event_registration\Service\RegistrationManager
    arguments:                                          # Constructor dependencies
      - '@database'                                     # Database connection
      - '@entity_type.manager'                          # Entity CRUD
      - '@current_user'                                 # Current user
      - '@cache_tags.invalidator'                       # Cache invalidation
```

#### Using a Service

```php
// In a controller/form (via dependency injection — preferred)
public function __construct(
  protected readonly RegistrationManager $registrationManager,
) {}

// Anywhere (static call — avoid in OOP classes, OK in hooks)
$manager = \Drupal::service('event_registration.manager');
```

#### Common Core Services

| Service ID | What It Provides |
|-----------|-----------------|
| `@database` | Database connection (select, insert, etc.) |
| `@entity_type.manager` | Load/save/query entities |
| `@current_user` | Current logged-in user |
| `@config.factory` | Read/write configuration |
| `@messenger` | Status/error messages |
| `@logger.factory` | Logging |
| `@date.formatter` | Format dates |
| `@cache_tags.invalidator` | Invalidate cache tags |
| `@module_handler` | Check modules, invoke hooks |
| `@path.current` | Current request path |
| `@request_stack` | Symfony request object |

### 6.7 Configuration API

#### Default Config (`config/install/*.yml`)

Files in `config/install/` are imported when the module is installed:

```yaml
# event_registration.settings.yml
registration_open: true
notification_email: ''
confirmation_message: 'Thank you, @name!'
max_registrations_per_email: 0
```

#### Config Schema (`config/schema/*.schema.yml`)

Schema files define the **type and structure** of your config:

```yaml
event_registration.settings:
  type: config_object
  label: 'Event Registration settings'
  mapping:
    registration_open:
      type: boolean
      label: 'Registration is open'
    notification_email:
      type: email
      label: 'Notification email'
```

Schema is required for:
- Config translation
- Type validation
- Automated testing
- Config export/import integrity

### 6.8 Database Schema API

For custom tables, use `hook_schema()` in the `.install` file:

```php
function event_registration_schema(): array {
  $schema['event_registration'] = [
    'fields' => [
      'id'       => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
      'event_id' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
      'email'    => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE],
      'created'  => ['type' => 'int', 'not null' => TRUE],
    ],
    'primary key' => ['id'],
    'indexes' => ['event_id' => ['event_id'], 'email' => ['email']],
  ];
  return $schema;
}
```

Tables are created on install, dropped on uninstall. For changes after install,
use `hook_update_N()` with `$schema = \Drupal::database()->schema()`.

### 6.9 What We Built — Feature Summary

| Feature | URL | What It Does |
|---------|-----|-------------|
| Registration form | `/node/{id}/register` | Users register for events |
| Registrations list | `/node/{id}/registrations` | View registrations per event |
| Settings form | `/admin/config/event-registration` | Toggle registration, set notification email |
| Dashboard | `/admin/event-registrations` | Overview of all events with registration stats |
| Node tabs | (on event pages) | "Register" and "Registrations" tabs |
| Edit form alter | (event edit form) | Shows registration count on the edit form |
| Cleanup hook | (on event delete) | Deletes registrations when event is deleted |

### 6.10 Exercises

1. **Register for an event**: Visit https://drupal-tutorial.ddev.site/node/1/register
2. **View registrations**: Visit https://drupal-tutorial.ddev.site/node/1/registrations
3. **Configure settings**: Visit https://drupal-tutorial.ddev.site/admin/config/event-registration
4. **View dashboard**: Visit https://drupal-tutorial.ddev.site/admin/event-registrations
5. **Edit an event**: Notice the "Registration Info" section at the top of the edit form
6. **Try duplicate registration**: Register with the same email twice — see validation error
7. **Study the code**: Read each file in `web/modules/custom/event_registration/`
8. **Add a field**: Try adding a "dietary preference" select field to the registration form

---

## Phase 7: Custom Module Development (Intermediate)

Building on Phase 6, we added plugins, event-driven architecture, and advanced
entity querying to the `event_registration` module.

### 7.1 The Plugin System

Plugins are Drupal's **primary extension mechanism**. They are swappable,
discoverable, configurable PHP objects.

#### Plugin Types in Drupal

| Plugin Type | What It Does | Discovery |
|------------|-------------|-----------|
| **Block** | UI blocks placed in regions | `#[Block]` attribute |
| **Field Formatter** | How field values display | `#[FieldFormatter]` attribute |
| **Field Widget** | How fields appear in forms | `#[FieldWidget]` attribute |
| **Image Effect** | Image manipulations (resize, crop) | Annotation |
| **Condition** | Visibility conditions for blocks | Annotation |
| **Migration** | Data migration plugins | YAML / Annotation |
| **QueueWorker** | Background task processing | `#[QueueWorker]` attribute |

#### Plugin Discovery: Attributes (Drupal 11)

Drupal 11 uses **PHP 8 Attributes** for plugin discovery:

```php
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[Block(
  id: "event_registration_stats",
  admin_label: new TranslatableMarkup("Event Registration Stats"),
  category: new TranslatableMarkup("Custom"),
)]
class EventStatsBlock extends BlockBase { ... }
```

The attribute tells Drupal's plugin manager:
- **id** — Unique machine name
- **admin_label** — Human-readable name (shown in Block Layout)
- **category** — Grouping in the UI

#### vs Annotations (Drupal 8–10 style, still supported)

```php
/**
 * @Block(
 *   id = "event_registration_stats",
 *   admin_label = @Translation("Event Registration Stats"),
 *   category = @Translation("Custom"),
 * )
 */
class EventStatsBlock extends BlockBase { ... }
```

Attributes are preferred in Drupal 11 — they're native PHP, type-safe, and
IDE-friendly. Annotations still work but are deprecated for new code.

### 7.2 Custom Block Plugin

We created `EventStatsBlock` that displays registration statistics.

#### Block Plugin Lifecycle

```
┌─ BlockBase ─────────────────────────────────────────────┐
│                                                          │
│  build()                → Returns render array (content) │
│  defaultConfiguration() → Default settings               │
│  blockForm()            → Settings form in Block UI      │
│  blockValidate()        → Validate settings              │
│  blockSubmit()          → Save settings                  │
│  access()               → Custom access logic            │
│  getCacheContexts()     → Cache vary-by                  │
│  getCacheTags()         → Cache invalidation tags        │
│  getCacheMaxAge()       → Cache lifetime                 │
│                                                          │
└──────────────────────────────────────────────────────────┘
```

#### Key Code Patterns

**Dependency injection in plugins** — Plugins have extra constructor params:

```php
class EventStatsBlock extends BlockBase implements ContainerFactoryPluginInterface {
  public function __construct(
    array $configuration,          // Block placement config
    $plugin_id,                    // The plugin machine name
    $plugin_definition,            // Metadata from the attribute
    protected readonly RegistrationManager $registrationManager,  // Our service
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition,
      $container->get('event_registration.manager'),
    );
  }
}
```

**Per-placement configuration** — Each block placement can have its own settings:

```php
public function defaultConfiguration(): array {
  return ['display_count' => 5, 'block_title' => 'Registration Stats'];
}

public function blockForm($form, FormStateInterface $form_state): array {
  $form['display_count'] = [
    '#type' => 'number',
    '#title' => $this->t('Events to display'),
    '#default_value' => $this->configuration['display_count'],
  ];
  return $form;
}
```

The block is now placed in the sidebar — visit any page to see it.

### 7.3 Events & Event Subscribers

#### Hooks vs Events

| Hooks (procedural) | Events (OOP) |
|-------------------|-------------|
| `function mymod_node_delete()` | `class MySubscriber implements EventSubscriberInterface` |
| In `.module` file | In `src/EventSubscriber/` |
| No priority control | Priority-ordered |
| Can't stop execution | Can stop propagation |
| Drupal-specific | Symfony standard |

Both are valid. Hooks are simpler; events are more powerful and testable.

#### Our Custom Event System

**1. Event class** (`src/Event/RegistrationEvent.php`)

Carries typed data about the registration:

```php
class RegistrationEvent extends Event {
  public function __construct(
    protected readonly NodeInterface $event,
    protected readonly string $name,
    protected readonly string $email,
    protected readonly int $registrationId,
  ) {}

  public function getEventNode(): NodeInterface { return $this->event; }
  public function getRegistrantName(): string { return $this->name; }
  public function getRegistrantEmail(): string { return $this->email; }
}
```

**2. Event names** (`src/Event/RegistrationEvents.php`)

Constants for event names — prevents typos:

```php
final class RegistrationEvents {
  const REGISTRATION_CREATED = 'event_registration.registration_created';
  const REGISTRATION_CANCELLED = 'event_registration.registration_cancelled';
}
```

**3. Dispatching** (in `RegistrationManager::register()`)

```php
$registration_event = new RegistrationEvent($event, $name, $email, $id);
$this->eventDispatcher->dispatch($registration_event, RegistrationEvents::REGISTRATION_CREATED);
```

**4. Subscribing** (`src/EventSubscriber/RegistrationSubscriber.php`)

```php
class RegistrationSubscriber implements EventSubscriberInterface {
  public static function getSubscribedEvents(): array {
    return [
      RegistrationEvents::REGISTRATION_CREATED => [
        ['onRegistrationCreated', 100],  // Priority 100 (runs first)
        ['logRegistration', 50],          // Priority 50 (runs second)
      ],
    ];
  }

  public function onRegistrationCreated(RegistrationEvent $event): void {
    // Send notification email...
  }

  public function logRegistration(RegistrationEvent $event): void {
    $this->logger->notice('New registration: @name for "@event".', [...]);
  }
}
```

**5. Service registration** (in `services.yml`)

```yaml
event_registration.registration_subscriber:
  class: Drupal\event_registration\EventSubscriber\RegistrationSubscriber
  arguments: ['@logger.factory', '@config.factory']
  tags:
    - { name: event_subscriber }    # ← This tag is required!
```

The `event_subscriber` tag tells the event dispatcher to discover this class.

### 7.4 EntityQuery

EntityQuery is Drupal's **entity-aware query builder** — like Views but in code.

#### Basic Pattern

```php
$nids = \Drupal::entityTypeManager()->getStorage('node')->getQuery()
  ->accessCheck(TRUE)                           // REQUIRED: respect permissions?
  ->condition('type', 'event')                  // Content type
  ->condition('status', 1)                      // Published
  ->condition('field_event_date.value', $now, '>=')  // Date comparison
  ->sort('field_event_date.value', 'ASC')       // Order by date
  ->range(0, 10)                                // Limit 10
  ->execute();                                  // Returns array of entity IDs

$nodes = \Drupal::entityTypeManager()->getStorage('node')->loadMultiple($nids);
```

#### Query Operators

| Operator | SQL Equivalent | Example |
|----------|---------------|---------|
| `=` (default) | `=` | `->condition('type', 'event')` |
| `<>` | `!=` | `->condition('status', 0, '<>')` |
| `>`, `>=`, `<`, `<=` | Same | `->condition('field_max_attendees', 100, '>')` |
| `IN` | `IN (...)` | `->condition('type', ['event', 'article'], 'IN')` |
| `NOT IN` | `NOT IN` | `->condition('uid', [1, 2], 'NOT IN')` |
| `BETWEEN` | `BETWEEN` | `->condition('created', [$start, $end], 'BETWEEN')` |
| `CONTAINS` | `LIKE %x%` | `->condition('title', 'drupal', 'CONTAINS')` |
| `STARTS_WITH` | `LIKE x%` | `->condition('title', 'Drupal', 'STARTS_WITH')` |

#### OR Conditions

```php
$or = $query->orConditionGroup()
  ->condition('field_max_attendees', 0)
  ->notExists('field_max_attendees');
$query->condition($or);
```

#### Common Patterns

```php
// Count query
$count = $storage->getQuery()->accessCheck(FALSE)
  ->condition('type', 'event')->count()->execute();

// Check if field has a value
$query->exists('field_event_image');

// Check if field is empty
$query->notExists('field_registration_link');

// Query by entity reference
$query->condition('field_event_category', $term_id);

// Query by user (author)
$query->condition('uid', $user_id);
```

#### EntityQuery vs Database Query vs Views

| Tool | Use When |
|------|---------|
| **EntityQuery** | Querying entities in code, need access control |
| **Database query** | Custom tables, complex JOINs, raw performance |
| **Views** | Building listing pages/blocks via the UI |

### 7.5 New Files Added in Phase 7

```
src/Plugin/Block/EventStatsBlock.php     ← Custom block plugin with config
src/Event/RegistrationEvent.php          ← Custom event class (data carrier)
src/Event/RegistrationEvents.php         ← Event name constants
src/EventSubscriber/RegistrationSubscriber.php  ← Reacts to registrations
src/Service/EventQueryHelper.php         ← EntityQuery examples
```

### 7.6 Exercises

1. **See the Stats block**: Visit any page — check the sidebar for "Registration Stats"
2. **Configure the block**: Structure → Block layout → find "Event Registration Stats" → Configure
3. **View log entries**: Reports → Recent log messages — filter by "event_registration" to see subscriber logs
4. **Try EntityQuery**: Run in Drush:
   ```bash
   ddev drush php-eval "\$h = \Drupal::service('event_registration.query_helper'); echo 'Events: ' . \$h->countPublishedEvents();"
   ```
5. **Create another block plugin**: Duplicate `EventStatsBlock.php`, change the ID and build method
6. **Add a new event subscriber**: Subscribe to `KernelEvents::REQUEST` to log all page views
7. **Study the code flow**: Follow a registration from form submit → service → event dispatch → subscriber

### 7.7 Drush Commands

```bash
# Rebuild cache after adding plugins/subscribers
ddev drush cr

# Check recent log messages (event subscriber logs here)
ddev drush watchdog:show --count=10

# Test EntityQuery
ddev drush php-eval "\$h = \Drupal::service('event_registration.query_helper'); \$events = \$h->getFeaturedEvents(); foreach (\$events as \$e) echo \$e->label() . PHP_EOL;"

# List all block plugins
ddev drush ev "print_r(array_keys(\Drupal::service('plugin.manager.block')->getDefinitions()));"
```

---

## What's Next: Phase 8 — Advanced Topics

In Phase 8, you'll learn:
- **Caching strategies** (cache tags, contexts, max-age)
- **REST API** and decoupled architecture
- **Automated testing** (PHPUnit, Functional, Kernel tests)
- **Performance optimization** and best practices
- **Security** considerations in Drupal development

**Say "Phase 8" when you're ready!**
